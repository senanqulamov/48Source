<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The structure of the buying organisation: a holding with its companies, a head for each of them,
 * and departments that belong to the holding or to one company. Sites already belong to a company.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $t) {
            $t->foreignId('parent_id')->nullable()->index();
            $t->boolean('is_group')->default(false);
            $t->foreignId('head_id')->nullable();
        });
        // Two companies may each have a department called Finance: the name is unique inside one company, which the form checks.
        Schema::table('departments', function (Blueprint $t) {
            $t->dropUnique(['name']);
        });
        Schema::table('departments', function (Blueprint $t) {
            $t->foreignId('company_id')->nullable()->index();
            $t->index('name');
        });
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $t) {
            $t->dropIndex(['name']);
            $t->dropIndex(['company_id']);
        });
        Schema::table('departments', fn (Blueprint $t) => $t->dropColumn('company_id'));
        Schema::table('companies', fn (Blueprint $t) => $t->dropColumn(['parent_id', 'is_group', 'head_id']));
    }
};
