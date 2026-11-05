<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Creation;

/**
 * The complete, deterministic description of a website before it exists.
 *
 * The plan is the bridge between the wizard and the website: the planner
 * turns a brief into a plan, the preview renders the plan, the validator
 * checks it, the instantiator writes it. Every artifact it names — theme,
 * components, forms, template, pages, menus, data set — is described in the
 * shape the existing services take, with plan-local keys instead of database
 * ids, so the same brief always yields the same plan (and a test can compare
 * two plans byte by byte), and a later AI step could rewrite a plan's words
 * without touching how it is written.
 *
 * References inside documents use placeholder ids: an instance's
 * `component_id` is `plancomp__<key>`, a form's `form_id` `planform__<key>`.
 * The instantiator replaces them structurally once the real ids exist.
 */
final class CreationPlan
{
    public const VERSION = 1;
    public const COMPONENT_REF = 'plancomp__';
    public const FORM_REF = 'planform__';

    /** @param array<string, mixed> $data */
    public function __construct(public readonly array $data)
    {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        if ((int) ($data['plan_version'] ?? 0) !== self::VERSION) {
            throw new \InvalidArgumentException('Unsupported creation plan version.');
        }

        return new self($data);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->data;
    }

    /** A stable fingerprint: equal plans have equal fingerprints. */
    public function fingerprint(): string
    {
        return hash('sha256', (string) json_encode($this->data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /** @return list<array<string, mixed>> */
    public function components(): array
    {
        return $this->data['components'];
    }

    /** @return array<string, mixed>|null */
    public function component(string $key): ?array
    {
        foreach ($this->data['components'] as $component) {
            if ($component['key'] === $key) {
                return $component;
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    public function pages(): array
    {
        return $this->data['pages'];
    }

    /** @return array<string, mixed>|null */
    public function page(string $key): ?array
    {
        foreach ($this->data['pages'] as $page) {
            if ($page['key'] === $key) {
                return $page;
            }
        }

        return null;
    }
}
