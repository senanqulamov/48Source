<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\Supplier;
use App\Models\SupplierAction;
use App\Models\SupplierDocument;
use App\Models\SupplierScorecard;
use App\Models\User;
use App\Support\Audit;
use App\Support\Notifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** Supplier 360: documents, scorecards, action plans and a risk rating built from them. */
class SupplierInsightService
{
    /** @return array{level:string,points:int,reasons:array<int,string>} */
    public function risk(Supplier $s): array
    {
        $points = 0;
        $why = [];
        $add = function (int $p, string $text) use (&$points, &$why) {
            $points += $p;
            $why[] = $text;
        };
        if (in_array($s->status, ['blocked', 'inactive'], true)) {
            $add(50, 'The supplier is '.mb_strtolower($s->statusLabel()).'.');
        }
        $docs = $s->documents;
        $expired = $docs->filter->isExpired()->count();
        if ($expired) {
            $add(min(50, 25 * $expired), $expired.' document'.($expired === 1 ? ' has' : 's have').' expired.');
        }
        $soon = $docs->filter->expiresSoon()->count();
        if ($soon) {
            $add(10, $soon.' document'.($soon === 1 ? ' expires' : 's expire').' within 30 days.');
        }
        if (! $docs->first(fn ($d) => $d->type === 'registration' && $d->status === 'verified' && ! $d->isExpired())) {
            $add(15, 'No verified company registration on file.');
        }
        $card = $s->scorecards->sortByDesc('period')->first();
        if ($card && $card->score_tenths < 30) {
            $add(25, 'Latest scorecard is '.number_format($card->score_tenths / 10, 1).' of 5.');
        } elseif ($card && $card->score_tenths < 35) {
            $add(10, 'Latest scorecard is '.number_format($card->score_tenths / 10, 1).' of 5.');
        }
        $overdue = $s->actions->filter(fn ($a) => $a->status === 'open' && $a->due_on->isPast() && ! $a->due_on->isToday())->count();
        if ($overdue) {
            $add(15, $overdue.' action'.($overdue === 1 ? ' is' : 's are').' overdue.');
        }
        $late = $s->purchaseOrders()->whereIn('status', ['issued', 'acknowledged', 'in_transit'])->whereDate('expected_at', '<', \App\Support\UserTime::today())->count();
        if ($late) {
            $add(15, $late.' order'.($late === 1 ? ' is' : 's are').' past the delivery date.');
        }

        // Too much of the year's buying with one supplier is a risk of its own.
        $rates = app(RateService::class);
        $year = \App\Models\PurchaseOrder::whereNotIn('status', ['draft', 'cancelled'])->whereYear('created_at', (int) now()->format('Y'));
        $all = $rates->sum((clone $year)->selectRaw('currency, sum(total_cents) as s')->groupBy('currency')->pluck('s', 'currency'))['total'];
        $own = $rates->sum((clone $year)->where('supplier_id', $s->id)->selectRaw('currency, sum(total_cents) as s')->groupBy('currency')->pluck('s', 'currency'))['total'];
        $share = $all > 0 ? intdiv($own * 100, $all) : 0;
        if ($share >= 40 && \App\Models\Supplier::where('status', 'active')->count() > 2) {
            $add($share >= 60 ? 25 : 15, $share."% of this year's spend goes to this supplier.");
        }
        $disputes = \App\Models\Invoice::where('supplier_id', $s->id)->where('status', 'disputed')->count();
        if ($disputes) {
            $add(10, $disputes.' invoice'.($disputes === 1 ? ' is' : 's are').' in dispute.');
        }
        $recent = $s->purchaseOrders()->whereNotNull('delivered_at')->whereNotNull('expected_at')->where('delivered_at', '>=', now()->subDays(180))->get(['id', 'delivered_at', 'expected_at']);
        if ($recent->count() >= 3) {
            $onTime = intdiv($recent->filter(fn ($o) => $o->delivered_at <= $o->expected_at->copy()->endOfDay())->count() * 100, $recent->count());
            if ($onTime < 70) {
                $add(15, "Only {$onTime}% of the deliveries of the last six months were on time.");
            }
        }

        return ['level' => $points >= 50 ? 'high' : ($points >= 20 ? 'medium' : 'low'), 'points' => $points, 'reasons' => $why];
    }

