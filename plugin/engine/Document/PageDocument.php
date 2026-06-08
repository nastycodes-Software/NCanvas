<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Document;

/**
 * A page document: the serializable root wrapper around the node tree.
 */
final class PageDocument
{
    public const SCHEMA_VERSION = 2;
    public const MAX_NODES = 5000;
    public const MAX_DEPTH = 15;

    private function __construct(
        public readonly DocumentNode $root,
        public readonly int $schemaVersion = self::SCHEMA_VERSION,
    ) {
    }

    public static function empty(string $rootId): self
    {
        return new self(DocumentNode::create($rootId, 'page', null, [], [], ['role' => 'root']));
    }

    public static function fromRoot(DocumentNode $root): self
    {
        if ($root->type !== 'page') {
            throw new DocumentException('Document root must be of type "page".');
        }

        return new self($root);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['root']) || !is_array($data['root'])) {
            throw new DocumentException('Document requires a "root" object.');
        }

        return new self(
            DocumentNode::fromArray($data['root']),
            (int) ($data['version'] ?? self::SCHEMA_VERSION),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'version' => $this->schemaVersion,
            'root' => $this->root->toArray(),
        ];
    }

    public function findNode(string $nodeId): ?DocumentNode
    {
        return $this->root->find($nodeId);
    }

    public function requireNode(string $nodeId): DocumentNode
    {
        $node = $this->findNode($nodeId);
        if ($node === null) {
            throw new DocumentException(sprintf('Node [%s] not found.', $nodeId));
        }

        return $node;
    }

    public function withRoot(DocumentNode $root): self
    {
        return new self($root, $this->schemaVersion);
    }
}
