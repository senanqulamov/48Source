<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Patch 40 - Procurement Intelligence: guided buying policies, supplier risk scores and
 * alerts, and the business network of trading partners with their document exchange.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buying_policies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->string('channel', 20)->default('rfq'); // catalogue, contract, rfq, marketplace
            $t->foreignId('preferred_supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $t->foreignId('contract_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('threshold_cents')->nullable(); // above this a request must go to competition
            $t->unsignedTinyInteger('require_quotes')->default(0); // minimum competing quotations, 0 = none
            $t->string('note')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['category_id', 'is_active']);
        });

        Schema::create('supplier_risk_scores', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_id')->unique()->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('financial')->default(0);
            $t->unsignedTinyInteger('delivery')->default(0);
            $t->unsignedTinyInteger('quality')->default(0);
            $t->unsignedTinyInteger('compliance')->default(0);
            $t->unsignedTinyInteger('concentration')->default(0);
            $t->unsignedTinyInteger('total')->default(0);
            $t->string('band', 10)->default('low'); // low, medium, high
            $t->json('detail')->nullable();
            $t->timestamp('computed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('risk_alerts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 30); // delivery, quality, compliance, concentration, financial
            $t->string('severity', 10)->default('warn'); // bad, warn
            $t->string('detail');
            $t->string('status', 10)->default('open'); // open, ack, closed
            $t->timestamps();
            $t->index(['supplier_id', 'status']);
        });

        Schema::create('network_connections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('status', 12)->default('invited'); // invited, connected, suspended
            $t->timestamp('since')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::create('network_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 16); // order, invoice, quote, document, message
            $t->string('direction', 3)->default('out'); // out, in
            $t->string('ref')->nullable();
            $t->string('detail');
            $t->timestamp('created_at')->nullable();
            $t->index('supplier_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('network_events');
        Schema::dropIfExists('network_connections');
        Schema::dropIfExists('risk_alerts');
        Schema::dropIfExists('supplier_risk_scores');
        Schema::dropIfExists('buying_policies');
    }
};
