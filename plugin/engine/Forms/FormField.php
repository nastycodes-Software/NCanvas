<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Forms;

/**
 * A single managed form field.
 *
 * Normalisation is type-aware: configuration a field type does not understand is
 * dropped rather than persisted, so the stored schema never carries dead options
 * and the Studio inspector can render straight from the field type capabilities.
 */
final class FormField
{
    public const WIDTHS = ['full', 'half', 'third', 'two-thirds'];
    public const HIDDEN_SOURCES = ['static', 'query', 'page_url', 'page_title', 'referrer'];

    /**
     * @param list<array{value: string, label: string}> $options
     * @param array<string, mixed> $validation
     * @param array<string, mixed> $accessibility
     * @param array<string, mixed> $layout
     */
    private function __construct(
        public readonly string $id,
        public readonly string $key,
        public readonly FieldType $type,
        public readonly string $label,
        public readonly ?string $description,
        public readonly ?string $placeholder,
        public readonly mixed $default,
        public readonly bool $required,
        public readonly FormCondition $requiredWhen,
        public readonly FormCondition $visibleWhen,
        public readonly array $options,
        public readonly array $validation,
        public readonly array $accessibility,
        public readonly array $layout,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @throws FormSchemaException
     */
    public static function fromArray(mixed $data, string $subject): self
    {
        if (!is_array($data)) {
            throw new FormSchemaException("{$subject} must be an object.");
        }

        $type = FieldType::tryFromValue($data['type'] ?? null);
        if ($type === null) {
            throw new FormSchemaException("{$subject} has an unknown field type [" . self::describe($data['type'] ?? null) . '].');
        }

        $id = self::identifier($data['id'] ?? null, 'fld');
        $key = self::fieldKey($data['key'] ?? null, $subject);
        $label = trim((string) ($data['label'] ?? ''));
        if ($label === '' && !$type->isHidden()) {
            throw new FormSchemaException("{$subject} requires a label.");
        }
        if ($label === '') {
            $label = $key;
        }
        if (mb_strlen($label) > 200) {
            throw new FormSchemaException("{$subject} label may not exceed 200 characters.");
        }

        $options = $type->supports(FieldType::CAP_OPTIONS) ? self::options($data['options'] ?? [], $subject) : [];
        if ($type->supports(FieldType::CAP_OPTIONS) && $options === []) {
            throw new FormSchemaException("{$subject} requires at least one option.");
        }

        $validation = self::validation($type, is_array($data['validation'] ?? null) ? $data['validation'] : [], $options, $subject);
        $default = self::defaultValue($type, $data['default'] ?? null, $options, $subject);

        return new self(
            id: $id,
            key: $key,
            type: $type,
            label: $label,
            description: self::nullableText($data['description'] ?? null, 500),
            placeholder: $type->supports(FieldType::CAP_PLACEHOLDER) ? self::nullableText($data['placeholder'] ?? null, 200) : null,
            default: $default,
            required: (bool) ($data['required'] ?? false),
            requiredWhen: FormCondition::fromArray($data['required_when'] ?? null, "{$subject} requirement rule"),
            visibleWhen: FormCondition::fromArray($data['visible_when'] ?? null, "{$subject} visibility rule"),
            options: $options,
            validation: $validation,
            accessibility: self::accessibility($type, is_array($data['accessibility'] ?? null) ? $data['accessibility'] : []),
            layout: self::layout($type, is_array($data['layout'] ?? null) ? $data['layout'] : []),
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'key' => $this->key,
            'type' => $this->type->value,
            'label' => $this->label,
            'description' => $this->description,
            'placeholder' => $this->placeholder,
            'default' => $this->default,
            'required' => $this->required,
            'required_when' => $this->requiredWhen->toArray(),
            'visible_when' => $this->visibleWhen->toArray(),
            'options' => $this->options,
            'validation' => $this->validation,
            'accessibility' => $this->accessibility,
            'layout' => $this->layout,
        ];
    }

    /** True when this field participates in the submitted payload for the given values. */
    /** @param array<string, mixed> $values */
    public function isVisible(array $values): bool
    {
        return $this->visibleWhen->matches($values);
    }

    /** @param array<string, mixed> $values */
    public function isRequired(array $values): bool
    {
        if (!$this->requiredWhen->isEmpty()) {
            return $this->requiredWhen->matches($values);
        }

        return $this->required;
    }

    /** @return list<string> */
    public function optionValues(): array
    {
        return array_map(static fn (array $option): string => $option['value'], $this->options);
    }

    public function labelForValue(string $value): string
    {
        foreach ($this->options as $option) {
            if ($option['value'] === $value) {
                return $option['label'];
            }
        }

        return $value;
    }

    // ── Normalisation helpers ──────────────────────────────────

    public static function identifier(mixed $value, string $prefix): string
    {
        $value = is_string($value) ? trim($value) : '';
        if ($value !== '' && preg_match('/^[a-z0-9_-]{1,64}$/i', $value) === 1) {
            return $value;
        }

        return $prefix . '_' . bin2hex(random_bytes(8));
    }

    public static function fieldKey(mixed $value, string $subject): string
    {
        $key = is_string($value) ? trim($value) : '';
        if (preg_match('/^[a-z][a-z0-9_]{0,63}$/', $key) !== 1) {
            throw new FormSchemaException("{$subject} needs a name made of lowercase letters, numbers and underscores (starting with a letter).");
        }
        if (in_array($key, FormSchema::RESERVED_KEYS, true)) {
            throw new FormSchemaException("{$subject} uses the reserved name [{$key}].");
        }

        return $key;
    }

    /**
     * @return list<array{value: string, label: string, description?: string}>
     */
    private static function options(mixed $raw, string $subject): array
    {
        if (!is_array($raw) || !array_is_list($raw)) {
            throw new FormSchemaException("{$subject} options must be a list.");
        }
        if (count($raw) > 200) {
            throw new FormSchemaException("{$subject} may not define more than 200 options.");
        }

        $options = [];
        $seen = [];
        foreach ($raw as $index => $entry) {
            $value = is_array($entry) ? trim((string) ($entry['value'] ?? '')) : trim((string) (is_scalar($entry) ? $entry : ''));
            $label = is_array($entry) ? trim((string) ($entry['label'] ?? $value)) : $value;
            if ($value === '') {
                throw new FormSchemaException("{$subject} option #" . ($index + 1) . ' requires a value.');
            }
            if (mb_strlen($value) > 200 || mb_strlen($label) > 200) {
                throw new FormSchemaException("{$subject} option #" . ($index + 1) . ' is too long.');
            }
            if (isset($seen[$value])) {
                throw new FormSchemaException("{$subject} has duplicate option value [{$value}].");
            }
            $seen[$value] = true;
            $option = ['value' => $value, 'label' => $label === '' ? $value : $label];
            // An optional second line under the label. Only a choice drawn as a
            // card shows it; it is kept off options that have none, so a stored
            // schema without hints round-trips unchanged.
            $description = is_array($entry) && is_scalar($entry['description'] ?? null) ? trim((string) $entry['description']) : '';
            if ($description !== '') {
                if (mb_strlen($description) > 200) {
                    throw new FormSchemaException("{$subject} option #" . ($index + 1) . ' description is too long.');
                }
                $option['description'] = $description;
            }
            $options[] = $option;
        }

        return $options;
    }

    /**
     * @param array<string, mixed> $raw
     * @param list<array{value: string, label: string}> $options
     * @return array<string, mixed>
     */
    private static function validation(FieldType $type, array $raw, array $options, string $subject): array
    {
        $validation = [];

        if ($type->supports(FieldType::CAP_LENGTH)) {
            $min = self::nullableInt($raw['min_length'] ?? null, 0, 10000, "{$subject} minimum length");
            $max = self::nullableInt($raw['max_length'] ?? null, 1, 10000, "{$subject} maximum length");
            if ($min !== null && $max !== null && $min > $max) {
                throw new FormSchemaException("{$subject} minimum length cannot exceed its maximum length.");
            }
            $validation['min_length'] = $min;
            $validation['max_length'] = $max;
        }
        if ($type->supports(FieldType::CAP_RANGE)) {
            $min = self::nullableNumber($raw['min'] ?? null, "{$subject} minimum");
            $max = self::nullableNumber($raw['max'] ?? null, "{$subject} maximum");
            if ($min !== null && $max !== null && $min > $max) {
                throw new FormSchemaException("{$subject} minimum cannot exceed its maximum.");
            }
            $validation['min'] = $min;
            $validation['max'] = $max;
        }
        if ($type->supports(FieldType::CAP_STEP)) {
            $step = self::nullableNumber($raw['step'] ?? null, "{$subject} step");
            if ($step !== null && $step <= 0) {
                throw new FormSchemaException("{$subject} step must be greater than zero.");
            }
            $validation['step'] = $step;
        }
        if ($type->supports(FieldType::CAP_DATE_RANGE)) {
            $validation['min'] = self::nullableText($raw['min'] ?? null, 40);
            $validation['max'] = self::nullableText($raw['max'] ?? null, 40);
            foreach (['min', 'max'] as $bound) {
                if ($validation[$bound] !== null && strtotime($validation[$bound]) === false) {
                    throw new FormSchemaException("{$subject} {$bound} must be a valid date or time.");
                }
            }
        }
        if ($type->supports(FieldType::CAP_PATTERN)) {
            $validation['pattern'] = self::pattern($raw['pattern'] ?? null, $subject);
        }
        if ($type->supports(FieldType::CAP_SELECTION_COUNT)) {
            $min = self::nullableInt($raw['min_selected'] ?? null, 0, 200, "{$subject} minimum selections");
            $max = self::nullableInt($raw['max_selected'] ?? null, 1, 200, "{$subject} maximum selections");
            if ($min !== null && $max !== null && $min > $max) {
                throw new FormSchemaException("{$subject} minimum selections cannot exceed the maximum.");
            }
            if ($max !== null && $options !== [] && $max > count($options)) {
                throw new FormSchemaException("{$subject} cannot allow more selections than it has options.");
            }
            $validation['min_selected'] = $min;
            $validation['max_selected'] = $max;
        }
        if ($type->supports(FieldType::CAP_FILES)) {
            $validation['accept'] = self::acceptList($raw['accept'] ?? null, $subject);
            $validation['max_file_size'] = self::nullableInt($raw['max_file_size'] ?? null, 1024, FormSchema::MAX_FILE_BYTES, "{$subject} maximum file size")
                ?? FormSchema::DEFAULT_FILE_BYTES;
            $validation['max_files'] = self::nullableInt($raw['max_files'] ?? null, 1, FormSchema::MAX_FILES_PER_FIELD, "{$subject} maximum file count") ?? 1;
        }

        $validation['messages'] = self::messages($raw['messages'] ?? null, $subject);

        return $validation;
    }

    /** @return array<string, string> */
    private static function messages(mixed $raw, string $subject): array
    {
        if ($raw === null) {
            return [];
        }
        if (!is_array($raw)) {
            throw new FormSchemaException("{$subject} custom messages must be an object.");
        }
        $allowed = ['required', 'pattern', 'min_length', 'max_length', 'min', 'max', 'type', 'selection', 'file'];
        $messages = [];
        foreach ($raw as $rule => $message) {
            if (!is_string($rule) || !in_array($rule, $allowed, true)) {
                continue;
            }
            $text = trim((string) (is_scalar($message) ? $message : ''));
            if ($text === '') {
                continue;
            }
            if (mb_strlen($text) > 300) {
                throw new FormSchemaException("{$subject} custom message for [{$rule}] is too long.");
            }
            $messages[$rule] = $text;
        }

        return $messages;
    }

    private static function pattern(mixed $value, string $subject): ?string
    {
        $pattern = is_string($value) ? trim($value) : '';
        if ($pattern === '') {
            return null;
        }
        if (mb_strlen($pattern) > 200) {
            throw new FormSchemaException("{$subject} pattern is too long.");
        }
        // Authors write browser-compatible patterns; anything the PCRE engine
        // rejects or that risks catastrophic backtracking is refused up front.
        if (preg_match('/\(\?[a-zA-Z#\'<(]/', $pattern) === 1) {
            throw new FormSchemaException("{$subject} pattern may not use inline modifiers or advanced groups.");
        }
        if (@preg_match('/^(?:' . str_replace('/', '\\/', $pattern) . ')$/u', '') === false) {
            throw new FormSchemaException("{$subject} pattern is not a valid regular expression.");
        }

        return $pattern;
    }

    /** @return list<string> */
    private static function acceptList(mixed $value, string $subject): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        $items = is_array($value) ? $value : explode(',', (string) $value);
        $accept = [];
        foreach ($items as $item) {
            $token = strtolower(trim((string) (is_scalar($item) ? $item : '')));
            if ($token === '') {
                continue;
            }
            if (preg_match('/^(\.[a-z0-9]{1,12}|[a-z]+\/[a-z0-9.+*-]+)$/', $token) !== 1) {
                throw new FormSchemaException("{$subject} accepts only file extensions (.pdf) or MIME types (image/png); [{$token}] is neither.");
            }
            $accept[] = $token;
        }

        return array_values(array_unique($accept));
    }

