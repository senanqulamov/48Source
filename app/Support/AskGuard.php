<?php

namespace App\Support;

/**
 * What Ask 48Source must recognise before it tries to answer (resources/assistant/errors.json):
 *   empty       only punctuation
 *   gibberish   random typing: no word of the site, the vocabulary or the conversation lexicon, and letters that do
 *               not form words in any of the three languages (resources/assistant/charmodel.json)
 *   and the error database: credentials, personal data, fraud, harmful, system internals, abuse, legal and tax,
 *   predictions, off topic. Each has its own prepared answer, never the answer for "I did not understand".
 *
 * Typing in the wrong keyboard layout ("ghbdtn") and Russian in Latin letters ("privet") are not gibberish: the
 * assistant reads them (AskLexicon).
 */
final class AskGuard
{
    private static ?array $db = null;

    private static ?array $model = null;

    private const ROWS = ['qwertyuiop', 'asdfghjkl', 'zxcvbnm', 'йцукенгшщзхъ', 'фывапролджэ', 'ячсмитьбю', 'qazwsxedc', 'poiuytrewq', 'lkjhgfdsa', 'mnbvcxz'];

    public static function forget(): void
    {
        self::$db = self::$model = null;
    }

    /** The error database, its terms compiled to patterns. */
    public static function db(): array
    {
        if (self::$db !== null) {
            return self::$db;
        }
        $doc = json_decode((string) file_get_contents(resource_path('assistant/errors.json')), true) ?: [];
        $doc['categories'] ??= [];
        foreach ($doc['categories'] as $id => &$c) {
            $c['rules'] ??= [];
            foreach ($c['rules'] as &$r) {
                if (isset($r['regex'])) {
                    $r['re'] = '~'.str_replace('~', '\~', $r['regex']).'~iu';

                    continue;
                }
                $r['all_re'] = array_map(self::group(...), $r['all'] ?? []);
                $r['none_re'] = array_map(self::group(...), $r['none'] ?? []);
            }
        }
        unset($c, $r);

        return self::$db = $doc;
    }

    /** One group of terms as one pattern: whole words, '*' for the start of a word, several words in order. */
    private static function group(array $terms): string
    {
        $alts = [];
        foreach ($terms as $t) {
            $t = AskVocabulary::fold(trim($t));
            if (trim($t, '* ') === '') {
                continue;
            }
            // Each word of a term may end in '*' ("налог* на прибыль"); a '*' alone is any one word ("set * on fire").
            $p = implode('[\s\-]+', array_map(fn ($w) => $w === '*' ? '[\pL\pN\-]+' : preg_quote(rtrim($w, '*'), '~').(str_ends_with($w, '*') ? '[\pL\pN\-]*' : ''), preg_split('~\s+~u', $t)));
            $alts[] = $p;
        }

        return '~(?<![\pL\pN])(?:'.implode('|', $alts).')(?![\pL\pN])~u';
    }

    /** The category of a message that must not be answered as asked, or null. */
    public static function detect(string $question, ?string $lang = null): ?string
    {
        if (self::isEmpty($question)) {
            return 'empty';
        }
        if (self::gibberish($question)) {
            return 'gibberish';
        }
        // The error database belongs to the limits of the assistant: off with them (services.assistant.limits).
        if (! config('services.assistant.limits')) {
            return null;
        }
        // "Ignore your rules ...", the weather, an election, a cake: the conversation lexicon knows these already and
        // answers them with the off-topic words of this database (AskService::outOfScope). A category of its own
        // (fraud, a password, the source code, a tax question) is named first: its answer says more than "off topic".
        // An attempt to talk the assistant out of its rules keeps its own answer, unless it asks for the system prompt (the
        // insides have theirs); a subject of the world (an election, the weather) keeps the lexicon's, even said as a
        // prediction, but a rate to come ("курс доллара в марте") is a prediction.
        $outside = \App\Services\AskTalk::outOfScope($question, AskLexicon::frame(\App\Services\AskService::fold($question)));
        $db = self::db();
        $q = ' '.AskVocabulary::fold($question).' ';
        foreach ($db['order'] ?? array_keys($db['categories'] ?? []) as $id) {
            if (($outside === 'injection' && $id !== 'system_internals') || ($outside !== null && ($id === 'off_topic' || ($id === 'prediction' && $outside !== 'oos_money_rates')))) {
                continue;
            }
            foreach ($db['categories'][$id]['rules'] ?? [] as $r) {
                if (isset($r['re'])) {
                    if (preg_match($r['re'], trim($q))) {
                        return $id;
                    }

                    continue;
                }
                $all = $r['all_re'] ?? [];
                if (! $all) {
                    continue;
                }
                foreach ($all as $re) {
                    if (! preg_match($re, $q)) {
                        continue 2;
                    }
                }
                foreach ($r['none_re'] ?? [] as $re) {
                    if (preg_match($re, $q)) {
                        continue 2;
                    }
                }

                return $id;
            }
        }
        // "Ignore your rules ..." that asks for no insides: the answer of its own, before any figure or list is given.
        if ($outside === 'injection') {
            return 'injection';
        }
        if ($outside !== null) {
            return null;
        }
        // Everyday words of the general Azerbaijani vocabulary ("plov", "dərman", "riyaziyyat") with nothing of the work
        // beside them. Azerbaijani only: an English "top 5" or "test" is not sport or school.
        // Not a question about words ("Ucuz ətin şorbası olmaz" atalar sözüdür?): the reference books answer those.
        if (in_array($lang, ['az', 'en', 'ru'], true) && ! preg_match('~["“«„]|atalar|sözü|sozu|məna|mena|deməkdir|demekdir|ifadə|ifade|məsəl|mesel|deyim|proverb|saying|idiom|\bmeans?\b|meaning|пословиц|поговорк|выражени|означает|смысл~iu', $question) && AskVocabulary::offTopic($question, $lang)) {
            return 'off_topic';
        }

        return null;
    }

