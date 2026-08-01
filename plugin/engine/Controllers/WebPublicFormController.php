<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Http\Controllers\ApiController;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Services\WebFormSubmissionService;
use NCanvas\Framework\Http\Message\UploadedFileInterface;

/**
 * The unauthenticated submission endpoint.
 *
 * This is the only public write surface of the Web module. It performs no
 * authorisation of its own beyond gathering request context: every decision —
 * whether the form is publicly submittable, whether the token is valid, whether
 * the payload is acceptable — belongs to the submission service, so there is one
 * place where those rules live.
 */
final class WebPublicFormController extends ApiController
{
    public function __construct(private readonly WebFormSubmissionService $submissions)
    {
    }

    public function submit(Request $request, string $formId): Response
    {
        try {
            [$payload, $files] = $this->readPayload($request);

            $result = $this->submissions->submit($formId, $payload, $files, [
                'ip' => $this->clientIp($request),
                'user_agent' => $request->getHeaderLine('User-Agent'),
                'referrer' => $request->getHeaderLine('Referer'),
                'origin' => $this->origin($request),
                'payload_bytes' => $this->payloadBytes($request),
            ]);

            if ($result['status'] >= 400) {
                return Response::json([
                    'success' => false,
                    'error' => $result['body']['message'] ?? \NCanvas\t('web.forms.submit.not_accepted'),
                    'data' => $result['body'],
                ], $result['status'])->withHeader('Cache-Control', 'no-store');
            }

            return Response::json(['success' => true, 'data' => $result['body']], $result['status'])
                ->withHeader('Cache-Control', 'no-store');
        } catch (\Throwable) {
            // Never leak internals to an anonymous caller.
            return Response::json([
                'success' => false,
                'error' => \NCanvas\t('web.forms.submit.failed'),
                'data' => ['message' => \NCanvas\t('web.forms.submit.failed'), 'errors' => []],
            ], 500)->withHeader('Cache-Control', 'no-store');
        }
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, list<UploadedFileInterface>>}
     */
    private function readPayload(Request $request): array
    {
        $contentType = strtolower($request->getHeaderLine('Content-Type'));
        if (str_contains($contentType, 'application/json')) {
            return [$request->getJsonBody(), []];
        }

        $body = $request->getParsedBody();
        $payload = is_array($body) ? $body : [];

        // Multi-value controls post as name[]; normalise so field keys match the
        // schema regardless of how the browser encoded them.
        $normalised = [];
        foreach ($payload as $name => $value) {
            $key = is_string($name) && str_ends_with($name, '[]') ? substr($name, 0, -2) : (string) $name;
            $normalised[$key] = $value;
        }

        $files = [];
        foreach ($request->getUploadedFiles() as $name => $uploaded) {
            $key = is_string($name) && str_ends_with($name, '[]') ? substr($name, 0, -2) : (string) $name;
            $list = is_array($uploaded) ? $uploaded : [$uploaded];
            foreach ($list as $file) {
                if ($file instanceof UploadedFileInterface && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                    $files[$key][] = $file;
                }
            }
        }

        return [$normalised, $files];
    }

    private function payloadBytes(Request $request): int
    {
        $declared = (int) $request->getHeaderLine('Content-Length');
        if ($declared > 0) {
            return $declared;
        }

        return strlen((string) $request->getBody());
    }

    private function clientIp(Request $request): ?string
    {
        // X-Forwarded-For is the visitor's to write; a host behind a proxy sets REMOTE_ADDR itself.
        $candidate = (string) ($request->getServerParams()['REMOTE_ADDR'] ?? '');

        return filter_var($candidate, FILTER_VALIDATE_IP) === false ? null : $candidate;
    }

    private function origin(Request $request): ?string
    {
        $origin = trim($request->getHeaderLine('Origin'));
        if ($origin !== '' && $origin !== 'null') {
            return $origin;
        }
        $referer = trim($request->getHeaderLine('Referer'));
        if ($referer === '') {
            return null;
        }
        $parts = wp_parse_url($referer);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        return $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }
}
