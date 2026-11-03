<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Signature;

/**
 * Layouts of the lists a trade shows beyond its services: projects (or rooms,
 * vehicles, works), dates, jobs, the area it serves, and prices in groups.
 *
 * Every entry is the owner's own. One without a picture is set in type, never
 * dressed with a borrowed photo.
 */
trait EntrySections
{
    /** Entries of the list with, and without a picture. @param array<string, bool> $has @return array{0: list<int>, 1: list<int>} */
    private static function pictured(int $n, array $has): array
    {
        $all = $n > 0 ? range(1, $n) : [];
        $with = array_values(array_filter($all, static fn (int $i): bool => $has["image_{$i}"] ?? false));

        return [$with, array_values(array_diff($all, $with))];
    }

    /** @param list<int> $entries */
    private static function every(array $entries, \Closure $draw): string
    {
        return implode('', array_map($draw, $entries, array_keys($entries)));
    }

    /** The link to all entries, shown where only the first few are. */
    private static function all(): string
    {
        return '<div class="mt-12 lg:mt-16" if="link_label"><a class="~btn2" p="link_label" p:href="link_href"></a></div>';
    }

    private static function entryWords(int $i): string
    {
        return "<h3 class=\"~h3\" p=\"item_{$i}_title\"></h3><p class=\"~small ~mut mt-2\" p=\"item_{$i}_place\" if=\"item_{$i}_place\"></p><p class=\"~body ~mut mt-3 max-w-xl whitespace-pre-line\" p=\"item_{$i}_text\" if=\"item_{$i}_text\"></p>";
    }

    /** The entries that are words only, as ruled rows. @param list<int> $entries */
    private function entryRows(array $entries, string $class = ''): string
    {
        if ($entries === []) {
            return '';
        }

        return '<ul class="border-b ~line ' . $class . '">' . self::every($entries, fn (int $i): string => "<li class=\"grid gap-3 border-t ~line py-8 lg:grid-cols-12 lg:gap-10 lg:py-10\"{$this->r()}><div class=\"lg:col-span-5\"><h3 class=\"~h3\" p=\"item_{$i}_title\"></h3><p class=\"~small ~mut mt-2\" p=\"item_{$i}_place\" if=\"item_{$i}_place\"></p></div><p class=\"~body ~mut max-w-2xl whitespace-pre-line lg:col-span-7\" p=\"item_{$i}_text\" if=\"item_{$i}_text\"></p></li>") . '</ul>';
    }

    // ── Projects ─────────────────────────────────────────────

    /** Large pictures, two to a row; an odd one opens across the full width. @param array<string, bool> $has */
    private function projectsGrid(int $n, array $has): string
    {
        [$with, $without] = self::pictured($n, $has);
        $odd = count($with) % 2 === 1;
        $grid = $with === [] ? '' : '<ul class="grid gap-x-6 gap-y-14 sm:grid-cols-2 lg:gap-x-10 lg:gap-y-20">' . self::every($with, function (int $i, int $k) use ($odd): string {
            $wide = $odd && $k === 0;

            return '<li class="' . ($wide ? 'sm:col-span-2' : '') . '"' . $this->r('fade-up', $wide ? 0 : $k % 2 * 90) . '><div class="~media mb-6 ' . ($wide ? 'aspect-[4/3] sm:aspect-[21/9]' : 'aspect-[4/3]') . '">' . self::image("item_{$i}_image") . '</div>' . self::entryWords($i) . '</li>';
        }) . '</ul>';

        return '<section p:id="anchor" class="~surface ~y"><div class="~wrap">' . $this->head() . $grid . $this->entryRows($without, $with !== [] ? 'mt-16 lg:mt-24' : '') . self::all() . '</div></section>';
    }

    /** Picture and words side by side, changing sides. @param array<string, bool> $has */
    private function projectsRows(int $n, array $has): string
    {
        [$with, $without] = self::pictured($n, $has);
        $rows = $with === [] ? '' : '<ul class="flex flex-col gap-16 lg:gap-28">' . self::every($with, fn (int $i, int $k): string => '<li class="grid gap-7 lg:grid-cols-12 lg:items-center lg:gap-14"' . $this->r() . '><div class="~media aspect-[4/3] lg:col-span-7' . ($k % 2 === 1 ? ' lg:order-2' : '') . '">' . self::image("item_{$i}_image") . '</div><div class="lg:col-span-5">' . self::entryWords($i) . '</div></li>') . '</ul>';

        return '<section p:id="anchor" class="~surface ~y"><div class="~wrap">' . $this->head() . $rows . $this->entryRows($without, $with !== [] ? 'mt-16 lg:mt-28' : '') . self::all() . '</div></section>';
    }

