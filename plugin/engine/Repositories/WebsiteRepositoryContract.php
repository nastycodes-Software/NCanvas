<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\Website;

interface WebsiteRepositoryContract
{
    public function create(Website $website): Website;

    /**
     * @param array<string, mixed> $data
     */
    public function update(string $id, array $data): Website;

    public function delete(string $id): void;

    public function findById(string $id): ?Website;

    /**
     * @return Website[]
     */
    public function findByWorkspace(string $workspaceId): array;

    /**
     * @return Website[]
     */
    public function search(string $workspaceId, string $query, int $limit = 25): array;

    /**
     * The workspace's websites, last edited first, without archived ones. An
     * edit of a page or its content counts as an edit of its website.
     *
     * @return list<array{id: string, name: string}>
     */
    public function recentlyEdited(string $workspaceId, int $limit): array;

    public function countByWorkspace(string $workspaceId): int;

    public function findBySlug(string $workspaceId, string $slug): ?Website;

    public function findByDomain(string $domain): ?Website;

    /** The website a deployed page identifies itself with. */
    public function findByRuntimeKey(string $runtimeKey): ?Website;
}
