<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Engine\Domain\WebThemeDefinition;
use NCanvas\Engine\Repositories\WebFontRepositoryContract;

final class WebThemeFontResolver
{
    public function __construct(private readonly WebFontRepositoryContract $fonts)
    {
    }

    public function resolve(string $workspaceId, WebThemeDefinition $definition): WebThemeDefinition
    {
        $resolved = $definition->toArray();
        $sources = [];
        $seen = [];
        foreach ($definition->fontSources as $source) {
            if ($source['source'] !== 'managed') {
                $sources[] = $source;
                continue;
            }
            $face = $this->fonts->findFace($workspaceId, (string) $source['face_id']);
            if ($face === null) throw new \RuntimeException("Managed font face [{$source['face_id']}] not found in this workspace.");
            $key = implode('|', [$face->family, $face->weight, $face->style, $face->publicUrl, $face->unicodeRange ?? '']);
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $entry = [
                'family' => $face->family, 'source' => 'url', 'url' => $face->publicUrl,
                'format' => match ($face->format) { 'otf' => 'opentype', 'ttf' => 'truetype', default => $face->format },
                'weight' => (string) $face->weight, 'style' => $face->style, 'display' => $source['display'] ?? 'swap',
            ];
            if ($face->unicodeRange !== null) $entry['unicode_range'] = $face->unicodeRange;
            $sources[] = $entry;
        }
        $resolved['font_sources'] = $sources;
        return WebThemeDefinition::fromArray($resolved);
    }
}
