<?php

declare(strict_types=1);

namespace NCanvas;

/** What WordPress and its plugins render inside a designed page: the `wordpress` element, and shortcodes in any text. */
final class WordPressElement
{
    public const KINDS = ['html', 'post', 'comments', 'sidebar', 'product-form'];

    /** What happens to shortcodes: visitors get their result, previews their name unless asked otherwise, the readable copy keeps them. */
    public const RUN = 'run';
    public const NAME = 'name';
    public const KEEP = 'keep';

    private static string $shortcodes = self::RUN;

    /** Whether a preview runs shortcodes, and so needs the styles and scripts of their plugins. */
    private static bool $previewRuns = false;

    /**
     * @template T
     * @param \Closure(): T $render
     * @return T
     */
    public static function withShortcodes(string $mode, \Closure $render): mixed
    {
        $before = self::$shortcodes;
        self::$shortcodes = $mode;
        try {
            return $render();
        } finally {
            self::$shortcodes = $before;
        }
    }

    /**
     * A preview asked for over REST, by default without running shortcodes.
     *
     * @template T
     * @param \Closure(): T $render
     * @return T
     */
    public static function preview(bool $run, ?int $postId, \Closure $render): mixed
    {
        if (!$run) {
            return self::withShortcodes(self::NAME, $render);
        }
        $post = $postId !== null ? get_post($postId) : null;
        if ($post !== null) {
            // Many shortcodes ask which post they are in.
            $GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
            setup_postdata($post);
        }
        self::$previewRuns = true;
        try {
            return self::withShortcodes(self::RUN, $render);
        } finally {
            self::$previewRuns = false;
            wp_reset_postdata();
        }
    }

    /** Adds what the shortcodes of a preview have enqueued. A page for visitors gets that from `wp_head()` and `wp_footer()`. */
    public static function withAssets(string $document): string
    {
        if (!self::$previewRuns) {
            return $document;
        }
        do_action('wp_enqueue_scripts'); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
        Front::dropTheme();
        $head = self::capture(static function (): void {
            wp_print_styles();
            wp_print_head_scripts();
        });
        $footer = self::capture(static function (): void {
            wp_script_modules()->print_import_map();
            wp_script_modules()->print_enqueued_script_modules();
            // Since WordPress 6.7.
            if (method_exists(wp_script_modules(), 'print_script_module_data')) {
                wp_script_modules()->print_script_module_data();
            }
            wp_print_footer_scripts();
        });
        $style = (int) strpos($document, '<style data-ncanvas-document>');
        $end = (int) strrpos($document, '</body>');

        return substr($document, 0, $style) . $head . substr($document, $style, $end - $style) . $footer . substr($document, $end);
    }

    /** Text somebody typed on a page, as HTML with its shortcodes. */
    public static function text(string $text): string
    {
        $html = '';
        $rest = $text;
        while (str_contains($rest, '[') && preg_match('/' . get_shortcode_regex() . '/', $rest, $m, PREG_OFFSET_CAPTURE) === 1) {
            $html .= htmlspecialchars(substr($rest, 0, $m[0][1]), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . self::shortcode($m[0][0]);
            $rest = substr($rest, $m[0][1] + strlen($m[0][0]));
        }

        return $html . htmlspecialchars($rest, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function shortcode(string $code): string
    {
        return match (self::$shortcodes) {
            self::RUN => do_shortcode(wp_kses_post($code)),
            self::NAME => '<span data-ncanvas-shortcode style="display:inline-block;max-width:100%;overflow-wrap:anywhere;font:500 13px/1.6 ui-monospace,monospace;letter-spacing:0;text-transform:none;padding:0 .5em;border:1px dashed;border-radius:4px;opacity:.75">' . htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</span>',
            default => htmlspecialchars($code, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        };
    }

    public static function render(string $kind, string $code): string
    {
        return match ($kind) {
            'html' => self::html($code),
            'post' => self::post(),
            'comments' => self::comments(),
            'sidebar' => self::capture(static fn (): mixed => dynamic_sidebar($code)),
            'product-form' => self::productForm(),
            default => '',
        };
    }

    /**
     * Text, blocks, shortcodes and embeds, the way WordPress renders post content.
     * Filtered at every rendering, because the text may come from a binding.
     */
    private static function html(string $code): string
    {
        global $wp_embed;
        $allowed = wp_kses_allowed_html('post');
        $allowed['iframe'] = array_fill_keys(['src', 'title', 'width', 'height', 'allow', 'allowfullscreen', 'loading', 'referrerpolicy', 'frameborder', 'class', 'style'], true);
        $html = wp_kses($code, $allowed);
        if (self::$shortcodes === self::NAME) {
            $html = (string) preg_replace_callback('/' . get_shortcode_regex() . '/', static fn (array $m): string => self::shortcode($m[0]), $html);
        }
        $run = self::$shortcodes === self::RUN;
        $html = $wp_embed->autoembed($run ? $wp_embed->run_shortcode($html) : $html);
        $html = has_blocks($html) ? do_blocks($html) : wpautop($html);

        return wp_filter_content_tags($run ? do_shortcode(shortcode_unautop($html)) : $html);
    }

    private static function post(): string
    {
        $post = get_post();
        if (!$post instanceof \WP_Post) {
            return '';
        }

        return post_password_required($post) ? get_the_password_form($post) : (string) apply_filters('the_content', get_the_content(null, false, $post)); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- WordPress' own filter.
    }

    private static function comments(): string
    {
        $post = get_post();
        if (!$post instanceof \WP_Post || post_password_required($post) || (!comments_open($post) && (int) $post->comment_count === 0)) {
            return '';
        }

        return self::capture(static function () use ($post): void {
            $comments = get_comments(['post_id' => $post->ID, 'status' => 'approve', 'order' => 'ASC', 'include_unapproved' => array_filter([get_current_user_id(), wp_get_unapproved_comment_author_email()])]);
            if ($comments !== []) {
                echo '<ol class="comment-list">';
                wp_list_comments(['style' => 'ol', 'avatar_size' => 48], $comments);
                echo '</ol>';
            }
            comment_form([], $post);
        });
    }

    private static function productForm(): string
    {
        $product = function_exists('wc_get_product') ? wc_get_product(get_the_ID()) : null;
        if (!$product) {
            return '';
        }

        return self::capture(static function () use ($product): void {
            $GLOBALS['product'] = $product; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- WooCommerce's templates read it.
            woocommerce_output_all_notices();
            woocommerce_template_single_add_to_cart();
        });
    }

    private static function capture(\Closure $print): string
    {
        ob_start();
        try {
            $print();
        } finally {
            $html = (string) ob_get_clean();
        }

        return $html;
    }
}
