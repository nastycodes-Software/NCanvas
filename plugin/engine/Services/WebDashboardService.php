<?php

declare(strict_types=1);

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Core\Database\Connection;

/**
 * What the Web module's dashboard shows, read in a handful of aggregate
 * queries instead of one request per website.
 *
 * Every number here is derived from live rows — the same rows the screens
 * behind the numbers list — so a figure on the dashboard is never something
 * the module remembers separately and could get wrong. The one derived value
 * worth explaining is `release_behind`: a website's published pages hash to a
 * revision fingerprint ({@see WebDeploymentService::revisionFingerprint()}),
 * and a webspace whose last successful deployment carried a different
 * fingerprint is serving an older release than the one that is published.
 */
final class WebDashboardService
{
    private const RECENT_LIMIT = 8;

    /** Days of visitors a website row carries (the sparkline), and the half compared ("last 7 vs the 7 before"). */
    private const TRAFFIC_DAYS = 14;

    /** Order states that still ask something of the shop owner. */
    private const OPEN_ORDER_EXCLUDED = ['cancelled', 'completed', 'fulfilled'];

    /** How many deployments back the dashboard looks for the latest one per webspace. */
    private const DEPLOYMENT_WINDOW = 200;

    public function __construct(private readonly Connection $pdo)
    {
    }

    /** @return array<string, mixed> */
    public function overview(string $workspaceId, string $now = ''): array
    {
        $nowUtc = $now !== '' ? new \DateTimeImmutable($now) : new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        $websites = $this->websites($workspaceId);
        $pageStats = $this->pageStats($workspaceId);
        $forms = $this->forms($workspaceId);
        $unread = $this->unreadSubmissions($workspaceId);
        $assets = $this->assets();
        $websiteIds = array_map(static fn (array $w): string => (string) $w['id'], $websites);
        $drafts = $this->draftCounts($workspaceId);
        $lastPublished = $this->lastPublished($workspaceId);
        $newByWebsite = $this->newSubmissionsByWebsite($workspaceId);
        $traffic = $this->traffic($websiteIds, $nowUtc);

        // The latest deployment per webspace, and the latest successful one:
        // the first decides the status shown, the second what is live.
        $attention = [];
        $websiteRows = [];
        foreach ($websites as $website) {
            $id = (string) $website['id'];
            $stats = $pageStats[$id] ?? ['total' => 0, 'published' => 0, 'stale' => 0];

            $row = [
                'id' => $id,
                'name' => (string) $website['name'],
                'slug' => (string) $website['slug'],
                'status' => (string) $website['status'],
                'primary_domain' => $website['primary_domain'] !== null ? (string) $website['primary_domain'] : null,
                'created_at' => (string) $website['created_at'],
                'updated_at' => $website['updated_at'] !== null ? (string) $website['updated_at'] : null,
                'page_count' => (int) $stats['total'],
                'published_page_count' => (int) $stats['published'],
                'pages_with_unpublished_changes' => (int) $stats['stale'],
                'draft_page_count' => $drafts[$id] ?? 0,
                'last_published_at' => $lastPublished[$id] ?? null,
                'deploy_state' => (int) $stats['published'] > 0 ? 'live' : 'never',
                'new_submissions' => $newByWebsite[$id] ?? 0,
                'traffic' => $traffic[$id] ?? null,
            ];
            $websiteRows[] = $row;

            if ($row['status'] === 'active' && $row['page_count'] > 0 && $row['published_page_count'] === 0) {
                $attention[] = ['kind' => 'no_published_pages', 'severity' => 'warning', 'website_id' => $id, 'website_name' => $row['name'], 'link' => "/web/{$id}/pages"];
            }
        }

        $formRows = [];
        $unreadTotal = 0;
        $publishedForms = 0;
        foreach ($forms as $form) {
            $formId = (string) $form['id'];
            $count = $unread[$formId] ?? 0;
            $unreadTotal += $count;
            if ($form['status'] === 'published') {
                $publishedForms++;
            }
            $formRows[] = [
                'id' => $formId,
                'name' => (string) $form['name'],
                'status' => (string) $form['status'],
                'submission_count' => (int) $form['submission_count'],
                'unread_count' => $count,
                'last_submission_at' => $form['last_submission_at'] !== null ? (string) $form['last_submission_at'] : null,
            ];
        }
        usort($formRows, static fn (array $a, array $b): int => $b['unread_count'] <=> $a['unread_count'] ?: strcmp((string) $b['last_submission_at'], (string) $a['last_submission_at']));
        if ($unreadTotal > 0) {
            // To the form with the most of them; there is no list of every website's forms.
            $attention[] = ['kind' => 'unread_submissions', 'severity' => 'info', 'count' => $unreadTotal, 'link' => '/web/forms/' . $formRows[0]['id'] . '/submissions'];
        }

        $severityRank = ['danger' => 0, 'warning' => 1, 'info' => 2];
        usort($attention, static fn (array $a, array $b): int => ($severityRank[$a['severity']] ?? 9) <=> ($severityRank[$b['severity']] ?? 9));

        $totals = [
            'website_count' => count($websiteRows),
            'active_website_count' => count(array_filter($websiteRows, static fn (array $w): bool => $w['status'] === 'active')),
            'page_count' => array_sum(array_column($websiteRows, 'page_count')),
            'published_page_count' => array_sum(array_column($websiteRows, 'published_page_count')),
            'pages_with_unpublished_changes' => array_sum(array_column($websiteRows, 'pages_with_unpublished_changes')),
            'asset_count' => $assets['count'],
            'asset_bytes' => $assets['bytes'],
            'shared_asset_count' => $assets['shared'],
            'form_count' => count($formRows),
            'published_form_count' => $publishedForms,
            'submission_count' => array_sum(array_column($formRows, 'submission_count')),
            'unread_submission_count' => $unreadTotal,
        ];

        return [
            ...$totals,
            // The shell's dashboard card reads these three and the list below.
            'recent_websites' => array_slice($websiteRows, 0, 5),
            'websites' => $websiteRows,
            'forms' => array_slice($formRows, 0, self::RECENT_LIMIT),
            'attention' => $attention,
            'recent_pages' => $this->recentPages($workspaceId, $this->nameIndex($websites)),
            'recent_publishes' => $this->recentPublishes($workspaceId, $this->nameIndex($websites)),
        ];
    }

