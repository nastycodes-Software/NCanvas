<?php

declare(strict_types=1);

namespace NCanvas\Engine\Domain;

use NCanvas\Engine\Forms\FormAction;
use NCanvas\Engine\Forms\FormSchema;
use NCanvas\Engine\Forms\FormSettings;
use NCanvas\Engine\Forms\RenderableForm;

/**
 * A managed form: the form of one website, or one of the form library.
 *
 * `websiteId` names the website the form belongs to. Without one it is a
 * library form: a website takes a copy of it, which is then its own.
 *
 * The form owns its schema, validation, logic and submissions. Components
 * reference it; themes style it; pages never contain a copy of it.
 */
final class WebForm
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    /**
     * Metadata of a website's form taken from the library: the key of the
     * library form. The key and not the id, as an id anywhere in a row counts
     * as a use of what it names, and the copy does not use the original.
     */
    public const LIBRARY_FORM = 'library_form';
    public const STATUSES = [self::STATUS_DRAFT, self::STATUS_PUBLISHED];

    /**
     * @param list<FormAction> $actions
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public readonly string $id,
        public readonly string $workspaceId,
        public readonly string $name,
        public readonly string $identifier,
        public readonly ?string $description,
        public readonly string $status,
        public readonly FormSchema $schema,
        public readonly FormSettings $settings,
        public readonly array $actions,
        public readonly int $revision,
        public readonly ?string $publishedAt,
        public readonly int $submissionCount,
        public readonly ?string $lastSubmissionAt,
        public readonly array $metadata,
        public readonly string $createdAt,
        public readonly ?string $updatedAt,
        public readonly ?string $deletedAt = null,
        public readonly ?string $websiteId = null,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromArray(array $row): self
    {
        $status = (string) ($row['status'] ?? self::STATUS_DRAFT);
        // Parsed first so the actions can be checked against it: an e-mail
        // action may address a field, and which fields exist is the schema's
        // answer to give.
        $schema = FormSchema::fromArray(self::decode($row['schema_json'] ?? null));

        return new self(
            id: (string) $row['id'],
            workspaceId: (string) ($row['workspace_id'] ?? ''),
            name: (string) ($row['name'] ?? ''),
            identifier: (string) ($row['identifier'] ?? ''),
            description: self::nullableString($row['description'] ?? null),
            status: in_array($status, self::STATUSES, true) ? $status : self::STATUS_DRAFT,
            schema: $schema,
            settings: FormSettings::fromArray(self::decode($row['settings_json'] ?? null)),
            // Without the schema here: a stored form must always open. A field
            // reference that no longer resolves is dropped when the release is
            // exported and reported when the author next saves, rather than
            // making the form impossible to load and therefore to repair.
            actions: FormAction::listFromArray(self::decodeList($row['actions_json'] ?? null)),
            revision: max(1, (int) ($row['revision'] ?? 1)),
            publishedAt: self::nullableString($row['published_at'] ?? null),
            submissionCount: (int) ($row['submission_count'] ?? 0),
            lastSubmissionAt: self::nullableString($row['last_submission_at'] ?? null),
            metadata: self::decode($row['metadata_json'] ?? null),
            createdAt: (string) ($row['created_at'] ?? ''),
            updatedAt: self::nullableString($row['updated_at'] ?? null),
            deletedAt: self::nullableString($row['deleted_at'] ?? null),
            websiteId: self::nullableString($row['website_id'] ?? null),
        );
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED && $this->deletedAt === null;
    }

    public function toRenderable(): RenderableForm
    {
        return new RenderableForm($this->id, $this->name, $this->revision, $this->schema, $this->settings, $this->actions);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'workspace_id' => $this->workspaceId,
            'website_id' => $this->websiteId,
            'name' => $this->name,
            'identifier' => $this->identifier,
            'description' => $this->description,
            'status' => $this->status,
            'schema' => $this->schema->toArray(),
            'settings' => $this->settings->toArray(),
            'actions' => array_map(static fn (FormAction $action): array => $action->toArray(), $this->actions),
            'revision' => $this->revision,
            'published_at' => $this->publishedAt,
            'submission_count' => $this->submissionCount,
            'last_submission_at' => $this->lastSubmissionAt,
            'step_count' => count($this->schema->steps),
            'field_count' => count($this->schema->fields()),
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'deleted_at' => $this->deletedAt,
        ];
    }

    /** A compact shape for overview lists, without the full schema payload. */
    /** @return array<string, mixed> */
    public function toSummary(): array
    {
        return [
            'id' => $this->id,
            'workspace_id' => $this->workspaceId,
            'website_id' => $this->websiteId,
            'name' => $this->name,
            'identifier' => $this->identifier,
            'description' => $this->description,
            'status' => $this->status,
            'revision' => $this->revision,
            'published_at' => $this->publishedAt,
            'submission_count' => $this->submissionCount,
            'last_submission_at' => $this->lastSubmissionAt,
            'step_count' => count($this->schema->steps),
            'field_count' => count($this->schema->fields()),
            'library_form' => is_string($this->metadata[self::LIBRARY_FORM] ?? null) ? $this->metadata[self::LIBRARY_FORM] : null,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    /** @return array<string, mixed> */
    private static function decode(mixed $value): array
    {
        $decoded = is_array($value) ? $value : json_decode((string) ($value ?? ''), true);

        return is_array($decoded) ? $decoded : [];
    }

    /** @return list<mixed> */
    private static function decodeList(mixed $value): array
    {
        $decoded = is_array($value) ? $value : json_decode((string) ($value ?? ''), true);

        return is_array($decoded) && array_is_list($decoded) ? $decoded : [];
    }

    private static function nullableString(mixed $value): ?string
    {
        return isset($value) && $value !== '' ? (string) $value : null;
    }
}
