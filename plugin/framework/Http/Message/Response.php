<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Framework\Http\Message;


/**
 * An immutable HTTP response.
 */
final class Response
{
    private int $statusCode = 200;
    private string $reasonPhrase = 'OK';
    private array $headers = [];
    private string $body = '';
    private string $protocolVersion = '1.1';

    private static array $phrases = [
        200 => 'OK',
        201 => 'Created',
        204 => 'No Content',
        301 => 'Moved Permanently',
        302 => 'Found',
        304 => 'Not Modified',
        400 => 'Bad Request',
        401 => 'Unauthorized',
        403 => 'Forbidden',
        404 => 'Not Found',
        405 => 'Method Not Allowed',
        500 => 'Internal Server Error',
        502 => 'Bad Gateway',
        503 => 'Service Unavailable',
    ];

    public function __construct(
        string $body = '',
        int $status = 200,
        array $headers = []
    ) {
        $this->body = $body;
        $this->statusCode = $status;
        $this->reasonPhrase = self::$phrases[$status] ?? 'Unknown';
        $this->headers = $this->normalizeHeaders($headers);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function withStatus(int $code, string $reasonPhrase = ''): static
    {
        $new = clone $this;
        $new->statusCode = $code;
        $new->reasonPhrase = $reasonPhrase ?: (self::$phrases[$code] ?? 'Unknown');
        return $new;
    }

    public function getReasonPhrase(): string
    {
        return $this->reasonPhrase;
    }

    // Header methods
    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function hasHeader(string $name): bool
    {
        return isset($this->headers[strtolower($name)]);
    }

    public function getHeader(string $name): array
    {
        return $this->headers[strtolower($name)] ?? [];
    }

    public function getHeaderLine(string $name): string
    {
        return implode(', ', $this->getHeader($name));
    }

    public function withHeader(string $name, $value): static
    {
        $new = clone $this;
        $new->headers[strtolower($name)] = is_array($value) ? $value : [$value];
        return $new;
    }

    public function withAddedHeader(string $name, $value): static
    {
        $new = clone $this;
        $key = strtolower($name);
        $new->headers[$key] = array_merge($new->headers[$key] ?? [], is_array($value) ? $value : [$value]);
        return $new;
    }

    public function withoutHeader(string $name): static
    {
        $new = clone $this;
        unset($new->headers[strtolower($name)]);
        return $new;
    }

    // Message methods
    public function getProtocolVersion(): string
    {
        return $this->protocolVersion;
    }

    public function withProtocolVersion(string $version): static
    {
        $new = clone $this;
        $new->protocolVersion = $version;
        return $new;
    }

    /**
     * Get body as string (helper method)
     */
    public function getBodyAsString(): string
    {
        return $this->body;
    }

    /**
     * Create a JSON response
     */
    public static function json(mixed $data, int $status = 200): self
    {
        // Text from outside — a mail subject, a remote server's error line —
        // is not always valid UTF-8; a replacement character beats failing
        // the whole response. Whatever still cannot be encoded is named,
        // instead of surfacing as a TypeError on the body argument.
        $body = json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
        if ($body === false) {
            throw new \JsonException('The response could not be encoded as JSON: ' . json_last_error_msg(), json_last_error());
        }

        return new self(
            $body,
            $status,
            ['Content-Type' => 'application/json']
        );
    }

    /**
     * Create an HTML response
     */
    public static function html(string $html, int $status = 200): self
    {
        return new self(
            $html,
            $status,
            ['Content-Type' => 'text/html; charset=utf-8']
        );
    }

    /**
     * Create a plain text response
     */
    public static function text(string $text, int $status = 200): self
    {
        return new self(
            $text,
            $status,
            ['Content-Type' => 'text/plain; charset=utf-8']
        );
    }

    /**
     * Create a redirect response
     */
    public static function redirect(string $location, int $status = 302): self
    {
        return new self(
            '',
            $status,
            ['Location' => $location]
        );
    }

    private function normalizeHeaders(array $headers): array
    {
        $normalized = [];
        foreach ($headers as $name => $value) {
            $normalized[strtolower($name)] = is_array($value) ? $value : [$value];
        }
        return $normalized;
    }
}
