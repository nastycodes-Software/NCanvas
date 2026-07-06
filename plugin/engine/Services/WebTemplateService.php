<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Http\UserFacingException;
use NCanvas\Framework\Core\Events\BuildsEventPayloads;
use NCanvas\Framework\Core\Events\EventBusContract;
use NCanvas\Framework\Core\Events\EventContext;
use NCanvas\Engine\Document\ComponentRegistry;
use NCanvas\Engine\Document\ArtifactDocumentPolicy;
use NCanvas\Engine\Document\DocumentCloner;
use NCanvas\Engine\Document\DocumentException;
use NCanvas\Engine\Document\DocumentOperations;
use NCanvas\Engine\Document\PageDocument;
use NCanvas\Engine\Document\TemplateInheritance;
use NCanvas\Engine\Domain\WebTemplate;
use NCanvas\Engine\Forms\FormWorkspaceGuard;
use NCanvas\Engine\Repositories\WebFormRepositoryContract;
use NCanvas\Engine\Repositories\WebPageDocumentRepositoryContract;
use NCanvas\Engine\Repositories\WebTemplateRepositoryContract;
use NCanvas\Engine\Repositories\WebThemeRepositoryContract;
use NCanvas\Engine\Support\IdGenerator;
use NCanvas\Framework\Workspace\WorkspaceContextService;

final class WebTemplateService
{
    use BuildsEventPayloads;

    private readonly DocumentOperations $operations;
    private readonly DocumentCloner $cloner;

    public function __construct(
        private readonly WebTemplateRepositoryContract $templates,
        private readonly IdGenerator $ids,
        private readonly ?EventBusContract $eventBus = null,
        private readonly ?WorkspaceContextService $workspaceContext = null,
        private readonly ?WebPageDocumentRepositoryContract $pageDocuments = null,
        private readonly ?WebComponentResolver $componentResolver = null,
        private readonly ?WebArtifactReferenceService $references = null,
        private readonly ?WebThemeRepositoryContract $themes = null,
        private readonly ?WebArtifactPreviewRenderer $preview = null,
        /** Where the forms a template names are looked up, so it only ever names its own workspace's. */
        private readonly ?WebFormRepositoryContract $forms = null,
    ) {
        $this->operations = new DocumentOperations(new ComponentRegistry(), $ids);
        $this->cloner = new DocumentCloner($ids);
    }

    /**
     * Templates with how much has been started from each, so the overview can
     * show reuse without a request per row.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listTemplates(string $workspaceId): array
    {
        $counts = $this->references?->templateProvenanceCounts($workspaceId) ?? [];

        return array_map(
            static fn (WebTemplate $template): array => [
                ...$template->toArray(),
                'usage_count' => $counts[$template->id] ?? 0,
            ],
            $this->templates->findByWorkspace($workspaceId),
        );
    }

    public function getTemplate(string $workspaceId, string $templateId): WebTemplate
    {
        $template = $this->templates->findById($templateId);
        if ($template === null || $template->workspaceId !== $workspaceId) {
            throw UserFacingException::notFound('web.errors.template_not_found', ['id' => $templateId], 'WEB_TEMPLATE_NOT_FOUND');
        }

        return $template;
    }

    public function findTemplate(string $workspaceId, string $idOrIdentifier): ?WebTemplate
    {
        $byId = $this->templates->findById($idOrIdentifier);
        if ($byId !== null && $byId->workspaceId === $workspaceId) {
            return $byId;
        }

        return $this->templates->findByIdentifier($workspaceId, $idOrIdentifier);
    }

    /** @param array<string, mixed> $payload */
    public function createTemplate(string $workspaceId, array $payload): WebTemplate
    {
        $configuration = array_key_exists('configuration', $payload) && $payload['configuration'] !== []
            ? $this->canonicalConfiguration($payload['configuration'], $workspaceId)
            : $this->emptyConfiguration();
        $now = $this->now();

        $template = new WebTemplate(
            id: $this->ids->generate('tpl'),
            workspaceId: $workspaceId,
            name: $this->requiredString($payload['name'] ?? '', 'web.errors.template_name_required'),
            identifier: $this->requiredString($payload['identifier'] ?? '', 'web.errors.template_identifier_required'),
            description: $this->nullableString($payload['description'] ?? null),
            thumbnailUrl: $this->nullableString($payload['thumbnail_url'] ?? null),
            themeId: $this->themeId($workspaceId, $payload['theme_id'] ?? null),
            configuration: $configuration,
            metadata: is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [],
            revision: 1,
            isDefault: false,
            createdAt: $now,
            updatedAt: $now,
        );

        $created = $this->templates->create($template);
        $this->emit('web.template.created', ['template' => $created->toArray()], null, $created->id, 'template');

        return $created;
    }

