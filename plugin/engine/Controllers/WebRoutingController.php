<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Services\WebRoutingService;
use NCanvas\Framework\Workspace\WorkspaceContextService;

final class WebRoutingController extends WebApiController
{
    public function __construct(
        AuthService $auth,
        WorkspaceContextService $workspaceContext,
        private readonly WebRoutingService $routing,
        private readonly \NCanvas\Engine\Services\WebPermissionService $permissions,
    ) {
        parent::__construct($auth, $workspaceContext);
    }

    public function listRedirects(Request $request, string $websiteId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.redirects.view');
            $workspaceId = $this->requireWorkspaceId();
            $this->permissions->requireWebsite($workspaceId, $websiteId, 'web.redirects.view');

            $data = $this->routing->listRedirects($websiteId);

            return $this->success(['redirects' => $data]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function storeRedirect(Request $request, string $websiteId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.redirects.create');
            $workspaceId = $this->requireWorkspaceId();
            $this->permissions->requireWebsite($workspaceId, $websiteId, 'web.redirects.create');

            $body = $request->getJsonBody();
            $redirect = $this->routing->createRedirect($workspaceId, $websiteId, $body, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['redirect' => $redirect->toArray()], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function updateRedirect(Request $request, string $websiteId, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.redirects.update');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $redirect = $this->routing->updateRedirect($workspaceId, $websiteId, $id, $body, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['redirect' => $redirect->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function destroyRedirect(Request $request, string $websiteId, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.redirects.delete');
            $workspaceId = $this->requireWorkspaceId();

            $this->routing->deleteRedirect($workspaceId, $websiteId, $id, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['message' => 'Redirect deleted']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function sitemap(Request $request, string $websiteId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.redirects.view');
            $workspaceId = $this->requireWorkspaceId();
            $this->permissions->requireWebsite($workspaceId, $websiteId, 'web.redirects.view');

            $data = $this->routing->generateSitemap($websiteId);

            return $this->success(['sitemap' => $data]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function robots(Request $request, string $websiteId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.redirects.view');
            $workspaceId = $this->requireWorkspaceId();
            $this->permissions->requireWebsite($workspaceId, $websiteId, 'web.redirects.view');

            $data = $this->routing->generateRobotsTxt($websiteId);

            return $this->success(['robots' => $data]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /**
     * Which page of this website an address names.
     *
     * The authoring preview follows a link inside the previewed site by asking
     * this, rather than by taking the path apart in the browser: redirects,
     * locale prefixes and the fallback from a path to a slug are routing rules,
     * and they are answered where they are defined.
     */
    public function resolvePath(Request $request, string $websiteId): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.pages.view');
            $workspaceId = $this->requireWorkspaceId();
            $this->permissions->requireWebsite($workspaceId, $websiteId, 'web.pages.view');

            $path = $request->getQueryParams()['path'] ?? '/';

            return $this->success(['resolution' => $this->routing->resolvePath($websiteId, is_string($path) ? $path : '/')]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }
}
