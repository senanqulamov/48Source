<?php

namespace App\Support;

/** The whole-application lock. When on, every page shows the lock screen and every action is refused. */
final class Lock
{
    public static function isLocked(): bool
    {
        return Setting::get('app.locked') === '1';
    }

    public static function reason(): string
    {
        return (string) Setting::get('app.lock_reason', '');
    }

    /** Who turned the lock on: "owner" or "license". */
    public static function source(): string
    {
        return (string) Setting::get('app.lock_source', 'owner');
    }

    public static function lockedAt(): ?string
    {
        return Setting::get('app.locked_at');
    }

    public static function lock(string $source, string $reason): void
    {
        Setting::set('app.locked', 1);
        Setting::set('app.lock_source', $source);
        Setting::set('app.lock_reason', $reason);
        Setting::set('app.locked_at', now()->toIso8601String());
    }

    public static function unlock(): void
    {
        Setting::set('app.locked', 0);
        Setting::set('app.lock_reason', '');
        Setting::set('app.lock_source', '');
    }
}
