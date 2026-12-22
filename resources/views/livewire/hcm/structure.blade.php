<div class="st-page">
    <x-ph title="Structure" desc="The holding, its companies, the sites and departments of each, and the people in them. Purchases, approvals and the workforce all read this one tree." :crumbs="[['Workforce', route('hcm.index')], ['Structure']]">
        @if ($canUnits)
            @if (! $group)<button type="button" class="btn btn-p" wire:click="editGroup"><x-icon name="plus" />Set up the holding</button>@endif
            <button type="button" @class(['btn', 'btn-p' => (bool) $group]) wire:click="editCompany"><x-icon name="plus" />New company</button>
        @endif
    </x-ph>
    <x-workforce-nav on="structure" />

    @if ($units->isEmpty())
        <x-card><x-empty icon="building" title="No companies yet" text="Add the holding or the first company, then its sites and departments." /></x-card>
    @else
        <x-card title="The organisation" :sub="$group ? 'press a box to open it below' : 'the companies stand alone: no holding is set up'" style="margin-bottom:16px">
            <div class="w-org st-org" wire:loading.class="busy" x-data x-init="$nextTick(() => { $el.scrollLeft = Math.max(0, ($el.scrollWidth - $el.clientWidth) / 2) })">
                <ul>
                    @if ($group)
                        <li wire:key="su-{{ $group->id }}">
                            @include('livewire.hcm.structure-unit', ['u' => $group])
                            @php $kids = $units->where('parent_id', $group->id); $gTops = in_array($group->id, $shown, true) ? $group->departments->filter(fn ($d) => ! $d->parent_id || ! $group->departments->contains('id', $d->parent_id)) : collect(); @endphp
                            @if ($kids->isNotEmpty() || $gTops->isNotEmpty())
                                <ul>
                                    @foreach ($kids as $u)
                                        <li wire:key="su-{{ $u->id }}">
                                            @include('livewire.hcm.structure-unit', ['u' => $u])
                                            @if (in_array($u->id, $shown, true) && $u->departments->isNotEmpty())
                                                <ul>@foreach ($u->departments->filter(fn ($d) => ! $d->parent_id || ! $u->departments->contains('id', $d->parent_id)) as $d)@include('livewire.hcm.structure-dep', ['d' => $d, 'all' => $u->departments, 'depth' => 0])@endforeach</ul>
                                            @endif
                                        </li>
                                    @endforeach
                                    @foreach ($gTops as $d)@include('livewire.hcm.structure-dep', ['d' => $d, 'all' => $group->departments, 'depth' => 0])@endforeach
                                </ul>
                            @endif
                        </li>
                    @endif
                    @foreach ($units->where('is_group', false)->whereNull('parent_id') as $u)
                        <li wire:key="su-{{ $u->id }}">
                            @include('livewire.hcm.structure-unit', ['u' => $u])
                            @if (in_array($u->id, $shown, true) && $u->departments->isNotEmpty())
                                <ul>@foreach ($u->departments->filter(fn ($d) => ! $d->parent_id || ! $u->departments->contains('id', $d->parent_id)) as $d)@include('livewire.hcm.structure-dep', ['d' => $d, 'all' => $u->departments, 'depth' => 0])@endforeach</ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
            @if ($loose)<div style="margin-top:10px"><x-note kind="info"><b>{{ $loose }}</b> <span>companies are not part of the holding. Open one and choose Edit to place it.</span></x-note></div>@endif
            @if ($unplaced)<div style="margin-top:10px"><x-note kind="warn"><b>{{ $unplaced }}</b> <span>departments belong to no company yet.</span> <a class="link" href="{{ route('hcm.org') }}" wire:navigate>Open them on the Org chart page</a> <span>and choose the company of each.</span></x-note></div>@endif
        </x-card>
    @endif

    @if ($unit)
        <x-card style="margin-bottom:16px">
            <div class="st-head">
                <span class="st-ic lg" aria-hidden="true"><x-icon name="building" :size="20" /></span>
                <div class="grow"><div class="row wrap" style="gap:8px"><h2 class="st-t"><asis-48>{{ $unit->name }}</asis-48></h2><x-badge :status="$unit->is_group ? 'info' : 'mute'" :label="$unit->is_group ? 'Holding' : 'Company'" /><span class="tag mono">{{ $unit->code }}</span>@if (! $unit->is_active)<x-badge status="mute" label="Switched off" />@endif</div>
                    <div class="muted sm" style="margin-top:3px">@if ($unit->head)<span>Head:</span> <a class="link" href="{{ route('hcm.show', $unit->head_id) }}" wire:navigate><asis-48>{{ $unit->head->name }}</asis-48></a>@if ($unit->head->position) · <asis-48>{{ $unit->head->position }}</asis-48>@endif @else<span>No head chosen yet.</span>@endif
                        @if (! $unit->is_group && $group) · @if ($unit->parent_id)<span>Part of</span> <a class="link" href="#" wire:click.prevent="pick('c:{{ $group->id }}')"><asis-48>{{ $group->name }}</asis-48></a>@else<span>Not part of the holding</span>@endif @endif</div></div>
                <div class="row wrap" style="gap:8px">
                    @if ($canPeople)<button type="button" class="btn btn-sm" wire:click="editDepartment"><x-icon name="plus" :size="14" />Department</button>@endif
                    @if ($canUnits)<button type="button" class="btn btn-sm" wire:click="editSite"><x-icon name="plus" :size="14" />Site</button>
                        <button type="button" class="btn btn-sm" wire:click="{{ $unit->is_group ? 'editGroup' : 'editCompany(' . $unit->id . ')' }}"><x-icon name="edit" :size="14" />Edit</button>@endif
                    <a class="btn btn-sm" href="{{ route('approvals.index', ['tab' => 'rules', 'co' => $unit->is_group ? '' : $unit->id]) }}" wire:navigate>Who does what</a>
                </div>
            </div>
        </x-card>
        <div class="grid g-2-1 g-fill" style="margin-bottom:16px">
            <x-card title="Departments" :sub="$unit->departments->count() . ' in this ' . ($unit->is_group ? 'holding' : 'company')" :flush="true">
                @if ($unit->departments->isEmpty())<x-empty icon="users" title="No departments yet" text="Add the departments of this unit, then put people in them." />
                @else<div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Department</th><th>Head</th><th class="num">People</th><th class="hide-sm">Cost centre</th><th></th></tr></thead><tbody>
                    @foreach ($svc->departments($unit->departments) as [$d, $depth])
                        <tr wire:key="dr-{{ $d->id }}" class="click" wire:click="pick('d:{{ $d->id }}')"><td class="t1"><span style="padding-left:{{ $depth * 18 }}px">@if ($depth)<span class="faint" aria-hidden="true">└ </span>@endif<asis-48>{{ $d->name }}</asis-48></span></td>
                            <td>@if ($d->head)<a class="link" href="{{ route('hcm.show', $d->head_id) }}" wire:navigate wire:click.stop><asis-48>{{ $d->head->name }}</asis-48></a>@else<span class="faint">No head</span>@endif</td>
                            <td class="num mono">{{ $d->people }}</td><td class="hide-sm mono">{{ $d->cost_center_id ? \App\Models\CostCenter::whereKey($d->cost_center_id)->value('code') : '-' }}</td>
                            <td class="num">@if ($canPeople)<button type="button" class="icon-btn" wire:click.stop="editDepartment({{ $d->id }})" aria-label="Edit department" title="Edit"><x-icon name="edit" :size="15" /></button>@endif</td></tr>
                    @endforeach
                </tbody></table></div>@endif
            </x-card>
            <x-card title="Sites" sub="warehouses, offices, stores" :flush="true">
                @if ($unit->sites->isEmpty())<x-empty icon="building" title="No sites yet" text="A site is where goods are delivered: a warehouse, an office, a store." />
                @else<ul class="list">
                    @foreach ($unit->sites as $s)
                        <li wire:key="st-{{ $s->id }}"><div class="grow"><div class="t1"><asis-48>{{ $s->name }}</asis-48> @if (! $s->is_active)<x-badge status="mute" label="Off" />@endif</div>
                            <div class="t2">{{ \App\Models\Site::TYPES[$s->type] ?? $s->type }} · <span class="mono">{{ $s->code }}</span> · @if ($s->keeper)<span>Keeper:</span> @if ($isAdmin)<a class="link" href="{{ route('users.show', $s->keeper_id) }}" wire:navigate><asis-48>{{ $s->keeper->name }}</asis-48></a>@else<asis-48>{{ $s->keeper->name }}</asis-48>@endif @else<span>No keeper</span>@endif</div></div>
                            @if ($canUnits)<button type="button" class="icon-btn" wire:click="editSite({{ $s->id }})" aria-label="Edit site" title="Edit"><x-icon name="edit" :size="15" /></button>@endif</li>
                    @endforeach
                </ul>@endif
            </x-card>
        </div>
    @elseif ($dep)
        <x-card style="margin-bottom:16px">
            <div class="st-head">
                <span class="st-ic lg" aria-hidden="true"><x-icon name="users" :size="20" /></span>
                <div class="grow"><div class="row wrap" style="gap:8px"><h2 class="st-t"><asis-48>{{ $dep->name }}</asis-48></h2><x-badge status="mute" label="Department" />@if ($dep->costCenter)<span class="tag mono">{{ $dep->costCenter->code }}</span>@endif</div>
                    <div class="muted sm" style="margin-top:3px">@if ($dep->head)<span>Head:</span> <a class="link" href="{{ route('hcm.show', $dep->head_id) }}" wire:navigate><asis-48>{{ $dep->head->name }}</asis-48></a>@else<span>No head chosen yet.</span>@endif
                        @if ($home) · <span>In</span> <a class="link" href="#" wire:click.prevent="pick('c:{{ $home->id }}')"><asis-48>{{ $home->name }}</asis-48></a>@else · <span>Belongs to no company yet</span>@endif
                        @if ($dep->parent) · <span>Part of</span> <a class="link" href="#" wire:click.prevent="pick('d:{{ $dep->parent_id }}')"><asis-48>{{ $dep->parent->name }}</asis-48></a>@endif</div></div>
                <div class="row wrap" style="gap:8px">@if ($canPeople)<button type="button" class="btn btn-sm" wire:click="addPerson"><x-icon name="plus" :size="14" />Person</button><button type="button" class="btn btn-sm" wire:click="editDepartment"><x-icon name="plus" :size="14" />Department inside</button>
                    <button type="button" class="btn btn-sm" wire:click="editDepartment({{ $dep->id }})"><x-icon name="edit" :size="14" />Edit</button>@endif</div>
            </div>
            @if ($subs->isNotEmpty())<div class="row wrap" style="gap:6px;margin-top:12px"><span class="muted sm">Inside it:</span>@foreach ($subs as $s)<a class="tag" href="#" wire:click.prevent="pick('d:{{ $s->id }}')"><asis-48>{{ $s->name }}</asis-48></a>@endforeach</div>@endif
        </x-card>
    @endif

    @if ($unit || $dep)
        <x-card title="People" :sub="$dep ? 'in this department' : 'in the departments of this unit'" :flush="true">
            @if ($staff->isEmpty())<x-empty icon="users" title="Nobody here yet" text="Open a department and add people, or set the department on a person in Workforce." />
            @else<div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Person</th><th>Department</th><th class="hide-sm">Reports to</th><th>Account and role</th><th></th></tr></thead><tbody>
                @foreach ($staff as $e)
                    @php $heads = collect([$unit && $unit->head_id === $e->id ? ($unit->is_group ? 'Head of the holding' : 'Head of the company') : null, \App\Models\Department::where('head_id', $e->id)->exists() ? 'Head of department' : null])->filter(); @endphp
                    <tr wire:key="sp-{{ $e->id }}"><td class="tmain"><a class="link b" href="{{ route('hcm.show', $e->id) }}" wire:navigate><asis-48>{{ $e->name }}</asis-48></a><div class="t2"><asis-48>{{ $e->position ?: '-' }}</asis-48>@foreach ($heads as $h) · <span>{{ $h }}</span>@endforeach</div></td>
                        <td><asis-48>{{ $e->department ?: '-' }}</asis-48></td>
                        <td class="hide-sm">@if ($e->manager)<a class="link" href="{{ route('hcm.show', $e->manager_id) }}" wire:navigate><asis-48>{{ $e->manager->name }}</asis-48></a>@else<span class="faint">-</span>@endif</td>
                        <td>@if ($e->user)@if ($isAdmin)<a class="link" href="{{ route('users.show', $e->user_id) }}" wire:navigate>{{ \App\Support\Perm::ROLES[$e->user->role] ?? $e->user->role }}</a>@else{{ \App\Support\Perm::ROLES[$e->user->role] ?? $e->user->role }}@endif @else<span class="faint">No account</span>@endif</td>
                        <td class="num">@if ($canPeople)<button type="button" class="btn btn-sm" wire:click="editPerson({{ $e->id }})">Move</button>@endif</td></tr>
                @endforeach
            </tbody></table></div>
            @if ($staff->count() >= 60)<p class="muted sm" style="padding:10px 16px;margin:0"><span>The first 60 people are shown.</span> <a class="link" href="{{ route('hcm.people', $dep ? ['f' => ['dep' => [(string) $dep->id]]] : []) }}" wire:navigate>Open People</a></p>@endif
            @endif
        </x-card>
    @endif

    @if ($modal === 'group')
        <x-modal :title="$editId ? 'Edit the holding' : 'Set up the holding'">
            <form wire:submit="saveGroup" class="grid-2" id="st-g" novalidate>
                <x-field label="Name of the holding" for="sg-n" :full="true"><input id="sg-n" class="input" wire:model="f.name" maxlength="160" autofocus></x-field>
                <x-field label="Code" for="sg-c" :opt="true" help="Empty: the next free code."><input id="sg-c" class="input mono" wire:model="f.code" maxlength="20"></x-field>
                <x-field label="Currency" for="sg-cur"><input id="sg-cur" class="input mono" wire:model="f.currency" maxlength="3"></x-field>
                <x-field label="Head of the holding" for="sg-h" :opt="true" :full="true"><select id="sg-h" class="select" wire:model="f.head_id" data-search><option value="">Nobody</option>@foreach ($heads as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                @if (! $editId)<label class="row full" style="gap:8px;cursor:pointer"><input type="checkbox" class="chk" wire:model="f.take"><span>Put the companies that exist now under the holding</span></label>@endif
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="st-g" class="btn btn-p" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @elseif ($modal === 'company')
        <x-modal :title="$editId ? 'Edit company' : 'New company'">
            <form wire:submit="saveCompany" class="grid-2" id="st-c" novalidate>
                <x-field label="Legal name" for="sc-n" :full="true"><input id="sc-n" class="input" wire:model="f.name" maxlength="160" autofocus></x-field>
                <x-field label="Code" for="sc-c" :opt="true" help="Empty: the next free code."><input id="sc-c" class="input mono" wire:model="f.code" maxlength="20"></x-field>
                <x-field label="Tax number" for="sc-t" :opt="true"><input id="sc-t" class="input mono" wire:model="f.tax_number" maxlength="40"></x-field>
                <x-field label="City" for="sc-ci" :opt="true"><input id="sc-ci" class="input" wire:model="f.city" maxlength="80"></x-field>
                <x-field label="Currency" for="sc-cur"><input id="sc-cur" class="input mono" wire:model="f.currency" maxlength="3"></x-field>
                <x-field label="Part of" for="sc-p" :opt="true"><select id="sc-p" class="select" wire:model="f.parent_id"><option value="">Stands alone</option>@if ($group)<option value="{{ $group->id }}">{{ $group->name }}</option>@endif</select></x-field>
                <x-field label="Head of the company" for="sc-h" :opt="true"><select id="sc-h" class="select" wire:model="f.head_id" data-search><option value="">Nobody</option>@foreach ($heads as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
            </form>
            <x-slot:foot><a class="btn btn-g" href="{{ route('companies.index') }}" wire:navigate>All company details</a><span class="sp"></span><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="st-c" class="btn btn-p" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @elseif ($modal === 'site')
        <x-modal :title="$editId ? 'Edit site' : 'New site'">
            <form wire:submit="saveSite" class="grid-2" id="st-s" novalidate>
                <x-field label="Belongs to" for="ss-co"><select id="ss-co" class="select" wire:model="f.company_id">@foreach ($companies as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                <x-field label="Type" for="ss-t"><select id="ss-t" class="select" wire:model="f.type">@foreach (\App\Models\Site::TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field>
                <x-field label="Name" for="ss-n"><input id="ss-n" class="input" wire:model="f.name" maxlength="160"></x-field>
                <x-field label="Code" for="ss-c" :opt="true" help="Empty: the next free code."><input id="ss-c" class="input mono" wire:model="f.code" maxlength="20"></x-field>
                <x-field label="Delivery address" for="ss-a" :full="true"><input id="ss-a" class="input" wire:model="f.address" maxlength="255"></x-field>
                <x-field label="Keeper" for="ss-k" :opt="true" help="Receives what is delivered here."><select id="ss-k" class="select" wire:model="f.keeper_id" data-search><option value="">Nobody</option>@foreach ($keepers as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                <x-field label="Receiving hours" for="ss-h" :opt="true"><input id="ss-h" class="input" wire:model="f.receiving_hours" maxlength="80"></x-field>
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="st-s" class="btn btn-p" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @elseif ($modal === 'department')
        <x-modal :title="$editId ? 'Edit department' : 'New department'">
            <form wire:submit="saveDepartment" class="grid-2" id="st-d" novalidate>
                <x-field label="Name" for="sd-n" :full="true"><input id="sd-n" class="input" wire:model="f.name" maxlength="80" autofocus></x-field>
                <x-field label="Belongs to" for="sd-co"><select id="sd-co" class="select" wire:model.live="f.company_id"><option value="">No company</option>@foreach ($companies as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                <x-field label="Part of" for="sd-p" :opt="true"><select id="sd-p" class="select" wire:model="f.parent_id"><option value="">Nothing</option>@foreach ($parents as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                <x-field label="Head" for="sd-h" :opt="true"><select id="sd-h" class="select" wire:model="f.head_id" data-search><option value="">Nobody</option>@foreach ($heads as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                <x-field label="Cost centre" for="sd-c" :opt="true"><select id="sd-c" class="select" wire:model="f.cost_center_id"><option value="">None</option>@foreach ($centres as $c)<option value="{{ $c->id }}">{{ $c->code }} {{ $c->name }}</option>@endforeach</select></x-field>
            </form>
            <x-slot:foot>@if ($editId)@perm('users', 'D')<button type="button" class="btn btn-d" wire:click="removeDepartment" wire:confirm="Delete this department? This cannot be undone.">Delete</button>@endperm @endif<span class="sp"></span><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="st-d" class="btn btn-p" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @elseif ($modal === 'person')
        <x-modal :title="$editId ? 'Move a person' : 'Add a person to the department'">
            <form wire:submit="savePerson" class="grid-2" id="st-p" novalidate>
                @if ($editId)<p class="muted" style="grid-column:1/-1;margin:0"><asis-48>{{ $f['name'] ?? '' }}</asis-48></p>
                @else<x-field label="Person" for="sp-e" :full="true"><select id="sp-e" class="select" wire:model="f.employee_id" data-search><option value="">Choose a person</option>@foreach ($others as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>@endif
                <x-field label="Department" for="sp-d" :full="true"><select id="sp-d" class="select" wire:model.live="f.department_id" data-search><option value="">No department</option>@foreach ($allDeps as $d)<option value="{{ $d->id }}">{{ $d->name }}{{ $d->company ? ' · ' . $d->company->name : '' }}</option>@endforeach</select></x-field>
                <x-field label="Position" for="sp-p" :opt="true" help="The positions of the chosen department."><select id="sp-p" class="select" wire:model="f.position_id" data-search><option value="">{{ $editId ? 'No position' : 'Keep as it is' }}</option>@foreach ($positions as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                <x-field label="Works at" for="sp-s" :opt="true" help="The sites of the company of that department."><select id="sp-s" class="select" wire:model="f.site_id" data-search><option value="">{{ $editId ? 'No site' : 'Keep as it is' }}</option>@foreach ($sites as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="st-p" class="btn btn-p" wire:loading.attr="disabled">Save</button></x-slot:foot>
        </x-modal>
    @endif
</div>
