<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Services\WebNavigationService;
use NCanvas\Framework\Workspace\WorkspaceContextService;

final class WebNavigationController extends WebApiController
{
    public function __construct(
        AuthService $auth,
        WorkspaceContextService $workspaceContext,
        private readonly WebNavigationService $navigation,
    ) {
        parent::__construct($auth, $workspaceContext);
    }

    public function index(Request $request, string $websiteId): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.navigation.view');
            $workspaceId = $this->requireWorkspaceId();

            $data = $this->navigation->listMenus($workspaceId, $websiteId);

            return $this->success(['menus' => $data]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function store(Request $request, string $websiteId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.navigation.create');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $menu = $this->navigation->createMenu($workspaceId, $websiteId, $body, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['menu' => $menu->toArray()], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function show(Request $request, string $websiteId, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.navigation.view');
            $workspaceId = $this->requireWorkspaceId();

            $menu = $this->navigation->getMenu($workspaceId, $id);

            return $this->success(['menu' => $menu->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function update(Request $request, string $websiteId, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.navigation.update');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $menu = $this->navigation->updateMenu($workspaceId, $id, $body, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['menu' => $menu->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function destroy(Request $request, string $websiteId, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.navigation.delete');
            $workspaceId = $this->requireWorkspaceId();

            $this->navigation->deleteMenu($workspaceId, $id, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['message' => 'Menu deleted']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function listItems(Request $request, string $websiteId, string $menuId): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.navigation.view');
            $workspaceId = $this->requireWorkspaceId();

            $data = $this->navigation->listMenuItems($workspaceId, $menuId);

            return $this->success(['items' => $data]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function storeItem(Request $request, string $websiteId, string $menuId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.navigation.update');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $item = $this->navigation->createMenuItem($workspaceId, $menuId, $body, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['item' => $item->toArray()], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function updateItem(Request $request, string $websiteId, string $menuId, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.navigation.update');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $item = $this->navigation->updateMenuItem($workspaceId, $id, $body, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['item' => $item->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function destroyItem(Request $request, string $websiteId, string $menuId, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.navigation.update');
            $workspaceId = $this->requireWorkspaceId();

            $this->navigation->deleteMenuItem($workspaceId, $id, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['message' => 'Menu item deleted']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function reorderItems(Request $request, string $websiteId, string $menuId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.navigation.update');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $itemIds = $body['item_ids'] ?? $body;
            $this->navigation->reorderMenuItems(
                $workspaceId,
                $menuId,
                is_array($itemIds) ? $itemIds : [],
                $this->httpEventContext($request, (string) $user->getId()),
            );

            return $this->success(['message' => 'Menu items reordered']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function moveItem(Request $request, string $websiteId, string $menuId, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.navigation.update');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $newParentId = isset($body['parent_id']) && $body['parent_id'] !== '' ? (string) $body['parent_id'] : null;
            $position = (int) ($body['position'] ?? 0);

            $item = $this->navigation->moveMenuItem($workspaceId, $id, $newParentId, $position, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['item' => $item->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function getMenuTree(Request $request, string $websiteId, string $menuId): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.navigation.view');
            $workspaceId = $this->requireWorkspaceId();

            $tree = $this->navigation->getMenuTree($workspaceId, $menuId);

            return $this->success(['tree' => $tree]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function generateFromPages(Request $request, string $websiteId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.navigation.create');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $identifier = (string) ($body['identifier'] ?? 'main');

            $menu = $this->navigation->generateFromPages($workspaceId, $websiteId, $identifier, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['menu' => $menu->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function getRenderedMenu(Request $request, string $websiteId, string $identifier): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.navigation.view');
            $workspaceId = $this->requireWorkspaceId();

            $menu = $this->navigation->renderableMenuFor($workspaceId, $websiteId, $identifier);
            if ($menu === null) {
                return $this->error('Menu not found.', 404, 'WEB_NOT_FOUND');
            }

            return $this->success(['menu' => $menu]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /**
     * Every menu of this website, resolved, keyed by identifier.
     *
     * The Builder canvas draws a nav element's real items from this, so what an
     * author sees while placing a header is what the published page renders.
     */
    public function renderableMenus(Request $request, string $websiteId): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.navigation.view');
            $workspaceId = $this->requireWorkspaceId();

            // `?locale=` resolves the menus in one of the website's languages.
            // The Builder canvas asks for the language it is showing, so a
            // header previews with the labels and links that language will get.
            $locale = $request->getQueryParams()['locale'] ?? null;
            $locale = is_string($locale) ? $locale : null;

            $menus = [];
            foreach ($this->navigation->listMenus($workspaceId, $websiteId) as $menu) {
                $identifier = (string) ($menu['identifier'] ?? '');
                $resolved = $identifier !== '' ? $this->navigation->renderableMenu($websiteId, $identifier, $locale) : null;
                if ($resolved !== null) {
                    $menus[$identifier] = $resolved;
                }
            }

            return $this->success(['menus' => (object) $menus]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }
}
