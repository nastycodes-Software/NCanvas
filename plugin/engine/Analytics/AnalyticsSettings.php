<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Analytics;

use NCanvas\Framework\Http\UserFacingException;

/**
 * What a website records, under which consent, and for how long.
 *
 * The policy is the contract between the consent runtime and the
 * analytics runtime: each capability names the consent category it needs
 * (`necessary` means none — the capability runs without asking, because
 * it stores nothing that identifies a person), or is `off`. The runtime
 * on the page reads exactly this document and does nothing a category
 * does not allow; the ingest endpoint refuses what the policy does not
 * record, so a tampered runtime cannot widen it.
 */
final class AnalyticsSettings
{
    public const CAPABILITIES = ['analytics', 'behavior', 'replay'];
    public const CATEGORIES = ['necessary', 'analytics', 'behavior', 'replay', 'marketing'];

    /** @var array<string, mixed> */
    public const DEFAULTS = [
        'policy' => [
            /** Pageviews, sessions, referrers, devices: cookieless, hashed, daily-rotating. */
            'analytics' => 'necessary',
            /** Scroll depth, clicks, forms, rage clicks: needs the visitor's word. */
            'behavior' => 'consent',
            /** Session replay: off until an operator turns it on, and then consent. */
            'replay' => 'off',
        ],
        'retention' => [
            'events_days' => 90,
            'sessions_days' => 365,
            'daily_days' => 1095,
            'replays_days' => 30,
        ],
        'sampling' => [
            'behavior_percent' => 100,
            'replay_percent' => 10,
        ],
        'environments' => ['production'],
        'exclusions' => [
            'paths' => [],
            'hostnames' => [],
        ],
        'replay' => [
            'mask_all_inputs' => true,
            'mask_text' => false,
            'block_selectors' => [],
            'max_minutes' => 20,
        ],
        'respect_dnt' => true,
        'track_outbound' => true,
        'track_downloads' => true,
        'track_404' => true,
        'track_forms' => true,
    ];

    /** @param array<string, mixed> $values */
    private function __construct(public readonly array $values)
    {
    }

    public static function defaults(): self
    {
        return new self(self::DEFAULTS);
    }

    /** @param array<string, mixed> $stored */
    public static function fromArray(array $stored): self
    {
        $values = self::DEFAULTS;
        foreach ($stored as $key => $value) {
            if (!array_key_exists($key, $values)) {
                continue;
            }
            $values[$key] = is_array($values[$key]) && is_array($value) && !array_is_list($values[$key]) ? array_replace($values[$key], $value) : $value;
        }

        return new self($values);
    }

