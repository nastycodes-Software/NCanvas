<?php

declare(strict_types=1);

namespace NCanvas\Framework\Http\Message;

/** What the engine's controllers read from a request, filled from WordPress's REST request. */
final class Request
{
    /** @param array<string, mixed> $attributes route parameters */
    public function __construct(private readonly \WP_REST_Request $request, private readonly array $attributes = [])
    {
    }

    public function getMethod(): string
    {
        return $this->request->get_method();
    }

    public function getPath(): string
    {
        return $this->request->get_route();
    }

    public function getHeaderLine(string $name): string
    {
        return (string) $this->request->get_header($name);
    }

    /** @return array<string, mixed> */
    public function getServerParams(): array
    {
        return $_SERVER;
    }

    /** @return array<string, mixed> */
    public function getQueryParams(): array
    {
        return $this->request->get_query_params();
    }

    public function getQueryParam(string $name, mixed $default = null): mixed
    {
        return $this->getQueryParams()[$name] ?? $default;
    }

    /** @return array<string, mixed> */
    public function getParsedBody(): array
    {
        return $this->request->get_body_params();
    }

    /** @return array<string, mixed> */
    public function getJsonBody(): array
    {
        $body = json_decode((string) $this->request->get_body(), true);

        return is_array($body) ? $body : $this->getParsedBody();
    }

    /** @return array<string, UploadedFile|list<UploadedFile>> */
    public function getUploadedFiles(): array
    {
        return UploadedFile::fromGlobals($this->request->get_file_params());
    }

    public function getBody(): Stream
    {
        return new Stream($this->request->get_body());
    }

    /** @return array<string, mixed> */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function getAttribute(string $name, mixed $default = null): mixed
    {
        return $this->attributes[$name] ?? $default;
    }
}
