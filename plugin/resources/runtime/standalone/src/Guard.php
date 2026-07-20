<?php

declare(strict_types=1);

namespace NCanvas\Framework\Standalone;

/**
 * Everything that decides whether a submission is a person.
 *
 * Six independent layers, none of which is asked to be sufficient on its own,
 * and none of which asks anything of the visitor:
 *
 * ```
 * origin          did this come from the site it belongs to
 * honeypot        a field only something that reads HTML would fill in
 * timing          nobody reads and answers a form in 400ms
 * challenge       a signed, expiring, single-use ticket, fetched separately
 * rate limit      per client and per form, on hashed identities
 * duplicate       the same message twice inside a minute
 * heuristics      what the content itself looks like
 * ```
 *
 * There is deliberately no CAPTCHA, no third-party script and no external
 * request of any kind. A visitor using a screen reader, a keyboard, an old
 * phone or a text browser fills in the form and it works — which is the reason
 * the difficult layers are the ones the *browser* answers, never the person.
 *
 * On a verdict of spam the default is to say thank you. Telling a bot that its
 * honeypot was noticed is free tuition; the operator sees the truth in the
 * runtime log, and the bot sees the same page a successful submission produces.
 * Rate limiting and timing are the exceptions and answer honestly, because both
 * can catch a real person and a real person needs to be told to try again.
 */
final class Guard
{
    /** Reason codes, as they appear in the runtime's own log. */
    public const HONEYPOT = 'honeypot';
    public const TOO_FAST = 'too_fast';
    public const CHALLENGE = 'invalid_challenge';
    public const REPLAY = 'replayed_challenge';
    public const RATE_LIMIT = 'rate_limit';
    public const DUPLICATE = 'duplicate';
    public const CONTENT = 'content';
    public const ORIGIN = 'origin';

    /** Content signals at or above this total are treated as spam. */
    private const CONTENT_BLOCK_SCORE = 3;

    /**
     * The stateless checks: everything knowable before the database is opened.
     *
     * Ordered by cost. A bot that fills the honeypot is answered without ever
     * touching SQLite, which is what keeps a flood cheap to survive.
     *
     * @param array<string, mixed> $policy
     * @param array<string, mixed> $payload
     * @return array{allow: bool, reason: ?string, mode: string, status: int, message: string}
     */
    public static function inspect(array $policy, array $payload, string $formId, string $secret, ?int $now = null): array
    {
        $now ??= time();

        if (($policy['honeypot'] ?? true) === true) {
            $field = (string) ($policy['honeypot_field'] ?? '_honeypot');
            // Both names are checked: the deployed form renders the derived one,
            // but a page exported before the name was derived is still out there
            // in somebody's cache and its honeypot still means what it meant.
            foreach (array_unique([$field, '_honeypot']) as $candidate) {
                if ($candidate !== '' && trim(self::text($payload[$candidate] ?? '')) !== '') {
                    return self::deny(self::HONEYPOT, true);
                }
            }
        }

        $minimum = (int) ($policy['min_submit_seconds'] ?? 0);
        $startedAt = isset($payload['_started_at']) ? (int) $payload['_started_at'] : 0;
        if ($minimum > 0 && $startedAt > 0) {
            $elapsed = $now - $startedAt;
            // A clock ahead of the server's is a broken clock, not a fast human.
            if ($elapsed < $minimum) {
                return self::deny(self::TOO_FAST, false, 422, 'That went a little too quickly. Please try again.');
            }
        }

        if (($policy['challenge'] ?? true) === true) {
            $verdict = Challenge::verify(
                self::text($payload[Challenge::FIELD] ?? ''),
                self::text($payload[Challenge::SOLUTION_FIELD] ?? ''),
                $formId,
                $secret,
                self::clientBinding(),
                $now,
            );
            if (!$verdict['valid']) {
                // An expired ticket is the one failure a real visitor reaches:
                // a form left open over lunch. It is told to reload rather than
                // silently swallowed, and the browser runtime re-fetches on its
                // own before it ever gets here.
                if ($verdict['reason'] === 'challenge_expired') {
                    return self::deny(
                        self::CHALLENGE,
                        false,
                        419,
                        'This form has been open for a while. Please reload the page and send it again.',
                    );
                }

                return self::deny(self::CHALLENGE, true);
            }
        }

        return self::allow();
    }

    /**
     * The ticket's nonce, so the caller can spend it exactly once.
     *
     * Returned separately from {@see inspect()} because spending it must happen
     * against the database, and only after the cheap checks have passed.
     */
    public static function nonceOf(array $policy, array $payload, string $formId, string $secret, ?int $now = null): ?string
    {
        if (($policy['challenge'] ?? true) !== true) {
            return null;
        }
        $verdict = Challenge::verify(
            self::text($payload[Challenge::FIELD] ?? ''),
            self::text($payload[Challenge::SOLUTION_FIELD] ?? ''),
            $formId,
            $secret,
            self::clientBinding(),
            $now,
        );

        return $verdict['valid'] ? $verdict['nonce'] : null;
    }

