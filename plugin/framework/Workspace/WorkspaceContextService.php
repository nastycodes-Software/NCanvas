<?php

declare(strict_types=1);

namespace NCanvas\Framework\Workspace;

/** One WordPress site is one workspace. */
final class WorkspaceContextService
{
    public function getActiveWorkspaceId(): string
    {
        return \NCanvas\WORKSPACE;
    }
}
