<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Http\UserFacingException;
use NCanvas\Framework\Core\Events\BuildsEventPayloads;
use NCanvas\Framework\Core\Events\EventBusContract;
use NCanvas\Framework\Core\Events\EventContext;
use NCanvas\Engine\Domain\WebDataSet;
use NCanvas\Engine\Exceptions\WebArtifactConflictException;
use NCanvas\Engine\Repositories\WebDataSetRepositoryContract;
use NCanvas\Engine\Repositories\WebsiteRepositoryContract;
use NCanvas\Engine\Support\IdGenerator;

/**
 * Website data sets: named structured content a website owns once and every
 * page reads through the `data.<identifier>` binding source.
 *
 * The service knows nothing about what a document means. It keeps the
 * identifier addressable (a `$repeat` source is a dotted path, so an
 * identifier cannot contain a dot), the document a JSON object or list of a
 * bounded size, and a revision counter so two editors do not overwrite each
 * other unnoticed.
 */
final class WebDataService
{
    use BuildsEventPayloads;

    /** A data set is content, not a database: one megabyte is already a very large menu. */
    private const MAX_DATA_BYTES = 1048576;

    public function __construct(
        private readonly WebDataSetRepositoryContract $dataSets,
        private readonly WebsiteRepositoryContract $websites,
        private readonly IdGenerator $ids,
        private readonly ?EventBusContract $eventBus = null,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listDataSets(string $workspaceId, string $websiteId): array
    {
        $this->requireWebsite($workspaceId, $websiteId);

        return array_map(static fn (WebDataSet $set): array => $set->toArray(), $this->dataSets->findByWebsite($websiteId));
    }

    public function getDataSet(string $workspaceId, string $websiteId, string $id): WebDataSet
    {
        $this->requireWebsite($workspaceId, $websiteId);

        return $this->requireDataSet($websiteId, $id);
    }

    public function findByIdentifier(string $workspaceId, string $websiteId, string $identifier): ?WebDataSet
    {
        $this->requireWebsite($workspaceId, $websiteId);

        return $this->dataSets->findByIdentifier($websiteId, $identifier);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function createDataSet(string $workspaceId, string $websiteId, array $payload, ?EventContext $context = null): WebDataSet
    {
        $this->requireWebsite($workspaceId, $websiteId);
        $identifier = $this->identifier($payload['identifier'] ?? '');
        if ($this->dataSets->findByIdentifier($websiteId, $identifier) !== null) {
            throw UserFacingException::conflict('web.errors.data_set_identifier_taken', ['identifier' => $identifier], 'WEB_IDENTIFIER_TAKEN');
        }
        $now = $this->now();

        $created = $this->dataSets->create(new WebDataSet(
            id: $this->ids->generate('data'),
            websiteId: $websiteId,
            workspaceId: $workspaceId,
            identifier: $identifier,
            name: $this->requiredString($payload['name'] ?? $identifier, 'web.errors.data_set_name_required'),
            description: $this->nullableString($payload['description'] ?? null),
            data: $this->data($payload['data'] ?? []),
            schema: $this->schema($payload['schema'] ?? null),
            revision: 1,
            metadata: is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [],
            createdAt: $now,
            updatedAt: $now,
        ));
        $this->emit('web.data_set.created', ['data_set' => $this->summary($created)], $context, $created->id, 'data_set');

        return $created;
    }

    /**
     * Update a data set. `expected_revision`, when given, must match the stored
     * revision; a stale editor is told so instead of silently winning.
     *
     * @param array<string, mixed> $payload
     */
    public function updateDataSet(string $workspaceId, string $websiteId, string $id, array $payload, ?EventContext $context = null): WebDataSet
    {
        $this->requireWebsite($workspaceId, $websiteId);
        $existing = $this->requireDataSet($websiteId, $id);

        if (array_key_exists('expected_revision', $payload) && $payload['expected_revision'] !== null && (int) $payload['expected_revision'] !== $existing->revision) {
            throw new WebArtifactConflictException(\NCanvas\t('web.errors.data_set_modified_concurrently', ['identifier' => $existing->identifier]));
        }

        $updates = [];
        $changed = [];
        if (array_key_exists('identifier', $payload)) {
            $identifier = $this->identifier($payload['identifier']);
            if ($identifier !== $existing->identifier) {
                $clash = $this->dataSets->findByIdentifier($websiteId, $identifier);
                if ($clash !== null && $clash->id !== $existing->id) {
                    throw UserFacingException::conflict('web.errors.data_set_identifier_taken', ['identifier' => $identifier], 'WEB_IDENTIFIER_TAKEN');
                }
                $updates['identifier'] = $identifier;
                $changed[] = 'identifier';
            }
        }
        if (array_key_exists('name', $payload)) {
            $updates['name'] = $this->requiredString($payload['name'], 'web.errors.data_set_name_required');
            $changed[] = 'name';
        }
        if (array_key_exists('description', $payload)) {
            $updates['description'] = $this->nullableString($payload['description']);
            $changed[] = 'description';
        }
        if (array_key_exists('data', $payload)) {
            $updates['data_json'] = $this->data($payload['data']);
            $changed[] = 'data';
        }
        if (array_key_exists('schema', $payload)) {
            $updates['schema_json'] = $this->schema($payload['schema']);
            $changed[] = 'schema';
        }
        if (array_key_exists('metadata', $payload) && is_array($payload['metadata'])) {
            $updates['metadata_json'] = $payload['metadata'];
            $changed[] = 'metadata';
        }
        if ($updates === []) {
            return $existing;
        }
        $updates['revision'] = $existing->revision + 1;

        $updated = $this->dataSets->update($existing->id, $updates);
        $this->emit('web.data_set.updated', ['data_set' => $this->summary($updated)], $context, $updated->id, 'data_set', $changed);

        return $updated;
    }

    public function deleteDataSet(string $workspaceId, string $websiteId, string $id, ?EventContext $context = null): void
    {
        $this->requireWebsite($workspaceId, $websiteId);
        $existing = $this->requireDataSet($websiteId, $id);
        $this->dataSets->delete($existing->id);
        $this->emit('web.data_set.deleted', ['data_set' => $this->summary($existing)], $context, $existing->id, 'data_set');
    }

    /**
     * The `data` scope every document of a website renders with:
     * `['<identifier>' => <document>, …]`.
     *
     * @return array<string, array<mixed>>
     */
    public function bindingContext(string $websiteId): array
    {
        $context = [];
        foreach ($this->dataSets->findByWebsite($websiteId) as $set) {
            $context[$set->identifier] = $set->data;
        }

        return $context;
    }

    private function requireWebsite(string $workspaceId, string $websiteId): void
    {
        $website = $this->websites->findById($websiteId);
        if ($website === null || $website->workspaceId !== $workspaceId) {
            throw UserFacingException::notFound('web.errors.website_not_found', ['id' => $websiteId], 'WEB_WEBSITE_NOT_FOUND');
        }
    }

    private function requireDataSet(string $websiteId, string $id): WebDataSet
    {
        $set = $this->dataSets->findById($id);
        if ($set === null || $set->websiteId !== $websiteId) {
            throw UserFacingException::notFound('web.errors.data_set_not_found', ['id' => $id], 'WEB_DATA_SET_NOT_FOUND');
        }

        return $set;
    }

    /**
     * An identifier is one path segment of a binding source, so it is lower
     * case and dot-free; `data.opening-hours.rows` has to parse unambiguously.
     */
    private function identifier(mixed $value): string
    {
        $identifier = strtolower(trim((string) $value));
        if ($identifier === '' || preg_match('/^[a-z0-9][a-z0-9_-]{0,79}$/', $identifier) !== 1) {
            throw UserFacingException::invalid('web.errors.data_set_identifier_invalid');
        }

        return $identifier;
    }

    /**
     * @return array<mixed>
     */
    private function data(mixed $value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (!is_array($decoded)) {
                throw UserFacingException::invalid('web.errors.data_set_content_invalid');
            }
            $value = $decoded;
        }
        if (!is_array($value)) {
            throw UserFacingException::invalid('web.errors.data_set_content_invalid');
        }
        $encoded = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($encoded === false) {
            throw UserFacingException::invalid('web.errors.data_set_content_unencodable');
        }
        if (strlen($encoded) > self::MAX_DATA_BYTES) {
            throw UserFacingException::invalid('web.errors.data_set_too_large');
        }

        return $value;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function schema(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_string($value)) {
            $value = json_decode($value, true);
        }
        if (!is_array($value)) {
            throw UserFacingException::invalid('web.errors.data_set_schema_invalid');
        }

        return $value;
    }

    /** @return array<string, mixed> */
    private function summary(WebDataSet $set): array
    {
        $array = $set->toArray();
        unset($array['data'], $array['schema']);

        return $array;
    }

    /** @param array<string, mixed> $payload @param list<string> $changed */
    private function emit(string $event, array $payload, ?EventContext $context, string $entityId, string $entityType, array $changed = []): void
    {
        $this->eventBus?->emit($event, $this->eventPayload($payload, $context, $entityId, $entityType, $changed), $context);
    }

    private function now(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);
    }

    private function requiredString(mixed $value, string $key): string
    {
        $string = trim((string) $value);
        if ($string === '') {
            throw UserFacingException::invalid($key);
        }

        return $string;
    }

    private function nullableString(mixed $value): ?string
    {
        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }
}
