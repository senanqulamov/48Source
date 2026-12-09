<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Owner control console: what features are on, and the owner audit trail. The owner is a hidden user (role "owner"). */
return new class extends Migration
{
    public function up(): void
    {
        // One row per module, submodule or table the owner has turned off. Absent means on.
        Schema::create('feature_states', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->boolean('enabled')->default(true);
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('owner_audits', function (Blueprint $table) {
            $table->id();
            $table->string('actor')->default('owner');
            $table->string('action');
            $table->string('detail', 500)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_audits');
        Schema::dropIfExists('feature_states');
    }
};
