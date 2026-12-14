<?php

namespace App\Support;

/**
 * Builds a realistic, SAP-style characteristic sheet for a catalogue product.
 *
 * Values are derived deterministically from the product (sku, name, group,
 * subcategory) so the same product always yields the same specification, and
 * so the seeded catalogue reads like a real material master rather than a
 * placeholder. Returns rows of ['group','label','value','uom','sort'].
 */
final class ProductSpecs
{
    /** Representative standards bodies per top-level group. */
    private const STANDARDS = [
        'Construction materials' => ['EN 10080', 'EN 206', 'GOST 34028', 'ISO 1920'],
        'Electrical & automation' => ['IEC 60364', 'IEC 60947', 'EN 61439', 'IEC 60502'],
        'Mechanical & HVAC' => ['EN 1090', 'ISO 15874', 'EN 12735', 'ISO 1127'],
        'IT & telecommunications' => ['IEC 62368-1', 'ISO/IEC 11801', 'EN 55032'],
        'Security & fire protection' => ['EN 54', 'EN 50131', 'EN 3', 'EN 397'],
        'Office & furniture' => ['EN 1335', 'ISO 9241', 'EN 14073'],
        'Industrial equipment' => ['IEC 60745', 'EN 60974', 'ISO 4413', 'EN 12100'],
        'Automotive & transport' => ['ISO 4925', 'ECE R30', 'ISO 1176', 'DIN 51524'],
        'Healthcare & laboratory' => ['EN ISO 13485', 'EN 455', 'IEC 60601'],
        'Food & hospitality' => ['ISO 22000', 'EN 1672', 'Codex HACCP'],
        'Agriculture & environment' => ['ISO 16075', 'EN 13432', 'EN 12325'],
        'Professional services' => ['ISO 9001', 'ISO 45001', 'ISO 27001'],
    ];

    private const HS = [
        'Construction materials' => '7214.20', 'Electrical & automation' => '8544.49',
        'Mechanical & HVAC' => '8414.80', 'IT & telecommunications' => '8471.50',
        'Security & fire protection' => '8531.10', 'Office & furniture' => '9403.30',
        'Industrial equipment' => '8467.21', 'Automotive & transport' => '4011.20',
        'Healthcare & laboratory' => '9018.90', 'Food & hospitality' => '2106.90',
        'Agriculture & environment' => '8424.82', 'Professional services' => '9983.00',
    ];

    private const ORIGINS = ['Azerbaijan', 'Türkiye', 'Germany', 'Italy', 'China', 'Poland', 'Czechia'];

    private const MATERIALS = [
        'Construction materials' => ['Carbon steel', 'Reinforced concrete', 'Mineral', 'Polymer-modified'],
        'Mechanical & HVAC' => ['Stainless steel 304', 'Galvanized steel', 'Brass', 'PP-R'],
        'Industrial equipment' => ['Hardened steel', 'Aluminium alloy', 'Cast iron', 'Composite'],
        'Office & furniture' => ['Powder-coated steel', 'Laminated MDF', 'ABS', 'Tempered glass'],
        'Automotive & transport' => ['Mineral-based', 'Synthetic', 'Rubber compound', 'Steel'],
    ];

