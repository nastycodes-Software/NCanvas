<?php

declare(strict_types=1);

namespace NCanvas\Engine\Analytics;

use NCanvas\Engine\Domain\Website;
use NCanvas\Engine\Support\IdGenerator;
use NCanvas\Framework\Cache\CacheContract;
use NCanvas\Framework\Core\Database\Connection;
use NCanvas\Framework\Http\UserFacingException;

/**
 * Session replays: what the recorder on the page sent, kept as chunks,
 * listed and read back by the administration.
 *
 * The recorder decides what it may capture (the settings are on the
 * page); this side decides what it may keep: replay must be on and
 * consented, the chunk must be small, the session must exist and belong
 * to this website, and the recording must not exceed its length or the
 * site's storage budget: bytes per minute and per day (counted in the
 * installation cache, like the event budget of AnalyticsIngestService)
 * and the bytes the site keeps in all. Anyone can post chunks with the
 * site's public key, so without these one client could fill the shared
 * database. Chunks are opaque here — masked before they were
 * sent, and never inspected on the server.
 */
final class ReplayService
{
    public const MAX_CHUNK_BYTES = 512 * 1024;
    public const MAX_CHUNKS = 400;
    public const MAX_BYTES_PER_REPLAY = 24 * 1024 * 1024;
    /** What one site may add per minute and per day, and keep in all (until retention prunes it). */
    public const SITE_BYTES_PER_MINUTE = 16 * 1024 * 1024;
    public const SITE_BYTES_PER_DAY = 512 * 1024 * 1024;
    public const SITE_BYTES_STORED = 2048 * 1024 * 1024;

    public function __construct(
        private readonly Connection $pdo,
        private readonly AnalyticsRepository $repository,
        private readonly AnalyticsSettingsService $settings,
        private readonly IdGenerator $ids,
        private readonly ?CacheContract $cache = null,
        private readonly int $bytesPerMinute = self::SITE_BYTES_PER_MINUTE,
        private readonly int $bytesPerDay = self::SITE_BYTES_PER_DAY,
        private readonly int $bytesStored = self::SITE_BYTES_STORED,
    ) {
    }

