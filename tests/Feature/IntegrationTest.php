<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRule;
use App\Livewire\Integrations;
use App\Models\ApiKey;
use App\Models\IntegrationLog;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\Webhook;
use App\Services\AwardService;
use App\Services\IntegrationService;
use App\Services\InvoiceService;
use App\Services\PurchaseOrderService;
use App\Services\ReceiptService;
use Illuminate\Http\Client\Request as SentRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class IntegrationTest extends TestCase
{
    private function refuses(callable $fn, string $needle): void
    {
        try {
            $fn();
            $this->fail("Expected a refusal containing: {$needle}");
        } catch (BusinessRule $e) {
            $this->assertStringContainsString($needle, $e->getMessage());
        }
    }

    private function service(): IntegrationService
    {
        return app(IntegrationService::class);
    }

    private function key(bool $write = false): string
    {
        return $this->service()->createKey($this->admin(), ['name' => 'Accounting system', 'can_write' => $write])[1];
    }

    /** An issued order worth 1,500.00 with a matched, approved invoice of 500.00. @return array{0:User,1:User,2:PurchaseOrder,3:\App\Models\Invoice} */
    private function approvedInvoice(): array
    {
        $buyer = $this->buyer();
        $su = $this->supplierUser();
        $rfq = $this->openRfq($buyer, [$su]);
        $q = $this->quote($rfq, $su, ['100', '200']);
        Auth::setUser($buyer);
        $po = app(AwardService::class)->award($this->closeRfq($rfq), $q, $buyer);
        $orders = app(PurchaseOrderService::class);
        $orders->advance($po, $buyer);
        Auth::setUser($su);
        $orders->advance($po->fresh(), $su);
        [$a, $b] = $po->items->all();
        Auth::setUser($buyer);
        app(ReceiptService::class)->record($po->fresh(), $buyer, [$a->id => '10', $b->id => '2.5']);
        Auth::setUser($su);
        $inv = app(InvoiceService::class)->submit($po->fresh()->load('items'), $su, ['supplier_ref' => 'S-1', 'issued_on' => now()->toDateString()], [$a->id => ['quantity' => '5', 'price' => '100']]);
        app(InvoiceService::class)->approve($inv, $buyer);

        return [$buyer, $su, $po->fresh(), $inv->fresh()];
    }

    public function test_a_key_is_shown_once_stored_as_a_hash_and_can_be_revoked(): void
    {
        [$key, $plain] = $this->service()->createKey($this->admin(), ['name' => 'Accounting system']);
        $this->assertStringStartsWith('48s_', $plain);
        $this->assertSame(hash('sha256', $plain), $key->token_hash);
        $this->assertStringNotContainsString($plain, json_encode(ApiKey::all()->toArray()));
        $this->assertDatabaseMissing('api_keys', ['token_hash' => $plain]);

        $this->getJson('/api/v1/ping')->assertStatus(401);
        $this->getJson('/api/v1/ping', ['Authorization' => 'Bearer 48s_wrong'])->assertStatus(401);
        $this->getJson('/api/v1/ping', ['Authorization' => "Bearer {$plain}"])->assertOk()->assertJson(['ok' => true, 'key' => 'Accounting system']);
        $this->assertSame(1, $key->fresh()->calls);

        $this->service()->revokeKey($this->admin(), $key);
        $this->getJson('/api/v1/ping', ['Authorization' => "Bearer {$plain}"])->assertStatus(401);
        $this->refuses(fn () => $this->service()->createKey($this->buyer(), ['name' => 'Not allowed']), 'Only an administrator');
        $this->refuses(fn () => $this->service()->createKey($this->admin(), ['name' => 'Old', 'expires_on' => now()->subDay()->toDateString()]), 'in the past');
        $expired = ApiKey::create(['name' => 'Expired', 'prefix' => '48s_expire', 'token_hash' => hash('sha256', '48s_expired-key'), 'expires_at' => now()->subMinute()]);
        $this->assertSame('expired', $expired->state());
        $this->getJson('/api/v1/ping', ['Authorization' => 'Bearer 48s_expired-key'])->assertStatus(401);
    }

    public function test_the_api_lists_issued_orders_and_invoices_with_decimal_amounts(): void
    {
        [, , $po, $inv] = $this->approvedInvoice();
        $buyer2 = $this->buyer();
        $su2 = $this->supplierUser();
        $rfq2 = $this->openRfq($buyer2, [$su2]);
        $q2 = $this->quote($rfq2, $su2, ['1', '2']);
        Auth::setUser($buyer2);
        $draft = app(AwardService::class)->award($this->closeRfq($rfq2), $q2, $buyer2);
        $auth = ['Authorization' => 'Bearer '.$this->key()];

        $orders = $this->getJson('/api/v1/purchase-orders', $auth)->assertOk()->json();
        $this->assertSame(1, $orders['meta']['total']);
        $this->assertSame([$po->number, '1500.00', 'USD'], [$orders['data'][0]['number'], $orders['data'][0]['net'], $orders['data'][0]['currency']]);
        $this->assertSame(['10', '100.00', '1000.00'], [$orders['data'][0]['lines'][0]['quantity'], $orders['data'][0]['lines'][0]['unit_price'], $orders['data'][0]['lines'][0]['net']]);
        $this->getJson("/api/v1/purchase-orders/{$draft->number}", $auth)->assertStatus(404);
        $this->getJson("/api/v1/purchase-orders/{$po->number}", $auth)->assertOk()->assertJsonPath('data.supplier.name', $po->supplier->name);

        $this->getJson('/api/v1/invoices?status=approved&not_synced=1', $auth)->assertOk()->assertJsonPath('data.0.number', $inv->number)->assertJsonPath('data.0.payable', '500.00')->assertJsonPath('data.0.purchase_order', $po->number);
        $this->getJson('/api/v1/invoices?status=paid', $auth)->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/receipts', $auth)->assertOk()->assertJsonPath('data.0.lines.0.accepted', '10');
        $this->getJson('/api/v1/suppliers?per_page=1', $auth)->assertOk()->assertJsonPath('meta.per_page', 1);
        $this->getJson('/api/v1/master-data', $auth)->assertOk()->assertJsonStructure(['data' => ['tax_codes', 'cost_centres', 'ledger_accounts']]);
        $this->getJson('/api/v1/invoices?updated_since=nonsense', $auth)->assertStatus(422);
        $this->getJson('/api/v1/invoices?updated_since='.now()->addDay()->toIso8601String(), $auth)->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_writing_back_needs_a_write_key_and_marks_references_and_payments(): void
    {
        [$buyer, $su, $po, $inv] = $this->approvedInvoice();
        $read = ['Authorization' => 'Bearer '.$this->key()];
        $write = ['Authorization' => 'Bearer '.$this->key(true)];

        $this->postJson("/api/v1/invoices/{$inv->number}/paid", [], $read)->assertStatus(403);
        $this->assertSame('approved', $inv->fresh()->status);
        $this->postJson("/api/v1/purchase-orders/{$po->number}/synced", [], $write)->assertStatus(422);
        $this->postJson("/api/v1/purchase-orders/{$po->number}/synced", ['external_ref' => '1C-000451'], $write)->assertOk()->assertJsonPath('data.external_ref', '1C-000451');
        $this->assertSame('1C-000451', $po->fresh()->external_ref);
        $this->getJson('/api/v1/purchase-orders?not_synced=1', $read)->assertJsonPath('meta.total', 0);
        $this->postJson("/api/v1/suppliers/{$po->supplier_id}/synced", ['external_ref' => 'V-77'], $write)->assertOk();
        $this->postJson('/api/v1/users/1/synced', ['external_ref' => 'x'], $write)->assertStatus(404);

        $this->postJson("/api/v1/invoices/{$inv->number}/paid", ['paid_at' => now()->addDays(5)->toIso8601String()], $write)->assertStatus(422);
        $this->postJson("/api/v1/invoices/{$inv->number}/paid", ['paid_at' => now()->subHour()->toIso8601String(), 'external_ref' => 'PAY-9'], $write)->assertOk()->assertJsonPath('data.status', 'paid');
        $this->assertSame(['paid', 'PAY-9'], [$inv->fresh()->status, $inv->fresh()->external_ref]);
        // Asking again changes nothing and is not an error.
        $this->postJson("/api/v1/invoices/{$inv->number}/paid", [], $write)->assertOk()->assertJsonPath('data.status', 'paid');
        $this->assertTrue($su->notifications()->get()->contains(fn ($n) => str_contains(json_encode($n->data), 'was paid')));
        $this->assertSame(1, IntegrationLog::where('event', 'invoice paid')->where('status', 'ok')->count());
        $this->assertSame(1, IntegrationLog::where('status', 'failed')->where('http_status', 403)->count());
    }

    public function test_events_are_sent_signed_and_retried_with_a_growing_wait(): void
    {
        $admin = $this->admin();
        $this->refuses(fn () => $this->service()->saveWebhook($admin, ['name' => 'Accounting', 'url' => 'not a url', 'events' => ['order.issued']]), 'https://');
        $this->refuses(fn () => $this->service()->saveWebhook($admin, ['name' => 'Accounting', 'url' => 'https://erp.example.test/hook', 'events' => ['nothing']]), 'at least one event');
        $hook = $this->service()->saveWebhook($admin, ['name' => 'Accounting', 'url' => 'https://erp.example.test/hook', 'events' => ['order.issued', 'invoice.approved']]);
        $this->assertStringStartsWith('whsec_', $hook->secret);
        $this->assertStringNotContainsString($hook->secret, (string) \Illuminate\Support\Facades\DB::table('webhooks')->value('secret'));

        Http::fake(['erp.example.test/*' => Http::sequence()->push('', 500)->push('ok', 200)->push('ok', 200)]);
        [, , $po, $inv] = $this->approvedInvoice();
        // order.issued and invoice.approved were queued; receipt.posted is not subscribed.
        $this->assertSame(['order.issued', 'invoice.approved'], IntegrationLog::where('channel', 'webhook')->orderBy('id')->pluck('event')->all());

        $this->assertSame(['sent' => 1, 'failed' => 1], $this->service()->flush());
        $first = IntegrationLog::where('event', 'order.issued')->sole();
        $this->assertSame(['pending', 500, 1], [$first->status, $first->http_status, $first->attempts]);
        $this->assertTrue($first->next_try_at->isFuture());
        $this->assertSame(['sent' => 0, 'failed' => 0], $this->service()->flush());
        $this->travel(2)->minutes();
        $this->assertSame(['sent' => 1, 'failed' => 0], $this->service()->flush());
        $this->assertSame(['ok', 2], [$first->fresh()->status, $first->fresh()->attempts]);

        Http::assertSent(function (SentRequest $r) use ($hook) {
            $body = $r->body();

            return $r->url() === 'https://erp.example.test/hook' && $r->hasHeader('X-48Source-Signature', IntegrationService::sign($body, $hook->secret))
                && in_array($r->header('X-48Source-Event')[0], ['order.issued', 'invoice.approved'], true) && json_decode($body, true)['reference'] !== null;
        });
        $sent = json_decode(IntegrationLog::where('event', 'order.issued')->value('payload'), true);
        $this->assertSame([$po->number, '1500.00'], [$sent['data']['number'], $sent['data']['net']]);

        // After the last attempt the message is failed for good; a switched-off receiver gets nothing.
        Http::fake(['erp.example.test/*' => Http::response('', 503)]);
        $this->service()->emit('order.issued', ['number' => 'X'], 'X');
        foreach ([0, 2, 6, 31, 121] as $minutes) {
            $this->travel($minutes)->minutes();
            $this->service()->flush();
        }
        $last = IntegrationLog::where('reference', 'X')->sole();
        $this->assertSame(['failed', 5], [$last->status, $last->attempts]);
        $this->service()->toggleWebhook($admin, $hook->fresh());
        $this->assertSame(0, $this->service()->emit('order.issued', ['number' => 'Y'], 'Y'));
    }

    public function test_the_page_is_for_administrators_and_never_shows_a_stored_key(): void
    {
        $admin = $this->admin();
        $page = Livewire::actingAs($admin)->test(Integrations::class)->assertSee('Accounting connector')->assertSee('/api/v1');
        $page->set('tab', 'keys')->assertSee('No API keys yet')->call('key')->set('form.name', 'Accounting system')->set('form.can_write', true)->call('saveKey')->assertSet('modal', 'shown');
        $plain = $page->get('newKey');
        $this->assertStringStartsWith('48s_', $plain);
        $page->assertSee($plain)->call('close')->assertSet('newKey', null)->assertDontSee($plain)->assertSee(substr($plain, 0, 10))->assertSee('Read and write back');
        $page->call('revokeKey', ApiKey::sole()->id)->assertSee('Revoked');

        Http::fake(['*' => Http::response('ok', 200)]);
        $page->set('tab', 'hooks')->call('hook')->set('form.name', 'ERP')->set('form.url', 'https://erp.example.test/in')->call('saveHook')->assertSet('modal', null)->assertSee('ERP');
        $page->call('testHook', Webhook::sole()->id);
        $this->assertSame('ok', IntegrationLog::where('event', 'test.ping')->sole()->status);
        $page->set('tab', 'log')->assertSee('test.ping')->call('show', IntegrationLog::sole()->id)->assertSet('modal', 'log')->assertSee('This is a test message');
        $page->call('export')->assertFileDownloaded();

        foreach (['overview', 'keys', 'hooks', 'log'] as $tab) {
            $this->actingAs($admin)->get(route('integrations.index', ['tab' => $tab]))->assertOk();
        }
        $this->actingAs($this->buyer())->get(route('integrations.index'))->assertForbidden();
    }
}