    /** @return array<int,array{group:string,label:string,value:string,uom:?string,sort:int}> */
    public static function build(string $sku, string $name, string $unit, string $group, string $sub): array
    {
        $service = $unit === 'service';
        $rows = [];
        $push = function (string $g, string $label, string $value, ?string $uom = null) use (&$rows) {
            $rows[] = ['group' => $g, 'label' => $label, 'value' => $value, 'uom' => $uom, 'sort' => count($rows)];
        };

        // --- Technical ---
        $push('technical', 'Category', $sub);
        if ($service) {
            $push('technical', 'Service type', $sub);
            $push('technical', 'Delivery mode', self::pick($sku, 'mode', ['On-site', 'Remote', 'On-site or remote', 'Scheduled visit']));
            $push('technical', 'Engagement', self::pick($sku, 'eng', ['Per visit', 'Per assignment', 'Call-off', 'Fixed scope']));
            $push('technical', 'Response time', self::pick($sku, 'sla', ['Next business day', 'Within 48 hours', 'Within 5 working days']));
        } else {
            foreach (self::parse($name) as [$label, $value, $uom]) {
                $push('technical', $label, $value, $uom);
            }
            if (isset(self::MATERIALS[$group])) {
                $push('technical', 'Material', self::pick($sku, 'mat', self::MATERIALS[$group]));
            }
            $push('technical', 'Finish', self::pick($sku, 'fin', self::finishes($group)));
            $push('technical', 'Operating temperature', self::span($sku, 'temp', [-20, -5, 0], [40, 60, 70]), '°C');
        }

        // --- Identification ---
        $push('identification', 'Manufacturer part no.', 'MPN-'.strtoupper(substr(sha1($sku), 0, 10)));
        $push('identification', 'GTIN', self::gtin($sku));
        $push('identification', 'Country of origin', self::pick($sku, 'origin', self::ORIGINS));
        $push('identification', 'HS tariff code', self::HS[$group] ?? '9999.99');
        $push('identification', 'Unit of measure', $service ? 'Service' : strtoupper($unit));
        $push('identification', 'Lifecycle status', 'Active');

        // --- Compliance ---
        $stds = self::STANDARDS[$group] ?? ['ISO 9001'];
        $push('compliance', 'Conforms to', self::pick($sku, 'std', $stds));
        if (! $service) {
            $push('compliance', 'Conformity mark', self::pick($sku, 'mark', ['CE, EAC', 'CE', 'EAC', 'CE, UKCA']));
            $push('compliance', 'Quality system', 'ISO 9001 supplier');
            $push('compliance', 'Material certificate', self::pick($sku, 'cert', ['2.1 on request', '2.2 on request', '3.1 on request']));
            if ($group === 'Healthcare & laboratory' || $group === 'Food & hospitality') {
                $push('compliance', 'Hygiene', $group === 'Food & hospitality' ? 'Food-contact safe' : 'Single-use, sterile option');
            }
            if ($group === 'Security & fire protection') {
                $push('compliance', 'Fire rating', self::pick($sku, 'fire', ['EI60', 'EI90', 'Class A1', 'Type 2']));
            }
        } else {
            $push('compliance', 'Framework', self::pick($sku, 'fw', ['ISO 9001', 'ISO 45001', 'Local regulation']));
            $push('compliance', 'Documentation', 'Report and certificate on completion');
        }

        // --- Packaging and logistics (goods only) ---
        if (! $service) {
            $net = self::weight($sku, $unit, $name);
            $push('packaging', 'Packaging', self::packaging($unit, $name));
            $push('packaging', 'Units per pack', (string) self::perPack($sku, $unit, $name));
            $push('packaging', 'Net weight', self::fmt($net), 'kg');
            $push('packaging', 'Gross weight', self::fmt(round($net * 1.08, 2)), 'kg');
            $push('packaging', 'Package size', self::dims($sku), 'mm');
            $push('packaging', 'Storage', self::storage($group, $name));
            if (in_array($group, ['Food & hospitality', 'Healthcare & laboratory'], true) || self::liquid($name)) {
                $push('packaging', 'Shelf life', (string) self::pick($sku, 'shelf', ['12', '18', '24', '36']), 'months');
            }
        }

        return $rows;
    }

