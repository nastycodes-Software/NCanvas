<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Services\WebThemeService;
use NCanvas\Engine\Services\WebPermissionService;
use NCanvas\Framework\Workspace\WorkspaceContextService;

final class WebThemeController extends WebApiController
{
    public function __construct(
        AuthService $auth,
        WorkspaceContextService $workspaceContext,
        private readonly WebThemeService $themes,
        private readonly WebPermissionService $permissions,
    ) {
        parent::__construct($auth, $workspaceContext);
    }

    public function index(Request $request): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.themes.view');
            $workspaceId = $this->requireWorkspaceId();

            $data = $this->themes->listThemes($workspaceId);

            return $this->success(['themes' => $data]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function store(Request $request): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.themes.create');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $theme = $this->themes->createTheme($workspaceId, $body, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['theme' => $this->themes->presentTheme($workspaceId, $theme)], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function show(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.themes.view');
            $workspaceId = $this->requireWorkspaceId();

            $theme = $this->themes->getTheme($workspaceId, $id);

            return $this->success(['theme' => $this->themes->presentTheme($workspaceId, $theme)]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function update(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.themes.update');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $theme = $this->themes->updateTheme($workspaceId, $id, $body, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['theme' => $this->themes->presentTheme($workspaceId, $theme)]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function destroy(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.themes.delete');
            $workspaceId = $this->requireWorkspaceId();

            $this->themes->deleteTheme($workspaceId, $id, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['message' => 'Theme deleted']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function setDefault(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.themes.update');
            $workspaceId = $this->requireWorkspaceId();

            $this->themes->setDefault($workspaceId, $id, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['message' => 'Default theme set']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function applyTheme(Request $request, string $websiteId, string $themeId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.themes.update');
            $workspaceId = $this->requireWorkspaceId();
            $this->permissions->requireWebsite($workspaceId, $websiteId, 'apply theme');

            $body = $request->getJsonBody();
            $overrides = is_array($body['overrides'] ?? null) ? $body['overrides'] : [];

            $websiteTheme = $this->themes->applyTheme($websiteId, $workspaceId, $themeId, $overrides, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['website_theme' => $websiteTheme->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function getWebsiteTheme(Request $request, string $websiteId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.themes.view');
            $workspaceId = $this->requireWorkspaceId();
            $this->permissions->requireWebsite($workspaceId, $websiteId, 'view theme');

            $websiteTheme = $this->themes->getWebsiteTheme($websiteId, $workspaceId);
            $effectiveStyles = $this->themes->getEffectiveStyles($websiteId, $workspaceId);

            return $this->success([
                'website_theme' => $websiteTheme !== null ? $websiteTheme->toArray() : null,
                'effective_styles' => $effectiveStyles,
            ]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function updateWebsiteTheme(Request $request, string $websiteId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.themes.update');
            $workspaceId = $this->requireWorkspaceId();
            $this->permissions->requireWebsite($workspaceId, $websiteId, 'update theme');

            $body = $request->getJsonBody();
            $overrides = is_array($body['overrides'] ?? $body) ? ($body['overrides'] ?? $body) : [];

            $websiteTheme = $this->themes->updateWebsiteTheme($websiteId, $workspaceId, $overrides, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['website_theme' => $websiteTheme->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function seedDefaults(Request $request): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.themes.create');
            $workspaceId = $this->requireWorkspaceId();

            $this->themes->seedDefaultThemes($workspaceId, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['message' => 'Default themes seeded']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function toggleEnabled(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.themes.update');
            $workspaceId = $this->requireWorkspaceId();

            $theme = $this->themes->toggleEnabled($workspaceId, $id, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['theme' => $this->themes->presentTheme($workspaceId, $theme)]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function exportTheme(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.themes.view');
            $workspaceId = $this->requireWorkspaceId();

            $export = $this->themes->exportTheme($workspaceId, $id);

            return $this->success(['export' => $export]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function importTheme(Request $request): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.themes.create');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $theme = $this->themes->importTheme($workspaceId, $body, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['theme' => $theme->toArray()], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function listEnabledThemes(Request $request): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.themes.view');
            $workspaceId = $this->requireWorkspaceId();

            $data = $this->themes->listEnabledThemes($workspaceId);

            return $this->success(['themes' => $data]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }
}
