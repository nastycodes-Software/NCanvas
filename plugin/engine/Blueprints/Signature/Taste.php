<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Signature;

/**
 * From a few questions about taste to the looks that answer them.
 *
 * Every look has a place on each question. An answer the owner gives weighs
 * more than what is usual in the trade; questions left open are decided by the
 * trade alone.
 */
final class Taste
{
    /** Question → the answers it takes, in the order they are offered. */
    public const QUESTIONS = [
        'light' => [
            'name' => ['de' => 'Wie hell soll es sein?', 'en' => 'How bright should it be?'],
            'answers' => [
                'light' => ['de' => 'Hell und luftig', 'en' => 'Bright and airy', 'look' => 'schau'],
                'paper' => ['de' => 'Warm wie Papier', 'en' => 'Warm like paper', 'look' => 'hof'],
                'dark' => ['de' => 'Dunkel und stimmungsvoll', 'en' => 'Dark and atmospheric', 'look' => 'buehne'],
            ],
        ],
        'manner' => [
            'name' => ['de' => 'Wie soll Ihre Website auftreten?', 'en' => 'How should your website come across?'],
            'answers' => [
                'calm' => ['de' => 'Zurückhaltend', 'en' => 'Restrained', 'look' => 'ruhe'],
                'warm' => ['de' => 'Herzlich und bodenständig', 'en' => 'Warm and down to earth', 'look' => 'hof'],
                'refined' => ['de' => 'Edel', 'en' => 'Refined', 'look' => 'redaktion'],
                'bold' => ['de' => 'Kräftig und direkt', 'en' => 'Bold and direct', 'look' => 'marker'],
                'playful' => ['de' => 'Fröhlich und bunt', 'en' => 'Cheerful and colourful', 'look' => 'etikett'],
                'inventive' => ['de' => 'Überraschend', 'en' => 'Surprising', 'look' => 'feld'],
            ],
        ],
        'letters' => [
            'name' => ['de' => 'Welche Schrift spricht für Sie?', 'en' => 'Which lettering speaks for you?'],
            'answers' => [
                'serif' => ['de' => 'Klassisch, mit Serifen', 'en' => 'Classic, with serifs', 'look' => 'salon'],
                'sans' => ['de' => 'Sachlich und klar', 'en' => 'Factual and clear', 'look' => 'klar'],
                'loud' => ['de' => 'Groß und laut', 'en' => 'Large and loud', 'look' => 'takt'],
            ],
        ],
        'pictures' => [
            'name' => ['de' => 'Wie viel Raum bekommen Bilder?', 'en' => 'How much room do pictures get?'],
            'answers' => [
                'full' => ['de' => 'Den ganzen Bildschirm', 'en' => 'The whole screen', 'look' => 'buehne'],
                'framed' => ['de' => 'Einen ruhigen Rahmen', 'en' => 'A quiet frame', 'look' => 'werk'],
                'little' => ['de' => 'Wenig, Text trägt die Seite', 'en' => 'Little, words carry the page', 'look' => 'plakat'],
            ],
        ],
    ];

