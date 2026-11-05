<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Creation;

use NCanvas\Engine\Domain\WebComponent;
use NCanvas\Engine\Repositories\WebComponentRepositoryContract;

/**
 * The Components of a plan, readable like stored ones.
 *
 * Previewing and validating a plan uses the production resolver and
 * renderer; they read Components through the repository contract, so the
 * plan's masters are served from memory under their plan ids. Anything the
 * plan does not define falls through to the real library (built-ins).
 * Nothing can be written: a plan is not stored until it is instantiated.
 */
final class PlanComponentRepository implements WebComponentRepositoryContract
{
    /** @var array<string, WebComponent> */
    private array $components = [];

    public function __construct(private readonly string $workspaceId, private readonly ?WebComponentRepositoryContract $fallback = null)
    {
    }

    /**
     * @param array{document: array<string, mixed>, public_props: list<array<string, mixed>>, slots: list<array<string, mixed>>, variants: list<array<string, mixed>>} $definition
     * @param array<string, mixed> $metadata
     */
    public function add(string $id, string $identifier, string $name, ?string $category, array $definition, array $metadata = []): void
    {
        $this->components[$id] = new WebComponent(
            id: $id,
            workspaceId: $this->workspaceId,
            name: $name,
            identifier: $identifier,
            category: $category,
            description: null,
            icon: null,
            document: $definition['document'],
            publicProps: $definition['public_props'],
            slots: $definition['slots'],
            variants: $definition['variants'],
            revision: 1,
            metadata: $metadata,
            createdAt: '2026-01-01T00:00:00+00:00',
            updatedAt: null,
        );
    }

    public function create(WebComponent $component): WebComponent
    {
        throw new \LogicException('A plan preview cannot store Components.');
    }

    public function update(string $id, array $data): WebComponent
    {
        throw new \LogicException('A plan preview cannot store Components.');
    }

    public function saveDefinition(string $workspaceId, string $id, array $document, array $publicProps, array $slots, array $variants, int $expectedRevision): bool
    {
        throw new \LogicException('A plan preview cannot store Components.');
    }

    public function delete(string $id): void
    {
        throw new \LogicException('A plan preview cannot delete Components.');
    }

    public function findById(string $id): ?WebComponent
    {
        return $this->components[$id] ?? $this->fallback?->findById($id);
    }

    public function findByWorkspace(string $workspaceId): array
    {
        return array_values($this->components);
    }

    public function search(string $workspaceId, string $pattern, int $limit = 10): array
    {
        return [];
    }

    public function findByIdentifier(string $workspaceId, string $identifier): ?WebComponent
    {
        foreach ($this->components as $component) {
            if ($component->identifier === $identifier) {
                return $component;
            }
        }

        return $this->fallback?->findByIdentifier($workspaceId, $identifier);
    }
}
