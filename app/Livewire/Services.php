<?php

namespace App\Livewire;

use App\Livewire\Concerns\Page;
use App\Livewire\Concerns\WithTable;
use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\ServiceAct;
use App\Services\CreditNoteService;
use App\Services\ServiceActService;
use App\Support\Money;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Acceptance of services and credit notes, for the buyer and the supplier. */
#[Layout('components.layouts.app')]
#[Title('Service acceptance')]
class Services extends Component
{
    use Page, WithFileUploads, WithTable;

    #[Url(except: 'acts')]
    public string $tab = 'acts';

    /** Preselected order or invoice number when the page is opened from a document. */
    #[Url(except: '')]
    public string $order = '';

    #[Url(except: '')]
    public string $invoice = '';

    public ?int $actId = null;

    public ?int $noteId = null;

    /** New act: order number, quantities per order item, period and note. */
    public array $a = [];

    /** New credit note: invoice number, lines, reason. */
    public array $c = [];

    /** Accepted quantities per act line, and the decision note. */
    public array $acc = [];

    public string $note = '';

    public $file = null;

    public function mount(): void
    {
        $this->need('invoices');
        abort_unless($this->me()->isSourcing() || ($this->me()->role === 'supplier' && $this->me()->supplier_id), 403, 'Your role is not allowed to do this.');
        $this->tab = $this->tab === 'credit' ? 'credit' : 'acts';
        if ($this->order !== '') {
            $this->newAct($this->order);
        } elseif ($this->invoice !== '') {
            $this->tab = 'credit';
            $this->newNote($this->invoice);
        }
    }

    public function updatedTab(): void
    {
        $this->tab = $this->tab === 'credit' ? 'credit' : 'acts';
        $this->q = '';
        $this->status = '';
        $this->sort = '';
        $this->resetPage();
    }

    protected function sortable(): array
    {
        return ['number', 'created_at', 'total_cents'];
    }

    private function supplierSide(): bool
    {
        return $this->me()->role === 'supplier';
    }

    /** Orders with service lines on which work can be reported now. */
    private function serviceOrders()
    {
        return PurchaseOrder::visibleTo($this->me())->whereIn('status', ['acknowledged', 'in_transit', 'delivered'])->whereHas('items', fn ($i) => $i->where('kind', 'service'))
            ->when(! $this->supplierSide() && ! $this->me()->isAdmin(), fn ($q) => $q->where('buyer_id', $this->me()->id))->with('supplier:id,name')->latest('id')->limit(100)->get();
    }

    /* ---------- acceptance acts ---------- */

    public function newAct(?string $number = null): void
    {
        $this->need('invoices', 'C');
        $this->a = ['order' => '', 'qty' => [], 'period_from' => '', 'period_to' => '', 'note' => ''];
        $this->file = null;
        if ($number && $this->serviceOrders()->contains('number', $number)) {
            $this->a['order'] = $number;
        }
        $this->open('act');
    }

    public function updatedAOrder(): void
    {
        $this->a['qty'] = [];
    }

    public function saveAct(ServiceActService $service): void
    {
        $this->need('invoices', 'C');
        $this->validate(['file' => 'nullable|file|mimes:'.config('procurement.document_mimes').'|max:'.config('procurement.document_max_kb')], ['file.mimes' => 'Upload a PDF, JPG or PNG file.', 'file.max' => 'The file is too large.']);
        $po = $this->serviceOrders()->firstWhere('number', $this->a['order'] ?? '');
        if (! $po) {
            $this->toast('Choose the order the work belongs to.', 'alert');

            return;
        }
        if ($this->attempt(fn () => $service->report($po, $this->me(), $this->a['qty'] ?? [], $this->a, $this->file), $this->supplierSide() ? 'Work reported. The buyer is asked to accept it.' : 'Accepted work recorded. It can now be invoiced.')) {
            $this->file = null;
            $this->order = '';
            $this->close();
        }
    }

    private function act(): ServiceAct
    {
        return ServiceAct::visibleTo($this->me())->with('lines.orderItem', 'order.supplier', 'submitter:id,name', 'decider:id,name')->findOrFail((int) $this->actId);
    }

    public function showAct(int $id): void
    {
        $this->actId = ServiceAct::visibleTo($this->me())->findOrFail($id)->id;
        $this->acc = $this->act()->lines->mapWithKeys(fn ($l) => [$l->id => Money::qtyInput($l->claimed_milli)])->all();
        $this->note = '';
        $this->open('showAct');
    }

    public function acceptAct(ServiceActService $service): void
    {
        if ($this->attempt(fn () => $service->accept($this->act(), $this->me(), $this->acc, $this->note), 'Accepted. The supplier can invoice the accepted work.')) {
            $this->close();
        }
    }

