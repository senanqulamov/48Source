<?php

namespace App\Livewire\Hcm;

use App\Exceptions\BusinessRule;
use App\Livewire\Concerns\Page;
use App\Models\ApprovalDelegation;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\LeaveRequest;
use App\Models\Position;
use App\Models\Site;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\ChecklistService;
use App\Services\RoleService;
use App\Services\TimeOffService;
use App\Services\UserAccounts;
use App\Services\WorkforceService;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Workforce: everything about one employee - job, reporting line, time off, documents, approval authority and history. */
#[Layout('components.layouts.app')]
#[Title('Employee')]
class Show extends Component
{
    use Page, WithFileUploads;

    public int $employeeId;

    #[Url(except: 'overview')]
    public string $tab = 'overview';

    public array $f = [];

    public array $lv = ['type_id' => '', 'from_on' => '', 'to_on' => '', 'note' => ''];

    public array $doc = ['kind' => 'contract', 'name' => '', 'valid_until' => '', 'restricted' => false];

    public $file = null;

    public array $out = ['last_day' => '', 'reason' => ''];

    public array $sin = ['delegate_id' => '', 'starts_on' => '', 'ends_on' => '', 'reason' => ''];

    public array $acc = ['role' => 'buyer', 'user_id' => ''];

    public int $year = 0;

    public function mount(int $employee): void
    {
        $this->need('users');
        $this->employeeId = Employee::findOrFail($employee)->id;
        if (! in_array($this->tab, ['overview', 'timeoff', 'documents', 'authority', 'history'], true)) {
            $this->tab = 'overview';
        }
        $this->year = (int) today()->year;
    }

    private function emp(): Employee
    {
        return Employee::with(['manager', 'user', 'unit', 'post', 'site'])->findOrFail($this->employeeId);
    }

    public function edit(): void
    {
        $this->need('users', 'E');
        $e = $this->emp();
        $this->f = ['name' => $e->name, 'email' => (string) $e->email, 'phone' => (string) $e->phone, 'personal_phone' => (string) $e->personal_phone, 'emergency_contact' => (string) $e->emergency_contact,
            'company_id' => (string) ($e->unit?->company_id ?? ''),
            'position_id' => (string) $e->position_id, 'department_id' => (string) $e->department_id, 'manager_id' => (string) $e->manager_id, 'site_id' => (string) $e->site_id, 'employment' => $e->employment,
            'join_date' => (string) $e->join_date?->toDateString(), 'probation_until' => (string) $e->probation_until?->toDateString(), 'limit' => $e->approval_limit_cents !== null ? Money::input($e->approval_limit_cents) : ''];
        $this->open('edit');
    }

    /** Another company: its departments, sites and people are others, so the job starts again. */
    public function updatedFCompanyId(): void
    {
        if ($this->modal === 'edit') {
            $this->f = ['department_id' => '', 'position_id' => '', 'manager_id' => '', 'site_id' => ''] + $this->f;
        }
    }

    /** Another department: its head becomes the manager, and a position nobody holds there is dropped. */
    public function updatedFDepartmentId(): void
    {
        if ($this->modal !== 'edit') {
            return;
        }
        $e = $this->emp();
        $dep = (int) $this->f['department_id'] ?: null;
        $this->f['manager_id'] = (string) (\App\Support\JobOptions::headOf($dep, $e->id) ?? '');
        if ($this->f['position_id'] !== '' && ! \App\Support\JobOptions::positions($dep, $e->position_id)->has((int) $this->f['position_id'])) {
            $this->f['position_id'] = '';
        }
    }

    public function save(WorkforceService $svc): void
    {
        $this->need('users', 'E');
        $ok = $this->attempt(function () use ($svc) {
            // What is saved belongs together: the department and the site are of the chosen company.
            $company = (int) ($this->f['company_id'] ?? 0) ?: null;
            $dep = (int) ($this->f['department_id'] ?? 0) ?: null;
            if ($company && $dep && \App\Support\JobOptions::companyOf($dep) !== $company) {
                throw new BusinessRule('This department belongs to another company. Choose a department of the chosen company.');
            }
            if ($company && ($site = (int) ($this->f['site_id'] ?? 0)) && (int) Site::whereKey($site)->value('company_id') !== $company) {
                throw new BusinessRule('This site belongs to another company. Choose a site of the chosen company.');
            }
            $svc->save($this->me(), $this->f, $this->emp());
        }, 'Employee saved.');
        if ($ok) {
            $this->close();
        }
    }