    /**
     * @param array<string, mixed> $payload sid, seq, encoding, data, meta {path, w, h}
     * @param array{visitor_id: string, session_id: string, environment: string, device: string|null, browser: string|null, country: string|null} $facts
     * @return array{stored: bool, reason: string|null}
     */
    public function store(Website $website, array $payload, array $facts): array
    {
        $config = $this->settings->forWebsite($website->id);
        if (!$config['enabled'] || $config['settings']->policy('replay') !== 'consent') {
            return ['stored' => false, 'reason' => 'disabled'];
        }
        if (!$this->settings->isCollecting($website)) {
            return ['stored' => false, 'reason' => 'plan'];
        }
        if (!AnalyticsIngestService::consentFrom($payload['consent'] ?? null)['replay']) {
            return ['stored' => false, 'reason' => 'consent'];
        }
        $data = $payload['data'] ?? null;
        if (!is_string($data) || $data === '' || strlen($data) > self::MAX_CHUNK_BYTES) {
            return ['stored' => false, 'reason' => 'size'];
        }
        $encoding = ($payload['encoding'] ?? 'json') === 'gzip' ? 'gzip' : 'json';
        if ($encoding === 'json') {
            $decoded = json_decode($data, true);
            if (!is_array($decoded)) {
                return ['stored' => false, 'reason' => 'invalid'];
            }
        } elseif (preg_match('~^[A-Za-z0-9+/=]+$~', $data) !== 1) {
            return ['stored' => false, 'reason' => 'invalid'];
        }
        // A recording belongs to a session this site has seen: one that
        // sent a pageview first. Anything else has nothing to attach to.
        $session = $this->repository->session((string) $facts['session_id']);
        if ($session === null || (string) ($session['website_id'] ?? '') !== $website->id) {
            return ['stored' => false, 'reason' => 'session'];
        }
        $seq = max(0, (int) ($payload['seq'] ?? 0));
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $nowIso = $now->format(\DateTimeInterface::ATOM);
        $meta = is_array($payload['meta'] ?? null) ? $payload['meta'] : [];

        $replay = $this->findBySession($facts['session_id']);
        if ($replay === null) {
            $expires = $now->modify('+' . $config['settings']->retentionDays('replays') . ' days')->format(\DateTimeInterface::ATOM);
            try {
                $this->pdo->prepare(
                    'INSERT INTO web_analytics_replays (id, website_id, session_id, visitor_id, environment, started_at, last_chunk_at, duration_seconds, chunks, bytes, pages, landing_path, device, browser, country, viewport_w, viewport_h, expires_at)'
                    . ' VALUES (:id, :website_id, :session_id, :visitor_id, :environment, :now, :now, 0, 0, 0, 1, :landing, :device, :browser, :country, :w, :h, :expires)',
                )->execute([
                    'id' => $this->ids->generate('rpl'),
                    'website_id' => $website->id,
                    'session_id' => $facts['session_id'],
                    'visitor_id' => $facts['visitor_id'],
                    'environment' => $facts['environment'],
                    'now' => $nowIso,
                    'landing' => AnalyticsIngestService::path((string) ($meta['path'] ?? '/')),
                    'device' => $facts['device'],
                    'browser' => $facts['browser'],
                    'country' => $facts['country'],
                    'w' => is_numeric($meta['w'] ?? null) ? (int) $meta['w'] : null,
                    'h' => is_numeric($meta['h'] ?? null) ? (int) $meta['h'] : null,
                    'expires' => $expires,
                ]);
            } catch (\NCanvas\Framework\Core\Database\DatabaseException) {
                // Raced with another chunk of the same session.
            }
            $replay = $this->findBySession($facts['session_id']);
            if ($replay === null) {
                return ['stored' => false, 'reason' => 'invalid'];
            }
            $this->repository->markSessionReplay($facts['session_id']);
        }
        if ($replay['website_id'] !== $website->id) {
            return ['stored' => false, 'reason' => 'invalid'];
        }
        $maxSeconds = (int) ($config['settings']->toArray()['replay']['max_minutes'] ?? 20) * 60;
        $elapsed = $now->getTimestamp() - (strtotime((string) $replay['started_at']) ?: $now->getTimestamp());
        if ((int) $replay['chunks'] >= self::MAX_CHUNKS || (int) $replay['bytes'] + strlen($data) > self::MAX_BYTES_PER_REPLAY || $elapsed > $maxSeconds) {
            return ['stored' => false, 'reason' => 'limit'];
        }
        if (!$this->withinSiteBudget($website->id, strlen($data))) {
            return ['stored' => false, 'reason' => 'budget'];
        }

        $this->pdo->prepare('INSERT INTO web_analytics_replay_chunks (replay_id, seq, encoding, data, bytes, created_at) VALUES (:replay_id, :seq, :encoding, :data, :bytes, :now)')
            ->execute(['replay_id' => $replay['id'], 'seq' => $seq, 'encoding' => $encoding, 'data' => $data, 'bytes' => strlen($data), 'now' => $nowIso]);
        $this->pdo->prepare('UPDATE web_analytics_replays SET chunks = chunks + 1, bytes = bytes + :bytes, last_chunk_at = :now, duration_seconds = :duration, pages = CASE WHEN :page = 1 THEN pages + 1 ELSE pages END WHERE id = :id')
            ->execute(['bytes' => strlen($data), 'now' => $nowIso, 'duration' => max(0, min($maxSeconds, $elapsed)), 'page' => !empty($meta['new_page']) ? 1 : 0, 'id' => $replay['id']]);

        return ['stored' => true, 'reason' => null];
    }

