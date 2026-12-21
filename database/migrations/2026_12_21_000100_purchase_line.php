<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Who does what on a purchase: a rule per step (for every company, or for one), and a hand-over of one step
 * of one purchase to a named person. A request says which department it is for; a site has a keeper who receives.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('requisitions', function (Blueprint $t) {
            $t->foreignId('department_id')->nullable()->index();
        });
        Schema::table('sites', function (Blueprint $t) {
            $t->foreignId('keeper_id')->nullable();
        });
        Schema::create('line_rules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->nullable()->index();
            $t->string('step', 20)->index();
            $t->foreignId('category_id')->nullable();
            $t->unsignedBigInteger('min_cents')->default(0);
            $t->string('doer', 20);
            $t->unsignedBigInteger('doer_id')->nullable();
            $t->string('checker', 20)->nullable();
            $t->unsignedBigInteger('checker_id')->nullable();
            $t->unsignedSmallInteger('days')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('line_assignments', function (Blueprint $t) {
            $t->id();
            $t->string('subject_type', 30);
            $t->unsignedBigInteger('subject_id');
            $t->string('step', 20);
            $t->foreignId('user_id');
            $t->foreignId('assigned_by')->nullable();
            $t->string('note', 200)->nullable();
            $t->timestamps();
            $t->unique(['subject_type', 'subject_id', 'step']);
        });

        $now = now();
        foreach (\App\Services\PurchaseLine::DEFAULTS as $step => [$doer, $checker, $days]) {
            DB::table('line_rules')->insert(['step' => $step, 'doer' => $doer, 'checker' => $checker, 'days' => $days, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('line_assignments');
        Schema::dropIfExists('line_rules');
        Schema::table('sites', fn (Blueprint $t) => $t->dropColumn('keeper_id'));
        Schema::table('requisitions', fn (Blueprint $t) => $t->dropColumn('department_id'));
    }
};