    public function startTimeOff(TimeOffService $time): void
    {
        $this->need('users', 'E');
        $this->lv = ['type_id' => (string) ($time->types()->first()?->id ?? ''), 'from_on' => today()->toDateString(), 'to_on' => today()->toDateString(), 'note' => ''];
        $this->open('timeoff');
    }

    public function addTimeOff(TimeOffService $time): void
    {
        $this->need('users', 'E');
        if ($this->attempt(fn () => $time->request($this->me(), $this->emp(), $this->lv), 'Time off saved.')) {
            $this->tab = 'timeoff';
            $this->close();
        }
    }

    public function cancelLeave(int $id, TimeOffService $time): void
    {
        $this->need('users', 'E');
        $this->attempt(fn () => $time->cancel($this->me(), LeaveRequest::where('employee_id', $this->employeeId)->findOrFail($id)), 'Time off cancelled.');
    }

    public function startDocument(): void
    {
        $this->need('users', 'E');
        $this->doc = ['kind' => 'contract', 'name' => '', 'valid_until' => '', 'restricted' => false];
        $this->file = null;
        $this->resetErrorBag();
        $this->open('document');
    }

    public function saveDocument(): void
    {
        $this->need('users', 'E');
        $this->validate(['file' => 'required|file|mimes:'.config('procurement.document_mimes').'|max:'.config('procurement.document_max_kb'), 'doc.kind' => 'required|in:'.implode(',', array_keys(EmployeeDocument::KINDS)),
            'doc.name' => 'nullable|string|max:160', 'doc.valid_until' => 'nullable|date'], ['file.required' => 'Choose the file.', 'file.mimes' => 'Upload a PDF, JPG or PNG file.', 'file.max' => 'The file is too large.'], ['doc.valid_until' => 'valid until']);
        $e = $this->emp();
        $original = $this->file->getClientOriginalName();
        $path = $this->file->store("employees/{$e->id}", 'files');
        $name = trim((string) $this->doc['name']) ?: pathinfo($original, PATHINFO_FILENAME);
        EmployeeDocument::create(['employee_id' => $e->id, 'kind' => $this->doc['kind'], 'name' => mb_substr($name, 0, 160), 'path' => $path, 'original_name' => mb_substr($original, 0, 200), 'size' => $this->file->getSize(),
            'valid_until' => $this->doc['valid_until'] ?: null, 'restricted' => $this->doc['kind'] === 'identity' || $this->doc['kind'] === 'medical' || ! empty($this->doc['restricted']), 'uploaded_by' => $this->me()->id]);
        Audit::log('Workforce', 'Document added: '.$name, $e, $e->name);
        $this->file = null;
        $this->toast('Document added.');
        $this->close();
    }

    public function removeDocument(int $id): void
    {
        $this->need('users', 'D');
        $d = EmployeeDocument::where('employee_id', $this->employeeId)->findOrFail($id);
        Storage::disk('files')->delete($d->path);
        Audit::log('Workforce', 'Document removed: '.$d->name, $this->emp(), $this->emp()->name);
        $d->delete();
        $this->toast('Document removed.');
    }

    public function saveLimit(string $value, WorkforceService $svc): void
    {
        $this->need('users', 'A');
        $e = $this->emp();
        $this->attempt(function () use ($value, $e) {
            try {
                $limit = trim($value) === '' ? null : Money::parse($value);
            } catch (\InvalidArgumentException) {
                throw new BusinessRule('The approval limit is not a valid amount.');
            }
            if ($limit !== $e->approval_limit_cents) {
                $e->update(['approval_limit_cents' => $limit]);
                Audit::log('Workforce', 'Own approval limit set to '.($limit !== null ? Money::input($limit) : 'none'), $e, $e->name);
            }
        }, 'Approval limit saved.');
    }

