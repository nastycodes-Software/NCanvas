<?php

declare(strict_types=1);

namespace NCanvas\Framework\Http\Message;

/** One entry of WordPress's `$_FILES` copy. */
final class UploadedFile implements UploadedFileInterface
{
    public function __construct(
        private readonly string $path,
        private readonly int $size,
        private readonly int $error,
        private readonly string $name,
        private readonly string $type,
    ) {
    }

    /**
     * @param array<string, mixed> $files as PHP builds them, `name[]` fields transposed
     * @return array<string, self|list<self>>
     */
    public static function fromGlobals(array $files): array
    {
        $uploaded = [];
        foreach ($files as $field => $file) {
            if (is_array($file['name'] ?? null)) {
                foreach (array_keys($file['name']) as $i) {
                    $uploaded[$field][] = self::of((string) $file['tmp_name'][$i], $file['size'][$i], $file['error'][$i], (string) $file['name'][$i], (string) $file['type'][$i]);
                }
            } elseif (is_array($file)) {
                $uploaded[$field] = self::of((string) ($file['tmp_name'] ?? ''), $file['size'] ?? 0, $file['error'] ?? UPLOAD_ERR_NO_FILE, (string) ($file['name'] ?? ''), (string) ($file['type'] ?? ''));
            }
        }

        return $uploaded;
    }

    private static function of(string $path, mixed $size, mixed $error, string $name, string $type): self
    {
        return new self($path, (int) $size, (int) $error, $name, $type);
    }

    public function getStream(): Stream
    {
        if ($this->error !== UPLOAD_ERR_OK || !is_uploaded_file($this->path)) {
            throw new \RuntimeException('The uploaded file is not available.');
        }

        return new Stream((string) file_get_contents($this->path));
    }

    public function getSize(): int
    {
        return $this->size;
    }

    public function getError(): int
    {
        return $this->error;
    }

    public function getClientFilename(): string
    {
        return $this->name;
    }

    public function getClientMediaType(): string
    {
        return $this->type;
    }
}
