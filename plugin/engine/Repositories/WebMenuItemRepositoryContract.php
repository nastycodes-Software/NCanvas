<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebMenuItem;

interface WebMenuItemRepositoryContract
{
    public function create(WebMenuItem $item): WebMenuItem;

    /**
     * @param array<string, mixed> $data
     */
    public function update(string $id, array $data): WebMenuItem;

    public function delete(string $id): void;

    public function findById(string $id): ?WebMenuItem;

    /**
     * @return WebMenuItem[]
     */
    public function findByMenu(string $menuId): array;

    /**
     * @return WebMenuItem[]
     */
    public function findByParent(string $parentId): array;

    /**
     * @return WebMenuItem[]
     */
    public function findRootItems(string $menuId): array;

    public function deleteByMenu(string $menuId): void;

    public function maxPosition(string $menuId, ?string $parentId): int;
}
