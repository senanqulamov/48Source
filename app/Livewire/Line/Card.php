<?php

namespace App\Livewire\Line;

use App\Livewire\Concerns\Page;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Models\Rfq;
use App\Models\User;
use App\Models\Handover;
use App\Services\HandoverService;
use App\Services\PurchaseLine;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;

/** "Who does what" on the page of a requisition, a request for quotation or an order. */
class Card extends Component
{
    use Page;

    public string $type;

    public int $docId;

    public string $step = '';

    public string $to = '';

    public string $note = '';

    /** The hand-over being made: order, receiver, quantity per order line, note. */
    public int $hpo = 0;

    public string $hto = '';

    /** @var array<int|string, string> */
    public array $hq = [];

    public string $hnote = '';

    /** The hand-over being confirmed or sent back. */
    public int $hid = 0;

    public function mount(string $type, int $docId): void
    {
        abort_unless($this->me()->isSourcing() && in_array($type, ['requisition', 'rfq', 'purchase_order'], true), 403);
        $this->type = $type;
        $this->docId = $docId;
        $this->doc();
    }

    private function doc(): Model
    {
        return match ($this->type) {
            'requisition' => Requisition::visibleTo($this->me())->findOrFail($this->docId),
            'rfq' => Rfq::visibleTo($this->me())->findOrFail($this->docId),
            default => PurchaseOrder::visibleTo($this->me())->findOrFail($this->docId),
        };
    }

    public function give(string $step): void
    {
        $this->step = isset(PurchaseLine::STEPS[$step]) ? $step : '';
        $this->to = '';
        $this->note = '';
        $this->open('give');
    }

    public function save(PurchaseLine $line): void
    {
        if ($this->attempt(fn () => $line->assign($this->doc(), $this->step, (int) $this->to, $this->me(), $this->note), 'The step is given. The person is told.')) {
            $this->close();
        }
    }

    public function release(PurchaseLine $line, string $step): void
    {
        $this->attempt(fn () => $line->release($this->doc(), $step, $this->me()), 'The rule decides again who does this step.');
    }

    /** The orders of this purchase: the order itself, or those of its request for quotation. */
    private function orders(): \Illuminate\Support\Collection
    {
        $doc = $this->doc();
        if ($doc instanceof PurchaseOrder) {
            return collect([$doc]);
        }
        $rfq = $doc instanceof Rfq ? $doc->id : $doc->rfq_id;

        return $rfq ? PurchaseOrder::visibleTo($this->me())->where('rfq_id', $rfq)->where('status', '!=', 'cancelled')->orderBy('id')->get() : collect();
    }

    /** The flow, the glance and the steps all open the same two windows. */
    #[\Livewire\Attributes\On('line-act')]
    public function act(string $what): void
    {
        $what === 'cf' ? $this->confirmOpen() : $this->handOver();
    }

    public function handOver(): void
    {
        $svc = app(HandoverService::class);
        $po = $this->orders()->first(fn (PurchaseOrder $o) => $svc->totals($o)['at'] > 0 && $svc->mayGive($o, $this->me()));
        if (! $po) {
            $this->toast('Nothing is waiting at the site for you to hand over.', 'alert');

            return;
        }
        $this->hpo = $po->id;
        $this->hto = (string) ($svc->requisition($po)?->requester_id ?? '');
        $this->hq = collect($svc->lines($po))->map(fn ($l) => $l['at'] > 0 ? \App\Support\Money::qtyInput($l['at']) : '')->all();
        $this->hnote = '';
        $this->open('handover');
    }

    public function saveHandover(HandoverService $svc): void
    {
        $po = $this->orders()->firstWhere('id', $this->hpo);
        if ($po && $this->attempt(fn () => $svc->give($po, $this->me(), (int) $this->hto, $this->hq, $this->hnote), 'Handed over. The person is asked to confirm.')) {
            $this->close();
            $this->dispatch('line-changed');
        }
    }

