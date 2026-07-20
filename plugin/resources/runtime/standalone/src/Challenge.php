<?php

declare(strict_types=1);

namespace NCanvas\Framework\Standalone;

/**
 * The signed, single-use ticket a submission has to carry.
 *
 * A deployed page is a static file. It may sit in a CDN for a week, be opened
 * from a cache, or be saved to disk — so nothing rendered into it can be a
 * secret, and a token baked in at export time would be the same token for every
 * visitor forever. The form therefore asks for its ticket at submit time, from
 * a second tiny endpoint on the same origin, and the ticket is what proves the
 * submission came from a browser that actually loaded this form on this site.
 *
 * ```
 * GET  /_s/challenge.php?form=contact   → nonce, expiry, difficulty, signature
 * POST /_s/submit.php                   → the answers, plus that ticket
 * ```
 *
 * What it costs an attacker: a direct POST is now two requests instead of one,
 * the second of which must be made within the ticket's lifetime, from the same
 * client, with the proof-of-work solved, and can be made exactly once. None of
 * that stops somebody who wants to spam *this* form specifically. It stops the
 * thing that actually fills a contact form's inbox — a script that posts to
 * every endpoint it has ever seen, from everywhere, forever.
 *
 * There is no cryptography invented here. It is an HMAC over a struct, which is
 * the boring thing to do, and the proof-of-work is a cost multiplier and is
 * called one — not a security boundary.
 */
final class Challenge
{
    /** The payload field carrying the ticket. */
    public const FIELD = '_challenge';

    /** The payload field carrying the proof-of-work answer. */
    public const SOLUTION_FIELD = '_pow';

    /** Ticket format, so a future one can be told apart rather than guessed at. */
    private const VERSION = 'c1';

    /** Leading zero bits by difficulty. Milliseconds for a browser, per-request for a flood. */
    public const DIFFICULTY = ['off' => 0, 'low' => 14, 'medium' => 18];

    /** Nothing lives longer than this, whatever a policy asks for. */
    private const MAX_LIFETIME = 21600; // 6 hours

    /**
     * Mint a ticket for one visitor, for one form.
     *
     * @param array<string, mixed> $policy the form's spam configuration
     * @return array{token: string, nonce: string, expires_at: int, lifetime: int, bits: int}
     */
    public static function issue(string $formId, array $policy, string $secret, ?string $binding = null, ?int $now = null): array
    {
        $now ??= time();
        $lifetime = max(60, min(self::MAX_LIFETIME, (int) ($policy['max_form_age_seconds'] ?? 7200)));
        $bits = self::bits($policy);
        $nonce = bin2hex(random_bytes(12));

        $claims = [
            'f' => $formId,
            'n' => $nonce,
            'i' => $now,
            'e' => $now + $lifetime,
            'b' => $bits,
            'u' => self::binding($binding),
        ];

        $payload = self::encode($claims);

        return [
            'token' => self::VERSION . '.' . $payload . '.' . self::sign($payload, $secret),
            'nonce' => $nonce,
            'expires_at' => $now + $lifetime,
            'lifetime' => $lifetime,
            'bits' => $bits,
        ];
    }

