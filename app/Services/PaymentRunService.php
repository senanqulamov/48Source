<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\Invoice;
use App\Models\PaymentRun;
use App\Models\Sequence;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Notifier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Payment runs: approved invoices paid together on one day.
 * One person puts the run together, another approves it, the bank file is exported, and the run is marked paid.
 */
class PaymentRunService
{
    private function may(User $user): void
    {
        if (! $user->isSourcing() || ! $user->allowed('invoices', 'E')) {
            throw new BusinessRule('You cannot work with payment runs.');
        }
    }

    /** Approved invoices in a currency that are due by a day and are not in another open run. */
    public function candidates(string $currency, string $dueBy, ?string $payOn = null): Collection
    {
        $busy = DB::table('payment_run_items')->join('payment_runs', 'payment_runs.id', '=', 'payment_run_items.payment_run_id')->whereIn('payment_runs.status', ['draft', 'approved'])->pluck('invoice_id');

        return Invoice::where('status', 'approved')->where('currency', $currency)->whereNotIn('id', $busy)
            ->where(fn ($w) => $w->whereNull('due_on')->orWhereDate('due_on', '<=', $dueBy))->with('supplier', 'order:id,number')->orderByRaw('due_on is null')->orderBy('due_on')->get()
            ->map(fn (Invoice $i) => ['invoice' => $i, 'amount' => $i->payableCents(), 'discount' => $this->discount($i, $payOn ?? \App\Support\UserTime::today())]);
    }

    /** The early-payment discount an invoice earns when it is paid on a day: the supplier's terms, counted from the invoice date. */
    public function discount(Invoice $i, string $payOn): int
    {
        $s = $i->supplier;
        if (! $s->early_discount_bp || ! $s->early_discount_days || ! $i->issued_on) {
            return 0;
        }

        return $i->issued_on->copy()->addDays($s->early_discount_days)->toDateString() >= $payOn ? intdiv($i->payableCents() * $s->early_discount_bp + 5000, 10000) : 0;
    }

    /** @param array<int, int|string> $invoiceIds */
    public function create(User $user, string $payOn, string $currency, array $invoiceIds): PaymentRun
    {
        $this->may($user);
        try {
            $day = \Illuminate\Support\Carbon::parse($payOn)->startOfDay();
        } catch (\Throwable) {
            throw new BusinessRule('Choose the day the run is paid.');
        }
        if ($day->toDateString() < \App\Support\UserTime::today()) {
            throw new BusinessRule('The payment day cannot be in the past.');
        }
        $rows = $this->candidates($currency, '9999-12-31', $day->toDateString())->filter(fn ($r) => in_array($r['invoice']->id, array_map('intval', $invoiceIds), true));
        if ($rows->isEmpty()) {
            throw new BusinessRule('Choose at least one approved invoice.');
        }

        return DB::transaction(function () use ($user, $day, $currency, $rows) {
            $run = PaymentRun::create(['number' => Sequence::next('PR'), 'pay_on' => $day->toDateString(), 'currency' => $currency, 'created_by' => $user->id,
                'total_cents' => (int) $rows->sum('amount'), 'discount_cents' => (int) $rows->sum('discount')]);
            foreach ($rows as $r) {
                $run->items()->create(['invoice_id' => $r['invoice']->id, 'supplier_id' => $r['invoice']->supplier_id, 'amount_cents' => $r['amount'], 'discount_cents' => $r['discount']]);
            }
            Audit::log('Payment', "Created payment run {$run->number}: {$rows->count()} invoices, ".Money::format($run->payCents(), $currency), $run, $run->number);
            Notifier::admins("Payment run {$run->number} of ".Money::format($run->payCents(), $currency).' is waiting for approval.', route('payruns.index', ['open' => $run->number]), 'Payment');

            return $run->fresh();
        });
    }

