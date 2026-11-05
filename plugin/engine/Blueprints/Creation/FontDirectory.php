<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Creation;

/**
 * Where the planner learns what a font family offers.
 *
 * The planner stays pure: it does not read the workspace's font library or
 * the network itself. The creation service passes a directory that knows the
 * curated Google Fonts catalogue and the workspace's own (uploaded or
 * imported) families.
 */
interface FontDirectory
{
    /**
     * @return array{family: string, fallback: string, weights: list<int>, source: string, category: string}|null
     *   source is `library` (already in the workspace) or `google` (importable)
     */
    public function describe(string $family): ?array;
}
