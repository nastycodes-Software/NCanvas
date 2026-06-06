<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebDataSet;

interface WebDataSetRepositoryContract
{
    public function create(WebDataSet $dataSet): WebDataSet;

    /**
     * @param array<string, mixed> $data
     */
    public function update(string $id, array $data): WebDataSet;

    public function delete(string $id): void;

    public function findById(string $id): ?WebDataSet;

    public function findByIdentifier(string $websiteId, string $identifier): ?WebDataSet;

    /**
     * @return list<WebDataSet>
     */
    public function findByWebsite(string $websiteId): array;
}
