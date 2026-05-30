<?php

declare(strict_types=1);

namespace NCanvas\Framework\Http;

/**
 * The shared body of the two user-facing exception classes: a key, its
 * parameters, a status and a code, with the message written from the key in
 * the request's language when the exception is created.
 */
trait RefusalDetails
{
    /** @var array<string, string|int|float> */
    public readonly array $params;

    /**
     * @param array<string, string|int|float> $params
     */
    public function __construct(
        public readonly string $key,
        array $params = [],
        public readonly int $status = 400,
        public readonly ?string $errorCode = null,
        ?\Throwable $previous = null,
    ) {
        $this->params = $params;
        parent::__construct(\NCanvas\t($key, $params), $status, $previous);
    }

    public function refusalKey(): string
    {
        return $this->key;
    }

    public function refusalStatus(): int
    {
        return $this->status;
    }

    public function refusalCode(): ?string
    {
        return $this->errorCode;
    }

    /**
     * @return array<string, string|int|float>
     */
    public function details(): array
    {
        return array_filter($this->params, static fn ($value) => is_string($value) || is_int($value) || is_float($value));
    }
}