    /** @param array<string, mixed> $payload */
    public function updateTemplate(string $workspaceId, string $templateId, array $payload): WebTemplate
    {
        $this->getTemplate($workspaceId, $templateId);
        if (array_key_exists('configuration', $payload)) {
            throw new \InvalidArgumentException('Use the document API to edit visual configuration.');
        }
        $updates = [];
        foreach (['name', 'identifier', 'description', 'thumbnail_url'] as $field) {
            if (array_key_exists($field, $payload)) {
                $updates[$field] = $payload[$field];
            }
        }
        if (array_key_exists('theme_id', $payload)) {
            $updates['theme_id'] = $this->themeId($workspaceId, $payload['theme_id']);
        }
        if (array_key_exists('name', $updates)) {
            $updates['name'] = $this->requiredString($updates['name'], 'web.errors.template_name_required');
        }
        if (array_key_exists('identifier', $updates)) {
            $updates['identifier'] = $this->requiredString($updates['identifier'], 'web.errors.template_identifier_required');
        }
        if (array_key_exists('metadata', $payload)) {
            if (!is_array($payload['metadata'])) {
                throw new \InvalidArgumentException('Template metadata must be an object.');
            }
            $updates['metadata_json'] = $payload['metadata'];
        }

        $updated = $this->templates->update($templateId, $updates);
        $this->emit('web.template.updated', ['template' => $updated->toArray()], null, $templateId, 'template', array_keys($updates));

        return $updated;
    }

    /**
     * Artifacts created from this template, so the Builder can say how far a
     * change does *not* reach before anyone edits or deletes it.
     *
     * @return list<array{type: string, id: string, name: string, status: ?string, website_id: ?string}>
     */
    public function usages(string $workspaceId, string $templateId): array
    {
        $this->getTemplate($workspaceId, $templateId);

        return $this->references?->templateProvenance($workspaceId, $templateId) ?? [];
    }

    /**
     * Deleting a template never touches what was built from it.
     *
     * Because instantiation copies, every Page created from this template already
     * owns its content; all that is lost is the "created from" note.
     */
    public function deleteTemplate(string $workspaceId, string $templateId): void
    {
        $template = $this->getTemplate($workspaceId, $templateId);
        if ($template->isDefault) {
            throw UserFacingException::conflict('web.errors.default_template_undeletable');
        }
        // Delete first: if clearing the notes then fails, pages are left with a
        // pointer to something gone, which the Builder already reads as "a
        // template that no longer exists". Clearing first and failing to delete
        // would instead lose provenance for a template that still exists.
        $this->templates->delete($templateId);
        $this->references?->clearTemplateProvenance($workspaceId, $templateId);
        $this->emit('web.template.deleted', ['template_id' => $templateId], null, $templateId, 'template');
    }

    /** @return array{document: PageDocument, revision: int} */
    public function getDocument(string $workspaceId, string $templateId): array
    {
        $template = $this->getTemplate($workspaceId, $templateId);
        $document = $this->documentFromConfiguration($template->configuration);
        $this->validateDocument($document, $workspaceId);

        return ['document' => $document, 'revision' => $template->revision];
    }

