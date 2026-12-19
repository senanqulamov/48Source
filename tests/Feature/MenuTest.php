<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Nav;
use App\Support\Translator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_long_menu_shows_groups_with_their_pages_beside_them_and_a_window_with_every_page(): void
    {
        $admin = $this->admin();
        $menu = Nav::for($admin);
        $pages = collect($menu)->sum(fn ($g) => count($g[1]));
        $this->assertGreaterThanOrEqual(Nav::GROUPED_FROM, $pages);
        foreach ($menu as [$group, $items, $icon]) {
            $this->assertArrayHasKey($icon, config('icons'), $group);
        }

        $html = $this->actingAs($admin)->get(route('invoices.index'))->assertOk()->assertSee('nv-all', false)->assertSee('All pages')->assertSee('Find a page')->assertSee('Ctrl /')->getContent();
        // Every page is still one link in the menu, inside its group; the group of the open page is marked and names the page.
        $this->assertSame($pages, substr_count($html, 'class="sb-item') - 2);
        $this->assertSame(collect($menu)->filter(fn ($g) => count($g[1]) > 1)->count(), substr_count($html, 'class="nv-fly"'));
        $this->assertSame(1, substr_count($html, 'class="nv-gh has"'));
        // The open page has its own row under its group, so the menu says where you are without opening anything.
        $this->assertSame(1, substr_count($html, 'class="sb-item on nv-here"'));
        $this->assertMatchesRegularExpression('~class="sb-item on nv-here" href="[^"]*/invoices"[^>]*aria-current="page"[^>]*>.*?<span>Invoices &amp; receipts</span>~s', $html);
        $this->assertSame(1, substr_count($html, 'class="sb-item on"'));
        $this->assertSame(0, substr_count($html, 'nv-now'));
        // A group shows the sum of the counts of its pages.
        $this->assertStringContainsString('data-g="Finance"', $html);

        foreach (['az', 'ru'] as $locale) {
            foreach (['All pages', 'Pinned', 'Find a page', 'Pin to the menu', 'No page with this name.'] as $text) {
                $this->assertNotSame($text, Translator::text($text, $locale), $locale.': '.$text);
            }
        }
    }

    public function test_a_short_menu_stays_as_it_was(): void
    {
        $worker = User::factory()->create(['role' => 'supplier_worker', 'supplier_id' => $this->supplierUser()->supplier_id])->fresh();
        $this->assertLessThan(Nav::GROUPED_FROM, collect(Nav::for($worker))->sum(fn ($g) => count($g[1])));
        $this->actingAs($worker)->get(route('dashboard'))->assertOk()->assertDontSee('nv-all', false)->assertDontSee('nv-fly', false)->assertSee('sb-group', false)->assertDontSee('All pages');
    }
}
