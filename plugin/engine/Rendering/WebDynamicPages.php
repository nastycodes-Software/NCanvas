<?php

declare(strict_types=1);

namespace NCanvas\Engine\Rendering;

use NCanvas\Engine\Domain\Website;
use NCanvas\Engine\Domain\WebPage;

/**
 * The registry of dynamic page providers, asked by rendering, routing and
 * the sitemap alike. A page belongs to the first provider that claims it.
 */
final class WebDynamicPages
{
    /** @var list<DynamicPageProviderContract> */
    private array $providers = [];

    public function register(DynamicPageProviderContract $provider): void
    {
        $this->providers[] = $provider;
    }

    public function providerFor(Website $website, WebPage $page): ?DynamicPageProviderContract
    {
        foreach ($this->providers as $provider) {
            if ($provider->kindOf($website, $page) !== null) {
                return $provider;
            }
        }

        return null;
    }

    public function kindOf(Website $website, WebPage $page): ?string
    {
        return $this->providerFor($website, $page)?->kindOf($website, $page);
    }

    public function isDynamic(Website $website, WebPage $page): bool
    {
        return $this->providerFor($website, $page) !== null;
    }

    /** @return list<DynamicPageInstance> */
    public function instances(Website $website, WebPage $page, ?string $locale = null): array
    {
        return $this->providerFor($website, $page)?->instances($website, $page, $locale) ?? [];
    }

    public function find(Website $website, WebPage $page, string $slug, ?string $locale = null): ?DynamicPageInstance
    {
        return $this->providerFor($website, $page)?->find($website, $page, $slug, $locale);
    }

    public function sample(Website $website, WebPage $page, ?string $locale = null): ?DynamicPageInstance
    {
        return $this->providerFor($website, $page)?->sample($website, $page, $locale);
    }

    /**
     * Which page and which entity a root-relative, locale-less path names:
     * `/shop/product/blue-mug` is the product page for `blue-mug`.
     *
     * @param list<WebPage> $pages
     * @return array{page: WebPage, instance: DynamicPageInstance}|null
     */
    public function resolve(Website $website, array $pages, string $path, ?string $locale = null): ?array
    {
        $path = '/' . trim($path, '/');
        foreach ($pages as $page) {
            $provider = $this->providerFor($website, $page);
            if ($provider === null) {
                continue;
            }
            $base = '/' . trim((string) ($page->path ?? '/' . $page->slug), '/');
            if (str_contains($base, '{slug}')) {
                $pattern = '#^' . str_replace('\{slug\}', '([^/]+)', preg_quote($base, '#')) . '$#';
            } else {
                $pattern = '#^' . preg_quote($base === '/' ? '' : $base, '#') . '/([^/]+)$#';
            }
            if (preg_match($pattern, $path, $match) !== 1) {
                continue;
            }
            $instance = $provider->find($website, $page, rawurldecode($match[1]), $locale);
            if ($instance !== null) {
                return ['page' => $page, 'instance' => $instance];
            }
        }

        return null;
    }
}
