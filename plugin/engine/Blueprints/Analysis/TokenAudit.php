<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Analysis;

use NCanvas\Engine\Blueprints\Creation\CreationPlan;
use NCanvas\Engine\Domain\WebThemeDefinition;
use NCanvas\Engine\Services\WebThemeCompiler;
use NCanvas\Engine\Tailwind\TailwindParser;

/**
 * Finds the class tokens of a plan that produce no CSS.
 *
 * The module's Tailwind compiler skips what its grammar does not know,
 * silently: a misspelt utility, a variant it has no rule for, a token whose
 * theme variable does not exist, or a text style (`nc-text-<name>`) the
 * theme does not define all render as nothing at all. So every class list
 * a plan carries is parsed with the plan's own theme — every node of every
 * master in its document and in each tone variant (the resolver sets a
 * variant's `node_overrides` classes over the node's own, so a page in that
 * tone draws both: the document's tokens are audited once, the variant's
 * where it writes them), plus the class recipes a menu node passes to its
 * links and submenus — and whatever stays unknown is reported. Text styles
 * are compiled from the theme, not by Tailwind: the
 * theme draws each style for its bare class `nc-text-<name>` and nothing
 * else ({@see WebThemeCompiler}), so that class counts as known exactly when
 * the theme has the style, and a text style behind a variant
 * (`md:nc-text-display-xl`) draws nothing and is reported like any other
 * unknown token (the theme itself cannot hold a text style that points at a
 * missing token: {@see WebThemeDefinition} refuses it).
 *
 * What the parser knows but the compiler draws wrongly (such as
 * `text-[var(…)]`) is not this audit's to find. A clean plan reports nothing. Pure: the plan is never
 * changed.
 */
final class TokenAudit
{
    /** Node props that hold class lists beside `classes`. */
    private const CLASS_PROPS = ['menu_link_class', 'menu_sublink_class', 'menu_submenu_class'];

    /**
     * Every class token of every master (all tone variants) the parser does
     * not know and the theme's text styles do not name.
     *
     * @return array<string, list<string>> where (`<component>`, or `<component>#<variant>` for a tone variant) → the unknown tokens, sorted
     */
    public static function unknown(CreationPlan $plan): array
    {
        $data = $plan->toArray();
        $definition = (array) ($data['theme']['definition'] ?? []);
        $parser = new TailwindParser(WebThemeDefinition::fromArray($definition)->toTailwindTheme());
        $styles = (array) ($definition['text_styles'] ?? []);
        $found = [];

        foreach ((array) ($data['components'] ?? []) as $component) {
            if (!is_array($component)) {
                continue;
            }
            $key = (string) ($component['key'] ?? '');
            $root = $component['definition']['document']['root'] ?? null;
            if (!is_array($root)) {
                continue;
            }
            $variants = [['id' => 'default', 'node_overrides' => []]];
            foreach ((array) ($component['definition']['variants'] ?? []) as $variant) {
                if (is_array($variant) && ($variant['id'] ?? 'default') !== 'default') {
                    $variants[] = $variant;
                }
            }
            foreach ($variants as $variant) {
                $id = (string) ($variant['id'] ?? 'default');
                $tokens = [];
                self::walk($root, (array) ($variant['node_overrides'] ?? []), $id !== 'default', $parser, $styles, $tokens);
                if ($tokens !== []) {
                    $where = $id === 'default' ? $key : $key . '#' . $id;
                    $found[$where] = array_merge($found[$where] ?? [], array_keys($tokens));
                }
            }
        }

        foreach ($found as $where => $list) {
            $list = array_values(array_unique($list));
            sort($list, SORT_STRING);
            $found[$where] = $list;
        }
        ksort($found, SORT_STRING);

        return $found;
    }

    /**
     * Whether a class token produces CSS under this parser and these text styles.
     *
     * @param array<string, mixed> $textStyles the theme's text styles by name
     */
    public static function known(string $token, TailwindParser $parser, array $textStyles): bool
    {
        if ($parser->parse($token)->known) {
            return true;
        }
        if (!str_starts_with($token, 'nc-text-')) {
            return false;
        }
        foreach (array_keys($textStyles) as $name) {
            if (self::styleClass((string) $name) === $token) {
                return true;
            }
        }

        return false;
    }

    /**
     * The class the theme draws a text style for: `nc-text-<name>`, with the
     * dots and underscores a style name may hold as hyphens — the selector
     * {@see WebThemeCompiler} writes (besides `[data-text-style]`), bare,
     * never behind a variant.
     */
    public static function styleClass(string $name): string
    {
        return 'nc-text-' . str_replace(['.', '_'], '-', $name);
    }

    /**
     * @param array<string, mixed> $node
     * @param array<string, mixed> $overrides
     * @param bool $variant whether this walk audits a tone variant (its overrides only)
     * @param array<string, mixed> $styles
     * @param array<string, true> $tokens
     */
    private static function walk(array $node, array $overrides, bool $variant, TailwindParser $parser, array $styles, array &$tokens): void
    {
        // A tone variant is audited for what it overrides; the rest is the document's, audited once.
        $override = is_array($overrides[(string) ($node['id'] ?? '')] ?? null) ? $overrides[(string) $node['id']] : [];
        $lists = [];
        $classes = $variant ? ($override['classes'] ?? null) : ($node['classes'] ?? null);
        if (is_string($classes)) {
            $lists[] = $classes;
        }
        foreach (self::CLASS_PROPS as $prop) {
            $value = $variant ? ($override['props'][$prop] ?? null) : ($node['props'][$prop] ?? null);
            if (is_string($value)) {
                $lists[] = $value;
            }
        }
        foreach ($lists as $list) {
            foreach (preg_split('/\s+/', trim($list)) ?: [] as $token) {
                if ($token !== '' && !self::known($token, $parser, $styles)) {
                    $tokens[$token] = true;
                }
            }
        }
        foreach ((array) ($node['children'] ?? []) as $child) {
            if (is_array($child)) {
                self::walk($child, $overrides, $variant, $parser, $styles, $tokens);
            }
        }
    }
}
