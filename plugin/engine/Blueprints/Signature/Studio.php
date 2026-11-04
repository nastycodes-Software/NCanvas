<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Signature;

use NCanvas\Engine\Blueprints\Creation\CreationBrief;
use NCanvas\Engine\Blueprints\Creation\CreationPlan;

/**
 * What the website studio shows its owner: everything that can be chosen, and
 * what a plan decided where nothing was chosen.
 */
final class Studio
{
    /** Sections that need words only the owner has. */
    private const OWNER = ['stats', 'quotes', 'team', 'prices', 'history', 'projects', 'dates', 'jobs', 'area'];

    /** @return array<string, mixed> */
    public static function catalogue(string $l): array
    {
        $looks = [];
        foreach (Looks::ids() as $id) {
            $look = Looks::get($id);
            $looks[] = ['id' => $id, 'name' => $look['name'][$l], 'summary' => $look['summary'][$l], 'scheme' => $look['scheme'], 'palettes' => $look['palettes'], 'font' => $look['fonts']];
        }
        $palettes = [];
        foreach (Looks::palettes() as $id => $palette) {
            $spec = $palette['spec'];
            $palettes[] = ['id' => $id, 'name' => $palette[$l], 'primary' => $spec['primary'], 'dark' => $spec['slab'], 'light' => $palette['tint'] ?? '#f6f4f0'];
        }
        $fonts = [];
        foreach (Looks::fonts() as $id => $font) {
            $fonts[] = ['id' => $id, 'heading' => $font[0], 'body' => $font[1], 'name' => $font[$l]];
        }
        $kinds = [];
        foreach (Sections::LAYOUTS as $kind => $layouts) {
            $kinds[] = [
                'id' => $kind, 'name' => Sections::KINDS[$kind][$l], 'owner' => in_array($kind, self::OWNER, true),
                'layouts' => array_map(static fn (string $id, array $layout): array => ['id' => $id, 'name' => $layout[$l]], array_keys($layouts), $layouts),
            ];
        }

        return [
            'questions' => Taste::catalogue($l),
            'looks' => $looks,
            'palettes' => $palettes,
            'fonts' => $fonts,
            'kinds' => $kinds,
            'pages' => array_map(static fn (string $type): array => ['type' => $type, 'name' => SignaturePlanner::title($type, '', $l)], SignatureBrief::PAGES),
            'scenes' => array_map(static fn (string $scene): array => ['id' => $scene, 'url' => Imagery::url($scene), 'name' => Trades::alt($scene, $l)], Imagery::scenes()),
        ];
    }

    /** @param string $l the administrator's language, for names in the studio @return array<string, mixed> */
    public static function plan(CreationPlan $plan, CreationBrief $brief, string $l): array
    {
        $signature = $plan->data['signature'];
        $locale = (string) $plan->data['locales']['default'];
        $copy = Trades::copy($signature['trade'], $locale);
        $given = (array) $brief->get('signature');

        return $signature + [
            'ranking' => Taste::rank((array) ($given['taste'] ?? []), $signature['trade']),
            'pages' => array_map(static fn (array $page): array => [
                'key' => $page['key'], 'title' => $page['title'], 'path' => $page['path'], 'legal' => (bool) ($page['legal'] ?? false),
                'sections' => array_map(static fn (array $s): array => ['id' => $s['id'], 'kind' => $s['kind'], 'layout' => $s['variant'], 'tone' => $s['tone']], $page['sections']),
            ], $plan->pages()),
            // What this trade can show besides its services, most telling first, by the name it uses.
            'offer' => [
                'recommended' => Offer::recommended($signature['trade']),
                'lists' => array_map(static fn (string $kind): array => ['kind' => $kind, 'name' => Offer::name($kind, $signature['trade'], $l)], Offer::order($signature['trade'])),
            ],
            'defaults' => [
                'headline' => $copy['headlines'][0], 'lead' => $copy['lead'],
                'services' => array_map(static fn (array $item): array => ['title' => $item[0], 'text' => $item[1]], $copy['items']),
                'faq' => array_map(static fn (string $item): array => ['question' => explode('|', $item, 2)[0], 'answer' => explode('|', $item, 2)[1] ?? ''], $copy['faq'][1] ?? []),
            ],
        ];
    }
}
