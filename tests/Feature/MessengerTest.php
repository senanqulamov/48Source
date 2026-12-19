<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRule;
use App\Livewire\Messages\Index as Messenger;
use App\Livewire\Messages\Panel;
use App\Livewire\Messages\Setup;
use App\Models\Attachment;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\FeatureFlag;
use App\Models\Message;
use App\Models\OutboxEmail;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\AttachmentService;
use App\Services\MessageService;
use App\Support\MessageText;
use App\Support\Setting;
use App\Support\Translator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MessengerTest extends TestCase
{
    use RefreshDatabase;

    private function refuses(callable $fn, string $needle): void
    {
        try {
            $fn();
            $this->fail("Expected a refusal containing \"{$needle}\".");
        } catch (BusinessRule $e) {
            $this->assertStringContainsString($needle, $e->getMessage());
        }
    }

    private function service(): MessageService
    {
        return app(MessageService::class);
    }

    private function named(string $name, string $role = 'buyer'): User
    {
        return User::factory()->create(['name' => $name, 'role' => $role])->fresh();
    }

    public function test_a_direct_chat_is_one_per_pair_and_read_only_by_the_two(): void
    {
        $s = $this->service();
        $anna = $this->named('Anna Aliyeva');
        $ben = $this->named('Ben Babayev');
        $admin = $this->admin();
        $sup = $this->supplierUser();

        $chat = $s->direct($anna, $ben);
        $this->assertSame($chat->id, $s->direct($ben, $anna)->id);
        $this->assertSame(1, Conversation::where('kind', 'direct')->count());
        $s->post($chat, $anna, 'Lunch at one?');
        $this->assertSame(1, $s->unread($ben));
        $this->assertSame(0, $s->unread($admin));

        // An administrator is not part of it: not in the list, not by address, not by the service.
        $this->refuses(fn () => $s->post($chat, $admin, 'Hello'), 'not part');
        Livewire::actingAs($admin)->test(Messenger::class)->assertDontSee('Lunch at one?')->set('c', $chat->id)->assertDontSee('Lunch at one?');
        Livewire::actingAs($ben)->test(Messenger::class)->assertSee('Anna Aliyeva')->call('pick', $chat->id)->assertSee('Lunch at one?')->set('body', 'Yes.')->call('send');
        $this->assertSame(0, $s->unread($ben));
        $this->assertSame(1, $s->unread($anna));

        $this->refuses(fn () => $s->direct($anna, $anna), 'somebody else');
        $this->refuses(fn () => $s->direct($anna, $sup), 'your own organisation');
        $this->refuses(fn () => $s->direct($sup, $anna), 'your own organisation');
        $this->actingAs($anna)->get(route('messages.with', $ben->id))->assertRedirect(route('messages.index', ['c' => $chat->id]));
        $this->actingAs($anna)->get(route('messages.with', $sup->id))->assertRedirect(route('messages.index'));
        $this->actingAs($sup)->get(route('messages.index'))->assertOk()->assertDontSee('Anna Aliyeva');
    }

    public function test_a_group_has_an_owner_and_keeps_a_line_for_who_came_and_went(): void
    {
        $s = $this->service();
        $anna = $this->named('Anna Aliyeva');
        $ben = $this->named('Ben Babayev');
        $cem = $this->named('Cem Dadashov');
        $dina = $this->named('Dina Eyvazova');

        $this->refuses(fn () => $s->group($anna, '', [$ben->id]), 'name');
        $this->refuses(fn () => $s->group($anna, 'Tender', []), 'at least one');
        $g = $s->group($anna, 'Tender committee', [$ben->id, $cem->id], 'Steel for 2027', 'Welcome.');
        $this->assertSame(3, $g->members()->count());
        $this->assertSame('owner', $g->members()->where('user_id', $anna->id)->value('role'));
        $this->refuses(fn () => $s->post($g, $dina, 'Hi'), 'not part');

        $this->assertSame(1, $s->add($g, $ben, [$dina->id, $cem->id]));
        $this->refuses(fn () => $s->rename($g, $ben, 'Mine', null), 'owner');
        $s->rename($g, $anna, 'Tender committee, steel', 'Steel for 2027');
        $this->refuses(fn () => $s->remove($g, $ben, $cem), 'owner');
        $s->remove($g, $anna, $cem);
        $this->refuses(fn () => $s->post($g->fresh(), $cem, 'Still here?'), 'not part');
        $s->handOver($g, $anna, $ben);
        $this->refuses(fn () => $s->handOver($g, $anna, $dina), 'owner');
        $s->leave($g, $ben);
        $this->assertSame('owner', $g->members()->oldest('id')->first()->role);
        $this->assertSame(['created', 'added', 'renamed', 'removed', 'owner', 'left'], $g->messages()->where('kind', 'system')->orderBy('id')->get()->map(fn (Message $m) => json_decode($m->body, true)['k'])->all());

        Livewire::actingAs($anna)->test(Messenger::class)->call('pick', $g->id)->assertSee('Tender committee, steel')->assertSee('renamed the group to')->assertSee('left the group')
            ->call('togglePanel')->assertSee('Dina Eyvazova')->call('openRename')->assertSet('grp.name', 'Tender committee, steel');

        // Making a group from the page, with a whole department is covered by choosing people one by one here.
        Livewire::actingAs($anna)->test(Messenger::class)->call('compose')->assertSet('new.kind', 'direct')->call('kind', 'group')->set('new.name', 'Site team')->set('who', 'Dina')->assertSee('Dina Eyvazova')
            ->call('choose', $dina->id)->call('choose', $ben->id)->call('unchoose', $ben->id)->call('start')->assertSet('modal', null);
        $site = Conversation::where('subject', 'Site team')->firstOrFail();
        $this->assertEqualsCanonicalizing([$anna->id, $dina->id], $site->members()->pluck('user_id')->all());

        Setting::set('messages.groups', 'admins');
        $this->refuses(fn () => $s->group($anna, 'Another', [$ben->id]), 'administrators');
        $this->assertSame('group', $s->group($this->admin(), 'Another', [$ben->id])->kind);
    }

    public function test_an_internal_note_never_reaches_the_supplier(): void
    {
        Storage::fake('files');
        $s = $this->service();
        $buyer = $this->named('Anna Aliyeva');
        $mate = $this->named('Ben Babayev');
        $sup = $this->supplierUser();
        Auth::setUser($buyer);
        $c = $s->start($buyer, $sup->supplier, 'Delivery window', 'Can you deliver on Friday?');
        $s->markRead($c, $sup);
        $note = $s->post($c, $buyer, '@Ben Babayev their price is too high, keep it quiet.', ['kind' => 'note', 'files' => [UploadedFile::fake()->create('margin.pdf', 20)]]);
        $this->assertSame([$mate->id], $note->mentions);
        $this->assertSame(0, $s->unread($sup));
        $this->assertSame(1, $s->unread($mate));
        $this->assertTrue($mate->notifications()->get()->contains(fn ($n) => str_contains($n->data['text'], 'mentioned you in a note')));
        $this->assertSame(0, $sup->notifications()->where('data', 'like', '%note%')->count());

        Livewire::actingAs($sup)->test(Messenger::class)->call('pick', $c->id)->assertSee('Can you deliver on Friday?')->assertDontSee('too high')->assertDontSee('margin.pdf')->assertDontSee('Internal note');
        Livewire::actingAs($mate)->test(Messenger::class)->call('pick', $c->id)->assertSee('too high')->assertSee('margin.pdf')->assertSee('The supplier reads this conversation.')
            ->set('asNote', true)->set('body', 'Agreed.')->call('send')->assertSet('asNote', true);
        $this->assertSame('note', $c->messages()->latest('id')->first()->kind);
        $this->assertTrue($s->search($sup, 'price')->isEmpty());
        $this->assertSame(1, $s->search($mate, 'price')->count());
        $file = Attachment::where('attachable_type', 'message')->firstOrFail();
        $this->assertFalse(app(AttachmentService::class)->canSee($file, $sup));
        $this->assertTrue(app(AttachmentService::class)->canSee($file, $mate));
        $this->actingAs($sup)->get(route('files.show', $file))->assertNotFound();
        $this->actingAs($mate)->get(route('files.show', $file))->assertOk();
        // A supplier cannot write a note, and nobody writes one outside a supplier conversation.
        $this->refuses(fn () => $s->post($c, $sup, 'x', ['kind' => 'note']), 'Internal notes');
        $this->refuses(fn () => $s->post($s->direct($buyer, $mate), $buyer, 'x', ['kind' => 'note']), 'Internal notes');
        // The switch for suppliers: off means only the buyer opens a conversation.
        Setting::set('messages.supplier_start', '0');
        $this->refuses(fn () => $s->start($sup, $sup->supplier, 'Question', 'Hello'), 'Only the buyer');
        $s->post($c, $sup, 'Friday works.');
    }

    public function test_the_thread_of_a_document_is_for_people_who_may_open_the_document(): void
    {
        $s = $this->service();
        $buyer = $this->named('Anna Aliyeva');
        $other = $this->named('Ben Babayev');
        $admin = $this->admin();
        $boss = User::factory()->admin()->create(['name' => 'Cem Dadashov'])->fresh();
        $sup = $this->supplierUser();
        $rfq = $this->openRfq($buyer, [$sup]);

        $t = $s->about($buyer, $rfq);
        $this->assertSame($t->id, $s->about($boss, $rfq)->id);
        $this->assertSame($rfq->number, $t->subject);
        $s->post($t, $buyer, 'Two suppliers asked for more time.');
        $this->assertSame(1, $s->unread($boss));
        // Not joined: nothing in the list and no count, also for an administrator.
        $this->assertSame(0, $s->unread($admin));
        Livewire::actingAs($admin)->test(Messenger::class)->assertDontSee('Two suppliers asked')->set('c', $t->id)->assertDontSee('Two suppliers asked');
        // Naming somebody brings them in, when they may open the document. Another buyer may not.
        $m = $s->post($t, $buyer, "@{$admin->name} and @Ben Babayev can we extend it?");
        $this->assertSame([$admin->id], $m->mentions);
        $this->assertSame(1, $s->unread($admin));
        $this->refuses(fn () => $s->about($other, $rfq), 'cannot open');
        $this->refuses(fn () => $s->about($sup, $rfq), 'buyer side');
        $this->refuses(fn () => $s->post($t, $sup, 'Hi'), 'not part');
        $this->refuses(fn () => $s->post($t, $other, 'Hi'), 'not part');
        $this->actingAs($boss)->get(route('messages.about', $rfq->number))->assertRedirect(route('messages.index', ['c' => $t->id]));
        $this->actingAs($other)->get(route('messages.about', $rfq->number))->assertNotFound();
        $this->actingAs($sup)->get(route('messages.about', $rfq->number))->assertNotFound();
        $this->actingAs($boss)->get(route('messages.about', 'RFQ-0000-NONE'))->assertNotFound();
        $s->mark($rfq, $admin, 'approved');
        Livewire::actingAs($boss)->test(Messenger::class)->call('pick', $t->id)->assertSee('Two suppliers asked for more time.')->assertSee('approved a step')->assertSee('Open the document')
            ->call('unfollow')->assertSet('c', null)->assertDontSee('Two suppliers asked');
        $this->assertFalse($t->members()->where('user_id', $boss->id)->exists());
        // The number of a document in a message becomes a link for those who may open it.
        $refs = $s->refs(["See {$rfq->number} and RFQ-0000-NONE"], $buyer);
        $this->assertSame([$rfq->number], array_keys($refs));
        $this->assertSame([], $s->refs(["See {$rfq->number}"], $other));
        $this->assertStringContainsString('class="m-ref"', MessageText::html("See {$rfq->number}.", [], $refs));
        $this->assertStringContainsString('&lt;b&gt;', MessageText::html('<b>bold</b> @Ben Babayev https://example.com/a?b=1.', ['Ben Babayev']));
        $this->assertStringContainsString('<span class="at">@Ben Babayev</span>', MessageText::html('<b>bold</b> @Ben Babayev', ['Ben', 'Ben Babayev']));
        $this->assertStringContainsString('href="https://example.com/a?b=1"', MessageText::html('look https://example.com/a?b=1.'));
    }

    public function test_the_bell_rings_once_for_a_conversation_and_always_for_a_mention(): void
    {
        $s = $this->service();
        $anna = $this->named('Anna Aliyeva');
        $ben = $this->named('Ben Babayev');
        $cem = $this->named('Cem Dadashov');
        $dina = $this->named('Dina Eyvazova');
        $g = $s->group($anna, 'Plant', [$ben->id, $cem->id, $dina->id]);
        foreach ([$ben, $cem, $dina] as $u) {
            $u->notifications()->delete();
        }
        $cem->forceFill(['message_prefs' => ['notify' => 'mentions']])->save();
        $s->mute($g, $dina, true);

        $s->post($g, $anna, 'First.');
        $s->post($g, $anna, 'Second.');
        $s->post($g, $anna, 'Third.');
        $this->assertSame(1, $ben->notifications()->count());
        $this->assertSame('New message in Plant', $ben->notifications()->first()->data['text']);
        $this->assertSame(0, $cem->notifications()->count());
        $this->assertSame(0, $dina->notifications()->count());
        $this->assertSame(0, $s->unread($dina));

        $s->post($g, $anna, '@Cem Dadashov and @Dina Eyvazova please check.');
        $this->assertSame(1, $ben->notifications()->count());
        $this->assertSame('Anna Aliyeva mentioned you in Plant', $cem->notifications()->first()->data['text']);
        $this->assertSame(1, $dina->notifications()->count());
        $this->assertSame(1, $s->unread($dina));
        $this->assertTrue($s->unreadMap($cem)[$g->id]['at']);

        // After reading, the next message rings again.
        $s->markRead($g, $ben);
        $s->post($g, $anna, 'Fourth.');
        $this->assertSame(2, $ben->notifications()->count());
        $m = $s->post($g, $anna, '@everyone meeting at ten.');
        $this->assertEqualsCanonicalizing([$ben->id, $cem->id, $dina->id], $m->mentions);

        $ben->forceFill(['message_prefs' => ['notify' => 'none']])->save();
        $s->post($s->direct($anna, $ben), $anna, 'Hello Ben.');
        $this->assertSame(2, $ben->fresh()->notifications()->where('data', 'not like', '%mentioned%')->count());
        $s->post($s->direct($anna, $cem), $cem, 'Hello Anna.');
        $this->assertSame('Cem Dadashov wrote to you', $anna->notifications()->latest()->first()->data['text']);
    }

    public function test_replies_reactions_pins_and_the_time_to_change_a_message(): void
    {
        $s = $this->service();
        $anna = $this->named('Anna Aliyeva');
        $ben = $this->named('Ben Babayev');
        $chat = $s->direct($anna, $ben);
        $first = $s->post($chat, $anna, 'Can they hold 21 days?');
        $reply = $s->post($chat, $ben, 'Yes.', ['reply_to' => $first->id]);
        $this->assertSame($first->id, $reply->reply_to_id);

        $s->react($first, $ben, '👍');
        $s->react($first, $anna, '👍');
        $s->react($first, $ben, '👍');
        $this->assertSame(1, $first->reactions()->count());
        $this->refuses(fn () => $s->react($first, $ben, '💣'), 'not on the list');
        $this->assertTrue($s->pin($first, $ben));
        $this->assertFalse($s->pin($first->fresh(), $anna));

        $this->refuses(fn () => $s->edit($first, $ben, 'Hacked'), 'no longer');
        $s->edit($first, $anna, 'Can they hold 21 days if we split?');
        $this->assertNotNull($first->fresh()->edited_at);
        Livewire::actingAs($ben)->test(Messenger::class)->call('pick', $chat->id)->assertSee('if we split?')->assertSee('edited')->call('reply', $first->id)->assertSee('Reply to')
            ->set('body', 'Good.')->call('send')->assertSet('replyTo', null)->call('react', $reply->id, '✅')->call('edit', $reply->id)->assertSet('editBody', 'Yes.')->set('editBody', 'Yes, confirmed.')->call('saveEdit')->assertSee('Yes, confirmed.')
            ->call('remove', $reply->id)->assertSee('This message was deleted.')->assertDontSee('Yes, confirmed.');
        $this->assertTrue($reply->fresh()->gone());
        $this->assertSame('', $reply->fresh()->body);

        $this->travel(20)->minutes();
        $this->refuses(fn () => $s->edit($first->fresh(), $anna, 'Too late'), 'no longer');
        $this->refuses(fn () => $s->delete($first->fresh(), $anna), 'no longer');
        Setting::set('messages.edit_minutes', '60');
        $s->delete($first->fresh(), $anna);
        $this->assertTrue($first->fresh()->gone());
    }

    public function test_files_travel_with_a_message_and_open_only_for_people_of_the_conversation(): void
    {
        Storage::fake('files');
        $s = $this->service();
        $anna = $this->named('Anna Aliyeva');
        $ben = $this->named('Ben Babayev');
        $cem = $this->named('Cem Dadashov');
        $chat = $s->direct($anna, $ben);

        Livewire::actingAs($anna)->test(Messenger::class)->call('pick', $chat->id)->set('files', [UploadedFile::fake()->create('plan.pdf', 120)])->call('send')->assertSet('files', [])->assertSee('plan.pdf');
        $file = Attachment::where('attachable_type', 'message')->firstOrFail();
        Storage::disk('files')->assertExists($file->path);
        $this->actingAs($ben)->get(route('files.show', $file))->assertOk();
        $this->actingAs($cem)->get(route('files.show', $file))->assertNotFound();
        $this->actingAs($this->admin())->get(route('files.show', $file))->assertNotFound();

        $this->refuses(fn () => $s->post($chat, $anna, 'x', ['files' => [UploadedFile::fake()->create('run.exe', 5)]]), 'kind of file');
        $this->refuses(fn () => $s->post($chat, $anna, 'x', ['files' => [UploadedFile::fake()->create('big.pdf', 11000)]]), '10 MB');
        $this->refuses(fn () => $s->post($chat, $anna, 'x', ['files' => array_fill(0, 6, UploadedFile::fake()->create('a.pdf', 5))]), 'up to 5');
        $this->assertSame(1, $s->search($ben, '', ['files' => true])->count());
        $s->delete(Message::findOrFail($file->attachable_id), $anna);
        Storage::disk('files')->assertMissing($file->path);
        Setting::set('messages.files', '0');
        $this->refuses(fn () => $s->post($chat, $anna, 'x', ['files' => [UploadedFile::fake()->create('plan.pdf', 5)]]), 'switched off');
    }

    public function test_search_tabs_and_seen_stay_inside_what_a_person_may_read(): void
    {
        $s = $this->service();
        $anna = $this->named('Anna Aliyeva');
        $ben = $this->named('Ben Babayev');
        $cem = $this->named('Cem Dadashov');
        $ab = $s->direct($anna, $ben);
        $ac = $s->direct($anna, $cem);
        $s->post($ab, $anna, 'The rebar delivery is on Monday.');
        $s->post($ac, $anna, 'Rebar is a secret between us.');
        $this->assertSame(1, $s->search($ben, 'rebar')->count());
        $this->assertSame(2, $s->search($anna, 'rebar')->count());
        $this->assertSame(1, $s->search($anna, 'rebar', ['in' => $ab->id])->count());
        $this->assertTrue($s->search($anna, 'r')->isEmpty());
        $this->assertStringContainsString('<mark>rebar</mark>', MessageText::marked('The rebar <b>', 'rebar'));

        Livewire::actingAs($ben)->test(Messenger::class)->assertSee('Anna Aliyeva')->call('setTab', 'unread')->assertSee('The rebar delivery')->call('setTab', 'mentions')->assertDontSee('The rebar delivery')
            ->call('openSearch')->set('s', 'rebar')->assertSee('found')->assertDontSee('secret')->call('closeSearch')->call('setTab', 'all')->call('pick', $ab->id)->assertSet('newFrom', 0);
        // Anna sees "Seen" once Ben has opened the chat; not when Ben switched receipts off.
        Livewire::actingAs($anna)->test(Messenger::class)->call('pick', $ab->id)->assertSee('Seen');
        $ben->forceFill(['message_prefs' => ['receipts' => false]])->save();
        Livewire::actingAs($anna)->test(Messenger::class)->call('pick', $ab->id)->assertDontSee('Seen');
        // The page asks for news by itself; nothing is drawn again while nothing changed.
        $page = Livewire::actingAs($anna)->test(Messenger::class)->call('pick', $ab->id);
        $page->call('pulse')->assertNotDispatched('m-sync');
        $s->post($ab, $ben, 'Thanks.');
        $page->call('pulse')->assertDispatched('m-sync')->assertSee('Thanks.');
    }

    public function test_settings_the_digest_email_and_how_long_chats_are_kept(): void
    {
        $s = $this->service();
        $admin = $this->admin();
        $anna = $this->named('Anna Aliyeva');
        $ben = $this->named('Ben Babayev');
        $sup = $this->supplierUser();

        Livewire::actingAs($admin)->test(Setup::class)->assertSee('For the organisation')->set('r.edit_minutes', '60')->call('flipRule', 'files')->set('p.notify', 'mentions')->call('flip', 'enter_sends');
        $this->assertSame('60', MessageService::rule('edit_minutes'));
        $this->assertSame('0', MessageService::rule('files'));
        $this->assertSame(['notify' => 'mentions', 'digest_minutes' => 60, 'receipts' => true, 'enter_sends' => false], MessageService::prefs($admin->fresh()));
        Livewire::actingAs($anna)->test(Setup::class)->assertSee('Set by administrators')->set('r.groups', 'admins')->assertForbidden();
        $this->assertSame('everybody', MessageService::rule('groups'));
        Livewire::actingAs($anna)->test(Setup::class)->set('r.groups', 'nonsense')->assertForbidden();
        Livewire::actingAs($sup)->test(Setup::class)->assertDontSee('For the organisation')->assertSee('For you')->call('flip', 'receipts');
        $this->assertFalse(MessageService::prefs($sup->fresh())['receipts']);

        // One email for everything unread, after the wait the person chose, and not twice for the same messages.
        FeatureFlag::updateOrCreate(['key' => 'email_notifications'], ['label' => 'Email', 'enabled' => true]);
        $chat = $s->direct($anna, $ben);
        $s->post($chat, $anna, 'One.');
        $s->post($chat, $anna, 'Two.');
        $before = OutboxEmail::count();
        $this->assertSame(0, $s->digest());
        $this->travel(61)->minutes();
        $this->assertSame(1, $s->digest());
        $this->assertSame($before + 1, OutboxEmail::count());
        $this->assertSame($ben->email, OutboxEmail::latest('id')->first()->to);
        $this->assertSame(0, $s->digest());
        $s->post($chat, $anna, 'Three.');
        $this->travel(61)->minutes();
        $this->assertSame(1, $s->digest());

        // Direct chats and groups can have a lifetime; conversations with suppliers are kept.
        Auth::setUser($anna);
        $kept = $s->start($anna, $sup->supplier, 'Old talk', 'Kept for the record.');
        $this->travel(200)->days();
        $s->post($chat, $anna, 'Recent.');
        $this->assertSame(0, $s->prune());
        Setting::set('messages.keep_days', '90');
        $this->assertSame(3, $s->prune());
        $this->assertSame(['Recent.'], $chat->messages()->pluck('body')->all());
        $this->assertSame(1, $kept->messages()->count());
        $this->assertSame(1, $s->figures()['direct']);
    }

    public function test_the_island_counts_on_every_page_and_its_panel_opens_reads_and_tells(): void
    {
        $s = $this->service();
        $anna = $this->named('Anna Aliyeva');
        $ben = $this->named('Ben Babayev');
        $sup = $this->supplierUser();
        $chat = $s->direct($anna, $ben);
        $s->post($chat, $anna, 'Lunch at one?');

        // The island is on every page of people who have Messages, with the count. The address of the page opens a conversation.
        $this->actingAs($ben)->get(route('orders.index'))->assertOk()->assertSee('mi-fab', false)->assertSee('Ctrl M')->assertDontSee('Lunch at one?');
        // The assistant panel carries the same two tabs, with the count on Messages.
        Livewire::actingAs($ben)->test(\App\Livewire\Ask::class, ['panel' => true])->assertSee('pt-tabs', false)->assertSee('mi-open', false);
        $this->actingAs($sup)->get(route('orders.index'))->assertOk()->assertSee('mi-fab', false);
        $this->actingAs(User::factory()->create(['role' => 'supplier_worker', 'supplier_id' => $sup->supplier_id])->fresh())->get(route('dashboard'))->assertOk()->assertDontSee('mi-fab', false);
        $this->actingAs($ben)->get(route('messages.index', ['c' => $chat->id]))->assertOk()->assertSee('Lunch at one?');
        $s->post($chat, $anna, 'Bring the drawings.');

        // Closed: only the count, nothing is read. Open: the list. A conversation: it is read.
        $panel = Livewire::actingAs($ben)->test(Panel::class)->assertDispatched('mi-count', n: 1)->assertSet('shown', false)->assertSee('mi-n', false)->assertDontSee('Bring the drawings.');
        $this->assertSame(1, $s->unread($ben));
        $panel->call('show', true)->assertSee('Anna Aliyeva')->assertSee('Bring the drawings.')->assertSee('pt-tabs', false)->assertSee('ask-toggle', false);
        $this->assertSame(1, $s->unread($ben));
        $panel->call('pick', $chat->id)->assertSee('id="p-msg-b"', false)->set('body', 'Yes.')->call('send')->assertSee('Yes.')->assertDontSee('mi-n', false);
        $this->assertSame(0, $s->unread($ben));
        $this->assertSame(1, $s->unread($anna));
        $panel->call('back')->assertSet('c', null)->call('compose')->assertSet('modal', 'new')->assertSee('Kind of conversation');

        // Minimized: a new message is told once, with who wrote and what; a muted conversation stays quiet.
        $panel->call('show', false)->assertSet('modal', null)->call('pulse')->assertNotDispatched('mi-peek');
        $s->post($chat, $anna, 'Table is booked.');
        $panel->call('pulse')->assertDispatched('mi-peek', c: $chat->id, name: 'Anna Aliyeva', text: 'Table is booked.')->assertSee('mi-n', false);
        $panel->call('pulse')->assertNotDispatched('mi-peek');
        $s->mute($chat, $ben, true);
        $s->post($chat, $anna, 'Are you coming?');
        $panel->call('pulse')->assertNotDispatched('mi-peek');
        $panel->call('openChat', $chat->id)->assertSet('shown', true)->assertSet('c', $chat->id)->assertSee('Are you coming?');
        // The notice opens only what the person may read.
        $other = $s->direct($anna, $this->named('Cem Dadashov'));
        $s->post($other, $anna, 'Between us.');
        Livewire::actingAs($ben)->test(Panel::class)->call('openChat', $other->id)->assertSet('c', null)->assertDontSee('Between us.');
    }

    public function test_every_page_opens_in_three_languages_and_asking_for_news_is_not_activity(): void
    {
        Storage::fake('files');
        $s = $this->service();
        $admin = $this->admin();
        $anna = $this->named('Anna Aliyeva');
        $ben = $this->named('Ben Babayev');
        $sup = $this->supplierUser();
        $rfq = $this->openRfq($anna, [$sup]);
        Auth::setUser($admin);
        $chat = $s->direct($admin, $anna);
        $first = $s->post($chat, $anna, "See {$rfq->number} please.", ['files' => [UploadedFile::fake()->create('plan.pdf', 12)]]);
        $s->post($chat, $admin, 'Looking.', ['reply_to' => $first->id]);
        $s->react($first, $admin, '👍');
        $s->pin($first, $admin);
        $group = $s->group($admin, 'Plant', [$anna->id, $ben->id], 'For the plant.');
        $s->add($group, $admin, [$this->named('Cem Dadashov')->id]);
        $s->post($group, $anna, '@everyone hello.');
        $withSupplier = $s->start($admin, $sup->supplier, 'Delivery window', 'Friday?', $rfq);
        $s->post($withSupplier, $admin, 'Keep this inside.', ['kind' => 'note']);
        $thread = $s->about($admin, $rfq);
        $s->mark($rfq, $anna, 'approval_sent');
        $gone = $s->post($thread, $admin, 'Wrong thread.');
        $s->delete($gone, $admin);

        $this->actingAs($admin);
        $html = ['list' => $this->get(route('messages.index'))->assertOk()->getContent(), 'setup' => $this->get(route('messages.setup'))->assertOk()->getContent()];
        foreach (['direct' => $chat, 'group' => $group, 'supplier' => $withSupplier, 'thread' => $thread] as $key => $conv) {
            $html[$key] = $this->get(route('messages.index', ['c' => $conv->id]))->assertOk()->getContent();
            $html["{$key} panel"] = Livewire::test(Messenger::class, ['c' => $conv->id])->set('c', $conv->id)->call('togglePanel')->html();
        }
        $html['search'] = Livewire::test(Messenger::class)->call('openSearch')->set('s', 'hello')->html().Livewire::test(Messenger::class)->call('openSearch')->html().Livewire::test(Messenger::class)->call('openSearch')->set('s', 'zzzz')->html();
        $html['new'] = Livewire::test(Messenger::class)->call('compose')->html().Livewire::test(Messenger::class)->call('compose')->call('kind', 'group')->set('who', 'Ben')->html().Livewire::test(Messenger::class)->call('compose')->call('kind', 'supplier')->html();
        $html['group tools'] = Livewire::test(Messenger::class)->call('pick', $group->id)->call('openAdd')->set('who', 'zz')->html().Livewire::test(Messenger::class)->call('pick', $group->id)->call('openRename')->html().Livewire::test(Messenger::class)->call('setTab', 'mentions')->set('find', 'zzzz')->html();
        $html['island'] = Livewire::test(Panel::class)->html().Livewire::test(Panel::class)->call('show', true)->html().Livewire::test(Panel::class)->call('openChat', $group->id)->html().Livewire::test(Panel::class)->call('openChat', $withSupplier->id)->call('compose')->html();
        $this->actingAs($sup);
        $html['supplier side'] = $this->get(route('messages.index', ['c' => $withSupplier->id]))->assertOk()->assertDontSee('Keep this inside.')->getContent().$this->get(route('messages.setup'))->assertOk()->getContent().Livewire::test(Messenger::class)->call('compose')->html();
        $this->actingAs(User::factory()->create(['role' => 'supplier_worker', 'supplier_id' => $sup->supplier_id])->fresh())->get(route('messages.setup'))->assertForbidden();

        $names = array_merge(User::pluck('name')->all(), \App\Models\Supplier::pluck('name')->all(), ['Plant', 'For the plant.', 'Delivery window', 'plan.pdf', 'Friday?', 'Looking.', 'Keep this inside.', 'hello.', 'please.', 'See', 'Buyer', 'Administrator', 'Ctrl M']);
        foreach ($html as $where => $page) {
            $main = str_contains($page, '<main') ? substr($page, (int) strpos($page, '<main')) : $page;
            $main = str_contains($main, '</main>') ? substr($main, 0, (int) strpos($main, '</main>')) : $main;
            foreach (['az', 'ru'] as $locale) {
                $left = array_values(array_filter(Translator::untranslated($main, $locale), fn ($t) => ! in_array(trim($t, ' ",.:'), $names, true) && ! in_array(trim($t), $names, true) && ! str_contains($t, '@') && ! preg_match('~ago$|^\+?\d|from now$~', $t)));
                $this->assertSame([], $left, $locale.' '.$where);
            }
        }
        foreach (['New message in Plant', 'Anna Aliyeva mentioned you in Plant', 'Anna Aliyeva wrote to you', 'Anna Aliyeva added you to the group Plant', 'Anna Aliyeva mentioned you in a note: Delivery window', 'Anna Aliyeva mentioned you: Delivery window',
            'A message carries up to 5 files.', 'A conversation holds up to 10 pinned messages. Unpin one first.', 'You are not part of this group.', 'Only the buyer opens a conversation. You can answer in the ones you have.', 'Message rules changed: files', 'You have unread messages'] as $text) {
            foreach (['az', 'ru'] as $locale) {
                $this->assertNotSame($text, Translator::text($text, $locale), $locale.': '.$text);
            }
        }

        // The messenger asks for news every few seconds. That alone must not keep a session alive.
        $seen = app(\App\Http\Middleware\KeepSessionSeen::class);
        $ask = function (string $method) use ($seen, $admin) {
            $request = \Illuminate\Http\Request::create('/livewire/update', 'POST', ['components' => [['calls' => [['method' => $method]]]]]);
            $request->headers->set('X-Livewire', 'true');
            $request->setUserResolver(fn () => $admin->fresh());
            $session = app('session')->driver('array');
            $session->put('seen_at', 100);
            $request->setLaravelSession($session);
            $seen->handle($request, fn () => response('ok'));

            return (int) $session->get('seen_at');
        };
        \Illuminate\Support\Facades\DB::table('users')->where('id', $admin->id)->update(['last_seen_at' => null]);
        $this->assertSame(100, $ask('pulse'));
        $this->assertNull($admin->fresh()->last_seen_at);
        $this->assertGreaterThan(100, $ask('send'));
        $this->assertTrue(MessageService::isActive($admin->fresh()));
    }
}
