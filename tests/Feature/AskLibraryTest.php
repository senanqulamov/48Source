<?php

namespace Tests\Feature;

use App\Services\AskLibrary;
use App\Services\AskService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** The knowledge library of Ask 48Source: the question is looked up first, and the model writes from what was found. */
class AskLibraryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        AskService::forget();
        AskLibrary::forget();
    }

    private function files(array $found): array
    {
        return array_column($found, 'file');
    }

    public function test_a_question_finds_its_passages_in_each_language(): void
    {
        $buyer = $this->buyer();
        $lib = app(AskLibrary::class);

        $en = $lib->search($buyer, 'I published an RFQ and nobody has quoted. What should I do?', 'en');
        $this->assertSame('situations/buyer', $en[0]['file']);
        $this->assertStringContainsString('Remind suppliers', $en[0]['text']);

        // Typed without the Azerbaijani letters, with the endings of everyday speech.
        $az = $lib->search($buyer, 'RFQ yaratdim, hec kim teklif vermedi, ne edim?', 'az');
        $this->assertSame('situations/buyer', $az[0]['file']);
        $this->assertStringContainsString('Təchizatçılara xatırlat', $az[0]['text']);

        $ru = $lib->search($buyer, 'Срок прошёл, а предложений нет. Что делать?', 'ru');
        $this->assertSame('situations/buyer', $ru[0]['file']);

        // What the application does not do is knowledge too.
        $no = $lib->search($buyer, 'Can I pay an advance to a supplier?', 'en', 3);
        $this->assertContains('reference/not-available', $this->files($no));

        // Nothing is given twice, and the passages stay inside the size asked for.
        $this->assertSame(count($en), count(array_unique(array_column($en, 'text'))));
        $this->assertLessThanOrEqual(7000 + 1300, array_sum(array_map(fn ($p) => mb_strlen($p['text']), $lib->search($buyer, 'invoice payment approval order', 'en', 6, 7000))));
    }

    public function test_a_person_only_finds_what_the_role_may_read(): void
    {
        $buyer = $this->buyer();
        $supplier = $this->supplierUser();
        $admin = $this->admin();
        $lib = app(AskLibrary::class);

        // A supplier gets the supplier's guide, never the buyer's, and no page of users and roles.
        $found = $lib->search($supplier, 'How do I answer an invitation and send my prices?', 'en');
        $this->assertSame('situations/supplier', $found[0]['file']);
        foreach (['nobody has quoted remind suppliers invite supplier', 'add a new user and change what a role may do', 'payment run bank file approve'] as $q) {
            $files = $this->files($lib->search($supplier, $q, 'en', 10, 20000));
            $this->assertNotContains('situations/buyer', $files);
            $this->assertNotContains('modules/core-users', $files);
            $this->assertNotContains('modules/finance-payments', $files);
            $this->assertNotContains('roles/buyer', $files);
        }

        // How the services work inside and the API are for administrators.
        $q = 'webhook API key purchase orders endpoint';
        $this->assertContains('reference/api-and-integrations', $this->files($lib->search($admin, $q, 'en', 10, 20000)));
        $this->assertNotContains('reference/api-and-integrations', $this->files($lib->search($buyer, $q, 'en', 10, 20000)));
        $this->assertNotContains('reference/system-logic', $this->files($lib->search($buyer, 'award service rules quotation', 'en', 10, 20000)));
    }

    public function test_the_people_pages_messages_and_the_menu_are_in_the_library(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();
        $supplier = $this->supplierUser();
        $lib = app(AskLibrary::class);
        $text = fn (array $found) => implode("\n", array_column($found, 'text'));

        // Messages: what the kinds of conversation are and who reads them, in three languages.
        $found = $lib->search($admin, 'Who can read my direct chats and groups?', 'en', 6, 20000);
        $this->assertContains('modules/core-messages', $this->files($found));
        $this->assertStringContainsString('Only the people in the chat or the group', $text($found));
        $this->assertContains('modules/core-messages', $this->files($lib->search($buyer, 'internal note supplier conversation', 'en', 6, 20000)));
        $this->assertStringContainsString('Daxili qeyd', $text($lib->search($admin, 'daxili qeyd nədir', 'az', 6, 20000)));
        $this->assertStringContainsString('Политика безопасности', $text($lib->search($admin, 'как задать правила паролей', 'ru', 6, 20000)));
        // What is written for the buyer side about notes and private chats is not read out to a supplier.
        foreach (['what is an internal note in messages', 'who can read direct chats and groups', 'message settings rules for the organisation'] as $q) {
            $this->assertNotContains('modules/core-messages', $this->files($lib->search($supplier, $q, 'en', 10, 20000)));
        }

        // Users & access and Workforce: only for people who may open them.
        $found = $lib->search($admin, 'What does the approval limit of a position do?', 'en', 6, 20000);
        $this->assertContains('modules/insight-hcm', $this->files($found));
        $this->assertStringContainsString('replaces the limit of the position', $text($found));
        $this->assertContains('modules/core-users', $this->files($lib->search($admin, 'security policy password rules sign-in code lock', 'en', 6, 20000)));
        foreach (['time off balance calendar request approve', 'security policy password rules sign-in history', 'joining and leaving checklist'] as $q) {
            $files = $this->files($lib->search($buyer, $q, 'en', 10, 20000));
            $this->assertNotContains('modules/insight-hcm', $files);
            $this->assertNotContains('modules/core-users', $files);
        }

        // The menu: groups, All pages and pins.
        $this->assertStringContainsString('Ctrl+/', $text($lib->search($buyer, 'How do I find a page in the long menu?', 'en', 6, 20000)));
        // Every module file exists in the three languages.
        foreach (['core-messages', 'core-users', 'insight-hcm', 'core-workspace'] as $file) {
            foreach (['en', 'az', 'ru'] as $lang) {
                $this->assertFileExists(resource_path("assistant/knowledge/{$lang}/modules/{$file}.md"));
            }
        }
    }

    public function test_the_model_writes_from_the_passages_found_and_may_search_again(): void
    {
        $buyer = $this->buyer();
        config(['services.assistant' => ['url' => 'https://model.test/v1', 'key' => 'secret-key', 'model' => 'any-model', 'timeout' => 5, 'hourly' => 60]]);
        Http::fakeSequence('model.test/*')
            ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => null, 'tool_calls' => [['id' => 'k1', 'type' => 'function', 'function' => ['name' => 'knowledge', 'arguments' => json_encode(['query' => 'pay several invoices payment run'])]]]]]], 'usage' => ['prompt_tokens' => 900, 'completion_tokens' => 20]])
            ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => "STEPS: Title: Remind the suppliers from the request.\nStatus: Open.\nPAGES: rfqs"]]], 'usage' => ['prompt_tokens' => 1200, 'completion_tokens' => 40]]);

        $a = app(AskService::class)->answer($buyer, 'I published an RFQ and nobody has quoted. What should I do?');
        $this->assertSame('model', $a['kind']);
        // The name of a layout the model wrote out is not shown.
        $this->assertSame(['Remind the suppliers from the request.', 'Status: Open.'], $a['text']);
        $this->assertStringStartsWith('STEPS: Title: Remind', \App\Services\AskModel::$raw);
        $this->assertSame([route('rfqs.index')], array_column($a['links'], 1));
        // What it read and what it cost are kept with the answer.
        $this->assertStringContainsString('situations/buyer', $a['ctx']['library'][0]);
        $this->assertSame(['calls' => 2, 'in' => 2100, 'out' => 60, 'model' => 'any-model'], $a['ctx']['usage']);

        $sent = Http::recorded()->map(fn ($pair) => $pair[0]);
        $brief = $sent[0]['messages'][0]['content'];
        $this->assertStringContainsString('KNOWLEDGE', $brief);
        $this->assertStringContainsString('Remind suppliers', $brief);
        $this->assertContains('knowledge', array_column(array_column($sent[0]['tools'], 'function'), 'name'));
        // The second search brings passages the first did not, and no table is shown for it.
        $tool = collect($sent[1]['messages'])->firstWhere('role', 'tool');
        $this->assertStringContainsString('Payment runs', $tool['content']);
        $this->assertNull($a['table']);
    }

    public function test_claude_is_asked_through_its_own_api(): void
    {
        $buyer = $this->buyer();
        config(['services.assistant' => ['url' => 'https://api.anthropic.com/v1', 'key' => 'secret-key', 'model' => 'claude-haiku-5-5', 'timeout' => 5, 'hourly' => 60]]);
        Http::fakeSequence('api.anthropic.com/*')
            ->push(['stop_reason' => 'tool_use', 'usage' => ['input_tokens' => 1500, 'output_tokens' => 30], 'content' => [['type' => 'text', 'text' => 'Let me check.'], ['type' => 'tool_use', 'id' => 'toolu_1', 'name' => 'waiting', 'input' => []]]])
            ->push(['stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 1600, 'output_tokens' => 50], 'content' => [['type' => 'text', 'text' => "Heç nə gözləmir.\nPAGES: rfqs"]]]);

        $a = app(AskService::class)->answer($buyer, 'Məni nə gözləyir, indi nə edim?');
        $this->assertSame('model', $a['kind']);
        $this->assertSame(['Heç nə gözləmir.'], $a['text']);
        $this->assertSame(['calls' => 2, 'in' => 3100, 'out' => 80, 'model' => 'claude-haiku-5-5'], $a['ctx']['usage']);

        $sent = Http::recorded()->map(fn ($pair) => $pair[0]);
        /** @var Request $first */
        $first = $sent[0];
        $this->assertSame('https://api.anthropic.com/v1/messages', $first->url());
        $this->assertTrue($first->hasHeader('x-api-key', 'secret-key'));
        $this->assertTrue($first->hasHeader('anthropic-version', '2023-06-01'));
        $this->assertFalse($first->hasHeader('Authorization'));
        $body = $first->data();
        // No temperature (refused by the current models), no thinking, the instructions apart from the conversation.
        $this->assertArrayNotHasKey('temperature', $body);
        $this->assertSame(['type' => 'disabled'], $body['thinking']);
        $this->assertStringContainsString('KNOWLEDGE', $body['system']);
        $this->assertStringContainsString('Azerbaijani', $body['system']);
        // Names are used as the knowledge writes them: the pages are listed in the language of the question, and
        // no layout name is given to copy.
        $this->assertStringContainsString('Never add a translation of a name in brackets', $body['system']);
        $this->assertStringContainsString(\App\Support\Translator::text('Purchase orders', 'az').' (id: ', $body['system']);
        $this->assertStringNotContainsString('STEPS:', $body['system']);
        $this->assertSame('user', $body['messages'][0]['role']);
        $this->assertNotContains('system', array_column($body['messages'], 'role'));
        $tool = collect($body['tools'])->firstWhere('name', 'waiting');
        $this->assertSame('object', $tool['input_schema']['type']);
        // The tool call goes back as the model sent it, and its result as one user turn after it.
        $second = $sent[1]->data()['messages'];
        $this->assertSame(['user', 'assistant', 'user'], array_column($second, 'role'));
        $this->assertSame('tool_use', $second[1]['content'][1]['type']);
        $this->assertSame('toolu_1', $second[2]['content'][0]['tool_use_id']);
        $this->assertSame('tool_result', $second[2]['content'][0]['type']);
        $this->assertStringContainsString('{"type":"tool_use","id":"toolu_1","name":"waiting","input":{}}', $sent[1]->body());

        // A busy Claude is asked again; with an effort set it thinks, and the effort is sent in its own field.
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fakeSequence('api.anthropic.com/*')->push(['type' => 'error', 'error' => ['type' => 'overloaded_error']], 529)
            ->push(['stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 10, 'output_tokens' => 5], 'content' => [['type' => 'text', 'text' => 'Here.']]]);
        config(['services.assistant.effort' => 'low']);
        $this->assertSame(['Here.'], app(AskService::class)->answer($buyer, 'hello there')['text']);
        $body = Http::recorded()->last()[0]->data();
        $this->assertSame(['effort' => 'low'], $body['output_config']);
        $this->assertArrayNotHasKey('thinking', $body);

        // When Claude does not answer at all, the built-in helper does and says so.
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['api.anthropic.com/*' => Http::response(['type' => 'error'], 401)]);
        $a = app(AskService::class)->answer($buyer, 'Help me');
        $this->assertNotSame('model', $a['kind']);
        $this->assertStringContainsString('language model is busy', $a['note']);
    }

    public function test_the_model_knows_which_page_the_person_is_on(): void
    {
        $buyer = $this->buyer();
        $ask = app(AskService::class);
        // The page behind an address, as this person's handbook names it; a record page is its list.
        $this->assertSame(['id' => 'orders', 'name' => 'Purchase orders', 'path' => '/orders'], $ask->pageAt($buyer, '/orders?page=2', 'en'));
        $this->assertSame('orders', $ask->pageAt($buyer, '/orders/PO-2026-0042', 'en')['id']);
        $this->assertSame(\App\Support\Translator::text('Purchase orders', 'az'), $ask->pageAt($buyer, '/orders', 'az')['name']);
        // An administrator page is an address without a description for a buyer; what is no page at all is nothing.
        $this->assertSame(['id' => null, 'name' => null, 'path' => '/users'], $ask->pageAt($buyer, '/users', 'en'));
        $this->assertNull($ask->pageAt($buyer, '/no/such/page/here', 'en'));
        $this->assertNull($ask->pageAt($buyer, '', 'en'));

        config(['services.assistant' => ['url' => 'https://model.test/v1', 'key' => 'secret-key', 'model' => 'any-model', 'timeout' => 5, 'hourly' => 60]]);
        Http::fake(['model.test/*' => Http::response(['choices' => [['message' => ['role' => 'assistant', 'content' => 'You are on Purchase orders.']]]])]);

        // The chat sends the address with the question, and the model is told the page.
        \Livewire\Livewire::actingAs($buyer)->test(\App\Livewire\Ask::class, ['panel' => true])->call('pick', 'Which page am I on?', '/orders/PO-2026-0042');
        $brief = Http::recorded()->last()[0]['messages'][0]['content'];
        $this->assertStringContainsString('looking at the page "Purchase orders" (id: orders), address /orders/PO-2026-0042', $brief);
        $this->assertSame('Which page am I on?', \App\Models\AssistantMessage::where('user_id', $buyer->id)->latest('id')->value('question'));

        $this->assertStringContainsString('never answer that you cannot know or cannot see it', $brief);
        // Earlier answers were about the page of that moment: the model is not to call them wrong on its own.
        $this->assertStringContainsString('Never comment on your own earlier answers', $brief);
        $this->assertStringNotContainsString('even if an earlier answer', $brief);
        // A chat that sends no address is placed by the page its request came from, when that is this application.
        $this->assertSame('/orders', AskService::pathOf('/orders', 'https://48source.test/rfqs', '48source.test'));
        $this->assertSame('/rfqs', AskService::pathOf('', 'https://48source.test/rfqs?page=2', '48source.test'));
        $this->assertNull(AskService::pathOf('', 'https://elsewhere.example/orders', '48source.test'));
        $this->assertNull(AskService::pathOf('', '', '48source.test'));

        // "Here" is looked up with the name of the page; without an address nothing is said about a page.
        $ask->answer($buyer, 'What can I do here?', true, '/payment-runs');
        $brief = Http::recorded()->last()[0]['messages'][0]['content'];
        $this->assertStringContainsString('the page "Payment runs"', $brief);
        $this->assertStringContainsString('Payment runs >', $brief);
        $ask->answer($buyer, 'What can I do here?');
        $this->assertStringNotContainsString('Right now the person is looking at', Http::recorded()->last()[0]['messages'][0]['content']);
    }

    public function test_the_commands_build_the_index_and_show_what_a_question_finds(): void
    {
        $this->buyer();
        $this->artisan('assistant:library')->expectsOutputToContain('The index is ready.')->assertSuccessful();
        $this->artisan('assistant:library', ['--ask' => 'How do I pay several invoices at once?', '--as' => 'buyer'])->expectsOutputToContain('New payment run')->assertSuccessful();
        // Without a model there is nothing to try.
        config(['services.assistant.key' => '']);
        $this->artisan('assistant:try')->assertFailed();
    }
}
