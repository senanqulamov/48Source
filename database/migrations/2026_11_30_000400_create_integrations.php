<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** API keys for other systems, outgoing notifications (webhooks), and a log of everything sent and received. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_keys', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('prefix', 16);
            $t->string('token_hash', 64)->unique();
            $t->boolean('can_write')->default(false);
            $t->unsignedBigInteger('calls')->default(0);
            $t->timestamp('last_used_at')->nullable();
            $t->string('last_ip', 45)->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('webhooks', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('url', 500);
            $t->text('secret');
            $t->json('events');
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('failures')->default(0);
            $t->timestamp('last_ok_at')->nullable();
            $t->timestamps();
        });
        Schema::create('integration_logs', function (Blueprint $t) {
            $t->id();
            $t->string('direction', 3);   // out, in
            $t->string('channel', 20);    // webhook, api
            $t->string('event', 80);
            $t->string('reference', 60)->nullable();
            $t->string('status', 12)->default('pending'); // pending, ok, failed
            $t->unsignedSmallInteger('http_status')->nullable();
            $t->string('message', 500)->nullable();
            $t->longText('payload')->nullable();
            $t->foreignId('webhook_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('api_key_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->timestamp('next_try_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'next_try_at']);
            $t->index(['channel', 'created_at']);
        });
        foreach (['suppliers', 'purchase_orders', 'invoices'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->string('external_ref', 80)->nullable();
                $t->timestamp('synced_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['suppliers', 'purchase_orders', 'invoices'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['external_ref', 'synced_at']));
        }
        Schema::dropIfExists('integration_logs');
        Schema::dropIfExists('webhooks');
        Schema::dropIfExists('api_keys');
    }
};
