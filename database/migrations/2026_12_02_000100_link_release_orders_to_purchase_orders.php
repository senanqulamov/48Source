<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A release order on a contract becomes a purchase order when the supplier accepts it,
 * so it can be received, invoiced and paid like any other order. Such an order has no
 * request and no quotation behind it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $t) {
            $t->unsignedBigInteger('rfq_id')->nullable()->change();
            $t->unsignedBigInteger('quote_id')->nullable()->change();
            $t->foreignId('contract_id')->nullable()->constrained('contracts')->nullOnDelete();
            $t->foreignId('contract_release_id')->nullable()->unique()->constrained('contract_releases')->nullOnDelete();
        });
        // Stock typed straight into the database has no warehouse row yet: give it one.
        try {
            app(\App\Services\StockService::class)->adoptMissing(null);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('contract_release_id');
            $t->dropConstrainedForeignId('contract_id');
        });
    }
};
