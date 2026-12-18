<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Sign-in history, account lock, password age and history, and devices that skip the sign-in code. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('password_changed_at')->nullable();
            $t->unsignedSmallInteger('failed_logins')->default(0);
            $t->timestamp('locked_until')->nullable();
            $t->string('session_key', 40)->nullable();
        });
        // Passwords that exist today count as chosen today, so an expiry rule does not lock everyone out at once.
        DB::table('users')->update(['password_changed_at' => now()]);

        Schema::create('password_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('password');
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('trusted_devices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('token', 64)->unique();
            $t->string('device', 120)->nullable();
            $t->dateTime('expires_at');
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('sign_ins', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('email', 190)->nullable();
            $t->string('result', 12);
            $t->string('reason', 120)->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('device', 120)->nullable();
            $t->boolean('new_device')->default(false);
            $t->timestamp('created_at')->nullable()->index();
            $t->index(['user_id', 'created_at']);
            $t->index(['result', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sign_ins');
        Schema::dropIfExists('trusted_devices');
        Schema::dropIfExists('password_histories');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['password_changed_at', 'failed_logins', 'locked_until', 'session_key']));
    }
};
