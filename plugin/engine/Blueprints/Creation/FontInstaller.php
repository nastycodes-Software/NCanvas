<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Creation;

use NCanvas\Engine\Domain\WebFontFamily;
use NCanvas\Engine\Repositories\WebFontRepositoryContract;
use NCanvas\Engine\Services\WebFontLibraryService;

/**
 * Makes the plan's fonts available in the workspace's font library.
 *
 * Fonts are the one shared resource a new website uses on purpose: a font
 * file is immutable and licence-bound, so two websites set in Inter share
 * the workspace's Inter faces, exactly as they would if the owner imported
 * it by hand. A family already in the library is reused; a catalogue family
 * is imported from Google Fonts and self-hosted. This runs before the
 * creation transaction because it downloads files; a font that cannot be
 * fetched — or does not fit the plan's storage, which counts font files —
 * is reported and the theme falls back to its system stack: a missing font
 * never stops a website from being created.
 */
final class FontInstaller
{
    /** The most variants one Google import accepts. */
    private const VARIANTS_PER_IMPORT = 8;

    public function __construct(
        private readonly WebFontRepositoryContract $fonts,
        private readonly ?WebFontLibraryService $library = null,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $planFonts each with `weights` (upright) and optional `italic` weights
     * @return array{sources: list<array{source: string, face_id: string, display: string}>, warnings: list<array{code: string, params: array<string, mixed>}>, families: array<string, string>}
     */
    public function install(string $workspaceId, array $planFonts): array
    {
        $sources = [];
        $warnings = [];
        $families = [];
        foreach ($planFonts as $font) {
            $name = (string) $font['family'];
            $wanted = [
                'normal' => array_map('intval', (array) $font['weights']),
                'italic' => array_map('intval', (array) ($font['italic'] ?? [])),
            ];
            if (($font['source'] ?? '') === 'system') {
                continue;
            }
            $family = $this->findFamily($workspaceId, $name);
            $missing = $this->missingVariants($family, $wanted);
            if ($missing !== [] && $this->library !== null && ($font['source'] ?? '') !== 'library') {
                // The importer takes a handful of variants per call.
                foreach (array_chunk($missing, self::VARIANTS_PER_IMPORT) as $variants) {
                    try {
                        $family = $this->library->importGoogle($workspaceId, [
                            'family' => $name,
                            'variants' => $variants,
                            'subset' => 'latin',
                            'fallback_stack' => (string) ($font['fallback'] ?? 'sans-serif'),
                        ]);
                    } catch (\NCanvas\Framework\Platform\Entitlements\EntitlementException $e) {
                        // The plan's storage is used up (font files count
                        // towards it): like a form over the form limit, the
                        // website is still created and the theme falls back
                        // to the system stack.
                        $warnings[] = ['code' => 'font_storage_limit_reached', 'params' => ['family' => $name]];
                        break;
                    } catch (\Throwable $e) {
                        $warnings[] = ['code' => 'font_import_failed', 'params' => ['family' => $name, 'reason' => $e->getMessage()]];
                        break;
                    }
                }
            }
            $family ??= $this->findFamily($workspaceId, $name);
            if ($family === null) {
                $warnings[] = ['code' => 'font_unavailable', 'params' => ['family' => $name]];
                continue;
            }
            $families[$name] = $family->id;
            foreach ($family->faces as $face) {
                if (in_array($face->weight, $wanted[$face->style] ?? [], true)) {
                    $sources[] = ['source' => 'managed', 'face_id' => $face->id, 'display' => 'swap'];
                }
            }
        }

        return ['sources' => $sources, 'warnings' => $warnings, 'families' => $families];
    }

    private function findFamily(string $workspaceId, string $name): ?WebFontFamily
    {
        foreach ($this->fonts->findFamilies($workspaceId) as $family) {
            if (strcasecmp($family->family, $name) === 0 && $family->faces !== []) {
                return $family;
            }
        }

        return null;
    }

    /**
     * The Google variants (`400`, `400italic`) of the wanted faces the
     * family does not have yet.
     *
     * @param array{normal: list<int>, italic: list<int>} $wanted
     * @return list<string>
     */
    private function missingVariants(?WebFontFamily $family, array $wanted): array
    {
        $have = [];
        foreach ($family?->faces ?? [] as $face) {
            $have[$face->style][$face->weight] = true;
        }
        $missing = [];
        foreach ($wanted as $style => $weights) {
            foreach (array_values(array_unique($weights)) as $weight) {
                if (!isset($have[$style][$weight])) {
                    $missing[] = $weight . ($style === 'italic' ? 'italic' : '');
                }
            }
        }

        return $missing;
    }
}
