<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Forms;

/**
 * One step of a managed form.
 *
 * A single-step form is simply a form with one step, so there is no separate
 * code path for simple forms: steps, branching and progression behave the same
 * way whether there is one step or ten.
 */
final class FormStep
{
    /** Sentinel branch target meaning "finish and submit". */
    public const TARGET_SUBMIT = '@submit';

    /** @param list<FormField> $fields @param list<array{id: string, condition: FormCondition, target: string}> $branches */
    private function __construct(
        public readonly string $id,
        public readonly string $key,
        public readonly string $title,
        public readonly ?string $description,
        public readonly array $fields,
        public readonly array $branches,
        public readonly ?string $defaultTarget,
        /**
         * Whether the step opens with the visitor's answers so far, each one a
         * way back to the question it answers. Usually the last step, before
         * the consent and the submit button.
         */
        public readonly bool $review = false,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @throws FormSchemaException
     */
    public static function fromArray(mixed $data, int $position): self
    {
        if (!is_array($data)) {
            throw new FormSchemaException('Step #' . ($position + 1) . ' must be an object.');
        }
        $subject = 'Step #' . ($position + 1);
        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            $title = 'Step ' . ($position + 1);
        }
        if (mb_strlen($title) > 200) {
            throw new FormSchemaException("{$subject} title may not exceed 200 characters.");
        }

        $rawFields = $data['fields'] ?? [];
        if (!is_array($rawFields) || !array_is_list($rawFields)) {
            throw new FormSchemaException("{$subject} fields must be a list.");
        }
        if (count($rawFields) > FormSchema::MAX_FIELDS_PER_STEP) {
            throw new FormSchemaException("{$subject} may not contain more than " . FormSchema::MAX_FIELDS_PER_STEP . ' fields.');
        }

        $fields = [];
        foreach ($rawFields as $index => $rawField) {
            $fields[] = FormField::fromArray($rawField, "{$subject} field #" . ($index + 1));
        }

        $id = FormField::identifier($data['id'] ?? null, 'step');
        $key = is_string($data['key'] ?? null) && preg_match('/^[a-z][a-z0-9_]{0,63}$/', trim($data['key'])) === 1
            ? trim($data['key'])
            : 'step_' . ($position + 1);

        [$branches, $defaultTarget] = self::branching($data['next'] ?? null, $subject);

        return new self(
            id: $id,
            key: $key,
            title: $title,
            description: self::nullableText($data['description'] ?? null),
            fields: $fields,
            branches: $branches,
            defaultTarget: $defaultTarget,
            review: ($data['review'] ?? false) === true,
        );
    }

    /**
     * @return array{0: list<array{id: string, condition: FormCondition, target: string}>, 1: ?string}
     */
    private static function branching(mixed $raw, string $subject): array
    {
        if ($raw === null) {
            return [[], null];
        }
        if (!is_array($raw)) {
            throw new FormSchemaException("{$subject} branching must be an object.");
        }

        $rawRules = $raw['rules'] ?? [];
        if (!is_array($rawRules) || !array_is_list($rawRules)) {
            throw new FormSchemaException("{$subject} branching rules must be a list.");
        }
        if (count($rawRules) > 20) {
            throw new FormSchemaException("{$subject} may not define more than 20 branching rules.");
        }

        $branches = [];
        foreach ($rawRules as $index => $rule) {
            if (!is_array($rule)) {
                throw new FormSchemaException("{$subject} branching rule #" . ($index + 1) . ' is malformed.');
            }
            $target = trim((string) ($rule['target'] ?? ''));
            if ($target === '') {
                throw new FormSchemaException("{$subject} branching rule #" . ($index + 1) . ' needs a destination.');
            }
            $condition = FormCondition::fromArray($rule['condition'] ?? null, "{$subject} branching rule #" . ($index + 1));
            if ($condition->isEmpty()) {
                throw new FormSchemaException("{$subject} branching rule #" . ($index + 1) . ' needs at least one condition. Use the default destination for the unconditional case.');
            }
            $branches[] = [
                'id' => FormField::identifier($rule['id'] ?? null, 'rule'),
                'condition' => $condition,
                'target' => $target,
            ];
        }

        $default = trim((string) ($raw['default'] ?? ''));

        return [$branches, $default === '' ? null : $default];
    }

    /**
     * Resolve the next step id for a set of values.
     *
     * @param array<string, mixed> $values
     * @return string a step id, or {@see self::TARGET_SUBMIT}
     */
    public function resolveNext(array $values, ?string $sequentialTarget): string
    {
        foreach ($this->branches as $branch) {
            if ($branch['condition']->matches($values)) {
                return $branch['target'];
            }
        }

        return $this->defaultTarget ?? $sequentialTarget ?? self::TARGET_SUBMIT;
    }

    /** @return list<string> every branch destination declared on this step */
    public function targets(): array
    {
        $targets = array_map(static fn (array $branch): string => $branch['target'], $this->branches);
        if ($this->defaultTarget !== null) {
            $targets[] = $this->defaultTarget;
        }

        return array_values(array_unique($targets));
    }

    public function findField(string $key): ?FormField
    {
        foreach ($this->fields as $field) {
            if ($field->key === $key) {
                return $field;
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $data = [
            'id' => $this->id,
            'key' => $this->key,
            'title' => $this->title,
            'description' => $this->description,
            'fields' => array_map(static fn (FormField $field): array => $field->toArray(), $this->fields),
            'next' => [
                'rules' => array_map(
                    static fn (array $branch): array => ['id' => $branch['id'], 'condition' => $branch['condition']->toArray(), 'target' => $branch['target']],
                    $this->branches,
                ),
                'default' => $this->defaultTarget,
            ],
        ];
        // Only written when set, so a stored schema without a review round-trips unchanged.
        if ($this->review) {
            $data['review'] = true;
        }

        return $data;
    }

    private static function nullableText(mixed $value): ?string
    {
        $text = is_scalar($value) ? trim((string) $value) : '';

        return $text === '' ? null : mb_substr($text, 0, 1000);
    }
}
