<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Every person of the organisation is a user, and every staff account has its place in Workforce.
 * Accounts that were made before this rule get their Workforce record here; nothing else changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employees') && Schema::hasTable('users')) {
            app(\App\Services\WorkforceService::class)->seedFromUsers();
        }
    }

    public function down(): void
    {
        // The records stay: they may carry leave, documents and history by now.
    }
};
