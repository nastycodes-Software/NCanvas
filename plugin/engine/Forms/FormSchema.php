<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Forms;

/**
 * The canonical managed form schema.
 *
 * Shape: Form → Step → Field. Every form has at least one step; a "simple" form
 * is the one-step case of the same structure. Parsing is total: a schema that
 * survives {@see fromArray} is guaranteed to have unique field keys, resolvable
 * branch targets, conditions that reference fields available at evaluation time,
 * and no unreachable or looping progression.
 */
final class FormSchema
{
    public const SCHEMA_VERSION = 1;
    public const MAX_STEPS = 40;
    public const MAX_FIELDS_PER_STEP = 100;
    public const MAX_FIELDS = 300;
    public const MAX_FILE_BYTES = 26214400; // 25 MiB hard ceiling per file
    public const DEFAULT_FILE_BYTES = 5242880; // 5 MiB
    public const MAX_FILES_PER_FIELD = 10;

    /** Payload keys owned by the submission protocol; fields may not claim them. */
    public const RESERVED_KEYS = [
        '_token', '_form', '_step', '_started_at', '_honeypot', '_source', '_page', '_website',
        // The deployed runtime's spam challenge and its proof-of-work answer.
        '_challenge', '_pow', '_locale',
    ];

    /** @param list<FormStep> $steps */
    private function __construct(
        public readonly int $version,
        public readonly array $steps,
    ) {
    }

    public static function empty(): self
    {
        return new self(self::SCHEMA_VERSION, [FormStep::fromArray(['title' => 'Form', 'key' => 'step_1', 'fields' => []], 0)]);
    }

