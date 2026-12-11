<?php

namespace App\Inspector;

use App\Support\UserTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Re-checks the site's stored figures, document chains and who-sees-what, and
 * keeps what it finds in inspector_findings. It only reads business data; it
 * never corrects anything by itself.
 */
final class Inspector
{
    public const AREAS = ['arithmetic', 'ledger', 'flow', 'measure', 'access', 'outlier'];

    public const SEVERITIES = ['critical', 'serious', 'warning'];

    /** Area labels and check titles, for the page and the command. */
    public static function titles(): array
    {
        $t = [];
        foreach (Catalogue::all() as $c) {
            $t[$c->key] = $c->title;
        }

        return $t + [
            'access.other_supplier' => 'A supplier can see another supplier’s record',
            'access.draft_order' => 'A supplier can see a draft order',
            'access.other_store' => 'A store can see another store’s record',
            'access.other_buyer' => 'A buyer can see another buyer’s order or invoice',
            'access.no_permission' => 'Records are listed for a role without the permission',
            'access.sees_nothing' => 'A role may open the page but sees nothing on it',
            'access.route_unguarded' => 'Page without a permission rule on its route',
            'access.assistant_leak' => 'The assistant showed a record the asker may not see',
            'measure.unknown_unit' => 'Unknown unit of measure',
            'outlier.unit_price' => 'Unit price far from the usual price of the item',
            'outlier.duplicate_invoice' => 'The same invoice was entered twice',
            'outlier.zero' => 'Price or quantity of zero or less',
            'outlier.future' => 'Created on a date that has not come yet',
        ];
    }

    /**
     * @param  list<string>|null  $areas
     * @return array{findings: list<Finding>, checks: int, ms: int}
     */
    public function inspect(?array $areas = null, bool $assistant = true): array
    {
        $areas = $areas ?: self::AREAS;
        $start = hrtime(true);

        return UserTime::with(UserTime::chosen() ? UserTime::tz() : (string) config('app.user_timezone', UserTime::FALLBACK), function () use ($areas, $assistant, $start) {
            $out = [];
            $checks = 0;
            foreach (Catalogue::all() as $c) {
                if (in_array($c->area, $areas, true)) {
                    $checks++;
                    $out = [...$out, ...$c->run()];
                }
            }
            $probes = new Probes;
            if (in_array('access', $areas, true)) {
                $checks += 2;
                $out = [...$out, ...$probes->access()];
                if ($assistant) {
                    $checks++;
                    $out = [...$out, ...$probes->leaks()];
                }
            }
            if (in_array('measure', $areas, true)) {
                $checks++;
                $out = [...$out, ...$probes->units()];
            }
            if (in_array('outlier', $areas, true)) {
                $checks += 4;
                $out = [...$out, ...$probes->outliers()];
            }

            return ['findings' => $out, 'checks' => $checks, 'ms' => (int) ((hrtime(true) - $start) / 1e6)];
        });
    }

    /**
     * Runs and keeps the result: new findings are added, those seen again get a
     * new "last seen", and those of the areas run that are gone are marked resolved.
     *
     * @return array{checks: int, found: int, new: int, resolved: int, ms: int, by: array<string, int>}
     */
    public function run(?array $areas = null, ?string $by = null, bool $assistant = true): array
    {
        $areas = $areas ?: self::AREAS;
        $r = $this->inspect($areas, $assistant);
        $now = now();
        $new = 0;
        $seen = [];
        DB::transaction(function () use ($r, $areas, $now, &$new, &$seen, &$resolved) {
            $open = DB::table('inspector_findings')->whereIn('area', $areas)->whereNull('resolved_at')->get(['id', 'key', 'subject_type', 'subject_id'])
                ->keyBy(fn ($f) => $f->key.'|'.$f->subject_type.'|'.$f->subject_id);
            foreach ($r['findings'] as $f) {
                if (isset($seen[$f->id()])) {
                    continue;
                }
                $seen[$f->id()] = true;
                $row = ['area' => $f->area, 'severity' => $f->severity, 'ref' => $f->ref ? mb_substr($f->ref, 0, 80) : null, 'doc_type' => $f->docType, 'unit' => $f->unit,
                    'expected' => $f->expected === null ? null : mb_substr($f->expected, 0, 190), 'found' => $f->found === null ? null : mb_substr($f->found, 0, 190), 'note' => $f->note, 'last_seen_at' => $now, 'resolved_at' => null];
                if (isset($open[$f->id()])) {
                    DB::table('inspector_findings')->where('id', $open[$f->id()]->id)->update($row);
                } else {
                    $done = DB::table('inspector_findings')->where(['key' => $f->key, 'subject_type' => $f->subjectType, 'subject_id' => $f->subjectId])->update($row);
                    if (! $done) {
                        DB::table('inspector_findings')->insert($row + ['key' => $f->key, 'subject_type' => $f->subjectType, 'subject_id' => $f->subjectId, 'first_seen_at' => $now]);
                    }
                    $new++;
                }
            }
            $gone = $open->keys()->diff(array_keys($seen));
            $resolved = $gone->count();
            if ($resolved) {
                DB::table('inspector_findings')->whereIn('id', $open->only($gone->all())->pluck('id'))->update(['resolved_at' => $now]);
            }
        });
        $by_ = collect($r['findings'])->countBy(fn (Finding $f) => $f->area)->all();
        DB::table('inspector_runs')->insert(['areas' => implode(',', $areas), 'checks' => $r['checks'], 'found' => count($seen), 'new' => $new, 'resolved' => $resolved ?? 0, 'ms' => $r['ms'], 'started_by' => $by, 'created_at' => $now, 'updated_at' => $now]);

        return ['checks' => $r['checks'], 'found' => count($seen), 'new' => $new, 'resolved' => $resolved ?? 0, 'ms' => $r['ms'], 'by' => $by_];
    }

    /**
     * The light check after a document is saved: only the SQL checks scoped to
     * that document. Problems are logged so they show the same day; nothing is
     * stored until the next full run.
     *
     * @return list<Finding>
     */
    public function document(string $table, int $id): array
    {
        $out = [];
        foreach (Catalogue::all() as $c) {
            $out = [...$out, ...$c->run($table, $id)];
        }
        foreach ($out as $f) {
            Log::warning('Inspector: '.(self::titles()[$f->key] ?? $f->key), ['ref' => $f->ref, 'record' => $f->subjectType.'#'.$f->subjectId, 'expected' => $f->expected, 'found' => $f->found]);
        }

        return $out;
    }
}
