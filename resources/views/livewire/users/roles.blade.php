@php use App\Support\Perm; @endphp
<div>
    <x-ph title="Roles & permissions" desc="A role is a set of permissions. Change it here and everyone with that role gets the change at once." :crumbs="[['Users & access', route('users.index')], ['Roles & permissions']]">
        <button type="button" class="btn" wire:click="open('compare')">Compare roles</button>
        @if ($may)<button type="button" class="btn btn-p" wire:click="startNew"><x-icon name="plus" />New role</button>@endif
    </x-ph>
    <x-users-nav on="roles" />
    <div class="r-two">
        <nav class="r-list" aria-label="Roles">
            <div class="r-cap">Built in</div>
            @foreach ($all as $r)
                @if (! $r['custom'])<button type="button" wire:key="r-{{ $r['key'] }}" @class(['on' => $role === $r['key']]) wire:click="pick('{{ $r['key'] }}')"><span><b>{{ $r['name'] }}</b></span><span class="c">{{ $r['people'] }}</span></button>@endif
            @endforeach
            <div class="r-cap" style="margin-top:12px">Your own</div>
            @php $own = array_filter($all, fn ($r) => $r['custom']); @endphp
            @forelse ($own as $r)
                <button type="button" wire:key="r-{{ $r['key'] }}" @class(['on' => $role === $r['key']]) wire:click="pick('{{ $r['key'] }}')"><span><b>{{ $r['name'] }}</b><span class="muted sm"><span>Works as</span> {{ Perm::ROLES[$r['base']] ?? $r['base'] }}</span></span><span class="c">{{ $r['people'] }}</span></button>
            @empty
                <p class="muted sm" style="margin:4px 12px">None yet. A role of your own starts as a copy of another role.</p>
            @endforelse
        </nav>
        <section class="card">
            <div class="card-h" style="flex-wrap:wrap;gap:8px">
                <div style="min-width:0"><h2 class="card-t">{{ $current['name'] }}</h2><div class="muted sm">{{ $current['people'] }} <span>people</span> · {{ $pages }} <span>pages in the menu</span>@if ($current['custom']) · <span>Works as</span> {{ Perm::ROLES[$current['base']] ?? $current['base'] }}@endif</div>@if ($current['note'])<div class="muted sm">{{ $current['note'] }}</div>@endif</div>
                <span class="sp"></span>
                <a class="btn btn-sm" href="{{ route('users.index', ['f' => ['role' => [$current['key']]]]) }}" wire:navigate><x-icon name="users" :size="14" />People</a>
                <button type="button" class="btn btn-sm" wire:click="open('history')">History</button>
                @if ($may)<button type="button" class="btn btn-sm" wire:click="startNew"><x-icon name="copy" :size="14" />Copy as new role</button>
                    @if ($current['custom'])<button type="button" class="btn btn-sm btn-d" wire:click="remove" wire:confirm="Delete this role? This cannot be undone.">Delete</button>@endif @endif
            </div>
            <div class="tbl-wrap"><table class="r-pm"><thead><tr><th>Area</th>@foreach (Perm::ABILITIES as $l)<th>{{ $l }}</th>@endforeach</tr></thead><tbody>
                @foreach (Perm::MODULES as $m => $label)
                    <tr wire:key="{{ $role }}-{{ $m }}"><td>{{ $label }}</td>
                        @foreach (Perm::ABILITIES as $a => $al)
                            @php $on = str_contains($draft[$m] ?? '', $a); $dif = $on !== str_contains($saved[$m] ?? '', $a); @endphp
                            <td><button type="button" @class(['r-px', 'on' => $on, 'dif' => $dif]) role="checkbox" aria-checked="{{ $on ? 'true' : 'false' }}" aria-label="{{ $al }} · {{ $label }}" wire:click="toggle('{{ $m }}', '{{ $a }}')" @disabled(! $may || ($role === 'admin' && $m === 'users'))><x-icon name="check" :size="13" /></button></td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody></table></div>
            <div class="card-b">
                @foreach ($warnings as $w)<div style="margin-bottom:10px"><x-note kind="warn">{{ $w }}</x-note></div>@endforeach
                @if ($dirty)
                    <div class="row" style="flex-wrap:wrap"><span class="muted sm">Highlighted boxes are not saved yet.</span><span class="sp"></span><button type="button" class="btn" wire:click="discard">Discard</button><button type="button" class="btn btn-p" wire:click="save" wire:loading.attr="disabled">Save role</button></div>
                @else
                    <p class="muted sm" style="margin:0"><b>These permissions are enforced everywhere.</b> View opens the pages and shows the menu item. The others decide which buttons a role sees and which actions the system accepts.</p>
                @endif
            </div>
        </section>
    </div>

    @if ($modal === 'new')
        <x-modal title="New role">
            <form wire:submit="create" id="r-new" novalidate>
                <x-field label="Name" for="r-name"><input id="r-name" class="input" wire:model="n.name" maxlength="60" autofocus></x-field>
                <x-field label="Copy from" for="r-from" help="The new role starts with the same permissions and works in the same workspace."><select id="r-from" class="select" wire:model="n.from">@foreach ($all as $r)<option value="{{ $r['key'] }}">{{ $r['name'] }}</option>@endforeach</select></x-field>
                <x-field label="Description" for="r-desc" :opt="true"><input id="r-desc" class="input" wire:model="n.description" maxlength="200"></x-field>
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><span class="sp"></span><button type="submit" form="r-new" class="btn btn-p" wire:loading.attr="disabled">Create role</button></x-slot:foot>
        </x-modal>
    @endif
    @if ($modal === 'history')
        <x-modal :title="$current['name']" :wide="true"><x-history :logs="$history" /></x-modal>
    @endif
    @if ($modal === 'compare')
        <x-modal title="Compare roles" :wide="true">
            <x-field label="Compare with" for="r-other"><select id="r-other" class="select" wire:model.live="other"><option value="">Choose a role</option>@foreach ($all as $r)@if ($r['key'] !== $role)<option value="{{ $r['key'] }}">{{ $r['name'] }}</option>@endif @endforeach</select></x-field>
            @if ($diff !== null)
                @if (! $diff)<x-empty icon="check" title="No difference" text="Both roles may do exactly the same." />
                @else<p class="muted sm r-key"><span class="only">Highlighted</span> <span>only this role may do it.</span></p><div class="tbl-wrap"><table class="tbl compact"><thead><tr><th>Area</th><th>{{ $current['name'] }}</th><th>{{ $all[$other]['name'] }}</th></tr></thead><tbody>@foreach ($diff as $d)<tr><td class="t1">{{ $d['area'] }}</td>@foreach (['a' => 'b', 'b' => 'a'] as $side => $against)<td style="white-space:normal"><div class="r-words">@forelse ($d[$side] as $w)<span @class(['only' => ! in_array($w, $d[$against], true)])>{{ $w }}</span>@empty<span class="none">Nothing</span>@endforelse</div></td>@endforeach</tr>@endforeach</tbody></table></div>@endif
            @endif
        </x-modal>
    @endif
</div>
