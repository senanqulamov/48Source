<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stock control for stores: warehouses, stock per product and warehouse, a ledger of movements and stock counts.
 * offers.stock_milli stays the quantity a buyer can order (on hand minus reserved); it is now kept by the stock service.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('code', 20);
            $t->string('name', 120);
            $t->string('address', 255)->nullable();
            $t->string('keeper', 120)->nullable();
            $t->boolean('is_default')->default(false);
            $t->string('status', 20)->default('active'); // active, closed
            $t->timestamps();
            $t->unique(['store_id', 'code']);
        });
        Schema::create('stock_levels', function (Blueprint $t) {
            $t->id();
            $t->foreignId('offer_id')->constrained()->cascadeOnDelete();
            $t->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->bigInteger('on_hand_milli')->default(0);
            $t->bigInteger('reserved_milli')->default(0);
            $t->bigInteger('reorder_milli')->nullable();
            $t->bigInteger('target_milli')->nullable();
            $t->timestamps();
            $t->unique(['offer_id', 'warehouse_id']);
            $t->index(['store_id', 'on_hand_milli']);
        });
        Schema::create('stock_moves', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->foreignId('offer_id')->constrained()->cascadeOnDelete();
            $t->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20); // opening, receipt, sale, reserve, release, transfer_in, transfer_out, adjust, write_off, count
            $t->bigInteger('quantity_milli')->default(0);  // change of the quantity on hand
            $t->bigInteger('reserved_milli')->default(0);  // change of the reserved quantity
            $t->bigInteger('balance_milli')->default(0);   // on hand in the warehouse after the movement
            $t->bigInteger('unit_cost_cents')->nullable();
            $t->string('reference', 60)->nullable();
            $t->string('reason', 255)->nullable();
            $t->foreignId('market_order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('stock_count_id')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['store_id', 'created_at']);
            $t->index(['offer_id', 'warehouse_id']);
            $t->index(['market_order_id', 'type']);
        });
        Schema::create('stock_counts', function (Blueprint $t) {
            $t->id();
            $t->string('number', 20)->unique();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $t->string('status', 20)->default('counting'); // counting, posted, cancelled
            $t->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('posted_at')->nullable();
            $t->timestamps();
        });
        Schema::create('stock_count_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_count_id')->constrained()->cascadeOnDelete();
            $t->foreignId('offer_id')->constrained()->cascadeOnDelete();
            $t->bigInteger('system_milli');
            $t->bigInteger('counted_milli')->nullable();
            $t->timestamps();
            $t->unique(['stock_count_id', 'offer_id']);
        });
        Schema::table('offers', function (Blueprint $t) {
            $t->bigInteger('avg_cost_cents')->nullable()->after('stock_milli');
        });

        // Existing price lists: every store gets a main warehouse holding its current stock.
        // Goods of orders that are placed but not yet delivered were already taken off the sellable stock: they become reservations.
        $now = now();
        $open = DB::table('market_order_items as i')->join('market_orders as o', 'o.id', '=', 'i.market_order_id')
            ->whereIn('o.status', ['placed', 'confirmed', 'ready'])->whereNotNull('i.offer_id')
            ->get(['i.offer_id', 'i.quantity_milli', 'o.id as order_id']);
        $reserved = $open->groupBy('offer_id')->map(fn ($g) => (int) $g->sum('quantity_milli'));
        foreach (DB::table('offers')->select('store_id')->distinct()->pluck('store_id') as $storeId) {
            $wh = DB::table('warehouses')->insertGetId(['store_id' => $storeId, 'code' => 'WH-01', 'name' => 'Main warehouse', 'is_default' => true, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);
            foreach (DB::table('offers')->where('store_id', $storeId)->get(['id', 'stock_milli']) as $offer) {
                $res = $reserved[$offer->id] ?? 0;
                $onHand = max(0, (int) $offer->stock_milli) + $res;
                DB::table('stock_levels')->insert(['offer_id' => $offer->id, 'warehouse_id' => $wh, 'store_id' => $storeId, 'on_hand_milli' => $onHand, 'reserved_milli' => $res, 'created_at' => $now, 'updated_at' => $now]);
                if ($onHand > 0) {
                    DB::table('stock_moves')->insert(['store_id' => $storeId, 'offer_id' => $offer->id, 'warehouse_id' => $wh, 'type' => 'opening', 'quantity_milli' => $onHand, 'balance_milli' => $onHand, 'reason' => 'Stock when stock control was switched on', 'created_at' => $now, 'updated_at' => $now]);
                }
                foreach ($open->where('offer_id', $offer->id) as $line) {
                    DB::table('stock_moves')->insert(['store_id' => $storeId, 'offer_id' => $offer->id, 'warehouse_id' => $wh, 'type' => 'reserve', 'reserved_milli' => $line->quantity_milli, 'balance_milli' => $onHand, 'market_order_id' => $line->order_id, 'reason' => 'Order placed before stock control', 'created_at' => $now, 'updated_at' => $now]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('offers', fn (Blueprint $t) => $t->dropColumn('avg_cost_cents'));
        Schema::dropIfExists('stock_count_lines');
        Schema::dropIfExists('stock_counts');
        Schema::dropIfExists('stock_moves');
        Schema::dropIfExists('stock_levels');
        Schema::dropIfExists('warehouses');
    }
};
