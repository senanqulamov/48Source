@php
    use App\Support\Money; use App\Models\ServiceAct; use App\Models\CreditNote; use App\Livewire\Services;
    $at = ['submitted' => 'warn', 'accepted' => 'ok', 'partly' => 'warn', 'rejected' => 'bad'];
    $ct = ['requested' => 'info', 'submitted' => 'warn', 'applied' => 'ok', 'cancelled' => 'mute'];
@endphp
<div class="svc">
    <x-ph title="Service acceptance and credit notes" desc="Services are not counted at a gate. The supplier reports the work done, the buyer accepts all or part of it, and only the accepted work can be invoiced. Credit notes correct invoices that were too high." :crumbs="[['Service acceptance']]">
        @if ($canCreate)
            <button type="button" class="btn" wire:click="newNote"><x-icon name="plus" />{{ $supplier ? 'Send credit note' : 'Request credit note' }}</button>
            <button type="button" class="btn btn-p" wire:click="newAct"><x-icon name="check" />{{ $supplier ? 'Report work done' : 'Record acceptance' }}</button>
        @endif
    </x-ph>
    <x-strip :items="$strip" />
    <x-tabs :on="$tab" :tabs="$tabs" />

    @if ($tab === 'acts')
        <x-dt :lw="$this" :rows="$rows" id="svcacts" search="Search act, order or supplier" label="Search acceptance acts" noun="acts" :all="$tabs['acts'][1]" :quick="$quick" :export="true" :cols="['order' => 'Order', 'period' => 'Period', 'reported' => 'Reported']">
            <x-slot:empty><x-empty icon="clip" title="No acceptance acts yet" text="An order line marked as a service is accepted here instead of being received as goods.">@if ($canCreate)<button type="button" class="btn btn-p" wire:click="newAct">{{ $supplier ? 'Report work done' : 'Record acceptance' }}</button>@endif</x-empty></x-slot:empty>
            <x-slot:head><x-th col="number">Act</x-th><th data-c="what">Service</th><th class="hide-sm" data-c="order">Order</th><th class="hide-md" data-c="period">Period</th><th class="num hide-md" data-c="reported">Reported</th><th class="num" data-c="accepted">Accepted</th><th data-c="status">Status</th></x-slot:head>
            @foreach ($rows as $r)
                @php [$claimed, $accepted] = Services::value($r); @endphp
                <tr wire:key="sa-{{ $r->id }}" class="click" wire:click="showAct({{ $r->id }})" tabindex="0" wire:keydown.enter="showAct({{ $r->id }})">
                    <td class="mono b" data-c="number">{{ $r->number }}</td>
                    <td class="tmain" data-c="what"><div class="t1">{{ $r->lines->first()?->orderItem->name }}@if ($r->lines->count() > 1) <span class="muted">+{{ $r->lines->count() - 1 }}</span>@endif</div><div class="t2">{{ $r->supplier->name }}</div></td>
                    <td class="mono hide-sm" data-c="order">{{ $r->order->number }}</td>
                    <td class="hide-md" data-c="period">{{ $r->period_from?->format('j M') ?? '-' }}@if ($r->period_to) - {{ $r->period_to->format('j M Y') }}@endif</td>
                    <td class="num mono hide-md" data-c="reported">{{ Money::format($claimed, $r->order->currency) }}</td>
                    <td class="num mono b" data-c="accepted">{{ in_array($r->status, ['accepted', 'partly'], true) ? Money::format($accepted, $r->order->currency) : '-' }}</td>
                    <td data-c="status"><x-badge :status="$at[$r->status]" :label="ServiceAct::STATUSES[$r->status]" /></td>
                </tr>
            @endforeach
        </x-dt>
    @else
        <x-dt :lw="$this" :rows="$rows" id="svcnotes" search="Search note, invoice or supplier" label="Search credit notes" noun="credit notes" :all="$tabs['credit'][1]" :quick="$quick" :export="true" :cols="['invoice' => 'Invoice', 'date' => 'Date']">
            <x-slot:empty><x-empty icon="file" title="No credit notes yet" text="A credit note corrects an invoice that was too high and reduces what is paid.">@if ($canCreate)<button type="button" class="btn btn-p" wire:click="newNote">{{ $supplier ? 'Send credit note' : 'Request credit note' }}</button>@endif</x-empty></x-slot:empty>
            <x-slot:head><x-th col="created_at" :sort="$sort ?: 'created_at'">Credit note</x-th><th data-c="reason">Reason</th><th class="hide-sm" data-c="invoice">Corrects invoice</th><x-th col="total_cents" :num="true">Amount</x-th><th class="hide-md" data-c="date">Date</th><th data-c="status">Status</th></x-slot:head>
            @foreach ($rows as $r)
                <tr wire:key="cn-{{ $r->id }}" class="click" wire:click="showNote({{ $r->id }})" tabindex="0" wire:keydown.enter="showNote({{ $r->id }})">
                    <td data-c="created_at"><div class="mono b">{{ $r->number }}</div>@if ($r->supplier_ref)<div class="t2 mono">{{ $r->supplier_ref }}</div>@endif</td>
                    <td class="tmain" data-c="reason"><div class="t1">{{ $r->reason }}</div><div class="t2">{{ $r->supplier->name }}</div></td>
                    <td class="mono hide-sm" data-c="invoice">{{ $r->invoice->supplier_ref }}</td>
                    <td class="num mono b" data-c="total_cents" style="color:var(--ok)">-{{ Money::format($r->grossCents(), $r->currency) }}</td>
                    <td class="hide-md" data-c="date">{{ $r->issued_on?->format('j M Y') ?? '-' }}</td>
                    <td data-c="status"><x-badge :status="$ct[$r->status]" :label="CreditNote::STATUSES[$r->status]" /></td>
                </tr>
            @endforeach
        </x-dt>
    @endif

    @if ($modal === 'act')
        <x-modal :title="$supplier ? 'Report work done' : 'Record acceptance'" :wide="true">
            <form class="stack" wire:submit="saveAct" id="svcAct" novalidate>
                <x-field label="Order" for="saOrder" :help="$orders->isEmpty() ? 'No acknowledged order has a service line.' : null"><select id="saOrder" class="select" wire:model.live="a.order" data-search><option value="">Choose an order</option>@foreach ($orders as $o)<option value="{{ $o->number }}">{{ $o->number }} - {{ $o->supplier->name }}</option>@endforeach</select></x-field>
                @if ($po)
                    <div class="tbl-wrap"><table class="tbl compact svc-lines" style="min-width:0"><thead><tr><th>Service</th><th class="num">Ordered</th><th class="num">Accepted so far</th><th class="num">Waiting</th><th class="num">{{ $supplier ? 'Done now' : 'Accept now' }}</th></tr></thead><tbody>
                        @foreach ($poLines as $l)
                            <tr wire:key="sal-{{ $l->id }}"><td><div class="t1">{{ $l->name }}</div><div class="t2">{{ Money::format($l->unit_price_cents, $po->currency) }} per {{ $l->unit }}</div></td><td class="num mono">{{ Money::qty($l->quantity_milli) }}</td><td class="num mono">{{ Money::qty($poDone[$l->id] ?? 0) }}</td><td class="num mono">{{ Money::qty($poOpen[$l->id] ?? 0) }}</td>
                                <td class="num"><input class="input mono" inputmode="decimal" wire:model="a.qty.{{ $l->id }}" placeholder="0" aria-label="Quantity for {{ $l->name }}"></td></tr>
                        @endforeach
                    </tbody></table></div>
                    <div class="fin-two"><x-field label="Period from" for="saFrom" :opt="true"><input id="saFrom" type="date" class="input" wire:model="a.period_from" max="{{ \App\Support\UserTime::today() }}"></x-field><x-field label="Period to" for="saTo" :opt="true"><input id="saTo" type="date" class="input" wire:model="a.period_to" max="{{ \App\Support\UserTime::today() }}"></x-field></div>
                    <x-field label="What was done" for="saNote" :opt="true"><textarea id="saNote" class="input" rows="2" wire:model="a.note" maxlength="500"></textarea></x-field>
                    <x-field label="Signed act or timesheet" for="saFile" :opt="true" name="file"><input id="saFile" type="file" class="input" style="padding:8px" wire:model="file" accept=".pdf,.jpg,.jpeg,.png"></x-field>
                @endif
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="svcAct" class="btn btn-p" wire:loading.attr="disabled">{{ $supplier ? 'Report' : 'Record as accepted' }}</button></x-slot:foot>
        </x-modal>
    @endif

    @if ($modal === 'showAct' && $act)
        @php $open = $act->status === 'submitted' && $canDecide; [$claimed, $accepted] = Services::value($act); $cur = $act->order->currency; @endphp
        <x-drawer :title="$act->number">
            <div class="row" style="margin-bottom:12px;flex-wrap:wrap"><x-badge :status="$at[$act->status]" :label="ServiceAct::STATUSES[$act->status]" /><span class="tag mono">{{ $act->order->number }}</span><span class="tag">{{ $act->order->supplier->name }}</span></div>
            <dl class="kv" style="grid-template-columns:130px 1fr;margin-bottom:14px"><dt>Period</dt><dd>{{ $act->period_from?->format('j M Y') ?? '-' }}@if ($act->period_to) - {{ $act->period_to->format('j M Y') }}@endif</dd><dt>Reported by</dt><dd>{{ $act->submitter?->name ?? '-' }} <span>· {{ $act->created_at->format('j M Y') }}</span></dd>
                <dt>Reported</dt><dd class="mono">{{ Money::format($claimed, $cur) }}</dd>@if ($act->status !== 'submitted')<dt>Accepted</dt><dd class="mono b">{{ Money::format($accepted, $cur) }}</dd><dt>Decided by</dt><dd>{{ $act->decider?->name ?? '-' }} <span>· {{ $act->decided_at?->format('j M Y') }}</span></dd>@endif</dl>
            @if ($act->note)<div style="margin-bottom:12px"><x-note kind="info">{{ $act->note }}</x-note></div>@endif
            @if ($act->decision_note)<div style="margin-bottom:12px"><x-note :kind="$act->status === 'rejected' ? 'bad' : 'warn'">{{ $act->decision_note }}</x-note></div>@endif
            @if ($act->path)<div style="margin-bottom:12px"><a class="btn btn-sm" href="{{ route('services.file', $act->id) }}" target="_blank" rel="noopener"><x-icon name="paperclip" :size="14" />{{ $act->original_name }}</a></div>@endif
            <div class="tbl-wrap"><table class="tbl compact svc-lines" style="min-width:0;width:100%"><thead><tr><th>Service</th><th class="num">Reported</th><th class="num">Accepted</th></tr></thead><tbody>
                @foreach ($act->lines as $l)
                    <tr wire:key="sll-{{ $l->id }}"><td><div class="t1">{{ $l->orderItem->name }}</div><div class="t2">{{ $l->orderItem->unit }}</div></td><td class="num mono">{{ Money::qty($l->claimed_milli) }}</td>
                        <td class="num">@if ($open)<input class="input mono" inputmode="decimal" wire:model="acc.{{ $l->id }}" aria-label="Accepted {{ $l->orderItem->name }}">@else<span class="mono b">{{ $l->accepted_milli === null ? '-' : Money::qty($l->accepted_milli) }}</span>@endif</td></tr>
                @endforeach
            </tbody></table></div>
            @if ($open)<div class="apv-act"><x-field label="Note for the supplier" for="saDec" help="Needed when you accept less than reported, or reject."><textarea id="saDec" class="input" rows="2" wire:model="note" maxlength="500"></textarea></x-field></div>@endif
            <x-slot:foot>@if ($open)<button type="button" class="btn btn-d" wire:click="rejectAct" wire:loading.attr="disabled">Reject</button><button type="button" class="btn btn-p" wire:click="acceptAct" wire:loading.attr="disabled"><x-icon name="check" />Accept</button>@endif</x-slot:foot>
        </x-drawer>
    @endif

    @if ($modal === 'note')
        <x-modal :title="$supplier ? 'Send credit note' : 'Request credit note'" :wide="true">
            <form class="stack" wire:submit="saveNote" id="svcNote" novalidate>
                <x-field label="Invoice to correct" for="cnInv"><select id="cnInv" class="select" wire:model.live="c.invoice" data-search><option value="">Choose an invoice</option>@foreach ($invoices as $i)<option value="{{ $i->number }}">{{ $i->supplier_ref }} - {{ $i->supplier->name }} ({{ Money::format($i->payableCents(), $i->currency) }})</option>@endforeach</select></x-field>
                @if ($inv)
                    <div class="tbl-wrap"><table class="tbl compact svc-lines" style="min-width:0"><thead><tr><th>Line</th><th class="num">Invoiced</th><th class="num">Price</th><th class="num">Quantity to credit</th><th class="num">Price to credit</th></tr></thead><tbody>
                        @foreach ($invLines as $l)
                            <tr wire:key="cnl-{{ $l->id }}"><td><div class="t1">{{ $l->orderItem?->name }}</div>@if ($invCredited[$l->id] ?? 0)<div class="t2">Already credited: {{ Money::format($invCredited[$l->id], $inv->currency) }}</div>@endif</td><td class="num mono">{{ Money::qty($l->quantity_milli) }}</td><td class="num mono">{{ Money::format($l->unit_price_cents, $inv->currency) }}</td>
                                <td class="num"><input class="input mono" inputmode="decimal" wire:model="c.lines.{{ $l->id }}.quantity" placeholder="0" aria-label="Quantity to credit"></td><td class="num"><input class="input mono" inputmode="decimal" wire:model="c.lines.{{ $l->id }}.price" placeholder="{{ Money::input($l->unit_price_cents) }}" aria-label="Price to credit"></td></tr>
                        @endforeach
                    </tbody></table></div>
                    <x-note kind="info">To take back goods, credit the quantity at the invoiced price. To correct a price, credit the whole quantity at the difference. A credit note reduces what is paid; it does not reopen the order.</x-note>
                    <x-field label="Reason" for="cnWhy"><input id="cnWhy" class="input" wire:model="c.reason" maxlength="500" placeholder="Price above the order price"></x-field>
                    @if ($supplier)<div class="fin-two"><x-field label="Number of your credit note" for="cnRef"><input id="cnRef" class="input mono" wire:model="c.supplier_ref" maxlength="60"></x-field><x-field label="Date" for="cnDate"><input id="cnDate" type="date" class="input" wire:model="c.issued_on" max="{{ \App\Support\UserTime::today() }}"></x-field></div>@endif
                @endif
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="svcNote" class="btn btn-p" wire:loading.attr="disabled">{{ $supplier ? 'Send to the buyer' : 'Request from the supplier' }}</button></x-slot:foot>
        </x-modal>
    @endif

    @if ($modal === 'showNote' && $cn)
        <x-drawer :title="$cn->number">
            <div class="row" style="margin-bottom:12px;flex-wrap:wrap"><x-badge :status="$ct[$cn->status]" :label="CreditNote::STATUSES[$cn->status]" /><span class="tag">{{ $cn->supplier->name }}</span></div>
            <dl class="kv" style="grid-template-columns:140px 1fr;margin-bottom:14px"><dt>Corrects invoice</dt><dd class="mono">{{ $cn->invoice->supplier_ref }}</dd><dt>Supplier number</dt><dd class="mono">{{ $cn->supplier_ref ?? '-' }}</dd><dt>Date</dt><dd>{{ $cn->issued_on?->format('j M Y') ?? '-' }}</dd>
                <dt>Net</dt><dd class="mono">{{ Money::format($cn->total_cents, $cn->currency) }}</dd>@if ($cn->tax_cents)<dt>Tax</dt><dd class="mono">{{ Money::format($cn->tax_cents, $cn->currency) }}</dd>@endif<dt>Credit</dt><dd class="mono b">-{{ Money::format($cn->grossCents(), $cn->currency) }}</dd></dl>
            <x-note kind="info">{{ $cn->reason }}</x-note>
            <div class="tbl-wrap" style="margin-top:12px"><table class="tbl compact" style="min-width:0;width:100%"><thead><tr><th>Line</th><th class="num">Quantity</th><th class="num">Price</th><th class="num">Credit</th></tr></thead><tbody>
                @foreach ($cn->lines as $l)<tr><td>{{ $l->invoiceItem->orderItem?->name }}</td><td class="num mono">{{ Money::qty($l->quantity_milli) }}</td><td class="num mono">{{ Money::format($l->unit_price_cents, $cn->currency) }}</td><td class="num mono b">{{ Money::format($l->total_cents, $cn->currency) }}</td></tr>@endforeach
            </tbody></table></div>
            @if ($cn->status === 'requested' && $supplier)
                <div class="apv-act"><div class="fin-two"><x-field label="Number of your credit note" for="cnsRef"><input id="cnsRef" class="input mono" wire:model="c.supplier_ref" maxlength="60"></x-field><x-field label="Date" for="cnsDate"><input id="cnsDate" type="date" class="input" wire:model="c.issued_on" max="{{ \App\Support\UserTime::today() }}"></x-field></div></div>
            @elseif (in_array($cn->status, ['requested', 'submitted'], true) && ! $supplier)
                <div class="apv-act"><x-field label="Reason, when you cancel" for="cnCancel" :opt="true"><input id="cnCancel" class="input" wire:model="note" maxlength="200"></x-field></div>
            @endif
            <x-slot:foot>
                @if ($cn->status === 'requested' && $supplier)<button type="button" class="btn btn-p" wire:click="submitNote" wire:loading.attr="disabled"><x-icon name="send" />Send to the buyer</button>@endif
                @if (in_array($cn->status, ['requested', 'submitted'], true) && ! $supplier)<button type="button" class="btn" wire:click="cancelNote" wire:loading.attr="disabled">Cancel credit note</button>@endif
                @if ($cn->status === 'submitted' && $canDecide)<button type="button" class="btn btn-p" wire:click="applyNote" wire:loading.attr="disabled"><x-icon name="check" />Apply to the invoice</button>@endif
            </x-slot:foot>
        </x-drawer>
    @endif
</div>
