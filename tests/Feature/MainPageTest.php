<?php

namespace Tests\Feature;

use App\Livewire\DemoRequests;
use App\Models\DemoRequest;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

/** The public main page, the addresses around it and the demo request form. */
class MainPageTest extends TestCase
{
    private const HEADLINE = 'Procurement software for companies that buy every day.';

    public function test_a_visitor_lands_on_the_main_page(): void
    {
        $this->get('/')->assertOk()->assertSee(self::HEADLINE)->assertSee('Sign in')->assertSee(route('demo.store'));
        $this->get('/welcome')->assertOk()->assertSee(self::HEADLINE);
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_a_signed_in_person_goes_to_the_dashboard_and_can_still_read_the_page(): void
    {
        $buyer = $this->buyer();
        $this->actingAs($buyer)->get('/')->assertRedirect(route('dashboard'));
        $this->actingAs($buyer)->get('/dashboard')->assertOk();
        $this->actingAs($buyer)->get('/welcome')->assertOk()->assertSee('Open workspace')->assertDontSee('Register as a supplier');
    }

    public function test_signing_out_returns_to_the_main_page(): void
    {
        $this->actingAs($this->buyer())->post(route('logout'))->assertRedirect(route('home'));
    }

    public function test_the_main_page_is_translated(): void
    {
        $this->get('/?lang=az')->assertOk()->assertSee('Hər gün satınalma edən şirkətlər üçün proqram.')->assertDontSee(self::HEADLINE);
        $this->get('/?lang=ru')->assertOk()->assertSee('Программа для компаний, которые закупают каждый день.')->assertSee('Шаг {0} из {1}');
        foreach (['az', 'ru'] as $locale) {
            $html = view('pages.landing')->render();
            $this->assertSame([], \App\Support\Translator::untranslated($html, $locale), "Main page text without a {$locale} translation.");
        }
    }

    public function test_every_picture_on_the_main_page_exists(): void
    {
        $html = $this->get('/')->getContent();
        preg_match_all('~img\\\\?/landing\\\\?/([a-z0-9-]+\.jpg)~', $html, $m);
        $this->assertGreaterThan(20, count(array_unique($m[1])));
        foreach (array_unique($m[1]) as $file) {
            $this->assertFileExists(public_path('img/landing/'.$file));
        }
    }

    public function test_a_demo_request_is_saved_and_administrators_are_told(): void
    {
        $admin = $this->admin();
        $this->postJson(route('demo.store'), ['name' => 'Kamran Test', 'company' => 'Test Build LLC', 'email' => 'kamran@example.test', 'phone' => '', 'note' => 'Rebar and cement'])
            ->assertOk()->assertJson(['ok' => true]);
        $demo = DemoRequest::sole();
        $this->assertSame(['Test Build LLC', 'new', 'en'], [$demo->company, $demo->status, $demo->locale]);
        $this->assertStringContainsString('Kamran Test from Test Build LLC asked for a demo.', json_encode($admin->notifications()->first()?->data));
        $this->post(route('demo.store'), ['name' => 'A', 'company' => 'B', 'email' => 'a@example.test'])->assertRedirect(route('home').'#contact');
        $this->assertSame(2, DemoRequest::count());
    }

    public function test_a_demo_request_needs_a_name_a_company_and_an_email(): void
    {
        $this->postJson(route('demo.store'), ['name' => '', 'company' => '', 'email' => 'nope'])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'company', 'email']);
        $this->assertSame(0, DemoRequest::count());
    }

    public function test_a_form_filled_by_a_script_is_not_saved(): void
    {
        $this->postJson(route('demo.store'), ['name' => 'Bot', 'company' => 'Bot', 'email' => 'bot@example.test', 'website' => 'http://spam.example'])->assertOk();
        $this->assertSame(0, DemoRequest::count());
    }

    public function test_only_administrators_work_with_demo_requests(): void
    {
        $demo = DemoRequest::create(['name' => 'Kamran Test', 'company' => 'Test Build LLC', 'email' => 'kamran@example.test', 'locale' => 'az']);
        $this->actingAs($this->buyer())->get(route('demos.index'))->assertForbidden();
        $this->actingAs($this->supplierUser())->get(route('demos.index'))->assertForbidden();
        Auth::logout();
        $this->get(route('demos.index'))->assertRedirect('/login');

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('demos.index'))->assertOk()->assertSee('Test Build LLC');
        Livewire::actingAs($admin)->test(DemoRequests::class)->call('show', $demo->id)->assertSee('kamran@example.test')->call('mark', $demo->id, 'contacted');
        $demo->refresh();
        $this->assertSame(['contacted', $admin->id], [$demo->status, $demo->handled_by]);
        Livewire::actingAs($admin)->test(DemoRequests::class)->call('mark', $demo->id, 'new');
        $this->assertNull($demo->refresh()->handled_by);
    }
}
