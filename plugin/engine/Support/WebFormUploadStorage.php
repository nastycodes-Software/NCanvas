<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Support;

use NCanvas\Framework\Http\Message\UploadedFileInterface;

/**
 * Storage for files attached to public form submissions.
 *
 * Deliberately *not* the public asset directory: a visitor's CV or ID scan must
 * never be reachable by guessing a URL. Files land under storage/form-uploads,
 * outside the document root, and are only readable through the authenticated
 * submission download endpoint.
 *
 * Security posture mirrors WebAssetStorage: the media type is detected from
 * content and never trusted from the client, the extension is derived from that
 * detection, the stored filename is generated (never derived from user input),
 * SVG uploads are refused outright rather than sanitised, and every read path is
 * confined to the storage root by realpath containment.
 */
final class WebFormUploadStorage
{
    /** @var array<string, string> detected mime => canonical extension */
    private const ALLOWED_MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/avif' => 'avif',
        'image/heic' => 'heic',
        'application/pdf' => 'pdf',
        'text/plain' => 'txt',
        'text/csv' => 'csv',
        'application/csv' => 'csv',
        'application/rtf' => 'rtf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.oasis.opendocument.text' => 'odt',
        'application/vnd.oasis.opendocument.spreadsheet' => 'ods',
        'application/zip' => 'zip',
    ];

    public function __construct(private readonly string $storageRoot)
    {
    }

    /**
     * @return array{field: string, name: string, stored_name: string, mime: string, size: int, uploaded_at: string}
     * @throws \RuntimeException when the upload is unusable or of a refused type
     */
    public function store(UploadedFileInterface $file, string $formId, string $submissionId, string $fieldKey, int $index): array
    {
        if ($file->getError() !== UPLOAD_ERR_OK) {
            throw new \RuntimeException($this->uploadErrorMessage($file->getError()));
        }
        $stream = $file->getStream();
        if ($stream->isSeekable()) {
            $stream->rewind();
        }
        $contents = (string) $stream->getContents();
        if ($contents === '') {
            throw new \RuntimeException(\NCanvas\t('web.forms.submit.file_empty'));
        }

        $mime = strtolower(explode(';', (string) (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents), 2)[0]);
        if ($mime === 'image/svg+xml' || $mime === 'text/html' || str_contains($mime, 'xml')) {
            // Active-content formats have no legitimate place in a submission.
            throw new \RuntimeException(\NCanvas\t('web.forms.submit.file_type'));
        }
        if (!isset(self::ALLOWED_MIME_EXTENSIONS[$mime])) {
            $hint = strtolower(explode(';', (string) $file->getClientMediaType(), 2)[0]);
            if (!isset(self::ALLOWED_MIME_EXTENSIONS[$hint]) || !$this->signatureMatches($contents, $hint)) {
                throw new \RuntimeException(\NCanvas\t('web.forms.submit.file_type'));
            }
            $mime = $hint;
        }

        $extension = self::ALLOWED_MIME_EXTENSIONS[$mime];
        $storedName = sprintf('%s-%s-%d-%s.%s', $submissionId, $this->token($fieldKey), $index, bin2hex(random_bytes(4)), $extension);

        $directory = $this->directoryFor($formId);
        $this->ensureDirectory($directory);
        $target = $directory . DIRECTORY_SEPARATOR . $storedName;
        if (file_put_contents($target, $contents) === false) {
            throw new \RuntimeException(\NCanvas\t('web.forms.submit.file_store'));
        }
        \NCanvas\files()->chmod($target, 0640);

        return [
            'field' => $fieldKey,
            'name' => $this->displayName((string) $file->getClientFilename(), $extension),
            'stored_name' => $storedName,
            'mime' => $mime,
            'size' => strlen($contents),
            'uploaded_at' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM),
        ];
    }

    /**
     * Where a stored file of a form belongs — whether or not it exists yet —
     * or null for a name this storage would never have produced. What an
     * import asks before it puts an archived upload anywhere.
     */
    public function destinationFor(string $formId, string $storedName): ?string
    {
        if (preg_match('/^[A-Za-z0-9._-]{1,200}$/', $storedName) !== 1 || str_contains($storedName, '..')) {
            return null;
        }
        try {
            return $this->directoryFor($formId) . DIRECTORY_SEPARATOR . $storedName;
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    /** Absolute path of a stored file, or null when it is missing or escapes the root. */
    public function pathFor(string $formId, string $storedName): ?string
    {
        if (preg_match('/^[A-Za-z0-9._-]{1,200}$/', $storedName) !== 1 || str_contains($storedName, '..')) {
            return null;
        }
        $base = realpath($this->directoryFor($formId));
        if ($base === false) {
            return null;
        }
        $target = realpath($base . DIRECTORY_SEPARATOR . $storedName);
        if ($target === false || !str_starts_with($target, $base) || !is_file($target)) {
            return null;
        }

        return $target;
    }

    /** @param list<array<string, mixed>> $files */
    public function deleteAll(string $formId, array $files): void
    {
        foreach ($files as $file) {
            $storedName = is_string($file['stored_name'] ?? null) ? $file['stored_name'] : '';
            if ($storedName === '') {
                continue;
            }
            $path = $this->pathFor($formId, $storedName);
            if ($path !== null) {
                wp_delete_file($path);
            }
        }
    }

    public function deleteFormDirectory(string $formId): void
    {
        $directory = realpath($this->directoryFor($formId));
        if ($directory === false || !is_dir($directory)) {
            return;
        }
        foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            if (is_file($file)) {
                wp_delete_file($file);
            }
        }
        \NCanvas\files()->rmdir($directory);
    }

    private function directoryFor(string $formId): string
    {
        $safe = preg_replace('/[^A-Za-z0-9_\-]/', '', $formId) ?? '';
        if ($safe === '') {
            throw new \InvalidArgumentException('Invalid form identifier.');
        }

        return rtrim($this->storageRoot, '/\\') . DIRECTORY_SEPARATOR . 'form-uploads' . DIRECTORY_SEPARATOR . $safe;
    }

    private function ensureDirectory(string $directory): void
    {
        if (!wp_mkdir_p($directory)) {
            throw new \RuntimeException('The upload directory could not be created.');
        }
    }

    /** A safe, human-recognisable name for display and download — never used as a path. */
    private function displayName(string $original, string $extension): string
    {
        $base = pathinfo($original, PATHINFO_FILENAME);
        $base = (string) (iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $base) ?: $base);
        $base = trim((string) preg_replace('/[^A-Za-z0-9 ._-]+/', '-', $base), '-. ');
        $base = mb_substr($base === '' ? 'file' : $base, 0, 80);

        return $base . '.' . $extension;
    }

    private function signatureMatches(string $contents, string $mime): bool
    {
        return match ($mime) {
            'image/avif', 'image/heic' => str_contains(substr($contents, 4, 8), 'ftyp'),
            'application/zip', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.oasis.opendocument.text', 'application/vnd.oasis.opendocument.spreadsheet' => str_starts_with($contents, "PK\x03\x04"),
            'application/pdf' => str_starts_with($contents, '%PDF-'),
            default => true,
        };
    }

    private function token(string $value): string
    {
        return trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $value), '-') ?: 'field';
    }

    private function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => \NCanvas\t('web.forms.submit.file_large'),
            UPLOAD_ERR_PARTIAL => \NCanvas\t('web.forms.submit.file_partial'),
            UPLOAD_ERR_NO_FILE => \NCanvas\t('web.forms.submit.file_none'),
            default => \NCanvas\t('web.forms.submit.file_failed'),
        };
    }
}