    /**
     * What the content itself says, scored rather than matched.
     *
     * No rule here is trusted alone, because every one of them describes
     * something a real person occasionally does: people paste links, people
     * write long messages, people type "!!!!!!". Two signals together are
     * unusual; a script tag in a contact form is not something a person does at
     * all. This is a last layer over the ones that actually work, not a spam
     * filter, and it is off unless the author turns it on.
     *
     * @param array<string, mixed> $policy
     * @param array<string, mixed> $values
     * @return array{score: int, signals: list<string>}
     */
    public static function content(array $policy, array $values): array
    {
        $rules = is_array($policy['content_heuristics'] ?? null) ? $policy['content_heuristics'] : [];
        if (($rules['enabled'] ?? false) !== true) {
            return ['score' => 0, 'signals' => []];
        }

        $maxUrls = (int) ($rules['max_urls'] ?? 4);
        $maxLength = (int) ($rules['max_length'] ?? 20000);
        $blockHtml = ($rules['block_html'] ?? true) === true;

        $text = '';
        foreach ($values as $value) {
            $text .= ' ' . self::text($value);
        }
        $text = trim($text);

        $score = 0;
        $signals = [];

        $urls = preg_match_all('~\b(?:https?://|www\.)\S+~i', $text);
        if ($maxUrls >= 0 && $urls > $maxUrls) {
            $score += 2;
            $signals[] = 'urls';
        }
        if ($blockHtml && preg_match('~<\s*(script|iframe|object|embed|form|meta)\b~i', $text) === 1) {
            $score += 3;
            $signals[] = 'html';
        }
        if ($blockHtml && preg_match('~\[url[=\]]|\[link[=\]]~i', $text) === 1) {
            $score += 2;
            $signals[] = 'bbcode';
        }
        if (preg_match('~(.)\1{24,}~u', $text) === 1) {
            $score += 1;
            $signals[] = 'repetition';
        }
        if ($maxLength > 0 && mb_strlen($text) > $maxLength) {
            $score += 1;
            $signals[] = 'length';
        }

        return ['score' => $score, 'signals' => $signals];
    }

    public static function contentIsSpam(array $result): bool
    {
        return $result['score'] >= self::CONTENT_BLOCK_SCORE;
    }

    /**
     * A stable fingerprint of what was actually said.
     *
     * Whitespace and case are normalised away so that a bot re-sending the same
     * message with a different line ending is the same message, and the
     * protocol's own fields are excluded so that a new nonce does not make an
     * identical submission look new.
     *
     * @param array<string, mixed> $values
     */
    public static function fingerprint(string $formId, array $values, string $secret): string
    {
        $normalised = [];
        foreach ($values as $key => $value) {
            if (is_string($key) && str_starts_with($key, '_')) {
                continue;
            }
            $normalised[(string) $key] = mb_strtolower(trim((string) preg_replace('~\s+~u', ' ', self::text($value))));
        }
        ksort($normalised);

        return hash_hmac('sha256', $formId . '|' . json_encode($normalised, JSON_UNESCAPED_UNICODE), $secret);
    }

    /**
     * The identity a rate limit counts against — as a keyed hash, never as an
     * address.
     *
     * The key is the runtime's own secret, which lives only in the private root,
     * so the stored value is not reversible by anyone holding the database and
     * is not comparable across sites either.
     */
    public static function client(string $secret, string $scope = ''): string
    {
        return substr(hash_hmac('sha256', $scope . '|' . self::remoteAddress(), $secret), 0, 32);
    }

    public static function remoteAddress(): string
    {
        return sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''));
    }

    /**
     * Whether the browser says it came from this site.
     *
     * A weak signal treated as one: some privacy tooling strips `Origin`, and a
     * form post arriving without either header is judged by everything else
     * rather than refused outright — unless the policy is strict, where the
     * absence is itself the answer.
     *
     * @param list<string> $origins
     */
    public static function originAllowed(array $origins, bool $requirePresence): bool
    {
        if ($origins === []) {
            return true;
        }

        $origin = sanitize_text_field(wp_unslash($_SERVER['HTTP_ORIGIN'] ?? ''));
        if ($origin === '' && isset($_SERVER['HTTP_REFERER'])) {
            $parts = wp_parse_url(sanitize_url(wp_unslash($_SERVER['HTTP_REFERER'])));
            if (is_array($parts) && isset($parts['scheme'], $parts['host'])) {
                $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
            }
        }

        if ($origin === '') {
            return !$requirePresence;
        }

        return in_array(rtrim($origin, '/'), $origins, true);
    }

    /** What a ticket is bound to, on both the issuing and the spending side. */
    public static function clientBinding(): string
    {
        return substr(sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 255);
    }

    // ── Verdicts ───────────────────────────────────────────────

    /** @return array{allow: bool, reason: ?string, mode: string, status: int, message: string} */
    public static function allow(): array
    {
        return ['allow' => true, 'reason' => null, 'mode' => 'allow', 'status' => 200, 'message' => ''];
    }

    /**
     * @return array{allow: bool, reason: ?string, mode: string, status: int, message: string}
     */
    public static function deny(string $reason, bool $silent, int $status = 422, string $message = ''): array
    {
        return [
            'allow' => false,
            'reason' => $reason,
            'mode' => $silent ? 'silent' : 'reject',
            'status' => $status,
            'message' => $message,
        ];
    }

    private static function text(mixed $value): string
    {
        if (is_array($value)) {
            return implode(' ', array_map(static fn (mixed $item): string => self::text($item), $value));
        }

        return is_scalar($value) ? (string) $value : '';
    }
}
