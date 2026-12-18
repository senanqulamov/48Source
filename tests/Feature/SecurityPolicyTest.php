<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\PasswordExpired;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Auth\TwoFactor;
use App\Livewire\Settings;
use App\Livewire\Users\Security;
use App\Livewire\Users\Show;
use App\Livewire\Users\SignIns;
use App\Models\ActivityLog;
use App\Models\FeatureFlag;
use App\Models\SignIn;
use App\Models\User;
use App\Services\AccountSecurity;
use App\Services\UserAccounts;
use App\Support\Perm;
use App\Support\SecurityPolicy;
use App\Support\Translator;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use Tests\TestCase;

/** The security policy and everything that applies it: passwords, the lock, codes, sessions and the sign-in history. */
class SecurityPolicyTest extends TestCase
{
    private const PASS = 'Quiet-harbour-42';

    private function person(string $role = 'buyer'): User
    {
        $u = $role === 'admin' ? $this->admin() : $this->buyer();
        AccountSecurity::setPassword($u, self::PASS);

        return $u->fresh();
    }

    private function signIn(User $u, string $password = self::PASS)
    {
        return Livewire::test(Login::class)->set('email', $u->email)->set('password', $password)->call('login');
    }

    public function test_wrong_passwords_lock_the_account_and_an_administrator_unlocks_it(): void
    {
        Notification::fake();
        Mail::fake();
        $admin = $this->admin();
        $u = $this->person();
        SecurityPolicy::save(['lock_after' => 3, 'lock_minutes' => 15]);

        $this->signIn($u, 'wrong-one-1')->assertHasErrors('email')->assertSee('Send me a link to set a new password');
        $this->signIn($u, 'wrong-one-2')->assertSee('1 tries left, then the account is locked.');
        $this->signIn($u, 'wrong-one-3')->assertSee('This account is locked after too many wrong passwords. Try again in 15 minutes');
        $this->assertTrue($u->fresh()->isLocked());
        $this->assertSame('Locked', $u->fresh()->statusLabel());
        // The right password does not open a locked account.
        $this->signIn($u)->assertHasErrors('email');
        $this->assertGuest();
        $this->assertSame(['Wrong password', 'Wrong password', 'Wrong password, account locked', 'Account locked'], SignIn::where('user_id', $u->id)->orderBy('id')->pluck('reason')->all());
        $this->assertTrue(ActivityLog::where('action', 'The account was locked after wrong passwords')->exists());

        // The lists show it, and the page of the person offers the way out.
        Livewire::actingAs($admin)->test(\App\Livewire\Users\Index::class)->set('f', ['st' => ['locked']])->assertSee($u->email)->assertSee('Locked')->assertDontSee($admin->email);
        Livewire::actingAs($admin)->test(Show::class, ['user' => $u->id])->set('tab', 'security')->assertSee('Locked after wrong passwords')->assertSee('Wrong password, account locked')->call('unlock')->assertDontSee('Locked after wrong passwords');
        auth()->logout();
        $this->signIn($u)->assertHasNoErrors()->assertRedirect(route('dashboard'));
        $this->assertSame(0, $u->fresh()->failed_logins);

        // Without an administrator the lock opens by itself after the time in the policy.
        auth()->logout();
        foreach ([1, 2, 3] as $i) {
            $this->signIn($u, 'wrong-again-'.$i);
        }
        $this->assertTrue($u->fresh()->isLocked());
        $this->travel(16)->minutes();
        $this->signIn($u)->assertHasNoErrors();
        $this->assertAuthenticatedAs($u);

        // "Only an administrator unlocks" keeps it closed, and 0 tries never locks.
        auth()->logout();
        SecurityPolicy::save(['lock_minutes' => 0]);
        foreach ([1, 2, 3] as $i) {
            $this->signIn($u, 'wrong-third-'.$i);
        }
        $this->travel(3)->days();
        $this->signIn($u)->assertSee('Ask an administrator to unlock it.');
        AccountSecurity::unlock($u->fresh());
        SecurityPolicy::save(['lock_after' => 0]);
        foreach (range(1, 8) as $i) {
            $this->signIn($u, 'wrong-fourth-'.$i);
        }
        $this->assertFalse($u->fresh()->isLocked());
        // An address nobody has is written down too, without telling the visitor.
        Livewire::test(Login::class)->set('email', 'nobody@example.test')->set('password', 'whatever-1')->call('login')->assertSee('The email or password is not correct.');
        $this->assertSame('Unknown email', SignIn::whereNull('user_id')->value('reason'));
    }

