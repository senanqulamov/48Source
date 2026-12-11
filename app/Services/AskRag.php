<?php

namespace App\Services;

use App\Models\AssistantMessage;
use App\Models\User;
use App\Support\AskVocabulary;

/**
 * The retrieval step of Ask 48Source: when the rules have no answer, the question is looked up in everything this
 * person may read, and the answer is built from what is found. No language model: the answer is the handbook topic
 * or the record found, shown the way a direct question for it would be, or a question back with the closest ones.
 *
 * Retrieval
 *   - Words of the question, without the small words that carry no subject, each widened with the words that may
 *     stand for it (AskVocabulary::expand(): the site word, its endings, the synonyms and English gloss of the general
 *     Azerbaijani vocabulary). A word counts once, whichever of its forms is found.
 *   - The handbook of the person's role in the language of the question (AskService::documents()), and the records
 *     of the person's scope (AskKnowledge::searchRecords(): the record_fts table of the knowledge database). Every
 *     record found is checked live again before it is shown.
 *   - A word found in few places weighs more (inverse document frequency); the score of a candidate is the share of the
 *     question's weight it holds, its title counting a little more.
 * Intent
 *   "how, where, necə, как" leans to the handbook; "which, who, status, hansı, кто, nömrəsi" to the records.
 * Context
 *   A short follow-up ("bəs fakturalar?", "who won it?", "а просроченные?") keeps the words and the document number of
 *   the previous question of the open conversation, at half weight.
 * Decision
 *   One clear candidate (score at least SURE, ahead of the next by MARGIN): its answer. Close candidates above ASK: a
 *   question back with them. Otherwise nothing, and the helper says it is not sure, as before.
 */
final class AskRag
{
    /** The limits of the decision (shares of the question's weight). */
    public const SURE = 0.72;

    public const MARGIN = 0.12;

    public const ASK = 0.45;

    private const HOW = ['how', 'where', 'nece', 'necə', 'harada', 'harda', 'hara', 'как', 'где', 'куда', 'qaydasi', 'qaydası', 'steps', 'addim', 'addım', 'can i', 'olar', 'bilerem', 'bilərəm', 'можно', 'what is', 'what does', 'nedir', 'nədir', 'что такое', 'что значит'];

    private const DATA = ['which', 'who', 'whose', 'status', 'number', 'when', 'is it', 'did we', 'has it', 'my', 'hansi', 'hansı', 'kim', 'kimin', 'statusu', 'nomresi', 'nömrəsi', 'ne vaxt', 'nə vaxt', 'menim', 'mənim',
        'какой', 'какая', 'какие', 'который', 'кто', 'чей', 'чья', 'статус', 'номер', 'когда', 'мой', 'моя', 'мои'];

    private const FOLLOW = ['bes', 'bəs', 've', 'və', 'onu', 'onun', 'ona', 'and', 'what about', 'it', 'its', 'them', 'a ', 'а', 'и', 'его', 'её', 'ее', 'их', 'он', 'она', 'они'];

    /** @var array<string,array> handbook words by role and language */
    private static array $books = [];

    public static function enabled(): bool
    {
        return (bool) config('services.assistant.rag', true);
    }

    public static function forget(): void
    {
        self::$books = [];
    }

