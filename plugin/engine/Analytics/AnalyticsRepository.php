<?php

declare(strict_types=1);

namespace NCanvas\Engine\Analytics;

use NCanvas\Framework\Core\Database\Connection;

/**
 * The raw side of analytics storage: events, sessions, heatmap buckets
 * and the dirty-day bookkeeping the rollups read. Every write here is
 * append or upsert; nothing is computed in PHP that the database can add.
 */
final class AnalyticsRepository
{
    public const EVENT_COLUMNS = [
        'website_id', 'environment', 'day', 'occurred_at', 'received_at', 'visitor_id', 'session_id', 'type', 'name', 'path', 'page_id', 'title',
        'referrer', 'referrer_host', 'channel', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'browser', 'os', 'device',
        'viewport_w', 'viewport_h', 'language', 'country', 'node_id', 'component', 'target', 'x_rel', 'y_rel', 'product_id', 'variant_id', 'goal_id',
        'value', 'revenue', 'props_json',
    ];

    public function __construct(private readonly Connection $pdo)
    {
    }

    public function pdo(): Connection
    {
        return $this->pdo;
    }

    /** @param list<array<string, mixed>> $rows */
    public function insertEvents(array $rows): void
    {
        if ($rows === []) {
            return;
        }
        $columns = self::EVENT_COLUMNS;
        $statement = $this->pdo->prepare(sprintf(
            'INSERT INTO web_analytics_events (%s) VALUES (%s)',
            implode(', ', $columns),
            implode(', ', array_map(static fn (string $c): string => ':' . $c, $columns)),
        ));
        foreach ($rows as $row) {
            $params = [];
            foreach ($columns as $column) {
                $value = $row[$column] ?? null;
                $params[$column] = $column === 'props_json' && is_array($value) ? json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : $value;
            }
            $statement->execute($params);
        }
    }

    /**
     * Create or advance a session with what a batch of events said.
     *
     * @param array<string, mixed> $facts
     */
    public function upsertSession(string $sessionId, array $facts, int $pageviews, int $events, ?string $exitPath, string $lastSeen, ?int $durationSeconds, bool $engaged, bool $converted, int $orders, int $revenue): void
    {
        $update = $this->pdo->prepare(
            'UPDATE web_analytics_sessions SET last_seen_at = CASE WHEN last_seen_at < :last_seen THEN :last_seen2 ELSE last_seen_at END,'
            . ' pageviews = pageviews + :pageviews, events = events + :events,'
            . ' exit_path = COALESCE(:exit_path, exit_path),'
            . ' duration_seconds = CASE WHEN :duration IS NULL THEN duration_seconds ELSE CASE WHEN :duration2 > duration_seconds THEN :duration3 ELSE duration_seconds END END,'
            . ' engaged = CASE WHEN :engaged = 1 THEN 1 ELSE engaged END,'
            . ' converted = CASE WHEN :converted = 1 THEN 1 ELSE converted END,'
            . ' orders = orders + :orders, revenue = revenue + :revenue'
            . ' WHERE id = :id',
        );
        $update->execute([
            'last_seen' => $lastSeen, 'last_seen2' => $lastSeen, 'pageviews' => $pageviews, 'events' => $events, 'exit_path' => $exitPath,
            'duration' => $durationSeconds, 'duration2' => $durationSeconds, 'duration3' => $durationSeconds,
            'engaged' => $engaged ? 1 : 0, 'converted' => $converted ? 1 : 0, 'orders' => $orders, 'revenue' => $revenue, 'id' => $sessionId,
        ]);
        if ($update->rowCount() > 0) {
            return;
        }
        try {
            $this->pdo->prepare(
                'INSERT INTO web_analytics_sessions (id, website_id, environment, day, visitor_id, started_at, last_seen_at, landing_path, landing_page_id, exit_path, referrer_host, channel, utm_source, utm_medium, utm_campaign, browser, os, device, language, country, pageviews, events, duration_seconds, engaged, converted, orders, revenue, has_replay)'
                . ' VALUES (:id, :website_id, :environment, :day, :visitor_id, :started_at, :last_seen_at, :landing_path, :landing_page_id, :exit_path, :referrer_host, :channel, :utm_source, :utm_medium, :utm_campaign, :browser, :os, :device, :language, :country, :pageviews, :events, :duration_seconds, :engaged, :converted, :orders, :revenue, 0)',
            )->execute([
                'id' => $sessionId,
                'website_id' => $facts['website_id'],
                'environment' => $facts['environment'],
                'day' => $facts['day'],
                'visitor_id' => $facts['visitor_id'],
                'started_at' => $facts['started_at'],
                'last_seen_at' => $lastSeen,
                'landing_path' => $facts['landing_path'] ?? '/',
                'landing_page_id' => $facts['landing_page_id'] ?? null,
                'exit_path' => $exitPath,
                'referrer_host' => $facts['referrer_host'] ?? null,
                'channel' => $facts['channel'] ?? null,
                'utm_source' => $facts['utm_source'] ?? null,
                'utm_medium' => $facts['utm_medium'] ?? null,
                'utm_campaign' => $facts['utm_campaign'] ?? null,
                'browser' => $facts['browser'] ?? null,
                'os' => $facts['os'] ?? null,
                'device' => $facts['device'] ?? null,
                'language' => $facts['language'] ?? null,
                'country' => $facts['country'] ?? null,
                'pageviews' => $pageviews,
                'events' => $events,
                'duration_seconds' => $durationSeconds ?? 0,
                'engaged' => $engaged ? 1 : 0,
                'converted' => $converted ? 1 : 0,
                'orders' => $orders,
                'revenue' => $revenue,
            ]);
        } catch (\NCanvas\Framework\Core\Database\DatabaseException) {
            // Two batches of the same session raced on the insert; apply this one as an update.
            $update->execute([
                'last_seen' => $lastSeen, 'last_seen2' => $lastSeen, 'pageviews' => $pageviews, 'events' => $events, 'exit_path' => $exitPath,
                'duration' => $durationSeconds, 'duration2' => $durationSeconds, 'duration3' => $durationSeconds,
                'engaged' => $engaged ? 1 : 0, 'converted' => $converted ? 1 : 0, 'orders' => $orders, 'revenue' => $revenue, 'id' => $sessionId,
            ]);
        }
    }

