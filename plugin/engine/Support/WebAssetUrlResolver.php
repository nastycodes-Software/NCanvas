<?php

declare(strict_types=1);

namespace NCanvas\Engine\Support;

use NCanvas\Engine\Runtime\InteractionRuntime;

/**
 * The one place a stored asset reference becomes a URL a browser can load.
 *
 * A document stores a managed file the way the storage names it: site-root
 * relative, `/uploads/web-assets/{scope}/{file}` (and a theme stores its fonts
 * as `/uploads/web-fonts/…`). That is the right thing to *store* — it names no
 * host, so a page can be exported, deployed under any domain or copied between
 * installations — and it is exactly right on the published page, which is
 * served from the site root.
 *
 * It is the wrong thing to *hand to a preview*. A preview document is an
 * `srcdoc` frame inside the administration app, and it resolves a root-relative
 * URL against whatever origin that app happens to be served from: the Vite
 * development server, a separately hosted front end, an installation below a
 * path. None of those serve `/uploads/…`, so every picture and every font in
 * the Preview page, the Builder canvas and the Template and Component previews
 * silently breaks while the public page is fine.
 *
 * So the reference stays relative in storage and on the public page, and every
 * authoring context receives it resolved against the NCanvas installation's
 * own public URL. Which contexts absolutize is decided here, once, by the
 * document's runtime context ({@see InteractionRuntime}); the renderer and the
 * front end call this and do not carry URL rules of their own.
 *
 * The public base URL comes from `APP_URL` when the installation names it, else
 * from the request the document is rendered for (scheme, host and the path the
 * front controller lives under). Without either — a CLI export, a test — there
 * is no base and references pass through unchanged.
 */
final class WebAssetUrlResolver
{
    /** URL prefixes below which the Web module keeps files it serves itself. */
    public const MANAGED_PREFIXES = [NCANVAS_UPLOADS . '/'];

    /** @var (callable(string): ?string)|null id → stored path */
    private $pathLookup;

    /**
     * @param string|null $publicBaseUrl the installation's public URL without a trailing slash, e.g. `https://cms.example.com` or `https://example.com/ncanvas`
     * @param (callable(string): ?string)|null $pathLookup resolves an asset id (`asset_…`) to its stored path
     */
    public function __construct(
        private readonly ?string $publicBaseUrl = null,
        ?callable $pathLookup = null,
    ) {
        $this->pathLookup = $pathLookup;
    }

    /**
     * Build the resolver for the running environment.
     *
     * `APP_URL` wins when it is configured: an operator who names the public
     * address knows better than a request seen through a proxy. Otherwise the
     * request itself says where the installation is reachable.
     *
     * @param array<string, mixed> $server the request's server parameters (`$_SERVER`)
     * @param (callable(string): ?string)|null $pathLookup
     */
    public static function fromEnvironment(array $server, ?string $configuredUrl, ?callable $pathLookup = null): self
    {
        $configured = trim((string) ($configuredUrl ?? ''));
        if ($configured !== '' && preg_match('~^https?://[^/\s]+~i', $configured) === 1) {
            return new self(rtrim($configured, '/'), $pathLookup);
        }

        return new self(self::baseUrlFromServer($server), $pathLookup);
    }

    /**
     * The public URL of the installation as one request reveals it, or null
     * when the request carries no host (a CLI process).
     *
     * @param array<string, mixed> $server
     */
    public static function baseUrlFromServer(array $server): ?string
    {
        $host = self::firstHeaderValue($server['HTTP_X_FORWARDED_HOST'] ?? null)
            ?? self::firstHeaderValue($server['HTTP_HOST'] ?? null);
        if ($host === null || preg_match('~^[A-Za-z0-9.\-]+(?::\d+)?$|^\[[0-9A-Fa-f:.]+\](?::\d+)?$~', $host) !== 1) {
            return null;
        }

        $forwardedProto = strtolower((string) (self::firstHeaderValue($server['HTTP_X_FORWARDED_PROTO'] ?? null) ?? ''));
        $https = $forwardedProto !== ''
            ? $forwardedProto === 'https'
            : (isset($server['HTTPS']) && $server['HTTPS'] !== '' && strtolower((string) $server['HTTPS']) !== 'off');
        $scheme = $https ? 'https' : 'http';

        // An installation below a path (`https://example.com/ncanvas/`) has
        // its front controller there; the directory of SCRIPT_NAME is the
        // path every root-relative reference must be prefixed with.
        $scriptName = str_replace('\\', '/', (string) ($server['SCRIPT_NAME'] ?? ''));
        $basePath = '';
        if ($scriptName !== '' && str_ends_with($scriptName, '.php')) {
            // dirname() answers with the platform separator; the URL path never does.
            $directory = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
            $basePath = $directory === '' || $directory === '.' ? '' : $directory;
        }

        return $scheme . '://' . $host . $basePath;
    }

