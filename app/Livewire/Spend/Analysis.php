<?php

namespace App\Livewire\Spend;

use App\Livewire\Concerns\Page;
use App\Services\ReportService;
use App\Services\RequisitionService;
use App\Services\SpendAnalysisService;
use App\Support\Chart;
use App\Support\Money;
use App\Support\Sheet;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Spend analysis')]
class Analysis extends Component
{
    use Page;

    #[Url]
    public int $year = 0;

    #[Url(except: 'category')]
    public string $dim = 'category';

    /** The drill-through drawer: which breakdown row is open. */
    public string $drill = '';

    /** Drill one level deeper, in the same drawer: a single order's detail. */
    public int $poId = 0;

    public function openPo(int $id): void
    {
        $this->poId = $id;
    }

    public function backToOrders(): void
    {
        $this->poId = 0;
    }

    public function mount(): void
    {
        $this->need('spend');
        abort_unless($this->me()->isSourcing(), 403);
        $this->year = $this->year ?: (int) now()->format('Y');
        $this->dim = in_array($this->dim, ['category', 'supplier', 'department', 'month'], true) ? $this->dim : 'category';
    }

    public function setDim(string $dim): void
    {
        $this->dim = in_array($dim, ['category', 'supplier', 'department', 'month'], true) ? $dim : 'category';
        $this->drill = '';
    }

    public function drillTo(string $value): void
    {
        $this->drill = $value;
        $this->poId = 0;
        $this->modal = 'drill';
    }

    /** Turn a consolidation opportunity into a draft requisition for a single competitive request. */
    public function consolidate(SpendAnalysisService $svc, RequisitionService $service)
    {
        $this->need('requisitions', 'C');
        $o = $svc->overview($this->me(), $this->year, 'supplier');
        $tail = $o['tailSuppliers'];
        $req = null;
        $ok = $this->attempt(function () use ($service, $tail, &$req) {
            if ($tail->isEmpty()) {
                throw new \App\Exceptions\BusinessRule('There is no tail to consolidate yet.');
            }
            $note = 'Consolidation of tail spend: '.$tail->count().' small suppliers worth '.Money::format((int) $tail->sum('cents'), 'USD', false).'. Run one competitive request to replace them.';
            $req = $service->save($this->me(), [
                'title' => 'Consolidation RFQ - tail spend '.$this->year,
                'currency' => 'USD',
                'justification' => $note,
            ], [[
                'name' => 'Consolidated requirement',
                'quantity' => '1',
                'unit' => 'lot',
                'est_price' => Money::input((int) $tail->sum('cents')),
            ]]);
        });
        if ($ok && $req) {
            session()->flash('toast', "{$req->number} started from the consolidation opportunity.");

            return $this->redirectRoute('requisitions.edit', $req->number, navigate: true);
        }
    }

    public function export(SpendAnalysisService $svc)
    {
        $o = $svc->overview($this->me(), $this->year, $this->dim);
        $rows = $o['rows']->map(fn ($r) => [$r['name'], number_format($r['cents'] / 100, 2, '.', ''), $r['orders']])->all();

        return Sheet::download("spend-analysis-{$this->year}", [ucfirst($this->dim), 'Committed', 'Orders'], $rows, 'xlsx');
    }

    /** Orders behind one breakdown value, for the drill-through drawer. */
    private function ordersFor(string $value)
    {
        $records = app(ReportService::class)->analysis($this->me(), $this->year)['records'];
        $key = match ($this->dim) {
            'supplier' => fn ($o) => $o->supplier->name,
            'department' => fn ($o) => $o->buyer?->department ?: 'No department',
            'month' => fn ($o) => $o->created_at->format('F'),
            default => fn ($o) => $o->rfq?->category?->name ?? 'No category',
        };

        return $records->filter(fn ($o) => $key($o) === $value)->take(50)->values();
    }

    public function render(SpendAnalysisService $svc)
    {
        $o = $svc->overview($this->me(), $this->year, $this->dim);
        $fmt = fn ($c) => Money::format((int) $c, 'USD', false);
        $strip = [
            ['l' => 'Committed spend', 'v' => $fmt($o['total']), 's' => $o['count'].' orders in '.$o['year']],
            ['l' => 'Under contract', 'v' => $o['coveredPct'].'%', 's' => $fmt($o['covered']), 'c' => $o['coveredPct'] >= 60 ? '' : 'warn'],
            ['l' => 'Off contract', 'v' => $o['offPct'].'%', 's' => $fmt($o['off']).' maverick risk', 'c' => $o['offPct'] > 40 ? 'bad' : ($o['offPct'] > 20 ? 'warn' : '')],
            ['l' => 'Top 5 suppliers', 'v' => $o['top5Pct'].'%', 's' => 'of all spend', 'c' => $o['top5Pct'] > 70 ? 'warn' : ''],
            ['l' => 'Classified', 'v' => $o['classifiedPct'].'%', 's' => $fmt($o['unclassified']).' uncategorised', 'c' => $o['classifiedPct'] < 80 ? 'warn' : ''],
            ['l' => 'Savings leakage', 'v' => $fmt($o['leakage']), 's' => 'awards above the average quote', 'c' => $o['leakage'] > 0 ? 'warn' : ''],
        ];
        $area = Chart::area(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'], array_map(fn ($c) => intdiv((int) $c, 100), array_values($o['months'])), '$');
        $donut = Chart::donut([
            ['Under contract', intdiv($o['covered'], 100), 'var(--ok)'],
            ['Off contract', intdiv($o['off'], 100), 'var(--warn)'],
        ], $o['coveredPct'].'%', 'under contract');
        $max = max(1, (int) $o['rows']->max('cents'));

        $drawerOrders = $this->modal === 'drill' && $this->drill !== '' && ! $this->poId ? $this->ordersFor($this->drill) : collect();
        $po = $this->modal === 'drill' && $this->poId
            ? \App\Models\PurchaseOrder::visibleTo($this->me())->with(['items', 'supplier', 'buyer', 'rfq.category'])->whereKey($this->poId)->first()
            : null;

        return view('livewire.spend.analysis', [
            'o' => $o, 'strip' => $strip, 'area' => $area, 'donut' => $donut, 'max' => $max,
            'facts' => [['Top 5 suppliers', $o['top5Pct'].'%', '', false], ['Suppliers in the tail', $o['tailCount'], '', true], ['Tail spend', $fmt($o['tailSpend']), '', false], ['Savings vs average quote', $fmt($o['savingsVsAverage']), '', false]],
            'drawerOrders' => $drawerOrders, 'po' => $po, 'canRequest' => $this->me()->allowed('requisitions', 'C'),
            'years' => range((int) now()->format('Y'), (int) now()->format('Y') - 3), 'fmt' => $fmt,
        ]);
    }
}
