<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * License validation. The vendor's server signs a short license token with its private key; this
 * application carries only the matching public key, so it can check a license but never forge one.
 *
 * A token is base64url(payload json) . "." . base64url(signature). The payload holds the instance,
 * plan, seats and an expiry. The application refreshes the token from the server from time to time;
 * if the server cannot be reached, the last good token keeps it running until the grace period ends.
 */
final class License
{
    /** Licensing only takes effect when it is turned on AND fully configured. Otherwise nothing locks. */
    public static function active(): bool
    {
        return (bool) config('license.enforce')
            && config('license.server') !== ''
            && config('license.public_key') !== ''
            && config('license.instance') !== '';
    }

    public static function status(): array
    {
        if (! self::active()) {
            return ['valid' => true, 'enforced' => false, 'reason' => 'not enforced', 'plan' => 'Vendor mode', 'seats' => 0, 'expires' => null, 'grace' => false, 'grace_ends' => null, 'days_left' => null, 'instance' => config('license.instance'), 'checked_at' => Setting::get('license.checked_at')];
        }
        $token = Setting::get('license.token');
        $claims = $token ? self::verify($token) : null;
        $now = time();
        $valid = $claims !== null && ($claims['exp'] ?? 0) > $now;

        if ($valid) {
            Setting::set('license.good_at', $now);
        }
        $goodAt = (int) Setting::int('license.good_at', 0);
        $graceSecs = config('license.grace_days') * 86400;
        $inGrace = ! $valid && $goodAt > 0 && ($now - $goodAt) < $graceSecs;

        return [
            'valid' => $valid,
            'enforced' => true,
            'reason' => $valid ? 'valid' : ($claims === null ? 'not verified' : 'expired'),
            'plan' => $claims['plan'] ?? '-',
            'seats' => (int) ($claims['seats'] ?? 0),
            'instance' => $claims['instance'] ?? config('license.instance'),
            'expires' => isset($claims['exp']) ? date('Y-m-d', $claims['exp']) : null,
            'days_left' => isset($claims['exp']) ? (int) ceil(($claims['exp'] - $now) / 86400) : null,
            'grace' => $inGrace,
            'grace_ends' => $inGrace ? date('Y-m-d', $goodAt + $graceSecs) : null,
            'checked_at' => Setting::get('license.checked_at'),
        ];
    }

    public static function verify(string $token): ?array
    {
        $pub = base64_decode((string) config('license.public_key'), true);
        if ($pub === false || strlen($pub) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES || substr_count($token, '.') !== 1) {
            return null;
        }
        [$body, $sig] = explode('.', $token, 2);
        $payload = self::b64d($body);
        $signature = self::b64d($sig);
        if ($payload === '' || $signature === '' || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return null;
        }
        try {
            if (! sodium_crypto_sign_verify_detached($signature, $payload, $pub)) {
                return null;
            }
        } catch (\Throwable) {
            return null;
        }
        $claims = json_decode($payload, true);
        if (! is_array($claims) || ($claims['instance'] ?? null) !== config('license.instance')) {
            return null;
        }

        return $claims;
    }

    public static function refresh(): bool
    {
        if (! self::active()) {
            return false;
        }
        $server = config('license.server');
        try {
            $res = Http::timeout(6)->acceptJson()->post($server.'/license/verify', [
                'instance' => config('license.instance'),
                'key' => config('license.key'),
                'version' => config('app.version', ''),
            ]);
            Setting::set('license.checked_at', now()->toIso8601String());
            if ($res->ok() && is_string($token = $res->json('token')) && self::verify($token)) {
                Setting::set('license.token', $token);

                return true;
            }
        } catch (\Throwable) {
            Setting::set('license.last_error', now()->toIso8601String());
        }

        return false;
    }

    /** Keep the lock in step with the license. Locks when invalid past grace; lifts a license lock when valid again. */
    public static function reconcile(): void
    {
        if (! self::active()) {
            return;
        }
        self::refresh();
        $s = self::status();
        if (! $s['valid'] && ! $s['grace']) {
            if (! Lock::isLocked()) {
                Lock::lock('license', 'License could not be verified.');
            }
        } elseif ($s['valid'] && Lock::isLocked() && Lock::source() === 'license') {
            Lock::unlock();
        }
    }

    private static function b64d(string $s): string
    {
        $s = strtr($s, '-_', '+/');
        $pad = strlen($s) % 4;
        if ($pad) {
            $s .= str_repeat('=', 4 - $pad);
        }

        return (string) base64_decode($s, true);
    }
}
