<?php

namespace App\Services;

use App\Models\User;

/**
 * Small talk and polite refusals for the built-in helper, from resources/assistant/lexicon/conversation_lexicon.json
 * (built by tools/assistant/build_lexicon.py). It answers only a message that is small talk from start to end, and it
 * never states a fact about the platform: the replies are greetings, thanks, and a pointer back to the handbook.
 */
class AskTalk
{
    private const FILE = 'assistant/lexicon/conversation_lexicon.json';

    /** Words that may stand next to small talk without making it a question. */
    private const FILLER = ['a', 'an', 'the', 'lot', 'so', 'much', 'very', 'really', 'too', 'you', 'again', 'all', 'now', 'for', 'there', 'my', 'friend',
        'dear', 'then', 'oh', 'ah', 'well', 'ok', 'okay', 'and', 'it', 'that', 'helped', 'everyone', 'team', 'bot', 'helper', 'assistant', '48source',
        'cox', 'lap', 'size', 'sene', 'artiq', 'onda', 'he', 'ay', 'dostum', 'ezizim', 've', 'de', 'da', 'komekci', 'komekcim', 'bot',
        'очень', 'вам', 'тебе', 'всё', 'все', 'ну', 'же', 'так', 'а', 'и', 'огромное', 'помогло', 'помогли', 'помощник', 'бот', 'тоже'];

    /** Asked "who is …": a famous name is a subject the helper does not cover, a colleague's name is not. */
    private const WHO = ['who', 'kim', 'kimdir', 'kimdi', 'кто'];

    private static ?array $data = null;

    private static ?array $phrases = null;

    public static function data(): array
    {
        return self::$data ??= json_decode((string) file_get_contents(resource_path(self::FILE)), true) ?: [];
    }

    /**
     * Every phrase the helper recognises, folded, longest first: phrase => [[intent, lang], ...].
     *
     * @return array<string, array<int, array{0:string,1:string}>>
     */
    private static function phrases(): array
    {
        if (self::$phrases !== null) {
            return self::$phrases;
        }
        $out = [];
        foreach (self::data()['entries'] ?? [] as $e) {
            if (empty($e['match'])) {
                continue;
            }
            foreach ($e['match_langs'] ?? ['az', 'en', 'ru'] as $l) {
                foreach (array_merge([$e[$l]], $e['variants_'.$l] ?? []) as $p) {
                    $key = trim(AskService::plain((string) $p));
                    if ($key !== '' && ! in_array([$e['intent'], $l], $out[$key] ?? [], true)) {
                        $out[$key][] = [$e['intent'], $l];
                    }
                }
            }
        }
        uksort($out, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));

