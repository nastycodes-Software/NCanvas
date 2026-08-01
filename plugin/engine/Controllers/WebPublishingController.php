<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Services\WebPublishingService;
use NCanvas\Framework\Workspace\WorkspaceContextService;

final class WebPublishingController extends WebApiController
{
    public function __construct(
        AuthService $auth,
        WorkspaceContextService $workspaceContext,
        private readonly WebPublishingService $publishing,
    ) {
        parent::__construct($auth, $workspaceContext);
    }

    public function publishPage(Request $request, string $websiteId, string $pageId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.publish');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $expectedRevision = isset($body['expected_revision']) ? (int) $body['expected_revision'] : null;
            $publication = $this->publishing->publishPage($workspaceId, $user->getId(), $websiteId, $pageId, $expectedRevision, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['publication' => $publication]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function unpublishPage(Request $request, string $websiteId, string $pageId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.publish');
            $workspaceId = $this->requireWorkspaceId();

            $publication = $this->publishing->unpublishPage($workspaceId, $user->getId(), $websiteId, $pageId, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['publication' => $publication]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function revisions(Request $request, string $websiteId, string $pageId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.view');
            $workspaceId = $this->requireWorkspaceId();
            return $this->success([
                'revisions' => $this->publishing->listRevisions($workspaceId, $websiteId, $pageId),
                'publication' => $this->publishing->publicationState($pageId),
            ]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function restoreRevision(Request $request, string $websiteId, string $pageId, string $revisionId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.update');
            $workspaceId = $this->requireWorkspaceId();
            $body = $request->getJsonBody();
            if (!isset($body['expected_revision'])) return $this->error('expected_revision is required', 422, 'WEB_VALIDATION_ERROR');
            $publication = $this->publishing->restoreRevision($workspaceId, $user->getId(), $websiteId, $pageId, $revisionId, (int) $body['expected_revision'], $this->httpEventContext($request, (string) $user->getId()));
            return $this->success(['publication' => $publication]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function rollbackRevision(Request $request, string $websiteId, string $pageId, string $revisionId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.publish');
            $workspaceId = $this->requireWorkspaceId();
            $body = $request->getJsonBody();
            $expected = isset($body['expected_published_revision_id']) ? (string) $body['expected_published_revision_id'] : null;
            $publication = $this->publishing->rollbackPublishedRevision($workspaceId, $user->getId(), $websiteId, $pageId, $revisionId, $expected, $this->httpEventContext($request, (string) $user->getId()));
            return $this->success(['publication' => $publication]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function publishWebsite(Request $request, string $websiteId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.websites.publish');
            $workspaceId = $this->requireWorkspaceId();

            $pages = $this->publishing->publishWebsite($workspaceId, $user->getId(), $websiteId, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['pages' => $pages, 'message' => 'Website published']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function history(Request $request, string $websiteId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.view');
            $workspaceId = $this->requireWorkspaceId();

            $data = $this->publishing->getPublishHistory($workspaceId, $websiteId);

            return $this->success(['history' => $data]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function pageHistory(Request $request, string $websiteId, string $pageId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.view');
            $workspaceId = $this->requireWorkspaceId();

            $data = $this->publishing->getPagePublishHistory($workspaceId, $websiteId, $pageId);

            return $this->success(['history' => $data]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }
}
