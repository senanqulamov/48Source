<?php

namespace App\Support;

use App\Services\AskTalk;

/**
 * Answer templates (resources/assistant/templates.json): sentences with named slots that the helper fills from figures
 * it has computed. A wording is used only when every slot it names is known; of those, the wordings that use the most
 * slots win, and one of them is picked at random (the first in tests). Nothing is ever printed with a gap.
 */
final class AskTemplates
{
    private static ?array $all = null;

    public static function all(): array
    {
        return self::$all ??= json_decode((string) file_get_contents(resource_path('assistant/templates.json')), true) ?: [];
    }

    public static function forget(): void
    {
        self::$all = null;
    }

    /** The filled sentence, or null when no wording of $key in $lang has all its slots. */
    public static function fill(string $key, string $lang, array $slots): ?string
    {
        $variants = self::all()['fill'][$key][$lang] ?? self::all()['fill'][$key]['en'] ?? [];
        $best = [];
        $most = -1;
        foreach ($variants as $v) {
            preg_match_all('~\{\??([a-z_]+)(?:@[a-z]+)?(?::[^}]*)?\}~', $v, $m);
            $need = array_unique($m[1]);
            if (array_diff($need, array_keys($slots))) {
                continue;
            }
            if (count($need) > $most) {
                [$best, $most] = [[$v], count($need)];
            } elseif (count($need) === $most) {
                $best[] = $v;
            }
        }
        if (! $best) {
            return null;
        }

        // {n@dat}: the value with its Azerbaijani ending ("10-a", "20-yə"), see AzGrammar.
        return preg_replace_callback('~\{(\?)?([a-z_]+)(?:@([a-z]+))?(?::([^}]*))?\}~', function ($m) use ($slots, $lang) {
            if ($m[1] === '?') {
                return '';
            }
            $value = $slots[$m[2]];
            if (($m[3] ?? '') !== '') {
                return $lang === 'az' ? AzGrammar::with($value, $m[3]) : (string) $value;
            }
            $m[3] = $m[4] ?? '';
            if (($m[3] ?? '') === '') {
                return (string) $value;
            }

            return self::plural((int) $value, explode('|', $m[3]), $lang);
        }, AskTalk::one($best));
    }

    /** English: one|other. Russian: one|few|many (1 заказ, 2 заказа, 5 заказов, 21 заказ). */
    public static function plural(int $n, array $forms, string $lang): string
    {
        if (count($forms) < 3 || $lang !== 'ru') {
            return $n === 1 ? $forms[0] : ($forms[1] ?? $forms[0]);
        }
        $n = abs($n);
        $mod10 = $n % 10;
        $mod100 = $n % 100;

        return match (true) {
            $mod10 === 1 && $mod100 !== 11 => $forms[0],
            $mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14) => $forms[1],
            default => $forms[2],
        };
    }

    /** How answers of each kind are laid out, for the language model's brief. */
    public static function shapes(): array
    {
        return self::all()['shapes'] ?? [];
    }
}