    /**
     * @param array<string, mixed> $filters from, to, device, path, converted
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function list(string $websiteId, array $filters, int $limit, int $offset): array
    {
        $where = ['r.website_id = :website_id'];
        $params = ['website_id' => $websiteId];
        if (is_string($filters['from'] ?? null) && $filters['from'] !== '') {
            $where[] = 'r.started_at >= :from';
            $params['from'] = $filters['from'];
        }
        if (is_string($filters['to'] ?? null) && $filters['to'] !== '') {
            $where[] = 'r.started_at <= :to';
            $params['to'] = $filters['to'] . 'T23:59:59+00:00';
        }
        if (is_string($filters['device'] ?? null) && in_array($filters['device'], ['desktop', 'tablet', 'mobile'], true)) {
            $where[] = 'r.device = :device';
            $params['device'] = $filters['device'];
        }
        if (is_string($filters['environment'] ?? null) && $filters['environment'] !== '') {
            $where[] = 'r.environment = :environment';
            $params['environment'] = $filters['environment'];
        }
        if (is_string($filters['path'] ?? null) && $filters['path'] !== '') {
            $where[] = 'r.landing_path = :path';
            $params['path'] = $filters['path'];
        }
        if (!empty($filters['converted'])) {
            $where[] = 's.converted = 1';
        }
        $sql = 'FROM web_analytics_replays r LEFT JOIN web_analytics_sessions s ON s.id = r.session_id WHERE ' . implode(' AND ', $where);
        $count = $this->pdo->prepare('SELECT COUNT(*) ' . $sql);
        $count->execute($params);
        $statement = $this->pdo->prepare('SELECT r.*, s.pageviews AS session_pageviews, s.events AS session_events, s.converted, s.revenue, s.channel, s.referrer_host, s.exit_path ' . $sql . ' ORDER BY r.started_at DESC LIMIT ' . max(1, min(100, $limit)) . ' OFFSET ' . max(0, $offset));
        $statement->execute($params);

        return [
            'items' => array_map(static fn (array $r): array => self::presentReplay($r), $statement->fetchAll(Connection::FETCH_ASSOC) ?: []),
            'total' => (int) $count->fetchColumn(),
        ];
    }

    /** @return array<string, mixed> the replay with its chunks and the session's events */
    public function get(string $websiteId, string $id): array
    {
        $statement = $this->pdo->prepare('SELECT r.*, s.pageviews AS session_pageviews, s.events AS session_events, s.converted, s.revenue, s.channel, s.referrer_host, s.exit_path FROM web_analytics_replays r LEFT JOIN web_analytics_sessions s ON s.id = r.session_id WHERE r.id = :id AND r.website_id = :website_id');
        $statement->execute(['id' => $id, 'website_id' => $websiteId]);
        $row = $statement->fetch(Connection::FETCH_ASSOC);
        if (!is_array($row)) {
            throw UserFacingException::notFound('web.errors.analytics_replay_not_found', [], 'WEB_ANALYTICS_REPLAY_NOT_FOUND');
        }
        $chunks = $this->pdo->prepare('SELECT seq, encoding, data FROM web_analytics_replay_chunks WHERE replay_id = :id ORDER BY seq ASC, id ASC');
        $chunks->execute(['id' => $id]);

        // The summary counts chunks; the detail carries them, so the detail wins the key.
        return array_replace(self::presentReplay($row), [
            'chunks' => array_map(static fn (array $c): array => ['seq' => (int) $c['seq'], 'encoding' => (string) $c['encoding'], 'data' => (string) $c['data']], $chunks->fetchAll(Connection::FETCH_ASSOC) ?: []),
            'events' => array_map(static fn (array $e): array => ['at' => (string) $e['occurred_at'], 'type' => (string) $e['type'], 'name' => (string) $e['name'], 'path' => (string) $e['path'], 'target' => $e['target'], 'value' => $e['value'] === null ? null : (int) $e['value']], $this->repository->sessionEvents((string) $row['session_id'], 300)),
        ]);
    }

