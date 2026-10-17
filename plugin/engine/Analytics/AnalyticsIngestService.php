<?php

declare(strict_types=1);

namespace NCanvas\Engine\Analytics;

use DateTimeImmutable;
use DateTimeZone;
use NCanvas\Framework\Cache\CacheContract;
use NCanvas\Framework\Core\Events\BuildsEventPayloads;
use NCanvas\Framework\Core\Events\EventBusContract;
use NCanvas\Framework\Core\Events\EventContext;
use NCanvas\Engine\Domain\Website;
use NCanvas\Engine\Runtime\WebsiteOrigins;
use NCanvas\Engine\Analytics\Events\WebAnalyticsEvents;

/**
 * Turns what a page sent into rows, and refuses what it must not keep.
 *
 * The runtime on the page batches events and posts them here. Each event
 * is validated against a closed schema (type, name, bounded strings,
 * clamped numbers), timestamps are clamped to the recent past, robots are
 * dropped, excluded paths are dropped, and — the important part — an event
 * kind the website's policy does not allow without consent is dropped
 * unless the batch says the visitor consented. A runtime that was tampered
 * with cannot record more than the policy permits.
 *
 * Nothing that identifies a person is stored: the address is hashed into
 * the visitor id with a daily salt and forgotten, the user agent is
 * reduced to a browser family, and the country is a two-letter code.
 */
final class AnalyticsIngestService
{
    use BuildsEventPayloads;

    public const MAX_EVENTS = 100;
    /** `leave` and `ping` are no rows: they say the page is still open, or for how long it was. */
    public const TYPES = ['pageview', 'event', 'behavior', 'commerce', 'form', 'error', 'leave', 'ping'];
    public const BEHAVIOR_NAMES = ['click', 'rage_click', 'dead_click', 'scroll', 'outbound', 'download', 'not_found', 'cta_click', 'navigation'];
    public const FORM_NAMES = ['form_start', 'form_progress', 'form_submit', 'form_error'];
    /** Behaviour that lands on the heatmap; a cta_click is drawn as a click. */
    public const HEATMAP_CLICKS = ['click', 'cta_click', 'rage_click', 'dead_click'];

    public const COMMERCE_NAMES = ['product_view', 'product_list_view', 'product_click', 'add_to_cart', 'remove_from_cart', 'cart_view', 'checkout_started', 'checkout_step', 'shipping_selected', 'payment_method_selected', 'purchase'];

    private const SESSION_TIMEOUT_SECONDS = 1800;
    private const MAX_DURATION_SECONDS = 4 * 3600;
    private const SITE_LIMIT_PER_MINUTE = 20000;

    public function __construct(
        private readonly AnalyticsRepository $repository,
        private readonly AnalyticsSettingsService $settings,
        private readonly VisitorIdentity $identity,
        private readonly GoalRepository $goals,
        private readonly WebsiteOrigins $origins,
        private readonly ?CacheContract $cache = null,
        private readonly ?EventBusContract $eventBus = null,
    ) {
    }

