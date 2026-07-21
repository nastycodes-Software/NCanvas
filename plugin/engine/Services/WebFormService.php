<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Http\UserFacingException;
use NCanvas\Framework\Core\Events\BuildsEventPayloads;
use NCanvas\Framework\Core\Events\EventBusContract;
use NCanvas\Framework\Core\Events\EventContext;
use NCanvas\Engine\Domain\WebForm;
use NCanvas\Engine\Domain\WebThemeDefinition;
use NCanvas\Engine\Forms\FieldType;
use NCanvas\Engine\Forms\FormAction;
use NCanvas\Engine\Forms\FormBlueprints;
use NCanvas\Engine\Forms\FormCondition;
use NCanvas\Engine\Forms\FormField;
use NCanvas\Engine\Forms\FormRenderer;
use NCanvas\Engine\Forms\FormSchema;
use NCanvas\Engine\Forms\FormSchemaException;
use NCanvas\Engine\Forms\FormSettings;
use NCanvas\Engine\Forms\FormStep;
use NCanvas\Engine\Repositories\WebFormRepositoryContract;
use NCanvas\Engine\Repositories\WebFormSubmissionRepositoryContract;
use NCanvas\Engine\Repositories\WebThemeRepositoryContract;
use NCanvas\Engine\Support\IdGenerator;
use NCanvas\Engine\Support\WebFormUploadStorage;

/**
 * Authoring surface for managed forms.
 *
 * A form belongs to one website, or — without one — to the workspace's form
 * library. A website takes a library form by copying it ({@see duplicate()}):
 * the copy is the website's own, with its own submissions, and wears the
 * theme of the pages it stands on. Listing, identifiers and the plan's limit
 * are the workspace's for both.
 */
final class WebFormService
{
    use BuildsEventPayloads;

    public function __construct(
        private readonly WebFormRepositoryContract $forms,
        private readonly WebFormSubmissionRepositoryContract $submissions,
        private readonly WebFormUsageService $usage,
        private readonly IdGenerator $ids,
        private readonly ?EventBusContract $eventBus = null,
        private readonly ?WebFormUploadStorage $uploads = null,
        private readonly ?WebThemeRepositoryContract $themes = null,
        private readonly ?WebThemeFontResolver $fontResolver = null,
        private readonly ?WebThemeCompiler $themeCompiler = null,
        private readonly ?\NCanvas\Engine\Support\WebAssetUrlResolver $assetUrls = null,
        private readonly ?\NCanvas\Framework\Platform\Entitlements\EntitlementResolver $entitlements = null,
        private readonly ?WebArtifactPreviewRenderer $previews = null,
    ) {
    }

    // ── Reading ────────────────────────────────────────────────

    /** @return list<array<string, mixed>> */
    public function listForms(string $workspaceId): array
    {
        $forms = $this->forms->findByWorkspace($workspaceId);
        $ids = array_map(static fn (WebForm $form): string => $form->id, $forms);
        $usageCounts = $this->usage->usageCounts($workspaceId, $ids);
        $unread = $this->submissions->unreadCountsByWorkspace($workspaceId);
        $totals = $this->submissions->countsByWorkspace($workspaceId);
        $websites = $this->usage->websiteIds($workspaceId);

        return array_map(
            static fn (WebForm $form): array => [
                ...$form->toSummary(),
                // A form whose website is gone stays reachable: in the library.
                'website_id' => isset($websites[(string) $form->websiteId]) ? $form->websiteId : null,
                'submission_count' => $totals[$form->id] ?? $form->submissionCount,
                'unread_count' => $unread[$form->id] ?? 0,
                'usage_count' => $usageCounts[$form->id] ?? 0,
            ],
            $forms,
        );
    }

    public function getForm(string $workspaceId, string $formId): WebForm
    {
        $form = $this->forms->findById($formId);
        if ($form === null || $form->workspaceId !== $workspaceId) {
            throw UserFacingException::notFound('web.errors.form_not_found', ['id' => $formId], 'WEB_FORM_NOT_FOUND');
        }

        return $form;
    }

