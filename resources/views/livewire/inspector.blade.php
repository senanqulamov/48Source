<div>
    <x-ph title="Inspector" desc="Every night the stored figures, document chains and permissions are worked out again from the records they come from. Here is what does not add up. Nothing is changed automatically." :crumbs="[['System'], ['Inspector']]">
        @if ($canRun)<button type="button" class="btn btn-p" wire:click="runNow" wire:loading.attr="disabled"><x-icon name="refresh" :size="15" />{{ __('Run now') }}</button>@endif
    </x-ph>
    <div class="grid g-4" style="margin-bottom:16px">
        @foreach (['critical' => 'Critical', 'serious' => 'Serious', 'warning' => 'Warnings'] as $s => $label)
            <button type="button" class="card stat" style="text-align:left;cursor:pointer" wire:click="$set('severity', '{{ $severity === $s ? '' : $s }}')" aria-pressed="{{ $severity === $s ? 'true' : 'false' }}"><div class="muted sm">{{ __($label) }}</div><div class="h2 mono">{{ $bySeverity[$s] ?? 0 }}</div></button>
        @endforeach
        <div class="card stat"><div class="muted sm">{{ __('Last run') }}</div><div class="b">@if ($last){{ \Illuminate\Support\Carbon::parse($last->created_at, 'UTC')->setTimezone(\App\Support\UserTime::tz())->format('j M Y, H:i') }}@else{{ __('Not run yet') }}@endif</div>@if ($last)<div class="muted sm">{{ __(':c checks, :ms ms', ['c' => $last->checks, 'ms' => $last->ms]) }}</div>@endif</div>
    </div>
    <x-card title="Findings" :sub="__(':n open', ['n' => $total])" :flush="true">
        <x-slot:act>
            <div class="row" style="gap:8px;flex-wrap:wrap">
                <select class="select" wire:model.live="area" aria-label="{{ __('Area') }}"><option value="">{{ __('All areas') }}</option>@foreach (\App\Inspector\Inspector::AREAS as $a)<option value="{{ $a }}">{{ __(ucfirst($a)) }} ({{ $byArea[$a] ?? 0 }})</option>@endforeach</select>
                <label class="row sm" style="gap:6px"><input type="checkbox" class="chk" wire:model.live="resolved">{{ __('Show resolved too') }}</label>
            </div>
        </x-slot:act>
        @if ($rows->isEmpty())
            <x-empty icon="check" title="Nothing to report" text="Every figure that was checked adds up." />
        @else
            <div class="tbl-wrap"><table class="tbl compact"><thead><tr><th>{{ __('Severity') }}</th><th>{{ __('What does not add up') }}</th><th>{{ __('Record') }}</th><th class="num">{{ __('Should be') }}</th><th class="num">{{ __('Stored') }}</th><th class="hide-sm">{{ __('Detail') }}</th><th class="hide-sm">{{ __('First seen') }}</th></tr></thead><tbody>
                @foreach ($rows as $f)
                    @php $url = \App\Livewire\Inspector::link($f->doc_type, $f->ref); @endphp
                    <tr wire:key="f-{{ $f->id }}" @if ($f->resolved_at) class="muted" @endif>
                        <td><x-badge :status="['critical' => 'bad', 'serious' => 'warn', 'warning' => 'info'][$f->severity] ?? 'info'" :label="__(ucfirst($f->severity))" />@if ($f->resolved_at) <x-badge status="ok" :label="__('Resolved')" />@endif</td>
                        <td class="t1">{{ __($titles[$f->key] ?? $f->key) }}<div class="t2 muted">{{ __(ucfirst($f->area)) }}</div></td>
                        <td>@if ($url)<a class="link mono" href="{{ $url }}" wire:navigate>{{ $f->ref }}</a>@else<span class="mono">{{ $f->ref ?? '-' }}</span>@endif</td>
                        <td class="num mono">{{ \App\Livewire\Inspector::value($f->expected, $f->unit) }}</td>
                        <td class="num mono"><b>{{ \App\Livewire\Inspector::value($f->found, $f->unit) }}</b></td>
                        <td class="hide-sm sm">{{ $f->note }}</td>
                        <td class="hide-sm muted sm" style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($f->first_seen_at, 'UTC')->setTimezone(\App\Support\UserTime::tz())->format('j M Y') }}</td>
                    </tr>
                @endforeach
            </tbody></table></div>
            @if ($total > $rows->count())<p class="muted sm" style="padding:10px 14px">{{ __('Showing the first :n. Narrow by area or severity to see the rest.', ['n' => $rows->count()]) }}</p>@endif
        @endif
    </x-card>
    <x-card title="Who can see what" sub="Records each role's first active person sees, as the pages filter them. A dash: no permission for that page." :flush="true" style="margin-top:16px">
        <div class="tbl-wrap"><table class="tbl compact"><thead><tr><th>{{ __('Records') }}</th>@foreach (\App\Support\Perm::ROLES as $label)<th class="num">{{ __($label) }}</th>@endforeach</tr></thead><tbody>
            @foreach ($matrix as $table => $counts)
                <tr><td class="t1">{{ __(ucfirst(str_replace('_', ' ', $table))) }}</td>@foreach (\App\Support\Perm::ROLES as $role => $label)<td class="num mono">{{ $counts[$role] ?? '-' }}</td>@endforeach</tr>
            @endforeach
        </tbody></table></div>
    </x-card>
</div>
