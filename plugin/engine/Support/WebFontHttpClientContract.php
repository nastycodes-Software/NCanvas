<?php

declare(strict_types=1);

namespace NCanvas\Engine\Support;

interface WebFontHttpClientContract
{
    /** @param array<string, string> $headers @return array{status: int, body: string, content_type: ?string} */
    public function get(string $url, int $maxBytes, array $headers = []): array;
}
