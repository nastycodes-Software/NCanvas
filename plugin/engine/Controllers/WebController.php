<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Services\WebDashboardService;
use NCanvas\Engine\Services\WebsiteService;
use NCanvas\Engine\Services\WebAssetService;
use NCanvas\Framework\Workspace\WorkspaceContextService;

final class WebController extends WebApiController
{
    public function __construct(
        AuthService $auth,
        WorkspaceContextService $workspaceContext,
        private readonly WebsiteService $websites,
        private readonly WebAssetService $assets,
        private readonly WebDashboardService $dashboard,
    ) {
        parent::__construct($auth, $workspaceContext);
    }

    /**
     * The module's dashboard: totals, every website with its publication and
     * deployment state, what needs attention, and what changed last. One
     * request; the service reads it in a handful of aggregate queries.
     */
    public function dashboard(Request $request): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.dashboard.view');
            $workspaceId = $this->requireWorkspaceId();

            // Who sent a submission is shown only to those who may read submissions.
            return $this->success(['dashboard' => $this->dashboard->overview($workspaceId)]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function search(Request $request): Response
    {
        try {
            $user = $this->auth->requireAuth();
            // What the module declares for its search (module.json): websites
            // and files are nothing a member without Web access may list.
            $this->requirePermission('web.websites.view');
            $workspaceId = $this->requireWorkspaceId();

            $query = (string) ($request->getQueryParam('q') ?? '');
            $limit = $this->intQuery($request, 'limit', 10);

            if ($query === '') {
                return $this->error('q query parameter is required', 422, 'WEB_VALIDATION_ERROR');
            }

            $websiteResults = $this->websites->search($workspaceId, $query, $limit);
            // Shared files belong to no website, so they would be missed by a
            // per-site sweep — and they are exactly the ones reused most.
            $assetResults = $this->assets->search($workspaceId, null, $query, $limit);

            foreach ($websiteResults as $websiteData) {
                $websiteId = $websiteData['id'] ?? '';
                if ($websiteId !== '') {
                    $assetResults = array_merge($assetResults, $this->assets->search($workspaceId, $websiteId, $query, $limit));
                }
            }

            return $this->success([
                'results' => [
                    'websites' => $websiteResults,
                    'assets' => array_slice($assetResults, 0, $limit),
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function listUsers(Request $request): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.forms.update');
            $result = array_map(static fn (\WP_User $user): array => [
                'id' => $user->ID,
                'username' => $user->user_login,
                'display_name' => $user->display_name,
                'email' => $user->user_email,
                'profile_image' => null,
                'workspace_role' => $user->roles[0] ?? '',
            ], get_users(['capability' => 'edit_pages']));

            return $this->success(['users' => $result]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }
}
