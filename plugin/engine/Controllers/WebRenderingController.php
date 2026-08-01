<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Repositories\WebPageRepositoryContract;
use NCanvas\Engine\Repositories\WebsiteRepositoryContract;
use NCanvas\Engine\Services\WebDocumentService;
use NCanvas\Framework\Workspace\WorkspaceContextService;

final class WebRenderingController extends WebApiController
{
    public function __construct(
        AuthService $auth,
        WorkspaceContextService $workspaceContext,
        private readonly WebsiteRepositoryContract $websites,
        private readonly WebPageRepositoryContract $pages,
        private readonly WebDocumentService $documents,
        private readonly \NCanvas\Engine\Services\WebPermissionService $permissions,
        private readonly ?\NCanvas\Engine\Support\WebAssetUrlResolver $assetUrls = null,
    ) {
        parent::__construct($auth, $workspaceContext);
    }

    /**
     * The rendering environment the front end shares with the server.
     *
     * The Builder canvas renders documents itself, so it needs the same public
     * base URL the server resolves managed assets against — and it must not
     * guess one from its own origin, which is the wrong origin whenever the
     * administration app is served apart from the installation.
     */
    public function environment(Request $request): Response
    {
        try {
            $this->auth->requireAuth();

            return $this->success([
                'asset_base_url' => $this->assetUrls?->publicBaseUrl(),
                'managed_asset_prefixes' => \NCanvas\Engine\Support\WebAssetUrlResolver::MANAGED_PREFIXES,
            ]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function renderPageHtml(Request $request, string $websiteId, string $pageId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.view');
            $workspaceId = $this->requireWorkspaceId();
            $this->permissions->requirePage($workspaceId, $websiteId, $pageId, 'web.pages.view');

            // This endpoint feeds the authoring preview: it shows the page as it
            // is being written — the draft, whether or not it was ever published
            // — and the document is told it is in a preview, so it never
            // redirects itself away. The published revision is what the public
            // surfaces and the export render.
            $locale = $request->getQueryParams()['locale'] ?? null;
            // A dynamic page previews one entity: the one `?entity=` names, or
            // the provider's sample when none is named.
            $instance = null;
            $entity = $request->getQueryParams()['entity'] ?? null;
            $dynamic = $this->documents->dynamicPages();
            if (is_string($entity) && $entity !== '' && $dynamic !== null) {
                $website = $this->websites->findById($websiteId);
                $page = $this->pages->findById($pageId);
                if ($website !== null && $page !== null) {
                    $instance = $dynamic->find($website, $page, $entity, is_string($locale) ? $locale : null);
                }
            }
            $html = $this->documents->renderDraftPageHtml(
                $pageId,
                is_string($locale) ? $locale : null,
                \NCanvas\Engine\Runtime\InteractionRuntime::CONTEXT_PREVIEW,
                $instance,
            );

            return $this->success(['html' => $html]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /**
     * The SEO a page resolves to, for the overview beside its preview.
     *
     * Same values as the rendered document's head, resolved once on the server,
     * so the administration never re-derives a title or a canonical address
     * from the raw record and drifts from what is actually published.
     */
    public function pageSeo(Request $request, string $websiteId, string $pageId): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.pages.view');
            $workspaceId = $this->requireWorkspaceId();
            $this->permissions->requirePage($workspaceId, $websiteId, $pageId, 'web.pages.view');

            $locale = $request->getQueryParams()['locale'] ?? null;

            return $this->success(['seo' => $this->documents->pageSeo($pageId, is_string($locale) ? $locale : null)]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function renderPageHtmlForEditor(Request $request, string $websiteId, string $pageId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.pages.view');
            $workspaceId = $this->requireWorkspaceId();

            $this->permissions->requirePage($workspaceId, $websiteId, $pageId, 'web.pages.view');

            $locale = $request->getQueryParams()['locale'] ?? null;
            $html = $this->documents->renderEditorPageHtml($pageId, is_string($locale) ? $locale : null);

            return $this->success(['html' => $html]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

}
