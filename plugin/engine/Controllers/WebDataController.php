<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Services\WebDataService;
use NCanvas\Framework\Workspace\WorkspaceContextService;

/** Website data sets: structured content bound through `data.<identifier>`. */
final class WebDataController extends WebApiController
{
    public function __construct(
        AuthService $auth,
        WorkspaceContextService $workspaceContext,
        private readonly WebDataService $data,
    ) {
        parent::__construct($auth, $workspaceContext);
    }

    public function index(Request $request, string $websiteId): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.data.view');
            $workspaceId = $this->requireWorkspaceId();

            return $this->success(['data_sets' => $this->data->listDataSets($workspaceId, $websiteId)]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function show(Request $request, string $websiteId, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.data.view');
            $workspaceId = $this->requireWorkspaceId();

            return $this->success(['data_set' => $this->data->getDataSet($workspaceId, $websiteId, $id)->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function store(Request $request, string $websiteId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.data.create');
            $workspaceId = $this->requireWorkspaceId();

            $created = $this->data->createDataSet($workspaceId, $websiteId, $request->getJsonBody(), $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['data_set' => $created->toArray()], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function update(Request $request, string $websiteId, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.data.update');
            $workspaceId = $this->requireWorkspaceId();

            $updated = $this->data->updateDataSet($workspaceId, $websiteId, $id, $request->getJsonBody(), $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['data_set' => $updated->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function destroy(Request $request, string $websiteId, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.data.delete');
            $workspaceId = $this->requireWorkspaceId();

            $this->data->deleteDataSet($workspaceId, $websiteId, $id, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['deleted' => true]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }
}
