<?php

namespace App\Livewire;

use App\Livewire\Concerns\Page;
use App\Models\AssistantMessage;
use App\Models\AssistantNote;
use App\Models\AssistantReview;
use App\Services\AskFeedback;
use App\Services\AskService;
use App\Services\AskSuggest;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** A chat with the built-in helper, in English, Azerbaijani or Russian. Open to every signed-in person. */
#[Layout('components.layouts.app')]
#[Title('Ask 48Source')]
class Ask extends Component
{
    use Page, WithPagination;

    public string $question = '';

    #[Url(except: 'chat')]
    public string $tab = 'chat';

    /** The answer being taught. */
    public array $d = [];

    public ?int $editId = null;

    /** The review being written: score, helpful, comment, corrected_answer. */
    public array $r = [];

    /** The answer being reviewed. */
    public ?int $reviewOf = null;

    /** Filters of the reviews tab: helped (yes, no, none), reviewed (yes, no), lang, kind. */
    #[Url(except: '')]
    public string $fHelp = '';

    #[Url(except: '')]
    public string $fDone = '';

    #[Url(except: '')]
    public string $fLang = '';

    #[Url(except: '')]
    public string $fKind = '';

    /** Shown as the side panel that opens on any page, not as the full page. */
    public bool $panel = false;

    public function mount(bool $panel = false): void
    {
        $this->panel = $panel;
        if ($panel || ! $this->me()->isAdmin()) {
            $this->tab = 'chat';
        }
    }

    public function placeholder(): string
    {
        return '<div class="ask-load"><span class="faint">Loading...</span></div>';
    }

    /** The page the person is looking at, asked from the side panel: what it is for, and what can be asked about it. */
    public function here(AskService $ask, AskSuggest $suggest, string $path): void
    {
        $path = mb_substr($path, 0, 300);
        $m = $ask->aboutPage($this->me(), $path);
        $lang = (string) $m->lang;
        if ($asks = $suggest->forPage($this->me(), $path, $lang)) {
            $m->update(['answer' => [...$m->answer, 'asks' => $asks, 'asksLabel' => $suggest->say('You can also ask', $lang)]]);
        }
        $this->dispatch('asked');
    }

