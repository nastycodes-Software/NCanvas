<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Services\WebAssetService;
use NCanvas\Framework\Workspace\WorkspaceContextService;

/**
 * The asset library, addressed in either of its two scopes.
 *
 * `/websites/{websiteId}/assets/…` manages one site's files;
 * `/assets/…` manages the workspace's shared files. Both go through the same
 * actions, and every action treats a missing `websiteId` as the shared scope —
 * so there is one library with one permission model, not two.
 */
final class WebAssetController extends WebApiController
{
    public function __construct(
        AuthService $auth,
        WorkspaceContextService $workspaceContext,
        private readonly WebAssetService $assets,
    ) {
        parent::__construct($auth, $workspaceContext);
    }

    public function index(Request $request, ?string $websiteId = null): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.assets.view');
            $workspaceId = $this->requireWorkspaceId();

            return $this->success(['assets' => $this->assets->listAssetsWithUsage($workspaceId, $websiteId)]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /**
     * Everything a document authored in this scope may reference.
     *
     * A Page may use its own website's files and the shared ones; a Page
     * Template or a Component may use only the shared ones, because they are
     * reused across websites. The Builder's picker asks this one question
     * instead of reimplementing the rule.
     */
    public function available(Request $request, ?string $websiteId = null): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.assets.view');
            $workspaceId = $this->requireWorkspaceId();

            return $this->success(['assets' => $this->assets->listAvailableAssets($workspaceId, $websiteId)]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function store(Request $request, ?string $websiteId = null): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.assets.create');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $asset = $this->assets->createAsset($workspaceId, $websiteId, $body, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['asset' => $asset->toArray()], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /**
     * Multipart file upload. Field name: "file".
     * Optional form fields: folder_id, alt, title.
     */
    public function upload(Request $request, ?string $websiteId = null): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.assets.create');
            $workspaceId = $this->requireWorkspaceId();

            $file = $request->getUploadedFiles()['file'] ?? null;
            if (!$file instanceof \NCanvas\Framework\Http\Message\UploadedFileInterface) {
                return $this->error('No file uploaded. Send multipart/form-data with a "file" field.', 400);
            }

            $body = $request->getParsedBody();
            $meta = [
                'folder_id' => is_array($body) ? ($body['folder_id'] ?? null) : null,
                'alt' => is_array($body) ? ($body['alt'] ?? null) : null,
                'title' => is_array($body) ? ($body['title'] ?? null) : null,
            ];

            $asset = $this->assets->storeUploadedFile(
                $workspaceId,
                $websiteId,
                $file,
                $meta,
                $this->httpEventContext($request, (string) $user->getId()),
            );

            return $this->success(['asset' => $asset->toArray(), 'url' => $asset->path], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function show(Request $request, string $id, ?string $websiteId = null): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.assets.view');
            $workspaceId = $this->requireWorkspaceId();

            $asset = $this->assets->getAsset($workspaceId, $websiteId, $id);

            return $this->success([
                'asset' => $asset->toArray(),
                'usages' => $this->assets->assetUsages($workspaceId, $websiteId, $id),
            ]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /** Where this file is referenced, so deletion is an informed decision. */
    public function usages(Request $request, string $id, ?string $websiteId = null): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.assets.view');
            $workspaceId = $this->requireWorkspaceId();

            return $this->success(['usages' => $this->assets->assetUsages($workspaceId, $websiteId, $id)]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function update(Request $request, string $id, ?string $websiteId = null): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.assets.update');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $asset = $this->assets->updateAsset($workspaceId, $websiteId, $id, $body, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['asset' => $asset->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function destroy(Request $request, string $id, ?string $websiteId = null): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.assets.delete');
            $workspaceId = $this->requireWorkspaceId();

            $this->assets->deleteAsset($workspaceId, $websiteId, $id, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['message' => 'Asset deleted']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function listFolders(Request $request, string $websiteId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.assets.view');
            $workspaceId = $this->requireWorkspaceId();

            $data = $this->assets->listFolders($workspaceId, $websiteId);

            return $this->success(['folders' => $data]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function storeFolder(Request $request, string $websiteId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.assets.create');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $folder = $this->assets->createFolder($workspaceId, $websiteId, $body);

            return $this->success(['folder' => $folder->toArray()], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function destroyFolder(Request $request, string $websiteId, string $folderId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.assets.delete');
            $workspaceId = $this->requireWorkspaceId();

            $this->assets->deleteFolder($workspaceId, $websiteId, $folderId);

            return $this->success(['message' => 'Folder deleted']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }
}
