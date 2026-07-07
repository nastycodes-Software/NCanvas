<?php

declare(strict_types=1);

namespace NCanvas\Engine\Rendering;

use NCanvas\Engine\Domain\Website;
use NCanvas\Engine\Domain\WebPage;

/**
 * Render options a feature adds to every document of a website.
 *
 * The renderer emits a runtime when the options name it: `analytics` with
 * the collect endpoint and the website's policy. Who decides is here, outside
 * the renderer, so the renderer keeps knowing markup and nothing else.
 */
interface RuntimeOptionsProviderContract
{
    /** @return array<string, mixed> options merged into the renderer's */
    public function options(Website $website, WebPage $page, string $locale, string $runtimeContext, bool $published): array;
}
