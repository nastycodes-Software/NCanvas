<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

/**
 * The Web module's workspace-wide settings, one JSON document per workspace.
 */
interface WebModuleSettingsRepositoryContract
{
    /**
     * The stored document, or an empty array when the workspace never saved one.
     *
     * @return array<string, mixed>
     */
    public function get(string $workspaceId): array;

    /**
     * @param array<string, mixed> $settings
     */
    public function save(string $workspaceId, array $settings): void;
}