    /** Text the person selected on a page: the questions that can be asked about it, to pick from. */
    public function about(AskSuggest $suggest, string $text, string $path): void
    {
        $me = $this->me();
        $text = trim(mb_substr($text, 0, 300));
        if ($text === '') {
            return;
        }
        $lang = in_array($me->locale, AskService::LANGS, true) ? $me->locale : 'en';
        $s = $suggest->forText($me, $text, mb_substr($path, 0, 300), $lang);
        $answer = ['lang' => $lang, 'kind' => 'talk', 'topic' => 'suggest:text', 'confident' => true, 'title' => $s['title'],
            'text' => [$suggest->say($s['asks'] ? 'Pick a question, or type your own.' : 'Nothing to suggest for this text. Ask in your own words.', $lang)],
            'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [], 'table' => null, 'ctx' => null, 'asks' => $s['asks']];
        AssistantMessage::create(['user_id' => $me->id, 'question' => '“'.mb_strimwidth(preg_replace('~\s+~u', ' ', $text), 0, 80, '…').'”', 'lang' => $lang,
            'kind' => 'talk', 'topic' => 'suggest:text', 'confident' => true, 'answer' => $answer]);
        $this->dispatch('asked');
    }

    public function updatedTab(): void
    {
        $this->tab = $this->me()->isAdmin() && in_array($this->tab, ['gaps', 'reviews', 'taught'], true) ? $this->tab : 'chat';
    }

    /** $path: the address of the page the chat was open on, so "here" and "this page" mean something. */
    public function send(AskService $ask, string $path = ''): void
    {
        $path = AskService::pathOf($path, (string) request()->headers->get('referer'), request()->getHost());
        if ($this->attempt(fn () => $ask->ask($this->me(), $this->question, $path))) {
            $this->question = '';
            $this->dispatch('asked');
        }
    }

    /** A suggested question was chosen. */
    public function pick(AskService $ask, string $question, string $path = ''): void
    {
        $this->question = $question;
        $this->send($ask, $path);
    }

    public function rate(int $id, bool $helpful): void
    {
        AssistantMessage::where('user_id', $this->me()->id)->whereKey($id)->update(['helpful' => $helpful]);
        app(AskFeedback::class)->refresh();
        $this->toast($helpful ? 'Thank you.' : 'Thank you. The administrator will see that this answer did not help.');
    }

    /**
     * A comment under an answer in the chat, and the answer it should have given: administrators, or everybody when that
     * is switched on. Somebody else's better answer waits for an administrator (teachFromUser) before the helper uses it.
     */
    public function comment(AskFeedback $fb, int $id, string $text, string $better = ''): void
    {
        $m = AssistantMessage::where('user_id', $this->me()->id)->findOrFail($id);
        $this->attempt(fn () => $fb->save($this->me(), $m, ['comment' => mb_substr($text, 0, 2000), 'corrected_answer' => mb_substr($better, 0, 4000), 'helpful' => $m->helpful]),
            trim($better) !== '' && ! $this->me()->isAdmin() ? 'Saved. Thank you. An administrator checks the answer you taught before the helper uses it.' : 'Saved. Thank you.');
    }

    /** The better answer a person wrote under an answer, checked by an administrator and taught from the teach form. */
    public function teachFromUser(AskService $ask, int $reviewId): void
    {
        abort_unless($this->me()->isAdmin(), 403);
        $rv = AssistantReview::with('message')->where('source', 'user')->findOrFail($reviewId);
        $this->teach(null, $rv->message->question);
        $this->d['answer_'.$ask->language($rv->message->question, $rv->message->lang)] = (string) $rv->corrected_answer;
    }

    public function updatedFHelp(): void
    {
        $this->resetPage();
    }

    public function updatedFDone(): void
    {
        $this->resetPage();
    }

    public function updatedFLang(): void
    {
        $this->resetPage();
    }

    public function updatedFKind(): void
    {
        $this->resetPage();
    }

    /** Review any answer, from the administrator's reviews tab. */
    public function review(int $id): void
    {
        abort_unless($this->me()->isAdmin(), 403);
        $m = AssistantMessage::findOrFail($id);
        $mine = AssistantReview::where('assistant_message_id', $m->id)->where('reviewer_id', $this->me()->id)->first();
        $this->reviewOf = $m->id;
        $this->r = ['score' => (string) ($mine?->score ?? ''), 'helpful' => $mine?->helpful === null ? '' : ($mine->helpful ? '1' : '0'),
            'comment' => (string) $mine?->comment, 'corrected_answer' => (string) $mine?->corrected_answer];
        $this->open('review');
    }

    public function saveReview(AskFeedback $fb): void
    {
        abort_unless($this->me()->isAdmin(), 403);
        $this->validate(['r.score' => 'nullable|in:1,2,3,4,5', 'r.helpful' => 'nullable|in:0,1', 'r.comment' => 'nullable|string|max:2000', 'r.corrected_answer' => 'nullable|string|max:4000'],
            [], ['r.score' => 'score', 'r.comment' => 'comment', 'r.corrected_answer' => 'better answer']);
        if ($this->attempt(fn () => $fb->save($this->me(), AssistantMessage::findOrFail($this->reviewOf), $this->r), 'Saved. The review goes into the feedback file.')) {
            $this->close();
        }
    }

    /** The better answer of a review becomes a taught answer, so the helper gives it from now on. */
    public function teachFromReview(AskService $ask): void
    {
        abort_unless($this->me()->isAdmin(), 403);
        $m = AssistantMessage::findOrFail($this->reviewOf);
        $better = trim((string) ($this->r['corrected_answer'] ?? ''));
        $this->teach(null, $m->question);
        $this->d['answer_'.$ask->language($m->question, $m->lang)] = $better;
    }

    public function clear(): void
    {
        AssistantMessage::where('user_id', $this->me()->id)->delete();
        $this->toast('The conversation is cleared.');
    }

    /** Teach an answer, optionally starting from a question nobody could answer. */
    public function teach(?int $id = null, string $from = ''): void
    {
        abort_unless($this->me()->isAdmin(), 403);
        $note = $id ? AssistantNote::findOrFail($id) : null;
        $this->editId = $note?->id;
        $this->d = ['keywords' => (string) $note?->keywords];
        foreach (AskService::LANGS as $l) {
            $this->d["question_$l"] = (string) $note?->{"question_$l"};
            $this->d["answer_$l"] = (string) $note?->{"answer_$l"};
        }
        if ($from !== '') {
            $this->d['question_'.app(AskService::class)->language($from, 'en')] = $from;
        }
        $this->open('teach');
    }

    public function saveNote(AskService $ask): void
    {
        if ($this->attempt(fn () => $ask->saveNote($this->me(), $this->d, $this->editId ? AssistantNote::findOrFail($this->editId) : null), 'Saved. The helper uses this answer from now on.')) {
            $this->tab = 'taught';
            $this->close();
        }
    }

    public function toggleNote(AskService $ask, int $id): void
    {
        $this->attempt(fn () => $ask->toggleNote($this->me(), AssistantNote::findOrFail($id)), 'Saved.');
    }

    public function deleteNote(AskService $ask, int $id): void
    {
        $this->attempt(fn () => $ask->deleteNote($this->me(), AssistantNote::findOrFail($id)), 'Deleted.');
    }

    /** Every person's answers, newest first, without names: the role is enough to judge an answer. */
    private function reviewRows()
    {
        $q = AssistantMessage::with(['user:id,role', 'reviews' => fn ($r) => $r->with('reviewer:id,role')->orderBy('id')])->latest('id');
        match ($this->fHelp) {
            'yes' => $q->where('helpful', true), 'no' => $q->where('helpful', false), 'none' => $q->whereNull('helpful'), default => null,
        };
        match ($this->fDone) {
            'yes' => $q->whereHas('reviews', fn ($r) => $r->where('source', 'admin')),
            'no' => $q->whereDoesntHave('reviews', fn ($r) => $r->where('source', 'admin')), default => null,
        };
        if (in_array($this->fLang, AskService::LANGS, true)) {
            $q->where('lang', $this->fLang);
        }
        if ($this->fKind === 'unsure') {
            $q->where('confident', false);
        } elseif ($this->fKind !== '') {
            $q->where('kind', $this->fKind);
        }

        return $q->paginate(20);
    }

    public function render(AskService $ask)
    {
        $me = $this->me();
        $admin = $me->isAdmin() && ! $this->panel;
        $locale = in_array($me->locale, AskService::LANGS, true) ? $me->locale : 'en';
        // What people asked without getting a good answer, without their names.
        $gaps = $admin && $this->tab === 'gaps' ? AssistantMessage::where(fn ($q) => $q->where('confident', false)->orWhere('helpful', false))->where('kind', '!=', 'record')
            ->selectRaw('question, lang, count(*) as asked, max(created_at) as last_at')->groupBy('question', 'lang')->orderByDesc('last_at')->limit(60)->get() : collect();

        $reviews = $admin && $this->tab === 'reviews' ? $this->reviewRows() : null;
        $messages = AssistantMessage::where('user_id', $me->id)->with(['reviews' => fn ($q) => $q->where('reviewer_id', $me->id)])->latest('id')->limit(30)->get()->reverse()->values();

        return view($this->panel ? 'livewire.ask-panel' : 'livewire.ask', [
            'messages' => $messages,
            'canComment' => $me->isAdmin() || (bool) config('services.assistant.user_comments'),
            'reviews' => $reviews,
            'starters' => $ask->starters($me, ['more' => []], $locale)['more'],
            'admin' => $admin, 'gaps' => $gaps,
            'notes' => $admin && $this->tab === 'taught' ? AssistantNote::latest('id')->get() : collect(),
            'tabs' => $admin ? ['chat' => ['Chat', null], 'gaps' => ['Without a good answer', AssistantMessage::where(fn ($q) => $q->where('confident', false)->orWhere('helpful', false))->where('kind', '!=', 'record')->distinct()->count('question')], 'reviews' => ['Review answers', AssistantMessage::where('kind', '!=', 'talk')->whereDoesntHave('reviews', fn ($q) => $q->where('source', 'admin'))->where(fn ($q) => $q->where('helpful', false)->orWhere('confident', false))->count()], 'taught' => ['Taught answers', AssistantNote::count()]] : [],
            'langs' => AssistantNote::LANGS,
        ]);
    }
}
