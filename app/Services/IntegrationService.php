<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\ApiKey;
use App\Models\GoodsReceipt;
use App\Models\IntegrationLog;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Webhook;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Other systems: API keys, outgoing notifications and the log. Amounts leave as decimal strings ("1250.00"),
 * quantities as decimal strings with up to three places, so the receiver never has to guess a scale.
 */
class IntegrationService
{
    /** Minutes to wait before the 2nd, 3rd, 4th and 5th attempt. */
    private const BACKOFF = [1, 5, 30, 120];

    private function admin(User $user): void
    {
        if (! $user->isAdmin() || ! $user->allowed('system', 'E')) {
            throw new BusinessRule('Only an administrator can change integrations.');
        }
    }

    /* ---------- API keys ---------- */

    /** Create a key. The plain key is returned once and never stored. @return array{0:ApiKey,1:string} */
    public function createKey(User $user, array $data): array
    {
        $this->admin($user);
        $name = trim((string) ($data['name'] ?? ''));
        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
            throw new BusinessRule('Say what the key is for, in 3 to 120 characters, for example "Accounting system".');
        }
        $expires = trim((string) ($data['expires_on'] ?? ''));
        if ($expires !== '' && (! strtotime($expires) || strtotime($expires) < strtotime('today'))) {
            throw new BusinessRule('The expiry date cannot be in the past.');
        }
        $plain = '48s_'.Str::random(40);
        $key = ApiKey::create(['name' => $name, 'prefix' => substr($plain, 0, 10), 'token_hash' => hash('sha256', $plain), 'can_write' => ! empty($data['can_write']),
            'expires_at' => $expires !== '' ? date('Y-m-d 23:59:59', strtotime($expires)) : null, 'created_by' => $user->id]);
        Audit::log('Integration', "Created API key \"{$name}\"", null, $name);