    public function test_new_passwords_follow_the_policy(): void
    {
        $u = $this->person();
        $u->update(['name' => 'Kamran Valiyev', 'email' => 'kamran.valiyev@example.test']);
        $check = fn (string $password, ?User $for = null) => validator(['password' => $password], ['password' => AccountSecurity::passwordRules($for)])->passes();

        $this->assertTrue($check('Quiet-harbour-77'));
        $this->assertFalse($check('short1a'));
        $this->assertFalse($check('onlylettershere'));
        $this->assertFalse($check('Password123'));
        $this->assertFalse($check('my48Sourcelogin9'));
        $this->assertFalse($check('kamran-2026-secret', $u->fresh()));
        $this->assertTrue($check('kamran-2026-secret'));
        SecurityPolicy::save(['password_common' => 0, 'password_min' => 14, 'password_symbol' => 1]);
        $this->assertFalse($check('Password123'));
        $this->assertFalse($check('Longenoughbutplain1'));
        $this->assertTrue($check('Longenough-butplain1'));
        $this->assertFalse(Hash::check('x', $u->password));

        // The last passwords cannot come back, in Settings and through an emailed link alike.
        SecurityPolicy::save(['password_min' => 10, 'password_symbol' => 0, 'password_history' => 2]);
        $page = fn (string $current, string $new) => Livewire::actingAs($u->fresh())->test(Settings::class)->set('current', $current)->set('password', $new)->set('password_confirmation', $new)->call('savePassword');
        $page(self::PASS, 'Second-anchor-51')->assertHasNoErrors();
        $page('Second-anchor-51', self::PASS)->assertHasErrors('password')->assertSee('You used this password before.');
        $page('Second-anchor-51', 'Third-lantern-63')->assertHasNoErrors();
        $page('Third-lantern-63', 'Fourth-meadow-74')->assertHasNoErrors();
        $page('Fourth-meadow-74', self::PASS)->assertHasNoErrors();
        $this->assertSame(5, DB::table('password_histories')->where('user_id', $u->id)->count());
        $this->assertNotNull($u->fresh()->password_changed_at);

        // The pages tick the rules off while the person types.
        auth()->logout();
        SecurityPolicy::save(['password_symbol' => 1, 'password_common' => 1]);
        Livewire::test(ResetPassword::class, ['token' => 'none'])->assertSee('characters or more')->assertSee('a symbol')->assertSee('not a well-known password');
    }

    public function test_an_old_password_has_to_be_replaced_before_anything_else(): void
    {
        $u = $this->person();
        $this->actingAs($u)->get(route('dashboard'))->assertOk();
        $this->actingAs($u)->get(route('password.expired'))->assertRedirect(route('dashboard'));
        SecurityPolicy::save(['password_days' => 30]);
        $this->actingAs($u)->get(route('rfqs.index'))->assertOk();
        $this->travel(31)->days();
        $this->actingAs($u->fresh())->get(route('rfqs.index'))->assertRedirect(route('password.expired'));
        $this->get(route('password.expired'))->assertOk()->assertSee('Time for a new password');
        Livewire::actingAs($u->fresh())->test(PasswordExpired::class)->set('current', 'not-the-one-1')->set('password', 'Fresh-orchard-88')->set('password_confirmation', 'Fresh-orchard-88')->call('save')->assertHasErrors('current');
        Livewire::actingAs($u->fresh())->test(PasswordExpired::class)->set('current', self::PASS)->set('password', self::PASS)->set('password_confirmation', self::PASS)->call('save')->assertHasErrors('password');
        Livewire::actingAs($u->fresh())->test(PasswordExpired::class)->set('current', self::PASS)->set('password', 'Fresh-orchard-88')->set('password_confirmation', 'Fresh-orchard-88')->call('save')->assertHasNoErrors()->assertRedirect(route('dashboard'));
        $this->actingAs($u->fresh())->get(route('rfqs.index'))->assertOk();
    }

