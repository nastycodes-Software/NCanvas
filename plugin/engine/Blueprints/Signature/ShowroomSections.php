<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Signature;

/**
 * Layouts of the four looks that show things off: `schau` (words on strips
 * over the picture, cards that lap over it), `kapitel` (numbered chapters in
 * the dark, pictures that pile up), `glanz` (light lettering, a step cut into
 * the opening, dark tabs) and `etikett` (rounds, ornament, two strong colours).
 */
trait ShowroomSections
{
    // ── Headers ───────────────────────────────────────────

    /** A white card that floats above the page. */
    private function headerCard(): string
    {
        $skip = self::SKIP;
        $nav = self::NAV;

        return implode("\n", [
            '<header class="sticky top-0 z-40 -mb-16 lg:-mb-24 lg:px-12 ~fg">',
            '  ' . $skip,
            '  <div class="mx-auto flex h-16 w-full max-w-[var(--nc-sizing-content)] items-center justify-between gap-8 px-5 shadow-sm sm:px-8 lg:h-24 ~bg">',
            '    ' . $this->logo(),
            '    <nav menu="main" menu-depth="1" menu-link="' . $nav . '" class="hidden items-center gap-5 lg:flex xl:gap-8"></nav>',
            '    ' . $this->tools(),
            '  </div>',
            '  ' . $this->panel(),
            '</header>',
        ]);
    }

    /** Hours, telephone and mail in a line of their own, the menu below. */
    private function headerTopbar(): string
    {
        $skip = self::SKIP;
        $nav = self::NAV;
        $line = $this->factLine('justify-end py-1');
        $line = $line === '' ? '' : '<div class="hidden border-b ~line lg:block"><div class="~wrap">' . $line . '</div></div>';

        return implode("\n", [
            '<header class="sticky top-0 z-40 ~surface lg:static">',
            '  ' . $skip,
            '  ' . $line,
            '  <div class="~wrap flex h-16 items-center justify-between gap-8 lg:h-24">',
            '    ' . $this->logo(),
            '    <nav menu="main" menu-depth="1" menu-link="' . $nav . '" class="hidden items-center gap-5 lg:flex xl:gap-9"></nav>',
            '    ' . $this->tools(),
            '  </div>',
            '  ' . $this->panel(),
            '</header>',
        ]);
    }

    /** The name hangs in a round below the bar, over an ornament. */
    private function headerLabel(): string
    {
        $skip = self::SKIP;
        $nav = self::NAV;

        return implode("\n", [
            '<header class="sticky top-0 z-40 ~second">',
            '  ' . $skip,
            '  <div class="h-3 ~teeth" aria-hidden="true"></div>',
            '  <div class="~wrap relative flex h-16 items-center justify-between gap-6 lg:h-20">',
            '    <nav menu="main" menu-depth="1" menu-link="' . $nav . '" class="hidden items-center gap-5 lg:flex xl:gap-7"></nav>',
            '    <div class="relative lg:absolute lg:left-1/2 lg:top-0 lg:-translate-x-1/2"><div class="flex items-center justify-center lg:h-32 lg:min-w-72 lg:rounded-b-[50%] lg:px-14 lg:pb-5 ~second">' . $this->logo('text-center') . '</div></div>',
            '    ' . $this->tools(),
            '  </div>',
            '  ' . $this->panel(),
            '</header>',
        ]);
    }

    // ── Openings ──────────────────────────────────────────

    /** The headline is written on strips laid over the picture. */
    private function heroLabels(): string
    {
        $image = self::image(first: true);

        return implode("\n", [
            '<section p:id="anchor" class="relative isolate flex min-h-[92svh] flex-col justify-end overflow-hidden bg-surface ~fg">',
            '  ' . $image,
            '  <div class="~wrap relative pb-12 pt-40 lg:pb-20">',
            '    <h1 class="~display flex flex-col items-start">',
            '      <span class="max-w-full px-[0.3em] py-[0.12em] ~bg" p="heading"></span>',
            '      <span class="relative -mt-px max-w-full px-[0.3em] py-[0.12em] ~bg after:absolute after:-right-[0.24em] after:bottom-0 after:size-[0.24em] after:bg-primary after:content-[_]" p="accent" if="accent"></span>',
            '    </h1>',
            '    <div class="mt-3 max-w-[40rem] p-5 ~bg lg:p-6"><p class="~lead" p="lead"></p>' . $this->buttons('mt-6') . '</div>',
            '  </div>',
            '</section>',
        ]);
    }

