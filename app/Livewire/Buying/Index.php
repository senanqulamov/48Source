<?php

namespace App\Livewire\Buying;

use App\Livewire\Concerns\Page;
use App\Models\BuyingPolicy;
use App\Models\Category;
use App\Models\Contract;
use App\Models\Supplier;
use App\Services\BuyingGuide;
use App\Support\Money;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Guided buying')]
class Index extends Component
{
    use Page;

    public string $tab = 'guide';

    /** The guide picker. */
    public ?int $categoryId = null;

    public string $amount = '';

    /** The policy form. */
    public array $f = ['id' => null, 'category_id' => '', 'channel' => 'rfq', 'preferred_supplier_id' => '', 'contract_id' => '', 'threshold' => '', 'require_quotes' => 0, 'note' => '', 'is_active' => true];

    public function mount(): void
    {
        $this->need('buying');
        abort_unless($this->me()->isSourcing(), 403);
    }

    public function edit(?int $id = null): void
    {
        $this->need('buying', 'E');
        if ($id && $p = BuyingPolicy::find($id)) {
            $this->f = ['id' => $p->id, 'category_id' => $p->category_id ?? '', 'channel' => $p->channel, 'preferred_supplier_id' => $p->preferred_supplier_id ?? '', 'contract_id' => $p->contract_id ?? '', 'threshold' => $p->threshold_cents !== null ? Money::input($p->threshold_cents) : '', 'require_quotes' => $p->require_quotes, 'note' => (string) $p->note, 'is_active' => $p->is_active];
        } else {
            $this->f = ['id' => null, 'category_id' => '', 'channel' => 'rfq', 'preferred_supplier_id' => '', 'contract_id' => '', 'threshold' => '', 'require_quotes' => 0, 'note' => '', 'is_active' => true];
        }
        $this->modal = 'policy';
    }

    public function save(): void
    {
        $this->need('buying', 'E');
        if ($this->attempt(function () {
            try {
                $threshold = trim((string) $this->f['threshold']) === '' ? null : Money::parse($this->f['threshold']);
            } catch (\InvalidArgumentException) {
                throw new \App\Exceptions\BusinessRule('The threshold is not a valid amount.');
            }
            if (! array_key_exists($this->f['channel'], BuyingPolicy::CHANNELS)) {
                throw new \App\Exceptions\BusinessRule('Choose a valid channel.');
            }
            $policy = $this->f['id'] ? BuyingPolicy::findOrFail($this->f['id']) : new BuyingPolicy;
            $policy->fill([
                'category_id' => $this->f['category_id'] ?: null,
                'channel' => $this->f['channel'],
                'preferred_supplier_id' => $this->f['preferred_supplier_id'] ?: null,
                'contract_id' => $this->f['contract_id'] ?: null,
                'threshold_cents' => $threshold,
                'require_quotes' => max(0, min(9, (int) $this->f['require_quotes'])),
                'note' => trim((string) $this->f['note']) ?: null,
                'is_active' => (bool) $this->f['is_active'],
            ])->save();
            \App\Support\Audit::log('Buying', $this->f['id'] ? 'Updated a buying policy' : 'Added a buying policy');
        }, 'Buying policy saved.')) {
            $this->modal = null;
        }
    }

    public function delete(int $id): void
    {
        $this->need('buying', 'E');
        BuyingPolicy::where('id', $id)->delete();
        $this->toast('Buying policy removed.');
    }

    public function render(BuyingGuide $guide)
    {
        $amountCents = null;
        if (trim($this->amount) !== '') {
            try {
                $amountCents = Money::parse($this->amount);
            } catch (\InvalidArgumentException) {
                $amountCents = null;
            }
        }
        $policy = $guide->resolve($this->categoryId);
        $plan = $guide->guide($policy, $amountCents);
        $offPolicy = $guide->offPolicy($this->me());
        $strip = [
            ['l' => 'Policies set', 'v' => BuyingPolicy::where('is_active', true)->count(), 's' => 'active buying rules'],
            ['l' => 'Categories covered', 'v' => BuyingPolicy::where('is_active', true)->whereNotNull('category_id')->distinct('category_id')->count('category_id'), 's' => 'of '.Category::count().' categories'],
            ['l' => 'Off-policy orders', 'v' => $offPolicy->count(), 's' => 'last 90 days', 'c' => $offPolicy->count() ? 'warn' : ''],
            ['l' => 'Off-policy value', 'v' => Money::format((int) $offPolicy->sum('spent'), 'USD', false), 's' => 'bought off the preferred supplier', 'c' => $offPolicy->sum('spent') ? 'warn' : ''],
        ];

        return view('livewire.buying.index', [
            'strip' => $strip, 'policies' => $guide->policies(), 'policy' => $policy, 'plan' => $plan,
            'contracts' => $guide->contractsFor($this->categoryId), 'offPolicy' => $offPolicy,
            'categories' => Category::options(),
            'suppliers' => $this->modal === 'policy' ? Supplier::orderBy('name')->get(['id', 'name']) : collect(),
            'contractOptions' => $this->modal === 'policy' ? Contract::whereIn('status', ['active', 'draft'])->orderBy('number')->get(['id', 'number', 'title']) : collect(),
        ]);
    }
}
