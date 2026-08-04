<?php

declare(strict_types=1);

namespace NCanvas;

use NCanvas\Engine\Document\DocumentCloner;
use NCanvas\Engine\Document\PageDocument;
use NCanvas\Engine\Domain\WebPage;
use NCanvas\Engine\Repositories\WebPageDocumentRepositoryContract;
use NCanvas\Engine\Repositories\WebPageDocumentRevisionRepositoryContract;
use NCanvas\Engine\Repositories\WebPageRepositoryContract;
use NCanvas\Engine\Services\WebDocumentService;
use NCanvas\Engine\Services\WebPublishingService;
use NCanvas\Engine\Support\IdGenerator;

/** Keeps builder pages and WordPress posts the same page, whichever side changes. */
final class PageSync
{
    /** The post's own content, kept while the builder owns the page. */
    public const ORIGINAL_META = '_ncanvas_original';

    /** First line of a published page's content. Copies of the post keep it, which is how they find their design. */
    private const MARKER = '~^<!-- ncanvas:(page_\w+) -->\n?~';

    public static function register(): void
    {
        add_action('save_post', [self::class, 'saved'], 20, 2);
        add_action('transition_post_status', [self::class, 'transitioned'], 20, 3);
        add_action('trashed_post', [self::class, 'trashed']);
        add_action('untrashed_post', [self::class, 'untrashed'], 20);
        add_action('deleted_post', [self::class, 'deleted']);
        add_action('ncanvas_page_published', [self::class, 'published']);
        add_action('ncanvas_page_published_rollback', [self::class, 'published']);
        add_action('permalink_structure_changed', [self::class, 'mirrorAll']);
        add_action('update_option_page_on_front', [self::class, 'mirrorAll']);
        add_action('update_option_show_on_front', [self::class, 'mirrorAll']);
    }

    public static function saved(int $postId, \WP_Post $post): void
    {
        if (Pages::$writing || wp_is_post_revision($postId)) {
            return;
        }
        if (($pageId = Pages::pageId($postId)) !== null) {
            self::mirrorTree($pageId);
        } elseif (preg_match(self::MARKER, $post->post_content, $m) === 1) {
            self::copied($post, $m[1]);
        }
    }

