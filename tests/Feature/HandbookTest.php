<?php

namespace Tests\Feature;

use App\Livewire\Handbook as Page;
use App\Models\User;
use App\Support\Handbook;
use App\Support\HandbookContent;
use App\Support\Perm;
use App\Support\Setting;
use App\Support\Translator;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class HandbookTest extends TestCase
{
    private function person(string $role, string $locale = 'en'): User
    {
        return User::create([
            'name' => 'Handbook Reader', 'email' => $role.'-'.$locale.'@example.test', 'password' => 'secret-Pass-123',
            'role' => $role, 'status' => 'active', 'locale' => $locale, 'email_verified_at' => now(),
        ])->fresh();
    }

    public function test_every_role_can_open_the_handbook(): void
    {
        foreach (array_keys(Perm::ROLES) as $role) {
            $this->actingAs($this->person($role))->get(route('handbook'))
                ->assertOk()->assertSee('Handbook')->assertSee('Working with lists');
        }
    }

    public function test_a_guest_is_sent_to_sign_in(): void
    {
        $this->get(route('handbook'))->assertRedirect(route('login'));
    }

    public function test_the_help_menu_links_to_the_handbook(): void
    {
        $this->actingAs($this->buyer())->get(route('settings'))
            ->assertOk()->assertSee(route('handbook'), false)->assertSee('Every process and page, explained');
    }

    public function test_each_role_reads_only_its_own_pages_and_processes(): void
    {
        $supplier = Handbook::for($this->supplierUser());
        $pages = array_column($supplier['pages'], 'id');
        $this->assertContains('invitations', $pages);
        $this->assertNotContains('users', $pages);
        $this->assertNotContains('sla', $pages);
        $this->assertNotContains('requisition', array_column($supplier['processes'], 'id'));

        $buyer = Handbook::for($this->buyer());
        $this->assertContains('requisition', array_column($buyer['processes'], 'id'));
        $this->assertNotContains('users', array_column($buyer['pages'], 'id'));
        $this->assertSame([], $buyer['matrix']);

        $admin = Handbook::for($this->admin());
        $this->assertContains('users', array_column($admin['pages'], 'id'));
        $this->assertNotSame([], $admin['matrix']);
    }

    public function test_every_page_link_leads_to_a_page_the_reader_may_open(): void
    {
        foreach ([$this->admin(), $this->buyer(), $this->supplierUser()] as $user) {
            foreach (Handbook::for($user)['pages'] as $page) {
                if ($page['url']) {
                    $this->actingAs($user)->get($page['url'])->assertOk();
                }
            }
        }
    }

    public function test_only_an_administrator_can_read_the_handbook_of_another_role(): void
    {
        Livewire::actingAs($this->buyer())->withQueryParams(['role' => 'admin'])->test(Page::class)
            ->assertSet('role', '')->assertDontSee('Who sees what')->assertDontSee('Feature flags');

        Livewire::actingAs($this->admin())->withQueryParams(['role' => 'supplier'])->test(Page::class)
            ->assertSet('role', 'supplier')
            ->assertSee('You are reading the handbook as another role sees it.')
            ->assertSee('Invitations & quotes');

        $preview = Handbook::for($this->admin(), 'supplier');
        $this->assertSame([], array_filter(array_column($preview['pages'], 'url')));
        $this->assertNotContains('users', array_column($preview['pages'], 'id'));
    }

    public function test_reminder_days_are_the_ones_in_force(): void
    {
        Setting::set('sla.po_ack_days', 9);
        $row = collect(Handbook::reminders())->firstWhere(0, 'Order not acknowledged');
        $this->assertSame(9, $row[3]);

        $this->actingAs($this->admin())->get(route('handbook'))->assertOk()->assertSee('Order not acknowledged');
    }

    public function test_tax_texts_appear_only_when_tax_and_accounts_is_installed(): void
    {
        $book = Handbook::for($this->admin());
        $this->assertSame(Route::has('finance.index'), $book['finance']);

        if (! Route::has('finance.index')) {
            $this->assertNotContains('finance', array_column($book['pages'], 'id'));
            $this->actingAs($this->admin())->get(route('handbook'))->assertOk()->assertDontSee('Tax code')->assertDontSee('cost centre');
        } else {
            $this->assertContains('finance', array_column($book['pages'], 'id'));
        }
    }

    public function test_both_translations_have_the_same_texts_and_cover_the_whole_handbook(): void
    {
        $az = require lang_path('handbook/az.php');
        $ru = require lang_path('handbook/ru.php');
        $this->assertSame(array_keys($az), array_keys($ru));

        foreach (['az' => $az, 'ru' => $ru] as $locale => $words) {
            foreach ($words as $english => $text) {
                $this->assertNotSame('', trim($text), $english);
                $this->assertDoesNotMatchRegularExpression('/[\x{2013}\x{2014}]/u', $text, $english);
            }
            $missing = [];
            $all = [
                HandbookContent::PROCESSES, HandbookContent::PAGES, HandbookContent::STATUSES, HandbookContent::FAQ,
                HandbookContent::GLOSSARY, HandbookContent::FIRST, HandbookContent::ROLE_INFO,
            ];
            array_walk_recursive($all, function ($value, $key) use (&$missing, $locale) {
                // Only sentences are checked here: ids, routes and icon names are short single words.
                if (is_string($value) && str_contains($value, ' ') && strlen($value) > 24 && Translator::text($value, $locale) === $value) {
                    $missing[] = $value;
                }
            });
            $this->assertSame([], $missing, $locale);
        }
    }

    public function test_the_handbook_is_shown_in_the_language_of_the_reader(): void
    {
        $this->actingAs($this->person('buyer', 'az'))->get(route('handbook'))
            ->assertOk()->assertSee('Bələdçi')->assertSee('Siyahılarla iş')->assertDontSee('Working with lists')->assertDontSee('Start here');

        $this->actingAs($this->person('supplier_worker', 'ru'))->get(route('handbook'))
            ->assertOk()->assertSee('Справочник')->assertSee('Работа со списками')->assertDontSee('Working with lists');
    }

    public function test_no_english_handbook_text_is_left_for_any_role(): void
    {
        foreach (['az', 'ru'] as $locale) {
            foreach (array_keys(Perm::ROLES) as $role) {
                $html = Livewire::actingAs($this->person($role, $locale))->test(Page::class)->html();
                $left = array_values(array_filter(Translator::untranslated($html, $locale), fn ($t) => ! preg_match('/^(Handbook Reader|[\d\s.,:%-]+|Ctrl.*|Esc|Enter|Tab|RFQ|RFI|SLA|BAFO|PDF.*|48Source.*|[^a-z]*)$/u', $t)));
                $this->assertSame([], $left, $locale.' '.$role);
            }
        }
    }
}