    /** The full editing payload for Form Studio. */
    /** @return array<string, mixed> */
    public function getFormDetail(string $workspaceId, string $formId): array
    {
        $form = $this->getForm($workspaceId, $formId);

        return [
            ...$form->toArray(),
            'website_id' => $this->websiteOf($form),
            'submission_count' => $this->submissions->countByForm($formId),
            'usages' => $this->usage->usages($workspaceId, $formId),
        ];
    }

    /** @return list<array{type: string, id: string, name: string, status: ?string, website_id: ?string, editable: bool}> */
    public function usages(string $workspaceId, string $formId): array
    {
        $this->getForm($workspaceId, $formId);

        return $this->usage->usages($workspaceId, $formId);
    }

    /**
     * Everything Form Studio needs to render typed inspectors without guessing:
     * field types with their capabilities, condition operators, blueprints.
     *
     * @return array<string, mixed>
     */
    public function catalog(): array
    {
        return [
            'schema_version' => FormSchema::SCHEMA_VERSION,
            'field_types' => FieldType::catalog(),
            'condition' => [
                'match_modes' => [FormCondition::MATCH_ALL, FormCondition::MATCH_ANY],
                'operators' => FormCondition::OPERATORS,
                'valueless_operators' => FormCondition::VALUELESS_OPERATORS,
            ],
            'action_types' => [
                ['type' => FormAction::TYPE_STORE, 'label' => \NCanvas\t('web.forms.catalog.action.store.label'), 'description' => 'Keep the submission in this installation so it appears under Submissions.', 'unique' => true],
                ['type' => FormAction::TYPE_EMAIL, 'label' => \NCanvas\t('web.forms.catalog.action.email.label'), 'description' => 'E-mail the submission, with your own recipients, subject and template. Also sent by a deployed site, on its own.', 'unique' => false],
                ['type' => FormAction::TYPE_NOTIFY, 'label' => \NCanvas\t('web.forms.catalog.action.notify.label'), 'description' => 'Notify a person, a role or a log channel that a submission arrived.', 'unique' => false],
                ['type' => FormAction::TYPE_WEBHOOK, 'label' => \NCanvas\t('web.forms.catalog.action.webhook.label'), 'description' => 'POST the submission to an external endpoint.', 'unique' => false],
            ],
            'email' => [
                // The editor starts a new e-mail action from the same default
                // the server would, so what appears in the fields is what is
                // saved and nothing is invented on the client.
                'defaults' => FormAction::defaultEmailConfig(),
                'recipient_kinds' => [FormAction::RECIPIENT_ADDRESS, FormAction::RECIPIENT_FIELD],
                'recipient_field_type' => FormAction::RECIPIENT_FIELD_TYPE,
                'max_recipients' => FormAction::MAX_RECIPIENTS,
            ],
            'spam' => [
                'levels' => FormSettings::LEVELS,
                'proof_of_work' => FormSettings::PROOF_OF_WORK,
                // What each level resolves to, so the UI can show the numbers a
                // choice implies instead of describing them in prose that drifts.
                'presets' => [
                    FormSettings::LEVEL_RECOMMENDED => FormSettings::fromArray(['security' => ['level' => FormSettings::LEVEL_RECOMMENDED]])->security,
                    FormSettings::LEVEL_STRICT => FormSettings::fromArray(['security' => ['level' => FormSettings::LEVEL_STRICT]])->security,
                ],
            ],
            'field_widths' => FormField::WIDTHS,
            'hidden_sources' => FormField::HIDDEN_SOURCES,
            'step_indicators' => FormSettings::INDICATORS,
            'submit_target' => FormStep::TARGET_SUBMIT,
            'limits' => [
                'max_steps' => FormSchema::MAX_STEPS,
                'max_fields' => FormSchema::MAX_FIELDS,
                'max_fields_per_step' => FormSchema::MAX_FIELDS_PER_STEP,
                'max_file_bytes' => FormSchema::MAX_FILE_BYTES,
                'default_file_bytes' => FormSchema::DEFAULT_FILE_BYTES,
                'max_files_per_field' => FormSchema::MAX_FILES_PER_FIELD,
            ],
            'reserved_keys' => FormSchema::RESERVED_KEYS,
            'blueprints' => FormBlueprints::catalog(),
        ];
    }

    // ── Writing ────────────────────────────────────────────────

