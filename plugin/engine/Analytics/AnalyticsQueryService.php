<?php

declare(strict_types=1);

namespace NCanvas\Engine\Analytics;

use NCanvas\Engine\Commerce\Repository\CategoryRepository;
use NCanvas\Engine\Commerce\Repository\ProductRepository;
use NCanvas\Engine\Commerce\Repository\VariantRepository;
use NCanvas\Engine\Repositories\WebPageRepositoryContract;
use NCanvas\Framework\Core\Database\Connection;

/**
 * What the analytics screens ask, answered from the daily rollups.
 *
 * A range is a list of days; every number is a sum over the rollup rows
 * of those days, so a year costs the same as a week. Today (and any day
 * still marked dirty) is rolled up on the way in, which keeps the numbers
 * current to the minute without a scan of the raw table. Only the
 * realtime view, funnels, navigation paths and the event log read raw
 * events, and each of those is bounded.
 *
 * A segment — device, country, channel, campaign, page — cannot be taken
 * from rollups, which are summed per dimension, not per combination. With
 * a segment the core questions are answered from the raw tables for the
 * range, capped at the retention window.
 */
final class AnalyticsQueryService
{
    /**
     * How recently a visit must have been seen to count as on the website
     * now. The runtime's heartbeat comes every minute while a page is in
     * front of someone; a page released before the heartbeat existed is
     * seen only when it sends, so it shows for this long after its pageview.
     */
    public const ACTIVE_MINUTES = 5;

    public function __construct(
        private readonly Connection $pdo,
        private readonly RollupService $rollups,
        private readonly GoalRepository $goals,
        private readonly ?WebPageRepositoryContract $pages = null,
        private readonly ?ProductRepository $products = null,
        private readonly ?VariantRepository $variants = null,
        private readonly ?CategoryRepository $categories = null,
    ) {
    }

    // ── Ranges ───────────────────────────────────────────────────

    /**
     * @param array<string, mixed> $query from, to (Y-m-d), environment, compare
     * @return array{from: string, to: string, days: list<string>, previous_from: string, previous_to: string, environment: string, segment: array<string, string>}
     */
    public function range(array $query): array
    {
        $today = new \DateTimeImmutable('today', new \DateTimeZone('UTC'));
        $to = self::day($query['to'] ?? null) ?? $today;
        $from = self::day($query['from'] ?? null) ?? $to->modify('-29 days');
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        if ($to > $today) {
            $to = $today;
        }
        $length = (int) $from->diff($to)->days + 1;
        if ($length > 400) {
            $from = $to->modify('-399 days');
            $length = 400;
        }
        $days = [];
        for ($cursor = $from; $cursor <= $to; $cursor = $cursor->modify('+1 day')) {
            $days[] = $cursor->format('Y-m-d');
        }
        $environment = is_string($query['environment'] ?? null) && in_array($query['environment'], ['production', 'staging', 'preview'], true) ? $query['environment'] : 'production';
        $segment = [];
        foreach (['device', 'country', 'channel', 'campaign', 'referrer', 'page', 'browser'] as $key) {
            if (is_string($query[$key] ?? null) && trim($query[$key]) !== '') {
                $segment[$key] = mb_substr(trim($query[$key]), 0, 191);
            }
        }

        return [
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'days' => $days,
            'previous_from' => $from->modify('-' . $length . ' days')->format('Y-m-d'),
            'previous_to' => $from->modify('-1 day')->format('Y-m-d'),
            'environment' => $environment,
            'segment' => $segment,
        ];
    }

    // ── Screens ──────────────────────────────────────────────────

    /** @param array{from: string, to: string, days: list<string>, previous_from: string, previous_to: string, environment: string, segment: array<string, string>} $range */
    public function overview(string $websiteId, array $range): array
    {
        $this->prepare($websiteId, $range);
        if ($range['segment'] !== []) {
            return $this->segmentedOverview($websiteId, $range);
        }
        $current = $this->siteTotals($websiteId, $range['environment'], $range['from'], $range['to']);
        $previous = $this->siteTotals($websiteId, $range['environment'], $range['previous_from'], $range['previous_to']);
        $goals = $this->goals->goals($websiteId);
        $goalRows = $this->dimension($websiteId, $range, 'goal', 'conversions', 20);
        $goalNames = [];
        foreach ($goals as $goal) {
            $goalNames[$goal['id']] = $goal['name'];
        }

        return [
            'range' => self::publicRange($range),
            'totals' => self::withRates($current),
            'previous' => self::withRates($previous),
            'series' => $this->series($websiteId, $range, 'site', '', ['pageviews', 'visitors', 'sessions', 'conversions', 'revenue', 'orders']),
            'top_pages' => $this->withPageTitles($websiteId, $this->dimension($websiteId, $range, 'page', 'pageviews', 8)),
            'top_referrers' => $this->dimension($websiteId, $range, 'referrer', 'sessions', 8),
            'channels' => $this->dimension($websiteId, $range, 'channel', 'sessions', 10),
            'devices' => $this->dimension($websiteId, $range, 'device', 'sessions', 3),
            'countries' => $this->dimension($websiteId, $range, 'country', 'sessions', 8),
            'goals' => array_map(static fn (array $row): array => $row + ['name' => $goalNames[$row['key']] ?? $row['key']], $goalRows),
            'has_commerce' => $current['orders'] > 0 || $this->dimension($websiteId, $range, 'commerce', 'events', 1) !== [],
        ];
    }

    /**
     * Who is on the website now: the visits whose page was in front of
     * someone within the last {@see ACTIVE_MINUTES} minutes. The runtime
     * keeps an open page's session alive with a heartbeat, so a visitor
     * reading one long page stays here for as long as they read — a count of
     * recent events would lose them after the first few minutes, because a
     * page that is only read sends nothing.
     */
    public function realtime(string $websiteId, string $environment = 'production'): array
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $sinceActive = $now->modify('-' . self::ACTIVE_MINUTES . ' minutes')->format('Y-m-d\TH:i:s');
        $since30 = $now->modify('-30 minutes')->format('Y-m-d\TH:i:s');
        $scope = ['website_id' => $websiteId, 'environment' => $environment];
        $open = 'FROM web_analytics_sessions WHERE website_id = :website_id AND environment = :environment AND last_seen_at >= :since AND pageviews > 0';