    /** Three upright pictures to a row, for things that are looked at one by one. @param array<string, bool> $has */
    private function projectsCards(int $n, array $has): string
    {
        [$with, $without] = self::pictured($n, $has);
        $columns = match (true) { count($with) === 1 => 'max-w-[40rem]', count($with) % 4 === 0 => 'sm:grid-cols-2 lg:grid-cols-4', count($with) === 2 => 'sm:grid-cols-2', default => 'sm:grid-cols-2 lg:grid-cols-3' };
        $grid = $with === [] ? '' : '<ul class="grid gap-x-5 gap-y-12 lg:gap-x-8 lg:gap-y-16 ' . $columns . '">' . self::every($with, fn (int $i, int $k): string => '<li' . $this->r('fade-up', $k % 3 * 80) . '><div class="~media mb-5 aspect-[4/5]">' . self::image("item_{$i}_image") . '</div>' . self::entryWords($i) . '</li>') . '</ul>';

        return '<section p:id="anchor" class="~surface ~y"><div class="~wrap">' . $this->head() . $grid . $this->entryRows($without, $with !== [] ? 'mt-16 lg:mt-24' : '') . self::all() . '</div></section>';
    }

    // ── Dates ────────────────────────────────────────────────

    private function datesList(int $n): string
    {
        $items = self::each($n, fn (int $i): string => "<li class=\"grid gap-3 border-t ~line py-8 lg:grid-cols-12 lg:gap-10 lg:py-10\"{$this->r()}><p class=\"~h3 ~acc lg:col-span-4\" p=\"item_{$i}_date\"></p><div class=\"lg:col-span-5\"><h3 class=\"~h3\" p=\"item_{$i}_title\"></h3><p class=\"~body ~mut mt-3 whitespace-pre-line\" p=\"item_{$i}_text\" if=\"item_{$i}_text\"></p></div><p class=\"~body ~mut lg:col-span-3\" p=\"item_{$i}_place\" if=\"item_{$i}_place\"></p></li>");

        return '<section p:id="anchor" class="~surface ~y"><div class="~wrap">' . $this->head() . '<ol class="border-b ~line">' . $items . '</ol>' . self::all() . '</div></section>';
    }

    private function datesBoard(int $n): string
    {
        $columns = $n === 1 ? '' : ($n % 3 === 0 ? 'lg:grid-cols-3' : 'lg:grid-cols-2');
        $items = self::each($n, fn (int $i): string => "<li class=\"flex flex-col gap-8 p-7 lg:p-9 ~card\"{$this->r('fade-up', ($i - 1) % 3 * 80)}><p class=\"~title ~acc\" p=\"item_{$i}_date\"></p><div><h3 class=\"~h3\" p=\"item_{$i}_title\"></h3><p class=\"~body ~mut mt-3 whitespace-pre-line\" p=\"item_{$i}_text\" if=\"item_{$i}_text\"></p><p class=\"~small ~mut mt-5\" p=\"item_{$i}_place\" if=\"item_{$i}_place\"></p></div></li>");

        return '<section p:id="anchor" class="~surface ~y"><div class="~wrap">' . $this->head() . '<ol class="grid gap-5 ' . $columns . '">' . $items . '</ol>' . self::all() . '</div></section>';
    }

    // ── Jobs ─────────────────────────────────────────────────

    private function jobsRows(int $n): string
    {
        $items = self::each($n, fn (int $i): string => "<li class=\"grid gap-3 border-t ~line py-9 lg:grid-cols-12 lg:gap-10 lg:py-12\"{$this->r()}><div class=\"lg:col-span-5\"><h3 class=\"~h3\" p=\"item_{$i}_title\"></h3><p class=\"~small ~mut mt-2\" p=\"item_{$i}_type\" if=\"item_{$i}_type\"></p></div><p class=\"~body ~mut whitespace-pre-line lg:col-span-7\" p=\"item_{$i}_text\" if=\"item_{$i}_text\"></p></li>");

        return '<section p:id="anchor" class="~surface ~y"><div class="~wrap">' . $this->head() . '<ul class="border-b ~line">' . $items . '</ul><div class="mt-12 lg:mt-16" if="apply_label"><a class="~btn" p="apply_label" p:href="apply_href"></a></div></div></section>';
    }

