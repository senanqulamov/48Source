<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Approval;
use App\Models\Attachment;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Models\Rfq;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Everything an auditor asks about one request, in one file: the need, who was invited, what was offered,
 * who decided what and when, the orders, receipts, invoices and payments, and every logged action.
 */
class AuditPack
{
    /** @return array{name:string,type:string,body:string} a ZIP with the page and the attached files, or the page alone */
    public static function for(Rfq $rfq, User $user): array
    {
        $files = [];
        $html = self::page($rfq, $user, $files);
        Audit::log('Audit', 'Exported the audit pack', $rfq, $rfq->number);
        if (! class_exists(\ZipArchive::class)) {
            return ['name' => "audit-pack-{$rfq->number}.html", 'type' => 'text/html; charset=utf-8', 'body' => $html];
        }
        $tmp = tempnam(sys_get_temp_dir(), 'pack');
        $zip = new \ZipArchive;
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        $zip->addFromString('index.html', $html);
        foreach ($files as $name => $path) {
            if (Storage::disk('files')->exists($path)) {
                $zip->addFromString('files/'.$name, (string) Storage::disk('files')->get($path));
            }
        }
        $zip->close();
        $body = (string) file_get_contents($tmp);
        @unlink($tmp);

        return ['name' => "audit-pack-{$rfq->number}.zip", 'type' => 'application/zip', 'body' => $body];
    }

