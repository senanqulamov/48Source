<?php

namespace App\Livewire\Line;

use App\Livewire\Concerns\Page;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Models\Rfq;
use App\Services\PurchasePeek;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The purchase at a glance, and the drawer behind every part of it. One per page: the document flow and
 * the people of "Who does what" open the same drawer.
 */
class Peek extends Component
{
    use Page;

    #[Locked]
    public string $type;

    #[Locked]
    public int $docId;

    #[Locked]
    public bool $row = true;

    public string $key = '';

    public function mount(string $type, int $docId, bool $row = true): void
    {
        abort_unless($this->me()->isSourcing() && in_array($type, ['requisition', 'rfq', 'purchase_order'], true), 403);
        $this->type = $type;
        $this->docId = $docId;
        $this->row = $row;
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

    #[On('peek')]
    public function show(string $key): void
    {
        $this->key = preg_match('/^[a-z]{2,6}(:\d{1,12})?$/', $key) ? $key : '';
    }

    public function shut(): void
    {
        $this->key = '';
    }

    /** A hand-over or a confirmation is done in the card of the steps; the drawer makes way for its window. */
    public function act(string $what): void
    {
        $this->key = '';
        $this->dispatch('line-act', what: $what === 'cf' ? 'cf' : 'ho');
    }

    #[On('line-changed')]
    public function refreshLine(): void {}

    public function render(PurchasePeek $peek)
    {
        $p = $peek->for($this->doc(), $this->me());
        $drawer = $this->key !== '' ? $p->drawer($this->key) : null;
        if ($this->key !== '' && ! $drawer) {
            $this->key = '';
        }

        return view('livewire.line.peek', ['tiles' => $this->row ? $p->tiles() : [], 'd' => $drawer]);
    }
}
