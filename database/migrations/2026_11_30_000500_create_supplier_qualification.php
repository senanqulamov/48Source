<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A qualification form the buyer designs, filled in by a registering supplier and reviewed before approval. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qualification_questions', function (Blueprint $t) {
            $t->id();
            $t->string('section', 80)->default('General');
            $t->string('text', 300);
            $t->string('help', 300)->nullable();
            $t->string('type', 12)->default('text'); // text, number, yes_no, choice, file
            $t->json('options')->nullable();
            $t->boolean('is_required')->default(true);
            $t->unsignedSmallInteger('weight')->default(1); // 0 = not scored
            $t->unsignedInteger('position')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('supplier_qualifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('status', 12)->default('draft'); // draft, submitted, returned, approved, rejected
            $t->unsignedSmallInteger('score')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->string('review_note', 500)->nullable();
            $t->timestamps();
        });
        Schema::create('qualification_answers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_qualification_id')->constrained()->cascadeOnDelete();
            $t->foreignId('qualification_question_id')->nullable()->constrained()->nullOnDelete();
            $t->string('section', 80);
            $t->string('question', 300);
            $t->string('type', 12);
            $t->unsignedSmallInteger('weight')->default(1);
            $t->text('value')->nullable();
            $t->string('path', 255)->nullable();
            $t->string('original_name', 255)->nullable();
            $t->string('verdict', 8)->nullable(); // ok, flag
            $t->string('reviewer_note', 300)->nullable();
            $t->timestamps();
            $t->unique(['supplier_qualification_id', 'qualification_question_id'], 'qa_once');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qualification_answers');
        Schema::dropIfExists('supplier_qualifications');
        Schema::dropIfExists('qualification_questions');
    }
};
