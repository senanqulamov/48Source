<?php

namespace App\Livewire\Auth;

use App\Services\AccountSecurity;
use App\Support\Audit;
use App\Support\SecurityPolicy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** A signed-in person whose password is older than the policy allows chooses a new one before anything else. */
#[Layout('components.layouts.guest')]
#[Title('Time for a new password')]
class PasswordExpired extends Component
{
    public string $current = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount()
    {
        if (! AccountSecurity::passwordExpired(Auth::user())) {
            return redirect()->route('dashboard');
        }
    }

    public function save()
    {
        $user = Auth::user();
        $this->validate(['current' => 'required', 'password' => array_merge(['confirmed', 'different:current'], AccountSecurity::passwordRules($user))], [], ['current' => 'current password', 'password' => 'new password']);
        if (! Hash::check($this->current, $user->password)) {
            $this->addError('current', 'The current password is not correct.');

            return null;
        }
        AccountSecurity::setPassword($user, $this->password);
        Audit::log('Auth', 'Changed password');

        return redirect()->intended(route('dashboard'))->with('toast', 'Password changed.');
    }

    public function render()
    {
        return view('livewire.auth.password-expired', ['days' => SecurityPolicy::int('password_days')]);
    }
}
