<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Tailwind;

use NCanvas\Engine\Document\DocumentNode;

/**
 * Resolves a component node's presentation into Tailwind classes.
 *
 * Replaces the renderer's hand-written CSS declarations *and* the `.nc-btn` /
 * `.nc-list--*` base stylesheet. The rules live in
 * resources/tailwind/components.json so the PHP renderer and the builder canvas
 * read one definition instead of agreeing by hand.
 */
final class ComponentClasses
{
    private static ?self $instance = null;

    /** @var array<string, array<string, mixed>> */
    private readonly array $components;

    private TailwindParser $parser;

    private function __construct(?TailwindParser $parser = null)
    {
        $path = dirname(__DIR__, 2) . '/resources/tailwind/components.json';
        $raw = @file_get_contents($path);
        if ($raw === false) {
            throw new \RuntimeException(sprintf('Component class map missing: %s', $path));
        }
        /** @var array{components: array<string, array<string, mixed>>} $decoded */
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $this->components = $decoded['components'];
        $this->parser = $parser ?? new TailwindParser();
    }

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    /** Classes for a named sub-element of a component, e.g. `list.checkMarker`. */
    public function part(string $type, string $part): string
    {
        $parts = $this->components[$type]['parts'] ?? [];

        return is_array($parts) && is_string($parts[$part] ?? null) ? $parts[$part] : '';
    }

    /**
     * The component's own classes for this node, before the author's.
     *
     * Author classes are appended by the caller so that an authored utility
     * always wins the conflict against a component default.
     */
    public function forNode(DocumentNode $node): string
    {
        $definition = $this->components[$node->type] ?? null;
        if ($definition === null) {
            return '';
        }

        $classes = [];
        $base = $definition['base'] ?? '';
        if (is_string($base) && $base !== '') {
            $classes[] = $base;
        }

        /** @var list<array<string, mixed>> $rules */
        $rules = $definition['props'] ?? [];
        foreach ($rules as $rule) {
            $class = $this->classForRule($rule, $node);
            if ($class !== null) {
                $classes[] = $class;
            }
        }

        return implode(' ', $classes);
    }

    /** @param array<string, mixed> $rule */
    private function classForRule(array $rule, DocumentNode $node): ?string
    {
        $prop = $rule['prop'] ?? null;
        if (!is_string($prop)) {
            return null;
        }
        $raw = $node->props[$prop] ?? null;

        if (isset($rule['map']) && is_array($rule['map'])) {
            $key = is_string($raw) && $raw !== '' ? $raw : (string) ($rule['default'] ?? '');

            return is_string($rule['map'][$key] ?? null) ? $rule['map'][$key] : null;
        }

        $family = $rule['family'] ?? null;
        if (!is_string($family)) {
            return null;
        }

        return match ($rule['kind'] ?? '') {
            'length' => $this->lengthClass($family, is_scalar($raw) && (string) $raw !== '' ? (string) $raw : (string) ($rule['default'] ?? '')),
            'int' => $this->intClass($family, is_numeric($raw) ? (int) $raw : (int) ($rule['default'] ?? 0), $rule),
            'count' => $this->intClass($family, is_array($raw) ? count($raw) : (int) ($rule['default'] ?? 0), $rule),
            'color' => $this->colorClass($family, is_string($raw) && $raw !== '' ? $raw : (string) ($rule['default'] ?? '')),
            default => null,
        };
    }

    /**
     * A length prop becomes a scale utility when it lands on one and an exact
     * arbitrary utility otherwise, so an authored `gap: 17px` is never rounded.
     */
    private function lengthClass(string $family, string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        $candidate = $family . '-' . $value;
        if ($this->parser->parse($candidate)->known) {
            return $candidate;
        }
        if (preg_match('~^(\d+(?:\.\d+)?)(px|rem)$~', $value, $match) === 1) {
            $steps = ((float) $match[1] * ($match[2] === 'rem' ? 16 : 1)) / 4;
            $halves = $steps * 2;
            if ($steps <= 96 && abs($halves - round($halves)) < 0.0001) {
                $scaled = $family . '-' . rtrim(rtrim(number_format($steps, 2, '.', ''), '0'), '.');
                if ($this->parser->parse($scaled)->known) {
                    return $scaled;
                }
            }
        }
        $arbitrary = $family . '-[' . str_replace(' ', '_', $value) . ']';

        return $this->parser->parse($arbitrary)->known ? $arbitrary : null;
    }

    /** @param array<string, mixed> $rule */
    private function intClass(string $family, int $value, array $rule): ?string
    {
        $min = (int) ($rule['min'] ?? 1);
        $max = (int) ($rule['max'] ?? 12);
        $clamped = max($min, min($max, $value));
        $candidate = $family . '-' . $clamped;

        return $this->parser->parse($candidate)->known ? $candidate : null;
    }

    private function colorClass(string $family, string $value): ?string
    {
        $value = trim($value);
        if ($value === '' || $value === 'currentColor' || $value === 'currentcolor') {
            return null;
        }
        foreach ([$family . '-' . $value, $family . '-[' . str_replace(' ', '_', $value) . ']'] as $candidate) {
            if ($this->parser->parse($candidate)->known) {
                return $candidate;
            }
        }

        return null;
    }
}
