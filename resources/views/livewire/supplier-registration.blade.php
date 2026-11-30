@php use App\Models\QualificationQuestion; use App\Models\SupplierQualification; $tone = ['submitted' => 'warn', 'returned' => 'info', 'approved' => 'ok', 'rejected' => 'bad']; @endphp
<div class="qlf">
    <x-ph title="Supplier registration" desc="Suppliers that registered and sent the qualification form. Review the answers and documents, then approve, return for changes or reject." :crumbs="[['Supplier registration']]">
        @if ($tab === 'form' && $canReview)<button type="button" class="btn btn-p" wire:click="question"><x-icon name="plus" />Add question</button>@endif
    </x-ph>
    <x-strip :items="$strip" />
    <x-tabs :on="$tab" :tabs="$tabs" />

    @if ($tab === 'apps')
        <x-dt :lw="$this" :rows="$rows" id="supreg" search="Search company, email or city" label="Search applications" noun="applications" :all="$tabs['apps'][1]" :quick="$quick" :export="true" :cols="['city' => 'City', 'sent' => 'Sent', 'by' => 'Reviewed by']">
            <x-slot:empty><x-empty icon="inbox" title="No applications yet" text="When a registered supplier sends the qualification form, it is listed here and you are told." /></x-slot:empty>
            <x-slot:head><th data-c="name">Supplier</th><th class="hide-md" data-c="city">City</th><x-th col="submitted_at" :sort="$sort ?: 'submitted_at'" cls="hide-sm">Sent</x-th><x-th col="score" :num="true">Score</x-th><th class="hide-md" data-c="by">Reviewed by</th><th data-c="status">Status</th></x-slot:head>
            @foreach ($rows as $r)
                <tr wire:key="sq-{{ $r->id }}" class="click" wire:click="show({{ $r->id }})" tabindex="0" wire:keydown.enter="show({{ $r->id }})">
                    <td class="tmain" data-c="name"><div class="t1">{{ $r->supplier->name }}</div><div class="t2">{{ $r->supplier->email }}</div></td>
                    <td class="hide-md" data-c="city">{{ $r->supplier->city ?? '-' }}</td><td class="hide-sm" data-c="submitted_at">{{ $r->submitted_at?->format('j M Y') ?? '-' }}</td>
                    <td class="num mono b" data-c="score">{{ $r->score === null ? '-' : $r->score . '%' }}</td><td class="hide-md" data-c="by">{{ $r->reviewer?->name ?? '-' }}</td>
                    <td data-c="status"><x-badge :status="$tone[$r->status] ?? 'mute'" :label="$r->statusLabel()" /></td>
                </tr>
            @endforeach
        </x-dt>
    @else
        <x-card title="Rule" style="margin-bottom:16px">
            <label class="row fin-check"><input type="checkbox" class="chk" @checked($requiredSetting) @disabled(! $canReview) wire:click="setRequired({{ $requiredSetting ? 'false' : 'true' }})"><span>A new supplier must pass qualification before it can be approved</span></label>
            <p class="muted sm" style="margin-top:6px">When on, a pending supplier becomes active only by approving its form here. Only active suppliers can be invited to requests.</p>
        </x-card>
        <x-card title="Questions" sub="In the order the supplier sees them" :flush="true">
            @if ($questions->isEmpty())
                <x-empty icon="shield" title="The form is empty" text="Add the questions and documents a new supplier has to give you.">@if ($canReview)<div class="row" style="justify-content:center"><button type="button" class="btn" wire:click="usualQuestions">Add the usual questions</button><button type="button" class="btn btn-p" wire:click="question">Add question</button></div>@endif</x-empty>
            @else
                <div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Question</th><th class="hide-sm">Section</th><th>Answer</th><th class="num hide-sm">Weight</th><th>Status</th>@if ($canReview)<th style="width:250px"></th>@endif</tr></thead><tbody>
                    @foreach ($questions as $qq)
                        <tr wire:key="qq-{{ $qq->id }}" @class(['off' => ! $qq->is_active])><td class="tmain"><div class="t1">{{ $qq->text }}</div>@if ($qq->help)<div class="t2">{{ $qq->help }}</div>@endif</td>
                            <td class="hide-sm">{{ $qq->section }}</td><td><span class="tag">{{ QualificationQuestion::TYPES[$qq->type] }}</span>@if (! $qq->is_required) <span class="tag">Optional</span>@endif</td>
                            <td class="num mono hide-sm">{{ $qq->weight ?: '-' }}</td><td><x-badge :status="$qq->is_active ? 'ok' : 'mute'" :label="$qq->is_active ? 'Asked' : 'Switched off'" /></td>
                            @if ($canReview)<td class="num" style="white-space:nowrap"><button type="button" class="icon-btn" wire:click="moveQuestion({{ $qq->id }}, -1)" aria-label="Move up" title="Move up"><x-icon name="up" :size="15" /></button><button type="button" class="icon-btn" wire:click="moveQuestion({{ $qq->id }}, 1)" aria-label="Move down" title="Move down"><x-icon name="down" :size="15" /></button>
                                <button type="button" class="btn btn-sm" wire:click="question({{ $qq->id }})">Edit</button> <button type="button" class="btn btn-sm" wire:click="toggleQuestion({{ $qq->id }})">{{ $qq->is_active ? 'Switch off' : 'Switch on' }}</button>
                                <button type="button" class="icon-btn" wire:click="removeQuestion({{ $qq->id }})" wire:confirm="Delete this question? Answers already given are kept." aria-label="Delete question" title="Delete"><x-icon name="trash" :size="15" /></button></td>@endif</tr>
                    @endforeach
                </tbody></table></div>
            @endif
        </x-card>
    @endif

    @if ($modal === 'sheet' && $sheet)
        @php $open = $sheet->status === 'submitted' && $canReview; @endphp
        <x-drawer :title="$sheet->supplier->name">
            <div class="row" style="margin-bottom:12px;flex-wrap:wrap"><x-badge :status="$tone[$sheet->status] ?? 'mute'" :label="$sheet->statusLabel()" /><span class="tag">{{ $sheet->supplier->statusLabel() }}</span>@if ($sheet->score !== null)<span class="tag mono">{{ $sheet->score }}%</span>@endif
                <span class="sp"></span><a class="btn btn-sm" href="{{ route('suppliers.show', $sheet->supplier_id) }}" wire:navigate>Supplier page</a></div>
            <dl class="kv" style="grid-template-columns:120px 1fr;margin-bottom:8px"><dt>Email</dt><dd>{{ $sheet->supplier->email ?? '-' }}</dd><dt>City</dt><dd>{{ $sheet->supplier->city ?? '-' }}</dd><dt>Sent</dt><dd>{{ $sheet->submitted_at?->format('j M Y H:i') ?? '-' }}</dd>
                @if ($sheet->reviewer)<dt>Reviewed</dt><dd>{{ $sheet->reviewer->name }} <span>· {{ $sheet->reviewed_at?->format('j M Y') }}</span></dd>@endif</dl>
            @if ($sheet->review_note)<x-note :kind="$sheet->status === 'approved' ? 'ok' : 'warn'">{{ $sheet->review_note }}</x-note>@endif
            @foreach ($answers as $section => $rows)
                <h3 class="stk-h">{{ $section }}</h3>
                @foreach ($rows as $a)
                    <div class="qlf-ans" wire:key="ra-{{ $a->id }}">
                        <div class="muted sm">{{ $a->question }}@if ($a->weight) <span class="mono">· {{ $a->weight }}</span>@endif</div>
                        <div class="qlf-val">@if ($a->type === 'file')@if ($a->path)<a class="btn btn-sm" href="{{ route('qualification.file', $a->id) }}" target="_blank" rel="noopener"><x-icon name="paperclip" :size="14" />{{ $a->original_name }}</a>@else<span class="muted">No document</span>@endif
                            @else<span class="b">{{ $a->type === 'yes_no' ? ($a->value === 'yes' ? 'Yes' : ($a->value === 'no' ? 'No' : '-')) : ($a->value ?: '-') }}</span>@endif</div>
                        @if ($open)
                            <div class="row" style="gap:6px;flex-wrap:wrap"><button type="button" class="btn btn-sm {{ $a->verdict === 'ok' ? 'btn-p' : '' }}" wire:click="mark({{ $a->id }}, '{{ $a->verdict === 'ok' ? 'none' : 'ok' }}')"><x-icon name="check" :size="14" />Fine</button>
                                <button type="button" class="btn btn-sm {{ $a->verdict === 'flag' ? 'btn-d solid' : '' }}" wire:click="mark({{ $a->id }}, '{{ $a->verdict === 'flag' ? 'none' : 'flag' }}')"><x-icon name="alert" :size="14" />Not fine</button>
                                @if ($a->verdict === 'flag')<input class="input" style="flex:1;min-width:160px;height:32px" value="{{ $a->reviewer_note }}" placeholder="What is wrong" aria-label="What is wrong" wire:change="markNote({{ $a->id }}, $event.target.value)" maxlength="300">@endif</div>
                        @elseif ($a->verdict)<div class="row sm" style="gap:6px"><x-badge :status="$a->verdict === 'ok' ? 'ok' : 'bad'" :label="$a->verdict === 'ok' ? 'Fine' : 'Not fine'" />@if ($a->reviewer_note)<span>{{ $a->reviewer_note }}</span>@endif</div>@endif
                    </div>
                @endforeach
            @endforeach
            @if ($open)<div class="apv-act"><x-field label="Note for the supplier" for="srNote" help="Needed when you return or reject."><textarea id="srNote" class="input" rows="2" wire:model="note" maxlength="500"></textarea></x-field></div>@endif
            <x-slot:foot>@if ($open)<button type="button" class="btn btn-d" wire:click="decide('rejected')" wire:loading.attr="disabled">Reject</button><button type="button" class="btn" wire:click="decide('returned')" wire:loading.attr="disabled">Return for changes</button><button type="button" class="btn btn-p" wire:click="decide('approved')" wire:loading.attr="disabled"><x-icon name="check" />Approve</button>@endif</x-slot:foot>
        </x-drawer>
    @endif

    @if ($modal === 'question')
        <x-modal :title="$questionId ? 'Edit question' : 'Add question'">
            <form class="stack" wire:submit="saveQuestion" id="qqForm" novalidate>
                <x-field label="Question" for="qqText"><input id="qqText" class="input" wire:model="form.text" maxlength="300" autofocus></x-field>
                <x-field label="Hint under the question" for="qqHelp" :opt="true"><input id="qqHelp" class="input" wire:model="form.help" maxlength="300"></x-field>
                <div class="fin-two"><x-field label="Section" for="qqSec"><input id="qqSec" class="input" wire:model="form.section" maxlength="80"></x-field>
                    <x-field label="Kind of answer" for="qqType"><select id="qqType" class="select" wire:model.live="form.type">@foreach (QualificationQuestion::TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field></div>
                @if (($form['type'] ?? '') === 'choice')<x-field label="Choices, one per line" for="qqOpt"><textarea id="qqOpt" class="input" rows="3" wire:model="form.options"></textarea></x-field>@endif
                <div class="fin-two"><x-field label="Weight in the score" for="qqW" help="0 to 10. Zero means it is not scored."><input id="qqW" class="input mono" inputmode="numeric" wire:model="form.weight"></x-field>
                    <div class="field"><label for="qqReq">Answer</label><label class="row fin-check"><input id="qqReq" type="checkbox" class="chk" wire:model="form.is_required"><span>The supplier must answer</span></label></div></div>
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="qqForm" class="btn btn-p">Save</button></x-slot:foot>
        </x-modal>
    @endif
</div>
