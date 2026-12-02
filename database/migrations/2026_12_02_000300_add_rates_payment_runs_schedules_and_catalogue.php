<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Exchange rates, project budgets, payment runs, delivery schedules and catalogue buying from contracts. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_rates', function (Blueprint $t) {
            $t->id();
            $t->string('currency', 3);
            // One unit of the currency in the base currency, in millionths: 588235 means 0.588235.
            $t->unsignedBigInteger('rate_micro');
            $t->date('valid_from');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['currency', 'valid_from']);
        });
        Schema::table('projects', function (Blueprint $t) {
            $t->bigInteger('budget_cents')->nullable();
        });
        Schema::table('suppliers', function (Blueprint $t) {
            $t->string('bank_account', 64)->nullable();
            // "2% when paid within 10 days of the invoice date": 200 and 10.
            $t->unsignedInteger('early_discount_bp')->nullable();
            $t->unsignedInteger('early_discount_days')->nullable();
        });
        Schema::create('payment_runs', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->unique();
            $t->string('status', 20)->default('draft');
            $t->date('pay_on');
            $t->string('currency', 3);
            $t->bigInteger('total_cents')->default(0);
            $t->bigInteger('discount_cents')->default(0);
            $t->foreignId('created_by')->constrained('users');
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->timestamp('exported_at')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });
        Schema::create('payment_run_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_run_id')->constrained('payment_runs')->cascadeOnDelete();
            $t->foreignId('invoice_id')->constrained('invoices');
            $t->foreignId('supplier_id')->constrained('suppliers');
            $t->bigInteger('amount_cents');
            $t->bigInteger('discount_cents')->default(0);
            $t->timestamps();
            $t->unique(['payment_run_id', 'invoice_id']);
        });
        Schema::create('delivery_schedule_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $t->foreignId('purchase_order_item_id')->constrained('purchase_order_items')->cascadeOnDelete();
            $t->date('due_on');
            $t->bigInteger('quantity_milli');
            $t->timestamp('reminded_at')->nullable();
            $t->timestamp('late_notified_at')->nullable();
            $t->timestamps();
            $t->index(['purchase_order_id', 'due_on']);
        });
        Schema::table('contracts', function (Blueprint $t) {
            // Open to the catalogue: people who may raise requisitions can call off its items themselves, up to the limit.
            $t->boolean('catalogue')->default(false);
            $t->bigInteger('catalogue_limit_cents')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('contracts', fn (Blueprint $t) => $t->dropColumn(['catalogue', 'catalogue_limit_cents']));
        Schema::dropIfExists('delivery_schedule_lines');
        Schema::dropIfExists('payment_run_items');
        Schema::dropIfExists('payment_runs');
        Schema::table('suppliers', fn (Blueprint $t) => $t->dropColumn(['bank_account', 'early_discount_bp', 'early_discount_days']));
        Schema::table('projects', fn (Blueprint $t) => $t->dropColumn('budget_cents'));
        Schema::dropIfExists('exchange_rates');
    }
};
