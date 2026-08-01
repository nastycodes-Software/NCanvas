<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Services\WebPageService;
use NCanvas\Framework\Workspace\WorkspaceContextService;

final class WebPageController extends WebApiController
{
    public function __construct(
        AuthService $auth,
        WorkspaceContextService $workspaceContext,
        private readonly WebPageService $pages,
    ) {
        parent::__construct($auth, $workspaceContext);
    }

    public function index(Request $request, string $websiteId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.view');
            $workspaceId = $this->requireWorkspaceId();

            $data = $this->pages->listPages($workspaceId, $websiteId);

            return $this->success(['pages' => $data]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function store(Request $request, string $websiteId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.create');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $page = $this->pages->createPage($workspaceId, $websiteId, $body, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['page' => $page->toArray()], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function show(Request $request, string $websiteId, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.view');
            $workspaceId = $this->requireWorkspaceId();

            $page = $this->pages->getPage($workspaceId, $websiteId, $id);

            return $this->success(['page' => $page->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function update(Request $request, string $websiteId, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.update');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $page = $this->pages->updatePage($workspaceId, $websiteId, $id, $body, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['page' => $page->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function destroy(Request $request, string $websiteId, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.delete');
            $workspaceId = $this->requireWorkspaceId();

            $this->pages->deletePage($workspaceId, $websiteId, $id, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['message' => 'Page deleted']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function duplicate(Request $request, string $websiteId, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.create');
            $workspaceId = $this->requireWorkspaceId();

            $page = $this->pages->duplicatePage($workspaceId, $websiteId, $id, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['page' => $page->toArray()], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function move(Request $request, string $websiteId, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.update');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $newParentId = isset($body['parent_id']) && $body['parent_id'] !== '' ? (string) $body['parent_id'] : null;
            $position = (int) ($body['position'] ?? 0);

            $page = $this->pages->movePage($workspaceId, $websiteId, $id, $newParentId, $position, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['page' => $page->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }
}
