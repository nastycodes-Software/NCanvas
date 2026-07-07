<?php

declare(strict_types=1);

namespace NCanvas\Engine\Rendering;

use NCanvas\Engine\Domain\Website;
use NCanvas\Engine\Domain\WebPage;

/**
 * Extra top-level scopes a page's bindings may read.
 *
 * `page.*` and `data.*` come from the Web module itself; a feature that
 * owns data of its own — the shop with its categories and its pages —
 * contributes its scope here, and the Builder canvas, the preview and the
 * published page all resolve against the same values.
 */
interface BindingScopeProviderContract
{
    /**
     * @return array<string, mixed> scope name => value, merged into the binding context
     */
    public function scope(Website $website, WebPage $page, ?string $locale, ?DynamicPageInstance $instance): array;
}