    public function rejectAct(ServiceActService $service): void
    {
        if ($this->attempt(fn () => $service->reject($this->act(), $this->me(), $this->note), 'Rejected. The supplier is told why.')) {
            $this->close();
        }
    }

    /* ---------- credit notes ---------- */

    private function invoices()
    {
        return Invoice::visibleTo($this->me())->where('status', '!=', 'rejected')->with('supplier:id,name')->latest('id')->limit(100)->get();
    }

    public function newNote(?string $number = null): void
    {
        $this->need('invoices', 'C');
        $this->c = ['invoice' => '', 'lines' => [], 'reason' => '', 'supplier_ref' => '', 'issued_on' => \App\Support\UserTime::today()];
        if ($number && $this->invoices()->contains('number', $number)) {
            $this->c['invoice'] = $number;
        }
        $this->open('note');
    }

    public function updatedCInvoice(): void
    {
        $this->c['lines'] = [];
    }

    public function saveNote(CreditNoteService $service): void
    {
        $this->need('invoices', 'C');
        $inv = $this->invoices()->firstWhere('number', $this->c['invoice'] ?? '');
        if (! $inv) {
            $this->toast('Choose the invoice to correct.', 'alert');

            return;
        }
        if ($this->attempt(fn () => $service->create($inv, $this->me(), $this->c['lines'] ?? [], $this->c), $this->supplierSide() ? 'Credit note sent to the buyer.' : 'Credit note requested. The supplier is told.')) {
            $this->invoice = '';
            $this->close();
        }
    }

    private function creditNote(): CreditNote
    {
        return CreditNote::visibleTo($this->me())->with('lines.invoiceItem.orderItem', 'invoice.order', 'supplier:id,name')->findOrFail((int) $this->noteId);
    }

    public function showNote(int $id): void
    {
        $this->noteId = CreditNote::visibleTo($this->me())->findOrFail($id)->id;
        $this->c = ['supplier_ref' => '', 'issued_on' => \App\Support\UserTime::today()];
        $this->note = '';
        $this->open('showNote');
    }

    public function submitNote(CreditNoteService $service): void
    {
        if ($this->attempt(fn () => $service->submit($this->creditNote(), $this->me(), $this->c['supplier_ref'] ?? '', $this->c['issued_on'] ?? null), 'Credit note sent to the buyer.')) {
            $this->close();
        }
    }

    public function applyNote(CreditNoteService $service): void
    {
        if ($this->attempt(fn () => $service->apply($this->creditNote(), $this->me()), 'Applied. The amount to pay on the invoice is reduced.')) {
            $this->close();
        }
    }

    public function cancelNote(CreditNoteService $service): void
    {
        if ($this->attempt(fn () => $service->cancel($this->creditNote(), $this->me(), $this->note), 'Credit note cancelled.')) {
            $this->close();
        }
    }

    /* ---------- lists ---------- */

