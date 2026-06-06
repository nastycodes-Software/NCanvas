<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Components\BuiltInComponentLibrary;
use NCanvas\Engine\Domain\WebComponent;

/**
 * Makes platform-supplied Components part of the ordinary Component library.
 *
 * Everything above this layer — the browser, Component Studio, the resolver,
 * usage tracking, the renderer — sees one library. Built-ins simply appear in
 * it. They are protected masters: writes to a built-in are refused here rather
 * than being special-cased in every caller, and `duplicateComponent` produces a
 * normal editable project Component from one.
 */
final class BuiltInAwareComponentRepository implements WebComponentRepositoryContract
{
    private readonly BuiltInComponentLibrary $builtIn;

    public function __construct(
        private readonly WebComponentRepositoryContract $inner,
        ?BuiltInComponentLibrary $builtIn = null,
    ) {
        // The library is a process-wide singleton; its constructor is private.
        $this->builtIn = $builtIn ?? BuiltInComponentLibrary::instance();
    }

    public function create(WebComponent $component): WebComponent
    {
        return $this->inner->create($component);
    }

    public function update(string $id, array $data): WebComponent
    {
        $this->assertWritable($id);

        return $this->inner->update($id, $data);
    }

    public function saveDefinition(
        string $workspaceId,
        string $id,
        array $document,
        array $publicProps,
        array $slots,
        array $variants,
        int $expectedRevision,
    ): bool {
        $this->assertWritable($id);

        return $this->inner->saveDefinition($workspaceId, $id, $document, $publicProps, $slots, $variants, $expectedRevision);
    }

    public function delete(string $id): void
    {
        $this->assertWritable($id);
        $this->inner->delete($id);
    }

    public function findById(string $id): ?WebComponent
    {
        return $this->inner->findById($id) ?? $this->builtIn->find($id);
    }

    /**
     * Project Components first, then the built-in library.
     *
     * A workspace Component that takes a built-in's identifier shadows it, so a
     * team can replace a supplied Component with their own without renaming
     * every reference.
     *
     * @return WebComponent[]
     */
    public function findByWorkspace(string $workspaceId): array
    {
        $own = $this->inner->findByWorkspace($workspaceId);
        $taken = [];
        foreach ($own as $component) {
            $taken[$component->identifier] = true;
        }

        $builtIn = array_values(array_filter(
            $this->builtIn->all(),
            static fn (WebComponent $component): bool => !isset($taken[$component->identifier]),
        ));

        return [...$own, ...$builtIn];
    }

    public function search(string $workspaceId, string $pattern, int $limit = 10): array
    {
        $own = $this->inner->search($workspaceId, $pattern, $limit);
        $taken = [];
        foreach ($own as $component) {
            $taken[$component->identifier] = true;
        }

        // The pattern is a LIKE pattern; for the in-memory built-ins the
        // literal words are enough.
        $needle = mb_strtolower(str_replace(['\\%', '\\_', '%'], ['%', '_', ''], $pattern));
        $builtIn = array_values(array_filter(
            $this->builtIn->all(),
            static fn (WebComponent $component): bool => !isset($taken[$component->identifier])
                && ($needle === '' || str_contains(mb_strtolower($component->name . ' ' . $component->identifier . ' ' . ($component->description ?? '')), $needle)),
        ));

        return array_slice([...$own, ...$builtIn], 0, $limit);
    }

    public function findByIdentifier(string $workspaceId, string $identifier): ?WebComponent
    {
        return $this->inner->findByIdentifier($workspaceId, $identifier)
            ?? $this->builtIn->findByIdentifier($identifier);
    }

    private function assertWritable(string $id): void
    {
        if ($this->builtIn->find($id) !== null) {
            throw new \RuntimeException(
                'Built-in Components cannot be edited in place. Duplicate it to get an editable project Component.',
            );
        }
    }
}
