<?php

declare(strict_types=1);

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Auth\AuthService;
use NCanvas\Framework\Workspace\WorkspaceContextService;

/**
 * What the signed-in person may do in the Web module, asked by its
 * controllers and by whatever else shows the module's data.
 */
final class WebAccess
{
    public function __construct(private readonly AuthService $auth, WorkspaceContextService $workspaceContext)
    {
    }

    public function allows(string $permission): bool
    {
        return $this->auth->hasPermission($permission);
    }
}
