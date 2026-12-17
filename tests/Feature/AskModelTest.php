<?php

namespace Tests\Feature;

use App\Models\Supplier;
use App\Services\AskService;
use App\Services\AwardService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** Ask 48Source with a language model: the model talks, the application supplies every figure. */
class AskModelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        AskService::forget();
        config(['services.assistant' => ['url' => 'https://model.test/v1', 'key' => 'secret-key', 'model' => 'any-model', 'timeout' => 5, 'hourly' => 60]]);
    }

    private function wants(string $tool, array $args): array
    {
        return ['choices' => [['message' => ['role' => 'assistant', 'content' => null, 'tool_calls' => [['id' => 'c1', 'type' => 'function', 'function' => ['name' => $tool, 'arguments' => json_encode($args)]]]]]]];
    }

    private function says(string $text): array
    {
        return ['choices' => [['message' => ['role' => 'assistant', 'content' => $text]]]];
    }

    private function lateOrder(): array
    {
        $buyer = $this->buyer();
        $win = $this->supplierUser();
        Supplier::whereKey($win->supplier_id)->update(['name' => 'Caspian Steel Works LLC']);
        $rfq = $this->openRfq($buyer, [$win]);
        $q = $this->quote($rfq, $win, ['100', '200']);
        Auth::setUser($buyer);
        $po = app(AwardService::class)->award($this->closeRfq($rfq), $q, $buyer);
        $po->forceFill(['status' => 'issued', 'issued_at' => now()->subDays(20), 'expected_at' => now()->subDays(5)])->save();

        return [$buyer, $win, $po->fresh()];
    }

    public function test_the_model_talks_and_the_application_supplies_the_figures(): void
    {
        [$buyer, , $po] = $this->lateOrder();
        Http::fakeSequence('model.test/*')->push($this->wants('orders', ['mode' => 'late']))->push($this->says("One order is late.\n\n**Caspian Steel** is 5 days behind, call them today."));

        $m = app(AskService::class)->ask($buyer, 'Is anything late and what should I do about it?');
        $a = $m->answer;
        $this->assertSame('model', $m->kind);
        $this->assertSame(['One order is late.', 'Caspian Steel is 5 days behind, call them today.'], $a['text']);
        // The table under the words comes from the application, not from the model.
        $this->assertSame($po->number, $a['table']['rows'][0][0][0]);

        $sent = Http::recorded()->map(fn ($pair) => $pair[0]);
        $this->assertTrue($sent[0]->hasHeader('Authorization', 'Bearer secret-key'));
        $this->assertSame('https://model.test/v1/chat/completions', $sent[0]->url());
        $this->assertContains('orders', array_column(array_column($sent[0]['tools'], 'function'), 'name'));
        // The second request carries the tool result the person is allowed to see.
        $tool = collect($sent[1]['messages'])->firstWhere('role', 'tool');
        $this->assertStringContainsString($po->number, $tool['content']);
        $this->assertStringNotContainsString('http', $tool['content']);
    }

    public function test_tools_follow_the_permissions_of_the_person(): void
    {
        [, $win] = $this->lateOrder();
        $other = $this->supplierUser();
        // A supplier is never offered spend, budgets, quotations or supplier cards.
        Http::fake(function (Request $r) {
            $names = array_column(array_column($r['tools'], 'function'), 'name');
            foreach (['spend', 'budgets', 'quotes', 'supplier'] as $hidden) {
                $this->assertNotContains($hidden, $names);
            }

            return Http::response($this->says('ok'));
        });
        app(AskService::class)->answer($win, 'hello there');

        // A model that asks for a tool it was not offered gets nothing, and neither does another supplier.
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fakeSequence('model.test/*')->push($this->wants('spend', ['mode' => 'total']))->push($this->says('I cannot see that.'))
            ->push($this->wants('orders', ['mode' => 'late']))->push($this->says('Nothing is late.'));
        $a = app(AskService::class)->answer($win, 'how much did the buyer spend?');
        $this->assertSame([], $a['facts']);
        $this->assertStringContainsString('no permission', collect(Http::recorded()->map(fn ($p) => $p[0])[1]['messages'])->firstWhere('role', 'tool')['content']);
        $a = app(AskService::class)->answer($other, 'my late orders');
        $this->assertSame([], $a['facts']);
        $this->assertNull($a['table']);
    }

    public function test_it_knows_who_is_asking_and_keeps_the_conversation(): void
    {
        [$buyer] = $this->lateOrder();
        Http::fakeSequence('model.test/*')->push($this->wants('me', []))->push($this->says('Siz '.$buyer->name.', alıcısınız.'))->push($this->says('Bəli.'));
        $ask = app(AskService::class);
        $first = $ask->ask($buyer, 'Mən kiməm?');
        $this->assertSame('az', $first->lang);
        $this->assertSame(['Siz '.$buyer->name.', alıcısınız.'], $first->answer['text']);
        $ask->ask($buyer, 'Əminsən?');
        $sent = Http::recorded()->map(fn ($p) => $p[0]);
        $this->assertStringContainsString($buyer->name, collect($sent[1]['messages'])->firstWhere('role', 'tool')['content']);
        $this->assertStringContainsString('Azerbaijani', $sent[0]['messages'][0]['content']);
        // The earlier question and answer travel with the next one.
        $this->assertSame(['system', 'user', 'assistant', 'user'], array_column($sent[2]['messages'], 'role'));
    }

    public function test_without_a_model_or_when_it_fails_the_built_in_helper_answers(): void
    {
        [$buyer, , $po] = $this->lateOrder();
        Http::fake(['model.test/*' => Http::response('down', 500)]);
        $a = app(AskService::class)->answer($buyer, 'late orders');
        $this->assertSame('data', $a['kind']);
        $this->assertSame($po->number, $a['table']['rows'][0][0][0]);

        // Past the hourly limit the model is not called.
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['model.test/*' => Http::response($this->says('hi'))]);
        config(['services.assistant.hourly' => 1]);
        RateLimiter::clear('ask-model:'.$buyer->id);
        $this->assertSame('model', app(AskService::class)->answer($buyer, 'hello')['kind']);
        $this->assertNotSame('model', app(AskService::class)->answer($buyer, 'late orders')['kind']);

        // A reply without text falls back too, and the optional thinking effort is sent only when set.
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['model.test/*' => Http::response(['choices' => [['finish_reason' => 'length', 'message' => ['role' => 'assistant', 'content' => '']]]])]);
        config(['services.assistant.hourly' => 60, 'services.assistant.effort' => 'low']);
        $this->assertSame('data', app(AskService::class)->answer($buyer, 'late orders')['kind']);
        Http::assertSent(fn ($r) => $r['reasoning_effort'] === 'low' && $r['max_tokens'] === 2000);

        // No key: nothing leaves the application.
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake();
        config(['services.assistant.key' => '']);
        $this->assertSame('data', app(AskService::class)->answer($buyer, 'late orders')['kind']);
        Http::assertNothingSent();
    }

    public function test_the_handbook_is_part_of_what_the_model_knows_and_pages_become_buttons(): void
    {
        [$buyer] = $this->lateOrder();
        Http::fake(['model.test/*' => Http::response($this->says("Sorğu yaratmaq üçün Qiymət sorğuları səhifəsini açın.\nPAGES: rfqs, no-such-page, settings"))]);
        $a = app(AskService::class)->answer($buyer, 'Sorğunu necə yaradım?');
        $this->assertSame('model', $a['kind']);
        $this->assertSame(['Sorğu yaratmaq üçün Qiymət sorğuları səhifəsini açın.'], $a['text']);
        // Only pages of this person's handbook become buttons.
        $this->assertSame([route('rfqs.index'), route('settings')], array_column($a['links'], 1));

        $sent = Http::recorded()->first()[0];
        $brief = $sent['messages'][0]['content'];
        // The passages found for the question are inside, not the whole handbook.
        $this->assertStringContainsString('KNOWLEDGE', $brief);
        $this->assertStringNotContainsString('HANDBOOK', $brief);
        $this->assertStringContainsString('(id: rfqs, menu:', $brief);
        // A buyer's handbook has no administrator pages, so the model never learns them.
        $this->assertStringNotContainsString('(id: users', $brief);
        $this->assertNotContains('handbook', array_column(array_column($sent['tools'], 'function'), 'name'));

        // Without the knowledge library the whole handbook of the role travels with the question, as before.
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['model.test/*' => Http::response($this->says('ok'))]);
        config(['services.assistant.library' => false]);
        app(AskService::class)->answer($buyer, 'Sorğunu necə yaradım?');
        $brief = Http::recorded()->first()[0]['messages'][0]['content'];
        $this->assertStringContainsString('HANDBOOK', $brief);
        $this->assertStringContainsString('## Statuses of', $brief);
        $this->assertStringNotContainsString('(id: users', $brief);
    }

    public function test_a_busy_model_is_asked_again_then_the_next_model_and_a_failure_is_said_openly(): void
    {
        [$buyer] = $this->lateOrder();
        config(['services.assistant.model' => 'first-model, second-model']);
        // Busy once, then fine.
        Http::fakeSequence('model.test/*')->push(['error' => 'busy'], 503)->push($this->says('Now I am here.'));
        $this->assertSame(['Now I am here.'], app(AskService::class)->answer($buyer, 'hello')['text']);
        $this->assertSame(['first-model', 'first-model'], Http::recorded()->map(fn ($p) => $p[0]['model'])->all());

        // Over its limit: the second model answers.
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fakeSequence('model.test/*')->push(['error' => 'limit'], 429)->push($this->says('Second here.'));
        $this->assertSame(['Second here.'], app(AskService::class)->answer($buyer, 'hello')['text']);
        $this->assertSame(['first-model', 'second-model'], Http::recorded()->map(fn ($p) => $p[0]['model'])->all());

        // Nobody answers: the built-in helper does, and says why.
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['model.test/*' => Http::response(['error' => 'busy'], 503)]);
        $a = app(AskService::class)->answer($buyer, 'Mənə kömək et');
        $this->assertNotSame('model', $a['kind']);
        $this->assertStringContainsString('Dil modeli hazırda məşğuldur', $a['note']);
        $this->assertSame('talk', $a['kind']);
        \Livewire\Livewire::actingAs($buyer)->test(\App\Livewire\Ask::class)->set('question', 'Help me')->call('send')->assertSee('The language model is busy right now');
    }
}
