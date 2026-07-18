<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Forms;

/**
 * A typed, validated condition group.
 *
 * Conditions are the single logic primitive of managed forms: they drive field
 * visibility, conditional requirement and step branching. They are declarative
 * data — never expressions or code — so the same group is evaluated identically
 * by the PHP submission pipeline and by the browser runtime.
 *
 * Wire format:
 * {"operator": "all"|"any", "conditions": [{"field": "<key>", "operator": "...", "value": ...}]}
 */
final class FormCondition
{
    public const OP_EQUALS = 'equals';
    public const OP_NOT_EQUALS = 'not_equals';
    public const OP_CONTAINS = 'contains';
    public const OP_NOT_CONTAINS = 'not_contains';
    public const OP_ONE_OF = 'one_of';
    public const OP_GREATER_THAN = 'greater_than';
    public const OP_LESS_THAN = 'less_than';
    public const OP_IS_EMPTY = 'is_empty';
    public const OP_IS_NOT_EMPTY = 'is_not_empty';
    public const OP_IS_CHECKED = 'is_checked';
    public const OP_IS_NOT_CHECKED = 'is_not_checked';

    public const OPERATORS = [
        self::OP_EQUALS, self::OP_NOT_EQUALS, self::OP_CONTAINS, self::OP_NOT_CONTAINS,
        self::OP_ONE_OF, self::OP_GREATER_THAN, self::OP_LESS_THAN,
        self::OP_IS_EMPTY, self::OP_IS_NOT_EMPTY, self::OP_IS_CHECKED, self::OP_IS_NOT_CHECKED,
    ];

    /** Operators that carry no comparison value. */
    public const VALUELESS_OPERATORS = [
        self::OP_IS_EMPTY, self::OP_IS_NOT_EMPTY, self::OP_IS_CHECKED, self::OP_IS_NOT_CHECKED,
    ];

    public const MATCH_ALL = 'all';
    public const MATCH_ANY = 'any';

    /** @param list<array{field: string, operator: string, value: mixed}> $conditions */
    private function __construct(
        public readonly string $match,
        public readonly array $conditions,
    ) {
    }

    public static function empty(): self
    {
        return new self(self::MATCH_ALL, []);
    }

    /**
     * @param array<string, mixed> $data
     * @throws FormSchemaException
     */
    public static function fromArray(mixed $data, string $subject): self
    {
        if ($data === null) {
            return self::empty();
        }
        if (!is_array($data)) {
            throw new FormSchemaException("{$subject} must be a condition group object.");
        }

        $match = is_string($data['operator'] ?? null) ? strtolower($data['operator']) : self::MATCH_ALL;
        if (!in_array($match, [self::MATCH_ALL, self::MATCH_ANY], true)) {
            throw new FormSchemaException("{$subject} match mode must be \"all\" or \"any\".");
        }

        $raw = $data['conditions'] ?? [];
        if (!is_array($raw) || !array_is_list($raw)) {
            throw new FormSchemaException("{$subject} conditions must be a list.");
        }
        if (count($raw) > 20) {
            throw new FormSchemaException("{$subject} may not contain more than 20 conditions.");
        }

        $conditions = [];
        foreach ($raw as $index => $entry) {
            if (!is_array($entry)) {
                throw new FormSchemaException("{$subject} condition #" . ($index + 1) . ' is malformed.');
            }
            $field = is_string($entry['field'] ?? null) ? trim($entry['field']) : '';
            if ($field === '') {
                throw new FormSchemaException("{$subject} condition #" . ($index + 1) . ' requires a field.');
            }
            $operator = is_string($entry['operator'] ?? null) ? strtolower(trim($entry['operator'])) : '';
            if (!in_array($operator, self::OPERATORS, true)) {
                throw new FormSchemaException("{$subject} condition #" . ($index + 1) . " uses an unknown operator [{$operator}].");
            }
            $value = $entry['value'] ?? null;
            if (in_array($operator, self::VALUELESS_OPERATORS, true)) {
                $value = null;
            } elseif ($operator === self::OP_ONE_OF) {
                if (!is_array($value) || !array_is_list($value)) {
                    throw new FormSchemaException("{$subject} condition #" . ($index + 1) . ' requires a list of values.');
                }
                $value = array_values(array_map(static fn (mixed $item): string => self::scalarToString($item), $value));
            } elseif (!is_scalar($value) && $value !== null) {
                throw new FormSchemaException("{$subject} condition #" . ($index + 1) . ' requires a scalar value.');
            }

            $conditions[] = ['field' => $field, 'operator' => $operator, 'value' => $value];
        }

        return new self($match, $conditions);
    }

