<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Framework\Actions\Security;

/**
 * Decides which URLs an automated HTTP request may reach.
 *
 * A flow runs on the server with the server's network position, so a URL
 * chosen in the editor is a server-side request forgery waiting to happen.
 * The guard allows http(s) only, refuses credentials in the URL, resolves
 * the host itself and refuses every address that is not a public unicast
 * address: loopback, private ranges, link-local (the cloud metadata
 * endpoint among them), carrier-grade NAT, multicast, reserved and their
 * IPv6 counterparts and IPv4-mapped forms. The resolved addresses are
 * returned so the request can be pinned to them — the name is not resolved
 * a second time by the HTTP client, which closes the DNS-rebinding window.
 *
 * An administrator may allow private targets installation-wide (for an
 * internal API on the same network) through `actions.http.allow_private_targets`.
 */
final class UrlGuard
{
    /**
     * @param bool $allowPrivate whether private and local addresses may be targeted
     * @param (callable(string): list<string>)|null $resolver hostname → IP addresses, for tests
     */
    public function __construct(
        private readonly bool $allowPrivate = false,
        private readonly mixed $resolver = null,
    ) {
    }

    /**
     * The checks that need no network: scheme, credentials, and the
     * address when the host is written as one (or is localhost). For the
     * editor's validation, where a DNS lookup would be a network call.
     *
     * @throws UrlBlockedException
     */
    public function checkStatic(string $url): void
    {
        $parts = wp_parse_url($url);
        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            throw new UrlBlockedException('The URL is not valid: ' . $url);
        }
        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new UrlBlockedException(sprintf('Only http and https URLs may be requested, not "%s".', $scheme));
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new UrlBlockedException('Credentials in the URL are not allowed; use an Authorization header with a secret.');
        }
        $host = strtolower(trim($parts['host'], '[]'));
        $literal = filter_var($host, FILTER_VALIDATE_IP) !== false || $host === 'localhost' || str_ends_with($host, '.localhost');
        if ($literal && !$this->allowPrivate) {
            $address = filter_var($host, FILTER_VALIDATE_IP) !== false ? $host : '127.0.0.1';
            if (!self::isPublicAddress($address)) {
                throw new UrlBlockedException(sprintf('"%s" is a private or local address. Requests to internal targets are blocked.', $host));
            }
        }
    }

    /**
     * @return array{host: string, addresses: list<string>, port: int, scheme: string}
     *
     * @throws UrlBlockedException
     */
    public function check(string $url): array
    {
        $parts = wp_parse_url($url);
        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            throw new UrlBlockedException('The URL is not valid: ' . $url);
        }
        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new UrlBlockedException(sprintf('Only http and https URLs may be requested, not "%s".', $scheme));
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new UrlBlockedException('Credentials in the URL are not allowed; use an Authorization header with a secret.');
        }

        $host = strtolower(trim($parts['host'], '[]'));
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
        if ($port < 1 || $port > 65535) {
            throw new UrlBlockedException('The URL uses an invalid port.');
        }

        return ['host' => $host, 'addresses' => $this->checkHost($host), 'port' => $port, 'scheme' => $scheme];
    }

    /**
     * Resolve a bare host name (or address) and refuse it when it does not
     * resolve or resolves to a private or local address — for connections
     * that are not HTTP (SFTP, FTP, SMTP).
     *
     * @return list<string> the resolved addresses
     *
     * @throws UrlBlockedException
     */
    public function checkHost(string $host): array
    {
        $host = strtolower(trim($host, '[] '));
        if ($host === '') {
            throw new UrlBlockedException('No host given.');
        }
        $addresses = $this->resolve($host);
        if ($addresses === []) {
            throw new UrlBlockedException(sprintf('The host "%s" could not be resolved.', $host));
        }

        if (!$this->allowPrivate) {
            foreach ($addresses as $address) {
                if (!self::isPublicAddress($address)) {
                    throw new UrlBlockedException(sprintf('The host "%s" resolves to %s, which is a private or local address. Requests to internal targets are blocked.', $host, $address));
                }
            }
        }

        return $addresses;
    }

    /**
     * Whether an IP address is public unicast.
     */
    public static function isPublicAddress(string $address): bool
    {
        $address = strtolower(trim($address, '[]'));
        if (str_starts_with($address, '::ffff:')) {
            $mapped = substr($address, 7);
            if (filter_var($mapped, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
                return self::isPublicAddress($mapped);
            }
        }
        if (filter_var($address, FILTER_VALIDATE_IP) === false) {
            return false;
        }
        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }
        // Ranges PHP's filter leaves out.
        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            $long = ip2long($address);
            $blocked = [
                ['100.64.0.0', 10],   // carrier-grade NAT
                ['169.254.0.0', 16],  // link-local, metadata endpoints
                ['192.0.0.0', 24],
                ['198.18.0.0', 15],   // benchmarking
                ['224.0.0.0', 3],     // multicast and reserved
            ];
            foreach ($blocked as [$network, $bits]) {
                $mask = -1 << (32 - $bits);
                if (($long & $mask) === (ip2long($network) & $mask)) {
                    return false;
                }
            }

            return true;
        }

        $packed = @inet_pton($address);
        if ($packed === false) {
            return false;
        }
        // Addresses that carry an IPv4 address inside: the
        // embedded address decides, so NAT64, 6to4 or a mapped/compatible
        // form of 127.0.0.1 or 169.254.169.254 is as blocked as the original.
        $embedded = self::embeddedIpv4($packed);
        if ($embedded !== null) {
            return self::isPublicAddress($embedded);
        }

        $first = ord($packed[0]);
        $second = ord($packed[1]);
        $third = ord($packed[2]);
        if (($first & 0xe0) !== 0x20) {
            // Only 2000::/3 is global unicast. This also refuses ::, ::1,
            // fc00::/7, fe80::/10, fec0::/10, 100::/64, multicast and the
            // local-use NAT64 prefix 64:ff9b:1::/48.
            return false;
        }
        if ($first === 0x20 && $second === 0x01 && ($third & 0xfe) === 0x00) {
            return false; // 2001::/23 IETF protocol assignments, incl. Teredo 2001::/32
        }
        if ($first === 0x20 && $second === 0x01 && $third === 0x0d && ord($packed[3]) === 0xb8) {
            return false; // 2001:db8::/32 documentation
        }
        if ($first === 0x3f && $second === 0xff && ($third & 0xf0) === 0x00) {
            return false; // 3fff::/20 documentation
        }

        return true;
    }

    /**
     * The IPv4 address an IPv6 address embeds, for the forms that route to it:
     * IPv4-compatible `::/96`, mapped `::ffff:0:0/96`, SIIT `::ffff:0:0:0/96`,
     * NAT64 `64:ff9b::/96` and 6to4 `2002::/16`.
     */
    private static function embeddedIpv4(string $packed): ?string
    {
        $tail = static fn (string $bytes): string => (string) inet_ntop($bytes);

        if (str_starts_with($packed, str_repeat("\0", 12))) {
            return $tail(substr($packed, 12, 4)); // ::/96, includes :: and ::1
        }
        if (str_starts_with($packed, str_repeat("\0", 10) . "\xff\xff")) {
            return $tail(substr($packed, 12, 4)); // ::ffff:a.b.c.d
        }
        if (str_starts_with($packed, str_repeat("\0", 8) . "\xff\xff\0\0")) {
            return $tail(substr($packed, 12, 4)); // ::ffff:0:a.b.c.d
        }
        if (str_starts_with($packed, "\x00\x64\xff\x9b" . str_repeat("\0", 8))) {
            return $tail(substr($packed, 12, 4)); // 64:ff9b::/96
        }
        if (str_starts_with($packed, "\x20\x02")) {
            return $tail(substr($packed, 2, 4)); // 2002::/16
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function resolve(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }
        if ($this->resolver !== null) {
            return array_values(($this->resolver)($host));
        }
        if ($host === 'localhost' || str_ends_with($host, '.localhost')) {
            return ['127.0.0.1'];
        }

        $addresses = [];
        $ipv4 = @gethostbynamel($host);
        if (is_array($ipv4)) {
            $addresses = $ipv4;
        }
        $records = @dns_get_record($host, DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                if (isset($record['ipv6'])) {
                    $addresses[] = $record['ipv6'];
                }
            }
        }

        return array_values(array_unique($addresses));
    }
}
