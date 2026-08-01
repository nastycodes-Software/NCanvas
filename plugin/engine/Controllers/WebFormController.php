<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Services\WebFormMailService;
use NCanvas\Engine\Services\WebFormService;
use NCanvas\Engine\Services\WebFormSubmissionService;
use NCanvas\Framework\Workspace\WorkspaceContextService;

/**
 * Authenticated authoring and submission-management API for managed forms.
 *
 * A form is one website's or the library's (`website_id` null); both live in
 * the workspace and every route resolves through it, so there is no website in
 * the path.
 */
final class WebFormController extends WebApiController
{
    public function __construct(
        AuthService $auth,
        WorkspaceContextService $workspaceContext,
        private readonly WebFormService $forms,
        private readonly WebFormSubmissionService $submissions,
        private readonly WebFormMailService $mail,
        private readonly ?\NCanvas\Engine\Support\WebCatalogLocalizer $localizer = null,
    ) {
        parent::__construct($auth, $workspaceContext);
    }

    // ── Forms ──────────────────────────────────────────────────

    public function catalog(Request $request): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.forms.view');

            $catalog = $this->forms->catalog();

            return $this->success($this->localizer === null ? $catalog : $this->localizer->formCatalog($catalog));
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function index(Request $request): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.forms.view');
            $workspaceId = $this->requireWorkspaceId();

