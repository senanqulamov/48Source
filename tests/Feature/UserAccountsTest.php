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

    public function test_adding_a_supplier_user_in_steps_invites_them_and_opens_their_page(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $boss = $this->buyer();
        $supplier = Supplier::factory()->create();
        $this->actingAs($admin)->get(route('suppliers.users.create'))->assertOk()->assertSee('User account')->assertSee('Role and invitation');

        // First the account, then the supplier, then the role. A step cannot be passed before it is filled in.
        $page = Livewire::actingAs($admin)->test(Create::class, ['scope' => 'supplier'])->set('f.name', 'Kamran Valiyev')->set('f.email', 'Kamran@Northwind.example')->set('f.phone', '+994 55 000 00 00')
            ->assertSee('Not used by another account')->call('go', 3)->assertSet('step', 2)->assertHasErrors('f.supplier_id')
            ->set('f.supplier_id', (string) $supplier->id)->call('go', 3)->assertSet('step', 3)->assertSee('Send invitation')->set('f.note', 'Welcome to the team.')->call('save')->assertHasNoErrors();
        $u = User::where('email', 'kamran@northwind.example')->firstOrFail();
        $page->assertRedirect(route('users.show', $u->id));
        $this->assertSame(['invited', 'supplier', $supplier->id, $admin->id], [$u->status, $u->role, $u->supplier_id, $u->invited_by]);
        $this->assertNotNull($u->invited_at);
        // A user of a supplier is not in Workforce, and the welcome note travels in an email of its own.
        $this->assertFalse(Employee::where('user_id', $u->id)->exists());
        $this->assertTrue(OutboxEmail::where('to', $u->email)->where('body', 'like', '%Welcome to the team.%')->exists());

        // A person can also be added first and invited later.
        Livewire::actingAs($admin)->test(Create::class, ['scope' => 'supplier'])->set('f.name', 'Later Person')->set('f.email', 'later@northwind.example')->set('f.supplier_id', (string) $supplier->id)->set('f.send', false)->call('save')->assertHasNoErrors();
        $later = User::where('email', 'later@northwind.example')->firstOrFail();
        $this->assertNull($later->invited_at);
        Livewire::actingAs($admin)->test(Show::class, ['user' => $later->id])->call('sendLink');
        $this->assertNotNull($later->fresh()->invited_at);

        // Somebody without the permission may not add people, and what is typed is checked on its own step.
        $this->actingAs($boss)->get(route('suppliers.users.create'))->assertForbidden();
        Livewire::actingAs($admin)->test(Create::class, ['scope' => 'supplier'])->set('f.name', 'X')->set('f.email', 'not-an-email')->call('go', 2)->assertSet('step', 1)->assertHasErrors(['f.name', 'f.email']);
        // The system page adds nobody, and company people are added in Workforce.
        Livewire::actingAs($admin)->test(Create::class, ['scope' => 'company'])->assertRedirect(route('hcm.create'));
        Livewire::actingAs($admin)->test(Create::class, ['scope' => 'all'])->assertRedirect(route('users.index'));
    }

    public function test_the_list_counts_filters_and_speaks_three_languages(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        $buyer->update(['department' => 'Finance', 'two_factor' => true, 'phone' => '+994 50 222 22 22', 'last_login_at' => now()->subDays(40)]);
        $old = User::create(['name' => 'Old Invite', 'email' => 'old.invite@example.test', 'password' => 'secret-Pass-123', 'role' => 'buyer', 'status' => 'invited', 'invited_at' => now()->subDays(30)]);
        $this->assertTrue(UserAccounts::inviteExpired($old->fresh()));

        $this->actingAs($admin)->get(route('users.index'))->assertOk()->assertSee('Company people')->assertSee('managed in Workforce')->assertSee('2-step')->assertSee(route('users.show', $buyer->id), false);
        $lapsed = User::create(['name' => 'Lapsed Invite', 'email' => 'lapsed.invite@example.test', 'password' => 'secret-Pass-123', 'role' => 'supplier', 'supplier_id' => Supplier::factory()->create()->id, 'status' => 'invited', 'invited_at' => now()->subDays(30)]);
        $this->actingAs($admin)->get(route('suppliers.users'))->assertOk()->assertSee('Awaiting approval')->assertSee('1 with an expired link')->assertSee('2-step sign-in')->assertSee($lapsed->email)->assertDontSee($buyer->email);
        Livewire::actingAs($admin)->test(Index::class)->set('q', '222 22')->assertSee($buyer->email)->assertDontSee($old->email);
        Livewire::actingAs($admin)->test(Index::class)->set('f', ['tf' => ['on']])->assertSee($buyer->email)->assertDontSee($old->email);
        Livewire::actingAs($admin)->test(Index::class)->set('f', ['dep' => ['Finance']])->assertSee($buyer->email)->assertDontSee($old->email);
        Livewire::actingAs($admin)->test(Index::class)->set('f', ['seen' => ['never']])->assertSee($old->email)->assertDontSee($buyer->email);
        Livewire::actingAs($admin)->test(Index::class)->set('f', ['st' => ['invited']])->assertSee($old->email)->assertDontSee($buyer->email);

        // Every text of the new pages is in the Azerbaijani and Russian dictionaries.
        $pending = User::create(['name' => 'Wait Ing', 'email' => 'wait@example.test', 'password' => 'secret-Pass-123', 'role' => 'supplier', 'supplier_id' => Supplier::factory()->create()->id, 'status' => 'pending', 'self_registered' => true]);
        $pages = [route('users.index'), route('suppliers.users'), route('suppliers.users', ['tab' => 'approval']), route('suppliers.users.create'), route('markets.users'), route('markets.users.create'), route('suppliers.roles'), route('markets.roles'),
            route('hcm.roles'), route('hcm.signins'), route('suppliers.signins'), route('users.show', $admin->id), route('users.show', $buyer->id), route('users.show', ['user' => $buyer->id, 'tab' => 'access']),
            route('users.show', ['user' => $buyer->id, 'tab' => 'security']), route('users.show', $pending->id), route('users.show', $old->id), route('users.roles'), route('users.roles', ['role' => 'admin'])];
        foreach ($pages as $url) {
            $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();
            $main = substr($html, (int) strpos($html, '<main'));
            $main = substr($main, 0, (int) strpos($main, '</main>'));
            foreach (['az', 'ru'] as $locale) {
                $names = array_merge([$admin->name, $buyer->name, $old->name, $pending->name, $lapsed->name, 'Finance', 'Buyer organisation'], Supplier::pluck('name')->all());
                $left = array_values(array_filter(Translator::untranslated($main, $locale), fn ($t) => ! in_array($t, $names, true) && ! str_contains($t, '@') && ! preg_match('~ago$|^\+?\d|from now$~', $t)));
                $this->assertSame([], $left, $locale.' '.$url);
            }
        }
    }
}
