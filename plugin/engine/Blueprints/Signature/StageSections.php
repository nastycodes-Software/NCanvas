<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Signature;

use NCanvas\Engine\Blueprints\Kit\Icons;

/**
 * The layouts that stage a website: openings that fill the screen, light in
 * the colour of the brand, tracks that travel sideways and steps that light up
 * as the reader reaches them.
 *
 * All of it is declared with the hooks of the module's motion and live
 * runtimes, so a visitor without scripts, or with reduced motion, reads the
 * same page standing still.
 */
trait StageSections
{
    private static function icon(string $name, string $class = 'size-5'): string
    {
        $shapes = '';
        foreach (Icons::shapes($name) as [$tag, $attributes]) {
            $shapes .= '<' . $tag;
            foreach ($attributes as $attribute => $value) {
                $shapes .= ' ' . $attribute . '="' . htmlspecialchars((string) $value, ENT_QUOTES) . '"';
            }
            $shapes .= '/>';
        }

        return '<svg class="' . $class . ' shrink-0" viewbox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $shapes . '</svg>';
    }

    /** The brand's light rising behind a region: drawn as a gradient, and alive where the browser can. */
    private function glow(string $at = 'bottom', string $orbs = '0.15 0.95 0.55 0 1; 0.85 0.9 0.6 0 0.9; 0.5 1.05 0.4 1 0.6', string $z = ''): string
    {
        $still = $at === 'right' ? '~glow-right' : '~glow';
        $alive = $this->site['motion'] ? '<div class="absolute inset-0" data-nc-live="ember" data-nc-live-color="glow" data-nc-live-color-deep="glow" data-nc-live-strength="0.6" data-nc-live-orbs="' . $orbs . '"></div>' : '';

        return '<div class="pointer-events-none absolute inset-0 ' . $z . ' ' . $still . '" aria-hidden="true">' . $alive . '</div>';
    }

    /** Hours, address and phone on one line, as far as the owner gave them. */
    private function factLine(string $class, string $attributes = ''): string
    {
        $out = '';
        foreach (['hours', 'address', 'phone'] as $fact) {
            if (!in_array($fact, $this->site['facts'], true)) {
                continue;
            }
            $out .= match ($fact) {
                'hours' => '<span class="flex items-center gap-3">' . self::icon('clock', 'size-4 ~acc') . '<span bind="data.business.hours"></span></span>',
                'address' => '<span class="flex items-center gap-3">' . self::icon('pin', 'size-4 ~acc') . '<span class="flex flex-wrap gap-x-2"><span bind="data.business.street"></span><span bind="data.business.city"></span></span></span>',
                default => '<a class="flex min-h-11 items-center gap-3 transition-opacity duration-200 hover:opacity-75 ~focus" bind:href="data.business.phone_href">' . self::icon('phone', 'size-4 ~acc') . '<span bind="data.business.phone"></span></a>',
            };
        }

        return $out === '' ? '' : '<div class="flex flex-col gap-x-12 gap-y-3 nc-text-small sm:flex-row sm:flex-wrap sm:items-center ' . $class . '"' . $attributes . '>' . $out . '</div>';
    }

    // ── Header ───────────────────────────────────────────────

