<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * The time zone of the person using the site.
 *
 * The database, the scheduler and config('app.timezone') stay on UTC. What
 * follows the person is the meaning of "now" and "today" and how stored times
 * are shown: model dates are turned into this zone when read (LocalTimes) and
 * back into UTC when written or bound into a query (UtcSQLiteConnection).
 *
 * Outside a web request (scheduler, seeders, artisan) the zone is UTC unless a
 * caller sets one, so stored strings keep the meaning they have always had.
 */
final class UserTime
{
    /** Used when the browser has not reported a zone yet. */
    public const FALLBACK = 'Asia/Baku';

    private const KEY = 'user.timezone';

    public static function tz(): string
    {
        return app()->bound(self::KEY) ? app(self::KEY) : 'UTC';
    }

    public static function set(?string $tz): void
    {
        app()->instance(self::KEY, self::valid($tz) ? $tz : 'UTC');
    }

    public static function forget(): void
    {
        app()->forgetInstance(self::KEY);
    }

    /** Whether a zone has been chosen for this request (web request or a caller). */
    public static function chosen(): bool
    {
        return app()->bound(self::KEY);
    }

    public static function valid(?string $tz): bool
    {
        static $known;
        $known ??= array_flip(DateTimeZone::listIdentifiers());

        return is_string($tz) && ($tz === 'UTC' || isset($known[$tz]));
    }

    /** The zone a user's dates are shown in: theirs when known, otherwise the fallback. */
    public static function of(?User $user): string
    {
        $tz = $user?->timezone;

        return self::valid($tz) ? $tz : (string) config('app.user_timezone', self::FALLBACK);
    }

    /** Use the user's zone for the rest of this request unless one is already chosen. */
    public static function adopt(?User $user): void
    {
        if (! self::chosen()) {
            self::set(self::of($user));
        }
    }

    /** Run $fn with a zone, then put the previous one back. */
    public static function with(string $tz, callable $fn): mixed
    {
        $had = self::chosen() ? self::tz() : null;
        self::set($tz);
        try {
            return $fn();
        } finally {
            $had === null ? self::forget() : self::set($had);
        }
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::tz());
    }

    /** The local calendar day, Y-m-d. Compare date-only columns (due_on, ends_on…) with this. */
    public static function today(): string
    {
        return self::now()->toDateString();
    }

    /**
     * The local calendar day of a moment or of a date-only value, Y-m-d.
     * A value at exactly midnight in its own zone is a calendar day (due_on,
     * ends_on…) and keeps the day it names; any other moment is turned into the
     * user's zone first.
     */
    public static function day(DateTimeInterface|string|null $at): ?string
    {
        if ($at === null || $at === '') {
            return null;
        }
        if (is_string($at)) {
            if (preg_match('/^(\d{4}-\d{2}-\d{2})(?:[ T]00:00(?::00)?)?$/', $at, $m)) {
                return $m[1];
            }
            $at = CarbonImmutable::parse($at, 'UTC');
        }
        if ($at->format('H:i:s') === '00:00:00') {
            return $at->format('Y-m-d');
        }

        return CarbonImmutable::instance($at)->setTimezone(self::tz())->format('Y-m-d');
    }

    /**
     * Any stored date value in the user's zone. A Y-m-d day (or a value at
     * midnight in another zone) is that calendar day; a stored time string is UTC.
     */
    public static function read(DateTimeInterface|string|int|null $at): ?CarbonImmutable
    {
        if ($at === null || $at === '') {
            return null;
        }
        $tz = self::tz();
        if ($at instanceof DateTimeInterface) {
            $c = CarbonImmutable::instance($at);
            if ($c->getTimezone()->getName() === $tz) {
                return $c;
            }

            return $c->format('H:i:s') === '00:00:00' ? CarbonImmutable::parse($c->format('Y-m-d'), $tz) : $c->setTimezone($tz);
        }
        $s = (string) $at;
        if (preg_match('/^\d{4}-\d{2}-\d{2}(?:[ T]00:00(?::00)?)?$/', $s)) {
            return CarbonImmutable::parse(substr($s, 0, 10), $tz);
        }

        return CarbonImmutable::parse($s, 'UTC')->setTimezone($tz);
    }

    /** Whole calendar days from the user's today to a day: 3 = in three days, -2 = two days ago. */
    public static function daysFromToday(DateTimeInterface|string|null $at): int
    {
        $day = self::day($at);

        return $day === null ? 0 : (int) CarbonImmutable::parse(self::today(), 'UTC')->diffInDays(CarbonImmutable::parse($day, 'UTC'), false);
    }

    /** A moment shown in the user's zone. */
    public static function local(DateTimeInterface|string|null $at): ?CarbonImmutable
    {
        if ($at === null || $at === '') {
            return null;
        }

        return ($at instanceof DateTimeInterface ? CarbonImmutable::instance($at) : CarbonImmutable::parse($at, 'UTC'))->setTimezone(self::tz());
    }

    public static function show(DateTimeInterface|string|null $at, string $format = 'j M Y, H:i'): string
    {
        return self::local($at)?->format($format) ?? '';
    }

    /** A value typed into a datetime-local or date field: it means the user's own clock. */
    public static function input(?string $value): ?CarbonImmutable
    {
        $value = trim((string) $value);

        return $value === '' ? null : CarbonImmutable::parse($value, self::tz());
    }

    /** Whether a string is an HTML datetime-local value (no offset, a "T" between day and time). */
    public static function isFieldValue(string $value): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/', $value);
    }

    /** Offset of the user's zone from UTC, e.g. "+04:00", for SQLite datetime() modifiers. */
    public static function offset(): string
    {
        return self::now()->format('P');
    }

    /** The offset in seconds, for SQLite: datetime(paid_at, '+14400 seconds'). */
    public static function sqliteShift(): string
    {
        $s = self::now()->getOffset();

        return ($s >= 0 ? '+' : '').$s.' seconds';
    }
}
