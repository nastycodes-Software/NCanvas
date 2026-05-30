<?php

declare(strict_types=1);

namespace NCanvas\Framework\Http\Controllers;

use NCanvas\Framework\Core\Events\EventContext;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;

/**
 * Base API Controller
 * 
 * Provides common functionality for API controllers
 */
abstract class ApiController
{
    /**
     * Get API version
     */
    protected function getApiVersion(): string
    {
        return 'v1';
    }

    /**
     * Return success response with data
     */
    protected function success(mixed $data, string|int $messageOrStatus = 200, int $status = 200): Response
    {
        // Handle overloaded parameters
        if (is_string($messageOrStatus)) {
            $message = $messageOrStatus;
        } else {
            $message = null;
            $status = $messageOrStatus;
        }

        $response = [
            'success' => true,
            'version' => $this->getApiVersion(),
            'data' => $data,
            'timestamp' => (new \DateTimeImmutable())->format(\DateTimeImmutable::ATOM),
        ];

        if ($message) {
            $response['message'] = $message;
        }

        return Response::json($response, $status);
    }

    /**
     * Return error response with error code.
     *
     * Without an explicit code the status decides it (404 → NOT_FOUND,
     * 422 → VALIDATION_FAILED, …), so clients can branch on `error_code`
     * instead of parsing messages.
     */
    protected function error(string $message, int $status = 400, ?string $errorCode = null, array $details = []): Response
    {
        $errorCode ??= self::defaultErrorCode($status);
        $clientMessage = $status >= 500 ? 'Internal server error' : $message;

        if ($status >= 500 && PHP_SAPI !== 'cli') {
            \NCanvas\log(json_encode([
                'status' => $status,
                'error_code' => $errorCode,
                'message' => $message,
                'details' => $details,
            ], JSON_UNESCAPED_SLASHES) ?: 'Internal server error');
        }

        $response = [
            'success' => false,
            'version' => $this->getApiVersion(),
            'error' => $clientMessage,
            'error_code' => $errorCode,
            'timestamp' => (new \DateTimeImmutable())->format(\DateTimeImmutable::ATOM),
        ];

        if (!empty($details) && $status < 500) {
            $response['details'] = $details;
        }

        return Response::json($response, $status);
    }

    /**
     * The error code a status stands for when the controller names none.
     */
    public static function defaultErrorCode(int $status): string
    {
        return match (true) {
            $status === 400 => 'BAD_REQUEST',
            $status === 401 => 'UNAUTHENTICATED',
            $status === 403 => 'FORBIDDEN',
            $status === 404 => 'NOT_FOUND',
            $status === 409 => 'CONFLICT',
            $status === 422 => 'VALIDATION_FAILED',
            $status === 429 => 'RATE_LIMIT_EXCEEDED',
            $status >= 500 => 'INTERNAL_ERROR',
            default => 'REQUEST_FAILED',
        };
    }

    /**
     * Return paginated response
     */
    protected function paginated(array $items, int $total, int $page = 1, int $perPage = 20): Response
    {
        return Response::json([
            'success' => true,
            'version' => $this->getApiVersion(),
            'data' => $items,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => (int) ceil($total / $perPage),
            ],
            'timestamp' => (new \DateTimeImmutable())->format(\DateTimeImmutable::ATOM),
        ]);
    }

    /**
     * Build a consistent event context for HTTP-originated mutations.
     *
     * @param array<string, mixed> $metadata
     */
    protected function httpEventContext(
        Request $request,
        ?string $actorId = null,
        ?string $actorType = 'user',
        array $metadata = []
    ): EventContext {
        $server = $request->getServerParams();
        $contextMetadata = [
            'method' => $request->getMethod(),
            'path' => $request->getPath(),
            'ip' => $server['REMOTE_ADDR'] ?? null,
            'user_agent' => $request->getHeaderLine('User-Agent') ?: null,
            'route_params' => $request->getAttributes(),
        ];

        foreach ($metadata as $key => $value) {
            $contextMetadata[$key] = $value;
        }

        return EventContext::fromSource(
            source: 'http',
            actorId: $actorId,
            actorType: $actorType,
            metadata: array_filter(
                $contextMetadata,
                static fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []
            ),
            correlationId: $request->getHeaderLine('X-Correlation-Id') ?: null,
            requestId: $request->getHeaderLine('X-Request-Id') ?: null,
        );
    }
}
