<?php

namespace App\Livewire\Hcm;

use App\Livewire\Concerns\Page;
use App\Models\ApprovalDelegation;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\TimeOffService;
use App\Services\WorkforceService;
use App\Support\Money;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Workforce, positions and authority: the approval limit of each position, and who stands in for whom. */
#[Layout('components.layouts.app')]
#[Title('Positions & authority')]
class Positions extends Component
{
    use Page;

    public ?int $posId = null;

    public array $p = ['name' => '', 'grade' => '', 'limit' => '', 'no_limit' => false, 'role_id' => ''];

    public array $sin = ['user_id' => '', 'delegate_id' => '', 'starts_on' => '', 'ends_on' => '', 'reason' => ''];

    public function mount(): void
    {
        $this->need('users');
    }

    public function editPosition(?int $id = null): void
    {
        $this->need('users', 'A');
        $pos = $id ? Position::findOrFail($id) : null;
        $this->posId = $pos?->id;
        $this->p = ['name' => (string) $pos?->name, 'grade' => (string) $pos?->grade, 'limit' => $pos && $pos->approval_limit_cents !== null ? Money::input($pos->approval_limit_cents) : '', 'no_limit' => (bool) $pos?->no_limit, 'role_id' => (string) ($pos?->role_id ?? '')];
        $this->open('position');
    }

    public function savePosition(WorkforceService $svc): void
    {
        $this->need('users', 'A');
        if ($this->attempt(fn () => $svc->savePosition($this->me(), $this->p, $this->posId ? Position::findOrFail($this->posId) : null), 'Position saved.')) {
            $this->close();
        }
    }

    public function removePosition(WorkforceService $svc): void
    {
        $this->need('users', 'D');
        if ($this->posId && $this->attempt(fn () => $svc->removePosition(Position::findOrFail($this->posId)), 'Position deleted.')) {
            $this->close();
        }
    }

    public function startStandIn(?int $userId = null, ?string $until = null): void
    {
        $this->need('users', 'E');
        $this->sin = ['user_id' => (string) ($userId ?: ''), 'delegate_id' => '', 'starts_on' => today()->toDateString(), 'ends_on' => $until && strtotime($until) ? date('Y-m-d', strtotime($until)) : today()->addDays(4)->toDateString(), 'reason' => ''];
        $this->open('standin');
    }

    public function saveStandIn(ApprovalService $approvals): void
    {
        $this->need('users', 'E');
        if ($this->attempt(function () use ($approvals) {
            if ($this->sin['user_id'] === '') {
                throw new \App\Exceptions\BusinessRule('Choose the person who is away.');
            }
            $approvals->saveDelegation($this->me(), $this->sin);
        }, 'The stand-in was saved.')) {
            $this->close();
        }
    }

    public function removeStandIn(int $id, ApprovalService $approvals): void
    {
        $this->need('users', 'E');
        $this->attempt(fn () => $approvals->removeDelegation($this->me(), ApprovalDelegation::findOrFail($id)), 'The stand-in was removed.');
    }

    public function render(TimeOffService $time)
    {
        $this->need('users');
        $counts = Employee::where('status', '!=', 'left')->selectRaw('position_id, count(*) as n')->groupBy('position_id')->pluck('n', 'position_id');
        $sourcing = $this->modal === 'standin' ? app(\App\Services\PeoplePicker::class)->labels(app(\App\Services\PeoplePicker::class)->ofCompany()) : collect();

        return view('livewire.hcm.positions', [
            'positions' => Position::with('role')->orderByDesc('grade')->orderBy('name')->get(), 'counts' => $counts,
            'roles' => $this->modal === 'position' ? \App\Models\Role::where('base', 'buyer')->orderBy('name')->pluck('name', 'id') : collect(),
            'own' => Employee::where('status', '!=', 'left')->whereNotNull('approval_limit_cents')->count(), 'without' => (int) ($counts[''] ?? $counts[null] ?? Employee::where('status', '!=', 'left')->whereNull('position_id')->count()),
            'standIns' => ApprovalDelegation::with(['user', 'delegate'])->whereDate('ends_on', '>=', today())->orderBy('starts_on')->limit(40)->get(),
            'unattended' => $time->unattended(), 'people' => $sourcing,
        ]);
    }
}
