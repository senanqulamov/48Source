<?php

namespace App\Services;

use App\Models\FeatureFlag;
use App\Models\OutboxEmail;
use App\Models\SignIn;
use App\Models\User;
use App\Support\Audit;
use App\Support\Notifier;
use App\Support\Perm;
use App\Support\SecurityPolicy;
use App\Support\Translator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/** Applies the security policy: passwords, the account lock, sign-in codes, known devices and the sign-in history. */
final class AccountSecurity
{
    public const DEVICE_COOKIE = 'device48';

    /** Passwords found at the top of every leaked list, written without spaces and signs. */
    public const COMMON = [
        'password', 'password1', 'password12', 'password123', 'password1234', 'passw0rd', 'pa55word', 'qwerty', 'qwerty123', 'qwertyuiop', 'qwerty12345', '1q2w3e4r', '1q2w3e4r5t', '1qaz2wsx', '1qaz2wsx3edc',
        'zaq12wsx', 'asdfghjkl', 'asdf1234', 'zxcvbnm123', 'abc123', 'abcd1234', 'abc12345', 'a1b2c3d4', 'a1b2c3d4e5', '123456789a', '1234567890a', 'a123456789', 'aa123456', 'aa12345678', 'qwe123456', 'q1w2e3r4',
        'q1w2e3r4t5', 'iloveyou1', 'iloveyou123', 'welcome1', 'welcome123', 'welcome2024', 'welcome2025', 'welcome2026', 'letmein123', 'admin123', 'admin1234', 'admin12345', 'administrator1', 'changeme123',
        'monkey123', 'dragon123', 'football1', 'football123', 'baseball1', 'superman1', 'superman123', 'sunshine1', 'sunshine123', 'princess1', 'princess123', 'master123', 'michael1', 'shadow123', 'trustno1',
        'test1234', 'test12345', 'testtest1', 'secret123', 'summer2024', 'summer2025', 'summer2026', 'winter2024', 'winter2025', 'winter2026', 'spring2025', 'spring2026', 'autumn2025', 'autumn2026',
    ];

    /** The part of the password rule that does not depend on the person: length, letters, digits and, when asked for, a symbol. */
    public static function base(): Password
    {
        $rule = Password::min(SecurityPolicy::int('password_min'))->letters()->numbers();

        return SecurityPolicy::on('password_symbol') ? $rule->symbols() : $rule;
    }

    /**
     * Everything a new password has to pass. Give the person when there is one, so that their own name and
     * their earlier passwords are refused too.
     *
     * @param  array<int, string>  $words  more words the password may not contain, such as the company name
     * @return array<int, mixed>
     */
    public static function passwordRules(?User $user = null, array $words = []): array
    {
        return ['required', 'string', 'max:200', self::base(), function (string $attribute, mixed $value, \Closure $fail) use ($user, $words) {
            $value = (string) $value;
            if (SecurityPolicy::on('password_common') && self::wellKnown($value, array_merge($words, $user ? [$user->email, $user->name] : []))) {
                $fail('Choose a password that is harder to guess: this one is well known or contains your name, your email or 48Source.');

                return;
            }
            $keep = SecurityPolicy::int('password_history');
            if ($user && $user->exists && $keep > 0) {
                $old = DB::table('password_histories')->where('user_id', $user->id)->orderByDesc('id')->limit($keep)->pluck('password')->all();
                foreach (array_merge([(string) $user->password], $old) as $hash) {
                    if ($hash !== '' && Hash::check($value, $hash)) {
                        $fail('You used this password before. Choose one you have not used here.');

                        return;
                    }
                }
            }
        }];
    }

