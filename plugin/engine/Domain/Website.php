<?php

declare(strict_types=1);

namespace NCanvas\Engine\Domain;

final class Website
{
    /**
     * @param array<string, mixed> $seoMeta
     * @param array<string, mixed> $buildConfig
     * @param array<string, mixed> $metadata
     * @param string[] $supportedLanguages
     * @param ?int $ownerId the account that created the website; null once that account was deleted (the website is the workspace's, not the person's)
     */
    public function __construct(
        public readonly string $id,
        public readonly string $workspaceId,
        public readonly ?int $ownerId,
        public readonly string $name,
        public readonly string $slug,
        public readonly ?string $description,
        public readonly ?string $logoUrl,
        public readonly ?string $faviconUrl,
        public readonly string $status,
        public readonly ?string $primaryDomain,
        public readonly string $defaultLanguage,
        public readonly array $supportedLanguages,
        public readonly ?string $seoTitle,
        public readonly ?string $seoDescription,
        public readonly array $seoMeta,
        public readonly bool $seoIndexing,
        public readonly ?string $templateId,
        public readonly string $currentVersion,
        public readonly string $deploymentStatus,
        public readonly ?string $lastDeployedAt,
        public readonly array $buildConfig,
        public readonly array $metadata,
        public readonly string $createdAt,
        public readonly ?string $updatedAt,
        public readonly ?string $deletedAt = null,
        /** The public, non-secret key a deployed page identifies this website with. */
        public readonly ?string $runtimeKey = null,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            id: (string) $row['id'],
            workspaceId: (string) ($row['workspace_id'] ?? ''),
            ownerId: isset($row['owner_id']) && $row['owner_id'] !== '' ? (int) $row['owner_id'] : null,
            name: (string) $row['name'],
            slug: (string) $row['slug'],
            description: self::nullableString($row['description'] ?? null),
            logoUrl: self::nullableString($row['logo_url'] ?? null),
            faviconUrl: self::nullableString($row['favicon_url'] ?? null),
            status: (string) ($row['status'] ?? 'draft'),
            primaryDomain: self::nullableString($row['primary_domain'] ?? null),
            defaultLanguage: (string) ($row['default_language'] ?? 'en'),
            supportedLanguages: self::decodeArray($row['supported_languages_json'] ?? '["en"]'),
            seoTitle: self::nullableString($row['seo_title'] ?? null),
            seoDescription: self::nullableString($row['seo_description'] ?? null),
            seoMeta: self::decodeMap($row['seo_meta_json'] ?? '{}'),
            seoIndexing: (bool) ($row['seo_indexing'] ?? true),
            templateId: self::nullableString($row['template_id'] ?? null),
            currentVersion: (string) ($row['current_version'] ?? '0.1.0'),
            deploymentStatus: (string) ($row['deployment_status'] ?? 'none'),
            lastDeployedAt: self::nullableString($row['last_deployed_at'] ?? null),
            buildConfig: self::decodeMap($row['build_config_json'] ?? '{}'),
            metadata: self::decodeMap($row['metadata_json'] ?? '{}'),
            createdAt: (string) ($row['created_at'] ?? ''),
            updatedAt: self::nullableString($row['updated_at'] ?? null),
            deletedAt: self::nullableString($row['deleted_at'] ?? null),
            runtimeKey: self::nullableString($row['runtime_key'] ?? null),
        );
    }

    /**
     * What an anonymous visitor of the public website API may see: the
     * website as it presents itself. Which workspace holds it, which account
     * created it, how it is built and what the product keeps about it are
     * nobody's business outside the installation — the published pages do
     * not need them either.
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        $public = $this->toArray();
        foreach (['workspace_id', 'owner_id', 'build_config', 'metadata', 'deleted_at'] as $internal) {
            unset($public[$internal]);
        }

        return $public;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'workspace_id' => $this->workspaceId,
            'owner_id' => $this->ownerId,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'logo_url' => $this->logoUrl,
            'favicon_url' => $this->faviconUrl,
            'status' => $this->status,
            'primary_domain' => $this->primaryDomain,
            'default_language' => $this->defaultLanguage,
            'supported_languages' => $this->supportedLanguages,
            'seo_title' => $this->seoTitle,
            'seo_description' => $this->seoDescription,
            'seo_meta' => $this->seoMeta,
            'seo_indexing' => $this->seoIndexing,
            'template_id' => $this->templateId,
            'current_version' => $this->currentVersion,
            'deployment_status' => $this->deploymentStatus,
            'last_deployed_at' => $this->lastDeployedAt,
            'build_config' => $this->buildConfig,
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'deleted_at' => $this->deletedAt,
            'runtime_key' => $this->runtimeKey,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function decodeMap(mixed $value): array
    {
        $decoded = is_array($value) ? $value : json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return string[]
     */
    private static function decodeArray(mixed $value): array
    {
        $decoded = is_array($value) ? $value : json_decode((string) $value, true);
        return is_array($decoded) ? array_map('strval', $decoded) : ['en'];
    }

    private static function nullableString(mixed $value): ?string
    {
        return isset($value) && $value !== '' ? (string) $value : null;
    }
}
