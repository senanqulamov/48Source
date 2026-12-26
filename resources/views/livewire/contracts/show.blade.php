@php use App\Support\Money; use App\Models\ContractRelease; $pct = $c->ceiling_cents ? (int) min(100, intdiv($c->released_cents * 100, $c->ceiling_cents)) : 0; $bv = ['active' => 'ok', 'expired' => 'warn', 'terminated' => 'bad']; @endphp
<div>
    <x-ph :title="$c->title" :crumbs="[['Contracts', route('contracts.index')], [$c->number]]" :recent="$c->number" :recent-sub="$c->title">
        <x-slot:pre><div class="row wrap" style="margin-bottom:4px"><span class="mono muted">{{ $c->number }}</span>@if ($c->version > 1)<span class="tag">Version {{ $c->version }}</span>@endif<x-badge :status="$bv[$c->status] ?? 'draft'" :label="$c->statusLabel()" /><span class="tag">{{ $c->supplier->name }}</span></div></x-slot:pre>
        @if ($sourcing)
            @if ($c->status === 'draft')@perm('contracts', 'E')<a class="btn" href="{{ route('contracts.edit', $c) }}" wire:navigate><x-icon name="edit" />Edit</a><button type="button" class="btn btn-p" wire:click="activate" wire:confirm="Activate this contract? The supplier is told and the price list is fixed."><x-icon name="check" />Activate</button>@endperm
            @elseif ($c->status === 'active')@perm('contracts', 'E')<button type="button" class="btn" wire:click="editCatalogue"><x-icon name="store" />{{ $c->catalogue ? 'In the catalogue' : 'Open to the catalogue' }}</button><button type="button" class="btn btn-d" wire:click="open('end')">Terminate</button>@endperm @perm('contracts', 'C')<button type="button" class="btn btn-p" wire:click="open('release')"><x-icon name="plus" />Release order</button>@endperm @endif
        @endif
    </x-ph>
    <x-tabs :on="$tab" :tabs="['overview' => 'Overview', 'process' => 'Process', 'prices' => ['Price list', $c->items->count()], 'releases' => ['Release orders', $c->releases->count()], 'documents' => ['Documents', $docCount], 'amendments' => ['Amendments', $amendments->count()], 'terms' => 'Terms', 'history' => 'History']" />
    @if ($tab === 'overview')
    <x-flow :doc="$c" :peek="(bool) $behind" />
    @if ($sourcing && $c->status === 'draft')<x-approval :doc="$c" then="activated" />@endif
    @if ($c->status === 'terminated')<div style="margin-bottom:16px"><x-note kind="bad"><b>Terminated.</b> {{ $c->end_reason }}</x-note></div>
    @elseif ($c->status === 'active' && $c->ends_on->lte(now()->addDays(30)))<div style="margin-bottom:16px"><x-note kind="warn"><b>Ends {{ $c->ends_on->diffForHumans(['parts' => 1]) }}.</b> Start the renewal or a new request in time.</x-note></div>@endif
    @if ($behind)<livewire:line.peek :type="$behind[0]" :doc-id="$behind[1]" :key="'peek-' . $behind[0] . '-' . $behind[1]" />@endif
    <x-facts :items="[['Period', $c->starts_on->format('j M Y') . ' - ' . $c->ends_on->format('j M Y')], ['Ceiling', $c->ceiling_cents ? Money::format($c->ceiling_cents, $c->currency) : 'No ceiling', '', true], ['Released', Money::format($c->released_cents, $c->currency), $c->ceiling_cents ? '· ' . $pct . '%' : '', true], ['Left', $c->ceiling_cents ? Money::format($c->remainingCents(), $c->currency) : 'Unlimited', '', true], ['Owner', $c->owner->name]]" />
    @if (in_array($c->status, ['active', 'expired', 'terminated'], true))
        @php
            // How fast the contract is being used, compared with how much of its term has passed.
            $live = $c->releases->where('status', '!=', 'cancelled');
            $days = max(1, (int) $c->starts_on->diffInDays($c->ends_on)); $gone = min($days, max(0, (int) $c->starts_on->diffInDays(now(), false)));
            $timePct = (int) round($gone * 100 / $days); $usedPct = $c->ceiling_cents ? min(100, (int) round($c->released_cents * 100 / $c->ceiling_cents)) : null;
            $perMonth = $gone > 0 ? (int) round($c->released_cents / max(1, $gone / 30)) : 0;
            $atEnd = $gone > 0 ? (int) round($c->released_cents * $days / $gone) : 0;
            $runsOut = $c->ceiling_cents && $c->released_cents > 0 && $gone > 0 && $atEnd > $c->ceiling_cents && $c->status === 'active' ? $c->starts_on->copy()->addDays((int) ceil($gone * $c->ceiling_cents / $c->released_cents)) : null;
            $months = \App\Support\Chart::lastMonths();
            $byMonth = array_map(fn ($k) => intdiv((int) $live->filter(fn ($r) => $r->created_at->format('Y-m') === $k)->sum('total_cents'), 100), array_keys($months));
            $ahead = $usedPct !== null && $usedPct > $timePct + 10;
        @endphp
        <section class="use" aria-label="Consumption">
            <div class="use-a">
                <h2>Consumption</h2>
                <div class="use-row"><span class="lbl">Term passed</span><div class="ful-bar"><i style="width:{{ $timePct }}%"></i></div><span class="mono sm">{{ $timePct }}%</span></div>
                @if ($usedPct !== null)<div class="use-row"><span class="lbl">Value released</span><div class="ful-bar {{ $usedPct >= 90 ? 'bad' : ($ahead ? 'warn' : 'ok') }}"><i style="width:{{ $usedPct }}%"></i></div><span class="mono sm">{{ $usedPct }}%</span></div>@endif
                <dl class="use-kv">
                    <dt>Release orders</dt><dd class="mono">{{ $live->count() }}</dd>
                    <dt>Average per month</dt><dd class="mono">{{ Money::format($perMonth, $c->currency) }}</dd>
                    @if ($c->status === 'active')<dt>Expected by the end date</dt><dd class="mono">{{ Money::format($atEnd, $c->currency) }}</dd>@endif
                    @if ($runsOut)<dt>Ceiling reached at this pace</dt><dd class="mono">{{ $runsOut->format('j M Y') }}</dd>@endif
                </dl>
                @if ($runsOut)<x-note kind="warn">At this pace the ceiling is used up before the contract ends. Raise the ceiling with an amendment, or plan a new request.</x-note>
                @elseif ($c->status === 'active' && $usedPct !== null && $timePct >= 50 && $usedPct < $timePct / 2)<x-note kind="info">The contract is used much less than planned. Check whether orders are placed outside it.</x-note>@endif
            </div>
            <div class="use-b"><h3 class="lbl">Released per month</h3>{!! \App\Support\Chart::bars(array_values($months), $byMonth, null, $c->currency) !!}</div>
        </section>
    @endif
    @endif
    @if ($tab === 'process')
        @php $ended = in_array($c->status, ['expired', 'terminated'], true); $cat = ['draft' => 0, 'active' => 1, 'expired' => 2, 'terminated' => 2][$c->status] ?? 0; @endphp
        <x-life label="Contract progress" :steps="['Draft', 'Active', $c->status === 'terminated' ? 'Terminated' : 'Ended']" :at="$cat" :final="$ended">
            <x-slot:next>
                @switch($c->status)
                    @case('draft') Next step: activate the contract so release orders can be made. @break
                    @case('active') In force until {{ $c->ends_on->format('j M Y') }}. @break
                    @case('expired') Ended on {{ $c->ends_on->format('j M Y') }}. @break
                    @case('terminated') {{ $c->end_reason }} @break
                @endswitch
            </x-slot:next>
        </x-life>
        @if ($sourcing && ! $behind)<div style="margin-bottom:16px"><x-note kind="info">This contract was made on its own, not from a request or an order, so there are no purchase steps behind it. Every release order has its own steps on its order page.</x-note></div>@endif
    @endif
    @if ($tab === 'prices')
        <x-card :flush="true"><div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Item</th><th>Unit</th><th class="num">Unit price</th></tr></thead><tbody>@foreach ($c->items as $it)<tr><td class="t1">{{ $it->name }}</td><td>{{ $it->unit }}</td><td class="num mono b">{{ Money::format($it->unit_price_cents, $c->currency) }}</td></tr>@endforeach</tbody></table></div></x-card>
    @elseif ($tab === 'releases')
        @if ($c->releases->isEmpty())<x-card><x-empty icon="box" title="No release orders yet" text="A release order calls off quantities at the contract prices." /></x-card>
        @else
            <div class="stack" style="gap:10px">
                @foreach ($c->releases->sortByDesc('id') as $ro)
                    <details class="qd" wire:key="ro-{{ $ro->id }}" @if ($loop->first) open @endif><summary><span style="flex:1;min-width:160px"><b class="mono">{{ $ro->number }}</b><span class="muted sm" style="display:block">{{ $ro->created_at->format('j M Y') }} · by {{ $ro->creator->name }}@if ($ro->needed_by) · needed by {{ $ro->needed_by->format('j M Y') }}@endif</span></span>
                        <span class="num"><span class="muted xs" style="display:block">Total</span><b class="mono" style="font-size:15px">{{ Money::format($ro->total_cents, $c->currency) }}</b></span><x-badge :status="['issued' => 'info', 'accepted' => 'warn', 'delivered' => 'ok', 'cancelled' => 'bad'][$ro->status]" :label="$ro->statusLabel()" />
                        @if ($ro->order && auth()->user()->allowed('orders'))<a class="btn btn-sm" href="{{ route('orders.show', $ro->order) }}" wire:navigate>Order <span class="mono">{{ $ro->order->number }}</span></a>@endif
                        @perm('contracts', 'E')
                            @if ($ro->status === 'issued' && ! $sourcing)<button type="button" class="btn btn-sm btn-p" wire:click="move({{ $ro->id }}, 'accepted')">Accept</button>@endif
                            @if ($ro->status === 'issued' && $sourcing)<button type="button" class="btn btn-sm btn-d" wire:click="move({{ $ro->id }}, 'cancelled')" wire:confirm="Cancel {{ $ro->number }}? Its value goes back to the contract.">Cancel</button>@endif
                            @if ($ro->status === 'accepted' && $sourcing && ! $ro->order)<button type="button" class="btn btn-sm btn-p" wire:click="move({{ $ro->id }}, 'delivered')">Confirm delivery</button>@endif
                        @endperm
                        <span class="cv"><x-icon name="down" /></span></summary>
                        <div class="tbl-wrap"><table class="tbl compact" style="min-width:0"><thead><tr><th>Item</th><th class="num">Quantity</th><th class="num">Unit price</th><th class="num">Total</th></tr></thead><tbody>@foreach ($ro->items as $l)<tr><td class="t1">{{ $l->name }}</td><td class="num mono">{{ Money::qty($l->quantity_milli) }} <span class="faint">{{ $l->unit }}</span></td><td class="num mono">{{ Money::format($l->unit_price_cents, $c->currency) }}</td><td class="num mono b">{{ Money::format($l->total_cents, $c->currency) }}</td></tr>@endforeach</tbody></table></div>
                        @if ($ro->note)<div class="sm muted" style="padding:10px 16px;border-top:1px solid var(--line)">Note: {{ $ro->note }}</div>@endif
                    </details>
                @endforeach
            </div>
        @endif
    @elseif ($tab === 'documents')
        @if ($sourcing)@perm('contracts', 'E')<div class="row" style="justify-content:flex-end;margin-bottom:12px"><button type="button" class="btn btn-p" wire:click="document"><x-icon name="upload" />Upload document</button></div>@endperm @endif
        @if ($documents->isEmpty())<x-card><x-empty icon="paperclip" title="No documents yet" :text="$sourcing ? 'Upload the draft, the signed copy and annexes. Every new version is kept.' : 'The buyer has not shared a signed copy or an annex yet.'" /></x-card>
        @else
            <x-card :flush="true"><div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Document</th><th>Kind</th><th class="num">Version</th><th class="hide-sm">Uploaded</th><th class="hide-md">Size</th><th style="width:230px"></th></tr></thead><tbody>
                @foreach ($documents as $versions)
                    @foreach ($versions as $doc)
                        <tr wire:key="cd-{{ $doc->id }}" @class(['off' => ! $doc->is_current])>
                            <td class="tmain"><div class="t1">{{ $doc->title }}</div><div class="t2">{{ $doc->original_name }}@if ($doc->note) <span>· {{ $doc->note }}</span>@endif</div>
                                @if ($doc->signatures->isNotEmpty())<div class="cd-sig">@foreach ($doc->signatures as $sg)<span class="tag" title="SHA-256 {{ $sg->file_hash }}"><x-icon name="check" :size="12" /> {{ $sg->party === 'buyer' ? 'Confirmed by the buyer' : 'Confirmed by the supplier' }}: {{ $sg->name }}, {{ $sg->signed_at->format('j M Y H:i') }}</span>@endforeach</div>@endif</td>
                            <td><span class="tag">{{ \App\Models\ContractDocument::KINDS[$doc->kind] }}</span></td>
                            <td class="num mono">{{ $doc->version }}@if ($doc->is_current && $versions->count() > 1) <span class="tag">Current</span>@endif</td>
                            <td class="hide-sm">{{ $doc->created_at->format('j M Y') }}<div class="t2">{{ $doc->uploader?->name ?? '-' }}</div></td><td class="hide-md mono">{{ $doc->sizeLabel() }}</td>
                            <td class="num" style="white-space:nowrap"><a class="btn btn-sm" href="{{ route('contracts.document', ['number' => $c->number, 'document' => $doc->id]) }}" target="_blank" rel="noopener"><x-icon name="download" :size="14" />Download</a>
                                @if ($party && $doc->is_current && in_array($doc->kind, \App\Models\ContractDocument::SHARED, true) && ! $doc->signatures->contains('party', $party))<button type="button" class="btn btn-sm btn-p" wire:click="sign({{ $doc->id }})">Confirm</button>@endif
                                @if ($sourcing)@perm('contracts', 'E')@if ($doc->is_current)<button type="button" class="btn btn-sm" wire:click="document({{ $doc->id }})">New version</button>@endif
                                    <button type="button" class="icon-btn" wire:click="removeDocument({{ $doc->id }})" wire:confirm="Remove this version of the document?" aria-label="Remove version" title="Remove"><x-icon name="trash" :size="15" /></button>@endperm @endif</td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody></table></div></x-card>
            @if ($sourcing)<div style="margin-top:12px"><x-note kind="info">The supplier sees signed copies and annexes. Drafts and other documents stay with you.</x-note></div>@endif
            <div style="margin-top:12px"><x-note kind="info">Both sides can confirm a signed copy or an annex here with their password. The confirmation records the name, the time and the fingerprint of the file. It is not a qualified electronic signature.</x-note></div>
        @endif
    @elseif ($tab === 'amendments')
        @if ($sourcing && $c->status === 'active')@perm('contracts', 'E')<div class="row" style="justify-content:flex-end;margin-bottom:12px"><button type="button" class="btn btn-p" wire:click="amendment"><x-icon name="edit" />Amend contract</button></div>@endperm @endif
        @if ($amendments->isEmpty())<x-card><x-empty icon="edit" title="No amendments" text="An amendment changes the end date, the ceiling, the payment terms or prices of a contract in force, and keeps what it said before." /></x-card>
        @else
            <div class="stack" style="gap:12px">
                @foreach ($amendments as $am)
                    <x-card wire:key="am-{{ $am->id }}" :title="$am->label()" :sub="$am->creator?->name . ' · ' . $am->created_at->format('j M Y')">
                        <x-slot:act><x-badge :status="['draft' => 'warn', 'applied' => 'ok'][$am->status] ?? 'mute'" :label="\App\Models\ContractAmendment::STATUSES[$am->status]" /></x-slot:act>
                        <p style="margin-bottom:12px">{{ $am->reason }}</p>
                        <div class="tbl-wrap"><table class="tbl compact" style="min-width:0"><thead><tr><th>What changes</th><th>{{ $am->status === 'applied' ? 'Before' : 'Now' }}</th><th>{{ $am->status === 'applied' ? 'Since ' . $am->applied_at->format('j M Y') : 'New' }}</th></tr></thead><tbody>
                            @foreach ($amended[$am->id] ?? [] as [$what, $old, $new])<tr><td>{{ $what }}</td><td class="mono muted">{{ $old }}</td><td class="mono b">{{ $new }}</td></tr>@endforeach
                        </tbody></table></div>
                        @if ($am->status === 'draft' && $sourcing)<x-approval :doc="$am" then="put in force" :compact="true" request="amendmentApproval({{ $am->id }})" approve="decideAmendment({{ $am->id }}, true)" reject="decideAmendment({{ $am->id }}, false)" />@endif
                        @if ($am->status === 'draft' && $sourcing)@perm('contracts', 'E')<div class="row" style="justify-content:flex-end;margin-top:14px"><button type="button" class="btn" wire:click="cancelAmendment({{ $am->id }})" wire:confirm="Cancel this amendment? The contract stays as it is.">Cancel amendment</button><button type="button" class="btn" wire:click="amendment({{ $am->id }})">Edit</button>
                            <button type="button" class="btn btn-p" wire:click="applyAmendment({{ $am->id }})" wire:confirm="Put this amendment in force? The supplier is told and release orders use the new values."><x-icon name="check" />Put in force</button></div>@endperm @endif
                    </x-card>
                @endforeach
            </div>
        @endif
    @elseif ($tab === 'terms')
        @if ($sourcing && $c->status === 'draft')@perm('contracts', 'E')<div class="row" style="justify-content:flex-end;margin-bottom:12px"><button type="button" class="btn" wire:click="template"><x-icon name="file" />Use a template</button></div>@endperm @endif
        <x-card><dl class="kv"><dt>Supplier</dt><dd>{{ $c->supplier->name }}</dd><dt>Payment terms</dt><dd>{{ $c->payment_terms ?: '-' }}</dd><dt>Currency</dt><dd>{{ $c->currency }}</dd><dt>Terms and notes</dt><dd style="white-space:pre-line">{{ $c->terms ?: '-' }}</dd></dl></x-card>
    @elseif ($tab === 'history')
        <x-card><x-history :logs="$logs" /></x-card>
    @endif
    @if ($behind)<div @class(['pw-off' => $tab !== 'process'])><livewire:line.card :type="$behind[0]" :doc-id="$behind[1]" :key="'line-' . $behind[0] . '-' . $behind[1]" /></div>@endif
    @if ($modal === 'catalogue')
        <x-modal title="Catalogue">
            <div class="stack" style="gap:14px"><p class="muted sm" style="margin:0">When a contract is in the catalogue, everyone who may raise a requisition can order its items themselves, at the contract prices. Each order is a release order on this contract.</p>
                <label class="row" style="gap:10px;cursor:pointer"><input type="checkbox" class="check" wire:model="cat.on"><b>Show the items of this contract in the catalogue</b></label>
                <x-field label="Most a person can order at a time" for="ct-l" :opt="true" :help="'In ' . $c->currency . '. Empty means no limit other than the contract ceiling.'"><input id="ct-l" class="input mono" inputmode="decimal" wire:model="cat.limit" placeholder="0.00"></x-field></div>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="button" class="btn btn-p" wire:click="saveCatalogue">Save</button></x-slot:foot>
        </x-modal>
    @endif
    @if ($modal === 'release')
        <x-modal title="New release order" :wide="true">
            <p class="muted" style="margin-bottom:12px">Enter the quantities to call off at the contract prices.@if ($c->ceiling_cents) {{ Money::format($c->remainingCents(), $c->currency) }} is left under the ceiling.@endif</p>
            <div class="tbl-wrap"><table class="tbl compact" style="min-width:0"><thead><tr><th>Item</th><th class="num">Unit price</th><th style="width:150px">Quantity</th></tr></thead><tbody>@foreach ($c->items as $it)<tr><td class="t1">{{ $it->name }}</td><td class="num mono">{{ Money::format($it->unit_price_cents, $c->currency) }} <span class="faint">/{{ $it->unit }}</span></td><td><input class="input mono" inputmode="decimal" wire:model="qty.{{ $it->id }}" aria-label="Quantity of {{ $it->name }}" placeholder="0"></td></tr>@endforeach</tbody></table></div>
            <div class="fgrid" style="margin-top:14px"><x-field label="Needed by" for="ro-need" :opt="true"><input id="ro-need" type="date" class="input" min="{{ \App\Support\UserTime::today() }}" wire:model="neededBy"></x-field><x-field label="Note to the supplier" for="ro-note" :opt="true"><input id="ro-note" class="input" wire:model="note"></x-field></div>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="button" class="btn btn-p" wire:click="release" wire:loading.attr="disabled">Send release order</button></x-slot:foot>
        </x-modal>
    @elseif ($modal === 'document')
        <x-modal :title="$replaceId ? 'Upload a new version' : 'Upload document'">
            <form class="stack" wire:submit="saveDocument" id="cdForm" novalidate>
                <x-field label="File" for="cdFile" name="file" help="PDF, Word, JPG or PNG."><input id="cdFile" type="file" class="input" style="padding:8px" wire:model="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"></x-field>
                <div wire:loading wire:target="file" class="muted sm">Uploading...</div>
                <div class="fin-two"><x-field label="Title" for="cdTitle" :opt="true" help="Left empty, the file name is used."><input id="cdTitle" class="input" wire:model="d.title" maxlength="160"></x-field>
                    <x-field label="Kind" for="cdKind"><select id="cdKind" class="select" wire:model="d.kind">@foreach (\App\Models\ContractDocument::KINDS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field></div>
                <x-field label="Note" for="cdNote" :opt="true"><input id="cdNote" class="input" wire:model="d.note" maxlength="300" placeholder="What changed in this version"></x-field>
            </form>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="submit" form="cdForm" class="btn btn-p" wire:loading.attr="disabled">Upload</button></x-slot:foot>
        </x-modal>
    @elseif ($modal === 'amendment')
        <x-modal :title="$amendmentId ? 'Edit amendment' : 'Amend contract'" :wide="true">
            <p class="muted" style="margin-bottom:12px">Change only what the amendment changes. Everything else stays as it is.</p>
            <form class="stack" wire:submit="saveAmendment" id="amForm" novalidate>
                <x-field label="Why the contract is amended" for="amWhy"><input id="amWhy" class="input" wire:model="d.reason" maxlength="500" autofocus></x-field>
                <div class="fin-two"><x-field label="End date" for="amEnd"><input id="amEnd" type="date" class="input" wire:model="d.ends_on" min="{{ \App\Support\UserTime::today() }}"></x-field>
                    <x-field label="Payment terms" for="amTerms" :opt="true"><input id="amTerms" class="input" wire:model="d.payment_terms" maxlength="60"></x-field></div>
                <div class="fin-two"><x-field label="Ceiling" for="amCeil" :opt="true" :help="'Released so far: ' . Money::format($c->released_cents, $c->currency)"><input id="amCeil" class="input mono" inputmode="decimal" wire:model="d.ceiling" @disabled($d['no_ceiling'] ?? false)></x-field>
                    <div class="field"><label for="amNoCeil">Ceiling</label><label class="row fin-check"><input id="amNoCeil" type="checkbox" class="chk" wire:model.live="d.no_ceiling"><span>No ceiling</span></label></div></div>
                <div class="tbl-wrap"><table class="tbl compact" style="min-width:0"><thead><tr><th>Item</th><th class="num">Price now</th><th style="width:170px">New price</th></tr></thead><tbody>
                    @foreach ($c->items as $it)<tr wire:key="amp-{{ $it->id }}"><td class="t1">{{ $it->name }} <span class="muted sm">/ {{ $it->unit }}</span></td><td class="num mono">{{ Money::format($it->unit_price_cents, $c->currency) }}</td><td><input class="input mono" inputmode="decimal" wire:model="d.prices.{{ $it->id }}" placeholder="unchanged" aria-label="New price of {{ $it->name }}"></td></tr>@endforeach
                </tbody></table></div>
            </form>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="submit" form="amForm" class="btn">Save as draft</button><button type="button" class="btn btn-p" wire:click="saveAmendment(true)" wire:loading.attr="disabled"><x-icon name="check" />Put in force</button></x-slot:foot>
        </x-modal>
    @elseif ($modal === 'template')
        <x-modal title="Use a template" :wide="true">
            @if ($templates->isEmpty())<x-empty icon="file" title="No templates yet" text="Templates are built from clauses on the Contract documents page."><a class="btn btn-p" href="{{ route('cdocs.index', ['tab' => 'templates']) }}" wire:navigate>Open templates</a></x-empty>
            @else
                <p class="muted" style="margin-bottom:12px">The text of the template replaces the terms of this draft. Names, dates and amounts are filled in from the contract.</p>
                <x-field label="Template" for="ctTpl"><select id="ctTpl" class="select" wire:model.live="templateId"><option value="">Choose a template</option>@foreach ($templates as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></x-field>
                @if ($preview !== '')<div class="field" style="margin-top:12px"><label>Preview</label><div class="ct-preview">{{ $preview }}</div></div>@endif
            @endif
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button>@if ($templates->isNotEmpty())<button type="button" class="btn btn-p" wire:click="useTemplate" wire:loading.attr="disabled">Use this text</button>@endif</x-slot:foot>
        </x-modal>
    @elseif ($modal === 'sign' && $signDoc)
        <x-modal title="Confirm this document">
            <p style="margin-bottom:8px"><b>{{ $signDoc->title }}</b> <span class="tag">Version {{ $signDoc->version }}</span> <span class="mono muted">{{ $c->number }}</span></p>
            <p style="margin-bottom:12px">You confirm that this document is the agreed text of the contract. Your name, the time and the fingerprint of the file are recorded and shown to the other side.</p>
            <form wire:submit="confirmSign" id="sgForm" novalidate><x-field label="Your password" for="sgPw"><input id="sgPw" type="password" class="input" wire:model="password" autocomplete="current-password" autofocus></x-field></form>
            <div style="margin-top:12px"><x-note kind="warn">This is a confirmation inside 48Source. It is not a qualified electronic signature. Keep the paper or the qualified signed copy where the law asks for one.</x-note></div>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="submit" form="sgForm" class="btn btn-p" wire:loading.attr="disabled"><x-icon name="check" />Confirm</button></x-slot:foot>
        </x-modal>
    @elseif ($modal === 'end')
        <x-modal title="Terminate this contract?"><p style="margin-bottom:12px">No more release orders can be placed on <b class="mono">{{ $c->number }}</b>. This cannot be undone.</p>
            <x-field label="Reason" for="ct-why"><textarea id="ct-why" class="textarea" rows="3" wire:model="reason" autofocus></textarea></x-field>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Keep it</button><button type="button" class="btn btn-d solid" wire:click="terminate">Terminate</button></x-slot:foot></x-modal>
    @endif
</div>
