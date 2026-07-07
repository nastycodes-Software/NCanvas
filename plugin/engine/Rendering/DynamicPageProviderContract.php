<?php

declare(strict_types=1);

namespace NCanvas\Engine\Rendering;

use NCanvas\Engine\Domain\Website;
use NCanvas\Engine\Domain\WebPage;

/**
 * A data source that turns one page into many.
 *
 * The Web module knows nothing about products; it knows that a page may
 * stand for a kind of entity, and asks the provider that claimed the page
 * which entities exist, which one a slug names, and which one the Builder
 * should show while the page is authored.
 */
interface DynamicPageProviderContract
{
    /** The scope name this page renders one of, or null when the page is not this provider's. */
    public function kindOf(Website $website, WebPage $page): ?string;

    /** @return list<DynamicPageInstance> every entity the page is rendered for */
    public function instances(Website $website, WebPage $page, ?string $locale): array;

    public function find(Website $website, WebPage $page, string $slug, ?string $locale): ?DynamicPageInstance;

    /** What the Builder canvas and a draft preview show: one real entity, or a placeholder. */
    public function sample(Website $website, WebPage $page, ?string $locale): ?DynamicPageInstance;
}