    /** Pull measured characteristics out of the product name (sizes, power, voltage, capacity). */
    private static function parse(string $name): array
    {
        $out = [];
        $seen = [];
        $add = function (string $label, string $value, ?string $uom) use (&$out, &$seen) {
            if (! isset($seen[$label])) {
                $out[] = [$label, $value, $uom];
                $seen[$label] = true;
            }
        };
        $m = [];
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:×|x)\s*(\d+(?:\.\d+)?)(?:\s*(?:×|x)\s*(\d+(?:\.\d+)?))?/u', $name, $m)) {
            $add('Dimensions', trim($m[1].' x '.$m[2].(isset($m[3]) && $m[3] !== '' ? ' x '.$m[3] : '')), 'mm');
        }
        if (preg_match('/(\d+(?:\.\d+)?)\s*mm²/u', $name, $m)) {
            $add('Conductor cross-section', $m[1], 'mm²');
        } elseif (preg_match('/\b(\d+(?:\.\d+)?)\s*mm\b/u', $name, $m)) {
            $add('Nominal size', $m[1], 'mm');
        }
        if (preg_match('/DN\s*(\d+)/u', $name, $m)) {
            $add('Nominal diameter', 'DN'.$m[1], null);
        }
        if (preg_match('/(\d+(?:\.\d+)?)\s*kVA/u', $name, $m)) {
            $add('Apparent power', $m[1], 'kVA');
        } elseif (preg_match('/(\d+(?:\.\d+)?)\s*kW/u', $name, $m)) {
            $add('Rated power', $m[1], 'kW');
        } elseif (preg_match('/\b(\d+)\s*W\b/u', $name, $m)) {
            $add('Rated power', $m[1], 'W');
        }
        if (preg_match('/\b(\d+)\s*V\b/u', $name, $m)) {
            $add('Rated voltage', $m[1], 'V');
        }
        if (preg_match('/\b(\d+)\s*A\b/u', $name, $m)) {
            $add('Rated current', $m[1], 'A');
        }
        if (preg_match('/\b(\d+)\s*Ah\b/u', $name, $m)) {
            $add('Capacity', $m[1], 'Ah');
        }
        if (preg_match('/\b(\d+)\s*BTU\b/u', $name, $m)) {
            $add('Cooling capacity', $m[1], 'BTU');
        }
        if (preg_match('/\b(\d+(?:\.\d+)?)\s*(TB|GB)\b/u', $name, $m)) {
            $add('Capacity', $m[1], $m[2]);
        }
        if (preg_match('/\b(\d+)\s*MP\b/u', $name, $m)) {
            $add('Resolution', $m[1], 'MP');
        }
        if (preg_match('/\b(\d+)\s*bar\b/u', $name, $m)) {
            $add('Working pressure', $m[1], 'bar');
        }
        if (preg_match('/\b(\d+(?:\.\d+)?)\s*t\b/u', $name, $m)) {
            $add('Rated load', $m[1], 't');
        }
        if (preg_match('/\b(\d+(?:\.\d+)?)\s*L\b/u', $name, $m)) {
            $add('Volume', $m[1], 'L');
        }
        if (preg_match('/\b(\d+)\s*kg\b/u', $name, $m)) {
            $add('Fill weight', $m[1], 'kg');
        }
        if (preg_match('/\b(\d+)\s*gsm\b/u', $name, $m)) {
            $add('Grammage', $m[1], 'gsm');
        }
        if (preg_match('/\bIP\s*(\d{2})\b/u', $name, $m)) {
            $add('Ingress protection', 'IP'.$m[1], null);
        }
        if (preg_match('/\b(\d+(?:\.\d+)?\/\d+)\s*R\s*(\d+(?:\.\d+)?)/u', $name, $m)) {
            $add('Tyre size', $m[1].' R'.$m[2], null);
        }
        // Grade / designation tokens (B500B, CEM I 42.5R, C25/30, PN20, 15W-40, 6205)
        if (preg_match('/\b(B\d{3}[A-Z]?|CEM\s?[IVX]+\s?\d+(?:\.\d+)?[A-Z]?|C\d{2}\/\d{2}|PN\s?\d+|\d+W-\d+|6\d{3})\b/u', $name, $m)) {
            $add('Grade / designation', trim($m[1]), null);
        }

        return $out;
    }

    private static function finishes(string $group): array
    {
        return match ($group) {
            'Construction materials' => ['Mill finish', 'Hot-dip galvanized', 'Primed', 'Ribbed'],
            'Electrical & automation' => ['Insulated', 'RAL 7035 grey', 'Anodized', 'Tinned'],
            'Office & furniture' => ['Matt', 'Textured', 'Satin', 'Powder-coated'],
            default => ['Standard', 'Coated', 'Natural', 'Protected'],
        };
    }

    private static function packaging(string $unit, string $name): string
    {
        $n = mb_strtolower($name);
        return match (true) {
            self::liquid($name) => self::has($n, ['5 l', '10 l', '15 l', '20 l']) ? 'Canister' : 'Drum',
            str_contains($n, 'cement') || str_contains($n, 'flour') || str_contains($n, 'sugar') || str_contains($n, 'plaster') || str_contains($n, 'rice') => 'Bag',
            str_contains($n, 'cable') || str_contains($n, 'film') || str_contains($n, 'membrane') || str_contains($n, 'net') || str_contains($n, 'strip') || str_contains($n, 'hose') => 'Reel',
            str_contains($n, 'panel') || str_contains($n, 'board') || str_contains($n, 'beam') || str_contains($n, 'generator') || str_contains($n, 'chiller') || str_contains($n, 'server') || str_contains($n, 'oven') => 'Crate',
            str_contains($n, 'glove') || str_contains($n, 'mask') || str_contains($n, 'pen') || str_contains($n, 'tube') || str_contains($n, 'tile') => 'Box',
            default => 'Carton',
        };
    }

    private static function storage(string $group, string $name): string
    {
        $n = mb_strtolower($name);
        return match (true) {
            str_contains($n, 'frozen') => 'Keep frozen at -18 °C',
            str_contains($n, 'milk') || str_contains($n, 'butter') || str_contains($n, 'chicken') => 'Chilled, 2-8 °C',
            self::liquid($name) => 'Cool, ventilated, away from ignition',
            $group === 'Healthcare & laboratory' => 'Dry, 15-25 °C, protect from light',
            default => 'Dry indoor storage, 5-35 °C',
        };
    }

    private static function liquid(string $name): bool
    {
        return (bool) preg_match('/\b(oil|paint|primer|cleaner|disinfectant|antiseptic|coolant|refrigerant|plasticizer|soap|juice|water|fuel)\b/u', mb_strtolower($name))
            || (bool) preg_match('/\d+\s*L\b/u', $name);
    }

    private static function has(string $hay, array $needles): bool
    {
        foreach ($needles as $n) {
            if (str_contains($hay, $n)) {
                return true;
            }
        }

        return false;
    }

    private static function perPack(string $sku, string $unit, string $name): int
    {
        $n = mb_strtolower($name);
        if (self::has($n, ['box', 'pack', 'set', 'case', 'assortment'])) {
            return (int) self::pick($sku, 'pp', ['10', '12', '24', '50', '100']);
        }
        if (str_contains($n, 'service') || str_contains($n, 'trip')) {
            return 1;
        }

        return (int) self::pick($sku, 'pp1', ['1', '1', '1', '6', '10']);
    }

    private static function weight(string $sku, string $unit, string $name): float
    {
        $base = (hexdec(substr(sha1($sku.'w'), 0, 4)) % 4000) / 100 + 0.2; // 0.2 - 40.2 kg

        return round($base, 2);
    }

    private static function dims(string $sku): string
    {
        $h = sha1($sku.'d');
        $l = 80 + hexdec(substr($h, 0, 3)) % 1120;
        $w = 60 + hexdec(substr($h, 3, 3)) % 640;
        $d = 40 + hexdec(substr($h, 6, 3)) % 460;

        return "{$l} x {$w} x {$d}";
    }

    private static function span(string $sku, string $salt, array $lows, array $highs): string
    {
        $lo = self::pick($sku, $salt.'l', array_map('strval', $lows));
        $hi = self::pick($sku, $salt.'h', array_map('strval', $highs));

        return "{$lo} to {$hi}";
    }

    private static function gtin(string $sku): string
    {
        $digits = substr(preg_replace('/\D/', '', hexdec(substr(sha1($sku), 0, 12)).'0000000000000'), 0, 13);

        return str_pad($digits, 13, '0');
    }

    private static function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
    }

    /** Deterministic choice from a list, stable for a given sku and salt. */
    private static function pick(string $sku, string $salt, array $opts): string
    {
        $i = hexdec(substr(sha1($sku.'|'.$salt), 0, 6)) % count($opts);

        return (string) $opts[$i];
    }
}