        return [$key->fresh(), $plain];
    }

    public function revokeKey(User $user, ApiKey $key): ApiKey
    {
        $this->admin($user);
        if (! $key->revoked_at) {
            $key->update(['revoked_at' => now()]);
            Audit::log('Integration', "Revoked API key \"{$key->name}\"", null, $key->name);
        }

        return $key;
    }

    /** The key a request signed in with, or null. Counts the call. */
    public function authenticate(?string $plain, ?string $ip): ?ApiKey
    {
        if (! $plain || ! str_starts_with($plain, '48s_')) {
            return null;
        }
        $key = ApiKey::where('token_hash', hash('sha256', $plain))->first();
        if (! $key || $key->state() !== 'active') {
            return null;
        }
        ApiKey::whereKey($key->id)->update(['calls' => $key->calls + 1, 'last_used_at' => now(), 'last_ip' => $ip]);

        return $key;
    }

    /* ---------- webhooks ---------- */

    private function checkUrl(string $url): string
    {
        $url = trim($url);
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (! filter_var($url, FILTER_VALIDATE_URL) || ! in_array($parts['scheme'] ?? '', ['https', 'http'], true) || $host === '' || mb_strlen($url) > 500) {
            throw new BusinessRule('Give a full address that starts with https://');
        }
        if (app()->environment('production')) {
            $private = filter_var($host, FILTER_VALIDATE_IP) && ! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
            if (($parts['scheme'] ?? '') !== 'https' || $private || in_array($host, ['localhost'], true) || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
                throw new BusinessRule('The address must be a public https:// address.');
            }
        }

        return $url;
    }

    public function saveWebhook(User $user, array $data, ?Webhook $hook = null): Webhook
    {
        $this->admin($user);
        $name = trim((string) ($data['name'] ?? ''));
        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
            throw new BusinessRule('Name the receiver in 3 to 120 characters.');
        }
        $events = array_values(array_intersect(array_keys(Webhook::EVENTS), (array) ($data['events'] ?? [])));
        if (! $events) {
            throw new BusinessRule('Choose at least one event to be told about.');
        }
        $fields = ['name' => $name, 'url' => $this->checkUrl((string) ($data['url'] ?? '')), 'events' => $events];
        $hook ? $hook->update($fields) : $hook = Webhook::create($fields + ['secret' => 'whsec_'.Str::random(40)]);
        Audit::log('Integration', "Saved webhook \"{$name}\"", null, $name);

        return $hook->fresh();
    }

    public function toggleWebhook(User $user, Webhook $hook): Webhook
    {
        $this->admin($user);
        $hook->update(['is_active' => ! $hook->is_active, 'failures' => 0]);

        return $hook;
    }

    public function deleteWebhook(User $user, Webhook $hook): void
    {
        $this->admin($user);
        Audit::log('Integration', "Deleted webhook \"{$hook->name}\"", null, $hook->name);
        $hook->delete();
    }

    /** The signature header value for a message body. */
    public static function sign(string $body, string $secret): string
    {
        return 'sha256='.hash_hmac('sha256', $body, $secret);
    }

    /** Something happened: queue one message for every receiver that listens for it. Never throws. */
    public function emit(string $event, array $data, ?string $reference = null): int
    {
        try {
            $hooks = Webhook::where('is_active', true)->get()->filter(fn (Webhook $h) => in_array($event, $h->events ?? [], true));
            foreach ($hooks as $hook) {
                IntegrationLog::create(['direction' => 'out', 'channel' => 'webhook', 'event' => $event, 'reference' => $reference, 'webhook_id' => $hook->id, 'next_try_at' => now(),
                    'payload' => json_encode(['event' => $event, 'sent_at' => now()->toIso8601String(), 'reference' => $reference, 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
            }

            return $hooks->count();
        } catch (Throwable $e) {
            report($e);

            return 0;
        }
    }

    /** Send what is due. Run every minute by the scheduler, and by "Send now". @return array{sent:int,failed:int} */
    public function flush(int $limit = 50): array
    {
        $sent = $failed = 0;
        $due = IntegrationLog::where('channel', 'webhook')->where('status', 'pending')->where(fn ($q) => $q->whereNull('next_try_at')->orWhere('next_try_at', '<=', now()))->orderBy('id')->limit($limit)->with('webhook')->get();
        foreach ($due as $log) {
            $this->deliver($log) ? $sent++ : $failed++;
        }

        return ['sent' => $sent, 'failed' => $failed];
    }

    public function deliver(IntegrationLog $log): bool
    {
        $hook = $log->webhook;
        if (! $hook || ! $hook->is_active) {
            $log->update(['status' => 'failed', 'message' => 'The receiver was removed or switched off.', 'next_try_at' => null]);

            return false;
        }
        $body = (string) $log->payload;
        $attempt = $log->attempts + 1;
        try {
            $res = Http::timeout(8)->connectTimeout(4)->withHeaders(['Content-Type' => 'application/json', 'User-Agent' => '48Source-Webhook/1', 'X-48Source-Event' => $log->event, 'X-48Source-Delivery' => (string) $log->id, 'X-48Source-Signature' => self::sign($body, $hook->secret)])
                ->withBody($body, 'application/json')->post($hook->url);
            $ok = $res->successful();
            $status = $res->status();
            $message = $ok ? 'Delivered.' : 'The receiver answered '.$status.'.';
        } catch (Throwable $e) {
            $ok = false;
            $status = null;
            $message = mb_substr('Could not reach the receiver: '.$e->getMessage(), 0, 500);
        }
        if ($ok) {
            $log->update(['status' => 'ok', 'http_status' => $status, 'message' => $message, 'attempts' => $attempt, 'next_try_at' => null]);
            $hook->update(['failures' => 0, 'last_ok_at' => now()]);

            return true;
        }
        $wait = self::BACKOFF[$attempt - 1] ?? null;
        $log->update(['status' => $wait === null ? 'failed' : 'pending', 'http_status' => $status, 'message' => $message, 'attempts' => $attempt, 'next_try_at' => $wait === null ? null : now()->addMinutes($wait)]);
        $hook->increment('failures');

        return false;
    }

    public function retry(User $user, IntegrationLog $log): IntegrationLog
    {
        $this->admin($user);
        if ($log->channel !== 'webhook' || $log->status === 'ok') {
            throw new BusinessRule('Only a message that was not delivered can be sent again.');
        }
        $log->update(['status' => 'pending', 'attempts' => 0, 'next_try_at' => now()]);
        $this->deliver($log->fresh()->load('webhook'));

        return $log->fresh();
    }

    /** A line in the log for a call that changed something, or failed. */
    public function logCall(?ApiKey $key, string $event, string $status, ?int $http, ?string $message = null, ?string $reference = null): void
    {
        IntegrationLog::create(['direction' => 'in', 'channel' => 'api', 'event' => mb_substr($event, 0, 80), 'reference' => $reference, 'status' => $status, 'http_status' => $http, 'message' => $message ? mb_substr($message, 0, 500) : null, 'api_key_id' => $key?->id, 'attempts' => 1]);
    }

    /* ---------- what a document looks like to another system ---------- */

    public static function amount(?int $cents): ?string
    {
        return $cents === null ? null : Money::input($cents);
    }

    public static function supplier(Supplier $s): array
    {
        return ['id' => $s->id, 'name' => $s->name, 'legal_name' => $s->legal_name, 'status' => $s->status, 'city' => $s->city, 'country' => $s->country, 'contact_name' => $s->contact_name, 'email' => $s->email, 'phone' => $s->phone,
            'external_ref' => $s->external_ref, 'updated_at' => $s->updated_at?->toIso8601String()];
    }

    public static function order(PurchaseOrder $po): array
    {
        $po->loadMissing('items.taxCode', 'items.costCenter', 'items.project', 'items.ledgerAccount', 'supplier', 'buyer:id,name,email', 'company', 'site');

        return ['number' => $po->number, 'status' => $po->status, 'currency' => $po->currency, 'net' => self::amount($po->total_cents), 'tax' => self::amount($po->tax_cents), 'reverse_charge_tax' => self::amount($po->reverse_tax_cents), 'payable' => self::amount($po->payableCents()),
            'supplier' => ['id' => $po->supplier->id, 'name' => $po->supplier->name, 'external_ref' => $po->supplier->external_ref], 'buyer' => ['name' => $po->buyer->name, 'email' => $po->buyer->email],
            'company' => $po->company ? ['code' => $po->company->code, 'name' => $po->company->name, 'tax_number' => $po->company->tax_number] : null,
            'site' => $po->site ? ['code' => $po->site->code, 'name' => $po->site->name, 'address' => $po->site->address] : null,
            'delivery_location' => $po->delivery_location, 'payment_terms' => $po->payment_terms, 'expected_on' => $po->expected_at ? date('Y-m-d', strtotime((string) $po->expected_at)) : null,
            'issued_at' => $po->issued_at ? date('c', strtotime((string) $po->issued_at)) : null, 'external_ref' => $po->external_ref, 'synced_at' => $po->synced_at ? date('c', strtotime((string) $po->synced_at)) : null, 'updated_at' => $po->updated_at?->toIso8601String(),
            'lines' => $po->items->map(fn ($i) => ['id' => $i->id, 'name' => $i->name, 'kind' => $i->kind, 'quantity' => Money::qtyInput($i->quantity_milli), 'unit' => $i->unit, 'unit_price' => self::amount($i->unit_price_cents), 'net' => self::amount($i->total_cents),
                'tax_code' => $i->taxCode?->code, 'tax_rate_percent' => $i->tax_rate_bp === null ? null : rtrim(rtrim(number_format($i->tax_rate_bp / 100, 2, '.', ''), '0'), '.'), 'tax_kind' => $i->tax_kind, 'tax' => self::amount($i->tax_cents),
                'cost_centre' => $i->costCenter?->code, 'project' => $i->project?->code, 'ledger_account' => $i->ledgerAccount?->code])->all()];
    }

    public static function invoice(Invoice $inv): array
    {
        $inv->loadMissing('items.orderItem.costCenter', 'items.orderItem.project', 'items.orderItem.ledgerAccount', 'items.orderItem.taxCode', 'supplier', 'order:id,number');

        return ['number' => $inv->number, 'supplier_ref' => $inv->supplier_ref, 'status' => $inv->status, 'currency' => $inv->currency, 'net' => self::amount($inv->total_cents), 'tax' => self::amount($inv->tax_cents), 'reverse_charge_tax' => self::amount($inv->reverse_tax_cents), 'payable' => self::amount($inv->payableCents()),
            'credited' => self::amount(app(CreditNoteService::class)->appliedCents($inv)), 'to_pay' => self::amount(app(CreditNoteService::class)->toPayCents($inv)),
            'purchase_order' => $inv->order->number, 'supplier' => ['id' => $inv->supplier->id, 'name' => $inv->supplier->name, 'external_ref' => $inv->supplier->external_ref],
            'issued_on' => $inv->issued_on?->format('Y-m-d'), 'due_on' => $inv->due_on?->format('Y-m-d'), 'approved_at' => $inv->status === 'approved' || $inv->status === 'paid' ? $inv->decided_at?->toIso8601String() : null, 'paid_at' => $inv->paid_at ? date('c', strtotime((string) $inv->paid_at)) : null,
            'external_ref' => $inv->external_ref, 'synced_at' => $inv->synced_at ? date('c', strtotime((string) $inv->synced_at)) : null, 'updated_at' => $inv->updated_at?->toIso8601String(),
            'lines' => $inv->items->map(fn ($i) => ['name' => $i->orderItem?->name, 'quantity' => Money::qtyInput($i->quantity_milli), 'unit' => $i->orderItem?->unit, 'unit_price' => self::amount($i->unit_price_cents), 'net' => self::amount($i->total_cents),
                'tax_code' => $i->orderItem?->taxCode?->code, 'tax' => self::amount($i->tax_cents), 'cost_centre' => $i->orderItem?->costCenter?->code, 'project' => $i->orderItem?->project?->code, 'ledger_account' => $i->orderItem?->ledgerAccount?->code])->all()];
    }

    public static function receipt(GoodsReceipt $r): array
    {
        $r->loadMissing('items.orderItem', 'order:id,number', 'receiver:id,name');

        return ['number' => $r->number, 'purchase_order' => $r->order->number, 'received_on' => $r->received_on ? date('Y-m-d', strtotime((string) $r->received_on)) : null, 'received_by' => $r->receiver?->name, 'note' => $r->note,
            'lines' => $r->items->map(fn ($i) => ['order_line_id' => $i->purchase_order_item_id, 'name' => $i->orderItem?->name, 'unit' => $i->orderItem?->unit, 'accepted' => Money::qtyInput($i->accepted_milli), 'rejected' => Money::qtyInput($i->rejected_milli), 'note' => $i->note])->all()];
    }
}
