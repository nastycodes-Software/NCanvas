<?php

declare(strict_types=1);

namespace NCanvas\Engine\Services;

use NCanvas\Engine\Domain\WebThemeDefinition;

final class WebThemeCompiler
{
    /** @return array{variables: string, fonts: string, rules: string, responsive: string, css: string} */
    public function compile(WebThemeDefinition $definition): array
    {
        $variables = $this->variables($definition);
        $fonts = $this->fonts($definition);
        $rules = '';
        $responsiveRules = [];

        foreach ($definition->globalRules as $rule) {
            $css = $this->selector($rule['selector']) . '{' . $this->declarations($rule['declarations']) . '}';
            if (isset($rule['breakpoint'])) {
                $responsiveRules[$rule['breakpoint']][] = $css;
            } else {
                $rules .= $css;
            }
        }

        // Text styles follow the global rules: a semantic-tag rule (`.nc-html-h3`)
        // and a text style (`.nc-text-menu-item`) share one level of specificity,
        // so source order decides — and an explicitly chosen text style is the
        // more deliberate of the two.
        $rules .= $this->textStyles($definition);

        $responsive = '';
        $breakpoints = $definition->breakpoints;
        arsort($breakpoints, SORT_NUMERIC);
        foreach ($breakpoints as $name => $width) {
            if (($responsiveRules[$name] ?? []) !== []) {
                $responsive .= '@media (max-width:' . $width . 'px){' . implode('', $responsiveRules[$name]) . '}';
            }
        }

        return [
            'variables' => $variables,
            'fonts' => $fonts,
            'rules' => $rules,
            'responsive' => $responsive,
            'css' => $fonts . $variables . $rules . $responsive,
        ];
    }

    private function variables(WebThemeDefinition $definition): string
    {
        if ($definition->tokens === []) return '';
        $declarations = [];
        foreach ($definition->tokens as $name => $token) {
            $declarations[] = $this->variableName($name) . ':' . $this->value($token['value']);
        }
        return ':root{' . implode(';', $declarations) . '}';
    }

    private function fonts(WebThemeDefinition $definition): string
    {
        $css = '';
        $seen = [];
        foreach ($definition->fontSources as $source) {
            if ($source['source'] !== 'url') continue;
            $key = implode('|', [$source['family'], $source['url'], $source['format'], $source['weight'], $source['style'], $source['display'], $source['unicode_range'] ?? '']);
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $family = str_replace(['\\', "'"], '', $source['family']);
            $unicodeRange = isset($source['unicode_range']) ? ';unicode-range:' . $source['unicode_range'] : '';
            $css .= "@font-face{font-family:'{$family}';src:url('{$source['url']}') format('{$source['format']}');font-weight:{$source['weight']};font-style:{$source['style']};font-display:{$source['display']}{$unicodeRange}}";
        }
        return $css;
    }

    private function textStyles(WebThemeDefinition $definition): string
    {
        $css = '';
        foreach ($definition->textStyles as $name => $declarations) {
            $selector = '.nc-text-' . str_replace(['.', '_'], '-', $name) . ',[data-text-style="' . $name . '"]';
            $css .= $selector . '{' . $this->declarations($declarations) . '}';
        }
        return $css;
    }

    /** @param array<string, mixed> $declarations */
    private function declarations(array $declarations): string
    {
        $parts = [];
        foreach ($declarations as $property => $value) $parts[] = $property . ':' . $this->value($value);
        return implode(';', $parts);
    }

    private function value(mixed $value): string
    {
        return is_array($value) ? 'var(' . $this->variableName($value['token']) . ')' : (string) $value;
    }

    /** @param array<string, mixed> $selector */
    private function selector(array $selector): string
    {
        $target = $selector['target'];
        $base = match ($target['type']) {
            'all_components' => '.nc-component',
            'component' => '.nc-component--' . $this->className((string) $target['component']),
            'semantic_tag' => $target['tag'] === 'body' ? 'body' : '.nc-html-' . $this->className((string) $target['tag']),
            default => throw new \LogicException('Validated theme selector has an unsupported target.'),
        };

        if (($target['type'] ?? null) !== 'semantic_tag' && isset($selector['semantic_tag'])) {
            $base .= ($selector['relation'] === 'direct' ? ' > ' : ' ') . '.nc-html-' . $this->className((string) $selector['semantic_tag']);
        } elseif (($target['type'] ?? null) !== 'semantic_tag' && ($selector['relation'] ?? 'self') !== 'self') {
            $base .= $selector['relation'] === 'direct' ? ' > .nc' : ' .nc';
        }
        if (isset($selector['part'])) $base .= '[data-part="' . $selector['part'] . '"]';
        if (isset($selector['role'])) $base .= '[role="' . $selector['role'] . '"]';
        if (isset($selector['attribute'])) {
            $base .= '[' . $selector['attribute']['name'];
            if (isset($selector['attribute']['value'])) $base .= '="' . $selector['attribute']['value'] . '"';
            $base .= ']';
        }
        $base .= match ($selector['position'] ?? 'none') {
            'first' => ':first-child',
            'last' => ':last-child',
            'nth' => ':nth-child(' . $selector['nth'] . ')',
            default => '',
        };
        if (($selector['state'] ?? 'none') !== 'none') $base .= ':' . $selector['state'];
        return $base;
    }

    private function className(string $value): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/i', '-', strtolower($value)), '-');
    }

    private function variableName(string $token): string
    {
        return '--nc-' . strtolower(str_replace(['.', '_'], '-', $token));
    }
}
