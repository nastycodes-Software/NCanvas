<?php

declare(strict_types=1);

namespace NCanvas\Engine\Domain;

use NCanvas\Engine\Forms\FieldType;
use NCanvas\Engine\Forms\FormField;
use NCanvas\Engine\Forms\FormSchema;

/**
 * A received submission.
 *
 * Values are stored keyed by field name and are the *validated* values only —
 * nothing outside the schema is persisted. Presentation is resolved against the
 * schema at read time, so a submission is always shown with the labels and
 * option texts the visitor actually saw where those still exist.
 */
final class WebFormSubmission
{
    public const STATUS_NEW = 'new';
    public const STATUS_READ = 'read';
    public const STATUS_ARCHIVED = 'archived';
    public const STATUS_SPAM = 'spam';
    public const STATUSES = [self::STATUS_NEW, self::STATUS_READ, self::STATUS_ARCHIVED, self::STATUS_SPAM];

    /**
     * @param array<string, mixed> $values
     * @param list<array<string, mixed>> $files
     * @param list<array<string, mixed>> $actionResults
     */
    public function __construct(
        public readonly string $id,
        public readonly string $formId,
        public readonly string $workspaceId,
        public readonly ?string $websiteId,
        public readonly ?string $pageId,
        public readonly array $values,
        public readonly array $files,
        public readonly int $schemaRevision,
        public readonly string $status,
        public readonly ?string $readAt,
        public readonly ?string $ipAddress,
        public readonly ?string $userAgent,
        public readonly ?string $referrer,
        public readonly ?string $origin,
        public readonly ?string $dedupeHash,
        public readonly array $actionResults,
        public readonly string $createdAt,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromArray(array $row): self
    {
        $status = (string) ($row['status'] ?? self::STATUS_NEW);

        return new self(
            id: (string) $row['id'],
            formId: (string) ($row['form_id'] ?? ''),
            workspaceId: (string) ($row['workspace_id'] ?? ''),
            websiteId: self::nullableString($row['website_id'] ?? null),
            pageId: self::nullableString($row['page_id'] ?? null),
            values: self::decodeMap($row['values_json'] ?? '{}'),
            files: self::decodeList($row['files_json'] ?? '[]'),
            schemaRevision: max(1, (int) ($row['schema_revision'] ?? 1)),
            status: in_array($status, self::STATUSES, true) ? $status : self::STATUS_NEW,
            readAt: self::nullableString($row['read_at'] ?? null),
            ipAddress: self::nullableString($row['ip_address'] ?? null),
            userAgent: self::nullableString($row['user_agent'] ?? null),
            referrer: self::nullableString($row['referrer'] ?? null),
            origin: self::nullableString($row['origin'] ?? null),
            dedupeHash: self::nullableString($row['dedupe_hash'] ?? null),
            actionResults: self::decodeList($row['action_results_json'] ?? '[]'),
            createdAt: (string) ($row['created_at'] ?? ''),
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'form_id' => $this->formId,
            'workspace_id' => $this->workspaceId,
            'website_id' => $this->websiteId,
            'page_id' => $this->pageId,
            'values' => $this->values,
            'files' => $this->files,
            'schema_revision' => $this->schemaRevision,
            'status' => $this->status,
            'read_at' => $this->readAt,
            'ip_address' => $this->ipAddress,
            'user_agent' => $this->userAgent,
            'referrer' => $this->referrer,
            'origin' => $this->origin,
            'action_results' => $this->actionResults,
            'created_at' => $this->createdAt,
        ];
    }

    /**
     * Present the submission through a schema: ordered, labelled, human-readable
     * entries so the UI never has to show a raw value map.
     *
     * @return array<string, mixed>
     */
    public function present(FormSchema $schema): array
    {
        $entries = [];
        $seen = [];

        foreach ($schema->fields() as $field) {
            if (!array_key_exists($field->key, $this->values) && $field->type !== FieldType::File) {
                continue;
            }
            $seen[$field->key] = true;
            $entries[] = $this->entry($field, $this->values[$field->key] ?? null);
        }

        // A field removed from the schema after a submission arrived still has to
        // be readable, otherwise history silently loses data.
        foreach ($this->values as $key => $value) {
            if (isset($seen[$key])) {
                continue;
            }
            $entries[] = [
                'key' => (string) $key,
                'label' => (string) $key,
                'type' => 'text',
                'display' => self::stringify($value),
                'value' => $value,
                'removed' => true,
                'files' => [],
            ];
        }

        return [
            ...$this->toArray(),
            'entries' => $entries,
            'summary' => $this->summaryLine($entries),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function entry(FormField $field, mixed $value): array
    {
        if ($field->type === FieldType::File) {
            $files = array_values(array_filter(
                $this->files,
                static fn (array $file): bool => ($file['field'] ?? null) === $field->key,
            ));

            return [
                'key' => $field->key,
                'label' => $field->label,
                'type' => $field->type->value,
                'display' => $files === [] ? '—' : implode(', ', array_map(static fn (array $file): string => (string) ($file['name'] ?? 'file'), $files)),
                'value' => null,
                'removed' => false,
                'files' => $files,
            ];
        }

        $display = match (true) {
            $field->type->isBoolean() => \NCanvas\t($value ? 'web.forms.mail.yes' : 'web.forms.mail.no'),
            is_array($value) => implode(', ', array_map(static fn (mixed $item): string => $field->labelForValue((string) $item), $value)),
            $field->options !== [] && is_scalar($value) => $field->labelForValue((string) $value),
            default => self::stringify($value),
        };

        return [
            'key' => $field->key,
            'label' => $field->label,
            'type' => $field->type->value,
            'display' => $display === '' ? '—' : $display,
            'value' => $value,
            'removed' => false,
            'files' => [],
        ];
    }

    /** @param list<array<string, mixed>> $entries */
    private function summaryLine(array $entries): string
    {
        foreach ($entries as $entry) {
            if (in_array($entry['type'], ['email', 'text', 'textarea'], true) && $entry['display'] !== '—') {
                return mb_substr((string) $entry['display'], 0, 120);
            }
        }
        foreach ($entries as $entry) {
            if ($entry['display'] !== '—') {
                return mb_substr((string) $entry['display'], 0, 120);
            }
        }

        return 'Submission';
    }

    private static function stringify(mixed $value): string
    {
        if (is_bool($value)) {
            return \NCanvas\t($value ? 'web.forms.mail.yes' : 'web.forms.mail.no');
        }
        if (is_array($value)) {
            return implode(', ', array_map(static fn (mixed $item): string => self::stringify($item), $value));
        }

        return trim((string) (is_scalar($value) ? $value : ''));
    }

    /** @return array<string, mixed> */
    private static function decodeMap(mixed $value): array
    {
        $decoded = is_array($value) ? $value : json_decode((string) $value, true);

        return is_array($decoded) ? $decoded : [];
    }

    /** @return list<array<string, mixed>> */
    private static function decodeList(mixed $value): array
    {
        $decoded = is_array($value) ? $value : json_decode((string) $value, true);
        if (!is_array($decoded) || !array_is_list($decoded)) {
            return [];
        }

        return array_values(array_filter($decoded, 'is_array'));
    }

    private static function nullableString(mixed $value): ?string
    {
        return isset($value) && $value !== '' ? (string) $value : null;
    }
}
