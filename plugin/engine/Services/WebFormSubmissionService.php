<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Http\UserFacingException;
use NCanvas\Framework\Cache\CacheContract;
use NCanvas\Framework\Core\Events\BuildsEventPayloads;
use NCanvas\Framework\Core\Events\EventBusContract;
use NCanvas\Framework\Core\Events\EventContext;
use NCanvas\Engine\Domain\WebForm;
use NCanvas\Engine\Domain\WebFormSubmission;
use NCanvas\Engine\Forms\FieldType;
use NCanvas\Engine\Forms\FormAction;
use NCanvas\Engine\Forms\FormSettings;
use NCanvas\Engine\Forms\FormValidator;
use NCanvas\Engine\Forms\StandaloneCode;
use NCanvas\Engine\Repositories\WebFormRepositoryContract;
use NCanvas\Engine\Repositories\WebFormSubmissionRepositoryContract;
use NCanvas\Engine\Support\IdGenerator;
use NCanvas\Engine\Support\WebFormUploadStorage;
use NCanvas\Framework\Http\Message\UploadedFileInterface;
use NCanvas\Framework\Standalone\Challenge;
use NCanvas\Framework\Standalone\Guard;

/**
 * The public submission path, and the management of what it produces.
 *
 * Treat everything reaching {@see submit()} as hostile. In order: the form must
 * exist and be published; the origin must be allowed; the payload must be within
 * the size limit; the signed token must verify and must not have been used
 * before; the honeypot must be empty and the form must not have been completed
 * implausibly fast; only then is the payload validated against the schema. Only
 * validated values are persisted, and only fields the schema declares.
 */
final class WebFormSubmissionService
{
    use BuildsEventPayloads;

    /** Refused payloads never reach validation, so the cap is checked in bytes. */
    public const ABSOLUTE_MAX_PAYLOAD_BYTES = 5242880;

    /** No ticket lives longer ({@see Challenge}), so a spent one need not be remembered longer. */
    private const TICKET_SECONDS = 21600;

    public function __construct(
        private readonly WebFormRepositoryContract $forms,
        private readonly WebFormSubmissionRepositoryContract $submissions,
        private readonly WebFormActionRunner $actionRunner,
        private readonly IdGenerator $ids,
        private readonly ?CacheContract $cache = null,
        private readonly ?EventBusContract $eventBus = null,
        private readonly ?WebFormUploadStorage $uploads = null,
    ) {
    }

    // ── Public submission ──────────────────────────────────────