    public function isEmpty(): bool
    {
        return $this->conditions === [];
    }

    /** @return list<string> field keys referenced by this group */
    public function referencedFields(): array
    {
        return array_values(array_unique(array_map(static fn (array $condition): string => $condition['field'], $this->conditions)));
    }

    /**
     * Evaluate against a value map. An empty group is always true, so a field
     * without conditions is unconditionally visible.
     *
     * @param array<string, mixed> $values
     */
    public function matches(array $values): bool
    {
        if ($this->conditions === []) {
            return true;
        }
        foreach ($this->conditions as $condition) {
            $result = self::evaluate($values[$condition['field']] ?? null, $condition['operator'], $condition['value']);
            if ($this->match === self::MATCH_ANY && $result) {
                return true;
            }
            if ($this->match === self::MATCH_ALL && !$result) {
                return false;
            }
        }

        return $this->match === self::MATCH_ALL;
    }

    private static function evaluate(mixed $actual, string $operator, mixed $expected): bool
    {
        return match ($operator) {
            self::OP_IS_EMPTY => self::isEmptyValue($actual),
            self::OP_IS_NOT_EMPTY => !self::isEmptyValue($actual),
            self::OP_IS_CHECKED => self::isTruthy($actual),
            self::OP_IS_NOT_CHECKED => !self::isTruthy($actual),
            self::OP_EQUALS => self::listAware($actual, static fn (string $item): bool => $item === self::scalarToString($expected)),
            self::OP_NOT_EQUALS => !self::listAware($actual, static fn (string $item): bool => $item === self::scalarToString($expected)),
            self::OP_CONTAINS => self::listAware($actual, static fn (string $item): bool => self::scalarToString($expected) !== '' && str_contains(mb_strtolower($item), mb_strtolower(self::scalarToString($expected)))),
            self::OP_NOT_CONTAINS => !self::listAware($actual, static fn (string $item): bool => self::scalarToString($expected) !== '' && str_contains(mb_strtolower($item), mb_strtolower(self::scalarToString($expected)))),
            self::OP_ONE_OF => is_array($expected) && self::listAware($actual, static fn (string $item): bool => in_array($item, array_map(self::scalarToString(...), $expected), true)),
            self::OP_GREATER_THAN => self::compareNumeric($actual, $expected, static fn (float $a, float $b): bool => $a > $b),
            self::OP_LESS_THAN => self::compareNumeric($actual, $expected, static fn (float $a, float $b): bool => $a < $b),
            default => false,
        };
    }

    /** Applies a scalar predicate to a single value or to any member of a list value. */
    private static function listAware(mixed $actual, callable $predicate): bool
    {
        if (is_array($actual)) {
            foreach ($actual as $item) {
                if ($predicate(self::scalarToString($item))) {
                    return true;
                }
            }

            return false;
        }

        return $predicate(self::scalarToString($actual));
    }

    private static function compareNumeric(mixed $actual, mixed $expected, callable $compare): bool
    {
        $left = self::toNumber($actual);
        $right = self::toNumber($expected);

        return $left !== null && $right !== null && $compare($left, $right);
    }

    private static function toNumber(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        if (is_string($value) && is_numeric(trim($value))) {
            return (float) trim($value);
        }
        // Dates and times compare lexicographically once normalised to a timestamp.
        if (is_string($value) && trim($value) !== '') {
            $timestamp = strtotime(trim($value));

            return $timestamp === false ? null : (float) $timestamp;
        }

        return null;
    }

    public static function isEmptyValue(mixed $value): bool
    {
        if ($value === null || $value === false) {
            return true;
        }
        if (is_array($value)) {
            return $value === [];
        }

        return trim((string) (is_scalar($value) ? $value : '')) === '';
    }

    private static function isTruthy(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_array($value)) {
            return $value !== [];
        }

        return in_array(strtolower(trim((string) (is_scalar($value) ? $value : ''))), ['1', 'true', 'on', 'yes'], true);
    }

    private static function scalarToString(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? '1' : '';
        }

        return is_scalar($value) ? (string) $value : '';
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['operator' => $this->match, 'conditions' => $this->conditions];
    }
}
