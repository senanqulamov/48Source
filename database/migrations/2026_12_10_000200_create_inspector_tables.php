<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Lines that carry a measure per package: "10 packs of 25 kg" = 250 kg. */
    private const MEASURED = ['products', 'offers', 'rfq_items', 'requisition_items', 'purchase_order_items', 'market_order_items'];

    private const TOTALLED = ['rfq_items', 'requisition_items', 'purchase_order_items', 'market_order_items', 'invoice_items'];

    public function up(): void
    {
        Schema::create('inspector_findings', function (Blueprint $t) {
            $t->id();
            $t->string('key', 80);
            $t->string('area', 20);
            $t->string('severity', 10);
            $t->string('subject_type', 40);
            $t->unsignedBigInteger('subject_id')->default(0);
            $t->string('ref', 80)->nullable();
            $t->string('doc_type', 40)->nullable();
            $t->string('unit', 10)->default('text');
            $t->string('expected', 190)->nullable();
            $t->string('found', 190)->nullable();
            $t->text('note')->nullable();
            $t->timestamp('first_seen_at');
            $t->timestamp('last_seen_at');
            $t->timestamp('resolved_at')->nullable();
            $t->unique(['key', 'subject_type', 'subject_id']);
            $t->index(['resolved_at', 'severity']);
        });
        Schema::create('inspector_runs', function (Blueprint $t) {
            $t->id();
            $t->string('areas', 190);
            $t->unsignedInteger('checks')->default(0);
            $t->unsignedInteger('found')->default(0);
            $t->unsignedInteger('new')->default(0);
            $t->unsignedInteger('resolved')->default(0);
            $t->unsignedInteger('ms')->default(0);
            $t->string('started_by', 120)->nullable();
            $t->timestamps();
        });
        foreach (self::MEASURED as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->unsignedBigInteger('per_pack_milli')->nullable();
                $t->string('per_pack_unit', 10)->nullable();
            });
        }
        foreach (self::TOTALLED as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->unsignedBigInteger('total_measure_milli')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TOTALLED as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('total_measure_milli'));
        }
        foreach (self::MEASURED as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['per_pack_milli', 'per_pack_unit']));
        }
        Schema::dropIfExists('inspector_runs');
        Schema::dropIfExists('inspector_findings');
    }
};
