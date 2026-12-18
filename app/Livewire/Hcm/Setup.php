<?php

namespace App\Livewire\Hcm;

use App\Exceptions\BusinessRule;
use App\Livewire\Concerns\Page;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\TimeOffService;
use App\Support\Audit;
use App\Support\Setting;
use App\Support\WorkTime;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Workforce, settings: kinds of time off, the working week and the days nobody works. */
#[Layout('components.layouts.app')]
#[Title('Workforce settings')]
class Setup extends Component
{
    use Page;

    public ?int $typeId = null;

    public array $t = ['name' => '', 'days' => '', 'paid' => true, 'needs_approval' => true, 'carry' => '0', 'is_active' => true];

    public array $h = ['name' => '', 'from_on' => '', 'to_on' => ''];

    public string $prefix = 'E-';

    public function mount(): void
    {
        $this->need('users');
        $this->prefix = (string) (Setting::get('workforce.number_prefix', 'E-') ?? 'E-');
    }

    public function toggleDay(int $day): void
    {
        $this->need('users', 'A');
        $week = WorkTime::week();
        $week = in_array($day, $week, true) ? array_values(array_diff($week, [$day])) : array_merge($week, [$day]);
        if (! $week || $day < 1 || $day > 7) {
            $this->toast('At least one day has to be a working day.', 'alert');

            return;
        }
        sort($week);
        Setting::set('workforce.week', implode('', $week));
        Audit::log('Workforce', 'Changed the working week');
        $this->toast('Working week saved. Time off asked for from now on is counted with it.');
    }

    public function toggleStandIn(): void
    {
        $this->need('users', 'A');
        Setting::set('workforce.standin_required', TimeOffService::standInRequired() ? 0 : 1);
        Audit::log('Workforce', TimeOffService::standInRequired() ? 'Time off of an approver needs a stand-in' : 'Time off of an approver no longer needs a stand-in');
        $this->toast('Saved.');
    }

    public function savePrefix(): void
    {
        $this->need('users', 'A');
        $prefix = trim($this->prefix);
        if (! preg_match('~^[A-Za-z0-9\-_/]{0,8}$~', $prefix)) {
            $this->toast('Use up to 8 letters, digits or dashes.', 'alert');

            return;
        }
        Setting::set('workforce.number_prefix', $prefix);
        $this->toast('Saved. The next employee gets a number that starts with it.');
    }

    public function editType(?int $id = null): void
    {
        $this->need('users', 'A');
        $type = $id ? LeaveType::findOrFail($id) : null;
        $this->typeId = $type?->id;
        $this->t = ['name' => (string) $type?->name, 'days' => (string) $type?->days_per_year, 'paid' => $type ? $type->paid : true, 'needs_approval' => $type ? $type->needs_approval : true, 'carry' => (string) ($type?->carry_over_days ?? 0), 'is_active' => $type ? $type->is_active : true];
        $this->open('type');
    }

    public function saveType(): void
    {
        $this->need('users', 'A');
        if ($this->attempt(function () {
            $name = mb_substr(trim((string) $this->t['name']), 0, 60);
            if (mb_strlen($name) < 2) {
                throw new BusinessRule('Give the kind of time off a name.');
            }
            if (LeaveType::where('name', $name)->when($this->typeId, fn ($q) => $q->where('id', '!=', $this->typeId))->exists()) {
                throw new BusinessRule('A kind of time off with this name already exists.');
            }
            $days = trim((string) $this->t['days']) === '' ? null : (int) $this->t['days'];
            if ($days !== null && ($days < 1 || $days > 366)) {
                throw new BusinessRule('Days a year is a number from 1 to 366, or empty for no limit.');
            }
            $data = ['name' => $name, 'days_per_year' => $days, 'paid' => (bool) $this->t['paid'], 'needs_approval' => (bool) $this->t['needs_approval'], 'carry_over_days' => $days === null ? 0 : max(0, min($days, (int) $this->t['carry'])), 'is_active' => (bool) $this->t['is_active']];
            if ($this->typeId) {
                LeaveType::findOrFail($this->typeId)->update($data);
            } else {
                $code = substr(Str::slug($name, ''), 0, 8) ?: 'kind';
                for ($i = 0, $try = $code; LeaveType::where('code', $try)->exists(); $try = $code.(++$i)) {
                }
                LeaveType::create($data + ['code' => $try]);
            }
            Audit::log('Workforce', 'Saved the kind of time off '.$name);
        }, 'Saved.')) {
            $this->close();
        }
    }

    public function removeType(): void
    {
        $this->need('users', 'D');
        if ($this->typeId && $this->attempt(function () {
            $type = LeaveType::findOrFail($this->typeId);
            if (LeaveRequest::where('leave_type_id', $type->id)->exists()) {
                throw new BusinessRule('Time off of this kind exists. Switch the kind off instead of deleting it.');
            }
            Audit::log('Workforce', 'Deleted the kind of time off '.$type->name);
            $type->delete();
        }, 'Deleted.')) {
            $this->close();
        }
    }

    public function startHoliday(): void
    {
        $this->need('users', 'A');
        $this->h = ['name' => '', 'from_on' => '', 'to_on' => ''];
        $this->open('holiday');
    }

    public function saveHoliday(): void
    {
        $this->need('users', 'A');
        if ($this->attempt(function () {
            $name = mb_substr(trim((string) $this->h['name']), 0, 80);
            $from = strtotime((string) $this->h['from_on']);
            $to = strtotime((string) ($this->h['to_on'] ?: $this->h['from_on']));
            if (mb_strlen($name) < 2) {
                throw new BusinessRule('Give the day a name.');
            }
            if (! $from || ! $to || $to < $from || $to - $from > 31 * 86400) {
                throw new BusinessRule('Give the first and the last day. The last day cannot be before the first.');
            }
            Holiday::create(['name' => $name, 'from_on' => date('Y-m-d', $from), 'to_on' => date('Y-m-d', $to)]);
            Audit::log('Workforce', 'Added a day nobody works: '.$name);
        }, 'Saved.')) {
            $this->close();
        }
    }

    public function removeHoliday(int $id): void
    {
        $this->need('users', 'D');
        Holiday::findOrFail($id)->delete();
        $this->toast('Removed.');
    }

    public function render()
    {
        $this->need('users');

        return view('livewire.hcm.setup', [
            'types' => LeaveType::orderBy('id')->get(), 'week' => WorkTime::week(), 'standIn' => TimeOffService::standInRequired(),
            'holidays' => Holiday::whereDate('to_on', '>=', today()->startOfYear())->orderBy('from_on')->get(), 'may' => $this->me()->allowed('users', 'A'),
        ]);
    }
}
