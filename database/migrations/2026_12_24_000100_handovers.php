<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What happens after the receipt: the keeper of the site hands the goods over to the person who asked
 * (or a colleague of the same department), in one go or in parts, and that person confirms what they got.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('handovers', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->unique();
            $t->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('site_id')->nullable();
            $t->foreignId('given_by');
            $t->foreignId('receiver_id')->index();
            $t->string('status', 12)->default('open')->index();
            $t->string('note', 200)->nullable();
            $t->string('return_note', 200)->nullable();
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamp('returned_at')->nullable();
            $t->timestamps();
        });
        Schema::create('handover_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('handover_id')->constrained()->cascadeOnDelete();
            $t->foreignId('purchase_order_item_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('quantity_milli');
            $t->timestamps();
        });

        // The two new steps follow the same table of rules as the others.
        $now = now();
        foreach (['handover' => ['keeper', 'requester', 2], 'confirm' => ['receiver', null, 2]] as $step => [$doer, $checker, $days]) {
            if (! DB::table('line_rules')->where('step', $step)->exists()) {
                DB::table('line_rules')->insert(['step' => $step, 'doer' => $doer, 'checker' => $checker, 'days' => $days, 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        // What was received more than a week ago is taken as handed over, so the list of goods at the sites starts with what is really there.
        \App\Services\HandoverService::settleHistory(7);
    }

    public function down(): void
    {
        DB::table('line_rules')->whereIn('step', ['handover', 'confirm'])->delete();
        DB::table('line_assignments')->whereIn('step', ['handover', 'confirm'])->delete();
        Schema::dropIfExists('handover_items');
        Schema::dropIfExists('handovers');
    }
};
