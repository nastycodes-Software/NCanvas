<?php

declare(strict_types=1);

namespace NCanvas\Engine\Analytics;

use NCanvas\Framework\Core\Database\Connection;

/**
 * Turns one day's raw events and sessions into the daily rows the
 * dashboards read.
 *
 * A day is recomputed as a whole — delete its rows, aggregate, insert —
 * inside one transaction, so a rollup is idempotent and a half-finished one
 * leaves the previous state in place. Days are recomputed only when the
 * ingest marked them dirty, and today is recomputed on demand when a
 * dashboard asks, so the dashboards never scan raw events for a range.
 */
final class RollupService
{
    public const DIMENSIONS = [
        'site', 'hour', 'page', 'page_id', 'landing', 'exit', 'referrer', 'channel', 'campaign', 'source', 'device', 'browser', 'os', 'country', 'language',
        'event', 'goal', 'behavior', 'form', 'commerce', 'commerce_sessions', 'product', 'variant', 'outbound', 'download', 'notfound',
    ];

    public function __construct(private readonly Connection $pdo)
    {
    }

    /** String concatenation the way this connection spells it. */
    private function concat(string ...$parts): string
    {
        return 'CONCAT(' . implode(', ', $parts) . ')';
    }

    /**
     * Every dirty day, oldest first, up to a limit.
     *
     * @return int days rolled
     */
    public function rollDirty(int $limit = 50, ?string $websiteId = null): int
    {
        $sql = 'SELECT website_id, environment, day FROM web_analytics_daily_state WHERE dirty = 1' . ($websiteId !== null ? ' AND website_id = :website_id' : '') . ' ORDER BY day ASC LIMIT ' . max(1, $limit);
        $statement = $this->pdo->prepare($sql);
        $statement->execute($websiteId !== null ? ['website_id' => $websiteId] : []);
        $rolled = 0;
        foreach ($statement->fetchAll(Connection::FETCH_ASSOC) ?: [] as $row) {
            $this->roll((string) $row['website_id'], (string) $row['environment'], (string) $row['day']);
            $rolled++;
        }

        return $rolled;
    }

    /** Whether a day still has events newer than its last rollup. */
    public function isDirty(string $websiteId, string $environment, string $day): bool
    {
        $statement = $this->pdo->prepare('SELECT dirty FROM web_analytics_daily_state WHERE website_id = :website_id AND environment = :environment AND day = :day');
        $statement->execute(['website_id' => $websiteId, 'environment' => $environment, 'day' => $day]);
        $dirty = $statement->fetchColumn();

        return $dirty !== false && (int) $dirty === 1;
    }

