<?php

namespace App\Livewire\Hcm;

use App\Livewire\Concerns\Page;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\TimeOffService;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Workforce, time off: requests that wait, and a calendar of who is away. */
#[Layout('components.layouts.app')]
#[Title('Time off')]
class TimeOff extends Component
{
    use Page;

    /** The first day the calendar shows (Y-m-d); empty means the week of today or this month. */
    #[Url(except: '')]
    public string $from = '';

    /** "weeks": four weeks from a Monday; "month": one calendar month. */
    #[Url(except: 'weeks')]
    public string $view = 'weeks';

    #[Url(except: '')]
    public string $dept = '';

    /** The stand-in chosen for each waiting request: request id => user id. */
    public array $standIn = [];

    public ?int $declineId = null;

    public string $note = '';

    public array $lv = ['employee_id' => '', 'type_id' => '', 'from_on' => '', 'to_on' => '', 'note' => ''];

    public function mount(): void
    {
        $this->need('users');
    }

    private function start(): Carbon
    {
        $day = $this->from !== '' && strtotime($this->from) ? Carbon::parse($this->from) : today();

        return $this->view === 'month' ? $day->startOfMonth() : $day->startOfWeek(Carbon::MONDAY);
    }

    private function span(): int
    {
        return $this->view === 'month' ? $this->start()->daysInMonth : 28;
    }

    public function move(int $by): void
    {
        $start = $this->start();
        $this->from = ($this->view === 'month' ? $start->addMonthsNoOverflow($by < 0 ? -1 : 1) : $start->addDays($by < 0 ? -14 : 14))->toDateString();
    }

    public function now(): void
    {
        $this->from = '';
    }

    public function setView(string $view): void
    {
        $this->view = $view === 'month' ? 'month' : 'weeks';
    }

    public function approve(int $id, TimeOffService $time): void
    {
        $this->need('users', 'E');
        $this->attempt(fn () => $time->decide($this->me(), LeaveRequest::findOrFail($id), true, null, ((int) ($this->standIn[$id] ?? 0)) ?: null), 'Time off approved.');
    }

    public function askDecline(int $id): void
    {
        $this->need('users', 'E');
        $this->declineId = $id;
        $this->note = '';
        $this->open('decline');
    }

    public function decline(TimeOffService $time): void
    {
        $this->need('users', 'E');
        if ($this->declineId && $this->attempt(fn () => $time->decide($this->me(), LeaveRequest::findOrFail($this->declineId), false, $this->note), 'Time off declined.')) {
            $this->close();
        }
    }

    public function startAdd(TimeOffService $time): void
    {
        $this->need('users', 'E');
        $this->lv = ['employee_id' => '', 'type_id' => (string) ($time->types()->first()?->id ?? ''), 'from_on' => today()->toDateString(), 'to_on' => today()->toDateString(), 'note' => ''];
        $this->open('add');
    }

    public function add(TimeOffService $time): void
    {
        $this->need('users', 'E');
        if ($this->attempt(function () use ($time) {
            $e = Employee::find((int) $this->lv['employee_id']);
            if (! $e) {
                throw new \App\Exceptions\BusinessRule('Choose the person.');
            }
            $time->request($this->me(), $e, $this->lv);
        }, 'Time off saved.')) {
            $this->close();
        }
    }

    public function render(TimeOffService $time)
    {
        $this->need('users');
        $f = $time->figures();
        $waiting = LeaveRequest::with(['employee.manager', 'employee.user', 'type'])->where('status', 'pending')->orderBy('created_at')->limit(30)->get();
        $start = $this->start();
        $span = $this->span();
        $end = $start->copy()->addDays($span - 1);

        return view('livewire.hcm.time-off', [
            'f' => $f, 'head' => Employee::where('status', '!=', 'left')->count(), 'waiting' => $waiting, 'insight' => $waiting->mapWithKeys(fn ($r) => [$r->id => $time->insight($r)]),
            'cal' => $time->calendar($start, $span, ((int) $this->dept) ?: null),
            'title' => $this->view === 'month' ? $start->format('F Y') : $start->format('j M').' - '.$end->format('j M Y'),
            'departments' => Department::orderBy('name')->pluck('name', 'id'),
            'delegates' => $waiting->isNotEmpty() ? User::whereIn('role', ['admin', 'buyer'])->where('status', 'active')->orderBy('name')->pluck('name', 'id') : collect(),
            'employees' => $this->modal === 'add' ? Employee::where('status', '!=', 'left')->orderBy('name')->limit(1000)->get(['id', 'name', 'position']) : collect(),
            'types' => $this->modal === 'add' ? $time->types() : collect(),
        ]);
    }
}
