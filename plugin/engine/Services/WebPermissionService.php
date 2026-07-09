<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Auth\AuthorizationException;
use NCanvas\Engine\Domain\WebPage;
use NCanvas\Engine\Domain\Website;
use NCanvas\Engine\Repositories\WebPageRepositoryContract;
use NCanvas\Engine\Repositories\WebsiteRepositoryContract;

final class WebPermissionService
{
    public function __construct(
        private readonly WebsiteRepositoryContract $websites,
        private readonly WebPageRepositoryContract $pages,
    ) {
    }

    public function requireWebsite(string $workspaceId, string $websiteId, string $capability): Website
    {
        $website = $this->websites->findById($websiteId);
        if ($website === null) {
            throw new \RuntimeException("Website [{$websiteId}] not found.");
        }

        if ($website->workspaceId !== $workspaceId) {
            throw new AuthorizationException("Website permission required: {$capability}");
        }

        return $website;
    }

    public function requirePage(string $workspaceId, string $websiteId, string $pageId, string $capability): WebPage
    {
        $page = $this->pages->findById($pageId);
        if ($page === null) {
            throw new \RuntimeException("Page [{$pageId}] not found.");
        }

        if ($page->websiteId !== $websiteId) {
            throw new AuthorizationException("Page permission required: {$capability}");
        }

        if ($page->workspaceId !== $workspaceId) {
            throw new AuthorizationException("Page permission required: {$capability}");
        }

        return $page;
    }
}
