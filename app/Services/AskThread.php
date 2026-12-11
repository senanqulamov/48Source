<?php

namespace App\Services;

use App\Models\AssistantMessage;
use App\Models\User;
use App\Support\AskLexicon;

/**
 * Part B Step 9: follow-up questions about a process, read with the conversation before them.
 *
 * "bəs sonra?", "and who approves it?", "а что потом делает поставщик?", "rədd etsəm nə olur?" name no process: the
 * process is the one of the last answers (services.assistant.context_minutes, at most five turns back; a question
 * back, a limit or "not found" in between are skipped, any other answer ends the search). The step is chosen from the
 * handbook's own data of that process only (who does each step, what each step does); nothing is guessed. When the
 * words name a thing outside that process, nothing is done here and the question is answered as it stands.
 */
trait AskThread
{
    /** Words that name a role in a question, by the handbook's actor names. */
    private const THREAD_ACTORS = [
        'supplier' => '(suppliers?|vendors?|techizatci\w*|tedarukcu\w*|поставщик\w*)',
        'buyer' => '(buyers?|purchasers?|alici\w*|satinalmaci\w*|закупщик\w*|покупател\w*)',
        'approver' => '(approvers?|manager\w*|tesdiqleyen\w*|rehber\w*|mudir\w*|утверждающ\w*|руководител\w*)',
        'admin' => '(admin\w*|administrator\w*|inzibatci\w*|администратор\w*)',
        'worker' => '(workers?|isci\w*|работник\w*|сотрудник\w*)',
    ];

    /** Objects of the lexicon that are roles: named in a question, they say who, not what. */
    private const THREAD_ROLE_OBJECTS = ['supplier', 'buyer', 'user', 'approver', 'worker'];

    private static function thread(): bool
    {
        return self::smart() && (bool) config('services.assistant.thread', true);
    }

    /** [process id, step index or null, kind of that answer] of the open conversation, or null. */
    private function threadProcess(User $user): ?array
    {
        $recent = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', self::since())->latest('id')->limit(5)->get();
        foreach ($recent as $m) {
            $ctx = $m->answer['ctx'] ?? null;
            if (is_array($ctx) && isset($ctx['proc'])) {
                return [(string) $ctx['proc'], isset($ctx['i']) ? (int) $ctx['i'] : null, (string) ($m->answer['kind'] ?? $m->kind)];
            }
            // A question back, a limit or "not found" says nothing about the subject: the answer before it still holds.
            if (! in_array($m->answer['kind'] ?? $m->kind, ['clarify', 'unknown', 'limit', 'broken', 'choose'], true)) {
                return null;
            }
        }

        return null;
    }

    /** A follow-up about the process of the conversation: the next step, who does it, or what happens on an action. */
    /** The "Then …" sentence of a step ("… Then choose Confirm delivery."), its own next action, if it has one. */
    private function thenSentence(array $docs, string $procId, int $i): ?string
    {
        $text = (string) ($docs['step:'.$procId.':'.$i]['title'] ?? '');
        foreach (preg_split('~(?<=[.!?])\s+~u', $text) as $k => $sentence) {
            if ($k > 0 && preg_match('~^(?:Then|After that|Sonra|Daha sonra|Затем|Потом|После этого)\b~u', $sentence)) {
                return $sentence;
            }
        }

        return null;
    }

