<?php

namespace App\Models\Concerns;

use App\Support\UserTime;
use DateTimeInterface;
use Illuminate\Support\Facades\Date;

/**
 * Stored times are UTC; this shows them in the zone of the person using the site
 * and writes them back as UTC.
 *
 * - datetime columns: read as UTC, turned into UserTime::tz(); written as UTC.
 * - date-only columns (due_on, ends_on…): a calendar day, never shifted. They are
 *   read as midnight of that day in the user's zone, so "is it past?" uses the
 *   user's own today.
 * - A value typed into a datetime-local field ("2026-12-20T17:00") means the
 *   user's clock; any other string keeps its old meaning, UTC.
 */
trait LocalTimes
{
    protected function asDateTime($value)
    {
        $at = parent::asDateTime($value);
        $tz = UserTime::tz();

        return $at->getTimezone()->getName() === $tz ? $at : $at->copy()->setTimezone($tz);
    }

    protected function asDate($value)
    {
        $day = $value instanceof DateTimeInterface ? $value->format('Y-m-d') : parent::asDateTime($value)->format('Y-m-d');

        return Date::createFromFormat('!Y-m-d', $day, UserTime::tz());
    }

    public function fromDateTime($value)
    {
        if (empty($value)) {
            return $value;
        }
        if (is_string($value) && UserTime::isFieldValue($value)) {
            $value = UserTime::input($value);
        }

        return parent::asDateTime($value)->copy()->setTimezone('UTC')->format($this->getDateFormat());
    }

    public function setAttribute($key, $value)
    {
        // A calendar day keeps the day it names in its own zone.
        if ($value instanceof DateTimeInterface && $this->hasCast($key, ['date', 'immutable_date'])) {
            $value = $value->format('Y-m-d');
        }

        return parent::setAttribute($key, $value);
    }

    /** JSON keeps the local offset, so a date-only value does not slip to the day before. */
    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d\TH:i:s.vP');
    }
}