    /**
     * @param array<string, mixed> $document
     * @return array{document: PageDocument, revision: int}
     */
    public function saveDocument(string $workspaceId, string $templateId, array $document, int $expectedRevision): array
    {
        $template = $this->getTemplate($workspaceId, $templateId);
        $pageDocument = PageDocument::fromArray($document);
        $this->validateDocument($pageDocument, $workspaceId);

        $configuration = $template->configuration;
        $configuration['document'] = $pageDocument->toArray();
        FormWorkspaceGuard::assertOwn($this->forms, $configuration['document'], $workspaceId);
        $this->saveConfiguration($template, $configuration, $expectedRevision);

        return ['document' => $pageDocument, 'revision' => $expectedRevision + 1];
    }

    /**
     * The template exactly as a Page created from it would first render.
     *
     * Components are resolved against their current masters, so this is also
     * how an author checks that a Component change still works everywhere the
     * template puts it.
     */
    public function renderPreviewHtml(string $workspaceId, string $templateId, ?string $locale = null): string
    {
        if ($this->preview === null) {
            throw new \RuntimeException('Template preview renderer is not configured.');
        }
        $template = $this->getTemplate($workspaceId, $templateId);
        $document = $this->documentFromConfiguration($template->configuration);
        $this->validateDocument($document, $workspaceId);
        $websiteId = $this->previewWebsiteId($workspaceId, $templateId);
        // Variant classes are merged under the Theme the preview renders with —
        // one Theme for both.
        $theme = $this->preview->themeDefinition($workspaceId, $template->themeId, $websiteId);
        $document = $this->componentResolver?->resolve($document, $workspaceId, $theme->toTailwindTheme()) ?? $document;

        return $this->preview->render(
            $document,
            $workspaceId,
            $template->themeId,
            $template->name,
            WebArtifactPreviewRenderer::placeholderPageContext($template->name),
            \NCanvas\Engine\Runtime\InteractionRuntime::CONTEXT_TEMPLATE_PREVIEW,
            $locale,
            $websiteId,
            theme: $theme,
        );
    }

    /**
     * The website a template previews as — the one it is used by — so bound
     * Components and menus show in the template what they show on the Pages
     * made from it (see WebArtifactPreviewRenderer::websiteFromUsages()).
     */
    public function previewWebsiteId(string $workspaceId, string $templateId): ?string
    {
        return WebArtifactPreviewRenderer::websiteFromUsages($this->usages($workspaceId, $templateId));
    }

    /**
     * The `data.*` scope a template previews with.
     *
     * @return array<string, mixed>
     */
    public function previewDataContext(string $workspaceId, string $templateId): array
    {
        return $this->preview?->dataContext($this->previewWebsiteId($workspaceId, $templateId)) ?? [];
    }

    /**
     * The document a new Page starts with.
     *
     * This is the moment a template applies: what the template puts before the
     * Content placeholder, then the Page's own content, then what it puts after.
     * A new Page has no content yet, so the placeholder simply resolves to
     * nothing — it marks the position, it is not part of it. That is also why it
     * can never reach a published page: no Page document ever contains one.
     */
    public function cloneDocumentForInstantiation(string $workspaceId, string $templateId): PageDocument
    {
        $template = $this->getTemplate($workspaceId, $templateId);
        $source = $this->documentFromConfiguration($template->configuration);
        $this->validateDocument($source, $workspaceId);
        // Every node the Page receives remembers which template node it stands
        // for and what that node looked like, so the Page keeps inheriting
        // from the template instead of owning a copy (TemplateInheritance).
        $clone = $this->cloner->clone(TemplateInheritance::stampTemplate($source, $template->id));
        $clone = $clone->withRoot($clone->root->withChildren(array_values(array_filter(
            $clone->root->children,
            static fn ($child): bool => $child->type !== ArtifactDocumentPolicy::TEMPLATE_CONTENT_TYPE,
        ))));
        $this->operations->validate($clone);
        ArtifactDocumentPolicy::assertPageOrTemplate($clone);

        return $clone;
    }

