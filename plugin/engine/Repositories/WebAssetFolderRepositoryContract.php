<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebAssetFolder;

interface WebAssetFolderRepositoryContract
{
    public function create(WebAssetFolder $folder): WebAssetFolder;

    /**
     * @param array<string, mixed> $data
     */
    public function update(string $id, array $data): WebAssetFolder;

    public function delete(string $id): void;

    public function findById(string $id): ?WebAssetFolder;

    /**
     * @return WebAssetFolder[]
     */
    public function findByWebsite(string $websiteId): array;

    /**
     * @return WebAssetFolder[]
     */
    public function findByParent(string $parentId): array;

    /**
     * @return WebAssetFolder[]
     */
    public function findRootFolders(string $websiteId): array;
}
