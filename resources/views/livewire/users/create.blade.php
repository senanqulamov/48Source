<div>
    <x-ph title="Add user" desc="Three short parts on one page. Nothing is sent until you press the button on the right." :crumbs="[['Users & access', route('users.index')], ['Add user']]" />
    <div class="steps" aria-hidden="true">
        <div @class(['step', 'done' => $steps[0], 'on' => ! $steps[0]])><span class="sn">1</span><span>Person</span></div>
        <div @class(['step', 'done' => $steps[0] && $steps[1], 'on' => $steps[0] && ! $steps[1]])><span class="sn">2</span><span>Role and access</span></div>
        <div @class(['step', 'on' => $steps[0] && $steps[1]])><span class="sn">3</span><span>Invitation</span></div>
    </div>
    <form class="u-wz" wire:submit="save" novalidate>
        <div style="display:grid;gap:16px;min-width:0">
            <x-card title="1 · Person">
                <div class="grid-2">
                    <x-field label="Full name" for="u-name" name="f.name"><input id="u-name" class="input" wire:model.blur="f.name" autocomplete="off" autofocus></x-field>
                    <x-field label="Work email" for="u-email" name="f.email" :help="$taken === false ? 'Not used by another account' : null">
                        <input id="u-email" class="input" type="email" wire:model.blur="f.email" autocomplete="off">
                        @if ($taken && ! $errors->has('f.email'))<span class="errt"><x-icon name="alert" :size="13" />Another account already uses this email.</span>@endif
                    </x-field>
                    <x-field label="Phone" for="u-phone" name="f.phone" :opt="true"><input id="u-phone" class="input" wire:model.blur="f.phone" autocomplete="off"></x-field>
                    <x-field label="Language" for="u-locale" name="f.locale"><select id="u-locale" class="select" wire:model="f.locale"><option value="en">English</option><option value="az">Azərbaycanca</option><option value="ru">Русский</option></select></x-field>
                    <x-field label="Department" for="u-dep" name="f.department" :opt="true"><input id="u-dep" class="input" wire:model.blur="f.department" list="u-deps" autocomplete="off"><datalist id="u-deps">@foreach ($departments as $d)<option value="{{ $d }}"></option>@endforeach</datalist></x-field>
                    <x-field label="Position" for="u-pos" name="f.position" :opt="true"><input id="u-pos" class="input" wire:model.blur="f.position" autocomplete="off"></x-field>
                </div>
            </x-card>
            <x-card title="2 · Role and access">
                <div class="u-rc" role="radiogroup" aria-label="Role">
                    @foreach ($roles as $k => $label)
                        <label @class(['on' => $f['role'] === $k])><input type="radio" class="sr" wire:model.live="f.role" value="{{ $k }}"><b>{{ $label }}</b><span>{{ $hints[$k] ?? '' }}</span></label>
                    @endforeach
                </div>
                @error('f.role')<span class="errt" style="margin-top:8px"><x-icon name="alert" :size="13" />{{ $message }}</span>@enderror
                <div class="grid-2" style="margin-top:16px">
                    @if ($supplierRole)
                        <x-field label="Supplier company" for="u-sup" name="f.supplier_id" :full="true"><select id="u-sup" class="select" wire:model.live="f.supplier_id"><option value="">Choose the company</option>@foreach ($suppliers as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                    @else
                        <x-field label="Reports to" for="u-mgr" name="f.manager_id" :opt="true"><select id="u-mgr" class="select" wire:model="f.manager_id"><option value="">Nobody</option>@foreach ($managers as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                        <x-field label="Approval limit" for="u-lim" name="f.limit" :opt="true" help="Documents above it go to the next approver."><input id="u-lim" class="input" wire:model.blur="f.limit" inputmode="decimal" autocomplete="off"></x-field>
                    @endif
                </div>
                @unless ($supplierRole)
                    <div class="u-pol" style="border-top:1px solid var(--line);margin-top:14px"><div class="g"><b>Create an employee record in Workforce</b><span>Position, manager, approval limit and leave are kept there.</span></div><button type="button" @class(['u-sw', 'on' => $f['employee']]) role="switch" aria-checked="{{ $f['employee'] ? 'true' : 'false' }}" aria-label="Create an employee record in Workforce" wire:click="$toggle('f.employee')"></button></div>
                @endunless
            </x-card>
            <x-card title="3 · Invitation">
                <div class="u-pol"><div class="g"><b>Send the invitation now</b><span>The person sets their own password with a link from the email. Switch it off to add the person first and invite later.</span></div><button type="button" @class(['u-sw', 'on' => $f['send']]) role="switch" aria-checked="{{ $f['send'] ? 'true' : 'false' }}" aria-label="Send the invitation now" wire:click="$toggle('f.send')"></button></div>
                <x-field label="Welcome note" for="u-note" name="f.note" :opt="true" help="Sent to the person in an email of its own."><textarea id="u-note" class="input" rows="2" wire:model.blur="f.note" style="height:auto;padding:10px 12px"></textarea></x-field>
            </x-card>
        </div>
        <aside class="card u-sum"><div class="card-h"><h2 class="card-t">Summary</h2></div><div class="card-b">
            <div class="row" style="margin-bottom:12px"><span class="avatar lg av3" aria-hidden="true">{{ collect(explode(' ', trim($f['name'])))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: '?' }}</span><div style="min-width:0"><b>{{ trim($f['name']) ?: 'New person' }}</b><div class="muted sm" style="overflow-wrap:anywhere">{{ $f['email'] ?: '-' }}</div></div></div>
            <dl class="kv" style="grid-template-columns:110px 1fr"><dt>Role</dt><dd>{{ $roles[$f['role']] ?? '-' }}</dd>
                @if ($supplierRole)<dt>Company</dt><dd>{{ $suppliers[$f['supplier_id']] ?? '-' }}</dd>@else<dt>Department</dt><dd>{{ $f['department'] ?: '-' }}</dd><dt>Reports to</dt><dd>{{ $managers[$f['manager_id']] ?? '-' }}</dd><dt>Limit</dt><dd>{{ $f['limit'] !== '' ? $f['limit'] : '-' }}</dd>@endif
                <dt>Can open</dt><dd>{{ $pages }} pages</dd><dt>Sign-in</dt><dd>{{ $f['send'] ? 'Invitation by email' : 'Invited later' }}</dd></dl>
            <button type="submit" class="btn btn-p" style="width:100%;justify-content:center;margin-top:16px" wire:loading.attr="disabled" wire:target="save"><x-icon :name="$f['send'] ? 'send' : 'plus'" /><span>{{ $f['send'] ? 'Send invitation' : 'Add user' }}</span></button>
            <a class="btn" href="{{ route('users.index') }}" wire:navigate style="width:100%;justify-content:center;margin-top:8px">Cancel</a>
        </div></aside>
    </form>
</div>
