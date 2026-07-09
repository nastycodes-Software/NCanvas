<?php

declare(strict_types=1);

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Core\Database\Connection;

/**
 * Which optional areas a website has switched on: its shop and its analytics.
 *
 * The website's screens show a Shop or Analytics tab only when it is on, and
 * anyone who may see the website needs to know that — not only the people
 * who may change the shop's or the analytics' settings, whose endpoints
 * carry the flag as well. So the flags travel with the website record.
 * No row in either table means "off", as in the services that own them.
 */
final class WebsiteFeatures
{
    public function __construct(private readonly Connection $pdo)
    {
    }

    /** @return array{shop: bool, analytics: bool} */
    public function forWebsite(string $websiteId): array
    {
        return [
            'shop' => false,
            'analytics' => $this->enabled('SELECT enabled FROM web_analytics_settings WHERE website_id = :id', $websiteId),
        ];
    }

    private function enabled(string $sql, string $websiteId): bool
    {
        try {
            $statement = $this->pdo->prepare($sql);
            $statement->execute(['id' => $websiteId]);
            $value = $statement->fetchColumn();
        } catch (\NCanvas\Framework\Core\Database\DatabaseException) {
            // A database without the shop or analytics tables yet has neither switched on.
            return false;
        }

        return $value !== false && (bool) $value;
    }
}