    /** The answer found by retrieval, or null when nothing is clear enough to give or to ask about. */
    public function answer(User $user, string $question, string $lang, AskService $svc): ?array
    {
        if (! self::enabled()) {
            return null;
        }
        $groups = $this->groups($question, $lang, 1.0);
        if (! $groups) {
            return null;
        }
        $folded = ' '.AskVocabulary::fold($question).' ';
        // A short follow-up keeps the subject of the question before it.
        if (count($groups) <= 2 || $this->follows($folded)) {
            $prev = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', now()->subMinutes(max(1, (int) config('services.assistant.context_minutes', 60))))->latest('id')->first();
            if ($prev && $prev->question !== $question) {
                $have = array_merge(...array_column($groups, 'alts'));
                foreach ($this->groups((string) $prev->question.' '.$this->numberIn($prev->answer ?? []), (string) ($prev->lang ?: $lang), 0.5) as $g) {
                    if (! array_intersect($g['alts'], $have)) {
                        $groups[] = $g;
                    }
                }
            }
        }
        $how = $this->has($folded, self::HOW);
        $data = $this->has($folded, self::DATA) || preg_match('~[a-z]{2,4}-\d~', $folded);

        $cands = array_merge($this->handbook($user, $lang, $groups, $svc), $this->records($user, $groups));
        foreach ($cands as &$c) {
            $c['score'] += ($c['kind'] === 'help' ? ($how ? 0.06 : 0) - ($data && ! $how ? 0.06 : 0) : ($data ? 0.06 : 0) - ($how && ! $data ? 0.06 : 0));
        }
        unset($c);
        usort($cands, fn ($a, $b) => $b['score'] <=> $a['score']);
        $best = $cands[0] ?? null;
        if (! $best || $best['score'] < self::ASK) {
            return null;
        }
        $next = $cands[1]['score'] ?? 0.0;
        $trace = ['best' => $best['id'], 'score' => round($best['score'], 3), 'next' => round($next, 3), 'how' => $how, 'data' => (bool) $data];
        if ($best['score'] >= self::SURE && $best['score'] - $next >= self::MARGIN) {
            $a = $best['kind'] === 'help' ? $svc->topicAnswer($user, $best['id'], $lang) : $svc->recordCard($user, $best['id'], $lang);
            if ($a) {
                $a['route'] = 'rag';
                $a['confident'] = true;
                $a['ctx'] = array_merge($a['ctx'] ?? [], ['rag' => $trace]);

                return $a;
            }
        }
        // Close ones: a question back with them, records by their number and name, topics by their title.
        $a = ['lang' => $lang, 'kind' => 'clarify', 'topic' => null, 'confident' => false, 'title' => $svc->phrase('Did you mean one of these?', $lang),
            'text' => [$svc->phrase('I am not certain I understood the question. Pick the topic you mean, or ask in other words.', $lang)],
            'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'choices' => [], 'route' => 'rag'];
        foreach ($cands as $c) {
            if ($c['score'] < self::ASK || $c['score'] < $best['score'] - 0.2 || count($a['more']) >= 4) {
                continue;
            }
            if ($c['kind'] === 'help') {
                $a['more'][] = $c['title'];
                $a['choices'][] = $c['id'];
            } elseif ($rec = app(AskKnowledge::class)->record($user, $c['id'])) {
                $a['more'][] = $rec['key'].($rec['name'] !== '' && $rec['name'] !== $rec['key'] ? ' - '.$rec['name'] : '');
            }
        }
        $a['more'] = array_values(array_unique($a['more']));
        if (count($a['more']) < 2) {
            return null;
        }
        $a['ctx'] = ['rag' => $trace];

        return $a;
    }

    /**
     * The words of a question that carry its subject, each with the words that may stand for it.
     *
     * @return array<int,array{alts:array<int,string>,w:float,num:bool}>
     */
    private function groups(string $text, string $lang, float $weight): array
    {
        $out = [];
        preg_match_all('~[A-Za-z]{2,4}-[A-Za-z0-9]+(?:-[A-Za-z0-9]+)*|[\pL]+|\d{2,}~u', $text, $m);
        foreach ($m[0] as $tok) {
            $num = (bool) preg_match('~\d~', $tok);
            // "RFQ-nin": a word with an Azerbaijani ending after a hyphen, not a number.
            if (! $num && str_contains($tok, '-')) {
                $tok = explode('-', $tok)[0];
            }
            $f = AskVocabulary::fold($tok);
            $stem = $lang === 'az' && ! $num ? AskVocabulary::azStem($f) : $f;
            if (! $num && (mb_strlen($f) < 2 || AskVocabulary::stopword($f, $lang) || AskVocabulary::stopword($stem, $lang) || ($lang !== 'en' && AskVocabulary::stopword($f, 'en')))) {
                continue;
            }
            $alts = $num ? [$f] : AskVocabulary::expand($f, $lang);
            $out[implode('|', $alts)] = ['alts' => $alts, 'w' => $weight, 'num' => $num];
        }

        return array_values($out);
    }

    private function follows(string $folded): bool
    {
        foreach (self::FOLLOW as $f) {
            if (str_starts_with($folded, ' '.AskVocabulary::fold($f).' ')) {
                return true;
            }
        }

        return (bool) preg_match('~\b(it|its|them|onu|onun|его|её|ее|их)\b~u', $folded);
    }

    private function has(string $folded, array $words): bool
    {
        foreach ($words as $w) {
            if (str_contains($folded, ' '.AskVocabulary::fold($w).' ') || str_contains($folded, ' '.AskVocabulary::fold($w).'?')) {
                return true;
            }
        }

        return false;
    }

    /** A document number the previous answer was about. */
    private function numberIn(array $answer): string
    {
        $text = (string) ($answer['title'] ?? '');

        return preg_match('~\b[A-Z]{2,4}-[A-Z0-9]+(?:-[A-Z0-9]+)*\b~', $text, $m) && preg_match('~\d~', $m[0]) ? $m[0] : '';
    }

    /** Whether one of the forms of a word is in a text of words (" a b c "): a whole word, or the start of one. */
    private static function in(string $hay, array $alts): bool
    {
        foreach ($alts as $a) {
            if (str_contains($hay, ' '.$a.(mb_strlen($a) >= 4 ? '' : ' '))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Topics of the person's handbook, scored.
     *
     * @return array<int,array{kind:string,id:string,title:string,score:float}>
     */
    private function handbook(User $user, string $lang, array $groups, AskService $svc): array
    {
        $key = $user->role.':'.$lang;
        self::$books[$key] ??= array_map(fn ($d) => ['title' => (string) $d['title'], 'show' => (string) ($d['show'] ?? $d['title']),
            't' => ' '.implode(' ', preg_split('~[^\pL\pN]+~u', AskVocabulary::fold((string) $d['title']), -1, PREG_SPLIT_NO_EMPTY)).' ',
            'b' => ' '.implode(' ', preg_split('~[^\pL\pN]+~u', AskVocabulary::fold($d['title'].' '.$d['body']), -1, PREG_SPLIT_NO_EMPTY)).' '], $svc->documents($user, $lang));
        $docs = self::$books[$key];
        $n = max(1, count($docs));
        $weights = [];
        foreach ($groups as $i => $g) {
            $df = 0;
            foreach ($docs as $d) {
                $df += (int) self::in($d['b'], $g['alts']);
            }
            $weights[$i] = $df === 0 ? 0.0 : $g['w'] * log(1 + $n / $df);
        }
        // A word nowhere in the handbook still counts against every topic: half of an average word.
        $total = array_sum($weights) + 0.5 * count(array_filter($weights, fn ($w) => $w === 0.0)) * (array_sum($weights) / max(1, count(array_filter($weights))));
        if ($total <= 0) {
            return [];
        }
        $out = [];
        foreach ($docs as $id => $d) {
            $s = 0.0;
            foreach ($groups as $i => $g) {
                if ($weights[$i] > 0 && self::in($d['b'], $g['alts'])) {
                    $s += $weights[$i] * (self::in($d['t'], $g['alts']) ? 1.0 : 0.85);
                }
            }
            if ($s > 0) {
                $out[] = ['kind' => 'help', 'id' => (string) $id, 'title' => $d['show'] !== '' ? $d['title'] : $d['title'], 'score' => $s / $total];
            }
        }
        usort($out, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_slice($out, 0, 8);
    }

    /**
     * Records of the person's scope, scored.
     *
     * @return array<int,array{kind:string,id:string,title:string,score:float}>
     */
    private function records(User $user, array $groups): array
    {
        $k = app(AskKnowledge::class);
        $terms = [];
        $weights = [];
        $all = 0;
        foreach ($groups as $i => $g) {
            $q = implode(' OR ', array_map(fn ($a) => '"'.str_replace('"', '', $a).'"'.(mb_strlen($a) >= 4 && ! $g['num'] ? '*' : ''), $g['alts']));
            [$df, $all] = $k->countRecords($user, $q);
            $weights[$i] = $df === 0 ? 0.0 : $g['w'] * log(1 + max(1, $all) / $df) * ($g['num'] ? 2.0 : 1.0);
            if ($df > 0) {
                $terms[] = '('.$q.')';
            }
        }
        if (! $terms || $all === 0) {
            return [];
        }
        $total = array_sum($weights) + 0.5 * count(array_filter($weights, fn ($w) => $w === 0.0)) * (array_sum($weights) / max(1, count(array_filter($weights))));
        $out = [];
        foreach ($k->searchRecords($user, implode(' OR ', $terms), 60) as $rk => [$kind, $body]) {
            $hay = ' '.$body.' ';
            $kindHay = ' '.$kind.' ';
            $s = 0.0;
            $named = false;
            foreach ($groups as $i => $g) {
                if ($weights[$i] > 0 && self::in($hay, $g['alts'])) {
                    $s += $weights[$i];
                    $named = $named || self::in($kindHay, $g['alts']);
                }
            }
            // The kind of document the question names ("RFQ-nin nömrəsi", "the invoice for …") is the kind wanted.
            $s *= $named ? 1.0 : 0.9;
            $out[] = ['kind' => 'record', 'id' => (string) $rk, 'title' => (string) $rk, 'score' => $s / $total];
        }
        usort($out, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_slice($out, 0, 8);
    }
}
