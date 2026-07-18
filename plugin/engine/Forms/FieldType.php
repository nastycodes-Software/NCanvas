<?php

declare(strict_types=1);

namespace NCanvas\Engine\Forms;

/**
 * Canonical catalogue of managed form field types.
 *
 * A field type declares which structured configuration is meaningful for it.
 * Studio inspectors, schema validation, submission validation and rendering all
 * read the same capability map, so an option can never be authored for a field
 * type that ignores it.
 */
enum FieldType: string
{
    case Text = 'text';
    case Email = 'email';
    case Tel = 'tel';
    case Url = 'url';
    case Number = 'number';
    case Textarea = 'textarea';
    case Date = 'date';
    case Time = 'time';
    case DateTime = 'datetime';
    case Select = 'select';
    case Radio = 'radio';
    case Checkbox = 'checkbox';
    case CheckboxGroup = 'checkbox_group';
    case File = 'file';
    case Hidden = 'hidden';

    /** Capability flags consumed by the Studio inspector and the validators. */
    public const CAP_PLACEHOLDER = 'placeholder';
    public const CAP_DEFAULT = 'default';
    public const CAP_OPTIONS = 'options';
    public const CAP_LENGTH = 'length';
    public const CAP_RANGE = 'range';
    public const CAP_STEP = 'step';
    public const CAP_PATTERN = 'pattern';
    public const CAP_ROWS = 'rows';
    public const CAP_AUTOCOMPLETE = 'autocomplete';
    public const CAP_MULTIPLE = 'multiple';
    public const CAP_FILES = 'files';
    public const CAP_DATE_RANGE = 'date_range';
    public const CAP_SELECTION_COUNT = 'selection_count';
    public const CAP_HIDDEN_SOURCE = 'hidden_source';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Text',
            self::Email => 'Email',
            self::Tel => 'Telephone',
            self::Url => 'URL',
            self::Number => 'Number',
            self::Textarea => 'Long text',
            self::Date => 'Date',
            self::Time => 'Time',
            self::DateTime => 'Date & time',
            self::Select => 'Dropdown',
            self::Radio => 'Radio group',
            self::Checkbox => 'Checkbox',
            self::CheckboxGroup => 'Checkbox group',
            self::File => 'File upload',
            self::Hidden => 'Hidden value',
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::Text, self::Email, self::Tel, self::Url, self::Number, self::Textarea => 'input',
            self::Date, self::Time, self::DateTime => 'datetime',
            self::Select, self::Radio, self::Checkbox, self::CheckboxGroup => 'choice',
            self::File => 'upload',
            self::Hidden => 'system',
        };
    }

    /** @return list<string> */
    public function capabilities(): array
    {
        return match ($this) {
            self::Text => [self::CAP_PLACEHOLDER, self::CAP_DEFAULT, self::CAP_LENGTH, self::CAP_PATTERN, self::CAP_AUTOCOMPLETE],
            self::Email => [self::CAP_PLACEHOLDER, self::CAP_DEFAULT, self::CAP_LENGTH, self::CAP_AUTOCOMPLETE],
            self::Tel => [self::CAP_PLACEHOLDER, self::CAP_DEFAULT, self::CAP_LENGTH, self::CAP_PATTERN, self::CAP_AUTOCOMPLETE],
            self::Url => [self::CAP_PLACEHOLDER, self::CAP_DEFAULT, self::CAP_LENGTH, self::CAP_AUTOCOMPLETE],
            self::Number => [self::CAP_PLACEHOLDER, self::CAP_DEFAULT, self::CAP_RANGE, self::CAP_STEP],
            self::Textarea => [self::CAP_PLACEHOLDER, self::CAP_DEFAULT, self::CAP_LENGTH, self::CAP_ROWS],
            self::Date, self::Time, self::DateTime => [self::CAP_DEFAULT, self::CAP_DATE_RANGE],
            self::Select => [self::CAP_PLACEHOLDER, self::CAP_DEFAULT, self::CAP_OPTIONS, self::CAP_MULTIPLE, self::CAP_SELECTION_COUNT],
            self::Radio => [self::CAP_DEFAULT, self::CAP_OPTIONS],
            self::Checkbox => [self::CAP_DEFAULT],
            self::CheckboxGroup => [self::CAP_DEFAULT, self::CAP_OPTIONS, self::CAP_SELECTION_COUNT],
            self::File => [self::CAP_FILES],
            self::Hidden => [self::CAP_DEFAULT, self::CAP_HIDDEN_SOURCE],
        };
    }

    public function supports(string $capability): bool
    {
        return in_array($capability, $this->capabilities(), true);
    }

    /** Types whose stored value is a list rather than a scalar. */
    public function isMultiValue(): bool
    {
        return $this === self::CheckboxGroup || $this === self::File;
    }

    /** Types that never render a visible control. */
    public function isHidden(): bool
    {
        return $this === self::Hidden;
    }

    public function isBoolean(): bool
    {
        return $this === self::Checkbox;
    }

    /** The `type` attribute used when the control renders as <input>. */
    public function inputType(): ?string
    {
        return match ($this) {
            self::Text => 'text',
            self::Email => 'email',
            self::Tel => 'tel',
            self::Url => 'url',
            self::Number => 'number',
            self::Date => 'date',
            self::Time => 'time',
            self::DateTime => 'datetime-local',
            self::Checkbox, self::CheckboxGroup => 'checkbox',
            self::Radio => 'radio',
            self::File => 'file',
            self::Hidden => 'hidden',
            self::Textarea, self::Select => null,
        };
    }

    /** Condition operators that make sense against this field type. */
    /** @return list<string> */
    public function conditionOperators(): array
    {
        return match ($this) {
            self::Checkbox => [FormCondition::OP_IS_CHECKED, FormCondition::OP_IS_NOT_CHECKED],
            self::CheckboxGroup => [FormCondition::OP_CONTAINS, FormCondition::OP_NOT_CONTAINS, FormCondition::OP_IS_EMPTY, FormCondition::OP_IS_NOT_EMPTY],
            self::Select, self::Radio => [FormCondition::OP_EQUALS, FormCondition::OP_NOT_EQUALS, FormCondition::OP_ONE_OF, FormCondition::OP_IS_EMPTY, FormCondition::OP_IS_NOT_EMPTY],
            self::Number => [FormCondition::OP_EQUALS, FormCondition::OP_NOT_EQUALS, FormCondition::OP_GREATER_THAN, FormCondition::OP_LESS_THAN, FormCondition::OP_IS_EMPTY, FormCondition::OP_IS_NOT_EMPTY],
            self::Date, self::Time, self::DateTime => [FormCondition::OP_EQUALS, FormCondition::OP_NOT_EQUALS, FormCondition::OP_GREATER_THAN, FormCondition::OP_LESS_THAN, FormCondition::OP_IS_EMPTY, FormCondition::OP_IS_NOT_EMPTY],
            self::File => [FormCondition::OP_IS_EMPTY, FormCondition::OP_IS_NOT_EMPTY],
            default => [FormCondition::OP_EQUALS, FormCondition::OP_NOT_EQUALS, FormCondition::OP_CONTAINS, FormCondition::OP_NOT_CONTAINS, FormCondition::OP_IS_EMPTY, FormCondition::OP_IS_NOT_EMPTY],
        };
    }

    /**
     * Machine-readable catalogue shared with Form Studio so the inspector shows
     * exactly the controls a type understands.
     *
     * @return list<array<string, mixed>>
     */
    public static function catalog(): array
    {
        $catalog = [];
        foreach (self::cases() as $type) {
            $catalog[] = [
                'type' => $type->value,
                'label' => $type->label(),
                'group' => $type->group(),
                'capabilities' => $type->capabilities(),
                'multi_value' => $type->isMultiValue(),
                'hidden' => $type->isHidden(),
                'boolean' => $type->isBoolean(),
                'input_type' => $type->inputType(),
                'condition_operators' => $type->conditionOperators(),
                'requires_options' => $type->supports(self::CAP_OPTIONS),
            ];
        }

        return $catalog;
    }

    public static function tryFromValue(mixed $value): ?self
    {
        return is_string($value) ? self::tryFrom($value) : null;
    }
}
