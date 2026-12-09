<?php

namespace App\Livewire\Risk;

use App\Livewire\Concerns\Page;
use App\Models\RiskAlert;
use App\Models\Supplier;
use App\Models\SupplierAction;
use App\Models\SupplierRiskScore;
use App\Services\RiskService;
use App\Services\SupplierInsightService;
use App\Support\Money;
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

    public string $tab = 'register';

    #[Url(except: '')]
    public string $band = '';

    /** The supplier open in the drawer. */
    public ?int $sel = null;

    /** The mitigation-task form. */
    public array $t = ['title' => '', 'due_on' => '', 'detail' => ''];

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

    public function openSupplier(int $id): void
    {
        $this->sel = $id;
        $this->t = ['title' => '', 'due_on' => now()->addDays(14)->toDateString(), 'detail' => ''];
        $this->modal = 'supplier';
    }

    public function requestDocuments(SupplierInsightService $service): void
    {
        $this->need('suppliers', 'E');
        $s = Supplier::find($this->sel);
        if ($s) {
            $this->attempt(fn () => $service->addAction($s, $this->me(), 'Provide updated compliance documents', now()->addDays(14)->toDateString(), 'Requested from the supplier risk review.'), 'Document request sent to the supplier.');
        }
    }

    public function addTask(SupplierInsightService $service): void
    {
        $this->need('suppliers', 'E');
        $s = Supplier::find($this->sel);
        if ($s && $this->attempt(fn () => $service->addAction($s, $this->me(), $this->t['title'], $this->t['due_on'] ?: now()->addDays(14)->toDateString(), $this->t['detail'] ?: null), 'Mitigation task added.')) {
            $this->t = ['title' => '', 'due_on' => now()->addDays(14)->toDateString(), 'detail' => ''];
        }
    }

    public function completeTask(int $id, SupplierInsightService $service): void
    {
        $this->need('suppliers', 'E');
        if ($a = SupplierAction::find($id)) {
            $service->completeAction($a);
            $this->toast('Task closed.');
        }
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

    /** The five driver bars for a score, worst first, for a clean read. */
    public static function drivers(SupplierRiskScore $s): array
    {
        $d = ['financial' => 'Financial', 'delivery' => 'Delivery', 'quality' => 'Quality', 'compliance' => 'Compliance', 'concentration' => 'Concentration'];
        $out = [];
        foreach ($d as $k => $label) {
            $v = (int) $s->$k;
            $out[] = ['key' => $k, 'label' => $label, 'value' => $v, 'tone' => $v >= 60 ? 'bad' : ($v >= 35 ? 'warn' : 'ok')];
        }

        return $out;
    }

    public function render()
    {
        $scores = SupplierRiskScore::with('supplier:id,name,status')
            ->when($this->band, fn ($q) => $q->where('band', $this->band))
            ->orderByDesc('total')->get();
        $all = SupplierRiskScore::selectRaw('band, count(*) as n')->groupBy('band')->pluck('n', 'band');
        $alerts = RiskAlert::where('status', 'open')->with('supplier:id,name')->orderByRaw("severity = 'bad' desc")->latest('id')->limit(40)->get();
        $tasks = SupplierAction::where('status', 'open')->with('supplier:id,name')->orderBy('due_on')->limit(40)->get();
        $neverScored = ! SupplierRiskScore::exists();
        $strip = [
            ['l' => 'High risk', 'v' => (int) ($all['high'] ?? 0), 's' => 'need action now', 'c' => ($all['high'] ?? 0) ? 'bad' : ''],
            ['l' => 'Medium risk', 'v' => (int) ($all['medium'] ?? 0), 's' => 'watch closely', 'c' => ($all['medium'] ?? 0) ? 'warn' : ''],
            ['l' => 'Low risk', 'v' => (int) ($all['low'] ?? 0), 's' => 'within tolerance'],
            ['l' => 'Open alerts', 'v' => $alerts->count(), 's' => 'across all suppliers', 'c' => $alerts->count() ? 'warn' : ''],
            ['l' => 'Mitigation tasks', 'v' => $tasks->count(), 's' => 'open and assigned', 'c' => $tasks->count() ? 'warn' : ''],
        ];

        $drawer = null;
        if ($this->modal === 'supplier' && $this->sel) {
            $score = SupplierRiskScore::where('supplier_id', $this->sel)->first();
            $s = Supplier::find($this->sel);
            if ($s) {
                $drawer = [
                    'supplier' => $s, 'score' => $score,
                    'drivers' => $score ? self::drivers($score) : [],
                    'facts' => $score?->detail ?? [],
                    'tasks' => SupplierAction::where('supplier_id', $s->id)->where('status', 'open')->orderBy('due_on')->get(),
                    'alerts' => RiskAlert::where('supplier_id', $s->id)->where('status', '!=', 'closed')->get(),
                ];
            }
        }

        return view('livewire.risk.index', compact('scores', 'alerts', 'tasks', 'strip', 'neverScored', 'drawer') + [
            'quick' => ['' => ['All', SupplierRiskScore::count()], 'high' => ['High', (int) ($all['high'] ?? 0)], 'medium' => ['Medium', (int) ($all['medium'] ?? 0)], 'low' => ['Low', (int) ($all['low'] ?? 0)]],
            'money' => fn ($c) => Money::format((int) $c, 'USD', false),
        ]);
    }
}
