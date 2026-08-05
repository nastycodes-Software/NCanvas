<?php

declare(strict_types=1);

namespace NCanvas;

use NCanvas\Engine\Domain\WebAssetFolder;
use NCanvas\Engine\Repositories\WebAssetFolderRepositoryContract;

/** WordPress's media library has no folders. */
final class MediaFolders implements WebAssetFolderRepositoryContract
{
    public function create(WebAssetFolder $folder): WebAssetFolder
    {
        throw new \LogicException('The media library has no folders.');
    }

    public function update(string $id, array $data): WebAssetFolder
    {
        throw new \LogicException('The media library has no folders.');
    }

    public function delete(string $id): void
    {
    }

    public function findById(string $id): ?WebAssetFolder
    {
        return null;
    }

    public function findByWebsite(string $websiteId): array
    {
        return [];
    }

    public function findByParent(string $parentId): array
    {
        return [];
    }

    public function findRootFolders(string $websiteId): array
    {
        return [];
    }
}