    public function test_a_role_can_be_made_to_use_the_sign_in_code_and_a_device_can_be_remembered(): void
    {
        Mail::fake();
        $u = $this->person();
        $this->assertFalse(AccountSecurity::needsCode($u));
        SecurityPolicy::save(['two_factor_roles' => ['buyer', 'no-such-role'], 'remember_days' => 30]);
        $this->assertSame(['buyer'], SecurityPolicy::codeRoles());
        $this->assertTrue(AccountSecurity::needsCode($u));
        $this->assertFalse(AccountSecurity::needsCode($this->person('admin')));

        // The person cannot switch it off, and the administrator sees why it is on.
        Livewire::actingAs($u)->test(Settings::class)->assertSet('two_factor', true)->assertSee('Your organisation requires this for your role.')->set('two_factor', false)->call('saveSecurity');
        $this->assertTrue($u->fresh()->two_factor);
        $u->update(['two_factor' => false]);
        Livewire::actingAs($this->admin())->test(Show::class, ['user' => $u->id])->set('tab', 'security')->assertSee('On: the security policy requires a code for this role.');
        auth()->logout();

        $this->signIn($u)->assertRedirect(route('two-factor'));
        $this->assertGuest();
        \Illuminate\Support\Facades\Cache::put("2fa:{$u->id}", Hash::make('123456'), now()->addMinutes(10));
        Livewire::test(TwoFactor::class)->assertSee('Do not ask on this device for')->set('code', '000000')->call('verify')->assertHasErrors('code');
        $this->assertSame('Wrong sign-in code', SignIn::where('user_id', $u->id)->latest('id')->value('reason'));
        Livewire::test(TwoFactor::class)->set('code', '123456')->set('trust', true)->call('verify')->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($u);
        $this->assertSame('Password and email code', SignIn::where('user_id', $u->id)->where('result', 'ok')->value('reason'));

        // The mark of the device is a cookie; with it the code is not asked for, without it or after it ends it is.
        $token = collect(Cookie::getQueuedCookies())->first(fn ($c) => $c->getName() === AccountSecurity::DEVICE_COOKIE)?->getValue();
        $this->assertNotEmpty($token);
        $this->assertSame(1, DB::table('trusted_devices')->where('user_id', $u->id)->count());
        request()->cookies->set(AccountSecurity::DEVICE_COOKIE, $token);
        $this->assertFalse(AccountSecurity::needsCode($u));
        $this->travel(31)->days();
        $this->assertTrue(AccountSecurity::needsCode($u));
        $this->travelBack();
        AccountSecurity::forgetDevices($u);
        $this->assertTrue(AccountSecurity::needsCode($u));
    }