    /** A password from the well-known list, or one built on the person's own name, email or the product name. */
    public static function wellKnown(string $password, array $words = []): bool
    {
        $flat = (string) preg_replace('~[^\p{L}\p{N}]+~u', '', mb_strtolower($password));
        if ($flat === '' || in_array($flat, self::COMMON, true) || str_contains($flat, '48source')) {
            return true;
        }
        foreach ($words as $word) {
            $word = mb_strtolower((string) $word);
            foreach (preg_split('~[^\p{L}\p{N}]+~u', str_contains($word, '@') ? Str::before($word, '@') : $word) ?: [] as $part) {
                if (mb_strlen($part) >= 4 && str_contains($flat, $part)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Saves a password the person chose, remembers that it was used, and opens a locked account. */
    public static function setPassword(User $u, string $plain): void
    {
        $u->forceFill(['password' => $plain, 'password_changed_at' => now(), 'failed_logins' => 0, 'locked_until' => null])->save();
        DB::table('password_histories')->insert(['user_id' => $u->id, 'password' => $u->password, 'created_at' => now()]);
        $keep = DB::table('password_histories')->where('user_id', $u->id)->orderByDesc('id')->limit(24)->pluck('id');
        DB::table('password_histories')->where('user_id', $u->id)->whereNotIn('id', $keep)->delete();
    }

    public static function passwordExpired(User $u): bool
    {
        $days = SecurityPolicy::int('password_days');

        return $days > 0 && $u->password_changed_at !== null && $u->password_changed_at->lt(now()->subDays($days));
    }

    /** Minutes until a locked account opens by itself; 0 when only an administrator can open it; null when it is not locked. */
    public static function lockedFor(User $u): ?int
    {
        if (! $u->locked_until) {
            return null;
        }
        if ($u->locked_until->isPast()) {
            $u->forceFill(['locked_until' => null, 'failed_logins' => 0])->save();

            return null;
        }

        return $u->locked_until->gt(now()->addYear()) ? 0 : max(1, (int) ceil(now()->diffInSeconds($u->locked_until) / 60));
    }

    /**
     * Counts a wrong password and locks the account when the policy says so.
     *
     * @return int|null tries left before the lock; 0 when the account is locked now; null when the policy never locks
     */
    public static function wrongPassword(User $u): ?int
    {
        $after = SecurityPolicy::int('lock_after');
        $n = (int) $u->failed_logins + 1;
        if ($after > 0 && $n >= $after) {
            $minutes = SecurityPolicy::int('lock_minutes');
            $u->forceFill(['failed_logins' => $n, 'locked_until' => $minutes > 0 ? now()->addMinutes($minutes) : now()->addYears(20)])->save();
            self::record($u, $u->email, 'failed', 'Wrong password, account locked');
            Audit::log('Users', 'The account was locked after wrong passwords', $u);
            Notifier::admins("{$u->name} was locked after {$n} wrong passwords.", route('users.show', ['user' => $u->id, 'tab' => 'security'], false), 'Users');
            self::mail($u, 'Your 48Source account was locked', $minutes > 0
                ? 'Somebody typed a wrong password for your account several times, so it is locked for a while. If it was not you, choose a new password after it opens.'
                : 'Somebody typed a wrong password for your account several times, so it is locked. An administrator of your organisation can unlock it.');

            return 0;
        }
        $u->forceFill(['failed_logins' => $n])->save();
        self::record($u, $u->email, 'failed', 'Wrong password');

        return $after > 0 ? $after - $n : null;
    }

    public static function unlock(User $u): void
    {
        $u->forceFill(['failed_logins' => 0, 'locked_until' => null])->save();
        Audit::log('Users', 'Unlocked the account', $u);
    }

    /** Whether the policy makes this person type a sign-in code whatever they chose themselves. */
    public static function codeRequired(User $u): bool
    {
        return in_array(Perm::keyOf($u), SecurityPolicy::codeRoles(), true);
    }

    public static function needsCode(User $u): bool
    {
        return ($u->two_factor || self::codeRequired($u)) && ! self::trusted($u);
    }

    /** Whether this browser was marked "do not ask here" by the person and the mark is still good. */
    public static function trusted(User $u): bool
    {
        $token = (string) request()->cookie(self::DEVICE_COOKIE, '');

        return SecurityPolicy::int('remember_days') > 0 && $token !== ''
            && DB::table('trusted_devices')->where('user_id', $u->id)->where('token', hash('sha256', $token))->where('expires_at', '>', now())->exists();
    }

    public static function trust(User $u): void
    {
        $days = SecurityPolicy::int('remember_days');
        if ($days < 1) {
            return;
        }
        $token = Str::random(48);
        DB::table('trusted_devices')->where('user_id', $u->id)->where('expires_at', '<', now())->delete();
        DB::table('trusted_devices')->insert(['user_id' => $u->id, 'token' => hash('sha256', $token), 'device' => UserAccounts::device((string) request()->userAgent()), 'expires_at' => now()->addDays($days), 'created_at' => now()]);
        Cookie::queue(self::DEVICE_COOKIE, $token, $days * 1440);
    }

    /** Every device asks for the code again. */
    public static function forgetDevices(User $u): int
    {
        return DB::table('trusted_devices')->where('user_id', $u->id)->delete();
    }

    /** Signs the person in after the password, and the code when one was asked for, were right. */
    public static function complete(User $u, bool $remember, bool $withCode = false): void
    {
        Auth::login($u, $remember);
        session()->regenerate();
        $device = UserAccounts::device((string) request()->userAgent());
        $before = SignIn::where('user_id', $u->id)->where('result', 'ok');
        $new = (clone $before)->exists() && ! (clone $before)->where('device', $device)->exists();
        $fill = ['last_login_at' => now(), 'failed_logins' => 0, 'locked_until' => null];
        if (SecurityPolicy::on('single_session')) {
            // A new key ends every older session of this person the next time it asks for a page.
            $fill['session_key'] = Str::random(40);
            session(['session_key' => $fill['session_key']]);
        }
        $u->forceFill($fill)->save();
        session(['signed_in_at' => time(), 'seen_at' => time()]);
        self::record($u, $u->email, 'ok', $withCode ? 'Password and email code' : 'Password', $new);
        Audit::log('Auth', $withCode ? 'Signed in with an email code' : 'Signed in');
        if ($new && SecurityPolicy::on('notify_new_device')) {
            Notifier::admins("{$u->name} signed in on a new device: {$device}.", route('users.show', ['user' => $u->id, 'tab' => 'security'], false), 'Users');
            self::mail($u, 'New sign-in to your 48Source account', 'Your account was just used on a device we have not seen before. If it was you, nothing needs to be done. If not, choose a new password now.');
        }
    }

    public static function record(?User $u, string $email, string $result, ?string $reason = null, bool $newDevice = false): SignIn
    {
        return SignIn::create(['user_id' => $u?->id, 'email' => mb_substr(mb_strtolower(trim($email)), 0, 190), 'result' => $result, 'reason' => $reason, 'ip' => request()->ip(),
            'device' => UserAccounts::device((string) request()->userAgent()), 'new_device' => $newDevice]);
    }

    /** The history is kept for twelve months. */
    public static function prune(): int
    {
        return SignIn::where('created_at', '<', now()->subMonths(12))->delete();
    }

    private static function mail(User $u, string $subject, string $body): void
    {
        if (! FeatureFlag::isOn('email_notifications')) {
            return;
        }
        $locale = $u->locale ?: 'en';
        Notifier::deliver(OutboxEmail::create(['user_id' => $u->id, 'to' => $u->email, 'subject' => Translator::text($subject, $locale), 'body' => Translator::text($body, $locale), 'url' => null, 'area' => 'Users']));
    }
}
