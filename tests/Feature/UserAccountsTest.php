<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Users\Create;
use App\Livewire\Users\Index;
use App\Livewire\Users\Show;
use App\Models\Employee;
use App\Models\FeatureFlag;
use App\Models\OutboxEmail;
use App\Models\Rfq;
use App\Models\Supplier;
use App\Models\User;
use App\Services\UserAccounts;
use App\Support\Translator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

/** Users: the list, the page of one person, adding a person, and registrations that wait for approval. */
class UserAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_adding_a_person_invites_them_and_opens_their_page(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $boss = $this->buyer();
        $this->actingAs($admin)->get(route('users.create'))->assertOk()->assertSee('Role and access')->assertSee('Send invitation');

        $page = Livewire::actingAs($admin)->test(Create::class)->set('f.name', 'Kamran Valiyev')->set('f.email', 'Kamran@Northwind.example')->set('f.phone', '+994 55 000 00 00')
            ->set('f.department', 'Procurement')->set('f.position', 'Buyer')->set('f.manager_id', (string) $boss->id)->set('f.limit', '10,000')->set('f.note', 'Welcome to the team.')
            ->assertSee('Not used by another account')->call('save')->assertHasNoErrors();
        $u = User::where('email', 'kamran@northwind.example')->firstOrFail();
        $page->assertRedirect(route('users.show', $u->id));
        $this->assertSame(['invited', 'Procurement', 'Buyer', $admin->id], [$u->status, $u->department, $u->position, $u->invited_by]);
        $this->assertNotNull($u->invited_at);
        // The employee record is made with it, and the welcome note travels in an email of its own.
        $this->assertSame(1000000, Employee::where('user_id', $u->id)->value('approval_limit_cents'));
        $this->assertTrue(OutboxEmail::where('to', $u->email)->where('body', 'like', '%Welcome to the team.%')->exists());

        // A person can also be added first and invited later.
        Livewire::actingAs($admin)->test(Create::class)->set('f.name', 'Later Person')->set('f.email', 'later@northwind.example')->set('f.send', false)->set('f.employee', false)->call('save')->assertHasNoErrors();
        $later = User::where('email', 'later@northwind.example')->firstOrFail();
        $this->assertNull($later->invited_at);
        // Everybody who works for the organisation is in Workforce, whatever the form sends.
        $this->assertTrue(Employee::where('user_id', $later->id)->exists());
        Livewire::actingAs($admin)->test(Show::class, ['user' => $later->id])->call('sendLink');
        $this->assertNotNull($later->fresh()->invited_at);

        // A buyer may not add people, and only someone who may approve can make an administrator.
        $this->actingAs($boss)->get(route('users.create'))->assertForbidden();
        Livewire::actingAs($admin)->test(Create::class)->set('f.name', 'X')->set('f.email', 'not-an-email')->set('f.limit', 'a lot')->call('save')->assertHasErrors(['f.name', 'f.email', 'f.limit']);
    }

    public function test_the_page_of_a_person_shows_who_they_are_and_what_they_hold(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        Rfq::factory()->create(['buyer_id' => $buyer->id, 'status' => 'open']);
        $this->actingAs($admin)->get(route('users.show', $buyer->id))->assertOk()->assertSee($buyer->email)->assertSee('Work in 48Source')->assertSee('open documents they own');
        foreach (['access' => 'What the role allows', 'security' => 'Protection', 'activity' => 'Everything this person did'] as $tab => $text) {
            $this->actingAs($admin)->get(route('users.show', ['user' => $buyer->id, 'tab' => $tab]))->assertOk()->assertSee($text);
        }
        $this->actingAs($buyer)->get(route('users.show', $admin->id))->assertForbidden();
        $this->actingAs($admin)->get(route('users.show', 999999))->assertNotFound();

        // Editing keeps the employee record in step and logs a change of role.
        Employee::create(['user_id' => $buyer->id, 'name' => $buyer->name, 'email' => $buyer->email, 'department' => 'Old', 'position' => 'Old', 'status' => 'active']);
        Livewire::actingAs($admin)->test(Show::class, ['user' => $buyer->id])->call('edit')->set('f.department', 'Finance')->set('f.position', 'Analyst')->set('f.limit', '2500')->set('f.phone', '+994 50 111 11 11')->call('save')->assertHasNoErrors();
        $this->assertSame(['Finance', 'Analyst', '+994 50 111 11 11'], [$buyer->fresh()->department, $buyer->fresh()->position, $buyer->fresh()->phone]);
        $this->assertSame(250000, Employee::where('user_id', $buyer->id)->value('approval_limit_cents'));
    }

    public function test_deactivating_hands_the_open_documents_to_a_colleague(): void
    {
        $admin = $this->admin();
        $leaver = $this->buyer();
        $heir = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $open = Rfq::factory()->create(['buyer_id' => $leaver->id, 'status' => 'open']);
        $done = Rfq::factory()->create(['buyer_id' => $leaver->id, 'status' => 'awarded']);
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert(['id' => 'sess-leaver', 'user_id' => $leaver->id, 'ip_address' => '10.0.0.5', 'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0 Safari/537.36', 'payload' => 'x', 'last_activity' => time()]);

        // Without a colleague to take over, nothing happens.
        Livewire::actingAs($admin)->test(Show::class, ['user' => $leaver->id])->call('askDeactivate')->assertSee('This person still owns open documents')->call('deactivate');
        $this->assertSame('active', $leaver->fresh()->status);
        // A supplier cannot take over a buyer's documents.
        Livewire::actingAs($admin)->test(Show::class, ['user' => $leaver->id])->set('heir', (string) $this->supplierUser()->id)->call('deactivate');
        $this->assertSame('active', $leaver->fresh()->status);

        Livewire::actingAs($admin)->test(Show::class, ['user' => $leaver->id])->set('heir', (string) $heir->id)->call('deactivate');
        $this->assertSame('disabled', $leaver->fresh()->status);
        $this->assertSame($heir->id, $open->fresh()->buyer_id);
        // What is finished keeps its history, and the person is signed out everywhere.
        $this->assertSame($leaver->id, $done->fresh()->buyer_id);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $leaver->id)->count());
        $this->assertDatabaseHas('activity_logs', ['area' => 'Users', 'subject_id' => $leaver->id, 'action' => 'Deactivated user: 1 open document(s) handed to '.$heir->name]);

        Livewire::actingAs($admin)->test(Show::class, ['user' => $leaver->id])->call('reactivate');
        $this->assertContains($leaver->fresh()->status, ['active', 'invited']);
    }

    public function test_an_administrator_sees_and_ends_the_sessions_of_a_person(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert([
            ['id' => 'sess-a', 'user_id' => $buyer->id, 'ip_address' => '10.0.0.5', 'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0 Safari/537.36', 'payload' => 'x', 'last_activity' => time()],
            ['id' => 'sess-b', 'user_id' => $buyer->id, 'ip_address' => '10.0.0.9', 'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) Version/17.0 Mobile Safari/604.1', 'payload' => 'x', 'last_activity' => time() - 3600],
        ]);
        $this->assertSame('Edge on Windows', UserAccounts::device('Mozilla/5.0 (Windows NT 10.0) Chrome/120.0 Safari/537.36 Edg/120.0'));
        Livewire::actingAs($admin)->test(Show::class, ['user' => $buyer->id])->set('tab', 'security')->assertSee('Chrome on Windows')->assertSee('Safari on iPhone')->assertSee('10.0.0.9')
            ->call('signOut', 'sess-b')->assertDontSee('Safari on iPhone')->call('signOut');
        $this->assertSame(0, DB::table('sessions')->where('user_id', $buyer->id)->count());

        $buyer->update(['two_factor' => true]);
        Livewire::actingAs($admin)->test(Show::class, ['user' => $buyer->id])->call('resetTwoFactor');
        $this->assertFalse($buyer->fresh()->two_factor);
    }

    public function test_a_registration_waits_for_an_administrator(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $this->assertTrue(FeatureFlag::isOn('registration_approval'));
        Livewire::test(Register::class)->set('company', 'Caspian Steel')->set('name', 'Tural Mammadov')->set('email', 'Tural@Caspian.example')
            ->set('password', 'long-password-77')->set('password_confirmation', 'long-password-77')->call('register')->assertHasNoErrors();
        $u = User::where('email', 'tural@caspian.example')->firstOrFail();
        $this->assertSame(['pending', true], [$u->status, $u->self_registered]);
        $this->assertGuest();
        Notification::assertSentTo($admin, \App\Notifications\SystemNotice::class);

        // The person cannot sign in yet, but the confirmation link works without signing in.
        Livewire::test(Login::class)->set('email', $u->email)->set('password', 'long-password-77')->call('login')->assertHasErrors('email');
        $this->get(URL::signedRoute('registered', ['user' => $u->id]))->assertOk()->assertSee('Almost there')->assertSee('Confirm your email')->assertSee('Waiting for approval');
        $this->get('/registered/'.$u->id)->assertForbidden();
        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $u->id, 'hash' => sha1($u->email)]);
        $this->get($link)->assertRedirect();
        $this->assertNotNull($u->fresh()->email_verified_at);
        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $u->id, 'hash' => sha1('other@x.example')]))->assertForbidden();

        // The queue shows the person with the checks, and only someone who may approve decides.
        $this->actingAs($admin)->get(route('users.index', ['tab' => 'approval']))->assertOk()->assertSee('Tural Mammadov')->assertSee('Email confirmed')->assertSee('New company')->assertSee('No duplicate');
        Livewire::actingAs($this->buyer())->test(Show::class, ['user' => $u->id])->assertForbidden();
        Livewire::actingAs($admin)->test(Index::class)->set('tab', 'approval')->call('choose', $u->id)->set('note', 'Which products do you supply?')->call('askMore');
        $this->assertSame('pending', $u->fresh()->status);
        $this->assertTrue(OutboxEmail::where('to', $u->email)->where('body', 'like', '%Which products do you supply?%')->exists());
        Livewire::actingAs($admin)->test(Index::class)->set('tab', 'approval')->call('choose', $u->id)->call('approve');
        $this->assertSame(['active', $admin->id], [$u->fresh()->status, $u->fresh()->decided_by]);
        $this->assertTrue(OutboxEmail::where('to', $u->email)->where('subject', 'Your 48Source account is approved')->exists());
        auth()->logout();
        Livewire::test(Login::class)->set('email', $u->email)->set('password', 'long-password-77')->call('login')->assertHasNoErrors()->assertRedirect();

        // A rejection needs a reason, tells the person and closes the door.
        auth()->logout();
        $other = User::create(['name' => 'Nobody Known', 'email' => 'nobody@mail.example', 'password' => 'long-password-77', 'role' => 'supplier', 'supplier_id' => Supplier::factory()->create(['status' => 'pending'])->id, 'status' => 'pending', 'self_registered' => true]);
        Livewire::actingAs($admin)->test(Index::class)->set('tab', 'approval')->call('choose', $other->id)->set('note', 'no')->call('reject');
        $this->assertSame('pending', $other->fresh()->status);
        Livewire::actingAs($admin)->test(Index::class)->set('tab', 'approval')->call('choose', $other->id)->set('note', 'We could not confirm the company.')->call('reject');
        $this->assertSame('rejected', $other->fresh()->status);
        auth()->logout();
        Livewire::test(Login::class)->set('email', $other->email)->set('password', 'long-password-77')->call('login')->assertHasErrors('email');
        // What is decided cannot be decided again.
        $this->expectException(\App\Exceptions\BusinessRule::class);
        app(UserAccounts::class)->approve($admin, $other->fresh());
    }

    public function test_the_list_counts_filters_and_speaks_three_languages(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        $buyer->update(['department' => 'Finance', 'two_factor' => true, 'phone' => '+994 50 222 22 22', 'last_login_at' => now()->subDays(40)]);
        $old = User::create(['name' => 'Old Invite', 'email' => 'old.invite@example.test', 'password' => 'secret-Pass-123', 'role' => 'buyer', 'status' => 'invited', 'invited_at' => now()->subDays(30)]);
        $this->assertTrue(UserAccounts::inviteExpired($old->fresh()));

        $this->actingAs($admin)->get(route('users.index'))->assertOk()->assertSee('Awaiting approval')->assertSee('1 with an expired link')->assertSee('2-step sign-in')->assertSee(route('users.show', $buyer->id), false);
        Livewire::actingAs($admin)->test(Index::class)->set('q', '222 22')->assertSee($buyer->email)->assertDontSee($old->email);
        Livewire::actingAs($admin)->test(Index::class)->set('f', ['tf' => ['on']])->assertSee($buyer->email)->assertDontSee($old->email);
        Livewire::actingAs($admin)->test(Index::class)->set('f', ['dep' => ['Finance']])->assertSee($buyer->email)->assertDontSee($old->email);
        Livewire::actingAs($admin)->test(Index::class)->set('f', ['seen' => ['never']])->assertSee($old->email)->assertDontSee($buyer->email);
        Livewire::actingAs($admin)->test(Index::class)->set('f', ['st' => ['invited']])->assertSee($old->email)->assertDontSee($buyer->email);

        // Every text of the new pages is in the Azerbaijani and Russian dictionaries.
        $pending = User::create(['name' => 'Wait Ing', 'email' => 'wait@example.test', 'password' => 'secret-Pass-123', 'role' => 'supplier', 'supplier_id' => Supplier::factory()->create()->id, 'status' => 'pending', 'self_registered' => true]);
        $pages = [route('users.index'), route('users.index', ['tab' => 'approval']), route('users.create'), route('users.show', $buyer->id), route('users.show', ['user' => $buyer->id, 'tab' => 'access']),
            route('users.show', ['user' => $buyer->id, 'tab' => 'security']), route('users.show', $pending->id), route('users.show', $old->id), route('users.roles'), route('users.roles', ['role' => 'admin'])];
        foreach ($pages as $url) {
            $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();
            $main = substr($html, (int) strpos($html, '<main'));
            $main = substr($main, 0, (int) strpos($main, '</main>'));
            foreach (['az', 'ru'] as $locale) {
                $names = array_merge([$admin->name, $buyer->name, $old->name, $pending->name, 'Finance', 'Buyer organisation'], Supplier::pluck('name')->all());
                $left = array_values(array_filter(Translator::untranslated($main, $locale), fn ($t) => ! in_array($t, $names, true) && ! str_contains($t, '@') && ! preg_match('~ago$|^\+?\d|from now$~', $t)));
                $this->assertSame([], $left, $locale.' '.$url);
            }
        }
    }
}
