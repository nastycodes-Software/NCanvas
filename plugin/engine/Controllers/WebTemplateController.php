<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Services\WebTemplateService;
use NCanvas\Framework\Workspace\WorkspaceContextService;

final class WebTemplateController extends WebApiController
{
    public function __construct(
        AuthService $auth,
        WorkspaceContextService $workspaceContext,
        private readonly WebTemplateService $templates,
    ) {
        parent::__construct($auth, $workspaceContext);
    }

    public function index(Request $request): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.templates.view');
            $workspaceId = $this->requireWorkspaceId();

            $data = $this->templates->listTemplates($workspaceId);

            return $this->success(['templates' => $data]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function store(Request $request): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.templates.create');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $template = $this->templates->createTemplate($workspaceId, $body);

            return $this->success(['template' => $template->toArray()], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function show(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.templates.view');
            $workspaceId = $this->requireWorkspaceId();

            $template = $this->templates->getTemplate($workspaceId, $id);

            return $this->success(['template' => $template->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function update(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.templates.update');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $template = $this->templates->updateTemplate($workspaceId, $id, $body);

            return $this->success(['template' => $template->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /** GET /templates/{id}/document */
    public function showDocument(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.templates.view');
            $loaded = $this->templates->getDocument($this->requireWorkspaceId(), $id);

            return $this->success([
                'document' => $loaded['document']->toArray(),
                'revision' => $loaded['revision'],
            ]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /** PUT /templates/{id}/document */
    public function updateDocument(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.templates.update');
            $body = $request->getJsonBody();
            $saved = $this->templates->saveDocument(
                $this->requireWorkspaceId(),
                $id,
                is_array($body['document'] ?? null) ? $body['document'] : [],
                (int) ($body['expected_revision'] ?? 0),
            );

            return $this->success([
                'document' => $saved['document']->toArray(),
                'revision' => $saved['revision'],
            ]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /** GET /templates/{id}/usages — what was created from this template. */
    public function usages(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.templates.view');

            return $this->success(['usages' => $this->templates->usages($this->requireWorkspaceId(), $id)]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /** GET /templates/{id}/render — the template as the production renderer sees it. */
    public function render(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.templates.view');

            $html = $this->templates->renderPreviewHtml($this->requireWorkspaceId(), $id, $this->nullableQuery($request, 'locale'));

            return new Response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function destroy(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.templates.delete');
            $workspaceId = $this->requireWorkspaceId();

            $this->templates->deleteTemplate($workspaceId, $id);

            return $this->success(['message' => 'Template deleted']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function duplicate(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.templates.create');
            $workspaceId = $this->requireWorkspaceId();

            $template = $this->templates->duplicateTemplate($workspaceId, $id);

            return $this->success(['template' => $template->toArray()], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function export(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.templates.view');
            $workspaceId = $this->requireWorkspaceId();

            $data = $this->templates->exportTemplate($workspaceId, $id);

            return $this->success(['export' => $data]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function import(Request $request): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.templates.create');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $template = $this->templates->importTemplate($workspaceId, $body);

            return $this->success(['template' => $template->toArray()], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

}
