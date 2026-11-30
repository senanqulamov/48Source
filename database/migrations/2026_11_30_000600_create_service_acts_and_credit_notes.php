<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Service lines are accepted with an acceptance act instead of a goods receipt. Credit notes reduce what is paid on an invoice. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['requisition_items', 'rfq_items', 'purchase_order_items'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->string('kind', 10)->default('goods')); // goods, service
        }
        Schema::create('service_acts', function (Blueprint $t) {
            $t->id();
            $t->string('number', 20)->unique();
            $t->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('supplier_id')->constrained();
            $t->string('status', 12)->default('submitted'); // submitted, accepted, partly, rejected
            $t->date('period_from')->nullable();
            $t->date('period_to')->nullable();
            $t->string('note', 500)->nullable();
            $t->string('path', 255)->nullable();
            $t->string('original_name', 255)->nullable();
            $t->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('decided_at')->nullable();
            $t->string('decision_note', 500)->nullable();
            $t->timestamps();
        });
        Schema::create('service_act_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('service_act_id')->constrained()->cascadeOnDelete();
            $t->foreignId('purchase_order_item_id')->constrained()->cascadeOnDelete();
            $t->bigInteger('claimed_milli');
            $t->bigInteger('accepted_milli')->nullable();
            $t->timestamps();
        });
        Schema::create('credit_notes', function (Blueprint $t) {
            $t->id();
            $t->string('number', 20)->unique();
            $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('supplier_id')->constrained();
            $t->string('status', 12)->default('requested'); // requested, submitted, applied, cancelled
            $t->string('supplier_ref', 60)->nullable();
            $t->date('issued_on')->nullable();
            $t->string('reason', 500);
            $t->string('currency', 3)->default('USD');
            $t->bigInteger('total_cents')->default(0);
            $t->bigInteger('tax_cents')->default(0);
            $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('applied_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('applied_at')->nullable();
            $t->timestamps();
        });
        Schema::create('credit_note_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('credit_note_id')->constrained()->cascadeOnDelete();
            $t->foreignId('invoice_item_id')->constrained()->cascadeOnDelete();
            $t->bigInteger('quantity_milli');
            $t->bigInteger('unit_price_cents');
            $t->bigInteger('total_cents');
            $t->bigInteger('tax_cents')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_note_lines');
        Schema::dropIfExists('credit_notes');
        Schema::dropIfExists('service_act_lines');
        Schema::dropIfExists('service_acts');
        foreach (['requisition_items', 'rfq_items', 'purchase_order_items'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('kind'));
        }
    }
};
