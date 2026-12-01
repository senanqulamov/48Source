<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A person's own named sets of search, filters, sorting and columns on a list page. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_views', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('page', 120);
            $t->string('name', 60);
            $t->json('state');
            $t->boolean('is_default')->default(false);
            $t->timestamps();
            $t->unique(['user_id', 'page', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_views');
    }
};
