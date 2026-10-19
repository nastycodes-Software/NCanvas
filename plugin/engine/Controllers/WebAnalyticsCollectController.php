<?php

declare(strict_types=1);

namespace NCanvas\Engine\Controllers;

use NCanvas\Framework\Http\Controllers\ApiController;
use NCanvas\Framework\Http\Message\Request;
use NCanvas\Framework\Http\Message\Response;
use NCanvas\Engine\Analytics\AnalyticsIngestService;
use NCanvas\Engine\Analytics\AnalyticsRetentionService;
use NCanvas\Engine\Analytics\ReplayService;
use NCanvas\Engine\Analytics\RollupService;
use NCanvas\Engine\Analytics\UserAgent;
use NCanvas\Engine\Runtime\WebsiteOrigins;

/**
 * Where a deployed page's analytics runtime posts.
 *
 * The body is JSON, sent as `text/plain` so a beacon needs no preflight.
 * The answer is always 204 and always fast: an unknown key, a foreign
 * origin, a robot, a refused event — none of them is told apart from the
 * outside, because a beacon nobody reads gains nothing from a reason and
 * an abuser gains a lot. Occasionally a request also does the housekeeping
 * a webspace has no cron for: roll up a dirty day, prune what expired.
 */
final class WebAnalyticsCollectController extends ApiController
{
    private const MAX_BODY_BYTES = 128 * 1024;
    private const MAX_REPLAY_BODY_BYTES = 640 * 1024;

    public function __construct(
        private readonly WebsiteOrigins $origins,
        private readonly AnalyticsIngestService $ingest,
        private readonly ReplayService $replays,
        private readonly RollupService $rollups,
        private readonly AnalyticsRetentionService $retention,
    ) {
    }

    public function collect(Request $request, string $key): Response
    {
        try {
            $website = $this->origins->websiteForKey($key);
            if ($website === null) {
                return $this->accepted();
            }
            $facts = $this->facts($request);
            if (!$this->originAllowed($website, $facts['origin'], $facts['referer'])) {
                return $this->accepted();
            }
            $batch = $this->body($request, self::MAX_BODY_BYTES);
            if ($batch === null) {
                return $this->accepted();
            }
            $this->ingest->ingest($website, $batch, $facts);
            $this->housekeeping();
        } catch (\Throwable $e) {
            \NCanvas\log('Analytics: collect failed: ' . $e->getMessage());
        }

        return $this->accepted();
    }

    public function replay(Request $request, string $key): Response
    {
        try {
            $website = $this->origins->websiteForKey($key);
            if ($website === null) {
                return $this->accepted();
            }
            $facts = $this->facts($request);
            if (!$this->originAllowed($website, $facts['origin'], $facts['referer'])) {
                return $this->accepted();
            }
            $payload = $this->body($request, self::MAX_REPLAY_BODY_BYTES);
            if ($payload === null) {
                return $this->accepted();
            }
            $agent = UserAgent::parse($facts['user_agent'], $facts['client_hint_mobile']);
            if ($agent['bot']) {
                return $this->accepted();
            }
            $visit = $this->ingest->visit($website, $facts, $payload, (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d'));
            $this->replays->store($website, $payload, [
                'visitor_id' => $visit['visitor_id'],
                'session_id' => $visit['session_id'],
                'environment' => $this->origins->environmentOf($website, $facts['origin'] ?? $facts['referer']),
                'device' => $agent['device'],
                'browser' => $agent['browser'],
                'country' => AnalyticsIngestService::country($facts['country_header'], is_string($payload['tz'] ?? null) ? $payload['tz'] : null),
            ]);
        } catch (\Throwable $e) {
            \NCanvas\log('Analytics: replay chunk failed: ' . $e->getMessage());
        }

        return $this->accepted();
    }

    /**
     * @return array{ip: string, user_agent: string, origin: string|null, referer: string|null, accept_language: string, client_hint_mobile: string|null, country_header: string|null}
     */
    private function facts(Request $request): array
    {
        $origin = trim($request->getHeaderLine('Origin'));
        $referer = trim($request->getHeaderLine('Referer'));
        $country = null;
        foreach (['CF-IPCountry', 'X-Geo-Country', 'X-Country-Code', 'X-Vercel-IP-Country', 'Fastly-Client-Country'] as $header) {
            $value = trim($request->getHeaderLine($header));
            if ($value !== '') {
                $country = $value;
                break;
            }
        }

        return [
            'ip' => (string) ($request->getServerParams()['REMOTE_ADDR'] ?? '0.0.0.0'),
            'user_agent' => mb_substr($request->getHeaderLine('User-Agent'), 0, 512),
            'origin' => $origin !== '' && $origin !== 'null' ? $origin : null,
            'referer' => $referer !== '' ? $referer : null,
            'accept_language' => $request->getHeaderLine('Accept-Language'),
            'client_hint_mobile' => $request->getHeaderLine('Sec-CH-UA-Mobile') !== '' ? $request->getHeaderLine('Sec-CH-UA-Mobile') : null,
            'country_header' => $country,
        ];
    }

    private function originAllowed(\NCanvas\Engine\Domain\Website $website, ?string $origin, ?string $referer): bool
    {
        if ($origin !== null) {
            return $this->origins->allows($website, $origin);
        }
        if ($referer !== null) {
            return $this->origins->allows($website, $referer);
        }

        // A beacon without either header is a browser under a strict
        // referrer policy: allowed, because the key alone is not worth
        // forging events for — the rate limits and bot filter still apply.
        return true;
    }

    /** @return array<string, mixed>|null */
    private function body(Request $request, int $maxBytes): ?array
    {
        $raw = (string) $request->getBody();
        if ($raw === '' || strlen($raw) > $maxBytes) {
            return null;
        }
        $decoded = json_decode($raw, true, 32);

        return is_array($decoded) ? $decoded : null;
    }

    /** One request in a few hundred rolls a dirty day and prunes; nothing waits on it more than a moment. */
    private function housekeeping(): void
    {
        if (random_int(1, 300) !== 1) {
            return;
        }
        try {
            $this->rollups->rollDirty(3);
            if (random_int(1, 20) === 1) {
                $this->retention->prune();
            }
        } catch (\Throwable $e) {
            \NCanvas\log('Analytics: housekeeping failed: ' . $e->getMessage());
        }
    }

    /**
     * The replay recorder, fetched by the analytics runtime once the visitor
     * consented. Served from here rather than shipped in every release, so a
     * fix reaches every site at once and a release carries nothing it may
     * never use. Any website's key serves it; the script is the same for all.
     */
    public function replayScript(Request $request, string $key): Response
    {
        if ($this->origins->websiteForKey($key) === null) {
            return Response::text('', 404)->withHeader('Cache-Control', 'no-store');
        }
        $script = \NCanvas\Engine\Runtime\AnalyticsRuntime::replayScript();

        return Response::text($script, 200)
            ->withHeader('Content-Type', 'application/javascript; charset=utf-8')
            ->withHeader('Cache-Control', 'public, max-age=3600')
            ->withHeader('ETag', '"' . substr(hash('sha256', $script), 0, 32) . '"');
    }

    private function accepted(): Response
    {
        return Response::text('', 204)->withHeader('Cache-Control', 'no-store');
    }
}
