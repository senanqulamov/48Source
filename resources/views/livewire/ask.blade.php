<div>
    <x-ph title="Ask 48Source" desc="Ask in English, Azerbaijani or Russian. The helper answers in the language of your question, from the handbook and from the records you can see." :crumbs="[['Ask 48Source']]">
        @if ($messages->isNotEmpty() && $tab === 'chat')<button type="button" class="btn" x-data x-on:click="$dispatch('ask-clear')"><x-icon name="compose" />New chat</button>@endif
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
                        <li>Who made, approved, received or delivered a document, and when</li>
                        <li>Figures for one person or one supplier</li>
                        <li>Select text on any page and press Ask about this</li>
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
    @elseif ($tab === 'reviews')
        <section class="card" style="margin-bottom:16px"><div class="toolbar" style="border-bottom:0;align-items:flex-end;flex-wrap:wrap">
            <div class="field" style="width:170px"><label for="rvH">Did it help?</label><select id="rvH" class="select" wire:model.live="fHelp"><option value="">Any</option><option value="no">Not helpful</option><option value="yes">Helpful</option><option value="none">Not rated</option></select></div>
            <div class="field" style="width:170px"><label for="rvD">Your review</label><select id="rvD" class="select" wire:model.live="fDone"><option value="">Any</option><option value="no">Not reviewed yet</option><option value="yes">Reviewed</option></select></div>
            <div class="field" style="width:150px"><label for="rvL">Language</label><select id="rvL" class="select" wire:model.live="fLang"><option value="">Any</option>@foreach ($langs as $code => $name)<option value="{{ $code }}">{{ $name }}</option>@endforeach</select></div>
            <div class="field" style="width:190px"><label for="rvK">Answer</label><select id="rvK" class="select" wire:model.live="fKind"><option value="">All answers</option><option value="unsure">Not sure</option><option value="data">Figures</option><option value="record">Documents</option><option value="model">Language model</option><option value="talk">Small talk</option></select></div>
            <span class="sp"></span><p class="faint xs" style="max-width:340px">Reviews are saved with the answer and exported for training with <span class="mono">php artisan assistant:export-feedback</span>. People are shown by role only.</p>
        </div></section>
        @if ($reviews->isEmpty())<x-card><x-empty icon="check" title="Nothing to review" text="Answers people got from the helper are listed here, newest first." /></x-card>
        @else
            <x-card :flush="true"><div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Question and answer</th><th class="hide-sm">Asked by</th><th>Helped</th><th>Review</th><th style="width:110px"></th></tr></thead><tbody>
                @foreach ($reviews as $m)
                    @php $mine = $m->reviews->firstWhere('source', 'admin'); $route = $m->answer['route'] ?? null; @endphp
                    <tr wire:key="rv-{{ $m->id }}"><td class="tmain"><asis-48><div class="t1">{{ $m->question }}</div><div class="cl-body ask-rv-a">{{ \Illuminate\Support\Str::limit($m->plain(), 260) }}</div>
                            <div class="faint xs"><span class="tag">{{ strtoupper($m->lang) }}</span> {{ $m->kind }}@if ($m->topic) · <span class="mono">{{ $m->topic }}</span>@endif @if ($route) · {{ $route }}@endif @unless ($m->confident) · not sure @endunless · {{ $m->created_at->format('j M Y H:i') }}</div>
                            @foreach ($m->reviews->where('source', 'user') as $u)@if ($u->comment)<div class="ask-rv-c"><span class="faint xs">Comment from the person</span> {{ $u->comment }}</div>@endif @if ($u->corrected_answer)<div class="ask-rv-c"><span class="faint xs">Answer the person taught (not used until an administrator teaches it)</span> <span class="cl-body">{{ $u->corrected_answer }}</span> <button type="button" class="link xs" wire:click="teachFromUser({{ $u->id }})">Teach this answer</button></div>@endif @endforeach</asis-48></td>
                        <td class="hide-sm">{{ \App\Support\Perm::ROLES[$m->user?->role] ?? $m->user?->role }}</td>
                        <td>@if ($m->helpful === null)<span class="faint">-</span>@else<x-badge :status="$m->helpful ? 'ok' : 'bad'" :label="$m->helpful ? 'Yes' : 'No'" />@endif</td>
                        <td>@if ($mine)<div class="ask-rv-s">@if ($mine->score)<span class="mono">{{ $mine->score }}/5</span>@endif @if ($mine->comment)<span class="cl-body">{{ \Illuminate\Support\Str::limit($mine->comment, 120) }}</span>@endif @if ($mine->corrected_answer)<span class="tag">Better answer given</span>@endif</div>@else<span class="faint">Not reviewed</span>@endif</td>
                        <td class="num"><button type="button" class="btn btn-sm" wire:click="review({{ $m->id }})">{{ $mine ? 'Edit review' : 'Review' }}</button></td></tr>
                @endforeach
            </tbody></table></div>
            <div class="dt-foot"><span class="muted sm">{{ $reviews->total() }} in total</span><span class="sp"></span>{{ $reviews->links('livewire.simple-pager') }}</div></x-card>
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

    @if ($modal === 'review' && $reviewOf)
        @php $rm = \App\Models\AssistantMessage::with('user:id,role')->find($reviewOf); @endphp
        <x-modal title="Review an answer" :wide="true">
            <div class="ask-rv-q"><div class="lbl">Question</div><p>{{ $rm->question }}</p><div class="lbl">Answer the helper gave</div><pre class="ask-rv-pre">{{ $rm->plain() }}</pre>
                <p class="faint xs">{{ \App\Support\Perm::ROLES[$rm->user?->role] ?? $rm->user?->role }} · {{ strtoupper($rm->lang) }} · {{ $rm->kind }}@if ($rm->topic) · {{ $rm->topic }}@endif · @if ($rm->helpful === null) not rated @else {{ $rm->helpful ? 'marked helpful' : 'marked not helpful' }} @endif</p></div>
            <form class="stack" wire:submit="saveReview" id="rvForm" novalidate>
                <div class="fin-two">
                    <x-field label="Score" for="rvS" :opt="true" help="1 wrong or harmful, 3 partly right, 5 exactly right."><select id="rvS" class="select" wire:model="r.score"><option value="">No score</option>@for ($i = 5; $i >= 1; $i--)<option value="{{ $i }}">{{ $i }}</option>@endfor</select></x-field>
                    <x-field label="Did it answer the question?" for="rvHp" :opt="true"><select id="rvHp" class="select" wire:model="r.helpful"><option value="">Not said</option><option value="1">Yes</option><option value="0">No</option></select></x-field>
                </div>
                <x-field label="Comment" for="rvC" :opt="true" help="What was right or wrong: a wrong figure, the wrong topic, missing steps, the tone."><textarea id="rvC" class="textarea" rows="3" maxlength="2000" wire:model="r.comment"></textarea></x-field>
                <x-field label="The answer it should have given" for="rvB" :opt="true" help="Kept with the review for training. Use Teach this answer to make the helper give it from now on."><textarea id="rvB" class="textarea" rows="5" maxlength="4000" wire:model="r.corrected_answer"></textarea></x-field>
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="teachFromReview">Teach this answer</button><span class="sp"></span><button type="button" class="btn" x-on:click="bye()">Cancel</button><button type="submit" form="rvForm" class="btn btn-p">Save review</button></x-slot:foot>
        </x-modal>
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
