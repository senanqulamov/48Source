<?php

namespace App\Support;

/**
 * Units of measure and how they convert. A line can be counted in packages and
 * carry a measure per package: 10 packs × 25 kg = 250 kg. Amounts are whole
 * thousandths (milli), like every quantity on the site.
 */
final class Units
{
    /** unit => [dimension, thousandths of the base unit per thousandth of this unit, i.e. the factor to the base]. */
    public const ALL = [
        'g' => ['mass', 1], 'kg' => ['mass', 1000], 't' => ['mass', 1000000],
        'ml' => ['volume', 1], 'l' => ['volume', 1000], 'm3' => ['volume', 1000000],
        'mm' => ['length', 1], 'cm' => ['length', 10], 'm' => ['length', 1000], 'km' => ['length', 1000000],
        'm2' => ['area', 1],
        'pcs' => ['count', 1], 'pack' => ['count', 1], 'box' => ['count', 1], 'set' => ['count', 1], 'pair' => ['count', 1],
    ];

    /** Spellings people use for the same unit. */
    private const ALIAS = [
        'kq' => 'kg', 'кг' => 'kg', 'kilogram' => 'kg', 'kilo' => 'kg', 'qr' => 'g', 'gr' => 'g', 'г' => 'g', 'ton' => 't', 'tonne' => 't', 'т' => 't',
        'litr' => 'l', 'liter' => 'l', 'litre' => 'l', 'л' => 'l', 'lt' => 'l', 'мл' => 'ml',
        'metr' => 'm', 'meter' => 'm', 'metre' => 'm', 'м' => 'm', 'см' => 'cm', 'мм' => 'mm', 'км' => 'km', 'м2' => 'm2', 'm²' => 'm2', 'м3' => 'm3', 'm³' => 'm3',
        'pc' => 'pcs', 'piece' => 'pcs', 'pieces' => 'pcs', 'ədəd' => 'pcs', 'eded' => 'pcs', 'шт' => 'pcs', 'unit' => 'pcs', 'units' => 'pcs', 'ea' => 'pcs', 'each' => 'pcs',
        'pk' => 'pack', 'packs' => 'pack', 'package' => 'pack', 'paket' => 'pack', 'qablaşdırma' => 'pack', 'уп' => 'pack', 'упаковка' => 'pack',
        'boxes' => 'box', 'qutu' => 'box', 'кор' => 'box', 'коробка' => 'box',
    ];

    public static function norm(?string $unit): ?string
    {
        $u = mb_strtolower(trim((string) $unit));
        $u = rtrim($u, '.');

        return isset(self::ALL[$u]) ? $u : (self::ALIAS[$u] ?? null);
    }

    public static function dimension(?string $unit): ?string
    {
        $n = self::norm($unit);

        return $n === null ? null : self::ALL[$n][0];
    }

    /** Whether two units measure the same thing (kg and t yes, kg and l no). */
    public static function compatible(?string $a, ?string $b): bool
    {
        $da = self::dimension($a);

        return $da !== null && $da === self::dimension($b);
    }

    /** An amount in thousandths converted from one unit to another of the same kind; null across kinds. */
    public static function convert(int $milli, ?string $from, ?string $to): ?int
    {
        $f = self::norm($from);
        $t = self::norm($to);
        if ($f === null || $t === null || self::ALL[$f][0] !== self::ALL[$t][0]) {
            return null;
        }

        return intdiv($milli * self::ALL[$f][1] * 2 + self::ALL[$t][1], self::ALL[$t][1] * 2);
    }

    /** Packages × measure per package, in thousandths, rounded half up: 10 000 × 25 000 → 250 000 (250 kg). */
    public static function total(int $packsMilli, int $perPackMilli): int
    {
        return intdiv($packsMilli * $perPackMilli + 500, 1000);
    }

    /**
     * The measure per package typed on a form line ("25" and "kg"): nothing
     * when left empty, otherwise a known unit and an amount above zero.
     *
     * @return array{per_pack_milli: ?int, per_pack_unit: ?string}
     */
    public static function fields(array $row): array
    {
        $amount = trim((string) ($row['per_pack'] ?? ''));
        if ($amount === '') {
            return ['per_pack_milli' => null, 'per_pack_unit' => null];
        }
        try {
            $milli = Money::parseQty($amount);
        } catch (\InvalidArgumentException) {
            $milli = null;
        }
        if (! $milli || $milli <= 0) {
            throw new \App\Exceptions\BusinessRule('The measure per package must be a number above zero.');
        }
        $unit = self::norm($row['per_pack_unit'] ?? null);
        if ($unit === null) {
            throw new \App\Exceptions\BusinessRule('Choose the unit of the measure per package: '.implode(', ', array_keys(self::ALL)).'.');
        }

        return ['per_pack_milli' => $milli, 'per_pack_unit' => $unit];
    }

    /** The same measure copied from one line to the next document's line. */
    public static function copy(?object $from): array
    {
        return ['per_pack_milli' => $from?->per_pack_milli, 'per_pack_unit' => $from?->per_pack_unit];
    }

    /** The live line under a form row, or null while something is missing or wrong. */
    public static function preview(array $row): ?string
    {
        try {
            $qty = Money::parseQty($row['quantity'] ?? null);
            $per = Money::parseQty($row['per_pack'] ?? null);
        } catch (\InvalidArgumentException) {
            return null;
        }
        $unit = self::norm($row['per_pack_unit'] ?? null);

        return $qty && $per && $unit ? self::describe($qty, ($row['unit'] ?? '') ?: 'pcs', $per, $unit) : null;
    }

    /** "10 pack × 25 kg = 250 kg" */
    public static function describe(int $packsMilli, ?string $packUnit, int $perPackMilli, string $perPackUnit): string
    {
        return Money::qty($packsMilli).' '.($packUnit ?: 'pcs').' × '.Money::qty($perPackMilli).' '.$perPackUnit.' = '.Money::qty(self::total($packsMilli, $perPackMilli)).' '.$perPackUnit;
    }
}
