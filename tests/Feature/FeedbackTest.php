<?php

namespace Tests\Feature;

use App\Livewire\FeedbackBox;
use App\Livewire\FeedbackInbox;
use App\Models\FeatureFlag;
use App\Models\Feedback;
use App\Models\User;
use App\Support\Translator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    private array $moment = ['url' => '/orders?status=issued', 'title' => 'Purchase orders', 'element' => 'PO-2026-0001 Caspian Steel', 'path' => 'main > table > tr > td', 'x' => 700, 'y' => 300, 'w' => 1400, 'h' => 900, 'theme' => 'dark', 'agent' => 'TestBrowser/1.0'];

    public function test_every_page_carries_the_feedback_host_and_the_switch_turns_it_off(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer'])->fresh();
        $this->actingAs($buyer)->get(route('orders.index'))->assertOk()->assertSee('class="fb-host" data-on="1"', false);
        FeatureFlag::updateOrCreate(['key' => 'feedback'], ['label' => 'Feedback', 'enabled' => false]);
        $this->actingAs($buyer)->get(route('orders.index'))->assertOk()->assertSee('class="fb-host" data-on="0"', false);
        Livewire::actingAs($buyer)->test(FeedbackBox::class)->dispatch('feedback-at', ctx: $this->moment)->assertSet('modal', '');
    }

    public function test_a_double_click_opens_the_window_and_the_message_reaches_the_administrators(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin'])->fresh();
        $buyer = User::factory()->create(['role' => 'buyer', 'name' => 'Aysel Buyer'])->fresh();

        Livewire::actingAs($buyer)->test(FeedbackBox::class)->assertDontSee('Send feedback')
            ->dispatch('feedback-at', ctx: $this->moment)->assertSet('modal', 'feedback')->assertSee('Send feedback')->assertSee('Purchase orders')->assertSee('PO-2026-0001 Caspian Steel')
            ->call('send')->assertHasErrors('message')
            ->set('kind', 'idea')->set('message', 'The total should show the currency.')->set('file', UploadedFile::fake()->image('shot.png', 300, 200))
            ->call('send')->assertHasNoErrors()->assertSet('modal', '')->assertSet('message', '');

        $fb = Feedback::firstOrFail();
        $this->assertSame([$buyer->id, 'idea', 'The total should show the currency.', '/orders?status=issued', 'Purchase orders', 'new'], [$fb->user_id, $fb->kind, $fb->message, $fb->url, $fb->page_title, $fb->status]);
        $this->assertSame([700, 300, 1400, 900, 'dark', 'buyer'], [$fb->context['x'], $fb->context['y'], $fb->context['w'], $fb->context['h'], $fb->context['theme'], $fb->context['role']]);
        $this->assertSame('shot.png', $fb->file_name);
        Storage::disk('local')->assertExists($fb->file_path);
        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame(0, $buyer->notifications()->count());

        // The file and the inbox are for administrators only.
        $this->actingAs($buyer)->get(route('feedback.file', $fb))->assertForbidden();
        $this->actingAs($buyer)->get(route('feedback.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('feedback.file', $fb))->assertOk();
    }

    public function test_only_a_path_of_the_application_is_kept_and_wrong_files_are_refused(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer'])->fresh();
        Livewire::actingAs($buyer)->test(FeedbackBox::class)->dispatch('feedback-at', ctx: ['url' => 'https://evil.example/x', 'title' => str_repeat('a', 400), 'x' => 'abc', 'w' => -5] + $this->moment)
            ->assertSet('ctx.url', '/')->assertSet('ctx.x', 0)->assertSet('ctx.w', 0)
            ->set('message', 'Hello there')->set('file', UploadedFile::fake()->create('run.exe', 10))->call('send')->assertHasErrors('file');
        $this->assertSame(0, Feedback::count());
        Livewire::actingAs($buyer)->test(FeedbackBox::class)->dispatch('feedback-at', ctx: ['url' => '//evil.example'] + $this->moment)->assertSet('ctx.url', '/');
    }

    public function test_the_inbox_shows_reads_and_closes_feedback(): void
    {
        $admin = User::factory()->create(['role' => 'admin'])->fresh();
        $buyer = User::factory()->create(['role' => 'buyer', 'name' => 'Aysel Buyer'])->fresh();
        $fb = Feedback::create(['user_id' => $buyer->id, 'kind' => 'problem', 'message' => 'The button does nothing.', 'url' => '/rfqs', 'page_title' => 'RFQs', 'element' => 'New RFQ', 'context' => $this->moment]);

        $this->actingAs($admin)->get(route('feedback.index'))->assertOk()->assertSee('The button does nothing.');
        Livewire::actingAs($admin)->test(FeedbackInbox::class)->assertSee('Aysel Buyer')->assertSee('Something is wrong')
            ->call('show', $fb->id)->assertSee('Where they pointed')->assertSee('TestBrowser/1.0')->assertSee('1400 x 900')
            ->set('note', 'Fixed in the next update.')->call('mark', $fb->id, 'done');
        $fb->refresh();
        $this->assertSame(['done', 'Fixed in the next update.', $admin->id], [$fb->status, $fb->admin_note, $fb->handled_by]);
        $this->assertSame(0, collect(\App\Support\Nav::for($admin))->flatMap(fn ($g) => $g[1])->firstWhere('route', 'feedback.index')['count']);
    }

    public function test_the_feedback_texts_are_translated(): void
    {
        $admin = User::factory()->create(['role' => 'admin'])->fresh();
        Feedback::create(['user_id' => $admin->id, 'kind' => 'idea', 'message' => 'x y z', 'url' => '/rfqs', 'context' => $this->moment]);
        $pages = [Livewire::actingAs($admin)->test(FeedbackBox::class)->dispatch('feedback-at', ctx: $this->moment)->html(),
            Livewire::actingAs($admin)->test(FeedbackInbox::class)->call('show', Feedback::value('id'))->html()];
        foreach (['az', 'ru'] as $locale) {
            foreach ($pages as $html) {
                $this->assertSame([], array_values(array_filter(Translator::untranslated($html, $locale), fn ($t) => ! preg_match('/^[\d\s.,:()-]+$/u', $t))), "Feedback text without a {$locale} translation.");
            }
        }
    }
}