    public function approve(PaymentRun $run, User $user): PaymentRun
    {
        $this->may($user);
        if ($run->status !== 'draft') {
            throw new BusinessRule('Only a draft run can be approved.');
        }
        // Four eyes: the person who put the run together does not approve it, unless nobody else can.
        if ($run->created_by === $user->id && User::where('status', 'active')->whereIn('role', ['admin', 'buyer'])->where('id', '!=', $user->id)->get()->contains(fn (User $u) => $u->allowed('invoices', 'E'))) {
            throw new BusinessRule('A payment run is approved by someone other than the person who created it.');
        }
        $run->update(['status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now()]);
        Audit::log('Payment', "Approved payment run {$run->number}", $run, $run->number);

        return $run;
    }

    public function cancel(PaymentRun $run, User $user): PaymentRun
    {
        $this->may($user);
        if (! in_array($run->status, ['draft', 'approved'], true)) {
            throw new BusinessRule('A paid run cannot be cancelled.');
        }
        $run->update(['status' => 'cancelled']);
        Audit::log('Payment', "Cancelled payment run {$run->number}", $run, $run->number);

        return $run;
    }

    /** The file for the bank: one line per supplier, the invoices of a supplier added together. */
    public function bankFile(PaymentRun $run, User $user): string
    {
        $this->may($user);
        if (! in_array($run->status, ['approved', 'paid'], true)) {
            throw new BusinessRule('Approve the run before exporting the bank file.');
        }
        $lines = [['Payment run', 'Pay on', 'Beneficiary', 'Account', 'Currency', 'Amount', 'Reference']];
        foreach ($run->items()->with('supplier', 'invoice:id,supplier_ref')->get()->groupBy('supplier_id') as $items) {
            $s = $items->first()->supplier;
            $lines[] = [$run->number, $run->pay_on->format('Y-m-d'), $s->legal_name ?: $s->name, (string) $s->bank_account, $run->currency,
                Money::input((int) $items->sum('amount_cents') - (int) $items->sum('discount_cents')), mb_substr($run->number.' '.$items->map(fn ($i) => $i->invoice->supplier_ref)->implode(', '), 0, 140)];
        }
        $run->update(['exported_at' => now()]);
        Audit::log('Payment', "Exported the bank file of {$run->number}", $run, $run->number);
        $out = fopen('php://temp', 'r+');
        foreach ($lines as $line) {
            fputcsv($out, $line, ',', '"', '\\');
        }
        rewind($out);

        return "\xEF\xBB\xBF".stream_get_contents($out);
    }

    /** The bank has paid: every invoice of the run becomes Paid and its supplier is told. */
    public function markPaid(PaymentRun $run, User $user): PaymentRun
    {
        $this->may($user);
        if ($run->status !== 'approved') {
            throw new BusinessRule('Only an approved run can be marked as paid.');
        }

        return DB::transaction(function () use ($run, $user) {
            $invoices = app(InvoiceService::class);
            foreach ($run->items()->with('invoice')->get() as $item) {
                if ($item->invoice->status === 'approved') {
                    $invoices->markPaid($item->invoice, $user);
                }
            }
            $run->update(['status' => 'paid', 'paid_at' => now()]);
            Audit::log('Payment', "Payment run {$run->number} marked as paid", $run, $run->number);

            return $run->fresh();
        });
    }

    /** @param string|null $percent "2" or "2.5"; empty removes the terms */
    public function setTerms(User $user, Supplier $s, ?string $account, ?string $percent, ?string $days): Supplier
    {
        $this->may($user);
        $percent = str_replace(',', '.', trim((string) $percent));
        $days = trim((string) $days);
        if (($percent === '') !== ($days === '')) {
            throw new BusinessRule('Give both the discount and the number of days, or neither.');
        }
        if ($percent !== '' && (! preg_match('/^\d{1,2}(\.\d{1,2})?$/', $percent) || (float) $percent <= 0 || (float) $percent > 20)) {
            throw new BusinessRule('The discount is a percentage above 0 and up to 20, for example 2.');
        }
        if ($days !== '' && (! ctype_digit($days) || (int) $days < 1 || (int) $days > 120)) {
            throw new BusinessRule('The number of days is between 1 and 120.');
        }
        $s->update(['bank_account' => mb_substr(trim((string) $account), 0, 64) ?: null, 'early_discount_bp' => $percent === '' ? null : (int) round((float) $percent * 100), 'early_discount_days' => $days === '' ? null : (int) $days]);
        Audit::log('Payment', 'Payment details and early-payment terms updated', $s, $s->name, supplierId: $s->id);

        return $s;
    }
}
