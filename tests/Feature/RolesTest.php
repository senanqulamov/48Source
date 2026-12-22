<?php

namespace Tests\Feature;

use App\Livewire\Approvals;
use App\Livewire\Suppliers\Index as Suppliers;
use App\Livewire\Users\Create;
use App\Livewire\Users\Roles;
use App\Livewire\Users\Show;
use App\Models\ActivityLog;
use App\Models\ApprovalRule;
use App\Models\Role;
use App\Models\User;
use App\Models\UserPermission;
use App\Services\RoleService;
use App\Support\Perm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/** Roles of your own, the Export and Delete permissions, and the exceptions of one person. */
class RolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_role_of_your_own_starts_as_a_copy_and_is_changed_only_on_save(): void
    {
        $admin = $this->admin();
        $page = Livewire::actingAs($admin)->test(Roles::class)->call('startNew')->set('n.name', 'Site buyer')->set('n.from', 'buyer')->set('n.description', 'Buys for one site')->call('create')->assertHasNoErrors();
        $role = Role::where('name', 'Site buyer')->firstOrFail();
        $this->assertSame('buyer', $role->base);
        $this->assertSame(Perm::matrix()['buyer'], Perm::matrix()[$role->key()]);
        $page->assertSet('role', $role->key())->assertSee('Site buyer')->assertSee('Buys for one site');

        // Ticking does nothing for anyone until the role is saved, and discarding brings the saved set back.
        $page->call('toggle', 'orders', 'C')->assertSee('Highlighted boxes are not saved yet.');
        $this->assertStringContainsString('C', Perm::matrix()[$role->key()]['orders']);
        $page->call('discard')->assertDontSee('Highlighted boxes are not saved yet.');
        $page->call('toggle', 'orders', 'C')->call('save');
        $this->assertStringNotContainsString('C', Perm::matrix()[$role->key()]['orders']);
        $this->assertStringContainsString('C', Perm::matrix()['buyer']['orders']);
        $this->assertTrue(ActivityLog::where('action', 'like', 'Changed permissions of Site buyer: Purchase orders =%')->exists());

        // A name is used once, and a built-in name is not free either.
        $roles = app(RoleService::class);
        foreach (['Site buyer', 'buyer', 'x'] as $name) {
            try {
                $roles->create($name, 'buyer');
                $this->fail('The name '.$name.' was accepted.');
            } catch (\App\Exceptions\BusinessRule) {
            }
        }
        // A copy of a role of your own keeps the workspace of the first one.
        $this->assertSame('buyer', $roles->create('Second site', $role->key())->base);
    }

    public function test_a_person_with_a_role_of_your_own_gets_its_permissions_and_its_workspace(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $roles = app(RoleService::class);
        $role = $roles->create('Read-only buyer', 'buyer');
        $draft = array_map(fn ($a) => str_contains($a, 'V') ? 'V' : '', Perm::matrix()[$role->key()]);
        $this->assertGreaterThan(0, $roles->save($role->key(), $draft));

        $u = $this->buyer();
        $u->forceFill(['role_id' => $role->id])->save();
        Perm::flush();
        $this->assertSame(['buyer', $role->id], [$u->role, $u->role_id]);
        $u->forceFill(['status' => 'active', 'email_verified_at' => now()])->save();
        $this->assertSame('Read-only buyer', $u->roleLabel());
        $this->assertTrue($u->allowed('rfqs'));
        $this->assertFalse($u->allowed('rfqs', 'C'));
        $this->actingAs($u)->get(route('rfqs.index'))->assertOk();
        $this->actingAs($u)->get(route('rfqs.create'))->assertForbidden();

        // The role cannot be deleted while someone has it; moving the person to another company role frees it.
        $other = Perm::CUSTOM.\App\Support\CompanyRoles::id('procurement');
        Livewire::actingAs($admin)->test(Roles::class)->call('pick', $role->key())->call('remove');
        $this->assertNotNull(Role::find($role->id));
        Livewire::actingAs($admin)->test(Show::class, ['user' => $u->id])->call('edit')->set('f.role', $other)->call('save')->assertHasNoErrors();
        $this->assertSame(\App\Support\CompanyRoles::id('procurement'), $u->refresh()->role_id);
        $this->assertTrue($u->allowed('rfqs', 'C'));
        Livewire::actingAs($admin)->test(Roles::class)->call('pick', $role->key())->call('remove')->assertSet('role', 'admin');
        $this->assertNull(Role::find($role->id));
        $this->assertArrayNotHasKey($role->key(), Perm::matrix());
    }

    public function test_export_and_delete_are_permissions_of_their_own(): void
    {
        $buyer = $this->buyer();
        $this->assertTrue(Livewire::actingAs($buyer)->test(Suppliers::class)->assertSee('Export')->instance()->mayExport());
        Perm::set('buyer', 'suppliers', 'VE');
        $page = Livewire::actingAs($buyer)->test(Suppliers::class);
        $this->assertFalse($page->instance()->mayExport());
        // The button is gone, and asking for the file anyway is refused.
        $page->assertDontSeeHtml('wire:click="export"')->call('export')->assertNoFileDownloaded();

        $admin = $this->admin();
        $rule = ApprovalRule::create(['document' => 'order', 'min_cents' => 1000000, 'role' => 'admin', 'label' => 'Above ten thousand']);
        Perm::set('admin', 'system', 'VCEAX');
        Livewire::actingAs($admin)->test(Approvals::class)->call('removeRule', $rule->id)->assertForbidden();
        $this->assertNotNull(ApprovalRule::find($rule->id));
        Perm::set('admin', 'system', 'VCEAXD');
        Livewire::actingAs($admin)->test(Approvals::class)->call('removeRule', $rule->id);
        $this->assertNull(ApprovalRule::find($rule->id));
    }

    public function test_one_person_can_be_an_exception_to_the_role(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        $this->assertFalse($buyer->allowed('users'));
        $this->assertTrue($buyer->allowed('rfqs', 'C'));

        $page = Livewire::actingAs($admin)->test(Show::class, ['user' => $buyer->id])->set('tab', 'access')->call('startException');
        // A reason is asked for, and an exception has to change something.
        $page->set('x.module', 'users')->set('x.ability', 'V')->set('x.granted', '1')->set('x.reason', '')->call('saveException');
        $this->assertSame(0, UserPermission::count());
        $page->set('x.module', 'rfqs')->set('x.ability', 'C')->set('x.reason', 'Already has it')->call('saveException');
        $this->assertSame(0, UserPermission::count());

        $page->set('x.module', 'users')->set('x.ability', 'V')->set('x.reason', 'Covers for the administrator in August')->set('x.until', today()->addDays(10)->toDateString())->call('saveException')->assertSee('Covers for the administrator in August');
        $this->assertTrue($buyer->fresh()->allowed('users'));
        $this->assertFalse($this->buyer()->allowed('users'));
        $this->actingAs($buyer->fresh())->get(route('users.index'))->assertOk();

        Livewire::actingAs($admin)->test(Show::class, ['user' => $buyer->id])->call('startException')->set('x.module', 'rfqs')->set('x.ability', 'C')->set('x.granted', '0')->set('x.reason', 'Until the training is done')->call('saveException');
        $this->assertFalse($buyer->fresh()->allowed('rfqs', 'C'));
        $this->assertTrue($buyer->fresh()->allowed('rfqs', 'E'));
        $this->assertTrue(ActivityLog::where('action', 'like', 'Took away a permission: RFQs Create%')->exists());

        // An exception with an end date stops by itself; a removed one gives the role back at once.
        $this->travel(11)->days();
        Perm::flush();
        $this->assertFalse($buyer->fresh()->allowed('users'));
        $this->assertFalse($buyer->fresh()->allowed('rfqs', 'C'));
        Livewire::actingAs($admin)->test(Show::class, ['user' => $buyer->id])->call('dropException', UserPermission::where('module', 'rfqs')->value('id'));
        $this->assertTrue($buyer->fresh()->allowed('rfqs', 'C'));

        // Nobody gives permissions to themselves.
        Livewire::actingAs($admin)->test(Show::class, ['user' => $admin->id])->call('startException')->set('x.module', 'rfqs')->set('x.ability', 'D')->set('x.granted', '0')->set('x.reason', 'Trying it on myself')->call('saveException');
        $this->assertSame(0, UserPermission::where('user_id', $admin->id)->count());
    }

    public function test_the_pages_warn_compare_and_keep_the_old_address_working(): void
    {
        $admin = $this->admin();
        // The plain company account is among the roles while somebody still has it.
        $this->buyer();
        $this->actingAs($admin)->get('/users?tab=roles')->assertRedirect(route('users.roles'));
        $this->actingAs($admin)->get(route('users.roles'))->assertOk()->assertSee('System')->assertSee('Company people')->assertSee('How it is given')->assertSee('Export')->assertSee('Delete')->assertSee('These permissions are enforced everywhere.');

        $page = Livewire::actingAs($admin)->test(Roles::class)->call('pick', 'supplier')->call('toggle', 'invoices', 'A')->assertSee('one person could create a document and approve it')
            ->call('toggle', 'users', 'E')->assertSee('This role could change roles and permissions, its own included.');
        $page->call('open', 'compare')->set('other', 'supplier_worker')->assertSee('Compare with')->assertDontSee('No difference');
        $this->assertSame([], app(RoleService::class)->compare('buyer', 'buyer'));
        $this->assertNotSame([], app(RoleService::class)->compare('buyer', 'supplier'));

        // What only one of the two roles may do is marked, so the difference is seen at a glance.
        Livewire::actingAs($admin)->test(Roles::class)->call('pick', 'admin')->call('open', 'compare')->set('other', 'buyer')->assertSeeHtml('<span class="only">Approve</span>')->assertSee('only this role may do it.');

        // The four pages share one bar of links, and the role is a filter of the list like status and department.
        $buyer = $this->buyer();
        foreach ([route('users.index'), route('users.roles'), route('users.security'), route('users.signins')] as $url) {
            $page = $this->actingAs($admin)->get($url)->assertOk();
            foreach (['users.roles', 'users.security', 'users.signins'] as $name) {
                $page->assertSee('href="'.route($name).'"', false);
            }
            $bar = \Illuminate\Support\Str::betweenFirst($page->getContent(), '<nav class="tabs"', '</nav>');
            $this->assertSame([4, 1], [substr_count($bar, 'class="tab'), substr_count($bar, 'aria-current="page"')], $url);
        }
        Livewire::actingAs($admin)->test(\App\Livewire\Users\Index::class)->set('f', ['role' => ['buyer']])->assertSee($buyer->email)->assertDontSee($admin->email);
        Livewire::actingAs($admin)->withQueryParams(['status' => 'admin'])->test(\App\Livewire\Users\Index::class)->assertSet('f', ['role' => ['admin']])->assertSee($admin->email)->assertDontSee($buyer->email);

        // Rights that existed before the update stay as they were, with Export and Delete following View and Edit.
        $this->assertSame('VCEXD', Perm::matrix()['buyer']['rfqs']);
        $this->assertSame('VX', Perm::matrix()['buyer']['reports']);
        $this->assertSame('VAX', Perm::matrix()['buyer']['quotes']);
    }
}
