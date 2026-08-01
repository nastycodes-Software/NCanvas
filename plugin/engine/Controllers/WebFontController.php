<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Services\WebFontLibraryService;
use NCanvas\Framework\Workspace\WorkspaceContextService;

final class WebFontController extends WebApiController
{
    public function __construct(AuthService $auth, WorkspaceContextService $workspaceContext, private readonly WebFontLibraryService $fonts)
    {
        parent::__construct($auth, $workspaceContext);
    }

    public function index(Request $request): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.fonts.view');
            return $this->success(['fonts' => $this->fonts->list($this->requireWorkspaceId())]);
        } catch (\Throwable $exception) {
            return $this->apiError($exception);
        }
    }

    public function catalog(Request $request): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.fonts.view');
            $this->requireWorkspaceId();
            return $this->success(['fonts' => $this->fonts->searchGoogleCatalog($this->nullableQuery($request, 'query') ?? '', $this->intQuery($request, 'limit', 20, 1, 50))]);
        } catch (\Throwable $exception) {
            return $this->apiError($exception);
        }
    }

    public function upload(Request $request): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.fonts.create');
            $file = $request->getUploadedFiles()['file'] ?? null;
            if (!$file instanceof \NCanvas\Framework\Http\Message\UploadedFileInterface) throw new \InvalidArgumentException('Send multipart/form-data with a "file" field.');
            $body = $request->getParsedBody();
            $metadata = is_array($body) ? $body : [];
            foreach (['license', 'metadata'] as $field) {
                if (is_string($metadata[$field] ?? null) && $metadata[$field] !== '') {
                    $decoded = json_decode($metadata[$field], true);
                    if (!is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) throw new \InvalidArgumentException("Font {$field} must be a JSON object.");
                    $metadata[$field] = $decoded;
                }
            }
            return $this->success(['font' => $this->fonts->upload($this->requireWorkspaceId(), $file, $metadata)->toArray()], 201);
        } catch (\Throwable $exception) {
            return $this->apiError($exception);
        }
    }

    public function import(Request $request): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.fonts.import');
            return $this->success(['font' => $this->fonts->importGoogle($this->requireWorkspaceId(), $request->getJsonBody())->toArray()], 201);
        } catch (\Throwable $exception) {
            return $this->apiError($exception);
        }
    }

    public function destroy(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.fonts.delete');
            $this->fonts->delete($this->requireWorkspaceId(), $id);
            return $this->success(['message' => 'Font family deleted']);
        } catch (\Throwable $exception) {
            return $this->apiError($exception);
        }
    }
}