    /**
     * @param array<string, mixed> $batch what the runtime posted
     * @param array{ip: string, user_agent: string, origin: string|null, referer: string|null, accept_language: string, client_hint_mobile: string|null, country_header: string|null} $request
     * @return array{accepted: int, dropped: int, reason: string|null}
     */
    /**
     * The visitor and session an order belongs to, derived exactly as
     * ingestion derives them — from the request's address and agent, the
     * runtime's client session id, and the persistent id only under consent.
     *
     * The storefront calls this when a cart is opened, because the cart is
     * what later becomes the order, and the order is what the paid-purchase
     * event is attributed by. An order placed by a visitor who declined
     * analytics still gets a session id here; it just never matches a
     * recorded session, and the purchase is counted without one.
     *
     * @param array{ip: string, user_agent: string, accept_language: string} $request
     * @param array<string, mixed> $attribution what the runtime reported: sid, vid, lang, consent
     * @return array{visitor_id: string, session_id: string}|null null when analytics is off for the website
     */
    public function identify(Website $website, array $request, array $attribution): ?array
    {
        if (!$this->settings->isCollecting($website)) {
            return null;
        }
        $visit = $this->visit($website, $request, $attribution, (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d'));

        return ['visitor_id' => $visit['visitor_id'], 'session_id' => $visit['session_id']];
    }

    /**
     * The visitor and the session a batch (or a replay chunk, or a cart)
     * belongs to — the one derivation ingestion, replays and the storefront
     * share.
     *
     * The session is the runtime's tab session — a random id the page keeps
     * in `sessionStorage` and sends with every batch — scoped to the website.
     * It is not derived from the address: a phone that changes networks
     * mid-visit, or an IPv6 privacy address that rotates, would otherwise
     * split one visit into several (the closing beacon starting a session
     * of its own without a pageview). The visitor is the session's once it
     * exists, so a visit keeps one visitor too; a new session gets the daily
     * hash of address, agent and language, or the consented persistent id.
     * Only a batch without a usable tab id falls back to the address.
     *
     * @param array{ip: string, user_agent: string, accept_language: string} $request
     * @param array<string, mixed> $batch sid, vid, lang, consent
     * @return array{visitor_id: string, session_id: string, session: array<string, mixed>|null}
     */
    public function visit(Website $website, array $request, array $batch, string $day): array
    {
        $consent = self::consentFrom($batch['consent'] ?? null);
        $language = self::language((string) ($batch['lang'] ?? ''), (string) ($request['accept_language'] ?? ''));
        $persistent = $consent['analytics'] && is_string($batch['vid'] ?? null) ? $batch['vid'] : null;
        $visitorId = $this->identity->visitorId($website->id, (string) $request['ip'], (string) $request['user_agent'], $language, $persistent, $day);
        $clientSession = is_string($batch['sid'] ?? null) && preg_match('/^[A-Za-z0-9_\-]{8,64}$/', $batch['sid']) === 1 ? $batch['sid'] : null;
        $sessionId = 's_' . substr(hash('sha256', $clientSession !== null ? 'tab|' . $website->id . '|' . $clientSession : $visitorId . '|none'), 0, 40);
        $session = $this->repository->session($sessionId);
        if ($session !== null && (string) $session['website_id'] === $website->id && is_string($session['visitor_id'] ?? null) && $session['visitor_id'] !== '') {
            $visitorId = $session['visitor_id'];
        }

        return ['visitor_id' => $visitorId, 'session_id' => $sessionId, 'session' => $session];
    }

    public function ingest(Website $website, array $batch, array $request): array
    {
        $config = $this->settings->forWebsite($website->id);
        if (!$config['enabled']) {
            return ['accepted' => 0, 'dropped' => 0, 'reason' => 'disabled'];
        }
        // Switched on before a downgrade: dropped quietly, like any refused beacon.
        if (!$this->settings->isCollecting($website)) {
            return ['accepted' => 0, 'dropped' => 0, 'reason' => 'plan'];
        }
        $settings = $config['settings'];
        $environment = $this->origins->environmentOf($website, $request['origin'] ?? $request['referer']);
        if (!in_array($environment, $settings->environments(), true)) {
            return ['accepted' => 0, 'dropped' => 0, 'reason' => 'environment'];
        }
        $agent = UserAgent::parse($request['user_agent'], $request['client_hint_mobile']);
        if ($agent['bot']) {
            return ['accepted' => 0, 'dropped' => 0, 'reason' => 'bot'];
        }
        if (!$this->withinSiteBudget($website->id)) {
            return ['accepted' => 0, 'dropped' => 0, 'reason' => 'rate_limited'];
        }

        $rawEvents = is_array($batch['events'] ?? null) ? array_slice(array_values($batch['events']), 0, self::MAX_EVENTS) : [];
        if ($rawEvents === []) {
            return ['accepted' => 0, 'dropped' => 0, 'reason' => 'empty'];
        }
        $consent = self::consentFrom($batch['consent'] ?? null);
        $allowed = [
            'analytics' => $settings->policy('analytics') === 'necessary' || ($settings->policy('analytics') === 'consent' && $consent['analytics']),
            'behavior' => $settings->policy('behavior') === 'necessary' || ($settings->policy('behavior') === 'consent' && $consent['behavior']),
        ];
        if (!$allowed['analytics']) {
            return ['accepted' => 0, 'dropped' => count($rawEvents), 'reason' => 'consent'];
        }

        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $nowMs = (int) ($now->format('U.u') * 1000);
        $day = $now->format('Y-m-d');
        $language = self::language((string) ($batch['lang'] ?? ''), $request['accept_language']);
        $visit = $this->visit($website, $request, $batch, $day);
        $visitorId = $visit['visitor_id'];
        $sessionId = $visit['session_id'];
        $existingSession = $visit['session'];
        $country = self::country($request['country_header'], is_string($batch['tz'] ?? null) ? $batch['tz'] : null);
        $viewport = is_array($batch['screen'] ?? null) ? $batch['screen'] : [];
        $ownHost = strtolower((string) wp_parse_url((string) ($request['origin'] ?? $request['referer'] ?? ''), PHP_URL_HOST));
        $excludedPaths = (array) ($settings->toArray()['exclusions']['paths'] ?? []);
        $activeGoals = $this->goals->goals($website->id, true);
        // A page id is kept only when it names a page of this website: the
        // browser reports it, and anyone can report any id.
        $reportedPages = [];
        foreach ($rawEvents as $raw) {
            $reported = is_array($raw) ? self::identifier($raw['page'] ?? null) : null;
            if ($reported !== null) {
                $reportedPages[] = $reported;
            }
        }
        $ownPages = $this->repository->pagesOf($website->id, $reportedPages);

        $rows = [];
        $dropped = 0;
        $pageviews = 0;
        $eventsCount = 0;
        $exitPath = null;
        $lastSeen = $now->format(\DateTimeInterface::ATOM);
        $engaged = false;
        $converted = false;
        $landing = null;
        $startedAt = null;
        $durationCandidate = null;
        $presence = false;
        $goalHits = [];

        foreach ($rawEvents as $raw) {
            if (!is_array($raw)) {
                $dropped++;
                continue;
            }
            $type = (string) ($raw['t'] ?? '');
            if (!in_array($type, self::TYPES, true)) {
                $dropped++;
                continue;
            }
            $path = self::path((string) ($raw['path'] ?? '/'));
            if (self::excluded($path, $excludedPaths)) {
                $dropped++;
                continue;
            }
            $occurredMs = is_numeric($raw['ts'] ?? null) ? (int) $raw['ts'] : $nowMs;
            // Clamp to the last day and never the future: a skewed clock is a fact about the browser, not the visit.
            $occurredMs = max($nowMs - 86400000, min($nowMs, $occurredMs));
            $occurredAt = \DateTimeImmutable::createFromFormat('U.u', sprintf('%d.%06d', intdiv($occurredMs, 1000), ($occurredMs % 1000) * 1000)) ?: $now;
            $occurredIso = $occurredAt->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.uP');
            $startedAt ??= $occurredIso;

            if ($type === 'leave' || $type === 'ping') {
                // Not an event of its own: the page is still open (a ping)
                // or was put away (a leave), and it says for how long it was
                // in front of the visitor.
                $seconds = is_numeric($raw['duration'] ?? null) ? (int) round(((int) $raw['duration']) / 1000) : 0;
                if ($seconds >= 10) {
                    $engaged = true;
                }
                $durationCandidate = max($durationCandidate ?? 0, min(self::MAX_DURATION_SECONDS, $seconds));
                $presence = true;
                continue;
            }

            $name = self::name($type, (string) ($raw['n'] ?? ''));
            if ($name === null) {
                $dropped++;
                continue;
            }
            $needsBehavior = in_array($type, ['behavior', 'form'], true);
            if ($needsBehavior && !$allowed['behavior']) {
                $dropped++;
                continue;
            }
            $utm = self::utm($raw['utm'] ?? null);
            $referrer = $type === 'pageview' ? self::bounded($raw['ref'] ?? null, 512) : null;
            $classified = Referrer::classify($referrer, $utm, $ownHost);
            $props = self::props($raw['props'] ?? null);
            $pageId = self::identifier($raw['page'] ?? null);

            $row = [
                'website_id' => $website->id,
                'environment' => $environment,
                'day' => $day,
                'occurred_at' => $occurredIso,
                'received_at' => $now->format('Y-m-d\TH:i:s.uP'),
                'visitor_id' => $visitorId,
                'session_id' => $sessionId,
                'type' => $type,
                'name' => $name,
                'path' => $path,
                'page_id' => $pageId !== null && isset($ownPages[$pageId]) ? $pageId : null,
                'title' => self::bounded($raw['title'] ?? null, 255),
                'referrer' => $referrer,
                'referrer_host' => $classified['host'],
                'channel' => $type === 'pageview' ? $classified['channel'] : null,
                'utm_source' => $utm['source'],
                'utm_medium' => $utm['medium'],
                'utm_campaign' => $utm['campaign'],
                'utm_term' => $utm['term'],
                'utm_content' => $utm['content'],
                'browser' => $agent['browser'],
                'os' => $agent['os'],
                'device' => $agent['device'],
                'viewport_w' => self::clamp($viewport['w'] ?? null, 0, 10000),
                'viewport_h' => self::clamp($viewport['h'] ?? null, 0, 10000),
                'language' => $language,
                'country' => $country,
                'node_id' => self::identifier($raw['node'] ?? null, 64),
                'component' => self::bounded($raw['comp'] ?? null, 120),
                'target' => self::bounded($raw['target'] ?? null, 512),
                'x_rel' => self::clamp($raw['x'] ?? null, 0, 100),
                'y_rel' => self::clamp($raw['y'] ?? null, 0, 100),
                'product_id' => self::identifier($raw['product'] ?? null),
                'variant_id' => self::identifier($raw['variant'] ?? null),
                'goal_id' => null,
                'value' => self::clamp($raw['value'] ?? null, -1000000000, 1000000000),
                // A purchase reported by a browser is never revenue. Revenue is written by the order service.
                'revenue' => null,
                'props_json' => $props === [] ? null : $props,
            ];

            if ($type === 'pageview') {
                $pageviews++;
                $exitPath = $path;
                if ($landing === null && $existingSession === null) {
                    $landing = [
                        'landing_path' => $path,
                        'landing_page_id' => $row['page_id'],
                        'referrer_host' => $classified['host'],
                        'channel' => $classified['channel'],
                        'utm_source' => $utm['source'],
                        'utm_medium' => $utm['medium'],
                        'utm_campaign' => $utm['campaign'],
                    ];
                }
            } else {
                $eventsCount++;
                if ($type === 'event' || $type === 'commerce' || $type === 'form') {
                    $engaged = true;
                }
                // A custom event — one the page's author named — is a fact an
                // automation may want to act on; pageviews and behaviour are
                // too many and too plain to be worth a flow each.
                if ($type === 'event') {
                    $this->eventBus?->emit(WebAnalyticsEvents::EVENT_TRACKED, $this->eventPayload([
                        'website_id' => $website->id,
                        'event' => ['name' => $row['name'], 'value' => $row['value'], 'props' => $props],
                        'session_id' => $sessionId,
                        'path' => $path,
                        'page_id' => $row['page_id'],
                        'environment' => $environment,
                    ], EventContext::system(['source' => 'analytics']), $sessionId, 'session'), EventContext::system(['source' => 'analytics']));
                }
            }
            $rows[] = $row;

            foreach ($activeGoals as $goal) {
                if ($goal['type'] === 'purchase') {
                    continue; // purchases are counted from orders, not from the browser
                }
                if (!GoalRepository::matches($goal['type'], $goal['match'], $row) || isset($goalHits[$goal['id']])) {
                    continue;
                }
                if ($this->repository->sessionHasGoal($sessionId, $goal['id'])) {
                    $goalHits[$goal['id']] = true;
                    continue;
                }
                $goalHits[$goal['id']] = true;
                $converted = true;
                $rows[] = ['type' => 'goal', 'name' => mb_substr($goal['name'], 0, 80), 'goal_id' => $goal['id'], 'value' => $goal['value'], 'node_id' => null, 'component' => null, 'target' => null, 'x_rel' => null, 'y_rel' => null, 'product_id' => null, 'variant_id' => null, 'props_json' => null, 'revenue' => null] + $row;
                $this->eventBus?->emit(WebAnalyticsEvents::GOAL_COMPLETED, $this->eventPayload([
                    'website_id' => $website->id,
                    'goal' => ['id' => $goal['id'], 'name' => $goal['name'], 'type' => $goal['type'], 'value' => $goal['value']],
                    'session_id' => $sessionId,
                    'path' => $path,
                    'environment' => $environment,
                ], EventContext::system(['source' => 'analytics']), $goal['id'], 'goal'), EventContext::system(['source' => 'analytics']));
            }
        }

        if ($rows === []) {
            // A heartbeat or the closing beacon alone: the visit goes on (or
            // ended) on a page already counted. It moves the session — last
            // seen, time on site, engagement — and never starts one: a visit
            // is what a pageview opened.
            if ($presence && $existingSession !== null) {
                $this->repository->touchSession($sessionId, $now->format(\DateTimeInterface::ATOM), $durationCandidate, $engaged);
                $this->repository->markDayDirty($website->id, (string) $existingSession['environment'], (string) $existingSession['day']);

                return ['accepted' => 0, 'dropped' => $dropped, 'reason' => 'presence'];
            }

            return ['accepted' => 0, 'dropped' => $dropped, 'reason' => $dropped > 0 ? 'dropped' : 'empty'];
        }
        if ($pageviews >= 2 || ($existingSession !== null && (int) $existingSession['pageviews'] + $pageviews >= 2)) {
            $engaged = true;
        }

        $this->repository->insertEvents($rows);
        $this->repository->upsertSession($sessionId, [
            'website_id' => $website->id,
            'environment' => $environment,
            'day' => $day,
            'visitor_id' => $visitorId,
            'started_at' => $startedAt ?? $lastSeen,
            'browser' => $agent['browser'],
            'os' => $agent['os'],
            'device' => $agent['device'],
            'language' => $language,
            'country' => $country,
        ] + ($landing ?? ['landing_path' => $rows[0]['path'], 'landing_page_id' => $rows[0]['page_id'], 'referrer_host' => $rows[0]['referrer_host'], 'channel' => $rows[0]['channel'] ?? 'direct', 'utm_source' => $rows[0]['utm_source'], 'utm_medium' => $rows[0]['utm_medium'], 'utm_campaign' => $rows[0]['utm_campaign']]),
            $pageviews, $eventsCount, $exitPath, $lastSeen, $durationCandidate ?? ($existingSession !== null ? self::elapsed($existingSession, $now) : null), $engaged, $converted, 0, 0);

        foreach ($rows as $row) {
            if ($row['type'] === 'behavior' && in_array($row['name'], self::HEATMAP_CLICKS, true) && $row['node_id'] !== null && $row['x_rel'] !== null && $row['y_rel'] !== null) {
                // A click on a link or button of a component (cta_click) is a click on the map too.
                $kind = $row['name'] === 'cta_click' ? 'click' : $row['name'];
                $this->repository->bumpHeatmap($website->id, $environment, $day, $row['path'], $row['device'], $kind, $row['node_id'], $row['component'], intdiv((int) $row['x_rel'], 5) * 5, intdiv((int) $row['y_rel'], 5) * 5);
            } elseif ($row['type'] === 'behavior' && $row['name'] === 'scroll' && $row['value'] !== null) {
                $this->repository->bumpHeatmap($website->id, $environment, $day, $row['path'], $row['device'], 'scroll', '', null, 0, intdiv(max(0, min(100, (int) $row['value'])), 10) * 10);
            }
        }
        $this->repository->markDayDirty($website->id, $environment, $day);
        // A session is rolled up on the day it started: what a batch after
        // midnight changes about it makes that day stale too.
        if ($existingSession !== null && (string) $existingSession['day'] !== $day) {
            $this->repository->markDayDirty($website->id, (string) $existingSession['environment'], (string) $existingSession['day']);
        }

        return ['accepted' => count($rows), 'dropped' => $dropped, 'reason' => null];
    }

    /**
     * A purchase, as the order service confirmed it: the one revenue event.
     *
     * @param array{visitor_id?: string, session_id?: string, landing_path?: string, referrer?: string, utm_source?: string, utm_medium?: string, utm_campaign?: string, channel?: string} $attribution
     * @param list<array{product_id: string|null, variant_id: string|null, quantity: int, total: int}> $items
     */
    public function recordPurchase(Website $website, string $orderId, int $revenue, string $currency, array $attribution, array $items, string $environment = 'production'): void
    {
        if (!$this->settings->isCollecting($website)) {
            return;
        }
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $day = $now->format('Y-m-d');
        $sessionId = is_string($attribution['session_id'] ?? null) && preg_match('/^s_[a-f0-9]{40}$/', $attribution['session_id']) === 1 ? $attribution['session_id'] : 'o_' . substr(hash('sha256', $orderId), 0, 40);
        $visitorId = is_string($attribution['visitor_id'] ?? null) && preg_match('/^[hv]_[a-f0-9]{40}$/', $attribution['visitor_id']) === 1 ? $attribution['visitor_id'] : 'o_' . substr(hash('sha256', $orderId), 0, 40);
        $session = $this->repository->session($sessionId);
        $iso = $now->format('Y-m-d\TH:i:s.uP');
        $base = [
            'website_id' => $website->id,
            'environment' => $session['environment'] ?? $environment,
            'day' => $day,
            'occurred_at' => $iso,
            'received_at' => $iso,
            'visitor_id' => $visitorId,
            'session_id' => $sessionId,
            'path' => $session['exit_path'] ?? ($attribution['landing_path'] ?? '/'),
            'page_id' => null,
            'title' => null,
            'referrer' => null,
            'referrer_host' => $session['referrer_host'] ?? null,
            'channel' => $session['channel'] ?? ($attribution['channel'] ?? null),
            'utm_source' => $session['utm_source'] ?? ($attribution['utm_source'] ?? null),
            'utm_medium' => $session['utm_medium'] ?? ($attribution['utm_medium'] ?? null),
            'utm_campaign' => $session['utm_campaign'] ?? ($attribution['utm_campaign'] ?? null),
            'utm_term' => null,
            'utm_content' => null,
            'browser' => $session['browser'] ?? null,
            'os' => $session['os'] ?? null,
            'device' => $session['device'] ?? null,
            'viewport_w' => null,
            'viewport_h' => null,
            'language' => $session['language'] ?? null,
            'country' => $session['country'] ?? null,
            'node_id' => null,
            'component' => null,
            'target' => $orderId,
            'x_rel' => null,
            'y_rel' => null,
            'goal_id' => null,
            'variant_id' => null,
            'product_id' => null,
            'value' => null,
            'revenue' => null,
            'props_json' => null,
        ];
        $rows = [['type' => 'commerce', 'name' => 'purchase', 'revenue' => $revenue, 'value' => count($items), 'props_json' => ['currency' => $currency, 'order_id' => $orderId]] + $base];
        foreach ($items as $item) {
            $rows[] = ['type' => 'commerce', 'name' => 'purchase_item', 'product_id' => $item['product_id'], 'variant_id' => $item['variant_id'], 'value' => $item['quantity'], 'revenue' => $item['total'], 'props_json' => ['order_id' => $orderId]] + $base;
        }
        foreach ($this->goals->goals($website->id, true) as $goal) {
            if ($goal['type'] === 'purchase' && !$this->repository->sessionHasGoal($sessionId, $goal['id'])) {
                $rows[] = ['type' => 'goal', 'name' => mb_substr($goal['name'], 0, 80), 'goal_id' => $goal['id'], 'value' => $goal['value'] ?? $revenue] + $base;
                $this->eventBus?->emit(WebAnalyticsEvents::GOAL_COMPLETED, $this->eventPayload(['website_id' => $website->id, 'goal' => ['id' => $goal['id'], 'name' => $goal['name'], 'type' => 'purchase', 'value' => $goal['value'] ?? $revenue], 'session_id' => $sessionId, 'order_id' => $orderId, 'environment' => $base['environment']], EventContext::system(['source' => 'analytics']), $goal['id'], 'goal'), EventContext::system(['source' => 'analytics']));
            }
        }
        $this->repository->insertEvents($rows);
        $this->repository->upsertSession($sessionId, [
            'website_id' => $website->id, 'environment' => $base['environment'], 'day' => $day, 'visitor_id' => $visitorId, 'started_at' => $iso,
            'landing_path' => $base['path'], 'landing_page_id' => null, 'referrer_host' => $base['referrer_host'], 'channel' => $base['channel'] ?? 'direct',
            'utm_source' => $base['utm_source'], 'utm_medium' => $base['utm_medium'], 'utm_campaign' => $base['utm_campaign'],
            'browser' => $base['browser'], 'os' => $base['os'], 'device' => $base['device'], 'language' => $base['language'], 'country' => $base['country'],
        ], 0, 1, null, $now->format(\DateTimeInterface::ATOM), null, true, true, 1, $revenue);
        $this->repository->markDayDirty($website->id, $base['environment'], $day);
        if ($session !== null && $session['day'] !== $day) {
            $this->repository->markDayDirty($website->id, $base['environment'], (string) $session['day']);
        }
    }

    /**
     * A refund, as the order service confirmed it: revenue given back, on
     * the session the order was attributed to.
     *
     * @param array<string, mixed> $attribution
     */
    public function recordRefund(Website $website, string $orderId, string $refundId, int $amount, string $currency, array $attribution): void
    {
        if ($amount <= 0 || !$this->settings->isCollecting($website)) {
            return;
        }
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $day = $now->format('Y-m-d');
        $sessionId = is_string($attribution['session_id'] ?? null) && preg_match('/^s_[a-f0-9]{40}$/', $attribution['session_id']) === 1 ? $attribution['session_id'] : 'o_' . substr(hash('sha256', $orderId), 0, 40);
        $session = $this->repository->session($sessionId);
        $iso = $now->format('Y-m-d\TH:i:s.uP');
        $this->repository->insertEvents([[
            'website_id' => $website->id,
            'environment' => $session['environment'] ?? 'production',
            'day' => $day,
            'occurred_at' => $iso,
            'received_at' => $iso,
            'visitor_id' => $session['visitor_id'] ?? ('o_' . substr(hash('sha256', $orderId), 0, 40)),
            'session_id' => $sessionId,
            'type' => 'commerce',
            'name' => 'refund',
            'path' => $session['exit_path'] ?? '/',
            'channel' => $session['channel'] ?? null,
            'utm_source' => $session['utm_source'] ?? null,
            'utm_medium' => $session['utm_medium'] ?? null,
            'utm_campaign' => $session['utm_campaign'] ?? null,
            'referrer_host' => $session['referrer_host'] ?? null,
            'browser' => $session['browser'] ?? null,
            'os' => $session['os'] ?? null,
            'device' => $session['device'] ?? null,
            'language' => $session['language'] ?? null,
            'country' => $session['country'] ?? null,
            'target' => $orderId,
            'revenue' => -$amount,
            'props_json' => ['currency' => $currency, 'order_id' => $orderId, 'refund_id' => $refundId],
        ]]);
        if ($session !== null) {
            $this->repository->pdo()->prepare('UPDATE web_analytics_sessions SET revenue = revenue - :amount WHERE id = :id')->execute(['amount' => $amount, 'id' => $sessionId]);
            $this->repository->markDayDirty($website->id, (string) $session['environment'], (string) $session['day']);
        }
        $this->repository->markDayDirty($website->id, $session['environment'] ?? 'production', $day);
    }

    // ── Normalisation ────────────────────────────────────────────

    /** @return array{analytics: bool, behavior: bool, replay: bool} */
    public static function consentFrom(mixed $raw): array
    {
        $consent = ['analytics' => false, 'behavior' => false, 'replay' => false];
        if (is_array($raw)) {
            foreach ($consent as $key => $_) {
                $consent[$key] = filter_var($raw[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
            }
        }

        return $consent;
    }

    private function withinSiteBudget(string $websiteId): bool
    {
        if ($this->cache === null) {
            return true;
        }
        $key = 'web.analytics.budget:' . $websiteId . ':' . intdiv(time(), 60);
        try {
            $count = (int) $this->cache->get($key, 0);
            if ($count >= self::SITE_LIMIT_PER_MINUTE) {
                return false;
            }
            $this->cache->set($key, $count + 1, 120);
        } catch (\Throwable) {
            return true;
        }

        return true;
    }

    private static function name(string $type, string $raw): ?string
    {
        $raw = trim($raw);
        switch ($type) {
            case 'pageview':
                return 'pageview';
            case 'behavior':
                return in_array($raw, self::BEHAVIOR_NAMES, true) ? $raw : null;
            case 'form':
                return in_array($raw, self::FORM_NAMES, true) ? $raw : null;
            case 'commerce':
                return in_array($raw, self::COMMERCE_NAMES, true) ? $raw : null;
            case 'error':
                return 'error';
            default:
                return preg_match('/^[a-z0-9][a-z0-9_.:\-]{0,79}$/i', $raw) === 1 ? $raw : null;
        }
    }

    public static function path(string $raw): string
    {
        $path = wp_parse_url($raw, PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? $path : '/';
        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }
        $path = (string) preg_replace('~/index\.html?$~', '/', $path);
        $path = (string) preg_replace('~/{2,}~', '/', $path);
        if (strlen($path) > 1) {
            $path = rtrim($path, '/') ?: '/';
        }

        return mb_substr($path, 0, 512);
    }

    /** @param list<mixed> $patterns */
    private static function excluded(string $path, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (is_string($pattern) && $pattern !== '' && GoalRepository::pathMatches($pattern, $path)) {
                return true;
            }
        }

        return false;
    }

    /** @return array{source: string|null, medium: string|null, campaign: string|null, term: string|null, content: string|null} */
    private static function utm(mixed $raw): array
    {
        $utm = ['source' => null, 'medium' => null, 'campaign' => null, 'term' => null, 'content' => null];
        if (is_array($raw)) {
            foreach ($utm as $key => $_) {
                $utm[$key] = self::bounded($raw[$key] ?? null, $key === 'source' || $key === 'medium' ? 120 : 160);
            }
        }

        return $utm;
    }

    /** @return array<string, scalar> */
    private static function props(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }
        $props = [];
        foreach ($raw as $key => $value) {
            if (!is_string($key) || preg_match('/^[a-z0-9_]{1,40}$/i', $key) !== 1) {
                continue;
            }
            if (is_bool($value) || is_int($value) || is_float($value)) {
                $props[$key] = $value;
            } elseif (is_string($value)) {
                $props[$key] = mb_substr($value, 0, 200);
            }
            if (count($props) >= 20) {
                break;
            }
        }

        return $props;
    }

    private static function bounded(mixed $value, int $max): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }
        $text = trim((string) $value);
        $text = (string) preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f]/', '', $text);

