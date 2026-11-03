<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Signature;

/**
 * Layouts of two looks and of the company's history: `raster` (pictures and
 * colour set edge to edge like tiles, a black label on each) and `glut`
 * (charcoal, one glowing band of colour that pictures lap over).
 */
trait HeritageSections
{
    /** The name in the middle, the menu to its left. */
    private function headerMiddle(): string
    {
        $skip = self::SKIP;
        $nav = self::NAV;

        return implode("\n", [
            '<header class="sticky top-0 z-40 ~surface">',
            '  ' . $skip,
            '  <div class="mx-auto flex h-16 w-full max-w-[120rem] items-center justify-between gap-6 px-5 sm:px-8 lg:grid lg:h-20 lg:grid-cols-[1fr_auto_1fr]">',
            '    <nav menu="main" menu-depth="1" menu-link="' . $nav . '" class="hidden items-center gap-5 lg:flex xl:gap-7"></nav>',
            '    ' . $this->logo('lg:text-center'),
            '    <div class="flex justify-end">' . $this->tools() . '</div>',
            '  </div>',
            '  ' . $this->panel(),
            '</header>',
        ]);
    }

    // ── Tiles ─────────────────────────────────────────────

    /** One wide picture, and under it the words between two more. */
    private function heroTiles(): string
    {
        $image = self::image(first: true);
        $second = self::image('image_2');
        $third = self::image('image_3');

        return implode("\n", [
            '<section p:id="anchor" class="px-1.5 ~surface">',
            '  <div class="grid gap-1.5 lg:grid-cols-4">',
            '    <div class="relative aspect-[4/3] overflow-hidden bg-surface sm:aspect-[16/9] lg:col-span-4 lg:aspect-[auto] lg:h-[62svh]">' . $image . '</div>',
            '    <div class="flex flex-col justify-center px-5 py-14 sm:px-10 lg:col-span-2 lg:min-h-[32rem] lg:px-16 lg:py-20">',
            '      <h1 class="~display" p="heading"></h1>',
            '      <p class="~lead mt-7 max-w-[36rem]" p="lead"></p>',
            '      ' . $this->buttons('mt-9'),
            '    </div>',
            '    <div class="grid grid-cols-2 gap-1.5 lg:col-span-2">',
            '      <div class="relative aspect-[3/4] overflow-hidden bg-surface lg:aspect-[auto]"' . $this->r('fade') . '>' . $second . '</div>',
            '      <div class="relative aspect-[3/4] overflow-hidden bg-surface lg:aspect-[auto]"' . $this->r('fade', 90) . '>' . $third . '</div>',
            '    </div>',
            '  </div>',
            '</section>',
        ]);
    }

    /** Two columns of tiles that do not keep step: words left, pictures right, each with its label. */
    private function servicesTiles(int $n): string
    {
        $pictured = min(5, $n);
        $tile = fn (int $i, string $ratio): string => '<article class="relative overflow-hidden bg-surface ' . $ratio . '"' . $this->r('fade') . '>' . self::image("item_{$i}_image")
            . "<div class=\"absolute bottom-5 left-5 right-5 max-w-[26rem] p-5 sm:right-auto lg:bottom-8 lg:left-8 lg:p-6 ~sign2\"><h3 class=\"~h3\" p=\"item_{$i}_title\"></h3><p class=\"nc-text-small mt-2 opacity-80\" p=\"item_{$i}_text\"></p></div></article>";
        $left = $right = '';
        for ($i = 1; $i <= $pictured; $i++) {
            $i % 2 === 0 ? $left .= $tile($i, 'aspect-[4/5] lg:aspect-[6/5]') : $right .= $tile($i, $i === 1 ? 'aspect-[4/5] lg:aspect-[1]' : 'aspect-[4/5]');
        }
        $rest = $n > $pictured ? '<ul class="grid content-start px-5 py-12 sm:px-10 lg:px-16 lg:py-20">'
            . self::each($n - $pictured, static fn (int $k): string => '<li class="border-b ~line py-6 first:pt-0"><h3 class="~h3" p="item_' . ($k + $pictured) . '_title"></h3><p class="~body ~mut mt-2" p="item_' . ($k + $pictured) . '_text"></p></li>') . '</ul>' : '';
        $more = implode("\n", [
            '<div class="flex flex-col justify-center bg-primary px-5 py-14 text-primary-foreground sm:px-10 lg:min-h-[24rem] lg:flex-1 lg:px-16">',
            '  <p class="~h2" p="more_heading"></p>',
            '  <a class="mt-8 inline-flex min-h-12 items-center self-start border border-current px-6 nc-text-button transition-opacity hover:opacity-80 focus-visible:outline-2 focus-visible:outline-offset-4 outline-primary-foreground" p="more_label" p:href="more_href" if="more_label"></a>',
            '</div>',
        ]);

        return implode("\n", [
            '<section p:id="anchor" class="px-1.5 pb-1.5 ~surface">',
            '  <div class="grid gap-1.5 lg:grid-cols-2">',
            '    <div class="flex flex-col gap-1.5">',
            '      <div class="flex flex-col justify-center px-5 py-14 sm:px-10 lg:min-h-[28rem] lg:px-16 lg:py-24">',
            '        <h2 class="~h2" p="heading"></h2>',
            '        <p class="~lead ~mut mt-6 max-w-[34rem]" p="intro" if="intro"></p>',
            '        ' . $this->more('mt-8'),
            '      </div>',
            '      ' . $left,
            '      ' . $rest,
            '      ' . $more,
            '    </div>',
            '    <div class="flex flex-col gap-1.5">' . $right . '</div>',
            '  </div>',
            '</section>',
        ]);
    }