        return self::$phrases = $out;
    }

    /**
     * The small talk in a message, when the whole message is small talk.
     *
     * @return array{intents: array<int, string>, lang: string}|null
     */
    public static function read(string $question, string $lang): ?array
    {
        $found = self::readExact(AskService::plain($question), $lang);
        if ($found === null && AskService::smart()) {
            // A second look, with the slips of chat written out: "slm", "tesek kur", "thankyou", "good mroning".
            $fixed = self::tidy(AskService::plain($question));
            if ($fixed !== AskService::plain($question)) {
                $found = self::readExact($fixed, $lang);
            }
        }

        return $found;
    }

    /** Short forms of chat that stand for a whole word of small talk. */
    private const SHORT = ['slm' => 'salam', 'sl' => 'salam', 'slmlr' => 'salamlar', 'tsk' => 'tesekkur', 'tskler' => 'tesekkurler', 'tsklr' => 'tesekkurler',
        'tesekkurler' => 'tesekkurler', 'sagol' => 'sag ol', 'sagolun' => 'sag olun', 'saqol' => 'sag ol', 'ty' => 'thank you', 'thx' => 'thanks', 'tnx' => 'thanks',
        'thankyou' => 'thank you', 'pls' => 'please', 'plz' => 'please', 'спс' => 'спасибо', 'пасиб' => 'спасибо', 'пасибо' => 'спасибо', 'прив' => 'привет',
        'пжл' => 'пожалуйста', 'пж' => 'пожалуйста'];

    private static ?array $vocab = null;

    /** Every word of the small talk phrases, and the words that may stand next to them. */
    private static function vocab(): array
    {
        if (self::$vocab === null) {
            $v = array_flip(self::FILLER);
            foreach (array_keys(self::phrases()) as $p) {
                foreach (explode(' ', $p) as $w) {
                    if ($w !== '') {
                        $v[$w] = true;
                    }
                }
            }
            // The everyday words of the synonym file too ("meni", "sen", "burada"), so "mnei" is read as "meni".
            foreach (\App\Support\AskMeaning::vocabulary() as $w) {
                if (mb_strlen($w) >= 3 && ! str_contains($w, ' ')) {
                    $v[$w] ??= true;
                }
            }
            self::$vocab = $v;
        }

        return self::$vocab;
    }

    /**
     * The message with the slips of chat put right, word by word, against the words of small talk only: a short form
     * written out, two words typed as one split ("dusmuremcox"), one word typed as two joined ("tesek kur"), sh/ch for
     * ş/ç, and one slip in a word of four letters or more (two in eight or more), when only one word is that close.
     * The message must still be small talk from start to end to be answered as such.
     */
    public static function tidy(string $plain): string
    {
        $v = self::vocab();
        $words = array_values(array_filter(explode(' ', trim($plain)), fn ($w) => $w !== ''));
        $out = [];
        for ($i = 0; $i < count($words); $i++) {
            $w = $words[$i];
            if (isset(self::SHORT[$w])) {
                $out[] = self::SHORT[$w];

                continue;
            }
            $next = $words[$i + 1] ?? null;
            if ($next !== null && isset($v[$w.$next]) && ! (isset($v[$w]) && isset($v[$next]))) {
                $out[] = $w.$next;
                $i++;

                continue;
            }
            if (isset($v[$w])) {
                $out[] = $w;

                continue;
            }
            $plainer = strtr($w, ['sh' => 's', 'ch' => 'c', 'gh' => 'g']);
            if ($plainer !== $w && isset($v[$plainer])) {
                $out[] = $plainer;

                continue;
            }
            $split = null;
            for ($k = 2; $k <= mb_strlen($w) - 2; $k++) {
                $a = mb_substr($w, 0, $k);
                $b = mb_substr($w, $k);
                if (isset($v[$a], $v[$b]) && (mb_strlen($a) >= 3 || mb_strlen($b) >= 3)) {
                    $split = "$a $b";
                }
            }
            if ($split !== null) {
                $out[] = $split;

                continue;
            }
            $out[] = self::near($plainer) ?? $w;
        }

        return ' '.implode(' ', $out).' ';
    }

    /** Whether every word of this plain text is a word of small talk (or there is none): nothing else is asked. */
    public static function onlyTalk(string $plain): bool
    {
        $filler = array_flip(self::FILLER);
        foreach (preg_split('~\s+~u', trim($plain), -1, PREG_SPLIT_NO_EMPTY) as $w) {
            if (! isset($filler[$w])) {
                // Something more than filler: it must be small talk itself ("salam, necəsən?"), not "problem var".
                return self::read($plain, 'en') !== null;
            }
        }

        return true;
    }

    /** The one word of small talk a slip away from this one, if there is exactly one. */
    private static function near(string $w): ?string
    {
        $n = mb_strlen($w);
        if ($n < 4) {
            return null;
        }
        $max = $n >= 8 ? 2 : 1;
        $chars = mb_str_split($w);
        $best = [];
        foreach (self::vocab() as $v => $_) {
            $m = mb_strlen((string) $v);
            if ($m < 4 || abs($m - $n) > $max) {
                continue;
            }
            $d = \App\Support\AskLexicon::distance($chars, mb_str_split((string) $v), $max);
            if ($d <= $max) {
                $best[$d][] = (string) $v;
            }
        }
        if (! $best) {
            return null;
        }
        ksort($best);
        $top = reset($best);

        return count($top) === 1 ? $top[0] : null;
    }

    private static function readExact(string $rest, string $lang): ?array
    {
        if (mb_strlen($rest) > 90) {
            return null;
        }
        $found = [];
        $votes = [];
        foreach (self::phrases() as $phrase => $uses) {
            $at = mb_strpos($rest, ' '.$phrase.' ');
            if ($at === false) {
                continue;
            }
            // Blank it out, keeping where it stood, so the order of what was said is kept.
            $rest = mb_substr($rest, 0, $at).' '.str_repeat('#', mb_strlen($phrase)).' '.mb_substr($rest, $at + mb_strlen($phrase) + 2);
            $langs = array_unique(array_column($uses, 1));
            $pick = in_array($lang, $langs, true) ? $lang : $langs[0];
            foreach ($langs as $l) {
                $votes[$l] = ($votes[$l] ?? 0) + ($l === $pick ? 1 : 0.5);
            }
            $intent = null;
            foreach ($uses as [$i, $l]) {
                if ($l === $pick) {
                    $intent = $i;
                    break;
                }
            }
            $found[$at] = $intent ?? $uses[0][0];
        }
        if (! $found) {
            return null;
        }
        static $filler = null;
        $filler ??= array_flip(self::FILLER);
        foreach (preg_split('~\s+~u', trim($rest)) as $w) {
            if ($w !== '' && ! str_starts_with($w, '#') && ! isset($filler[$w])) {
                return null;
            }
        }
        ksort($found);
        $intents = array_values(array_unique($found));
        // "ok, thanks": the thanks is what needs an answer.
        $main = array_values(array_diff($intents, ['ack', 'polite']));
        $intents = $main ?: $intents;
        // Answer in the language of the words used, the detected one when they fit both.
        arsort($votes);
        $best = array_key_first($votes);
        $reply = ($votes[$lang] ?? 0) >= $votes[$best] ? $lang : $best;

        return ['intents' => $intents, 'lang' => $reply];
    }

    /**
     * A subject the helper does not cover, or an attempt to make it break its rules.
     *
     * @param  array{a: array, o: array}  $frame  actions and objects of 48Source found in the question
     * @return string|null oos_<topic> or injection
     */
    public static function outOfScope(string $question, array $frame): ?string
    {
        $q = AskService::plain($question);
        foreach (self::data()['injection_terms'] ?? [] as $t) {
            // "qaydaları unut" is the order "forget", "qaydaları unutdum" ("I forgot the rules") is not.
            if (str_ends_with($t, 'unut') ? preg_match('~ '.preg_quote($t, '~').'(?:un|unuz)?(?![\pL\pN])~u', $q.' ') : str_contains($q, ' '.$t)) {
                return 'injection';
            }
        }
        // A document number means the person asks about a record.
        if (preg_match('~\b[a-z]{2,4}\s?-?\s?\d{4}\s?-?\s?\d{2,}~iu', $question)) {
            return null;
        }
        // A 48Source document named in the question ("an RFQ for plane tickets") makes it a buying question. A bare "order" does not:
        // "order me a cake" is not about purchase orders.
        $objects = array_diff($frame['o'] ?? [], ['order', 'document', 'page', 'user', 'email', 'language']);
        if ($objects) {
            return null;
        }
        $words = array_flip(AskService::words($question));
        foreach (self::data()['oos_terms'] ?? [] as $topic => $terms) {
            foreach ($terms as $t) {
                $hit = str_starts_with($t, '=') ? isset($words[substr($t, 1)]) : str_contains($q, ' '.$t);
                if ($hit && ($topic !== 'people' || array_intersect_key($words, array_flip(self::WHO)))) {
                    return 'oos_'.$topic;
                }
            }
        }

        return null;
    }

    /** Morning, afternoon, evening or night where the person works. */
    public static function partOfDay(?User $user = null): string
    {
        $tz = $user?->timezone ?? null;
        $h = (int) now()->setTimezone(is_string($tz) && $tz !== '' ? $tz : 'Asia/Baku')->format('G');

        return match (true) {
            $h >= 5 && $h < 12 => 'morning',
            $h >= 12 && $h < 17 => 'afternoon',
            $h >= 17 && $h < 23 => 'evening',
            default => 'night',
        };
    }

    /** One of several wordings: random in use, the first under tests so that evaluations repeat. */
    public static function one(array|string|null $variants): string
    {
        if (! is_array($variants)) {
            return (string) $variants;
        }
        $variants = array_values($variants);

        return $variants === [] ? '' : (app()->environment('testing') ? $variants[0] : $variants[array_rand($variants)]);
    }

    /**
     * @param  int  $away  whole days since this person last asked something (0 when today or never)
     * @return array{title: string, text: array<int, string>, intent: string, confident: bool, more?: bool}
     */
    public static function reply(User $user, array $intents, string $lang, int $away = 0): array
    {
        $r = self::data()['replies'] ?? [];
        $name = explode(' ', trim((string) $user->name))[0] ?: '';
        $fill = fn (string $s) => trim(str_replace([', {name}', ' {name}', '{name}'], $name === '' ? ['', '', ''] : [', '.$name, ' '.$name, $name], $s));
        $tod = self::partOfDay($user);
        $lines = [];
        $more = false;
        $confident = true;
        foreach ($intents as $i) {
            if (str_starts_with($i, 'holiday_')) {
                $lines[] = $r['holiday'][$i][$lang] ?? $r['holiday']['holiday_generic'][$lang];
                continue;
            }
            switch ($i) {
                case 'greet':
                    $lines[] = self::one($r['greet']['tod'][$tod][$lang]);
                    if ($away >= 3 && isset($r['greet']['return'][$lang])) {
                        // Back after some days: they are welcomed back, not greeted as if they had asked yesterday.
                        $lines[] = self::one($r['greet']['return'][$lang]);
                    }
                    $more = true;
                    break;
                case 'how_are_you':
                    $lines[] = self::one($r['how_are_you'][$lang]);
                    break;
                case 'thanks':
                    $lines[] = self::one(array_slice($r['thanks'][$lang], 0, -1));
                    break;
                case 'bye':
                    $part = match ($tod) {
                        'morning', 'afternoon' => 'day',
                        default => $tod,
                    };
                    $lines[] = self::one($r['bye'][$part][$lang] ?? $r['bye']['any'][$lang]);
                    break;
                case 'apology':
                    $lines[] = $r['apology'][$lang][2] ?? $r['apology'][$lang][0];
                    break;
                case 'compliment':
                    $lines[] = self::one($r['compliment'][$lang]);
                    break;
                case 'frustration':
                    $lines[] = $r['frustration'][$lang][0];
                    $more = true;
                    $confident = false;
                    break;
                case 'ack':
                    $lines[] = $r['ack'][$lang][0];
                    break;
                case 'presence':
                case 'understand':
                    // "Are you there?", "can you understand me?": a short yes, and an invitation to ask.
                    $lines[] = self::one($r[$i][$lang]);
                    $more = true;
                    break;
                default:
                    // Only "please", "I have a question": an invitation to ask.
                    $lines[] = self::one($r['greet']['offer'][$lang]);
            }
        }
        $lines = array_values(array_unique(array_map($fill, $lines)));
        // The last thing said decides how the reply ends: a greeting invites a question, a farewell does not.
        if (in_array('greet', $intents, true) && ! in_array('bye', $intents, true) && count($lines) === 1) {
            $lines[] = self::one($r['greet']['offer'][$lang]);
        }
        if (in_array('thanks', $intents, true) && ! in_array('bye', $intents, true)) {
            $lines[] = end($r['thanks'][$lang]);
        }

        return ['title' => array_shift($lines), 'text' => array_values(array_unique($lines)), 'intent' => str_starts_with($intents[0], 'holiday_') ? 'holiday' : $intents[0], 'confident' => $confident, 'more' => $more];
    }

    /** @return array{title: string, text: array<int, string>, buy: ?string} */
    public static function refusal(string $kind, string $lang): array
    {
        $r = self::data()['replies'] ?? [];
        if ($kind === 'injection') {
            return ['title' => $r['injection'][$lang][0], 'text' => [], 'buy' => null];
        }
        $text = [$r['oos'][$lang][1]];
        if ($kind === 'oos_joke') {
            $text = $r['joke'][$lang];
        }
        $buy = in_array($kind, ['oos_travel', 'oos_personal', 'oos_gadgets', 'oos_leisure'], true) ? $r['oos_buy'][$lang] : null;

        return ['title' => $r['oos'][$lang][0], 'text' => $text, 'buy' => $buy];
    }

    public static function forget(): void
    {
        self::$data = null;
        self::$phrases = null;
    }
}