    /**
     * Judge a ticket presented with a submission.
     *
     * Every failure is named, because the names are what the runtime log records
     * and what an operator reads when a real visitor says the form did not work.
     *
     * @return array{valid: bool, reason: ?string, nonce: ?string, issued_at: ?int}
     */
    public static function verify(
        string $token,
        string $solution,
        string $formId,
        string $secret,
        ?string $binding = null,
        ?int $now = null,
    ): array {
        $now ??= time();

        $parts = explode('.', $token);
        if (count($parts) !== 3 || $parts[0] !== self::VERSION) {
            return self::invalid('challenge_malformed');
        }
        [, $payload, $signature] = $parts;

        if (!hash_equals(self::sign($payload, $secret), $signature)) {
            return self::invalid('challenge_signature');
        }

        $claims = self::decode($payload);
        if ($claims === null) {
            return self::invalid('challenge_malformed');
        }

        if (!hash_equals($formId, (string) ($claims['f'] ?? ''))) {
            return self::invalid('challenge_form');
        }

        $issued = (int) ($claims['i'] ?? 0);
        $expires = (int) ($claims['e'] ?? 0);
        // A little tolerance forward, because a webspace's clock and the clock
        // that signed this are the same clock — but a proxy's is not.
        if ($issued > $now + 120) {
            return self::invalid('challenge_future');
        }
        if ($expires <= $now) {
            return self::invalid('challenge_expired');
        }

        // Loose on purpose: bound to what the client says it is, not to an
        // address. A phone that moves from wifi to mobile data between opening
        // a page and sending it keeps its user agent and changes its IP, and a
        // contact form that loses that submission has cost its owner a customer
        // to catch a bot that would have failed the signature anyway.
        if ($binding !== null && !hash_equals((string) ($claims['u'] ?? ''), self::binding($binding))) {
            return self::invalid('challenge_binding');
        }

        $bits = (int) ($claims['b'] ?? 0);
        if ($bits > 0 && !self::solved((string) ($claims['n'] ?? ''), $solution, $bits)) {
            return self::invalid('challenge_pow');
        }

        return ['valid' => true, 'reason' => null, 'nonce' => (string) $claims['n'], 'issued_at' => $issued];
    }

    /** How hard this policy asks the browser to work. */
    public static function bits(array $policy): int
    {
        $level = (string) ($policy['proof_of_work'] ?? 'off');

        return self::DIFFICULTY[$level] ?? 0;
    }

    /**
     * Does this answer hash below the target?
     *
     * `sha256(nonce ":" solution)` must begin with `bits` zero bits. Checking is
     * one hash; finding one is 2^bits of them on average. That asymmetry is the
     * entire mechanism.
     */
    public static function solved(string $nonce, string $solution, int $bits): bool
    {
        if ($bits <= 0) {
            return true;
        }
        // A "solution" is a small integer written out; anything else is not an
        // attempt, and hashing a megabyte of it would be the attack.
        if ($solution === '' || strlen($solution) > 32 || preg_match('~^[0-9]+$~', $solution) !== 1) {
            return false;
        }

        $digest = hash('sha256', $nonce . ':' . $solution, true);
        $whole = intdiv($bits, 8);
        for ($index = 0; $index < $whole; $index++) {
            if ($digest[$index] !== "\x00") {
                return false;
            }
        }
        $remainder = $bits % 8;

        return $remainder === 0 || (ord($digest[$whole]) >> (8 - $remainder)) === 0;
    }

    /**
     * What the ticket is bound to: the client as it describes itself.
     *
     * Truncated hard, so the ticket carries a fingerprint rather than a record
     * of who asked for it.
     */
    private static function binding(?string $value): string
    {
        return substr(hash('sha256', (string) $value), 0, 12);
    }

    private static function sign(string $payload, string $secret): string
    {
        return substr(hash_hmac('sha256', self::VERSION . '.' . $payload, $secret), 0, 40);
    }

    /** @param array<string, mixed> $claims */
    private static function encode(array $claims): string
    {
        return rtrim(strtr(base64_encode((string) json_encode($claims)), '+/', '-_'), '=');
    }

    /** @return array<string, mixed>|null */
    private static function decode(string $payload): ?array
    {
        if (strlen($payload) > 512) {
            return null;
        }
        $decoded = base64_decode(strtr($payload, '-_', '+/'), true);
        if ($decoded === false) {
            return null;
        }
        $claims = json_decode($decoded, true);

        return is_array($claims) ? $claims : null;
    }

    /** @return array{valid: bool, reason: ?string, nonce: ?string, issued_at: ?int} */
    private static function invalid(string $reason): array
    {
        return ['valid' => false, 'reason' => $reason, 'nonce' => null, 'issued_at' => null];
    }
}
