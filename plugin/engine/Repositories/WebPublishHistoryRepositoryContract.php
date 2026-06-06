<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebPublishHistory;

interface WebPublishHistoryRepositoryContract
{
    public function create(WebPublishHistory $entry): WebPublishHistory;

    /**
     * @return WebPublishHistory[]
     */
    public function findByWebsite(string $websiteId, int $limit = 50): array;

    /**
     * @return WebPublishHistory[]
     */
    public function findByPage(string $pageId, int $limit = 20): array;
}
