<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Services\AccountSecurity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.guest')]
#[Title('Sign in')]
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    /** Shown after a wrong password: the link that sends a new one. */
    public bool $wrong = false;

    public function login()
    {
        $this->validate(['email' => 'required|email', 'password' => 'required|string']);
        $email = mb_strtolower(trim($this->email));
        // A flood guard for one address from one place; the lock of the account itself follows the security policy.
        $key = 'login:'.$email.'|'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 20)) {
            throw ValidationException::withMessages(['email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }
        RateLimiter::hit($key, 60);
        $user = User::where('email', $email)->first();
        $closed = ['disabled' => ['Account deactivated', 'This account has been deactivated. Contact your administrator.'],
            'pending' => ['Waiting for approval', 'This account is waiting for approval by an administrator. You will get an email when it is decided.'],
            'rejected' => ['Registration rejected', 'This registration was not approved. Contact the administrator of the organisation.'],
            'invited' => ['Password not set yet', 'Set your password first, using the link in your invitation email.']];
        if ($user && isset($closed[$user->status])) {
            AccountSecurity::record($user, $email, 'blocked', $closed[$user->status][0]);
            throw ValidationException::withMessages(['email' => $closed[$user->status][1]]);
        }
        if ($user && ($minutes = AccountSecurity::lockedFor($user)) !== null) {
            AccountSecurity::record($user, $email, 'blocked', 'Account locked');
            throw ValidationException::withMessages(['email' => self::lockedText($minutes)]);
        }
        if (! $user || ! Auth::validate(['email' => $email, 'password' => $this->password])) {
            $this->wrong = true;
            $this->password = '';
            if (! $user) {
                AccountSecurity::record(null, $email, 'failed', 'Unknown email');
                throw ValidationException::withMessages(['email' => 'The email or password is not correct.']);
            }
            $left = AccountSecurity::wrongPassword($user);
            throw ValidationException::withMessages(['email' => match (true) {
                $left === 0 => self::lockedText((int) AccountSecurity::lockedFor($user->fresh())),
                $left !== null && $left <= 3 => "The email or password is not correct. {$left} tries left, then the account is locked.",
                default => 'The email or password is not correct.',
            }]);
        }
        RateLimiter::clear($key);
        if (AccountSecurity::needsCode($user)) {
            session(['2fa.user' => $user->id, '2fa.remember' => $this->remember]);
            TwoFactor::send($user);

            return redirect()->route('two-factor');
        }
        AccountSecurity::complete($user, $this->remember);

        return redirect()->intended(route('dashboard'));
    }

    private static function lockedText(int $minutes): string
    {
        return $minutes > 0
            ? "This account is locked after too many wrong passwords. Try again in {$minutes} minutes, or ask an administrator to unlock it."
            : 'This account is locked after too many wrong passwords. Ask an administrator to unlock it.';
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
