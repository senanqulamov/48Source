<?php

namespace App\Support;

use App\Services\AskService;

/**
 * Azerbaijani or English, for text in Latin letters without ə, ı, ö, ü, ş, ç, ğ: "basqa neler vacibdir?" is
 * Azerbaijani, "what else is important?" is English.
 *
 * A naive Bayes classifier over character n-grams (1 to 4) of the folded text, trained by
 * tools/assistant/train_langid.py on the handbook, the interface, the conversation lexicon, training questions and
 * the local Azerbaijani corpus, all folded, so it knows Azerbaijani typed without its letters. The model is
 * resources/assistant/langid.php: for each n-gram, how much more often it comes in Azerbaijani than in English.
 *
 * guess() decides only when the text is long enough and the margin passes the limit set by cross-validation;
 * otherwise it returns null and the caller uses the language of the conversation, then the interface language.
 */
final class AskLanguage
{
    /** Fewer letters than this is too little to tell ("ok", "hi"). */
    private const MIN_LETTERS = 6;

    private static ?array $model = null;

    private static function model(): array
    {
        return self::$model ??= require resource_path('assistant/langid.php');
    }

    /** The average log-likelihood ratio per n-gram: above zero Azerbaijani, below zero English. */
    public static function margin(string $text): float
    {
        $m = self::model();
        $sum = 0.0;
        $n = 0;
        preg_match_all('~[\pL]+~u', AskService::fold($text), $words);
        foreach ($words[0] as $w) {
            $p = ' '.$w.' ';
            $len = mb_strlen($p);
            foreach ($m['n'] as $size) {
                for ($i = 0; $i + $size <= $len; $i++) {
                    $g = mb_substr($p, $i, $size);
                    $sum += $m['llr'][$g] ?? 0.0;
                    $n++;
                }
            }
        }

        return $n ? $sum / $n : 0.0;
    }

    /** 'az', 'en', or null when the text is too short or the margin too small to say. */
    public static function guess(string $text): ?string
    {
        $letters = mb_strlen((string) preg_replace('~[^\pL]+~u', '', $text));
        if ($letters < self::MIN_LETTERS) {
            return null;
        }
        $m = self::model();
        $margin = self::margin($text);
        // A short text decides less: it has its own, stricter limit.
        if (abs($margin) < ($letters < ($m['short'] ?? 0) ? $m['limit_short'] : $m['limit'])) {
            return null;
        }

        return $margin > 0 ? 'az' : 'en';
    }
}
