@props(['po', 'context' => []])
@php use App\Support\Money; $cur = $po->currency ?? 'USD'; $net = (int) $po->total_cents; $tax = (int) ($po->tax_cents ?? 0); @endphp
<div class="stack">
    <x-facts :items="array_merge([
        ['Supplier', $po->supplier?->name ?? '-', '', false],
        ['Category', $po->rfq?->category?->name ?? 'No category', '', false],
        ['Department', $po->buyer?->department ?: 'No department', '', false],
        ['Order date', $po->created_at?->format('j M Y') ?? '-', '', false],
        ['Status', ucfirst(str_replace('_', ' ', $po->status)), '', false],
        ['Order value', Money::format($net + $tax, $cur, false), '', true],
    ], $context)" />
    <x-card title="Line items" :flush="true">
        @if ($po->items->isEmpty())<div class="card-b faint">This order has no lines.</div>
        @else<div class="tbl-wrap"><table class="tbl compact"><thead><tr><th>Item</th><th class="num">Qty</th><th class="num hide-sm">Unit price</th><th class="num hide-sm">Tax</th><th class="num">Line total</th></tr></thead><tbody>
            @foreach ($po->items as $it)
                <tr><td class="tmain"><div class="t1">{{ $it->name }}</div>@if ($it->kind && $it->kind !== 'goods')<div class="t2 faint">{{ ucfirst($it->kind) }}</div>@endif</td>
                    <td class="num mono">{{ Money::qty($it->quantity_milli) }} {{ $it->unit }}</td>
                    <td class="num mono hide-sm">{{ Money::format($it->unit_price_cents, $cur, false) }}</td>
                    <td class="num mono faint hide-sm">{{ Money::format($it->tax_cents ?? 0, $cur, false) }}</td>
                    <td class="num mono b">{{ Money::format($it->total_cents, $cur, false) }}</td></tr>
            @endforeach
        </tbody><tfoot>
            <tr><td colspan="4" class="num faint">Net</td><td class="num mono">{{ Money::format($net, $cur, false) }}</td></tr>
            @if ($tax)<tr><td colspan="4" class="num faint">Tax</td><td class="num mono">{{ Money::format($tax, $cur, false) }}</td></tr>@endif
            <tr><td colspan="4" class="num b">Total</td><td class="num mono b">{{ Money::format($net + $tax, $cur, false) }}</td></tr>
        </tfoot></table></div>@endif
    </x-card>
    @if (\Illuminate\Support\Facades\Route::has('orders.show'))<a class="btn btn-sm" href="{{ route('orders.show', $po) }}" wire:navigate>Open the full order<x-icon name="right" :size="14" /></a>@endif
</div>
