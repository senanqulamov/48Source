<?php

namespace App\Livewire\Risk;

use App\Livewire\Concerns\Page;
use App\Models\RiskAlert;
use App\Models\Supplier;
use App\Models\SupplierRiskScore;
use App\Services\RiskService;
use App\Support\Sheet;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Supplier risk')]
class Index extends Component
{
    use Page;

    #[Url(except: '')]
    public string $band = '';

    public function mount(): void
    {
        $this->need('suppliers');
        abort_unless($this->me()->isSourcing(), 403);
    }

    public function recompute(RiskService $risk): void
    {
        $this->need('suppliers', 'E');
        $this->attempt(function () use ($risk) {
            $risk->recompute();
            \App\Support\Audit::log('Risk', 'Recomputed supplier risk');
        }, 'Supplier risk recalculated.');
    }

    public function ack(int $alert): void
    {
        $this->need('suppliers', 'E');
        RiskAlert::where('id', $alert)->update(['status' => 'ack']);
        $this->toast('Alert acknowledged.');
    }

    public function export()
    {
        $rows = SupplierRiskScore::with('supplier:id,name')->get()->map(fn ($s) => [$s->supplier?->name, $s->total, SupplierRiskScore::BANDS[$s->band] ?? $s->band, $s->financial, $s->delivery, $s->quality, $s->compliance, $s->concentration])->all();

        return Sheet::download('supplier-risk', ['Supplier', 'Total', 'Band', 'Financial', 'Delivery', 'Quality', 'Compliance', 'Concentration'], $rows, 'xlsx');
    }

    public function render()
    {
        $scores = SupplierRiskScore::with('supplier:id,name,status')
            ->when($this->band, fn ($q) => $q->where('band', $this->band))
            ->orderByDesc('total')->get();
        $all = SupplierRiskScore::selectRaw('band, count(*) as n')->groupBy('band')->pluck('n', 'band');
        $alerts = RiskAlert::where('status', 'open')->with('supplier:id,name')->orderByRaw("severity = 'bad' desc")->latest('id')->limit(30)->get();
        $neverScored = ! SupplierRiskScore::exists();
        $strip = [
            ['l' => 'High risk', 'v' => (int) ($all['high'] ?? 0), 's' => 'need action now', 'c' => ($all['high'] ?? 0) ? 'bad' : ''],
            ['l' => 'Medium risk', 'v' => (int) ($all['medium'] ?? 0), 's' => 'watch closely', 'c' => ($all['medium'] ?? 0) ? 'warn' : ''],
            ['l' => 'Low risk', 'v' => (int) ($all['low'] ?? 0), 's' => 'within tolerance'],
            ['l' => 'Open alerts', 'v' => $alerts->count(), 's' => 'across all suppliers', 'c' => $alerts->count() ? 'warn' : ''],
            ['l' => 'Suppliers scored', 'v' => $scores->count() ?: SupplierRiskScore::count(), 's' => 'of '.Supplier::count().' on record'],
        ];

        return view('livewire.risk.index', compact('scores', 'alerts', 'strip', 'neverScored') + [
            'quick' => ['' => ['All', SupplierRiskScore::count()], 'high' => ['High', (int) ($all['high'] ?? 0)], 'medium' => ['Medium', (int) ($all['medium'] ?? 0)], 'low' => ['Low', (int) ($all['low'] ?? 0)]],
        ]);
    }
}
