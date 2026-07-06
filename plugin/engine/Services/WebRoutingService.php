<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Http\UserFacingException;
use NCanvas\Framework\Core\Events\BuildsEventPayloads;
use NCanvas\Framework\Core\Events\EventBusContract;
use NCanvas\Framework\Core\Events\EventContext;
use NCanvas\Engine\Domain\WebRedirect;
use NCanvas\Engine\Repositories\WebPageRepositoryContract;
use NCanvas\Engine\Repositories\WebPageDocumentRepositoryContract;
use NCanvas\Engine\Repositories\WebRedirectRepositoryContract;
use NCanvas\Engine\Repositories\WebsiteRepositoryContract;
use NCanvas\Engine\Support\IdGenerator;
use NCanvas\Engine\Support\WebLocalization;

final class WebRoutingService
{
    use BuildsEventPayloads;

    public function __construct(
        private readonly WebRedirectRepositoryContract $redirects,
        private readonly WebPageRepositoryContract $pages,
        private readonly WebPageDocumentRepositoryContract $documents,
        private readonly IdGenerator $ids,
        private readonly ?EventBusContract $eventBus = null,
        private readonly ?WebsiteRepositoryContract $websites = null,
        private readonly ?\NCanvas\Engine\Rendering\WebDynamicPages $dynamicPages = null,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listRedirects(string $websiteId): array
    {
        return array_map(static fn(WebRedirect $redirect): array => $redirect->toArray(), $this->ownRedirects($websiteId));
    }

    /**
     * The redirects of a website that its own workspace wrote.
     *
     * A redirect names its website by id, and nothing but the service stops a
     * row naming a website of another workspace; one written that way (before
     * {@see createRedirect()} checked the website) is not the website's and
     * neither lists, resolves nor deploys.
     *
     * @return list<WebRedirect>
     */
    private function ownRedirects(string $websiteId): array
    {
        $redirects = $this->redirects->findByWebsite($websiteId);
        if ($this->websites === null) {
            return $redirects;
        }
        $website = $this->websites->findById($websiteId);
        if ($website === null) {
            return [];
        }

        return array_values(array_filter($redirects, static fn (WebRedirect $redirect): bool => $redirect->workspaceId === $website->workspaceId));
    }

    /** The active redirect of the website for this exact source path, or null. */
    private function activeRedirect(string $websiteId, string $path): ?WebRedirect
    {
        foreach ($this->ownRedirects($websiteId) as $redirect) {
            if ($redirect->sourcePath === $path && $redirect->isActive) {
                return $redirect;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function createRedirect(string $workspaceId, string $websiteId, array $payload, ?EventContext $context = null): WebRedirect
    {
        // A redirect acts on the website it names, so it may only be written
        // for a website of the workspace that writes it.
        if ($this->websites !== null && $this->websites->findById($websiteId)?->workspaceId !== $workspaceId) {
            throw UserFacingException::notFound('web.errors.website_not_found', ['id' => $websiteId], 'WEB_WEBSITE_NOT_FOUND');
        }
        $now = $this->now();

        $sourcePath = $this->requiredString($payload['source_path'] ?? '', 'web.errors.source_path_required');
        $targetPath = $this->requiredString($payload['target_path'] ?? '', 'web.errors.target_path_required');
        $statusCode = (int) ($payload['status_code'] ?? 301);

        if (!in_array($statusCode, [301, 302, 307, 308], true)) {
            throw UserFacingException::invalid('web.errors.redirect_status_invalid');
        }

        $redirect = new WebRedirect(
            id: $this->ids->generate('redir'),
            websiteId: $websiteId,
            workspaceId: $workspaceId,
            sourcePath: $sourcePath,
            targetPath: $targetPath,
            statusCode: $statusCode,
            isActive: (bool) ($payload['is_active'] ?? true),
            hitCount: 0,
            lastHitAt: null,
            metadata: is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [],
            createdAt: $now,
            updatedAt: $now,
        );

        $created = $this->redirects->create($redirect);
        $this->emit('web.redirect.created', ['redirect' => $created->toArray()], $context, $created->id, 'redirect');

        return $created;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function updateRedirect(string $workspaceId, string $websiteId, string $redirectId, array $payload, ?EventContext $context = null): WebRedirect
    {
        $redirect = $this->redirects->findById($redirectId);
        if ($redirect === null) {
            throw UserFacingException::notFound('web.errors.redirect_not_found', ['id' => $redirectId], 'WEB_REDIRECT_NOT_FOUND');
        }

        if ($redirect->websiteId !== $websiteId || $redirect->workspaceId !== $workspaceId) {
            throw UserFacingException::notFound('web.errors.redirect_not_found', ['id' => $redirectId], 'WEB_REDIRECT_NOT_FOUND');
        }

        $updates = [];

        foreach (['source_path', 'target_path'] as $field) {
            if (array_key_exists($field, $payload)) {
                $updates[$field] = $this->requiredString($payload[$field], $field === 'source_path' ? 'web.errors.source_path_required' : 'web.errors.target_path_required');
            }
        }

        if (array_key_exists('status_code', $payload)) {
            $statusCode = (int) $payload['status_code'];
            if (!in_array($statusCode, [301, 302, 307, 308], true)) {
                throw UserFacingException::invalid('web.errors.redirect_status_invalid');
            }
            $updates['status_code'] = $statusCode;
        }

        if (array_key_exists('is_active', $payload)) {
            $updates['is_active'] = (bool) $payload['is_active'];
        }

        if (array_key_exists('metadata', $payload) && is_array($payload['metadata'])) {
            $updates['metadata_json'] = $payload['metadata'];
        }

        $updated = $this->redirects->update($redirectId, $updates);
        $this->emit('web.redirect.updated', ['redirect' => $updated->toArray()], $context, $redirectId, 'redirect', array_keys($updates));

        return $updated;
    }

    public function deleteRedirect(string $workspaceId, string $websiteId, string $redirectId, ?EventContext $context = null): void
    {
        $redirect = $this->redirects->findById($redirectId);
        if ($redirect === null) {
            throw UserFacingException::notFound('web.errors.redirect_not_found', ['id' => $redirectId], 'WEB_REDIRECT_NOT_FOUND');
        }

        if ($redirect->websiteId !== $websiteId || $redirect->workspaceId !== $workspaceId) {
            throw UserFacingException::notFound('web.errors.redirect_not_found', ['id' => $redirectId], 'WEB_REDIRECT_NOT_FOUND');
        }

        $this->redirects->delete($redirectId);
        $this->emit('web.redirect.deleted', ['redirect_id' => $redirectId], $context, $redirectId, 'redirect');
    }

    public function resolveRedirect(string $websiteId, string $path): ?WebRedirect
    {
        $redirect = $this->activeRedirect($websiteId, $path);
        if ($redirect === null) {
            return null;
        }

        $this->redirects->incrementHitCount($redirect->id);

        return $redirect;
    }

    /**
     * Which page of a website an address inside it names.
     *
     * This is the one place that turns a link into a page. The authoring
     * preview follows site-internal links without leaving the administration,
     * and does it by asking here rather than by taking a path apart itself, so
     * that a preview agrees with what a visitor would get: the same redirects,
     * the same locale prefixes, the same fallback from a path to a slug.
     *
     * A locale prefix is part of an address (`/en/impressum` is `/impressum`
     * read in English), so it is resolved here too and reported separately.
     *
     * @return array{
     *     status: 'page'|'not_found',
     *     path: string,
     *     requested_path: string,
     *     locale: ?string,
     *     hash: string,
     *     query: string,
     *     redirected_from: ?string,
     *     redirect_status: ?int,
     *     page: ?array<string, mixed>
     * }
     */
    public function resolvePath(string $websiteId, string $address): array
    {
        [$path, $query, $hash] = $this->splitAddress($address);
        $requested = $path;

        $redirectedFrom = null;
        $redirectStatus = null;
        // A redirect is followed once. Chained redirects are a routing mistake
        // rather than a feature, and following them here would let one hide a
        // loop from whoever has to fix it.
        $redirect = $this->activeRedirect($websiteId, $path);
        if ($redirect !== null) {
            $redirectedFrom = $path;
            $redirectStatus = $redirect->statusCode;
            [$path, $redirectQuery, $redirectHash] = $this->splitAddress($redirect->targetPath);
            $query = $redirectQuery !== '' ? $redirectQuery : $query;
            $hash = $redirectHash !== '' ? $redirectHash : $hash;
        }

        [$locale, $localeless] = $this->splitLocale($websiteId, $path);

        $match = null;
        $instance = null;
        $pages = $this->pages->findByWebsite($websiteId);
        foreach ($pages as $page) {
            if ($this->normalizePath($page->path ?? '/' . ltrim($page->slug, '/')) === $localeless) {
                $match = $page;
                break;
            }
        }
        // A dynamic page answers for the entities under it: `/shop/product/mug`
        // is the product page, rendered for the mug. Its bare path is not a
        // page a visitor can open.
        $website = $this->websites?->findById($websiteId);
        if ($website !== null && $this->dynamicPages !== null) {
            if ($match !== null && $this->dynamicPages->isDynamic($website, $match)) {
                $match = null;
            }
            if ($match === null) {
                $resolved = $this->dynamicPages->resolve($website, $pages, $localeless, $locale);
                if ($resolved !== null) {
                    $match = $resolved['page'];
                    $instance = $resolved['instance'];
                }
            }
        }

        return [
            'status' => $match !== null ? 'page' : 'not_found',
            'path' => $path,
            'requested_path' => $requested,
            'locale' => $locale,
            'hash' => $hash,
            'query' => $query,
            'redirected_from' => $redirectedFrom,
            'redirect_status' => $redirectStatus,
            'page' => $match !== null ? [
                'id' => $match->id,
                'title' => $match->title,
                'slug' => $match->slug,
                'path' => $match->path ?? '/' . ltrim($match->slug, '/'),
                'status' => $match->status,
                'is_published' => $this->isPublished($match->id),
            ] : null,
            'instance' => $instance?->toArray(),
        ];
    }

    /**
     * An address split into the three parts that are resolved separately: the
     * path a page is found by, and the query and fragment that survive the
     * lookup untouched. An absolute URL is accepted and reduced to its path,
     * because that is what an author writes when they link to their own site
     * by its full address.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private function splitAddress(string $address): array
    {
        $address = trim($address);
        $parts = wp_parse_url($address);
        if ($parts === false) {
            return ['/', '', ''];
        }

        $path = isset($parts['path']) ? rawurldecode($parts['path']) : '/';
        $query = isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '';
        $hash = isset($parts['fragment']) && $parts['fragment'] !== '' ? '#' . $parts['fragment'] : '';

        return [$this->normalizePath($path), $query, $hash];
    }

    /** A path in the one shape paths are compared in: leading slash, no trailing slash. */
    private function normalizePath(string $path): string
    {
        $path = trim($path);
        if ($path === '' || $path === '/') {
            return '/';
        }
        if ($path[0] !== '/') {
            $path = '/' . $path;
        }

        return rtrim($path, '/') === '' ? '/' : rtrim($path, '/');
    }

    /**
     * The locale a path is prefixed with, and the path without it. Only a
     * locale the website actually offers counts, so a page whose own path
     * happens to start with two letters is not mistaken for a translation.
     *
     * @return array{0: ?string, 1: string}
     */
    private function splitLocale(string $websiteId, string $path): array
    {
        $website = $this->websites?->findById($websiteId);
        if ($website === null) {
            return [null, $path];
        }

        $default = WebLocalization::defaultLocale($website);
        foreach (WebLocalization::locales($website) as $locale) {
            if ($locale === $default) {
                continue;
            }
            if ($path === '/' . $locale) {
                return [$locale, '/'];
            }
            if (str_starts_with($path, '/' . $locale . '/')) {
                return [$locale, substr($path, strlen($locale) + 1)];
            }
        }

        return [null, $path];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function generateSitemap(string $websiteId): array
    {
        $pages = $this->pages->findByWebsite($websiteId);
        $website = $this->websites?->findById($websiteId);
        $entries = [];

        foreach ($pages as $page) {
            if (!$this->isPublished($page->id)) {
                continue;
            }
            // A dynamic page is listed once per entity, never at its bare path.
            if ($website !== null && $this->dynamicPages !== null && $this->dynamicPages->isDynamic($website, $page)) {
                foreach ($this->dynamicPages->instances($website, $page) as $instance) {
                    if (!$instance->listed) {
                        continue;
                    }
                    $entries[] = [
                        'url' => $instance->path((string) $page->path),
                        'lastmod' => $instance->updatedAt ?? $page->updatedAt ?? $page->createdAt,
                        'changefreq' => 'weekly',
                        'priority' => '0.7',
                    ];
                }
                continue;
            }

            $entries[] = [
                'url' => $page->path,
                'lastmod' => $page->updatedAt ?? $page->createdAt,
                'changefreq' => 'weekly',
                'priority' => $page->parentId === null ? '1.0' : '0.8',
            ];
        }

        return $entries;
    }

    private function isPublished(string $pageId): bool
    {
        $document = $this->documents->findByPage($pageId);

        return is_string($document['published_revision_id'] ?? null)
            && $document['published_revision_id'] !== '';
    }

    public function generateRobotsTxt(string $websiteId): string
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            '',
            'Sitemap: /sitemap.xml',
        ];

        return implode("\n", $lines);
    }
    private function emit(string $event, array $payload, ?EventContext $context, string $entityId, string $entityType, array $changed = []): void
    {
        $this->eventBus?->emit($event, $this->eventPayload($payload, $context, $entityId, $entityType, $changed), $context);
    }

    private function now(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);
    }

    private function requiredString(mixed $value, string $key): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            throw UserFacingException::invalid($key);
        }

        return $value;
    }

    private function nullableString(mixed $value): ?string
    {
        $value = isset($value) ? trim((string) $value) : '';

        return $value !== '' ? $value : null;
    }
}