        $active = $this->one("SELECT COUNT(*) AS sessions, COUNT(DISTINCT visitor_id) AS visitors {$open}", $scope + ['since' => $sinceActive]);
        $perMinute = [];
        for ($i = 29; $i >= 0; $i--) {
            $perMinute[$now->modify('-' . $i . ' minutes')->format('Y-m-d\TH:i')] = 0;
        }
        foreach ($this->all("SELECT SUBSTR(received_at, 1, 16) AS minute, COUNT(*) AS pageviews FROM web_analytics_events WHERE website_id = :website_id AND environment = :environment AND type = 'pageview' AND received_at >= :since GROUP BY SUBSTR(received_at, 1, 16)", $scope + ['since' => $since30]) as $row) {
            if (isset($perMinute[(string) $row['minute']])) {
                $perMinute[(string) $row['minute']] = (int) $row['pageviews'];
            }
        }
        // The page each open visit is on is its latest one.
        $pages = $this->all("SELECT exit_path AS dim_key, COUNT(*) AS sessions {$open} AND exit_path IS NOT NULL GROUP BY exit_path ORDER BY sessions DESC LIMIT 10", $scope + ['since' => $sinceActive]);
        $referrers = $this->all("SELECT referrer_host AS dim_key, COUNT(*) AS sessions {$open} AND referrer_host IS NOT NULL GROUP BY referrer_host ORDER BY sessions DESC LIMIT 10", $scope + ['since' => $since30]);
        $recent = $this->all("SELECT received_at, type, name, path, device, country, product_id, value, revenue FROM web_analytics_events WHERE website_id = :website_id AND environment = :environment AND received_at >= :since ORDER BY received_at DESC, id DESC LIMIT 40", $scope + ['since' => $since30]);

