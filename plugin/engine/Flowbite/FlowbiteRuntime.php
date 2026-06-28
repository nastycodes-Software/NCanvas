<?php

declare(strict_types=1);

namespace NCanvas\Engine\Flowbite;

/**
 * Flowbite's vanilla JavaScript runtime.
 *
 * This is all that remains Flowbite-specific in the Web module. The components
 * themselves are ordinary built-in NCanvas Components
 * (resources/components/flowbite-*.json), authored, resolved and rendered
 * through the canonical system; only their *behaviour* needs a library, and
 * that library is vendored here so a published page never needs npm.
 *
 * The runtime ships only when a rendered page actually contains a behaviour
 * hook, so a page of static content carries no interaction JavaScript.
 */
final class FlowbiteRuntime
{
    /**
     * Attributes whose presence means a page needs the runtime.
     *
     * These are the initialisation hooks of the vendored build: fourteen
     * behaviours plus the datepicker's bare attribute form.
     */
    public const BEHAVIOUR_ATTRIBUTES = [
        'data-accordion',
        'data-carousel',
        'data-collapse-toggle',
        'data-copy-to-clipboard-target',
        'data-dial-toggle',
        'data-dismiss-target',
        'data-drawer-target',
        'data-drawer-show',
        'data-dropdown-toggle',
        'data-input-counter',
        'data-modal-target',
        'data-modal-toggle',
        'data-popover-target',
        'data-tabs-toggle',
        'data-tooltip-target',
        'datepicker',
        'inline-datepicker',
        'date-rangepicker',
    ];

    public static function script(): string
    {
        static $cached = null;
        if ($cached === null) {
            $raw = @file_get_contents(dirname(__DIR__, 2) . '/resources/flowbite/flowbite.min.js');
            $cached = $raw === false ? '' : $raw;
        }

        return $cached;
    }

    public static function version(): string
    {
        $raw = @file_get_contents(dirname(__DIR__, 2) . '/resources/flowbite/VERSION.json');
        if ($raw === false) {
            return 'unknown';
        }
        /** @var array{version?: string} $meta */
        $meta = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        return $meta['version'] ?? 'unknown';
    }

    /** Whether rendered markup contains a behaviour hook. */
    public static function isNeededFor(string $html): bool
    {
        foreach (self::BEHAVIOUR_ATTRIBUTES as $attribute) {
            if (str_contains($html, $attribute . '=')) {
                return true;
            }
        }

        return false;
    }
}
