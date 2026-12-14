<div>
    <x-ph title="Inspector" desc="Every night the stored figures, document chains and permissions are worked out again from the records they come from. Here is what does not add up. Nothing is changed automatically." :crumbs="[['System'], ['Inspector']]">
        @if ($canRun)<button type="button" class="btn btn-p" wire:click="runNow" wire:loading.attr="disabled"><x-icon name="refresh" :size="15" />{{ __('Run now') }}</button>@endif
    </x-ph>

    <div class="strip insp-strip">
        @foreach (['critical' => ['Critical', 'c', 'bad'], 'serious' => ['Serious', 's', 'warn'], 'warning' => ['Warnings', 'w', 'info']] as $s => [$label, $k, $tone])
            @php $n = $bySeverity[$s] ?? 0; @endphp
            <button type="button" class="strip-i insp-sev {{ $k }} {{ $severity === $s ? 'on' : '' }}" wire:click="$set('severity', '{{ $severity === $s ? '' : $s }}')" aria-pressed="{{ $severity === $s ? 'true' : 'false' }}">
                <span class="strip-l"><i class="insp-dot {{ $k }}"></i>{{ __($label) }}</span>
                <span class="strip-v">{{ $n }}</span>
                <span class="strip-s {{ $n ? $tone : 'ok' }}">{{ $severity === $s ? __('filtering - tap to clear') : ($n ? __('tap to filter') : __('all clear')) }}&nbsp;</span>
            </button>
        @endforeach
        <div class="strip-i">
            <span class="strip-l">{{ __('Last run') }}</span>
            <span class="strip-v insp-lastv">@if ($last){{ \Illuminate\Support\Carbon::parse($last->created_at, 'UTC')->setTimezone(\App\Support\UserTime::tz())->format('j M, H:i') }}@else{{ __('Not run yet') }}@endif</span>
            <span class="strip-s">@if ($last){{ __(':c checks, :ms ms', ['c' => $last->checks, 'ms' => $last->ms]) }}@else{{ __('Run the checks to populate this') }}@endif&nbsp;</span>
        </div>
    </div>

    <x-card title="Findings" :sub="__(':n open', ['n' => $total])" :flush="true">
        <x-slot:act>
            <label class="row sm insp-toggle" style="gap:6px"><input type="checkbox" class="chk" wire:model.live="resolved">{{ __('Show resolved too') }}</label>
        </x-slot:act>
        <div class="toolbar insp-areas" role="tablist" aria-label="{{ __('Area') }}">
            <button type="button" role="tab" aria-selected="{{ $area === '' ? 'true' : 'false' }}" class="tab {{ $area === '' ? 'on' : '' }}" wire:click="$set('area', '')">{{ __('All areas') }}<span class="n">{{ $total }}</span></button>
            @foreach (\App\Inspector\Inspector::AREAS as $a)
                <button type="button" role="tab" aria-selected="{{ $area === $a ? 'true' : 'false' }}" class="tab {{ $area === $a ? 'on' : '' }}" wire:click="$set('area', '{{ $area === $a ? '' : $a }}')">{{ __(ucfirst($a)) }}<span class="n">{{ $byArea[$a] ?? 0 }}</span></button>
            @endforeach
        </div>
        @if ($rows->isEmpty())
            <x-empty icon="check" :title="($severity || $area !== '') ? __('Nothing here') : __('Nothing to report')" :text="($severity || $area !== '') ? __('No findings match this filter. Clear it to see the rest.') : __('Every figure that was checked adds up.')" />
        @else
            <div class="tbl-wrap"><table class="tbl compact insp-tbl"><thead><tr><th>{{ __('Severity') }}</th><th>{{ __('What does not add up') }}</th><th>{{ __('Record') }}</th><th class="num">{{ __('Should be') }}</th><th class="num">{{ __('Stored') }}</th><th class="hide-sm">{{ __('Detail') }}</th><th class="hide-sm num">{{ __('First seen') }}</th></tr></thead><tbody>
                @foreach ($rows as $f)
                    @php $url = \App\Livewire\Inspector::link($f->doc_type, $f->ref); @endphp
                    <tr wire:key="f-{{ $f->id }}" @if ($f->resolved_at) class="muted" @endif>
                        <td><x-badge :status="['critical' => 'bad', 'serious' => 'warn', 'warning' => 'info'][$f->severity] ?? 'info'" :label="__(ucfirst($f->severity))" />@if ($f->resolved_at) <x-badge status="ok" :label="__('Resolved')" />@endif</td>
                        <td class="tmain"><div class="t1">{{ __($titles[$f->key] ?? $f->key) }}</div><div class="t2 faint">{{ __(ucfirst($f->area)) }}</div></td>
                        <td>@if ($url)<a class="link mono" href="{{ $url }}" wire:navigate>{{ $f->ref }}</a>@else<span class="mono faint">{{ $f->ref ?? '-' }}</span>@endif</td>
                        <td class="num mono">{{ \App\Livewire\Inspector::value($f->expected, $f->unit) }}</td>
                        <td class="num mono"><b class="insp-bad">{{ \App\Livewire\Inspector::value($f->found, $f->unit) }}</b></td>
                        <td class="hide-sm sm">{{ $f->note }}</td>
                        <td class="hide-sm faint sm num" style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($f->first_seen_at, 'UTC')->setTimezone(\App\Support\UserTime::tz())->format('j M Y') }}</td>
                    </tr>
                @endforeach
            </tbody></table></div>
            @if ($total > $rows->count())<p class="faint sm" style="padding:10px 14px">{{ __('Showing the first :n. Narrow by area or severity to see the rest.', ['n' => $rows->count()]) }}</p>@endif
        @endif
    </x-card>

    <x-card title="Who can see what" sub="Records each role's first active person sees, as the pages filter them. A dash: no permission for that page." :flush="true" style="margin-top:16px">
        <div class="tbl-wrap"><table class="tbl compact insp-tbl"><thead><tr><th>{{ __('Records') }}</th>@foreach (\App\Support\Perm::ROLES as $label)<th class="num">{{ __($label) }}</th>@endforeach</tr></thead><tbody>
            @foreach ($matrix as $table => $counts)
                <tr><td class="t1">{{ __(ucfirst(str_replace('_', ' ', $table))) }}</td>@foreach (\App\Support\Perm::ROLES as $role => $label)<td class="num mono {{ ($counts[$role] ?? null) === null ? 'faint' : '' }}">{{ $counts[$role] ?? '-' }}</td>@endforeach</tr>
            @endforeach
        </tbody></table></div>
    </x-card>
</div>