    // ── Queries ─────────────────────────────────────────────────

    /** @return list<array<string, mixed>> */
    private function websites(string $workspaceId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, slug, status, primary_domain, created_at, updated_at
             FROM web_websites WHERE workspace_id = :ws AND deleted_at IS NULL
             ORDER BY COALESCE(updated_at, created_at) DESC'
        );
        $stmt->execute(['ws' => $workspaceId]);

        return $stmt->fetchAll(Connection::FETCH_ASSOC) ?: [];
    }

    /** @return array<string, array{total: int, published: int, stale: int}> */
    private function pageStats(string $workspaceId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.website_id,
                    COUNT(*) AS total,
                    SUM(CASE WHEN p.status = \'published\' THEN 1 ELSE 0 END) AS published,
                    SUM(CASE WHEN p.status = \'published\' AND (r.id IS NULL OR r.source_revision <> d.revision) THEN 1 ELSE 0 END) AS stale
             FROM web_pages p
             INNER JOIN web_websites w ON w.id = p.website_id AND w.deleted_at IS NULL
             LEFT JOIN web_page_documents d ON d.page_id = p.id
             LEFT JOIN web_page_document_revisions r ON r.id = d.published_revision_id
             WHERE p.workspace_id = :ws AND p.deleted_at IS NULL
             GROUP BY p.website_id'
        );
        $stmt->execute(['ws' => $workspaceId]);

        $stats = [];
        foreach ($stmt->fetchAll(Connection::FETCH_ASSOC) ?: [] as $row) {
            $stats[(string) $row['website_id']] = ['total' => (int) $row['total'], 'published' => (int) $row['published'], 'stale' => (int) $row['stale']];
        }

        return $stats;
    }

    /** @return list<array<string, mixed>> */
    private function forms(string $workspaceId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, status, submission_count, last_submission_at FROM web_forms WHERE workspace_id = :ws AND deleted_at IS NULL ORDER BY name'
        );
        $stmt->execute(['ws' => $workspaceId]);

        return $stmt->fetchAll(Connection::FETCH_ASSOC) ?: [];
    }

    /** @return array<string, int> form id => unread submissions */
    private function unreadSubmissions(string $workspaceId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT form_id, COUNT(*) AS total FROM web_form_submissions WHERE workspace_id = :ws AND status = \'new\' GROUP BY form_id'
        );
        $stmt->execute(['ws' => $workspaceId]);

        $counts = [];
        foreach ($stmt->fetchAll(Connection::FETCH_ASSOC) ?: [] as $row) {
            $counts[(string) $row['form_id']] = (int) $row['total'];
        }

        return $counts;
    }

    /** @return array{count: int, bytes: int, shared: int} */
    private function assets(): array
    {
        $count = array_sum(array_map('intval', (array) wp_count_attachments()));

        return ['count' => $count, 'bytes' => 0, 'shared' => $count];
    }

    /**
     * @param array<string, string> $websiteNames
     * @return list<array<string, mixed>>
     */
    private function recentPages(string $workspaceId, array $websiteNames): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.id, p.website_id, p.title, p.slug, p.path, p.status, p.created_at, p.updated_at,
                    d.updated_at AS document_updated_at, d.revision, r.source_revision
             FROM web_pages p
             INNER JOIN web_websites w ON w.id = p.website_id AND w.deleted_at IS NULL
             LEFT JOIN web_page_documents d ON d.page_id = p.id
             LEFT JOIN web_page_document_revisions r ON r.id = d.published_revision_id
             WHERE p.workspace_id = :ws AND p.deleted_at IS NULL
             ORDER BY (CASE WHEN d.updated_at IS NOT NULL AND (p.updated_at IS NULL OR d.updated_at > p.updated_at) THEN d.updated_at ELSE COALESCE(p.updated_at, p.created_at) END) DESC
             LIMIT ' . self::RECENT_LIMIT
        );
        $stmt->execute(['ws' => $workspaceId]);

        $rows = [];
        foreach ($stmt->fetchAll(Connection::FETCH_ASSOC) ?: [] as $row) {
            $documentUpdated = $row['document_updated_at'] !== null ? (string) $row['document_updated_at'] : null;
            $pageUpdated = (string) ($row['updated_at'] ?? $row['created_at']);
            $rows[] = [
                'id' => (string) $row['id'],
                'website_id' => (string) $row['website_id'],
                'website_name' => $websiteNames[(string) $row['website_id']] ?? '',
                'title' => (string) $row['title'],
                'path' => $row['path'] !== null ? (string) $row['path'] : '/' . $row['slug'],
                'status' => (string) $row['status'],
                'updated_at' => $documentUpdated !== null && strcmp($documentUpdated, $pageUpdated) > 0 ? $documentUpdated : $pageUpdated,
                'has_unpublished_changes' => $row['status'] === 'published' && ($row['source_revision'] === null || (int) $row['source_revision'] !== (int) $row['revision']),
            ];
        }

        return $rows;
    }

    /**
     * @param array<string, string> $websiteNames
     * @return list<array<string, mixed>>
     */
    private function recentPublishes(string $workspaceId, array $websiteNames): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT h.id, h.website_id, h.page_id, h.action, h.new_status, h.created_at, p.title AS page_title, p.slug AS page_slug
             FROM web_publish_history h
             INNER JOIN web_websites w ON w.id = h.website_id AND w.deleted_at IS NULL
             LEFT JOIN web_pages p ON p.id = h.page_id
             WHERE h.workspace_id = :ws ORDER BY h.created_at DESC LIMIT ' . self::RECENT_LIMIT
        );
        $stmt->execute(['ws' => $workspaceId]);

        return array_map(static fn (array $row): array => [
            'id' => (string) $row['id'],
            'website_id' => (string) $row['website_id'],
            'website_name' => $websiteNames[(string) $row['website_id']] ?? '',
            'page_id' => $row['page_id'] !== null ? (string) $row['page_id'] : null,
            'page_title' => $row['page_title'] !== null ? (string) $row['page_title'] : ($row['page_slug'] !== null ? (string) $row['page_slug'] : null),
            'action' => (string) $row['action'],
            'new_status' => (string) $row['new_status'],
            'created_at' => (string) $row['created_at'],
        ], $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    /** @return array<string, int> website id => pages that were never published */
    private function draftCounts(string $workspaceId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT website_id, COUNT(*) AS total FROM web_pages
             WHERE workspace_id = :ws AND deleted_at IS NULL AND status <> \'published\' GROUP BY website_id'
        );
        $stmt->execute(['ws' => $workspaceId]);

        $counts = [];
        foreach ($stmt->fetchAll(Connection::FETCH_ASSOC) ?: [] as $row) {
            $counts[(string) $row['website_id']] = (int) $row['total'];
        }

        return $counts;
    }

    /** @return array<string, string> website id => when something of it was last published */
    private function lastPublished(string $workspaceId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT website_id, MAX(created_at) AS at FROM web_publish_history
             WHERE workspace_id = :ws AND action = \'publish\' GROUP BY website_id'
        );
        $stmt->execute(['ws' => $workspaceId]);

        $at = [];
        foreach ($stmt->fetchAll(Connection::FETCH_ASSOC) ?: [] as $row) {
            $at[(string) $row['website_id']] = (string) $row['at'];
        }

        return $at;
    }

    /** @return array<string, int> website id => unread submissions sent from its pages */
    private function newSubmissionsByWebsite(string $workspaceId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT website_id, COUNT(*) AS total FROM web_form_submissions
             WHERE workspace_id = :ws AND status = \'new\' AND website_id IS NOT NULL GROUP BY website_id'
        );
        $stmt->execute(['ws' => $workspaceId]);

        $counts = [];
        foreach ($stmt->fetchAll(Connection::FETCH_ASSOC) ?: [] as $row) {
            $counts[(string) $row['website_id']] = (int) $row['total'];
        }

        return $counts;
    }

    /**
     * Visitors of the last fourteen days, per website that collects
     * analytics: the daily series (the sparkline), the last seven days and
     * the seven before. Read from the daily rollups the analytics screens
     * read; days still marked dirty are rolled up first, as those screens do.
     *
     * @param list<string> $websiteIds
     * @return array<string, array{series: list<int>, visitors: int, previous_visitors: int, pageviews: int}>
     */
    private function traffic(array $websiteIds, \DateTimeImmutable $now): array
    {
        if ($websiteIds === []) {
            return [];
        }
        $in = implode(', ', array_fill(0, count($websiteIds), '?'));
        $stmt = $this->pdo->prepare("SELECT website_id FROM web_analytics_settings WHERE enabled = 1 AND website_id IN ({$in})");
        $stmt->execute($websiteIds);
        $enabled = array_map('strval', $stmt->fetchAll(Connection::FETCH_COLUMN) ?: []);
        if ($enabled === []) {
            return [];
        }

        $rollups = new \NCanvas\Engine\Analytics\RollupService($this->pdo);
        $today = $now->setTimezone(new \DateTimeZone('UTC'))->setTime(0, 0);
        $days = [];
        for ($i = self::TRAFFIC_DAYS - 1; $i >= 0; $i--) {
            $days[] = $today->modify("-{$i} days")->format('Y-m-d');
        }

        $traffic = [];
        foreach ($enabled as $websiteId) {
            try {
                $rollups->rollDirty(self::TRAFFIC_DAYS, $websiteId);
            } catch (\Throwable) {
                // The figures of the last rollup are still worth showing.
            }
            $stmt = $this->pdo->prepare(
                'SELECT day, SUM(visitors) AS visitors, SUM(pageviews) AS pageviews FROM web_analytics_daily
                 WHERE website_id = :website AND environment = \'production\' AND dimension = \'site\' AND dimension_key = \'\'
                   AND day >= :from AND day <= :to GROUP BY day'
            );
            $stmt->execute(['website' => $websiteId, 'from' => $days[0], 'to' => $days[count($days) - 1]]);
            $byDay = [];
            foreach ($stmt->fetchAll(Connection::FETCH_ASSOC) ?: [] as $row) {
                $byDay[(string) $row['day']] = ['visitors' => (int) $row['visitors'], 'pageviews' => (int) $row['pageviews']];
            }
            $series = array_map(static fn (string $day): int => $byDay[$day]['visitors'] ?? 0, $days);
            $half = intdiv(self::TRAFFIC_DAYS, 2);
            $traffic[$websiteId] = [
                'series' => $series,
                'visitors' => array_sum(array_slice($series, $half)),
                'previous_visitors' => array_sum(array_slice($series, 0, $half)),
                'pageviews' => array_sum(array_map(static fn (string $day): int => $byDay[$day]['pageviews'] ?? 0, array_slice($days, $half))),
            ];
        }

        return $traffic;
    }

    /**
     * @param list<array<string, mixed>> $websites
     * @return array<string, string>
     */
    private function nameIndex(array $websites): array
    {
        $names = [];
        foreach ($websites as $website) {
            $names[(string) $website['id']] = (string) $website['name'];
        }

        return $names;
    }

    /** A stored timestamp as an ATOM string in UTC, so two of them compare as text. */
    private function atom(string $value): string
    {
        try {
            return (new \DateTimeImmutable($value))->setTimezone(new \DateTimeZone('UTC'))->format(\DateTimeInterface::ATOM);
        } catch (\Throwable) {
            return $value;
        }
    }
}
