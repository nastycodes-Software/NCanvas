<?php

declare(strict_types=1);

namespace NCanvas\Engine\Forms;

/**
 * The minimum a renderer needs to draw a managed form.
 *
 * Keeping this separate from the persisted domain object lets the renderer be
 * used from the document pipeline, from Form Studio previews and from tests
 * without dragging repositories along.
 */
final class RenderableForm
{
    /** @param list<FormAction> $actions what happens after a successful submission */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly int $revision,
        public readonly FormSchema $schema,
        public readonly FormSettings $settings,
        public readonly array $actions = [],
    ) {
    }

    /**
     * The e-mails this form sends, in order.
     *
     * @return list<FormAction>
     */
    public function emailActions(): array
    {
        return array_values(array_filter(
            $this->actions,
            static fn (FormAction $action): bool => $action->sendsEmail(),
        ));
    }
}
