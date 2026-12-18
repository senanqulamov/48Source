<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Messages become an internal messenger: direct chats, groups and threads about a document
 * next to the conversations with suppliers that already exist.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $t) {
            $t->string('kind', 16)->default('supplier')->index();
            $t->text('description')->nullable();
            $t->string('direct_key', 40)->nullable()->unique();
        });
        Schema::table('conversations', function (Blueprint $t) {
            $t->unsignedBigInteger('supplier_id')->nullable()->change();
        });
        Schema::create('conversation_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role', 16)->default('member');
            $t->boolean('muted')->default(false);
            $t->timestamps();
            $t->unique(['conversation_id', 'user_id']);
            $t->index(['user_id', 'conversation_id']);
        });
        Schema::table('messages', function (Blueprint $t) {
            $t->string('kind', 16)->default('text');
            $t->unsignedBigInteger('reply_to_id')->nullable();
            $t->timestamp('edited_at')->nullable();
            $t->timestamp('deleted_at')->nullable();
            $t->timestamp('pinned_at')->nullable();
            $t->unsignedBigInteger('pinned_by')->nullable();
            $t->json('mentions')->nullable();
        });
        Schema::create('message_reactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('message_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('emoji', 16);
            $t->timestamps();
            $t->unique(['message_id', 'user_id', 'emoji']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('last_seen_at')->nullable();
            $t->json('message_prefs')->nullable();
        });
        DB::table('conversations')->whereNull('kind')->update(['kind' => 'supplier']);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['last_seen_at', 'message_prefs']));
        Schema::dropIfExists('message_reactions');
        Schema::table('messages', fn (Blueprint $t) => $t->dropColumn(['kind', 'reply_to_id', 'edited_at', 'deleted_at', 'pinned_at', 'pinned_by', 'mentions']));
        Schema::dropIfExists('conversation_members');
        DB::table('conversations')->whereNull('supplier_id')->delete();
        Schema::table('conversations', function (Blueprint $t) {
            $t->dropUnique(['direct_key']);
            $t->dropIndex(['kind']);
            $t->dropColumn(['kind', 'description', 'direct_key']);
        });
    }
};
