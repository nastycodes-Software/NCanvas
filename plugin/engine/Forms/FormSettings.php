<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Forms;

/**
 * Typed presentation, completion and abuse-resistance settings for a form.
 *
 * Nothing here describes visual styling — that is the Theme layer's job. These
 * settings describe behaviour: what the buttons say, what happens after a
 * successful submission, and the limits the public endpoint enforces.
 */
final class FormSettings
{
    public const SUCCESS_MESSAGE = 'message';
    public const SUCCESS_REDIRECT = 'redirect';
    public const INDICATORS = ['none', 'counter', 'progress', 'titles'];

    /**
     * How the steps are presented. `classic` is a form with pages; in a
     * `conversation` every step is one question: the step title is the question,
     * choices are cards, a single choice made with the pointer moves on by
     * itself, Enter moves on, and step texts may name earlier answers
     * (`{{name}}`).
     */
    public const PRESENTATIONS = ['classic', 'conversation'];

    /** How spam protection is expressed to the person configuring it. */
    public const LEVEL_RECOMMENDED = 'recommended';
    public const LEVEL_STRICT = 'strict';
    public const LEVEL_CUSTOM = 'custom';
    public const LEVELS = [self::LEVEL_RECOMMENDED, self::LEVEL_STRICT, self::LEVEL_CUSTOM];

    /** How much work a browser is asked to do before a submission is accepted. */
    public const PROOF_OF_WORK = ['off', 'low', 'medium'];

    /**
     * What each level actually means.
     *
     * `recommended` is what a contact form should have and what a new form
     * gets: every layer that costs the visitor nothing, and a proof-of-work
     * cheap enough that no one notices it — tens of milliseconds on a phone,
     * multiplied by every request a flood makes.
     *
     * `strict` tightens the numbers rather than adding a hurdle: shorter form
     * lifetime, fewer submissions per client, a ceiling on the form as a whole,
     * content heuristics on, and the harder proof-of-work. Still no CAPTCHA,
     * still nothing the visitor has to do.
     */
    private const PRESETS = [
        self::LEVEL_RECOMMENDED => [
            'honeypot' => true,
            'challenge' => true,
            'replay_protection' => true,
            'min_submit_seconds' => 3,
            'max_form_age_seconds' => 7200,
            'rate_limit' => ['max' => 5, 'window_seconds' => 600, 'global_max' => 0, 'global_window_seconds' => 3600],
            'duplicate_window_seconds' => 60,
            'content_heuristics' => ['enabled' => false, 'max_urls' => 4, 'max_length' => 20000, 'block_html' => true],
            'proof_of_work' => 'low',
            'origin_check' => true,
            'require_origin' => false,
            'silent_reject' => true,
            'log_retention_days' => 14,
        ],
        self::LEVEL_STRICT => [
            'honeypot' => true,
            'challenge' => true,
            'replay_protection' => true,
            'min_submit_seconds' => 5,
            'max_form_age_seconds' => 3600,
            'rate_limit' => ['max' => 3, 'window_seconds' => 900, 'global_max' => 60, 'global_window_seconds' => 3600],
            'duplicate_window_seconds' => 600,
            'content_heuristics' => ['enabled' => true, 'max_urls' => 2, 'max_length' => 10000, 'block_html' => true],
            'proof_of_work' => 'medium',
            'origin_check' => true,
            'require_origin' => true,
            'silent_reject' => true,
            'log_retention_days' => 30,
        ],
    ];

    /**
     * @param array<string, mixed> $success
     * @param array<string, mixed> $steps
     * @param array<string, mixed> $security
     */
    private function __construct(
        public readonly string $submitLabel,
        public readonly string $processingLabel,
        public readonly array $success,
        public readonly array $steps,
        public readonly array $security,
        public readonly bool $storeIpAddress,
        public readonly bool $prefillFromQuery = false,
    ) {
    }

    public static function defaults(): self
    {
        return self::fromArray([]);
    }

