@php use App\Models\Site; @endphp
<div>
    <x-ph title="Companies and sites" desc="The legal entities that buy, and the places goods are delivered to. A requisition, a request and an order can name one company and one delivery site; the printed order then shows who is billed and where to deliver." :crumbs="[['Companies & sites']]">
        @if ($canEdit)
            @if ($companies->isNotEmpty())<button type="button" class="btn" wire:click="site"><x-icon name="plus" />Add site</button>@endif
            <button type="button" class="btn btn-p" wire:click="company"><x-icon name="plus" />Add company</button>
        @endif
        <a class="btn" href="{{ route('hcm.structure') }}" wire:navigate><x-icon name="users" />Structure</a>
    </x-ph>
    <x-strip :items="$strip" />
    <x-tabs :on="$tab" :tabs="$tabs" />

    @if ($tab === 'companies')
        @if ($companies->isEmpty())
            <x-card><x-empty icon="building" title="No companies yet" text="Add the legal entity that buys. Until then documents work as before, with a free-text delivery location.">@if ($canEdit)<button type="button" class="btn btn-p" wire:click="company">Add company</button>@endif</x-empty></x-card>
        @else
            <div class="stk-whs">
                @foreach ($companies as $c)
                    <section class="card" wire:key="co-{{ $c->id }}" @class(['off' => ! $c->is_active])><div class="card-b">
                        <div class="row" style="margin-bottom:10px"><div class="grow"><div class="b">{{ $c->name }}</div><div class="muted sm"><span class="mono">{{ $c->code }}</span>@if ($c->city) <span>· {{ $c->city }}</span>@endif</div></div>
                            @if ($c->is_default)<span class="tag">Default</span>@endif<x-badge :status="$c->is_active ? 'ok' : 'mute'" :label="$c->is_active ? 'Active' : 'Switched off'" /></div>
                        <dl class="kv"><dt>Tax number</dt><dd class="mono">{{ $c->tax_number ?? '-' }}</dd><dt>VAT payer</dt><dd>{{ $c->vat_payer ? 'Yes' : 'No' }}</dd><dt>Currency</dt><dd>{{ $c->currency }}</dd><dt>Address</dt><dd>{{ $c->address ?? '-' }}</dd><dt>Sites</dt><dd class="mono">{{ $c->sites_count }}</dd><dt>Buyers</dt><dd>{{ $c->users_count ? $c->users_count . ' assigned' : 'Everybody' }}</dd><dt>Documents</dt><dd class="mono">{{ $used[$c->id] ?? 0 }}</dd></dl>
                        @if ($canEdit)
                            <div class="row" style="margin-top:14px;flex-wrap:wrap">
                                <button type="button" class="btn btn-sm" wire:click="company({{ $c->id }})">Edit</button>
                                <button type="button" class="btn btn-sm" wire:click="site(null, {{ $c->id }})">Add site</button>
                                <button type="button" class="btn btn-sm" wire:click="people({{ $c->id }})">Buyers</button>
                                @if (! $c->is_default && $c->is_active)<button type="button" class="btn btn-sm" wire:click="defaultCompany({{ $c->id }})">Make default</button>@endif
                                <button type="button" class="btn btn-sm" wire:click="toggleCompany({{ $c->id }})">{{ $c->is_active ? 'Switch off' : 'Switch on' }}</button>
                                @if (! ($used[$c->id] ?? 0) && ! $c->sites_count)<button type="button" class="icon-btn" wire:click="removeCompany({{ $c->id }})" wire:confirm="Delete {{ $c->name }}? This cannot be undone." aria-label="Delete {{ $c->name }}" title="Delete"><x-icon name="trash" :size="15" /></button>@endif
                            </div>
                        @endif
                    </div></section>
                @endforeach
            </div>
        @endif
    @else
        <x-dt :lw="$this" :rows="$rows" id="sites" search="Search site, address or contact" label="Search sites" noun="sites" :all="$tabs['sites'][1]" :quick="$quick" :facets="$facets" :export="true" :cols="['company' => 'Company', 'type' => 'Type', 'contact' => 'Contact', 'used' => 'Documents']">
            <x-slot:empty><x-empty icon="pin" title="No delivery sites yet" text="A site has an address, a contact and the company it belongs to. Suppliers deliver to it.">@if ($canEdit && $companies->isNotEmpty())<button type="button" class="btn btn-p" wire:click="site">Add site</button>@endif</x-empty></x-slot:empty>
            <x-slot:head><x-th col="code" :sort="$sort ?: 'code'" :dir="$sort ? $dir : 'asc'">Code</x-th><x-th col="name">Site</x-th><th class="hide-md" data-c="company">Company</th><x-th col="type" cls="hide-sm">Type</x-th><th class="hide-md" data-c="contact">Contact</th><th class="num hide-sm" data-c="used">Documents</th><th data-c="status">Status</th>@if ($canEdit)<th style="width:170px"></th>@endif</x-slot:head>
            @foreach ($rows as $s)
                <tr wire:key="st-{{ $s->id }}" data-plain @class(['off' => ! $s->is_active])>
                    <td class="mono b" data-c="code">{{ $s->code }}</td>
                    <td class="tmain" data-c="name"><div class="t1">{{ $s->name }}</div><div class="t2">{{ $s->address }}@if ($s->receiving_hours) <span>· {{ $s->receiving_hours }}</span>@endif</div></td>
                    <td class="hide-md" data-c="company">{{ $s->company->name }}</td><td class="hide-sm" data-c="type"><span class="tag">{{ Site::TYPES[$s->type] }}</span></td>
                    <td class="hide-md" data-c="contact">{{ $s->contact_name ?? '-' }}@if ($s->contact_phone)<div class="t2 mono">{{ $s->contact_phone }}</div>@endif</td>
                    <td class="num mono hide-sm" data-c="used">{{ $used[$s->id] ?? 0 }}</td>
                    <td data-c="status"><x-badge :status="$s->is_active ? 'ok' : 'mute'" :label="$s->is_active ? 'Active' : 'Switched off'" /></td>
                    @if ($canEdit)<td class="num" style="white-space:nowrap"><button type="button" class="btn btn-sm" wire:click="site({{ $s->id }})">Edit</button> <button type="button" class="btn btn-sm" wire:click="toggleSite({{ $s->id }})">{{ $s->is_active ? 'Switch off' : 'Switch on' }}</button>
                        @if (! ($used[$s->id] ?? 0))<button type="button" class="icon-btn" wire:click="removeSite({{ $s->id }})" wire:confirm="Delete {{ $s->name }}? This cannot be undone." aria-label="Delete {{ $s->name }}" title="Delete"><x-icon name="trash" :size="15" /></button>@endif</td>@endif
                </tr>
            @endforeach
        </x-dt>
    @endif

    @if ($modal === 'company')
        <x-modal :title="$editId ? 'Edit company' : 'Add company'">
            <form class="stack" wire:submit="saveCompany" id="coForm" novalidate>
                <x-field label="Legal name" for="coName"><input id="coName" class="input" wire:model="form.name" maxlength="160" autofocus></x-field>
                <div class="fin-two"><x-field label="Code" for="coCode" :opt="true" help="Left empty, the next free code is used."><input id="coCode" class="input mono" wire:model="form.code" maxlength="20" placeholder="CO-01"></x-field>
                    <x-field label="Tax number" for="coTax" :opt="true"><input id="coTax" class="input mono" wire:model="form.tax_number" maxlength="40"></x-field></div>
                <div class="fin-two"><x-field label="Address" for="coAddr" :opt="true"><input id="coAddr" class="input" wire:model="form.address" maxlength="255"></x-field>
                    <x-field label="City" for="coCity" :opt="true"><input id="coCity" class="input" wire:model="form.city" maxlength="80"></x-field></div>
                <div class="fin-two"><x-field label="Currency" for="coCur"><input id="coCur" class="input mono" wire:model="form.currency" maxlength="3" placeholder="USD"></x-field>
                    <div class="field"><label for="coVat">VAT</label><label class="row fin-check"><input id="coVat" type="checkbox" class="chk" wire:model="form.vat_payer"><span>This company is a VAT payer</span></label></div></div>
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="coForm" class="btn btn-p">Save</button></x-slot:foot>
        </x-modal>
    @endif

    @if ($modal === 'site')
        <x-modal :title="$editId ? 'Edit site' : 'Add site'">
            <form class="stack" wire:submit="saveSite" id="stForm" novalidate>
                <div class="fin-two"><x-field label="Company" for="stCo"><select id="stCo" class="select" wire:model="form.company_id">@foreach ($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></x-field>
                    <x-field label="Type" for="stType"><select id="stType" class="select" wire:model="form.type">@foreach (Site::TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-field></div>
                <div class="fin-two"><x-field label="Name" for="stName"><input id="stName" class="input" wire:model="form.name" maxlength="160"></x-field>
                    <x-field label="Code" for="stCode" :opt="true" help="Left empty, the next free code is used."><input id="stCode" class="input mono" wire:model="form.code" maxlength="20" placeholder="ST-01"></x-field></div>
                <x-field label="Delivery address" for="stAddr"><input id="stAddr" class="input" wire:model="form.address" maxlength="255"></x-field>
                <div class="fin-two"><x-field label="Contact on site" for="stCn" :opt="true"><input id="stCn" class="input" wire:model="form.contact_name" maxlength="120"></x-field>
                    <x-field label="Phone" for="stPh" :opt="true"><input id="stPh" class="input mono" wire:model="form.contact_phone" maxlength="40"></x-field></div>
                <x-field label="Receiving hours" for="stHr" :opt="true"><input id="stHr" class="input" wire:model="form.receiving_hours" maxlength="80" placeholder="Mon-Fri 09:00-17:00"></x-field>
                <x-field label="Keeper" for="stKeep" :opt="true" help="Receives what is delivered here. The receipt step of a purchase goes to this person."><select id="stKeep" class="select" wire:model="form.keeper_id" data-search><option value="">Nobody</option>@foreach (\App\Models\User::where('status', 'active')->whereIn('role', ['admin', 'buyer', 'market_worker'])->orderBy('name')->pluck('name', 'id') as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="stForm" class="btn btn-p">Save</button></x-slot:foot>
        </x-modal>
    @endif
    @if ($modal === 'people')
        <x-modal title="Who may use this company">
            <p class="muted" style="margin-bottom:12px">Tick the buyers who work for this company. A buyer who is ticked on at least one company can choose only among those companies on requisitions, requests and orders. Buyers who are ticked nowhere, and administrators, can use every company.</p>
            <form wire:submit="savePeople" id="coPeople" novalidate><div class="co-people">
                @forelse ($buyers as $b)<label class="row fin-check" wire:key="cb-{{ $b->id }}"><input type="checkbox" class="chk" value="{{ $b->id }}" wire:model="members"><span>{{ $b->name }} <span class="muted sm">{{ $b->email }}</span></span></label>
                @empty<p class="muted">There are no active buyers yet.</p>@endforelse
            </div></form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="coPeople" class="btn btn-p">Save</button></x-slot:foot>
        </x-modal>
    @endif
</div>
