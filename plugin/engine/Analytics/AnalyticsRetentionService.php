<?php

declare(strict_types=1);

namespace NCanvas\Engine\Analytics;

use NCanvas\Framework\Core\Database\Connection;

/**
 * Deletes what the retention says has run out: raw events, sessions,
 * daily rows, heatmap buckets, replays and the salts of days that have no
 * events left. Runs from the CLI or the queue, and opportunistically after
 * an ingest now and then.
 */
final class AnalyticsRetentionService
{
    public function __construct(
        private readonly Connection $pdo,
        private readonly AnalyticsRepository $repository,
        private readonly AnalyticsSettingsService $settings,
        private readonly ReplayService $replays,
        private readonly VisitorIdentity $identity,
        private readonly RollupService $rollups,
    ) {
    }

    /** @return array<string, int> */
    public function prune(): array
    {
        $result = ['events' => 0, 'sessions' => 0, 'daily' => 0, 'replays' => 0, 'salts' => 0, 'rolled' => 0];
        // Days about to lose their raw events are rolled first, so the daily rows keep the totals.
        $result['rolled'] = $this->rollups->rollDirty(200);
        $today = new \DateTimeImmutable('today', new \DateTimeZone('UTC'));
        $oldestKept = $today;
        $statement = $this->pdo->query('SELECT website_id FROM web_analytics_settings');
        foreach ($statement !== false ? ($statement->fetchAll(Connection::FETCH_COLUMN) ?: []) : [] as $websiteId) {
            $websiteId = (string) $websiteId;
            $settings = $this->settings->forWebsite($websiteId)['settings'];
            $eventsBefore = $today->modify('-' . $settings->retentionDays('events') . ' days');
            $result['events'] += $this->repository->pruneEvents($websiteId, $eventsBefore->format('Y-m-d'));
            $result['sessions'] += $this->repository->pruneSessions($websiteId, $today->modify('-' . $settings->retentionDays('sessions') . ' days')->format('Y-m-d'));
            $result['daily'] += $this->repository->pruneDaily($websiteId, $today->modify('-' . $settings->retentionDays('daily') . ' days')->format('Y-m-d'));
            if ($eventsBefore < $oldestKept) {
                $oldestKept = $eventsBefore;
            }
        }
        $result['replays'] = $this->replays->pruneExpired();
        $result['salts'] = $this->identity->pruneSalts($oldestKept->format('Y-m-d'));

        return $result;
    }
}
