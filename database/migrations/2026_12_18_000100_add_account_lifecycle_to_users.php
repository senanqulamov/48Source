<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who invited an account and with which note, and who decided on a self-registered one.
 * users.status gains two values: pending (registered, waits for an administrator) and rejected.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('position', 120)->nullable()->after('department');
            $t->foreignId('invited_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $t->timestamp('invited_at')->nullable()->after('invited_by');
            $t->string('invite_note', 500)->nullable()->after('invited_at');
            $t->foreignId('decided_by')->nullable()->after('invite_note')->constrained('users')->nullOnDelete();
            $t->timestamp('decided_at')->nullable()->after('decided_by');
            $t->string('decision_note', 500)->nullable()->after('decided_at');
            $t->boolean('self_registered')->default(false)->after('decision_note');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('invited_by');
            $t->dropConstrainedForeignId('decided_by');
            $t->dropColumn(['position', 'invited_at', 'invite_note', 'decided_at', 'decision_note', 'self_registered']);
        });
    }
};