    public function addDocument(Supplier $s, User $user, array $data, ?UploadedFile $file = null): SupplierDocument
    {
        if (! isset(SupplierDocument::TYPES[$data['type'] ?? ''])) {
            throw new BusinessRule('Choose the kind of document.');
        }
        if (trim($data['title'] ?? '') === '') {
            throw new BusinessRule('Give the document a title.');
        }
        if ($user->role === 'supplier' && $user->supplier_id !== $s->id) {
            throw new BusinessRule('You can only add documents for your own company.');
        }
        $path = $file?->store("supplier-documents/{$s->id}", 'files');
        $doc = $s->documents()->create(['type' => $data['type'], 'title' => trim($data['title']), 'expires_on' => ($data['expires_on'] ?? null) ?: null, 'path' => $path, 'original_name' => $file?->getClientOriginalName(),
            'uploaded_by' => $user->id, 'status' => $user->isSourcing() ? 'verified' : 'pending', 'verified_by' => $user->isSourcing() ? $user->id : null]);
        if (! $user->isSourcing()) {
            Notifier::admins("{$s->name} added a document to check: {$doc->title}.", route('suppliers.show', $s), 'Supplier');
        }
        Audit::log('Supplier', "Added document \"{$doc->title}\"", $s, $s->name, supplierId: $s->id);

        return $doc->fresh();
    }

    public function verifyDocument(SupplierDocument $doc, User $user, bool $ok): SupplierDocument
    {
        $doc->update(['status' => $ok ? 'verified' : 'rejected', 'verified_by' => $user->id]);
        Notifier::supplier($doc->supplier_id, "Your document \"{$doc->title}\" was ".($ok ? 'verified.' : 'not accepted. Please upload a correct one.'), route('suppliers.show', $doc->supplier_id), 'Supplier');
        Audit::log('Supplier', ($ok ? 'Verified' : 'Rejected')." document \"{$doc->title}\"", $doc->supplier, $doc->supplier->name, supplierId: $doc->supplier_id);

        return $doc;
    }

