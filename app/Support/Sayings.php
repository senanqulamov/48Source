<?php

namespace App\Support;

use App\Models\User;
use App\Services\AskSemantic;
use App\Services\AskTalk;
use Illuminate\Support\Facades\Cache;

/**
 * The 300 sayings of Ask 48Source (resources/assistant/sayings.json): Azerbaijani proverbs from "Atalar sözləri" and
 * quotations from "Sitatlar və aforizmlər", chosen and reviewed by hand, each with its book and page.
 *
 * A saying is offered at a moment that suits one: back after some days, a long working session, a goodbye, a
 * frustrated message, thanks. The local semantic service (BGE-M3 + TF-IDF) picks one close to what was written; without
 * it, the occasion, the mood and the time of day decide. Either way it is a random one of the best few, and never one
 * this person saw lately.
 */
class Sayings
{
    private static ?array $items = null;

    /** Which themes suit an occasion, for the choice without the semantic service. */
    private const OCCASION = [
        'return' => ['reunion', 'partnership', 'gratitude', 'perseverance'],
        'long_session' => ['patience', 'work', 'road'],
        'bye' => ['road', 'gratitude', 'partnership'],
        'frustration' => ['patience', 'perseverance', 'careful_choice'],
        'thanks' => ['gratitude', 'partnership', 'honest_word'],
        'greet' => ['morning', 'work', 'perseverance'],
    ];

    /** @return array<int, array> */
    public static function all(): array
    {
        if (self::$items === null) {
            $file = resource_path('assistant/sayings.json');
            self::$items = is_file($file) ? (json_decode((string) file_get_contents($file), true)['items'] ?? []) : [];
        }

        return self::$items;
    }

    public static function forget(): void
    {
        self::$items = null;
        self::$folk = null;
    }

    /**
     * The character of a message, as far as its words show it.
     *
     * @return string frustrated, hurried, thankful, informal, formal or ''
     */
    public static function mood(string $text): string
    {
        $t = ' '.mb_strtolower($text).' ';

        return match (true) {
            (bool) preg_match('~!!|\?\?|bezdim|bezdir|zəhləm|zehlem|əsəb|eseb|işləmir|islemir|не работает|надоело|достало|бесит|annoying|frustrat|useless|nothing works|doesn.t work~u', $t) => 'frustrated',
            (bool) preg_match('~ (tez|təcili|tecili|asap|urgent|quick|hurry|срочно|быстро|скорее) ~u', $t) => 'hurried',
            (bool) preg_match('~(thank|təşəkkür|tesekkur|sağ ol|sag ol|спасибо|благодар)~u', $t) => 'thankful',
            (bool) preg_match('~ (sən|sen|ты|тебя|bro|qaqa|dostum|hey|yo) ~u', $t) => 'informal',
            (bool) preg_match('~ (siz|sizin|вы|вас|please|xahiş|xahis|пожалуйста) ~u', $t) => 'formal',
            default => '',
        };
    }

    /**
     * One saying for the moment, shaped for an answer, or null when there is none to give.
     *
     * @return array{id:string,kind:string,text:string,author:?string,meaning:?string,source:string,page:int,lead:string}|null
     */
    public static function pick(User $user, string $lang, string $occasion, string $text = '', string $lead = ''): ?array
    {
        // English and Russian readers get a proverb of their own language (resources/assistant/proverbs.json).
        if (in_array($lang, ['en', 'ru'], true) && ($own = self::folk($user, $lang, $occasion, $text, $lead))) {
            return $own;
        }
        $items = self::all();
        if (! $items) {
            return null;
        }
        $seenKey = 'sayings-seen:'.$user->id;
        $seen = (array) Cache::get($seenKey, []);
        $mood = self::mood($text);
        $hour = (int) now()->setTimezone(is_string($user->timezone ?? null) && $user->timezone !== '' ? $user->timezone : 'Asia/Baku')->format('G');
        $item = app(AskSemantic::class)->saying(['text' => $text, 'lang' => $lang, 'hour' => $hour, 'mood' => $mood, 'occasion' => $occasion, 'exclude' => array_values($seen)]);
        if (! $item || ! isset($item['id'])) {
            $item = self::fallback($items, $occasion, $mood, AskTalk::partOfDay($user), $seen, $text);
        }
        if (! $item) {
            return null;
        }
        Cache::put($seenKey, array_slice(array_values(array_unique(array_merge([$item['id']], $seen))), 0, 40), now()->addDays(30));

        return [
            'id' => (string) $item['id'], 'kind' => (string) $item['kind'], 'text' => (string) $item['text'], 'author' => $item['author'] ?? null,
            'meaning' => $lang === 'az' ? null : ($item['meaning'][$lang] ?? null),
            'source' => (string) $item['source'], 'page' => (int) $item['page'], 'lead' => $lead, 'lang' => 'az',
        ];
    }

