<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Checks a handbook answer before it is shown:
 *  - numbers: every number in it is in its sources (the English handbook text it was made from, or a count of that text),
 *    so a translation can never change "3 days" into "5 gün";
 *  - language: it is written in the language asked (no Cyrillic in an English or Azerbaijani answer, mostly Cyrillic in
 *    a Russian one, no English sentence left untranslated in an Azerbaijani or Russian one);
 *  - source: it says where it comes from.
 * Figures from the records are checked by the figure audit (php artisan assistant:audit-figures), not here.
 */
final class AskCheck
{
    /** @return array<int, string> the numbers of a text, sorted, with a decimal comma read as a point */
    public static function numbers(string $text): array
    {
        preg_match_all('~\d+(?:[.,]\d+)?~u', $text, $m);
        $n = array_map(fn ($x) => str_replace(',', '.', $x), $m[0]);
        sort($n);

        return $n;
    }

    /** Whether a line is written in the script of the language. */
    public static function script(string $text, string $lang): bool
    {
        // Abbreviations (RFQ, SLA, API) are written in Latin letters in every language.
        $text = (string) preg_replace('~\b[A-Z]{2,6}s?\b~u', '', $text);
        $cyr = preg_match_all('~\p{Cyrillic}~u', $text);
        $lat = preg_match_all('~\p{Latin}~u', $text);
        if ($cyr + $lat === 0) {
            return true;
        }

        return $lang === 'ru' ? $cyr >= $lat : $cyr === 0;
    }

    /**
     * The problems of an answer, by kind: numbers, language, source. Empty when it may be shown.
     *
     * @param  array<int, string>  $sources  the source texts (and counts) the answer was made from
     * @param  bool  $english  whether the sources are the English handbook (an answer taught by an administrator is
     *                         written in its own language)
     * @return array<string, array<int, string>>
     */
    public static function problems(array $a, array $sources, string $lang, bool $english = true): array
    {
        $lines = array_merge([(string) ($a['title'] ?? '')], array_map('strval', (array) ($a['text'] ?? [])),
            array_map(fn ($s) => (string) ($s['text'] ?? ''), (array) ($a['steps'] ?? [])), array_map('strval', (array) ($a['points'] ?? [])));
        $lines = array_values(array_filter($lines, fn ($l) => trim($l) !== ''));
        $allowed = array_count_values(self::numbers(implode(' ', $sources)));
        $same = $english ? array_flip(array_map(fn ($s) => trim($s), $sources)) : [];
        $out = [];
        foreach ($lines as $line) {
            foreach (self::numbers($line) as $n) {
                if (! isset($allowed[$n])) {
                    $out['numbers'][] = $n.' in "'.mb_substr($line, 0, 80).'"';
                }
            }
            $words = count(preg_split('~\s+~u', trim($line)) ?: []);
            if (! self::script($line, $lang) || ($lang !== 'en' && $words >= 4 && isset($same[trim($line)]))) {
                $out['language'][] = mb_substr($line, 0, 80);
            }
        }
        if (trim((string) ($a['from'] ?? '')) === '') {
            $out['source'][] = 'no source line';
        }

        return $out;
    }

    /** The strings of a piece of the handbook, for problems(): every text in it, at any depth. */
    public static function texts(mixed ...$parts): array
    {
        $out = [];
        array_walk_recursive($parts, function ($v) use (&$out) {
            if (is_string($v) || is_int($v)) {
                $out[] = (string) $v;
            }
        });

        return $out;
    }

    /**
     * The answer as it may be shown. A number that is not in the sources withholds the answer: the person is sent to
     * the handbook instead of being told a figure nobody can trace. A language slip is shown but logged, to be translated.
     */
    public static function guard(array $a, array $sources, string $lang, callable $say, bool $english = true): array
    {
        $p = self::problems($a, $sources, $lang, $english);
        if (! $p) {
            return $a;
        }
        Log::warning('Ask answer check', ['topic' => $a['topic'] ?? null, 'lang' => $lang, 'problems' => $p]);
        $a['ctx'] = (array) ($a['ctx'] ?? []) + ['check' => array_keys($p)];
        if (isset($p['numbers'])) {
            return ['lang' => $lang, 'kind' => 'unknown', 'topic' => null, 'confident' => false, 'title' => $say('I could not check this answer against the handbook.'),
                'text' => [$say('Please read it in the handbook itself.')], 'steps' => [], 'points' => [], 'more' => [],
                'links' => [[$say('Open the handbook'), route('handbook')]], 'ctx' => ['check' => array_keys($p)], 'route' => 'checked'];
        }

        return $a;
    }
}
