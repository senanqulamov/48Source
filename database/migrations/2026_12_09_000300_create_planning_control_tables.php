<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Patch 42 - Planning & Control: a strategy per spend category, and milestones for projects.
 * Cost-centre and project budgets already live on their own tables; these add what was missing.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('strategy', 20)->default('routine'); // strategic, leverage, bottleneck, routine
            $t->unsignedBigInteger('target_saving_cents')->nullable();
            $t->foreignId('lead_id')->nullable()->constrained('users')->nullOnDelete();
            $t->date('review_on')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::create('project_milestones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->date('due_on')->nullable();
            $t->string('status', 10)->default('open'); // open, done
            $t->timestamp('done_at')->nullable();
            $t->timestamps();
            $t->index(['project_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_milestones');
        Schema::dropIfExists('category_plans');
    }
};
