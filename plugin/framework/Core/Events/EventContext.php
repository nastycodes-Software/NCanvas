<?php

declare(strict_types=1);

namespace NCanvas\Framework\Core\Events;

/**
 * Immutable metadata describing where and why an event was emitted.
 */
final class EventContext
{
    private readonly \DateTimeImmutable $occurredAt;

    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        private readonly string $source = 'system',
        private readonly ?string $actorId = null,
        private readonly ?string $actorType = null,
        private readonly ?string $correlationId = null,
        private readonly ?string $requestId = null,
        private readonly array $metadata = [],
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        $this->occurredAt = $occurredAt ?? new \DateTimeImmutable();
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public static function system(array $metadata = []): self
    {
        return new self(metadata: $metadata);
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public static function fromSource(
        string $source,
        ?string $actorId = null,
        ?string $actorType = null,
        array $metadata = [],
        ?string $correlationId = null,
        ?string $requestId = null,
    ): self {
        return new self($source, $actorId, $actorType, $correlationId, $requestId, $metadata);
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function getActorId(): ?string
    {
        return $this->actorId;
    }

    public function getActorType(): ?string
    {
        return $this->actorType;
    }

    public function getCorrelationId(): ?string
    {
        return $this->correlationId;
    }

    public function getRequestId(): ?string
    {
        return $this->requestId;
    }

    /**
     * @return array<string, mixed>
     */
    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function getOccurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public function withActor(?string $actorId, ?string $actorType = null): self
    {
        return new self(
            source: $this->source,
            actorId: $actorId,
            actorType: $actorType ?? $this->actorType,
            correlationId: $this->correlationId,
            requestId: $this->requestId,
            metadata: $this->metadata,
            occurredAt: $this->occurredAt,
        );
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function withMetadata(array $metadata): self
    {
        return new self(
            source: $this->source,
            actorId: $this->actorId,
            actorType: $this->actorType,
            correlationId: $this->correlationId,
            requestId: $this->requestId,
            metadata: array_merge($this->metadata, $metadata),
            occurredAt: $this->occurredAt,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'source' => $this->source,
            'actor_id' => $this->actorId,
            'actor_type' => $this->actorType,
            'correlation_id' => $this->correlationId,
            'request_id' => $this->requestId,
            'occurred_at' => $this->occurredAt->format(\DateTimeInterface::ATOM),
            'metadata' => $this->metadata,
        ];
    }
}