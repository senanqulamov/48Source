<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Patch 43 - depth for planning & control: a savings pipeline for category management,
 * and a work breakdown structure for the project system.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('savings_initiatives', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->string('lever', 20)->default('negotiate'); // consolidate, negotiate, substitute, demand
            $t->unsignedBigInteger('target_cents')->default(0);
            $t->string('stage', 12)->default('identified'); // identified, in_progress, realized
            $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('note')->nullable();
            $t->timestamps();
            $t->index(['category_id', 'stage']);
        });

        Schema::create('wbs_elements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('code', 30);
            $t->string('name');
            $t->unsignedBigInteger('budget_cents')->default(0);
            $t->unsignedTinyInteger('progress')->default(0); // 0-100
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
            $t->index('project_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wbs_elements');
        Schema::dropIfExists('savings_initiatives');
    }
};