    /** @param array<string, mixed> $payload */
    public function createForm(string $workspaceId, array $payload, ?EventContext $context = null): WebForm
    {
        if ($this->entitlements === null) {
            return $this->createFormRecord($workspaceId, $payload, $context);
        }

        // Counted and created in one transaction, so the form limit holds
        // against two requests arriving together.
        return $this->entitlements->guardLimit(
            \NCanvas\Framework\Platform\Entitlements\EntitledSubject::workspace($workspaceId),
            \NCanvas\Engine\Entitlements\WebEntitlements::FORMS,
            fn (): WebForm => $this->createFormRecord($workspaceId, $payload, $context),
        );
    }

    /** @param array<string, mixed> $payload */
    private function createFormRecord(string $workspaceId, array $payload, ?EventContext $context): WebForm
    {
        $name = $this->requiredString($payload['name'] ?? '', 'web.errors.form_name_required');
        $websiteId = $this->website($workspaceId, $payload['website_id'] ?? null);
        $identifier = $this->uniqueIdentifier($workspaceId, $payload['identifier'] ?? $name, null);
        $blueprint = is_string($payload['blueprint'] ?? null) ? $payload['blueprint'] : null;
        $seed = $blueprint !== null ? FormBlueprints::seed($blueprint) : FormBlueprints::seed('blank');
        $now = $this->now();

        $form = new WebForm(
            id: $this->ids->generate('form'),
            workspaceId: $workspaceId,
            name: $name,
            identifier: $identifier,
            description: $this->nullableString($payload['description'] ?? null),
            status: WebForm::STATUS_DRAFT,
            schema: FormSchema::fromArray($seed['schema']),
            settings: FormSettings::fromArray($seed['settings']),
            actions: FormAction::listFromArray($seed['actions']),
            revision: 1,
            publishedAt: null,
            submissionCount: 0,
            lastSubmissionAt: null,
            metadata: is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [],
            createdAt: $now,
            updatedAt: $now,
            websiteId: $websiteId,
        );

        $created = $this->forms->create($form);
        $this->emit('web.form.created', ['form' => $created->toSummary()], $context, $created->id, 'form');

        return $created;
    }

    /** Rename, describe, re-key a form or give it a website, without touching its definition. */
    /** @param array<string, mixed> $payload */
    public function updateForm(string $workspaceId, string $formId, array $payload, ?EventContext $context = null): WebForm
    {
        $form = $this->getForm($workspaceId, $formId);
        $updates = [];

        if (array_key_exists('name', $payload)) {
            $updates['name'] = $this->requiredString($payload['name'], 'web.errors.form_name_required');
        }
        if (array_key_exists('description', $payload)) {
            $updates['description'] = $this->nullableString($payload['description']);
        }
        if (array_key_exists('identifier', $payload)) {
            $updates['identifier'] = $this->uniqueIdentifier($workspaceId, $payload['identifier'], $formId);
        }
        if (array_key_exists('website_id', $payload)) {
            $updates['website_id'] = $this->website($workspaceId, $payload['website_id']);
        }
        if (array_key_exists('metadata', $payload)) {
            if (!is_array($payload['metadata'])) {
                throw new \InvalidArgumentException('Form metadata must be an object.');
            }
            $updates['metadata_json'] = $payload['metadata'];
        }
        if ($updates === []) {
            return $form;
        }

        $updated = $this->forms->update($formId, $updates);
        $this->emit('web.form.updated', ['form' => $updated->toSummary()], $context, $formId, 'form', array_keys($updates));

        return $updated;
    }

