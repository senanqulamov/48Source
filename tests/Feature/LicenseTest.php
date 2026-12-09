<?php

namespace Tests\Feature;

use App\Support\License;
use App\Support\Lock;
use App\Support\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LicenseTest extends TestCase
{
    use RefreshDatabase;

    private string $secret;

    protected function setUp(): void
    {
        parent::setUp();
        $kp = sodium_crypto_sign_keypair();
        $this->secret = sodium_crypto_sign_secretkey($kp);
        config(['license.enforce' => true, 'license.server' => 'https://license.test', 'license.instance' => 'inst_T', 'license.public_key' => base64_encode(sodium_crypto_sign_publickey($kp)), 'license.grace_days' => 7]);
    }

    private function token(array $claims): string
    {
        $claims += ['instance' => 'inst_T', 'plan' => 'Business', 'seats' => 50, 'issued' => time()];
        $payload = json_encode($claims, JSON_UNESCAPED_SLASHES);
        $b = fn ($s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');

        return $b($payload).'.'.$b(sodium_crypto_sign_detached($payload, $this->secret));
    }

    public function test_only_a_genuine_unexpired_token_for_this_instance_verifies(): void
    {
        $this->assertNotNull(License::verify($this->token(['exp' => time() + 1000])));
        $this->assertNull(License::verify($this->token(['exp' => time() + 1000]).'x'));
        $this->assertNull(License::verify($this->token(['instance' => 'other', 'exp' => time() + 1000])));
        $other = sodium_crypto_sign_keypair();
        $payload = json_encode(['instance' => 'inst_T', 'exp' => time() + 1000], JSON_UNESCAPED_SLASHES);
        $forged = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=').'.'.rtrim(strtr(base64_encode(sodium_crypto_sign_detached($payload, sodium_crypto_sign_secretkey($other))), '+/', '-_'), '=');
        $this->assertNull(License::verify($forged), 'a token not signed by the vendor must fail');
    }

    public function test_an_expired_license_past_grace_locks_the_app_and_a_valid_one_lifts_it(): void
    {
        $mode = 'valid';
        Http::fake(function () use (&$mode) {
            return $mode === 'valid' ? Http::response(['token' => $this->token(['exp' => time() + 30 * 86400])], 200) : Http::response(['error' => 'unpaid'], 402);
        });
        License::reconcile();
        $this->assertTrue(License::status()['valid']);
        $this->assertFalse(Lock::isLocked());

        $mode = 'refuse';
        Setting::set('license.token', $this->token(['exp' => time() - 10]));
        Setting::forget();
        License::reconcile();
        $this->assertTrue(License::status()['grace']);
        $this->assertFalse(Lock::isLocked());

        Setting::set('license.good_at', time() - 8 * 86400);
        Setting::forget();
        License::reconcile();
        $this->assertTrue(Lock::isLocked());
        $this->assertSame('license', Lock::source());

        $mode = 'valid';
        License::reconcile();
        $this->assertFalse(Lock::isLocked());
    }

    public function test_a_valid_license_never_lifts_an_owner_lock(): void
    {
        Http::fake(['*' => Http::response(['token' => $this->token(['exp' => time() + 30 * 86400])], 200)]);
        Lock::lock('owner', 'manual');
        License::reconcile();
        $this->assertTrue(Lock::isLocked());
        $this->assertSame('owner', Lock::source());
    }

    public function test_licensing_does_nothing_until_it_is_fully_configured(): void
    {
        config(['license.server' => '', 'license.public_key' => '']);
        $this->assertFalse(License::active());
        $this->assertTrue(License::status()['valid']);
        License::reconcile();
        $this->assertFalse(Lock::isLocked());
    }
}
