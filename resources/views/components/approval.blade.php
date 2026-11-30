@props(['doc', 'then' => 'used', 'request' => 'requestApproval', 'approve' => 'decideApproval(true)', 'reject' => 'decideApproval(false)', 'compact' => false])
{{-- The approval box of an order, contract or invoice. The page component uses the WithApproval trait. --}}
@php
    $a = app(\App\Services\ApprovalService::class)->panel($doc, auth()->user());
    $tone = ['approved' => 'ok', 'rejected' => 'bad', 'pending' => 'warn', 'waiting' => 'mute'];
@endphp
@if ($a['show'])
    <section class="card apv" style="margin-{{ $compact ? 'top' : 'bottom' }}:16px">
        <div class="card-h"><h2 class="card-t">Approval</h2>
            <span class="card-s">@if ($a['status'] === 'approved')Approved @elseif ($a['status'] === 'pending')Waiting for approval @elseif ($a['status'] === 'rejected')Rejected @elseif ($a['status'] === 'changed')Amount changed after approval @else Not sent yet @endif</span><span class="sp"></span>
            <a class="btn btn-sm" href="{{ route('approvals.index') }}" wire:navigate>All approvals</a></div>
        <div class="card-b">
            @if ($a['steps']->isEmpty() || in_array($a['status'], ['changed'], true))
                <p class="muted" style="margin-bottom:10px">@if ($a['status'] === 'changed')The amount changed after the approval. It has to be approved again before it can be {{ $then }}.@else This document needs approval before it can be {{ $then }}.@endif</p>
                <ol class="apv-steps">@foreach ($a['rules'] as $i => $r)<li><span class="apv-n">{{ $i + 1 }}</span><div><div class="b">{{ $r->label }}</div><div class="muted sm">{{ \App\Models\ApprovalRule::ROLES[$r->role] }}</div></div></li>@endforeach</ol>
            @else
                @php $first = $a['steps']->first(); @endphp
                <p class="muted sm" style="margin-bottom:10px"><span>Sent by {{ $first->requester?->name ?? '-' }}</span> <span>on {{ $first->created_at->format('j M Y') }}</span> <span>· {{ \App\Support\Money::format($first->amount_cents, $first->currency) }}</span></p>
                @if ($first->note)<div style="margin-bottom:10px"><x-note kind="info">{{ $first->note }}</x-note></div>@endif
                <ol class="apv-steps">@foreach ($a['steps'] as $s)
                    <li><span class="apv-n {{ $s->status }}">@if ($s->status === 'approved')<x-icon name="check" :size="13" />@elseif ($s->status === 'rejected')<x-icon name="x" :size="13" />@else{{ $s->step }}@endif</span>
                        <div class="grow"><div class="row"><span class="b">{{ $s->label }}</span><x-badge :status="$tone[$s->status] ?? 'mute'" :label="\App\Models\Approval::STATUSES[$s->status]" /></div>
                            <div class="muted sm">@if ($s->approver)<span>{{ $s->approver->name }}</span> <span>· {{ $s->decided_at?->format('j M Y H:i') }}</span>@else<span>{{ \App\Models\ApprovalRule::ROLES[$s->role] ?? $s->role }}</span>@endif</div>
                            @if ($s->comment)<div class="sm" style="margin-top:4px">{{ $s->comment }}</div>@endif</div></li>
                @endforeach</ol>
            @endif
            @if ($a['canRequest'])
                <div class="apv-act">
                    @if ($a['asksNote'])<x-field label="Why should this invoice be paid although it does not match?" for="apvNote{{ $doc->getKey() }}"><textarea id="apvNote{{ $doc->getKey() }}" class="input" rows="2" wire:model="approvalNote" maxlength="500"></textarea></x-field>
                    @else<x-field label="Note for the approvers" for="apvNote{{ $doc->getKey() }}" :opt="true"><input id="apvNote{{ $doc->getKey() }}" class="input" wire:model="approvalNote" maxlength="500"></x-field>@endif
                    <div class="row" style="justify-content:flex-end"><button type="button" class="btn btn-p" wire:click="{{ $request }}" wire:loading.attr="disabled"><x-icon name="send" />{{ $a['steps']->isEmpty() ? 'Send for approval' : 'Send for approval again' }}</button></div>
                </div>
            @elseif ($a['canDecide'])
                <div class="apv-act">
                    <x-field label="Comment" for="apvNote{{ $doc->getKey() }}" help="Needed when you reject."><input id="apvNote{{ $doc->getKey() }}" class="input" wire:model="approvalNote" maxlength="500"></x-field>
                    <div class="row" style="justify-content:flex-end"><button type="button" class="btn btn-d" wire:click="{{ $reject }}" wire:loading.attr="disabled">Reject</button><button type="button" class="btn btn-p" wire:click="{{ $approve }}" wire:loading.attr="disabled"><x-icon name="check" />Approve</button></div>
                </div>
            @endif
        </div>
    </section>
@endif
