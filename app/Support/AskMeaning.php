<?php

namespace App\Support;

use App\Services\AskService;

/**
 * The meanings in a question, from the reviewable synonym file resources/assistant/synonyms.json: "öhdəliklərim",
 * "ohdeliklerim" and "tapşırıqlar" all carry the meaning "duty"; "bacarırsan" carries "can_do", said to "you".
 *
 * Azerbaijani words are matched in their dictionary form plus endings: the rest of the word after the dictionary form
 * has to be made of known suffixes (plural, possessive, case, person, tense), so "işləmir" is not "iş". A final k or q
 * may turn into y or ğ before a vowel (öhdəliyi, tapşırığı). Words with digits (document numbers, codes) are never
 * read this way. All matching is on folded text, so the Azerbaijani letters may be there or not.
 */
final class AskMeaning
{
    /** Endings of nouns and adjectives, folded (ı->i, ə->e, ö->o, ü->u). */
    private const NOUN = ['lar', 'ler', 'imiz', 'iniz', 'umuz', 'unuz', 'miz', 'niz', 'im', 'in', 'um', 'un', 'm', 'n', 'i', 'u', 'si', 'su', 'yi', 'yu',
        'nin', 'nun', 'ni', 'nu', 'ya', 'ye', 'a', 'e', 'da', 'de', 'ta', 'te', 'dan', 'den', 'tan', 'ten', 'la', 'le', 'yla', 'yle', 'dir', 'dur', 'tir', 'tur',
        'ki', 'mi', 'mu', 'dek', 'ca', 'ce', 'dan', 'sin', 'sun', 'san', 'sen', 'am', 'em', 'yam', 'yem', 'iq', 'ik', 'uq', 'uk', 'yiq', 'yik', 'siniz', 'sunuz'];

    /** Endings of verbs, folded: tense, mood, person, negation, verbal nouns. */
    private const VERB = ['ir', 'ur', 'ar', 'er', 'yir', 'yur', 'r', 'acaq', 'ecek', 'yacaq', 'yecek', 'di', 'du', 'ti', 'tu', 'mis', 'mus', 'ib', 'ub', 'yib', 'yub',
        'san', 'sen', 'am', 'em', 'yam', 'yem', 'iq', 'ik', 'uq', 'uk', 'siniz', 'sunuz', 'sin', 'sun', 'mali', 'meli', 'ma', 'me', 'maq', 'mek', 'mag', 'meg',
        'im', 'in', 'iz', 'uz', 'm', 'n', 'k', 'q', 'lar', 'ler', 'mi', 'mu', 'sa', 'se', 'ya', 'ye', 'a', 'e', 'an', 'en', 'yan', 'yen', 'diq', 'dik', 'dig', 'yaq', 'yek', 'il', 'in', 'l', 'mir', 'mur', 'miyor'];

    /** Endings a two-letter word may take. */
    private const SHORT = ['lar', 'ler', 'imiz', 'iniz', 'im', 'in', 'i', 'u', 'um', 'un', 'umuz', 'unuz'];

    /** Endings that say the verb is said to "you" (sən, siz). */
    private const SECOND = ['san', 'sen', 'siniz', 'sunuz', 'sin', 'sun', 'sanmi', 'senmi'];

    /** Endings that say "I" or "we". */
    private const FIRST = ['am', 'em', 'yam', 'yem', 'iq', 'ik', 'uq', 'uk', 'yiq', 'yik'];

    private static ?array $lexicon = null;

    /**
     * The meanings found, and the grammatical person of the Azerbaijani verbs (1, 2 or null).
     *
     * @return array{meanings: array<int,string>, person: ?int, mine: bool}
     */
    public static function read(string $question): array
    {
        $words = self::tokens($question);
        $found = [];
        $person = null;
        $mine = false;
        foreach (self::lexicon() as $meaning => $entries) {
            foreach ($entries as $e) {
                $m = self::match($words, $e);
                if ($m === null) {
                    continue;
                }
                $found[$meaning] = true;
                foreach ($m as $ending) {
                    if (in_array($ending, self::SECOND, true)) {
                        $person = 2;
                    } elseif (in_array($ending, self::FIRST, true) && $e['verb']) {
                        $person ??= 1;
                    }
                    // "öhdəliklərim": my duties.
                    if (! $e['verb'] && in_array($ending, ['im', 'imiz', 'um', 'umuz', 'm'], true)) {
                        $mine = true;
                    }
                }
            }
        }
        if (isset($found['mine'])) {
            $mine = true;
        }

        return ['meanings' => array_keys($found), 'person' => $person, 'mine' => $mine];
    }

