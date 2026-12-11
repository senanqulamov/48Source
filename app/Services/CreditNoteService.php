<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\Sequence;
use App\Models\User;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Notifier;
use App\Support\Tax;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Credit notes. The buyer asks for one (or the supplier sends one unasked), the supplier gives its document number,
 * the buyer applies it and the amount to pay on the invoice goes down. A credit note never reopens order quantities.
 */
class CreditNoteService
{
    /** Net amount and tax already credited or being credited per invoice item id. @return array<int, int> net cents */
    public function credited(Invoice $inv, ?int $exceptId = null): array
    {
        return DB::table('credit_note_lines')->join('credit_notes', 'credit_notes.id', '=', 'credit_note_lines.credit_note_id')->where('credit_notes.invoice_id', $inv->id)->where('credit_notes.status', '!=', 'cancelled')
            ->when($exceptId, fn ($q) => $q->where('credit_notes.id', '!=', $exceptId))->groupBy('invoice_item_id')->selectRaw('invoice_item_id, sum(credit_note_lines.total_cents) as c')->pluck('c', 'invoice_item_id')->map(fn ($v) => (int) $v)->all();
    }

    /** What applied credit notes take off the amount payable. */
    public function appliedCents(Invoice $inv): int
    {
        return (int) CreditNote::where('invoice_id', $inv->id)->where('status', 'applied')->selectRaw('COALESCE(SUM(total_cents + tax_cents), 0) as c')->value('c');
    }

    public function toPayCents(Invoice $inv): int
    {
        return max(0, $inv->payableCents() - $this->appliedCents($inv));
    }

    private function buyerOf(Invoice $inv, User $user): bool
    {
        return $user->isSourcing() && ($user->isAdmin() || $inv->order->buyer_id === $user->id);
    }

    /**
     * @param  array<int|string, array{quantity?:string,price?:string}>  $lines  invoice item id => quantity and price per unit to credit
     * @param  array{reason?:string,supplier_ref?:string,issued_on?:string}  $data
     */
    public function create(Invoice $inv, User $user, array $lines, array $data): CreditNote
    {
        $buyer = $this->buyerOf($inv, $user);
        $supplier = $user->role === 'supplier' && $user->supplier_id === $inv->supplier_id;
        if (! $buyer && ! $supplier) {
            throw new BusinessRule('Only the buyer or the supplier of this invoice can raise a credit note.');
        }
        if (! $user->allowed('invoices', 'C')) {
            throw new BusinessRule('Your role cannot raise a credit note.');
        }
        if ($inv->status === 'rejected') {
            throw new BusinessRule('A rejected invoice is not paid, so there is nothing to credit.');
        }
        $reason = trim((string) ($data['reason'] ?? ''));
        if (mb_strlen($reason) < 10) {
            throw new BusinessRule('Say what the credit note is for, in at least 10 characters.');
        }
        $ref = trim((string) ($data['supplier_ref'] ?? ''));
        if ($supplier && $ref === '') {
            throw new BusinessRule('Give the number of your credit note.');
        }
        $already = $this->credited($inv);
        $rows = [];
        foreach ($inv->items()->with('orderItem')->get() as $item) {
            $in = $lines[$item->id] ?? [];
            try {
                $qty = Money::parseQty($in['quantity'] ?? null) ?? 0;
                $price = trim((string) ($in['price'] ?? '')) === '' ? $item->unit_price_cents : Money::parse($in['price']);
            } catch (InvalidArgumentException) {
                throw new BusinessRule("A quantity or price for \"{$item->orderItem?->name}\" is not a number.");
            }
            if ($qty === 0) {
                continue;
            }
            $name = $item->orderItem?->name ?? 'the line';
            if ($qty < 0 || $qty > $item->quantity_milli) {
                throw new BusinessRule("\"{$name}\": credit between 0 and ".Money::qty($item->quantity_milli).', the quantity on the invoice.');
            }
            if ($price === null || $price <= 0 || $price > $item->unit_price_cents) {
                throw new BusinessRule("\"{$name}\": the price to credit is above zero and not above ".Money::format($item->unit_price_cents, $inv->currency).', the invoiced price.');
            }
            $net = Money::lineTotal($price, $qty);
            if ($net + ($already[$item->id] ?? 0) > $item->total_cents) {
                throw new BusinessRule("\"{$name}\": together with earlier credit notes this is more than the line was invoiced for.");
            }
            $rows[] = ['invoice_item_id' => $item->id, 'quantity_milli' => $qty, 'unit_price_cents' => $price, 'total_cents' => $net, 'tax_cents' => $item->tax_kind === 'standard' ? Tax::of($net, (int) $item->tax_rate_bp) : 0];
        }
        if (! $rows) {
            throw new BusinessRule('Enter a quantity to credit on at least one line.');
        }

        return DB::transaction(function () use ($inv, $user, $rows, $reason, $ref, $supplier, $data) {
            $cn = CreditNote::create(['number' => Sequence::next('CN'), 'invoice_id' => $inv->id, 'purchase_order_id' => $inv->purchase_order_id, 'supplier_id' => $inv->supplier_id, 'reason' => mb_substr($reason, 0, 500), 'currency' => $inv->currency,
                'total_cents' => array_sum(array_column($rows, 'total_cents')), 'tax_cents' => array_sum(array_column($rows, 'tax_cents')),
                'status' => $supplier ? 'submitted' : 'requested', 'requested_by' => $supplier ? null : $user->id, 'submitted_by' => $supplier ? $user->id : null,
                'supplier_ref' => $supplier ? mb_substr($ref, 0, 60) : null, 'issued_on' => $supplier ? (($data['issued_on'] ?? '') ?: \App\Support\UserTime::today()) : null]);
            $cn->lines()->createMany($rows);
            $amount = Money::format($cn->grossCents(), $cn->currency);
            if ($supplier) {
                Notifier::send($inv->order->buyer, "{$inv->supplier->name} sent credit note {$cn->supplier_ref} for {$amount} on invoice {$inv->supplier_ref}.", route('services.index', ['tab' => 'credit']), 'Invoice');
            } else {
                Notifier::supplier($inv->supplier_id, "A credit note for {$amount} is requested on invoice {$inv->supplier_ref}: {$reason}", route('services.index', ['tab' => 'credit']), 'Invoice');
            }
            Audit::log('Invoice', ($supplier ? 'Sent' : 'Requested')." credit note {$cn->number} on invoice {$inv->number}", $inv->order, $inv->order->number, supplierId: $inv->supplier_id);

            return $cn->fresh();
        });
    }

