<?php

namespace App\Models\Concerns;

use App\Support\Units;

/**
 * A line counted in packages may carry a measure per package (25 kg). Its
 * total measure is kept with it: 10 packs × 25 kg = 250 kg. The Inspector
 * recomputes it on its own.
 */
trait HasPackMeasure
{
    protected static function bootHasPackMeasure(): void
    {
        static::saving(function ($line) {
            $per = $line->perPackMilli();
            $line->total_measure_milli = $per ? Units::total((int) $line->quantity_milli, $per) : null;
        });
    }

    /** The measure of one package, in thousandths of its unit. */
    public function perPackMilli(): ?int
    {
        return $this->per_pack_milli ? (int) $this->per_pack_milli : null;
    }

    public function perPackUnit(): ?string
    {
        return $this->per_pack_unit;
    }

    /** "10 pack × 25 kg = 250 kg", or null without a measure. */
    public function measureLine(): ?string
    {
        $per = $this->perPackMilli();

        return $per ? Units::describe((int) $this->quantity_milli, $this->unit ?? null, $per, (string) $this->perPackUnit()) : null;
    }
}
