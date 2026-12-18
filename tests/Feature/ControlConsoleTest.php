<?php

namespace Tests\Feature;

use App\Livewire\Control;
use App\Models\User;
use App\Support\Lock;
use App\Support\Modules;
use App\Support\Translator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ControlConsoleTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->create(['role' => 'owner', 'name' => 'Vendor Owner', 'password' => Hash::make('owner-pass-1234'), 'status' => 'active']);
    }

    public function test_the_console_is_reachable_only_by_the_owner_and_hidden_from_everyone_else(): void
    {
        $this->actingAs($this->owner())->get('/control')->assertOk()->assertSee('Control console');
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/control')->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'buyer']))->get('/control')->assertNotFound();
    }

    public function test_the_owner_is_not_listed_as_a_user_anywhere(): void
    {
        $owner = $this->owner();
        $admin = User::factory()->create(['role' => 'admin']);
        // The owner group shows in the owner's own menu, and never in an administrator's.
        $this->assertTrue($this->navHas($owner, 'control.index'));
        $this->assertFalse($this->navHas($admin, 'control.index'));
        // The Users & access list never shows the owner.
        $html = Livewire::actingAs($admin)->test(\App\Livewire\Users\Index::class)->html();
        $this->assertStringNotContainsString($owner->email, $html);
        // A user export never contains the owner.
        [$head, $rows] = app(\App\Services\DataExchange::class)->export('users');
        $this->assertStringNotContainsString($owner->email, json_encode(iterator_to_array($rows)));
    }

    public function test_the_owner_turns_a_submodule_off_and_the_route_and_menu_follow(): void
    {
        $owner = $this->owner();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('invoices.index'))->assertOk();

        Livewire::actingAs($owner)->test(Control::class)->call('toggle', 'finance.invoices');
        Modules::forget();
        $this->actingAs($admin)->get(route('invoices.index'))->assertNotFound();
        $this->assertFalse($this->navHas($admin, 'invoices.index'));
        $this->actingAs($admin)->get(route('orders.index'))->assertOk();
        $this->assertDatabaseHas('owner_audits', ['action' => 'Feature off', 'detail' => 'finance.invoices']);

        Livewire::actingAs($owner)->test(Control::class)->call('toggle', 'finance.invoices');
        Modules::forget();
        $this->actingAs($admin)->get(route('invoices.index'))->assertOk();
    }

    public function test_a_whole_module_off_refuses_all_its_routes_and_an_unknown_key_is_refused(): void
    {
        $owner = $this->owner();
        $admin = User::factory()->create(['role' => 'admin']);
        Livewire::actingAs($owner)->test(Control::class)->call('toggle', 'marketplace');
        Modules::forget();
        $this->actingAs($admin)->get(route('market.products'))->assertNotFound();
        Livewire::actingAs($owner)->test(Control::class)->call('toggle', 'nonsense.key')->assertStatus(404);
    }

    public function test_the_lock_blocks_everyone_but_the_owner_and_needs_the_password(): void
    {
        $owner = $this->owner();
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['role' => 'buyer']);

        // wrong password does not lock
        Livewire::actingAs($owner)->test(Control::class, ['tab' => 'lock'])->set('lockReason', 'non-payment')->set('password', 'wrong')->call('lock')->assertHasErrors('password');
        $this->assertFalse(Lock::isLocked());
        // right password locks
        Livewire::actingAs($owner)->test(Control::class, ['tab' => 'lock'])->set('lockReason', 'non-payment INV-1')->set('password', 'owner-pass-1234')->call('lock');
        $this->assertTrue(Lock::isLocked());

        $this->actingAs($admin)->get(route('dashboard'))->assertStatus(503)->assertSee('Access is paused');
        $this->actingAs($buyer)->get(route('orders.index'))->assertStatus(503);
        $this->actingAs($admin)->withHeaders(['X-Livewire' => 'true'])->post('/livewire/update')->assertStatus(423);
        // the owner keeps full access and can reach the console while locked
        $this->actingAs($owner)->get(route('dashboard'))->assertOk();
        $this->actingAs($owner)->get('/control')->assertOk();

        Livewire::actingAs($owner)->test(Control::class, ['tab' => 'lock'])->set('password', 'owner-pass-1234')->call('unlock');
        $this->assertFalse(Lock::isLocked());
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
    }

    public function test_the_console_is_translated(): void
    {
        $owner = $this->owner();
        $pages = [
            Livewire::actingAs($owner)->test(Control::class, ['tab' => 'overview'])->html(),
            Livewire::actingAs($owner)->test(Control::class, ['tab' => 'modules'])->html(),
            Livewire::actingAs($owner)->test(Control::class, ['tab' => 'lock'])->html(),
            Livewire::actingAs($owner)->test(Control::class, ['tab' => 'license'])->html(),
        ];
        foreach (['az', 'ru'] as $locale) {
            foreach ($pages as $html) {
                $left = array_values(array_filter(Translator::untranslated($html, $locale), fn ($t) => ! preg_match('/^(48Source|[\d\s\/.-]+|[a-z_]+(\.[a-z_]+)?)$/u', $t)));
                $this->assertSame([], $left, "Control console text without a {$locale} translation: ".implode(' | ', $left));
            }
        }
    }

    private function navHas(User $user, string $route): bool
    {
        foreach (\App\Support\Nav::for($user) as [, $items]) {
            foreach ($items as $i) {
                if ($i['route'] === $route) {
                    return true;
                }
            }
        }

        return false;
    }
}
