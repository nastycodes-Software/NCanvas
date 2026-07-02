<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Support;

/**
 * Preview files for catalogue fonts, so the wizard can set real type before
 * anything is imported into a workspace.
 *
 * The files are the latin woff2 subsets Google Fonts serves, kept once per
 * installation under `<public>/uploads/web-fonts/_catalog/<family>/` and
 * served statically from there — the browser never talks to Google, and
 * nothing is written to a workspace's font library. Only catalogue families
 * are fetched, only from fonts.googleapis.com and fonts.gstatic.com, only
 * over HTTPS, with a size cap on the stylesheet and on every file, and a file
 * is kept only when it really is a woff2. What exists is never fetched again.
 *
 * A preview is a convenience: without network (or when Google answers
 * unexpectedly) {@see ensure()} returns the faces it already has — possibly
 * none — and never throws, so the wizard falls back to system type.
 */
final class WebFontPreviewCache
{
    public const DIRECTORY = 'fonts/_catalog';

    private const CSS_MAX_BYTES = 262144;
    private const FILE_MAX_BYTES = 4194304;
    private const MAX_FACES = 12;
    private const SUBSET = 'latin';

    /** A current browser signature: Google serves woff2 subsets only to browsers it knows. */
    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36';

    /** Set after the first failed request, so an offline wizard waits for one timeout, not one per face. */
    private bool $offline = false;

    public function __construct(
        private readonly string $publicRoot,
        private readonly WebFontHttpClientContract $http,
    ) {
    }

    /**
     * Makes sure the preview files of a family exist and describes them.
     *
     * Weights a family is not cut in are mapped to its nearest weight, so a
     * request for 600 of a family cut only at 400 yields the 400 face.
     * Faces whose files are identical (the weights of a variable family)
     * share one URL. Unknown families yield nothing.
     *
     * @param list<int> $weights upright weights
     * @param list<int> $italicWeights italic weights
     * @return list<array{family: string, weight: int, style: string, url: string, format: string}>
     */
    public function ensure(string $family, array $weights, array $italicWeights = []): array
    {
        $entry = WebFontCatalog::find($family);
        if ($entry === null || !WebFontCatalog::isUnquotedSafe($entry['family'])) {
            return [];
        }

        $faces = [];
        foreach (WebFontCatalog::nearestWeights($entry['family'], $this->weights($weights)) as $weight) {
            $faces[] = ['weight' => $weight, 'style' => 'normal'];
        }
        foreach (WebFontCatalog::nearestWeights($entry['family'], $this->weights($italicWeights), true) as $weight) {
            $faces[] = ['weight' => $weight, 'style' => 'italic'];
        }
        $faces = array_slice($faces, 0, self::MAX_FACES);
        if ($faces === []) {
            return [];
        }

        $slug = WebFontCatalog::slug($entry['family']);
        $missing = array_values(array_filter($faces, fn (array $face): bool => !$this->isCached($this->path($slug, $face))));
        if ($missing !== []) {
            $this->fetch($entry['family'], $slug, $missing);
        }

        $result = [];
        $urls = [];
        foreach ($faces as $face) {
            $path = $this->path($slug, $face);
            if (!$this->isCached($path)) {
                continue;
            }
            // A variable family serves every weight from one file; faces with
            // identical files share one URL so the browser loads it once.
            $url = NCANVAS_UPLOADS . '/ncanvas/' . self::DIRECTORY . '/' . $slug . '/' . $this->filename($face);
            $hash = sha1_file($path);
            if ($hash !== false) {
                $url = $urls[$face['style'] . ':' . $hash] ??= $url;
            }
            $result[] = [
                'family' => $entry['family'],
                'weight' => $face['weight'],
                'style' => $face['style'],
                'url' => $url,
                'format' => 'woff2',
            ];
        }

        return $result;
    }

    /**
     * One stylesheet request for all missing faces, then one download per
     * distinct file (variable families serve several weights from one file).
     *
     * @param list<array{weight: int, style: string}> $faces
     */
    private function fetch(string $family, string $slug, array $faces): void
    {
        if ($this->offline) {
            return;
        }
        try {
            $css = $this->get($this->cssUrl($family, $faces), self::CSS_MAX_BYTES, 'fonts.googleapis.com');
        } catch (\Throwable) {
            $this->offline = true;

            return;
        }

        $files = $this->parse($css);
        $downloaded = [];
        foreach ($faces as $face) {
            $url = $files[$face['style'] . ':' . $face['weight']] ?? null;
            if ($url === null) {
                continue;
            }
            try {
                $bytes = $downloaded[$url] ??= $this->get($url, self::FILE_MAX_BYTES, 'fonts.gstatic.com');
            } catch (\Throwable) {
                $this->offline = true;

                return;
            }
            if (!str_starts_with($bytes, 'wOF2')) {
                continue;
            }
            $this->write($this->path($slug, $face), $bytes);
        }
    }

