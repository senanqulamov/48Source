<div>
    <x-ph title="Workforce" desc="The people of the organisation: where they sit, who they report to, what they may approve and when they are away." :crumbs="[['Workforce']]">
        @perm('users', 'C')<a class="btn btn-p" href="{{ route('hcm.create') }}" wire:navigate><x-icon name="plus" />Add employee</a>@endperm
    </x-ph>
    <x-workforce-nav on="overview" />
    <x-strip :items="[
        ['l' => 'Headcount', 'v' => $head, 's' => $departments . ' departments', 'href' => route('hcm.people')],
        ['l' => 'Away today', 'v' => $away, 's' => $awayApprovers ? $awayApprovers . ' approve documents' : 'of ' . $head, 'c' => $awayApprovers ? 'warn' : '', 'href' => route('hcm.timeoff')],
        ['l' => 'Joining this month', 'v' => $joining, 's' => $leaving . ' leaving', 'href' => route('hcm.joining')],
        ['l' => 'Documents expiring', 'v' => $expiring, 's' => 'in the next 30 days', 'c' => $expiring ? 'warn' : ''],
    ]" />
    @if ($head === 0)
        <x-card><x-empty icon="users" title="No employees yet" text="Add the first employee, or make a record for every staff account in one step.">
            <div class="row" style="justify-content:center;margin-top:12px">@perm('users', 'C')@if ($staff)<button type="button" class="btn" wire:click="seedFromUsers" wire:loading.attr="disabled">Add from staff accounts</button>@endif<a class="btn btn-p" href="{{ route('hcm.create') }}" wire:navigate>Add employee</a>@endperm</div></x-empty></x-card>
    @else
        <div class="w-two">
            <x-card title="Needs your attention">
                @forelse ($attention as $a)
                    <div class="u-li" wire:key="at-{{ $loop->index }}"><span @class(['u-ic', 'no' => $a['warn']])><x-icon :name="$a['icon']" /></span><div class="g"><b><span>{{ $a['title'] }}</span></b><span>{{ $a['text'] }}</span></div><span @class(['w-n', 'hot' => $a['warn']])>{{ $a['n'] }}</span><a class="btn btn-sm" href="{{ $a['href'] }}" wire:navigate>{{ $a['act'] }}</a></div>
                @empty
                    <x-empty icon="check" title="Nothing waits for you" text="Requests, stand-ins, documents and checklists are all in order." />
                @endforelse
                @if ($staff)@perm('users', 'C')<div class="u-li"><span class="u-ic"><x-icon name="user" /></span><div class="g"><b><span>Staff accounts without an employee record</span></b><span>Make a record for each of them in one step.</span></div><span class="w-n">{{ $staff }}</span><button type="button" class="btn btn-sm" wire:click="seedFromUsers" wire:loading.attr="disabled">Add</button></div>@endperm @endif
            </x-card>
            <div class="w-stack">
                <x-card title="People by department">
                    @forelse ($by as $name => $n)
                        <div class="w-bar"><span>{{ $name ?: 'No department' }}</span><i style="width:{{ max(3, round($n / $top * 100)) }}%"></i><b>{{ $n }}</b></div>
                    @empty<p class="muted" style="margin:0">Nobody has a department yet.</p>@endforelse
                </x-card>
                <x-card title="Away today">
                    @forelse ($awayList as $r)
                        <div class="u-li" wire:key="aw-{{ $r->id }}"><span class="avatar av{{ $r->employee_id % 5 }}" aria-hidden="true">{{ $r->employee->initials() }}</span><div class="g"><b><a href="{{ route('hcm.show', $r->employee_id) }}" wire:navigate style="color:inherit;text-decoration:none">{{ $r->employee->name }}</a></b><span><span>{{ $r->typeName() }}</span> · <span>back after</span> {{ $r->to_on->format('j M') }}</span></div></div>
                    @empty<p class="muted" style="margin:0">Everybody is in today.</p>@endforelse
                </x-card>
                <x-card title="Joined and left, last 6 months">
                    @php $peak = max(1, collect($flow)->max(fn ($f) => max($f[1], $f[2]))); @endphp
                    <div class="w-cols">@foreach ($flow as [$m, $in, $out])<div title="{{ $m }}: {{ $in }} / {{ $out }}"><span class="w-cn">{{ $in ?: '' }}</span><i style="height:{{ round($in / $peak * 70) }}px"></i><i class="out" style="height:{{ round($out / $peak * 30) }}px"></i><span>{{ $m }}</span></div>@endforeach</div>
                    <div class="w-key"><span><i></i>Joined</span><span><i class="out"></i>Left</span></div>
                </x-card>
            </div>
        </div>
    @endif
</div>
