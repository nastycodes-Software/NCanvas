<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Blueprints\Creation;

use NCanvas\Framework\Auth\AuthorizationException;
use NCanvas\Framework\Core\Events\EventContext;
use NCanvas\Framework\Http\UserFacingException;
use NCanvas\Framework\Http\UserFacingRefusal;
use NCanvas\Engine\Blueprints\Signature\Imagery;
use NCanvas\Engine\Blueprints\Signature\SignaturePlanner;
use NCanvas\Engine\Blueprints\Signature\Studio;
use NCanvas\Engine\Blueprints\Signature\Trades;
use NCanvas\Engine\Services\WebAssetService;
use NCanvas\Engine\Blueprints\Content\Catalog;
use NCanvas\Engine\Domain\WebWebsiteCreation;
use NCanvas\Engine\Repositories\DatabaseWebWebsiteCreationRepository;
use NCanvas\Engine\Repositories\WebFontRepositoryContract;
use NCanvas\Engine\Services\WebPublishingService;
use NCanvas\Engine\Support\IdGenerator;

/**
 * The website wizard, end to end.
 *
 * Drafts (the brief as the owner fills it in), the catalogue the wizard
 * offers, the plan and its previews, and finally the creation itself. The
 * wizard never writes a website piece by piece: it saves a brief, asks for a
 * plan, shows previews of that plan, and creates everything in one call.
 */
final class WebsiteCreationService
{
    /** Seconds after which a claim on a draft counts as abandoned (its request died). */
    private const CLAIM_TIMEOUT = 600;

    /**
     * @param (\Closure(string, list<int>, list<int>): list<array{family: string, weight: int, style: string, url: string, format: string}>)|null $catalogFaces
     *   preview font files for catalogue families (the font preview cache): upright weights, then italic weights
     */
    public function __construct(
        private readonly DatabaseWebWebsiteCreationRepository $creations,
        private readonly PlanInstantiator $instantiator,
        private readonly FontInstaller $fontInstaller,
        private readonly IdGenerator $ids,
        private readonly ?WebFontRepositoryContract $fonts = null,
        private readonly ?\Closure $catalogFaces = null,
        private readonly ?\Closure $rendererFactory = null,
        private readonly ?WebPublishingService $publishing = null,
        private readonly ?WebAssetService $assets = null,
        private readonly ?string $publicRoot = null,
    ) {
    }

    // ── Catalogue ─────────────────────────────────────────────

    /**
     * Everything the studio offers, in the administrator's language.
     *
     * @return array<string, mixed>
     */
    public function catalog(string $locale): array
    {
        $l = str_starts_with($locale, 'de') ? 'de' : 'en';

        return [
            'industries' => array_map(static fn (string $key, array $i): array => ['key' => $key, 'name' => $i['name'][$l], 'icon' => $i['icon'], 'sub' => array_map(static fn (string $k, array $s): array => ['key' => $k, 'name' => $s[$l], 'find' => Trades::find($key, $k)], array_keys($i['sub']), $i['sub'])], array_keys(Catalog::INDUSTRIES), Catalog::INDUSTRIES),
            'languages' => array_map(static fn (string $key, array $name): array => ['key' => $key, 'label' => $name[$l]], array_keys(Catalog::LANGUAGES), Catalog::LANGUAGES),
            'signature' => Studio::catalogue($l),
        ];
    }

    // ── Drafts ────────────────────────────────────────────────

    /**
     * The workspace's unfinished creations, newest first.
     *
     * A creation that failed — the website limit was reached, say — is still
     * the owner's draft with every decision in it: `updateDraft()` and
     * `create()` both take it back. So it is listed with the drafts, and its
     * `status` and `result.error` say what happened; only a created website's
     * record is done with.
     *
     * @return list<array<string, mixed>>
     */
    public function drafts(string $workspaceId): array
    {
        return array_map(static fn (WebWebsiteCreation $c): array => $c->toArray(), $this->creations->findByWorkspace($workspaceId, [WebWebsiteCreation::DRAFT, WebWebsiteCreation::FAILED, WebWebsiteCreation::CREATING], 20));
    }