    public function test_sessions_end_as_the_policy_says(): void
    {
        $u = $this->person();
        $visit = fn (array $session) => $this->actingAs($u->fresh())->withSession($session)->get(route('rfqs.index'));

        $visit(['seen_at' => time() - 7200, 'signed_in_at' => time() - 90000])->assertOk();
        SecurityPolicy::save(['idle_minutes' => 30]);
        $visit(['seen_at' => time() - 600])->assertOk();
        $visit(['seen_at' => time() - 1900])->assertRedirect(route('login'))->assertSessionHasErrors(['email' => 'You were signed out after 30 minutes without activity.']);
        $this->assertGuest();

        SecurityPolicy::save(['idle_minutes' => 0, 'max_hours' => 8]);
        $visit(['signed_in_at' => time() - 7 * 3600])->assertOk();
        $visit(['signed_in_at' => time() - 9 * 3600])->assertRedirect(route('login'));

        // One session per person: the newest sign-in holds the key, an older browser is sent to the sign-in page.
        SecurityPolicy::save(['max_hours' => 0, 'single_session' => 1]);
        $this->signIn($u)->assertRedirect(route('dashboard'));
        $key = $u->fresh()->session_key;
        $this->assertNotEmpty($key);
        $visit(['session_key' => $key])->assertOk();
        $visit(['session_key' => 'an-older-browser'])->assertRedirect(route('login'))->assertSessionHasErrors('email');
        SecurityPolicy::save(['single_session' => 0]);
        $visit(['session_key' => 'an-older-browser'])->assertOk();
    }

    public function test_the_policy_page_is_saved_by_someone_with_approve_and_logged(): void
    {
        $admin = $this->admin();
        $this->actingAs($this->buyer())->get(route('users.security'))->assertForbidden();
        $this->actingAs($admin)->get(route('users.security'))->assertOk()->assertSee('Sessions and lockout')->assertSee('Invitation link works for');

        $page = Livewire::actingAs($admin)->test(Security::class)->set('p.password_min', 12)->call('flip', 'password_symbol')->set('p.password_days', 90)->call('flipRole', 'admin')->set('p.lock_after', 2)->call('flip', 'approval');
        $this->assertSame(10, SecurityPolicy::int('password_min'));
        $page->call('save')->assertHasErrors('p.lock_after');
        $page->set('p.lock_after', 4)->set('p.invite_days', 14)->call('save')->assertHasNoErrors();
        $this->assertSame([12, 1, 90, 4, 14], [SecurityPolicy::int('password_min'), SecurityPolicy::int('password_symbol'), SecurityPolicy::int('password_days'), SecurityPolicy::int('lock_after'), SecurityPolicy::int('invite_days')]);
        $this->assertSame(['admin'], SecurityPolicy::codeRoles());
        $this->assertFalse(FeatureFlag::isOn('registration_approval'));
        $this->assertSame(14, UserAccounts::inviteDays());
        $this->assertSame(14 * 1440, (int) config('auth.passwords.users.expire'));
        $log = ActivityLog::where('action', 'like', 'Changed the security policy:%')->value('action');
        $this->assertStringContainsString('shortest password', $log);
        $this->assertStringContainsString('approval of registrations', $log);
        // A value outside the list is not kept, and a second save without changes writes nothing.
        $this->assertSame([], SecurityPolicy::save(['password_days' => 45, 'max_hours' => 5]));
        $this->assertSame(90, SecurityPolicy::int('password_days'));

        Perm::set('admin', 'users', 'VCE');
        Livewire::actingAs($admin->fresh())->test(Security::class)->call('flip', 'single_session')->assertForbidden();
        Livewire::actingAs($admin->fresh())->test(Security::class)->set('p.password_min', 20)->call('save')->assertForbidden();
        $this->assertSame(12, SecurityPolicy::int('password_min'));
    }

