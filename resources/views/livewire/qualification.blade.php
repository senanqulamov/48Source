@php $tone = ['draft' => 'mute', 'submitted' => 'warn', 'returned' => 'warn', 'approved' => 'ok', 'rejected' => 'bad']; @endphp
<div class="qlf">
    <x-ph title="Qualification" :desc="'Answer the questions and upload the documents the buyer asks for. ' . $supplier->name . ' can be invited to requests once the answers are approved.'" :crumbs="[['Qualification']]">
        @if ($editable && $total)
            <button type="button" class="btn" wire:click="save" wire:loading.attr="disabled">Save for later</button>
            <button type="button" class="btn btn-p" wire:click="save(true)" wire:loading.attr="disabled"><x-icon name="send" />Send for review</button>
        @endif
    </x-ph>
    <x-strip :items="[['l' => 'Status', 'v' => $q->statusLabel(), 's' => $q->submitted_at ? 'sent ' . $q->submitted_at->format('j M Y') : 'not sent yet'], ['l' => 'Answered', 'v' => $done . ' / ' . $total, 's' => 'questions'], ['l' => 'Score', 'v' => $q->score === null ? '-' : $q->score . '%', 's' => 'given by the reviewer'], ['l' => 'Company status', 'v' => $supplier->statusLabel(), 's' => $supplier->isActive() ? 'you can be invited' : 'not yet active']]" />

    @if ($q->status === 'returned')<div style="margin-bottom:16px"><x-note kind="warn"><b>Returned for changes.</b> {{ $q->review_note }}</x-note></div>
    @elseif ($q->status === 'rejected')<div style="margin-bottom:16px"><x-note kind="bad"><b>Rejected.</b> {{ $q->review_note }}</x-note></div>
    @elseif ($q->status === 'approved')<div style="margin-bottom:16px"><x-note kind="ok"><b>Qualified.</b> Your answers were approved{{ $q->reviewed_at ? ' on ' . $q->reviewed_at->format('j M Y') : '' }}.</x-note></div>
    @elseif ($q->status === 'submitted')<div style="margin-bottom:16px"><x-note kind="info">Your answers are with the buyer. They cannot be changed while they are reviewed.</x-note></div>@endif

    @if (! $total)
        <x-card><x-empty icon="shield" title="Nothing to fill in" text="The buyer has not set up a qualification form. Your company is reviewed from its profile." /></x-card>
    @else
        <form wire:submit="save" novalidate>
            @foreach ($sections as $section => $rows)
                <x-card :title="$section" :sub="$rows->filter->filled()->count() . ' of ' . $rows->count() . ' answered'" style="margin-bottom:16px">
                    <div class="qlf-rows">
                        @foreach ($rows as $a)
                            @php $live = $a->getRelation('live'); $id = 'qa' . $a->id; @endphp
                            <div class="qlf-row" wire:key="qa-{{ $a->id }}">
                                <div><label for="{{ $id }}" class="b">{{ $a->question }}</label>@if (! ($live?->is_required ?? false)) <span class="opt muted sm">optional</span>@endif
                                    @if ($live?->help)<div class="muted sm">{{ $live->help }}</div>@endif
                                    @if ($a->verdict === 'flag')<div class="qlf-flag"><x-icon name="alert" :size="13" /><span>{{ $a->reviewer_note ?: 'The reviewer asks you to check this answer.' }}</span></div>@endif</div>
                                <div>
                                    @if (! $editable)
                                        @if ($a->type === 'file')@if ($a->path)<a class="btn btn-sm" href="{{ route('qualification.file', $a->id) }}" target="_blank" rel="noopener"><x-icon name="paperclip" :size="14" />{{ $a->original_name }}</a>@else<span class="muted">-</span>@endif
                                        @else<span>{{ $a->type === 'yes_no' ? ($a->value === 'yes' ? 'Yes' : ($a->value === 'no' ? 'No' : '-')) : ($a->value ?: '-') }}</span>@endif
                                    @elseif ($a->type === 'yes_no')
                                        <select id="{{ $id }}" class="select" wire:model="v.{{ $a->id }}"><option value="">Choose</option><option value="yes">Yes</option><option value="no">No</option></select>
                                    @elseif ($a->type === 'choice')
                                        <select id="{{ $id }}" class="select" wire:model="v.{{ $a->id }}"><option value="">Choose</option>@foreach ((array) ($live?->options ?? []) as $o)<option value="{{ $o }}">{{ $o }}</option>@endforeach</select>
                                    @elseif ($a->type === 'number')
                                        <input id="{{ $id }}" class="input mono" inputmode="decimal" wire:model="v.{{ $a->id }}">
                                    @elseif ($a->type === 'file')
                                        @if ($a->path)<div style="margin-bottom:6px"><a class="btn btn-sm" href="{{ route('qualification.file', $a->id) }}" target="_blank" rel="noopener"><x-icon name="paperclip" :size="14" />{{ $a->original_name }}</a></div>@endif
                                        <input id="{{ $id }}" type="file" class="input" style="padding:8px" wire:model="files.{{ $a->id }}" accept=".pdf,.jpg,.jpeg,.png">
                                        <div wire:loading wire:target="files.{{ $a->id }}" class="muted sm">Uploading...</div>
                                        @error('files.' . $a->id)<span class="errt"><x-icon name="alert" :size="13" />{{ $message }}</span>@enderror
                                    @else
                                        <textarea id="{{ $id }}" class="input" rows="2" wire:model="v.{{ $a->id }}" maxlength="2000"></textarea>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-card>
            @endforeach
        </form>
    @endif
</div>