    /**
     * @param array<string, mixed> $data
     * @throws FormSchemaException
     */
    public static function fromArray(mixed $data): self
    {
        if (!is_array($data)) {
            throw new FormSchemaException('The form schema must be an object.');
        }

        $rawSteps = $data['steps'] ?? [];
        if (!is_array($rawSteps) || !array_is_list($rawSteps)) {
            throw new FormSchemaException('The form schema must contain a list of steps.');
        }
        if ($rawSteps === []) {
            return self::empty();
        }
        if (count($rawSteps) > self::MAX_STEPS) {
            throw new FormSchemaException('A form may not contain more than ' . self::MAX_STEPS . ' steps.');
        }

        $steps = [];
        foreach ($rawSteps as $index => $rawStep) {
            $steps[] = FormStep::fromArray($rawStep, $index);
        }

        $schema = new self(self::SCHEMA_VERSION, $steps);
        $schema->assertConsistent();

        return $schema;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'version' => $this->version,
            'steps' => array_map(static fn (FormStep $step): array => $step->toArray(), $this->steps),
        ];
    }

    public function isMultiStep(): bool
    {
        return count($this->steps) > 1;
    }

    /** @return list<FormField> every field across every step, in author order */
    public function fields(): array
    {
        $fields = [];
        foreach ($this->steps as $step) {
            foreach ($step->fields as $field) {
                $fields[] = $field;
            }
        }

        return $fields;
    }

    public function findField(string $key): ?FormField
    {
        foreach ($this->fields() as $field) {
            if ($field->key === $key) {
                return $field;
            }
        }

        return null;
    }

    public function findStep(string $id): ?FormStep
    {
        foreach ($this->steps as $step) {
            if ($step->id === $id) {
                return $step;
            }
        }

        return null;
    }

    public function stepIndex(string $id): ?int
    {
        foreach ($this->steps as $index => $step) {
            if ($step->id === $id) {
                return $index;
            }
        }

        return null;
    }

    /** The step that follows in author order, or null at the end. */
    public function sequentialTarget(string $stepId): ?string
    {
        $index = $this->stepIndex($stepId);
        if ($index === null) {
            return null;
        }

        return $this->steps[$index + 1]->id ?? null;
    }

    /**
     * Walk the form the way a visitor would, honouring branching.
     *
     * @param array<string, mixed> $values
     * @return list<FormStep> the steps actually traversed for these values
     */
    public function path(array $values): array
    {
        $path = [];
        $visited = [];
        $current = $this->steps[0] ?? null;
        while ($current !== null && !isset($visited[$current->id])) {
            $visited[$current->id] = true;
            $path[] = $current;
            $next = $current->resolveNext($values, $this->sequentialTarget($current->id));
            $current = $next === FormStep::TARGET_SUBMIT ? null : $this->findStep($next);
        }

        return $path;
    }

    /**
     * Fields that are actually part of a submission for the given values: the
     * fields on traversed steps whose visibility conditions hold.
     *
     * @param array<string, mixed> $values
     * @return list<FormField>
     */
    public function activeFields(array $values): array
    {
        $active = [];
        foreach ($this->path($values) as $step) {
            foreach ($step->fields as $field) {
                if ($field->isVisible($values)) {
                    $active[] = $field;
                }
            }
        }

        return $active;
    }

    // ── Consistency ────────────────────────────────────────────

    /**
     * Structural guarantees that cannot be checked field-by-field.
     *
     * @throws FormSchemaException
     */
    private function assertConsistent(): void
    {
        $fieldKeys = [];
        $fieldIds = [];
        $stepIds = [];
        $stepKeys = [];
        $total = 0;

        foreach ($this->steps as $step) {
            if (isset($stepIds[$step->id])) {
                throw new FormSchemaException("Duplicate step id [{$step->id}].");
            }
            $stepIds[$step->id] = true;
            if (isset($stepKeys[$step->key])) {
                throw new FormSchemaException("Duplicate step name [{$step->key}].");
            }
            $stepKeys[$step->key] = true;

            foreach ($step->fields as $field) {
                if (isset($fieldKeys[$field->key])) {
                    throw new FormSchemaException("Duplicate field name [{$field->key}]. Field names must be unique across the whole form.");
                }
                $fieldKeys[$field->key] = $step->id;
                if (isset($fieldIds[$field->id])) {
                    throw new FormSchemaException("Duplicate field id [{$field->id}].");
                }
                $fieldIds[$field->id] = true;
                $total++;
            }
        }

        if ($total > self::MAX_FIELDS) {
            throw new FormSchemaException('A form may not contain more than ' . self::MAX_FIELDS . ' fields.');
        }

        $this->assertBranchTargets($stepIds);
        $this->assertConditionsResolvable($fieldKeys);
        $this->assertReachable();
        $this->assertTerminates();
    }

    /** @param array<string, bool> $stepIds */
    private function assertBranchTargets(array $stepIds): void
    {
        foreach ($this->steps as $step) {
            foreach ($step->targets() as $target) {
                if ($target === FormStep::TARGET_SUBMIT) {
                    continue;
                }
                if (!isset($stepIds[$target])) {
                    throw new FormSchemaException("Step [{$step->title}] branches to a step that no longer exists.");
                }
                if ($target === $step->id) {
                    throw new FormSchemaException("Step [{$step->title}] cannot branch to itself.");
                }
            }
        }
    }

    /**
     * A condition may only reference a field the visitor has already answered:
     * a field on an earlier step, or an earlier field on the same step.
     *
     * @param array<string, string> $fieldKeys key => owning step id
     */
    private function assertConditionsResolvable(array $fieldKeys): void
    {
        $stepOrder = [];
        foreach ($this->steps as $index => $step) {
            $stepOrder[$step->id] = $index;
        }

        foreach ($this->steps as $stepIndex => $step) {
            foreach ($step->fields as $fieldIndex => $field) {
                foreach ([...$field->visibleWhen->referencedFields(), ...$field->requiredWhen->referencedFields()] as $reference) {
                    $this->assertReferenceAvailable($reference, $fieldKeys, $stepOrder, $stepIndex, "Field [{$field->label}]", $step, $fieldIndex);
                }
            }
            foreach ($step->branches as $branch) {
                foreach ($branch['condition']->referencedFields() as $reference) {
                    $this->assertReferenceAvailable($reference, $fieldKeys, $stepOrder, $stepIndex, "Branching on step [{$step->title}]", $step, PHP_INT_MAX);
                }
            }
        }
    }

    /**
     * @param array<string, string> $fieldKeys
     * @param array<string, int> $stepOrder
     */
    private function assertReferenceAvailable(string $reference, array $fieldKeys, array $stepOrder, int $stepIndex, string $subject, FormStep $step, int $fieldIndex): void
    {
        if (!isset($fieldKeys[$reference])) {
            throw new FormSchemaException("{$subject} references the field [{$reference}], which does not exist.");
        }
        $ownerStepIndex = $stepOrder[$fieldKeys[$reference]] ?? PHP_INT_MAX;
        if ($ownerStepIndex > $stepIndex) {
            throw new FormSchemaException("{$subject} references [{$reference}], which is answered on a later step.");
        }
        if ($ownerStepIndex === $stepIndex && $fieldIndex !== PHP_INT_MAX) {
            $position = null;
            foreach ($step->fields as $index => $candidate) {
                if ($candidate->key === $reference) {
                    $position = $index;
                    break;
                }
            }
            if ($position !== null && $position >= $fieldIndex) {
                throw new FormSchemaException("{$subject} references [{$reference}], which appears later on the same step.");
            }
        }
    }

    /** Every step must be reachable from the first step through some branch. */
    private function assertReachable(): void
    {
        if ($this->steps === []) {
            return;
        }
        $reachable = [$this->steps[0]->id => true];
        $queue = [$this->steps[0]];
        while ($queue !== []) {
            $step = array_shift($queue);
            $targets = $step->targets();
            if ($step->defaultTarget === null) {
                $sequential = $this->sequentialTarget($step->id);
                if ($sequential !== null) {
                    $targets[] = $sequential;
                }
            }
            foreach ($targets as $target) {
                if ($target === FormStep::TARGET_SUBMIT || isset($reachable[$target])) {
                    continue;
                }
                $next = $this->findStep($target);
                if ($next !== null) {
                    $reachable[$target] = true;
                    $queue[] = $next;
                }
            }
        }
        foreach ($this->steps as $step) {
            if (!isset($reachable[$step->id])) {
                throw new FormSchemaException("Step [{$step->title}] cannot be reached from the first step. Point a branch at it or remove it.");
            }
        }
    }

    /**
     * Progression must always be able to finish: following only unconditional
     * destinations must never revisit a step.
     */
    private function assertTerminates(): void
    {
        foreach ($this->steps as $start) {
            $seen = [];
            $current = $start;
            while ($current !== null) {
                if (isset($seen[$current->id])) {
                    throw new FormSchemaException("Steps [{$start->title}] and [{$current->title}] form a loop that can never reach the end of the form.");
                }
                $seen[$current->id] = true;
                $target = $current->defaultTarget ?? $this->sequentialTarget($current->id) ?? FormStep::TARGET_SUBMIT;
                $current = $target === FormStep::TARGET_SUBMIT ? null : $this->findStep($target);
            }
        }
    }
}
