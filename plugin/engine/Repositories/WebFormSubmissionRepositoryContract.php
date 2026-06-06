<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebFormSubmission;

interface WebFormSubmissionRepositoryContract
{
    public function create(WebFormSubmission $submission): WebFormSubmission;

    /** @param array<string, mixed> $data */
    public function update(string $id, array $data): WebFormSubmission;

    public function delete(string $id): void;

    public function deleteByForm(string $formId): void;

    public function findById(string $id): ?WebFormSubmission;

    /**
     * @param array{status?: ?string, search?: ?string, limit?: int, offset?: int} $filter
     * @return array{items: list<WebFormSubmission>, total: int}
     */
    public function search(string $formId, array $filter = []): array;

    /** @return list<WebFormSubmission> every submission of a form, oldest first (export) */
    public function findAllByForm(string $formId): array;

    public function countByForm(string $formId): int;

    /** @return array<string, int> submission counts keyed by form id */
    public function countsByWorkspace(string $workspaceId): array;

    /** @return array<string, int> unread counts keyed by form id */
    public function unreadCountsByWorkspace(string $workspaceId): array;

    public function findRecentDuplicate(string $formId, string $dedupeHash, string $since): ?WebFormSubmission;
}
