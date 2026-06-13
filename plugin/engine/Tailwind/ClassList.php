<?php

declare(strict_types=1);

namespace NCanvas\Engine\Tailwind;

/**
 * The authoring view of a node's Tailwind classes.
 *
 * This is what makes the class string editable as *structure* rather than as
 * text, and it is the reason NCanvas needs no parallel style JSON:
 *
 *  - writing a property replaces only the utility that owns that property,
 *    at that exact breakpoint/state scope (`conflict key` below);
 *  - reading a property walks the mobile-first cascade, so the Inspector can
 *    reconstruct its state from classes alone;
 *  - anything the grammar does not model is carried through untouched.
 *
 * Two utilities conflict when they write the *same set* of CSS properties in
 * the same scope. That is what keeps `p-4 pl-8` intact (different sets, both
 * survive, emission order decides) while making `flex` replace `grid` (same
 * set: `display`).
 */
final class ClassList
{
    private TailwindParser $parser;

    /** @var list<Utility> */
    private array $utilities;

    /** @param list<Utility> $utilities */
    private function __construct(TailwindParser $parser, array $utilities)
    {
        $this->parser = $parser;
        $this->utilities = $utilities;
    }

    public static function parse(string $classes, ?TailwindParser $parser = null): self
    {
        $parser ??= new TailwindParser();

        return new self($parser, $parser->parseList($classes));
    }

    /** @return list<Utility> */
    public function utilities(): array
    {
        return $this->utilities;
    }

    public function toString(): string
    {
        return implode(' ', array_map(static fn (Utility $utility): string => $utility->raw, $this->utilities));
    }

    public function __toString(): string
    {
        return $this->toString();
    }

    public function contains(string $className): bool
    {
        foreach ($this->utilities as $utility) {
            if ($utility->raw === $className) {
                return true;
            }
        }

        return false;
    }

    /**
     * Add or replace a class, evicting whatever else owned the same properties
     * in the same scope. An unknown class is appended verbatim and evicts
     * nothing, because nothing is known about what it styles.
     */
    public function set(string $className): self
    {
        $className = trim($className);
        if ($className === '') {
            return $this;
        }
        $utility = $this->parser->parse($className);
        $key = self::conflictKey($utility);

        $next = [];
        $replaced = false;
        foreach ($this->utilities as $existing) {
            if ($existing->raw === $className) {
                if ($replaced) {
                    continue;
                }
                $next[] = $utility;
                $replaced = true;
                continue;
            }
            if ($key !== null && self::conflictKey($existing) === $key) {
                if (!$replaced) {
                    $next[] = $utility;
                    $replaced = true;
                }
                continue;
            }
            $next[] = $existing;
        }
        if (!$replaced) {
            $next[] = $utility;
        }

        return new self($this->parser, $next);
    }

    /** Remove one exact class token. */
    public function remove(string $className): self
    {
        return $this->filter(static fn (Utility $utility): bool => $utility->raw !== $className);
    }

    /**
     * Remove whatever writes `$property` at exactly this scope — the Inspector's
     * "reset" action. Narrower scopes and other properties are untouched.
     *
     * @param list<string> $variants
     */
    public function removeProperty(string $property, array $variants = []): self
    {
        return $this->filter(static function (Utility $utility) use ($property, $variants): bool {
            if (!$utility->known || $utility->variants !== $variants) {
                return true;
            }

            return !array_key_exists($property, $utility->declarations);
        });
    }

    /**
     * Remove every utility in a scope, whatever it styles. Used when a device
     * layer is cleared wholesale.
     *
     * @param list<string> $variants
     */
    public function removeScope(array $variants): self
    {
        return $this->filter(static fn (Utility $utility): bool => !$utility->known || $utility->variants !== $variants);
    }

    /**
     * The utility that decides `$property` at this scope, following Tailwind's
     * mobile-first cascade: the widest matching scope that is still an ancestor
     * of `$variants` wins, and within a scope the later-emitted utility wins.
     *
     * `own` distinguishes "authored here" from "inherited from a narrower
     * breakpoint", which is what the Inspector shows as an inherited value.
     *
     * @param list<string> $variants
     * @param list<list<string>> $scopeChain scopes from widest to this one, e.g. [[], ['md'], ['lg']]
     * @return array{utility: Utility, own: bool}|null
     */
    public function effective(string $property, array $variants, array $scopeChain): ?array
    {
        $winner = null;
        $winnerRank = null;
        foreach ($scopeChain as $depth => $scope) {
            foreach ($this->utilities as $index => $utility) {
                if (!$utility->known || $utility->variants !== $scope) {
                    continue;
                }
                if (!array_key_exists($property, $utility->declarations)) {
                    continue;
                }
                $rank = [$depth, $utility->order, $index];
                if ($winnerRank === null || $rank > $winnerRank) {
                    $winnerRank = $rank;
                    $winner = ['utility' => $utility, 'own' => $scope === $variants];
                }
            }
        }

        return $winner;
    }

    /**
     * Classes in a scope that the grammar does not model, so the Inspector can
     * surface them instead of silently dropping them.
     *
     * @return list<string>
     */
    public function unknownClasses(): array
    {
        $unknown = [];
        foreach ($this->utilities as $utility) {
            if (!$utility->known) {
                $unknown[] = $utility->raw;
            }
        }

        return $unknown;
    }

    private function filter(callable $keep): self
    {
        return new self($this->parser, array_values(array_filter($this->utilities, $keep)));
    }

    /**
     * Scope + written properties. `null` for unknown utilities, which never
     * evict anything.
     */
    public static function conflictKey(Utility $utility): ?string
    {
        if (!$utility->known || $utility->declarations === []) {
            return null;
        }
        $properties = array_keys($utility->declarations);
        sort($properties, SORT_STRING);

        return implode(':', $utility->variants) . '|' . ($utility->selectorSuffix ?? '') . '|' . implode(',', $properties);
    }
}