    public function startStandIn(): void
    {
        $this->need('users', 'E');
        $this->sin = ['delegate_id' => '', 'starts_on' => today()->toDateString(), 'ends_on' => today()->addDays(4)->toDateString(), 'reason' => ''];
        $this->open('standin');
    }

    public function saveStandIn(ApprovalService $approvals): void
    {
        $this->need('users', 'E');
        $u = $this->emp()->user;
        if ($u && $this->attempt(fn () => $approvals->saveDelegation($this->me(), $this->sin + ['user_id' => $u->id]), 'The stand-in was saved.')) {
            $this->close();
        }
    }

    public function removeStandIn(int $id, ApprovalService $approvals): void
    {
        $this->need('users', 'E');
        $this->attempt(fn () => $approvals->removeDelegation($this->me(), ApprovalDelegation::where('user_id', $this->emp()->user_id)->findOrFail($id)), 'The stand-in was removed.');
    }

    public function startDepart(): void
    {
        $this->need('users', 'E');
        $this->out = ['last_day' => today()->addDays(30)->toDateString(), 'reason' => ''];
        $this->open('depart');
    }

    public function depart(WorkforceService $svc): void
    {
        $this->need('users', 'E');
        if ($this->attempt(fn () => $svc->depart($this->me(), $this->emp(), (string) $this->out['last_day'], (string) $this->out['reason']), 'The departure was recorded and the leaving checklist started.')) {
            $this->close();
        }
    }

    public function stay(WorkforceService $svc): void
    {
        $this->need('users', 'E');
        $this->attempt(fn () => $svc->stay($this->me(), $this->emp()), 'The departure was cancelled.');
    }

    public function startJoining(ChecklistService $lists): void
    {
        $this->need('users', 'E');
        $lists->start($this->me(), $this->emp(), 'joining');
        $this->toast('The joining checklist was started.');
    }

    private function roles(): array
    {
        // An employee gets a company role. The role of the position is the first choice; nobody is made an administrator here.
        return collect(\App\Support\Scope::roles('company', app(RoleService::class)->all()))->collapse()->all();
    }

    public function startAccount(): void
    {
        $this->need('users', 'C');
        // The account starts with the role of the position the person holds.
        $roleId = \App\Models\Position::whereKey($this->emp()->position_id)->value('role_id') ?: \App\Support\CompanyRoles::id('employee');
        $this->acc = ['role' => $roleId ? \App\Support\Perm::CUSTOM.$roleId : 'buyer', 'user_id' => ''];
        $this->open('account');
    }

    /** Gives the employee an account: an existing one that belongs to nobody yet, or a new one with an invitation. */
    public function saveAccount(UserAccounts $accounts): void
    {
        $this->need('users', 'C');
        $e = $this->emp();
        if ($this->attempt(function () use ($accounts, $e) {
            if ($e->user_id) {
                throw new BusinessRule('This employee already has an account.');
            }
            if ($this->acc['user_id'] !== '') {
                $u = User::whereDoesntHave('employee')->whereNotIn('role', \App\Services\WorkforceService::OUTSIDE)->find((int) $this->acc['user_id']);
                if (! $u) {
                    throw new BusinessRule('Choose an account that belongs to no employee yet.');
                }
            } else {
                $roles = $this->roles();
                if (! $e->email) {
                    throw new BusinessRule('An account needs the work email of the person.');
                }
                if (User::where('email', $e->email)->exists()) {
                    throw new BusinessRule('A user account with this email already exists. Choose it from the list instead.');
                }
                if (! isset($roles[$this->acc['role']])) {
                    throw new BusinessRule('Choose the role of the account.');
                }
                $u = $accounts->invite($this->me(), ['name' => $e->name, 'email' => $e->email, 'role' => $roles[$this->acc['role']]['base'], 'role_id' => $roles[$this->acc['role']]['id'], 'phone' => $e->phone,
                    'department' => $e->department, 'position' => $e->position, 'employee' => false, 'send' => ! $e->notStarted()]);
            }
            $e->update(['user_id' => $u->id]);
            Audit::log('Workforce', 'User account linked: '.$u->email, $e, $e->name);
        }, 'The account is linked.')) {
            $this->close();
        }
    }

