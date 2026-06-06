<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebAsset;

interface WebAssetRepositoryContract
{
    public function create(WebAsset $asset): WebAsset;

    /**
     * @param array<string, mixed> $data
     */
    public function update(string $id, array $data): WebAsset;

    public function delete(string $id): void;

    public function findById(string $id): ?WebAsset;

    /**
     * @return WebAsset[]
     */
    public function findByWebsite(string $websiteId): array;

    /**
     * Files owned by the workspace rather than by one website.
     *
     * @return WebAsset[]
     */
    public function findShared(string $workspaceId): array;

    /**
     * @return WebAsset[]
     */
    public function findByFolder(string $folderId): array;

    /**
     * @return WebAsset[]
     */
    public function search(string $websiteId, string $query, int $limit = 25): array;

    /**
     * @return WebAsset[]
     */
    public function searchShared(string $workspaceId, string $query, int $limit = 25): array;

    public function countByWebsite(string $websiteId): int;

    public function totalSizeByWebsite(string $websiteId): int;

    /** Bytes of live assets across the whole workspace — what a storage allowance is measured against. */
    public function totalSizeByWorkspace(string $workspaceId): int;

    /** The picture the product brought along under this key, when it is in the library. */
    public function findLibrary(string $key): ?WebAsset;
}