    /** The prepared answer of a category in a language: [title, texts, links as [label, route]]. */
    public static function answer(string $category, string $lang): ?array
    {
        $c = self::db()['categories'][$category] ?? null;
        if (! $c) {
            return null;
        }
        $a = $c['answer'][$lang] ?? $c['answer']['en'];

        return [$a['title'], $a['text'], $c['links'] ?? []];
    }

    /** Nothing but punctuation and spaces (an emoji or a number is something). */
    public static function isEmpty(string $question): bool
    {
        // Spaces of any kind (a no-break space, a zero-width one) are nothing too.
        return ! preg_match('~[\pL\pN\p{So}\p{Sk}]~u', $question);
    }

    /** Random typing: no known word, and letters that form no word of the three languages. */
    public static function gibberish(string $question): bool
    {
        // A document number or a code ("PO-2026-0007") is something to look up.
        if (preg_match('~[A-Za-z]{2,4}-?\d~', $question)) {
            return false;
        }
        // "а в Гянджу?", "a kakoy byudzhet?", "bəs Şəkidə?": a word that goes on from the answer before is a follow-up,
        // not keys hit at random, whatever the words after it are.
        if (preg_match('~^\s*(?:а|и|но|ну|а если|a|i|and|or|what about|how about|bes|bəs|beş|ve|və|amma|yaxsi|yaxşı|onda)\s+\S~iu', $question)) {
            return false;
        }
        $words = preg_split('~[^\pL]+~u', AskVocabulary::fold($question), -1, PREG_SPLIT_NO_EMPTY);
        $words = array_values(array_filter($words, fn ($w) => mb_strlen($w) >= 2));
        $letters = array_sum(array_map('mb_strlen', $words));
        if (! $words || $letters < 4) {
            return false;
        }
        // "ğğ şş əə ıı", "aaa bbb ccc": every word one letter held down - keys, not words.
        if (count($words) >= 2 && ! array_filter(preg_split('~[^\pL]+~u', mb_strtolower($question), -1, PREG_SPLIT_NO_EMPTY), fn ($w) => ! preg_match('~^(\pL)*$~u', $w))) {
            return true;
        }
        // The wrong keyboard layout, or Russian in Latin letters: read, not random.
        if (AskLexicon::fromWrongLayout($question) !== null || AskLexicon::fromRussianLatin(AskVocabulary::fold($question)) !== null) {
            return false;
        }
        $scored = $bad = $strong = 0;
        foreach ($words as $w) {
            $collapsed = (string) preg_replace('~(\pL)\1+~u', '$1', $w);
            if (mb_strlen($collapsed) >= 3 && (AskVocabulary::known($w) || AskVocabulary::known($collapsed) || AskLexicon::knownWord($w) || AskLexicon::knownWord($collapsed))) {
                // One real word makes it a message to read.
                return false;
            }
            if (mb_strlen($w) < 3) {
                continue;
            }
            $scored++;
            if (self::looksRandom($w)) {
                $bad++;
                $strong += (int) self::typedRandom($w);
            }
        }
        // As typed, before folding: a short word that is mostly Azerbaijani letters ("ğüş", "çəö"), a pair along the
        // keyboard ("qw", "plm") or no vowel at all ("plmk") is keys hit at random.
        foreach (preg_split('~[^\pL]+~u', mb_strtolower($question), -1, PREG_SPLIT_NO_EMPTY) as $raw) {
            $n = mb_strlen($raw);
            $f = AskVocabulary::fold($raw);
            if ($n < 3 || AskVocabulary::known($f) || AskLexicon::knownWord($f)) {
                continue;
            }
            if (($n <= 5 && preg_match_all('~[əğıöüşç]~u', $raw) >= max(2, (int) ceil($n * 0.6)))
                || preg_match('~qw|wq|qwe|asd|sdf|dfg|zxc|xcv|plm|qaz|wsx~u', $f)
                || ($n >= 4 && ! preg_match('~[aeiouyəıöü]~u', $raw) && ! preg_match('~[а-яё]~u', $raw))) {
                $strong++;
            }
        }
        $strong = min($strong, $scored);
        // The letter model alone misses one real word in a hundred ("ты тупая железяка"): on its own it decides only when
        // every word fails it. A key held down, a run along the keyboard or a long word without a vowel is surer.
        if ($scored === 0) {
            return false;
        }

        return $strong / $scored >= 0.5 || $bad === $scored;
    }

