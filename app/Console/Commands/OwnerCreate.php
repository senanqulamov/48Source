<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/** Creates or promotes the vendor owner (super admin). Hidden from the customer's user list. */
class OwnerCreate extends Command
{
    protected $signature = 'owner:create {email?}';

    protected $description = 'Create or promote the vendor owner (super admin) for the control console';

    public function handle(): int
    {
        $email = $this->argument('email') ?: $this->ask('Owner email');
        $name = $this->ask('Owner name', 'Owner');
        $password = $this->secret('Owner password (input hidden)');
        if (strlen((string) $password) < 12) {
            $this->error('Use at least 12 characters.');

            return self::FAILURE;
        }
        if ($password !== $this->secret('Repeat the password')) {
            $this->error('The passwords do not match.');

            return self::FAILURE;
        }
        $owner = User::updateOrCreate(['email' => $email], [
            'name' => $name,
            'password' => Hash::make($password),
            'role' => 'owner',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $this->info('Owner ready: '.$owner->email);
        $this->line('Sign in to 48Source normally with this account. The "Owner" group with the Control console shows only to you.');

        return self::SUCCESS;
    }
}
