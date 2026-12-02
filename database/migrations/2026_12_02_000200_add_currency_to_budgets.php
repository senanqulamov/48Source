<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** A budget is an amount in one currency, and only orders in that currency count against it. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('budgets', function (Blueprint $t) {
            $t->string('currency', 3)->default('USD');
        });
        // Budgets made before this had no currency: they take the currency most orders are written in.
        $main = DB::table('purchase_orders')->selectRaw('currency, count(*) as n')->groupBy('currency')->orderByDesc('n')->value('currency');
        if ($main) {
            DB::table('budgets')->update(['currency' => $main]);
        }
    }

    public function down(): void
    {
        Schema::table('budgets', function (Blueprint $t) {
            $t->dropColumn('currency');
        });
    }
};
