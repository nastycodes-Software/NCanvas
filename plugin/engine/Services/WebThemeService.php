<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Http\UserFacingException;
use NCanvas\Framework\Core\Events\BuildsEventPayloads;
use NCanvas\Framework\Core\Events\EventBusContract;
use NCanvas\Framework\Core\Events\EventContext;
use NCanvas\Engine\Domain\WebTheme;
use NCanvas\Engine\Domain\WebThemeDefinition;
use NCanvas\Engine\Domain\WebWebsiteTheme;
use NCanvas\Engine\Repositories\WebThemeRepositoryContract;
use NCanvas\Engine\Repositories\WebWebsiteThemeRepositoryContract;
use NCanvas\Engine\Repositories\WebsiteRepositoryContract;
use NCanvas\Engine\Support\IdGenerator;

final class WebThemeService
{
    use BuildsEventPayloads;

    public function __construct(
        private readonly WebThemeRepositoryContract $themes,
        private readonly WebWebsiteThemeRepositoryContract $websiteThemes,
        private readonly IdGenerator $ids,
        private readonly WebsiteRepositoryContract $websites,
        private readonly ?EventBusContract $eventBus = null,
        private readonly ?WebThemeFontResolver $fontResolver = null,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function listThemes(string $workspaceId): array
    {
        return array_map(fn (WebTheme $theme): array => $this->presentTheme($workspaceId, $theme), $this->themes->findByWorkspace($workspaceId));
    }

    /** @return array<string, mixed> */
    public function presentTheme(string $workspaceId, WebTheme $theme): array
    {
        if ($theme->workspaceId !== $workspaceId) {
            throw UserFacingException::notFound('web.errors.theme_not_found', ['id' => $theme->id], 'WEB_THEME_NOT_FOUND');
        }
        $presented = $theme->toArray();
        $resolved = $this->fontResolver?->resolve($workspaceId, $theme->definition) ?? $theme->definition;
        $presented['resolved_definition'] = $resolved->toArray();
        return $presented;
    }

    public function getTheme(string $workspaceId, string $themeId): WebTheme
    {
        $theme = $this->themes->findById($themeId);
        if ($theme === null || $theme->workspaceId !== $workspaceId) {
            throw UserFacingException::notFound('web.errors.theme_not_found', ['id' => $themeId], 'WEB_THEME_NOT_FOUND');
        }
        return $theme;
    }

    /** @param array<string, mixed> $payload */
    public function createTheme(string $workspaceId, array $payload, ?EventContext $context = null): WebTheme
    {
        $this->assertNoLegacyContract($payload);
        $name = $this->requiredString($payload['name'] ?? '', 'web.errors.theme_name_required');
        $identifier = $this->identifier($payload['identifier'] ?? null, $name);
        if ($this->themes->findByIdentifier($workspaceId, $identifier) !== null) {
            throw UserFacingException::conflict('web.errors.theme_identifier_taken', ['identifier' => $identifier], 'WEB_IDENTIFIER_TAKEN');
        }
        if (!is_array($payload['definition'] ?? null)) {
            throw new \InvalidArgumentException('Theme definition is required and must be an object.');
        }

        $theme = new WebTheme(
            id: $this->ids->generate('theme'),
            workspaceId: $workspaceId,
            name: $name,
            identifier: $identifier,
            description: $this->nullableString($payload['description'] ?? null),
            thumbnailUrl: $this->nullableString($payload['thumbnail_url'] ?? null),
            version: (string) ($payload['version'] ?? '1.0.0'),
            definition: WebThemeDefinition::fromArray($payload['definition']),
            isDefault: (bool) ($payload['is_default'] ?? false),
            enabled: (bool) ($payload['enabled'] ?? true),
            metadata: is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [],
            createdAt: $this->now(),
            updatedAt: null,
        );
        $created = $this->themes->create($theme);
        $this->emit('web.theme.created', ['theme' => $created->toArray()], $context, $created->id, 'theme');
        return $created;
    }

    /** @param array<string, mixed> $payload */
    public function updateTheme(string $workspaceId, string $themeId, array $payload, ?EventContext $context = null): WebTheme
    {
        $this->assertNoLegacyContract($payload);
        $theme = $this->getTheme($workspaceId, $themeId);
        $updates = [];
        foreach (['name', 'description', 'thumbnail_url', 'version'] as $field) {
            if (array_key_exists($field, $payload)) $updates[$field] = $payload[$field];
        }
        if (array_key_exists('definition', $payload)) {
            if (!is_array($payload['definition'])) throw new \InvalidArgumentException('Theme definition must be an object.');
            $updates['definition_json'] = WebThemeDefinition::fromArray($payload['definition'])->toArray();
        }
        if (array_key_exists('metadata', $payload)) {
            if (!is_array($payload['metadata'])) throw new \InvalidArgumentException('Theme metadata must be an object.');
            $updates['metadata_json'] = $payload['metadata'];
        }
        $updated = $this->themes->update($theme->id, $updates);
        $this->emit('web.theme.updated', ['theme' => $updated->toArray()], $context, $themeId, 'theme', array_keys($updates));
        return $updated;
    }

    public function deleteTheme(string $workspaceId, string $themeId, ?EventContext $context = null): void
    {
        $theme = $this->getTheme($workspaceId, $themeId);
        $usageCount = $this->themes->countByTheme($themeId);
        if ($usageCount > 0) throw UserFacingException::conflict($usageCount === 1 ? 'web.errors.theme_in_use.one' : 'web.errors.theme_in_use.more', ['name' => $theme->name, 'count' => $usageCount]);
        $this->themes->delete($themeId);
        $this->emit('web.theme.deleted', ['theme_id' => $themeId], $context, $themeId, 'theme');
    }

    public function setDefault(string $workspaceId, string $themeId, ?EventContext $context = null): void
    {
        $this->getTheme($workspaceId, $themeId);
        $this->themes->setDefault($themeId);
        $this->emit('web.theme.set_default', ['theme_id' => $themeId], $context, $themeId, 'theme');
    }

    public function toggleEnabled(string $workspaceId, string $themeId, ?EventContext $context = null): WebTheme
    {
        $theme = $this->getTheme($workspaceId, $themeId);
        $updated = $this->themes->update($themeId, ['enabled' => !$theme->enabled]);
        $this->emit('web.theme.updated', ['theme' => $updated->toArray()], $context, $themeId, 'theme', ['enabled']);
        return $updated;
    }

    /** @return list<array<string, mixed>> */
    public function listEnabledThemes(string $workspaceId): array
    {
        return array_map(fn (WebTheme $theme): array => $this->presentTheme($workspaceId, $theme), $this->themes->findEnabled($workspaceId));
    }

    /** @return array<string, mixed> */
    public function exportTheme(string $workspaceId, string $themeId): array
    {
        return ['format' => 'ncanvas-theme', 'version' => '2.0.0', 'theme' => $this->getTheme($workspaceId, $themeId)->toArray()];
    }

    /** @param array<string, mixed> $payload */
    public function importTheme(string $workspaceId, array $payload, ?EventContext $context = null): WebTheme
    {
        if (!is_array($payload['theme'] ?? null)) throw new \InvalidArgumentException('Invalid theme package: missing theme data.');
        $data = $payload['theme'];
        unset($data['id'], $data['workspace_id'], $data['created_at'], $data['updated_at'], $data['deleted_at']);
        $data['is_default'] = false;
        return $this->createTheme($workspaceId, $data, $context);
    }

    /** @param array<string, mixed> $overrides */
    public function applyTheme(string $websiteId, string $workspaceId, string $themeId, array $overrides = [], ?EventContext $context = null): WebWebsiteTheme
    {
        $theme = $this->getTheme($workspaceId, $themeId);
        $website = $this->websites->findById($websiteId);
        if ($website === null || $website->workspaceId !== $workspaceId) {
            throw UserFacingException::notFound('web.errors.website_not_found', ['id' => $websiteId], 'WEB_WEBSITE_NOT_FOUND');
        }
        $effectivePatch = $this->normalizeOverride($theme->definition, $overrides);
        $existing = $this->websiteThemes->findByWebsite($websiteId);
        if ($existing !== null) {
            if ($existing->workspaceId !== $workspaceId) {
                throw new \RuntimeException('Website theme assignment is outside the requested workspace.');
            }
            $updated = $this->websiteThemes->update($existing->id, ['theme_id' => $themeId, 'overrides_json' => $effectivePatch]);
            $this->emit('web.website_theme.updated', ['website_theme' => $updated->toArray()], $context, $updated->id, 'website_theme');
            return $updated;
        }
        $created = $this->websiteThemes->create(new WebWebsiteTheme(
            id: $this->ids->generate('wtheme'), websiteId: $websiteId, workspaceId: $workspaceId,
            themeId: $themeId, overrides: $effectivePatch, metadata: [], createdAt: $this->now(), updatedAt: null,
        ));
        $this->emit('web.website_theme.created', ['website_theme' => $created->toArray()], $context, $created->id, 'website_theme');
        return $created;
    }

    public function getWebsiteTheme(string $websiteId, string $workspaceId): ?WebWebsiteTheme
    {
        $websiteTheme = $this->websiteThemeInWorkspace($websiteId, $workspaceId);
        if ($websiteTheme !== null) $this->themeInWorkspace($websiteTheme->themeId, $workspaceId);
        return $websiteTheme;
    }

    /** @param array<string, mixed> $overrides */
    public function updateWebsiteTheme(string $websiteId, string $workspaceId, array $overrides, ?EventContext $context = null): WebWebsiteTheme
    {
        $websiteTheme = $this->websiteThemeInWorkspace($websiteId, $workspaceId);
        if ($websiteTheme === null) throw UserFacingException::notFound('web.errors.website_no_theme', ['id' => $websiteId]);
        $theme = $this->themeInWorkspace($websiteTheme->themeId, $workspaceId);
        $normalized = $this->normalizeOverride($theme->definition, $overrides);
        $updated = $this->websiteThemes->update($websiteTheme->id, ['overrides_json' => $normalized]);
        $this->emit('web.website_theme.updated', ['website_theme' => $updated->toArray()], $context, $updated->id, 'website_theme');
        return $updated;
    }

    /** @return array<string, mixed> */
    public function getEffectiveStyles(string $websiteId, string $workspaceId): array
    {
        $websiteTheme = $this->websiteThemeInWorkspace($websiteId, $workspaceId);
        if ($websiteTheme === null) return [];
        $theme = $this->themeInWorkspace($websiteTheme->themeId, $workspaceId);
        $definition = $theme->definition->withOverride($websiteTheme->overrides);
        $definition = $this->fontResolver?->resolve($workspaceId, $definition) ?? $definition;
        return [
            'theme_id' => $theme->id,
            'theme_name' => $theme->name,
            'definition' => $definition->toArray(),
        ];
    }

    public function seedDefaultThemes(string $workspaceId, ?EventContext $context = null): void
    {
        if ($this->themes->findByIdentifier($workspaceId, 'default') === null) {
            $this->createTheme($workspaceId, [
                'name' => 'Default', 'identifier' => 'default', 'description' => 'The default theme.',
                'is_default' => true, 'metadata' => ['built_in' => true], 'definition' => $this->defaultDefinition(),
            ], $context);
        }
        $this->emit('web.themes.seeded', ['workspace_id' => $workspaceId], $context, $workspaceId, 'workspace');
    }

    /** @return array<string, mixed> */
    private function defaultDefinition(): array
    {
        return [
            'schema_version' => 1,
            'tokens' => [
                'color.background' => ['type' => 'color', 'value' => '#ffffff'],
                'color.surface' => ['type' => 'color', 'value' => '#f8fafc'],
                'color.text.primary' => ['type' => 'color', 'value' => '#0f172a'],
                'color.primary' => ['type' => 'color', 'value' => '#2563eb'],
                'font.body' => ['type' => 'font_family', 'value' => 'Inter, system-ui, sans-serif'],
                'font.heading' => ['type' => 'font_family', 'value' => ['token' => 'font.body']],
                'font.weight.normal' => ['type' => 'font_weight', 'value' => 400],
                'font.weight.bold' => ['type' => 'font_weight', 'value' => 700],
                'font.size.body' => ['type' => 'font_size', 'value' => '1rem'],
                'font.line.body' => ['type' => 'line_height', 'value' => '1.5'],
                'spacing.unit' => ['type' => 'spacing', 'value' => '0.25rem'],
                'sizing.container' => ['type' => 'sizing', 'value' => '80rem'],
                'border.default' => ['type' => 'border', 'value' => '1px solid #e2e8f0'],
                'radius.default' => ['type' => 'radius', 'value' => '0.5rem'],
                'shadow.default' => ['type' => 'shadow', 'value' => '0 4px 6px -1px rgba(0, 0, 0, 0.1)'],
                'effect.transition' => ['type' => 'effect', 'value' => '150ms ease'],
                'breakpoint.mobile' => ['type' => 'breakpoint', 'value' => '640px'],
                'layout.flow' => ['type' => 'layout', 'value' => 'block'],
                'custom.focus' => ['type' => 'custom', 'value' => '2px'],
            ],
            'font_sources' => [['family' => 'Inter', 'source' => 'system', 'weight' => '400', 'style' => 'normal', 'display' => 'swap']],
            'text_styles' => [
                'body' => ['color' => ['token' => 'color.text.primary'], 'font-family' => ['token' => 'font.body'], 'font-size' => ['token' => 'font.size.body'], 'line-height' => ['token' => 'font.line.body']],
                'heading' => ['font-family' => ['token' => 'font.heading'], 'font-weight' => ['token' => 'font.weight.bold']],
            ],
            'global_rules' => [[
                'selector' => ['target' => ['type' => 'semantic_tag', 'tag' => 'body'], 'relation' => 'self', 'position' => 'none', 'state' => 'none'],
                'declarations' => ['background-color' => ['token' => 'color.background'], 'color' => ['token' => 'color.text.primary'], 'font-family' => ['token' => 'font.body']],
            ]],
            'breakpoints' => ['mobile' => 640, 'tablet' => 1024],
        ];
    }

    /** @param array<string, mixed> $requested @return array<string, mixed> */
    private function normalizeOverride(WebThemeDefinition $base, array $requested): array
    {
        $effective = $base->withOverride($requested)->toArray();
        $patch = [];
        foreach (['tokens', 'text_styles', 'breakpoints'] as $field) {
            if (!isset($requested[$field]) || !is_array($requested[$field])) continue;
            foreach (array_keys($requested[$field]) as $name) {
                if (is_string($name) && isset($effective[$field][$name])) $patch[$field][$name] = $effective[$field][$name];
            }
            if (($patch[$field] ?? []) !== []) ksort($patch[$field], SORT_STRING);
        }
        foreach (['font_sources', 'global_rules'] as $field) {
            if (array_key_exists($field, $requested)) $patch[$field] = $effective[$field];
        }
        return $patch;
    }

    private function websiteThemeInWorkspace(string $websiteId, string $workspaceId): ?WebWebsiteTheme
    {
        $website = $this->websites->findById($websiteId);
        if ($website === null || $website->workspaceId !== $workspaceId) {
            throw UserFacingException::notFound('web.errors.website_not_found', ['id' => $websiteId], 'WEB_WEBSITE_NOT_FOUND');
        }
        $websiteTheme = $this->websiteThemes->findByWebsite($websiteId);
        if ($websiteTheme !== null && $websiteTheme->workspaceId !== $workspaceId) {
            throw new \RuntimeException('Website theme assignment is outside the requested workspace.');
        }
        return $websiteTheme;
    }

    private function themeInWorkspace(string $themeId, string $workspaceId): WebTheme
    {
        $theme = $this->themes->findById($themeId);
        if ($theme === null || $theme->workspaceId !== $workspaceId) {
            throw UserFacingException::notFound('web.errors.theme_not_found', ['id' => $themeId], 'WEB_THEME_NOT_FOUND');
        }
        return $theme;
    }

    private function identifier(mixed $value, string $fallback): string
    {
        $raw = is_string($value) && trim($value) !== '' ? $value : $fallback;
        $identifier = strtolower(trim((string) preg_replace('/[^A-Za-z0-9-]+/', '-', $raw), '-'));
        if ($identifier === '') throw UserFacingException::invalid('web.errors.theme_identifier_required');
        return $identifier;
    }

    /** @param array<string, mixed> $payload */
    private function assertNoLegacyContract(array $payload): void
    {
        foreach (['styles', 'typography', 'tokens', 'configuration'] as $field) {
            if (array_key_exists($field, $payload)) {
                throw new \InvalidArgumentException("Legacy theme field [{$field}] is not supported; use definition.");
            }
        }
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
        if ($value === '') throw UserFacingException::invalid($key);
        return $value;
    }

    private function nullableString(mixed $value): ?string
    {
        $value = isset($value) ? trim((string) $value) : '';
        return $value !== '' ? $value : null;
    }
}