    /**
     * A session that is still open: the page is in front of someone. Only
     * an existing session moves — a heartbeat never creates a visit.
     */
    public function touchSession(string $sessionId, string $lastSeen, ?int $durationSeconds, bool $engaged): void
    {
        $this->pdo->prepare(
            'UPDATE web_analytics_sessions SET last_seen_at = CASE WHEN last_seen_at < :last_seen THEN :last_seen2 ELSE last_seen_at END,'
            . ' duration_seconds = CASE WHEN :duration IS NULL THEN duration_seconds ELSE CASE WHEN :duration2 > duration_seconds THEN :duration3 ELSE duration_seconds END END,'
            . ' engaged = CASE WHEN :engaged = 1 THEN 1 ELSE engaged END'
            . ' WHERE id = :id',
        )->execute([
            'last_seen' => $lastSeen, 'last_seen2' => $lastSeen,
            'duration' => $durationSeconds, 'duration2' => $durationSeconds, 'duration3' => $durationSeconds,
            'engaged' => $engaged ? 1 : 0, 'id' => $sessionId,
        ]);
    }

    /** @return array<string, mixed>|null */
    public function session(string $sessionId): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM web_analytics_sessions WHERE id = :id');
        $statement->execute(['id' => $sessionId]);
        $row = $statement->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    /**
     * Which of the given page ids are pages of the website (trashed ones
     * included: a deployed site can still show a page the editor deleted).
     *
     * @param list<string> $pageIds
     * @return array<string, true>
     */
    public function pagesOf(string $websiteId, array $pageIds): array
    {
        $pageIds = array_values(array_unique($pageIds));
        if ($pageIds === []) {
            return [];
        }
        $statement = $this->pdo->prepare('SELECT id FROM web_pages WHERE website_id = ? AND id IN (' . implode(', ', array_fill(0, count($pageIds), '?')) . ')');
        $statement->execute([$websiteId, ...$pageIds]);
        $own = [];
        foreach ($statement->fetchAll(Connection::FETCH_COLUMN) ?: [] as $id) {
            $own[(string) $id] = true;
        }

        return $own;
    }

    public function markSessionReplay(string $sessionId): void
    {
        $this->pdo->prepare('UPDATE web_analytics_sessions SET has_replay = 1 WHERE id = :id')->execute(['id' => $sessionId]);
    }

    public function bumpHeatmap(string $websiteId, string $environment, string $day, string $path, string $device, string $kind, string $nodeId, ?string $component, int $xBucket, int $yBucket): void
    {
        $update = $this->pdo->prepare(
            'UPDATE web_analytics_heatmap SET count = count + 1 WHERE website_id = :website_id AND environment = :environment AND day = :day AND path = :path AND device = :device AND kind = :kind AND node_id = :node_id AND x_bucket = :x AND y_bucket = :y',
        );
        $params = ['website_id' => $websiteId, 'environment' => $environment, 'day' => $day, 'path' => $path, 'device' => $device, 'kind' => $kind, 'node_id' => $nodeId, 'x' => $xBucket, 'y' => $yBucket];
        $update->execute($params);
        if ($update->rowCount() === 0) {
            $this->pdo->prepare('INSERT INTO web_analytics_heatmap (website_id, environment, day, path, device, kind, node_id, component, x_bucket, y_bucket, count) VALUES (:website_id, :environment, :day, :path, :device, :kind, :node_id, :component, :x, :y, 1)')
                ->execute($params + ['component' => $component]);
        }
    }