    /** Half picture, half words, from edge to edge. */
    private function aboutHalf(): string
    {
        $image = self::image();
        $prose = self::PROSE;

        return implode("\n", [
            '<section p:id="anchor" class="px-1.5 pb-1.5 ~surface">',
            '  <div class="grid gap-1.5 lg:min-h-[44rem] lg:grid-cols-2">',
            '    <div class="relative aspect-[4/3] overflow-hidden bg-surface lg:aspect-[auto]"' . $this->r('fade') . '>' . $image . '</div>',
            '    <div class="flex flex-col justify-center px-5 py-14 sm:px-10 lg:px-16 lg:py-24">',
            '      <h2 class="~h2" p="heading"></h2>',
            '      <div class="mt-7 flex max-w-[38rem] flex-col gap-5">' . $prose . '</div>',
            '      ' . $this->more('mt-8'),
            '    </div>',
            '  </div>',
            '</section>',
        ]);
    }

    /** Half colour, half picture, from edge to edge. */
    private function ctaHalf(): string
    {
        $image = self::image();

        return implode("\n", [
            '<section p:id="anchor" class="px-1.5 pb-1.5 ~surface">',
            '  <div class="grid gap-1.5 lg:min-h-[36rem] lg:grid-cols-2">',
            '    <div class="flex flex-col justify-center bg-primary px-5 py-16 text-primary-foreground sm:px-10 lg:px-16 lg:py-24">',
            '      <h2 class="~display" p="heading"></h2>',
            '      <p class="~lead mt-6 max-w-[34rem]" p="intro" if="intro"></p>',
            '      <div class="mt-10 flex flex-wrap gap-3">',
            '        <a class="inline-flex min-h-12 items-center bg-primary-foreground px-6 nc-text-button text-primary transition-opacity hover:opacity-85 focus-visible:outline-2 focus-visible:outline-offset-4 outline-primary-foreground" p="primary_label" p:href="primary_href" if="primary_label"></a>',
            '        <a class="inline-flex min-h-12 items-center border border-current px-6 nc-text-button transition-opacity hover:opacity-80 focus-visible:outline-2 focus-visible:outline-offset-4 outline-primary-foreground" p="secondary_label" p:href="secondary_href" if="secondary_label"></a>',
            '      </div>',
            '    </div>',
            '    <div class="relative aspect-[4/3] overflow-hidden bg-surface lg:aspect-[auto]">' . $image . '</div>',
            '  </div>',
            '</section>',
        ]);
    }

    // ── Glow ──────────────────────────────────────────────

