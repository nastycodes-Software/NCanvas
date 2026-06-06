<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebComponent;

interface WebComponentRepositoryContract
{
    public function create(WebComponent $component): WebComponent;

    /**
     * @param array<string, mixed> $data
     */
    public function update(string $id, array $data): WebComponent;

    /**
     * @param array<string, mixed> $document
     * @param list<array<string, mixed>> $publicProps
     * @param list<array<string, mixed>> $slots
     * @param list<array<string, mixed>> $variants
     */
    public function saveDefinition(
        string $workspaceId,
        string $id,
        array $document,
        array $publicProps,
        array $slots,
        array $variants,
        int $expectedRevision,
    ): bool;

    public function delete(string $id): void;

    public function findById(string $id): ?WebComponent;

    /**
     * @return WebComponent[]
     */
    public function findByWorkspace(string $workspaceId): array;

    /**
     * Components whose name, identifier or description matches.
     *
     * @param string $pattern a LIKE pattern, `%` and `_` escaped with a backslash
     * @return array<int, WebComponent>
     */
    public function search(string $workspaceId, string $pattern, int $limit = 10): array;

    public function findByIdentifier(string $workspaceId, string $identifier): ?WebComponent;
}
