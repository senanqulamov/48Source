<?php

namespace App\Livewire\Catman;

use App\Livewire\Concerns\Page;
use App\Models\CategoryPlan;
use App\Models\SavingsInitiative;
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

    public string $tab = 'matrix';

    public ?int $sel = null;

    public array $f = ['strategy' => 'routine', 'target' => '', 'lead_id' => '', 'review_on' => '', 'note' => ''];

    public array $inf = ['title' => '', 'lever' => 'negotiate', 'target' => '', 'owner_id' => ''];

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
        $this->inf = ['title' => '', 'lever' => 'negotiate', 'target' => '', 'owner_id' => ''];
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
                'strategy' => $this->f['strategy'], 'target_saving_cents' => $target,
                'lead_id' => $this->f['lead_id'] ?: null, 'review_on' => $this->f['review_on'] ?: null,
                'note' => trim((string) $this->f['note']) ?: null,
            ]);
        }, 'Category plan saved.')) {
        }
    }

    public function addInitiative(): void
    {
        $this->need('catalog', 'E');
        if ($this->sel && $this->attempt(function () {
            if (trim($this->inf['title']) === '') {
                throw new \App\Exceptions\BusinessRule('A savings initiative needs a title.');
            }
            $target = trim((string) $this->inf['target']) === '' ? 0 : (Money::parse($this->inf['target']) ?? 0);
            SavingsInitiative::create([
                'category_id' => $this->sel, 'title' => trim($this->inf['title']),
                'lever' => array_key_exists($this->inf['lever'], SavingsInitiative::LEVERS) ? $this->inf['lever'] : 'negotiate',
                'target_cents' => $target, 'stage' => 'identified', 'owner_id' => $this->inf['owner_id'] ?: null,
            ]);
        }, 'Savings initiative added.')) {
            $this->inf = ['title' => '', 'lever' => 'negotiate', 'target' => '', 'owner_id' => ''];
        }
    }

    public function advanceInitiative(int $id): void
    {
        $this->need('catalog', 'E');
        if ($i = SavingsInitiative::find($id)) {
            $next = ['identified' => 'in_progress', 'in_progress' => 'realized', 'realized' => 'realized'][$i->stage];
            $i->update(['stage' => $next]);
            $this->toast('Initiative moved to '.SavingsInitiative::STAGES[$next].'.');
        }
    }

    public function deleteInitiative(int $id): void
    {
        $this->need('catalog', 'E');
        SavingsInitiative::where('id', $id)->delete();
        $this->toast('Initiative removed.');
    }

    public function render(CategoryStrategy $svc)
    {
        $rows = $svc->rows($this->year);
        $fmt = fn ($c) => Money::format((int) $c, 'USD', false);
        $withPlan = $rows->whereNotNull('plan')->count();

        $byStage = SavingsInitiative::selectRaw('stage, count(*) as n, sum(target_cents) as t')->groupBy('stage')->get()->keyBy('stage');
        $pipeline = [];
        foreach (SavingsInitiative::STAGES as $k => $label) {
            $pipeline[$k] = ['label' => $label, 'n' => (int) ($byStage[$k]->n ?? 0), 'cents' => (int) ($byStage[$k]->t ?? 0)];
        }

        $strip = [
            ['l' => 'Categories', 'v' => $rows->count(), 's' => 'with spend or suppliers'],
            ['l' => 'With a strategy', 'v' => $withPlan, 's' => 'have a category plan', 'c' => $withPlan ? '' : 'warn'],
            ['l' => 'Pipeline target', 'v' => $fmt(array_sum(array_column($pipeline, 'cents'))), 's' => 'savings identified'],
            ['l' => 'Realized', 'v' => $fmt($pipeline['realized']['cents']), 's' => $pipeline['realized']['n'].' initiatives banked'],
        ];

        $drawer = null;
        if ($this->modal === 'category' && $this->sel) {
            $row = $rows->firstWhere('category.id', $this->sel);
            if ($row) {
                $drawer = [
                    'row' => $row,
                    'suppliers' => Supplier::where('category_id', $this->sel)->orderByDesc('rating_tenths')->limit(8)->get(['id', 'name', 'status', 'rating_tenths']),
                    'initiatives' => SavingsInitiative::where('category_id', $this->sel)->latest('id')->get(),
                ];
            }
        }

        return view('livewire.catman.index', [
            'rows' => $rows, 'strip' => $strip, 'fmt' => $fmt, 'drawer' => $drawer,
            'matrix' => $svc->matrixSvg($rows), 'pipeline' => $pipeline,
            'initiatives' => $this->tab === 'pipeline' ? SavingsInitiative::with('category:id,name', 'owner:id,name')->orderByDesc('target_cents')->limit(60)->get()->sortBy(fn ($i) => ['realized' => 0, 'in_progress' => 1, 'identified' => 2][$i->stage] ?? 3)->values() : collect(),
            'leads' => $this->modal === 'category' ? User::where('status', 'active')->whereIn('role', ['admin', 'buyer'])->orderBy('name')->get(['id', 'name']) : collect(),
            'years' => range((int) now()->format('Y'), (int) now()->format('Y') - 3),
        ]);
    }
}