    /** One scorecard per supplier and period (for example 2026-Q4). Marks are 1 to 5. */
    /**
     * What the records say about a supplier in a quarter, with a mark from 1 to 5 for each of the four scorecard lines.
     * A line without enough records has no mark, and the person scoring decides.
     *
     * @return array<string, array{label:string,figure:string,basis:string,mark:?int}>
     */
    public function measured(Supplier $s, string $period): array
    {
        if (! preg_match('/^(\d{4})-Q([1-4])$/', $period, $m)) {
            throw new BusinessRule('The period looks like 2026-Q4.');
        }
        $from = \Illuminate\Support\Carbon::create((int) $m[1], ((int) $m[2] - 1) * 3 + 1, 1)->startOfDay();
        $to = $from->copy()->addMonths(3)->subSecond();
        $scale = function (int $value, array $steps): int {
            foreach ($steps as $mark => $min) {
                if ($value >= $min) {
                    return $mark;
                }
            }

            return 1;
        };
        $orders = \App\Models\PurchaseOrder::where('supplier_id', $s->id)->whereNotIn('status', ['draft', 'cancelled']);

        // Delivery: orders delivered in the quarter, on or before the promised day.
        $done = (clone $orders)->whereBetween('delivered_at', [$from, $to])->whereNotNull('expected_at')->get(['id', 'delivered_at', 'expected_at']);
        $onTime = $done->filter(fn ($o) => $o->delivered_at <= $o->expected_at->copy()->endOfDay())->count();
        $pct = $done->count() ? intdiv($onTime * 100, $done->count()) : 0;
        $out['delivery'] = ['label' => 'Delivery', 'figure' => $done->count() ? "{$pct}% on time" : 'No delivery', 'basis' => "{$onTime} of {$done->count()} orders", 'mark' => $done->count() ? $scale($pct, [5 => 95, 4 => 85, 3 => 70, 2 => 50]) : null];

        // Quality: what was rejected at goods receipt.
        $rec = \App\Models\GoodsReceiptItem::query()->join('goods_receipts', 'goods_receipts.id', '=', 'goods_receipt_items.goods_receipt_id')->join('purchase_orders', 'purchase_orders.id', '=', 'goods_receipts.purchase_order_id')
            ->where('purchase_orders.supplier_id', $s->id)->whereBetween('goods_receipts.received_on', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('coalesce(sum(goods_receipt_items.accepted_milli), 0) as a, coalesce(sum(goods_receipt_items.rejected_milli), 0) as r')->first();
        $all = (int) $rec->a + (int) $rec->r;
        $bad = $all ? intdiv((int) $rec->r * 1000, $all) : 0;
        $out['quality'] = ['label' => 'Quality', 'figure' => $all ? number_format($bad / 10, 1).'% rejected' : 'No receipt', 'basis' => $all ? 'of the quantity received' : '', 'mark' => $all ? $scale(1000 - $bad, [5 => 995, 4 => 980, 3 => 950, 2 => 900]) : null];

        // Price: the order against the average of the other quotations on the same request.
        $gain = [];
        foreach ((clone $orders)->whereBetween('created_at', [$from, $to])->whereNotNull('rfq_id')->get(['id', 'rfq_id', 'quote_id', 'total_cents']) as $o) {
            $others = \App\Models\Quote::where('rfq_id', $o->rfq_id)->whereIn('status', ['submitted', 'won', 'lost'])->where('supplier_id', '!=', $s->id)->where('total_cents', '>', 0)->pluck('total_cents');
            if ($others->isNotEmpty() && $o->total_cents > 0) {
                $avg = intdiv((int) $others->sum(), $others->count());
                $gain[] = intdiv(($avg - $o->total_cents) * 1000, $avg);
            }
        }
        $g = $gain ? intdiv(array_sum($gain), count($gain)) : 0;
        $out['price'] = ['label' => 'Price', 'figure' => $gain ? number_format(abs($g) / 10, 1).'% '.($g >= 0 ? 'below' : 'above').' the other quotations' : 'No comparison', 'basis' => $gain ? count($gain).' awarded orders' : '',
            'mark' => $gain ? $scale($g + 1000, [5 => 1050, 4 => 1000, 3 => 950, 2 => 900]) : null];

        // Service: invoices that did not agree with the order and the receipts, or were rejected.
        $inv = \App\Models\Invoice::where('supplier_id', $s->id)->whereBetween('created_at', [$from, $to])->get(['id', 'status', 'issues']);
        $wrong = $inv->filter(fn ($i) => $i->issues || in_array($i->status, ['disputed', 'rejected'], true))->count();
        $ok = $inv->count() ? intdiv(($inv->count() - $wrong) * 100, $inv->count()) : 0;
        $out['service'] = ['label' => 'Service', 'figure' => $inv->count() ? "{$wrong} of {$inv->count()} invoices did not match" : 'No invoice', 'basis' => $inv->count() ? "{$ok}% clean" : '', 'mark' => $inv->count() ? $scale($ok, [5 => 95, 4 => 85, 3 => 70, 2 => 50]) : null];

        return $out;
    }

    /** Run by the scheduler: administrators hear once when a supplier becomes high risk, and again if it happens anew. */
    public function alertRisk(): int
    {
        $told = 0;
        foreach (Supplier::where('status', 'active')->with('documents', 'scorecards', 'actions')->get() as $s) {
            $key = "risk.alert.{$s->id}";
            $high = $this->risk($s)['level'] === 'high';
            if ($high && ! \App\Support\Setting::get($key)) {
                \App\Support\Setting::set($key, 1);
                \App\Support\Notifier::admins("{$s->name} is now a high-risk supplier. Open Supplier 360 to see why.", route('suppliers.show', $s), 'Supplier');
                $told++;
            } elseif (! $high && \App\Support\Setting::get($key)) {
                \App\Support\Setting::set($key, 0);
            }
        }

        return $told;
    }

    public function score(Supplier $s, User $user, string $period, array $marks, ?string $comment = null): SupplierScorecard
    {
        if (! preg_match('/^\d{4}-Q[1-4]$/', $period)) {
            throw new BusinessRule('The period looks like 2026-Q4.');
        }
        $vals = [];
        foreach (['quality', 'delivery', 'price', 'service'] as $k) {
            $v = (int) ($marks[$k] ?? 0);
            if ($v < 1 || $v > 5) {
                throw new BusinessRule('Give each of the four marks a value from 1 to 5.');
            }
            $vals[$k] = $v;
        }

        return DB::transaction(function () use ($s, $user, $period, $vals, $comment) {
            $card = SupplierScorecard::updateOrCreate(['supplier_id' => $s->id, 'period' => $period], $vals + ['score_tenths' => intdiv(array_sum($vals) * 10 + 2, 4), 'comment' => trim((string) $comment) ?: null, 'created_by' => $user->id]);
            $last = $s->scorecards()->orderByDesc('period')->limit(4)->pluck('score_tenths');
            $s->update(['rating_tenths' => intdiv((int) $last->sum() + intdiv($last->count(), 2), max(1, $last->count()))]);
            Audit::log('Supplier', "Scorecard {$period}: ".number_format($card->score_tenths / 10, 1).' of 5', $s, $s->name, supplierId: $s->id);

            return $card->fresh();
        });
    }

    public function addAction(Supplier $s, User $user, string $title, string $dueOn, ?string $detail = null): SupplierAction
    {
        if (trim($title) === '' || $dueOn === '') {
            throw new BusinessRule('An action needs a title and a due date.');
        }
        $a = $s->actions()->create(['title' => trim($title), 'detail' => trim((string) $detail) ?: null, 'due_on' => $dueOn, 'owner_id' => $user->id]);
        Notifier::supplier($s->id, "New action for your company: {$a->title}, due {$a->due_on->format('j M Y')}.", route('suppliers.show', $s), 'Supplier');
        Audit::log('Supplier', "Added action \"{$a->title}\"", $s, $s->name, supplierId: $s->id);

        return $a->fresh();
    }

    public function completeAction(SupplierAction $a): SupplierAction
    {
        if ($a->status !== 'open') {
            throw new BusinessRule('This action is already closed.');
        }
        $a->update(['status' => 'done', 'done_at' => now()]);
        Audit::log('Supplier', "Closed action \"{$a->title}\"", $a->supplier, $a->supplier->name, supplierId: $a->supplier_id);

        return $a;
    }
}