    private function fromThread(User $user, string $question, string $lang): ?array
    {
        if (! self::thread() || count(self::words($question)) > 7) {
            return null;
        }
        $q = self::plain($question);
        $then = (bool) preg_match('~ (next|then|after that|afterwards|sonra|sonraki|novbeti|daha sonra|дальше|потом|затем|после этого|следующ\w*) ~u', $q);
        // "What happens after I send it?", "göndərəndən sonra nə olur?", "что происходит после отправки?": the very next step,
        // whoever does it (the system's check too).
        $happens = (bool) preg_match('~ (what happens|what comes|what will happen|what s next|whats next|ne olur|ne bas verir|ne bas verecek|ne olacaq|что (?:будет|произойд\w*|происходит|дальше)|что потом) ~u', $q)
            && preg_match('~ (after|next|then|once|when|sonra|sonraki|ardinca|после|дальше|потом|затем|когда) ~u', $q);
        $then = $then || $happens;
        $who = (bool) preg_match('~ (who|whom|kim|kime|kimdir|кто|кому) ~u', $q);
        $pronoun = (bool) preg_match('~^ (and|bes|ve|а|и|ну а) | (it|its|one|them|they|this|that|onu|onun|onlari|bunu|bunun|o|ее|её|его|их|это|него|нее|неё) ~u', $q);
        $howTo = (bool) preg_match('~ (how|where|nece|harada|haradan|как|где) ~u', $q);
        $mine = (bool) preg_match('~ (i|me|my|men|menim|mene|edim|edek|etmeliyem|я|мне|мой|моя|мои) ~u', $q);
        $f = AskLexicon::frame(self::fold($question), false, true);
        $actions = $f['a'];
        $things = array_values(array_diff($f['o'], self::THREAD_ROLE_OBJECTS));
        if (! $then && ! $who && ! ($actions && ($pronoun || ! $things)) && ! ($pronoun && $howTo)) {
            return null;
        }
        if (! ($at = $this->threadProcess($user))) {
            return null;
        }
        [$procId, $i, $kind] = $at;
        $docs = $this->index($user, $lang)['docs'];
        $proc = $docs['process:'.$procId]['data'] ?? null;
        if (! $proc) {
            return null;
        }
        $steps = [];
        foreach ($proc['steps'] as $j => $s) {
            if (isset($docs['step:'.$procId.':'.$j])) {
                $steps[$j] = $s + ['frame' => $docs['step:'.$procId.':'.$j]['frame'] ?? []];
            }
        }
        // A thing the process does not deal with ("and how do I invoice it?" after a request for quotation) is a
        // question of its own.
        $own = [];
        foreach ($steps as $s) {
            $own = array_merge($own, $s['frame']['o'] ?? []);
        }
        if (array_diff($things, $own)) {
            return null;
        }
        $named = null;
        foreach (self::THREAD_ACTORS as $actor => $re) {
            if (preg_match('~ '.$re.' ~u', $q)) {
                $named = $actor;
                break;
            }
        }
        $myActors = self::LIMIT_ACTOR[$user->role] ?? [];
        $after = $i === null ? $steps : array_filter($steps, fn ($j) => $j > $i, ARRAY_FILTER_USE_KEY);
        $acts = fn (array $s) => $actions && array_intersect($actions, $s['frame']['a'] ?? []);
        $by = fn (array $s) => $named ? $s['who'] === $named || ($named === 'approver' && $s['who'] === 'admin') : true;

        $pick = null;
        if ($happens && $i !== null && $after) {
            $pick = array_key_first($after);
        } elseif ($who) {
            // "And who approves it?": the step doing what is asked, by someone else, after this one first.
            foreach ([$after, $steps] as $pool) {
                foreach ($pool as $j => $s) {
                    if ($acts($s) && ! ($s['who'] === ($myActors[0] ?? '') && $s['mine'])) {
                        $pick ??= $j;
                    }
                }
            }
            // "Who reads it after me?": nothing named to do, so the next step of another role.
            if ($pick === null && ! $actions && ($then || $pronoun || $mine) && $i !== null) {
                foreach ($after as $j => $s) {
                    if ($s['who'] !== 'system' && $s['who'] !== ($myActors[0] ?? '')) {
                        $pick ??= $j;
                    }
                }
            }
        } elseif ($then) {
            if ($i === null) {
                return null;
            }
            // "What do I press after that?", "bəs sonra nə basım?", "а после этого что нажать?": a button of this step.
            $press = (bool) preg_match('~ (press|click|tap|button|bas|basim|basmaliyam|basmaq|klikle\w*|duyme\w*|нажать|нажимать|нажму|кликнуть|кнопк\w*) ~u', $q);
            // "Sonra hesab-fakturanı necə göndərim?": a later step doing what is named; else the next one, of the role
            // named ("sonra təchizatçılar nə edir"), or this person's own ("sonra nə edim?").
            foreach ($after as $j => $s) {
                if ($acts($s) && $by($s)) {
                    $pick ??= $j;
                }
            }
            if ($press && ! $actions) {
                $pick = null;
            }
            // "Bəs sonra onu dəyişmək olar?": an action of its own that no later step does is a question about that
            // action ("afterwards"), not about what comes next.
            if ($pick === null && $actions) {
                return null;
            }
            if ($pick === null && ! ($press && ! $actions && $this->thenSentence($docs, $procId, $i))) {
                foreach ($after as $j => $s) {
                    if ($named ? $by($s) : (! $mine || $s['mine'])) {
                        $pick ??= $j;
                    }
                }
            }
            // "Record a goods receipt … Then choose Confirm delivery." → "what do I press after that?": the step's own
            // next action, when it has one, before saying that it was the last step.
            if ($pick === null && ! $named && ($sentence = $this->thenSentence($docs, $procId, $i))) {
                $a = $this->blank($lang, 'step', $this->say('Here is how', $lang));
                $a['topic'] = 'step:'.$procId.':'.$i;
                $a['text'][] = $sentence;
                $a['ctx'] = ['proc' => $procId, 'i' => $i];

                return $a;
            }
            if ($pick === null && ! $named && ! $mine) {
                $a = $this->blank($lang, 'talk', $this->say('That was the last step.', $lang));
                $a['more'][] = $docs['process:'.$procId]['show'];
                $a['ctx'] = ['proc' => $procId, 'i' => $i];

                return $a;
            }
        } elseif (! $actions) {
            // "And how do I invoice it?": the step of this process that deals with the thing named, after this one first,
            // this person's own when they ask for themselves. "How do I start one?" after a term or a page: its step.
            if ($things) {
                foreach ([$after, $steps] as $pool) {
                    foreach ($pool as $j => $s) {
                        if (! array_diff($things, $s['frame']['o'] ?? []) && (! $mine || $s['mine'])) {
                            $pick ??= $j;
                        }
                    }
                }
            } elseif ($i !== null && $kind !== 'step') {
                $pick = $i;
            }
        } else {
            // "Rədd etsəm nə olur?", "what if they reject it?": the step of this process doing that, nearest to this one.
            $order = $steps;
            if ($i !== null) {
                uksort($order, fn ($x, $y) => [($x < $i) ? 1 : 0, abs($x - $i)] <=> [($y < $i) ? 1 : 0, abs($y - $i)]);
            }
            foreach ($order as $j => $s) {
                if ($acts($s) && $by($s)) {
                    $pick ??= $j;
                }
            }
        }
        if ($pick === null) {
            return null;
        }
        $id = 'step:'.$procId.':'.$pick;
        $a = $this->compose($user, $id, $docs[$id], $lang);
        $a['topic'] = $id;
        $a['confident'] = true;
        // Say what was taken from before, so a wrong reading is seen at once.
        $a['text'][] = $this->say('Continuing with: :name.', $lang, [':name' => $this->say($proc['name'], $lang)]);
        $a['ctx']['carried'] = 'process';

        return $a;
    }

