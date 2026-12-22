@php
    use App\Support\Scope;
    $sup = $scope === 'supplier';
    $title = $sup ? 'Add supplier user' : 'Add seller or store staff';
    $place = $sup ? 'Supplier' : 'Store';
    $names = ['User account', $place, 'Role and invitation'];
    $hints = ['name, email, language', $sup ? 'the company the person belongs to' : 'the store the person works in', 'what the person may do'];
@endphp
<div>
    <x-ph :title="$title" desc="First the user account, then the place, then the role. Nothing is sent until the last step."
          :crumbs="[[$sup ? 'Suppliers' : 'Markets & stores', Scope::route($scope, 'home')], [$sup ? 'Supplier users' : 'Sellers & store staff', Scope::route($scope, 'index')], [$title]]" />
    <x-wizard :names="$names" :hints="$hints" :at="$step" />
    <form class="u-wz" wire:submit="save" novalidate>
        <div style="display:grid;gap:16px;min-width:0">
            @if ($step === 1)
                <x-card title="1. User account" sub="the person signs in with it">
                    <div class="grid-2">
                        <x-field label="Full name" for="u-name" name="f.name"><input id="u-name" class="input" wire:model.blur="f.name" autocomplete="off" autofocus></x-field>
                        <x-field label="Work email" for="u-email" name="f.email" :help="$taken === false ? 'Not used by another account' : 'The person signs in with it.'">
                            <input id="u-email" class="input" type="email" wire:model.blur="f.email" autocomplete="off">
                            @if ($taken && ! $errors->has('f.email'))<span class="errt"><x-icon name="alert" :size="13" />Another account already uses this email.</span>@endif
                        </x-field>
                        <x-field label="Phone" for="u-phone" name="f.phone" :opt="true"><input id="u-phone" class="input" wire:model.blur="f.phone" autocomplete="off"></x-field>
                        <x-field label="Language" for="u-locale" name="f.locale"><select id="u-locale" class="select" wire:model="f.locale"><option value="en">English</option><option value="az">Azərbaycanca</option><option value="ru">Русский</option></select></x-field>
                    </div>
                    <div class="wz-acts"><button type="button" class="btn btn-p" wire:click="go(2)">Next</button></div>
                </x-card>
            @elseif ($step === 2)
                <x-card :title="'2. '.$place" :sub="$sup ? 'the company the person belongs to' : 'the store the person works in'">
                    @if ($sup)
                        <x-field label="Supplier company" for="u-sup" name="f.supplier_id" help="The person sees the requests, orders and invoices of this supplier only."><select id="u-sup" class="select" wire:model.live="f.supplier_id" data-search><option value="">Choose the company</option>@foreach ($suppliers as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                    @else
                        <x-field label="Store" for="u-store" name="f.store_id" help="The person sees the products, stock and orders of this store only."><select id="u-store" class="select" wire:model.live="f.store_id" data-search><option value="">Choose the store</option>@foreach ($stores as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>
                    @endif
                    <div class="wz-acts"><button type="button" class="btn" wire:click="go(1)">Back</button><button type="button" class="btn btn-p" wire:click="go(3)">Next</button></div>
                </x-card>
            @else
                <x-card title="3. Role and invitation" sub="what the person may do">
                    <div class="u-rc" role="radiogroup" aria-label="Role">
                        @foreach ($roles as $k => $label)
                            <label @class(['on' => $f['role'] === $k])><input type="radio" class="sr" wire:model.live="f.role" value="{{ $k }}"><b>{{ $label }}</b><span>{{ $hints[$k] ?? '' }}</span></label>
                        @endforeach
                    </div>
                    @error('f.role')<span class="errt" style="margin-top:8px"><x-icon name="alert" :size="13" />{{ $message }}</span>@enderror
                    <div class="u-pol" style="border-top:1px solid var(--line);margin-top:14px"><div class="g"><b>Send the invitation now</b><span>The person sets their own password with a link from the email. Switch it off to add the person first and invite later.</span></div><button type="button" @class(['u-sw', 'on' => $f['send']]) role="switch" aria-checked="{{ $f['send'] ? 'true' : 'false' }}" aria-label="Send the invitation now" wire:click="$toggle('f.send')"></button></div>
                    <x-field label="Welcome note" for="u-note" name="f.note" :opt="true" help="Sent to the person in an email of its own."><textarea id="u-note" class="input" rows="2" wire:model.blur="f.note" style="height:auto;padding:10px 12px"></textarea></x-field>
                    <p class="muted sm" style="margin:12px 0 0">Administrator cannot be chosen here. Admin rights are given on the page of a person, only by an administrator or the owner.</p>
                    <div class="wz-acts"><button type="button" class="btn" wire:click="go(2)">Back</button><button type="submit" class="btn btn-p" wire:loading.attr="disabled" wire:target="save"><x-icon :name="$f['send'] ? 'send' : 'plus'" /><span>{{ $f['send'] ? 'Send invitation' : 'Add user' }}</span></button></div>
                </x-card>
            @endif
        </div>
        <aside class="card u-sum"><div class="card-h"><h2 class="card-t">Summary</h2></div><div class="card-b">
            <div class="row" style="margin-bottom:12px"><span class="avatar lg av3" aria-hidden="true">{{ collect(explode(' ', trim($f['name'])))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: '?' }}</span><div style="min-width:0"><b><asis-48>{{ trim($f['name']) ?: '-' }}</asis-48></b><div class="muted sm" style="overflow-wrap:anywhere">{{ $f['email'] ?: '-' }}</div></div></div>
            <dl class="kv" style="grid-template-columns:110px 1fr"><dt>{{ $place }}</dt><dd><asis-48>{{ $sup ? ($suppliers[$f['supplier_id']] ?? '-') : ($stores[$f['store_id']] ?? '-') }}</asis-48></dd>
                <dt>Role</dt><dd>{{ $roles[$f['role']] ?? '-' }}</dd><dt>Can open</dt><dd>{{ $pages }} <span>pages</span></dd><dt>Sign-in</dt><dd>{{ $f['send'] ? 'Invitation by email' : 'Invited later' }}</dd></dl>
            <a class="btn" href="{{ Scope::route($scope, 'index') }}" wire:navigate style="width:100%;justify-content:center;margin-top:16px">Cancel</a>
        </div></aside>
    </form>
</div>
