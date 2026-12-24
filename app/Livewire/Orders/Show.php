<?php

namespace App\Livewire\Orders;

use App\Livewire\Concerns\Page;
use App\Models\ActivityLog;
use App\Models\PurchaseOrder;
use App\Services\PurchaseOrderService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Show extends Component
{
    use \App\Livewire\Concerns\WithApproval, Page;

    protected function approvalDoc(): \Illuminate\Database\Eloquent\Model
    {
        return $this->order();
    }

    public string $number;

    public const TABS = ['overview', 'process', 'receipts', 'terms', 'history'];

    #[\Livewire\Attributes\Url(except: 'overview')]
    public string $tab = 'overview';

    /** A hand-over or a confirmation was made in the card of the steps: the page shows it. */
    #[\Livewire\Attributes\On('line-changed')]
    public function refreshLine(): void {}

    public string $reason = '';

    /** Receipt form: order item id => quantity typed. */
    public array $acc = [];

    public array $rej = [];

    public string $rdate = '';

    public string $rnote = '';

    /** Invoice form. */
    public array $inv = ['supplier_ref' => '', 'issued_on' => '', 'due_on' => ''];

    public array $il = [];

    /** Tax and account assignment form: order item id => chosen values. */
    public array $as = [];

    /** "Apply to all lines" row of that form. */
    public array $asAll = ['tax_code_id' => '', 'cost_center_id' => '', 'project_id' => '', 'ledger_account_id' => ''];

    public function openAssign(\App\Services\FinanceService $finance): void
    {
        $po = $this->order()->load('items');
        abort_unless($finance->canAssign($po, $this->me()), 403);
        $this->as = [];
        foreach ($po->items as $i) {
            $this->as[$i->id] = ['tax_code_id' => (string) $i->tax_code_id, 'cost_center_id' => (string) $i->cost_center_id, 'project_id' => (string) $i->project_id, 'ledger_account_id' => (string) $i->ledger_account_id];
        }
        $this->asAll = ['tax_code_id' => '', 'cost_center_id' => '', 'project_id' => '', 'ledger_account_id' => ''];
        $this->open('assign');
    }

    /** Copies the values chosen in the top row to every line. Empty choices leave the lines as they are. */
    public function assignAll(): void
    {
        foreach ($this->as as $id => $row) {
            foreach ($this->asAll as $k => $v) {
                if ($v !== '') {
                    $this->as[$id][$k] = $v;
                }
            }
        }
    }

    public function saveAssign(\App\Services\FinanceService $finance): void
    {
        $this->need('orders', 'E');
        if ($this->attempt(fn () => $finance->assign($this->order()->load('items'), $this->me(), $this->as), 'Tax and account assignment saved.')) {
            $this->close();
        }
    }

    public function mount(string $number): void
    {
        $this->number = $number;
        $this->order();
    }

    protected function order(): PurchaseOrder
    {
        return PurchaseOrder::visibleTo($this->me())->where('number', $this->number)->firstOrFail();
    }

    /** Company and delivery site dialog. */
    public array $pl = ['company_id' => '', 'site_id' => ''];

    public function place(): void
    {
        $this->need('orders', 'E');
        $po = $this->order();
        $this->pl = ['company_id' => (string) $po->company_id, 'site_id' => (string) $po->site_id];
        $this->open('place');
    }

    public function updatedPlCompanyId(): void
    {
        $this->pl['site_id'] = '';
    }

    public function savePlace(\App\Services\CompanyService $companies): void
    {
        $this->need('orders', 'E');
        if ($this->attempt(fn () => $companies->setOrderSite($this->order(), $this->me(), $this->pl), 'Delivery site saved.')) {
            $this->close();
        }
    }

    /** @var array<int, array<int, array{due_on:string,quantity:string}>> order item id => its deliveries, while the schedule is edited */
    public array $plan = [];

    public function editSchedule(\App\Services\ScheduleService $schedules): void
    {
        $po = $this->order()->load('items');
        abort_unless($schedules->canEdit($po, $this->me()), 403);
        $this->plan = [];
        $have = \App\Models\DeliveryScheduleLine::where('purchase_order_id', $po->id)->orderBy('due_on')->get()->groupBy('purchase_order_item_id');
        foreach ($po->items as $item) {
            $rows = ($have[$item->id] ?? collect())->map(fn ($l) => ['due_on' => $l->due_on->toDateString(), 'quantity' => \App\Support\Money::qty($l->quantity_milli)])->all();
            $this->plan[$item->id] = $rows ?: [['due_on' => $po->expected_at?->toDateString() ?? '', 'quantity' => \App\Support\Money::qty($item->quantity_milli)]];
        }
        $this->modal = 'schedule';
    }

    public function addDelivery(int $itemId): void
    {
        if (isset($this->plan[$itemId]) && count($this->plan[$itemId]) < 12) {
            $this->plan[$itemId][] = ['due_on' => '', 'quantity' => ''];
        }
    }

    public function dropDelivery(int $itemId, int $n): void
    {
        unset($this->plan[$itemId][$n]);
        $this->plan[$itemId] = array_values($this->plan[$itemId] ?? []);
    }

    public function saveSchedule(\App\Services\ScheduleService $schedules): void
    {
        if ($this->attempt(fn () => $schedules->save($this->order()->load('items'), $this->me(), $this->plan), 'Delivery schedule saved.')) {
            $this->modal = null;
        }
    }

    public function clearSchedule(\App\Services\ScheduleService $schedules): void
    {
        if ($this->attempt(fn () => $schedules->save($this->order()->load('items'), $this->me(), []), 'Delivery schedule removed.')) {
            $this->modal = null;
        }
    }

    public function advance(PurchaseOrderService $orders): void
    {
        $this->need('orders', 'E');
        $po = $this->order();
        if ($this->attempt(fn () => $orders->advance($po, $this->me()), "{$po->number} updated.") && $orders->budgetWarning) {
            $this->toast($orders->budgetWarning, 'info');
        }
    }

    public function cancel(PurchaseOrderService $orders): void
    {
        $this->need('orders', 'E');
        if ($this->attempt(fn () => $orders->cancel($this->order(), $this->me(), $this->reason), 'Order cancelled.')) {
            $this->reset('reason');
            $this->close();
        }
    }

    public function openReceipt(\App\Services\ReceiptService $receipts): void
    {
        $this->need('invoices', 'C');
        $po = $this->order()->load('items');
        $got = $receipts->received($po);
        $this->acc = $this->rej = [];
        foreach ($po->items as $it) {
            $this->acc[$it->id] = \App\Support\Money::qtyInput(max(0, $it->quantity_milli - $got[$it->id]));
        }
        $this->rdate = \App\Support\UserTime::today();
        $this->rnote = '';
        $this->open('receipt');
    }

    public function receive(\App\Services\ReceiptService $receipts): void
    {
        $this->need('invoices', 'C');
        $grn = null;
        if ($this->attempt(function () use ($receipts, &$grn) {
            $grn = $receipts->record($this->order()->load('items'), $this->me(), $this->acc, $this->rej, $this->rdate, $this->rnote);
        })) {
            $this->toast("Receipt {$grn->number} recorded.");
            $this->modal = null;
        }
    }

    public function openInvoice(\App\Services\ReceiptService $receipts, \App\Services\InvoiceService $invoices): void
    {
        $this->need('invoices', 'C');
        $po = $this->order()->load('items');
        $got = $receipts->received($po);
        $done = $invoices->invoiced($po);
        $this->il = [];
        foreach ($po->items as $it) {
            $this->il[$it->id] = ['quantity' => \App\Support\Money::qtyInput(max(0, $got[$it->id] - ($done[$it->id] ?? 0))), 'price' => \App\Support\Money::input($it->unit_price_cents)];
        }
        $this->inv = ['supplier_ref' => '', 'issued_on' => \App\Support\UserTime::today(), 'due_on' => \App\Support\UserTime::now()->addDays(30)->toDateString()];
        $this->open('invoice');
    }

    public function sendInvoice(\App\Services\InvoiceService $invoices)
    {
        $this->need('invoices', 'C');
        $doc = null;
        if ($this->attempt(function () use ($invoices, &$doc) {
            $doc = $invoices->submit($this->order()->load('items'), $this->me(), $this->inv, $this->il);
        })) {
            session()->flash('toast', $doc->status === 'matched' ? 'Invoice sent. It matches the order and receipts.' : 'Invoice sent. The buyer will check the differences.');

            return $this->redirectRoute('invoices.show', $doc->number, navigate: true);
        }
    }

    public string $msg = '';

    public function toContract(\App\Services\ContractService $contracts)
    {
        $this->need('contracts', 'C');
        abort_unless($this->me()->isSourcing(), 403);
        $c = null;
        if ($this->attempt(function () use ($contracts, &$c) {
            $c = $contracts->fromOrder($this->order()->load('items', 'supplier', 'rfq'), $this->me());
        })) {
            session()->flash('toast', "Draft contract {$c->number} created from this order. Set the period and ceiling, then activate it.");

            return $this->redirectRoute('contracts.edit', $c->number, navigate: true);
        }
    }

    public function sendMessage(\App\Services\MessageService $messages)
    {
        $po = $this->order();
        $conv = null;
        if ($this->attempt(function () use ($messages, $po, &$conv) {
            $conv = $messages->start($this->me(), $po->supplier, "About {$po->number}", $this->msg, $po);
        })) {
            return $this->redirectRoute('messages.index', ['c' => $conv->id], navigate: true);
        }
    }

    public function render(PurchaseOrderService $orders)
    {
        $po = $this->order()->load('items.taxCode:id,code,name', 'items.costCenter:id,code,name', 'items.project:id,code,name', 'items.ledgerAccount:id,code,name', 'supplier', 'rfq', 'contract', 'release', 'buyer');
        $finance = app(\App\Services\FinanceService::class);
        $assigning = $this->modal === 'assign';
        $u = $this->me();
        $step = PurchaseOrder::NEXT[$po->status] ?? null;
        $waiting = match (true) {
            $po->status === 'cancelled' => 'This order was cancelled.',
            $po->status === 'invoiced' => 'Invoiced. Nothing more to do on this order.',
            $step === null => '',
            $orders->nextFor($po, $u) !== null => 'Your turn: '.mb_strtolower($step['label']).'.',
            default => 'Waiting for the '.($step['side'] === 'buyer' ? 'buyer' : 'supplier').' to '.mb_strtolower($step['label']).'.',
        };

        $receipts = app(\App\Services\ReceiptService::class);
        $ids = PurchaseOrder::visibleTo($u)->orderByDesc('id')->pluck('number')->all();
        $n = array_search($po->number, $ids, true);

        $po->load('company', 'site');

        $schedules = app(\App\Services\ScheduleService::class);
        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'overview';
        }
        // After the receipt the goods go on to the person who asked, when the order was bought for a request.
        $handovers = app(\App\Services\HandoverService::class);
        $handing = $u->isSourcing() && $handovers->requisition($po) !== null && $po->items->contains(fn ($i) => $i->kind !== 'service');
        $hos = $handing ? $po->handovers()->with('giver:id,name', 'receiver:id,name', 'items')->latest('id')->get() : collect();
        $hlines = $handing ? $handovers->lines($po) : [];
        $keeps = $po->site_id && $po->site?->keeper_id === $u->id;
        $docs = $po->receipts()->count() + $hos->count() + ($u->allowed('invoices') ? $po->invoices()->count() : 0);

        return view('livewire.orders.show', [
            'tabs' => ['overview' => 'Overview', 'process' => 'Process', 'receipts' => [$handing ? 'Receipts, hand-overs, invoices' : 'Receipts and invoices', $docs], 'terms' => 'Terms', 'history' => 'History'],
            'handing' => $handing, 'hos' => $hos, 'hlines' => $hlines, 'hgot' => (int) collect($hlines)->sum('got'),
            'canGive' => $handing && collect($hlines)->sum('at') > 0 && $handovers->mayGive($po, $u), 'mayConfirm' => $hos->filter(fn ($h) => $handovers->mayConfirm($h, $u))->pluck('id')->all(),
            'schedule' => $schedules->lines($po), 'canSchedule' => $schedules->canEdit($po, $u),
            'hasService' => $po->items->contains('kind', 'service'),
            'companies' => $u->isSourcing() && $po->status === 'draft' ? app(\App\Services\CompanyService::class)->options($u) : collect(),
            'pager' => $n === false ? null : ['n' => $n + 1, 'of' => count($ids), 'prev' => $n > 0 ? route('orders.show', $ids[$n - 1]) : null, 'next' => $n < count($ids) - 1 ? route('orders.show', $ids[$n + 1]) : null],
            'received' => $receipts->received($po), 'pct' => $receipts->percent($po), 'grns' => $po->receipts()->with('receiver', 'items')->latest('id')->get(), 'invoices' => $u->allowed('invoices') ? $po->invoices()->latest('id')->get() : collect(),
            'canReceive' => $u->isSourcing() && $u->allowed('invoices', 'C') && in_array($po->status, ['acknowledged', 'in_transit', 'delivered'], true) && ($u->isAdmin() || $po->buyer_id === $u->id || $keeps),
            'canInvoice' => $u->role === 'supplier' && $u->allowed('invoices', 'C') && in_array($po->status, ['acknowledged', 'in_transit', 'delivered', 'invoiced'], true),
            'po' => $po, 'next' => $orders->nextFor($po, $u), 'waiting' => $waiting,
            'canAssign' => $finance->canAssign($po, $u), 'taxLocked' => $finance->taxLocked($po), 'missingCc' => $u->isSourcing() && $po->status === 'draft' ? $finance->missingCostCenters($po) : [],
            'taxCodes' => $assigning ? \App\Models\TaxCode::where('is_active', true)->orWhereIn('id', $po->items->pluck('tax_code_id')->filter())->orderBy('code')->get(['id', 'code', 'name', 'rate_bp']) : collect(),
            'costCenters' => $assigning ? \App\Models\CostCenter::where('is_active', true)->orWhereIn('id', $po->items->pluck('cost_center_id')->filter())->orderBy('code')->get(['id', 'code', 'name']) : collect(),
            'projects' => $assigning ? \App\Models\Project::where('is_active', true)->orWhereIn('id', $po->items->pluck('project_id')->filter())->orderBy('code')->get(['id', 'code', 'name']) : collect(),
            'accounts' => $assigning ? \App\Models\LedgerAccount::where('is_active', true)->orWhereIn('id', $po->items->pluck('ledger_account_id')->filter())->orderBy('code')->get(['id', 'code', 'name']) : collect(),
            'canCancel' => $u->allowed('orders', 'E') && in_array($po->status, ['draft', 'issued'], true) && ($u->isAdmin() || $po->buyer_id === $u->id),
            'logs' => ActivityLog::where('subject_type', 'purchase_order')->where('subject_id', $po->id)->latest('created_at')->get(),
        ])->title($po->number);
    }
}
