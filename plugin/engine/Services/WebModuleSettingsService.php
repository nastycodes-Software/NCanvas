<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Core\Events\BuildsEventPayloads;
use NCanvas\Framework\Core\Events\EventBusContract;
use NCanvas\Framework\Core\Events\EventContext;
use NCanvas\Framework\Http\UserFacingException;
use NCanvas\Engine\Repositories\WebModuleSettingsRepositoryContract;

/**
 * The Web module's workspace-wide settings.
 *
 * Only settings that something in the module actually reads live here; a
 * value nobody consumes is not a setting but a promise. Today that is the
 * set of defaults a new website starts with (`WebsiteService::createWebsite`
 * reads them when the creating request names no value of its own). The
 * document is validated key by key, so a stored setting is always one the
 * module knows how to apply.
 */
final class WebModuleSettingsService
{
    use BuildsEventPayloads;

    /** @var array<string, mixed> */
    public const DEFAULTS = [
        'website_defaults' => [
            'default_language' => 'en',
            'supported_languages' => ['en'],
            'seo_indexing' => true,
        ],
        // Where a deployed site reaches this installation for its cart,
        // checkout and analytics. Empty means APP_URL — the installation's own
        // address — which is right unless a proxy or a second hostname stands
        // in front of the API.
        'runtime' => [
            'public_url' => '',
        ],
    ];

    private const MAX_LANGUAGES = 20;

    public function __construct(
        private readonly WebModuleSettingsRepositoryContract $settings,
        private readonly ?EventBusContract $eventBus = null,
    ) {
    }

    /**
     * The effective settings: what was saved, completed by the defaults.
     *
     * @return array<string, mixed>
     */
    public function get(string $workspaceId): array
    {
        return $this->merge(self::DEFAULTS, $this->settings->get($workspaceId));
    }

    /**
     * What a new website starts with when its creator says nothing else.
     *
     * @return array{default_language: string, supported_languages: list<string>, seo_indexing: bool}
     */
    public function websiteDefaults(string $workspaceId): array
    {
        /** @var array{default_language: string, supported_languages: list<string>, seo_indexing: bool} $defaults */
        $defaults = $this->get($workspaceId)['website_defaults'];

        return $defaults;
    }

    /**
     * Validate and store a (partial) settings document; unknown keys are refused
     * rather than stored, because nothing would ever read them.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed> the effective settings after the update
     */
    public function update(string $workspaceId, array $payload, ?EventContext $context = null): array
    {
        $current = $this->get($workspaceId);
        $changed = [];

        foreach ($payload as $section => $values) {
            if (!array_key_exists($section, self::DEFAULTS)) {
                throw UserFacingException::invalid('web.errors.settings_unknown_section', ['section' => (string) $section], 'WEB_SETTINGS_UNKNOWN_SECTION');
            }
            if (!is_array($values)) {
                throw UserFacingException::invalid('web.errors.settings_section_object', ['section' => (string) $section], 'WEB_SETTINGS_INVALID');
            }
            $current[$section] = match ($section) {
                'website_defaults' => $this->validateWebsiteDefaults($values, $current['website_defaults']),
                'runtime' => $this->validateRuntime($values, $current['runtime']),
            };
            $changed[] = (string) $section;
        }

        $this->settings->save($workspaceId, $current);
        $this->eventBus?->emit(
            'web.settings.updated',
            $this->eventPayload(['workspace_id' => $workspaceId, 'sections' => $changed], $context, $workspaceId, 'workspace', $changed),
            $context,
        );

        return $current;
    }

    /**
     * @param array<string, mixed> $values
     * @param array<string, mixed> $current
     * @return array{default_language: string, supported_languages: list<string>, seo_indexing: bool}
     */
    private function validateWebsiteDefaults(array $values, array $current): array
    {
        $defaultLanguage = array_key_exists('default_language', $values)
            ? $this->languageCode($values['default_language'])
            : (string) $current['default_language'];

        $supported = $current['supported_languages'];
        if (array_key_exists('supported_languages', $values)) {
            $raw = $values['supported_languages'];
            if (is_string($raw)) {
                $raw = array_map('trim', explode(',', $raw));
            }
            if (!is_array($raw)) {
                throw UserFacingException::invalid('web.errors.settings_languages_list', [], 'WEB_SETTINGS_INVALID');
            }
            $supported = [];
            foreach ($raw as $entry) {
                if (!is_string($entry) || trim($entry) === '') {
                    continue;
                }
                $code = $this->languageCode($entry);
                if (!in_array($code, $supported, true)) {
                    $supported[] = $code;
                }
            }
            if (count($supported) > self::MAX_LANGUAGES) {
                throw UserFacingException::invalid('web.errors.settings_too_many_languages', ['max' => self::MAX_LANGUAGES], 'WEB_SETTINGS_INVALID');
            }
        }

        // The default language is always one of the supported ones, and the
        // first: that is the order the renderer falls back in.
        $supported = array_values(array_unique([$defaultLanguage, ...array_filter($supported, static fn (string $code): bool => $code !== $defaultLanguage)]));

        $seoIndexing = array_key_exists('seo_indexing', $values)
            ? filter_var($values['seo_indexing'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
            : (bool) $current['seo_indexing'];
        if ($seoIndexing === null) {
            throw UserFacingException::invalid('web.errors.settings_boolean', ['field' => 'seo_indexing'], 'WEB_SETTINGS_INVALID');
        }

        return [
            'default_language' => $defaultLanguage,
            'supported_languages' => $supported,
            'seo_indexing' => $seoIndexing,
        ];
    }

    /**
     * @param array<string, mixed> $values
     * @param array<string, mixed> $current
     * @return array{public_url: string}
     */
    private function validateRuntime(array $values, array $current): array
    {
        $url = array_key_exists('public_url', $values) ? trim((string) $values['public_url']) : (string) $current['public_url'];
        if ($url !== '') {
            $parts = wp_parse_url($url);
            if (!is_array($parts) || !isset($parts['scheme'], $parts['host']) || !in_array(strtolower($parts['scheme']), ['http', 'https'], true) || isset($parts['query']) || isset($parts['fragment'])) {
                throw UserFacingException::invalid('web.errors.settings_runtime_url', [], 'WEB_SETTINGS_INVALID');
            }
            $url = rtrim($url, '/');
        }

        return ['public_url' => $url];
    }

    /**
     * A language tag as the websites store it: a lower-case primary subtag,
     * optionally followed by region or script subtags (`de`, `de-CH`, `zh-Hant`).
     */
    private function languageCode(mixed $value): string
    {
        $code = trim((string) $value);
        if (preg_match('/^[A-Za-z]{2,3}(-[A-Za-z0-9]{2,8})*$/', $code) !== 1) {
            throw UserFacingException::invalid('web.errors.settings_language_code', ['value' => $code], 'WEB_SETTINGS_INVALID');
        }
        $parts = explode('-', $code);
        $parts[0] = strtolower($parts[0]);

        return implode('-', $parts);
    }

    /**
     * @param array<string, mixed> $defaults
     * @param array<string, mixed> $stored
     * @return array<string, mixed>
     */
    private function merge(array $defaults, array $stored): array
    {
        $result = $defaults;
        foreach ($defaults as $section => $values) {
            $saved = $stored[$section] ?? null;
            if (!is_array($saved)) {
                continue;
            }
            foreach ($values as $key => $default) {
                if (array_key_exists($key, $saved)) {
                    $result[$section][$key] = is_array($default) ? array_values((array) $saved[$key]) : $saved[$key];
                }
            }
        }

        return $result;
    }
}
