<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use App\Services\AccountSecurity;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.guest')]
#[Title('Choose a new password')]
class ResetPassword extends Component
{
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = (string) request()->query('email', '');
    }

    public function save()
    {
        $email = mb_strtolower(trim($this->email));
        $account = User::where('email', $email)->first();
        $this->validate(['email' => 'required|email', 'password' => array_merge(['confirmed'], AccountSecurity::passwordRules($account))]);
        // An invitation lives as long as the security policy says; a link asked for with "Forgot your password?" works for 60 minutes.
        if ($account && $account->status !== 'invited') {
            $made = DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))->where('email', $email)->value('created_at');
            if ($made && Carbon::parse($made)->lt(now()->subMinutes(60))) {
                throw ValidationException::withMessages(['email' => 'This link is not valid any more. Ask for a new one.']);
            }
        }
        $status = Password::reset(
            ['email' => mb_strtolower(trim($this->email)), 'password' => $this->password, 'password_confirmation' => $this->password_confirmation, 'token' => $this->token],
            function (User $user, string $password) {
                // An invited user proves ownership of the address by using the emailed link.
                AccountSecurity::setPassword($user, $password);
                AccountSecurity::forgetDevices($user);
                $user->forceFill(['remember_token' => Str::random(60), 'status' => $user->status === 'invited' ? 'active' : $user->status, 'email_verified_at' => $user->email_verified_at ?? now()])->save();
                event(new PasswordReset($user));
            }
        );
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'This link is not valid any more. Ask for a new one.']);
        }

        return redirect()->route('login')->with('status', 'Your password is set. Sign in with it now.');
    }

    public function render()
    {
        // Who invited the person is told only to someone who holds the real link.
        $account = User::where('email', mb_strtolower(trim($this->email)))->first();
        $invited = $account && $account->status === 'invited' && Password::broker()->tokenExists($account, $this->token);

        return view('livewire.auth.reset-password', ['invited' => $invited, 'inviter' => $invited ? $account->inviter?->name : null, 'role' => $invited ? $account->roleLabel() : null]);
    }
}
