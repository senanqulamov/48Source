<?php

namespace App\Livewire;

use App\Livewire\Concerns\Page;
use App\Services\CatalogueService;
use App\Support\Money;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Catalogue')]
class Catalogue extends Component
{
    use Page;

    public string $q = '';

    /** @var array<int, string> contract item id => quantity */
    public array $qty = [];

    public string $neededBy = '';

    public string $note = '';

    public function mount(CatalogueService $catalogue): void
    {
        abort_unless($catalogue->may($this->me()), 403);
    }

    public function order(CatalogueService $catalogue): void
    {
        $made = [];
        if ($this->attempt(function () use ($catalogue, &$made) {
            $made = $catalogue->order($this->me(), $this->qty, $this->neededBy ?: null, $this->note);
        })) {
            $this->reset('qty', 'note', 'neededBy');
            $this->modal = null;
            $this->toast('Ordered: '.implode(', ', array_map(fn ($ro) => $ro->number, $made)).'. The supplier was told.');
        }
    }

    public function render(CatalogueService $catalogue)
    {
        $items = $catalogue->items(trim($this->q) ?: null);
        $basket = $catalogue->items()->filter(fn ($i) => trim((string) ($this->qty[$i->id] ?? '')) !== '' && (float) str_replace(',', '.', (string) $this->qty[$i->id]) > 0)
            ->map(function ($i) {
                try {
                    $q = (int) Money::parseQty($this->qty[$i->id]);
                } catch (\Throwable) {
                    $q = 0;
                }

                return ['item' => $i, 'qty' => $q, 'total' => Money::lineTotal($i->unit_price_cents, $q)];
            })->values();

        return view('livewire.catalogue', ['items' => $items, 'basket' => $basket]);
    }
}
