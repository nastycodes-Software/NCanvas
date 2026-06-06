<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebFontFace;
use NCanvas\Engine\Domain\WebFontFamily;

interface WebFontRepositoryContract
{
    /** @return list<WebFontFamily> */
    public function findFamilies(string $workspaceId): array;
    public function findFamily(string $workspaceId, string $familyId): ?WebFontFamily;
    public function findFamilyByIdentity(string $workspaceId, string $source, string $family): ?WebFontFamily;
    public function createFamily(WebFontFamily $family): WebFontFamily;
    /** @param array<string, mixed> $blob @return array<string, mixed> */
    public function createOrGetBlob(array $blob): array;
    /** Whether the workspace already stores a font file with these bytes (storing it again adds nothing). */
    public function hasBlob(string $workspaceId, string $sha256): bool;
    public function findFace(string $workspaceId, string $faceId): ?WebFontFace;
    public function findFaceByIdentity(string $workspaceId, string $familyId, string $blobId, int $weight, string $style, string $subset): ?WebFontFace;
    public function createFace(WebFontFace $face): WebFontFace;
    /** @return list<string> orphaned storage paths */
    public function deleteFamily(string $workspaceId, string $familyId): array;
    /** @param list<string> $faceIds */
    public function countThemeReferences(string $workspaceId, array $faceIds): int;
}
