<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebPageDocumentRevision;

interface WebPageDocumentRevisionRepositoryContract
{
    public function create(WebPageDocumentRevision $revision): WebPageDocumentRevision;

    public function findById(string $id): ?WebPageDocumentRevision;

    public function findByPageAndSourceRevision(string $pageId, int $sourceRevision): ?WebPageDocumentRevision;

    /** @return WebPageDocumentRevision[] */
    public function findByPage(string $pageId): array;
}
