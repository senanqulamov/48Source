<div>
    <x-ph title="Ask 48Source" desc="Ask in English, Azerbaijani or Russian. The helper answers in the language of your question, from the handbook and from the records you can see." :crumbs="[['Ask 48Source']]">
        @if ($messages->isNotEmpty() && $tab === 'chat')<button type="button" class="btn" wire:click="clear" wire:confirm="Clear this conversation?"><x-icon name="trash" />Clear conversation</button>@endif
        @if ($admin)<button type="button" class="btn btn-p" wire:click="teach"><x-icon name="plus" />Teach an answer</button>@endif
    </x-ph>
    @if ($tabs)<x-tabs :tabs="$tabs" :on="$tab" model="tab" />@endif

    @if ($tab === 'chat')
        <div class="ask-wrap">
            @include('livewire.partials.ask-chat')
            <div class="stack">
                <x-card title="What you can ask">
                    <ul class="ask-points">
                        <li>Figures from your records: spend, unpaid invoices, late orders, contracts, budgets, prices paid</li>
                        <li>How to do something, step by step</li>
                        <li>What a status or a term means</li>
                        <li>Where a document is, by its number</li>
                        <li>How many documents are in a status</li>
                        <li>What is waiting for you</li>
                    </ul>
                </x-card>
                @if (app(\App\Services\AskModel::class)->on())
                    <x-note kind="info">Answers are written by a language model your administrator connected. Your question and the figures needed to answer it are sent to that service. It can only read what you are allowed to see, and it changes nothing. Check important figures on the page itself.</x-note>
                @else
                    <x-note kind="info">The helper is not an AI model. It runs inside 48Source and nothing you type is sent anywhere else. Questions are kept so an administrator can see what it could not answer, without your name.</x-note>
                @endif
            </div>
        </div>
    @elseif ($tab === 'gaps')
        @if ($gaps->isEmpty())<x-card><x-empty icon="check" title="No open questions" text="Questions the helper was not sure about, or that people marked as not helpful, are listed here." /></x-card>
        @else
            <x-card :flush="true"><div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Question</th><th>Language</th><th class="num">Asked</th><th class="hide-sm">Last time</th><th style="width:150px"></th></tr></thead><tbody>
                @foreach ($gaps as $i => $g)
                    <tr wire:key="g-{{ $i }}"><td class="tmain"><asis-48 class="t1">{{ $g->question }}</asis-48></td><td><span class="tag">{{ strtoupper($g->lang) }}</span></td><td class="num mono">{{ $g->asked }}</td><td class="hide-sm muted">{{ \Illuminate\Support\Carbon::parse($g->last_at)->format('j M Y H:i') }}</td>
                        <td class="num"><button type="button" class="btn btn-sm" wire:click="teach(null, @js($g->question))">Teach the answer</button></td></tr>
                @endforeach
            </tbody></table></div></x-card>
        @endif
    @else
        @if ($notes->isEmpty())<x-card><x-empty icon="star" title="Nothing taught yet" text="Write a question and its answer in one or more languages. The helper then answers it for everybody."><button type="button" class="btn btn-p" wire:click="teach">Teach an answer</button></x-empty></x-card>
        @else
            <x-card :flush="true"><div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Question and answer</th><th>Languages</th><th>Status</th><th style="width:210px"></th></tr></thead><tbody>
                @foreach ($notes as $n)
                    @php $l = $n->langs()[0] ?? 'en'; @endphp
                    <tr wire:key="n-{{ $n->id }}" @class(['off' => ! $n->is_active])><td class="tmain"><asis-48><div class="t1">{{ $n->{"question_$l"} }}</div><div class="cl-body">{{ $n->{"answer_$l"} }}</div></asis-48></td>
                        <td>@foreach ($n->langs() as $code)<span class="tag">{{ strtoupper($code) }}</span> @endforeach</td>
                        <td><x-badge :status="$n->is_active ? 'ok' : 'mute'" :label="$n->is_active ? 'In use' : 'Switched off'" /></td>
                        <td class="num" style="white-space:nowrap"><span style="display:inline-flex;gap:6px;align-items:center"><button type="button" class="btn btn-sm" wire:click="teach({{ $n->id }})">Edit</button><button type="button" class="btn btn-sm" wire:click="toggleNote({{ $n->id }})">{{ $n->is_active ? 'Switch off' : 'Switch on' }}</button><button type="button" class="icon-btn" wire:click="deleteNote({{ $n->id }})" wire:confirm="Delete this answer?" aria-label="Delete answer" title="Delete"><x-icon name="trash" :size="15" /></button></span></td></tr>
                @endforeach
            </tbody></table></div></x-card>
        @endif
    @endif

    @if ($modal === 'teach')
        <x-modal :title="$editId ? 'Edit a taught answer' : 'Teach an answer'" :wide="true">
            <p class="muted" style="margin-bottom:12px">Write the question the way people ask it, and the answer. Fill in every language your people use: a question is answered from the text in its own language.</p>
            <form class="stack" wire:submit="saveNote" id="tnForm" novalidate>
                @foreach ($langs as $code => $name)
                    <fieldset class="ask-lang"><legend><asis-48>{{ $name }}</asis-48></legend>
                        <x-field label="Question" :for="'tnQ' . $code"><input id="tnQ{{ $code }}" class="input" wire:model="d.question_{{ $code }}" maxlength="300"></x-field>
                        <x-field label="Answer" :for="'tnA' . $code"><textarea id="tnA{{ $code }}" class="textarea" rows="3" wire:model="d.answer_{{ $code }}"></textarea></x-field>
                    </fieldset>
                @endforeach
                <x-field label="Other words people use" for="tnK" :opt="true" help="Words in any language that should also lead to this answer."><input id="tnK" class="input" wire:model="d.keywords" maxlength="300"></x-field>
            </form>
            <x-slot:foot><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="submit" form="tnForm" class="btn btn-p">Save</button></x-slot:foot>
        </x-modal>
    @endif
</div>
