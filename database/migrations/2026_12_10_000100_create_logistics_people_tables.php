<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Patch 44 - Logistics & People: warehouse structure and tasks (EWM), carriers and shipments (TM),
 * and the workforce with approval authority and leave (HCM).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storage_bins', function (Blueprint $t) {
            $t->id();
            $t->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $t->string('code', 30);
            $t->string('bin_type', 16)->default('picking'); // receiving, picking, bulk, shipping
            $t->unsignedBigInteger('capacity_milli')->default(0);
            $t->unsignedBigInteger('used_milli')->default(0);
            $t->string('note')->nullable();
            $t->timestamps();
            $t->unique(['warehouse_id', 'code']);
        });

        Schema::create('warehouse_tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 12)->default('putaway'); // putaway, pick, move, count
            $t->foreignId('offer_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('bin_from_id')->nullable()->constrained('storage_bins')->nullOnDelete();
            $t->foreignId('bin_to_id')->nullable()->constrained('storage_bins')->nullOnDelete();
            $t->unsignedBigInteger('qty_milli')->default(0);
            $t->string('status', 10)->default('open'); // open, done
            $t->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('reference')->nullable();
            $t->timestamp('done_at')->nullable();
            $t->timestamps();
            $t->index(['warehouse_id', 'status']);
        });

        Schema::create('carriers', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('code', 20)->nullable();
            $t->string('mode', 10)->default('road'); // road, air, sea, rail
            $t->unsignedTinyInteger('rating_tenths')->default(40);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('shipments', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 30)->unique();
            $t->foreignId('carrier_id')->nullable()->constrained()->nullOnDelete();
            $t->string('mode', 10)->default('road');
            $t->string('origin', 120)->nullable();
            $t->string('destination', 120)->nullable();
            $t->string('status', 12)->default('planned'); // planned, in_transit, delivered, cancelled
            $t->date('planned_pickup')->nullable();
            $t->date('planned_delivery')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->unsignedBigInteger('freight_cents')->default(0);
            $t->string('note')->nullable();
            $t->timestamps();
            $t->index('status');
        });

        Schema::create('purchase_order_shipment', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $t->unique(['shipment_id', 'purchase_order_id']);
        });

        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 120);
            $t->string('email')->nullable();
            $t->string('department', 80)->nullable();
            $t->string('position', 80)->nullable();
            $t->foreignId('manager_id')->nullable()->constrained('employees')->nullOnDelete();
            $t->unsignedBigInteger('approval_limit_cents')->nullable();
            $t->date('join_date')->nullable();
            $t->string('status', 12)->default('active'); // active, on_leave, left
            $t->timestamps();
        });

        Schema::create('leave_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 12)->default('annual'); // annual, sick, unpaid
            $t->date('from_on');
            $t->date('to_on');
            $t->string('status', 10)->default('pending'); // pending, approved, declined
            $t->string('note')->nullable();
            $t->timestamps();
            $t->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('purchase_order_shipment');
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('carriers');
        Schema::dropIfExists('warehouse_tasks');
        Schema::dropIfExists('storage_bins');
    }
};