    private function headerStage(): string
    {
        $skip = self::SKIP;
        $phone = in_array('phone', $this->site['facts'], true)
            ? '<a class="hidden min-h-11 items-center gap-2.5 px-2 nc-text-small transition-opacity duration-200 hover:opacity-70 md:inline-flex ~focus" bind:href="data.business.phone_href">' . self::icon('phone', 'size-4 ~acc') . '<span bind="data.business.phone"></span></a>' : '';
        $languages = $this->site['languages']
            ? '<nav class="hidden items-center sm:flex" data-nc-locale-detect="true" ui:aria-label="language"><a class="inline-flex min-h-11 min-w-9 items-center justify-center nc-text-small ~mut hover:text-current aria-[current=true]:~acc ~focus" each-locale=""></a></nav>' : '';
        $facts = $this->facts('flex flex-col gap-7');
        $stagger = $this->site['motion'] ? ' data-nc-live="stagger" data-nc-live-items="li" data-nc-live-step="60"' : '';

        return implode("\n", [
            '<header class="group sticky top-0 z-40 -mb-20 ~fg lg:-mb-24" data-nc-scroll-state="true">',
            '  ' . $skip,
            '  <div class="pointer-events-none absolute inset-0 border-b ~line opacity-0 transition-opacity duration-500 ~glass group-data-[nc-scrolled]:opacity-100" aria-hidden="true"></div>',
            '  <div class="~wrap relative flex h-20 items-center justify-between gap-6 lg:h-24">',
            '    ' . $this->logo(),
            '    <div class="flex shrink-0 items-center gap-2 lg:gap-4">',
            '      ' . $languages . $phone,
            '      <a class="hidden min-h-11 items-center justify-center rounded-button px-5 nc-text-button transition-colors duration-200 sm:inline-flex ~btnc ~focus" p="cta_label" p:href="cta_href" if="cta_label"></a>',
            '      <button type="button" class="group inline-flex min-h-11 items-center gap-3 rounded-button border ~strong px-4 nc-text-button transition-colors duration-200 hover:border-current ~focus" data-collapse-toggle="site-menu" aria-controls="site-menu" aria-expanded="false" ui:aria-label="open_menu">',
            '        <span ui="menu" class="hidden sm:inline"></span>',
            '        <svg class="size-5 group-aria-[expanded=true]:hidden" viewbox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M2 7h16M2 13h16"/></svg>',
            '        <svg class="hidden size-5 group-aria-[expanded=true]:block" viewbox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M4 4l12 12M16 4 4 16"/></svg>',
            '      </button>',
            '    </div>',
            '  </div>',
            '  <div id="site-menu" class="absolute inset-x-0 top-full hidden h-[calc(100dvh-5rem)] overflow-y-auto overscroll-contain ~surface lg:h-[calc(100dvh-6rem)]" data-lenis-prevent="true">',
            '    <div class="relative isolate min-h-full">',
            '      <div class="pointer-events-none absolute inset-0 -z-10 ~glow" aria-hidden="true"></div>',
            '      <div class="~wrap grid min-h-full content-between gap-14 py-10 lg:grid-cols-12 lg:content-center lg:py-16">',
            '        <div class="lg:col-span-7"' . $stagger . '><nav menu="footer" menu-depth="1" menu-link="block py-2 nc-text-h2 transition-opacity duration-200 hover:opacity-60 lg:py-3" class="flex flex-col"></nav></div>',
            '        <div class="flex flex-col gap-9 lg:col-span-4 lg:col-start-9 lg:border-l lg:~line lg:pl-12">',
            '          ' . $facts,
            '          <a class="self-start ~btn" p="cta_label" p:href="cta_href" if="cta_label"></a>',
            '        </div>',
            '      </div>',
            '    </div>',
            '  </div>',
            '</header>',
        ]);
    }

    // ── Opening ──────────────────────────────────────────────

    /** The picture fills the screen, the brand's light rises from below, the facts stand at its foot. */
    private function heroNight(): string
    {
        $image = self::image(first: true);
        $facts = $this->factLine('mt-12 border-t ~online pt-6 lg:mt-16');

        return implode("\n", [
            '<section p:id="anchor" class="relative isolate flex min-h-[100svh] flex-col justify-end overflow-hidden ~surface">',
            '  ' . $image,
            '  <div class="absolute inset-0 ~veil" aria-hidden="true"></div>',
            '  ' . $this->glow(),
            '  <div class="~wrap relative pb-8 pt-40 lg:pb-10">',
            '    <p class="~mark mb-6" p="kicker" if="kicker"></p>',
            '    <div class="grid gap-9 lg:grid-cols-12 lg:items-end lg:gap-12">',
            '      <h1 class="~display lg:col-span-8" p="heading"></h1>',
            '      <div class="lg:col-span-4 lg:pb-3">',
            '        <p class="~lead" p="lead"></p>',
            '        ' . $this->buttons('mt-8'),
            '      </div>',
            '    </div>',
            '    ' . $facts,
            '  </div>',
            '</section>',
        ]);
    }