    /** @param array<string, mixed> $brief */
    public function createDraft(string $workspaceId, int $userId, array $brief): WebWebsiteCreation
    {
        $normalized = CreationBrief::fromArray($brief);
        $now = gmdate(DATE_ATOM);

        return $this->creations->create(new WebWebsiteCreation(
            id: $this->ids->generate('creation'),
            workspaceId: $workspaceId,
            userId: $userId,
            status: WebWebsiteCreation::DRAFT,
            name: $normalized->websiteName(),
            blueprintId: null,
            blueprintVersion: null,
            brief: $normalized->toArray(),
            plan: null,
            result: null,
            websiteId: null,
            completedAt: null,
            createdAt: $now,
            updatedAt: $now,
        ));
    }

    public function getDraft(string $workspaceId, string $id): WebWebsiteCreation
    {
        $creation = $this->creations->find($id);
        if ($creation === null || $creation->workspaceId !== $workspaceId) {
            throw UserFacingException::notFound('web.site_blueprints.errors.creation_not_found', ['id' => $id], 'WEB_CREATION_NOT_FOUND');
        }

        return $creation;
    }

    /** @param array<string, mixed> $brief */
    public function updateDraft(string $workspaceId, string $id, array $brief): WebWebsiteCreation
    {
        $creation = $this->getDraft($workspaceId, $id);
        if ($creation->status === WebWebsiteCreation::CREATED) {
            throw UserFacingException::conflict('web.site_blueprints.errors.creation_finished', [], 'WEB_CREATION_FINISHED');
        }
        self::assertNotBeingCreated($creation);
        $normalized = CreationBrief::fromArray($brief);

        return $this->creations->update($id, [
            'brief_json' => $normalized->toArray(),
            'name' => $normalized->websiteName(),
            'status' => WebWebsiteCreation::DRAFT,
        ]);
    }

    public function deleteDraft(string $workspaceId, string $id): void
    {
        $creation = $this->getDraft($workspaceId, $id);
        if ($creation->status === WebWebsiteCreation::CREATED) {
            throw UserFacingException::conflict('web.site_blueprints.errors.creation_finished', [], 'WEB_CREATION_FINISHED');
        }
        self::assertNotBeingCreated($creation);
        $this->creations->delete($id);
    }

    /** A draft another request is creating a website from cannot change under it. */
    private static function assertNotBeingCreated(WebWebsiteCreation $creation): void
    {
        $since = strtotime((string) ($creation->updatedAt ?? $creation->createdAt));
        if ($creation->status === WebWebsiteCreation::CREATING && $since !== false && $since > time() - self::CLAIM_TIMEOUT) {
            throw UserFacingException::conflict('web.site_blueprints.errors.creation_in_progress', [], 'WEB_CREATION_IN_PROGRESS');
        }
    }

    // ── Plan and preview ──────────────────────────────────────

    /** @param array<string, mixed> $brief */
    public function plan(string $workspaceId, array $brief): CreationPlan
    {
        return $this->planner($workspaceId)->plan(CreationBrief::fromArray($brief));
    }

    /**
     * What a brief's plan decided, as the studio shows it.
     *
     * @param array<string, mixed> $brief
     * @return array{fingerprint: string, warnings: list<array<string, mixed>>, signature: array<string, mixed>}
     */
    public function summary(string $workspaceId, array $brief, string $locale): array
    {
        $normalized = CreationBrief::fromArray($brief);
        $plan = $this->planner($workspaceId)->plan($normalized);

        return ['fingerprint' => $plan->fingerprint(), 'warnings' => $plan->data['warnings'], 'signature' => Studio::plan($plan, $normalized, str_starts_with($locale, 'de') ? 'de' : 'en')];
    }

    /**
     * A page of the planned website, or one section of it.
     *
     * @param array<string, mixed> $brief
     * @param ?string $section the id of the only section to draw; a page without it is drawn whole
     */
    public function previewPage(string $workspaceId, array $brief, string $page = 'home', ?string $locale = null, string $appearance = 'light', bool $still = false, ?string $section = null, bool $editable = false): string
    {
        if ($this->publicRoot !== null) {
            Imagery::publish($this->publicRoot);
        }
        $plan = $this->planner($workspaceId)->plan(CreationBrief::fromArray($brief), $editable);
        // Only a website with both appearances has a dark mode; one that is always
        // dark carries its colours in the theme itself, and the dark mode would
        // replace them with the base theme's.
        $appearance = $plan->data['signature']['scheme'] === 'both' ? $appearance : 'light';
        // One section on its own: the pictures its layouts are chosen from.
        foreach ($section !== null ? $plan->page($page)['sections'] ?? [] : [] as $entry) {
            if ($entry['id'] === $section) {
                return $this->previewer($workspaceId)->renderComponent($plan, $entry['component'], $locale, $appearance, 'default', $entry['props']);
            }
        }

        return $this->previewer($workspaceId)->renderPage($plan, $page, $locale, $appearance, $still);
    }

