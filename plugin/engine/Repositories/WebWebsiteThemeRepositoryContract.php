<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebWebsiteTheme;

interface WebWebsiteThemeRepositoryContract
{
    public function create(WebWebsiteTheme $websiteTheme): WebWebsiteTheme;

    /**
     * @param array<string, mixed> $data
     */
    public function update(string $id, array $data): WebWebsiteTheme;

    public function delete(string $id): void;

    public function findByWebsite(string $websiteId): ?WebWebsiteTheme;

    /**
     * @return WebWebsiteTheme[]
     */
    public function findByTheme(string $themeId): array;
}
