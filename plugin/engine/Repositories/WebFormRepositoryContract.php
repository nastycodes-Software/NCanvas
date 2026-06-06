<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebForm;

interface WebFormRepositoryContract
{
    public function create(WebForm $form): WebForm;

    /** @param array<string, mixed> $data */
    public function update(string $id, array $data): WebForm;

    public function delete(string $id): void;

    public function findById(string $id): ?WebForm;

    /** @return list<WebForm> */
    public function findByWorkspace(string $workspaceId): array;

    /**
     * Forms whose name, identifier or description matches.
     *
     * @param string $pattern a LIKE pattern, `%` and `_` escaped with a backslash
     * @return array<int, WebForm>
     */
    public function search(string $workspaceId, string $pattern, int $limit = 10): array;

    public function findByIdentifier(string $workspaceId, string $identifier): ?WebForm;

    /** Record a received submission on the form counters. */
    public function recordSubmission(string $id, string $submittedAt): void;
}
