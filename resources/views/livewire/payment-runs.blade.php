@php use App\Support\Money; $bv = ['draft' => 'warn', 'approved' => 'info', 'paid' => 'ok', 'cancelled' => 'bad']; @endphp
<div>
    <x-ph title="Payment runs" sub="Approved invoices paid together on one day: put the run together, have it approved, export the bank file, mark it paid." :crumbs="[['Payment runs']]">
        @if ($canEdit)<button type="button" class="btn btn-p" wire:click="start"><x-icon name="plus" />New payment run</button>@endif
    </x-ph>
    <x-strip :items="[
        ['l' => 'Approved and waiting for payment', 'v' => $waitingCount, 's' => $waiting->isEmpty() ? 'Nothing to pay' : $waiting->map(fn ($c, $k) => Money::format($c, $k, false))->implode(' + ')],
        ['l' => 'Past the due date', 'v' => $overdue, 's' => 'of the approved invoices', 'c' => $overdue ? 'bad' : ''],
        ['l' => 'Runs waiting for approval', 'v' => $runs->where('status', 'draft')->count(), 's' => 'A second person approves'],
        ['l' => 'Approved, not yet paid', 'v' => $runs->where('status', 'approved')->count(), 's' => 'Export the bank file, then mark paid'],
    ]" />
    <x-tabs :on="$tab" :tabs="['runs' => 'Runs', 'terms' => 'Payment details and discounts']" />

    @if ($tab === 'runs')
        <x-card :flush="true">
            @if ($runs->isEmpty())<x-empty icon="award" title="No payment run yet" text="A payment run collects approved invoices that are due, so they are paid in one go." />
            @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Run</th><th>Pay on</th><th class="num">Invoices</th><th class="num">Invoices total</th><th class="num">Discount</th><th class="num">To pay</th><th>Status</th><th class="hide-md">Created by</th></tr></thead><tbody>
                @foreach ($runs as $r)<tr class="click" wire:key="pr-{{ $r->id }}" wire:click="show('{{ $r->number }}')" tabindex="0"><td class="mono b">{{ $r->number }}</td><td>{{ $r->pay_on->format('j M Y') }}</td><td class="num mono">{{ $r->items_count }}</td>
                    <td class="num mono">{{ Money::format($r->total_cents, $r->currency) }}</td><td class="num mono">{{ $r->discount_cents ? '-' . Money::format($r->discount_cents, $r->currency) : '-' }}</td><td class="num mono b">{{ Money::format($r->payCents(), $r->currency) }}</td>
                    <td><x-badge :status="$bv[$r->status]" :label="$r->statusLabel()" /></td><td class="hide-md"><asis-48>{{ $r->creator->name }}</asis-48></td></tr>@endforeach
            </tbody></table></div>@endif
        </x-card>
    @else
        <x-card title="Bank account and early-payment terms of each supplier" sub="A discount is taken when the run is paid within the given number of days after the invoice date." :flush="true">
            <div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Supplier</th><th>Bank account</th><th>Early-payment discount</th><th></th></tr></thead><tbody>
                @foreach ($suppliers as $s)<tr wire:key="ts-{{ $s->id }}"><td class="t1"><asis-48>{{ $s->name }}</asis-48></td><td class="mono">{{ $s->bank_account ?: '-' }}</td>
                    <td>@if ($s->early_discount_bp)<span class="mono">{{ rtrim(rtrim(number_format($s->early_discount_bp / 100, 2), '0'), '.') }}%</span> within <span class="mono">{{ $s->early_discount_days }}</span> days @else <span class="muted">None</span>@endif</td>
                    <td class="num">@if ($canEdit)<button type="button" class="btn btn-sm" wire:click="editTerms({{ $s->id }})">Edit</button>@endif</td></tr>@endforeach
            </tbody></table></div>
        </x-card>
    @endif

    @if ($run)
        <x-drawer :title="$run->number">
            <div class="stack" style="gap:14px">
                <div class="row" style="justify-content:space-between"><x-badge :status="$bv[$run->status]" :label="$run->statusLabel()" /><span class="muted sm">Pay on <b>{{ $run->pay_on->format('j M Y') }}</b></span></div>
                <x-facts :items="[['Invoices total', Money::format($run->total_cents, $run->currency), '', true], ['Early-payment discount', $run->discount_cents ? '-' . Money::format($run->discount_cents, $run->currency) : 'None', '', true], ['To pay', Money::format($run->payCents(), $run->currency), '', true]]" />
                <p class="muted sm" style="margin:0">Created by <asis-48>{{ $run->creator->name }}</asis-48>@if ($run->approver), approved by <asis-48>{{ $run->approver->name }}</asis-48> on {{ $run->approved_at->format('j M Y') }}@endif</p>
                <div class="tbl-wrap"><table class="tbl compact" style="min-width:0"><thead><tr><th>Supplier and invoice</th><th class="num">Amount</th><th class="num">Discount</th></tr></thead><tbody>
                    @foreach ($run->items as $i)<tr><td><div class="t1"><asis-48>{{ $i->supplier->name }}</asis-48></div><div class="muted sm"><span class="mono">{{ $i->invoice->supplier_ref }}</span>@if ($i->invoice->due_on) · due {{ $i->invoice->due_on->format('j M Y') }}@endif</div></td><td class="num mono">{{ Money::format($i->amount_cents, $run->currency) }}</td><td class="num mono">{{ $i->discount_cents ? '-' . Money::format($i->discount_cents, $run->currency) : '-' }}</td></tr>@endforeach
                </tbody></table></div>
                @if ($canEdit)<div class="row wrap" style="gap:8px">
                    @if ($run->status === 'draft')<button type="button" class="btn btn-p" wire:click="act('approve')"><x-icon name="check" />Approve</button>@endif
                    @if (in_array($run->status, ['approved', 'paid']))<a class="btn" href="{{ route('payruns.file', $run) }}"><x-icon name="download" />Bank file</a>@endif
                    @if ($run->status === 'approved')<button type="button" class="btn btn-p" wire:click="act('paid')" wire:confirm="Mark {{ $run->number }} as paid? Every invoice in it becomes Paid.">Mark as paid</button>@endif
                    @if (in_array($run->status, ['draft', 'approved']))<button type="button" class="btn btn-d" wire:click="act('cancel')" wire:confirm="Cancel {{ $run->number }}? Its invoices can go into another run.">Cancel</button>@endif
                </div>@endif
            </div>
        </x-drawer>
    @endif

    @if ($modal === 'new')
        <x-modal title="New payment run" :wide="true">
            <div class="stack" style="gap:14px">
                <div class="fgrid"><x-field label="Pay on" for="pr-d"><input id="pr-d" type="date" class="input" wire:model.live="n.pay_on"></x-field>
                    <x-field label="Invoices due by" for="pr-b" help="Invoices without a due date are always listed."><input id="pr-b" type="date" class="input" wire:model.live="n.due_by"></x-field>
                    <x-field label="Currency" for="pr-c"><select id="pr-c" class="select" wire:model.live="n.currency">@foreach ($currencies as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach</select></x-field></div>
                @if ($candidates->isEmpty())<x-empty icon="file" title="No approved invoice is due" text="Change the date or the currency, or approve invoices first." />
                @else<div class="tbl-wrap"><table class="tbl compact" style="min-width:0"><thead><tr><th style="width:36px"></th><th>Supplier</th><th>Invoice</th><th>Due</th><th class="num">Amount</th><th class="num">Discount on this day</th></tr></thead><tbody>
                    @foreach ($candidates as $c)<tr wire:key="cand-{{ $c['invoice']->id }}"><td><input type="checkbox" class="check" wire:model.live="pick.{{ $c['invoice']->id }}" aria-label="Add {{ $c['invoice']->supplier_ref }}"></td><td class="t1"><asis-48>{{ $c['invoice']->supplier->name }}</asis-48></td><td class="mono">{{ $c['invoice']->supplier_ref }}</td>
                        <td @if ($c['invoice']->due_on?->isPast()) style="color:var(--bad)" @endif>{{ $c['invoice']->due_on?->format('j M Y') ?? '-' }}</td><td class="num mono">{{ Money::format($c['amount'], $c['invoice']->currency) }}</td><td class="num mono">{{ $c['discount'] ? '-' . Money::format($c['discount'], $c['invoice']->currency) : '-' }}</td></tr>@endforeach
                </tbody></table></div>
                @php $chosen = $candidates->filter(fn ($c) => ! empty($pick[$c['invoice']->id])); @endphp
                <div class="row" style="justify-content:flex-end;gap:18px"><span class="muted sm">Chosen: <span class="mono">{{ $chosen->count() }}</span></span><b class="mono">{{ Money::format((int) $chosen->sum('amount') - (int) $chosen->sum('discount'), $n['currency']) }}</b></div>@endif
            </div>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="button" class="btn btn-p" wire:click="create" wire:loading.attr="disabled">Create the run</button></x-slot:foot>
        </x-modal>
    @endif
    @if ($modal === 'terms')
        <x-modal title="Payment details">
            <div class="stack" style="gap:14px"><x-field label="Bank account" for="tm-a" :opt="true" help="Printed in the bank file."><input id="tm-a" class="input mono" wire:model="t.account" maxlength="64"></x-field>
                <div class="fin-two"><x-field label="Early-payment discount, %" for="tm-p" :opt="true"><input id="tm-p" class="input mono" inputmode="decimal" wire:model="t.percent" placeholder="2"></x-field>
                    <x-field label="When paid within, days" for="tm-d" :opt="true"><input id="tm-d" class="input mono" inputmode="numeric" wire:model="t.days" placeholder="10"></x-field></div></div>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="button" class="btn btn-p" wire:click="saveTerms">Save</button></x-slot:foot>
        </x-modal>
    @endif
</div>
