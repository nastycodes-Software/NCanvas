<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Analytics;

use NCanvas\Engine\Repositories\WebsiteRepositoryContract;
use NCanvas\Engine\Support\IdGenerator;
use NCanvas\Framework\Core\Database\Connection;
use NCanvas\Framework\Core\Events\BuildsEventPayloads;
use NCanvas\Framework\Core\Events\EventBusContract;
use NCanvas\Framework\Core\Events\EventContext;
use NCanvas\Framework\Http\UserFacingException;

/** Per-website analytics settings: read (with defaults) and validated writes. */
final class AnalyticsSettingsService
{
    use BuildsEventPayloads;

    /** @var array<string, array{enabled: bool, settings: AnalyticsSettings}> */
    private array $cache = [];

    public function __construct(
        private readonly Connection $pdo,
        private readonly WebsiteRepositoryContract $websites,
        private readonly IdGenerator $ids,
        private readonly ?EventBusContract $eventBus = null,
        /** Enforces the plan: a workspace without the analytics feature cannot switch it on. */
        private readonly ?\NCanvas\Framework\Platform\Entitlements\EntitlementResolver $entitlements = null,
    ) {
    }

    /** @return array{enabled: bool, settings: AnalyticsSettings} */
    public function forWebsite(string $websiteId): array
    {
        if (isset($this->cache[$websiteId])) {
            return $this->cache[$websiteId];
        }
        $statement = $this->pdo->prepare('SELECT enabled, settings_json FROM web_analytics_settings WHERE website_id = :id');
        $statement->execute(['id' => $websiteId]);
        $row = $statement->fetch(Connection::FETCH_ASSOC);
        if (!is_array($row)) {
            return $this->cache[$websiteId] = ['enabled' => false, 'settings' => AnalyticsSettings::defaults()];
        }
        $decoded = json_decode((string) ($row['settings_json'] ?? '{}'), true);

        return $this->cache[$websiteId] = ['enabled' => (bool) $row['enabled'], 'settings' => AnalyticsSettings::fromArray(is_array($decoded) ? $decoded : [])];
    }

    public function isEnabled(string $websiteId): bool
    {
        return $this->forWebsite($websiteId)['enabled'];
    }

    /**
     * Whether the website records analytics right now: switched on, and its
     * workspace's plan still includes analytics.
     *
     * The plan is asked when analytics is switched on, but a website switched
     * on before a downgrade stays on — what it collected stays readable, it
     * just collects nothing new. The answer is a feature flag the resolver
     * caches for the request; a beacon is never told (the collector answers
     * 204 either way).
     */
    public function isCollecting(\NCanvas\Engine\Domain\Website $website): bool
    {
        if (!$this->isEnabled($website->id)) {
            return false;
        }

        return $this->entitlements === null || $this->entitlements->allows(
            \NCanvas\Framework\Platform\Entitlements\EntitledSubject::workspace($website->workspaceId),
            \NCanvas\Engine\Entitlements\WebEntitlements::ANALYTICS,
        );
    }

    /** @return array<string, mixed> */
    public function describe(string $workspaceId, string $websiteId): array
    {
        $this->requireWebsite($workspaceId, $websiteId);
        $current = $this->forWebsite($websiteId);

        return ['enabled' => $current['enabled'], 'settings' => $current['settings']->toArray()];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function update(string $workspaceId, string $websiteId, array $payload, ?EventContext $context = null): array
    {
        $website = $this->requireWebsite($workspaceId, $websiteId);
        $current = $this->forWebsite($websiteId);
        $enabled = array_key_exists('enabled', $payload) ? filter_var($payload['enabled'], FILTER_VALIDATE_BOOLEAN) : $current['enabled'];
        if ($enabled && !$current['enabled']) {
            $this->entitlements?->assertAllowed(
                \NCanvas\Framework\Platform\Entitlements\EntitledSubject::workspace($workspaceId),
                \NCanvas\Engine\Entitlements\WebEntitlements::ANALYTICS,
            );
        }
        $settings = $current['settings'];
        if (array_key_exists('settings', $payload)) {
            if (!is_array($payload['settings'])) {
                throw UserFacingException::invalid('web.errors.settings_section_object', ['section' => 'settings'], 'WEB_ANALYTICS_SETTINGS_INVALID');
            }
            $settings = $settings->with($payload['settings']);
        }
        $now = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);
        $json = json_encode($settings->toArray(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
        $update = $this->pdo->prepare('UPDATE web_analytics_settings SET enabled = :enabled, settings_json = :settings, updated_at = :now WHERE website_id = :website_id');
        $update->execute(['enabled' => $enabled ? 1 : 0, 'settings' => $json, 'now' => $now, 'website_id' => $websiteId]);
        if ($update->rowCount() === 0) {
            $this->pdo->prepare('INSERT INTO web_analytics_settings (id, website_id, workspace_id, enabled, settings_json, created_at, updated_at) VALUES (:id, :website_id, :workspace_id, :enabled, :settings, :now, :now)')
                ->execute(['id' => $this->ids->generate('ana'), 'website_id' => $websiteId, 'workspace_id' => $website->workspaceId, 'enabled' => $enabled ? 1 : 0, 'settings' => $json, 'now' => $now]);
        }
        unset($this->cache[$websiteId]);
        $this->eventBus?->emit(\NCanvas\Engine\Analytics\Events\WebAnalyticsEvents::SETTINGS_UPDATED, $this->eventPayload(['website_id' => $websiteId, 'enabled' => $enabled, 'sections' => array_keys(is_array($payload['settings'] ?? null) ? $payload['settings'] : [])], $context, $websiteId, 'website'), $context);

        return ['enabled' => $enabled, 'settings' => $settings->toArray()];
    }

    private function requireWebsite(string $workspaceId, string $websiteId): \NCanvas\Engine\Domain\Website
    {
        $website = $this->websites->findById($websiteId);
        if ($website === null || $website->workspaceId !== $workspaceId) {
            throw UserFacingException::notFound('web.errors.website_not_found', ['id' => $websiteId], 'WEB_WEBSITE_NOT_FOUND');
        }

        return $website;
    }
}