    public function test_every_sign_in_is_written_down_and_a_new_device_is_reported(): void
    {
        Notification::fake();
        Mail::fake();
        $admin = $this->admin();
        $u = $this->person();
        // The first device of a person is not "new"; a second kind of device is.
        request()->headers->set('User-Agent', 'Mozilla/5.0 (Windows NT 10.0) Chrome/130.0 Safari/537.36');
        AccountSecurity::complete($u, false);
        $first = SignIn::where('user_id', $u->id)->firstOrFail();
        $this->assertSame(['ok', 'Password', 'Chrome on Windows', false], [$first->result, $first->reason, $first->device, $first->new_device]);
        $this->assertNotNull($u->fresh()->last_login_at);
        AccountSecurity::complete($u, false);
        $this->assertSame(0, SignIn::where('new_device', true)->count());
        request()->headers->set('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Version/18.0 Mobile Safari/604.1');
        AccountSecurity::complete($u, false);
        $this->assertSame('Safari on iPhone', SignIn::where('new_device', true)->value('device'));
        request()->headers->remove('User-Agent');
        Notification::assertSentTo($admin, \App\Notifications\SystemNotice::class);
        auth()->logout();
        $this->signIn($u, 'wrong-password-1');
        $this->signIn(tap($this->buyer(), fn (User $x) => $x->update(["status" => "disabled"])), "whatever-1");

        $this->actingAs($this->buyer())->get(route('users.signins'))->assertForbidden();
        $this->actingAs($admin)->get(route('users.signins'))->assertOk()->assertSee('Sign-in history')->assertSee($u->name)->assertSee('New device')->assertSee('Account deactivated');
        Livewire::actingAs($admin)->test(SignIns::class)->set('status', 'failed')->assertSee('Wrong password')->assertDontSee('Account deactivated')->assertDontSee('Safari on iPhone');
        Livewire::actingAs($admin)->test(SignIns::class)->set('f', ['dev' => ['new']])->assertSee('Safari on iPhone')->assertDontSee('Wrong password');
        Livewire::actingAs($admin)->test(SignIns::class)->set('q', 'iphone')->assertSee('Safari on iPhone')->assertDontSee('Chrome on Windows');
        Livewire::actingAs($admin)->test(SignIns::class)->call('export')->assertFileDownloaded();
        Perm::set('admin', 'users', 'VCEA');
        Livewire::actingAs($admin->fresh())->test(SignIns::class)->call('export')->assertNoFileDownloaded();

        // Twelve months are kept.
        SignIn::query()->limit(1)->update(['created_at' => now()->subMonths(13)]);
        $this->assertSame(1, AccountSecurity::prune());
    }

    public function test_registration_is_three_steps_and_links_live_as_long_as_the_policy_says(): void
    {
        Notification::fake();
        Mail::fake();
        $page = Livewire::test(Register::class)->assertSee('Your name')->assertDontSee('Company name')->call('next')->assertHasErrors(['name', 'email'])->assertSet('step', 1);
        $page->set('name', 'Tural Aliyev')->set('email', 'Tural@CaspianSteel.example')->call('next')->assertSet('step', 2)->assertSee('Company name')
            ->call('next')->assertHasErrors('company')->set('company', 'Caspian Steel LLC')->call('next')->assertSet('step', 3)->assertSee('characters or more')
            ->call('back')->assertSet('step', 2)->call('next');
        // A password built on the company or the person is refused, and a mistake on an earlier part opens that part.
        $page->set('password', 'caspian-steel-2026')->set('password_confirmation', 'caspian-steel-2026')->call('register')->assertHasErrors('password')->assertSet('step', 3);
        $page->set('password', 'Quiet-harbour-42')->set('password_confirmation', 'Quiet-harbour-42')->set('company', '')->call('register')->assertHasErrors('company')->assertSet('step', 2);
        $page->set('company', 'Caspian Steel LLC')->call('register')->assertHasNoErrors();
        $u = User::where('email', 'tural@caspiansteel.example')->firstOrFail();
        $this->assertSame('pending', $u->status);
        $this->assertNotNull($u->password_changed_at);

        // An invitation lives for the days in the policy; a "forgot" link for an active account for 60 minutes.
        $admin = $this->admin();
        $this->actingAs($admin);
        $invited = app(UserAccounts::class)->invite($admin, ['name' => 'Leyla Huseynova', 'email' => 'leyla@example.test', 'role' => 'buyer', 'send' => false]);
        auth()->logout();
        $token = Password::broker()->createToken($invited);
        $this->travel(3)->days();
        $this->assertFalse(UserAccounts::inviteExpired($invited->fresh()->forceFill(['invited_at' => now()->subDays(3)])));
        Livewire::withQueryParams(['email' => $invited->email])->test(ResetPassword::class, ['token' => $token])->assertSee('Choose your password')->assertSee($admin->name)->assertSee('invited you to 48Source as')
            ->set('password', 'Bright-window-91')->set('password_confirmation', 'Bright-window-91')->call('save')->assertHasNoErrors()->assertRedirect(route('login'));
        $this->assertSame('active', $invited->fresh()->status);
        $this->assertTrue(Hash::check('Bright-window-91', $invited->fresh()->password));

        $token = Password::broker()->createToken($invited->fresh());
        $this->travel(2)->hours();
        Livewire::withQueryParams(['email' => $invited->email])->test(ResetPassword::class, ['token' => $token])->assertSee('Choose a new password')->assertDontSee($admin->name)
            ->set('password', 'Other-garden-17')->set('password_confirmation', 'Other-garden-17')->call('save')->assertHasErrors('email');
        $this->assertTrue(Hash::check('Bright-window-91', $invited->fresh()->password));
    }