    /**
     * Save the form definition with optimistic concurrency.
     *
     * A "run action" step starts an Action Builder flow, which is
     * installation-wide automation, with what an anonymous visitor typed. So
     * naming a flow the form did not run before takes the saving person's
     * right to start flows (`$mayStartFlows`, asked by the HTTP layer); a
     * caller that passes none (the wizard, a transfer) vouches for itself.
     *
     * @param array<string, mixed> $payload {schema, settings, actions, expected_revision}
     * @param (\Closure(): bool)|null $mayStartFlows
     *
     * @throws \NCanvas\Framework\Auth\AuthorizationException 403 a new flow without the right to start flows
     */
    public function saveDefinition(string $workspaceId, string $formId, array $payload, ?EventContext $context = null, ?\Closure $mayStartFlows = null): WebForm
    {
        $form = $this->getForm($workspaceId, $formId);
        $expected = isset($payload['expected_revision']) ? (int) $payload['expected_revision'] : $form->revision;
        if ($expected !== $form->revision) {
            throw new \NCanvas\Engine\Exceptions\WebArtifactConflictException(\NCanvas\t('web.errors.form_modified_concurrently'));
        }

        $schema = FormSchema::fromArray($payload['schema'] ?? $form->schema->toArray());
        $settings = FormSettings::fromArray($payload['settings'] ?? $form->settings->toArray());
        // Checked against the schema that is being saved with them, not the one
        // on disk: an author who renames the e-mail field and repoints the
        // Reply-To in the same edit is making one consistent change.
        $actions = FormAction::listFromArray(
            $payload['actions'] ?? array_map(static fn (FormAction $a): array => $a->toArray(), $form->actions),
            $schema,
        );

        $updated = $this->forms->update($formId, [
            'schema_json' => $schema->toArray(),
            'settings_json' => $settings->toArray(),
            'actions_json' => array_map(static fn (FormAction $action): array => $action->toArray(), $actions),
            'revision' => $form->revision + 1,
        ]);
        $this->emit('web.form.definition_saved', ['form' => $updated->toSummary()], $context, $formId, 'form', ['schema', 'settings', 'actions']);

        return $updated;
    }

    public function publish(string $workspaceId, string $formId, ?EventContext $context = null): WebForm
    {
        $form = $this->getForm($workspaceId, $formId);
        if ($form->schema->fields() === []) {
            throw UserFacingException::invalid('web.errors.form_needs_field');
        }

        $updated = $this->forms->update($formId, [
            'status' => WebForm::STATUS_PUBLISHED,
            'published_at' => $this->now(),
        ]);
        $this->emit('web.form.published', ['form' => $updated->toSummary()], $context, $formId, 'form');

        return $updated;
    }

    public function unpublish(string $workspaceId, string $formId, ?EventContext $context = null): WebForm
    {
        $this->getForm($workspaceId, $formId);
        $updated = $this->forms->update($formId, ['status' => WebForm::STATUS_DRAFT, 'published_at' => null]);
        $this->emit('web.form.unpublished', ['form' => $updated->toSummary()], $context, $formId, 'form');

        return $updated;
    }

    /**
     * Copy a form, by default to where the original is.
     *
     * With `$home` the copy goes elsewhere: `['website_id' => 'site_…']` is
     * how a website takes a form from the library, `['website_id' => null]`
     * how a website's form is kept in the library. Such a copy carries the
     * original's name; one a website took from the library is published if
     * the library form is, so it can be placed on a page right away.
     *
     * @param array{website_id: ?string}|null $home
     */
    public function duplicate(string $workspaceId, string $formId, ?string $name = null, ?EventContext $context = null, ?array $home = null): WebForm
    {
        // A missing form is a 404 before it is a plan question.
        $source = $this->getForm($workspaceId, $formId);
        $from = $this->websiteOf($source);
        $websiteId = $home === null ? $from : $this->website($workspaceId, $home['website_id']);
        $name = $this->nullableString($name) ?? ($websiteId === $from ? $source->name . ' copy' : $source->name);
        if ($this->entitlements === null) {
            return $this->duplicateRecord($workspaceId, $source, $name, $websiteId, $context);
        }

        // A copy is a new form: counted and created under the same lock as
        // createForm(), so duplicating cannot step past the plan's form limit.
        return $this->entitlements->guardLimit(
            \NCanvas\Framework\Platform\Entitlements\EntitledSubject::workspace($workspaceId),
            \NCanvas\Engine\Entitlements\WebEntitlements::FORMS,
            fn (): WebForm => $this->duplicateRecord($workspaceId, $source, $name, $websiteId, $context),
        );
    }