    /** The trade written large and faint behind, a picture in front, the headline across both. */
    private function heroGhost(): string
    {
        $image = self::image(first: true);

        return implode("\n", [
            '<section p:id="anchor" class="relative isolate overflow-hidden ~surface">',
            '  <p class="pointer-events-none absolute inset-x-0 top-[34%] -z-10 select-none whitespace-nowrap text-center nc-text-ghost opacity-[0.07]" aria-hidden="true" p="ghost" if="ghost"></p>',
            '  <div class="~wrap grid gap-10 pb-16 pt-10 lg:min-h-[calc(100svh-9.5rem)] lg:grid-cols-12 lg:items-center lg:gap-0 lg:pb-20 lg:pt-12">',
            '    <div class="relative aspect-[4/5] max-h-[34rem] w-full overflow-hidden rounded-media bg-surface shadow-xl sm:aspect-[4/3] lg:col-span-6 lg:col-start-7 lg:row-start-1 lg:aspect-[auto] lg:h-[min(40rem,68svh)] lg:max-h-[100rem]"' . $this->r('fade') . '>' . $image . '</div>',
            '    <div class="relative z-10 lg:col-span-7 lg:col-start-1 lg:row-start-1">',
            '      <p class="~label ~acc mb-5" p="kicker" if="kicker"></p>',
            '      <h1 class="~display" p="heading"></h1>',
            '      <p class="~lead mt-7 max-w-[28rem]" p="lead"></p>',
            '      ' . $this->buttons('mt-9'),
            '    </div>',
            '  </div>',
            '  <div class="h-10 bg-primary lg:h-20" aria-hidden="true"></div>',
            '</section>',
        ]);
    }

    /** Two pictures that lap over a band of colour running through the page. */
    private function aboutBand(): string
    {
        $first = self::image();
        $second = self::image('image_2');
        $prose = self::PROSE;

        return implode("\n", [
            '<section p:id="anchor" class="relative overflow-hidden ~surface ~y">',
            '  <div class="~wrap grid gap-8 lg:grid-cols-12 lg:gap-10">',
            '    <h2 class="~h2 lg:col-span-5" p="heading"></h2>',
            '    <div class="flex flex-col gap-5 lg:col-span-6 lg:col-start-7">' . $prose . $this->more('mt-3') . '</div>',
            '  </div>',
            '  <div class="relative mt-14 lg:mt-20">',
            '    <div class="absolute inset-x-0 top-[28%] h-[44%] bg-primary" aria-hidden="true"></div>',
            '    <div class="~wrap relative grid grid-cols-2 gap-5 sm:gap-10 lg:grid-cols-12">',
            '      <div class="relative aspect-[3/4] overflow-hidden rounded-media bg-surface shadow-xl lg:col-span-5 lg:aspect-[4/5]"' . $this->r() . '>' . $first . '</div>',
            '      <div class="relative aspect-[3/4] overflow-hidden rounded-media bg-surface shadow-xl lg:col-span-5 lg:col-start-8 lg:aspect-[4/5]"' . $this->r('fade-up', 120) . '>' . $second . '</div>',
            '    </div>',
            '  </div>',
            '</section>',
        ]);
    }

    // ── History ───────────────────────────────────────────

    /**
     * The years pass by sideways: each one large across its picture, the one
     * in the middle lit. The page's own scrolling moves them on large screens,
     * a swipe on small ones.
     *
     * @param array<string, bool> $has `image_<n>` for every year with a picture
     */
    private function historyReel(int $n, array $has): string
    {
        $live = $this->site['motion'] && $n > 2;
        $host = $live ? ' data-nc-live="hscroll" data-nc-live-media="(min-width: 1024px) and (min-height: 700px)"' : '';
        $stage = $live ? ' data-nc-live-hscroll-stage="true"' : '';
        $track = $live ? ' data-nc-live-hscroll-track="true" data-nc-live-hscroll-focus="true"' : '';
        $years = self::each($n, static function (int $i) use ($has): string {
            if (!($has["image_{$i}"] ?? false)) {
                // A year without a picture is its number and its words, close together.
                return implode("\n", [
                    '<li class="flex w-[72vw] max-w-[24rem] shrink-0 snap-center flex-col justify-center lg:w-[30rem] lg:max-w-[30rem]">',
                    '  <p class="nc-text-year ~acc" p="item_' . $i . '_year"></p>',
                    '  <h3 class="~h3 mt-6" p="item_' . $i . '_title" if="item_' . $i . '_title"></h3><p class="~body mt-3 opacity-85" p="item_' . $i . '_text" if="item_' . $i . '_text"></p>',
                    '</li>',
                ]);
            }
            $picture = self::image("item_{$i}_image");

            return implode("\n", [
                '<li class="w-[84vw] max-w-[26rem] shrink-0 snap-center lg:grid lg:w-[62rem] lg:max-w-[62rem] lg:grid-cols-[38rem_1fr] lg:items-center lg:gap-10">',
                '  <div class="relative">',
                '    <div class="relative ml-[22%] aspect-[4/3] overflow-hidden rounded-media lg:ml-[8rem] lg:w-[30rem]">' . $picture . '</div>',
                '    <p class="absolute left-0 top-1/2 -translate-y-1/2 nc-text-year ~acc" p="item_' . $i . '_year"></p>',
                '  </div>',
                '  <div class="pl-[22%] pt-6 lg:p-[0px]"><h3 class="~h3" p="item_' . $i . '_title" if="item_' . $i . '_title"></h3><p class="~body mt-3 opacity-85" p="item_' . $i . '_text" if="item_' . $i . '_text"></p></div>',
                '</li>',
            ]);
        });
        $progress = $live ? '<div class="~wrap mt-14 hidden lg:block"><div class="h-0.5 overflow-hidden ~track" aria-hidden="true"><span class="block h-full origin-left scale-x-[var(--nc-live-progress,0)] ~bar"></span></div></div>' : '';

        return implode("\n", [
            '<section p:id="anchor" class="relative ~surface"' . $host . '>',
            '  <div class="flex flex-col justify-center overflow-hidden py-[var(--nc-rhythm-section)] lg:min-h-svh lg:py-[5rem]"' . $stage . '>',
            '    <div class="~wrap">' . $this->head(class: 'mb-12 lg:mb-20') . '</div>',
            '    <ol class="flex snap-x snap-mandatory gap-8 overflow-x-auto px-5 pb-4 sm:px-8 lg:gap-24 lg:px-[max(3rem,calc((100vw-62rem)/2))]"' . $track . '>' . $years . '</ol>',
            '    ' . $progress,
            '  </div>',
            '</section>',
        ]);
    }

