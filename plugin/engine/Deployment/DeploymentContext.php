<?php

declare(strict_types=1);

namespace NCanvas\Engine\Deployment;

/**
 * Where the exported website will live on the web.
 *
 * The renderer produces one canonical, root-relative document — that stays the
 * source of truth and is not duplicated per destination. What changes per
 * destination is the *address* that document answers on, and that is this:
 *
 * ```
 * https://example.com            base path /          →  /impressum
 * https://example.com/staging    base path /staging   →  /staging/impressum
 * ```
 *
 * Given a context, the export turns root-relative references into ones that
 * work at that address; given none, it exports the site for a domain root,
 * which is what a plain `web:export` wants.
 */
final class DeploymentContext
{
    private function __construct(
        /** Absolute site URL with no trailing slash, e.g. https://example.com/staging */
        public readonly ?string $publicUrl,
        /** URL path the site is rooted at, always starting and ending without a slash except '/'. */
        public readonly string $basePath,
        /**
         * Where a managed form posts, relative to the site root.
         *
         * Null when the site has no forms or the target cannot run PHP. It is
         * never an NCanvas URL: a deployed site that had to call this
         * installation would not be a deployed site, it would be a client of
         * one.
         */
        public readonly ?string $formEndpointPath,
        /**
         * This deployment's runtime secret, or an empty string.
         *
         * Carried here only so that the values *derived* from it can be written
         * into the exported HTML — today, the honeypot field's name, which must
         * differ per site and per form and must be identical on every rebuild
         * of the same release. The secret itself never reaches the artifact;
         * the artifact validator checks that by value.
         */
        public readonly string $formRuntimeSecret = '',
        /**
         * Where the deployed pages reach this installation for what a static
         * file cannot do — the cart, the checkout, analytics — or null when
         * the release needs none of that.
         *
         * It is the one NCanvas address a release may carry, and the
         * artifact validator allows it in exactly the two runtime
         * configurations that name it and nowhere else.
         */
        public readonly ?string $runtimeOrigin = null,
        /**
         * Where the pages send their shop and statistics requests instead of
         * the runtime origin: a relay inside the release, relative to the
         * site root. When set, the pages name neither the installation nor
         * the website's key — the export rewrites the runtime configurations
         * to this path, and the artifact validator refuses any trace of the
         * runtime origin.
         */
        public readonly ?string $relayPath = null,
    ) {
    }

    /** No known address: relative references only, absolute ones left alone. */
    public static function none(): self
    {
        return new self(null, '/', null);
    }

    public static function forPublicUrl(?string $publicUrl, ?string $formEndpointPath = null, string $formRuntimeSecret = ''): self
    {
        $publicUrl = trim((string) $publicUrl);
        if ($publicUrl === '') {
            return new self(null, '/', $formEndpointPath, $formRuntimeSecret);
        }

        $parts = wp_parse_url($publicUrl);
        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            throw new \InvalidArgumentException('Public URL must be an absolute http(s) URL, for example https://example.com.');
        }
        if (!in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            throw new \InvalidArgumentException('Public URL must use http or https.');
        }

        $path = rtrim($parts['path'] ?? '', '/');
        $origin = strtolower($parts['scheme']) . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');

        return new self(
            publicUrl: $origin . $path,
            basePath: $path === '' ? '/' : $path,
            formEndpointPath: $formEndpointPath,
            formRuntimeSecret: $formRuntimeSecret,
        );
    }

    public function hasPublicUrl(): bool
    {
        return $this->publicUrl !== null;
    }

    /** True when the site is served from a subdirectory rather than a domain root. */
    public function hasBasePath(): bool
    {
        return $this->basePath !== '/';
    }

    /**
     * An absolute URL for a root-relative site path.
     *
     * `/impressum` under base path `/staging` becomes
     * `https://example.com/staging/impressum/`.
     *
     * The trailing slash is not cosmetic. The export writes each page as
     * `<path>/index.html`, so `/staging/en` and `/staging/en/` are the same
     * page — but a browser sitting on the slash-less one resolves every
     * relative reference one directory too high, and the whole page loses its
     * images. A canonical or alternate URL that a browser may *navigate* to
     * therefore names the directory, exactly as the in-page links do.
     */
    public function absoluteUrl(string $rootRelativePath): ?string
    {
        if ($this->publicUrl === null) {
            return null;
        }

        $suffix = '';
        if (preg_match('~^([^#?]*)(.*)$~', $rootRelativePath, $matches) === 1) {
            $rootRelativePath = $matches[1];
            $suffix = $matches[2];
        }

        $path = trim($rootRelativePath, '/');
        if ($path === '') {
            return $this->publicUrl . '/' . $suffix;
        }

        // A path with a file extension is a file, not a directory.
        $isFile = str_contains(basename($path), '.');

        return $this->publicUrl . '/' . $path . ($isFile ? '' : '/') . $suffix;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'public_url' => $this->publicUrl,
            'base_path' => $this->basePath,
            'form_endpoint_path' => $this->formEndpointPath,
            'runtime_origin' => $this->runtimeOrigin,
            'relay_path' => $this->relayPath,
        ];
    }

    /** The same context, told where the deployed form endpoint will live. */
    public function withFormEndpoint(?string $path): self
    {
        return new self($this->publicUrl, $this->basePath, $path, $this->formRuntimeSecret, $this->runtimeOrigin, $this->relayPath);
    }

    /** The same context, told which key this deployment's derived values come from. */
    public function withFormRuntimeSecret(string $secret): self
    {
        return new self($this->publicUrl, $this->basePath, $this->formEndpointPath, $secret, $this->runtimeOrigin, $this->relayPath);
    }

    /** The same context, told which installation address the pages may call. */
    public function withRuntimeOrigin(?string $origin): self
    {
        $origin = trim((string) $origin);

        return new self($this->publicUrl, $this->basePath, $this->formEndpointPath, $this->formRuntimeSecret, $origin === '' ? null : rtrim($origin, '/'), $this->relayPath);
    }

    /** The same context, told that the pages reach the runtime through a relay at this path. */
    public function withRelay(?string $path): self
    {
        $path = trim((string) $path, '/');

        return new self($this->publicUrl, $this->basePath, $this->formEndpointPath, $this->formRuntimeSecret, $this->runtimeOrigin, $path === '' ? null : $path);
    }

    /** The root-relative address of the relay on the deployed site, e.g. `/staging/__x/relay.php`. */
    public function relayUrlPath(): ?string
    {
        if ($this->relayPath === null) {
            return null;
        }

        return ($this->basePath === '/' ? '' : $this->basePath) . '/' . $this->relayPath;
    }
}