    // ── Compositions ──────────────────────────────────────────

    // ── Creation ──────────────────────────────────────────────

    /**
     * Create the website of a draft.
     *
     * @param (\Closure(string): bool)|null $may whether the person creating holds a capability
     *   (AuthService::hasPermission()); null for a trusted caller, who may do everything
     * @return array<string, mixed>
     */
    public function create(string $workspaceId, int $userId, string $id, ?EventContext $context = null, ?\Closure $may = null): array
    {
        $creation = $this->getDraft($workspaceId, $id);
        if ($creation->status === WebWebsiteCreation::CREATED) {
            throw UserFacingException::conflict('web.site_blueprints.errors.creation_finished', [], 'WEB_CREATION_FINISHED');
        }
        $brief = CreationBrief::fromArray($creation->brief);
        if (trim((string) $brief->get('project.name', '')) === '' && trim((string) $brief->get('project.brand', '')) === '') {
            throw UserFacingException::invalid('web.site_blueprints.errors.name_required', [], 'WEB_CREATION_NAME_REQUIRED');
        }
        $plan = $this->planner($workspaceId)->plan($brief);

        // Refused before anything is written, with the capability that is
        // missing — the draft stays a draft, nothing is half created.
        $may ??= static fn (string $permission): bool => true;
        foreach (self::requiredPermissions($plan, $brief) as $permission) {
            if (!$may($permission)) {
                throw new AuthorizationException("Permission required: {$permission}");
            }
        }

        // The draft is taken for this request in one statement: a second
        // request (another member, a retried call) is refused, not doubled.
        if (!$this->creations->claim($id, gmdate(DATE_ATOM, time() - self::CLAIM_TIMEOUT))) {
            throw UserFacingException::conflict('web.site_blueprints.errors.creation_in_progress', [], 'WEB_CREATION_IN_PROGRESS');
        }

        // Fonts first: they download files and are shared library entries,
        // so they stay outside the transaction whatever happens next. Someone
        // who may not import fonts gets the library's own families only; the
        // rest fall back to their system stack, as a font that cannot be
        // fetched does.
        $planFonts = $plan->data['fonts'];
        if (!$may('web.fonts.import')) {
            $planFonts = array_map(static fn (array $font): array => ($font['source'] ?? '') === 'system' ? $font : ['source' => 'library'] + $font, $planFonts);
        }
        try {
            $plan = $this->withOwnPictures($plan, $workspaceId, $context);
            $fonts = $this->fontInstaller->install($workspaceId, $planFonts);
            $result = $this->instantiator->instantiate($plan, $workspaceId, $userId, $fonts['sources'], ['creation_id' => $creation->id], $context);
        } catch (\Throwable $e) {
            $this->creations->update($id, [
                'status' => WebWebsiteCreation::FAILED,
                'result_json' => ['error' => $e->getMessage(), 'code' => $e instanceof UserFacingRefusal ? $e->refusalCode() : null, 'failed_at' => gmdate(DATE_ATOM)],
            ]);
            throw $e;
        }
        $result['warnings'] = [...$plan->data['warnings'], ...$fonts['warnings'], ...$result['warnings']];

        if ($brief->get('options.publish', false) && $this->publishing !== null) {
            foreach ($result['pages'] as $pageId) {
                try {
                    $this->publishing->publishPage($workspaceId, $userId, $result['website_id'], $pageId, null, $context);
                } catch (\Throwable $e) {
                    $result['warnings'][] = ['code' => 'publish_failed', 'params' => ['page' => $pageId, 'reason' => $e->getMessage()]];
                }
            }
        }

        $updated = $this->creations->update($id, [
            'status' => WebWebsiteCreation::CREATED,
            'blueprint_id' => $plan->data['starter']['id'],
            'blueprint_version' => $plan->data['starter']['version'],
            'plan_json' => $plan->toArray(),
            'result_json' => $result,
            'website_id' => $result['website_id'],
            'completed_at' => gmdate(DATE_ATOM),
        ]);

        return ['creation' => $updated->toArray(), 'result' => $result];
    }

