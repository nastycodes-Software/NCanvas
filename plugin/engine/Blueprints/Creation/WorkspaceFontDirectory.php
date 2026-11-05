<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Creation;

use NCanvas\Engine\Repositories\WebFontRepositoryContract;

/**
 * The fonts a workspace can use: its own library first, then the curated
 * Google Fonts catalogue it can import from.
 */
final class WorkspaceFontDirectory implements FontDirectory
{
    /** Families the planner can always describe, even without the catalogue class. */
    private const FALLBACK = [
        'Inter' => ['sans-serif', [400, 500, 600, 700], 'Helvetica Neue, Arial, sans-serif'],
        'Bricolage Grotesque' => ['sans-serif', [400, 500, 600, 700, 800], 'Inter, Helvetica Neue, Arial, sans-serif'],
    ];

    /** @var array<string, array{family: string, fallback: string, weights: list<int>, italic: list<int>, source: string, category: string}>|null */
    private ?array $library = null;

    public function __construct(
        private readonly string $workspaceId,
        private readonly ?WebFontRepositoryContract $fonts = null,
    ) {
    }

    /**
     * Beside the {@see FontDirectory} shape, `italic` lists the weights the
     * family has an italic cut at (empty: none), so the planner asks for real
     * italics only where they exist.
     *
     * @return array{family: string, fallback: string, weights: list<int>, italic: list<int>, source: string, category: string}|null
     */
    public function describe(string $family): ?array
    {
        $key = mb_strtolower(trim($family));
        $library = $this->library();
        $catalog = self::catalog($family);
        if (isset($library[$key])) {
            $entry = $library[$key];
            // A library family keeps its own faces; a catalogue family can
            // still gain weights it lacks by import.
            if ($catalog !== null) {
                $entry['weights'] = $catalog['weights'];
                $entry['italic'] = $catalog['italic'];
                $entry['source'] = 'google';
            }

            return $entry;
        }

        return $catalog;
    }

    /** @return array{family: string, fallback: string, weights: list<int>, italic: list<int>, source: string, category: string}|null */
    public static function catalog(string $family): ?array
    {
        $class = 'NCanvas\\Engine\\Support\\WebFontCatalog';
        if (class_exists($class) && method_exists($class, 'find')) {
            $entry = $class::find($family);
            if (is_array($entry)) {
                $weights = array_values(array_map('intval', (array) ($entry['weights'] ?? [400, 700])));

                return [
                    'family' => (string) $entry['family'],
                    'fallback' => (string) ($entry['fallback'] ?? $entry['fallback_stack'] ?? (($entry['category'] ?? '') === 'serif' ? 'Georgia, serif' : 'system-ui, sans-serif')),
                    'weights' => $weights,
                    'italic' => array_values(array_map('intval', (array) ($entry['italic'] ?? []))),
                    'source' => 'google',
                    'category' => (string) ($entry['category'] ?? 'sans-serif'),
                ];
            }
        }
        foreach (self::FALLBACK as $name => [$category, $weights, $fallback]) {
            if (strcasecmp($name, trim($family)) === 0) {
                return ['family' => $name, 'fallback' => $fallback, 'weights' => $weights, 'italic' => [], 'source' => 'google', 'category' => $category];
            }
        }

        return null;
    }

    /** @return array<string, array{family: string, fallback: string, weights: list<int>, italic: list<int>, source: string, category: string}> */
    private function library(): array
    {
        if ($this->library !== null) {
            return $this->library;
        }
        $this->library = [];
        foreach ($this->fonts?->findFamilies($this->workspaceId) ?? [] as $family) {
            $weights = [];
            $italic = [];
            foreach ($family->faces as $face) {
                if ($face->style === 'normal') {
                    $weights[$face->weight] = true;
                } elseif ($face->style === 'italic') {
                    $italic[$face->weight] = true;
                }
            }
            if ($weights === []) {
                continue;
            }
            $list = array_keys($weights);
            sort($list);
            $italics = array_keys($italic);
            sort($italics);
            $this->library[mb_strtolower($family->family)] = [
                'family' => $family->family,
                'fallback' => $family->fallbackStack,
                'weights' => $list,
                'italic' => $italics,
                'source' => 'library',
                'category' => (string) ($family->metadata['category'] ?? 'sans-serif'),
            ];
        }

        return $this->library;
    }
}