    /** @return array<int, string> every word of the synonym file as written there (dictionary forms), folded */
    public static function vocabulary(): array
    {
        $out = [];
        foreach (self::lexicon() as $entries) {
            foreach ($entries as $e) {
                foreach ($e['words'] as $w) {
                    $out[$w] = true;
                }
            }
        }

        return array_keys($out);
    }

    /** Whether a single word carries a meaning of the synonym file ("bacarırsan" is not a slip of "bazar"). */
    public static function knows(string $word): bool
    {
        return self::read($word)['meanings'] !== [];
    }

    /** @return array<int, string> folded words, without words that carry digits */
    private static function tokens(string $text): array
    {
        preg_match_all('~[\pL\pN]+~u', AskService::fold($text), $m);

        return array_values(array_filter($m[0], fn ($w) => ! preg_match('~\d~', $w)));
    }

    /**
     * Where an entry occurs: the endings of its last word (empty when it stands as written), or null.
     *
     * @return array<int,string>|null
     */
    private static function match(array $words, array $e): ?array
    {
        $n = count($e['words']);
        for ($i = 0; $i + $n <= count($words); $i++) {
            $ok = true;
            $endings = [];
            foreach ($e['words'] as $k => $w) {
                $last = $k === $n - 1;
                $r = self::word($words[$i + $k], $w, $e, $last);
                if ($r === null) {
                    $ok = false;
                    break;
                }
                $endings = array_merge($endings, $r);
            }
            if ($ok) {
                return $endings;
            }
        }

        return null;
    }

    /** @return array<int,string>|null the endings after the dictionary form, or null when it is not this word */
    private static function word(string $word, string $form, array $e, bool $last): ?array
    {
        if ($word === $form) {
            return [];
        }
        if ($e['lang'] !== 'az') {
            return $e['prefix'] && $last && str_starts_with($word, $form) ? [] : null;
        }
        // Earlier words of a phrase may take endings too ("edə bilərsən": "ede" as written, "bil" with endings).
        $stems = [$form];
        if (preg_match('~[kq]$~', $form)) {
            $stems[] = substr($form, 0, -1).(str_ends_with($form, 'k') ? 'y' : 'g');
        }
        foreach ($stems as $stem) {
            if (! str_starts_with($word, $stem)) {
                continue;
            }
            // A word of two letters ("iş") takes only plural and possessive endings: "işlərim" is "iş", "işləmir" is not.
            $suffixes = mb_strlen($stem) < 3 ? self::SHORT : ($e['verb'] ? array_merge(self::VERB, self::NOUN) : self::NOUN);
            $chain = self::chain(mb_substr($word, mb_strlen($stem)), $suffixes, mb_strlen($stem) < 3 ? 2 : 5);
            if ($chain !== null) {
                return $chain;
            }
        }

        return null;
    }

    /** The rest of a word split into known endings, longest first; null when it cannot be. */
    private static function chain(string $rest, array $suffixes, int $depth): ?array
    {
        if ($rest === '') {
            return [];
        }
        if ($depth === 0) {
            return null;
        }
        static $sorted = [];
        $key = count($suffixes);
        if (! isset($sorted[$key])) {
            $s = array_values(array_unique($suffixes));
            usort($s, fn ($a, $b) => strlen($b) <=> strlen($a));
            $sorted[$key] = $s;
        }
        foreach ($sorted[$key] as $suf) {
            if (str_starts_with($rest, $suf)) {
                $tail = self::chain(substr($rest, strlen($suf)), $suffixes, $depth - 1);
                if ($tail !== null) {
                    return array_merge([$suf], $tail);
                }
            }
        }

        return null;
    }

    /** meaning => entries {lang, words (folded), verb, prefix} */
    private static function lexicon(): array
    {
        if (self::$lexicon !== null) {
            return self::$lexicon;
        }
        $data = json_decode((string) file_get_contents(resource_path('assistant/synonyms.json')), true);
        $out = [];
        foreach ($data['meanings'] ?? [] as $meaning => $m) {
            foreach (['az', 'en', 'ru'] as $lang) {
                foreach ($m[$lang] ?? [] as $phrase) {
                    $prefix = str_ends_with($phrase, '*');
                    $words = self::tokens(rtrim($phrase, '*'));
                    if (! $words) {
                        continue;
                    }
                    $verb = false;
                    // An Azerbaijani verb is written as its infinitive: bacarmaq -> bacar, bilmək -> bil.
                    if ($lang === 'az') {
                        $lastWord = end($words);
                        if (preg_match('~^(.{2,}?)(maq|mek)$~', $lastWord, $v)) {
                            $words[count($words) - 1] = $v[1];
                            $verb = true;
                        }
                    }
                    $out[$meaning][] = ['lang' => $lang, 'words' => $words, 'verb' => $verb, 'prefix' => $prefix];
                }
            }
        }

        return self::$lexicon = $out;
    }
}
