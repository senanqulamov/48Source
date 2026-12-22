<?php

use App\Support\CompanyRoles;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Access follows the job. The roles of company people (director, head of department, procurement, finance,
 * storekeeper, field worker, employee) replace the one "Buyer" role; a position carries its role.
 * A role says which steps of a purchase its people can be given. One person can be the owner of the organisation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $t) {
            $t->string('code', 30)->nullable()->unique()->after('base');
            $t->json('steps')->nullable()->after('description');
        });
        Schema::table('positions', function (Blueprint $t) {
            $t->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('is_owner')->default(false)->after('role_id');
        });

        CompanyRoles::flush();
        $now = now();
        $ids = [];
        foreach (CompanyRoles::ROLES as $code => [$name, $text, $perms, $steps]) {
            $taken = DB::table('roles')->where('name', $name)->exists();
            $ids[$code] = DB::table('roles')->insertGetId(['name' => $taken ? $name.' (company)' : $name, 'base' => 'buyer', 'code' => $code, 'description' => $text,
                'steps' => json_encode($steps), 'created_at' => $now, 'updated_at' => $now]);
            foreach (array_keys(\App\Support\Perm::MODULES) as $module) {
                $a = $perms[$module] ?? '';
                $a .= (str_contains($a, 'V') ? 'X' : '').(str_contains($a, 'E') ? 'D' : '');
                DB::table('role_permissions')->insert(['role' => 'custom:'.$ids[$code], 'module' => $module, 'abilities' => $a, 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        // Every position gets the role its name stands for; it can be changed on the Positions page.
        foreach (DB::table('positions')->get(['id', 'name']) as $p) {
            DB::table('positions')->where('id', $p->id)->update(['role_id' => $ids[CompanyRoles::guess((string) $p->name)]]);
        }
        // Company people take the role of their position. Someone without a position keeps what they could do: procurement.
        $byUser = DB::table('employees')->join('positions', 'positions.id', '=', 'employees.position_id')->whereNotNull('employees.user_id')->pluck('positions.role_id', 'employees.user_id');
        foreach (DB::table('users')->where('role', 'buyer')->whereNull('role_id')->pluck('id') as $id) {
            DB::table('users')->where('id', $id)->update(['role_id' => $byUser[$id] ?? $ids['procurement']]);
        }
        CompanyRoles::flush();
        \App\Support\Perm::flush();
        // The organisation has an owner from the start: the first administrator.
        if ($first = DB::table('users')->where('role', 'admin')->orderBy('id')->value('id')) {
            DB::table('users')->where('id', $first)->update(['is_owner' => true]);
        }
    }

    public function down(): void
    {
        $ids = DB::table('roles')->whereNotNull('code')->pluck('id');
        DB::table('users')->whereIn('role_id', $ids)->update(['role_id' => null]);
        DB::table('role_permissions')->whereIn('role', $ids->map(fn ($id) => 'custom:'.$id))->delete();
        Schema::table('positions', fn (Blueprint $t) => $t->dropConstrainedForeignId('role_id'));
        DB::table('roles')->whereIn('id', $ids)->delete();
        Schema::table('roles', fn (Blueprint $t) => $t->dropColumn(['code', 'steps']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_owner'));
    }
};
