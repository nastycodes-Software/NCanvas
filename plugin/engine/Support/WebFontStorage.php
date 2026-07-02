<?php

declare(strict_types=1);

namespace NCanvas\Engine\Support;

use NCanvas\Framework\Http\Message\UploadedFileInterface;

final class WebFontStorage
{
    public const MAX_BYTES = 10485760;

    /** @var array<string, array{format: string, mime: string}> */
    private const SIGNATURES = [
        'wOF2' => ['format' => 'woff2', 'mime' => 'font/woff2'],
        'wOFF' => ['format' => 'woff', 'mime' => 'font/woff'],
        'OTTO' => ['format' => 'otf', 'mime' => 'font/otf'],
        "\x00\x01\x00\x00" => ['format' => 'ttf', 'mime' => 'font/ttf'],
    ];

    public function __construct(private readonly string $publicRoot)
    {
    }

    /** @return array{sha256: string, format: string, mime_type: string, file_size: int, storage_path: string, public_url: string} */
    public function storeUpload(UploadedFileInterface $file, string $workspaceId): array
    {
        return $this->storeBytes($this->readUpload($file), $workspaceId);
    }

    /**
     * The bytes of an uploaded font, at most {@see MAX_BYTES}; nothing is
     * stored yet. What a caller reads when it has to know the size first.
     */
    public function readUpload(UploadedFileInterface $file): string
    {
        if ($file->getError() !== UPLOAD_ERR_OK) throw new \RuntimeException('Font upload failed.');
        $declaredSize = $file->getSize();
        if ($declaredSize !== null && $declaredSize > self::MAX_BYTES) throw new \RuntimeException('Font exceeds the 10 MB size limit.');
        $stream = $file->getStream();
        if ($stream->isSeekable()) $stream->rewind();
        $bytes = $stream->read(self::MAX_BYTES + 1);
        if (!$stream->eof() || strlen($bytes) > self::MAX_BYTES) throw new \RuntimeException('Font exceeds the 10 MB size limit.');
        return $bytes;
    }

    /**
     * What storing these bytes would store — validated (size, font
     * signature) without writing anything.
     *
     * @return array{sha256: string, format: string, mime_type: string, file_size: int}
     */
    public function inspect(string $bytes): array
    {
        $size = strlen($bytes);
        if ($size === 0) throw new \InvalidArgumentException('Font file is empty.');
        if ($size > self::MAX_BYTES) throw new \InvalidArgumentException('Font exceeds the 10 MB size limit.');
        $type = $this->detect($bytes);
        return ['sha256' => hash('sha256', $bytes), 'format' => $type['format'], 'mime_type' => $type['mime'], 'file_size' => $size];
    }

    /** @return array{sha256: string, format: string, mime_type: string, file_size: int, storage_path: string, public_url: string} */
    public function storeBytes(string $bytes, string $workspaceId): array
    {
        $inspected = $this->inspect($bytes);
        $size = $inspected['file_size'];
        $type = ['format' => $inspected['format'], 'mime' => $inspected['mime_type']];
        $workspace = $this->safeWorkspace($workspaceId);
        $hash = $inspected['sha256'];
        $relative = 'fonts/' . $workspace . '/' . substr($hash, 0, 2) . '/' . $hash . '.' . $type['format'];
        $target = $this->publicRoot . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $directory = dirname($target);
        if (!wp_mkdir_p($directory)) throw new \RuntimeException('Failed to create font storage directory.');
        if (!is_file($target)) {
            $temporary = $target . '.' . bin2hex(random_bytes(6)) . '.tmp';
            if (file_put_contents($temporary, $bytes, LOCK_EX) !== $size) throw new \RuntimeException('Failed to store font file.');
            if (!\NCanvas\files()->move($temporary, $target)) {
                wp_delete_file($temporary);
                if (!is_file($target)) throw new \RuntimeException('Failed to finalize font file.');
            }
            \NCanvas\files()->chmod($target, 0664);
        }
        return [
            'sha256' => $hash, 'format' => $type['format'], 'mime_type' => $type['mime'], 'file_size' => $size,
            'storage_path' => $target, 'public_url' => NCANVAS_UPLOADS . '/ncanvas/' . $relative,
        ];
    }

    /**
     * The file below this installation's public root that a managed font URL
     * names, or null for a URL that is not one of ours. Whether the file
     * exists is not asked here.
     */
    public function localPath(string $publicUrl): ?string
    {
        if (!str_starts_with($publicUrl, NCANVAS_UPLOADS . '/ncanvas/fonts/') || str_contains($publicUrl, '..') || str_contains($publicUrl, "\0")) return null;
        if (preg_match('~^' . preg_quote(NCANVAS_UPLOADS, '~') . '/ncanvas/fonts/[A-Za-z0-9_-]{1,150}/[a-f0-9]{2}/[a-f0-9]{64}\.[a-z0-9]{2,5}$~', $publicUrl) !== 1) return null;
        return $this->publicRoot . substr($publicUrl, strlen(NCANVAS_UPLOADS . '/ncanvas/'));
    }

    public function delete(string $storagePath): void
    {
        $base = realpath($this->publicRoot . str_replace('/', DIRECTORY_SEPARATOR, 'fonts'));
        $target = realpath($storagePath);
        if ($base !== false && $target !== false && str_starts_with($target, $base . DIRECTORY_SEPARATOR) && is_file($target)) wp_delete_file($target);
    }

    /** @return array{format: string, mime: string} */
    private function detect(string $bytes): array
    {
        $signature = substr($bytes, 0, 4);
        if (!isset(self::SIGNATURES[$signature])) throw new \InvalidArgumentException('Unsupported font signature; only WOFF2, WOFF, OTF, and TTF are accepted.');
        return self::SIGNATURES[$signature];
    }

    private function safeWorkspace(string $workspaceId): string
    {
        if (preg_match('/^[A-Za-z0-9_-]{1,150}$/', $workspaceId) !== 1) throw new \InvalidArgumentException('Invalid workspace identifier.');
        return $workspaceId;
    }
}