    /** Type on the left, the picture coming out of the dark on the right, light between them. */
    private function heroGlow(): string
    {
        $image = self::image(first: true);
        $facts = $this->factLine('border-t ~line py-6');

        return implode("\n", [
            '<section p:id="anchor" class="relative isolate flex min-h-[100svh] flex-col overflow-hidden ~surface">',
            '  <div class="absolute inset-x-0 top-0 h-[62svh] lg:inset-y-0 lg:left-[38%] lg:right-0 lg:h-[auto]">',
            '    ' . $image,
            '    <div class="absolute inset-0 ~veil-side" aria-hidden="true"></div>',
            '  </div>',
            '  ' . ($this->glow('right', '0.8 0.7 0.6 0 1; 0.98 0.25 0.45 0 0.7; 0.45 1 0.4 1 0.4')),
            '  <div class="~wrap relative flex flex-1 flex-col justify-end pb-14 pt-[46svh] lg:justify-center lg:pb-16 lg:pt-[8rem]">',
            '    <p class="~mark mb-7" p="kicker" if="kicker"></p>',
            '    <h1 class="~display lg:max-w-[72%]" p="heading"></h1>',
            '    <p class="~lead ~mut mt-8 max-w-[34rem]" p="lead"></p>',
            '    ' . $this->buttons('mt-10'),
            '  </div>',
            '  <div class="~wrap relative">' . $facts . '</div>',
            '</section>',
        ]);
    }

    /** A living field of characters instead of a picture: for work that is thinking, not things. */
    private function heroField(): string
    {
        $field = $this->site['motion'] ? '<div class="pointer-events-none absolute inset-0" aria-hidden="true" data-nc-live="glyphs" data-nc-live-source="#inhalt" data-nc-live-ramp=" .:-=+*#%" data-nc-live-size="13" data-nc-live-accent="--color-glow" data-nc-live-fade="110 0 60 0"></div>' : '';
        $quiet = $this->site['motion'] ? ' data-nc-live-glyphs-quiet="true"' : '';
        $facts = $this->factLine('border-t ~line py-6', $quiet);

        return implode("\n", [
            '<section p:id="anchor" class="relative isolate flex min-h-[100svh] flex-col overflow-hidden ~surface" data-nc-live-glyphs-scope="true">',
            '  ' . ($this->glow('bottom', '0.1 0.05 0.6 0 1; 0.75 0.95 0.5 0 0.7')),
            '  ' . $field,
            '  <div class="~wrap relative flex flex-1 flex-col justify-center pb-16 pt-36">',
            '    <p class="~mark mb-8"' . $quiet . ' p="kicker" if="kicker"></p>',
            '    <h1 class="~display"' . $quiet . ' p="heading"></h1>',
            '    <p class="~lead ~mut mt-8 max-w-[36rem]"' . $quiet . ' p="lead"></p>',
            '    <div class="mt-10 self-start"' . $quiet . '>' . $this->buttons() . '</div>',
            '  </div>',
            '  <div class="~wrap relative">' . $facts . '</div>',
            '</section>',
        ]);
    }

    private function pageheroGlow(): string
    {
        return implode("\n", [
            '<section p:id="anchor" class="relative isolate overflow-hidden ~surface">',
            '  ' . ($this->glow('right', '0.92 0.15 0.6 0 1; 0.7 1 0.4 1 0.5')),
            '  <div class="~wrap relative grid gap-8 pb-16 pt-36 lg:grid-cols-12 lg:pb-24 lg:pt-52">',
            '    <h1 class="~display lg:col-span-8" p="heading"></h1>',
            '    <p class="~lead ~mut lg:col-span-4 lg:self-end" p="lead" if="lead"></p>',
            '  </div>',
            '</section>',
        ]);
    }

    // ── Services ─────────────────────────────────────────────

