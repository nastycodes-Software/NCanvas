<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Tailwind;

/**
 * Tailwind presentation for the NCanvas Form renderer.
 *
 * Forms keep their schema, validation, steps, logic and submissions; only
 * presentation moved onto the shared theme. `allClasses()` exists because a
 * form's class surface is finite and known up front, so a rendering surface can
 * hand the whole set to the compiler in one step rather than threading a
 * collector through the form renderer.
 */
final class FormClasses
{
    private static ?self $instance = null;

    /** @var array<string, string> */
    public readonly array $parts;

    private function __construct()
    {
        $path = dirname(__DIR__, 2) . '/resources/tailwind/forms.json';
        $raw = @file_get_contents($path);
        if ($raw === false) {
            throw new \RuntimeException(sprintf('Form class map missing: %s', $path));
        }
        /** @var array{parts: array<string, string>} $decoded */
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $this->parts = $decoded['parts'];
    }

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    public static function get(string $part): string
    {
        return self::instance()->parts[$part] ?? '';
    }

    /**
     * Every class a rendered form can contain, for the compiler.
     *
     * @return list<string>
     */
    public static function allClasses(): array
    {
        $classes = [];
        foreach (self::instance()->parts as $value) {
            foreach (preg_split('/\s+/', trim($value)) ?: [] as $token) {
                if ($token !== '') {
                    $classes[$token] = true;
                }
            }
        }

        return array_keys($classes);
    }
}
