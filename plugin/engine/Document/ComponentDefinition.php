<?php

declare(strict_types=1);

namespace NCanvas\Engine\Document;

/**
 * Structural contract of a document component type.
 */
final class ComponentDefinition
{
    public const CHILDREN_NONE = 'none';
    public const CHILDREN_ANY = 'any';

    /**
     * @param list<string>|null $allowedParents null = any parent type
     * @param list<string>|null $allowedChildren null = any child type, [] = none
     * @param array<string, mixed> $defaultProps
     * @param array<string, mixed> $defaultStyles
     * @param array<string, mixed> $propSchema simplified schema: name => {type, label?, options?}
     */
    public function __construct(
        public readonly string $type,
        public readonly string $label,
        public readonly string $category,
        public readonly ?array $allowedParents,
        public readonly ?array $allowedChildren,
        public readonly array $defaultProps = [],
        public readonly array $defaultStyles = [],
        public readonly array $propSchema = [],
        public readonly bool $isAbstractRoot = false,
    ) {
    }

    public function allowsChild(string $childType): bool
    {
        if ($this->allowedChildren === null) {
            return true;
        }

        return in_array($childType, $this->allowedChildren, true);
    }

    public function allowsParent(string $parentType): bool
    {
        if ($this->allowedParents === null) {
            return true;
        }

        return in_array($parentType, $this->allowedParents, true);
    }
}
