<?php

declare(strict_types=1);

namespace NCanvas\Engine\Exceptions;

/**
 * A change that cannot be made while something else still depends on the
 * artifact, or that raced with another editor. Answered with 409; the message
 * is written for the person at the screen, in the request's language.
 */
final class WebArtifactConflictException extends \RuntimeException
{
    /**
     * "Still used by A, B, C and 4 more" — the first three names, then a
     * count, so a widely used artifact does not produce a paragraph.
     *
     * @param string $key A plural-shaped key: `<key>.one` names the users, `<key>.more` adds `:count`
     * @param list<array{name: string}> $usages
     *
     * i18n-uses: web.errors.asset_in_use.* web.errors.component_in_use.* web.errors.form_in_use.*
     */
    public static function stillUsed(string $key, array $usages): self
    {
        $names = array_slice(array_map(static fn (array $usage): string => $usage['name'], $usages), 0, 3);
        $rest = count($usages) - count($names);

        return new self($rest > 0
            ? \NCanvas\t($key . '.more', ['names' => implode(', ', $names), 'count' => $rest])
            : \NCanvas\t($key . '.one', ['names' => implode(', ', $names)]));
    }
}
