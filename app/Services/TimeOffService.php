<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\ApprovalDelegation;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Support\Audit;
use App\Support\Notifier;
use App\Support\Setting;
use App\Support\WorkTime;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Time off: asking, deciding, what is left of the year, who is away, and what an absence means for approvals. */
class TimeOffService
{
    /** Areas where "Approve" makes a person an approver of documents. */
    private const APPROVES = ['orders', 'invoices', 'contracts', 'requisitions'];

    public function types(bool $activeOnly = true): Collection
    {
        return LeaveType::when($activeOnly, fn ($q) => $q->where('is_active', true))->orderBy('id')->get();
    }

    public static function standInRequired(): bool
    {
        return Setting::int('workforce.standin_required', 1) === 1;
    }

    private function used(Employee $e, LeaveType $t, int $year, array $statuses, ?string $op = null): int
    {
        return (int) LeaveRequest::where('employee_id', $e->id)->where('leave_type_id', $t->id)->whereIn('status', $statuses)
            ->whereBetween('from_on', ["{$year}-01-01", "{$year}-12-31"])->when($op, fn ($q) => $q->whereDate('from_on', $op, today()))->sum('days');
    }

    /**
     * What a person has of one kind of time off in a year, in working days.
     *
     * @return array{entitled:?int,carried:int,taken:int,booked:int,waiting:int,left:?int}
     */
    public function balance(Employee $e, LeaveType $t, ?int $year = null): array
    {
        $year ??= (int) today()->year;
        $carried = 0;
        if ($t->days_per_year !== null && $t->carry_over_days > 0 && $e->join_date && $e->join_date->year < $year) {
            $carried = min($t->carry_over_days, max(0, $t->days_per_year - $this->used($e, $t, $year - 1, ['approved'])));
        }
        $taken = $this->used($e, $t, $year, ['approved'], '<=');
        $booked = $this->used($e, $t, $year, ['approved'], '>');
        $entitled = $t->days_per_year !== null ? $t->days_per_year + $carried : null;

        return ['entitled' => $entitled, 'carried' => $carried, 'taken' => $taken, 'booked' => $booked, 'waiting' => $this->used($e, $t, $year, ['pending']), 'left' => $entitled !== null ? $entitled - $taken - $booked : null];
    }

    /** @return array<int, array{type:LeaveType}+array<string, mixed>> */
    public function balances(Employee $e): array
    {
        return $this->types()->map(fn (LeaveType $t) => ['type' => $t] + $this->balance($e, $t))->all();
    }

    /** @param array{type_id?:mixed,from_on?:mixed,to_on?:mixed,note?:mixed} $d */
    public function request(User $by, Employee $e, array $d): LeaveRequest
    {
        $type = LeaveType::where('is_active', true)->find((int) ($d['type_id'] ?? 0));
        if (! $type) {
            throw new BusinessRule('Choose the kind of time off.');
        }
        if ($e->status === 'left') {
            throw new BusinessRule('This person has left the organisation.');
        }
        $from = strtotime((string) ($d['from_on'] ?? ''));
        $to = strtotime((string) ($d['to_on'] ?? ''));
        if (! $from || ! $to || $to < $from) {
            throw new BusinessRule('Give the first and the last day. The last day cannot be before the first.');
        }
        [$from, $to] = [Carbon::createFromTimestamp($from)->startOfDay(), Carbon::createFromTimestamp($to)->startOfDay()];
        if ($from->diffInDays($to) > 366) {
            throw new BusinessRule('Time off cannot be longer than a year.');
        }
        $days = WorkTime::workingDays($from, $to);
        if ($days < 1) {
            throw new BusinessRule('There is no working day between these dates.');
        }
        if (LeaveRequest::where('employee_id', $e->id)->whereIn('status', ['pending', 'approved'])->whereDate('from_on', '<=', $to)->whereDate('to_on', '>=', $from)->exists()) {
            throw new BusinessRule('This person already has time off on these dates.');
        }
        $b = $this->balance($e, $type, $from->year);
        if ($b['left'] !== null && $days > $b['left'] - $b['waiting']) {
            throw new BusinessRule('Not enough days left: '.max(0, $b['left'] - $b['waiting'])." left, {$days} asked for.");
        }
        $wait = $type->needs_approval;
        $row = LeaveRequest::create(['employee_id' => $e->id, 'kind' => $type->code, 'leave_type_id' => $type->id, 'from_on' => $from->toDateString(), 'to_on' => $to->toDateString(), 'days' => $days,
            'status' => $wait ? 'pending' : 'approved', 'note' => mb_substr(trim((string) ($d['note'] ?? '')), 0, 250) ?: null, 'requested_by' => $by->id, 'decided_by' => $wait ? null : $by->id, 'decided_at' => $wait ? null : now()]);
        $span = $from->format('j M').' - '.$to->format('j M Y');
        Audit::log('Workforce', ($wait ? 'Time off asked for: ' : 'Time off recorded: ').$type->name.', '.$span, $e, $e->name);
        if ($wait) {
            $boss = $e->manager?->user;
            $text = "{$e->name} asks for time off: {$span}.";
            $boss && $boss->status === 'active' && $boss->isAdmin() ? Notifier::send($boss, $text, route('hcm.timeoff', [], false), 'Workforce') : Notifier::admins($text, route('hcm.timeoff', [], false), 'Workforce');
        }

        return $row;
    }