    public function roll(string $websiteId, string $environment, string $day): void
    {
        $now = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);
        $this->pdo->beginTransaction();
        try {
            // Claim first: an event arriving while we aggregate marks the day dirty again.
            $this->pdo->prepare('UPDATE web_analytics_daily_state SET dirty = 0, rolled_at = :now WHERE website_id = :website_id AND environment = :environment AND day = :day')
                ->execute(['now' => $now, 'website_id' => $websiteId, 'environment' => $environment, 'day' => $day]);
            $this->pdo->prepare('DELETE FROM web_analytics_daily WHERE website_id = :website_id AND environment = :environment AND day = :day')
                ->execute(['website_id' => $websiteId, 'environment' => $environment, 'day' => $day]);

            $rows = [];
            $scope = ['website_id' => $websiteId, 'environment' => $environment, 'day' => $day];
            $E = 'FROM web_analytics_events WHERE website_id = :website_id AND environment = :environment AND day = :day';
            $S = 'FROM web_analytics_sessions WHERE website_id = :website_id AND environment = :environment AND day = :day';

            // Site totals.
            $site = $this->one("SELECT COUNT(*) AS pageviews, COUNT(DISTINCT visitor_id) AS visitors {$E} AND type = 'pageview'", $scope);
            $sessions = $this->one("SELECT COUNT(*) AS sessions, SUM(CASE WHEN pageviews <= 1 AND engaged = 0 THEN 1 ELSE 0 END) AS bounces, SUM(CASE WHEN engaged = 1 THEN 1 ELSE 0 END) AS engaged, SUM(duration_seconds) AS duration_seconds, SUM(CASE WHEN converted = 1 THEN 1 ELSE 0 END) AS conversions, SUM(orders) AS orders, SUM(revenue) AS revenue {$S}", $scope);
            $events = $this->one("SELECT COUNT(*) AS events {$E} AND type IN ('event', 'behavior', 'commerce', 'form')", $scope);
            $rows[] = ['dimension' => 'site', 'key' => '', 'pageviews' => $site['pageviews'], 'visitors' => $site['visitors'], 'sessions' => $sessions['sessions'], 'bounces' => $sessions['bounces'], 'engaged' => $sessions['engaged'], 'duration_seconds' => $sessions['duration_seconds'], 'conversions' => $sessions['conversions'], 'orders' => $sessions['orders'], 'revenue' => $sessions['revenue'], 'events' => $events['events']];

            // Hour of day.
            foreach ($this->all("SELECT SUBSTR(occurred_at, 12, 2) AS k, COUNT(*) AS pageviews, COUNT(DISTINCT session_id) AS sessions, COUNT(DISTINCT visitor_id) AS visitors {$E} AND type = 'pageview' GROUP BY SUBSTR(occurred_at, 12, 2)", $scope) as $r) {
                $rows[] = ['dimension' => 'hour', 'key' => (string) $r['k'], 'pageviews' => $r['pageviews'], 'sessions' => $r['sessions'], 'visitors' => $r['visitors']];
            }

            // Pages.
            foreach ($this->all("SELECT path AS k, COUNT(*) AS pageviews, COUNT(DISTINCT visitor_id) AS visitors, COUNT(DISTINCT session_id) AS sessions {$E} AND type = 'pageview' GROUP BY path", $scope) as $r) {
                $rows[] = ['dimension' => 'page', 'key' => (string) $r['k'], 'pageviews' => $r['pageviews'], 'visitors' => $r['visitors'], 'sessions' => $r['sessions']];
            }
            foreach ($this->all("SELECT page_id AS k, COUNT(*) AS pageviews, COUNT(DISTINCT visitor_id) AS visitors {$E} AND type = 'pageview' AND page_id IS NOT NULL GROUP BY page_id", $scope) as $r) {
                $rows[] = ['dimension' => 'page_id', 'key' => (string) $r['k'], 'pageviews' => $r['pageviews'], 'visitors' => $r['visitors']];
            }
            foreach ($this->all("SELECT path AS k, COUNT(*) AS conversions, SUM(COALESCE(value, 0)) AS value {$E} AND type = 'goal' GROUP BY path", $scope) as $r) {
                $rows[] = ['dimension' => 'page_goal', 'key' => (string) $r['k'], 'conversions' => $r['conversions'], 'value' => $r['value']];
            }

            // Sessions by landing, exit, referrer, channel, campaign, source, device, browser, os, country, language.
            $sessionDims = [
                'landing' => 'landing_path',
                'exit' => 'exit_path',
                'referrer' => 'referrer_host',
                'channel' => 'channel',
                'campaign' => 'utm_campaign',
                'device' => 'device',
                'browser' => 'browser',
                'os' => 'os',
                'country' => 'country',
                'language' => 'language',
            ];
            foreach ($sessionDims as $dimension => $column) {
                foreach ($this->all("SELECT {$column} AS k, COUNT(*) AS sessions, COUNT(DISTINCT visitor_id) AS visitors, SUM(pageviews) AS pageviews, SUM(CASE WHEN pageviews <= 1 AND engaged = 0 THEN 1 ELSE 0 END) AS bounces, SUM(CASE WHEN engaged = 1 THEN 1 ELSE 0 END) AS engaged, SUM(duration_seconds) AS duration_seconds, SUM(CASE WHEN converted = 1 THEN 1 ELSE 0 END) AS conversions, SUM(orders) AS orders, SUM(revenue) AS revenue {$S} AND {$column} IS NOT NULL GROUP BY {$column}", $scope) as $r) {
                    $rows[] = ['dimension' => $dimension, 'key' => (string) $r['k']] + $r;
                    unset($rows[count($rows) - 1]['k']);
                }
            }
            foreach ($this->all("SELECT " . $this->concat("COALESCE(utm_source, '')", "' / '", "COALESCE(utm_medium, '')") . " AS k, COUNT(*) AS sessions, COUNT(DISTINCT visitor_id) AS visitors, SUM(pageviews) AS pageviews, SUM(CASE WHEN pageviews <= 1 AND engaged = 0 THEN 1 ELSE 0 END) AS bounces, SUM(CASE WHEN engaged = 1 THEN 1 ELSE 0 END) AS engaged, SUM(duration_seconds) AS duration_seconds, SUM(CASE WHEN converted = 1 THEN 1 ELSE 0 END) AS conversions, SUM(orders) AS orders, SUM(revenue) AS revenue {$S} AND (utm_source IS NOT NULL OR utm_medium IS NOT NULL) GROUP BY utm_source, utm_medium", $scope) as $r) {
                $rows[] = ['dimension' => 'source', 'key' => (string) $r['k']] + $r;
                unset($rows[count($rows) - 1]['k']);
            }
            // Entrances and exits per page: what "landing" and "exit" are, keyed by path.
            foreach ($this->all("SELECT landing_path AS k, COUNT(*) AS entrances {$S} GROUP BY landing_path", $scope) as $r) {
                $rows[] = ['dimension' => 'entrance', 'key' => (string) $r['k'], 'entrances' => $r['entrances']];
            }
            foreach ($this->all("SELECT exit_path AS k, COUNT(*) AS exits {$S} AND exit_path IS NOT NULL GROUP BY exit_path", $scope) as $r) {
                $rows[] = ['dimension' => 'exit_count', 'key' => (string) $r['k'], 'exits' => $r['exits']];
            }

            // Events, goals, behaviour, forms, commerce.
            foreach ($this->all("SELECT name AS k, COUNT(*) AS events, COUNT(DISTINCT visitor_id) AS visitors, COUNT(DISTINCT session_id) AS sessions, SUM(COALESCE(value, 0)) AS value {$E} AND type = 'event' GROUP BY name", $scope) as $r) {
                $rows[] = ['dimension' => 'event', 'key' => (string) $r['k'], 'events' => $r['events'], 'visitors' => $r['visitors'], 'sessions' => $r['sessions'], 'value' => $r['value']];
            }
            foreach ($this->all("SELECT goal_id AS k, COUNT(*) AS conversions, COUNT(DISTINCT visitor_id) AS visitors, COUNT(DISTINCT session_id) AS sessions, SUM(COALESCE(value, 0)) AS value {$E} AND type = 'goal' AND goal_id IS NOT NULL GROUP BY goal_id", $scope) as $r) {
                $rows[] = ['dimension' => 'goal', 'key' => (string) $r['k'], 'conversions' => $r['conversions'], 'visitors' => $r['visitors'], 'sessions' => $r['sessions'], 'value' => $r['value']];
            }
            foreach ($this->all("SELECT name AS k, COUNT(*) AS events, COUNT(DISTINCT session_id) AS sessions, COUNT(DISTINCT visitor_id) AS visitors {$E} AND type = 'behavior' GROUP BY name", $scope) as $r) {
                $rows[] = ['dimension' => 'behavior', 'key' => (string) $r['k'], 'events' => $r['events'], 'sessions' => $r['sessions'], 'visitors' => $r['visitors']];
            }
            foreach ($this->all("SELECT " . $this->concat("COALESCE(target, '')", "'|'", 'name') . " AS k, COUNT(*) AS events, COUNT(DISTINCT session_id) AS sessions {$E} AND type = 'form' GROUP BY target, name", $scope) as $r) {
                $rows[] = ['dimension' => 'form', 'key' => (string) $r['k'], 'events' => $r['events'], 'sessions' => $r['sessions']];
            }
            foreach ($this->all("SELECT " . $this->concat('path', "'|'", 'name') . " AS k, COUNT(*) AS events, COUNT(DISTINCT session_id) AS sessions {$E} AND type = 'behavior' AND name IN ('click', 'cta_click', 'rage_click', 'dead_click') GROUP BY path, name", $scope) as $r) {
                $rows[] = ['dimension' => 'page_behavior', 'key' => (string) $r['k'], 'events' => $r['events'], 'sessions' => $r['sessions']];
            }
            foreach ($this->all("SELECT " . $this->concat("COALESCE(component, '')", "'|'", "COALESCE(node_id, '')", "'|'", 'path') . " AS k, COUNT(*) AS events, COUNT(DISTINCT session_id) AS sessions {$E} AND type = 'behavior' AND name = 'cta_click' AND (component IS NOT NULL OR node_id IS NOT NULL) GROUP BY component, node_id, path", $scope) as $r) {
                $rows[] = ['dimension' => 'cta', 'key' => (string) $r['k'], 'events' => $r['events'], 'sessions' => $r['sessions']];
            }
            foreach ($this->all("SELECT name AS k, COUNT(*) AS events, COUNT(DISTINCT session_id) AS sessions, COUNT(DISTINCT visitor_id) AS visitors, SUM(COALESCE(revenue, 0)) AS revenue, SUM(COALESCE(value, 0)) AS value {$E} AND type = 'commerce' GROUP BY name", $scope) as $r) {
                $rows[] = ['dimension' => 'commerce', 'key' => (string) $r['k'], 'events' => $r['events'], 'sessions' => $r['sessions'], 'visitors' => $r['visitors'], 'revenue' => $r['revenue'], 'value' => $r['value']];
            }
            foreach ($this->all("SELECT product_id AS k, SUM(CASE WHEN name = 'product_view' THEN 1 ELSE 0 END) AS pageviews, SUM(CASE WHEN name = 'add_to_cart' THEN COALESCE(value, 1) ELSE 0 END) AS value, SUM(CASE WHEN name = 'purchase_item' THEN 1 ELSE 0 END) AS orders, SUM(CASE WHEN name = 'purchase_item' THEN COALESCE(revenue, 0) ELSE 0 END) AS revenue, SUM(CASE WHEN name = 'purchase_item' THEN COALESCE(value, 0) ELSE 0 END) AS events, COUNT(DISTINCT CASE WHEN name = 'product_view' THEN visitor_id END) AS visitors, COUNT(DISTINCT CASE WHEN name = 'add_to_cart' THEN session_id END) AS sessions {$E} AND type = 'commerce' AND product_id IS NOT NULL GROUP BY product_id", $scope) as $r) {
                $rows[] = ['dimension' => 'product', 'key' => (string) $r['k'], 'pageviews' => $r['pageviews'], 'value' => $r['value'], 'orders' => $r['orders'], 'revenue' => $r['revenue'], 'events' => $r['events'], 'visitors' => $r['visitors'], 'sessions' => $r['sessions']];
            }
            foreach ($this->all("SELECT variant_id AS k, SUM(CASE WHEN name = 'product_view' THEN 1 ELSE 0 END) AS pageviews, SUM(CASE WHEN name = 'add_to_cart' THEN COALESCE(value, 1) ELSE 0 END) AS value, SUM(CASE WHEN name = 'purchase_item' THEN 1 ELSE 0 END) AS orders, SUM(CASE WHEN name = 'purchase_item' THEN COALESCE(revenue, 0) ELSE 0 END) AS revenue, SUM(CASE WHEN name = 'purchase_item' THEN COALESCE(value, 0) ELSE 0 END) AS events {$E} AND type = 'commerce' AND variant_id IS NOT NULL GROUP BY variant_id", $scope) as $r) {
                $rows[] = ['dimension' => 'variant', 'key' => (string) $r['k'], 'pageviews' => $r['pageviews'], 'value' => $r['value'], 'orders' => $r['orders'], 'revenue' => $r['revenue'], 'events' => $r['events']];
            }
            foreach (['product_view', 'add_to_cart', 'cart_view', 'checkout_started', 'purchase'] as $step) {
                $r = $this->one("SELECT COUNT(DISTINCT session_id) AS sessions {$E} AND type = 'commerce' AND name = :step", $scope + ['step' => $step]);
                $rows[] = ['dimension' => 'commerce_sessions', 'key' => $step, 'sessions' => $r['sessions']];
            }
            foreach (['outbound' => 'outbound', 'download' => 'download'] as $dimension => $name) {
                foreach ($this->all("SELECT target AS k, COUNT(*) AS events, COUNT(DISTINCT session_id) AS sessions {$E} AND type = 'behavior' AND name = :name AND target IS NOT NULL GROUP BY target", $scope + ['name' => $name]) as $r) {
                    $rows[] = ['dimension' => $dimension, 'key' => (string) $r['k'], 'events' => $r['events'], 'sessions' => $r['sessions']];
                }
            }
            foreach ($this->all("SELECT path AS k, COUNT(*) AS events, COUNT(DISTINCT session_id) AS sessions {$E} AND type = 'behavior' AND name = 'not_found' GROUP BY path", $scope) as $r) {
                $rows[] = ['dimension' => 'notfound', 'key' => (string) $r['k'], 'events' => $r['events'], 'sessions' => $r['sessions']];
            }

            $insert = $this->pdo->prepare(
                'INSERT INTO web_analytics_daily (website_id, environment, day, dimension, dimension_key, pageviews, visitors, sessions, entrances, exits, bounces, engaged, events, duration_seconds, conversions, orders, revenue, value, updated_at)'
                . ' VALUES (:website_id, :environment, :day, :dimension, :dimension_key, :pageviews, :visitors, :sessions, :entrances, :exits, :bounces, :engaged, :events, :duration_seconds, :conversions, :orders, :revenue, :value, :now)',
            );
            foreach ($rows as $row) {
                $insert->execute([
                    'website_id' => $websiteId,
                    'environment' => $environment,
                    'day' => $day,
                    'dimension' => $row['dimension'],
                    'dimension_key' => mb_substr((string) $row['key'], 0, 512),
                    'pageviews' => (int) ($row['pageviews'] ?? 0),
                    'visitors' => (int) ($row['visitors'] ?? 0),
                    'sessions' => (int) ($row['sessions'] ?? 0),
                    'entrances' => (int) ($row['entrances'] ?? 0),
                    'exits' => (int) ($row['exits'] ?? 0),
                    'bounces' => (int) ($row['bounces'] ?? 0),
                    'engaged' => (int) ($row['engaged'] ?? 0),
                    'events' => (int) ($row['events'] ?? 0),
                    'duration_seconds' => (int) ($row['duration_seconds'] ?? 0),
                    'conversions' => (int) ($row['conversions'] ?? 0),
                    'orders' => (int) ($row['orders'] ?? 0),
                    'revenue' => (int) ($row['revenue'] ?? 0),
                    'value' => (int) ($row['value'] ?? 0),
                    'now' => $now,
                ]);
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /** @param array<string, mixed> $params @return array<string, int> */
    private function one(string $sql, array $params): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch(Connection::FETCH_ASSOC) ?: [];

        return array_map(static fn (mixed $v): int => (int) $v, $row);
    }

    /** @param array<string, mixed> $params @return list<array<string, mixed>> */
    private function all(string $sql, array $params): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(Connection::FETCH_ASSOC) ?: [];
    }
}