    /** The step of a process done on a page, for a page line ("can") answer: [process id, step index] or null. */
    private function stepOfPage(User $user, string $lang, string $page, array $frame): ?array
    {
        $best = null;
        foreach ($this->index($user, $lang)['docs'] as $d) {
            if ($d['kind'] !== 'step' || ($d['data']['proc']['steps'][$d['data']['i']]['page'] ?? null) !== $page) {
                continue;
            }
            $score = count(array_intersect($frame['a'] ?? [], $d['frame']['a'] ?? [])) * 2 + count(array_intersect($frame['o'] ?? [], $d['frame']['o'] ?? []));
            if ($best === null || $score > $best[0]) {
                $best = [$score, $d['data']['proc']['id'], $d['data']['i']];
            }
        }

        return $best ? [$best[1], $best[2]] : null;
    }

    /** The step of a process that deals with the things of a term (BAFO: the auction step), this person's own first. */
    private function stepOfThing(User $user, string $lang, array $things): ?array
    {
        if (! $things) {
            return null;
        }
        $found = null;
        foreach ($this->index($user, $lang)['docs'] as $d) {
            if ($d['kind'] === 'step' && ! array_diff($things, $d['frame']['o'] ?? [])) {
                $mine = (bool) $d['data']['proc']['steps'][$d['data']['i']]['mine'];
                if ($found === null || ($mine && ! $found[2])) {
                    $found = [$d['data']['proc']['id'], $d['data']['i'], $mine];
                }
            }
        }

        return $found ? [$found[0], $found[1]] : null;
    }
}