        return [
            'active_sessions' => (int) $active['sessions'],
            'active_visitors' => (int) $active['visitors'],
            'per_minute' => array_map(static fn (string $minute, int $count): array => ['minute' => $minute, 'pageviews' => $count], array_keys($perMinute), array_values($perMinute)),
            'pages' => array_map(static fn (array $r): array => ['key' => (string) $r['dim_key'], 'sessions' => (int) $r['sessions']], $pages),
            'referrers' => array_map(static fn (array $r): array => ['key' => (string) $r['dim_key'], 'sessions' => (int) $r['sessions']], $referrers),
            'recent' => array_map(static fn (array $r): array => ['at' => (string) $r['received_at'], 'type' => (string) $r['type'], 'name' => (string) $r['name'], 'path' => (string) $r['path'], 'device' => $r['device'], 'country' => $r['country'], 'product_id' => $r['product_id'], 'value' => $r['value'] === null ? null : (int) $r['value'], 'revenue' => $r['revenue'] === null ? null : (int) $r['revenue']], $recent),
            'active_minutes' => self::ACTIVE_MINUTES,
            'as_of' => $now->format(\DateTimeInterface::ATOM),
        ];
    }

    public function traffic(string $websiteId, array $range): array
    {
        $this->prepare($websiteId, $range);
        $breakdown = fn (string $dimension, string $metric, int $limit = 25): array => $range['segment'] !== [] ? $this->segmentedSessionsBy($websiteId, $range, $dimension, $limit) : $this->dimension($websiteId, $range, $dimension, $metric, $limit);

        return [
            'range' => self::publicRange($range),
            'series' => $range['segment'] !== [] ? $this->segmentedSeries($websiteId, $range) : $this->series($websiteId, $range, 'site', '', ['sessions', 'visitors', 'pageviews']),
            'channels' => $breakdown('channel', 'sessions'),
            'referrers' => $breakdown('referrer', 'sessions', 50),
            'campaigns' => $breakdown('campaign', 'sessions', 50),
            'sources' => $range['segment'] !== [] ? [] : $this->dimension($websiteId, $range, 'source', 'sessions', 50),
            'countries' => $breakdown('country', 'sessions', 50),
            'languages' => $breakdown('language', 'sessions'),
            'devices' => $breakdown('device', 'sessions', 3),
            'browsers' => $breakdown('browser', 'sessions'),
            'os' => $breakdown('os', 'sessions'),
            'hours' => $range['segment'] !== [] ? [] : $this->hours($websiteId, $range),
        ];
    }

    public function content(string $websiteId, array $range): array
    {
        $this->prepare($websiteId, $range);
        if ($range['segment'] !== []) {
            return [
                'range' => self::publicRange($range),
                'pages' => $this->withPageTitles($websiteId, $this->segmentedPages($websiteId, $range)),
                'landing_pages' => $this->segmentedSessionsBy($websiteId, $range, 'landing', 50),
                'exit_pages' => $this->segmentedSessionsBy($websiteId, $range, 'exit', 50),
                'not_found' => [],
                'outbound' => [],
                'downloads' => [],
                'segmented' => true,
            ];
        }
        $pages = $this->dimension($websiteId, $range, 'page', 'pageviews', 100);
        $entrances = self::keyed($this->dimension($websiteId, $range, 'entrance', 'entrances', 1000));
        $exits = self::keyed($this->dimension($websiteId, $range, 'exit_count', 'exits', 1000));
        $goals = self::keyed($this->dimension($websiteId, $range, 'page_goal', 'conversions', 1000));
        $behaviour = self::keyed($this->dimension($websiteId, $range, 'page_behavior', 'events', 2000));
        foreach ($pages as &$page) {
            $page['entrances'] = (int) ($entrances[$page['key']]['entrances'] ?? 0);
            $page['exits'] = (int) ($exits[$page['key']]['exits'] ?? 0);
            $page['conversions'] = (int) ($goals[$page['key']]['conversions'] ?? 0);
            $page['rage_clicks'] = (int) ($behaviour[$page['key'] . '|rage_click']['events'] ?? 0);
            $page['dead_clicks'] = (int) ($behaviour[$page['key'] . '|dead_click']['events'] ?? 0);
            $page['exit_rate'] = $page['pageviews'] > 0 ? round($page['exits'] / $page['pageviews'], 4) : 0;
        }
        unset($page);

        return [
            'range' => self::publicRange($range),
            'pages' => $this->withPageTitles($websiteId, $pages),
            'landing_pages' => $this->withPageTitles($websiteId, array_map(static fn (array $r): array => $r + ['bounce_rate' => $r['sessions'] > 0 ? round($r['bounces'] / $r['sessions'], 4) : 0], $this->dimension($websiteId, $range, 'landing', 'sessions', 50))),
            'exit_pages' => $this->withPageTitles($websiteId, $this->dimension($websiteId, $range, 'exit', 'sessions', 50)),
            'not_found' => $this->dimension($websiteId, $range, 'notfound', 'events', 50),
            'outbound' => $this->dimension($websiteId, $range, 'outbound', 'events', 50),
            'downloads' => $this->dimension($websiteId, $range, 'download', 'events', 50),
            'segmented' => false,
        ];
    }

    public function behavior(string $websiteId, array $range): array
    {
        $this->prepare($websiteId, $range);
        $scroll = [];
        for ($bucket = 0; $bucket <= 100; $bucket += 10) {
            $scroll[$bucket] = 0;
        }
        foreach ($this->all("SELECT y_bucket, SUM(count) AS total FROM web_analytics_heatmap WHERE website_id = :website_id AND environment = :environment AND day >= :from AND day <= :to AND kind = 'scroll' GROUP BY y_bucket", ['website_id' => $websiteId, 'environment' => $range['environment'], 'from' => $range['from'], 'to' => $range['to']]) as $row) {
            $scroll[(int) $row['y_bucket']] = (int) $row['total'];
        }
        // Reached-depth: how many page views got at least this far.
        $reached = [];
        $running = 0;
        for ($bucket = 100; $bucket >= 0; $bucket -= 10) {
            $running += $scroll[$bucket];
            $reached[$bucket] = $running;
        }
        ksort($reached);

        $ctas = [];
        foreach ($this->dimension($websiteId, $range, 'cta', 'events', 100) as $row) {
            [$component, $node, $path] = array_pad(explode('|', (string) $row['key'], 3), 3, '');
            $ctas[] = ['component' => $component, 'node_id' => $node, 'path' => $path, 'events' => $row['events'], 'sessions' => $row['sessions']];
        }
        $forms = [];
        foreach ($this->dimension($websiteId, $range, 'form', 'events', 500) as $row) {
            [$formId, $name] = array_pad(explode('|', (string) $row['key'], 2), 2, '');
            $forms[$formId] ??= ['form_id' => $formId, 'form_start' => 0, 'form_progress' => 0, 'form_submit' => 0, 'form_error' => 0, 'sessions' => 0];
            $forms[$formId][$name] = ($forms[$formId][$name] ?? 0) + (int) $row['events'];
            if ($name === 'form_start') {
                $forms[$formId]['sessions'] = (int) $row['sessions'];
            }
        }
        $formRows = array_values($forms);
        foreach ($formRows as &$form) {
            $form['completion_rate'] = $form['form_start'] > 0 ? round($form['form_submit'] / $form['form_start'], 4) : 0;
        }
        unset($form);
        $frustration = [];
        foreach ($this->dimension($websiteId, $range, 'page_behavior', 'events', 500) as $row) {
            [$path, $name] = array_pad(explode('|', (string) $row['key'], 2), 2, '');
            if ($name === 'rage_click' || $name === 'dead_click') {
                $frustration[$path] ??= ['key' => $path, 'rage_clicks' => 0, 'dead_clicks' => 0, 'sessions' => 0];
                $frustration[$path][$name . 's'] += (int) $row['events'];
                $frustration[$path]['sessions'] += (int) $row['sessions'];
            }
        }
        usort($frustration, static fn (array $a, array $b): int => ($b['rage_clicks'] + $b['dead_clicks']) <=> ($a['rage_clicks'] + $a['dead_clicks']));

        return [
            'range' => self::publicRange($range),
            'totals' => self::keyed($this->dimension($websiteId, $range, 'behavior', 'events', 20)),
            'scroll_depth' => array_map(static fn (int $bucket, int $count): array => ['depth' => $bucket, 'reached' => $count], array_keys($reached), array_values($reached)),
            'ctas' => $ctas,
            'forms' => $this->withFormNames($formRows),
            'frustration' => $this->withPageTitles($websiteId, array_slice(array_values($frustration), 0, 30)),
            'paths' => $this->navigationPaths($websiteId, $range),
        ];
    }

    public function funnels(string $websiteId, array $range): array
    {
        $result = [];
        foreach ($this->goals->funnels($websiteId) as $funnel) {
            $result[] = $funnel + ['report' => $this->funnelReport($websiteId, $range, $funnel)];
        }

        return ['range' => self::publicRange($range), 'funnels' => $result];
    }

    /** @param array<string, mixed> $funnel */
    public function funnelReport(string $websiteId, array $range, array $funnel): array
    {
        $steps = $funnel['steps'];
        $counts = array_fill(0, count($steps), 0);
        $window = max(1, (int) $funnel['window_hours']) * 3600;
        $scope = ['website_id' => $websiteId, 'environment' => $range['environment'], 'from' => $range['from'], 'to' => $range['to']];
        $statement = $this->pdo->prepare("SELECT session_id, type, name, path, target, page_id, revenue, occurred_at FROM web_analytics_events WHERE website_id = :website_id AND environment = :environment AND day >= :from AND day <= :to AND type IN ('pageview', 'event', 'behavior', 'form', 'commerce') ORDER BY session_id ASC, occurred_at ASC, id ASC LIMIT 200000");
        $statement->execute($scope);
        $currentSession = null;
        $stage = 0;
        $stageAt = 0;
        // How far each session got; tallied into the step counts at the end.
        $reached = [];
        while (($row = $statement->fetch(Connection::FETCH_ASSOC)) !== false) {
            if ($row['session_id'] !== $currentSession) {
                if ($currentSession !== null) {
                    $reached[$currentSession] = $stage;
                }
                $currentSession = $row['session_id'];
                $stage = 0;
            }
            if ($stage >= count($steps)) {
                continue;
            }
            $at = strtotime((string) $row['occurred_at']) ?: 0;
            if ($stage > 0 && $at - $stageAt > $window) {
                continue;
            }
            if (GoalRepository::matches($steps[$stage]['type'], $steps[$stage]['match'], $row)) {
                $stage++;
                $stageAt = $stage === 1 ? $at : $stageAt;
            }
        }
        if ($currentSession !== null) {
            $reached[$currentSession] = $stage;
        }
        foreach ($reached as $reachedStage) {
            for ($i = 0; $i < $reachedStage; $i++) {
                $counts[$i]++;
            }
        }
        $report = [];
        foreach ($steps as $index => $step) {
            $previous = $index === 0 ? $counts[0] : $counts[$index - 1];
            $report[] = [
                'name' => $step['name'] !== '' ? $step['name'] : ($step['match']['path'] ?? $step['match']['name'] ?? $step['type']),
                'sessions' => $counts[$index],
                'rate_from_previous' => $previous > 0 ? round($counts[$index] / $previous, 4) : ($index === 0 ? 1 : 0),
                'rate_from_start' => $counts[0] > 0 ? round($counts[$index] / $counts[0], 4) : 0,
                'drop_off' => max(0, $previous - $counts[$index]),
            ];
        }

        return ['steps' => $report, 'entered' => $counts[0], 'completed' => $counts[count($counts) - 1] ?? 0];
    }

    public function conversions(string $websiteId, array $range): array
    {
        $this->prepare($websiteId, $range);
        $totals = $this->siteTotals($websiteId, $range['environment'], $range['from'], $range['to']);
        $previous = $this->siteTotals($websiteId, $range['environment'], $range['previous_from'], $range['previous_to']);
        $goalRows = self::keyed($this->dimension($websiteId, $range, 'goal', 'conversions', 100));
        $goals = [];
        foreach ($this->goals->goals($websiteId) as $goal) {
            $row = $goalRows[$goal['id']] ?? ['conversions' => 0, 'value' => 0, 'sessions' => 0, 'visitors' => 0];
            $goals[] = [
                'id' => $goal['id'],
                'name' => $goal['name'],
                'type' => $goal['type'],
                'active' => $goal['active'],
                'conversions' => (int) $row['conversions'],
                'value' => (int) $row['value'],
                'rate' => $totals['sessions'] > 0 ? round((int) $row['conversions'] / $totals['sessions'], 4) : 0,
                'series' => $this->series($websiteId, $range, 'goal', $goal['id'], ['conversions']),
            ];
        }

        return [
            'range' => self::publicRange($range),
            'totals' => self::withRates($totals),
            'previous' => self::withRates($previous),
            'series' => $this->series($websiteId, $range, 'site', '', ['conversions', 'sessions']),
            'goals' => $goals,
            'by_channel' => $this->dimension($websiteId, $range, 'channel', 'conversions', 20),
            'by_landing' => $this->withPageTitles($websiteId, $this->dimension($websiteId, $range, 'landing', 'conversions', 20)),
            'by_campaign' => $this->dimension($websiteId, $range, 'campaign', 'conversions', 20),
            'by_device' => $this->dimension($websiteId, $range, 'device', 'conversions', 3),
        ];
    }

    public function commerce(string $websiteId, array $range): array
    {
        $this->prepare($websiteId, $range);
        $totals = $this->siteTotals($websiteId, $range['environment'], $range['from'], $range['to']);
        $previous = $this->siteTotals($websiteId, $range['environment'], $range['previous_from'], $range['previous_to']);
        $funnel = self::keyed($this->dimension($websiteId, $range, 'commerce_sessions', 'sessions', 10));
        $stage = static fn (string $name): int => (int) ($funnel[$name]['sessions'] ?? 0);
        $events = self::keyed($this->dimension($websiteId, $range, 'commerce', 'events', 20));
        $addToCart = $stage('add_to_cart');
        $checkout = $stage('checkout_started');
        $purchase = $stage('purchase');
        $productRows = $this->dimension($websiteId, $range, 'product', 'revenue', 100);
        $variantRows = $this->dimension($websiteId, $range, 'variant', 'revenue', 100);
        $products = $this->withProductNames($productRows);
        $categories = $this->categoryPerformance($websiteId, $productRows);

        return [
            'range' => self::publicRange($range),
            'totals' => self::withCommerceRates($totals),
            'previous' => self::withCommerceRates($previous),
            'series' => $this->series($websiteId, $range, 'site', '', ['revenue', 'orders', 'sessions']),
            'funnel' => [
                ['step' => 'product_view', 'sessions' => $stage('product_view')],
                ['step' => 'add_to_cart', 'sessions' => $addToCart],
                ['step' => 'checkout_started', 'sessions' => $checkout],
                ['step' => 'purchase', 'sessions' => $purchase],
            ],
            'cart_abandonment' => $addToCart > 0 ? round(max(0, $addToCart - $purchase) / $addToCart, 4) : null,
            'checkout_abandonment' => $checkout > 0 ? round(max(0, $checkout - $purchase) / $checkout, 4) : null,
            'events' => array_values($events),
            'products' => $products,
            'variants' => $this->withVariantNames($variantRows),
            'categories' => $categories,
            'by_channel' => $this->dimension($websiteId, $range, 'channel', 'revenue', 20),
            'by_campaign' => $this->dimension($websiteId, $range, 'campaign', 'revenue', 20),
            'by_landing' => $this->withPageTitles($websiteId, $this->dimension($websiteId, $range, 'landing', 'revenue', 20)),
            'by_referrer' => $this->dimension($websiteId, $range, 'referrer', 'revenue', 20),
            'by_device' => $this->dimension($websiteId, $range, 'device', 'revenue', 3),
        ];
    }

    /** @param array<string, mixed> $filters type, name, path */
    public function events(string $websiteId, array $range, array $filters, int $limit, int $offset): array
    {
        $this->prepare($websiteId, $range);
        $where = ['website_id = :website_id', 'environment = :environment', 'day >= :from', 'day <= :to'];
        $params = ['website_id' => $websiteId, 'environment' => $range['environment'], 'from' => $range['from'], 'to' => $range['to']];
        foreach (['type', 'name', 'path'] as $key) {
            if (is_string($filters[$key] ?? null) && $filters[$key] !== '') {
                $where[] = "{$key} = :{$key}";
                $params[$key] = mb_substr($filters[$key], 0, 191);
            }
        }
        $sql = 'FROM web_analytics_events WHERE ' . implode(' AND ', $where);
        $count = $this->one('SELECT COUNT(*) AS total ' . $sql, $params);
        $rows = $this->all('SELECT id, occurred_at, type, name, path, page_id, device, country, browser, referrer_host, channel, node_id, component, target, value, revenue, product_id, variant_id, props_json ' . $sql . ' ORDER BY occurred_at DESC, id DESC LIMIT ' . max(1, min(200, $limit)) . ' OFFSET ' . max(0, $offset), $params);

        return [
            'range' => self::publicRange($range),
            'custom' => $this->dimension($websiteId, $range, 'event', 'events', 100),
            'total' => (int) $count['total'],
            'items' => array_map(static function (array $r): array {
                $props = json_decode((string) ($r['props_json'] ?? ''), true);
                unset($r['props_json']);
                $r['props'] = is_array($props) ? $props : [];
                foreach (['value', 'revenue'] as $numeric) {
                    $r[$numeric] = $r[$numeric] === null ? null : (int) $r[$numeric];
                }

                return $r;
            }, $rows),
        ];
    }

    /**
     * Click positions on one page, per element, for the heatmap overlay.
     *
     * @return array{path: string, device: string|null, clicks: list<array{node_id: string, component: string|null, kind: string, x: int, y: int, count: int}>, nodes: list<array{node_id: string, component: string|null, count: int, rage: int, dead: int}>, scroll: list<array{depth: int, reached: int}>, pageviews: int}
     */
    public function heatmap(string $websiteId, array $range, string $path, ?string $device): array
    {
        $this->prepare($websiteId, $range);
        $path = AnalyticsIngestService::path($path);
        $params = ['website_id' => $websiteId, 'environment' => $range['environment'], 'from' => $range['from'], 'to' => $range['to'], 'path' => $path];
        $deviceClause = '';
        if ($device !== null && in_array($device, ['desktop', 'tablet', 'mobile'], true)) {
            $deviceClause = ' AND device = :device';
            $params['device'] = $device;
        }
        $clicks = [];
        $nodes = [];
        foreach ($this->all("SELECT node_id, component, kind, x_bucket, y_bucket, SUM(count) AS total FROM web_analytics_heatmap WHERE website_id = :website_id AND environment = :environment AND day >= :from AND day <= :to AND path = :path AND kind IN ('click', 'rage_click', 'dead_click'){$deviceClause} GROUP BY node_id, component, kind, x_bucket, y_bucket", $params) as $row) {
            $clicks[] = ['node_id' => (string) $row['node_id'], 'component' => $row['component'], 'kind' => (string) $row['kind'], 'x' => (int) $row['x_bucket'], 'y' => (int) $row['y_bucket'], 'count' => (int) $row['total']];
            $node = (string) $row['node_id'];
            $nodes[$node] ??= ['node_id' => $node, 'component' => $row['component'], 'count' => 0, 'rage' => 0, 'dead' => 0];
            $nodes[$node]['count'] += (int) $row['total'];
            if ($row['kind'] === 'rage_click') {
                $nodes[$node]['rage'] += (int) $row['total'];
            } elseif ($row['kind'] === 'dead_click') {
                $nodes[$node]['dead'] += (int) $row['total'];
            }
        }
        usort($nodes, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);
        $scroll = [];
        for ($bucket = 0; $bucket <= 100; $bucket += 10) {
            $scroll[$bucket] = 0;
        }
        foreach ($this->all("SELECT y_bucket, SUM(count) AS total FROM web_analytics_heatmap WHERE website_id = :website_id AND environment = :environment AND day >= :from AND day <= :to AND path = :path AND kind = 'scroll'{$deviceClause} GROUP BY y_bucket", $params) as $row) {
            $scroll[(int) $row['y_bucket']] = (int) $row['total'];
        }
        $reached = [];
        $running = 0;
        for ($bucket = 100; $bucket >= 0; $bucket -= 10) {
            $running += $scroll[$bucket];
            $reached[$bucket] = $running;
        }
        ksort($reached);
        $pageviews = $this->one("SELECT SUM(pageviews) AS total FROM web_analytics_daily WHERE website_id = :website_id AND environment = :environment AND day >= :from AND day <= :to AND dimension = 'page' AND dimension_key = :path", ['website_id' => $websiteId, 'environment' => $range['environment'], 'from' => $range['from'], 'to' => $range['to'], 'path' => $path]);

        return [
            'path' => $path,
            'device' => $device,
            'clicks' => $clicks,
            'nodes' => array_values($nodes),
            'scroll' => array_map(static fn (int $bucket, int $count): array => ['depth' => $bucket, 'reached' => $count], array_keys($reached), array_values($reached)),
            'pageviews' => (int) $pageviews['total'],
        ];
    }

    // ── Rollup reads ─────────────────────────────────────────────

    /** Roll today and any dirty day in the range before reading, so the numbers are current. */
    private function prepare(string $websiteId, array $range): void
    {
        $today = (new \DateTimeImmutable('today', new \DateTimeZone('UTC')))->format('Y-m-d');
        $statement = $this->pdo->prepare('SELECT day FROM web_analytics_daily_state WHERE website_id = :website_id AND environment = :environment AND dirty = 1 AND day >= :from AND day <= :to ORDER BY day ASC LIMIT 40');
        $statement->execute(['website_id' => $websiteId, 'environment' => $range['environment'], 'from' => min($range['previous_from'], $range['from']), 'to' => max($range['to'], $today)]);
        foreach ($statement->fetchAll(Connection::FETCH_COLUMN) ?: [] as $day) {
            $this->rollups->roll($websiteId, $range['environment'], (string) $day);
        }
    }

    /** @return array{pageviews: int, visitors: int, sessions: int, bounces: int, engaged: int, duration_seconds: int, conversions: int, orders: int, revenue: int, events: int} */
    private function siteTotals(string $websiteId, string $environment, string $from, string $to): array
    {
        $row = $this->one("SELECT SUM(pageviews) AS pageviews, SUM(visitors) AS visitors, SUM(sessions) AS sessions, SUM(bounces) AS bounces, SUM(engaged) AS engaged, SUM(duration_seconds) AS duration_seconds, SUM(conversions) AS conversions, SUM(orders) AS orders, SUM(revenue) AS revenue, SUM(events) AS events FROM web_analytics_daily WHERE website_id = :website_id AND environment = :environment AND day >= :from AND day <= :to AND dimension = 'site'", ['website_id' => $websiteId, 'environment' => $environment, 'from' => $from, 'to' => $to]);

        return array_map(static fn (mixed $v): int => (int) $v, $row + ['pageviews' => 0, 'visitors' => 0, 'sessions' => 0, 'bounces' => 0, 'engaged' => 0, 'duration_seconds' => 0, 'conversions' => 0, 'orders' => 0, 'revenue' => 0, 'events' => 0]);
    }

    /**
     * One dimension summed over the range, sorted by a metric.
     *
     * @return list<array<string, mixed>>
     */
    private function dimension(string $websiteId, array $range, string $dimension, string $orderBy, int $limit): array
    {
        if (!preg_match('/^[a-z_]+$/', $orderBy)) {
            $orderBy = 'sessions';
        }
        $rows = $this->all(
            "SELECT dimension_key AS dim_key, SUM(pageviews) AS pageviews, SUM(visitors) AS visitors, SUM(sessions) AS sessions, SUM(entrances) AS entrances, SUM(exits) AS exits, SUM(bounces) AS bounces, SUM(engaged) AS engaged, SUM(events) AS events, SUM(duration_seconds) AS duration_seconds, SUM(conversions) AS conversions, SUM(orders) AS orders, SUM(revenue) AS revenue, SUM(value) AS value"
            . ' FROM web_analytics_daily WHERE website_id = :website_id AND environment = :environment AND day >= :from AND day <= :to AND dimension = :dimension'
            . " GROUP BY dimension_key ORDER BY {$orderBy} DESC LIMIT " . max(1, min(5000, $limit)),
            ['website_id' => $websiteId, 'environment' => $range['environment'], 'from' => $range['from'], 'to' => $range['to'], 'dimension' => $dimension],
        );

        return array_map(static function (array $row): array {
            $out = ['key' => (string) $row['dim_key']];
            foreach ($row as $column => $value) {
                if ($column !== 'dim_key') {
                    $out[$column] = (int) $value;
                }
            }

            return $out;
        }, $rows);
    }

    /**
     * A metric per day for one dimension key.
     *
     * @param list<string> $metrics
     * @return list<array<string, mixed>>
     */
    private function series(string $websiteId, array $range, string $dimension, string $key, array $metrics): array
    {
        $columns = implode(', ', array_map(static fn (string $m): string => "SUM({$m}) AS {$m}", array_filter($metrics, static fn (string $m): bool => preg_match('/^[a-z_]+$/', $m) === 1)));
        $rows = $this->all("SELECT day, {$columns} FROM web_analytics_daily WHERE website_id = :website_id AND environment = :environment AND day >= :from AND day <= :to AND dimension = :dimension AND dimension_key = :key GROUP BY day", ['website_id' => $websiteId, 'environment' => $range['environment'], 'from' => $range['from'], 'to' => $range['to'], 'dimension' => $dimension, 'key' => $key]);
        $byDay = [];
        foreach ($rows as $row) {
            $byDay[(string) $row['day']] = $row;
        }
        $series = [];
        foreach ($range['days'] as $day) {
            $point = ['day' => $day];
            foreach ($metrics as $metric) {
                $point[$metric] = (int) ($byDay[$day][$metric] ?? 0);
            }
            $series[] = $point;
        }

        return $series;
    }

    /** @return list<array{hour: int, pageviews: int, sessions: int}> */
    private function hours(string $websiteId, array $range): array
    {
        $rows = self::keyed($this->dimension($websiteId, $range, 'hour', 'pageviews', 24));
        $hours = [];
        for ($h = 0; $h < 24; $h++) {
            $key = str_pad((string) $h, 2, '0', STR_PAD_LEFT);
            $hours[] = ['hour' => $h, 'pageviews' => (int) ($rows[$key]['pageviews'] ?? 0), 'sessions' => (int) ($rows[$key]['sessions'] ?? 0)];
        }

        return $hours;
    }

    // ── Segmented reads (raw tables) ─────────────────────────────

    /** @return array{0: string, 1: array<string, mixed>} a WHERE fragment on the sessions table and its parameters */
    private function sessionSegment(string $websiteId, array $range, string $alias = 's'): array
    {
        $where = ["{$alias}.website_id = :website_id", "{$alias}.environment = :environment", "{$alias}.day >= :from", "{$alias}.day <= :to"];
        $params = ['website_id' => $websiteId, 'environment' => $range['environment'], 'from' => $range['from'], 'to' => $range['to']];
        $columns = ['device' => 'device', 'country' => 'country', 'channel' => 'channel', 'campaign' => 'utm_campaign', 'referrer' => 'referrer_host', 'browser' => 'browser', 'page' => 'landing_path'];
        foreach ($range['segment'] as $key => $value) {
            if (isset($columns[$key])) {
                $where[] = "{$alias}.{$columns[$key]} = :seg_{$key}";
                $params['seg_' . $key] = $value;
            }
        }

        return [implode(' AND ', $where), $params];
    }

    private function segmentedOverview(string $websiteId, array $range): array
    {
        [$where, $params] = $this->sessionSegment($websiteId, $range);
        $totals = $this->one("SELECT COUNT(*) AS sessions, COUNT(DISTINCT s.visitor_id) AS visitors, SUM(s.pageviews) AS pageviews, SUM(CASE WHEN s.pageviews <= 1 AND s.engaged = 0 THEN 1 ELSE 0 END) AS bounces, SUM(CASE WHEN s.engaged = 1 THEN 1 ELSE 0 END) AS engaged, SUM(s.duration_seconds) AS duration_seconds, SUM(CASE WHEN s.converted = 1 THEN 1 ELSE 0 END) AS conversions, SUM(s.orders) AS orders, SUM(s.revenue) AS revenue, SUM(s.events) AS events FROM web_analytics_sessions s WHERE {$where}", $params);
        $totals = array_map(static fn (mixed $v): int => (int) $v, $totals);

        return [
            'range' => self::publicRange($range),
            'totals' => self::withRates($totals),
            'previous' => null,
            'series' => $this->segmentedSeries($websiteId, $range),
            'top_pages' => $this->withPageTitles($websiteId, $this->segmentedPages($websiteId, $range, 8)),
            'top_referrers' => $this->segmentedSessionsBy($websiteId, $range, 'referrer', 8),
            'channels' => $this->segmentedSessionsBy($websiteId, $range, 'channel', 10),
            'devices' => $this->segmentedSessionsBy($websiteId, $range, 'device', 3),
            'countries' => $this->segmentedSessionsBy($websiteId, $range, 'country', 8),
            'goals' => [],
            'has_commerce' => $totals['orders'] > 0,
            'segmented' => true,
        ];
    }

    private function segmentedSeries(string $websiteId, array $range): array
    {
        [$where, $params] = $this->sessionSegment($websiteId, $range);
        $rows = $this->all("SELECT s.day, COUNT(*) AS sessions, COUNT(DISTINCT s.visitor_id) AS visitors, SUM(s.pageviews) AS pageviews, SUM(CASE WHEN s.converted = 1 THEN 1 ELSE 0 END) AS conversions, SUM(s.orders) AS orders, SUM(s.revenue) AS revenue FROM web_analytics_sessions s WHERE {$where} GROUP BY s.day", $params);
        $byDay = [];
        foreach ($rows as $row) {
            $byDay[(string) $row['day']] = $row;
        }
        $series = [];
        foreach ($range['days'] as $day) {
            $series[] = ['day' => $day, 'sessions' => (int) ($byDay[$day]['sessions'] ?? 0), 'visitors' => (int) ($byDay[$day]['visitors'] ?? 0), 'pageviews' => (int) ($byDay[$day]['pageviews'] ?? 0), 'conversions' => (int) ($byDay[$day]['conversions'] ?? 0), 'orders' => (int) ($byDay[$day]['orders'] ?? 0), 'revenue' => (int) ($byDay[$day]['revenue'] ?? 0)];
        }

        return $series;
    }

    private function segmentedSessionsBy(string $websiteId, array $range, string $dimension, int $limit): array
    {
        $columns = ['channel' => 'channel', 'referrer' => 'referrer_host', 'campaign' => 'utm_campaign', 'country' => 'country', 'language' => 'language', 'device' => 'device', 'browser' => 'browser', 'os' => 'os', 'landing' => 'landing_path', 'exit' => 'exit_path'];
        $column = $columns[$dimension] ?? null;
        if ($column === null) {
            return [];
        }
        [$where, $params] = $this->sessionSegment($websiteId, $range);
        $rows = $this->all("SELECT s.{$column} AS dim_key, COUNT(*) AS sessions, COUNT(DISTINCT s.visitor_id) AS visitors, SUM(s.pageviews) AS pageviews, SUM(CASE WHEN s.pageviews <= 1 AND s.engaged = 0 THEN 1 ELSE 0 END) AS bounces, SUM(CASE WHEN s.converted = 1 THEN 1 ELSE 0 END) AS conversions, SUM(s.orders) AS orders, SUM(s.revenue) AS revenue FROM web_analytics_sessions s WHERE {$where} AND s.{$column} IS NOT NULL GROUP BY s.{$column} ORDER BY sessions DESC LIMIT " . max(1, min(500, $limit)), $params);

        return array_map(static fn (array $r): array => ['key' => (string) $r['dim_key'], 'sessions' => (int) $r['sessions'], 'visitors' => (int) $r['visitors'], 'pageviews' => (int) $r['pageviews'], 'bounces' => (int) $r['bounces'], 'conversions' => (int) $r['conversions'], 'orders' => (int) $r['orders'], 'revenue' => (int) $r['revenue']], $rows);
    }

    private function segmentedPages(string $websiteId, array $range, int $limit = 100): array
    {
        [$where, $params] = $this->sessionSegment($websiteId, $range);
        $rows = $this->all("SELECT e.path AS dim_key, COUNT(*) AS pageviews, COUNT(DISTINCT e.visitor_id) AS visitors, COUNT(DISTINCT e.session_id) AS sessions FROM web_analytics_events e JOIN web_analytics_sessions s ON s.id = e.session_id WHERE {$where} AND e.type = 'pageview' GROUP BY e.path ORDER BY pageviews DESC LIMIT " . max(1, min(500, $limit)), $params);

        return array_map(static fn (array $r): array => ['key' => (string) $r['dim_key'], 'pageviews' => (int) $r['pageviews'], 'visitors' => (int) $r['visitors'], 'sessions' => (int) $r['sessions']], $rows);
    }

    /**
     * The most walked page-to-page transitions in the range, from the raw
     * pageviews of the most recent sessions.
     *
     * @return list<array{from: string, to: string, sessions: int}>
     */
    private function navigationPaths(string $websiteId, array $range): array
    {
        $statement = $this->pdo->prepare("SELECT session_id, path FROM web_analytics_events WHERE website_id = :website_id AND environment = :environment AND day >= :from AND day <= :to AND type = 'pageview' ORDER BY session_id ASC, occurred_at ASC, id ASC LIMIT 100000");
        $statement->execute(['website_id' => $websiteId, 'environment' => $range['environment'], 'from' => $range['from'], 'to' => $range['to']]);
        $transitions = [];
        $current = null;
        $last = null;
        $seen = [];
        while (($row = $statement->fetch(Connection::FETCH_ASSOC)) !== false) {
            if ($row['session_id'] !== $current) {
                $current = $row['session_id'];
                $last = null;
                $seen = [];
            }
            $path = (string) $row['path'];
            if ($last !== null && $last !== $path) {
                $key = $last . "\n" . $path;
                if (!isset($seen[$key])) {
                    $seen[$key] = true;
                    $transitions[$key] = ($transitions[$key] ?? 0) + 1;
                }
            }
            $last = $path;
        }
        arsort($transitions);
        $paths = [];
        foreach (array_slice($transitions, 0, 40, true) as $key => $count) {
            [$from, $to] = explode("\n", (string) $key, 2);
            $paths[] = ['from' => $from, 'to' => $to, 'sessions' => $count];
        }

        return $paths;
    }

    // ── Decoration ───────────────────────────────────────────────

    /** @param list<array<string, mixed>> $rows keyed by path */
    private function withPageTitles(string $websiteId, array $rows): array
    {
        if ($this->pages === null || $rows === []) {
            return $rows;
        }
        $titles = [];
        foreach ($this->pages->findByWebsite($websiteId) as $page) {
            $titles[rtrim($page->path ?? '/' . $page->slug, '/') ?: '/'] = ['id' => $page->id, 'title' => $page->title];
        }
        foreach ($rows as &$row) {
            $key = rtrim((string) $row['key'], '/') ?: '/';
            $localeless = preg_replace('~^/[a-z]{2}(?:-[A-Za-z]{2})?(/|$)~', '/', $key) ?? $key;
            $match = $titles[$key] ?? $titles[$localeless] ?? null;
            $row['title'] = $match['title'] ?? null;
            $row['page_id'] = $match['id'] ?? null;
        }
        unset($row);

        return $rows;
    }

    private function withFormNames(array $rows): array
    {
        if ($rows === []) {
            return $rows;
        }
        $ids = array_values(array_filter(array_map(static fn (array $r): string => (string) $r['form_id'], $rows)));
        $names = [];
        if ($ids !== []) {
            $marks = implode(', ', array_fill(0, count($ids), '?'));
            $statement = $this->pdo->prepare("SELECT id, name FROM web_forms WHERE id IN ({$marks})");
            $statement->execute($ids);
            foreach ($statement->fetchAll(Connection::FETCH_ASSOC) ?: [] as $row) {
                $names[(string) $row['id']] = (string) $row['name'];
            }
        }
        foreach ($rows as &$row) {
            $row['name'] = $names[$row['form_id']] ?? $row['form_id'];
        }
        unset($row);

        return $rows;
    }

    private function withProductNames(array $rows): array
    {
        if ($this->products === null || $rows === []) {
            return $rows;
        }
        $products = $this->products->findMany(array_map(static fn (array $r): string => (string) $r['key'], $rows));
        foreach ($rows as &$row) {
            $product = $products[$row['key']] ?? null;
            $row['title'] = $product?->title;
            $row['slug'] = $product?->slug;
            $row['category_id'] = $product?->categoryId;
            $row['views'] = (int) $row['pageviews'];
            $row['adds'] = (int) $row['value'];
            $row['units'] = (int) $row['events'];
            $row['view_to_purchase'] = $row['pageviews'] > 0 ? round($row['orders'] / $row['pageviews'], 4) : 0;
        }
        unset($row);

        return $rows;
    }

    private function withVariantNames(array $rows): array
    {
        if ($this->variants === null || $rows === []) {
            return $rows;
        }
        $variants = $this->variants->findMany(array_map(static fn (array $r): string => (string) $r['key'], $rows));
        $products = $this->products?->findMany(array_values(array_unique(array_map(static fn ($v): string => $v->productId, $variants)))) ?? [];
        foreach ($rows as &$row) {
            $variant = $variants[$row['key']] ?? null;
            $row['title'] = $variant !== null ? trim(($products[$variant->productId]->title ?? '') . ' ' . $variant->displayTitle()) : null;
            $row['sku'] = $variant?->sku;
            $row['views'] = (int) $row['pageviews'];
            $row['adds'] = (int) $row['value'];
            $row['units'] = (int) $row['events'];
        }
        unset($row);

        return $rows;
    }

    /** @param list<array<string, mixed>> $productRows */
    private function categoryPerformance(string $websiteId, array $productRows): array
    {
        if ($this->products === null || $this->categories === null || $productRows === []) {
            return [];
        }
        $products = $this->products->findMany(array_map(static fn (array $r): string => (string) $r['key'], $productRows));
        $byCategory = [];
        foreach ($productRows as $row) {
            $product = $products[$row['key']] ?? null;
            if ($product === null) {
                continue;
            }
            $ids = array_unique(array_merge($product->categoryId !== null ? [$product->categoryId] : [], $this->products->categoryIds($product->id)));
            foreach ($ids as $categoryId) {
                $byCategory[$categoryId] ??= ['key' => $categoryId, 'views' => 0, 'adds' => 0, 'orders' => 0, 'revenue' => 0];
                $byCategory[$categoryId]['views'] += (int) $row['pageviews'];
                $byCategory[$categoryId]['adds'] += (int) $row['value'];
                $byCategory[$categoryId]['orders'] += (int) $row['orders'];
                $byCategory[$categoryId]['revenue'] += (int) $row['revenue'];
            }
        }
        $categories = $this->categories->findMany(array_keys($byCategory));
        $rows = [];
        foreach ($byCategory as $id => $row) {
            $rows[] = $row + ['name' => $categories[$id]->name ?? $id];
        }
        usort($rows, static fn (array $a, array $b): int => $b['revenue'] <=> $a['revenue']);

        return $rows;
    }

    // ── Helpers ──────────────────────────────────────────────────

    /** @param array<string, int> $t */
    private static function withRates(array $t): array
    {
        return $t + [
            'bounce_rate' => $t['sessions'] > 0 ? round($t['bounces'] / $t['sessions'], 4) : 0,
            'engagement_rate' => $t['sessions'] > 0 ? round($t['engaged'] / $t['sessions'], 4) : 0,
            'avg_duration' => $t['sessions'] > 0 ? (int) round($t['duration_seconds'] / $t['sessions']) : 0,
            'pages_per_session' => $t['sessions'] > 0 ? round($t['pageviews'] / $t['sessions'], 2) : 0,
            'conversion_rate' => $t['sessions'] > 0 ? round($t['conversions'] / $t['sessions'], 4) : 0,
        ];
    }

    /** @param array<string, int> $t */
    private static function withCommerceRates(array $t): array
    {
        return self::withRates($t) + [
            'order_rate' => $t['sessions'] > 0 ? round($t['orders'] / $t['sessions'], 4) : 0,
            'average_order_value' => $t['orders'] > 0 ? (int) round($t['revenue'] / $t['orders']) : 0,
            'revenue_per_visitor' => $t['visitors'] > 0 ? (int) round($t['revenue'] / $t['visitors']) : 0,
            'revenue_per_session' => $t['sessions'] > 0 ? (int) round($t['revenue'] / $t['sessions']) : 0,
        ];
    }

    /** @param list<array<string, mixed>> $rows @return array<string, array<string, mixed>> */
    private static function keyed(array $rows): array
    {
        $keyed = [];
        foreach ($rows as $row) {
            $keyed[(string) $row['key']] = $row;
        }

        return $keyed;
    }

    private static function publicRange(array $range): array
    {
        return ['from' => $range['from'], 'to' => $range['to'], 'previous_from' => $range['previous_from'], 'previous_to' => $range['previous_to'], 'environment' => $range['environment'], 'segment' => $range['segment'], 'days' => count($range['days'])];
    }

    private static function day(mixed $value): ?\DateTimeImmutable
    {
        if (!is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('UTC'));

        return $date instanceof \DateTimeImmutable ? $date : null;
    }

    /** @param array<string, mixed> $params @return array<string, mixed> */
    private function one(string $sql, array $params): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetch(Connection::FETCH_ASSOC) ?: [];
    }

    /** @param array<string, mixed> $params @return list<array<string, mixed>> */
    private function all(string $sql, array $params): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(Connection::FETCH_ASSOC) ?: [];
    }
}
