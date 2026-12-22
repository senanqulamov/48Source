<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\WorkforceService;
use Database\Seeders\Support\Fixture;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * The first administrator, and the only one a seeder makes. The address and the password are read from the
 * environment (ADMIN_EMAIL, ADMIN_PASSWORD, ADMIN_NAME) and are never written in a file of the project.
 * It runs in every environment and does nothing once an administrator exists: after that, admin rights are
 * given inside the application, by an administrator or the owner.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('role', 'admin')->exists()) {
            return;
        }
        $email = mb_strtolower(trim((string) config('procurement.admin.email')));
        $password = (string) config('procurement.admin.password');
        if ($email === '' && $password === '') {
            Fixture::note('Administrator', 'Not created: set ADMIN_EMAIL and ADMIN_PASSWORD in the environment, then run this seeder.');

            return;
        }
        $v = Validator::make(['email' => $email, 'password' => $password], ['email' => 'required|email|unique:users,email', 'password' => ['required', Password::defaults()]]);
        if ($v->fails()) {
            Fixture::note('Administrator', 'Not created: '.implode(' ', $v->errors()->all()));

            return;
        }
        $admin = User::create(['name' => trim((string) config('procurement.admin.name')) ?: 'Administrator', 'email' => $email, 'password' => $password, 'role' => 'admin', 'is_owner' => true,
            'status' => 'active', 'email_verified_at' => now()]);
        app(WorkforceService::class)->ensure($admin);
        Fixture::note('Administrator', "Created {$email}. This account is also the owner of the organisation.");
    }
}
