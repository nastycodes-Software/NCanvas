<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Http\Controllers\ApiController;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Services\WebAccess;
use NCanvas\Framework\Workspace\WorkspaceContextService;

abstract class WebApiController extends ApiController
{
    public function __construct(
        protected readonly AuthService $auth,
        protected readonly WorkspaceContextService $workspaceContext,
    ) {
    }

    protected function requireWorkspaceId(): string
    {
        $workspaceId = $this->workspaceContext->getActiveWorkspaceId();
        if ($workspaceId === null) {
            throw new \RuntimeException('No active workspace selected.');
        }

        return $workspaceId;
    }

    protected function requirePermission(string $permission): void
    {
        if (!$this->allows($permission)) {
            throw new \NCanvas\Framework\Auth\AuthorizationException("Permission required: {$permission}");
        }
    }

    /** Whether the person may use a Web permission in the active workspace, see {@see WebAccess}. */
    protected function allows(string $permission): bool
    {
        return (new WebAccess($this->auth, $this->workspaceContext))->allows($permission);
    }

    protected function apiError(\Throwable $e): Response
    {
        // A plan said no: the status, code and details (limit, usage, label)
        // are what the interface needs to say "10 / 10 websites" instead of
        // "request failed".
        if ($e instanceof \NCanvas\Framework\Platform\PlatformException) {
            return $this->error($e->getMessage(), $e->status, $e->errorCode, $e->details);
        }

        // Written for the person at the screen, in the request's language.
        if ($e instanceof \NCanvas\Framework\Http\UserFacingRefusal) {
            return $this->error($e->getMessage(), $e->refusalStatus(), $e->refusalCode() ?? self::defaultErrorCode($e->refusalStatus()), $e->details());
        }

        $status = match (true) {
            $e instanceof \NCanvas\Framework\Auth\AuthenticationException => 401,
            $e instanceof \NCanvas\Framework\Auth\AuthorizationException => 403,
            $e instanceof \NCanvas\Engine\Exceptions\WebArtifactConflictException => 409,
            $e instanceof \InvalidArgumentException => 422,
            $e instanceof \RuntimeException => 400,
            default => 500,
        };

        return $this->error($e->getMessage(), $status, $status >= 500 ? 'WEB_ERROR' : 'WEB_REQUEST_FAILED');
    }

    protected function nullableQuery(Request $request, string $key): ?string
    {
        $value = $request->getQueryParam($key);

        return is_string($value) && $value !== '' ? $value : null;
    }

    protected function intQuery(Request $request, string $key, int $default, int $min = 0, int $max = 200): int
    {
        return max($min, min($max, (int) $request->getQueryParam($key, $default)));
    }

    /**
     * @return string[]
     */
    protected function csvQuery(Request $request, string $key): array
    {
        $value = $request->getQueryParam($key);
        if (is_array($value)) {
            return array_values(array_filter(array_map('strval', $value)));
        }

        return array_values(array_filter(array_map('trim', explode(',', (string) $value))));
    }
}