    /**
     * @param list<array{value: string, label: string}> $options
     */
    private static function defaultValue(FieldType $type, mixed $value, array $options, string $subject): mixed
    {
        if (!$type->supports(FieldType::CAP_DEFAULT) || $value === null) {
            return $type === FieldType::Checkbox ? false : ($type->isMultiValue() ? [] : null);
        }
        if ($type === FieldType::Checkbox) {
            return (bool) $value;
        }
        if ($type === FieldType::CheckboxGroup || ($type === FieldType::Select && $value !== null && is_array($value))) {
            $values = is_array($value) ? $value : [$value];
            $normalised = [];
            foreach ($values as $item) {
                $item = trim((string) (is_scalar($item) ? $item : ''));
                if ($item === '') {
                    continue;
                }
                if ($options !== [] && !in_array($item, array_column($options, 'value'), true)) {
                    throw new FormSchemaException("{$subject} default [{$item}] is not one of its options.");
                }
                $normalised[] = $item;
            }

            return array_values(array_unique($normalised));
        }
        if (!is_scalar($value)) {
            throw new FormSchemaException("{$subject} default must be a single value.");
        }
        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }
        if (mb_strlen($text) > 2000) {
            throw new FormSchemaException("{$subject} default is too long.");
        }
        if ($options !== [] && !in_array($text, array_column($options, 'value'), true)) {
            throw new FormSchemaException("{$subject} default [{$text}] is not one of its options.");
        }

