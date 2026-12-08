<?php

namespace App\Livewire;

use App\Livewire\Concerns\Page;
use App\Livewire\Concerns\WithTable;
use App\Models\Feedback;
use App\Support\Audit;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** The feedback people sent with a double click, for administrators. */
#[Layout('components.layouts.app')]
#[Title('Feedback')]
class FeedbackInbox extends Component
{
    use Page, WithTable;

    public ?int $openId = null;

    public string $note = '';

    public function mount(): void
    {
        $this->need('system');
    }

    protected function sortable(): array
    {
        return ['created_at', 'kind', 'status'];
    }

    public function show(int $id): void
    {
        $fb = Feedback::findOrFail($id);
        $this->openId = $id;
        $this->note = (string) $fb->admin_note;
        if ($fb->status === 'new' && $this->me()->allowed('system', 'E')) {
            $fb->update(['status' => 'seen', 'handled_by' => $this->me()->id, 'handled_at' => now()]);
        }
        $this->open('feedback');
    }

    public function mark(int $id, string $status): void
    {
        $this->need('system', 'E');
        if (! isset(Feedback::STATUSES[$status])) {
            return;
        }
        $this->validate(['note' => 'nullable|string|max:2000']);
        Feedback::findOrFail($id)->update(['status' => $status, 'admin_note' => trim($this->note) ?: null, 'handled_by' => $this->me()->id, 'handled_at' => now()]);
        Audit::log('System', 'Feedback #'.$id.' marked as '.mb_strtolower(Feedback::STATUSES[$status]));
        $this->toast(['new' => 'Moved back to new.', 'seen' => 'Saved.', 'done' => 'Marked as done.'][$status]);
    }

    public function render()
    {
        $base = fn () => Feedback::query()->when($this->q !== '', fn ($w) => $w->where(fn ($x) => $x->where('message', 'like', "%{$this->q}%")->orWhere('url', 'like', "%{$this->q}%")->orWhere('page_title', 'like', "%{$this->q}%")));
        $rows = $base()->with('user')->when(isset(Feedback::STATUSES[$this->status]), fn ($w) => $w->where('status', $this->status))
            ->orderBy($this->sortCol('created_at'), $this->sortDir())->orderByDesc('id')->paginate($this->perPage());

        return view('livewire.feedback-inbox', ['rows' => $rows, 'all' => Feedback::count(),
            'counts' => $base()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'current' => $this->modal === 'feedback' ? Feedback::with(['user', 'handler'])->find($this->openId) : null]);
    }
}
