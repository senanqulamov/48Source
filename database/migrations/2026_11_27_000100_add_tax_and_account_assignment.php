<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tax codes and account assignment (cost centre, project, ledger account) on requisition, order and invoice lines.
 * Existing amounts stay net: total_cents is unchanged everywhere and tax is stored beside it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->string('name', 120);
            $table->unsignedInteger('rate_bp')->default(0); // basis points: 1800 = 18%
            $table->string('kind', 16)->default('standard'); // standard | zero | exempt | reverse
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('cost_centers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 160);
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('budget_cents')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 160);
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('ledger_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 160);
            $table->string('type', 16)->default('expense'); // expense | asset | tax
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('ledger_account_id')->nullable()->constrained('ledger_accounts')->nullOnDelete();
        });
        foreach (['requisition_items', 'rfq_items'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('cost_center_id')->nullable()->constrained('cost_centers')->nullOnDelete();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            });
        }
        Schema::table('purchase_order_items', function (Blueprint $table) {
            $table->foreignId('tax_code_id')->nullable()->constrained('tax_codes')->nullOnDelete();
            $table->unsignedInteger('tax_rate_bp')->default(0);
            $table->string('tax_kind', 16)->nullable();
            $table->bigInteger('tax_cents')->default(0);
            $table->foreignId('cost_center_id')->nullable()->constrained('cost_centers')->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignId('ledger_account_id')->nullable()->constrained('ledger_accounts')->nullOnDelete();
        });
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->foreignId('tax_code_id')->nullable()->constrained('tax_codes')->nullOnDelete();
            $table->unsignedInteger('tax_rate_bp')->default(0);
            $table->string('tax_kind', 16)->nullable();
            $table->bigInteger('tax_cents')->default(0);
        });
        foreach (['purchase_orders', 'invoices'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->bigInteger('tax_cents')->default(0); // tax added to the amount payable
                $table->bigInteger('reverse_tax_cents')->default(0); // tax the buyer declares; not paid to the supplier
            });
        }

        // The usual codes, so the page is usable at once. Nothing is applied to documents until a default is chosen.
        $now = now();
        DB::table('tax_codes')->insert([
            ['code' => 'V18', 'name' => 'VAT 18% - standard', 'rate_bp' => 1800, 'kind' => 'standard', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'V0', 'name' => 'VAT 0%', 'rate_bp' => 0, 'kind' => 'zero', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'EX', 'name' => 'VAT exempt', 'rate_bp' => 0, 'kind' => 'exempt', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'RC18', 'name' => 'Reverse charge 18%', 'rate_bp' => 1800, 'kind' => 'reverse', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        foreach (['purchase_orders', 'invoices'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['tax_cents', 'reverse_tax_cents']));
        }
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tax_code_id');
            $table->dropColumn(['tax_rate_bp', 'tax_kind', 'tax_cents']);
        });
        Schema::table('purchase_order_items', function (Blueprint $table) {
            foreach (['tax_code_id', 'cost_center_id', 'project_id', 'ledger_account_id'] as $col) {
                $table->dropConstrainedForeignId($col);
            }
            $table->dropColumn(['tax_rate_bp', 'tax_kind', 'tax_cents']);
        });
        foreach (['requisition_items', 'rfq_items'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('cost_center_id');
                $table->dropConstrainedForeignId('project_id');
            });
        }
        Schema::table('categories', fn (Blueprint $table) => $table->dropConstrainedForeignId('ledger_account_id'));
        Schema::dropIfExists('ledger_accounts');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('cost_centers');
        Schema::dropIfExists('tax_codes');
    }
};
