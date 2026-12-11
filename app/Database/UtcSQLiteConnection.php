<?php

namespace App\Database;

use DateTimeInterface;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Support\Carbon;

/**
 * Times are stored as UTC text. A date object bound into a query may be in the
 * user's zone (UserTime), so it is turned into UTC before it is written as text.
 * Date-only columns are compared with Y-m-d strings (UserTime::today()), which
 * pass through unchanged.
 */
class UtcSQLiteConnection extends SQLiteConnection
{
    public function prepareBindings(array $bindings)
    {
        foreach ($bindings as $key => $value) {
            if ($value instanceof DateTimeInterface && $value->getOffset() !== 0) {
                $bindings[$key] = Carbon::instance($value)->setTimezone('UTC');
            }
        }

        return parent::prepareBindings($bindings);
    }
}