    /** A number, a line, and one large quiet sentence. */
    private function heroChapter(): string
    {
        $image = self::image(first: true);

        return implode("\n", [
            '<section p:id="anchor" class="~surface">',
            '  <div class="~wrap pt-32 lg:pt-44">',
            '    <div class="grid gap-10 border-l ~line pl-6 lg:grid-cols-12 lg:gap-10 lg:pl-10">',
            '      <p class="~title ~mut lg:col-span-5" p="label" if="label"></p>',
            '      <div class="lg:col-span-7">',
            '        <h1 class="~display" p="heading"></h1>',
            '        <p class="~lead mt-10 max-w-[36rem] lg:mt-16" p="lead"></p>',
            '        ' . $this->buttons('mt-10'),
            '      </div>',
            '    </div>',
            '    <div class="relative mt-16 aspect-[4/3] overflow-hidden rounded-t-media bg-surface lg:mt-24 lg:aspect-[21/10]"' . $this->r('fade') . '>' . $image . '</div>',
            '  </div>',
            '</section>',
        ]);
    }

    /** The picture is cut by a step in the lower left, with a line of colour under it. */
    private function heroStep(): string
    {
        $image = self::image(first: true);

        return implode("\n", [
            '<section p:id="anchor" class="relative ~surface">',
            '  <div class="relative isolate flex min-h-[calc(100svh-10rem)] flex-col justify-center overflow-hidden ~onsurface">',
            '    ' . $image,
            '    <div class="absolute inset-0 ~veil-side" aria-hidden="true"></div>',
            '    <div class="~wrap relative pb-32 pt-24 lg:pb-44">',
            '      <h1 class="~display max-w-[16ch]" p="heading"></h1>',
            '      <p class="~lead mt-7 max-w-[34rem]" p="lead"></p>',
            '      <div class="mt-10 flex flex-wrap gap-4"><a class="~btn" p="primary_label" p:href="primary_href" if="primary_label"></a><a class="~onbtn2" p="secondary_label" p:href="secondary_href" if="secondary_label"></a></div>',
            '    </div>',
            '  </div>',
            '  <div class="absolute bottom-0 left-0 h-14 w-[24%] bg-background lg:h-24" aria-hidden="true"></div>',
            '  <div class="absolute -bottom-2 right-0 h-2 w-[72%] bg-primary" aria-hidden="true"></div>',
            '</section>',
        ]);
    }

    /** A great round of picture rolls into a field of the second colour. */
    private function heroRound(): string
    {
        $image = self::image(first: true);

        return implode("\n", [
            '<section p:id="anchor" class="relative isolate overflow-hidden ~second">',
            '  <div class="~wrap grid lg:min-h-[46rem] lg:grid-cols-12 lg:items-center">',
            '    <div class="relative z-10 pb-14 pt-20 lg:col-span-6 lg:pb-32 lg:pt-32">',
            '      <p class="nc-text-label mb-5" p="kicker" if="kicker"></p>',
            '      <h1 class="~display" p="heading"></h1>',
            '      <p class="~lead mt-7 max-w-[32rem]" p="lead"></p>',
            '      ' . $this->buttons('mt-9'),
            '    </div>',
            '  </div>',
            '  <div class="relative mx-auto -mb-16 aspect-square w-[110%] -translate-x-[4%] overflow-hidden rounded-full bg-primary sm:w-[80%] sm:translate-x-0 lg:absolute lg:-right-[8%] lg:top-1/2 lg:mb-0 lg:w-[58%] lg:-translate-y-1/2">' . $image . '</div>',
            '  <div class="absolute inset-x-0 bottom-0 z-10 h-6 ~zigzag" aria-hidden="true"></div>',
            '</section>',
        ]);
    }

    // ── Services ──────────────────────────────────────────

