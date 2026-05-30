<?php

declare(strict_types=1);

namespace NCanvas\Framework\Http\Message;

interface UploadedFileInterface
{
    public function getStream(): Stream;

    public function getSize(): ?int;

    public function getError(): int;

    public function getClientFilename(): ?string;

    public function getClientMediaType(): ?string;
}
