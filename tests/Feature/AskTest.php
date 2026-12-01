<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRule;
use App\Livewire\Ask;
use App\Models\AssistantMessage;
use App\Models\AssistantNote;
use App\Services\AskService;
use Livewire\Livewire;
use Tests\TestCase;

/** The built-in helper: three languages, answers from the handbook and from a person's own records, no outside service. */
class AskTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        AskService::forget();
    }

    public function test_it_recognises_the_language_of_a_question(): void
    {
        $ask = app(AskService::class);
        $this->assertSame('en', $ask->language('How do I create a request?'));
        $this->assertSame('az', $ask->language('Sifarişi necə təsdiqləyim?'));
        $this->assertSame('az', $ask->language('sifaris nece verilir'));
        $this->assertSame('ru', $ask->language('Как утвердить счёт?'));
        // One word that could be anything follows the language of the person.
        $this->assertSame('ru', $ask->language('PO-2026-0001', 'ru'));
    }

    public function test_the_same_question_gets_the_same_topic_in_three_languages(): void
    {
        $ask = app(AskService::class);
        $buyer = $this->buyer();
        $cases = [
            'page:spend' => ['Where can I see budgets?', 'Büdcələrə harada baxa bilərəm?', 'Где посмотреть бюджет?'],
            'process:approval' => ['How do I approve an invoice?', 'Hesab-fakturanı necə təsdiqləyim?', 'Как утвердить счёт?'],
            'term:Credit note' => ['What is a credit note?', 'Kredit-nota nədir?', 'Что такое кредит-нота?'],
            'page:compare' => ['How do I compare quotations?', 'Təklifləri necə müqayisə edim?', 'Как сравнить предложения поставщиков?'],
        ];
        foreach ($cases as $topic => $questions) {
            foreach (array_combine(['en', 'az', 'ru'], $questions) as $lang => $q) {
                $a = $ask->answer($buyer, $q);
                $this->assertSame([$lang, true], [$a['lang'], $a['confident']], $q);
                // "How do I approve an invoice" is answered by the process or by the question about it in the FAQ.
                $this->assertTrue($a['topic'] === $topic || ($topic === 'process:approval' && $a['kind'] === 'faq'), $q.' gave '.$a['topic']);
                $this->assertNotSame('', $a['title']);
                $this->assertNotEmpty($a['text']);
            }
        }
        // The answer is written in the language of the question.
        $this->assertStringContainsString('Кредит-нота', $ask->answer($buyer, 'Что такое кредит-нота?')['title']);
        $this->assertMatchesRegularExpression('~[əğışçöü]~u', implode(' ', $ask->answer($buyer, 'Kredit-nota nədir?')['text']));
        // Azerbaijani typed without its special letters, and a question that mixes languages.
        $this->assertSame('process', $ask->answer($buyer, 'sifaris nece verilir')['kind']);
        $this->assertTrue($ask->answer($buyer, 'Awarded nə deməkdir?')['confident']);
    }

    public function test_it_says_so_when_it_does_not_know(): void
    {
        $a = app(AskService::class)->answer($this->buyer(), 'What will the weather be in Baku tomorrow?');
        $this->assertFalse($a['confident']);
        $this->assertSame('unknown', $a['kind']);
        $this->assertStringContainsString('handbook', strtolower(json_encode($a)));
    }

    public function test_a_process_answer_has_steps_and_only_pages_of_the_role(): void
    {
        $ask = app(AskService::class);
        $a = $ask->answer($this->buyer(), 'How do approvals work?');
        $this->assertSame('process:approval', $a['topic']);
        $this->assertGreaterThanOrEqual(3, count($a['steps']));
        $this->assertTrue(collect($a['steps'])->contains('mine', true));
        // A supplier is not told about pages only an administrator has.
        $s = $ask->answer($this->supplierUser(), 'How do I add a new user or change what a role may do?');
        $this->assertNotSame('faq', $s['kind'].($s['confident'] ? '' : '?'));
        $this->assertStringNotContainsString('Users & roles', json_encode($ask->answer($this->supplierUser(), 'Where are users and roles?')['links']));
    }

    public function test_it_answers_from_the_records_a_person_can_see(): void
    {
        $ask = app(AskService::class);
        $buyer = $this->buyer();
        $mine = $this->supplierUser();
        $other = $this->supplierUser();
        $rfq = $this->openRfq($buyer, [$mine]);

        $a = $ask->answer($buyer, "Where is {$rfq->number}?");
        $this->assertSame(['record', 'rfq', true], [$a['kind'], $a['topic'], $a['confident']]);
        $this->assertStringContainsString('Open', implode(' ', $a['text']));
        $this->assertStringContainsString($rfq->number, $a['links'][0][1]);
        $this->assertStringContainsString('Açıq', implode(' ', $ask->answer($buyer, "{$rfq->number} haradadır?")['text']));
        // Invited supplier sees it, the other one is told nothing about it.
        $this->assertTrue($ask->answer($mine, "status of {$rfq->number}")['confident']);
        $hidden = $ask->answer($other, "status of {$rfq->number}");
        $this->assertFalse($hidden['confident']);
        $this->assertSame([], $hidden['links']);

        $n = $ask->answer($buyer, 'How many open RFQs do I have?');
        $this->assertSame('count', $n['kind']);
        $this->assertStringContainsString(': 1', implode(' ', $n['text']));
        $this->assertSame('count', $ask->answer($buyer, 'Сколько открытых запросов?')['kind']);
        $this->assertSame('count', $ask->answer($buyer, 'Neçə açıq sorğu var?')['kind']);
        // "necə" is "how", not "how many".
        $this->assertNotSame('count', $ask->answer($buyer, 'Sorğu necə yaradılır?')['kind']);

        foreach (['What is waiting for me?', 'Məni nə gözləyir?', 'Что меня ждёт?'] as $q) {
            $w = $ask->answer($mine, $q);
            $this->assertSame('waiting', $w['kind'], $q);
            $this->assertStringContainsString(': 1', implode(' ', $w['points']));
        }
    }

    public function test_an_administrator_teaches_an_answer_and_it_is_used(): void
    {
        $ask = app(AskService::class);
        $admin = $this->admin();
        $buyer = $this->buyer();
        $q = 'Who do I call when the forklift breaks down?';
        $this->assertFalse($ask->answer($buyer, $q)['confident']);

        try {
            $ask->saveNote($buyer, ['question_en' => $q, 'answer_en' => 'Call the workshop.']);
            $this->fail('A buyer taught the helper.');
        } catch (BusinessRule $e) {
            $this->assertStringContainsString('administrator', $e->getMessage());
        }
        try {
            $ask->saveNote($admin, ['question_en' => $q]);
            $this->fail('A question without an answer was saved.');
        } catch (BusinessRule $e) {
            $this->assertStringContainsString('both', $e->getMessage());
        }
        $note = $ask->saveNote($admin, ['question_en' => $q, 'answer_en' => "Call the workshop on 1234.\nOut of hours call the duty engineer.", 'question_az' => 'Yükləyici xarab olanda kimə zəng edim?', 'answer_az' => 'Emalatxanaya zəng edin: 1234.', 'keywords' => 'forklift truck']);
        $this->assertSame(['en', 'az'], $note->langs());

        $a = $ask->answer($buyer, 'the forklift broke down, who do I call');
        $this->assertSame(['note', true], [$a['kind'], $a['confident']]);
        $this->assertSame(['Call the workshop on 1234.', 'Out of hours call the duty engineer.'], $a['text']);
        $this->assertSame(['Emalatxanaya zəng edin: 1234.'], $ask->answer($buyer, 'Yükləyici xarab olub, kimə zəng edim?')['text']);

        $ask->toggleNote($admin, $note);
        $this->assertNotSame('note', $ask->answer($buyer, $q)['kind']);
    }

    public function test_the_chat_page_works_for_everybody_and_teaching_is_for_administrators(): void
    {
        $buyer = $this->buyer();
        $buyer->forceFill(['locale' => 'az'])->save();
        $this->actingAs($buyer)->get(route('ask'))->assertOk();
        $this->actingAs($this->supplierUser())->get(route('ask'))->assertOk();

        $page = Livewire::actingAs($buyer)->test(Ask::class)->call('send')
            ->set('question', 'What is a credit note?')->call('send')->assertSet('question', '')->assertSee('Credit note')
            ->set('question', 'weather tomorrow')->call('send')->assertSee('Buna əmin deyiləm.');
        $this->assertSame(2, AssistantMessage::where('user_id', $buyer->id)->count());
        $first = AssistantMessage::where('user_id', $buyer->id)->oldest('id')->first();
        $page->call('rate', $first->id, false);
        $this->assertFalse($first->fresh()->helpful);
        // Somebody else's message cannot be rated.
        $other = AssistantMessage::create(['user_id' => $this->buyer()->id, 'question' => 'x?', 'lang' => 'en', 'kind' => 'unknown', 'confident' => false, 'answer' => []]);
        $page->call('rate', $other->id, true);
        $this->assertNull($other->fresh()->helpful);
        $page->set('tab', 'gaps')->assertSet('tab', 'chat');
        $page->call('teach')->assertForbidden();

        // An English answer stays English on an Azerbaijani screen: answers are never translated a second time.
        $html = \App\Support\Translator::html(Livewire::actingAs($buyer)->test(Ask::class)->html(), 'az');
        $this->assertStringContainsString('A document that lowers an invoice', $html);
        $this->assertStringContainsString('Sualınızı yazın', $html);

        $admin = $this->admin();
        Livewire::actingAs($admin)->test(Ask::class)->set('tab', 'gaps')->assertSee('weather tomorrow')->assertSee('What is a credit note?')->assertDontSee($buyer->name)
            ->call('teach', null, 'weather tomorrow')->assertSet('d.question_en', 'weather tomorrow')->set('d.answer_en', 'The helper only knows 48Source.')->call('saveNote')->assertSet('modal', null)->assertSet('tab', 'taught')->assertSee('The helper only knows 48Source.');
        $this->assertSame(1, AssistantNote::count());

        Livewire::actingAs($buyer)->test(Ask::class)->call('clear');
        $this->assertSame(0, AssistantMessage::where('user_id', $buyer->id)->count());
        $this->assertSame(1, AssistantMessage::count());
    }

    public function test_every_sentence_the_helper_says_exists_in_all_three_languages(): void
    {
        preg_match_all("~(?:say|\\\$add)\\('((?:[^'\\\\]|\\\\.)+)'~", (string) file_get_contents(app_path('Services/AskService.php')), $m);
        $this->assertGreaterThan(30, count($m[1]));
        foreach (array_unique($m[1]) as $text) {
            foreach (['az', 'ru'] as $locale) {
                $this->assertArrayHasKey($text, \App\Support\Translator::dictionary($locale), "No {$locale} text for: {$text}");
            }
        }
    }

    public function test_the_helper_opens_as_a_panel_on_any_page_and_explains_that_page(): void
    {
        $buyer = $this->buyer();
        $this->actingAs($buyer)->get(route('orders.index'))->assertOk()->assertSee('ask-side', false);
        // The full page does not carry the panel a second time.
        $this->actingAs($buyer)->get(route('ask'))->assertOk()->assertDontSee('ask-side', false);

        $ask = app(AskService::class);
        $m = $ask->aboutPage($buyer, '/orders/PO-2026-0001');
        $this->assertSame(['page', 'page:orders', true], [$m->kind, $m->topic, $m->confident]);
        $this->assertSame('What can I do on this page?', $m->question);
        $this->assertFalse($ask->aboutPage($buyer, '/no/such/page')->confident);
        $buyer->forceFill(['locale' => 'ru'])->save();
        $this->assertSame(['ru', 'Что я могу сделать на этой странице?'], [$ask->aboutPage($buyer->fresh(), '/contracts')->lang, $ask->aboutPage($buyer->fresh(), '/contracts')->question]);

        // In the panel an administrator gets the chat only; teaching stays on the full page.
        Livewire::actingAs($this->admin())->test(Ask::class, ['panel' => true])->assertSee('What can I do on this page?')->assertDontSee('Teach an answer')
            ->call('here', '/approvals')->assertSee('Approvals')->set('question', 'What is a credit note?')->call('send')->assertSee('Credit note');
    }
}
