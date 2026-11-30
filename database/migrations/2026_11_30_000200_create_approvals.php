<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Approval steps on purchase orders, contracts and invoices. No rule exists until an administrator adds one. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_rules', function (Blueprint $t) {
            $t->id();
            $t->string('document', 30);            // purchase_order, contract, invoice
            $t->bigInteger('min_cents')->default(0);
            $t->boolean('only_mismatch')->default(false); // invoices: only when the three-way match failed
            $t->string('role', 30);                // admin, buyer
            $t->string('label', 80);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['document', 'is_active', 'min_cents']);
        });
        Schema::create('approvals', function (Blueprint $t) {
            $t->id();
            $t->string('subject_type', 30);
            $t->unsignedBigInteger('subject_id');
            $t->unsignedInteger('round')->default(1);
            $t->unsignedSmallInteger('step');
            $t->string('role', 30);
            $t->string('label', 80);
            $t->string('status', 20)->default('waiting'); // waiting, pending, approved, rejected
            $t->bigInteger('amount_cents')->default(0);
            $t->string('currency', 3)->default('USD');
            $t->string('reference', 40);
            $t->string('title', 200)->nullable();
            $t->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('note', 500)->nullable();
            $t->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('comment', 500)->nullable();
            $t->timestamp('decided_at')->nullable();
            $t->timestamps();
            $t->index(['subject_type', 'subject_id', 'round']);
            $t->index(['status', 'role']);
        });
        Schema::create('approval_delegations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('delegate_id')->constrained('users')->cascadeOnDelete();
            $t->date('starts_on');
            $t->date('ends_on');
            $t->string('reason', 160)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_delegations');
        Schema::dropIfExists('approvals');
        Schema::dropIfExists('approval_rules');
    }
};
