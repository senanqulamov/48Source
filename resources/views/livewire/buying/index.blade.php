<div>
    <x-ph title="Guided buying" desc="Pick the right channel and supplier for each need, and catch buying that goes off policy." :crumbs="[['Guided buying']]">
        @perm('buying', 'E')<button type="button" class="btn btn-p" wire:click="edit"><x-icon name="plus" />New policy</button>@endperm
    </x-ph>
    <x-strip :items="$strip" />
    <div class="grid g-1-2" style="align-items:start">
        <x-card title="What should I do?" sub="Pick a need and amount">
            <div class="stack">
                <x-field label="Category" for="guide-cat"><select id="guide-cat" class="input" wire:model.live="categoryId"><option value="">Any category</option>@foreach ($categories as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></x-field>
                <x-field label="Estimated amount" for="guide-amt" help="Used to decide if the request must go to competition."><input id="guide-amt" class="input mono" wire:model.live.debounce.400ms="amount" placeholder="0.00"></x-field>
                <div class="note {{ $plan['escalated'] ? 'warn' : 'ok' }}">
                    <div class="t1">Use: <b>{{ \App\Models\BuyingPolicy::CHANNELS[$plan['channel']] ?? $plan['channel'] }}</b></div>
                    <div class="t2">{{ $plan['reason'] }}</div>
                    @if ($plan['quotes'] > 0)<div class="t2">Collect at least {{ $plan['quotes'] }} competing quotations.</div>@endif
                    @if ($policy?->preferredSupplier)<div class="t2">Preferred supplier: <b>{{ $policy->preferredSupplier->name }}</b></div>@endif
                </div>
                @if ($contracts->isNotEmpty())
                    <div><div class="lbl">Active contracts you can release against</div><ul class="list">@foreach ($contracts as $c)<li class="click" data-href="{{ route('contracts.show', $c) }}" tabindex="0"><div class="grow"><div class="t1">{{ $c->title }}</div><div class="t2 mono">{{ $c->number }} · {{ $c->supplier?->name }}</div></div><span class="faint sm">ends {{ $c->ends_on->format('j M Y') }}</span></li>@endforeach</ul></div>
                @endif
            </div>
        </x-card>
        <div class="stack">
            <x-card title="Buying policies" :flush="true">
                @if ($policies->isEmpty())<x-empty icon="check" title="No policies yet" text="Add a policy so each category routes to the right channel and supplier." />
                @else<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Category</th><th>Channel</th><th class="hide-md">Preferred supplier</th><th class="num">Quotes</th><th></th></tr></thead><tbody>
                    @foreach ($policies as $p)
                        <tr><td class="tmain"><div class="t1">{{ $p->category?->name ?? 'Default (any category)' }}</div>@if (! $p->is_active)<div class="t2">Inactive</div>@endif</td>
                            <td><x-badge status="info" :label="$p->channelLabel()" /></td>
                            <td class="hide-md">{{ $p->preferredSupplier?->name ?? '-' }}</td>
                            <td class="num mono">{{ $p->require_quotes ?: '-' }}</td>
                            <td class="num">@perm('buying', 'E')<button class="icon-btn" wire:click="edit({{ $p->id }})" aria-label="Edit"><x-icon name="edit" :size="15" /></button><button class="icon-btn" wire:click="delete({{ $p->id }})" wire:confirm="Remove this policy?" aria-label="Remove"><x-icon name="trash" :size="15" /></button>@endperm</td></tr>
                    @endforeach
                </tbody></table></div>@endif
            </x-card>
            <x-card title="Off-policy buying" sub="Last 90 days" :flush="true">
                @if ($offPolicy->isEmpty())<div class="card-b faint">Every recent order followed its category policy.</div>
                @else<ul class="list">@foreach ($offPolicy as $x)<li class="click" data-href="{{ route('orders.show', $x['po']) }}" tabindex="0"><x-badge status="warn" label="Off policy" /><div class="grow"><div class="t1">{{ $x['po']->supplier?->name }} · {{ \App\Support\Money::format($x['spent'], 'USD', false) }}</div><div class="t2 mono">{{ $x['po']->number }} · preferred: {{ $x['preferred'] ?? '-' }}</div></div><x-icon name="right" /></li>@endforeach</ul>@endif
            </x-card>
        </div>
    </div>

    @if ($modal === 'policy')
        <x-modal title="Buying policy">
            <div class="grid-2">
                <x-field label="Category" for="p-cat" help="Leave empty for a default that applies to any category."><select id="p-cat" class="input" wire:model="f.category_id"><option value="">Default (any category)</option>@foreach ($categories as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></x-field>
                <x-field label="Channel" for="p-ch"><select id="p-ch" class="input" wire:model="f.channel">@foreach (\App\Models\BuyingPolicy::CHANNELS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field>
                <x-field label="Preferred supplier" for="p-sup" :opt="true"><select id="p-sup" class="input" wire:model="f.preferred_supplier_id"><option value="">None</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></x-field>
                <x-field label="Contract" for="p-con" :opt="true"><select id="p-con" class="input" wire:model="f.contract_id"><option value="">None</option>@foreach ($contractOptions as $c)<option value="{{ $c->id }}">{{ $c->number }} - {{ $c->title }}</option>@endforeach</select></x-field>
                <x-field label="Competition threshold" for="p-th" :opt="true" help="Above this amount a request must go to competition."><input id="p-th" class="input mono" wire:model="f.threshold" placeholder="0.00"></x-field>
                <x-field label="Minimum quotes" for="p-q"><input id="p-q" type="number" min="0" max="9" class="input mono" wire:model="f.require_quotes"></x-field>
                <x-field label="Note" for="p-note" :opt="true" :full="true"><input id="p-note" class="input" wire:model="f.note" placeholder="Guidance shown to the buyer"></x-field>
                <x-field label="Active" for="p-act"><label class="sw"><input id="p-act" type="checkbox" role="switch" wire:model="f.is_active"><span></span></label></x-field>
            </div>
            <x-slot:foot><button class="btn" wire:click="close">Cancel</button><button class="btn btn-p" wire:click="save">Save policy</button></x-slot:foot>
        </x-modal>
    @endif
</div>
