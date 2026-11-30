@props(['companies', 'company' => '', 'model' => 'f'])
{{-- Company and delivery site selects for a requisition or a request. Shown only once a company exists. --}}
@if ($companies->isNotEmpty())
    @php $sites = $companies->firstWhere('id', (int) $company)?->sites ?? collect(); @endphp
    <x-field label="Company" for="plCo" :opt="true" help="The legal entity that buys."><select id="plCo" class="select" wire:model.live="{{ $model }}.company_id"><option value="">Not stated</option>@foreach ($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></x-field>
    <x-field label="Delivery site" for="plSite" :opt="true" help="Where the goods are delivered."><select id="plSite" class="select" wire:model="{{ $model }}.site_id" wire:key="plSite-{{ $company }}" @disabled($sites->isEmpty())><option value="">{{ $company === '' ? 'Choose a company first' : ($sites->isEmpty() ? 'This company has no sites' : 'Not stated') }}</option>@foreach ($sites as $s)<option value="{{ $s->id }}">{{ $s->name }} - {{ $s->address }}</option>@endforeach</select></x-field>
@endif
