<?php

declare(strict_types=1);

namespace NCanvas\Engine\Analytics;

use NCanvas\Engine\Support\IdGenerator;
use NCanvas\Framework\Core\Database\Connection;
use NCanvas\Framework\Http\UserFacingException;

/**
 * Goals (what counts as a conversion) and funnels (the steps to it), as
 * the operator defines them.
 *
 * A goal matches a pageview by path (exact, prefix with `*`, or a
 * regular expression between slashes), an event by name, a form by its
 * id, or a purchase. A funnel is an ordered list of such matchers with a
 * window; the query service walks sessions through it.
 */
final class GoalRepository
{
    public const GOAL_TYPES = ['pageview', 'event', 'form_submit', 'purchase'];

    public function __construct(private readonly Connection $pdo, private readonly IdGenerator $ids)
    {
    }

    /** @return list<array<string, mixed>> */
    public function goals(string $websiteId, bool $activeOnly = false): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM web_analytics_goals WHERE website_id = :id' . ($activeOnly ? ' AND active = 1' : '') . ' ORDER BY position ASC, created_at ASC');
        $statement->execute(['id' => $websiteId]);

        return array_map(self::goalRow(...), $statement->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    /** @return array<string, mixed>|null */
    public function goal(string $websiteId, string $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM web_analytics_goals WHERE id = :id AND website_id = :website_id');
        $statement->execute(['id' => $id, 'website_id' => $websiteId]);
        $row = $statement->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? self::goalRow($row) : null;
    }

    /** @param array<string, mixed> $payload @return array<string, mixed> */
    public function saveGoal(string $websiteId, ?string $id, array $payload): array
    {
        $existing = $id !== null ? ($this->goal($websiteId, $id) ?? throw UserFacingException::notFound('web.errors.analytics_goal_not_found', [], 'WEB_ANALYTICS_GOAL_NOT_FOUND')) : null;
        $name = trim((string) ($payload['name'] ?? $existing['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120) {
            throw UserFacingException::invalid('web.errors.shop_name_required', [], 'WEB_ANALYTICS_GOAL_INVALID');
        }
        $type = (string) ($payload['type'] ?? $existing['type'] ?? 'event');
        if (!in_array($type, self::GOAL_TYPES, true)) {
            throw UserFacingException::invalid('web.errors.analytics_goal_type_invalid', [], 'WEB_ANALYTICS_GOAL_INVALID');
        }
        $match = self::normalizeMatch($type, is_array($payload['match'] ?? null) ? $payload['match'] : ($existing['match'] ?? []));
        $value = array_key_exists('value', $payload) ? ($payload['value'] === null || $payload['value'] === '' ? null : max(0, (int) $payload['value'])) : ($existing['value'] ?? null);
        $active = array_key_exists('active', $payload) ? filter_var($payload['active'], FILTER_VALIDATE_BOOLEAN) : ($existing['active'] ?? true);
        $position = array_key_exists('position', $payload) ? (int) $payload['position'] : ($existing['position'] ?? count($this->goals($websiteId)));
        $now = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);
        $json = json_encode($match, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
        if ($existing === null) {
            $id = $this->ids->generate('goal');
            $this->pdo->prepare('INSERT INTO web_analytics_goals (id, website_id, name, type, match_json, value, active, position, created_at, updated_at) VALUES (:id, :website_id, :name, :type, :match, :value, :active, :position, :now, :now)')
                ->execute(['id' => $id, 'website_id' => $websiteId, 'name' => $name, 'type' => $type, 'match' => $json, 'value' => $value, 'active' => $active ? 1 : 0, 'position' => $position, 'now' => $now]);
        } else {
            $this->pdo->prepare('UPDATE web_analytics_goals SET name = :name, type = :type, match_json = :match, value = :value, active = :active, position = :position, updated_at = :now WHERE id = :id')
                ->execute(['name' => $name, 'type' => $type, 'match' => $json, 'value' => $value, 'active' => $active ? 1 : 0, 'position' => $position, 'now' => $now, 'id' => $id]);
        }

        return $this->goal($websiteId, (string) $id) ?? throw new \RuntimeException('Goal was not written.');
    }

    public function deleteGoal(string $websiteId, string $id): void
    {
        $this->pdo->prepare('DELETE FROM web_analytics_goals WHERE id = :id AND website_id = :website_id')->execute(['id' => $id, 'website_id' => $websiteId]);
    }

    /** @return list<array<string, mixed>> */
    public function funnels(string $websiteId): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM web_analytics_funnels WHERE website_id = :id ORDER BY position ASC, created_at ASC');
        $statement->execute(['id' => $websiteId]);

        return array_map(self::funnelRow(...), $statement->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    /** @return array<string, mixed>|null */
    public function funnel(string $websiteId, string $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM web_analytics_funnels WHERE id = :id AND website_id = :website_id');
        $statement->execute(['id' => $id, 'website_id' => $websiteId]);
        $row = $statement->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? self::funnelRow($row) : null;
    }

    /** @param array<string, mixed> $payload @return array<string, mixed> */
    public function saveFunnel(string $websiteId, ?string $id, array $payload): array
    {
        $existing = $id !== null ? ($this->funnel($websiteId, $id) ?? throw UserFacingException::notFound('web.errors.analytics_funnel_not_found', [], 'WEB_ANALYTICS_FUNNEL_NOT_FOUND')) : null;
        $name = trim((string) ($payload['name'] ?? $existing['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120) {
            throw UserFacingException::invalid('web.errors.shop_name_required', [], 'WEB_ANALYTICS_FUNNEL_INVALID');
        }
        $steps = [];
        foreach ((array) ($payload['steps'] ?? $existing['steps'] ?? []) as $step) {
            if (!is_array($step)) {
                continue;
            }
            $type = (string) ($step['type'] ?? 'pageview');
            if (!in_array($type, self::GOAL_TYPES, true)) {
                throw UserFacingException::invalid('web.errors.analytics_goal_type_invalid', [], 'WEB_ANALYTICS_FUNNEL_INVALID');
            }
            $steps[] = ['name' => mb_substr(trim((string) ($step['name'] ?? '')), 0, 120), 'type' => $type, 'match' => self::normalizeMatch($type, is_array($step['match'] ?? null) ? $step['match'] : [])];
        }
        if (count($steps) < 2 || count($steps) > 12) {
            throw UserFacingException::invalid('web.errors.analytics_funnel_steps', [], 'WEB_ANALYTICS_FUNNEL_INVALID');
        }
        $window = array_key_exists('window_hours', $payload) ? max(1, min(720, (int) $payload['window_hours'])) : ($existing['window_hours'] ?? 24);
        $position = array_key_exists('position', $payload) ? (int) $payload['position'] : ($existing['position'] ?? count($this->funnels($websiteId)));
        $now = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);
        $json = json_encode($steps, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]';
        if ($existing === null) {
            $id = $this->ids->generate('funnel');
            $this->pdo->prepare('INSERT INTO web_analytics_funnels (id, website_id, name, steps_json, window_hours, position, created_at, updated_at) VALUES (:id, :website_id, :name, :steps, :window, :position, :now, :now)')
                ->execute(['id' => $id, 'website_id' => $websiteId, 'name' => $name, 'steps' => $json, 'window' => $window, 'position' => $position, 'now' => $now]);
        } else {
            $this->pdo->prepare('UPDATE web_analytics_funnels SET name = :name, steps_json = :steps, window_hours = :window, position = :position, updated_at = :now WHERE id = :id')
                ->execute(['name' => $name, 'steps' => $json, 'window' => $window, 'position' => $position, 'now' => $now, 'id' => $id]);
        }

        return $this->funnel($websiteId, (string) $id) ?? throw new \RuntimeException('Funnel was not written.');
    }

    public function deleteFunnel(string $websiteId, string $id): void
    {
        $this->pdo->prepare('DELETE FROM web_analytics_funnels WHERE id = :id AND website_id = :website_id')->execute(['id' => $id, 'website_id' => $websiteId]);
    }

    /**
     * Whether an event satisfies a matcher.
     *
     * @param array<string, mixed> $match
     * @param array<string, mixed> $event a raw event row or an ingest row (`type`, `name`, `path`, `target`, `page_id`)
     */
    public static function matches(string $type, array $match, array $event): bool
    {
        $eventType = (string) ($event['type'] ?? '');
        $name = (string) ($event['name'] ?? '');
        switch ($type) {
            case 'pageview':
                if ($eventType !== 'pageview') {
                    return false;
                }
                if (isset($match['page_id']) && $match['page_id'] !== '') {
                    return ($event['page_id'] ?? null) === $match['page_id'];
                }

                return self::pathMatches((string) ($match['path'] ?? '/'), (string) ($event['path'] ?? '/'));
            case 'event':
                return ($eventType === 'event' || $eventType === 'behavior') && $name === (string) ($match['name'] ?? '');
            case 'form_submit':
                if (!($eventType === 'form' && $name === 'form_submit')) {
                    return false;
                }
                $formId = (string) ($match['form_id'] ?? '');

                return $formId === '' || $formId === (string) ($event['target'] ?? '');
            case 'purchase':
                return $eventType === 'commerce' && $name === 'purchase' && ($event['revenue'] ?? null) !== null;
            default:
                return false;
        }
    }

    public static function pathMatches(string $pattern, string $path): bool
    {
        $pattern = trim($pattern);
        if ($pattern === '' || $pattern === '*') {
            return true;
        }
        if (strlen($pattern) > 2 && str_starts_with($pattern, '/') && str_ends_with($pattern, '/') && !str_contains(substr($pattern, 1, -1), '/')) {
            // `/…/` is a regular expression when there is no inner slash; a plain path otherwise.
            $result = @preg_match('~' . str_replace('~', '\~', substr($pattern, 1, -1)) . '~', $path);
            if ($result !== false) {
                return $result === 1;
            }
        }
        $normalized = rtrim($path, '/') ?: '/';
        if (str_ends_with($pattern, '*')) {
            return str_starts_with($normalized, rtrim(substr($pattern, 0, -1), '/')) ;
        }

        return $normalized === (rtrim($pattern, '/') ?: '/');
    }

    /** @param array<string, mixed> $match @return array<string, mixed> */
    private static function normalizeMatch(string $type, array $match): array
    {
        return match ($type) {
            'pageview' => ['path' => mb_substr(trim((string) ($match['path'] ?? '/')), 0, 512), 'page_id' => is_string($match['page_id'] ?? null) && $match['page_id'] !== '' ? mb_substr($match['page_id'], 0, 191) : null],
            'event' => ['name' => mb_substr(trim((string) ($match['name'] ?? '')), 0, 80)],
            'form_submit' => ['form_id' => mb_substr(trim((string) ($match['form_id'] ?? '')), 0, 191)],
            default => [],
        };
    }

    /** @param array<string, mixed> $row @return array<string, mixed> */
    private static function goalRow(array $row): array
    {
        $match = json_decode((string) ($row['match_json'] ?? '{}'), true);

        return [
            'id' => (string) $row['id'],
            'website_id' => (string) $row['website_id'],
            'name' => (string) $row['name'],
            'type' => (string) $row['type'],
            'match' => is_array($match) ? $match : [],
            'value' => $row['value'] === null ? null : (int) $row['value'],
            'active' => (bool) $row['active'],
            'position' => (int) $row['position'],
            'created_at' => (string) $row['created_at'],
            'updated_at' => $row['updated_at'] ?? null,
        ];
    }

    /** @param array<string, mixed> $row @return array<string, mixed> */
    private static function funnelRow(array $row): array
    {
        $steps = json_decode((string) ($row['steps_json'] ?? '[]'), true);

        return [
            'id' => (string) $row['id'],
            'website_id' => (string) $row['website_id'],
            'name' => (string) $row['name'],
            'steps' => is_array($steps) ? array_values($steps) : [],
            'window_hours' => (int) $row['window_hours'],
            'position' => (int) $row['position'],
            'created_at' => (string) $row['created_at'],
            'updated_at' => $row['updated_at'] ?? null,
        ];
    }
}