    private function duplicateRecord(string $workspaceId, WebForm $source, string $newName, ?string $websiteId, ?EventContext $context): WebForm
    {
        $formId = $source->id;
        $now = $this->now();
        $adopted = $websiteId !== null && $this->websiteOf($source) === null;
        // The copy is made by hand, whatever made the original: a website the
        // wizard created takes what carries its stamp along when it is deleted.
        $metadata = array_diff_key($source->metadata, array_flip(['created_by', 'creation_id', 'blueprint', 'design']));
        if ($adopted) {
            $metadata[WebForm::LIBRARY_FORM] = $source->identifier;
        } elseif ($websiteId === null) {
            unset($metadata[WebForm::LIBRARY_FORM]);
        }
        $published = $adopted && $source->isPublished();

        $duplicate = new WebForm(
            id: $this->ids->generate('form'),
            workspaceId: $workspaceId,
            name: $newName,
            identifier: $this->uniqueIdentifier($workspaceId, $newName, null),
            description: $source->description,
            status: $published ? WebForm::STATUS_PUBLISHED : WebForm::STATUS_DRAFT,
            // Re-parsing through the schema regenerates nothing but proves the
            // copy is valid on its own before it is stored.
            schema: FormSchema::fromArray($source->schema->toArray()),
            settings: $source->settings,
            actions: $source->actions,
            revision: 1,
            publishedAt: $published ? $now : null,
            submissionCount: 0,
            lastSubmissionAt: null,
            metadata: $metadata,
            createdAt: $now,
            updatedAt: $now,
            websiteId: $websiteId,
        );

        $created = $this->forms->create($duplicate);
        $this->emit('web.form.duplicated', ['form' => $created->toSummary(), 'source_id' => $formId], $context, $created->id, 'form');

        return $created;
    }

    public function deleteForm(string $workspaceId, string $formId, bool $deleteSubmissions = false, ?EventContext $context = null): void
    {
        $form = $this->getForm($workspaceId, $formId);
        $this->usage->assertDeletable($workspaceId, $formId);

        $submissionCount = $this->submissions->countByForm($formId);
        if ($submissionCount > 0 && !$deleteSubmissions) {
            throw new \NCanvas\Engine\Exceptions\WebArtifactConflictException(
                \NCanvas\t($submissionCount === 1 ? 'web.errors.form_has_submissions.one' : 'web.errors.form_has_submissions.more', ['count' => $submissionCount])
            );
        }

        if ($submissionCount > 0) {
            foreach ($this->submissions->findAllByForm($formId) as $submission) {
                $this->uploads?->deleteAll($formId, $submission->files);
            }
            $this->submissions->deleteByForm($formId);
            $this->uploads?->deleteFormDirectory($formId);
        }

        $this->forms->delete($formId);
        $this->emit('web.form.deleted', ['form_id' => $formId, 'name' => $form->name], $context, $formId, 'form');
    }

    /**
     * Themed, non-submittable preview of a form.
     *
     * Mirrors Component preview: the theme is chosen for the preview only, while
     * published rendering always uses the theme of the page the form appears on.
     * Without a chosen theme the form shows in the one of its website — or of
     * the website named, which is how the library shows a website what a form
     * would look like there.
     *
     * @return array{html: string, css: string, theme_id: ?string}
     */
    public function renderPreview(string $workspaceId, string $formId, ?string $themeId = null, ?string $websiteId = null): array
    {
        $form = $this->getForm($workspaceId, $formId);
        $websiteId = $websiteId !== null ? $this->website($workspaceId, $websiteId) : $this->websiteOf($form);
        $html = (new FormRenderer())->render($form->toRenderable(), ['preview' => true]);

        $definition = WebThemeDefinition::empty();
        $resolvedThemeId = null;
        if ($this->previews !== null) {
            $definition = $this->previews->themeDefinition($workspaceId, $themeId, $websiteId);
            $resolvedThemeId = $themeId;
        } elseif ($this->themes !== null) {
            $theme = $themeId !== null ? $this->themes->findById($themeId) : ($this->themes->findDefaults($workspaceId)[0] ?? null);
            if ($theme !== null && $theme->workspaceId === $workspaceId && $theme->enabled) {
                $definition = $this->fontResolver?->resolve($workspaceId, $theme->definition) ?? $theme->definition;
                $resolvedThemeId = $theme->id;
            }
        }

        $themeCss = ($this->themeCompiler ?? new WebThemeCompiler())->compile($definition)['css'];

        // Form Studio's preview compiles the same way a published page does:
        // the theme's Tailwind variables, the base layer, then exactly the
        // utilities this form uses. There is no form stylesheet to add.
        $tailwind = new \NCanvas\Engine\Tailwind\TailwindCompiler($definition->toTailwindTheme());

        $css = $tailwind->compileStylesheet(\NCanvas\Engine\Tailwind\FormClasses::allClasses()) . $themeCss;

        return [
            'html' => $html,
            // Form Studio frames this preview inside the admin app: theme fonts
            // resolve against the installation like every other preview asset.
            'css' => $this->assetUrls?->resolveCss($css, \NCanvas\Engine\Runtime\InteractionRuntime::CONTEXT_PREVIEW) ?? $css,
            'theme_id' => $resolvedThemeId,
        ];
    }

