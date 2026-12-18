<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\Checklist;
use App\Models\ChecklistItem;
use App\Models\Employee;
use App\Models\User;
use App\Support\Audit;
use App\Support\Notifier;
use App\Support\Setting;
use Illuminate\Support\Collection;

/**
 * The steps for a person who joins or leaves. Some steps are ticked by people, others by the system when
 * the thing they stand for has really happened (the account exists, the open documents are handed over).
 */
class ChecklistService
{
    /** Steps the system ticks by itself: kind => [key => text]. They are part of every checklist. */
    public const SYSTEM = [
        'joining' => ['position' => 'Position, department and manager set', 'contract' => 'Contract added to the documents', 'account' => 'User account created', 'invite' => 'Invitation sent on the first day'],
        'leaving' => ['lastday' => 'Last day and reason recorded', 'handover' => 'Open documents handed over', 'reports' => 'New manager for the people who report to them', 'account_off' => 'Account deactivated after the last day'],
    ];

    /** Steps people tick, until you change them in the settings: kind => [[text, owner, days after the first or last day]]. */
    public const USUAL = [
        'joining' => [['Equipment handed over', 'it', 0], ['Workplace and safety induction', 'manager', 5], ['Probation review', 'manager', 90]],
        'leaving' => [['Equipment and passes returned', 'it', 0], ['Leave left over counted', 'hr', -3]],
    ];

    /** @return array<int, array{0:string,1:string,2:int}> */
    public function steps(string $kind): array
    {
        $saved = json_decode((string) Setting::get("workforce.steps.{$kind}", ''), true);
        if (! is_array($saved)) {
            return self::USUAL[$kind];
        }

        return array_values(array_filter(array_map(fn ($s) => is_array($s) && trim((string) ($s[0] ?? '')) !== ''
            ? [mb_substr(trim((string) $s[0]), 0, 160), isset(ChecklistItem::OWNERS[$s[1] ?? '']) && ($s[1] ?? '') !== 'system' ? $s[1] : 'hr', max(-60, min(365, (int) ($s[2] ?? 0)))] : null, $saved)));
    }

    /** @param array<int, array{0:string,1:string,2:int}> $steps */
    public function saveSteps(string $kind, array $steps): void
    {
        if (! isset(self::USUAL[$kind])) {
            throw new BusinessRule('Choose joining or leaving.');
        }
        Setting::set("workforce.steps.{$kind}", (string) json_encode(array_values($steps)));
        $clean = $this->steps($kind);
        Setting::set("workforce.steps.{$kind}", (string) json_encode($clean, JSON_UNESCAPED_UNICODE));
        Audit::log('Workforce', 'Changed the '.$kind.' checklist: '.count($clean).' steps for people');
    }

    public function start(User $by, Employee $e, string $kind): Checklist
    {
        if ($open = $e->checklists()->where('kind', $kind)->whereNull('closed_at')->first()) {
            return $this->sync($open);
        }
        $base = $kind === 'joining' ? ($e->join_date ?? today()) : ($e->last_day ?? today());
        $list = Checklist::create(['employee_id' => $e->id, 'kind' => $kind, 'started_by' => $by->id]);
        $n = 0;
        foreach (self::SYSTEM[$kind] as $key => $text) {
            ChecklistItem::create(['checklist_id' => $list->id, 'text' => $text, 'owner' => 'system', 'auto' => $key, 'due_on' => $base->toDateString(), 'position' => $n++]);
        }
        foreach ($this->steps($kind) as [$text, $owner, $offset]) {
            ChecklistItem::create(['checklist_id' => $list->id, 'text' => $text, 'owner' => $owner, 'due_on' => $base->copy()->addDays($offset)->toDateString(), 'position' => $n++]);
        }

        return $this->sync($list);
    }

