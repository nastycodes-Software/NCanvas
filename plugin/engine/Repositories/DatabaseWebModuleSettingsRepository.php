<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Framework\Core\Database\Connection;

final class DatabaseWebModuleSettingsRepository implements WebModuleSettingsRepositoryContract
{
    public function __construct(private readonly Connection $pdo)
    {
    }

    public function get(string $workspaceId): array
    {
        $stmt = $this->pdo->prepare('SELECT settings_json FROM web_module_settings WHERE workspace_id = :workspace_id');
        $stmt->execute(['workspace_id' => $workspaceId]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);
        if (!is_array($row)) {
            return [];
        }

        $decoded = json_decode((string) $row['settings_json'], true);

        return is_array($decoded) ? $decoded : [];
    }

    public function save(string $workspaceId, array $settings): void
    {
        $now = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);
        $stmt = $this->pdo->prepare(
            'INSERT INTO web_module_settings (id, workspace_id, settings_json, created_at, updated_at)
             VALUES (:id, :workspace_id, :settings_json, :created_at, :updated_at)
             ON DUPLICATE KEY UPDATE settings_json = :settings_json, updated_at = :updated_at'
        );
        $stmt->execute([
            'id' => 'wms_' . bin2hex(random_bytes(16)),
            'workspace_id' => $workspaceId,
            'settings_json' => json_encode($settings, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
