<?php

namespace App\Livewire;

use App\Livewire\Concerns\Page;
use App\Livewire\Concerns\WithTable;
use App\Models\Approval;
use App\Models\ApprovalDelegation;
use App\Models\ApprovalRule;
use App\Models\Requisition;
use App\Models\User;
use App\Services\ApprovalService;
use App\Support\Money;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** One place for my work: the approvals and the purchase steps that wait for me, what I sent, who does what, and the stand-ins. */
#[Layout('components.layouts.app')]
#[Title('My work')]
class Approvals extends Component
{
    use Page, WithTable;

    public const TABS = ['inbox', 'sent', 'all', 'rules', 'standins', 'pace'];

    #[Url(except: 'inbox')]
    public string $tab = 'inbox';

    public ?int $stepId = null;

    public string $comment = '';

    public array $form = [];

    public ?int $ruleId = null;

    /** The company whose "who does what" is shown. Empty: the rule for every company. */
    #[Url(except: '')]
    public string $co = '';

    public ?int $lineId = null;

    public function mount(): void
    {
        abort_unless($this->me()->isSourcing(), 403, 'Your role is not allowed to do this.');
        $this->tab = $this->tabOk($this->tab) ? $this->tab : 'inbox';
    }

    private function tabOk(string $tab): bool
    {
        return in_array($tab, self::TABS, true) && ($tab !== 'all' || $this->me()->isAdmin());
    }

    public function updatedTab(): void
    {
        $this->tab = $this->tabOk($this->tab) ? $this->tab : 'inbox';
        $this->q = '';
        $this->status = '';
        $this->f = [];
        $this->hide = [];
        $this->sort = '';
        $this->dir = 'desc';
        $this->selected = [];
        $this->resetPage();
    }

    protected function sortable(): array
    {
        return ['created_at', 'amount_cents', 'reference'];
    }

    private function base()
    {
        return match ($this->tab) {
            'sent' => Approval::query()->where('requested_by', $this->me()->id),
            'all' => Approval::query(),
            default => app(ApprovalService::class)->inbox($this->me()),
        };
    }