    /**
     * @param array<string, mixed> $payload
     * @param array<string, list<UploadedFileInterface>> $files
     * @param array{ip?: ?string, user_agent?: ?string, referrer?: ?string, origin?: ?string, payload_bytes?: int} $request
     * @return array{status: int, body: array<string, mixed>}
     */
    public function submit(string $formId, array $payload, array $files, array $request, ?EventContext $context = null): array
    {
        $form = $this->forms->findById($formId);
        // A draft, deleted or unknown form is indistinguishable from the outside:
        // an unpublished form must not be discoverable, let alone submittable.
        if ($form === null || !$form->isPublished()) {
            return $this->failure(404, \NCanvas\t('web.forms.submit.unavailable'));
        }

        $settings = $form->settings;
        $origin = $this->nullable($request['origin'] ?? null);
        if (!$settings->allowsOrigin($origin) || !$this->ownOrigin($settings, $origin)) {
            return $this->failure(403, \NCanvas\t('web.forms.submit.origin'));
        }

        $fileDescriptors = $this->describeUploads($files);
        // Every file has the limits of its own field; this one is about the answers.
        $bytes = (int) ($request['payload_bytes'] ?? 0) - array_sum(array_column(array_merge(...array_values($fileDescriptors)), 'size'));
        if ($bytes > min($settings->maxPayloadBytes(), self::ABSOLUTE_MAX_PAYLOAD_BYTES)) {
            return $this->failure(413, \NCanvas\t('web.forms.submit.too_large'));
        }

        StandaloneCode::require();
        if ((int) ($payload['_started_at'] ?? 0) > time()) {
            // The visitor's clock is ahead of ours: it says nothing about how fast they were.
            unset($payload['_started_at']);
        }
        $verdict = Guard::inspect($settings->security, $payload, $form->id, self::secret());
        if (!$verdict['allow']) {
            return match (true) {
                $verdict['reason'] === Guard::TOO_FAST => $this->failure(422, \NCanvas\t('web.forms.submit.too_fast')),
                // Told honestly, because a person can end up here; the form fetches a new ticket and tries once more.
                $verdict['reason'] === Guard::CHALLENGE => $this->failure(419, \NCanvas\t('web.forms.submit.unverified')),
                $settings->security['silent_reject'] => $this->success($form, null),
                default => $this->failure(422, \NCanvas\t('web.forms.submit.unverified')),
            };
        }

        $rateLimit = $this->checkRateLimit($form, $request['ip'] ?? null);
        if ($rateLimit !== null) {
            return $rateLimit;
        }

        $validation = FormValidator::validate($form->schema, $payload, $fileDescriptors);
        if (!$validation->valid) {
            return [
                'status' => 422,
                'body' => [
                    'message' => \NCanvas\t('web.forms.submit.attention'),
                    'errors' => $validation->errors,
                ],
            ];
        }

        // Only now: a visitor who corrects a refused answer sends the same token again.
        $nonce = $settings->security['replay_protection'] ? Guard::nonceOf($settings->security, $payload, $form->id, self::secret()) : null;
        if (!$this->claimNonce($form->id, (string) $nonce)) {
            return $this->failure(409, \NCanvas\t('web.forms.submit.received'));
        }

        $dedupeHash = $this->dedupeHash($validation->values, $request['ip'] ?? null);
        $duplicate = $this->findDuplicate($form, $dedupeHash);
        if ($duplicate !== null) {
            return $this->success($form, $duplicate, ['message' => (string) $settings->success['message'], 'duplicate' => true]);
        }

        $spam = Guard::contentIsSpam(Guard::content($settings->security, $validation->values));
        $keeps = array_filter($form->actions, static fn (FormAction $action): bool => $action->type === FormAction::TYPE_STORE && $action->enabled) !== [];
        if ($spam && (!$keeps || !$settings->security['silent_reject'])) {
            return $this->failure(422, \NCanvas\t('web.forms.submit.content'));
        }

        $now = $this->now();
        $submission = new WebFormSubmission(
            id: $this->ids->generate('sub'),
            formId: $form->id,
            workspaceId: $form->workspaceId,
            websiteId: $this->contextValue($payload, '_website'),
            pageId: $this->contextValue($payload, '_page'),
            values: $validation->values,
            files: [],
            schemaRevision: $form->revision,
            status: $spam ? WebFormSubmission::STATUS_SPAM : WebFormSubmission::STATUS_NEW,
            readAt: null,
            ipAddress: $settings->storeIpAddress ? $this->nullable($request['ip'] ?? null) : null,
            userAgent: mb_substr((string) ($request['user_agent'] ?? ''), 0, 500) ?: null,
            referrer: mb_substr((string) ($request['referrer'] ?? ''), 0, 1000) ?: null,
            origin: $origin,
            dedupeHash: $dedupeHash,
            actionResults: [],
            createdAt: $now,
        );

        $storedFiles = [];
        $refused = '';
        try {
            $storedFiles = $this->storeUploads($form, $submission->id, $files, $validation->activeFields, $refused);
        } catch (\Throwable $e) {
            // The visitor picks another file and sends the same ticket again.
            $this->cache?->delete(self::nonceKey($form->id, (string) $nonce));

            return ['status' => 422, 'body' => ['message' => \NCanvas\t('web.forms.submit.file'), 'errors' => [$refused => [$e->getMessage()]]]];
        }

        $submission = new WebFormSubmission(
            $submission->id, $submission->formId, $submission->workspaceId, $submission->websiteId, $submission->pageId,
            $submission->values, $storedFiles, $submission->schemaRevision, $submission->status, $submission->readAt,
            $submission->ipAddress, $submission->userAgent, $submission->referrer, $submission->origin,
            $submission->dedupeHash, [], $submission->createdAt,
        );

        if ($spam) {
            // Kept under "Spam" and nothing else: no e-mail, no webhook, and a mistake can be undone.
            $this->submissions->create($submission);

            return $this->success($form, null);
        }

        $outcome = $this->actionRunner->run($form, $submission, function (WebForm $target, WebFormSubmission $pending): WebFormSubmission {
            $created = $this->submissions->create($pending);
            $this->forms->recordSubmission($target->id, $pending->createdAt);

            return $created;
        });

        $persisted = $outcome['submission'];
        $wasStored = false;
        foreach ($outcome['results'] as $result) {
            if ($result['type'] === \NCanvas\Engine\Forms\FormAction::TYPE_STORE && $result['status'] === 'ok') {
                $wasStored = true;
                break;
            }
        }
        if ($wasStored) {
            $persisted = $this->submissions->update($persisted->id, ['action_results_json' => $outcome['results']]);
        } elseif ($storedFiles !== []) {
            // Nothing kept the submission, so the uploaded files have no owner.
            $this->uploads?->deleteAll($form->id, $storedFiles);
        }
        if (!$outcome['ok'] && !$wasStored) {
            // Nothing arrived, so trying again must not be refused as a repetition.
            $this->cache?->delete(self::nonceKey($form->id, (string) $nonce));
        }

        $this->emit('web.form.submitted', [
            'form' => $form->toSummary(),
            'submission_id' => $persisted->id,
            'stored' => $wasStored,
            'action_results' => $outcome['results'],
        ], $context, $persisted->id, 'form_submission');

        if (!$outcome['ok']) {
            return ['status' => 502, 'body' => ['message' => (string) $outcome['failure'], 'errors' => []]];
        }

        // A form whose actions do not include "store" completes successfully but
        // has no submission to point at.
        return $this->success($form, $wasStored ? $persisted : null, ['message' => (string) $form->settings->success['message']]);
    }

