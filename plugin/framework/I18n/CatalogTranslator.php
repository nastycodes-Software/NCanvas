<?php

declare(strict_types=1);

namespace NCanvas\Framework\I18n;

/** Catalogue entries keep their English wording; where the dictionaries have a key for one, that translation is shown. */
final class CatalogTranslator
{
    /**
     * The translation for `$key`, or `$fallback` when no locale has it.
     */
    public function text(string $key, ?string $fallback): ?string
    {
        if ($fallback === null || $fallback === '') {
            return $fallback;
        }

        $text = \NCanvas\t($key);

        return $text !== $key ? $text : $fallback;
    }

    /**
     * Translate the named text fields of one catalogue entry in place.
     *
     * @param array<string, mixed> $entry
     * @param list<string> $fields The entry's text fields (`label`, `description`, …)
     * @return array<string, mixed>
     */
    public function entry(array $entry, string $prefix, array $fields): array
    {
        foreach ($fields as $field) {
            if (isset($entry[$field]) && is_string($entry[$field])) {
                $entry[$field] = $this->text($prefix . '.' . $field, $entry[$field]);
            }
        }

        return $entry;
    }

    /**
     * A key segment from an identifier: `users.created` → `users_created`,
     * `X-Api-Key` → `x_api_key`; a wildcard path (`*`) becomes `all`.
     */
    public static function segment(string $identifier): string
    {
        $segment = trim(strtolower((string) preg_replace('/[^a-z0-9]+/i', '_', $identifier)), '_');

        return $segment === '' ? 'all' : $segment;
    }
}
