<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Services\WebsiteFeatures;
use NCanvas\Engine\Services\WebsiteLibraryService;
use NCanvas\Engine\Services\WebsiteService;
use NCanvas\Framework\Workspace\WorkspaceContextService;

final class WebsiteController extends WebApiController
{
    public function __construct(
        AuthService $auth,
        WorkspaceContextService $workspaceContext,
        private readonly WebsiteService $websites,
        private readonly ?WebsiteFeatures $features = null,
        private readonly ?WebsiteLibraryService $library = null,
    ) {
        parent::__construct($auth, $workspaceContext);
    }

    public function index(Request $request): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.websites.view');
            $workspaceId = $this->requireWorkspaceId();

            $data = $this->websites->listWebsites($workspaceId);

            return $this->success(['websites' => $data]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function store(Request $request): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.websites.create');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $website = $this->websites->createWebsite($workspaceId, $user->getId(), $body, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['website' => $website->toArray()], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function show(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.websites.view');
            $workspaceId = $this->requireWorkspaceId();

            $website = $this->websites->getWebsite($workspaceId, $user->getId(), $id);

            return $this->success(['website' => $this->withFeatures($website->toArray())]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /**
     * GET /websites/{id}/library: the templates, components and forms this
     * website uses, for its own Templates, Components and Forms screens.
     */
    public function library(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.websites.view');
            $workspaceId = $this->requireWorkspaceId();

            // Also the access check: a website of another workspace is not found.
            $website = $this->websites->getWebsite($workspaceId, $user->getId(), $id);
            $used = $this->library?->usedBy($workspaceId, $website->id)
                ?? ['template_ids' => [], 'component_ids' => [], 'form_ids' => []];

            return $this->success($used);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function update(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.websites.update');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $website = $this->websites->updateWebsite($workspaceId, $user->getId(), $id, $body, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['website' => $this->withFeatures($website->toArray())]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function destroy(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.websites.delete');
            $workspaceId = $this->requireWorkspaceId();

            $this->websites->deleteWebsite($workspaceId, $user->getId(), $id, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['message' => 'Website deleted']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function duplicate(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.websites.create');
            $this->requirePermission('web.websites.view');
            $workspaceId = $this->requireWorkspaceId();

            $duplicate = $this->websites->duplicateWebsite($workspaceId, $user->getId(), $id, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['website' => $duplicate->toArray()], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /**
     * The website record with the optional areas it has switched on, so its
     * screens show a Shop or Analytics tab only when there is one.
     *
     * @param array<string, mixed> $website
     * @return array<string, mixed>
     */
    private function withFeatures(array $website): array
    {
        if ($this->features !== null && isset($website['id'])) {
            $website['features'] = $this->features->forWebsite((string) $website['id']);
        }

        return $website;
    }
}
