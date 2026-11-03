<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Signature;

/**
 * The layouts that give the two characterful looks their voice: `marker`
 * (graphite, offset pictures, headings on bars of colour, labels running up
 * the edge) and `hof` (warm paper, a welcome beside the picture, chapters told
 * one after another).
 */
trait CharacterSections
{
    /** The picture stands off the left edge and runs out on the right; the headline grips its lower corner. */
    private function heroFrame(): string
    {
        $image = self::image(first: true);

        return implode("\n", [
            '<section p:id="anchor" class="relative overflow-hidden ~surface">',
            '  <div class="relative h-[62svh] min-h-[24rem] overflow-hidden bg-surface lg:ml-[9vw] lg:h-[74svh]">' . $image . '<div class="absolute inset-0 ~veil-edge" aria-hidden="true"></div></div>',
            '  <div class="~wrap relative -mt-24 pb-14 lg:-mt-40 lg:pb-20">',
            '    <p class="~label mb-6" p="kicker" if="kicker"></p>',
            '    <h1 class="~display" p="heading"></h1>',
            '    <div class="mt-10 grid gap-8 lg:grid-cols-12 lg:items-end">',
            '      <p class="~lead ~mut max-w-[36rem] lg:col-span-6" p="lead"></p>',
            '      <div class="lg:col-span-6 lg:justify-self-end">' . $this->buttons() . '</div>',
            '    </div>',
            '  </div>',
            '</section>',
        ]);
    }

    /** One half shows the place, the other half says hello. */
    private function heroWelcome(): string
    {
        $image = self::image(first: true);

        return implode("\n", [
            '<section p:id="anchor" class="grid ~surface lg:min-h-[calc(100svh-5rem)] lg:grid-cols-2">',
            '  <div class="relative min-h-[70vw] overflow-hidden bg-surface lg:min-h-[0]">' . $image . '</div>',
            '  <div class="flex flex-col items-center justify-center bg-surface-2 px-6 py-16 text-center sm:px-10 lg:px-16 lg:py-24">',
            '    <p class="~label mb-7" p="kicker" if="kicker"></p>',
            '    <h1 class="~display max-w-[12ch]" p="heading"></h1>',
            '    <p class="~lead ~mut mt-7 max-w-[30rem]" p="lead"></p>',
            '    <span class="mt-9 block h-0.5 w-24 ~bar" aria-hidden="true"></span>',
            '    ' . $this->buttons('mt-9', 'justify-center'),
            '  </div>',
            '</section>',
        ]);
    }

    /** Every service is a sign that throws a hard shadow, what it means stands beside it. */
    private function servicesTags(int $n): string
    {
        $rows = self::each($n, fn (int $i): string => '<li class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] sm:items-center sm:gap-10"' . $this->r('fade-up', ($i - 1) % 4 * 70) . '>'
            . '<h3 class="w-fit max-w-full px-4 py-2.5 nc-text-h3 break-words hyphens-auto ~sign" p="item_' . $i . '_title"></h3><p class="~body ~mut" p="item_' . $i . '_text"></p></li>');

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap grid gap-14 lg:grid-cols-12 lg:gap-10">',
            '    <div class="lg:col-span-4"><div class="lg:sticky lg:top-32">',
            '      <h2 class="~h2" p="heading"></h2>',
            '      <p class="~lead ~mut mt-7 max-w-md" p="intro" if="intro"></p>',
            '      ' . $this->more('mt-10'),
            '    </div></div>',
            '    <ul class="flex flex-col gap-9 lg:col-span-7 lg:col-start-6 lg:gap-12">' . $rows . '</ul>',
            '  </div>',
            '</section>',
        ]);
    }

    /** Chapters: text and upright picture change sides, with plenty of paper around them. */
    private function servicesTales(int $n): string
    {
        $rows = self::each(min(3, $n), function (int $i): string {
            $image = self::image("item_{$i}_image");
            [$text, $picture] = $i % 2 === 1 ? ['lg:col-span-5 lg:col-start-2', 'lg:col-span-4 lg:col-start-8'] : ['lg:col-span-5 lg:col-start-7', 'lg:order-first lg:col-span-4 lg:col-start-2'];

            return implode("\n", [
                '<article class="grid items-center gap-9 lg:grid-cols-12"' . $this->r() . '>',
                '  <div class="' . $text . ' lg:row-start-1"><h3 class="~title" p="item_' . $i . '_title"></h3><p class="~lead ~mut mt-5" p="item_' . $i . '_text"></p></div>',
                '  <div class="~media aspect-[4/3] ' . $picture . ' lg:row-start-1 lg:aspect-[4/5]">' . $image . '</div>',
                '</article>',
            ]);
        });
        $rest = $n > 3 ? '<ul class="mx-auto mt-20 max-w-[60rem] border-t ~line lg:mt-28">'
            . self::each($n - 3, static fn (int $k): string => '<li class="grid gap-2 border-b ~line py-7 sm:grid-cols-2 sm:items-baseline sm:gap-10"><h3 class="~h3" p="item_' . ($k + 3) . '_title"></h3><p class="~body ~mut" p="item_' . ($k + 3) . '_text"></p></li>') . '</ul>' : '';

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap">',
            '    ' . $this->headCenter('mb-16 lg:mb-28'),
            '    <div class="flex flex-col gap-20 lg:gap-32">' . $rows . '</div>',
            '    ' . $rest,
            '    <div class="mt-14 flex justify-center">' . $this->more('') . '</div>',
            '  </div>',
            '</section>',
        ]);
    }

    /** What counts, as signs on a dark board that runs out of the page. */
    private function valuesBoard(int $n): string
    {
        $items = self::each($n, static fn (int $i): string => "<li><h3 class=\"w-fit max-w-full bg-primary px-3 py-1.5 nc-text-h3 break-words text-primary-foreground\" p=\"item_{$i}_title\"></h3><p class=\"~body mt-4 opacity-80\" p=\"item_{$i}_text\"></p></li>");

        return implode("\n", [
            '<section p:id="anchor" class="~surface py-[calc(var(--nc-rhythm-section)*0.6)]">',
            '  <div class="~wrap grid gap-12 lg:grid-cols-12 lg:items-center lg:pr-0">',
            '    <div class="lg:col-span-5"><h2 class="~h2" p="heading"></h2><p class="~lead ~mut mt-7 max-w-md" p="intro" if="intro"></p></div>',
            '    <ul class="-mx-5 flex flex-col gap-9 px-5 py-12 ~board sm:-mx-8 sm:px-8 lg:col-span-6 lg:col-start-7 lg:mx-0 lg:px-14 lg:py-16"' . $this->r() . '>' . $items . '</ul>',
            '  </div>',
            '</section>',
        ]);
    }
}
