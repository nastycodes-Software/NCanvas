<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Signature;

/**
 * The `signature` part of a creation brief: every decision about how the
 * website looks and what it says, each of them optional.
 *
 * Unknown values are dropped rather than refused, so a draft saved by an older
 * or newer wizard always opens.
 */
final class SignatureBrief
{
    /** Pages a website can have besides its legal ones, in menu order. */
    public const PAGES = ['home', 'services', 'prices', 'projects', 'gallery', 'dates', 'about', 'team', 'jobs', 'faq', 'contact'];

    private const ITEMS = [
        'services' => [12, ['title' => 80, 'text' => 400]],
        'stats' => [4, ['value' => 24, 'label' => 80]],
        'quotes' => [9, ['quote' => 600, 'name' => 80, 'role' => 80]],
        'history' => [14, ['year' => 16, 'title' => 100, 'text' => 500, 'image' => 400]],
        'team' => [16, ['name' => 80, 'role' => 80, 'image' => 400]],
        'prices' => [60, ['name' => 80, 'price' => 40, 'text' => 300, 'group' => 60]],
        'projects' => [24, ['title' => 100, 'place' => 80, 'text' => 600, 'image' => 400]],
        'dates' => [24, ['title' => 100, 'date' => 60, 'place' => 80, 'text' => 400]],
        'jobs' => [12, ['title' => 100, 'type' => 80, 'text' => 1200]],
        'area' => [40, ['name' => 60]],
        'faq' => [16, ['question' => 200, 'answer' => 1200]],
    ];

    /** The path of one editable place: page, section, prop. */
    private const PLACE = '/^[a-z0-9_-]{1,40}\/[a-z0-9_-]{1,40}\/[a-z0-9_]{1,60}$/';

    /** @return array<string, mixed> a brief that decides nothing gets a website of the planner's choice */
    public static function normalize(mixed $input): array
    {
        $input = is_array($input) && !array_is_list($input) ? $input : [];
        $pick = static fn (string $key, array $allowed): ?string => is_string($input[$key] ?? null) && in_array($input[$key], $allowed, true) ? $input[$key] : null;
        $data = [
            'v' => 1,
            'taste' => Taste::normalize($input['taste'] ?? null),
            'action' => $pick('action', ['offer', 'appointment', 'call', 'visit']),
            'look' => $pick('look', Looks::ids()),
            'seed' => max(0, min(9999, (int) (is_numeric($input['seed'] ?? null) ? $input['seed'] : 0))),
            'palette' => $pick('palette', [...array_keys(Looks::palettes()), 'brand']),
            'scheme' => $pick('scheme', ['light', 'dark', 'both']),
            'font' => $pick('font', array_keys(Looks::fonts())),
            'shape' => $pick('shape', ['sharp', 'soft', 'round']),
            'motion' => $pick('motion', ['calm', 'none']),
            'header' => $pick('header', array_keys(Sections::LAYOUTS['header'])),
            'footer' => $pick('footer', array_keys(Sections::LAYOUTS['footer'])),
            'pages' => self::pages($input['pages'] ?? null),
            'texts' => self::texts($input['texts'] ?? null),
            'pictures' => self::pictures($input['pictures'] ?? null),
        ];
        foreach (self::ITEMS as $key => [$max, $fields]) {
            $data[$key] = self::items($input[$key] ?? null, $max, $fields);
        }

        return $data;
    }

    /** An uploaded picture of the workspace, or one of the library (`lib:arches`). */
    public static function picture(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        if (preg_match('/^lib:([a-z-]{1,30})$/', $value, $m) === 1) {
            return Imagery::has($m[1]) ? $value : null;
        }

        return \NCanvas\is_upload($value) ? $value : null;
    }

    private static function text(mixed $value, int $max): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $text = (string) preg_replace('/[^\P{C}\n]+/u', '', str_replace(["\r\n", "\r"], "\n", (string) $value));

        return mb_substr(trim($text), 0, $max);
    }

    /** @return list<array{type: string, sections: list<array{id: string, kind: string, layout: ?string, tone: ?string}>|null}>|null */
    private static function pages(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }
        $pages = [];
        foreach ($value as $page) {
            $type = is_array($page) ? ($page['type'] ?? null) : null;
            if (!in_array($type, self::PAGES, true) || isset($pages[$type])) {
                continue;
            }
            $sections = null;
            if (is_array($page['sections'] ?? null)) {
                $sections = [];
                foreach (array_slice($page['sections'], 0, 20) as $section) {
                    $kind = is_array($section) ? ($section['kind'] ?? null) : null;
                    if (!is_string($kind) || !isset(Sections::LAYOUTS[$kind]) || in_array($kind, ['header', 'footer'], true)) {
                        continue;
                    }
                    $id = is_string($section['id'] ?? null) && preg_match('/^[a-z0-9-]{1,40}$/', $section['id']) === 1 ? $section['id'] : $kind;
                    for ($base = $id, $n = 2; in_array($id, array_column($sections, 'id'), true); $n++) {
                        $id = $base . '-' . $n;
                    }
                    $layout = $section['layout'] ?? null;
                    $tone = $section['tone'] ?? null;
                    $sections[] = [
                        'id' => $id, 'kind' => $kind,
                        'layout' => is_string($layout) && isset(Sections::LAYOUTS[$kind][$layout]) ? $layout : null,
                        'tone' => is_string($tone) && in_array($tone, Looks::TONES, true) ? $tone : null,
                    ];
                }
            }
            $pages[$type] = ['type' => $type, 'sections' => $sections];
        }
        if ($pages === []) {
            return null;
        }
        // A website has a start page, and it comes first.
        $home = $pages['home'] ?? ['type' => 'home', 'sections' => null];
        unset($pages['home']);

        return [$home, ...array_values($pages)];
    }

    /** @return array<string, array<string, string>> place → locale → text */
    private static function texts(mixed $value): array
    {
        $texts = [];
        foreach (is_array($value) ? array_slice($value, 0, 600, true) : [] as $place => $locales) {
            if (preg_match(self::PLACE, (string) $place) !== 1 || !is_array($locales)) {
                continue;
            }
            foreach ($locales as $locale => $text) {
                if (is_string($text) && preg_match('/^[a-z]{2}(-[a-z]{2})?$/i', (string) $locale) === 1) {
                    $texts[$place][(string) $locale] = self::text($text, 3000);
                }
            }
        }

        return $texts;
    }

    /** @return array<string, string> place → picture */
    private static function pictures(mixed $value): array
    {
        $pictures = [];
        foreach (is_array($value) ? array_slice($value, 0, 200, true) : [] as $place => $picture) {
            $picture = self::picture($picture);
            if ($picture !== null && preg_match(self::PLACE, (string) $place) === 1) {
                $pictures[$place] = $picture;
            }
        }

        return $pictures;
    }

    /** @param array<string, int> $fields @return list<array<string, string>> */
    private static function items(mixed $value, int $max, array $fields): array
    {
        $items = [];
        $lead = (string) array_key_first($fields);
        foreach (is_array($value) ? $value : [] as $entry) {
            if (!is_array($entry) || count($items) >= $max) {
                continue;
            }
            $item = [];
            foreach ($fields as $field => $length) {
                $item[$field] = $field === 'image' ? (string) (self::picture($entry[$field] ?? null) ?? '') : self::text($entry[$field] ?? '', $length);
            }
            if ($item[$lead] !== '') {
                $items[] = $item;
            }
        }

        return $items;
    }
}
