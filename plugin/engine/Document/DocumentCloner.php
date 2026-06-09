<?php

declare(strict_types=1);

namespace NCanvas\Engine\Document;

use NCanvas\Engine\Support\IdGenerator;

final class DocumentCloner
{
    public function __construct(private readonly IdGenerator $ids)
    {
    }

    public function clone(PageDocument $document): PageDocument
    {
        return PageDocument::fromRoot($this->cloneNode($document->root));
    }

    private function cloneNode(DocumentNode $node): DocumentNode
    {
        return new DocumentNode(
            id: $this->ids->generate('node'),
            type: $node->type,
            name: $node->name,
            children: array_map(fn (DocumentNode $child): DocumentNode => $this->cloneNode($child), $node->children),
            props: $node->props,
            styles: $node->styles,
            responsiveStyles: $node->responsiveStyles,
            visibility: $node->visibility,
            bindings: $node->bindings,
            metadata: $node->metadata,
            classes: $node->classes,
        );
    }
}
