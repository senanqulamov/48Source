<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Reviews of the helper's answers: a score, a comment and a better answer, written by an administrator. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistant_reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('assistant_message_id')->constrained()->cascadeOnDelete();
            $t->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            // admin: from the administrator's pages; user: a person's own comment, when that is switched on.
            $t->string('source', 10)->default('admin');
            $t->unsignedTinyInteger('score')->nullable();
            $t->boolean('helpful')->nullable();
            $t->text('comment')->nullable();
            $t->text('corrected_answer')->nullable();
            $t->timestamps();
            $t->unique(['assistant_message_id', 'reviewer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assistant_reviews');
    }
};