    public function shiftYear(int $by): void
    {
        $this->year = max(2000, min(2100, $this->year + ($by < 0 ? -1 : 1)));
    }

    public function render(WorkforceService $svc, TimeOffService $time, ChecklistService $lists)
    {
        $this->need('users');
        $e = $this->emp();
        $chain = [];
        for ($i = 0, $up = $e->manager; $up && $i < 8; $i++, $up = $up->manager) {
            array_unshift($chain, $up);
        }
        $u = $e->user;
        $away = LeaveRequest::with(['type', 'standIn', 'decider'])->where('employee_id', $e->id)->where('status', 'approved')->whereDate('to_on', '>=', today())->orderBy('from_on')->first();
        $checklist = $e->checklists()->whereNull('closed_at')->with('items')->latest('id')->first();
        $modal = $this->modal;

        // The job fields of the edit window follow each other: the company decides the departments and the sites, the department the positions.
        $co = $modal === 'edit' ? ((int) ($this->f['company_id'] ?? 0) ?: null) : null;
        $dp = $modal === 'edit' ? ((int) ($this->f['department_id'] ?? 0) ?: null) : null;
        return view('livewire.hcm.show', [
            'e' => $e, 'chain' => $chain, 'reports' => $e->reports()->where('status', '!=', 'left')->orderBy('name')->get(), 'awayIds' => $time->awayIds(), 'away' => $away,
            'shown' => $e->shown($away && $away->from_on->lte(today())), 'checklist' => $checklist ? $lists->sync($checklist) : null,
            'balances' => $this->tab === 'timeoff' ? $time->balances($e) : [], 'months' => $this->tab === 'timeoff' ? $time->year($e, $this->year) : [],
            'requests' => $this->tab === 'timeoff' ? LeaveRequest::with(['type', 'decider', 'standIn'])->where('employee_id', $e->id)->orderByDesc('from_on')->limit(40)->get() : collect(),
            'waitingLeave' => LeaveRequest::where('employee_id', $e->id)->where('status', 'pending')->count(),
            'documents' => $this->tab === 'documents' ? $e->documents()->with('uploader')->orderByDesc('id')->get() : collect(), 'documentCount' => $e->documents()->count(),
            'mayRestricted' => $this->me()->allowed('users', 'A'),
            'approver' => $time->approves($u), 'waiting' => $this->tab === 'authority' ? $time->waitingOn($u) : 0,
            'standIns' => $u && $this->tab === 'authority' ? ApprovalDelegation::with('delegate')->where('user_id', $u->id)->whereDate('ends_on', '>=', today())->orderBy('starts_on')->get() : collect(),
            'logs' => $this->tab === 'history' ? $svc->history($e) : collect(),
            'types' => $modal === 'timeoff' ? $time->types() : collect(),
            'companies' => $modal === 'edit' ? \App\Support\JobOptions::companies() : collect(),
            'departments' => $modal === 'edit' ? \App\Support\JobOptions::departments($co) : collect(),
            'positions' => $modal === 'edit' ? \App\Support\JobOptions::positions($dp, $e->position_id) : collect(), 'narrowed' => $modal === 'edit' && \App\Support\JobOptions::narrowed($dp),
            'sites' => $modal === 'edit' ? \App\Support\JobOptions::sites($co) : collect(),
            'managers' => $modal === 'edit' ? app(\App\Services\PeoplePicker::class)->staffRows($co, $e->id) : [],
            'delegates' => $modal === 'standin' ? app(\App\Services\PeoplePicker::class)->labels(app(\App\Services\PeoplePicker::class)->ofCompany($e->unit?->company_id, null, $e->user_id)) : collect(),
            'roles' => $modal === 'account' ? array_map(fn ($r) => $r['name'], $this->roles()) : [],
            'freeUsers' => $modal === 'account' ? User::whereDoesntHave('employee')->whereNotIn('role', \App\Services\WorkforceService::OUTSIDE)->where('status', '!=', 'disabled')->orderBy('name')->limit(300)->get(['id', 'name', 'email']) : collect(),
        ]);
    }
}