    public function decide(User $by, LeaveRequest $r, bool $approve, ?string $note = null, ?int $standInId = null): LeaveRequest
    {
        if ($r->status !== 'pending') {
            throw new BusinessRule('This request was already decided.');
        }
        $e = $r->employee;
        $note = trim((string) $note);
        if (! $approve && mb_strlen($note) < 3) {
            throw new BusinessRule('Say why the request is declined.');
        }
        if ($approve) {
            $b = $r->type ? $this->balance($e, $r->type, $r->from_on->year) : ['left' => null];
            if ($b['left'] !== null && $r->days > $b['left']) {
                throw new BusinessRule("Not enough days left: {$b['left']} left, {$r->days} asked for.");
            }
            $user = $e->user;
            if ($user && $this->approves($user) && $r->to_on->gte(today())) {
                if ($standInId) {
                    app(ApprovalService::class)->saveDelegation($by, ['user_id' => $user->id, 'delegate_id' => $standInId, 'starts_on' => $r->from_on->toDateString(), 'ends_on' => $r->to_on->toDateString(), 'reason' => $r->typeName()]);
                } elseif (self::standInRequired() && ! $this->covered($user, $r->from_on, $r->to_on)) {
                    throw new BusinessRule('This person approves documents. Choose who stands in while they are away.');
                }
            }
        }
        $r->update(['status' => $approve ? 'approved' : 'declined', 'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => mb_substr($note, 0, 200) ?: null, 'stand_in_id' => $approve ? $standInId : null]);
        $span = $r->from_on->format('j M').' - '.$r->to_on->format('j M Y');
        Audit::log('Workforce', ($approve ? 'Time off approved: ' : 'Time off declined: ').$r->typeName().', '.$span, $e, $e->name);
        if ($e->user) {
            Notifier::send($e->user, $approve ? "Your time off was approved: {$span}." : "Your time off was declined: {$span}.", route('dashboard', [], false), 'Workforce');
        }

        return $r;
    }

    public function cancel(User $by, LeaveRequest $r): void
    {
        if (! in_array($r->status, ['pending', 'approved'], true) || $r->to_on->lt(today())) {
            throw new BusinessRule('Only time off that is waiting or still to come can be cancelled.');
        }
        $r->update(['status' => 'cancelled', 'decided_by' => $by->id, 'decided_at' => now()]);
        Audit::log('Workforce', 'Time off cancelled: '.$r->typeName().', '.$r->from_on->format('j M').' - '.$r->to_on->format('j M Y'), $r->employee, $r->employee->name);
    }

    /** Whether this account decides approval steps of documents. */
    public function approves(?User $u): bool
    {
        if (! $u || $u->status !== 'active' || ! $u->isSourcing()) {
            return false;
        }
        foreach (self::APPROVES as $module) {
            if ($u->allowed($module, 'A')) {
                return true;
            }
        }

        return false;
    }

    public function waitingOn(?User $u): int
    {
        return $this->approves($u) ? app(ApprovalService::class)->inbox($u)->count() : 0;
    }

    /** A stand-in that covers at least part of the days. */
    public function covered(User $u, Carbon $from, Carbon $to): ?ApprovalDelegation
    {
        return ApprovalDelegation::with('delegate')->where('user_id', $u->id)->whereDate('starts_on', '<=', $to)->whereDate('ends_on', '>=', $from)->first();
    }

    /**
     * What somebody should know before deciding a request.
     *
     * @return array{approver:bool,waiting:int,standIn:?string,team:array<int,string>,after:?int}
     */
    public function insight(LeaveRequest $r): array
    {
        $e = $r->employee;
        $u = $e->user;
        $approver = $this->approves($u);
        $team = Employee::where('id', '!=', $e->id)->where('status', '!=', 'left')
            ->where(fn ($q) => $q->when($e->manager_id, fn ($x) => $x->where('manager_id', $e->manager_id))->orWhere('manager_id', $e->id)->when($e->manager_id, fn ($x) => $x->orWhere('id', $e->manager_id)))
            ->whereHas('leave', fn ($q) => $q->whereIn('status', ['pending', 'approved'])->whereDate('from_on', '<=', $r->to_on)->whereDate('to_on', '>=', $r->from_on))
            ->orderBy('name')->limit(4)->pluck('name')->all();
        $b = $r->type ? $this->balance($e, $r->type, $r->from_on->year) : ['left' => null];

        return ['approver' => $approver, 'waiting' => $approver ? $this->waitingOn($u) : 0, 'standIn' => $approver && $u ? $this->covered($u, $r->from_on, $r->to_on)?->delegate?->name : null,
            'team' => $team, 'after' => $b['left'] !== null ? $b['left'] - ($r->status === 'pending' ? $r->days : 0) : null];
    }

    /** Approved time off that covers a day. */
    public function awayOn(Carbon $day): Collection
    {
        return LeaveRequest::with(['employee.user', 'type'])->where('status', 'approved')->whereDate('from_on', '<=', $day)->whereDate('to_on', '>=', $day)
            ->whereHas('employee', fn ($q) => $q->where('status', '!=', 'left'))->orderBy('to_on')->get();
    }

    /** @return array<int, int> ids of employees who are away today */
    public function awayIds(): array
    {
        return $this->awayOn(today())->pluck('employee_id')->unique()->values()->all();
    }

    /** Approvers who are away today and have nobody standing in. */
    public function unattended(): Collection
    {
        return $this->awayOn(today())->filter(fn (LeaveRequest $r) => $this->approves($r->employee->user) && ! ApprovalDelegation::current()->where('user_id', $r->employee->user_id)->exists())
            ->unique('employee_id')->map(fn (LeaveRequest $r) => ['leave' => $r, 'employee' => $r->employee, 'waiting' => $this->waitingOn($r->employee->user)])->values();
    }

    /** @return array{waiting:int,oldest:int,today:int,week:int,unused:?int} */
    public function figures(): array
    {
        $oldest = LeaveRequest::where('status', 'pending')->min('created_at');
        $annual = LeaveType::where('code', 'annual')->where('is_active', true)->first();
        $unused = null;
        if ($annual && $annual->days_per_year !== null) {
            $year = today()->year;
            $unused = max(0, Employee::where('status', '!=', 'left')->count() * $annual->days_per_year
                - (int) LeaveRequest::where('leave_type_id', $annual->id)->where('status', 'approved')->whereBetween('from_on', ["{$year}-01-01", "{$year}-12-31"])->sum('days'));
        }

        return ['waiting' => LeaveRequest::where('status', 'pending')->count(), 'oldest' => $oldest ? (int) Carbon::parse($oldest)->diffInDays(now()) : 0, 'today' => count($this->awayIds()),
            'week' => LeaveRequest::where('status', 'approved')->whereDate('from_on', '<=', today()->addDays(7))->whereDate('to_on', '>=', today())->distinct()->count('employee_id'), 'unused' => $unused];
    }

    /**
     * The "who is away" calendar: one row per person, one cell per day.
     *
     * @return array{days:array<int,array<string,mixed>>,rows:array<int,array<string,mixed>>,totals:array<int,int>,more:int}
     */
    public function calendar(Carbon $from, int $span, ?int $departmentId = null, int $limit = 40): array
    {
        $from = $from->copy()->startOfDay();
        $to = $from->copy()->addDays($span - 1);
        $week = WorkTime::week();
        $off = WorkTime::holidays($from, $to);
        $days = [];
        for ($i = 0, $d = $from->copy(); $i < $span; $i++, $d->addDay()) {
            $key = $d->toDateString();
            $days[] = ['date' => $key, 'n' => $d->day, 'dow' => $d->format('D'), 'month' => $d->format('M'), 'first' => $i === 0 || $d->day === 1, 'weekStart' => $d->dayOfWeekIso === 1,
                'off' => ! in_array($d->dayOfWeekIso, $week, true), 'holiday' => $off[$key] ?? null, 'today' => $d->isToday()];
        }
        $leave = LeaveRequest::with('type')->whereIn('status', ['pending', 'approved'])->whereDate('from_on', '<=', $to)->whereDate('to_on', '>=', $from)->orderBy('from_on')->get()->groupBy('employee_id');
        $people = Employee::where('status', '!=', 'left')->when($departmentId, fn ($q) => $q->where('department_id', $departmentId), fn ($q) => $q->whereIn('id', $leave->keys()))
            ->orderBy('department')->orderBy('name');
        $total = (clone $people)->count();
        $rows = [];
        $totals = array_fill(0, $span, 0);
        foreach ($people->limit($limit)->get() as $e) {
            $cells = array_fill(0, $span, null);
            foreach ($leave[$e->id] ?? [] as $r) {
                $a = max(0, (int) $from->diffInDays($r->from_on, false));
                $b = min($span - 1, (int) $from->diffInDays($r->to_on, false));
                for ($i = $a; $i <= $b; $i++) {
                    $cells[$i] = ['id' => $r->id, 'code' => in_array($r->kind, ['annual', 'sick', 'unpaid', 'trip'], true) ? $r->kind : 'other', 'wait' => $r->status === 'pending', 'start' => $i === $a && $r->from_on->gte($from), 'end' => $i === $b && $r->to_on->lte($to),
                        'tip' => $r->typeName().' · '.$r->from_on->format('j M').' - '.$r->to_on->format('j M'), 'len' => $i === $a ? $b - $a + 1 : 0, 'name' => $r->typeName()];
                    $totals[$i] += $r->status === 'approved' && ! $days[$i]['off'] && ! $days[$i]['holiday'] ? 1 : 0;
                }
            }
            $rows[] = ['employee' => $e, 'cells' => $cells];
        }

        return ['days' => $days, 'rows' => $rows, 'totals' => $totals, 'more' => max(0, $total - count($rows))];
    }

    /**
     * One person's year at a glance: twelve months of days, each marked when the person is away.
     *
     * @return array<int, array{name:string,days:array<int,array<string,mixed>>}>
     */
    public function year(Employee $e, int $year): array
    {
        $from = Carbon::create($year, 1, 1)->startOfDay();
        $to = Carbon::create($year, 12, 31)->startOfDay();
        $week = WorkTime::week();
        $off = WorkTime::holidays($from, $to);
        $marks = [];
        foreach (LeaveRequest::with('type')->where('employee_id', $e->id)->whereIn('status', ['pending', 'approved'])->whereDate('from_on', '<=', $to)->whereDate('to_on', '>=', $from)->get() as $r) {
            for ($d = $r->from_on->copy()->max($from); $d->lte($r->to_on) && $d->lte($to); $d->addDay()) {
                $marks[$d->toDateString()] = ['code' => in_array($r->kind, ['annual', 'sick', 'unpaid', 'trip'], true) ? $r->kind : 'other', 'wait' => $r->status === 'pending', 'tip' => $r->typeName().' · '.$r->from_on->format('j M').' - '.$r->to_on->format('j M')];
            }
        }
        $out = [];
        for ($m = 1; $m <= 12; $m++) {
            $first = Carbon::create($year, $m, 1);
            $days = [];
            for ($d = $first->copy(); $d->month === $m; $d->addDay()) {
                $key = $d->toDateString();
                $days[] = ['n' => $d->day, 'off' => ! in_array($d->dayOfWeekIso, $week, true), 'holiday' => $off[$key] ?? null, 'today' => $d->isToday(), 'mark' => $marks[$key] ?? null];
            }
            $out[] = ['name' => $first->format('M'), 'days' => $days];
        }

        return $out;
    }
}
