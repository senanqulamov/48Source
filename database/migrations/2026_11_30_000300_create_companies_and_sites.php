<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The legal entities that buy and the places goods are delivered to. Optional: documents without them keep working. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name', 160);
            $t->string('tax_number', 40)->nullable();
            $t->string('address', 255)->nullable();
            $t->string('city', 80)->nullable();
            $t->string('currency', 3)->default('USD');
            $t->boolean('vat_payer')->default(true);
            $t->boolean('is_default')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('sites', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('code', 20)->unique();
            $t->string('name', 160);
            $t->string('type', 20)->default('office'); // office, site, warehouse, depot, store, other
            $t->string('address', 255);
            $t->string('contact_name', 120)->nullable();
            $t->string('contact_phone', 40)->nullable();
            $t->string('receiving_hours', 80)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        foreach (['requisitions', 'rfqs', 'purchase_orders'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
                $t->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['requisitions', 'rfqs', 'purchase_orders'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropConstrainedForeignId('site_id');
                $t->dropConstrainedForeignId('company_id');
            });
        }
        Schema::dropIfExists('sites');
        Schema::dropIfExists('companies');
    }
};
