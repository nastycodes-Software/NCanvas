<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Blueprints\Signature;

use NCanvas\Engine\Blueprints\Kit\Node;

/**
 * Turns a section written as markup into the element tree of a Component.
 *
 * A Signature section is authored the way it is thought about: as HTML with
 * Tailwind classes. This parser knows a few extra attributes and nothing else:
 *
 * - `p="heading"`            the element's text is the public prop `heading`
 * - `p:src="image"`          the attribute `src` is the public prop `image`
 * - `if="secondary_label"`   shown only while that prop holds something
 * - `bind="data.business.x"` the text is bound (`bind:href="…"` an attribute)
 * - `ui="skip_link"`         fixed interface wording (`ui:aria-label="…"`)
 * - `menu="main"`            a website menu (`menu-link`, `menu-sub`, `menu-depth`)
 * - `slot="form"`            the slot a page places its form into
 * - `each-locale`            repeats over the page's languages
 *
 * A class starting with `~` is looked up in the section's class map, with any
 * variant in front of it kept: `md:~card`, `hover:~acc`. That is how one
 * layout reads as paper, slab or brand colour, and in every look's shapes.
 */
final class Markup
{
    private const VOID = ['img', 'br', 'hr', 'input', 'path', 'circle', 'rect', 'line'];

    /**
     * @param array<string, string> $classes the `~name` map
     * @param array<string, string> $content prop name → default text
     */
    public function __construct(
        private readonly Node $node,
        private readonly array $classes,
        private readonly array $content,
    ) {
    }

    /** @return array<string, mixed> the single root element of `$html` */
    public function parse(string $html): array
    {
        preg_match_all('/<!--.*?-->|<\/?[a-zA-Z][a-zA-Z0-9]*(?:\s+[a-zA-Z_:][-\w:.]*(?:\s*=\s*"[^"]*")?)*\s*\/?>|[^<]+/s', $html, $matches);
        $root = ['tag' => '#root', 'attrs' => [], 'children' => [], 'text' => ''];
        $stack = [&$root];
        foreach ($matches[0] as $token) {
            if (str_starts_with($token, '<!--')) {
                continue;
            }
            $top = count($stack) - 1;
            if ($token[0] !== '<') {
                $text = trim((string) preg_replace('/\s+/', ' ', $token));
                if ($text !== '') {
                    $stack[$top]['text'] = trim($stack[$top]['text'] . ' ' . html_entity_decode($text, ENT_QUOTES | ENT_HTML5));
                }
                continue;
            }
            if ($token[1] === '/') {
                $name = strtolower(trim(substr($token, 2, -1)));
                if ($stack[$top]['tag'] !== $name) {
                    throw new \LogicException("Section markup closes <{$name}> inside <{$stack[$top]['tag']}>.");
                }
                array_pop($stack);
                continue;
            }
            preg_match('/^<([a-zA-Z][a-zA-Z0-9]*)/', $token, $m);
            $tag = strtolower($m[1]);
            preg_match_all('/([a-zA-Z_:][-\w:.]*)(?:\s*=\s*"([^"]*)")?/', substr($token, strlen($m[0]), str_ends_with($token, '/>') ? -2 : -1), $pairs, PREG_SET_ORDER);
            $attrs = [];
            foreach ($pairs as $pair) {
                $attrs[$pair[1]] = $pair[2] ?? '';
            }
            $element = ['tag' => $tag, 'attrs' => $attrs, 'children' => [], 'text' => ''];
            $stack[$top]['children'][] = $element;
            if (!str_ends_with($token, '/>') && !in_array($tag, self::VOID, true)) {
                $last = array_key_last($stack[$top]['children']);
                $stack[] = &$stack[$top]['children'][$last];
            }
        }
        if (count($stack) !== 1 || count($root['children']) !== 1) {
            throw new \LogicException('Section markup needs exactly one closed root element.');
        }

        return $this->build($root['children'][0]);
    }