    public function duplicateTemplate(string $workspaceId, string $templateId): WebTemplate
    {
        $template = $this->getTemplate($workspaceId, $templateId);
        return $this->createTemplate($workspaceId, [
            'name' => $template->name . ' (Copy)',
            'identifier' => $template->identifier . '-copy-' . bin2hex(random_bytes(4)),
            'description' => $template->description,
            'thumbnail_url' => $template->thumbnailUrl,
            'theme_id' => $template->themeId,
            'configuration' => $template->configuration,
            'metadata' => $template->metadata,
        ]);
    }

    /** @return array<string, mixed> */
    public function exportTemplate(string $workspaceId, string $templateId): array
    {
        $template = $this->getTemplate($workspaceId, $templateId);
        return [
            'format' => 'ncanvas-template',
            'version' => '2.0.0',
            'template' => [
                'name' => $template->name,
                'identifier' => $template->identifier,
                'description' => $template->description,
                'thumbnail_url' => $template->thumbnailUrl,
                'theme_id' => $template->themeId,
                'configuration' => $template->configuration,
                'metadata' => $template->metadata,
            ],
        ];
    }

    /** @param array<string, mixed> $data */
    public function importTemplate(string $workspaceId, array $data): WebTemplate
    {
        $template = $data['template'] ?? $data;
        if (!is_array($template)) {
            throw new \InvalidArgumentException('Imported template must be an object.');
        }

        return $this->createTemplate($workspaceId, $template);
    }

    /** @param array<string, mixed> $configuration */
    private function saveConfiguration(WebTemplate $template, array $configuration, int $expectedRevision): void
    {
        if ($template->revision !== $expectedRevision
            || !$this->templates->saveConfiguration($template->workspaceId, $template->id, $configuration, $expectedRevision)) {
            throw new DocumentException(\NCanvas\t('web.errors.template_modified_concurrently', ['expected' => $expectedRevision]));
        }
    }

    /** @param array<string, mixed> $configuration */
    private function documentFromConfiguration(array $configuration): PageDocument
    {
        if (!is_array($configuration['document'] ?? null)) {
            throw new DocumentException('Template configuration requires a document.');
        }

        return PageDocument::fromArray($configuration['document']);
    }

    private function validateDocument(PageDocument $document, ?string $workspaceId = null): void
    {
        if ($workspaceId !== null) {
            $this->componentResolver?->resolve($document, $workspaceId);
            // A template is used by many websites, so it may only carry files
            // that belong to all of them.
        }
        $this->operations->validate($document);
        ArtifactDocumentPolicy::assertTemplate($document);
    }

    /** @return array<string, mixed> */
    private function emptyConfiguration(): array
    {
        $document = PageDocument::empty($this->ids->generate('node'));
        $this->validateDocument($document);

        return ['document' => $document->toArray()];
    }

    /** @return array<string, mixed> */
    private function canonicalConfiguration(mixed $configuration, string $workspaceId): array
    {
        if (!is_array($configuration)) {
            throw new \InvalidArgumentException('Template configuration must be an object.');
        }

        $document = $this->documentFromConfiguration($configuration);
        $this->validateDocument($document, $workspaceId);
        // Written as a new template (created, duplicated, imported): its forms are this workspace's.
        $canonical = ['document' => $document->toArray()];
        FormWorkspaceGuard::assertOwn($this->forms, $canonical, $workspaceId);

        return $canonical;
    }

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
        $value = trim((string) $value);
        if ($value === '') {
            throw UserFacingException::invalid($key);
        }

        return $value;
    }

    private function nullableString(mixed $value): ?string
    {
        $value = isset($value) ? trim((string) $value) : '';
        return $value !== '' ? $value : null;
    }

    private function themeId(string $workspaceId, mixed $value): ?string
    {
        $themeId = $this->nullableString($value);
        if ($themeId === null) return null;
        $theme = $this->themes?->findById($themeId);
        if ($theme === null || $theme->workspaceId !== $workspaceId || !$theme->enabled) {
            throw UserFacingException::invalid('web.errors.theme_not_found_or_disabled', ['id' => $themeId]);
        }
        return $themeId;
    }
}