    /** Picture cards on a track that travels sideways while the page scrolls. */
    private function servicesRail(int $n): string
    {
        $host = $this->site['motion'] ? ' data-nc-live="hscroll" data-nc-live-media="(min-width: 1024px) and (min-height: 700px)"' : '';
        $stage = $this->site['motion'] ? ' data-nc-live-hscroll-stage="true"' : '';
        $track = $this->site['motion'] ? ' data-nc-live-hscroll-track="true"' : '';
        $cards = self::each($n, static fn (int $i): string => '<li class="group relative isolate flex h-[27rem] w-[78vw] max-w-[24rem] shrink-0 snap-center flex-col justify-end overflow-hidden rounded-card p-6 ~onsurface lg:h-[min(30rem,56svh)] lg:w-[23rem] lg:p-8">'
            . self::image("item_{$i}_image", 'absolute inset-0 size-full object-cover transition-transform duration-1000 ease-out-expo group-hover:scale-105')
            . '<div class="absolute inset-0 ~veil" aria-hidden="true"></div>'
            . "<h3 class=\"~h3 relative\" p=\"item_{$i}_title\"></h3><p class=\"~body relative mt-3 opacity-85\" p=\"item_{$i}_text\"></p></li>");
        $progress = $this->site['motion'] ? '<div class="~wrap mt-9 hidden lg:block"><div class="h-0.5 overflow-hidden ~track" aria-hidden="true"><span class="block h-full origin-left scale-x-[var(--nc-live-progress,0)] ~bar"></span></div></div>' : '';

        return implode("\n", [
            '<section p:id="anchor" class="relative ~surface"' . $host . '>',
            '  <div class="flex flex-col justify-center overflow-hidden py-[var(--nc-rhythm-section)] lg:min-h-svh lg:py-[4rem]"' . $stage . '>',
            '    <div class="~wrap">' . $this->head(class: 'mb-10 lg:mb-12') . '</div>',
            '    <ul class="flex snap-x snap-mandatory gap-4 overflow-x-auto px-5 pb-4 sm:px-8 lg:gap-5 lg:px-[max(3rem,calc((100vw-var(--nc-sizing-content))/2+3rem))]"' . $track . '>',
            '      ' . $cards,
            '      <li class="relative isolate flex h-[27rem] w-[78vw] max-w-[24rem] shrink-0 snap-center flex-col justify-end overflow-hidden rounded-card border ~strong p-6 lg:h-[min(30rem,56svh)] lg:w-[23rem] lg:p-8">',
            '        <div class="pointer-events-none absolute inset-0 -z-10 ~glow" aria-hidden="true"></div>',
            '        <p class="~h3" p="more_heading"></p>',
            '        <a class="mt-6 self-start ~btn" p="more_label" p:href="more_href" if="more_label"></a>',
            '      </li>',
            '    </ul>',
            '    ' . $progress,
            '  </div>',
            '</section>',
        ]);
    }