        return $text;
    }

    /**
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    private static function accessibility(FieldType $type, array $raw): array
    {
        $accessibility = ['aria_label' => self::nullableText($raw['aria_label'] ?? null, 200)];
        if ($type->supports(FieldType::CAP_AUTOCOMPLETE)) {
            $token = strtolower(trim((string) ($raw['autocomplete'] ?? '')));
            $accessibility['autocomplete'] = preg_match('/^[a-z][a-z0-9 -]{0,60}$/', $token) === 1 ? $token : null;
        }

        return $accessibility;
    }

    /**
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    private static function layout(FieldType $type, array $raw): array
    {
        $width = is_string($raw['width'] ?? null) ? strtolower(trim($raw['width'])) : 'full';
        $layout = ['width' => in_array($width, self::WIDTHS, true) ? $width : 'full'];
        if ($type->supports(FieldType::CAP_ROWS)) {
            $layout['rows'] = self::nullableInt($raw['rows'] ?? null, 2, 40, 'Rows') ?? 4;
        }
        if ($type->supports(FieldType::CAP_OPTIONS) && ($type === FieldType::Radio || $type === FieldType::CheckboxGroup)) {
            $direction = is_string($raw['direction'] ?? null) ? strtolower(trim($raw['direction'])) : 'vertical';
            $layout['direction'] = in_array($direction, ['vertical', 'horizontal'], true) ? $direction : 'vertical';
        }
        if ($type->supports(FieldType::CAP_MULTIPLE)) {
            $layout['multiple'] = (bool) ($raw['multiple'] ?? false);
        }
        if ($type->supports(FieldType::CAP_HIDDEN_SOURCE)) {
            $source = is_string($raw['source'] ?? null) ? strtolower(trim($raw['source'])) : 'static';
            $layout['source'] = in_array($source, self::HIDDEN_SOURCES, true) ? $source : 'static';
            $layout['source_key'] = self::nullableText($raw['source_key'] ?? null, 64);
        }

        return $layout;
    }

    private static function nullableText(mixed $value, int $maxLength): ?string
    {
        $text = is_scalar($value) ? trim((string) $value) : '';

        return $text === '' ? null : mb_substr($text, 0, $maxLength);
    }

    private static function nullableInt(mixed $value, int $min, int $max, string $subject): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value)) {
            throw new FormSchemaException("{$subject} must be a number.");
        }
        $number = (int) $value;
        if ($number < $min || $number > $max) {
            throw new FormSchemaException("{$subject} must be between {$min} and {$max}.");
        }

        return $number;
    }

    private static function nullableNumber(mixed $value, string $subject): int|float|null
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value)) {
            throw new FormSchemaException("{$subject} must be a number.");
        }

        return str_contains((string) $value, '.') ? (float) $value : (int) $value;
    }

    private static function describe(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : get_debug_type($value);
    }
}
