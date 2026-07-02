<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Support;

final class WordPressWebFontHttpClient implements WebFontHttpClientContract
{
    private const HOSTS = ['fonts.googleapis.com', 'fonts.gstatic.com'];

    public function get(string $url, int $maxBytes, array $headers = []): array
    {
        $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
        if (wp_parse_url($url, PHP_URL_SCHEME) !== 'https' || !in_array($host, self::HOSTS, true)) {
            throw new \InvalidArgumentException('Font HTTP request host is not allowed.');
        }
        if ($maxBytes < 1) {
            throw new \InvalidArgumentException('HTTP response limit must be positive.');
        }
        $response = wp_safe_remote_get($url, [
            'headers' => $headers + ['Accept' => '*/*', 'User-Agent' => 'Mozilla/5.0 (compatible; NCanvas font import)'],
            'timeout' => 30,
            'redirection' => 0,
            // One byte more, so a response that is too large shows.
            'limit_response_size' => $maxBytes + 1,
        ]);
        if (is_wp_error($response)) {
            throw new \RuntimeException('Font HTTP request failed: ' . $response->get_error_message());
        }
        $body = wp_remote_retrieve_body($response);
        if (strlen($body) > $maxBytes) {
            throw new \RuntimeException('Font HTTP response exceeds its size limit.');
        }

        return ['status' => (int) wp_remote_retrieve_response_code($response), 'body' => $body, 'content_type' => wp_remote_retrieve_header($response, 'content-type') ?: null];
    }
}