    /** A hairline grid with a drawn sign for every service and light following the pointer. */
    private function servicesIcons(int $n): string
    {
        $light = $this->site['motion'] ? ' data-nc-live="spotlight"' : '';
        $spot = $this->site['motion'] ? ' data-nc-live-spot="soft"' : '';
        $three = $n !== 4 && $n !== 2;
        $columns = $three ? 'sm:grid-cols-2 lg:grid-cols-3' : 'sm:grid-cols-2';
        $icons = $this->site['icons'] ?? [];
        $cells = self::each($n, static fn (int $i): string => '<li class="relative isolate flex flex-col gap-8 lg:min-h-60 lg:gap-12 overflow-hidden border-b border-r ~line p-6 lg:min-h-72 lg:p-9"' . $spot . '>'
            . '<span class="inline-flex size-12 items-center justify-center rounded-button border ~strong ~acc">' . self::icon($icons[$i - 1] ?? 'layers', 'size-6') . '</span>'
            . "<div><h3 class=\"~h3\" p=\"item_{$i}_title\"></h3><p class=\"~body ~mut mt-3\" p=\"item_{$i}_text\"></p></div></li>");
        $left = $three ? (3 - $n % 3) % 3 : 0;
        $last = $left > 0 ? '<li class="flex min-h-60 flex-col justify-end border-b border-r ~line p-6 lg:p-9 ' . ($left === 2 ? 'lg:col-span-2' : '') . '"><p class="~h3 max-w-[18ch]" p="more_heading"></p><a class="mt-6 self-start ~btn" p="more_label" p:href="more_href" if="more_label"></a></li>' : '';

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap">',
            '    ' . $this->head(),
            '    <ul class="grid border-l border-t ~line ' . $columns . '"' . $light . '>' . $cells . $last . '</ul>',
            '    ' . $this->more(),
            '  </div>',
            '</section>',
        ]);
    }

    /** One sentence on a picture across the whole width: the page holds its breath. */
    private function statementPicture(): string
    {
        $image = self::image(class: 'absolute inset-0 size-full object-cover');

        return implode("\n", [
            '<section p:id="anchor" class="relative isolate flex min-h-[70svh] items-end overflow-hidden ~onsurface lg:min-h-[92svh]">',
            '  ' . $image,
            '  <div class="absolute inset-0 ~veil" aria-hidden="true"></div>',
            '  <div class="~wrap relative py-14 lg:py-20"><p class="~h2 max-w-[24ch]"' . $this->r() . ' p="text"></p></div>',
            '</section>',
        ]);
    }

    // ── In between ───────────────────────────────────────────

    /** The services as a band of large words that keeps moving. */
    private function bandWords(int $n): string
    {
        $live = $this->site['motion'] ? ' data-nc-live="marquee" data-nc-live-speed="46"' : '';
        $track = $this->site['motion'] ? ' data-nc-live-marquee-track="true"' : '';
        $words = self::each($n, static fn (int $i): string => '<li class="flex items-center gap-10 pr-10 lg:gap-16 lg:pr-16"><span class="whitespace-nowrap nc-text-h2" p="item_' . $i . '_title"></span><span class="h-[0.12em] w-16 bg-current nc-text-h2 lg:w-24" aria-hidden="true"></span></li>');

        return '<section p:id="anchor" class="overflow-hidden py-6 lg:py-8 ~surface"' . $live . '><ul class="flex w-max"' . $track . '>' . $words . '</ul></section>';
    }

    /** Two ways to get in touch, side by side: the number to ring and the enquiry to write. */
    private function callHalves(): string
    {
        return implode("\n", [
            '<section p:id="anchor" class="grid ~surface lg:grid-cols-2">',
            '  <div class="flex min-h-[20rem] flex-col justify-between gap-14 px-5 py-16 sm:px-8 lg:min-h-[36rem] lg:px-16 lg:py-20">',
            '    <div><h2 class="~h2" p="heading"></h2><p class="~lead ~mut mt-5 max-w-md" p="intro"></p></div>',
            '    <a class="self-start nc-text-h2 transition-opacity duration-200 hover:opacity-70 ~acc ~focus" bind="data.business.phone" bind:href="data.business.phone_href"></a>',
            '  </div>',
            '  <div class="flex min-h-[20rem] flex-col justify-between gap-14 bg-slab px-5 py-16 text-slab-foreground sm:px-8 lg:min-h-[36rem] lg:px-16 lg:py-20">',
            '    <div><h2 class="~h2" p="heading_2"></h2><p class="~lead mt-5 max-w-md text-slab-muted" p="intro_2"></p></div>',
            '    <a class="inline-flex min-h-14 items-center gap-3 self-start rounded-button bg-slab-foreground px-7 nc-text-button text-slab transition-opacity duration-200 hover:opacity-85 focus-visible:outline-2 focus-visible:outline-offset-4 outline-slab-foreground" p:href="primary_href" if="primary_label"><span p="primary_label"></span></a>',
            '  </div>',
            '</section>',
        ]);
    }

    /** The steps one after another on the right, the way there lighting up on the left. */
    private function processStory(int $n): string
    {
        $story = $this->site['motion'] ? ' data-nc-motion-story="true"' : '';
        $dots = self::each($n, static fn (int $i): string => '<li class="relative flex items-center gap-6 pb-14 last:pb-0">'
            . ($i < $n ? '<span class="absolute left-[0.5625rem] top-5 h-full w-0.5 ~track" aria-hidden="true"><span class="block h-full w-full origin-top scale-y-0 ~bar transition-transform duration-700 group-data-[nc-motion-reached~=s' . ($i + 1) . ']:scale-y-100"></span></span>' : '')
            . '<span class="relative size-5 rounded-full border-2 ~strong ~bg transition-colors duration-500 group-data-[nc-motion-reached~=s' . $i . ']:~dot" aria-hidden="true"></span>'
            . '<span class="nc-text-label opacity-60 transition-opacity duration-500 group-data-[nc-motion-active=s' . $i . ']:opacity-100" p="item_' . $i . '_title"></span></li>');
        $steps = self::each($n, fn (int $i): string => '<li class="flex flex-col justify-center border-t ~line py-10 transition-opacity duration-500 first:border-t-0 lg:min-h-[38svh] lg:py-10 lg:data-[nc-motion-state=upcoming]:opacity-30 lg:data-[nc-motion-state=past]:opacity-50"' . ($this->site['motion'] ? ' data-nc-motion-step="s' . $i . '"' : '') . '>'
            . "<h3 class=\"~h2\" p=\"item_{$i}_title\"></h3><p class=\"~lead ~mut mt-5 max-w-xl\" p=\"item_{$i}_text\"></p></li>");

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap">',
            '    ' . $this->head(class: 'mb-10 lg:mb-14'),
            '    <div class="group grid gap-10 lg:grid-cols-12"' . $story . '>',
            '      <div class="hidden lg:col-span-4 lg:block" aria-hidden="true"><ol class="sticky top-[32svh]">' . $dots . '</ol></div>',
            '      <ol class="lg:col-span-8">' . $steps . '</ol>',
            '    </div>',
            '  </div>',
            '</section>',
        ]);
    }

    // ── Close ────────────────────────────────────────────────

    private function ctaGlow(): string
    {
        $facts = $this->facts('flex flex-col gap-6 rounded-card border ~line p-7 ~glass lg:p-9');
        $side = $facts === '' ? '' : '<div class="lg:col-span-4 lg:col-start-9 lg:self-end">' . $facts . '</div>';

        return implode("\n", [
            '<section p:id="anchor" class="relative isolate overflow-hidden ~surface">',
            '  ' . $this->glow(),
            '  <div class="~wrap relative grid gap-14 py-24 lg:min-h-[86svh] lg:grid-cols-12 lg:content-center lg:py-32">',
            '    <div class="lg:col-span-7 lg:self-end">',
            '      <h2 class="~display" p="heading"></h2>',
            '      <p class="~lead mt-8 max-w-xl" p="intro" if="intro"></p>',
            '      ' . $this->buttons('mt-10'),
            '    </div>',
            '    ' . $side,
            '  </div>',
            '</section>',
        ]);
    }

    // ── Footer ───────────────────────────────────────────────

    /** The name as large as the page is wide, sinking below its edge. */
    private function footerGhost(): string
    {
        $link = self::FOOTLINK;
        $pause = $this->site['motion'] ? '<button type="button" class="hidden min-h-9 items-center nc-text-small opacity-80 hover:opacity-100 ~focus" data-nc-live-pause="true" hidden=""><span data-nc-live-pause-label="pause" ui="motion_pause"></span><span data-nc-live-pause-label="play" ui="motion_play" hidden=""></span></button>' : '';

        return implode("\n", [
            '<footer class="relative overflow-hidden border-t ~line ~surface">',
            '  <div class="~wrap grid gap-12 pt-16 lg:grid-cols-12 lg:pt-24">',
            '    <div class="lg:col-span-5">' . $this->logo() . '<p class="~lead ~mut mt-5 max-w-sm" p="tagline" if="tagline"></p></div>',
            '    <nav menu="footer" menu-depth="1" menu-link="' . $link . '" class="flex flex-col gap-1 lg:col-span-3"></nav>',
            '    <div class="lg:col-span-4">' . $this->facts('grid gap-6 sm:grid-cols-2', 'nc-text-small') . '</div>',
            '  </div>',
            '  <div class="~wrap mt-14 flex flex-col gap-3 border-t ~line py-6 sm:flex-row sm:items-center sm:justify-between">',
            '    <p class="~small ~mut" p="copyright"></p>',
            '    <div class="flex flex-wrap gap-x-7"><nav menu="legal" menu-depth="1" menu-link="' . $link . '" class="flex flex-wrap gap-x-7"></nav>' . $pause . '</div>',
            '  </div>',
            '  <p class="~wrap -mb-[0.24em] mt-4 select-none whitespace-nowrap nc-text-wordmark opacity-[0.09]" aria-hidden="true" p="brand"></p>',
            '</footer>',
        ]);
    }
}
