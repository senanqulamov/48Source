<?php

namespace App\Livewire\Buying;

use App\Livewire\Concerns\Page;
use App\Models\BuyingPolicy;
use App\Models\Category;
use App\Models\Contract;
use App\Models\Supplier;
use App\Services\BuyingGuide;
use App\Services\RequisitionService;
use App\Support\Money;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Guided buying')]
class Index extends Component
{
    use Page;

    /** The guide picker. */
    public ?int $categoryId = null;

    public string $amount = '';

    public string $need = '';

    /** The policy form. */
    public array $f = ['id' => null, 'category_id' => '', 'channel' => 'rfq', 'preferred_supplier_id' => '', 'contract_id' => '', 'threshold' => '', 'require_quotes' => 0, 'note' => '', 'is_active' => true];

    public function mount(): void
    {
        $this->need('buying');
        abort_unless($this->me()->isSourcing(), 403);
    }

    /** Turn the guidance into a real draft requisition the buyer can finish, in the recommended channel. */
    public function startRequest(BuyingGuide $guide, RequisitionService $service)
    {
        $this->need('requisitions', 'C');
        $amountCents = $this->amountCents();
        $policy = $guide->resolve($this->categoryId);
        $plan = $guide->guide($policy, $amountCents);
        $category = $this->categoryId ? Category::find($this->categoryId) : null;
        $title = trim($this->need) !== '' ? trim($this->need) : ($category?->name ? $category->name.' requirement' : 'New requirement');

        $req = null;
        $ok = $this->attempt(function () use ($service, $plan, $category, $title, $amountCents, &$req) {
            $note = 'Guided buying: use '.(BuyingPolicy::CHANNELS[$plan['channel']] ?? $plan['channel']).'. '.$plan['reason'];
            $req = $service->save($this->me(), [
                'title' => $title,
                'category_id' => $category?->id,
                'currency' => 'USD',
                'justification' => $note,
            ], [[
                'name' => $title,
                'quantity' => '1',
                'unit' => 'pcs',
                'est_price' => $amountCents !== null ? Money::input($amountCents) : '',
            ]]);
        });
        if ($ok && $req) {
            session()->flash('toast', "{$req->number} started. Add the detail and send it for approval.");

            return $this->redirectRoute('requisitions.edit', $req->number, navigate: true);
        }
    }

    /** Create a sensible starting policy for each category that has suppliers, so the desk is not empty. */
    public function seedPolicies(): void
    {
        $this->need('buying', 'E');
        $this->attempt(function () {
            $made = 0;
            foreach (Category::withCount('suppliers')->get() as $c) {
                if (BuyingPolicy::where('category_id', $c->id)->exists()) {
                    continue;
                }
                $preferred = Supplier::where('category_id', $c->id)->where('status', 'active')->orderByDesc('rating_tenths')->first();
                BuyingPolicy::create([
                    'category_id' => $c->id,
                    'channel' => $c->suppliers_count >= 3 ? 'rfq' : 'contract',
                    'preferred_supplier_id' => $preferred?->id,
                    'threshold_cents' => 1000000,
                    'require_quotes' => $c->suppliers_count >= 3 ? 3 : 0,
                    'is_active' => true,
                ]);
                $made++;
            }
            if (! $made) {
                throw new \App\Exceptions\BusinessRule('Every category already has a policy.');
            }
            \App\Support\Audit::log('Buying', "Created {$made} starter buying policies");
        }, 'Starter policies created. Tune them to your process.');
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

    private function amountCents(): ?int
    {
        if (trim($this->amount) === '') {
            return null;
        }
        try {
            return Money::parse($this->amount);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    public function render(BuyingGuide $guide)
    {
        $amountCents = $this->amountCents();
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
            'contracts' => $guide->contractsFor($this->categoryId)->take(5), 'offPolicy' => $offPolicy->take(8), 'offPolicyCount' => $offPolicy->count(),
            'categories' => Category::options(), 'canRequest' => $this->me()->allowed('requisitions', 'C'),
            'suppliers' => $this->modal === 'policy' ? Supplier::orderBy('name')->get(['id', 'name']) : collect(),
            'contractOptions' => $this->modal === 'policy' ? Contract::whereIn('status', ['active', 'draft'])->orderBy('number')->get(['id', 'number', 'title']) : collect(),
        ]);
    }
}