    /** Look → how well it answers (0..3); an answer not named scores nothing. */
    private const PLACES = [
        'buehne' => ['light' => ['dark' => 3], 'manner' => ['refined' => 3, 'warm' => 1, 'bold' => 1], 'letters' => ['serif' => 3], 'pictures' => ['full' => 3]],
        'marker' => ['light' => ['dark' => 3], 'manner' => ['bold' => 3, 'inventive' => 1], 'letters' => ['loud' => 2, 'sans' => 2], 'pictures' => ['full' => 2, 'framed' => 2]],
        'schau' => ['light' => ['light' => 3], 'manner' => ['warm' => 2, 'bold' => 2, 'calm' => 1], 'letters' => ['sans' => 3], 'pictures' => ['full' => 3, 'framed' => 2]],
        'kapitel' => ['light' => ['dark' => 3], 'manner' => ['calm' => 3, 'inventive' => 2, 'refined' => 1], 'letters' => ['sans' => 3], 'pictures' => ['full' => 2, 'little' => 2, 'framed' => 1]],
        'glanz' => ['light' => ['light' => 2, 'dark' => 1], 'manner' => ['refined' => 3, 'calm' => 1, 'bold' => 1], 'letters' => ['sans' => 3], 'pictures' => ['framed' => 3, 'full' => 2]],
        'etikett' => ['light' => ['paper' => 2, 'light' => 2], 'manner' => ['playful' => 3, 'warm' => 2, 'bold' => 2], 'letters' => ['loud' => 3], 'pictures' => ['framed' => 2, 'little' => 1]],
        'raster' => ['light' => ['light' => 3], 'manner' => ['bold' => 2, 'refined' => 2, 'calm' => 2, 'inventive' => 1], 'letters' => ['sans' => 3, 'loud' => 1], 'pictures' => ['full' => 3, 'framed' => 1]],
        'glut' => ['light' => ['dark' => 2, 'light' => 1], 'manner' => ['warm' => 3, 'bold' => 2], 'letters' => ['serif' => 3], 'pictures' => ['framed' => 2, 'full' => 2]],
        'takt' => ['light' => ['dark' => 3], 'manner' => ['bold' => 3, 'inventive' => 2], 'letters' => ['loud' => 3], 'pictures' => ['full' => 2, 'little' => 1]],
        'feld' => ['light' => ['dark' => 3], 'manner' => ['inventive' => 3, 'calm' => 1], 'letters' => ['sans' => 3], 'pictures' => ['little' => 3]],
        'klar' => ['light' => ['light' => 3], 'manner' => ['calm' => 3], 'letters' => ['sans' => 3], 'pictures' => ['framed' => 3]],
        'redaktion' => ['light' => ['light' => 3, 'paper' => 1], 'manner' => ['refined' => 3, 'calm' => 1], 'letters' => ['serif' => 3], 'pictures' => ['framed' => 2, 'little' => 2]],
        'werk' => ['light' => ['light' => 3], 'manner' => ['bold' => 2, 'calm' => 1], 'letters' => ['sans' => 3], 'pictures' => ['framed' => 3]],
        'salon' => ['light' => ['paper' => 2, 'light' => 1], 'manner' => ['refined' => 3, 'warm' => 2], 'letters' => ['serif' => 3], 'pictures' => ['framed' => 3]],
        'hof' => ['light' => ['paper' => 3], 'manner' => ['warm' => 3], 'letters' => ['serif' => 3], 'pictures' => ['framed' => 2, 'full' => 1]],
        'plakat' => ['light' => ['light' => 3], 'manner' => ['playful' => 2, 'bold' => 2, 'inventive' => 3], 'letters' => ['loud' => 3], 'pictures' => ['little' => 3]],
        'ruhe' => ['light' => ['light' => 2, 'paper' => 2], 'manner' => ['calm' => 3, 'warm' => 2], 'letters' => ['serif' => 2], 'pictures' => ['full' => 2, 'framed' => 2]],
        'produkt' => ['light' => ['light' => 3], 'manner' => ['calm' => 2, 'inventive' => 1], 'letters' => ['sans' => 3], 'pictures' => ['framed' => 3]],
    ];

    /** @return array<string, string> question → answer, without what does not exist */
    public static function normalize(mixed $input): array
    {
        $out = [];
        foreach (self::QUESTIONS as $question => $definition) {
            $answer = is_array($input) ? ($input[$question] ?? null) : null;
            if (is_string($answer) && isset($definition['answers'][$answer])) {
                $out[$question] = $answer;
            }
        }

        return $out;
    }

    /**
     * Every look, best first.
     *
     * @param array<string, string> $answers
     * @return list<string>
     */
    public static function rank(array $answers, string $trade): array
    {
        $order = Trades::looks($trade);
        $scores = [];
        foreach ($order as $i => $look) {
            $score = max(0, 5 - $i) * 0.25;
            foreach ($answers as $question => $answer) {
                // A wrong answer costs: a dark website is no second best for someone who wants it bright.
                $score += self::PLACES[$look][$question][$answer] ?? ($question === 'light' ? -4 : -1.5);
            }
            $scores[$look] = $score;
        }
        uksort($scores, static fn (string $a, string $b): int => [$scores[$b], array_search($a, $order, true)] <=> [$scores[$a], array_search($b, $order, true)]);

        return array_keys($scores);
    }

    /** @return list<array<string, mixed>> */
    public static function catalogue(string $l): array
    {
        $out = [];
        foreach (self::QUESTIONS as $id => $question) {
            $answers = [];
            foreach ($question['answers'] as $answer => $definition) {
                $answers[] = ['id' => $answer, 'name' => $definition[$l], 'look' => $definition['look']];
            }
            $out[] = ['id' => $id, 'name' => $question['name'][$l], 'answers' => $answers];
        }

        return $out;
    }
}
