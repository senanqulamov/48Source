<?php

namespace App\Support;

/** Tax arithmetic in whole cents and basis points. No floating point. */
final class Tax
{
    /** Tax on a net amount, rounded half up to the cent. 1800 basis points = 18%. */
    public static function of(int $netCents, int $rateBp): int
    {
        if ($netCents <= 0 || $rateBp <= 0) {
            return 0;
        }

        return intdiv($netCents * $rateBp + 5000, 10000);
    }

    /** 1800 -> "18%", 750 -> "7.5%". */
    public static function percent(int $rateBp): string
    {
        $whole = intdiv($rateBp, 100);
        $rest = $rateBp % 100;

        return $rest === 0 ? "{$whole}%" : $whole.'.'.rtrim(str_pad((string) $rest, 2, '0', STR_PAD_LEFT), '0').'%';
    }

    /** "18", "7.5" or "7,5" -> basis points. Null when it is not a percentage between 0 and 100. */
    public static function parsePercent(?string $text): ?int
    {
        $text = str_replace([',', '%', ' '], ['.', '', ''], trim((string) $text));
        if (! preg_match('/^\d{1,3}(\.\d{1,2})?$/', $text)) {
            return null;
        }
        [$whole, $rest] = array_pad(explode('.', $text), 2, '');
        $bp = (int) $whole * 100 + (int) str_pad($rest, 2, '0');

        return $bp <= 10000 ? $bp : null;
    }
}