            return $this->success(['forms' => $this->forms->listForms($workspaceId)]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function store(Request $request): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.forms.create');
            $workspaceId = $this->requireWorkspaceId();

            $form = $this->forms->createForm($workspaceId, $request->getJsonBody(), $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['form' => $form->toArray()], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function show(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.forms.view');
            $workspaceId = $this->requireWorkspaceId();

            return $this->success(['form' => $this->forms->getFormDetail($workspaceId, $id)]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function update(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.forms.update');
            $workspaceId = $this->requireWorkspaceId();

            $form = $this->forms->updateForm($workspaceId, $id, $request->getJsonBody(), $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['form' => $form->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function saveDefinition(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.forms.update');
            $workspaceId = $this->requireWorkspaceId();

            $form = $this->forms->saveDefinition(
                $workspaceId,
                $id,
                $request->getJsonBody(),
                $this->httpEventContext($request, (string) $user->getId()),
                // Flows are the installation's automation, not the workspace's.
                fn (): bool => $this->auth->hasPermission('actions.run'),
            );

            return $this->success(['form' => $form->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function publish(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.forms.update');
            $workspaceId = $this->requireWorkspaceId();

            $form = $this->forms->publish($workspaceId, $id, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['form' => $form->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function unpublish(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.forms.update');
            $workspaceId = $this->requireWorkspaceId();

            $form = $this->forms->unpublish($workspaceId, $id, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['form' => $form->toArray()]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function duplicate(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.forms.create');
            $workspaceId = $this->requireWorkspaceId();

            $body = $request->getJsonBody();
            $name = is_string($body['name'] ?? null) ? $body['name'] : null;
            // Naming a website (or null, the library) copies the form there.
            $home = array_key_exists('website_id', $body) ? ['website_id' => is_string($body['website_id']) && $body['website_id'] !== '' ? $body['website_id'] : null] : null;
            $form = $this->forms->duplicate($workspaceId, $id, $name, $this->httpEventContext($request, (string) $user->getId()), $home);

            return $this->success(['form' => $form->toArray()], 201);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function destroy(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.forms.delete');
            $workspaceId = $this->requireWorkspaceId();

            $confirm = $request->getQueryParam('delete_submissions');
            $this->forms->deleteForm(
                $workspaceId,
                $id,
                in_array((string) $confirm, ['1', 'true', 'yes'], true),
                $this->httpEventContext($request, (string) $user->getId()),
            );

            return $this->success(['message' => 'Form deleted']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function usages(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.forms.view');
            $workspaceId = $this->requireWorkspaceId();

            return $this->success(['usages' => $this->forms->usages($workspaceId, $id)]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function preview(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.forms.view');
            $workspaceId = $this->requireWorkspaceId();

            return $this->success($this->forms->renderPreview($workspaceId, $id, $this->nullableQuery($request, 'theme_id'), $this->nullableQuery($request, 'website_id')));
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /** GET /forms/{id}/render — the preview as a page, for the frames of the library tiles. */
    public function render(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.forms.view');

            $html = $this->forms->renderStill($this->requireWorkspaceId(), $id, $this->nullableQuery($request, 'theme_id'), $this->nullableQuery($request, 'website_id'));

            return new Response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    // ── E-mail ─────────────────────────────────────────────────

    /** The tokens this form's templates may use, for the editor's insert menu. */
    public function emailTokens(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.forms.view');
            $workspaceId = $this->requireWorkspaceId();

            return $this->success($this->mail->tokens($workspaceId, $id));
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /**
     * Render an e-mail action against sample answers. Sends nothing.
     *
     * The action arrives as the editor currently has it rather than as it was
     * last saved, so a template can be judged before it is committed.
     */
    public function previewEmail(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.forms.view');
            $workspaceId = $this->requireWorkspaceId();
            $body = $request->getJsonBody();

            return $this->success($this->mail->preview(
                $workspaceId,
                $id,
                is_array($body['action'] ?? null) ? $body['action'] : [],
                is_array($body['sample_values'] ?? null) ? $body['sample_values'] : [],
            ));
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    /**
     * Send one test message, to one address the author typed.
     *
     * Deliberately a stronger permission than viewing: this is the one action
     * in the studio that reaches outside the installation. `update` is the
     * right one — somebody who may change what the form e-mails may prove that
     * it works — and inventing a new capability for it would leave every
     * existing role without it.
     */
    public function sendTestEmail(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.forms.update');
            $workspaceId = $this->requireWorkspaceId();
            $body = $request->getJsonBody();

            $recipient = trim((string) ($body['recipient'] ?? ''));
            if ($recipient === '') {
                throw new \InvalidArgumentException('A test recipient is required.');
            }

            return $this->success($this->mail->sendTest(
                $workspaceId,
                $id,
                is_array($body['action'] ?? null) ? $body['action'] : [],
                $recipient,
                is_array($body['sample_values'] ?? null) ? $body['sample_values'] : [],
            ));
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    // ── Submissions ────────────────────────────────────────────

    public function listSubmissions(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.submissions.view');
            $workspaceId = $this->requireWorkspaceId();
            $form = $this->forms->getForm($workspaceId, $id);

            return $this->success($this->submissions->listSubmissions($form, [
                'status' => $this->nullableQuery($request, 'status'),
                'search' => $this->nullableQuery($request, 'search'),
                'limit' => $this->intQuery($request, 'limit', 50, 1, 200),
                'offset' => $this->intQuery($request, 'offset', 0, 0, 100000),
            ]));
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function showSubmission(Request $request, string $id, string $submissionId): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.submissions.view');
            $workspaceId = $this->requireWorkspaceId();
            $form = $this->forms->getForm($workspaceId, $id);

            return $this->success(['submission' => $this->submissions->getSubmission($form, $submissionId)]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function updateSubmission(Request $request, string $id, string $submissionId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.submissions.update');
            $workspaceId = $this->requireWorkspaceId();
            $form = $this->forms->getForm($workspaceId, $id);

            $status = (string) ($request->getJsonBody()['status'] ?? '');
            $submission = $this->submissions->updateStatus($form, $submissionId, $status, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['submission' => $submission]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function destroySubmission(Request $request, string $id, string $submissionId): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.submissions.update');
            $workspaceId = $this->requireWorkspaceId();
            $form = $this->forms->getForm($workspaceId, $id);

            $this->submissions->deleteSubmission($form, $submissionId, $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['message' => 'Submission deleted']);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function destroySubmissions(Request $request, string $id): Response
    {
        try {
            $user = $this->auth->requireAuth();
            $this->requirePermission('web.submissions.update');
            $workspaceId = $this->requireWorkspaceId();
            $form = $this->forms->getForm($workspaceId, $id);

            $ids = $request->getJsonBody()['ids'] ?? [];
            if (!is_array($ids) || $ids === []) {
                return $this->error('Select at least one submission to delete.', 422, 'WEB_REQUEST_FAILED');
            }
            $deleted = $this->submissions->deleteSubmissions($form, array_map('strval', array_values($ids)), $this->httpEventContext($request, (string) $user->getId()));

            return $this->success(['deleted' => $deleted]);
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function exportSubmissions(Request $request, string $id): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.submissions.view');
            $workspaceId = $this->requireWorkspaceId();
            $form = $this->forms->getForm($workspaceId, $id);

            $csv = $this->submissions->exportCsv($form);
            $filename = preg_replace('/[^A-Za-z0-9_-]+/', '-', $form->identifier) . '-submissions.csv';

            return Response::text($csv)
                ->withHeader('Content-Type', 'text/csv; charset=utf-8')
                ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"');
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }

    public function downloadFile(Request $request, string $id, string $submissionId, string $storedName): Response
    {
        try {
            $this->auth->requireAuth();
            $this->requirePermission('web.submissions.view');
            $workspaceId = $this->requireWorkspaceId();
            $form = $this->forms->getForm($workspaceId, $id);

            $file = $this->submissions->resolveFile($form, $submissionId, $storedName);
            $contents = file_get_contents($file['path']);
            if ($contents === false) {
                return $this->error('That attachment could not be read.', 404, 'WEB_NOT_FOUND');
            }

            // Always downloaded, never rendered: a submitted file must not be
            // able to execute in the admin's origin.
            return Response::text($contents)
                ->withHeader('Content-Type', 'application/octet-stream')
                ->withHeader('X-Content-Type-Options', 'nosniff')
                ->withHeader('Content-Disposition', 'attachment; filename="' . str_replace('"', '', $file['name']) . '"');
        } catch (\Throwable $e) {
            return $this->apiError($e);
        }
    }
}
