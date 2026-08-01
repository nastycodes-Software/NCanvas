<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Services\WebModuleSettingsService;
use NCanvas\Framework\Workspace\WorkspaceContextService;

/**
 * Web → Settings: the module's workspace-wide settings. The data export
 * and import behind the Settings screen's "Data" tab go through the
 * framework's transfer API (`/api/v1/transfer/web`), described by
 * {@see \NCanvas\Engine\Transfer\WebTransferSchema}.
 */
final class WebSettingsController extends WebApiController
{
    public function __construct(
        AuthService $auth,
        WorkspaceContextService $workspaceContext,
        private readonly WebModuleSettingsService $settings,
    ) {
        parent::__construct($auth, $workspaceContext);
    }

    public function show(Request $request): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.settings.manage');
            $workspaceId = $this->requireWorkspaceId();

            return $this->success(['settings' => $this->settings->get($workspaceId)]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function update(Request $request): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.settings.manage');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $settings = $this->settings->update($workspaceId, is_array($body) ? $body : [], $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['settings' => $settings]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }
}