    /** Down one line, the years left and right of it in turn. @param array<string, bool> $has */
    private function historyLine(int $n, array $has): string
    {
        $years = self::each($n, function (int $i) use ($has): string {
            $even = $i % 2 === 0;
            $picture = ($has["image_{$i}"] ?? false) ? '<div class="~media mt-6 aspect-[3/2]">' . self::image("item_{$i}_image") . '</div>' : '';
            $side = $even ? 'lg:col-start-2 lg:pl-16' : 'lg:pr-16 lg:text-right';

            return implode("\n", [
                '<li class="relative grid pb-14 pl-9 last:pb-0 lg:grid-cols-2 lg:pb-20 lg:pl-0">',
                '  <span class="absolute left-1.5 top-[0.9rem] size-3 -translate-x-1/2 rounded-full lg:left-1/2 lg:top-[1.75rem] ~bar" aria-hidden="true"></span>',
                '  <div class="' . $side . '"' . $this->r() . '><p class="nc-text-year ~acc" p="item_' . $i . '_year"></p><h3 class="~h3 mt-4" p="item_' . $i . '_title" if="item_' . $i . '_title"></h3><p class="~body ~mut mt-3" p="item_' . $i . '_text" if="item_' . $i . '_text"></p>' . $picture . '</div>',
                '</li>',
            ]);
        });

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap">',
            '    ' . $this->head(),
            '    <div class="relative"><span class="absolute inset-y-0 left-1.5 w-px lg:left-1/2 ~track" aria-hidden="true"></span><ol class="relative">' . $years . '</ol></div>',
            '  </div>',
            '</section>',
        ]);
    }

    /** One row a year, the years in a column of their own. @param array<string, bool> $has */
    private function historyRows(int $n, array $has): string
    {
        $years = self::each($n, function (int $i) use ($has): string {
            $picture = ($has["image_{$i}"] ?? false) ? '<div class="~media aspect-[4/3] lg:col-span-3">' . self::image("item_{$i}_image") . '</div>' : '';
            $width = $picture !== '' ? 'lg:col-span-5' : 'lg:col-span-8';

            return "<li class=\"grid gap-4 border-t ~line py-8 lg:grid-cols-12 lg:gap-10 lg:py-12\"{$this->r()}><p class=\"nc-text-year ~acc lg:col-span-4\" p=\"item_{$i}_year\"></p><div class=\"{$width}\"><h3 class=\"~h3\" p=\"item_{$i}_title\" if=\"item_{$i}_title\"></h3><p class=\"~body ~mut mt-3 max-w-2xl\" p=\"item_{$i}_text\" if=\"item_{$i}_text\"></p></div>{$picture}</li>";
        });

        return '<section p:id="anchor" class="~surface ~y"><div class="~wrap">' . $this->head() . '<ol class="border-b ~line">' . $years . '</ol></div></section>';
    }
}
