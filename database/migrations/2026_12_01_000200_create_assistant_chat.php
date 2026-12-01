<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The built-in helper: what people asked and how it answered, and answers an administrator taught it. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistant_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('question', 500);
            $t->string('lang', 2);
            $t->string('kind', 20);
            $t->string('topic', 80)->nullable();
            $t->boolean('confident')->default(true);
            $t->json('answer');
            $t->boolean('helpful')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'id']);
        });
        Schema::create('assistant_notes', function (Blueprint $t) {
            $t->id();
            $t->string('question_en', 300)->nullable();
            $t->text('answer_en')->nullable();
            $t->string('question_az', 300)->nullable();
            $t->text('answer_az')->nullable();
            $t->string('question_ru', 300)->nullable();
            $t->text('answer_ru')->nullable();
            $t->string('keywords', 300)->nullable();
            $t->boolean('is_active')->default(true);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assistant_notes');
        Schema::dropIfExists('assistant_messages');
    }
};
