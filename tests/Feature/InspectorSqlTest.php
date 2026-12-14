<?php

namespace Tests\Feature;

use App\Inspector\Inspector;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The Inspector is written as raw SQL, so it is the one place a difference
 * between SQLite (tests) and MySQL/MariaDB (production) can hide. This runs
 * every check so a construct that only works on one engine fails here.
 */
class InspectorSqlTest extends TestCase
{
    public function test_every_check_runs_on_this_engine_and_catches_a_wrong_total(): void
    {
        Storage::fake('files');
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $inspector = app(Inspector::class);

        // Every check must compile and run on the active database engine.
        $run = $inspector->inspect();
        $this->assertGreaterThan(50, $run['checks']);
        $this->assertIsArray($run['findings']);

        // Break one stored order total; the arithmetic check must report that order.
        $po = DB::table('purchase_orders')->orderBy('id')->first();
        DB::table('purchase_orders')->where('id', $po->id)->update(['total_cents' => $po->total_cents + 999]);

        $after = $inspector->inspect(['arithmetic']);
        $hit = collect($after['findings'])->first(fn ($f) => $f->key === 'order.total' && $f->subjectId === (int) $po->id);

        $this->assertNotNull($hit, 'order.total should catch the broken total');
        $this->assertSame((string) ($po->total_cents + 999), $hit->found);
    }

    public function test_all_checks_execute_against_an_empty_database(): void
    {
        // No seed: every check still has to produce valid SQL on this engine.
        $run = app(Inspector::class)->inspect();
        $this->assertGreaterThan(50, $run['checks']);
        $this->assertSame([], array_values(array_filter($run['findings'], fn ($f) => $f->area === 'arithmetic')));
    }
}
