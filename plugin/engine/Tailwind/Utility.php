<?php

declare(strict_types=1);

namespace NCanvas\Engine\Tailwind;

/**
 * One parsed Tailwind class.
 *
 * An unknown class (`known === false`) still round-trips: it keeps its `raw`
 * form so authored classes the grammar does not model survive save/reload
 * untouched, they simply contribute no generated CSS.
 */
final class Utility
{
    /**
     * @param list<string> $variants variant prefixes in authored order, e.g. ['md', 'hover']
     * @param array<string, string> $declarations resolved CSS declarations
     */
    public function __construct(
        public readonly string $raw,
        public readonly array $variants,
        public readonly bool $important,
        public readonly bool $negative,
        public readonly bool $arbitrary,
        public readonly ?string $modifier,
        public readonly ?string $family,
        public readonly ?string $value,
        public readonly int $order,
        public readonly array $declarations,
        public readonly ?string $selectorSuffix,
        public readonly bool $known,
    ) {
    }

    public static function unknown(string $raw, array $variants = []): self
    {
        return new self($raw, $variants, false, false, false, null, null, null, PHP_INT_MAX, [], null, false);
    }

    /**
     * Authoring identity: the slot this utility occupies. Two utilities with
     * the same key are alternatives for the same property at the same
     * breakpoint/state, so writing one replaces the other.
     */
    public function slot(): string
    {
        return implode(':', $this->variants) . '|' . ($this->family ?? $this->raw);
    }
}