    /** Whether the thing a system step stands for has happened. */
    private function met(string $key, Employee $e): bool
    {
        $u = $e->user;

        return match ($key) {
            'position' => (bool) ($e->position_id && $e->department_id && ($e->manager_id || $e->reports()->exists())),
            'contract' => $e->documents()->where('kind', 'contract')->exists(),
            'account' => $u !== null,
            'invite' => $u !== null && ($u->status === 'active' || $u->invited_at !== null),
            'lastday' => $e->last_day !== null,
            'handover' => ! $u || $u->status === 'disabled' || (int) (app(UserAccounts::class)->work($u)['documents'] ?? 0) === 0,
            'reports' => ! $e->reports()->where('status', '!=', 'left')->exists(),
            'account_off' => ! $u || $u->status === 'disabled',
            default => false,
        };
    }

    /** Ticks the system steps that are done by now, and closes the checklist when nothing is left. */
    public function sync(Checklist $list): Checklist
    {
        $e = $list->employee;
        foreach ($list->items()->whereNotNull('auto')->get() as $item) {
            $met = $this->met((string) $item->auto, $e);
            if ($met !== ($item->done_at !== null)) {
                $item->update(['done_at' => $met ? now() : null, 'done_by' => null]);
            }
        }
        $left = $list->items()->whereNull('done_at')->count();
        if (($left === 0) !== ($list->closed_at !== null)) {
            $list->update(['closed_at' => $left === 0 ? now() : null]);
        }

        return $list->refresh();
    }

    public function toggle(User $by, ChecklistItem $item): void
    {
        if ($item->auto) {
            throw new BusinessRule('The system ticks this step itself when it is done.');
        }
        $item->update(['done_at' => $item->done_at ? null : now(), 'done_by' => $item->done_at ? null : $by->id]);
        $this->sync($item->checklist);
    }

    /** Open checklists of one kind, the nearest first day or last day on top. */
    public function open(string $kind): Collection
    {
        return Checklist::with(['employee.manager', 'employee.user', 'items.doer'])->where('kind', $kind)->whereNull('closed_at')->get()
            ->each(fn (Checklist $c) => $this->sync($c))->filter(fn (Checklist $c) => $c->closed_at === null)
            ->sortBy(fn (Checklist $c) => (string) ($kind === 'joining' ? $c->employee->join_date : $c->employee->last_day))->values();
    }

    /**
     * What the calendar does by itself, once a day: sends the invitation on the first day, and after the last
     * day takes the person out of the workforce and closes their account.
     *
     * @return array{invited:int,left:int}
     */
    public function runDue(): array
    {
        $accounts = app(UserAccounts::class);
        $done = ['invited' => 0, 'left' => 0];
        foreach (Employee::with('user')->where('status', '!=', 'left')->whereNotNull('user_id')->whereDate('join_date', '<=', today())->get() as $e) {
            if ($e->user && $e->user->status === 'invited' && $e->user->invited_at === null) {
                $accounts->sendInvitation($e->user, false);
                $done['invited']++;
            }
        }
        foreach (Employee::with(['user', 'manager.user'])->where('status', '!=', 'left')->whereNotNull('last_day')->whereDate('last_day', '<', today())->get() as $e) {
            app(WorkforceService::class)->finish($e);
            $done['left']++;
            $u = $e->user;
            if ($u && $u->status !== 'disabled') {
                $by = User::find($e->checklists()->where('kind', 'leaving')->latest('id')->value('started_by')) ?? User::where('role', 'admin')->where('status', 'active')->where('id', '!=', $u->id)->first();
                $heir = $e->manager?->user && $e->manager->user->status === 'active' && $e->manager->user->isSourcing() ? $e->manager->user->id : $by?->id;
                try {
                    $by ? $accounts->deactivate($by, $u, $heir) : null;
                } catch (\Throwable $ex) {
                    Notifier::admins("The account of {$e->name} could not be closed after the last day. Close it by hand.", route('users.show', ['user' => $u->id], false), 'Workforce');
                }
            }
        }
        foreach (Checklist::whereNull('closed_at')->get() as $list) {
            $this->sync($list);
        }

        return $done;
    }
}
