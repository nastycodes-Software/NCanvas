<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

/**
 * Ensures NOT NULL timestamp columns always receive a value on INSERT,
 * even when the domain object was constructed without one (e.g. seeding).
 */
trait NormalizesRepositoryTimestamps
{
    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    private function normalizeTimestamps(array $params): array
    {
        $now = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);

        if (!isset($params['created_at']) || $params['created_at'] === '') {
            $params['created_at'] = $now;
        }

        if (!isset($params['updated_at']) || $params['updated_at'] === '') {
            $params['updated_at'] = $now;
        }

        return $params;
    }
}