    /**
     * @param array<string, mixed>|mixed $data
     * @throws FormSchemaException
     */
    public static function fromArray(mixed $data): self
    {
        if ($data === null) {
            $data = [];
        }
        if (!is_array($data)) {
            throw new FormSchemaException('Form settings must be an object.');
        }

        $rawSuccess = is_array($data['success'] ?? null) ? $data['success'] : [];
        $mode = is_string($rawSuccess['mode'] ?? null) ? strtolower(trim($rawSuccess['mode'])) : self::SUCCESS_MESSAGE;
        if (!in_array($mode, [self::SUCCESS_MESSAGE, self::SUCCESS_REDIRECT], true)) {
            throw new FormSchemaException('Success behaviour must either show a message or redirect.');
        }
        $redirectUrl = self::text($rawSuccess['redirect_url'] ?? null, 2000);
        if ($mode === self::SUCCESS_REDIRECT) {
            if ($redirectUrl === null) {
                throw new FormSchemaException('A redirect destination is required when the form redirects after submission.');
            }
            if (!self::isSafeRedirect($redirectUrl)) {
                throw new FormSchemaException('The redirect destination must be an http(s) URL or a site-relative path.');
            }
        }

        $rawSteps = is_array($data['steps'] ?? null) ? $data['steps'] : [];
        $indicator = is_string($rawSteps['indicator'] ?? null) ? strtolower(trim($rawSteps['indicator'])) : 'counter';

        $rawSecurity = is_array($data['security'] ?? null) ? $data['security'] : [];

        return new self(
            submitLabel: self::text($data['submit_label'] ?? null, 80) ?? \NCanvas\t('web.forms.default.submit'),
            processingLabel: self::text($data['processing_label'] ?? null, 80) ?? \NCanvas\t('web.forms.default.processing'),
            success: [
                'mode' => $mode,
                'message' => self::text($rawSuccess['message'] ?? null, 2000) ?? \NCanvas\t('web.forms.default.success'),
                'heading' => self::text($rawSuccess['heading'] ?? null, 200),
                'redirect_url' => $redirectUrl,
            ],
            steps: [
                'indicator' => in_array($indicator, self::INDICATORS, true) ? $indicator : 'counter',
                'next_label' => self::text($rawSteps['next_label'] ?? null, 80) ?? \NCanvas\t('web.forms.default.next'),
                'back_label' => self::text($rawSteps['back_label'] ?? null, 80) ?? \NCanvas\t('web.forms.default.back'),
                'allow_back' => (bool) ($rawSteps['allow_back'] ?? true),
                'presentation' => in_array($rawSteps['presentation'] ?? null, self::PRESENTATIONS, true) ? $rawSteps['presentation'] : 'classic',
            ],
            security: self::security($rawSecurity),
            storeIpAddress: (bool) ($data['store_ip_address'] ?? true),
            // A link such as /buchen/?fahrtart=flughafen may answer a question
            // in advance. Off unless the author turns it on; the visitor still
            // sees and can change every prefilled answer, and the server
            // validates it like any other.
            prefillFromQuery: (bool) ($data['prefill_from_query'] ?? false),
        );
    }

