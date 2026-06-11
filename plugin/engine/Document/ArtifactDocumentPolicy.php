<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Document;

/**
 * Structural contract of the two authorable document shapes.
 *
 * A Component owns exactly one authored element tree — its root — and may
 * compose other Components inside it as `component_instance` nodes. A Page or
 * Page Template never authors elements directly; it composes Components only.
 * Those two rules are what keep Elements → Components → Pages a real hierarchy
 * instead of three interchangeable element documents.
 */
final class ArtifactDocumentPolicy
{
    /**
     * The Page Template's content placeholder.
     *
     * A Page Template describes what surrounds a Page, so it needs to say where
     * the Page itself begins. That position is a node type of its own rather
     * than a Component with special behaviour: it carries no props, no styles
     * and no children, it exists only in a Page Template document, and it never
     * survives into the Page the template creates.
     */
    public const TEMPLATE_CONTENT_TYPE = 'template_content';

    public static function assertComponentDefinition(PageDocument $document): void
    {
        if (count($document->root->children) !== 1 || !in_array($document->root->children[0]->type, ['element', 'wordpress'], true)) {
            throw new DocumentException('A component definition must contain exactly one top-level element tree.');
        }
        self::assertComponentBody($document->root->children[0]);
    }

    public static function assertPageOrTemplate(PageDocument $document, string $artifact = 'Page'): void
    {
        foreach ($document->root->children as $child) {
            if ($child->type !== 'component_instance') {
                throw new DocumentException("{$artifact} document root children must be component_instance nodes.");
            }
        }
    }

    /**
     * A Page Template composes Components and may mark one content position.
     *
     * "At most one" is the whole rule: two placeholders would describe two
     * places for one Page, which has no meaning at instantiation.
     */
    public static function assertTemplate(PageDocument $document): void
    {
        $placeholders = 0;
        foreach ($document->root->children as $child) {
            if ($child->type === self::TEMPLATE_CONTENT_TYPE) {
                $placeholders++;
                if ($child->children !== []) {
                    throw new DocumentException('The Content placeholder cannot contain anything; it marks where the Page begins.');
                }
                continue;
            }
            if ($child->type !== 'component_instance') {
                throw new DocumentException('Template document root children must be component_instance nodes.');
            }
        }
        if ($placeholders > 1) {
            throw new DocumentException('A Page Template can mark only one Content placeholder.');
        }
    }

    /**
     * A component body is built from elements, and may nest other Components.
     * A nested instance is a leaf: everything it renders comes from its master,
     * its props and its slots, never from children authored in this document.
     */
    private static function assertComponentBody(DocumentNode $node): void
    {
        if ($node->type === 'component_instance') {
            if ($node->children !== []) {
                throw new DocumentException('A nested component instance cannot have authored children. Use the component\'s slots instead.');
            }

            return;
        }
        if ($node->type !== 'element' && $node->type !== 'wordpress') {
            throw new DocumentException('Component definitions may contain only element, WordPress and component nodes.');
        }
        foreach ($node->children as $child) {
            self::assertComponentBody($child);
        }
    }
}
