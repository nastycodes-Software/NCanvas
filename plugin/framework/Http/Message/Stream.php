<?php

declare(strict_types=1);

namespace NCanvas\Framework\Http\Message;

final class Stream
{
    public function __construct(private readonly string $contents)
    {
    }

    public function __toString(): string
    {
        return $this->contents;
    }

    public function getContents(): string
    {
        return $this->contents;
    }

    public function isSeekable(): bool
    {
        return false;
    }

    public function rewind(): void
    {
    }
}