    /** The installation's public URL this resolver absolutizes against, if known. */
    public function publicBaseUrl(): ?string
    {
        return $this->publicBaseUrl;
    }

    /**
     * Whether documents rendered for this context need absolute asset URLs.
     *
     * The public page is served from the site root and may be exported, so it
     * keeps site-relative references. Every authoring surface is a frame inside
     * the administration app and needs to reach the installation explicitly.
     */
    public static function absolutizes(string $runtimeContext): bool
    {
        return InteractionRuntime::context($runtimeContext) !== InteractionRuntime::CONTEXT_PUBLIC;
    }

    /** Whether a reference names a file the Web module serves itself. */
    public static function isManagedReference(string $reference): bool
    {
        foreach (self::MANAGED_PREFIXES as $prefix) {
            if (str_starts_with($reference, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /** Whether a reference is a managed asset id rather than a path or URL. */
    public static function isAssetId(string $reference): bool
    {
        return preg_match('~^asset_[A-Za-z0-9]+$~', $reference) === 1;
    }

    /**
     * The URL a document rendered for `$runtimeContext` should carry for one
     * stored reference.
     *
     * Absolute URLs, `data:` URIs, page links and anything else that is not a
     * managed file pass through untouched: this resolves assets, it does not
     * rewrite links. An asset id becomes its stored path first; an id nothing
     * is stored for stays as it is, so the gap is visible rather than silent.
     */
    public function resolve(string $reference, string $runtimeContext): string
    {
        $reference = trim($reference);
        if ($reference === '') {
            return '';
        }
        if (self::isAssetId($reference)) {
            $path = $this->pathLookup !== null ? ($this->pathLookup)($reference) : null;
            if (!is_string($path) || $path === '') {
                return $reference;
            }
            $reference = $path;
        }
        if (!self::isManagedReference($reference)) {
            return $reference;
        }
        if ($this->publicBaseUrl === null || !self::absolutizes($runtimeContext)) {
            return $reference;
        }

        return $this->publicBaseUrl . $reference;
    }

    /**
     * Every candidate of a `srcset`, resolved.
     */
    public function resolveSrcset(string $srcset, string $runtimeContext): string
    {
        $resolved = [];
        foreach (explode(',', $srcset) as $candidate) {
            $candidate = trim($candidate);
            if ($candidate === '') {
                continue;
            }
            $parts = preg_split('/\s+/', $candidate, 2) ?: [$candidate];
            $url = $this->resolve((string) $parts[0], $runtimeContext);
            $resolved[] = $url . (isset($parts[1]) && trim($parts[1]) !== '' ? ' ' . trim($parts[1]) : '');
        }

        return implode(', ', $resolved);
    }

    /**
     * Every `url(…)` in a stylesheet that names a managed file, resolved: theme
     * fonts and `bg-[image:url(/uploads/…)]` backgrounds included.
     */
    public function resolveCss(string $css, string $runtimeContext): string
    {
        if ($this->publicBaseUrl === null || !self::absolutizes($runtimeContext)) {
            return $css;
        }
        $prefixes = implode('|', array_map(static fn (string $p): string => preg_quote(ltrim($p, '/'), '~'), self::MANAGED_PREFIXES));

        return (string) preg_replace_callback(
            '~url\(\s*([\'"]?)(/(?:' . $prefixes . ')[^\'")\s]*)\1\s*\)~',
            fn (array $m): string => 'url(' . $m[1] . $this->resolve($m[2], $runtimeContext) . $m[1] . ')',
            $css,
        );
    }

    /**
     * @return string|null the first value of a possibly comma-joined header
     */
    private static function firstHeaderValue(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $first = trim(explode(',', $value, 2)[0]);

        return $first === '' ? null : $first;
    }
}