        return $text === '' ? null : mb_substr($text, 0, $max);
    }

    private static function identifier(mixed $value, int $max = 191): ?string
    {
        if (!is_string($value) || $value === '' || strlen($value) > $max || preg_match('/^[A-Za-z0-9_.\-]+$/', $value) !== 1) {
            return null;
        }

        return $value;
    }

    private static function clamp(mixed $value, int $min, int $max): ?int
    {
        if (!is_numeric($value)) {
            return null;
        }

        return max($min, min($max, (int) $value));
    }

    private static function language(string $fromRuntime, string $acceptLanguage): string
    {
        $candidate = $fromRuntime !== '' ? $fromRuntime : trim(explode(',', $acceptLanguage)[0] ?? '');
        $candidate = trim(explode(';', $candidate)[0]);

        return preg_match('/^[a-z]{2,3}(-[A-Za-z0-9]{2,8})?$/i', $candidate) === 1 ? mb_substr($candidate, 0, 16) : 'und';
    }

    /** A country from a proxy header when there is one, else the coarse guess a time zone allows. */
    public static function country(?string $header, ?string $timezone): ?string
    {
        if (is_string($header) && preg_match('/^[A-Za-z]{2}$/', trim($header)) === 1 && strtoupper(trim($header)) !== 'XX' && strtoupper(trim($header)) !== 'T1') {
            return strtoupper(trim($header));
        }
        if (!is_string($timezone) || $timezone === '') {
            return null;
        }
        $map = [
            'Europe/Berlin' => 'DE', 'Europe/Vienna' => 'AT', 'Europe/Zurich' => 'CH', 'Europe/Paris' => 'FR', 'Europe/London' => 'GB', 'Europe/Dublin' => 'IE',
            'Europe/Madrid' => 'ES', 'Europe/Rome' => 'IT', 'Europe/Amsterdam' => 'NL', 'Europe/Brussels' => 'BE', 'Europe/Lisbon' => 'PT', 'Europe/Warsaw' => 'PL',
            'Europe/Prague' => 'CZ', 'Europe/Budapest' => 'HU', 'Europe/Stockholm' => 'SE', 'Europe/Oslo' => 'NO', 'Europe/Copenhagen' => 'DK', 'Europe/Helsinki' => 'FI',
            'Europe/Athens' => 'GR', 'Europe/Istanbul' => 'TR', 'Europe/Kiev' => 'UA', 'Europe/Kyiv' => 'UA', 'Europe/Moscow' => 'RU', 'Europe/Luxembourg' => 'LU',
            'Europe/Bratislava' => 'SK', 'Europe/Ljubljana' => 'SI', 'Europe/Zagreb' => 'HR', 'Europe/Bucharest' => 'RO', 'Europe/Sofia' => 'BG', 'Europe/Belgrade' => 'RS',
            'America/New_York' => 'US', 'America/Chicago' => 'US', 'America/Denver' => 'US', 'America/Los_Angeles' => 'US', 'America/Phoenix' => 'US', 'America/Anchorage' => 'US', 'Pacific/Honolulu' => 'US',
            'America/Toronto' => 'CA', 'America/Vancouver' => 'CA', 'America/Edmonton' => 'CA', 'America/Winnipeg' => 'CA', 'America/Halifax' => 'CA',
            'America/Mexico_City' => 'MX', 'America/Sao_Paulo' => 'BR', 'America/Argentina/Buenos_Aires' => 'AR', 'America/Bogota' => 'CO', 'America/Santiago' => 'CL', 'America/Lima' => 'PE',
            'Asia/Tokyo' => 'JP', 'Asia/Seoul' => 'KR', 'Asia/Shanghai' => 'CN', 'Asia/Hong_Kong' => 'HK', 'Asia/Singapore' => 'SG', 'Asia/Kolkata' => 'IN', 'Asia/Calcutta' => 'IN',
            'Asia/Dubai' => 'AE', 'Asia/Jerusalem' => 'IL', 'Asia/Bangkok' => 'TH', 'Asia/Jakarta' => 'ID', 'Asia/Manila' => 'PH', 'Asia/Taipei' => 'TW', 'Asia/Karachi' => 'PK',
            'Australia/Sydney' => 'AU', 'Australia/Melbourne' => 'AU', 'Australia/Brisbane' => 'AU', 'Australia/Perth' => 'AU', 'Pacific/Auckland' => 'NZ',
            'Africa/Johannesburg' => 'ZA', 'Africa/Cairo' => 'EG', 'Africa/Lagos' => 'NG', 'Africa/Nairobi' => 'KE', 'Africa/Casablanca' => 'MA',
        ];

        return $map[$timezone] ?? null;
    }

    /** @param array<string, mixed> $session */
    private static function elapsed(array $session, \DateTimeImmutable $now): ?int
    {
        try {
            $started = new \DateTimeImmutable((string) $session['started_at']);
        } catch (\Throwable) {
            return null;
        }
        $seconds = $now->getTimestamp() - $started->getTimestamp();

        return $seconds > self::SESSION_TIMEOUT_SECONDS * 8 ? null : max(0, min(self::MAX_DURATION_SECONDS, $seconds));
    }
}