    /** @param array<string, mixed> $payload */
    public function with(array $payload): self
    {
        $values = $this->values;
        foreach ($payload as $key => $incoming) {
            switch ($key) {
                case 'policy':
                    if (!is_array($incoming)) {
                        throw UserFacingException::invalid('web.errors.settings_section_object', ['section' => 'policy'], 'WEB_ANALYTICS_SETTINGS_INVALID');
                    }
                    foreach (self::CAPABILITIES as $capability) {
                        if (array_key_exists($capability, $incoming)) {
                            $mode = (string) $incoming[$capability];
                            $allowed = $capability === 'analytics' ? ['necessary', 'consent', 'off'] : ($capability === 'replay' ? ['off', 'consent'] : ['off', 'consent', 'necessary']);
                            if (!in_array($mode, $allowed, true)) {
                                throw UserFacingException::invalid('web.errors.analytics_policy_invalid', ['capability' => $capability], 'WEB_ANALYTICS_SETTINGS_INVALID');
                            }
                            $values['policy'][$capability] = $mode;
                        }
                    }
                    break;
                case 'retention':
                    if (!is_array($incoming)) {
                        throw UserFacingException::invalid('web.errors.settings_section_object', ['section' => 'retention'], 'WEB_ANALYTICS_SETTINGS_INVALID');
                    }
                    foreach (['events_days' => [1, 3650], 'sessions_days' => [1, 3650], 'daily_days' => [30, 3650], 'replays_days' => [1, 365]] as $field => [$min, $max]) {
                        if (array_key_exists($field, $incoming)) {
                            $days = (int) $incoming[$field];
                            if ($days < $min || $days > $max) {
                                throw UserFacingException::invalid('web.errors.shop_setting_range', ['setting' => $field, 'min' => $min, 'max' => $max], 'WEB_ANALYTICS_SETTINGS_INVALID');
                            }
                            $values['retention'][$field] = $days;
                        }
                    }
                    break;
                case 'sampling':
                    if (!is_array($incoming)) {
                        throw UserFacingException::invalid('web.errors.settings_section_object', ['section' => 'sampling'], 'WEB_ANALYTICS_SETTINGS_INVALID');
                    }
                    foreach (['behavior_percent', 'replay_percent'] as $field) {
                        if (array_key_exists($field, $incoming)) {
                            $percent = (int) $incoming[$field];
                            if ($percent < 0 || $percent > 100) {
                                throw UserFacingException::invalid('web.errors.shop_setting_range', ['setting' => $field, 'min' => 0, 'max' => 100], 'WEB_ANALYTICS_SETTINGS_INVALID');
                            }
                            $values['sampling'][$field] = $percent;
                        }
                    }
                    break;
                case 'environments':
                    $list = is_string($incoming) ? explode(',', $incoming) : (array) $incoming;
                    $environments = [];
                    foreach ($list as $environment) {
                        $environment = trim((string) $environment);
                        if (in_array($environment, ['production', 'staging', 'preview'], true)) {
                            $environments[$environment] = true;
                        }
                    }
                    if ($environments === []) {
                        throw UserFacingException::invalid('web.errors.analytics_environments_required', [], 'WEB_ANALYTICS_SETTINGS_INVALID');
                    }
                    $values['environments'] = array_keys($environments);
                    break;
                case 'exclusions':
                    if (!is_array($incoming)) {
                        throw UserFacingException::invalid('web.errors.settings_section_object', ['section' => 'exclusions'], 'WEB_ANALYTICS_SETTINGS_INVALID');
                    }
                    foreach (['paths', 'hostnames'] as $field) {
                        if (array_key_exists($field, $incoming)) {
                            $raw = is_string($incoming[$field]) ? preg_split('/[\n,]/', $incoming[$field]) ?: [] : (array) $incoming[$field];
                            $values['exclusions'][$field] = array_slice(array_values(array_filter(array_map(static fn (mixed $v): string => mb_substr(trim((string) $v), 0, 191), $raw), static fn (string $v): bool => $v !== '')), 0, 100);
                        }
                    }
                    break;
                case 'replay':
                    if (!is_array($incoming)) {
                        throw UserFacingException::invalid('web.errors.settings_section_object', ['section' => 'replay'], 'WEB_ANALYTICS_SETTINGS_INVALID');
                    }
                    foreach (['mask_all_inputs', 'mask_text'] as $field) {
                        if (array_key_exists($field, $incoming)) {
                            $values['replay'][$field] = filter_var($incoming[$field], FILTER_VALIDATE_BOOLEAN);
                        }
                    }
                    if (array_key_exists('block_selectors', $incoming)) {
                        $raw = is_string($incoming['block_selectors']) ? preg_split('/[\n,]/', $incoming['block_selectors']) ?: [] : (array) $incoming['block_selectors'];
                        $values['replay']['block_selectors'] = array_slice(array_values(array_filter(array_map(static fn (mixed $v): string => mb_substr(trim((string) $v), 0, 191), $raw), static fn (string $v): bool => $v !== '' && preg_match('/^[A-Za-z0-9_.#\[\]="\':\-\s>*,]+$/', $v) === 1)), 0, 50);
                    }
                    if (array_key_exists('max_minutes', $incoming)) {
                        $minutes = (int) $incoming['max_minutes'];
                        if ($minutes < 1 || $minutes > 120) {
                            throw UserFacingException::invalid('web.errors.shop_setting_range', ['setting' => 'max_minutes', 'min' => 1, 'max' => 120], 'WEB_ANALYTICS_SETTINGS_INVALID');
                        }
                        $values['replay']['max_minutes'] = $minutes;
                    }
                    break;
                case 'respect_dnt':
                case 'track_outbound':
                case 'track_downloads':
                case 'track_404':
                case 'track_forms':
                    $values[$key] = filter_var($incoming, FILTER_VALIDATE_BOOLEAN);
                    break;
                default:
                    throw UserFacingException::invalid('web.errors.settings_unknown_section', ['section' => (string) $key], 'WEB_SETTINGS_UNKNOWN_SECTION');
            }
        }

        return new self($values);
    }

    public function policy(string $capability): string
    {
        return (string) ($this->values['policy'][$capability] ?? 'off');
    }

    /** @return list<string> */
    public function environments(): array
    {
        return array_values(array_map('strval', (array) ($this->values['environments'] ?? ['production'])));
    }

    public function retentionDays(string $what): int
    {
        return (int) ($this->values['retention'][$what . '_days'] ?? 90);
    }

    /** What the runtime on the page is told; nothing here is secret. @return array<string, mixed> */
    public function runtimeConfig(): array
    {
        return [
            'policy' => $this->values['policy'],
            'sampling' => $this->values['sampling'],
            'exclusions' => ['paths' => $this->values['exclusions']['paths'] ?? []],
            'replay' => [
                'mask_all_inputs' => (bool) ($this->values['replay']['mask_all_inputs'] ?? true),
                'mask_text' => (bool) ($this->values['replay']['mask_text'] ?? false),
                'block_selectors' => $this->values['replay']['block_selectors'] ?? [],
                'max_minutes' => (int) ($this->values['replay']['max_minutes'] ?? 20),
            ],
            'respect_dnt' => (bool) $this->values['respect_dnt'],
            'outbound' => (bool) $this->values['track_outbound'],
            'downloads' => (bool) $this->values['track_downloads'],
            'forms' => (bool) $this->values['track_forms'],
            'track_404' => (bool) $this->values['track_404'],
        ];
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->values;
    }
}
