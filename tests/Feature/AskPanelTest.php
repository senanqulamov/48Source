<?php

namespace Tests\Feature;

use App\Livewire\Ask;
use App\Models\AssistantMessage;
use App\Models\User;
use App\Support\Translator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AskPanelTest extends TestCase
{
    use RefreshDatabase;

    private function person(): User
    {
        return User::factory()->create(['role' => 'buyer', 'name' => 'Leyla Aliyeva']);
    }

    public function test_every_page_has_the_launcher_and_the_ask_page_does_not(): void
    {
        $buyer = $this->person();
        $this->actingAs($buyer)->get(route('orders.index'))->assertOk()->assertSee('ask-fab', false)->assertSee('ask-dock', false)->assertSee('Ctrl J');
        $this->actingAs($buyer)->get(route('ask'))->assertOk()->assertDontSee('ask-fab', false);
    }

    public function test_the_panel_greets_by_first_name_and_offers_four_questions(): void
    {
        $html = Livewire::actingAs($this->person())->test(Ask::class, ['panel' => true])
            ->assertSee('Leyla.')->assertDontSee('Aliyeva.')->assertSee('What do you need?')->assertSee('What can I do on this page?')->html();
        $this->assertSame(4, substr_count($html, 'class="ask-sug"'));
        $this->assertStringNotContainsString('aria-label="New chat"', $html);
    }

    public function test_answers_carry_the_tools_and_a_new_chat_clears_only_the_persons_own_messages(): void
    {
        $buyer = $this->person();
        $other = User::factory()->create(['role' => 'buyer']);
        Livewire::actingAs($other)->test(Ask::class)->set('question', 'What is a credit note?')->call('send');

        $page = Livewire::actingAs($buyer)->test(Ask::class, ['panel' => true])->set('question', 'What is a credit note?')->call('send');
        $page->assertSee('Copy the answer')->assertSee('Answer again')->assertSee('Yes, this helped')->assertSee('aria-label="New chat"', false)->assertDontSee('Comment on this answer');
        $m = AssistantMessage::where('user_id', $buyer->id)->firstOrFail();
        $page->call('rate', $m->id, false)->assertSee('aria-pressed="true"', false);
        $this->assertFalse($m->fresh()->helpful);

        $page->call('clear')->assertSee('What do you need?');
        $this->assertSame(0, AssistantMessage::where('user_id', $buyer->id)->count());
        $this->assertSame(1, AssistantMessage::where('user_id', $other->id)->count());
    }

    public function test_administrators_get_the_comment_tool(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Livewire::actingAs($admin)->test(Ask::class, ['panel' => true])->set('question', 'What is a credit note?')->call('send')->assertSee('Comment on this answer');
    }

    public function test_the_new_words_of_the_panel_are_translated(): void
    {
        $buyer = $this->person();
        Livewire::actingAs($buyer)->test(Ask::class)->set('question', 'What is a credit note?')->call('send');
        $html = Livewire::actingAs($buyer)->test(Ask::class, ['panel' => true])->html();
        foreach (['az', 'ru'] as $locale) {
            foreach (['Ask', 'New chat', 'Hello,', 'What do you need?', 'Your records and the handbook', 'Larger or smaller', 'Copy the answer', 'Answer again', 'Reading your question', 'Looking at your records', 'Checking the handbook', 'Chat cleared', 'Undo', 'Yes, this helped', 'No, this did not help', 'Comment on this answer'] as $text) {
                $this->assertNotSame($text, Translator::text($text, $locale), "{$text} has no {$locale} translation.");
            }
            $left = array_values(array_filter(Translator::untranslated($html, $locale), fn ($t) => ! preg_match('/^(English, Azərbaycanca, Русский|Ctrl.*)$/u', $t)));
            $this->assertSame([], $left, "Panel text without a {$locale} translation.");
        }
    }
}
