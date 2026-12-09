<?php

namespace App\Livewire\Spend;

use App\Livewire\Concerns\Page;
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
    }

    public function export(SpendAnalysisService $svc)
    {
        $o = $svc->overview($this->me(), $this->year, $this->dim);
        $rows = $o['rows']->map(fn ($r) => [$r['name'], number_format($r['cents'] / 100, 2, '.', ''), $r['orders']])->all();

        return Sheet::download("spend-analysis-{$this->year}", [ucfirst($this->dim), 'Committed', 'Orders'], $rows, 'xlsx');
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
        $rank = Chart::rank($o['rows']->take(8)->map(fn ($r) => [$r['name'], $r['cents'], $fmt($r['cents'])])->all());
        $area = Chart::area(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'], array_map(fn ($c) => intdiv((int) $c, 100), array_values($o['months'])), '$');
        $donut = Chart::donut([
            ['Under contract', intdiv($o['covered'], 100), 'var(--ok)'],
            ['Off contract', intdiv($o['off'], 100), 'var(--warn)'],
        ], $o['coveredPct'].'%', 'under contract');

        return view('livewire.spend.analysis', [
            'o' => $o, 'strip' => $strip, 'rank' => $rank, 'area' => $area, 'donut' => $donut,
            'years' => range((int) now()->format('Y'), (int) now()->format('Y') - 3), 'fmt' => $fmt,
        ]);
    }
}