    public function markDayDirty(string $websiteId, string $environment, string $day): void
    {
        $now = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);
        $update = $this->pdo->prepare('UPDATE web_analytics_daily_state SET dirty = 1, updated_at = :now WHERE website_id = :website_id AND environment = :environment AND day = :day');
        $update->execute(['now' => $now, 'website_id' => $websiteId, 'environment' => $environment, 'day' => $day]);
        if ($update->rowCount() === 0) {
            try {
                $this->pdo->prepare('INSERT INTO web_analytics_daily_state (website_id, environment, day, dirty, rolled_at, updated_at) VALUES (:website_id, :environment, :day, 1, NULL, :now)')
                    ->execute(['website_id' => $websiteId, 'environment' => $environment, 'day' => $day, 'now' => $now]);
            } catch (\NCanvas\Framework\Core\Database\DatabaseException) {
                // Another request marked it first.
            }
        }
    }

    /**
     * Events of one session, in order — what a funnel walks and what a
     * replay is labelled with.
     *
     * @return list<array<string, mixed>>
     */
    public function sessionEvents(string $sessionId, int $limit = 500): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM web_analytics_events WHERE session_id = :id ORDER BY occurred_at ASC, id ASC LIMIT ' . max(1, $limit));
        $statement->execute(['id' => $sessionId]);

        return $statement->fetchAll(Connection::FETCH_ASSOC) ?: [];
    }

    /** Whether a goal was already counted for a session, so it counts once. */
    public function sessionHasGoal(string $sessionId, string $goalId): bool
    {
        $statement = $this->pdo->prepare("SELECT 1 FROM web_analytics_events WHERE session_id = :session AND type = 'goal' AND goal_id = :goal LIMIT 1");
        $statement->execute(['session' => $sessionId, 'goal' => $goalId]);

        return $statement->fetchColumn() !== false;
    }

    // ── Retention ────────────────────────────────────────────────

    public function pruneEvents(string $websiteId, string $beforeDay): int
    {
        $statement = $this->pdo->prepare('DELETE FROM web_analytics_events WHERE website_id = :website_id AND day < :day');
        $statement->execute(['website_id' => $websiteId, 'day' => $beforeDay]);

        return $statement->rowCount();
    }

    public function pruneSessions(string $websiteId, string $beforeDay): int
    {
        $statement = $this->pdo->prepare('DELETE FROM web_analytics_sessions WHERE website_id = :website_id AND day < :day');
        $statement->execute(['website_id' => $websiteId, 'day' => $beforeDay]);

        return $statement->rowCount();
    }

    public function pruneDaily(string $websiteId, string $beforeDay): int
    {
        $statement = $this->pdo->prepare('DELETE FROM web_analytics_daily WHERE website_id = :website_id AND day < :day');
        $statement->execute(['website_id' => $websiteId, 'day' => $beforeDay]);
        $this->pdo->prepare('DELETE FROM web_analytics_daily_state WHERE website_id = :website_id AND day < :day')->execute(['website_id' => $websiteId, 'day' => $beforeDay]);
        $this->pdo->prepare('DELETE FROM web_analytics_heatmap WHERE website_id = :website_id AND day < :day')->execute(['website_id' => $websiteId, 'day' => $beforeDay]);

        return $statement->rowCount();
    }

    /** Everything about one website, when its analytics are reset. */
    public function purge(string $websiteId): void
    {
        foreach (['web_analytics_events', 'web_analytics_sessions', 'web_analytics_daily', 'web_analytics_daily_state', 'web_analytics_heatmap'] as $table) {
            $this->pdo->prepare("DELETE FROM {$table} WHERE website_id = :id")->execute(['id' => $websiteId]);
        }
        $this->pdo->prepare('DELETE FROM web_analytics_replay_chunks WHERE replay_id IN (SELECT id FROM web_analytics_replays WHERE website_id = :id)')->execute(['id' => $websiteId]);
        $this->pdo->prepare('DELETE FROM web_analytics_replays WHERE website_id = :id')->execute(['id' => $websiteId]);
    }
}
