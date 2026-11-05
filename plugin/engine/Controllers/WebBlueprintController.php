<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Blueprints\Creation\WebsiteCreationService;
use NCanvas\Framework\Workspace\WorkspaceContextService;

/**
 * The website studio: its catalogue, drafts, plans, previews and the
 * creation of a website.
 */
final class WebBlueprintController extends WebApiController
{
    public function __construct(
        AuthService $auth,
        WorkspaceContextService $workspaceContext,
        private readonly WebsiteCreationService $creations,
        private readonly ?\Closure $catalogFaces = null,
    ) {
        parent::__construct($auth, $workspaceContext);
    }

    /** GET /site-blueprints — everything the studio offers. */
    public function catalog(Request $request): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.websites.view');
            $this->requireWorkspaceId();

            return $this->success($this->creations->catalog($this->locale($request)));
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /** GET /site-blueprints/fonts/faces?families=A,B — preview font files for the studio's samples. */
    public function fontFaces(Request $request): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.websites.create');
            $this->requireWorkspaceId();
            $families = array_slice(array_values(array_filter(array_map('trim', explode(',', (string) ($this->nullableQuery($request, 'families') ?? ''))))), 0, 12);
            $faces = [];
            foreach ($families as $family) {
                if ($this->catalogFaces !== null && preg_match('/^[\pL][\pL\pN ._-]{0,79}$/u', $family) === 1) {
                    array_push($faces, ...($this->catalogFaces)($family, [400, 500, 600, 700]));
                }
            }

            return $this->success(['faces' => $faces]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /** GET /website-creations — open drafts. */
    public function index(Request $request): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.websites.create');

            return $this->success(['creations' => $this->creations->drafts($this->requireWorkspaceId())]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /** POST /website-creations — start a draft. */
    public function store(Request $request): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.websites.create');
            $brief = $request->getJsonBody()['brief'] ?? [];

            return $this->success(['creation' => $this->creations->createDraft($this->requireWorkspaceId(), (int) $user->getId(), is_array($brief) ? $brief : [])->toArray()], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function show(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.websites.create');

            return $this->success(['creation' => $this->creations->getDraft($this->requireWorkspaceId(), $id)->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function update(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.websites.create');
            $brief = $request->getJsonBody()['brief'] ?? [];

            return $this->success(['creation' => $this->creations->updateDraft($this->requireWorkspaceId(), $id, is_array($brief) ? $brief : [])->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function destroy(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.websites.create');
            $this->creations->deleteDraft($this->requireWorkspaceId(), $id);

            return $this->success(['deleted' => true]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /** POST /website-creations/plan — the plan a brief would create, as a summary. */
    public function plan(Request $request): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.websites.create');
            $brief = $request->getJsonBody()['brief'] ?? [];

            return $this->success($this->creations->summary($this->requireWorkspaceId(), is_array($brief) ? $brief : [], $this->locale($request)));
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /**
     * POST /website-creations/preview — a page of the planned website,
     * rendered by the production renderer (HTML for a srcdoc frame). `focus`
     * holds the id of the only section to draw, `editable` marks what the
     * studio's canvas can edit in place.
     */
    public function preview(Request $request): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.websites.create');
            $body = $request->getJsonBody();
            $section = is_array($body['focus'] ?? null) ? ($body['focus'][0] ?? null) : null;

            return $this->html($this->creations->previewPage(
                $this->requireWorkspaceId(),
                is_array($body['brief'] ?? null) ? $body['brief'] : [],
                is_string($body['page'] ?? null) ? $body['page'] : 'home',
                is_string($body['locale'] ?? null) ? $body['locale'] : null,
                ($body['appearance'] ?? 'light') === 'dark' ? 'dark' : 'light',
                (bool) ($body['still'] ?? false),
                is_string($section) ? $section : null,
                (bool) ($body['editable'] ?? false),
            ));
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /**
     * POST /website-creations/{id}/create — create the website.
     *
     * One call does what the Theme, Component, Template, Page, Navigation,
     * Data and Form screens would do one by one, so it needs what each of
     * them needs: the service refuses, before writing anything, a plan that
     * exercises a capability the person does not hold
     * (WebsiteCreationService::requiredPermissions()).
     */
    public function create(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.websites.create');
            $result = $this->creations->create(
                $this->requireWorkspaceId(),
                (int) $user->getId(),
                $id,
                $this->httpEventContext($request, (string) $user->getId()),
                fn (string $permission): bool => $this->allows($permission),
            );

            return $this->success($result, 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    private function html(string $html): Response
    {
        return new Response($html, 200, ['Content-Type' => 'text/html; charset=utf-8', 'Cache-Control' => 'no-store']);
    }

    private function locale(Request $request): string
    {
        $locale = strtolower(trim($this->nullableQuery($request, 'locale') ?? $request->getHeaderLine('X-Locale')));

        return str_starts_with($locale, 'en') ? 'en' : 'de';
    }
}
