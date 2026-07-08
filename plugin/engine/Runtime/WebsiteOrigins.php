<?php

declare(strict_types=1);

namespace NCanvas\Engine\Runtime;

use NCanvas\Engine\Domain\Website;
use NCanvas\Engine\Repositories\WebsiteRepositoryContract;

/** Which site a visitor's browser may report to: the WordPress site itself, under any of its addresses. */
final class WebsiteOrigins
{
    public function __construct(private readonly WebsiteRepositoryContract $websites)
    {
    }

    public function allows(Website $website, string $origin): bool
    {
        $host = wp_parse_url($origin, PHP_URL_HOST);

        return is_string($host) && in_array(strtolower($host), array_map(static fn (string $url): string => strtolower((string) wp_parse_url($url, PHP_URL_HOST)), [home_url(), site_url()]), true);
    }

    public function websiteForKey(string $runtimeKey): ?Website
    {
        return $runtimeKey === '' ? null : $this->websites->findByRuntimeKey($runtimeKey);
    }

    public function environmentOf(Website $website, ?string $origin): string
    {
        return 'production';
    }
}
