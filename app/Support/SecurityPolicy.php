<?php

namespace App\Support;

/** The rules every account follows. Kept in the settings table under "security."; a value not set yet uses the default here. */
final class SecurityPolicy
{
    /** key => [default, allowed values or [min, max]] */
    public const RULES = [
        'password_min' => [10, [8, 64]],
        'password_symbol' => [0, [0, 1]],
        'password_common' => [1, [0, 1]],
        'password_days' => [0, [0, 30, 60, 90, 180, 365]],
        'password_history' => [0, [0, 24]],
        'remember_days' => [0, [0, 7, 30]],
        'idle_minutes' => [0, [0, 15, 30, 60, 240]],
        'max_hours' => [0, [0, 8, 12, 24, 168]],
        'single_session' => [0, [0, 1]],
        'lock_after' => [5, [0, 20]],
        'lock_minutes' => [15, [0, 5, 15, 60, 1440]],
        'notify_new_device' => [1, [0, 1]],
        'invite_days' => [7, [1, 3, 7, 14, 30]],
    ];

    /** Whether a rule is a list of choices (true) or a range (false). */
    public static function isChoice(string $key): bool
    {
        return count(self::RULES[$key][1]) !== 2 || self::RULES[$key][1] === [0, 1];
    }

    public static function int(string $key): int
    {
        return self::clean($key, Setting::int('security.'.$key, self::RULES[$key][0]));
    }

    public static function on(string $key): bool
    {
        return self::int($key) === 1;
    }

    /** A value brought inside what the rule allows; anything else falls back to the default. */
    public static function clean(string $key, mixed $value): int
    {
        [$default, $allowed] = self::RULES[$key];
        if (! is_numeric($value)) {
            return $default;
        }
        $value = (int) $value;
        if (self::isChoice($key)) {
            return in_array($value, $allowed, true) ? $value : $default;
        }

        return max($allowed[0], min($allowed[1], $value));
    }

    /** @return array<int, string> role keys (built-in or custom:{id}) that always get a sign-in code */
    public static function codeRoles(): array
    {
        return array_values(array_filter(explode(',', (string) Setting::get('security.two_factor_roles', ''))));
    }

    /** @return array<string, int|array<int, string>> */
    public static function all(): array
    {
        $out = [];
        foreach (array_keys(self::RULES) as $key) {
            $out[$key] = self::int($key);
        }
        $out['two_factor_roles'] = self::codeRoles();

        return $out;
    }

    /**
     * Saves the rules that differ from what is kept and tells which ones changed.
     *
     * @return array<int, string>
     */
    public static function save(array $values): array
    {
        $changed = [];
        foreach (array_keys(self::RULES) as $key) {
            // A choice that is not on the list is left as it was.
            if (array_key_exists($key, $values) && is_numeric($values[$key]) && (! self::isChoice($key) || in_array((int) $values[$key], self::RULES[$key][1], true))) {
                $next = self::clean($key, $values[$key]);
                if ($next !== self::int($key)) {
                    Setting::set('security.'.$key, $next);
                    $changed[] = $key;
                }
            }
        }
        if (array_key_exists('two_factor_roles', $values)) {
            $roles = array_values(array_intersect(array_keys(Perm::matrix()), array_map('strval', (array) $values['two_factor_roles'])));
            if ($roles !== self::codeRoles()) {
                Setting::set('security.two_factor_roles', implode(',', $roles));
                $changed[] = 'two_factor_roles';
            }
        }
        self::applyLinkLifetime();

        return $changed;
    }

    /**
     * Invitation links live as long as the policy says. A link asked for with "Forgot your password?" still
     * works for 60 minutes only: that is checked where the new password is saved.
     */
    public static function applyLinkLifetime(): void
    {
        $minutes = max(60, self::int('invite_days') * 1440);
        if ((int) config('auth.passwords.users.expire') !== $minutes) {
            config(['auth.passwords.users.expire' => $minutes]);
            app()->forgetInstance('auth.password');
            \Illuminate\Support\Facades\Password::clearResolvedInstance('auth.password');
        }
    }
}
