<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Roles of your own, two more permissions (X export, D delete) and exceptions for one person.
 * Saved permissions gain X wherever they had View and D wherever they had Edit, so nobody loses what they could do.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('name', 60)->unique();
            $t->string('base', 30); // the built-in role it behaves as: admin, buyer, supplier, seller, market_worker, supplier_worker
            $t->string('description', 200)->nullable();
            $t->timestamps();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('role_id')->nullable()->after('role')->constrained('roles')->nullOnDelete();
        });
        Schema::create('user_permissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('module', 30);
            $t->char('ability', 1);
            $t->boolean('granted'); // true: given on top of the role, false: taken away from it
            $t->string('reason', 200);
            $t->date('until')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['user_id', 'module', 'ability']);
        });
        Schema::table('role_permissions', function (Blueprint $t) {
            $t->string('abilities', 8)->default('')->change();
        });
        foreach (DB::table('role_permissions')->get() as $row) {
            $a = (string) $row->abilities;
            $a .= (str_contains($a, 'V') && ! str_contains($a, 'X') ? 'X' : '').(str_contains($a, 'E') && ! str_contains($a, 'D') ? 'D' : '');
            DB::table('role_permissions')->where('id', $row->id)->update(['abilities' => $a]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_permissions');
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('role_id');
        });
        Schema::dropIfExists('roles');
        foreach (DB::table('role_permissions')->get() as $row) {
            DB::table('role_permissions')->where('id', $row->id)->update(['abilities' => str_replace(['X', 'D'], '', (string) $row->abilities)]);
        }
    }
};
