<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Services\WebComponentService;
use NCanvas\Framework\Workspace\WorkspaceContextService;

final class WebComponentController extends WebApiController
{
    public function __construct(
        AuthService $auth,
        WorkspaceContextService $workspaceContext,
        private readonly WebComponentService $components,
    ) {
        parent::__construct($auth, $workspaceContext);
    }

    public function index(Request $request): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.components.view');
            $workspaceId = $this->requireWorkspaceId();

            $data = $this->components->listComponents($workspaceId);

            return $this->success(['components' => $data]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function store(Request $request): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.components.create');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $component = $this->components->createComponent($workspaceId, $body, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['component' => $component->toArray()], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function show(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.components.view');
            $workspaceId = $this->requireWorkspaceId();

            $component = $this->components->getComponent($workspaceId, $id);
            $usages = $this->components->componentUsages($workspaceId, $id);

            return $this->success([
                'component' => $component->toArray() + ['usage_count' => count($usages)],
                'usages' => $usages,
            ]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function usages(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.components.view');

            return $this->success(['usages' => $this->components->componentUsages($this->requireWorkspaceId(), $id)]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function duplicate(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.components.create');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $component = $this->components->duplicateComponent(
                $workspaceId,
                $id,
                is_string($body['name'] ?? null) ? $body['name'] : null,
                $this->httpEventContext($request, (string) $user->getId()),
            );

            return $this->success(['component' => $component->toArray()], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function update(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.components.update');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $component = $this->components->updateComponent($workspaceId, $id, $body, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['component' => $component->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function destroy(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.components.delete');
            $workspaceId = $this->requireWorkspaceId();

            $this->components->deleteComponent($workspaceId, $id, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['message' => 'Component deleted']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function definition(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.components.view');
            $workspaceId = $this->requireWorkspaceId();
            $component = $this->components->getComponent($workspaceId, $id);

            return $this->success([
                'document' => $component->document,
                'public_props' => $component->publicProps,
                'slots' => $component->slots,
                'variants' => $component->variants,
                'revision' => $component->revision,
            ]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function updateDefinition(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.components.update');
            $workspaceId = $this->requireWorkspaceId();
            $body = $request->getJsonBody();
            $component = $this->components->saveDefinition(
                $workspaceId,
                $id,
                is_array($body['document'] ?? null) ? $body['document'] : [],
                is_array($body['public_props'] ?? null) ? array_values($body['public_props']) : [],
                is_array($body['slots'] ?? null) ? array_values($body['slots']) : [],
                is_array($body['variants'] ?? null) ? array_values($body['variants']) : [],
                (int) ($body['expected_revision'] ?? 0),
                $this->httpEventContext($request, (string) $user->getId()),
            );

            return $this->success(['component' => $component->toArray(), 'revision' => $component->revision]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function preview(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.components.view');

            return $this->success($this->components->preview($this->requireWorkspaceId(), $id));
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /**
     * GET /components/{id}/definition/render — the Component as the production
     * renderer sees it. `?still=1` renders it without any runtime script: the
     * Component as a picture, which is what a library preview frame shows.
     */
    public function render(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.components.view');

            $html = $this->components->renderPreviewHtml(
                $this->requireWorkspaceId(),
                $id,
                $this->nullableQuery($request, 'theme_id'),
                $this->nullableQuery($request, 'locale'),
                in_array($this->nullableQuery($request, 'still'), ['1', 'true'], true),
            );

            return new Response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }
}