    private function query()
    {
        $like = "%{$this->q}%";

        return $this->base()->with('requester:id,name', 'approver:id,name', 'supplier:id,name')
            ->when($this->q !== '', fn ($q) => $q->where(fn ($w) => $w->where('reference', 'like', $like)->orWhere('title', 'like', $like)->orWhere('label', 'like', $like)->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', $like))))
            ->when($this->tab !== 'inbox' && isset(Approval::STATUSES[$this->status]), fn ($q) => $q->where('status', $this->status))
            ->when($this->facet('doc', array_keys(ApprovalRule::DOCUMENTS)), fn ($q, $v) => $q->whereIn('subject_type', $v))
            ->orderBy($this->sortCol('created_at'), $this->sort === '' ? ($this->tab === 'inbox' ? 'asc' : 'desc') : $this->sortDir())->orderBy('id');
    }

    protected function exportData(): array
    {
        return ['approvals', ['Document', 'Number', 'Title', 'Supplier', 'Amount', 'Currency', 'Step', 'Status', 'Sent by', 'Sent on', 'Decided by', 'Decided on', 'Comment'],
            $this->query()->limit(5000)->get()->map(fn (Approval $a) => [$a->documentLabel(), $a->reference, $a->title, $a->supplier?->name, Money::input($a->amount_cents), $a->currency, $a->label,
                Approval::STATUSES[$a->status], $a->requester?->name, $a->created_at->format('Y-m-d'), $a->approver?->name, $a->decided_at?->format('Y-m-d'), $a->comment])];
    }

    /* ---------- decide ---------- */

    private function step(): Approval
    {
        return $this->base()->findOrFail((int) $this->stepId);
    }

    public function show(int $id): void
    {
        $this->stepId = $this->base()->findOrFail($id)->id;
        $this->comment = '';
        $this->open('step');
    }

    public function decide(ApprovalService $approvals, bool $approve): void
    {
        $step = $this->step();
        if ($this->attempt(fn () => $approvals->decide($step, $this->me(), $approve, $this->comment), $approve ? 'Approved.' : 'Rejected. The requester is told.')) {
            $this->close();
        }
    }

    /* ---------- rules ---------- */

    public function rule(?int $id = null, string $document = 'purchase_order'): void
    {
        $this->need('system', 'E');
        $rule = $id ? ApprovalRule::findOrFail($id) : null;
        $this->ruleId = $rule?->id;
        $this->form = ['document' => $rule?->document ?? (isset(ApprovalRule::DOCUMENTS[$document]) ? $document : 'purchase_order'), 'min' => $rule ? Money::input($rule->min_cents) : '', 'only_mismatch' => (bool) $rule?->only_mismatch, 'role' => $rule?->role ?? 'admin', 'label' => $rule?->label ?? ''];
        $this->open('rule');
    }

    public function saveRule(ApprovalService $approvals): void
    {
        $this->need('system', 'E');
        if ($this->attempt(fn () => $approvals->saveRule($this->me(), $this->form, $this->ruleId ? ApprovalRule::findOrFail($this->ruleId) : null), 'Rule saved. It applies to documents sent for approval from now on.')) {
            $this->close();
        }
    }

    public function toggleRule(int $id): void
    {
        $this->need('system', 'E');
        $rule = ApprovalRule::findOrFail($id);
        $rule->update(['is_active' => ! $rule->is_active]);
        $this->toast($rule->is_active ? 'The rule is switched on.' : 'The rule is switched off.');
    }

    public function removeRule(int $id): void
    {
        $this->need('system', 'D');
        ApprovalRule::findOrFail($id)->delete();
        $this->toast('Rule deleted. Approvals already sent keep their steps.');
    }

    public function usualRules(ApprovalService $approvals): void
    {
        $this->need('system', 'E');
        $this->attempt(fn () => $approvals->addUsualRules($this->me()), 'The usual rules are added. Change them to fit your company.');
    }

    /* ---------- who does what ---------- */

    public function lineRule(?int $id = null, string $step = 'sourcing', bool $own = false): void
    {
        $this->need('system', 'E');
        $rule = $id ? \App\Models\LineRule::findOrFail($id) : null;
        // "Own" starts a line of the chosen company from the general one.
        $this->lineId = $own ? null : $rule?->id;
        $this->form = ['step' => $rule?->step ?? (isset(\App\Services\PurchaseLine::STEPS[$step]) ? $step : 'sourcing'), 'company_id' => $own || ! $rule ? $this->co : (string) $rule->company_id,
            'category_id' => (string) $rule?->category_id, 'min' => $rule && $rule->min_cents ? Money::input($rule->min_cents) : '', 'doer' => $rule?->doer ?? 'buyer', 'doer_id' => (string) $rule?->doer_id,
            'checker' => (string) $rule?->checker, 'checker_id' => (string) $rule?->checker_id, 'days' => (string) $rule?->days];
        $this->open('line');
    }

    public function saveLineRule(\App\Services\PurchaseLine $line): void
    {
        $this->need('system', 'E');
        if ($this->attempt(fn () => $line->saveRule($this->me(), $this->form, $this->lineId ? \App\Models\LineRule::findOrFail($this->lineId) : null), 'Saved. It applies to every open purchase from now on.')) {
            $this->close();
        }
    }

    public function removeLineRule(\App\Services\PurchaseLine $line, int $id): void
    {
        $this->need('system', 'D');
        $this->attempt(fn () => $line->removeRule($this->me(), \App\Models\LineRule::findOrFail($id)), 'Line removed.');
    }

    /* ---------- stand-ins ---------- */

    public function standin(): void
    {
        $this->form = ['user_id' => (string) $this->me()->id, 'delegate_id' => '', 'starts_on' => \App\Support\UserTime::today(), 'ends_on' => '', 'reason' => ''];
        $this->open('standin');
    }

    public function saveStandin(ApprovalService $approvals): void
    {
        if ($this->attempt(fn () => $approvals->saveDelegation($this->me(), $this->form), 'Stand-in saved. They are told.')) {
            $this->close();
        }
    }

    public function removeStandin(ApprovalService $approvals, int $id): void
    {
        $this->attempt(fn () => $approvals->removeDelegation($this->me(), ApprovalDelegation::findOrFail($id)), 'Stand-in removed.');
    }

    public function render(ApprovalService $approvals, \App\Services\PurchaseLine $line)
    {
        $me = $this->me();
        $inbox = $approvals->inbox($me);
        $mine = (clone $inbox)->count();
        // Steps of purchases that wait for me, next to the documents that wait for my approval.
        $work = $line->work($me);
        $late = $work->filter(fn ($l) => $l['now']['late'])->count();
        $company = $this->co !== '' ? \App\Models\Company::find((int) $this->co) : null;
        $list = in_array($this->tab, ['inbox', 'sent', 'all'], true);
        $rows = $list ? $this->query()->paginate($this->perPage()) : null;
        $step = $this->modal === 'step' && $this->stepId ? $this->base()->with('requester:id,name', 'supplier:id,name')->find($this->stepId) : null;
        $doc = $step?->subject;
        $lines = collect();
        if ($doc) {
            $lines = match ($step->subject_type) {
                'contract' => $doc->items()->get()->map(fn ($i) => [$i->name, $i->unit, Money::format($i->unit_price_cents, $doc->currency)]),
                'contract_amendment' => collect(app(\App\Services\ContractDocumentService::class)->describe($doc, $doc->contract)),
                default => $doc->items()->get()->map(fn ($i) => [$i->name, Money::qty($i->quantity_milli).' '.$i->unit, Money::format($i->total_cents, $doc->currency)]),
            };
        }
        $tabs = ['inbox' => ['Waiting for me', $mine + $work->count()], 'sent' => ['Sent by me', Approval::where('requested_by', $me->id)->where('status', 'pending')->count()]]
            + ($me->isAdmin() ? ['all' => ['All approvals', Approval::count()]] : []) + ['rules' => 'Who does what', 'standins' => ['Stand-ins', ApprovalDelegation::current()->count()], 'pace' => 'Performance'];

        return view('livewire.approvals', [
            'pace' => $this->tab === 'pace' ? $approvals->pace($me) : null,
            'work' => $work, 'company' => $company,
            'companies' => $this->tab === 'rules' ? \App\Models\Company::where('is_active', true)->orderByDesc('is_group')->orderBy('name')->get(['id', 'name', 'is_group']) : collect(),
            'table' => $this->tab === 'rules' ? $line->table($company?->id) : [],
            'hands' => $this->tab === 'rules' ? \App\Models\LineAssignment::with('user:id,name', 'giver:id,name')->latest('id')->limit(15)->get() : collect(),
            'positions' => $this->modal === 'line' ? \App\Models\Position::orderBy('name')->pluck('name', 'id') : collect(),
            'categories' => $this->modal === 'line' ? \App\Models\Category::options() : [],
            'tabs' => $tabs, 'rows' => $rows, 'step' => $step, 'doc' => $doc, 'lines' => $lines,
            'steps' => $doc ? $approvals->steps($doc) : collect(),
            'canDecide' => $step ? $approvals->canDecide($step, $me) : false,
            'canOpen' => $step ? ($me->isAdmin() || $step->requested_by === $me->id) : false,
            'quick' => $list && $this->tab !== 'inbox' ? ['' => ['All', (clone $this->base())->count()]] + collect(['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected'])->map(fn ($l, $k) => [$l, (clone $this->base())->where('status', $k)->count()])->all() : null,
            'facets' => ['doc' => ['Document', ApprovalRule::DOCUMENTS]],
            'rules' => $this->tab === 'rules' ? ApprovalRule::orderBy('min_cents')->orderBy('id')->get()->groupBy('document') : collect(),
            'standins' => $this->tab === 'standins' ? ApprovalDelegation::with('user:id,name', 'delegate:id,name')->whereDate('ends_on', '>=', \App\Support\UserTime::today())->orderBy('starts_on')->get() : collect(),
            'people' => in_array($this->modal, ['standin', 'line'], true) ? app(\App\Services\PeoplePicker::class)->labels(app(\App\Services\PeoplePicker::class)->ofCompany($this->modal === 'line' && $this->co ? (int) $this->co : null)) : collect(),
            'canRules' => $me->isAdmin() && $me->allowed('system', 'E'),
            'reqWaiting' => $me->allowed('requisitions', 'A') ? Requisition::visibleTo($me)->where('status', 'pending')->where('requester_id', '!=', $me->id)->count() : 0,
            'strip' => [
                ['l' => 'Waiting for me', 'v' => $mine + $work->count(), 's' => $mine + $work->count() ? 'decide and do to keep work moving' : 'nothing waits for you', 'c' => $mine + $work->count() ? 'warn' : ''],
                ['l' => 'Sent by me, still open', 'v' => $tabs['sent'][1], 's' => 'with the approvers'],
                ['l' => 'Approved this month', 'v' => Approval::where('status', 'approved')->where('decided_at', '>=', now()->startOfMonth())->count(), 's' => 'steps'],
                ['l' => 'Over the time allowed', 'v' => $late, 's' => $late ? 'of the steps that wait for me' : 'nothing of mine is late', 'c' => $late ? 'bad' : ''],
            ],
        ]);
    }
}
