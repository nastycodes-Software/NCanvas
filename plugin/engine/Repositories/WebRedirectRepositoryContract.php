<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebRedirect;

interface WebRedirectRepositoryContract
{
    public function create(WebRedirect $redirect): WebRedirect;

    /**
     * @param array<string, mixed> $data
     */
    public function update(string $id, array $data): WebRedirect;

    public function delete(string $id): void;

    public function findById(string $id): ?WebRedirect;

    /**
     * @return WebRedirect[]
     */
    public function findByWebsite(string $websiteId): array;

    public function findBySourcePath(string $websiteId, string $path): ?WebRedirect;

    public function incrementHitCount(string $id): void;
}
