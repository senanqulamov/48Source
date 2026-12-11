<?php

namespace App\Console\Commands;

use App\Inspector\Finding;
use App\Inspector\Inspector;
use Illuminate\Console\Command;

/** Re-checks the stored figures, document chains and who sees what. Reads only; never corrects data. */
class InspectorRun extends Command
{
    protected $signature = 'inspector:run
        {--area=* : arithmetic, ledger, flow, measure, access, outlier (all when left out)}
        {--doc= : check one document only, e.g. purchase_orders:12 (nothing is stored)}
        {--no-assistant : skip asking the assistant about records the asker may not see}
        {--json : print the findings as JSON}
        {--fail-on= : exit with 1 when a finding of this severity or worse exists (critical, serious, warning)}';

    protected $description = 'Inspector: re-check every stored calculation, document chain and permission';

    public function handle(Inspector $inspector): int
    {
        $titles = Inspector::titles();
        if ($doc = $this->option('doc')) {
            [$table, $id] = array_pad(explode(':', (string) $doc, 2), 2, 0);
            $found = $inspector->document($table, (int) $id);
            $this->line($this->option('json') ? json_encode(array_map(fn (Finding $f) => (array) $f, $found), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : count($found).' findings on '.$doc);
            foreach ($this->option('json') ? [] : $found as $f) {
                $this->line(" - {$f->severity} {$f->ref}: ".($titles[$f->key] ?? $f->key)." (expected {$f->expected}, found {$f->found})");
            }

            return $this->exit($found);
        }
        $areas = array_values(array_intersect((array) $this->option('area'), Inspector::AREAS)) ?: null;
        $r = $inspector->run($areas, 'console', ! $this->option('no-assistant'));
        $open = \Illuminate\Support\Facades\DB::table('inspector_findings')->whereNull('resolved_at')->when($areas, fn ($q) => $q->whereIn('area', $areas))->get();
        if ($this->option('json')) {
            $this->line(json_encode(['run' => $r, 'findings' => $open], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        } else {
            $this->info("{$r['checks']} checks in {$r['ms']} ms: {$r['found']} findings ({$r['new']} new, {$r['resolved']} resolved).");
            foreach ($open->groupBy('area') as $area => $rows) {
                $this->line(str_pad($area, 11).' '.$rows->countBy('severity')->map(fn ($n, $s) => "$s $n")->implode(', '));
                foreach ($rows->groupBy('key') as $key => $g) {
                    $this->line('   '.str_pad((string) $g->count(), 5, ' ', STR_PAD_LEFT).'  '.($titles[$key] ?? $key).'  e.g. '.$g->first()->ref.' (expected '.$g->first()->expected.', found '.$g->first()->found.')');
                }
            }
        }

        return $this->exit($open->all());
    }

    private function exit(array $found): int
    {
        $level = $this->option('fail-on');
        if (! $level) {
            return self::SUCCESS;
        }
        $rank = array_flip(Inspector::SEVERITIES);

        return collect($found)->contains(fn ($f) => ($rank[$f->severity] ?? 9) <= ($rank[$level] ?? -1)) ? self::FAILURE : self::SUCCESS;
    }
}
