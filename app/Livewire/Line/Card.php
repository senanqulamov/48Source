<?php

namespace App\Livewire\Line;

use App\Livewire\Concerns\Page;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Models\Rfq;
use App\Models\User;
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

        return view('livewire.line.card', ['line' => $l, 'may' => $l ? $line->mayDirect($l, $this->me()) : false,
            'people' => $people, 'why' => $why, 'job' => $job]);
    }
}