    /** @param array{tag: string, attrs: array<string, string>, children: list<array<string, mixed>>, text: string} $element @return array<string, mixed> */
    private function build(array $element): array
    {
        $id = $this->node->id();
        $children = array_map($this->build(...), $element['children']);
        $attrs = [];
        $text = $element['text'];
        $classes = '';
        $o = ['id' => $id];
        $props = [];
        foreach ($element['attrs'] as $name => $value) {
            if ($name === 'class') {
                $classes = $this->classes($value);
            } elseif ($name === 'p') {
                $props[] = [$value, 'text'];
                $text = $this->content[$value] ?? $text;
            } elseif (str_starts_with($name, 'p:')) {
                $target = substr($name, 2);
                $props[] = [$value, 'attributes.' . $target];
                $attrs[$target] = $this->content[$value] ?? '';
            } elseif ($name === 'if') {
                $o['when'] = ['prop' => $value, 'not_equals' => ''];
            } elseif ($name === 'unless') {
                $o['when'] = ['prop' => $value, 'equals' => ''];
            } elseif ($name === 'bind') {
                $o['bind']['text'] = $value;
            } elseif (str_starts_with($name, 'bind:')) {
                $o['bind']['attributes.' . substr($name, 5)] = $value;
                $attrs[substr($name, 5)] ??= $name === 'bind:href' ? '#' : '';
            } elseif ($name === 'ui') {
                $o['ui']['text'] = $value;
            } elseif (str_starts_with($name, 'ui:')) {
                $o['ui']['attributes.' . substr($name, 3)] = $value;
            } elseif ($name === 'menu') {
                $o['extra']['menu'] = $value;
                $o['extra']['menu_depth'] = (int) ($element['attrs']['menu-depth'] ?? 1);
                $o['extra']['menu_link_class'] = $this->classes($element['attrs']['menu-link'] ?? '');
                $o['extra']['menu_sublink_class'] = $this->classes($element['attrs']['menu-sublink'] ?? '');
                $o['extra']['menu_submenu'] = $element['attrs']['menu-sub'] ?? 'inline';
                $o['extra'] = array_filter($o['extra'], static fn (mixed $v): bool => $v !== '');
            } elseif ($name === 'slot') {
                $o['slot'] = [$value, ucfirst($value)];
            } elseif ($name === 'each-locale') {
                $o['bind'] = [
                    '$repeat' => ['source' => 'page.locales', 'as' => 'locale', 'key' => 'code'],
                    'text' => 'locale.label',
                    'attributes.href' => 'locale.url',
                    'attributes.hreflang' => 'locale.code',
                    'attributes.lang' => 'locale.code',
                    'attributes.data-nc-locale' => 'locale.code',
                ];
                $attrs += ['href' => '/', 'hreflang' => '', 'lang' => '', 'data-nc-locale' => ''];
            } elseif (!str_starts_with($name, 'menu-')) {
                $attrs[$name] = $value;
            }
        }
        if ($props !== []) {
            $o['prop'] = $props;
        }

        return $this->node->el($element['tag'], $classes, $attrs, $children, $text, $o);
    }

    private function classes(string $value): string
    {
        $out = [];
        foreach (preg_split('/\s+/', trim($value)) ?: [] as $token) {
            // `~` also occurs inside attribute variants (`reached~=s1`), so only a closing name counts.
            $at = preg_match('/~[a-z][a-z0-9-]*$/', $token) === 1 ? strrpos($token, '~') : false;
            if ($at === false) {
                $out[] = $token;
                continue;
            }
            $prefix = substr($token, 0, $at);
            $name = substr($token, $at + 1);
            if (!isset($this->classes[$name])) {
                throw new \LogicException("Unknown section class [~{$name}].");
            }
            foreach (preg_split('/\s+/', trim($this->classes[$name])) ?: [] as $class) {
                if ($class !== '') {
                    $out[] = $prefix . $class;
                }
            }
        }

        return implode(' ', array_values(array_unique(array_filter($out, static fn (string $c): bool => $c !== ''))));
    }
}
