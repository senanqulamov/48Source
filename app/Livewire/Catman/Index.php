<?php

namespace App\Livewire\Catman;

use App\Livewire\Concerns\Page;
use App\Models\CategoryPlan;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CategoryStrategy;
use App\Support\Money;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Category management')]
class Index extends Component
{
    use Page;

    #[Url]
    public int $year = 0;

    public ?int $sel = null;

    public array $f = ['strategy' => 'routine', 'target' => '', 'lead_id' => '', 'review_on' => '', 'note' => ''];

    public function mount(): void
    {
        $this->need('catalog');
        abort_unless($this->me()->isSourcing(), 403);
        $this->year = $this->year ?: (int) now()->format('Y');
    }

    public function openCategory(int $id, CategoryStrategy $svc): void
    {
        $this->sel = $id;
        $plan = CategoryPlan::where('category_id', $id)->first();
        $auto = collect($svc->rows($this->year))->firstWhere('category.id', $id)['auto'] ?? 'routine';
        $this->f = [
            'strategy' => $plan?->strategy ?? $auto,
            'target' => $plan?->target_saving_cents !== null ? Money::input($plan->target_saving_cents) : '',
            'lead_id' => $plan?->lead_id ?? '',
            'review_on' => $plan?->review_on?->toDateString() ?? '',
            'note' => (string) ($plan?->note ?? ''),
        ];
        $this->modal = 'category';
    }

    public function savePlan(CategoryStrategy $svc): void
    {
        $this->need('catalog', 'E');
        if ($this->sel && $this->attempt(function () use ($svc) {
            try {
                $target = trim((string) $this->f['target']) === '' ? null : Money::parse($this->f['target']);
            } catch (\InvalidArgumentException) {
                throw new \App\Exceptions\BusinessRule('The savings target is not a valid amount.');
            }
            $svc->savePlan($this->sel, [
                'strategy' => $this->f['strategy'],
                'target_saving_cents' => $target,
                'lead_id' => $this->f['lead_id'] ?: null,
                'review_on' => $this->f['review_on'] ?: null,
                'note' => trim((string) $this->f['note']) ?: null,
            ]);
        }, 'Category plan saved.')) {
            $this->modal = null;
        }
    }

    public function render(CategoryStrategy $svc)
    {
        $rows = $svc->rows($this->year);
        $fmt = fn ($c) => Money::format((int) $c, 'USD', false);
        $withPlan = $rows->whereNotNull('plan')->count();
        $strip = [
            ['l' => 'Categories', 'v' => $rows->count(), 's' => 'with spend or suppliers'],
            ['l' => 'With a strategy', 'v' => $withPlan, 's' => 'have a category plan', 'c' => $withPlan ? '' : 'warn'],
            ['l' => 'Strategic & bottleneck', 'v' => $rows->whereIn('quadrant', ['strategic', 'bottleneck'])->count(), 's' => 'need supply security'],
            ['l' => 'Spend covered', 'v' => $fmt($rows->sum('spend')), 's' => 'across all categories'],
        ];

        $drawer = null;
        if ($this->modal === 'category' && $this->sel) {
            $row = $rows->firstWhere('category.id', $this->sel);
            if ($row) {
                $drawer = ['row' => $row, 'suppliers' => Supplier::where('category_id', $this->sel)->orderByDesc('rating_tenths')->limit(8)->get(['id', 'name', 'status', 'rating_tenths'])];
            }
        }

        return view('livewire.catman.index', [
            'rows' => $rows, 'strip' => $strip, 'fmt' => $fmt, 'drawer' => $drawer,
            'leads' => $this->modal === 'category' ? User::where('status', 'active')->whereIn('role', ['admin', 'buyer'])->orderBy('name')->get(['id', 'name']) : collect(),
            'years' => range((int) now()->format('Y'), (int) now()->format('Y') - 3),
        ]);
    }
}
