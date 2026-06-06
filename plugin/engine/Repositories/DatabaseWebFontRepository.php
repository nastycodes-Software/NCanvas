<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebFontFace;
use NCanvas\Engine\Domain\WebFontFamily;
use NCanvas\Framework\Core\Database\Connection;

final class DatabaseWebFontRepository implements WebFontRepositoryContract
{
    public function __construct(private readonly Connection $pdo)
    {
    }

    public function findFamilies(string $workspaceId): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM web_font_families WHERE workspace_id = :workspace ORDER BY family ASC');
        $statement->execute(['workspace' => $workspaceId]);
        return array_map(fn (array $row): WebFontFamily => $this->hydrateFamily($row), $statement->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function findFamily(string $workspaceId, string $familyId): ?WebFontFamily
    {
        $statement = $this->pdo->prepare('SELECT * FROM web_font_families WHERE workspace_id = :workspace AND id = :id');
        $statement->execute(['workspace' => $workspaceId, 'id' => $familyId]);
        $row = $statement->fetch(Connection::FETCH_ASSOC);
        return is_array($row) ? $this->hydrateFamily($row) : null;
    }

    public function findFamilyByIdentity(string $workspaceId, string $source, string $family): ?WebFontFamily
    {
        $statement = $this->pdo->prepare('SELECT * FROM web_font_families WHERE workspace_id = :workspace AND source = :source AND family = :family');
        $statement->execute(['workspace' => $workspaceId, 'source' => $source, 'family' => $family]);
        $row = $statement->fetch(Connection::FETCH_ASSOC);
        return is_array($row) ? $this->hydrateFamily($row) : null;
    }

    public function createFamily(WebFontFamily $family): WebFontFamily
    {
        $statement = $this->pdo->prepare('INSERT INTO web_font_families
            (id, workspace_id, source, family, fallback_stack, status, license_json, provider_json, metadata_json, created_at, updated_at)
            VALUES (:id, :workspace, :source, :family, :fallback, :status, :license, :provider, :metadata, :created, :updated)');
        $statement->execute([
            'id' => $family->id, 'workspace' => $family->workspaceId, 'source' => $family->source,
            'family' => $family->family, 'fallback' => $family->fallbackStack, 'status' => $family->status,
            'license' => $this->json($family->license), 'provider' => $this->json($family->provider),
            'metadata' => $this->json($family->metadata), 'created' => $family->createdAt, 'updated' => $family->updatedAt,
        ]);
        return $this->findFamily($family->workspaceId, $family->id) ?? throw new \RuntimeException('Failed to create font family.');
    }

    public function createOrGetBlob(array $blob): array
    {
        $existing = $this->findBlob((string) $blob['workspace_id'], (string) $blob['sha256']);
        if ($existing !== null) return $existing;
        try {
            $statement = $this->pdo->prepare('INSERT INTO web_font_blobs
                (id, workspace_id, sha256, format, mime_type, file_size, storage_path, public_url, created_at, updated_at)
                VALUES (:id, :workspace, :sha256, :format, :mime, :size, :path, :url, :created, :updated)');
            $statement->execute([
                'id' => $blob['id'], 'workspace' => $blob['workspace_id'], 'sha256' => $blob['sha256'],
                'format' => $blob['format'], 'mime' => $blob['mime_type'], 'size' => $blob['file_size'],
                'path' => $blob['storage_path'], 'url' => $blob['public_url'], 'created' => $blob['created_at'],
                'updated' => $blob['updated_at'] ?? null,
            ]);
        } catch (\NCanvas\Framework\Core\Database\DatabaseException $exception) {
            $existing = $this->findBlob((string) $blob['workspace_id'], (string) $blob['sha256']);
            if ($existing === null) throw $exception;
            return $existing;
        }
        return $this->findBlob((string) $blob['workspace_id'], (string) $blob['sha256']) ?? throw new \RuntimeException('Failed to create font blob.');
    }

    public function findFace(string $workspaceId, string $faceId): ?WebFontFace
    {
        $statement = $this->pdo->prepare($this->faceSelect() . ' WHERE f.workspace_id = :workspace AND f.id = :id');
        $statement->execute(['workspace' => $workspaceId, 'id' => $faceId]);
        $row = $statement->fetch(Connection::FETCH_ASSOC);
        return is_array($row) ? WebFontFace::fromArray($row) : null;
    }

    public function findFaceByIdentity(string $workspaceId, string $familyId, string $blobId, int $weight, string $style, string $subset): ?WebFontFace
    {
        $statement = $this->pdo->prepare($this->faceSelect() . ' WHERE f.workspace_id = :workspace AND f.family_id = :family AND f.blob_id = :blob AND f.weight = :weight AND f.style = :style AND f.subset = :subset');
        $statement->execute(['workspace' => $workspaceId, 'family' => $familyId, 'blob' => $blobId, 'weight' => $weight, 'style' => $style, 'subset' => $subset]);
        $row = $statement->fetch(Connection::FETCH_ASSOC);
        return is_array($row) ? WebFontFace::fromArray($row) : null;
    }

    public function createFace(WebFontFace $face): WebFontFace
    {
        $existing = $this->findFaceByIdentity($face->workspaceId, $face->familyId, $face->blobId, $face->weight, $face->style, $face->subset);
        if ($existing !== null) return $existing;
        try {
            $statement = $this->pdo->prepare('INSERT INTO web_font_faces
                (id, workspace_id, family_id, blob_id, weight, style, format, subset, unicode_range, source_json, metadata_json, created_at, updated_at)
                VALUES (:id, :workspace, :family, :blob, :weight, :style, :format, :subset, :unicode, :source, :metadata, :created, :updated)');
            $statement->execute([
                'id' => $face->id, 'workspace' => $face->workspaceId, 'family' => $face->familyId, 'blob' => $face->blobId,
                'weight' => $face->weight, 'style' => $face->style, 'format' => $face->format, 'subset' => $face->subset,
                'unicode' => $face->unicodeRange, 'source' => $this->json($face->sourceMetadata),
                'metadata' => $this->json($face->metadata), 'created' => $face->createdAt, 'updated' => $face->updatedAt,
            ]);
        } catch (\NCanvas\Framework\Core\Database\DatabaseException $exception) {
            $existing = $this->findFaceByIdentity($face->workspaceId, $face->familyId, $face->blobId, $face->weight, $face->style, $face->subset);
            if ($existing === null) throw $exception;
            return $existing;
        }
        return $this->findFace($face->workspaceId, $face->id) ?? throw new \RuntimeException('Failed to create font face.');
    }

    public function deleteFamily(string $workspaceId, string $familyId): array
    {
        $family = $this->findFamily($workspaceId, $familyId);
        if ($family === null) return [];
        $blobIds = array_values(array_unique(array_map(static fn (WebFontFace $face): string => $face->blobId, $family->faces)));
        $this->pdo->prepare('DELETE FROM web_font_families WHERE workspace_id = :workspace AND id = :id')->execute(['workspace' => $workspaceId, 'id' => $familyId]);
        $paths = [];
        foreach ($blobIds as $blobId) {
            $count = $this->pdo->prepare('SELECT COUNT(*) FROM web_font_faces WHERE blob_id = :id');
            $count->execute(['id' => $blobId]);
            if ((int) $count->fetchColumn() !== 0) continue;
            $blob = $this->pdo->prepare('SELECT storage_path FROM web_font_blobs WHERE workspace_id = :workspace AND id = :id');
            $blob->execute(['workspace' => $workspaceId, 'id' => $blobId]);
            $path = $blob->fetchColumn();
            $this->pdo->prepare('DELETE FROM web_font_blobs WHERE workspace_id = :workspace AND id = :id')->execute(['workspace' => $workspaceId, 'id' => $blobId]);
            if (is_string($path)) $paths[] = $path;
        }
        return $paths;
    }

    /**
     * How often the faces are named by what renders: the workspace's themes
     * and its websites' theme overrides (whose own font list replaces the
     * theme's). Themes and websites in the trash never render again.
     */
    public function countThemeReferences(string $workspaceId, array $faceIds): int
    {
        if ($faceIds === []) return 0;
        $statement = $this->pdo->prepare(
            'SELECT definition_json FROM web_themes WHERE workspace_id = :workspace AND deleted_at IS NULL'
            . ' UNION ALL SELECT a.overrides_json FROM web_website_themes a INNER JOIN web_websites w ON w.id = a.website_id'
            . ' WHERE a.workspace_id = :override_workspace AND w.deleted_at IS NULL'
        );
        $statement->execute(['workspace' => $workspaceId, 'override_workspace' => $workspaceId]);
        $count = 0;
        foreach ($statement->fetchAll(Connection::FETCH_COLUMN) ?: [] as $json) {
            $definition = json_decode((string) $json, true);
            foreach (is_array($definition['font_sources'] ?? null) ? $definition['font_sources'] : [] as $source) {
                if (is_array($source) && in_array($source['face_id'] ?? null, $faceIds, true)) $count++;
            }
        }
        return $count;
    }

    /** @param array<string, mixed> $row */
    private function hydrateFamily(array $row): WebFontFamily
    {
        $statement = $this->pdo->prepare($this->faceSelect() . ' WHERE f.workspace_id = :workspace AND f.family_id = :family ORDER BY f.weight, f.style, f.subset');
        $statement->execute(['workspace' => $row['workspace_id'], 'family' => $row['id']]);
        $faces = array_map(static fn (array $face): WebFontFace => WebFontFace::fromArray($face), $statement->fetchAll(Connection::FETCH_ASSOC) ?: []);
        return WebFontFamily::fromArray($row, $faces);
    }

    public function hasBlob(string $workspaceId, string $sha256): bool
    {
        return $this->findBlob($workspaceId, $sha256) !== null;
    }

    /** @return array<string, mixed>|null */
    private function findBlob(string $workspaceId, string $hash): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM web_font_blobs WHERE workspace_id = :workspace AND sha256 = :hash');
        $statement->execute(['workspace' => $workspaceId, 'hash' => $hash]);
        $row = $statement->fetch(Connection::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    private function faceSelect(): string
    {
        return 'SELECT f.*, family.family, b.sha256, b.mime_type, b.file_size, b.storage_path, b.public_url
            FROM web_font_faces f JOIN web_font_families family ON family.id = f.family_id
            JOIN web_font_blobs b ON b.id = f.blob_id';
    }

    /** @param array<string, mixed> $value */
    private function json(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
