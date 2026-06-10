<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Document;

/** Recursive schema validation for reusable Component public properties. */
final class ComponentPropSchema
{
    private const TYPES = ['string', 'text', 'number', 'boolean', 'url', 'media', 'enum', 'object', 'array', 'json'];

    /** @param array<string, mixed> $schema @return array<string, mixed> */
    public static function normalize(array $schema): array
    {
        $type = is_string($schema['type'] ?? null) ? $schema['type'] : 'string';
        $schema['type'] = $type;
        if ($type === 'array') {
            if (!array_key_exists('items', $schema)) {
                $schema['items'] = ['type' => 'json'];
            } elseif (is_array($schema['items'])) {
                $schema['items'] = self::normalize($schema['items']);
            }
        } elseif ($type === 'object') {
            if (!array_key_exists('properties', $schema)) {
                // Older object props were open JSON values and had no field schemas.
                $schema['type'] = 'json';
            } elseif (is_array($schema['properties']) && array_is_list($schema['properties'])) {
                $schema['properties'] = array_map(
                    static fn (mixed $property): mixed => is_array($property) ? self::normalize($property) : $property,
                    $schema['properties'],
                );
            }
        }

        return $schema;
    }

    /** @param array<string, mixed> $schema */
    public static function validate(array $schema, string $subject, int $depth = 0): void
    {
        if ($depth > 8) {
            throw new DocumentException("{$subject} schema is nested too deeply.");
        }
        $type = is_string($schema['type'] ?? null) ? $schema['type'] : 'string';
        if (!in_array($type, self::TYPES, true)) {
            throw new DocumentException("{$subject} has unsupported type [{$type}].");
        }
        // Which Builder mode may edit the prop; absent means "infer from what
        // it targets" (see ContentRole).
        if (array_key_exists('role', $schema) && !in_array($schema['role'], [ContentRole::CONTENT, ContentRole::DESIGN], true)) {
            throw new DocumentException("{$subject} role must be \"content\" or \"design\".");
        }
        if ($type === 'enum') {
            if (!is_array($schema['options'] ?? null) || !array_is_list($schema['options']) || $schema['options'] === []) {
                throw new DocumentException("{$subject} enum requires options.");
            }
            foreach ($schema['options'] as $option) {
                if (!is_string($option)) throw new DocumentException("{$subject} enum options must be strings.");
            }
        }
        if ($type === 'array') {
            if (!is_array($schema['items'] ?? null)) throw new DocumentException("{$subject} array requires an item schema.");
            self::validate($schema['items'], "{$subject} item", $depth + 1);
        }
        if ($type === 'object') {
            $properties = $schema['properties'] ?? null;
            if (!is_array($properties) || !array_is_list($properties)) throw new DocumentException("{$subject} object requires property schemas.");
            $names = [];
            foreach ($properties as $property) {
                if (!is_array($property) || !is_string($property['name'] ?? null) || preg_match('/^[a-z][a-z0-9_]*$/i', $property['name']) !== 1 || isset($names[$property['name']])) {
                    throw new DocumentException("{$subject} has an invalid or duplicate object field.");
                }
                $names[$property['name']] = true;
                self::validate($property, "{$subject}.{$property['name']}", $depth + 1);
            }
        }
        if (array_key_exists('default', $schema)) self::assertValue($schema, $schema['default'], "{$subject} default", $depth);
    }

    /** @param array<string, mixed> $schema */
    public static function assertValue(array $schema, mixed $value, string $subject, int $depth = 0): void
    {
        if ($depth > 8) throw new DocumentException("{$subject} is nested too deeply.");
        $type = is_string($schema['type'] ?? null) ? $schema['type'] : 'string';
        if (in_array($type, ['string', 'text', 'url', 'media'], true) && !is_string($value)) throw new DocumentException("{$subject} must be a string.");
        if ($type === 'number' && !is_int($value) && !is_float($value)) throw new DocumentException("{$subject} must be a number.");
        if ($type === 'boolean' && !is_bool($value)) throw new DocumentException("{$subject} must be a boolean.");
        if ($type === 'enum' && (!is_string($value) || !in_array($value, $schema['options'] ?? [], true))) throw new DocumentException("{$subject} is not an allowed option.");
        if ($type === 'array') {
            if (!is_array($value) || !array_is_list($value)) throw new DocumentException("{$subject} must be an array.");
            foreach ($value as $index => $item) self::assertValue($schema['items'], $item, "{$subject}[{$index}]", $depth + 1);
        }
        if ($type === 'object') {
            if (!is_array($value)) throw new DocumentException("{$subject} must be an object.");
            $known = [];
            foreach ($schema['properties'] ?? [] as $property) {
                $known[$property['name']] = true;
                if (array_key_exists($property['name'], $value)) self::assertValue($property, $value[$property['name']], "{$subject}.{$property['name']}", $depth + 1);
            }
            foreach ($value as $name => $_) if (!is_string($name) || !isset($known[$name])) throw new DocumentException("{$subject} contains unknown field [{$name}].");
        }
    }
}
