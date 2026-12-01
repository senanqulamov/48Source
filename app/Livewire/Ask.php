<?php

namespace App\Livewire;

use App\Livewire\Concerns\Page;
use App\Models\AssistantMessage;
use App\Models\AssistantNote;
use App\Services\AskService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** A chat with the built-in helper, in English, Azerbaijani or Russian. Open to every signed-in person. */
#[Layout('components.layouts.app')]
#[Title('Ask 48Source')]
class Ask extends Component
{
    use Page;

    public string $question = '';

    #[Url(except: 'chat')]
    public string $tab = 'chat';

    /** The answer being taught. */
    public array $d = [];

    public ?int $editId = null;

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

    /** The page the person is looking at, asked from the side panel. */
    public function here(AskService $ask, string $path): void
    {
        $ask->aboutPage($this->me(), mb_substr($path, 0, 300));
        $this->dispatch('asked');
    }

    public function updatedTab(): void
    {
        $this->tab = $this->me()->isAdmin() && in_array($this->tab, ['gaps', 'taught'], true) ? $this->tab : 'chat';
    }

    public function send(AskService $ask): void
    {
        if ($this->attempt(fn () => $ask->ask($this->me(), $this->question))) {
            $this->question = '';
            $this->dispatch('asked');
        }
    }

    /** A suggested question was chosen. */
    public function pick(AskService $ask, string $question): void
    {
        $this->question = $question;
        $this->send($ask);
    }

    public function rate(int $id, bool $helpful): void
    {
        AssistantMessage::where('user_id', $this->me()->id)->whereKey($id)->update(['helpful' => $helpful]);
        $this->toast($helpful ? 'Thank you.' : 'Thank you. The administrator will see that this answer did not help.');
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

    public function render(AskService $ask)
    {
        $me = $this->me();
        $admin = $me->isAdmin() && ! $this->panel;
        $locale = in_array($me->locale, AskService::LANGS, true) ? $me->locale : 'en';
        // What people asked without getting a good answer, without their names.
        $gaps = $admin && $this->tab === 'gaps' ? AssistantMessage::where(fn ($q) => $q->where('confident', false)->orWhere('helpful', false))->where('kind', '!=', 'record')
            ->selectRaw('question, lang, count(*) as asked, max(created_at) as last_at')->groupBy('question', 'lang')->orderByDesc('last_at')->limit(60)->get() : collect();

        return view($this->panel ? 'livewire.ask-panel' : 'livewire.ask', [
            'messages' => AssistantMessage::where('user_id', $me->id)->latest('id')->limit(30)->get()->reverse()->values(),
            'starters' => $ask->starters($me, ['more' => []], $locale)['more'],
            'admin' => $admin, 'gaps' => $gaps,
            'notes' => $admin && $this->tab === 'taught' ? AssistantNote::latest('id')->get() : collect(),
            'tabs' => $admin ? ['chat' => ['Chat', null], 'gaps' => ['Without a good answer', AssistantMessage::where(fn ($q) => $q->where('confident', false)->orWhere('helpful', false))->where('kind', '!=', 'record')->distinct()->count('question')], 'taught' => ['Taught answers', AssistantNote::count()]] : [],
            'langs' => AssistantNote::LANGS,
        ]);
    }
}
