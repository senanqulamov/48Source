@props(['row'])
@php use App\Support\Money; $r = $row['rfq']; $fmt = fn ($c) => $c === null ? '-' : Money::format((int) $c, 'USD', false); @endphp
<div class="stack">
    <x-facts :items="[
        ['Awarded value', $fmt($row['awarded']), '', true],
        ['Budget', $fmt($row['budget']), '', false],
        ['Average complete quote', $fmt($row['average']), '', false],
        ['Saved vs budget', $row['vsBudget'] !== null ? $fmt(max(0, $row['vsBudget'])) : '-', '', false],
        ['Saved vs average quote', $row['vsAverage'] !== null ? $fmt(max(0, $row['vsAverage'])) : '-', '', false],
        ['Quotations', (string) $row['quotes']->count(), 'complete', true],
    ]" />
    <x-card title="Quotations compared" :flush="true">
        @if ($row['quotes']->isEmpty())<div class="card-b faint">No complete quotations to compare.</div>
        @else<div class="tbl-wrap"><table class="tbl compact"><thead><tr><th>Supplier</th><th>Status</th><th class="num">Total</th><th class="num hide-sm">vs award</th></tr></thead><tbody>
            @foreach ($row['quotes']->sortBy('total_cents') as $q)
                <tr><td class="t1">{{ $q->supplier?->name ?? '-' }}</td>
                    <td><x-badge :status="['won' => 'ok', 'lost' => 'info', 'submitted' => 'warn'][$q->status] ?? 'info'" :label="ucfirst($q->status)" /></td>
                    <td class="num mono {{ $q->status === 'won' ? 'b' : '' }}">{{ $fmt($q->total_cents) }}</td>
                    <td class="num mono faint hide-sm">{{ $q->total_cents > $row['awarded'] ? '+' . $fmt($q->total_cents - $row['awarded']) : ($q->total_cents < $row['awarded'] ? '-' . $fmt($row['awarded'] - $q->total_cents) : '-') }}</td></tr>
            @endforeach
        </tbody></table></div>@endif
    </x-card>
    <x-card title="Requested items" :flush="true">
        @if ($r->items->isEmpty())<div class="card-b faint">No lines on this request.</div>
        @else<ul class="list">@foreach ($r->items as $it)<li><div class="grow"><div class="t1">{{ $it->name }}</div></div><b class="mono">{{ Money::qty($it->quantity_milli) }} {{ $it->unit }}</b></li>@endforeach</ul>@endif
    </x-card>
    @if (\Illuminate\Support\Facades\Route::has('rfqs.show'))<a class="btn btn-sm" href="{{ route('rfqs.show', $r) }}" wire:navigate>Open the full request<x-icon name="right" :size="14" /></a>@endif
</div>
