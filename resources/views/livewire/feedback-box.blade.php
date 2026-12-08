<div class="fb-host" data-on="{{ $on ? '1' : '0' }}">
    @if ($modal === 'feedback')
        <x-modal title="Send feedback">
            <form wire:submit="send" class="stack" x-data x-on:paste.window="const f = [...($event.clipboardData?.files || [])].find(x => x.type.startsWith('image/')); if (f) { $event.preventDefault(); $wire.upload('file', f) }">
                <div class="fb-where">
                    @php $px = ($ctx['w'] ?? 0) ? min(100, round($ctx['x'] * 100 / $ctx['w'])) : 50; $py = ($ctx['h'] ?? 0) ? min(100, round($ctx['y'] * 100 / $ctx['h'])) : 50; @endphp
                    <span class="fb-map" aria-hidden="true"><i style="left: {{ $px }}%; top: {{ $py }}%"></i></span>
                    <span class="fb-where-t"><span class="muted sm">Captured with your feedback</span><b><asis-48>{{ $ctx['title'] ?: $ctx['url'] }}</asis-48></b>@if ($ctx['element'])<span class="fb-el"><asis-48>{{ $ctx['element'] }}</asis-48></span>@endif</span>
                </div>
                <div class="fb-kinds" role="radiogroup" aria-label="What kind of feedback">
                    @foreach ($kinds as $k => $l)<button type="button" role="radio" aria-checked="{{ $kind === $k ? 'true' : 'false' }}" @class(['chip', 'on' => $kind === $k]) wire:click="$set('kind', '{{ $k }}')">{{ $l }}</button>@endforeach
                </div>
                <x-field label="What do you want to tell us?" for="fbMsg" name="message"><textarea id="fbMsg" class="textarea" rows="4" maxlength="4000" wire:model="message" placeholder="What happened, or what would make this better?" x-init="$nextTick(() => $el.focus())"></textarea></x-field>
                <div>
                    @if ($file)
                        <div class="fb-file"><x-icon name="paperclip" :size="15" /><asis-48>{{ $file->getClientOriginalName() }}</asis-48><span class="sp"></span><button type="button" class="icon-btn" wire:click="$set('file', null)" aria-label="Remove the file"><x-icon name="x" :size="14" /></button></div>
                    @else
                        <label class="fb-add" for="fbFile"><x-icon name="camera" :size="16" /><span>Add a screenshot: choose a file, or paste one with Ctrl+V</span><input id="fbFile" type="file" class="sr" wire:model="file" accept=".png,.jpg,.jpeg,.webp,.pdf"></label>
                    @endif
                    <div class="dx-up" wire:loading.flex wire:target="file"><span class="dx-spin"></span>Uploading the file</div>
                    @error('file')<p class="err" style="margin-top:6px">{{ $message }}</p>@enderror
                </div>
                <button type="submit" hidden></button>
            </form>
            <x-slot:foot><span class="muted sm">An administrator reads it.</span><span class="sp"></span><button type="button" class="btn" wire:click="close">Cancel</button><button type="button" class="btn btn-p" wire:click="send" wire:loading.attr="disabled" wire:target="send,file"><x-icon name="send" />Send</button></x-slot:foot>
        </x-modal>
    @endif
</div>
