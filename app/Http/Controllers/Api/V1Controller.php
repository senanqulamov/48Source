<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CostCenter;
use App\Models\GoodsReceipt;
use App\Models\Invoice;
use App\Models\LedgerAccount;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\TaxCode;
use App\Services\IntegrationService;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Version 1 of the API for accounting and other systems. Read calls list documents; write calls only record
 * what the other system did (its own reference, a payment). Draft orders are never exposed.
 */
class V1Controller extends Controller
{
    public function __construct(private IntegrationService $integrations) {}

    private function page(Request $request, Builder $query, callable $map): JsonResponse
    {
        $per = min(100, max(1, (int) $request->query('per_page', 50)));
        if ($since = $request->query('updated_since')) {
            // A "+" in a time zone arrives as a space when the caller did not encode it.
            $at = strtotime(preg_replace('/ (\d{2}:?\d{2})$/', '+$1', (string) $since));
            if (! $at) {
                return response()->json(['error' => 'invalid', 'message' => 'updated_since must be a date, for example 2026-11-30T08:00:00Z.'], 422);
            }
            $query->where($query->getModel()->getTable().'.updated_at', '>=', date('Y-m-d H:i:s', $at));
        }
        $rows = $query->orderBy($query->getModel()->getTable().'.id')->paginate($per)->withQueryString();

        return response()->json(['data' => collect($rows->items())->map($map)->all(), 'meta' => ['page' => $rows->currentPage(), 'per_page' => $rows->perPage(), 'total' => $rows->total(), 'last_page' => $rows->lastPage()]]);
    }

    private function missing(string $what): JsonResponse
    {
        return response()->json(['error' => 'not_found', 'message' => "{$what} was not found."], 404);
    }

    public function ping(Request $request): JsonResponse
    {
        return response()->json(['ok' => true, 'application' => '48Source', 'version' => 'v1', 'key' => $request->attributes->get('api_key')->name, 'time' => now()->toIso8601String()]);
    }

    public function suppliers(Request $request): JsonResponse
    {
        return $this->page($request, Supplier::query()->when($request->query('status'), fn ($q, $s) => $q->where('status', $s)), fn (Supplier $s) => IntegrationService::supplier($s));
    }

