<?php

namespace App\Support;

use App\Models\Holiday;
use Illuminate\Support\Carbon;

/** Which days count as working days: the working week from the settings, without the days nobody works. */
final class WorkTime
{
    /** @return array<int, int> ISO day numbers, 1 Monday to 7 Sunday */
    public static function week(): array
    {
        $days = array_values(array_unique(array_filter(array_map('intval', str_split((string) Setting::get('workforce.week', '12345'))), fn ($d) => $d >= 1 && $d <= 7)));

        return $days ?: [1, 2, 3, 4, 5];
    }

    /** @return array<string, string> date (Y-m-d) => name of the day off */
    public static function holidays(Carbon $from, Carbon $to): array
    {
        $out = [];
        foreach (Holiday::whereDate('from_on', '<=', $to)->whereDate('to_on', '>=', $from)->orderBy('from_on')->get() as $h) {
            for ($d = $h->from_on->copy()->max($from->copy()->startOfDay()); $d->lte($h->to_on) && $d->lte($to); $d->addDay()) {
                $out[$d->toDateString()] = $h->name;
            }
        }

        return $out;
    }

    public static function workingDays(Carbon|string $from, Carbon|string $to): int
    {
        $from = Carbon::parse($from)->startOfDay();
        $to = Carbon::parse($to)->startOfDay();
        if ($to->lt($from) || $from->diffInDays($to) > 400) {
            return 0;
        }
        $week = self::week();
        $off = self::holidays($from, $to);
        $n = 0;
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $n += in_array($d->dayOfWeekIso, $week, true) && ! isset($off[$d->toDateString()]) ? 1 : 0;
        }

        return $n;
    }
}