    /** The preview as a page of its own without anything that runs: the picture a library tile frames. */
    public function renderStill(string $workspaceId, string $formId, ?string $themeId = null, ?string $websiteId = null): string
    {
        $preview = $this->renderPreview($workspaceId, $formId, $themeId, $websiteId);

        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<meta name="robots" content="noindex, nofollow"><style>*,*::before,*::after{box-sizing:border-box}'
            . 'body{margin:0;padding:48px;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;'
            . 'color:var(--nc-colors-text-primary,#1f2937);background:var(--nc-colors-background,#ffffff)}'
            . 'body>*{max-width:720px;margin-inline:auto}</style>'
            . '<style>' . $preview['css'] . '</style></head><body>' . $preview['html'] . '</body></html>';
    }

    // ── Helpers ────────────────────────────────────────────────

    /** The website a form belongs to; null for the library, and once the website is gone. */
    private function websiteOf(WebForm $form): ?string
    {
        return $form->websiteId !== null && isset($this->usage->websiteIds($form->workspaceId)[$form->websiteId]) ? $form->websiteId : null;
    }

    /** A website named by a request: one of this workspace, or none for the library. */
    private function website(string $workspaceId, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $websiteId = is_string($value) ? $value : '';
        if (!isset($this->usage->websiteIds($workspaceId)[$websiteId])) {
            throw UserFacingException::notFound('web.errors.website_not_found', ['id' => $websiteId], 'WEB_WEBSITE_NOT_FOUND');
        }

        return $websiteId;
    }

    private function uniqueIdentifier(string $workspaceId, mixed $value, ?string $ignoreFormId): string
    {
        $identifier = $this->slug((string) (is_scalar($value) ? $value : ''));
        if ($identifier === '') {
            throw new FormSchemaException('A form key is required.');
        }
        $existing = $this->forms->findByIdentifier($workspaceId, $identifier);
        if ($existing !== null && $existing->id !== $ignoreFormId) {
            // Auto-resolving keeps "Create form" a one-click action instead of
            // making the author invent a unique key up front.
            $suffix = 2;
            while ($this->forms->findByIdentifier($workspaceId, $identifier . '-' . $suffix) !== null && $suffix < 500) {
                $suffix++;
            }
            $identifier .= '-' . $suffix;
        }

        return $identifier;
    }

    private function slug(string $value): string
    {
        $slug = strtolower(trim(remove_accents($value, 'de_DE')));
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);

        return trim(mb_substr($slug, 0, 64), '-');
    }

    /** @param array<string, mixed> $payload @param list<string> $changed */
    private function emit(string $event, array $payload, ?EventContext $context, string $entityId, string $entityType, array $changed = []): void
    {
        $this->eventBus?->emit($event, $this->eventPayload($payload, $context, $entityId, $entityType, $changed), $context);
    }

    private function now(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);
    }

    private function requiredString(mixed $value, string $key): string
    {
        $text = trim((string) (is_scalar($value) ? $value : ''));
        if ($text === '') {
            throw UserFacingException::invalid($key);
        }

        return mb_substr($text, 0, 200);
    }

    private function nullableString(mixed $value): ?string
    {
        $text = is_scalar($value) ? trim((string) $value) : '';

        return $text === '' ? null : mb_substr($text, 0, 1000);
    }
}
