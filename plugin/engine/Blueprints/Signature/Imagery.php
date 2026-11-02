<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Signature;

/**
 * The picture library of the website wizard: scenes rendered for it, by day
 * and by night, free of third-party rights (sources in
 * `resources/imagery/source`).
 *
 * A preview shows them from the installation's public folder, where they are
 * copied the first time they are needed. A created website gets its own copy
 * of every picture it uses, as an asset of its workspace.
 */
final class Imagery
{
    public const PUBLIC_PATH = NCANVAS_UPLOADS . '/ncanvas/imagery/';
    public const WIDTH = 1600;
    public const HEIGHT = 1200;

    private const SCENES = [
        'arches', 'beams', 'bed', 'books', 'bottles', 'bowl', 'bread', 'bridge', 'cables', 'circle', 'city', 'coffee', 'columns', 'copper', 'desk', 'door', 'easel',
        'facade', 'folds', 'furniture', 'gears', 'glasses', 'house', 'lamps', 'laptop', 'layers', 'leaves', 'lens', 'mat-roll', 'parcels', 'phone', 'pitch', 'plant',
        'ribbons', 'robot', 'roof', 'room', 'servers', 'shelf', 'solar', 'spheres', 'stairs', 'stones', 'strands', 'swatches', 'table', 'timber', 'towels', 'water', 'weights',
    ];

    public static function has(string $scene): bool
    {
        return in_array($scene, self::SCENES, true);
    }

    /** @return list<string> */
    public static function scenes(): array
    {
        return self::SCENES;
    }

    public static function url(string $scene, bool $night = false): string
    {
        return self::PUBLIC_PATH . $scene . ($night ? '-night' : '-day') . '.webp';
    }

    /** The library file behind a URL of {@see url()}, or null for any other URL. */
    public static function file(string $url): ?string
    {
        if (preg_match('#^' . self::PUBLIC_PATH . '([a-z-]+)-(day|night)\.webp$#', $url, $m) !== 1 || !self::has($m[1])) {
            return null;
        }
        $file = dirname(__DIR__, 3) . "/resources/imagery/{$m[1]}-{$m[2]}.webp";

        return is_file($file) ? $file : null;
    }

    /**
     * Puts the library into the public folder. Files that are there with the
     * right size stay; a replaced picture is copied again.
     */
    public static function publish(string $publicRoot): void
    {
        $source = dirname(__DIR__, 3) . '/resources/imagery';
        $target = rtrim($publicRoot, '/\\') . '/imagery';
        if (!wp_mkdir_p($target)) {
            return;
        }
        foreach (glob($source . '/*.webp') ?: [] as $file) {
            $copy = $target . '/' . basename($file);
            if (is_file($copy) && filesize($copy) === filesize($file)) {
                continue;
            }
            $temporary = $copy . '.' . bin2hex(random_bytes(4));
            if (@copy($file, $temporary) && !\NCanvas\files()->move($temporary, $copy, true)) {
                wp_delete_file($temporary);
            }
        }
    }
}
