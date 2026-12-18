@php
    use App\Services\MessageService;
    use App\Support\MessageText;
    $pid = $pid ?? '';
@endphp
@if ($modal === 'new')
    <x-modal title="New conversation">
        @if ($staff)
            <div class="m-kinds" role="radiogroup" aria-label="Kind of conversation">
                <button type="button" role="radio" aria-checked="{{ $new['kind'] === 'direct' ? 'true' : 'false' }}" @class(['on' => $new['kind'] === 'direct']) wire:click="kind('direct')"><span class="u-ic"><x-icon name="user" /></span><b>Direct</b><span>One colleague.</span></button>
                <button type="button" role="radio" aria-checked="{{ $new['kind'] === 'group' ? 'true' : 'false' }}" @class(['on' => $new['kind'] === 'group']) wire:click="kind('group')" @disabled(! $mayGroup)><span class="u-ic"><x-icon name="users" /></span><b>Group</b><span>{{ $mayGroup ? 'Several people, with a name.' : 'Made by administrators.' }}</span></button>
                @if ($sourcing)<button type="button" role="radio" aria-checked="{{ $new['kind'] === 'supplier' ? 'true' : 'false' }}" @class(['on' => $new['kind'] === 'supplier']) wire:click="kind('supplier')"><span class="u-ic"><x-icon name="building" /></span><b>Supplier</b><span>The supplier reads it too.</span></button>@endif
            </div>
        @endif
        <div class="stack" style="gap:14px">
            @if ($new['kind'] === 'supplier' || ! $staff)
                @if ($sourcing)<x-field label="Supplier" for="{{ $pid }}nm-s"><select id="{{ $pid }}nm-s" class="select" wire:model="new.supplier_id"><option value="">Choose a supplier</option>@foreach ($suppliers as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></x-field>@endif
                <x-field label="Subject" for="{{ $pid }}nm-t"><input id="{{ $pid }}nm-t" class="input" wire:model="new.subject" maxlength="180"></x-field>
                @if ($sourcing)<x-field label="About" for="{{ $pid }}nm-a" :opt="true" help="A document number, such as PO-2026-0931. The conversation then shows the document."><input id="{{ $pid }}nm-a" class="input" wire:model="new.about"></x-field>@endif
                <x-field label="Message" for="{{ $pid }}nm-b"><textarea id="{{ $pid }}nm-b" class="textarea" rows="4" wire:model="new.body"></textarea></x-field>
            @else
                @if ($new['kind'] === 'group')<x-field label="Name of the group" for="{{ $pid }}nm-n"><input id="{{ $pid }}nm-n" class="input" wire:model="new.name" maxlength="120" placeholder="Such as: Tender committee, steel"></x-field>@endif
                <div class="field"><label for="nm-w">{{ $new['kind'] === 'group' ? 'People' : 'Colleague' }}</label>
                    @include('livewire.messages.picker', ['id' => $pid.'nm-w'])
                </div>
                @if ($new['kind'] === 'group' && $sourcing)<x-field label="About" for="{{ $pid }}nm-a" :opt="true" help="A document number, such as PO-2026-0931."><input id="{{ $pid }}nm-a" class="input" wire:model="new.about"></x-field>@endif
                <x-field label="First message" for="{{ $pid }}nm-b" :opt="true"><textarea id="{{ $pid }}nm-b" class="textarea" rows="3" wire:model="new.body"></textarea></x-field>
            @endif
        </div>
        <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="button" class="btn btn-p" wire:click="start" wire:loading.attr="disabled">{{ $new['kind'] === 'group' && $staff ? 'Create group' : ($new['kind'] === 'direct' && $staff ? 'Open chat' : 'Send') }}</button></x-slot:foot>
    </x-modal>
@endif
