<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Tailwind;

/**
 * The canonical Tailwind utility grammar, loaded from resources/tailwind.
 *
 * This is the single source of truth for what "a supported Tailwind class"
 * means in NCanvas. The builder (TypeScript) loads the very same JSON, and
 * TailwindParityTest asserts both sides agree — so a class the Inspector can
 * author always has CSS in the published runtime, which is the invariant the
 * whole styling architecture rests on.
 */
final class TailwindRegistry
{
    private static ?self $instance = null;

    /** @var array<string, array{order:int, css:array<string,string>}> */
    public readonly array $statics;

    /** @var array<string, array<string, mixed>> family name => spec or {variants:[spec,…]} */
    public readonly array $families;

    /** @var array<string, array<string, mixed>> */
    public readonly array $variants;

    /** @var array<string, array<string, mixed>> */
    public readonly array $functionalVariants;

    /** @var array<string, array{property:string, template:string}> */
    public readonly array $composeGroups;

    /** @var array<string, true> every custom property a compose group's template reads */
    public readonly array $composeSlots;

    /** @var list<string> */
    public readonly array $breakpointOrder;

    /** @var array<string, string|null> ncanvas device => tailwind breakpoint variant */
    public readonly array $deviceVariants;

    /**
     * Family names ordered longest-first so that prefix matching resolves
     * `border-t-2` to the `border-t` family rather than to `border`.
     *
     * @var list<string>
     */
    public readonly array $familyNames;

    private function __construct()
    {
        $dir = dirname(__DIR__, 2) . '/resources/tailwind';

        $variants = self::readJson($dir . '/variants.json');
        $statics = self::readJson($dir . '/statics.json');
        $families = self::readJson($dir . '/families.json');

        unset($statics['_doc'], $families['_doc']);
        $composeGroups = $families['composeGroups'] ?? [];
        unset($composeGroups['_doc']);

        /** @var array<string, array{order:int, css:array<string,string>}> $statics */
        $this->statics = $statics;
        /** @var array<string, array<string, mixed>> $familyMap */
        $familyMap = $families['families'] ?? [];
        $this->families = $familyMap;
        /** @var array<string, array{property:string, template:string}> $composeGroups */
        $this->composeGroups = $composeGroups;
        preg_match_all('/--[a-z-]+/', implode(' ', array_column($composeGroups, 'template')), $slots);
        $this->composeSlots = array_fill_keys($slots[0], true);
        /** @var array<string, array<string, mixed>> $variantMap */
        $variantMap = $variants['variants'] ?? [];
        $this->variants = $variantMap;
        /** @var array<string, array<string, mixed>> $functional */
        $functional = $variants['functionalVariants'] ?? [];
        $this->functionalVariants = $functional;
        /** @var list<string> $breakpointOrder */
        $breakpointOrder = $variants['breakpointOrder'] ?? [];
        $this->breakpointOrder = $breakpointOrder;
        /** @var array<string, string|null> $deviceVariants */
        $deviceVariants = $variants['deviceVariants'] ?? [];
        $this->deviceVariants = $deviceVariants;

        $names = array_keys($familyMap);
        usort($names, static fn (string $a, string $b): int => strlen($b) <=> strlen($a) ?: strcmp($a, $b));
        $this->familyNames = $names;
    }

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    /** @return array<string, mixed> */
    private static function readJson(string $path): array
    {
        $raw = @file_get_contents($path);
        if ($raw === false) {
            throw new \RuntimeException(sprintf('Tailwind registry file missing: %s', $path));
        }

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        return $decoded;
    }

    /**
     * Candidate specs for a family, always as a list (monomorphic families
     * yield a single-element list).
     *
     * @return list<array<string, mixed>>
     */
    public function specsFor(string $family): array
    {
        $entry = $this->families[$family] ?? null;
        if ($entry === null) {
            return [];
        }
        if (isset($entry['variants']) && is_array($entry['variants'])) {
            /** @var list<array<string, mixed>> $variants */
            $variants = $entry['variants'];

            return $variants;
        }

        return [$entry];
    }

    public function hasFamily(string $family): bool
    {
        return isset($this->families[$family]);
    }

    public function hasStatic(string $name): bool
    {
        return isset($this->statics[$name]);
    }

    /** Every utility name the grammar can express without a value. */
    public function staticNames(): array
    {
        return array_keys($this->statics);
    }
}
