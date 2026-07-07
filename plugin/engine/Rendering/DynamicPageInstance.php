<?php

declare(strict_types=1);

namespace NCanvas\Engine\Rendering;

/**
 * One rendering of a dynamic page: the page's document, filled in for one
 * entity — a product, a category, a collection.
 *
 * A dynamic page is an ordinary page that plays a role for a data source.
 * It is authored once, with bindings into the entity's scope, and rendered
 * once per entity under `<page path>/<entity slug>`. What the entity is
 * called, what it says about itself for search engines, and the scope its
 * bindings read are what this carries.
 */
final class DynamicPageInstance
{
    /**
     * @param string $kind the scope name the bindings read, e.g. `product`
     * @param array<string, mixed> $scope what goes into the binding context under `$kind`
     * @param array<string, mixed> $extra other scopes rendered alongside, e.g. a category's products
     * @param bool $listed whether the page belongs in the sitemap — a product
     *        that is reachable by its link but kept out of the catalogue is
     *        rendered, not advertised
     * @param array<string, mixed> $structuredData schema.org JSON-LD for the head (a product and its offer); empty = none
     */
    public function __construct(
        public readonly string $kind,
        public readonly string $slug,
        public readonly string $title,
        public readonly array $scope,
        public readonly ?string $description = null,
        public readonly ?string $seoTitle = null,
        public readonly ?string $seoDescription = null,
        public readonly ?string $image = null,
        public readonly ?string $updatedAt = null,
        public readonly array $extra = [],
        public readonly bool $listed = true,
        public readonly array $structuredData = [],
    ) {
    }

    /** The instance's path under its page. */
    public function path(string $pagePath): string
    {
        if (str_contains($pagePath, '{slug}')) {
            return str_replace('{slug}', $this->slug, $pagePath);
        }

        return rtrim($pagePath, '/') . '/' . $this->slug;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'kind' => $this->kind,
            'slug' => $this->slug,
            'title' => $this->title,
            'description' => $this->description,
            'updated_at' => $this->updatedAt,
        ];
    }
}
