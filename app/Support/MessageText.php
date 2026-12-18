<?php

namespace App\Support;

use Illuminate\Support\Facades\Blade;

/** Turns the text of a message into safe HTML: links, names after @ and document numbers become what they stand for. */
final class MessageText
{
    /** @var array<string, string> */
    private static array $icons = [];

    /**
     * @param  array<string>  $names  people who can be named in this conversation
     * @param  array<string, array{0: string, 1: string}>  $refs  number => [url, icon]
     */
    public static function html(string $body, array $names = [], array $refs = [], bool $everyone = false): string
    {
        $h = e($body);
        $h = (string) preg_replace('~(?<![\w"=])(https?://[^\s<]+[^\s<.,;:!?)\]])~u', '<a class="link" href="$1" target="_blank" rel="noopener noreferrer">$1</a>', $h);
        usort($names, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        foreach ($names as $i => $name) {
            $h = str_replace('@'.e($name), "\x01{$i}\x02", $h);
        }
        foreach ($names as $i => $name) {
            $h = str_replace("\x01{$i}\x02", '<span class="at">@'.e($name).'</span>', $h);
        }
        if ($everyone) {
            $h = (string) preg_replace('~@everyone\b~iu', '<span class="at">@everyone</span>', $h);
        }
        foreach ($refs as $number => [$url, $icon]) {
            $h = (string) preg_replace('~(?<![\w/-])'.preg_quote(e($number), '~').'(?![\w-])~u', '<a class="m-ref" href="'.e($url).'" wire:navigate>'.self::icon($icon).e($number).'</a>', $h);
        }

        return $h;
    }

    /** The words somebody looked for, marked in a text. */
    public static function marked(string $body, string $query): string
    {
        $h = e(mb_strimwidth($body, 0, 400, '...'));
        $words = array_filter(preg_split('/\s+/u', trim($query)) ?: [], fn ($w) => mb_strlen($w) >= 2);
        if ($words === []) {
            return $h;
        }

        return (string) preg_replace('~('.implode('|', array_map(fn ($w) => preg_quote(e($w), '~'), $words)).')~iu', '<mark>$1</mark>', $h);
    }

    private static function icon(string $name): string
    {
        return self::$icons[$name] ??= Blade::render('<x-icon name="'.$name.'" />');
    }
}
