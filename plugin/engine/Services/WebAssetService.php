<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Http\UserFacingException;
use NCanvas\Framework\Core\Events\BuildsEventPayloads;
use NCanvas\Framework\Core\Events\EventBusContract;
use NCanvas\Framework\Core\Events\EventContext;
use NCanvas\Engine\Domain\WebAsset;
use NCanvas\Engine\Domain\WebAssetFolder;
use NCanvas\Engine\Entitlements\WebStorageAllowance;
use NCanvas\Engine\Repositories\WebAssetFolderRepositoryContract;
use NCanvas\Engine\Repositories\WebAssetRepositoryContract;
use NCanvas\Engine\Support\IdGenerator;
use NCanvas\Engine\Support\WebAssetStorage;
use NCanvas\Framework\Workspace\WorkspaceContextService;
use NCanvas\Framework\Http\Message\UploadedFileInterface;

/**
 * The one asset library, in its two scopes.
 *
 * Every method that names a website takes `null` for the workspace-shared
 * scope, so a shared file goes through exactly the same creation, permission,
 * usage and deletion path as a website file. There is no second library: the
 * scope is a parameter, not an implementation.
 */
final class WebAssetService
{
    use BuildsEventPayloads;

    /** The largest size a record may declare: what the signed size column holds. */
    private const MAX_DECLARED_SIZE = 2147483647;

    /** The plan's storage allowance (`web.storage_mb`); null checks nothing. */
    private readonly ?WebStorageAllowance $storageAllowance;

