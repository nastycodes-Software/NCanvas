<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebMenu;

interface WebMenuRepositoryContract
{
    public function create(WebMenu $menu): WebMenu;

    /**
     * @param array<string, mixed> $data
     */
    public function update(string $id, array $data): WebMenu;

    public function delete(string $id): void;

    public function findById(string $id): ?WebMenu;

    /**
     * @return WebMenu[]
     */
    public function findByWebsite(string $websiteId): array;

    public function findByIdentifier(string $websiteId, string $identifier): ?WebMenu;
}