    public function test_the_new_pages_speak_three_languages(): void
    {
        $admin = $this->admin();
        $u = $this->person();
        SecurityPolicy::save(['remember_days' => 30, 'password_symbol' => 1, 'password_days' => 90, 'two_factor_roles' => ['buyer']]);
        foreach (['Password', 'Password and email code', 'Wrong password', 'Wrong password, account locked', 'Unknown email', 'Account locked', 'Account deactivated', 'Waiting for approval', 'Registration rejected', 'Password not set yet', 'Wrong sign-in code', 'Sign-in code expired'] as $reason) {
            AccountSecurity::record($u, $u->email, $reason === 'Password' ? 'ok' : 'failed', $reason, $reason === 'Password');
        }
        AccountSecurity::record(null, 'nobody@example.test', 'blocked', 'Unknown email');
        $u->forceFill(['locked_until' => now()->addMinutes(10)])->save();
        $html = [];
        foreach ([route('login'), route('register'), route('password.request')] as $url) {
            $html[$url] = $this->get($url)->assertOk()->getContent();
        }
        $html['register 2'] = Livewire::test(Register::class)->set('step', 2)->html();
        $html['register 3'] = Livewire::test(Register::class)->set('step', 3)->html();
        $html['reset'] = Livewire::test(ResetPassword::class, ['token' => 'none'])->html();
        session(['2fa.user' => $u->id]);
        $html['code'] = Livewire::test(TwoFactor::class)->html();
        $inner = fn (string $page) => str_contains($page, '<main') ? substr($page, (int) strpos($page, '<main'), (int) strpos($page, '</main>') - (int) strpos($page, '<main')) : $page;
        foreach ([route('users.security'), route('users.signins'), route('users.show', ['user' => $u->id, 'tab' => 'security'])] as $url) {
            $html[$url] = $inner($this->actingAs($admin)->get($url)->assertOk()->getContent());
        }
        $admin->forceFill(['password_changed_at' => now()->subDays(100)])->save();
        $html['expired'] = $inner($this->actingAs($admin->fresh())->get(route('password.expired'))->assertOk()->getContent());
        foreach ($html as $where => $page) {
            foreach (['az', 'ru'] as $locale) {
                $left = array_values(array_filter(Translator::untranslated($inner($page), $locale), fn ($t) => ! in_array($t, [$admin->name, $u->name], true) && ! str_contains($t, '@') && ! preg_match('~ago$|^\+?\d|from now$| on [A-Za-z ]+$~', $t)));
                $this->assertSame([], $left, $locale.' '.$where);
            }
        }
        foreach (['The email or password is not correct. 2 tries left, then the account is locked.', 'This account is locked after too many wrong passwords. Try again in 15 minutes, or ask an administrator to unlock it.',
            'You were signed out after 30 minutes without activity.', 'Every 90 days', 'After 4 hours', 'Only an administrator unlocks', 'Changed the security policy: shortest password'] as $text) {
            foreach (['az', 'ru'] as $locale) {
                $this->assertNotSame($text, Translator::text($text, $locale), $locale.': '.$text);
            }
        }
    }
}