    /** A translation (Versolect) or a duplicate starts with the published design of the page it was made from. */
    private static function copied(\WP_Post $post, string $sourceId): void
    {
        global $wpdb;
        $source = make(WebPageRepositoryContract::class)->findById($sourceId);
        $published = make(WebPageDocumentRepositoryContract::class)->findByPage($sourceId)['published_revision_id'] ?? null;
        $revision = is_string($published) ? make(WebPageDocumentRevisionRepositoryContract::class)->findById($published) : null;
        // A page in the trash has its row already.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- NCanvas' own tables have no WordPress API.
        if ($source === null || $revision === null || $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}ncanvas_pages WHERE post_id = %d", $post->ID)) !== null) {
            return;
        }
        self::adopt($post, $source, (new DocumentCloner(make(IdGenerator::class)))->clone(PageDocument::fromArray($revision->document))->toArray());
    }

    /** Publishing, scheduling or unpublishing in WordPress does the same in the builder. */
    public static function transitioned(string $new, string $old, \WP_Post $post): void
    {
        if (Pages::$writing || $new === $old || ($pageId = Pages::pageId($post->ID)) === null) {
            return;
        }
        $publishing = make(WebPublishingService::class);
        $live = ['publish', 'private'];
        try {
            if (in_array($new, $live, true)) {
                $publishing->publishPage(WORKSPACE, get_current_user_id(), WEBSITE, $pageId);
            } elseif (in_array($old, $live, true) && $new !== 'trash') {
                self::rows(static fn (): mixed => $publishing->unpublishPage(WORKSPACE, get_current_user_id(), WEBSITE, $pageId), $post->ID, $new);
            }
        } catch (\Throwable $e) {
            log('Page ' . $pageId . ' was not ' . ($new === 'publish' ? 'published' : 'unpublished') . ': ' . $e->getMessage());
        }
    }

    /** The builder knows drafts only; the status WordPress was asked for (pending, scheduled) is put back. */
    private static function rows(\Closure $change, int $postId, string $status): void
    {
        $change();
        if (get_post_status($postId) !== $status) {
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- wp_update_post() would start another status change; the cache is cleared below.
            $wpdb->update($wpdb->posts, ['post_status' => $status], ['ID' => $postId]);
            clean_post_cache($postId);
        }
    }

    public static function trashed(int $postId): void
    {
        self::setDeleted($postId, gmdate(DATE_ATOM));
    }

    public static function untrashed(int $postId): void
    {
        self::setDeleted($postId, null);
        if (($pageId = Pages::pageId($postId)) !== null) {
            make(WebPageRepositoryContract::class)->update($pageId, ['status' => 'draft']);
        }
    }

    private static function setDeleted(int $postId, ?string $at): void
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- NCanvas' own tables have no WordPress API.
        $wpdb->update($wpdb->prefix . 'ncanvas_pages', ['deleted_at' => $at], ['post_id' => $postId]);
        Pages::map(true);
    }

    public static function deleted(int $postId): void
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- NCanvas' own tables have no WordPress API.
        $pageId = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}ncanvas_pages WHERE post_id = %d", $postId));
        if ($pageId === null) {
            return;
        }
        foreach (['page_documents', 'page_document_revisions', 'publish_history'] as $table) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- NCanvas' own tables have no WordPress API.
            $wpdb->delete($wpdb->prefix . 'ncanvas_' . $table, ['page_id' => $pageId]);
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- NCanvas' own tables have no WordPress API.
        $wpdb->delete($wpdb->prefix . 'ncanvas_pages', ['id' => $pageId]);
        Pages::map(true);
    }

    public static function mirrorAll(): void
    {
        foreach (Pages::map(true) as $pageId) {
            make(WebPageRepositoryContract::class)->mirror($pageId);
        }
    }

    private static function mirrorTree(string $pageId): void
    {
        $pages = make(WebPageRepositoryContract::class);
        $before = $pages->findById($pageId)?->path;
        if ($pages->mirror($pageId)->path !== $before) {
            foreach ($pages->findByParent($pageId) as $child) {
                self::mirrorTree($child->id);
            }
        }
    }

    /**
     * What a published page says goes into its post, for the search, feeds,
     * excerpts and for the day the plugin is switched off.
     *
     * @param array<string, mixed> $payload
     */
    public static function published(array $payload): void
    {
        $pageId = (string) ($payload['page']['id'] ?? '');
        $postId = Pages::postId($pageId);
        $post = $postId !== null ? get_post($postId) : null;
        if ($post === null) {
            return;
        }
        if (get_post_meta($postId, Pages::FRONT_META, true)) {
            delete_post_meta($postId, Pages::FRONT_META);
            if (current_user_can('manage_options')) {
                update_option('page_on_front', $postId);
                update_option('show_on_front', 'page');
            }
            make(WebPageRepositoryContract::class)->mirror($pageId);
        }
        if (Templates::isTemplate($post)) {
            return;
        }
        if (!metadata_exists('post', $postId, self::ORIGINAL_META) && $post->post_content !== '' && preg_match(self::MARKER, $post->post_content) !== 1) {
            update_post_meta($postId, self::ORIGINAL_META, wp_slash($post->post_content));
        }
        $outer = Pages::$writing;
        Pages::$writing = true;
        wp_update_post(wp_slash(['ID' => $postId, 'post_content' => "<!-- ncanvas:{$pageId} -->\n" . self::plainContent($pageId)]));
        Pages::$writing = $outer;
    }

    /** The page as simple HTML: headings, paragraphs, lists, links and pictures. */
    public static function plainContent(string $pageId): string
    {
        // A shortcode stays one, so WordPress can still run it when NCanvas is gone.
        $html = WordPressElement::withShortcodes(WordPressElement::KEEP, static fn (): string => make(WebDocumentService::class)->renderPublishedPageHtml($pageId));
        $html = preg_match('~<main data-page-main>(.*)</main>~s', $html, $m) === 1 ? $m[1] : '';
        $html = (string) preg_replace('~<(script|style|svg|form|nav|header|footer|template|button)\b.*?</\1>~si', '', $html);
        // Elements that stood next to each other must not become one word.
        $html = wp_kses(str_replace('</', ' </', $html), [
            'h1' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [], 'p' => [], 'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [], 'br' => [],
            'strong' => [], 'em' => [], 'a' => ['href' => true], 'img' => ['src' => true, 'alt' => true, 'width' => true, 'height' => true],
            'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => [],
        ]);

        // Themes made for blocks do not limit pictures that are not in one.
        $html = str_replace('<img ', '<img style="max-width:100%;height:auto" ', $html);

        return trim((string) preg_replace(['/\s*\n\s*/', '/ {2,}/'], ["\n", ' '], $html));
    }

    /**
     * Open an existing post in the builder. Its content becomes one WordPress
     * element, so nothing is lost and nothing changes for visitors until the
     * page is published from the builder.
     *
     * @param array<string, mixed>|null $document the design to start with instead, with the settings of `$source`
     */
    public static function adopt(\WP_Post $post, ?WebPage $source = null, ?array $document = null): string
    {
        $existing = Pages::pageId($post->ID);
        if ($existing !== null) {
            return $existing;
        }
        $ids = make(IdGenerator::class);
        $now = gmdate(DATE_ATOM);
        $page = make(WebPageRepositoryContract::class)->create(new WebPage(
            id: $ids->generate('page'), websiteId: WEBSITE, workspaceId: WORKSPACE, parentId: null,
            title: $post->post_title, slug: $post->post_name, path: null, description: null, templateId: null, status: 'draft',
            position: $post->menu_order, seoTitle: $source?->seoTitle, seoDescription: $source?->seoDescription, seoMeta: $source->seoMeta ?? [], routingMeta: $source->routingMeta ?? [], publishedAt: null,
            metadata: [], createdAt: $now, updatedAt: $now, themeId: $source?->themeId, postId: $post->ID,
        ));
        if ($document === null) {
            $document = PageDocument::empty($ids->generate('node'))->toArray();
            $document['root']['children'] = trim($post->post_content) === '' ? [] : [[
                'id' => $ids->generate('node'), 'type' => 'component_instance',
                'props' => ['component_id' => 'component_wordpress_wp_html', 'variant_id' => 'default', 'public_props' => ['code' => $post->post_content], 'slots' => [], 'local_overrides' => []],
            ]];
        }
        make(WebPageDocumentRepositoryContract::class)->upsertForPage($page->id, WEBSITE, WORKSPACE, PageDocument::fromArray($document)->toArray(), 1);

        return $page->id;
    }

    /** Hand a page back to the WordPress editor, with the content it had before the builder. */
    public static function release(\WP_Post $post): void
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- NCanvas' own tables have no WordPress API.
        $wpdb->update($wpdb->prefix . 'ncanvas_pages', ['deleted_at' => gmdate(DATE_ATOM), 'post_id' => null], ['post_id' => $post->ID]);
        Pages::map(true);
        if (metadata_exists('post', $post->ID, self::ORIGINAL_META)) {
            wp_update_post(wp_slash(['ID' => $post->ID, 'post_content' => get_post_meta($post->ID, self::ORIGINAL_META, true)]));
            delete_post_meta($post->ID, self::ORIGINAL_META);
        } else {
            wp_update_post(wp_slash(['ID' => $post->ID, 'post_content' => preg_replace(self::MARKER, '', $post->post_content)]));
        }
    }
}