    /** The supplier answers a request with the number and date of its credit note. */
    public function submit(CreditNote $cn, User $user, ?string $ref, ?string $issuedOn = null): CreditNote
    {
        if ($user->role !== 'supplier' || $user->supplier_id !== $cn->supplier_id) {
            throw new BusinessRule('Only the supplier can send its credit note.');
        }
        if ($cn->status !== 'requested') {
            throw new BusinessRule('This credit note was already sent.');
        }
        $ref = trim((string) $ref);
        if ($ref === '') {
            throw new BusinessRule('Give the number of your credit note.');
        }
        $date = $issuedOn ?: \App\Support\UserTime::today();
        if ($date > \App\Support\UserTime::today()) {
            throw new BusinessRule('The date of the credit note cannot be in the future.');
        }
        $cn->update(['status' => 'submitted', 'supplier_ref' => mb_substr($ref, 0, 60), 'issued_on' => $date, 'submitted_by' => $user->id]);
        $inv = $cn->invoice;
        Notifier::send($inv->order->buyer, "{$inv->supplier->name} sent credit note {$ref} on invoice {$inv->supplier_ref}.", route('services.index', ['tab' => 'credit']), 'Invoice');
        Audit::log('Invoice', "Supplier sent credit note {$cn->number}", $inv->order, $inv->order->number, supplierId: $cn->supplier_id);

        return $cn->fresh();
    }

    public function apply(CreditNote $cn, User $user): CreditNote
    {
        $inv = $cn->invoice;
        if (! $this->buyerOf($inv, $user) || ! $user->allowed('invoices', 'A')) {
            throw new BusinessRule('Only the buyer of this order can apply a credit note.');
        }
        if ($cn->status !== 'submitted') {
            throw new BusinessRule($cn->status === 'requested' ? 'The supplier has not sent the credit note yet.' : 'This credit note was already decided.');
        }
        if ($inv->status === 'paid' && $cn->grossCents() > 0) {
            // Still allowed: the invoice was paid in full, so the credit is money the supplier owes back.
            $note = ' The invoice was already paid: the supplier owes this amount back.';
        }
        $cn->update(['status' => 'applied', 'applied_by' => $user->id, 'applied_at' => now()]);
        Notifier::supplier($cn->supplier_id, "Credit note {$cn->supplier_ref} was applied to invoice {$inv->supplier_ref}.".($note ?? ''), route('services.index', ['tab' => 'credit']), 'Invoice');
        Audit::log('Invoice', "Applied credit note {$cn->number} to invoice {$inv->number}", $inv->order, $inv->order->number, supplierId: $cn->supplier_id);

        return $cn->fresh();
    }

    public function cancel(CreditNote $cn, User $user, ?string $reason): CreditNote
    {
        $inv = $cn->invoice;
        $buyer = $this->buyerOf($inv, $user);
        $own = $user->role === 'supplier' && $user->supplier_id === $cn->supplier_id && $cn->submitted_by === $user->id && $cn->requested_by === null;
        if (! $buyer && ! $own) {
            throw new BusinessRule('You cannot cancel this credit note.');
        }
        if (! in_array($cn->status, ['requested', 'submitted'], true)) {
            throw new BusinessRule('This credit note was already decided.');
        }
        $reason = trim((string) $reason);
        if (mb_strlen($reason) < 5) {
            throw new BusinessRule('Give a short reason for cancelling.');
        }
        $cn->update(['status' => 'cancelled']);
        if ($buyer) {
            Notifier::supplier($cn->supplier_id, "Credit note {$cn->number} on invoice {$inv->supplier_ref} was cancelled: {$reason}", route('services.index', ['tab' => 'credit']), 'Invoice');
        }
        Audit::log('Invoice', "Cancelled credit note {$cn->number}: {$reason}", $inv->order, $inv->order->number, supplierId: $cn->supplier_id);

        return $cn->fresh();
    }
}
