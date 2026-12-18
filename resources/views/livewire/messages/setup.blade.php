@php
    use App\Services\MessageService;
    $sw = fn (string $call, bool $on, string $label, bool $may = true) => '<button type="button" class="sw" role="switch" aria-checked="' . ($on ? 'true' : 'false') . '" aria-label="' . e($label) . '" wire:click="' . $call . '"' . ($may ? '' : ' disabled') . '></button>';
@endphp
<div>
    <x-ph title="Message settings" desc="Rules for the whole organisation, and what you are told about. A change is saved at once." :crumbs="[['Messages', route('messages.index')], ['Settings']]">
        <a class="btn" href="{{ route('messages.index') }}" wire:navigate><x-icon name="left" />Back to messages</a>
    </x-ph>
    <div class="w-half">
        @if ($staff)
            <x-card title="For the organisation">
                <x-slot:act><span class="tag">{{ $admin ? 'You can change these' : 'Set by administrators' }}</span></x-slot:act>
                <div class="u-pol"><div class="g"><b>Who may make a group</b><span>Everybody may write to one colleague.</span></div><select class="select sp-s" wire:model.change="r.groups" aria-label="Who may make a group" @disabled(! $admin)>@foreach (MessageService::RULES['groups'][1] as $val => $l)<option value="{{ $val }}">{{ $l }}</option>@endforeach</select></div>
                <div class="u-pol"><div class="g"><b>Suppliers may start a conversation</b><span>Off: only your people open one, the supplier answers.</span></div>{!! $sw("flipRule('supplier_start')", $r['supplier_start'] === '1', 'Suppliers may start a conversation', $admin) !!}</div>
                <div class="u-pol"><div class="g"><b>Files in messages</b><span>PDF, images, Excel, Word, CSV and text, up to 10 MB each.</span></div>{!! $sw("flipRule('files')", $r['files'] === '1', 'Files in messages', $admin) !!}</div>
                <div class="u-pol"><div class="g"><b>A message can be changed or deleted for</b><span>After that it stays as written.</span></div><select class="select sp-s" wire:model.change="r.edit_minutes" aria-label="A message can be changed or deleted for" @disabled(! $admin)>@foreach (MessageService::RULES['edit_minutes'][1] as $val => $l)<option value="{{ $val }}">{{ $l }}</option>@endforeach</select></div>
                <div class="u-pol"><div class="g"><b>Keep direct chats and groups for</b><span>Conversations with suppliers and about documents are always kept.</span></div><select class="select sp-s" wire:model.change="r.keep_days" aria-label="Keep direct chats and groups for" @disabled(! $admin)>@foreach (MessageService::RULES['keep_days'][1] as $val => $l)<option value="{{ $val }}">{{ $l }}</option>@endforeach</select></div>
                <div style="margin-top:14px"><x-note kind="info">Direct chats and groups are read only by the people in them. Administrators see how many there are, not what is written.</x-note></div>
                @if ($figures)
                    <div class="m-figs"><div><span>Direct chats</span><b>{{ $figures['direct'] }}</b></div><div><span>Groups</span><b>{{ $figures['group'] }}</b></div><div><span>With suppliers</span><b>{{ $figures['supplier'] }}</b></div><div><span>About documents</span><b>{{ $figures['document'] }}</b></div><div><span>Messages in 30 days</span><b>{{ $figures['month'] }}</b></div></div>
                @endif
            </x-card>
        @endif
        <x-card title="For you">
            <div class="u-pol"><div class="g"><b>Tell me about</b><span>In the bell. You are told once about a conversation, not for every message in it.</span></div><select class="select sp-s" wire:model.change="p.notify" aria-label="Tell me about">@foreach (MessageService::PREFS['notify'][1] as $val => $l)<option value="{{ $val }}">{{ $l }}</option>@endforeach</select></div>
            @if ($staff)<div class="u-pol"><div class="g"><b>Email me what I have not read</b><span>One email with everything unread, not one per message. Needs email notifications switched on.</span></div><select class="select sp-s" wire:model.change="p.digest_minutes" aria-label="Email me what I have not read">@foreach (MessageService::PREFS['digest_minutes'][1] as $val => $l)<option value="{{ $val }}">{{ $l }}</option>@endforeach</select></div>@endif
            <div class="u-pol"><div class="g"><b>Show when I have read a message</b><span>Others see "Seen" under their messages.</span></div>{!! $sw("flip('receipts')", (bool) $p['receipts'], 'Show when I have read a message') !!}</div>
            <div class="u-pol"><div class="g"><b>Enter sends the message</b><span>Off: Ctrl+Enter sends, Enter makes a new line.</span></div>{!! $sw("flip('enter_sends')", (bool) $p['enter_sends'], 'Enter sends the message') !!}</div>
            <div class="u-pol"><div class="g"><b>Muted conversations</b><span>You are still told when somebody mentions you.</span></div><b class="m-cnt">{{ $muted->count() }}</b>@if ($muted->isNotEmpty())<button type="button" class="btn btn-sm" wire:click="$toggle('showMuted')">{{ $showMuted ? 'Hide' : 'Show' }}</button>@endif</div>
            @if ($showMuted)
                @foreach ($muted as $cv)
                    <div class="m-p" wire:key="mu-{{ $cv->id }}"><span class="n"><asis-48>{{ $cv->kind === 'supplier' && $staff ? ($cv->supplier?->name.' / '.$cv->subject) : $cv->titleFor($u) }}</asis-48></span><span class="sp"></span><button type="button" class="btn btn-sm" wire:click="unmute({{ $cv->id }})">Unmute</button></div>
                @endforeach
            @endif
        </x-card>
    </div>
</div>
