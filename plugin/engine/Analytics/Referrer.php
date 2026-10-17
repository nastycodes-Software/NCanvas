<?php

declare(strict_types=1);

namespace NCanvas\Engine\Analytics;

/**
 * Where a visit came from, in the words a marketing report uses: a
 * channel derived from the referrer host and the campaign parameters.
 */
final class Referrer
{
    private const SEARCH = ['google.', 'bing.com', 'duckduckgo.com', 'yahoo.', 'ecosia.org', 'qwant.com', 'startpage.com', 'yandex.', 'baidu.com', 'search.brave.com', 'ask.com', 'seznam.cz', 'naver.com'];
    private const SOCIAL = ['facebook.com', 'fb.com', 'instagram.com', 'twitter.com', 'x.com', 't.co', 'linkedin.com', 'lnkd.in', 'pinterest.', 'reddit.com', 'tiktok.com', 'youtube.com', 'youtu.be', 'threads.net', 'mastodon.', 'bsky.app', 'snapchat.com', 'tumblr.com', 'vk.com', 'xing.com', 'whatsapp.com', 'telegram.', 'discord.com', 'twitch.tv'];
    private const EMAIL = ['mail.google.com', 'outlook.live.com', 'outlook.office.com', 'mail.yahoo.com', 'web.de', 'gmx.net', 'gmx.de', 'mail.ru', 'protonmail.com', 'proton.me'];

    /**
     * @param array<string, string|null> $utm source, medium, campaign
     * @return array{host: string|null, channel: string}
     */
    public static function classify(?string $referrer, array $utm, string $ownHost): array
    {
        $host = self::host($referrer);
        if ($host !== null && ($host === $ownHost || str_ends_with($host, '.' . $ownHost))) {
            $host = null;
        }
        $medium = strtolower(trim((string) ($utm['medium'] ?? '')));
        $source = strtolower(trim((string) ($utm['source'] ?? '')));
        $campaign = trim((string) ($utm['campaign'] ?? ''));

        if ($medium !== '' || $source !== '' || $campaign !== '') {
            if (in_array($medium, ['cpc', 'ppc', 'paid', 'paidsearch', 'paid_social', 'display', 'cpm', 'ads', 'retargeting'], true)) {
                return ['host' => $host, 'channel' => 'paid'];
            }
            if (in_array($medium, ['email', 'e-mail', 'newsletter', 'mail'], true)) {
                return ['host' => $host, 'channel' => 'email'];
            }
            if (in_array($medium, ['social', 'social-network', 'sm', 'organic_social'], true) || self::matches($source, self::SOCIAL)) {
                return ['host' => $host, 'channel' => 'social'];
            }
            if (in_array($medium, ['organic', 'search'], true)) {
                return ['host' => $host, 'channel' => 'organic'];
            }
            if (in_array($medium, ['affiliate', 'partner'], true)) {
                return ['host' => $host, 'channel' => 'affiliate'];
            }

            return ['host' => $host, 'channel' => 'campaign'];
        }
        if ($host === null) {
            return ['host' => null, 'channel' => 'direct'];
        }
        if (self::matches($host, self::SEARCH)) {
            return ['host' => $host, 'channel' => 'organic'];
        }
        if (self::matches($host, self::SOCIAL)) {
            return ['host' => $host, 'channel' => 'social'];
        }
        if (self::matches($host, self::EMAIL)) {
            return ['host' => $host, 'channel' => 'email'];
        }

        return ['host' => $host, 'channel' => 'referral'];
    }

    public static function host(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }
        $host = wp_parse_url($url, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            return null;
        }
        $host = strtolower($host);

        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }

    /** @param list<string> $needles */
    private static function matches(string $host, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_ends_with($needle, '.') ? str_starts_with($host, $needle) || str_contains($host, '.' . $needle) : ($host === $needle || str_ends_with($host, '.' . $needle))) {
                return true;
            }
        }

        return false;
    }
}
