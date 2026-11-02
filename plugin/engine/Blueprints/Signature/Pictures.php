<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Signature;

/**
 * Hands out the pictures of one page: the owner's own first, then the trade's
 * scenes, and never the same one twice while there is another.
 */
final class Pictures
{
    /** @var array<string, true> */
    private array $used = [];

    /**
     * @param list<string> $own the owner's uploaded pictures
     * @param list<string> $scenes library scenes in order of preference
     * @param int $start where this page begins, so pages open with different pictures
     */
    public function __construct(private array $own, private array $scenes, int $start = 0)
    {
        $this->scenes = array_values(array_unique($scenes));
        $turn = static fn (array $list, int $by): array => $list === [] ? [] : [...array_slice($list, $by % count($list)), ...array_slice($list, 0, $by % count($list))];
        $this->own = $turn(array_values($own), $start);
        // Only the trade's own scenes turn; the general ones stay the last resort.
        $this->scenes = [...$turn(array_slice($this->scenes, 0, 6), $start), ...array_slice($this->scenes, 6)];
    }

    /** @return array{0: string, 1: ?string} the picture's URL and, for a library picture, its scene */
    public function take(?string $given, bool $night, ?string $wish = null): array
    {
        if ($given !== null) {
            if (!str_starts_with($given, 'lib:')) {
                $this->used[$given] = true;

                return [$given, null];
            }
            $scene = substr($given, 4);
            $this->used[Imagery::url($scene, $night)] = $this->used[$scene] = true;

            return [Imagery::url($scene, $night), $scene];
        }
        foreach ($this->own as $picture) {
            if (!isset($this->used[$picture])) {
                $this->used[$picture] = true;

                return [$picture, null];
            }
        }
        // A new scene of the trade first; then one of them in its other light, which says more than a stranger.
        $trade = array_slice($this->scenes, 0, 6);
        $candidates = [];
        foreach ($wish !== null ? [$wish, ...$trade] : $trade as $scene) {
            if (!isset($this->used[$scene])) {
                $candidates[] = $scene;
            }
        }
        foreach ([...$candidates, ...$trade, ...array_slice($this->scenes, 6)] as $scene) {
            if (!isset($this->used[Imagery::url($scene, $night)])) {
                $this->used[Imagery::url($scene, $night)] = $this->used[$scene] = true;

                return [Imagery::url($scene, $night), $scene];
            }
        }

        return [Imagery::url($this->scenes[0], $night), $this->scenes[0]];
    }
}
