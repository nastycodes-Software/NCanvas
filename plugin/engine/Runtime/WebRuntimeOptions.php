<?php

declare(strict_types=1);

namespace NCanvas\Engine\Runtime;

use NCanvas\Engine\Analytics\AnalyticsSettingsService;
use NCanvas\Engine\Domain\WebPage;
use NCanvas\Engine\Domain\Website;
use NCanvas\Engine\Rendering\RuntimeOptionsProviderContract;

/**
 * Whether a rendered page carries the analytics runtime and the storefront
 * runtime, and what each is told.
 *
 * Both are decided per website — analytics switched on, shop enabled — and
 * both need the installation's runtime address to be of any use. A website
 * without that address renders without them rather than with a runtime that
 * would call nowhere; the deployment preflight names the gap.
 */
final class WebRuntimeOptions implements RuntimeOptionsProviderContract
{
    public function __construct(
        private readonly ?AnalyticsSettingsService $analytics = null,
    ) {
    }

    public function options(Website $website, WebPage $page, string $locale, string $runtimeContext, bool $published): array
    {
        $options = [];
        if ($runtimeContext === InteractionRuntime::CONTEXT_BUILDER) {
            return $options;
        }
        $analytics = $this->analyticsConfig($website, $page, $locale);
        if ($analytics !== null) {
            $options['analytics'] = $analytics;
        }

        return $options;
    }

    /** @return array<string, mixed>|null */
    public function analyticsConfig(Website $website, WebPage $page, string $locale): ?array
    {
        if ($this->analytics === null || !$this->analytics->isEnabled($website->id)) {
            return null;
        }
        $endpoint = rest_url('ncanvas/v1/collect/' . $website->runtimeKey);
        $settings = $this->analytics->forWebsite($website->id)['settings'];

        return [
            'endpoint' => $endpoint,
            'replay_src' => $endpoint . '/replay.js',
            'page' => $page->id,
            'locale' => $locale,
        ] + $settings->runtimeConfig();
    }
}