    /** @param list<array{weight: int, style: string}> $faces */
    private function cssUrl(string $family, array $faces): string
    {
        $axes = [];
        foreach ($faces as $face) {
            $axes[] = ($face['style'] === 'italic' ? '1,' : '0,') . $face['weight'];
        }
        sort($axes, SORT_NATURAL);

        return 'https://fonts.googleapis.com/css2?family=' . str_replace('%20', '+', rawurlencode($family))
            . ':ital,wght@' . implode(';', array_unique($axes)) . '&display=swap';
    }

    /**
     * The latin file of every face in a Google stylesheet, keyed "style:weight".
     *
     * @return array<string, string>
     */
    private function parse(string $css): array
    {
        preg_match_all('~/\*\s*([a-z0-9-]+)\s*\*/\s*@font-face\s*\{([^}]*)\}~i', $css, $blocks, PREG_SET_ORDER);
        $files = [];
        foreach ($blocks as $block) {
            if (strtolower($block[1]) !== self::SUBSET) {
                continue;
            }
            $body = $block[2];
            if (preg_match('~font-style\s*:\s*(normal|italic)~i', $body, $style) !== 1
                || preg_match('~font-weight\s*:\s*([1-9]00)\b~', $body, $weight) !== 1
                || preg_match("~src\s*:\s*url\((['\"]?)(https://fonts\.gstatic\.com/[^)'\"\s]+\.woff2)\\1\)~i", $body, $url) !== 1) {
                continue;
            }
            if (!$this->allowed($url[2], 'fonts.gstatic.com')) {
                continue;
            }
            $files[strtolower($style[1]) . ':' . $weight[1]] = $url[2];
        }

        return $files;
    }

    private function get(string $url, int $maxBytes, string $host): string
    {
        if (!$this->allowed($url, $host)) {
            throw new \InvalidArgumentException("Font preview URL must use the allowed host [{$host}].");
        }
        $response = $this->http->get($url, $maxBytes, ['User-Agent' => self::USER_AGENT, 'Accept' => $host === 'fonts.googleapis.com' ? 'text/css,*/*;q=0.1' : '*/*']);
        if ($response['status'] !== 200 || $response['body'] === '' || strlen($response['body']) > $maxBytes) {
            throw new \RuntimeException("Font preview request to [{$host}] failed with status {$response['status']}.");
        }

        return $response['body'];
    }

    private function allowed(string $url, string $host): bool
    {
        return wp_parse_url($url, PHP_URL_SCHEME) === 'https'
            && strtolower((string) wp_parse_url($url, PHP_URL_HOST)) === $host
            && wp_parse_url($url, PHP_URL_USER) === null
            && wp_parse_url($url, PHP_URL_PORT) === null;
    }

    private function write(string $target, string $bytes): void
    {
        $directory = dirname($target);
        if (!wp_mkdir_p($directory)) {
            return;
        }
        $temporary = $target . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (@file_put_contents($temporary, $bytes, LOCK_EX) !== strlen($bytes)) {
            wp_delete_file($temporary);

            return;
        }
        if (!\NCanvas\files()->move($temporary, $target, true)) {
            wp_delete_file($temporary);

            return;
        }
        \NCanvas\files()->chmod($target, 0664);
    }

    private function isCached(string $path): bool
    {
        return is_file($path) && @file_get_contents($path, false, null, 0, 4) === 'wOF2';
    }

    /** @param array{weight: int, style: string} $face */
    private function path(string $slug, array $face): string
    {
        return rtrim($this->publicRoot, '/\\') . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, self::DIRECTORY . '/' . $slug . '/' . $this->filename($face));
    }

    /** @param array{weight: int, style: string} $face */
    private function filename(array $face): string
    {
        return $face['weight'] . ($face['style'] === 'italic' ? '-italic' : '') . '.woff2';
    }

    /**
     * @param list<mixed> $weights
     * @return list<int>
     */
    private function weights(array $weights): array
    {
        $result = [];
        foreach ($weights as $weight) {
            $weight = filter_var($weight, FILTER_VALIDATE_INT);
            if ($weight !== false && $weight >= 100 && $weight <= 900 && $weight % 100 === 0) {
                $result[$weight] = $weight;
            }
        }
        ksort($result);

        return array_values($result);
    }
}