    /** @param array<string, string> $files filled with "name in the pack" => "path on the disk" */
    public static function page(Rfq $rfq, User $user, array &$files = []): string
    {
        $rfq->load('items', 'buyer', 'category', 'invitations.supplier', 'questions.supplier');
        $e = fn ($v) => e((string) $v);
        $when = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('j M Y, H:i') : '-';
        $table = function (array $head, iterable $rows) use ($e) {
            $out = '<table><thead><tr>'.implode('', array_map(fn ($h) => '<th>'.$e($h).'</th>', $head)).'</tr></thead><tbody>';
            $n = 0;
            foreach ($rows as $row) {
                $out .= '<tr>'.implode('', array_map(fn ($c) => '<td>'.$e($c).'</td>', $row)).'</tr>';
                $n++;
            }

            return $n ? $out.'</tbody></table>' : '<p class="none">Nothing recorded.</p>';
        };
        $facts = fn (array $pairs) => '<dl>'.implode('', array_map(fn ($k, $v) => '<div><dt>'.$e($k).'</dt><dd>'.$e($v).'</dd></div>', array_keys($pairs), $pairs)).'</dl>';
        $subjects = [['rfq', $rfq->id]];
        $keep = function ($owner, string $prefix) use (&$files) {
            return Attachment::where('attachable_type', $owner->getMorphClass())->where('attachable_id', $owner->id)->get()->map(function (Attachment $a) use (&$files, $prefix) {
                $name = $prefix.'-'.$a->id.'-'.preg_replace('~[^A-Za-z0-9._-]+~', '_', (string) $a->name);
                $files[$name] = $a->path;

                return [$a->name, number_format($a->size / 1024, 0).' KB', $a->created_at->format('j M Y, H:i'), 'files/'.$name];
            });
        };

        $h = '<h1>Audit pack '.$e($rfq->number).'</h1><p class="sub">'.$e($rfq->title).' · made on '.now()->format('j M Y, H:i').' by '.$e($user->name).'</p>';

        // 1. The need
        $req = Requisition::where('rfq_id', $rfq->id)->with('requester', 'approvals.approver')->first();
        $h .= '<h2>1. The need</h2>';
        if ($req) {
            $subjects[] = ['requisition', $req->id];
            $h .= $facts(['Requisition' => $req->number, 'Requested by' => $req->requester?->name, 'Reason' => $req->justification, 'Estimated total' => Money::format((int) $req->total_cents, $req->currency), 'Sent for approval' => $when($req->submitted_at), 'Decided' => $when($req->decided_at)]);
            $h .= $table(['Step', 'Approver', 'Decision', 'When', 'Comment'], $req->approvals->map(fn ($a) => [$a->label, $a->approver?->name ?? '-', ucfirst($a->status), $when($a->decided_at), $a->comment]));
        } else {
            $h .= '<p class="none">This request did not start from a requisition.</p>';
        }

        // 2. The request
        $h .= '<h2>2. The request for quotation</h2>'.$facts(['Number' => $rfq->number, 'Buyer' => $rfq->buyer?->name, 'Category' => $rfq->category?->name ?? '-', 'Kind' => ucfirst((string) $rfq->type), 'Sealed bids' => $rfq->sealed ? 'Yes' : 'No',
            'Budget' => $rfq->budget_cents ? Money::format($rfq->budget_cents, $rfq->currency) : '-', 'Deadline' => $when($rfq->deadline_at), 'Status' => $rfq->statusLabel(), 'Created' => $when($rfq->created_at)]);
        $h .= $table(['#', 'Item', 'Quantity', 'Unit'], $rfq->items->map(fn ($i) => [$i->position, $i->name, Money::qty($i->quantity_milli), $i->unit]));
        $h .= '<h3>Files of the request</h3>'.$table(['File', 'Size', 'Added', 'In this pack'], $keep($rfq, 'request'));

        // 3. Who was asked
        $h .= '<h2>3. Suppliers invited</h2>'.$table(['Supplier', 'Answer', 'When', 'Reason for declining'], $rfq->invitations->map(fn ($i) => [$i->supplier?->name, ucfirst((string) $i->status), $when($i->responded_at), $i->decline_reason]));
        $h .= '<h3>Questions and answers</h3>'.$table(['Asked by', 'Question', 'Answer', 'Answered'], $rfq->questions->map(fn ($q) => [$q->supplier?->name, $q->question, $q->answer, $when($q->answered_at)]));

        // 4. What was offered
        $h .= '<h2>4. Quotations</h2>';
        if ($rfq->pricesHidden()) {
            $h .= '<p class="none">The bids are still sealed. Prices appear here once quoting has ended.</p>';
        } else {
            $quotes = $rfq->quotes()->whereIn('status', ['submitted', 'won', 'lost', 'withdrawn'])->with('supplier')->orderBy('total_cents')->get();
            $h .= $table(['Supplier', 'Total', 'Delivery, days', 'Payment terms', 'Revision', 'Sent', 'Result', 'Adjusted'], $quotes->map(fn ($q) => [$q->supplier?->name, Money::format((int) $q->total_cents, $q->currency), $q->delivery_days, $q->payment_terms, $q->revision,
                $when($q->submitted_at), $q->statusLabel(), $q->adjusted_at ? 'From '.Money::format((int) $q->original_total_cents, $q->currency).': '.$q->adjust_reason : '']));
            foreach ($quotes as $q) {
                $subjects[] = ['quote', $q->id];
                $got = $keep($q, 'quotation-'.preg_replace('~[^A-Za-z0-9]+~', '_', (string) $q->supplier?->name));
                if ($got->isNotEmpty()) {
                    $h .= '<h3>Files from '.$e($q->supplier?->name).'</h3>'.$table(['File', 'Size', 'Added', 'In this pack'], $got);
                }
            }
        }

        // 5. Orders and what followed
        $orders = PurchaseOrder::where('rfq_id', $rfq->id)->with('supplier', 'buyer', 'receipts', 'invoices')->orderBy('id')->get();
        $h .= '<h2>5. Award and purchase orders</h2>'.$table(['Order', 'Supplier', 'Total', 'Status', 'Reason for the award', 'Issued', 'Acknowledged', 'Delivered'], $orders->map(fn ($o) => [$o->number, $o->supplier->name, Money::format($o->total_cents, $o->currency),
            $o->statusLabel(), $o->award_justification, $when($o->issued_at), $when($o->acknowledged_at), $when($o->delivered_at)]));
        $h .= '<h3>Approvals of orders, contracts and invoices</h3>';
        $steps = collect();
        foreach ($orders as $o) {
            $subjects[] = ['purchase_order', $o->id];
            $steps = $steps->concat(Approval::where('subject_type', 'purchase_order')->where('subject_id', $o->id)->with('approver')->get());
            foreach ($o->invoices as $i) {
                $subjects[] = ['invoice', $i->id];
                $steps = $steps->concat(Approval::where('subject_type', 'invoice')->where('subject_id', $i->id)->with('approver')->get());
            }
        }
        foreach (Contract::where('rfq_id', $rfq->id)->get() as $c) {
            $subjects[] = ['contract', $c->id];
            $steps = $steps->concat(Approval::where('subject_type', 'contract')->where('subject_id', $c->id)->with('approver')->get());
        }
        $h .= $table(['Document', 'Step', 'Amount', 'Approver', 'Decision', 'When', 'Comment'], $steps->map(fn ($a) => [$a->reference, $a->label, Money::format((int) $a->amount_cents, (string) $a->currency), $a->approver?->name ?? '-', ucfirst($a->status), $when($a->decided_at), $a->comment]));
        $h .= '<h3>Goods receipts</h3>'.$table(['Receipt', 'Order', 'Received on', 'Note'], $orders->flatMap(fn ($o) => $o->receipts->map(fn ($r) => [$r->number, $o->number, $r->received_on?->format('j M Y'), $r->note])));
        $h .= '<h3>Invoices and payments</h3>'.$table(['Invoice', 'Order', 'Amount', 'Status', 'Issued', 'Due', 'Decided', 'Paid'], $orders->flatMap(fn ($o) => $o->invoices->map(fn (Invoice $i) => [$i->supplier_ref, $o->number, Money::format($i->payableCents(), $i->currency),
            $i->statusLabel(), $i->issued_on?->format('j M Y'), $i->due_on?->format('j M Y'), $when($i->decided_at), $when($i->paid_at)])));

        // 6. Every logged action
        $log = ActivityLog::where(function ($w) use ($subjects) {
            foreach ($subjects as [$type, $id]) {
                $w->orWhere(fn ($x) => $x->where('subject_type', $type)->where('subject_id', $id));
            }
        })->orderBy('created_at')->orderBy('id')->get();
        $h .= '<h2>6. Everything that was done, in order</h2>'.$table(['When', 'Who', 'Area', 'Document', 'Action'], $log->map(fn ($l) => [$l->created_at->format('j M Y, H:i:s'), $l->actor_name, $l->area, $l->subject_label, $l->action]));

        return '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Audit pack '.$e($rfq->number).'</title><style>'
            .'body{font:14px/1.5 system-ui,Segoe UI,Arial,sans-serif;color:#151a22;max-width:1100px;margin:32px auto;padding:0 24px}h1{font-size:26px;margin:0}h2{font-size:18px;margin:34px 0 10px;padding-top:14px;border-top:2px solid #151a22}'
            .'h3{font-size:14px;margin:20px 0 6px}.sub{color:#5b6472;margin:4px 0 0}table{width:100%;border-collapse:collapse;font-size:13px}th,td{text-align:left;padding:6px 8px;border-bottom:1px solid #dde1e7;vertical-align:top}'
            .'th{font-size:12px;color:#5b6472;font-weight:600}dl{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:8px 18px;margin:0 0 12px}dt{font-size:12px;color:#5b6472}dd{margin:0;font-weight:600}'
            .'.none{color:#5b6472;font-style:italic}@media print{body{margin:0}h2{break-after:avoid}}</style></head><body>'.$h.'</body></html>';
    }
}
