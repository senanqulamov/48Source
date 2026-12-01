@php
    use App\Support\Money; use App\Models\Approval; use App\Models\ApprovalRule;
    $tone = ['approved' => 'ok', 'rejected' => 'bad', 'pending' => 'warn', 'waiting' => 'mute'];
@endphp
<div>
    <x-ph title="Approvals" desc="Purchase orders, contracts and invoices that need a second pair of eyes before they go out. The rules say which document, from which amount, needs whom." :crumbs="[['Approvals']]">
        @if ($tab === 'rules' && $canRules)<button type="button" class="btn btn-p" wire:click="rule"><x-icon name="plus" />Add rule</button>@endif
        @if ($tab === 'standins')<button type="button" class="btn btn-p" wire:click="standin"><x-icon name="plus" />Add stand-in</button>@endif
    </x-ph>
    <x-strip :items="$strip" />
    @if ($reqWaiting && $tab === 'inbox')<div style="margin-bottom:16px"><x-note kind="info"><span>Requisitions waiting for your approval: {{ $reqWaiting }}.</span> <a href="{{ route('requisitions.index', ['status' => 'pending']) }}" wire:navigate>Open requisitions</a></x-note></div>@endif
    <x-tabs :on="$tab" :tabs="$tabs" />

    @if ($tab === 'pace')
        @php $dur = fn (?int $h) => $h === null ? '-' : ($h < 48 ? $h . ' h' : round($h / 24, 1) . ' d'); @endphp
        <div class="an-kpi">
            <div><span class="lbl">Decided in 90 days</span><b class="mono">{{ $pace['decided'] }}</b><span class="muted xs">steps</span></div>
            <div><span class="lbl">Average time to decide</span><b class="mono">{{ $dur($pace['hours']) }}</b><span class="muted xs">from request to decision</span></div>
            <div><span class="lbl">Rejected</span><b class="mono">{{ $pace['decided'] ? round($pace['rejected'] * 100 / $pace['decided']) : 0 }}%</b><span class="muted xs">{{ $pace['rejected'] }} <span>steps</span></span></div>
            <div><span class="lbl">Waiting too long</span><b class="mono" @if ($pace['late']) style="color:var(--bad)" @endif>{{ $pace['late'] }}</b><span class="muted xs"><span>of</span> {{ $pace['waiting'] }} <span>waiting now</span></span></div>
        </div>
        <div class="grid g-2">
            <x-card title="Decisions per week" sub="Last 8 weeks">{!! \App\Support\Chart::bars(array_keys($pace['weeks']), array_values($pace['weeks'])) !!}</x-card>
            <x-card title="Waiting now, by age">
                {!! \App\Support\Chart::hbars(collect($pace['buckets'])->map(fn ($n, $l) => [\App\Support\Translator::text($l), $n, (string) $n])->values()->all()) !!}
                @if ($pace['oldest'])<h3 class="lbl" style="margin:14px 0 6px">Waiting longest</h3><ul class="list">@foreach ($pace['oldest'] as $o)<li><a class="row grow" href="{{ $o['url'] }}" wire:navigate style="color:inherit;gap:10px"><span class="mono b"><asis-48>{{ $o['reference'] }}</asis-48></span><span class="grow trunc muted"><asis-48>{{ $o['label'] }}</asis-48></span><x-badge :status="$o['days'] > $pace['limitDays'] ? 'bad' : 'warn'" :label="$o['days'] . ' d'" /></a></li>@endforeach</ul>@endif
            </x-card>
            <x-card title="By step" sub="Slowest first" :flush="true">
                @if (! $pace['steps'])<x-empty icon="check" title="No decisions yet" text="Steps appear here once documents are approved or rejected." />
                @else<div class="tbl-wrap"><table class="tbl compact" style="min-width:0"><thead><tr><th>Step</th><th class="num">Decided</th><th class="num">Rejected</th><th class="num">Average time</th><th class="num">Waiting</th></tr></thead><tbody>
                    @foreach ($pace['steps'] as $s)<tr><td class="t1"><asis-48>{{ $s['label'] }}</asis-48></td><td class="num mono">{{ $s['decided'] }}</td><td class="num mono">{{ $s['rejected'] }}</td><td class="num mono b">{{ $dur($s['hours']) }}</td><td class="num mono">{{ $s['waiting'] }}</td></tr>@endforeach
                </tbody></table></div>@endif
            </x-card>
            @if ($pace['people'])
                <x-card title="By approver" sub="Decisions in the last 90 days" :flush="true"><div class="tbl-wrap"><table class="tbl compact" style="min-width:0"><thead><tr><th>Approver</th><th class="num">Decided</th><th class="num">Average time</th></tr></thead><tbody>
                    @foreach ($pace['people'] as $p)<tr><td class="t1"><asis-48>{{ $p['name'] }}</asis-48></td><td class="num mono">{{ $p['decided'] }}</td><td class="num mono b">{{ $dur($p['hours']) }}</td></tr>@endforeach
                </tbody></table></div></x-card>
            @endif
        </div>
    @elseif ($rows !== null)
        <x-dt :lw="$this" :rows="$rows" :id="'apv' . $tab" search="Search document, supplier or step" label="Search approvals" noun="approvals" :all="$tab === 'inbox' ? $tabs['inbox'][1] : null" :quick="$quick" :facets="$facets" :export="true" :cols="['supplier' => 'Supplier', 'by' => 'Sent by', 'sent' => 'Sent']">
            <x-slot:empty>
                @if ($tab === 'inbox')<x-empty icon="check" title="Nothing is waiting for you" text="When a document reaches a step you approve, it is listed here and you are told." />
                @elseif ($tab === 'sent')<x-empty icon="send" title="You have not sent anything for approval" text="Open a draft order, a draft contract or an invoice and choose Send for approval." />
                @else<x-empty icon="inbox" title="No approvals yet" text="Add a rule on the Rules tab. Documents that match it then need approval." />@endif
            </x-slot:empty>
            <x-slot:head><x-th col="reference">Document</x-th><th data-c="title">What</th><th class="hide-md" data-c="supplier">Supplier</th><x-th col="amount_cents" :num="true">Amount</x-th><th data-c="step">Step</th><th class="hide-md" data-c="by">Sent by</th><x-th col="created_at" cls="hide-sm">Sent</x-th><th data-c="status">Status</th></x-slot:head>
            @foreach ($rows as $a)
                <tr wire:key="ap-{{ $a->id }}" class="click" wire:click="show({{ $a->id }})" tabindex="0" wire:keydown.enter="show({{ $a->id }})">
                    <td data-c="reference"><div class="mono b">{{ $a->reference }}</div><div class="t2">{{ $a->documentLabel() }}</div></td>
                    <td class="tmain" data-c="title"><div class="t1">{{ $a->title }}</div></td>
                    <td class="hide-md" data-c="supplier">{{ $a->supplier?->name ?? '-' }}</td>
                    <td class="num mono b" data-c="amount_cents">{{ Money::format($a->amount_cents, $a->currency) }}</td>
                    <td data-c="step"><div>{{ $a->label }}</div><div class="t2">{{ ApprovalRule::ROLES[$a->role] ?? $a->role }}</div></td>
                    <td class="hide-md" data-c="by">{{ $a->requester?->name ?? '-' }}</td>
                    <td class="hide-sm" data-c="created_at">{{ $a->created_at->format('j M Y') }}</td>
                    <td data-c="status"><x-badge :status="$tone[$a->status] ?? 'mute'" :label="Approval::STATUSES[$a->status]" /></td>
                </tr>
            @endforeach
        </x-dt>
    @elseif ($tab === 'rules')
        @if ($rules->isEmpty())
            <x-card><x-empty icon="shield" title="No approval rules yet" text="Without a rule, orders are issued, contracts activated and invoices approved by the buyer alone, as before.">
                @if ($canRules)<div class="row" style="justify-content:center"><button type="button" class="btn" wire:click="usualRules">Add the usual rules</button><button type="button" class="btn btn-p" wire:click="rule">Add rule</button></div>@endif</x-empty></x-card>
        @endif
        @foreach (ApprovalRule::DOCUMENTS as $key => $name)
            @if (isset($rules[$key]))
                <x-card :title="$name" :sub="['purchase_order' => 'before it is issued to the supplier', 'contract' => 'before it is activated', 'invoice' => 'before it is approved for payment', 'contract_amendment' => 'before it is put in force'][$key]" :flush="true" style="margin-bottom:16px">
                    <x-slot:act>@if ($canRules)<button type="button" class="btn btn-sm" wire:click="rule(null, '{{ $key }}')"><x-icon name="plus" :size="14" />Add step</button>@endif</x-slot:act>
                    <div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th style="width:44px">Step</th><th>From amount</th><th>Approved by</th><th>Who</th><th>Status</th>@if ($canRules)<th style="width:190px"></th>@endif</tr></thead><tbody>
                        @foreach ($rules[$key] as $i => $r)
                            <tr wire:key="rule-{{ $r->id }}" @class(['off' => ! $r->is_active])><td class="mono">{{ $i + 1 }}</td>
                                <td><span class="mono b">{{ $r->min_cents ? Money::qty(intdiv($r->min_cents, 100) * 1000) : 'Any amount' }}</span>@if ($r->only_mismatch) <span class="tag">Only when the invoice does not match</span>@endif</td>
                                <td class="b">{{ $r->label }}</td><td>{{ ApprovalRule::ROLES[$r->role] }}</td>
                                <td><x-badge :status="$r->is_active ? 'ok' : 'mute'" :label="$r->is_active ? 'Active' : 'Switched off'" /></td>
                                @if ($canRules)<td class="num" style="white-space:nowrap"><button type="button" class="btn btn-sm" wire:click="rule({{ $r->id }})">Edit</button> <button type="button" class="btn btn-sm" wire:click="toggleRule({{ $r->id }})">{{ $r->is_active ? 'Switch off' : 'Switch on' }}</button>
                                    <button type="button" class="icon-btn" wire:click="removeRule({{ $r->id }})" wire:confirm="Delete this approval rule?" aria-label="Delete rule" title="Delete"><x-icon name="trash" :size="15" /></button></td>@endif</tr>
                        @endforeach
                    </tbody></table></div>
                </x-card>
            @endif
        @endforeach
        @if ($rules->isNotEmpty())<x-note kind="info">A document passes every active step whose amount it reaches, lowest amount first. Nobody approves what they sent themselves. Buyers need the Approve permission on the document type; administrators always have it.</x-note>@endif
    @else
        <x-card title="Stand-ins" sub="While an approver is away, the stand-in decides in their place" :flush="true">
            @if ($standins->isEmpty())<x-empty icon="users" title="Nobody is standing in" text="Add a stand-in before you go on leave, so approvals do not wait for you." />
            @else
                <div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Approver</th><th>Stand-in</th><th>From</th><th>Until</th><th class="hide-sm">Reason</th><th style="width:60px"></th></tr></thead><tbody>
                    @foreach ($standins as $s)
                        <tr wire:key="si-{{ $s->id }}"><td class="b">{{ $s->user->name }}</td><td>{{ $s->delegate->name }}</td><td>{{ $s->starts_on->format('j M Y') }}</td><td>{{ $s->ends_on->format('j M Y') }}</td><td class="hide-sm muted">{{ $s->reason ?? '-' }}</td>
                            <td class="num">@if (auth()->user()->isAdmin() || $s->user_id === auth()->id())<button type="button" class="icon-btn" wire:click="removeStandin({{ $s->id }})" wire:confirm="Remove this stand-in?" aria-label="Remove stand-in" title="Remove"><x-icon name="trash" :size="15" /></button>@endif</td></tr>
                    @endforeach
                </tbody></table></div>
            @endif
        </x-card>
    @endif

    @if ($modal === 'step' && $step)
        <x-drawer :title="$step->reference">
            <div class="row" style="margin-bottom:10px;flex-wrap:wrap"><x-badge :status="$tone[$step->status] ?? 'mute'" :label="Approval::STATUSES[$step->status]" /><span class="tag">{{ $step->documentLabel() }}</span></div>
            <h3 style="font-size:17px;margin-bottom:4px">{{ $step->title }}</h3><p class="muted" style="margin-bottom:16px">{{ $step->supplier?->name }}</p>
            <dl class="kv" style="grid-template-columns:140px 1fr;margin-bottom:16px"><dt>Amount</dt><dd class="mono">{{ Money::format($step->amount_cents, $step->currency) }}</dd><dt>Sent by</dt><dd>{{ $step->requester?->name ?? '-' }}</dd><dt>Sent on</dt><dd>{{ $step->created_at->format('j M Y H:i') }}</dd><dt>This step</dt><dd>{{ $step->label }}</dd></dl>
            @if ($step->note)<div style="margin-bottom:16px"><x-note kind="info">{{ $step->note }}</x-note></div>@endif
            @if ($doc && $step->subject_type === 'invoice' && $doc->issues)<div style="margin-bottom:16px"><x-note kind="warn"><b>Does not match the order:</b> @foreach ((array) $doc->issues as $issue)<span>{{ is_array($issue) ? implode(' ', array_map('strval', $issue)) : $issue }}</span> @endforeach</x-note></div>@endif
            @if ($lines->isNotEmpty())
                <h3 class="stk-h">Lines</h3>
                <div class="tbl-wrap"><table class="tbl compact" style="min-width:0;width:100%"><tbody>@foreach ($lines->take(12) as $l)<tr><td>{{ $l[0] }}</td><td class="num mono">{{ $l[1] }}</td><td class="num mono b">{{ $l[2] }}</td></tr>@endforeach</tbody></table></div>
                @if ($lines->count() > 12)<p class="muted sm" style="margin-top:6px">and {{ $lines->count() - 12 }} more lines</p>@endif
            @endif
            <h3 class="stk-h">Steps</h3>
            <ol class="apv-steps">@foreach ($steps as $s)
                <li><span class="apv-n {{ $s->status }}">@if ($s->status === 'approved')<x-icon name="check" :size="13" />@elseif ($s->status === 'rejected')<x-icon name="x" :size="13" />@else{{ $s->step }}@endif</span>
                    <div class="grow"><div class="row"><span class="b">{{ $s->label }}</span><x-badge :status="$tone[$s->status] ?? 'mute'" :label="Approval::STATUSES[$s->status]" /></div>
                        <div class="muted sm">@if ($s->approver)<span>{{ $s->approver->name }}</span> <span>· {{ $s->decided_at?->format('j M Y H:i') }}</span>@else<span>{{ ApprovalRule::ROLES[$s->role] ?? $s->role }}</span>@endif</div>
                        @if ($s->comment)<div class="sm" style="margin-top:4px">{{ $s->comment }}</div>@endif</div></li>
            @endforeach</ol>
            @if ($canDecide)<div class="apv-act"><x-field label="Comment" for="apComment" help="Needed when you reject."><textarea id="apComment" class="input" rows="2" wire:model="comment" maxlength="500"></textarea></x-field></div>@endif
            <x-slot:foot>
                @if ($canOpen)<a class="btn" href="{{ $step->url() }}" wire:navigate>Open document</a>@endif
                @if ($canDecide)<button type="button" class="btn btn-d" wire:click="decide(false)" wire:loading.attr="disabled">Reject</button><button type="button" class="btn btn-p" wire:click="decide(true)" wire:loading.attr="disabled"><x-icon name="check" />Approve</button>@endif
            </x-slot:foot>
        </x-drawer>
    @endif

    @if ($modal === 'rule')
        <x-modal :title="$ruleId ? 'Edit approval rule' : 'Add approval rule'">
            <form class="stack" wire:submit="saveRule" id="apRule" novalidate>
                <div class="fin-two"><x-field label="Document" for="arDoc"><select id="arDoc" class="select" wire:model.live="form.document">@foreach (ApprovalRule::DOCUMENTS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field>
                    <x-field label="From amount" for="arMin" :opt="true" help="In the currency of the document. Empty means every document."><input id="arMin" class="input mono" inputmode="decimal" wire:model="form.min" placeholder="0.00"></x-field></div>
                <div class="fin-two"><x-field label="Name of the step" for="arLabel"><input id="arLabel" class="input" wire:model="form.label" maxlength="80" placeholder="Finance controller"></x-field>
                    <x-field label="Approved by" for="arRole"><select id="arRole" class="select" wire:model="form.role">@foreach (ApprovalRule::ROLES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field></div>
                @if (($form['document'] ?? '') === 'invoice')<label class="row fin-check"><input type="checkbox" class="chk" wire:model="form.only_mismatch"><span>Only when the invoice does not match the order and the receipt</span></label>@endif
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="apRule" class="btn btn-p">Save</button></x-slot:foot>
        </x-modal>
    @endif

    @if ($modal === 'standin')
        <x-modal title="Add stand-in">
            <form class="stack" wire:submit="saveStandin" id="apStand" novalidate>
                <div class="fin-two">@if (auth()->user()->isAdmin())<x-field label="Approver who is away" for="asUser"><select id="asUser" class="select" wire:model="form.user_id" data-search>@foreach ($people as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>@endif
                    <x-field label="Stand-in" for="asTo"><select id="asTo" class="select" wire:model="form.delegate_id" data-search><option value="">Choose a person</option>@foreach ($people as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field></div>
                <div class="fin-two"><x-field label="First day" for="asFrom"><input id="asFrom" type="date" class="input" wire:model="form.starts_on"></x-field><x-field label="Last day" for="asEnd"><input id="asEnd" type="date" class="input" wire:model="form.ends_on"></x-field></div>
                <x-field label="Reason" for="asWhy" :opt="true"><input id="asWhy" class="input" wire:model="form.reason" maxlength="160" placeholder="Annual leave"></x-field>
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="apStand" class="btn btn-p">Save</button></x-slot:foot>
        </x-modal>
    @endif
</div>
