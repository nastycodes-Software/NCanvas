<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebTheme;

interface WebThemeRepositoryContract
{
    public function create(WebTheme $theme): WebTheme;

    /**
     * @param array<string, mixed> $data
     */
    public function update(string $id, array $data): WebTheme;

    public function delete(string $id): void;

    public function findById(string $id): ?WebTheme;

    /**
     * @return WebTheme[]
     */
    public function findByWorkspace(string $workspaceId): array;

    public function findByIdentifier(string $workspaceId, string $identifier): ?WebTheme;

    /**
     * @return WebTheme[]
     */
    public function findDefaults(string $workspaceId): array;

    public function setDefault(string $id): void;

    /**
     * @return WebTheme[]
     */
    public function findEnabled(string $workspaceId): array;

    public function countByTheme(string $themeId): int;
}
