@php
    use App\Services\MessageService;
    use App\Support\MessageText;
    $pid = $pid ?? '';
@endphp
<span @class(['m-av', 'grp' => $open->kind === 'group', 'sup' => $open->kind === 'supplier', 'doc' => $open->kind === 'document'])>
    @if ($open->kind === 'direct')<span class="avatar av{{ ($other?->id ?? 0) % 5 }}" aria-hidden="true"><asis-48>{{ $other?->initials() ?? '?' }}</asis-48></span>@if (MessageService::isActive($other))<i></i>@endif
    @elseif ($open->kind === 'document')<span class="avatar" aria-hidden="true"><x-icon name="file" /></span>
    @else<span class="avatar" aria-hidden="true"><asis-48>{{ $open->initials() }}</asis-48></span>@endif
</span>
<div class="g"><b><asis-48>{{ $title }}</asis-48></b>
    <span class="s">
        @if ($open->kind === 'direct')<span>{{ $other?->roleLabel() ?? 'Colleague' }}</span>@if (MessageService::isActive($other))<span class="m-dot">active now</span>@endif
        @elseif ($open->kind === 'group')<span>Group</span><span class="m-dot"><b>{{ $open->members->count() }}</b> <span>people</span></span>
        @elseif ($open->kind === 'document')<span>About a document</span><span class="m-dot"><b>{{ $open->members->count() }}</b> <span>people</span></span>
        @elseif ($staff)<span>Supplier</span><span class="m-dot"><asis-48>{{ $open->subject }}</asis-48></span>
        @else<span>With the buyer</span>@endif
        @if ($muted)<span class="m-dot">muted</span>@endif
    </span>
</div>