    public function __construct(
        private readonly WebAssetRepositoryContract $assets,
        private readonly WebAssetFolderRepositoryContract $folders,
        private readonly WebAssetUsageService $usage,
        private readonly WebPermissionService $permissions,
        private readonly IdGenerator $ids,
        private readonly ?WebAssetStorage $storage = null,
        private readonly ?EventBusContract $eventBus = null,
        private readonly ?WorkspaceContextService $workspaceContext = null,
        ?\NCanvas\Framework\Platform\Entitlements\EntitlementResolver $entitlements = null,
        ?WebStorageAllowance $storageAllowance = null,
    ) {
        // The provider passes the allowance that counts assets and font files
        // on the shared connection; a caller with only the resolver gets one
        // that counts this library's rows.
        $this->storageAllowance = $storageAllowance ?? ($entitlements !== null
            ? new WebStorageAllowance($entitlements, fn (string $workspaceId): int => $this->assets->totalSizeByWorkspace($workspaceId))
            : null);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAssets(string $workspaceId, ?string $websiteId): array
    {
        return array_map(static fn(WebAsset $asset): array => $asset->toArray(), $this->scopedAssets($workspaceId, $websiteId));
    }

    /**
     * Everything a document on this website may point at: the site's own files
     * plus the shared ones. This is what the Builder's picker offers, and it is
     * the same set the renderer will resolve.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAvailableAssets(string $workspaceId, ?string $websiteId): array
    {
        $assets = $websiteId === null
            ? $this->assets->findShared($workspaceId)
            : [...$this->scopedAssets($workspaceId, $websiteId), ...$this->assets->findShared($workspaceId)];

        return array_map(static fn (WebAsset $asset): array => $asset->toArray(), $assets);
    }

    /**
     * The library list with how often each file is actually referenced, so an
     * author can see what is safe to remove without opening every asset.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAssetsWithUsage(string $workspaceId, ?string $websiteId): array
    {
        $assets = $this->scopedAssets($workspaceId, $websiteId);
        $paths = [];
        foreach ($assets as $asset) {
            $paths[$asset->id] = $asset->path;
        }
        $counts = $this->usage->usageCounts($workspaceId, $paths);

        return array_map(
            static fn (WebAsset $asset): array => [...$asset->toArray(), 'usage_count' => $counts[$asset->id] ?? 0],
            $assets,
        );
    }

    /**
     * @return list<array{type: string, id: string, name: string, status: ?string, website_id: ?string, editable: bool}>
     */
    public function assetUsages(string $workspaceId, ?string $websiteId, string $assetId): array
    {
        $asset = $this->getAsset($workspaceId, $websiteId, $assetId);

        return $this->usage->usages($workspaceId, $asset->path);
    }

    /**
     * The asset addressed in this scope.
     *
     * An asset is reachable through the scope that owns it and no other, so a
     * website request can neither read nor edit a sibling site's file, and a
     * shared file is managed only through the shared scope.
     */
    public function getAsset(string $workspaceId, ?string $websiteId, string $assetId): WebAsset
    {
        $asset = $this->assets->findById($assetId);
        if ($asset === null) {
            throw UserFacingException::notFound('web.errors.asset_not_found', ['id' => $assetId], 'WEB_ASSET_NOT_FOUND');
        }

        if ($asset->websiteId !== $websiteId || $asset->workspaceId !== $workspaceId) {
            throw UserFacingException::notFound('web.errors.asset_not_found', ['id' => $assetId], 'WEB_ASSET_NOT_FOUND');
        }

        return $asset;
    }

    /**
     * The files this scope owns, and only those.
     *
     * The workspace filter is not redundant with the website one: a website id
     * from another workspace would otherwise list that tenant's library.
     *
     * @return list<WebAsset>
     */
    private function scopedAssets(string $workspaceId, ?string $websiteId): array
    {
        if ($websiteId === null) {
            return $this->assets->findShared($workspaceId);
        }

        return array_values(array_filter(
            $this->assets->findByWebsite($websiteId),
            static fn (WebAsset $asset): bool => $asset->workspaceId === $workspaceId,
        ));
    }

    /**
     * Guard a write in this scope.
     *
     * A website scope is checked against the website it names; the shared scope
     * has no website of its own, and the caller has already established that the
     * user may act in this workspace.
     */
    private function requireScope(string $workspaceId, ?string $websiteId, string $capability): void
    {
        if ($websiteId !== null) {
            $this->permissions->requireWebsite($workspaceId, $websiteId, $capability);
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function createAsset(string $workspaceId, ?string $websiteId, array $payload, ?EventContext $context = null): WebAsset
    {
        $this->requireScope($workspaceId, $websiteId, 'web.assets.create');
        $now = $this->now();

        $filename = $this->requiredString($payload['filename'] ?? '', 'web.errors.filename_required');
        $mimeType = $this->requiredString($payload['mime_type'] ?? '', 'web.errors.asset_mime_required');
        // A record without an upload may name a file, but only one of its own
        // scope: deleting the record deletes the file it names.
        $path = $this->nullableString($payload['path'] ?? null);
        if ($path !== null && !WebAssetStorage::isInScope($path, WebAssetStorage::scopeSegment($workspaceId, $websiteId))) {
            throw UserFacingException::invalid('web.errors.asset_path_other_scope');
        }
        // The size is what the plan's storage counts, so it is never taken on
        // trust where the file is at hand, and never below nothing: a negative
        // size would lower the workspace's total.
        $fileSize = $this->storedSize($path) ?? $this->declaredSize($payload['file_size'] ?? null);
        $folderId = $this->folderIn($workspaceId, $websiteId, $payload['folder_id'] ?? null);
        $this->storageAllowance?->assertRoomFor($workspaceId, $fileSize);

        $asset = new WebAsset(
            id: $this->ids->generate('asset'),
            websiteId: $websiteId,
            workspaceId: $workspaceId,
            folderId: $folderId,
            filename: $filename,
            originalFilename: (string) ($payload['original_filename'] ?? $filename),
            mimeType: $mimeType,
            fileSize: $fileSize,
            path: $path,
            alt: $this->nullableString($payload['alt'] ?? null),
            title: $this->nullableString($payload['title'] ?? null),
            width: (int) ($payload['width'] ?? 0),
            height: (int) ($payload['height'] ?? 0),
            metadata: is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [],
            createdAt: $now,
            updatedAt: $now,
        );

        $created = $this->charged($workspaceId, $fileSize, fn (): WebAsset => $this->assets->create($asset));
        $this->emit('web.asset.created', ['asset' => $created->toArray()], $context, $created->id, 'asset');

        return $created;
    }

    /**
     * Write a row that stores `$bytes` more under the plan's allowance: the
     * count is taken after the workspace's subject lock and the row written
     * in the same transaction, so two uploads finishing together cannot both
     * take the last megabytes.
     *
     * @template T
     * @param \Closure(): T $write
     * @return T
     */
    private function charged(string $workspaceId, int $bytes, \Closure $write): mixed
    {
        return $this->storageAllowance === null ? $write() : $this->storageAllowance->guard($workspaceId, $bytes, $write);
    }

    /** The size of the managed file a record names, when that file is on this disk. */
    private function storedSize(?string $path): ?int
    {
        $file = $this->storage?->managedFile($path);
        if ($file === null || !is_file($file)) {
            return null;
        }
        $size = filesize($file);

        return $size === false ? null : $size;
    }

    /** A size a record declares: a whole number of bytes, none when absent. */
    private function declaredSize(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }
        if (is_string($value) && preg_match('/^\d{1,10}$/', trim($value)) === 1) {
            $value = (int) trim($value);
        } elseif (is_float($value) && $value >= 0 && $value <= self::MAX_DECLARED_SIZE && floor($value) === $value) {
            $value = (int) $value;
        }
        if (!is_int($value) || $value < 0 || $value > self::MAX_DECLARED_SIZE) {
            throw UserFacingException::invalid('web.errors.asset_file_size_invalid', [], 'WEB_ASSET_FILE_SIZE_INVALID');
        }

        return $value;
    }

    /**
     * A picture this product brings along, as a shared asset of the workspace.
     * `$key` names it for good: the workspace holds it once, however many
     * websites use it.
     *
     * @param array{alt?: ?string, title?: ?string} $meta
     */
    public function adoptPicture(string $workspaceId, string $key, string $sourceFile, array $meta = [], ?EventContext $context = null): WebAsset
    {
        if ($this->storage === null) {
            throw new \RuntimeException('Asset storage is not configured.');
        }
        $asset = $this->assets->findLibrary($key);
        $file = $asset !== null ? $this->storage->managedFile($asset->path) : null;
        if ($file !== null && is_file($file)) {
            return $asset;
        }
        $bytes = file_get_contents($sourceFile);
        $info = getimagesize($sourceFile);
        if ($bytes === false || $info === false) {
            throw new \RuntimeException("The library picture [{$key}] cannot be read.");
        }
        $this->storageAllowance?->assertRoomFor($workspaceId, strlen($bytes));
        $id = $this->ids->generate('asset');
        $filename = basename($sourceFile);
        $path = $this->storage->importBytes($filename, $bytes);
        $now = $this->now();
        try {
            $created = $this->charged($workspaceId, strlen($bytes), fn (): WebAsset => $this->assets->create(new WebAsset(
                id: $id, websiteId: null, workspaceId: $workspaceId, folderId: null, filename: $filename, originalFilename: basename($sourceFile),
                mimeType: (string) $info['mime'], fileSize: strlen($bytes), path: $path,
                alt: $this->nullableString($meta['alt'] ?? null), title: $this->nullableString($meta['title'] ?? null),
                width: (int) $info[0], height: (int) $info[1], metadata: ['library' => $key], createdAt: $now, updatedAt: $now,
            )));
        } catch (\Throwable $e) {
            $this->storage->delete($path);
            throw $e;
        }
        $this->emit('web.asset.created', ['asset' => $created->toArray()], $context, $created->id, 'asset');

        return $created;
    }

    /**
     * Persist a real file upload and create the asset record for it.
     *
     * @param array<string, mixed> $meta Optional folder_id, alt, title
     *
     * @throws \RuntimeException on validation failure (nothing is persisted)
     */
    public function storeUploadedFile(
        string $workspaceId,
        ?string $websiteId,
        UploadedFileInterface $file,
        array $meta = [],
        ?EventContext $context = null,
    ): WebAsset {
        $this->requireScope($workspaceId, $websiteId, 'web.assets.create');

        if ($this->storage === null) {
            throw new \RuntimeException('Asset storage is not configured.');
        }

        // Checked before a byte is stored, so a refusal leaves nothing behind;
        // the check that holds follows under the lock, with the stored size.
        $this->storageAllowance?->assertRoomFor($workspaceId, max(0, (int) ($file->getSize() ?? 0)));
        $folderId = $this->folderIn($workspaceId, $websiteId, $meta['folder_id'] ?? null);

        $assetId = $this->ids->generate('asset');

        try {
            $stored = $this->storage->store($file, WebAssetStorage::scopeSegment($workspaceId, $websiteId), $assetId);
        } catch (\Throwable $e) {
            throw new \RuntimeException($e->getMessage(), 0, $e);
        }

        $now = $this->now();

        try {
            $asset = new WebAsset(
                id: $assetId,
                websiteId: $websiteId,
                workspaceId: $workspaceId,
                folderId: $folderId,
                filename: $stored['filename'],
                originalFilename: trim((string) ($file->getClientFilename() ?? '')) !== ''
                    ? (string) $file->getClientFilename()
                    : $stored['filename'],
                mimeType: $stored['mime_type'],
                fileSize: $stored['size'],
                path: $stored['path'],
                alt: $this->nullableString($meta['alt'] ?? null),
                title: $this->nullableString($meta['title'] ?? null),
                width: $stored['width'],
                height: $stored['height'],
                metadata: [],
                createdAt: $now,
                updatedAt: $now,
            );

            $created = $this->charged($workspaceId, (int) $stored['size'], fn (): WebAsset => $this->assets->create($asset));
        } catch (\Throwable $e) {
            // Do not leave orphaned files behind when persistence fails or
            // the last megabytes went to another upload in the meantime.
            $this->storage->delete($stored['path']);
            throw $e;
        }

        $this->emit('web.asset.created', ['asset' => $created->toArray()], $context, $created->id, 'asset');

        return $created;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function updateAsset(string $workspaceId, ?string $websiteId, string $assetId, array $payload, ?EventContext $context = null): WebAsset
    {
        $asset = $this->getAsset($workspaceId, $websiteId, $assetId);
        $updates = [];

        foreach (['alt', 'title', 'folder_id'] as $field) {
            if (array_key_exists($field, $payload)) {
                $updates[$field] = $payload[$field];
            }
        }

        // The display name is editable; the stored file name is not, so renaming
        // never invalidates a URL a published page already points at.
        if (array_key_exists('filename', $payload)) {
            $updates['filename'] = $this->requiredString($payload['filename'], 'web.errors.filename_required');
        }

        if (array_key_exists('folder_id', $updates) && is_string($updates['folder_id']) && $updates['folder_id'] !== '') {
            $updates['folder_id'] = $this->folderIn($workspaceId, $websiteId, $updates['folder_id']);
        }

        if (array_key_exists('metadata', $payload) && is_array($payload['metadata'])) {
            $updates['metadata_json'] = $payload['metadata'];
        }

        $updated = $this->assets->update($assetId, $updates);
        $this->emit('web.asset.updated', ['asset' => $updated->toArray()], $context, $assetId, 'asset', array_keys($updates));

        return $updated;
    }

    public function deleteAsset(string $workspaceId, ?string $websiteId, string $assetId, ?EventContext $context = null): void
    {
        $asset = $this->getAsset($workspaceId, $websiteId, $assetId);
        // Refused rather than silently breaking whatever still points at it.
        $this->usage->assertDeletable($workspaceId, $asset->path);
        $this->assets->delete($assetId);
        // Only bytes of the asset's own scope go with it; a row written before
        // paths were checked may name another scope's file.
        if (WebAssetStorage::isInScope($asset->path, WebAssetStorage::scopeSegment($asset->workspaceId, $asset->websiteId))) {
            $this->storage?->delete($asset->path);
        }
        $this->emit('web.asset.deleted', ['asset_id' => $assetId], $context, $assetId, 'asset');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function search(string $workspaceId, ?string $websiteId, string $query, int $limit = 25): array
    {
        $matches = $websiteId === null
            ? $this->assets->searchShared($workspaceId, $query, $limit)
            : $this->assets->search($websiteId, $query, $limit);

        return array_map(static fn(WebAsset $asset): array => $asset->toArray(), $matches);
    }

    /**
     * The folders of a website, asked for from a workspace: only a website of
     * that workspace answers, and only with the folders its workspace made.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listFolders(string $workspaceId, string $websiteId): array
    {
        $this->permissions->requireWebsite($workspaceId, $websiteId, 'web.assets.view');

        return array_values(array_map(
            static fn(WebAssetFolder $folder): array => $folder->toArray(),
            array_filter($this->folders->findByWebsite($websiteId), static fn (WebAssetFolder $folder): bool => $folder->workspaceId === $workspaceId),
        ));
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function createFolder(string $workspaceId, string $websiteId, array $payload): WebAssetFolder
    {
        $this->permissions->requireWebsite($workspaceId, $websiteId, 'web.assets.create');
        $now = $this->now();
        $name = $this->requiredString($payload['name'] ?? '', 'web.errors.folder_name_required');
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        // A folder nests under a folder of the same website only: deleting a
        // folder deletes what is under it, so a folder filed under another
        // website's would go with that website.
        $parentId = $this->folderIn($workspaceId, $websiteId, $payload['parent_id'] ?? null);

        $folder = new WebAssetFolder(
            id: $this->ids->generate('folder'),
            websiteId: $websiteId,
            workspaceId: $workspaceId,
            parentId: $parentId,
            name: $name,
            slug: $slug,
            position: (int) ($payload['position'] ?? 0),
            metadata: is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [],
            createdAt: $now,
            updatedAt: $now,
        );

        return $this->folders->create($folder);
    }

    public function deleteFolder(string $workspaceId, string $websiteId, string $folderId): void
    {
        $folder = $this->folders->findById($folderId);
        if ($folder === null) {
            throw UserFacingException::notFound('web.errors.folder_not_found', ['id' => $folderId], 'WEB_FOLDER_NOT_FOUND');
        }

        if ($folder->websiteId !== $websiteId || $folder->workspaceId !== $workspaceId) {
            throw UserFacingException::notFound('web.errors.folder_not_found', ['id' => $folderId], 'WEB_FOLDER_NOT_FOUND');
        }

        $this->folders->delete($folderId);
    }

    private function emit(string $event, array $payload, ?EventContext $context, string $entityId, string $entityType, array $changed = []): void
    {
        $this->eventBus?->emit($event, $this->eventPayload($payload, $context, $entityId, $entityType, $changed), $context);
    }

    private function now(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);
    }

    private function requiredString(mixed $value, string $key): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            throw UserFacingException::invalid($key);
        }

        return $value;
    }

    private function nullableString(mixed $value): ?string
    {
        $value = isset($value) ? trim((string) $value) : '';

        return $value !== '' ? $value : null;
    }

    /**
     * The folder a file or folder is to be filed under, when it may be: a
     * folder of the same website in the same workspace. Folders organize one
     * website's library; a shared file has no site to be filed under, so it
     * has no folder. No folder given is no folder.
     */
    private function folderIn(string $workspaceId, ?string $websiteId, mixed $folderId): ?string
    {
        $folderId = $this->nullableString($folderId);
        if ($folderId === null) {
            return null;
        }
        if ($websiteId === null) {
            throw UserFacingException::invalid('web.errors.shared_asset_no_folder');
        }
        $folder = $this->folders->findById($folderId);
        if ($folder === null || $folder->websiteId !== $websiteId || $folder->workspaceId !== $workspaceId) {
            throw UserFacingException::invalid('web.errors.folder_other_website');
        }

        return $folder->id;
    }
}