    private function actQuery()
    {
        $like = "%{$this->q}%";

        return ServiceAct::visibleTo($this->me())->with('order:id,number,currency', 'supplier:id,name', 'lines.orderItem')
            ->when($this->q !== '', fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', $like)->orWhereHas('order', fn ($o) => $o->where('number', 'like', $like))->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', $like))))
            ->when(isset(ServiceAct::STATUSES[$this->status]), fn ($q) => $q->where('status', $this->status))
            ->orderBy($this->sort === 'number' ? 'number' : 'created_at', $this->sort === '' ? 'desc' : $this->sortDir())->orderByDesc('id');
    }

    private function noteQuery()
    {
        $like = "%{$this->q}%";

        return CreditNote::visibleTo($this->me())->with('invoice:id,number,supplier_ref', 'supplier:id,name')
            ->when($this->q !== '', fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', $like)->orWhere('supplier_ref', 'like', $like)->orWhere('reason', 'like', $like)->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', $like))))
            ->when(isset(CreditNote::STATUSES[$this->status]), fn ($q) => $q->where('status', $this->status))
            ->orderBy($this->sortCol('created_at'), $this->sort === '' ? 'desc' : $this->sortDir())->orderByDesc('id');
    }

    /** Value of an act at order prices: [reported, accepted]. */
    public static function value(ServiceAct $act): array
    {
        $claimed = $accepted = 0;
        foreach ($act->lines as $l) {
            $price = (int) $l->orderItem->unit_price_cents;
            $claimed += Money::lineTotal($price, $l->claimed_milli);
            $accepted += Money::lineTotal($price, (int) $l->accepted_milli);
        }

        return [$claimed, $accepted];
    }

    protected function exportData(): array
    {
        if ($this->tab === 'credit') {
            return ['credit-notes', ['Credit note', 'Supplier number', 'Invoice', 'Supplier', 'Reason', 'Net', 'Tax', 'Currency', 'Date', 'Status'],
                $this->noteQuery()->get()->map(fn (CreditNote $n) => [$n->number, $n->supplier_ref, $n->invoice->supplier_ref, $n->supplier->name, $n->reason, Money::input($n->total_cents), Money::input($n->tax_cents), $n->currency, $n->issued_on?->format('Y-m-d'), CreditNote::STATUSES[$n->status]])];
        }

        return ['acceptance-acts', ['Act', 'Order', 'Supplier', 'Period from', 'Period to', 'Reported', 'Accepted', 'Currency', 'Status'],
            $this->actQuery()->get()->map(fn (ServiceAct $a) => [$a->number, $a->order->number, $a->supplier->name, $a->period_from?->format('Y-m-d'), $a->period_to?->format('Y-m-d'), Money::input(self::value($a)[0]), Money::input(self::value($a)[1]), $a->order->currency, ServiceAct::STATUSES[$a->status]])];
    }

    public function render(ServiceActService $acts, CreditNoteService $credit)
    {
        $me = $this->me();
        $supplier = $this->supplierSide();
        $orders = $this->modal === 'act' ? $this->serviceOrders() : collect();
        $po = $this->modal === 'act' ? $orders->firstWhere('number', $this->a['order'] ?? '') : null;
        $invoices = $this->modal === 'note' ? $this->invoices() : collect();
        $inv = $this->modal === 'note' ? $invoices->firstWhere('number', $this->c['invoice'] ?? '') : null;
        $waiting = ServiceAct::visibleTo($me)->where('status', 'submitted')->count();
        $openNotes = CreditNote::visibleTo($me)->whereIn('status', ['requested', 'submitted'])->count();

        return view('livewire.services', [
            'supplier' => $supplier, 'canCreate' => $me->allowed('invoices', 'C'), 'canDecide' => ! $supplier && $me->allowed('invoices', 'A'),
            'rows' => $this->tab === 'credit' ? $this->noteQuery()->paginate($this->perPage()) : $this->actQuery()->paginate($this->perPage()),
            'tabs' => ['acts' => ['Acceptance acts', ServiceAct::visibleTo($me)->count()], 'credit' => ['Credit notes', CreditNote::visibleTo($me)->count()]],
            'quick' => $this->tab === 'credit'
                ? ['' => ['All', CreditNote::visibleTo($me)->count()]] + collect(CreditNote::STATUSES)->map(fn ($l, $k) => [$l, CreditNote::visibleTo($me)->where('status', $k)->count()])->all()
                : ['' => ['All', ServiceAct::visibleTo($me)->count()]] + collect(ServiceAct::STATUSES)->map(fn ($l, $k) => [$l, ServiceAct::visibleTo($me)->where('status', $k)->count()])->all(),
            'orders' => $orders, 'po' => $po,
            'poLines' => $po ? $po->items()->where('kind', 'service')->get() : collect(), 'poDone' => $po ? $acts->accepted($po) : [], 'poOpen' => $po ? $acts->waiting($po) : [],
            'invoices' => $invoices, 'inv' => $inv, 'invLines' => $inv ? $inv->items()->with('orderItem')->get() : collect(), 'invCredited' => $inv ? $credit->credited($inv) : [],
            'act' => $this->modal === 'showAct' && $this->actId ? $this->act() : null,
            'cn' => $this->modal === 'showNote' && $this->noteId ? $this->creditNote() : null,
            'strip' => [
                ['l' => 'Waiting for acceptance', 'v' => $waiting, 's' => $supplier ? 'with the buyer' : ($waiting ? 'accept so that it can be invoiced' : 'nothing to accept'), 'c' => $waiting && ! $supplier ? 'warn' : ''],
                ['l' => 'Accepted this month', 'v' => ServiceAct::visibleTo($me)->whereIn('status', ['accepted', 'partly'])->where('decided_at', '>=', now()->startOfMonth())->count(), 's' => 'acts'],
                ['l' => 'Open credit notes', 'v' => $openNotes, 's' => 'not yet applied', 'c' => $openNotes ? 'warn' : ''],
                ['l' => 'Credited this year', 'v' => Money::format((int) CreditNote::visibleTo($me)->where('status', 'applied')->where('applied_at', '>=', now()->startOfYear())->selectRaw('COALESCE(SUM(total_cents + tax_cents), 0) as c')->value('c'), 'USD', false), 's' => 'taken off invoices'],
            ],
        ]);
    }
}
