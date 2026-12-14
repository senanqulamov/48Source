<?php

namespace App\Inspector;

use Illuminate\Support\Facades\DB;

/**
 * Small SQL dialect helper so the Inspector checks, written once, run on both
 * SQLite (used by the tests) and MySQL/MariaDB (production). The checks are
 * built as SQL strings, and a few constructs the two engines spell differently
 * - integer division, string joining, null-safe comparison, "today" - are built
 * here instead of inline, so each check stays engine-neutral.
 */
final class Dialect
{
    /** Is the active connection MySQL or MariaDB? */
    public static function isMysql(): bool
    {
        return in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    }

    /**
     * Integer division that floors the result. SQLite's "/" already floors two
     * integers; MySQL's "/" returns a decimal, so it needs DIV. Written for
     * operands that are zero or more, which is every amount the checks divide.
     */
    public static function intDiv(string $expr, int $by): string
    {
        return self::isMysql() ? "(($expr) DIV $by)" : "(($expr) / $by)";
    }

    /**
     * Join parts into one string. Any NULL part makes the whole NULL on both
     * engines, as SQLite's "||" does.
     */
    public static function concat(string ...$parts): string
    {
        if (self::isMysql()) {
            return 'CONCAT('.implode(', ', $parts).')';
        }

        return '('.implode(' || ', $parts).')';
    }

    /** True when the two expressions differ, treating NULL as a value. */
    public static function distinct(string $a, string $b): string
    {
        return self::isMysql() ? "NOT (($a) <=> ($b))" : "(($a) IS NOT ($b))";
    }

    /** True when the two expressions are equal, treating NULL as a value. */
    public static function same(string $a, string $b): string
    {
        return self::isMysql() ? "(($a) <=> ($b))" : "(($a) IS ($b))";
    }

    /** The larger of two expressions (the scalar function, not the aggregate). */
    public static function greatest(string $a, string $b): string
    {
        return self::isMysql() ? "GREATEST($a, $b)" : "max($a, $b)";
    }

    /** Today's date, no time. */
    public static function today(): string
    {
        return self::isMysql() ? 'CURDATE()' : "date('now')";
    }

    /** Today plus a number of days, as a date. */
    public static function todayPlus(int $days): string
    {
        return self::isMysql() ? "(CURDATE() + INTERVAL $days DAY)" : "date('now', '+$days day')";
    }

    /** The current date and time. */
    public static function now(): string
    {
        return self::isMysql() ? 'NOW()' : "datetime('now')";
    }
}
