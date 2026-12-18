@php
    use App\Services\MessageService;
    use App\Support\MessageText;
@endphp
<div wire:poll.7s="pulse">
    <x-ph title="Messages" :desc="$staff ? 'Write to a colleague, a group or a supplier. Talk about a document stays with the document.' : 'Conversations with the buyer.'" :crumbs="[['Messages']]">
        <a class="btn" href="{{ route('messages.setup') }}" wire:navigate><x-icon name="sliders" />Settings</a>
        <button type="button" class="btn btn-p" wire:click="compose"><x-icon name="plus" />New conversation</button>
    </x-ph>

    <div @class(['m', 'wide' => $panel && $open, 'has-open' => $open || $searching]) x-data x-init="const f = () => { let y = 0, n = $el; while (n && ! n.classList.contains('content')) { y += n.offsetTop; n = n.offsetParent } $el.style.setProperty('--m-top', Math.round(y + (n ? n.getBoundingClientRect().top : 0)) + 'px') }; f(); addEventListener('resize', f); new MutationObserver(() => requestAnimationFrame(f)).observe($el, { attributes: true, attributeFilter: ['class'] })">
        {{-- The list --}}
        <aside class="m-l" aria-label="Conversations">
            @include('livewire.messages.partials.list')
        </aside>

        {{-- The middle: search, a conversation, or nothing chosen --}}
        @if ($searching)
            <section class="m-c" aria-label="Search in the messages">
                <div class="m-h"><button type="button" class="icon-btn m-back" wire:click="closeSearch" aria-label="Back"><x-icon name="left" /></button><div class="g"><b>Search in the messages</b><span class="s">Only conversations you are part of are searched.</span></div><button type="button" class="icon-btn" wire:click="closeSearch" aria-label="Close the search"><x-icon name="x" /></button></div>
                <div class="m-sbar">
                    <div class="m-find"><x-icon name="search" /><input class="input" type="search" wire:model.live.debounce.350ms="s" placeholder="Words from a message" aria-label="Words from a message" x-init="$el.focus()"></div>
                    @if ($c)<div class="m-sel"><select class="select" wire:model.live="sf.in" aria-label="Where"><option value="all">In every conversation</option><option value="this">In the open conversation</option></select></div>@endif
                    <div class="m-sel"><select class="select" wire:model.live="sf.days" aria-label="When"><option value="">Any time</option><option value="7">Last 7 days</option><option value="30">Last 30 days</option><option value="365">Last 12 months</option></select></div>
                    <label class="m-chk"><input type="checkbox" wire:model.live="sf.files"><span>With a file</span></label>
                </div>
                <div class="m-b plain">
                    @if (mb_strlen(trim($s)) < 2 && ! $sf['files'])
                        <div class="m-none"><x-icon name="search" size="22" /><b>Type at least two letters</b><span>Or tick "With a file" to list every file sent to you.</span></div>
                    @elseif ($hits->isEmpty())
                        <div class="m-none"><x-icon name="search" size="22" /><b>Nothing found</b><span>Check the spelling or widen the period.</span></div>
                    @else
                        <p class="muted sm" style="margin:0 0 4px"><b>{{ $hits->count() }}</b> <span>{{ $hits->count() >= 50 ? 'newest messages shown' : 'found' }}</span></p>
                        @foreach ($hits as $hit)
                            @php $hc = $hit->conversation; $ht = $hc->kind === 'supplier' && $staff ? ($hc->supplier?->name ?? $hc->subject) : ($hc->kind === 'direct' ? '' : $hc->titleFor($u)); @endphp
                            <div class="m-hit" wire:key="hit-{{ $hit->id }}">
                                <div class="row"><span class="avatar av{{ $hit->user_id % 5 }}" aria-hidden="true"><asis-48>{{ $hit->user?->initials() }}</asis-48></span><b>@if ($hit->user_id === $u->id)<span>You</span>@else<asis-48>{{ $hit->user?->name }}</asis-48>@endif</b>
                                    <span class="muted sm">@if ($ht === '')<span>Direct chat</span>@else<asis-48>{{ $ht }}</asis-48>@endif <asis-48>· {{ $hit->created_at->format('j M Y, H:i') }}</asis-48></span>@if ($hit->kind === 'note')<span class="tag">Internal note</span>@endif<span class="sp"></span><button type="button" class="btn btn-sm" wire:click="pick({{ $hc->id }})">Open</button></div>
                                @if ($hit->body !== '')<p><asis-48>{!! MessageText::marked($hit->body, $s) !!}</asis-48></p>@endif
                                @foreach ($hit->files as $file)<a class="m-f" href="{{ route('files.show', $file) }}" target="_blank" rel="noopener"><span class="ic"><x-icon name="file" /></span><span class="fg"><asis-48>{{ $file->name }}</asis-48><small><asis-48>{{ $file->sizeLabel() }}</asis-48></small></span><x-icon name="download" /></a>@endforeach
                            </div>
                        @endforeach
                    @endif
                </div>
            </section>
        @elseif ($open)
            @php
                $other = $open->kind === 'direct' ? $open->people->firstWhere('id', '!=', $u->id) : null;
                $title = $open->kind === 'supplier' && $staff ? ($open->supplier?->name ?? $open->subject) : $open->titleFor($u);
                $muted = (bool) $v['mine']?->muted;
            @endphp
            <section class="m-c" aria-label="Conversation" wire:key="conv-{{ $open->id }}">
                <div class="m-h">
                    <button type="button" class="icon-btn m-back" wire:click="back" aria-label="Back to the list"><x-icon name="left" /></button>
                    @include('livewire.messages.partials.head')
                    <button type="button" class="icon-btn" wire:click="openSearch" title="Search in the messages" aria-label="Search in the messages"><x-icon name="search" /></button>
                    <button type="button" @class(['icon-btn', 'on' => $panel]) wire:click="togglePanel" title="Details" aria-label="Details" aria-pressed="{{ $panel ? 'true' : 'false' }}"><x-icon name="panel" /></button>
                </div>
                @include('livewire.messages.partials.conv')
            </section>
        @else
            <section class="m-c m-idle"><div class="m-none"><x-icon name="mail" size="26" /><b>Choose a conversation</b><span>Pick one on the left to read it and reply.</span><button type="button" class="btn btn-p btn-sm" style="margin-top:10px" wire:click="compose"><x-icon name="plus" />New conversation</button></div></section>
        @endif

        {{-- Details --}}
        @if ($panel && $open)
            <aside class="m-d" aria-label="Details">
                <div class="row"><h3><asis-48>{{ $title }}</asis-48></h3><span class="sp"></span><button type="button" class="icon-btn" wire:click="togglePanel" aria-label="Close the details"><x-icon name="x" /></button></div>
                @if ($open->kind === 'group')<p class="muted sm" style="margin:0">@if ($open->description)<asis-48>{{ $open->description }}</asis-48>@else<span>No description.</span>@endif</p>
                @elseif ($open->kind === 'direct')<p class="muted sm" style="margin:0">Only the two of you read this chat.</p>
                @elseif ($open->kind === 'document')<p class="muted sm" style="margin:0">Whoever may open the document can join this thread with the Discuss button on it. Suppliers do not read it.</p>
                @elseif ($staff)<p class="muted sm" style="margin:0">The buyer side and this supplier read it. Internal notes stay on your side.</p>@endif
                <div class="row m-dact">
                    <button type="button" class="btn btn-sm" wire:click="mute"><x-icon name="bell" />{{ $muted ? 'Unmute' : 'Mute' }}</button>
                    @if ($open->kind === 'group' && $v['owner'])<button type="button" class="btn btn-sm" wire:click="openRename"><x-icon name="edit" />Rename</button>@endif
                    @if ($open->kind === 'group')<button type="button" class="btn btn-sm btn-d" wire:click="leave" wire:confirm="Leave this group? You will no longer see what is written in it.">Leave</button>@endif
                    @if ($open->kind === 'document' && $v['mine'])<button type="button" class="btn btn-sm" wire:click="unfollow" wire:confirm="Leave this thread? The Discuss button on the document brings you back.">Leave</button>@endif
                    @if ($open->kind === 'supplier' && $staff && $open->supplier)<a class="btn btn-sm" href="{{ route('suppliers.show', $open->supplier) }}" wire:navigate>Open the supplier</a>@endif
                </div>

                <div class="sec"><span>Pinned</span><b>{{ $v['pinned']->count() }}</b></div>
                @forelse ($v['pinned'] as $pm)
                    <a class="m-f" href="#m-{{ $pm->id }}" wire:key="pin-{{ $pm->id }}"><span class="ic"><x-icon name="tack" /></span><span class="fg"><asis-48>{{ mb_strimwidth($pm->body !== '' ? $pm->body : 'File', 0, 70, '...') }}</asis-48><small><asis-48>{{ $pm->user?->name }} · {{ $pm->created_at->format('j M') }}</asis-48></small></span></a>
                @empty
                    <p class="muted sm" style="margin:0">Pin a message to keep it at hand.</p>
                @endforelse

                @if ($open->isPrivate() || $open->kind === 'document')
                    <div class="sec"><span>People</span><b>{{ $open->members->count() }}</b><span class="sp"></span>@if ($open->kind === 'group')<button type="button" class="link" wire:click="openAdd">Add</button>@endif</div>
                    @foreach ($open->people->sortBy('name') as $p)
                        @php $row = $open->members->firstWhere('user_id', $p->id); @endphp
                        <div class="m-p" wire:key="p-{{ $p->id }}"><span class="m-av"><span class="avatar av{{ $p->id % 5 }}" aria-hidden="true"><asis-48>{{ $p->initials() }}</asis-48></span>@if (MessageService::isActive($p))<i></i>@endif</span><span class="n"><asis-48>{{ $p->name }}</asis-48></span>
                            @if ($p->id === $u->id)<span class="r">You</span>@elseif ($row?->role === 'owner')<span class="r">Owner</span>@endif
                            @if ($open->kind === 'group' && $v['owner'] && $p->id !== $u->id)
                                <button type="button" class="icon-btn" wire:click="handOver({{ $p->id }})" wire:confirm="Hand the group over to this person? You stay in it as a member." title="Make owner" aria-label="Make owner"><x-icon name="shield" size="14" /></button>
                                <button type="button" class="icon-btn" wire:click="kick({{ $p->id }})" wire:confirm="Remove this person from the group?" title="Remove" aria-label="Remove"><x-icon name="x" size="14" /></button>
                            @endif
                        </div>
                    @endforeach
                @endif

                <div class="sec"><span>Files</span><b>{{ $v['docFiles']->count() }}</b></div>
                @forelse ($v['docFiles'] as $file)
                    <a class="m-f" href="{{ route('files.show', $file) }}" target="_blank" rel="noopener" wire:key="f-{{ $file->id }}"><span class="ic"><x-icon name="file" /></span><span class="fg"><asis-48>{{ $file->name }}</asis-48><small><asis-48>{{ $file->uploader?->name }} · {{ $file->created_at->format('j M') }}</asis-48></small></span></a>
                @empty
                    <p class="muted sm" style="margin:0">No files yet.</p>
                @endforelse

                @if ($v['mentioned'] !== [])
                    <div class="sec"><span>Documents mentioned</span><b>{{ count($v['mentioned']) }}</b></div>
                    <div class="m-refs">@foreach ($v['mentioned'] as $number => [$url, $icon])<a class="m-ref" href="{{ $url }}" wire:navigate><x-icon :name="$icon" /><asis-48>{{ $number }}</asis-48></a>@endforeach</div>
                @endif
            </aside>
        @endif
    </div>

    {{-- New conversation --}}
    @include('livewire.messages.partials.new')

    @if ($modal === 'add' && $open)
        <x-modal title="Add people">
            <div class="field"><label for="ad-w">People</label>@include('livewire.messages.picker', ['id' => 'ad-w'])</div>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="button" class="btn btn-p" wire:click="addPeople" wire:loading.attr="disabled">Add to the group</button></x-slot:foot>
        </x-modal>
    @endif

    @if ($modal === 'rename' && $open)
        <x-modal title="Rename the group"><div class="stack" style="gap:14px">
            <x-field label="Name of the group" for="rn-n"><input id="rn-n" class="input" wire:model="grp.name" maxlength="120"></x-field>
            <x-field label="What the group is for" for="rn-d" :opt="true"><textarea id="rn-d" class="textarea" rows="3" wire:model="grp.description" maxlength="500"></textarea></x-field></div>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="button" class="btn btn-p" wire:click="rename" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @endif
</div>
