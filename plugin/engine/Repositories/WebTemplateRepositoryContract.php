<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebTemplate;

interface WebTemplateRepositoryContract
{
    public function create(WebTemplate $template): WebTemplate;

    /**
     * @param array<string, mixed> $data
     */
    public function update(string $id, array $data): WebTemplate;

    /** @param array<string, mixed> $configuration */
    public function saveConfiguration(string $workspaceId, string $id, array $configuration, int $expectedRevision): bool;

    public function delete(string $id): void;

    public function findById(string $id): ?WebTemplate;

    /**
     * @return WebTemplate[]
     */
    public function findByWorkspace(string $workspaceId): array;

    /**
     * Templates whose name, identifier or description matches.
     *
     * @param string $pattern a LIKE pattern, `%` and `_` escaped with a backslash
     * @return array<int, WebTemplate>
     */
    public function search(string $workspaceId, string $pattern, int $limit = 10): array;

    public function findByIdentifier(string $workspaceId, string $identifier): ?WebTemplate;

    /**
     * @return WebTemplate[]
     */
    public function findDefaults(string $workspaceId): array;

    public function countByWorkspace(string $workspaceId): int;
}