    public function confirmOpen(int $id = 0): void
    {
        $svc = app(HandoverService::class);
        $h = Handover::whereIn('purchase_order_id', $this->orders()->pluck('id'))->where('status', 'open')->when($id, fn ($q) => $q->whereKey($id))->orderBy('id')->get()->first(fn (Handover $h) => $svc->mayConfirm($h, $this->me()));
        if (! $h) {
            $this->toast('No hand-over is waiting for you to confirm.', 'alert');

            return;
        }
        $this->hid = $h->id;
        $this->hnote = '';
        $this->open('confirm');
    }

    private function picked(): ?Handover
    {
        return Handover::whereIn('purchase_order_id', $this->orders()->pluck('id'))->find($this->hid);
    }

    public function confirmHandover(HandoverService $svc): void
    {
        $h = $this->picked();
        if ($h && $this->attempt(fn () => $svc->confirm($h, $this->me()), 'Confirmed.')) {
            $this->close();
            $this->dispatch('line-changed');
        }
    }

    public function sendBack(HandoverService $svc): void
    {
        $h = $this->picked();
        if ($h && $this->attempt(fn () => $svc->sendBack($h, $this->me(), $this->hnote), 'Sent back. The keeper is told.')) {
            $this->close();
            $this->dispatch('line-changed');
        }
    }

    #[\Livewire\Attributes\On('line-changed')]
    public function refreshLine(): void {}

    public function remind(PurchaseLine $line): void
    {
        $this->attempt(function () use ($line) {
            $n = $line->remind($this->doc(), $this->me());
            $this->toast($n === 1 ? 'Reminder sent.' : 'Reminders sent.');
        });
    }

    public function render(PurchaseLine $line)
    {
        $l = $line->forDoc($this->doc());
        $people = [];
        $why = null;
        $job = '';
        if ($this->modal === 'give' && $l) {
            $picker = app(\App\Services\PeoplePicker::class);
            $job = \App\Services\PeoplePicker::job($this->step, collect($l['steps'])->firstWhere('key', $this->step));
            $fit = $picker->fit($job, $l['doc']['company']);
            $people = $picker->rows($fit, 'user_id', $l['doc']['company']);
            $why = $picker->why($job, $l['doc']['company'], $fit->count());
        }

        // What this person may do after the receipt: hand over what is at the site, confirm what was handed to them.
        $svc = app(HandoverService::class);
        $side = $l && collect($l['steps'])->contains('key', 'handover');
        $orders = $side ? $this->orders() : collect();
        $canGive = $side && $orders->contains(fn (PurchaseOrder $o) => $svc->totals($o)['at'] > 0 && $svc->mayGive($o, $this->me()));
        $waits = $side ? Handover::whereIn('purchase_order_id', $orders->pluck('id'))->where('status', 'open')->get()->filter(fn (Handover $h) => $svc->mayConfirm($h, $this->me())) : collect();
        $ho = null;
        if ($this->modal === 'handover' && ($po = $orders->firstWhere('id', $this->hpo))) {
            $rec = $svc->receivers($po);
            $asked = $svc->requisition($po)?->requester_id;
            $jobs = \App\Models\Employee::whereIn('user_id', $rec->pluck('id'))->with('post:id,name', 'unit:id,name')->get()->keyBy('user_id');
            $ho = ['po' => $po->loadMissing('items', 'site:id,name'), 'lines' => $svc->lines($po),
                'people' => $rec->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'sub' => trim(($jobs[$u->id]?->post?->name ?? '').', '.($jobs[$u->id]?->unit?->name ?? ''), ', '), 'tag' => $u->id === $asked ? 'Asked for it' : '', 'cap' => ''])->all()];
        }
        $cf = $this->modal === 'confirm' ? Handover::with('items.orderItem:id,name,unit', 'giver:id,name', 'order:id,number', 'site:id,name')->find($this->hid) : null;

        return view('livewire.line.card', ['line' => $l, 'may' => $l ? $line->mayDirect($l, $this->me()) : false,
            'people' => $people, 'why' => $why, 'job' => $job, 'canGive' => $canGive, 'canConfirm' => $waits->isNotEmpty(), 'ho' => $ho, 'cf' => $cf]);
    }
}