    private static ?array $folk = null;

    /** A well-known English or Russian proverb for the moment (never one this person saw lately). */
    private static function folk(User $user, string $lang, string $occasion, string $text, string $lead): ?array
    {
        if (self::$folk === null) {
            $file = resource_path('assistant/proverbs.json');
            self::$folk = is_file($file) ? (json_decode((string) file_get_contents($file), true)['items'] ?? []) : [];
        }
        $items = array_values(array_filter(self::$folk, fn ($it) => ($it['lang'] ?? '') === $lang));
        if (! $items) {
            return null;
        }
        $seenKey = 'sayings-seen:'.$user->id;
        $seen = (array) Cache::get($seenKey, []);
        $item = self::fallback($items, $occasion, self::mood($text), AskTalk::partOfDay($user), $seen, $text);
        if (! $item) {
            return null;
        }
        Cache::put($seenKey, array_slice(array_values(array_unique(array_merge([$item['id']], $seen))), 0, 40), now()->addDays(30));

        return ['id' => (string) $item['id'], 'kind' => 'proverb', 'text' => (string) $item['text'], 'author' => null, 'meaning' => null,
            'source' => 'folk', 'page' => 0, 'lead' => $lead, 'lang' => $lang];
    }

    /** Without the semantic service: occasion, mood, time of day and shared words, then a random one of the best. */
    private static function fallback(array $items, string $occasion, string $mood, string $tod, array $seen, string $text): ?array
    {
        $tod = $tod === 'afternoon' ? 'day' : $tod;
        $words = array_flip(array_filter(preg_split('~[^\pL]+~u', mb_strtolower($text)) ?: [], fn ($w) => mb_strlen($w) >= 4));
        $themes = self::OCCASION[$occasion] ?? [];
        $scored = [];
        foreach ($items as $it) {
            if (in_array($it['id'], $seen, true)) {
                continue;
            }
            $times = $it['time_of_day'] ?? ['any'];
            if (! in_array('any', $times, true) && ! in_array($tod, $times, true)) {
                continue;
            }
            $s = in_array($occasion, $it['occasions'] ?? [], true) ? 3.0 : 0.0;
            $s += count(array_intersect($themes, $it['themes'] ?? [])) * 1.0;
            $s += $mood !== '' && in_array($mood, $it['moods'] ?? [], true) ? 1.0 : 0.0;
            $s += in_array($tod, $times, true) ? 0.5 : 0.0;
            foreach (preg_split('~[^\pL]+~u', mb_strtolower($it['text'].' '.($it['meaning']['en'] ?? ''))) ?: [] as $w) {
                $s += isset($words[$w]) ? 0.5 : 0.0;
            }
            if ($s > 0) {
                $scored[] = [$s, $it];
            }
        }
        if (! $scored) {
            return null;
        }
        usort($scored, fn ($a, $b) => $b[0] <=> $a[0]);
        // When some sayings are made for the moment (a goodbye, a thank-you), the choice is among those only.
        if ($scored[0][0] >= 3.0) {
            $scored = array_values(array_filter($scored, fn ($p) => $p[0] >= 3.0));
        }
        $top = array_slice($scored, 0, 8);

        return app()->environment('testing') ? $top[0][1] : $top[array_rand($top)][1];
    }
}