    /**
     * The library's pictures a plan shows, taken into the workspace: a created
     * website shows assets of its own, which its owner can replace, describe
     * and take along.
     */
    private function withOwnPictures(CreationPlan $plan, string $workspaceId, ?EventContext $context): CreationPlan
    {
        if ($this->assets === null) {
            return $plan;
        }
        $taken = [];
        $locale = (string) $plan->data['locales']['default'];
        $data = $plan->data;
        array_walk_recursive($data, function (mixed &$value) use (&$taken, $workspaceId, $context, $locale): void {
            $file = is_string($value) && str_starts_with($value, Imagery::PUBLIC_PATH) ? Imagery::file($value) : null;
            if ($file !== null) {
                $scene = basename($file, '.webp');
                $alt = Trades::alt((string) preg_replace('/-(day|night)$/', '', $scene), $locale);
                $value = $taken[$value] ??= (string) $this->assets?->adoptPicture($workspaceId, $scene, $file, ['alt' => $alt, 'title' => $alt], $context)->path;
            }
        });

        return new CreationPlan($data);
    }

    /**
     * The capabilities creating a plan exercises.
     *
     * The wizard is one composite action over the ordinary services, so it
     * asks for what the person would need to build the same website by hand:
     * the create capability of every kind of artifact it writes (the initial
     * content of each new artifact is part of creating it), writing menu items
     * (`web.navigation.update`, as on the Navigation screen), publishing the
     * contact forms it places (`web.forms.update`, as a Form's publish does)
     * and — only when the brief asks for it — publishing the pages. Font
     * imports are not on the list: they degrade instead (see create()).
     *
     * @return list<string>
     */
    public static function requiredPermissions(CreationPlan $plan, CreationBrief $brief): array
    {
        $permissions = ['web.websites.create', 'web.themes.create', 'web.templates.create', 'web.pages.create'];
        if ($plan->components() !== []) {
            $permissions[] = 'web.components.create';
        }
        if (($plan->data['menus'] ?? []) !== []) {
            array_push($permissions, 'web.navigation.create', 'web.navigation.update');
        }
        if (($plan->data['data_sets'] ?? []) !== []) {
            $permissions[] = 'web.data.create';
        }
        if (($plan->data['forms'] ?? []) !== []) {
            array_push($permissions, 'web.forms.create', 'web.forms.update');
        }
        if (str_contains((string) json_encode($plan->pages(), JSON_UNESCAPED_SLASHES), Imagery::PUBLIC_PATH)) {
            $permissions[] = 'web.assets.create';
        }
        if ((bool) $brief->get('options.publish', false)) {
            $permissions[] = 'web.pages.publish';
        }

        return $permissions;
    }

    // ── Wiring ────────────────────────────────────────────────

    public function planner(string $workspaceId): SignaturePlanner
    {
        return new SignaturePlanner(new WorkspaceFontDirectory($workspaceId, $this->fonts));
    }

    public function previewer(string $workspaceId): PlanPreviewRenderer
    {
        $fonts = $this->fonts;
        $catalogFaces = $this->catalogFaces;
        $faces = static function (string $family, array $weights, array $italicWeights = []) use ($workspaceId, $fonts, $catalogFaces): array {
            // The workspace's own faces when it has the family, else preview files.
            foreach ($fonts?->findFamilies($workspaceId) ?? [] as $candidate) {
                if (strcasecmp($candidate->family, $family) !== 0) {
                    continue;
                }
                $out = [];
                foreach ($candidate->faces as $face) {
                    if (in_array($face->weight, $face->style === 'italic' ? $italicWeights : $weights, true)) {
                        $out[] = ['family' => $candidate->family, 'weight' => $face->weight, 'style' => $face->style, 'url' => $face->publicUrl, 'format' => match ($face->format) { 'otf' => 'opentype', 'ttf' => 'truetype', default => $face->format }];
                    }
                }
                if ($out !== []) {
                    return $out;
                }
            }

            return $catalogFaces !== null ? $catalogFaces($family, $weights, $italicWeights) : [];
        };

        return new PlanPreviewRenderer($this->ids, null, $faces, $this->rendererFactory);
    }
}
