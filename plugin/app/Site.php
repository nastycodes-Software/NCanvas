<?php

declare(strict_types=1);

namespace NCanvas;

use NCanvas\Engine\Domain\Website;
use NCanvas\Engine\Repositories\WebsiteRepositoryContract;

/** The one website: its row holds what only the builder knows, WordPress settings hold the rest. */
final class Site implements WebsiteRepositoryContract
{
    /** Engine column => WordPress option. */
    private const OPTIONS = ['name' => 'blogname', 'description' => 'blogdescription', 'seo_indexing' => 'blog_public'];

    public function __construct(private readonly WebsiteRepositoryContract $rows)
    {
    }

    /** The studio "creates" the website by describing the one that exists. */
    public function create(Website $website): Website
    {
        return $this->update(WEBSITE, array_filter([
            'name' => $website->name,
            'description' => $website->description,
            'logo_url' => $website->logoUrl,
            'favicon_url' => $website->faviconUrl,
            'default_language' => $website->defaultLanguage,
            'supported_languages_json' => $website->supportedLanguages,
            'seo_title' => $website->seoTitle,
            'seo_description' => $website->seoDescription,
            'metadata_json' => $website->metadata,
        ], static fn (mixed $value): bool => $value !== null));
    }

    public function update(string $id, array $data): Website
    {
        foreach (self::OPTIONS as $field => $option) {
            if (array_key_exists($field, $data) && current_user_can('manage_options')) {
                update_option($option, $field === 'seo_indexing' ? (int) (bool) $data[$field] : (string) $data[$field]);
            }
            unset($data[$field]);
        }
        unset($data['primary_domain'], $data['slug'], $data['status']);
        $this->rows->update(WEBSITE, $data);

        return $this->findById(WEBSITE) ?? throw new \RuntimeException('The website record is missing.');
    }

    public function delete(string $id): void
    {
        throw new \LogicException('The website is the WordPress site and cannot be deleted here.');
    }

    public function findById(string $id): ?Website
    {
        $row = $id === WEBSITE ? $this->rows->findById(WEBSITE) : null;
        if ($row === null) {
            return null;
        }
        $data = $row->toArray();
        $overlay = [
            'name' => wp_specialchars_decode((string) get_option('blogname'), ENT_QUOTES),
            'description' => wp_specialchars_decode((string) get_option('blogdescription'), ENT_QUOTES),
            'seo_indexing' => (bool) get_option('blog_public'),
            'favicon_url' => $data['favicon_url'] ?? (has_site_icon() ? site_path(get_site_icon_url()) : null),
            'primary_domain' => Plugin::origin(),
            'supported_languages_json' => $data['supported_languages'],
            'seo_meta_json' => $data['seo_meta'],
            'build_config_json' => $data['build_config'],
            'metadata_json' => $data['metadata'],
        ];
        // With Versolect every language has posts of its own, so a page is only ever in one language.
        if (function_exists('versolect_current_language')) {
            $language = Front::language() ?? versolect_current_language() ?? $data['default_language'];
            $overlay['default_language'] = $language;
            $overlay['supported_languages_json'] = [$language];
        }

        return Website::fromArray($overlay + $data);
    }

    public function findByWorkspace(string $workspaceId): array
    {
        return array_filter([$this->findById(WEBSITE)]);
    }

    public function search(string $workspaceId, string $query, int $limit = 25): array
    {
        return array_values(array_filter($this->findByWorkspace($workspaceId), static fn (Website $site): bool => stripos($site->name, $query) !== false));
    }

    public function recentlyEdited(string $workspaceId, int $limit): array
    {
        return $this->findByWorkspace($workspaceId);
    }

    public function countByWorkspace(string $workspaceId): int
    {
        return 1;
    }

    public function findBySlug(string $workspaceId, string $slug): ?Website
    {
        return null;
    }

    public function findByDomain(string $domain): ?Website
    {
        return null;
    }

    public function findByRuntimeKey(string $runtimeKey): ?Website
    {
        $site = $this->findById(WEBSITE);

        return $site?->runtimeKey !== null && hash_equals($site->runtimeKey, $runtimeKey) ? $site : null;
    }
}