    /**
     * The ticket a published form asks for once a visitor starts filling it in.
     * A cached page holds none, so it never carries an expired one.
     *
     * @return array<string, mixed>
     */
    public function ticket(WebForm $form): array
    {
        StandaloneCode::require();
        $ticket = Challenge::issue($form->id, $form->settings->security, self::secret(), Guard::clientBinding());

        return ['token' => $ticket['token'], 'nonce' => $ticket['nonce'], 'expires_at' => $ticket['expires_at'], 'pow' => ['bits' => $ticket['bits']]];
    }

    private static function secret(): string
    {
        return hash('sha256', 'ncanvas.forms.v1|' . wp_salt('nonce'));
    }

    /** Without a list of its own, a form is submitted from this website. */
    private function ownOrigin(FormSettings $settings, ?string $origin): bool
    {
        if ($origin === null) {
            return !$settings->security['require_origin'];
        }
        if (!$settings->security['origin_check'] || $settings->allowedOrigins() !== []) {
            return true;
        }
        $host = strtolower((string) wp_parse_url($origin, PHP_URL_HOST));

        return in_array($host, [
            strtolower((string) wp_parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)),
            strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST)),
        ], true);
    }

    // ── Management ─────────────────────────────────────────────

    /**
     * @param array{status?: ?string, search?: ?string, limit?: int, offset?: int} $filter
     * @return array<string, mixed>
     */
    public function listSubmissions(WebForm $form, array $filter = []): array
    {
        $result = $this->submissions->search($form->id, $filter);

        return [
            'submissions' => array_map(
                static fn (WebFormSubmission $submission): array => $submission->present($form->schema),
                $result['items'],
            ),
            'total' => $result['total'],
            'limit' => max(1, min(200, (int) ($filter['limit'] ?? 50))),
            'offset' => max(0, (int) ($filter['offset'] ?? 0)),
            'counts' => $this->statusCounts($form),
        ];
    }

    /** @return array<string, mixed> */
    public function getSubmission(WebForm $form, string $submissionId): array
    {
        return $this->requireSubmission($form, $submissionId)->present($form->schema);
    }

    /** @return array<string, mixed> */
    public function updateStatus(WebForm $form, string $submissionId, string $status, ?EventContext $context = null): array
    {
        $submission = $this->requireSubmission($form, $submissionId);
        if (!in_array($status, WebFormSubmission::STATUSES, true)) {
            throw UserFacingException::invalid('web.errors.submission_status_unknown');
        }
        $updated = $this->submissions->update($submissionId, [
            'status' => $status,
            'read_at' => $status === WebFormSubmission::STATUS_NEW ? null : ($submission->readAt ?? $this->now()),
        ]);
        $this->emit('web.form.submission_updated', ['submission_id' => $submissionId, 'status' => $status], $context, $submissionId, 'form_submission', ['status']);

        return $updated->present($form->schema);
    }

    public function deleteSubmission(WebForm $form, string $submissionId, ?EventContext $context = null): void
    {
        $submission = $this->requireSubmission($form, $submissionId);
        $this->uploads?->deleteAll($form->id, $submission->files);
        $this->submissions->delete($submissionId);
        $this->emit('web.form.submission_deleted', ['submission_id' => $submissionId], $context, $submissionId, 'form_submission');
    }

    /**
     * @param list<string> $ids
     * @return int number deleted
     */
    public function deleteSubmissions(WebForm $form, array $ids, ?EventContext $context = null): int
    {
        $deleted = 0;
        foreach ($ids as $id) {
            try {
                $this->deleteSubmission($form, (string) $id, $context);
                $deleted++;
            } catch (\RuntimeException) {
                // Already gone; deleting is idempotent from the caller's view.
            }
        }

        return $deleted;
    }

    /** Structured CSV export that follows the field order of the schema. */
    public function exportCsv(WebForm $form): string
    {
        $fields = $form->schema->fields();
        $header = ['Submission ID', 'Received at', 'Status'];
        foreach ($fields as $field) {
            $header[] = $field->label;
        }
        $header[] = 'Source page';
        $header[] = 'Origin';

        $file = new \SplTempFileObject();
        $file->fputcsv($header, ',', '"', '');

        foreach ($this->submissions->findAllByForm($form->id) as $submission) {
            $presented = $submission->present($form->schema);
            $byKey = [];
            foreach ($presented['entries'] as $entry) {
                $byKey[$entry['key']] = (string) $entry['display'];
            }
            $row = [$submission->id, $submission->createdAt, $submission->status];
            foreach ($fields as $field) {
                $row[] = $this->csvSafe($byKey[$field->key] ?? '');
            }
            // Both come from the visitor's request (the origin is its header).
            $row[] = $this->csvSafe((string) ($submission->pageId ?? ''));
            $row[] = $this->csvSafe((string) ($submission->origin ?? ''));
            $file->fputcsv($row, ',', '"', '');
        }

        $size = $file->ftell();
        $file->rewind();

        return (string) $file->fread((int) $size);
    }

    /**
     * A stored upload, resolved for download.
     *
     * @return array{path: string, name: string, mime: string}
     */
    public function resolveFile(WebForm $form, string $submissionId, string $storedName): array
    {
        $submission = $this->requireSubmission($form, $submissionId);
        foreach ($submission->files as $file) {
            if (($file['stored_name'] ?? null) !== $storedName) {
                continue;
            }
            $path = $this->uploads?->pathFor($form->id, $storedName);
            if ($path === null) {
                break;
            }

            return [
                'path' => $path,
                'name' => (string) ($file['name'] ?? 'attachment'),
                'mime' => (string) ($file['mime'] ?? 'application/octet-stream'),
            ];
        }

        throw UserFacingException::notFound('web.errors.attachment_gone');
    }

    // ── Internals ──────────────────────────────────────────────

    private function requireSubmission(WebForm $form, string $submissionId): WebFormSubmission
    {
        $submission = $this->submissions->findById($submissionId);
        if ($submission === null || $submission->formId !== $form->id || $submission->workspaceId !== $form->workspaceId) {
            throw UserFacingException::notFound('web.errors.submission_not_found', ['id' => $submissionId], 'WEB_SUBMISSION_NOT_FOUND');
        }

        return $submission;
    }

    /** @return array<string, int> */
    private function statusCounts(WebForm $form): array
    {
        $counts = [];
        foreach (WebFormSubmission::STATUSES as $status) {
            $counts[$status] = $this->submissions->search($form->id, ['status' => $status, 'limit' => 1])['total'];
        }
        $counts['all'] = $this->submissions->countByForm($form->id);

        return $counts;
    }

    /**
     * @param array<string, list<UploadedFileInterface>> $files
     * @return array<string, list<array<string, mixed>>>
     */
    private function describeUploads(array $files): array
    {
        $described = [];
        foreach ($files as $field => $uploads) {
            foreach ($uploads as $upload) {
                $described[$field][] = [
                    'name' => (string) $upload->getClientFilename(),
                    'mime' => strtolower(explode(';', (string) $upload->getClientMediaType(), 2)[0]),
                    'size' => (int) ($upload->getSize() ?? 0),
                ];
            }
        }

        return $described;
    }

    /**
     * @param array<string, list<UploadedFileInterface>> $files
     * @param list<\NCanvas\Engine\Forms\FormField> $activeFields
     * @param string $refused the field whose file was refused, when this throws
     * @return list<array<string, mixed>>
     */
    private function storeUploads(WebForm $form, string $submissionId, array $files, array $activeFields, string &$refused): array
    {
        if ($files === [] || $this->uploads === null) {
            return [];
        }
        $allowed = [];
        foreach ($activeFields as $field) {
            if ($field->type === FieldType::File) {
                $allowed[$field->key] = true;
            }
        }

        $stored = [];
        foreach ($files as $field => $uploads) {
            if (!isset($allowed[$field])) {
                continue;
            }
            foreach (array_values($uploads) as $index => $upload) {
                try {
                    $stored[] = $this->uploads->store($upload, $form->id, $submissionId, (string) $field, $index);
                } catch (\Throwable $e) {
                    $this->uploads->deleteAll($form->id, $stored);
                    $refused = (string) $field;

                    throw $e;
                }
            }
        }

        return $stored;
    }

    /** @return array{status: int, body: array<string, mixed>}|null */
    private function checkRateLimit(WebForm $form, ?string $ip): ?array
    {
        if ($this->cache === null) {
            return null;
        }
        $window = $form->settings->rateLimitWindow();
        $max = $form->settings->rateLimitMax();
        $bucketKey = 'web:form:rate:' . $form->id . ':' . hash('sha256', (string) ($ip ?? 'unknown')) . ':' . intdiv(time(), max(1, $window));
        $count = (int) ($this->cache->get($bucketKey) ?? 0);
        if ($count >= $max) {
            return $this->failure(429, \NCanvas\t('web.forms.submit.too_many'));
        }
        $rate = $form->settings->security['rate_limit'];
        $globalKey = 'web:form:rate:' . $form->id . ':all:' . intdiv(time(), max(1, (int) $rate['global_window_seconds']));
        $global = $rate['global_max'] > 0 ? (int) ($this->cache->get($globalKey) ?? 0) : null;
        if ($global !== null && $global >= $rate['global_max']) {
            return $this->failure(429, \NCanvas\t('web.forms.submit.busy'));
        }
        $this->cache->set($bucketKey, $count + 1, $window);
        if ($global !== null) {
            $this->cache->set($globalKey, $global + 1, (int) $rate['global_window_seconds']);
        }

        return null;
    }

    /** A token may be redeemed once; the second attempt is a replay or a double-submit. */
    private function claimNonce(string $formId, string $nonce): bool
    {
        if ($this->cache === null || $nonce === '') {
            return true;
        }
        $key = self::nonceKey($formId, $nonce);
        if ($this->cache->get($key) !== null) {
            return false;
        }
        $this->cache->set($key, 1, self::TICKET_SECONDS);

        return true;
    }

    private static function nonceKey(string $formId, string $nonce): string
    {
        return 'web:form:nonce:' . $formId . ':' . $nonce;
    }

    /** @param array<string, mixed> $values */
    private function dedupeHash(array $values, ?string $ip): string
    {
        ksort($values);

        return hash('sha256', json_encode($values, JSON_UNESCAPED_SLASHES) . '|' . ($ip ?? ''));
    }

    private function findDuplicate(WebForm $form, string $dedupeHash): ?WebFormSubmission
    {
        $window = $form->settings->duplicateWindow();
        if ($window <= 0) {
            return null;
        }
        $since = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))
            ->modify('-' . $window . ' seconds')
            ->format(\DateTimeInterface::ATOM);

        return $this->submissions->findRecentDuplicate($form->id, $dedupeHash, $since);
    }

    /** @param array<string, mixed> $payload */
    private function contextValue(array $payload, string $key): ?string
    {
        $value = $payload[$key] ?? null;
        if (!is_scalar($value)) {
            return null;
        }
        $text = trim((string) $value);

        // Source context is informational only; it never grants access, so an
        // identifier-shaped value is enough and anything else is discarded.
        return preg_match('/^[A-Za-z0-9_-]{1,64}$/', $text) === 1 ? $text : null;
    }

    /** @param array<string, mixed> $extra @return array{status: int, body: array<string, mixed>} */
    private function success(WebForm $form, ?WebFormSubmission $submission, array $extra = []): array
    {
        $body = [
            'submission_id' => $submission?->id,
            'message' => (string) $form->settings->success['message'],
            'heading' => $form->settings->success['heading'],
            ...$extra,
        ];
        if ($form->settings->success['mode'] === \NCanvas\Engine\Forms\FormSettings::SUCCESS_REDIRECT) {
            $body['redirect_url'] = $form->settings->success['redirect_url'];
        }

        return ['status' => 201, 'body' => $body];
    }

    /** @return array{status: int, body: array<string, mixed>} */
    private function failure(int $status, string $message): array
    {
        return ['status' => $status, 'body' => ['message' => $message, 'errors' => []]];
    }

    private function isEmptyScalar(mixed $value): bool
    {
        return !is_scalar($value) || trim((string) $value) === '';
    }

    private function nullable(mixed $value): ?string
    {
        $text = is_scalar($value) ? trim((string) $value) : '';

        return $text === '' ? null : mb_substr($text, 0, 255);
    }

    /** Neutralise spreadsheet formula injection in exported values. */
    private function csvSafe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'" . $value : $value;
    }

    /** @param array<string, mixed> $payload @param list<string> $changed */
    private function emit(string $event, array $payload, ?EventContext $context, string $entityId, string $entityType, array $changed = []): void
    {
        $this->eventBus?->emit($event, $this->eventPayload($payload, $context, $entityId, $entityType, $changed), $context);
    }

    private function now(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);
    }
}
