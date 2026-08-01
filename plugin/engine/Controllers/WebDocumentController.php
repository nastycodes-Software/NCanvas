<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Document\PageDocument;
use NCanvas\Engine\Services\WebContentEditPolicy;
use NCanvas\Engine\Services\WebDocumentService;
use NCanvas\Engine\Services\WebPermissionService;
use NCanvas\Engine\Support\WebCatalogLocalizer;
use NCanvas\Framework\Workspace\WorkspaceContextService;

/**
 * API surface of the Document Engine.
 */
final class WebDocumentController extends WebApiController
{
    public function __construct(
        AuthService $auth,
        WorkspaceContextService $workspaceContext,
        private readonly WebDocumentService $documents,
        private readonly WebPermissionService $permissions,
        private readonly ?WebContentEditPolicy $contentPolicy = null,
        private readonly ?WebCatalogLocalizer $localizer = null,
    ) {
        parent::__construct($auth, $workspaceContext);
    }

    /**
     * The rule a save has to pass for this user.
     *
     * `web.pages.update` alone is a content editor's right: the document may
     * change in what it says, not in how it is built. `web.pages.design` lifts
     * that. The check runs on the save path so the interface hiding a tool is
     * never the only thing standing between a role and a broken layout.
     *
     * @return null|callable(PageDocument, PageDocument): void
     */
    /**
     * The element catalogue, said in the request's language at the boundary.
     *
     * @return list<array<string, mixed>>
     */
    private function localizedCatalog(): array
    {
        $catalog = $this->documents->registry()->catalog();

        return $this->localizer === null ? $catalog : $this->localizer->documentCatalog($catalog);
    }

    private function saveGuard(string $workspaceId): ?callable
    {
        if ($this->contentPolicy === null || $this->allows(WebContentEditPolicy::DESIGN_PERMISSION)) {
            return null;
        }
        $policy = $this->contentPolicy;

        return static function (PageDocument $before, PageDocument $after) use ($policy, $workspaceId): void {
            $policy->assertContentOnly($before, $after, $workspaceId);
        };
    }

    /**
     * GET /document/catalog
     * Returns the canonical native component contracts for every artifact editor.
     */
    public function catalog(Request $request): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requireWorkspaceId();

            return $this->success([
                'components' => $this->localizedCatalog(),
            ]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /**
     * GET /websites/{websiteId}/pages/{pageId}/document
     * Returns document + revision + component catalog.
     */
    public function show(Request $request, string $websiteId, string $pageId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.view');
            $workspaceId = $this->requireWorkspaceId();
            $this->permissions->requirePage($workspaceId, $websiteId, $pageId, 'view');

            $loaded = $this->documents->getDocument($pageId);
            $renderingContext = $this->documents->renderingContext($pageId);

            return $this->success([
                'document' => $loaded['document']->toArray(),
                'revision' => $loaded['revision'],
                'migrated_from_legacy' => $loaded['migrated'],
                'components' => $this->localizedCatalog(),
                'publication' => $this->documents->publicationState($pageId),
                'theme_id' => $renderingContext['theme_id'],
                'theme_definition' => $renderingContext['theme_definition'],
                'binding_context' => $renderingContext['binding_context'],
            ]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /**
     * PUT /websites/{websiteId}/pages/{pageId}/document
     * Full-document save with optimistic concurrency (body.expected_revision).
     */
    public function update(Request $request, string $websiteId, string $pageId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.update');
            $workspaceId = $this->requireWorkspaceId();
            $this->permissions->requirePage($workspaceId, $websiteId, $pageId, 'update');

            $body = $request->getJsonBody();
            $incoming = is_array($body['document'] ?? null) ? $body['document'] : [];
            $guard = $this->saveGuard($workspaceId);
            if ($guard !== null) {
                $guard($this->documents->getDocument($pageId)['document'], PageDocument::fromArray($incoming));
            }
            $saved = $this->documents->saveDocument(
                $pageId,
                $websiteId,
                $workspaceId,
                $incoming,
                (int) ($body['expected_revision'] ?? 0),
            );

            return $this->success(['revision' => $saved['revision'], 'message' => 'Document saved']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /**
     * POST /websites/{websiteId}/pages/{pageId}/document/operations
     * Apply a batch of deterministic operations (editor + AI mutation surface).
     */
    public function applyOperations(Request $request, string $websiteId, string $pageId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.update');
            $workspaceId = $this->requireWorkspaceId();
            $this->permissions->requirePage($workspaceId, $websiteId, $pageId, 'update');

            $body = $request->getJsonBody();
            $result = $this->documents->applyOperations(
                $pageId,
                $websiteId,
                $workspaceId,
                is_array($body['operations'] ?? null) ? $body['operations'] : [],
                isset($body['expected_revision']) && is_int($body['expected_revision']) ? $body['expected_revision'] : null,
                $this->saveGuard($workspaceId),
            );

            return $this->success([
                'results' => $result['results'],
                'document' => $result['document'],
                'revision' => $result['revision'],
            ]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /**
     * GET /websites/{websiteId}/pages/{pageId}/document/render
     * Production HTML for the current document (preview without publishing).
     */
    public function render(Request $request, string $websiteId, string $pageId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.view');
            $workspaceId = $this->requireWorkspaceId();
            $this->permissions->requirePage($workspaceId, $websiteId, $pageId, 'view');

            // `?locale=` renders this draft in one of the website's other
            // languages. The locale is preview state: it re-renders the same
            // page at the same URL, it never redirects to the public site.
            $locale = $request->getQueryParams()['locale'] ?? null;
            $html = $this->documents->renderDraftPageHtml($pageId, is_string($locale) ? $locale : null);

            return new Response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }
}