    /** Two by two: half picture, half card, a square of colour in the corner. */
    private function servicesDuo(int $n): string
    {
        $pictured = min(4, $n - $n % 2);
        $cards = self::each($pictured, function (int $i): string {
            $image = self::image("item_{$i}_image");

            return implode("\n", [
                '<article class="relative grid sm:grid-cols-2 ~fill"' . ($this->r('fade-up', ($i - 1) % 2 * 90)) . '>',
                '  <div class="relative m-3 aspect-square overflow-hidden sm:mr-0">' . $image . '</div>',
                '  <div class="flex flex-col p-6 pb-14 lg:p-8 lg:pb-16"><h3 class="~h3" p="item_' . $i . '_title"></h3><p class="~body ~mut mt-3" p="item_' . $i . '_text"></p></div>',
                '  <span class="absolute bottom-0 right-0 size-7 bg-primary" aria-hidden="true"></span>',
                '</article>',
            ]);
        });
        $rest = $n > $pictured ? '<ul class="mt-6 grid gap-x-10 border-t ~line sm:grid-cols-2 lg:mt-10 lg:grid-cols-' . min(3, max(2, $n - $pictured)) . '">'
            . self::each($n - $pictured, static fn (int $k): string => '<li class="py-7"><h3 class="~h3" p="item_' . ($k + $pictured) . '_title"></h3><p class="~body ~mut mt-2" p="item_' . ($k + $pictured) . '_text"></p></li>') . '</ul>' : '';

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap">',
            '    ' . $this->headCenter(),
            '    <div class="grid gap-5 lg:grid-cols-2 lg:gap-6">' . $cards . '</div>',
            '    ' . $rest,
            '    <div class="mt-10 flex justify-center">' . $this->more('') . '</div>',
            '  </div>',
            '</section>',
        ]);
    }

    /** Pictures the size of the window that pile up on each other as you scroll. */
    private function servicesPile(int $n): string
    {
        $cards = self::each(min(4, $n), static function (int $i): string {
            $image = self::image("item_{$i}_image");

            return implode("\n", [
                '<article class="relative isolate flex min-h-[26rem] flex-col justify-end overflow-hidden rounded-media lg:sticky lg:top-20 lg:min-h-[78svh] ~onsurface">',
                '  ' . $image,
                '  <div class="absolute inset-0 ~veil" aria-hidden="true"></div>',
                '  <div class="relative p-7 lg:p-14"><h3 class="nc-text-h1 hyphens-auto break-words" p="item_' . $i . '_title"></h3><p class="~lead mt-4 max-w-[34rem]" p="item_' . $i . '_text"></p></div>',
                '</article>',
            ]);
        });
        $rest = $n > 4 ? '<ul class="mt-12 grid gap-5 sm:grid-cols-2 lg:mt-16">'
            . self::each($n - 4, static fn (int $k): string => '<li class="border ~line p-7 lg:p-9"><h3 class="~h3" p="item_' . ($k + 4) . '_title"></h3><p class="~body ~mut mt-3" p="item_' . ($k + 4) . '_text"></p></li>') . '</ul>' : '';

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap">',
            '    ' . $this->head(),
            '    <div class="flex flex-col gap-5 lg:gap-8">' . $cards . '</div>',
            '    ' . $rest,
            '    ' . $this->more(),
            '  </div>',
            '</section>',
        ]);
    }

    /** Title and line above, the picture below with a dark tab hanging from it. */
    private function servicesTabs(int $n): string
    {
        $pictured = min(4, $n - $n % 2);
        $cards = self::each($pictured, function (int $i): string {
            $image = self::image("item_{$i}_image");

            return implode("\n", [
                '<article class="flex flex-col justify-end pb-8"' . ($this->r('fade-up', ($i - 1) % 2 * 90)) . '>',
                '  <h3 class="~h3" p="item_' . $i . '_title"></h3>',
                '  <p class="~body ~mut mt-2" p="item_' . $i . '_text"></p>',
                '  <div class="relative mt-6"><div class="relative aspect-[16/10] overflow-hidden rounded-media bg-surface">' . $image . '</div>',
                '    <a class="absolute -bottom-7 left-6 inline-flex min-h-14 items-center gap-3 px-6 nc-text-button shadow-xl transition-opacity duration-200 hover:opacity-90 ~board ~focus" p:href="more_href" if="more_label"><svg class="size-5" viewbox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v8M8 12h8"/></svg><span p="more_label"></span></a>',
                '  </div>',
                '</article>',
            ]);
        });
        $rest = $n > $pictured ? '<ul class="mt-16 grid gap-x-12 border-t ~line sm:grid-cols-2">'
            . self::each($n - $pictured, static fn (int $k): string => '<li class="border-b ~line py-7"><h3 class="~h3" p="item_' . ($k + $pictured) . '_title"></h3><p class="~body ~mut mt-2" p="item_' . ($k + $pictured) . '_text"></p></li>') . '</ul>' : '';

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap">',
            '    ' . $this->head(),
            '    <div class="grid gap-x-10 gap-y-12 lg:grid-cols-2 lg:gap-y-16">' . $cards . '</div>',
            '    ' . $rest,
            '  </div>',
            '</section>',
        ]);
    }

    /** Round seals in a row, centred. */
    private function servicesSeals(int $n): string
    {
        $icons = $this->site['icons'] ?? [];
        $columns = match (true) { $n % 4 === 0 => 'sm:grid-cols-2 lg:grid-cols-4', $n % 3 === 0 => 'sm:grid-cols-2 lg:grid-cols-3', default => 'sm:grid-cols-2' };
        $items = self::each($n, fn (int $i): string => '<li class="flex flex-col items-center text-center"' . $this->r('fade-up', ($i - 1) % 4 * 70) . '>'
            . '<span class="inline-flex size-20 items-center justify-center rounded-full border-2 border-current outline-1 outline-offset-4 outline-current ~acc">' . self::icon($icons[$i - 1] ?? 'layers', 'size-9') . '</span>'
            . "<h3 class=\"~h3 mt-7\" p=\"item_{$i}_title\"></h3><p class=\"~body ~mut mt-2 max-w-[17rem]\" p=\"item_{$i}_text\"></p></li>");

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap">',
            '    ' . $this->headCenter(),
            '    <ul class="grid gap-x-8 gap-y-14 ' . $columns . '">' . $items . '</ul>',
            '    <div class="mt-14 flex justify-center">' . $this->more('') . '</div>',
            '  </div>',
            '</section>',
        ]);
    }

    // ── About, closing ────────────────────────────────────

    /** A card laps over the corner of a large picture. */
    private function aboutCard(): string
    {
        $image = self::image();
        $prose = self::PROSE;

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap grid lg:grid-cols-12">',
            '    <div class="relative aspect-[4/3] overflow-hidden rounded-media bg-surface lg:col-span-8 lg:col-start-1 lg:row-start-1 lg:aspect-[5/4]"' . $this->r('fade') . '>' . $image . '</div>',
            '    <div class="relative mx-4 -mt-14 p-7 pb-14 shadow-xl sm:mx-10 lg:col-span-6 lg:col-start-7 lg:row-start-1 lg:m-0 lg:self-end lg:-mb-12 lg:p-14 ~cardbg"' . $this->r() . '>',
            '      <h2 class="~h2" p="heading"></h2>',
            '      <div class="mt-7 flex flex-col gap-5">' . $prose . '</div>',
            '      ' . $this->more('mt-8'),
            '      <span class="absolute bottom-0 right-0 size-9 bg-primary" aria-hidden="true"></span>',
            '    </div>',
            '  </div>',
            '</section>',
        ]);
    }

    /** One card in full colour. */
    private function ctaCard(): string
    {
        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap"><div class="mx-auto max-w-[62rem] rounded-card bg-primary p-8 text-primary-foreground sm:p-12 lg:p-16"' . $this->r() . '>',
            '    <h2 class="~display" p="heading"></h2>',
            '    <p class="~lead mt-6 max-w-[36rem]" p="intro" if="intro"></p>',
            '    <div class="mt-10 flex flex-wrap gap-x-8 gap-y-3">',
            '      <a class="inline-flex min-h-12 items-center border-b-2 border-current nc-text-button focus-visible:outline-2 focus-visible:outline-offset-4 outline-primary-foreground" p="primary_label" p:href="primary_href" if="primary_label"></a>',
            '      <a class="inline-flex min-h-12 items-center nc-text-button focus-visible:outline-2 focus-visible:outline-offset-4 outline-primary-foreground" p="secondary_label" p:href="secondary_href" if="secondary_label"></a>',
            '    </div>',
            '  </div></div>',
            '</section>',
        ]);
    }
}