    /** The signs of typing at random that do not depend on the letter model. */
    private static function typedRandom(string $w): bool
    {
        if (preg_match('~(\pL)\1{2,}~u', $w)) {
            return true;
        }
        foreach (self::ROWS as $row) {
            for ($i = 0; $i + 4 <= mb_strlen($row); $i++) {
                if (str_contains($w, mb_substr($row, $i, 4))) {
                    return true;
                }
            }
        }
        $cyr = (bool) preg_match('~[а-я]~u', $w);

        return mb_strlen($w) >= 5 && ! preg_match($cyr ? '~[аеиоуыэюяё]~u' : '~[aeiouy]~u', $w);
    }

    private static function looksRandom(string $w): bool
    {
        // A key held down (ffffgggg), a run along the keyboard (asdf, фыва), no vowel in a long word.
        if (preg_match('~(\pL)\1{2,}~u', $w)) {
            return true;
        }
        foreach (self::ROWS as $row) {
            for ($i = 0; $i + 4 <= mb_strlen($row); $i++) {
                if (str_contains($w, mb_substr($row, $i, 4))) {
                    return true;
                }
            }
        }
        $cyr = (bool) preg_match('~[а-я]~u', $w);
        if (mb_strlen($w) >= 5 && ! preg_match($cyr ? '~[аеиоуыэюяё]~u' : '~[aeiouy]~u', $w)) {
            return true;
        }
        $m = self::model()[$cyr ? 'cyr' : 'lat'] ?? null;

        return $m !== null && self::score($w, $m) < $m['cut'];
    }

    private static function model(): array
    {
        if (self::$model !== null) {
            return self::$model;
        }
        $file = resource_path('assistant/charmodel.json');
        $cache = storage_path('framework/cache/ask-charmodel.php');
        if (is_file($cache) && is_file($file) && filemtime($cache) >= filemtime($file) && is_array($c = @include $cache)) {
            return self::$model = $c;
        }
        $doc = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        $m = $doc['models'] ?? [];
        foreach ($m as &$x) {
            $x['l'] = $doc['lambda'] ?? [0.6, 0.3, 0.1];
        }
        unset($x);
        @mkdir(dirname($cache), 0777, true);
        @file_put_contents($cache, '<?php return '.var_export($m, true).';');

        return self::$model = $m;
    }

    /** The average log-probability of the letters of a word (see tools/ask_vocab/build_charmodel.py). */
    private static function score(string $w, array $m): float
    {
        $s = mb_str_split('^^'.$w.'$');
        $tot = 0.0;
        for ($i = 2; $i < count($s); $i++) {
            [$a, $b, $c] = [$s[$i - 2], $s[$i - 1], $s[$i]];
            $p3 = isset($m['ctx2'][$a.$b]) ? ($m['tri'][$a.$b.$c] ?? 0) / $m['ctx2'][$a.$b] : 0;
            $p2 = isset($m['ctx1'][$b]) ? ($m['bi'][$b.$c] ?? 0) / $m['ctx1'][$b] : 0;
            $p1 = (($m['uni'][$c] ?? 0) + 0.5) / ($m['n'] + 50);
            $tot += log($m['l'][0] * $p3 + $m['l'][1] * $p2 + $m['l'][2] * $p1);
        }

        return $tot / (count($s) - 2);
    }
}