    public function delete(string $websiteId, string $id): void
    {
        $this->pdo->prepare('DELETE FROM web_analytics_replay_chunks WHERE replay_id = :id')->execute(['id' => $id]);
        $this->pdo->prepare('DELETE FROM web_analytics_replays WHERE id = :id AND website_id = :website_id')->execute(['id' => $id, 'website_id' => $websiteId]);
    }

    public function pruneExpired(): int
    {
        $now = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);
        $this->pdo->prepare('DELETE FROM web_analytics_replay_chunks WHERE replay_id IN (SELECT id FROM web_analytics_replays WHERE expires_at IS NOT NULL AND expires_at < :now)')->execute(['now' => $now]);
        $statement = $this->pdo->prepare('DELETE FROM web_analytics_replays WHERE expires_at IS NOT NULL AND expires_at < :now');
        $statement->execute(['now' => $now]);

        return $statement->rowCount();
    }

    /** @return array{count: int, bytes: int} */
    public function usage(string $websiteId): array
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) AS count, COALESCE(SUM(bytes), 0) AS bytes FROM web_analytics_replays WHERE website_id = :id');
        $statement->execute(['id' => $websiteId]);
        $row = $statement->fetch(Connection::FETCH_ASSOC) ?: [];

        return ['count' => (int) ($row['count'] ?? 0), 'bytes' => (int) ($row['bytes'] ?? 0)];
    }

    /**
     * Whether the site may store this many more bytes now; counts them when
     * it may. The kept total is read from the database; the rates are kept
     * in the cache (without one, only the total applies).
     */
    private function withinSiteBudget(string $websiteId, int $bytes): bool
    {
        if ($this->usage($websiteId)['bytes'] + $bytes > $this->bytesStored) {
            return false;
        }
        if ($this->cache === null) {
            return true;
        }
        $minute = 'web.analytics.replay_bytes:' . $websiteId . ':m' . intdiv(time(), 60);
        $day = 'web.analytics.replay_bytes:' . $websiteId . ':d' . gmdate('Ymd');
        try {
            $perMinute = (int) $this->cache->get($minute, 0);
            $perDay = (int) $this->cache->get($day, 0);
            if ($perMinute + $bytes > $this->bytesPerMinute || $perDay + $bytes > $this->bytesPerDay) {
                return false;
            }
            $this->cache->set($minute, $perMinute + $bytes, 120);
            $this->cache->set($day, $perDay + $bytes, 2 * 86400);
        } catch (\Throwable) {
            return true;
        }

        return true;
    }

    /** @return array<string, mixed>|null */
    private function findBySession(string $sessionId): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM web_analytics_replays WHERE session_id = :id');
        $statement->execute(['id' => $sessionId]);
        $row = $statement->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    /** @param array<string, mixed> $r @return array<string, mixed> */
    private static function presentReplay(array $r): array
    {
        return [
            'id' => (string) $r['id'],
            'session_id' => (string) $r['session_id'],
            'environment' => (string) $r['environment'],
            'started_at' => (string) $r['started_at'],
            'last_chunk_at' => (string) $r['last_chunk_at'],
            'duration_seconds' => (int) $r['duration_seconds'],
            'chunks' => (int) $r['chunks'],
            'bytes' => (int) $r['bytes'],
            'pages' => (int) $r['pages'],
            'landing_path' => (string) $r['landing_path'],
            'exit_path' => $r['exit_path'] ?? null,
            'device' => $r['device'],
            'browser' => $r['browser'],
            'country' => $r['country'],
            'viewport_w' => $r['viewport_w'] === null ? null : (int) $r['viewport_w'],
            'viewport_h' => $r['viewport_h'] === null ? null : (int) $r['viewport_h'],
            'session_pageviews' => (int) ($r['session_pageviews'] ?? 0),
            'session_events' => (int) ($r['session_events'] ?? 0),
            'converted' => (bool) ($r['converted'] ?? false),
            'revenue' => (int) ($r['revenue'] ?? 0),
            'channel' => $r['channel'] ?? null,
            'referrer_host' => $r['referrer_host'] ?? null,
            'expires_at' => $r['expires_at'] ?? null,
        ];
    }
}
