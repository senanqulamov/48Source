<?php

namespace App\Support;

/**
 * Azerbaijani endings after numbers, names and words, by vowel harmony: "5-ə", "10-a", "20-yə", "3-cü", "Aysələ".
 *
 * A number takes the ending of the way it is said: 10 is "on", so "10-a" and "10-dan"; 20 is "iyirmi", so "20-yə".
 * A number, a date or a document code is joined with a hyphen ("PO-2026-0012-yə"); a word or a name is joined directly.
 *
 * Cases: dat (to: -a/-ə, -ya/-yə), loc (in: -da/-də), abl (from: -dan/-dən), gen (of: -ın/-in/-un/-ün, -nın…),
 * acc (the: -ı/-i/-u/-ü, -nı…), ord (ordinal after a number: -cı/-ci/-cu/-cü), with (-la/-lə, -yla/-ylə).
 */
final class AzGrammar
{
    private const UNITS = [1 => 'bir', 2 => 'iki', 3 => 'üç', 4 => 'dörd', 5 => 'beş', 6 => 'altı', 7 => 'yeddi', 8 => 'səkkiz', 9 => 'doqquz'];

    private const TENS = [1 => 'on', 2 => 'iyirmi', 3 => 'otuz', 4 => 'qırx', 5 => 'əlli', 6 => 'altmış', 7 => 'yetmiş', 8 => 'səksən', 9 => 'doxsan'];

    private const BACK = ['a', 'ı', 'o', 'u'];

    private const VOWELS = ['a', 'ı', 'o', 'u', 'e', 'ə', 'i', 'ö', 'ü'];

    /** The word a number ends with when it is said: 2026 -> "altı", 40 -> "qırx", 300 -> "yüz", 4000 -> "min". */
    public static function spoken(int|string $number): string
    {
        $n = (int) preg_replace('~\D~', '', (string) $number);
        if ($n === 0) {
            return 'sıfır';
        }
        foreach ([1_000_000_000 => 'milyard', 1_000_000 => 'milyon', 1000 => 'min', 100 => 'yüz'] as $size => $word) {
            if ($n % $size === 0) {
                return $word;
            }
        }
        if ($n % 10 !== 0) {
            return self::UNITS[$n % 10];
        }

        return self::TENS[intdiv($n % 100, 10)];
    }

    /** The word or number with its ending: "10" + dat = "10-a", "Aysel" + dat = "Aysələ". */
    public static function with(int|string $word, string $case): string
    {
        $text = (string) $word;
        $numeric = (bool) preg_match('~\d$~u', $text);
        // A code such as "PO-2026-0012" ends in its number; an abbreviation ("RFQ") is said by its letters: not handled.
        $base = $numeric ? self::spoken(preg_replace('~^.*?(\d[\d\s.,]*)$~u', '$1', $text)) : mb_strtolower($text);

        return $text.($numeric ? '-' : '').self::ending($base, $case);
    }

    /** The ending alone, for a word as it is said. */
    public static function ending(string $said, string $case): string
    {
        $letters = mb_str_split(mb_strtolower($said));
        $last = null;
        foreach (array_reverse($letters) as $ch) {
            if (in_array($ch, self::VOWELS, true)) {
                $last = $ch;
                break;
            }
        }
        $last ??= 'e';
        $endsInVowel = in_array(end($letters), self::VOWELS, true);
        $back = in_array($last, self::BACK, true);
        $two = $back ? 'a' : 'ə';
        $four = match ($last) {
            'a', 'ı' => 'ı',
            'o', 'u' => 'u',
            'ö', 'ü' => 'ü',
            default => 'i',
        };

        return match ($case) {
            'dat' => ($endsInVowel ? 'y' : '').$two,
            'loc' => 'd'.$two,
            'abl' => 'd'.$two.'n',
            'gen' => ($endsInVowel ? 'n' : '').$four.'n',
            'acc' => ($endsInVowel ? 'n' : '').$four,
            'ord' => 'c'.$four,
            'with' => ($endsInVowel ? 'y' : '').'l'.$two,
            default => throw new \InvalidArgumentException("Unknown case: $case"),
        };
    }
}