    /** Whether the steps are asked one question at a time. */
    public function conversational(): bool
    {
        return ($this->steps['presentation'] ?? 'classic') === 'conversation';
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'submit_label' => $this->submitLabel,
            'processing_label' => $this->processingLabel,
            'success' => $this->success,
            'steps' => $this->steps,
            'security' => $this->security,
            'store_ip_address' => $this->storeIpAddress,
            'prefill_from_query' => $this->prefillFromQuery,
        ];
    }

    /**
     * How hard this form is to abuse.
     *
     * Spam protection is offered as a *level* rather than as eight switches,
     * because the person configuring a contact form is configuring a contact
     * form — not making a threat model. Two of the three levels compute every
     * value from the level itself, so raising protection is one click and
     * cannot leave a half-applied combination behind; "custom" is the escape
     * hatch for somebody who does have a reason.
     *
     * The individual values are still written out under every level, so that
     * the API, the deployed runtime and the UI all read the same effective
     * numbers instead of each re-deriving them.
     *
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    private static function security(array $raw): array
    {
        $level = is_string($raw['level'] ?? null) ? strtolower(trim($raw['level'])) : null;
        if ($level === null || !in_array($level, self::LEVELS, true)) {
            // A form saved before protection levels existed keeps exactly the
            // behaviour it had: its stored numbers, under "custom".
            $level = $raw === [] ? self::LEVEL_RECOMMENDED : self::LEVEL_CUSTOM;
        }

        $preset = self::PRESETS[$level] ?? null;
        if ($preset !== null) {
            return ['level' => $level] + $preset + [
                // Origins are a property of where the form is published, not of
                // how strict it is, so they survive a level change.
                'allowed_origins' => self::origins($raw['allowed_origins'] ?? null),
                'max_payload_bytes' => self::int($raw['max_payload_bytes'] ?? null, 1024, 5242880, 'Maximum payload size') ?? 262144,
            ];
        }

        $rate = is_array($raw['rate_limit'] ?? null) ? $raw['rate_limit'] : [];
        $heuristics = is_array($raw['content_heuristics'] ?? null) ? $raw['content_heuristics'] : [];
        $powLevel = is_string($raw['proof_of_work'] ?? null) ? strtolower(trim($raw['proof_of_work'])) : 'off';

        return [
            'level' => self::LEVEL_CUSTOM,
            'honeypot' => (bool) ($raw['honeypot'] ?? true),
            'challenge' => (bool) ($raw['challenge'] ?? true),
            'replay_protection' => (bool) ($raw['replay_protection'] ?? true),
            'min_submit_seconds' => self::int($raw['min_submit_seconds'] ?? null, 0, 120, 'Minimum submission time') ?? 2,
            'max_form_age_seconds' => self::int($raw['max_form_age_seconds'] ?? null, 300, 21600, 'Maximum form age') ?? 7200,
            'rate_limit' => [
                'max' => self::int($rate['max'] ?? null, 1, 500, 'Rate limit') ?? 8,
                'window_seconds' => self::int($rate['window_seconds'] ?? null, 10, 86400, 'Rate limit window') ?? 300,
                'global_max' => self::int($rate['global_max'] ?? null, 0, 100000, 'Form-wide rate limit') ?? 0,
                'global_window_seconds' => self::int($rate['global_window_seconds'] ?? null, 60, 86400, 'Form-wide rate limit window') ?? 3600,
            ],
            'duplicate_window_seconds' => self::int($raw['duplicate_window_seconds'] ?? null, 0, 86400, 'Duplicate window') ?? 120,
            'content_heuristics' => [
                'enabled' => (bool) ($heuristics['enabled'] ?? false),
                'max_urls' => self::int($heuristics['max_urls'] ?? null, 0, 200, 'Link limit') ?? 4,
                'max_length' => self::int($heuristics['max_length'] ?? null, 200, 500000, 'Content length limit') ?? 20000,
                'block_html' => (bool) ($heuristics['block_html'] ?? true),
            ],
            'proof_of_work' => in_array($powLevel, self::PROOF_OF_WORK, true) ? $powLevel : 'off',
            'origin_check' => (bool) ($raw['origin_check'] ?? true),
            'require_origin' => (bool) ($raw['require_origin'] ?? false),
            'silent_reject' => (bool) ($raw['silent_reject'] ?? true),
            'log_retention_days' => self::int($raw['log_retention_days'] ?? null, 0, 365, 'Security log retention') ?? 14,
            'max_payload_bytes' => self::int($raw['max_payload_bytes'] ?? null, 1024, 5242880, 'Maximum payload size') ?? 262144,
            'allowed_origins' => self::origins($raw['allowed_origins'] ?? null),
        ];
    }

    public function protectionLevel(): string
    {
        return (string) ($this->security['level'] ?? self::LEVEL_CUSTOM);
    }

    public function challengeEnabled(): bool
    {
        return (bool) ($this->security['challenge'] ?? true);
    }

    public function proofOfWork(): string
    {
        return (string) ($this->security['proof_of_work'] ?? 'off');
    }

    public function maxFormAgeSeconds(): int
    {
        return (int) ($this->security['max_form_age_seconds'] ?? 7200);
    }

    public function rateLimitMax(): int
    {
        return (int) $this->security['rate_limit']['max'];
    }

    public function rateLimitWindow(): int
    {
        return (int) $this->security['rate_limit']['window_seconds'];
    }

    public function duplicateWindow(): int
    {
        return (int) $this->security['duplicate_window_seconds'];
    }

    public function maxPayloadBytes(): int
    {
        return (int) $this->security['max_payload_bytes'];
    }

    public function honeypotEnabled(): bool
    {
        return (bool) $this->security['honeypot'];
    }

    public function minSubmitSeconds(): int
    {
        return (int) $this->security['min_submit_seconds'];
    }

    /** @return list<string> */
    public function allowedOrigins(): array
    {
        /** @var list<string> $origins */
        $origins = $this->security['allowed_origins'];

        return $origins;
    }

    public function allowsOrigin(?string $origin): bool
    {
        $allowed = $this->allowedOrigins();
        if ($allowed === []) {
            return true;
        }
        if ($origin === null || $origin === '') {
            return false;
        }

        return in_array(self::normaliseOrigin($origin), $allowed, true);
    }

    public static function normaliseOrigin(string $value): string
    {
        $parts = wp_parse_url(trim($value));
        if (!is_array($parts) || !isset($parts['host'])) {
            return strtolower(trim($value));
        }
        $scheme = strtolower($parts['scheme'] ?? 'https');
        $host = strtolower($parts['host']);
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';

        return "{$scheme}://{$host}{$port}";
    }

    public static function isSafeRedirect(string $url): bool
    {
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return true;
        }
        $scheme = strtolower((string) wp_parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) && wp_parse_url($url, PHP_URL_HOST) !== null;
    }

    /** @return list<string> */
    private static function origins(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        $items = is_array($value) ? $value : explode(',', (string) $value);
        $origins = [];
        foreach ($items as $item) {
            $text = trim((string) (is_scalar($item) ? $item : ''));
            if ($text === '') {
                continue;
            }
            $normalised = self::normaliseOrigin($text);
            if (preg_match('~^https?://[a-z0-9.-]+(:\d{1,5})?$~', $normalised) !== 1) {
                throw new FormSchemaException("Allowed origin [{$text}] must look like https://example.com.");
            }
            $origins[] = $normalised;
        }

        return array_values(array_unique($origins));
    }

    private static function text(mixed $value, int $maxLength): ?string
    {
        $text = is_scalar($value) ? trim((string) $value) : '';

        return $text === '' ? null : mb_substr($text, 0, $maxLength);
    }

    private static function int(mixed $value, int $min, int $max, string $subject): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value)) {
            throw new FormSchemaException("{$subject} must be a number.");
        }
        $number = (int) $value;
        if ($number < $min || $number > $max) {
            throw new FormSchemaException("{$subject} must be between {$min} and {$max}.");
        }

        return $number;
    }
}