    public function orders(Request $request): JsonResponse
    {
        $q = PurchaseOrder::query()->where('status', '!=', 'draft')->with('items.taxCode', 'items.costCenter', 'items.project', 'items.ledgerAccount', 'supplier', 'buyer:id,name,email', 'company', 'site')
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))->when($request->boolean('not_synced'), fn ($q) => $q->whereNull('synced_at'));

        return $this->page($request, $q, fn (PurchaseOrder $po) => IntegrationService::order($po));
    }

    public function order(string $number): JsonResponse
    {
        $po = PurchaseOrder::where('number', $number)->where('status', '!=', 'draft')->first();

        return $po ? response()->json(['data' => IntegrationService::order($po)]) : $this->missing('The purchase order');
    }

    public function receipts(Request $request): JsonResponse
    {
        return $this->page($request, GoodsReceipt::query()->with('items.orderItem', 'order:id,number', 'receiver:id,name'), fn (GoodsReceipt $r) => IntegrationService::receipt($r));
    }

    public function invoices(Request $request): JsonResponse
    {
        $q = Invoice::query()->with('items.orderItem.costCenter', 'items.orderItem.project', 'items.orderItem.ledgerAccount', 'items.orderItem.taxCode', 'supplier', 'order:id,number')
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))->when($request->boolean('not_synced'), fn ($q) => $q->whereNull('synced_at'));

        return $this->page($request, $q, fn (Invoice $i) => IntegrationService::invoice($i));
    }

    public function invoice(string $number): JsonResponse
    {
        $inv = Invoice::where('number', $number)->first();

        return $inv ? response()->json(['data' => IntegrationService::invoice($inv)]) : $this->missing('The invoice');
    }

    public function masters(): JsonResponse
    {
        return response()->json(['data' => [
            'tax_codes' => TaxCode::orderBy('code')->get()->map(fn ($t) => ['code' => $t->code, 'name' => $t->name, 'rate_percent' => rtrim(rtrim(number_format($t->rate_bp / 100, 2, '.', ''), '0'), '.'), 'kind' => $t->kind, 'active' => $t->is_active])->all(),
            'cost_centres' => CostCenter::orderBy('code')->get()->map(fn ($c) => ['code' => $c->code, 'name' => $c->name, 'active' => $c->is_active])->all(),
            'ledger_accounts' => LedgerAccount::orderBy('code')->get()->map(fn ($a) => ['code' => $a->code, 'name' => $a->name, 'type' => $a->type, 'active' => $a->is_active])->all(),
        ]]);
    }

    /* ---------- write calls ---------- */

    private function ref(Request $request): ?string
    {
        $ref = trim((string) $request->input('external_ref'));

        return $ref !== '' && mb_strlen($ref) <= 80 ? $ref : null;
    }

    /** The other system says under which reference it booked a supplier, an order or an invoice. */
    public function synced(Request $request, string $type, string $id): JsonResponse
    {
        $key = $request->attributes->get('api_key');
        $doc = match ($type) {
            'suppliers' => Supplier::find((int) $id),
            'purchase-orders' => PurchaseOrder::where('number', $id)->where('status', '!=', 'draft')->first(),
            'invoices' => Invoice::where('number', $id)->first(),
            default => null,
        };
        if (! $doc) {
            return $this->missing('The record');
        }
        $ref = $this->ref($request);
        if (! $ref) {
            $this->integrations->logCall($key, "synced {$type}", 'failed', 422, 'external_ref is missing or longer than 80 characters.', $id);

            return response()->json(['error' => 'invalid', 'message' => 'Send external_ref: your own reference, up to 80 characters.'], 422);
        }
        $doc->forceFill(['external_ref' => $ref, 'synced_at' => now()])->save();
        $this->integrations->logCall($key, "synced {$type}", 'ok', 200, "Booked as {$ref}.", $id);

        return response()->json(['data' => ['id' => $id, 'external_ref' => $ref, 'synced_at' => now()->toIso8601String()]]);
    }

    /** The accounting system or the bank says an approved invoice was paid. */
    public function paid(Request $request, string $number): JsonResponse
    {
        $key = $request->attributes->get('api_key');
        $inv = Invoice::where('number', $number)->first();
        if (! $inv) {
            return $this->missing('The invoice');
        }
        if ($inv->status === 'paid') {
            return response()->json(['data' => IntegrationService::invoice($inv)]);
        }
        if ($inv->status !== 'approved') {
            $this->integrations->logCall($key, 'invoice paid', 'failed', 409, 'Only an approved invoice can be marked as paid.', $number);

            return response()->json(['error' => 'conflict', 'message' => 'Only an approved invoice can be marked as paid. This one is '.$inv->status.'.'], 409);
        }
        $at = $request->input('paid_at') ? strtotime((string) $request->input('paid_at')) : time();
        if (! $at || $at > time() + 86400) {
            return response()->json(['error' => 'invalid', 'message' => 'paid_at must be a date that is not in the future.'], 422);
        }
        DB::transaction(function () use ($inv, $at, $key, $request) {
            $inv->update(['status' => 'paid', 'paid_at' => date('Y-m-d H:i:s', $at)]);
            if ($ref = $this->ref($request)) {
                $inv->forceFill(['external_ref' => $ref, 'synced_at' => now()])->save();
            }
            \App\Support\Notifier::supplier($inv->supplier_id, "Invoice {$inv->supplier_ref} was paid.", route('invoices.show', $inv), 'Invoice');
            Audit::log('Invoice', "Invoice {$inv->number} marked as paid by integration \"{$key->name}\"", $inv->order, $inv->order->number, supplierId: $inv->supplier_id);
        });
        $this->integrations->logCall($key, 'invoice paid', 'ok', 200, 'Marked as paid.', $number);
        $this->integrations->emit('invoice.paid', IntegrationService::invoice($inv->fresh()), $inv->number);

        return response()->json(['data' => IntegrationService::invoice($inv->fresh())]);
    }
}