    private function jobsCards(int $n): string
    {
        $columns = $n === 1 ? 'max-w-[52rem]' : 'lg:grid-cols-2';
        $items = self::each($n, fn (int $i): string => "<li class=\"p-7 lg:p-10 ~card\"{$this->r('fade-up', ($i - 1) % 2 * 90)}><p class=\"~small ~mut mb-3\" p=\"item_{$i}_type\" if=\"item_{$i}_type\"></p><h3 class=\"~h3\" p=\"item_{$i}_title\"></h3><p class=\"~body ~mut mt-4 whitespace-pre-line\" p=\"item_{$i}_text\" if=\"item_{$i}_text\"></p></li>");

        return '<section p:id="anchor" class="~surface ~y"><div class="~wrap">' . $this->head() . '<ul class="grid gap-5 ' . $columns . '">' . $items . '</ul><div class="mt-12 lg:mt-16" if="apply_label"><a class="~btn" p="apply_label" p:href="apply_href"></a></div></div></section>';
    }

    // ── Area ─────────────────────────────────────────────────

    /** The places as one large, running text. */
    private function areaFlow(int $n): string
    {
        $items = self::each($n, static fn (int $i): string => '<li><span p="item_' . $i . '_name"></span>' . ($i < $n ? '<span aria-hidden="true">,</span>' : '') . '</li>');

        return '<section p:id="anchor" class="~surface ~y"><div class="~wrap">' . $this->head() . '<ul class="flex flex-wrap gap-x-3 gap-y-2 nc-text-h2 lg:gap-x-5 lg:gap-y-3"' . $this->r() . '>' . $items . '</ul></div></section>';
    }

    private function areaColumns(int $n): string
    {
        $columns = $n < 4 ? 'sm:grid-cols-2' : 'grid-cols-2 lg:grid-cols-4';
        $items = self::each($n, static fn (int $i): string => "<li class=\"border-b ~line py-4 ~lead\" p=\"item_{$i}_name\"></li>");

        return '<section p:id="anchor" class="~surface ~y"><div class="~wrap">' . $this->head() . '<ul class="grid gap-x-8 lg:gap-x-12 ' . $columns . '">' . $items . '</ul></div></section>';
    }

    // ── Prices in groups ─────────────────────────────────────

    /** The entries of each group; without any group, one of them all. @param array<string, bool> $has @return list<list<int>> */
    private static function groups(int $n, array $has): array
    {
        $groups = [];
        for ($i = 1; $i <= $n; $i++) {
            if ($groups === [] || ($has["group_{$i}"] ?? false)) {
                $groups[] = [];
            }
            $groups[array_key_last($groups)][] = $i;
        }

        return $groups;
    }

    /** @param array<string, bool> $has */
    private static function grouped(array $has): bool
    {
        return array_filter($has, static fn (bool $on, string $flag): bool => $on && str_starts_with($flag, 'group_'), ARRAY_FILTER_USE_BOTH) !== [];
    }

    private static function priceGroup(int $first, string $class): string
    {
        return "<h3 class=\"~h3 {$class}\" p=\"item_{$first}_group\"></h3>";
    }

    /** Set like the card of a restaurant: names and prices joined by a dotted line. @param array<string, bool> $has */
    private function pricesMenu(int $n, array $has): string
    {
        $grouped = self::grouped($has);
        $line = static fn (int $i): string => "<li class=\"py-4\"><div class=\"flex items-baseline gap-3\"><span class=\"~lead\" p=\"item_{$i}_name\"></span><span class=\"min-w-6 flex-1 border-b border-dotted ~strong\" aria-hidden=\"true\"></span><span class=\"~lead shrink-0 tabular-nums\" p=\"item_{$i}_price\"></span></div><p class=\"~body ~mut mt-1 max-w-xl\" p=\"item_{$i}_text\" if=\"item_{$i}_text\"></p></li>";
        $groups = self::groups($n, $has);
        $blocks = implode('', array_map(fn (array $entries): string => '<div' . $this->r() . '>' . ($grouped ? self::priceGroup($entries[0], 'mb-5 ~acc') : '') . '<ul>' . self::every($entries, $line) . '</ul></div>', $groups));

        return '<section p:id="anchor" class="~surface ~y"><div class="~wrap">' . $this->headCenter() . '<div class="' . (count($groups) > 1 ? 'grid gap-x-16 gap-y-14 lg:grid-cols-2 lg:gap-x-24 lg:gap-y-20' : 'mx-auto max-w-[52rem]') . '">' . $blocks . '</div>' . self::all() . '</div></section>';
    }
}
