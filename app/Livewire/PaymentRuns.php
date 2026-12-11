<?php

namespace App\Livewire;

use App\Livewire\Concerns\Page;
use App\Models\Currency;
use App\Models\PaymentRun;
use App\Models\Supplier;
use App\Services\PaymentRunService;
use App\Services\RateService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Payment runs')]
class PaymentRuns extends Component
{
    use Page;

    #[Url(except: 'runs')]
    public string $tab = 'runs';

    /** The run shown in the drawer. */
    #[Url(except: '')]
    public string $open = '';

    public array $n = ['pay_on' => '', 'due_by' => '', 'currency' => ''];

    /** @var array<int, bool> invoices ticked for the new run */
    public array $pick = [];

    public array $t = ['supplier_id' => '', 'account' => '', 'percent' => '', 'days' => ''];

    public function mount(RateService $rates): void
    {
        abort_unless($this->me()->isSourcing(), 403);
        $this->tab = in_array($this->tab, ['runs', 'terms'], true) ? $this->tab : 'runs';
        if ($this->open !== '') {
            $this->modal = 'run';
        }
        $this->n = ['pay_on' => \App\Support\UserTime::now()->addDay()->toDateString(), 'due_by' => \App\Support\UserTime::now()->addDays(7)->toDateString(), 'currency' => $rates->base()];
    }

    public function start(): void
    {
        $this->need('invoices', 'E');
        $this->pick = [];
        $this->modal = 'new';
    }

    public function create(PaymentRunService $runs): void
    {
        $this->need('invoices', 'E');
        $run = null;
        if ($this->attempt(function () use ($runs, &$run) {
            $run = $runs->create($this->me(), (string) $this->n['pay_on'], (string) $this->n['currency'], array_keys(array_filter($this->pick)));
        }, 'Payment run created. It now needs an approval.')) {
            $this->open = $run->number;
            $this->modal = 'run';
        }
    }

    public function show(string $number): void
    {
        $this->open = $number;
        $this->modal = 'run';
    }

    public function act(PaymentRunService $runs, string $what): void
    {
        $this->need('invoices', 'E');
        $run = PaymentRun::where('number', $this->open)->firstOrFail();
        $this->attempt(fn () => match ($what) {
            'approve' => $runs->approve($run, $this->me()),
            'paid' => $runs->markPaid($run, $this->me()),
            'cancel' => $runs->cancel($run, $this->me()),
        }, ['approve' => 'Payment run approved.', 'paid' => 'Payment run marked as paid. The invoices are paid.', 'cancel' => 'Payment run cancelled.'][$what]);
    }

    public function editTerms(int $supplierId): void
    {
        $this->need('invoices', 'E');
        $s = Supplier::findOrFail($supplierId);
        $this->t = ['supplier_id' => $s->id, 'account' => (string) $s->bank_account, 'percent' => $s->early_discount_bp ? rtrim(rtrim(number_format($s->early_discount_bp / 100, 2, '.', ''), '0'), '.') : '', 'days' => (string) ($s->early_discount_days ?? '')];
        $this->modal = 'terms';
    }

    public function saveTerms(PaymentRunService $runs): void
    {
        $this->need('invoices', 'E');
        if ($this->attempt(fn () => $runs->setTerms($this->me(), Supplier::findOrFail((int) $this->t['supplier_id']), $this->t['account'], $this->t['percent'], $this->t['days']), 'Payment details saved.')) {
            $this->modal = null;
        }
    }

    public function render(PaymentRunService $runs)
    {
        $run = $this->modal === 'run' && $this->open !== '' ? PaymentRun::where('number', $this->open)->with('items.supplier', 'items.invoice.order:id,number', 'creator', 'approver')->first() : null;
        $waiting = \App\Models\Invoice::where('status', 'approved')->get(['id', 'currency', 'total_cents', 'tax_cents', 'due_on']);

        return view('livewire.payment-runs', [
            'runs' => PaymentRun::with('creator:id,name')->withCount('items')->latest('id')->limit(100)->get(), 'run' => $run,
            'candidates' => $this->modal === 'new' ? $runs->candidates((string) $this->n['currency'], (string) ($this->n['due_by'] ?: '9999-12-31'), (string) $this->n['pay_on']) : collect(),
            'currencies' => Currency::where('active', true)->orderBy('code')->pluck('code')->all(),
            'suppliers' => $this->tab === 'terms' ? Supplier::where('status', 'active')->orderBy('name')->get(['id', 'name', 'bank_account', 'early_discount_bp', 'early_discount_days']) : collect(),
            'waiting' => $waiting->groupBy('currency')->map(fn ($g) => (int) $g->sum(fn ($i) => $i->payableCents())), 'waitingCount' => $waiting->count(),
            'overdue' => $waiting->filter(fn ($i) => $i->due_on && $i->due_on->isPast() && ! $i->due_on->isToday())->count(),
            'canEdit' => $this->me()->allowed('invoices', 'E'),
        ]);
    }
}
