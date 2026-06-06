<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebPage;

interface WebPageRepositoryContract
{
    public function create(WebPage $page): WebPage;

    /**
     * @param array<string, mixed> $data
     */
    public function update(string $id, array $data): WebPage;

    public function delete(string $id): void;

    public function findById(string $id): ?WebPage;

    /**
     * @return WebPage[]
     */
    public function findByWebsite(string $websiteId): array;

    /**
     * Pages of every website in the workspace whose title, slug or path matches.
     *
     * @param string $pattern a LIKE pattern, `%` and `_` escaped with a backslash
     * @return array<int, WebPage>
     */
    public function searchByWorkspace(string $workspaceId, string $pattern, int $limit = 10): array;

    /**
     * @return WebPage[]
     */
    public function findByParent(string $parentId): array;

    /**
     * @return WebPage[]
     */
    public function findRootPages(string $websiteId): array;

    public function findBySlug(string $websiteId, string $slug): ?WebPage;

    public function countByWebsite(string $websiteId): int;

    public function maxPosition(string $websiteId, ?string $parentId): int;
}
