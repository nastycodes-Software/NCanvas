<?php

declare(strict_types=1);

namespace NCanvas\Engine\Forms;

/**
 * Server-side validation of a submitted payload against a form schema.
 *
 * This is the authority. The browser runtime mirrors these rules to give
 * immediate feedback, but nothing the browser reports is trusted: the payload is
 * re-walked here, values outside the active path are discarded, and the returned
 * value map contains only fields the schema actually declares.
 */
final class FormValidator
{
    /** @param array<string, list<string>> $errors */
    private function __construct(
        public readonly bool $valid,
        public readonly array $errors,
        /** @var array<string, mixed> */
        public readonly array $values,
        /** @var list<FormField> */
        public readonly array $activeFields,
    ) {
    }

    /**
     * @param array<string, mixed> $payload raw submitted values keyed by field name
     * @param array<string, list<array<string, mixed>>> $files uploaded file descriptors keyed by field name
     */
    public static function validate(FormSchema $schema, array $payload, array $files = []): self
    {
        // Coerce first so conditions evaluate against typed values, then walk the
        // schema to find which fields the visitor actually reached.
        $coerced = self::coerceAll($schema, $payload, $files);
        $activeFields = $schema->activeFields($coerced);

        $errors = [];
        $values = [];
        foreach ($activeFields as $field) {
            $value = $coerced[$field->key] ?? self::emptyValue($field);
            $fieldErrors = self::validateField($field, $value, $coerced);
            if ($fieldErrors !== []) {
                $errors[$field->key] = $fieldErrors;
                continue;
            }
            $values[$field->key] = $value;
        }

        return new self($errors === [], $errors, $values, $activeFields);
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, list<array<string, mixed>>> $files
     * @return array<string, mixed>
     */
    private static function coerceAll(FormSchema $schema, array $payload, array $files): array
    {
        $coerced = [];
        foreach ($schema->fields() as $field) {
            if ($field->type === FieldType::File) {
                $coerced[$field->key] = array_values($files[$field->key] ?? []);
                continue;
            }
            if (!array_key_exists($field->key, $payload)) {
                $coerced[$field->key] = self::emptyValue($field);
                continue;
            }
            $coerced[$field->key] = self::coerce($field, $payload[$field->key]);
        }

        return $coerced;
    }

    private static function coerce(FormField $field, mixed $raw): mixed
    {
        if ($field->type->isBoolean()) {
            if (is_bool($raw)) {
                return $raw;
            }

            return in_array(strtolower(trim((string) (is_scalar($raw) ? $raw : ''))), ['1', 'true', 'on', 'yes'], true);
        }
        if ($field->type->isMultiValue() || ($field->type === FieldType::Select && ($field->layout['multiple'] ?? false))) {
            $items = is_array($raw) ? $raw : ($raw === null || $raw === '' ? [] : [$raw]);
            $values = [];
            foreach ($items as $item) {
                if (!is_scalar($item)) {
                    continue;
                }
                $text = trim((string) $item);
                if ($text !== '') {
                    $values[] = $text;
                }
            }

            return array_values(array_unique($values));
        }
        if (is_array($raw)) {
            // A scalar field that receives an array is a tampered payload.
            return null;
        }
        if ($raw === null) {
            return null;
        }

        return trim((string) (is_scalar($raw) ? $raw : ''));
    }

    private static function emptyValue(FormField $field): mixed
    {
        if ($field->type->isBoolean()) {
            return false;
        }
        if ($field->type->isMultiValue() || ($field->type === FieldType::Select && ($field->layout['multiple'] ?? false))) {
            return [];
        }

        return null;
    }

    /**
     * @param array<string, mixed> $allValues
     * @return list<string>
     */
    private static function validateField(FormField $field, mixed $value, array $allValues): array
    {
        $messages = $field->validation['messages'] ?? [];
        $required = $field->isRequired($allValues);
        $empty = FormCondition::isEmptyValue($value);

        if ($required && $empty) {
            return [$messages['required'] ?? \NCanvas\t('web.forms.check.required', ['label' => $field->label])];
        }
        if ($empty) {
            return [];
        }

        $errors = [];
        $validation = $field->validation;

        if ($field->type->supports(FieldType::CAP_OPTIONS)) {
            $allowed = $field->optionValues();
            $selected = is_array($value) ? $value : [(string) $value];
            foreach ($selected as $item) {
                if (!in_array((string) $item, $allowed, true)) {
                    return [$messages['type'] ?? \NCanvas\t('web.forms.check.selection', ['label' => $field->label])];
                }
            }
            if ($field->type->supports(FieldType::CAP_SELECTION_COUNT)) {
                $count = count($selected);
                $min = $validation['min_selected'] ?? null;
                $max = $validation['max_selected'] ?? null;
                if ($min !== null && $count < $min) {
                    $errors[] = $messages['selection'] ?? \NCanvas\t('web.forms.check.min_selected', ['label' => $field->label, 'value' => $min]);
                }
                if ($max !== null && $count > $max) {
                    $errors[] = $messages['selection'] ?? \NCanvas\t('web.forms.check.max_selected', ['label' => $field->label, 'value' => $max]);
                }
            }

            return $errors;
        }

        if ($field->type === FieldType::File) {
            return self::validateFiles($field, is_array($value) ? $value : []);
        }

        $text = is_scalar($value) ? (string) $value : '';

        switch ($field->type) {
            case FieldType::Email:
                if (filter_var($text, FILTER_VALIDATE_EMAIL) === false) {
                    $errors[] = $messages['type'] ?? \NCanvas\t('web.forms.check.email', ['label' => $field->label]);
                }
                break;
            case FieldType::Url:
                if (filter_var($text, FILTER_VALIDATE_URL) === false || !in_array(strtolower((string) wp_parse_url($text, PHP_URL_SCHEME)), ['http', 'https'], true)) {
                    $errors[] = $messages['type'] ?? \NCanvas\t('web.forms.check.url', ['label' => $field->label]);
                }
                break;
            case FieldType::Tel:
                if (preg_match('/^[+0-9 ().\/-]{4,40}$/', $text) !== 1) {
                    $errors[] = $messages['type'] ?? \NCanvas\t('web.forms.check.tel', ['label' => $field->label]);
                }
                break;
            case FieldType::Number:
                if (!is_numeric($text)) {
                    $errors[] = $messages['type'] ?? \NCanvas\t('web.forms.check.number', ['label' => $field->label]);
                    break;
                }
                $number = (float) $text;
                if (isset($validation['min']) && $validation['min'] !== null && $number < (float) $validation['min']) {
                    $errors[] = $messages['min'] ?? \NCanvas\t('web.forms.check.min', ['label' => $field->label, 'value' => (string) $validation['min']]);
                }
                if (isset($validation['max']) && $validation['max'] !== null && $number > (float) $validation['max']) {
                    $errors[] = $messages['max'] ?? \NCanvas\t('web.forms.check.max', ['label' => $field->label, 'value' => (string) $validation['max']]);
                }
                $step = $validation['step'] ?? null;
                if ($step !== null && (float) $step > 0) {
                    $base = isset($validation['min']) && $validation['min'] !== null ? (float) $validation['min'] : 0.0;
                    $offset = ($number - $base) / (float) $step;
                    if (abs($offset - round($offset)) > 1e-9) {
                        $errors[] = $messages['type'] ?? \NCanvas\t('web.forms.check.step', ['label' => $field->label, 'value' => (string) $step]);
                    }
                }
                break;
            case FieldType::Date:
            case FieldType::Time:
            case FieldType::DateTime:
                $pattern = match ($field->type) {
                    FieldType::Date => '/^\d{4}-\d{2}-\d{2}$/',
                    FieldType::Time => '/^\d{2}:\d{2}(:\d{2})?$/',
                    default => '/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2})?$/',
                };
                if (preg_match($pattern, $text) !== 1 || strtotime($text) === false) {
                    $errors[] = $messages['type'] ?? \NCanvas\t('web.forms.check.date', ['label' => $field->label]);
                    break;
                }
                $actual = (int) strtotime($text);
                // A bound may be relative ("tomorrow", "+2 days"), resolved now.
                // For a date, "+1 day" means the calendar day, not this time
                // tomorrow, so the bound is cut to its day.
                $bound = static function (string $raw) use ($field): int {
                    $limit = (int) strtotime($raw);

                    return $field->type === FieldType::Date ? (int) strtotime(gmdate('Y-m-d', $limit)) : $limit;
                };
                // "today" or "+3 days" is the author's shorthand, not something to show a visitor.
                $shown = static fn (string $raw): string => preg_match('/^\d/', $raw) === 1 ? $raw : gmdate('Y-m-d', $bound($raw));
                if (!empty($validation['min']) && $actual < $bound((string) $validation['min'])) {
                    $errors[] = $messages['min'] ?? \NCanvas\t('web.forms.check.date_min', ['label' => $field->label, 'value' => $shown((string) $validation['min'])]);
                }
                if (!empty($validation['max']) && $actual > $bound((string) $validation['max'])) {
                    $errors[] = $messages['max'] ?? \NCanvas\t('web.forms.check.date_max', ['label' => $field->label, 'value' => $shown((string) $validation['max'])]);
                }
                break;
            default:
                break;
        }

        if ($field->type->supports(FieldType::CAP_LENGTH)) {
            $length = mb_strlen($text);
            $min = $validation['min_length'] ?? null;
            $max = $validation['max_length'] ?? null;
            if ($min !== null && $length < $min) {
                $errors[] = $messages['min_length'] ?? \NCanvas\t('web.forms.check.min_length', ['label' => $field->label, 'value' => $min]);
            }
            if ($max !== null && $length > $max) {
                $errors[] = $messages['max_length'] ?? \NCanvas\t('web.forms.check.max_length', ['label' => $field->label, 'value' => $max]);
            }
        }
        if ($field->type->supports(FieldType::CAP_PATTERN) && !empty($validation['pattern'])) {
            $delimited = '/^(?:' . str_replace('/', '\\/', (string) $validation['pattern']) . ')$/u';
            if (@preg_match($delimited, $text) !== 1) {
                $errors[] = $messages['pattern'] ?? \NCanvas\t('web.forms.check.pattern', ['label' => $field->label]);
            }
        }
        if (mb_strlen($text) > 20000) {
            $errors[] = \NCanvas\t('web.forms.check.too_long', ['label' => $field->label]);
        }

        return $errors;
    }

    /**
     * @param list<array<string, mixed>> $files
     * @return list<string>
     */
    private static function validateFiles(FormField $field, array $files): array
    {
        $messages = $field->validation['messages'] ?? [];
        $maxFiles = (int) ($field->validation['max_files'] ?? 1);
        $maxSize = (int) ($field->validation['max_file_size'] ?? FormSchema::DEFAULT_FILE_BYTES);
        /** @var list<string> $accept */
        $accept = $field->validation['accept'] ?? [];

        if (count($files) > $maxFiles) {
            return [$messages['file'] ?? \NCanvas\t('web.forms.check.max_files', ['label' => $field->label, 'value' => $maxFiles])];
        }

        $errors = [];
        foreach ($files as $file) {
            $name = (string) ($file['name'] ?? '');
            $size = (int) ($file['size'] ?? 0);
            $mime = strtolower((string) ($file['mime'] ?? ''));
            if ($size <= 0) {
                $errors[] = $messages['file'] ?? \NCanvas\t('web.forms.check.upload', ['label' => $field->label]);
                continue;
            }
            if ($size > $maxSize) {
                $errors[] = $messages['file'] ?? \NCanvas\t('web.forms.check.file_size', ['label' => $field->label, 'value' => self::humanBytes($maxSize)]);
                continue;
            }
            if ($accept !== [] && !self::acceptsFile($accept, $name, $mime)) {
                $errors[] = $messages['file'] ?? \NCanvas\t('web.forms.check.file_type', ['label' => $field->label, 'value' => implode(', ', $accept)]);
            }
        }

        return $errors;
    }

    /** @param list<string> $accept */
    public static function acceptsFile(array $accept, string $filename, string $mime): bool
    {
        $extension = '.' . strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        foreach ($accept as $token) {
            if (str_starts_with($token, '.')) {
                if ($token === $extension) {
                    return true;
                }
                continue;
            }
            if (str_ends_with($token, '/*')) {
                if (str_starts_with($mime, substr($token, 0, -1))) {
                    return true;
                }
                continue;
            }
            if ($token === $mime) {
                return true;
            }
        }

        return false;
    }

    public static function humanBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }

        return round($bytes / 1024) . ' KB';
    }
}
