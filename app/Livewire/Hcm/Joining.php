<?php

namespace App\Livewire\Hcm;

use App\Livewire\Concerns\Page;
use App\Models\ChecklistItem;
use App\Models\Employee;
use App\Services\ChecklistService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Workforce, joining and leaving: a checklist for each person who starts or leaves. */
#[Layout('components.layouts.app')]
#[Title('Joining & leaving')]
class Joining extends Component
{
    use Page;

    public string $kind = 'joining';

    /** The steps people tick, as they are being edited: [text, owner, days]. */
    public array $steps = [];

    public function mount(): void
    {
        $this->need('users');
    }

    public function tick(int $id, ChecklistService $lists): void
    {
        $this->need('users', 'E');
        $this->attempt(fn () => $lists->toggle($this->me(), ChecklistItem::findOrFail($id)));
    }

    public function start(int $employeeId, ChecklistService $lists): void
    {
        $this->need('users', 'E');
        $lists->start($this->me(), Employee::findOrFail($employeeId), 'joining');
        $this->toast('The joining checklist was started.');
    }

    public function editSteps(string $kind, ChecklistService $lists): void
    {
        $this->need('users', 'A');
        $this->kind = $kind === 'leaving' ? 'leaving' : 'joining';
        $this->steps = array_map(fn ($s) => ['text' => $s[0], 'owner' => $s[1], 'days' => (string) $s[2]], $lists->steps($this->kind));
        $this->open('steps');
    }

    public function addStep(): void
    {
        if (count($this->steps) < 20) {
            $this->steps[] = ['text' => '', 'owner' => 'hr', 'days' => '0'];
        }
    }

    public function dropStep(int $i): void
    {
        unset($this->steps[$i]);
        $this->steps = array_values($this->steps);
    }

    public function saveSteps(ChecklistService $lists): void
    {
        $this->need('users', 'A');
        if ($this->attempt(fn () => $lists->saveSteps($this->kind, array_map(fn ($s) => [(string) ($s['text'] ?? ''), (string) ($s['owner'] ?? 'hr'), (int) ($s['days'] ?? 0)], $this->steps)), 'The checklist was saved. It is used for the next person.')) {
            $this->close();
        }
    }

    public function render(ChecklistService $lists)
    {
        $this->need('users');

        return view('livewire.hcm.joining', [
            'joining' => $lists->open('joining'), 'leaving' => $lists->open('leaving'),
            'soon' => Employee::where('status', '!=', 'left')->whereDate('join_date', '>=', today()->subDays(14))->whereDoesntHave('checklists', fn ($q) => $q->where('kind', 'joining'))->orderBy('join_date')->limit(8)->get(),
        ]);
    }
}
