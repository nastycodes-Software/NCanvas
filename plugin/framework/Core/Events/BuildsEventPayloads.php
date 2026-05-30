<?php

declare(strict_types=1);

namespace NCanvas\Framework\Core\Events;

trait BuildsEventPayloads
{
    /**
     * @param array<string, mixed> $payload
     * @param string[] $changedFields
     * @return array<string, mixed>
     */
    protected function eventPayload(
        array $payload = [],
        ?EventContext $context = null,
        string|int|null $entityId = null,
        ?string $entityType = null,
        array $changedFields = [],
    ): array {
        $eventPayload = [];

        if ($entityType !== null && $entityType !== '') {
            $eventPayload['entity_type'] = $entityType;
        }

        if ($entityId !== null && $entityId !== '') {
            $eventPayload['entity_id'] = $entityId;
        }

        $changedFields = array_values(array_unique(array_filter(
            array_map(static fn (mixed $field): string => (string) $field, $changedFields),
            static fn (string $field): bool => $field !== ''
        )));

        if ($changedFields !== []) {
            $eventPayload['changed_fields'] = $changedFields;
        }

        if ($context !== null) {
            $eventPayload['occurred_at'] = $context->getOccurredAt()->format(\DateTimeInterface::ATOM);

            $actor = array_filter([
                'id' => $context->getActorId(),
                'type' => $context->getActorType(),
            ], static fn (mixed $value): bool => $value !== null && $value !== '');

            if ($actor !== []) {
                $eventPayload['actor'] = $actor;
            }
        }

        return array_replace($eventPayload, $payload);
    }
}