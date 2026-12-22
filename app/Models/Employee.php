<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    public const STATUSES = ['active' => 'Active', 'on_leave' => 'On leave', 'left' => 'Left'];

    public const EMPLOYMENT = ['full_permanent' => 'Full time, permanent', 'full_fixed' => 'Full time, fixed term', 'part_time' => 'Part time', 'contractor' => 'Contractor', 'intern' => 'Intern'];

    protected $fillable = ['user_id', 'name', 'email', 'department', 'position', 'manager_id', 'approval_limit_cents', 'join_date', 'status', 'number', 'department_id', 'position_id', 'site_id',
        'employment', 'phone', 'personal_phone', 'emergency_contact', 'probation_until', 'last_day', 'leaving_reason'];

    protected $attributes = ['status' => 'active', 'employment' => 'full_permanent'];

    protected function casts(): array
    {
        return ['approval_limit_cents' => 'integer', 'join_date' => 'date', 'probation_until' => 'date', 'last_day' => 'date'];
    }

    /**
     * Every employee has a number, and the department and position are kept twice on purpose: as a record
     * (for the org chart and the approval limit) and as a name (for lists, exports and older pages).
     */
    protected static function booted(): void
    {
        // The account follows the job: when the position or the account of a person changes, the role is taken from the position.
        static::saved(function (Employee $e) {
            if ($e->wasRecentlyCreated || $e->wasChanged(['position_id', 'user_id'])) {
                \App\Support\CompanyRoles::sync($e);
            }
        });
        static::saving(function (Employee $e) {
            foreach (['department' => [Department::class, 'department_id'], 'position' => [Position::class, 'position_id']] as $name => [$model, $key]) {
                if ($e->isDirty($key) || ($e->{$key} && ! $e->{$name})) {
                    $e->{$name} = $e->{$key} ? $model::whereKey($e->{$key})->value('name') : null;
                } elseif ($e->isDirty($name) || (! $e->{$key} && $e->{$name})) {
                    $text = trim((string) $e->{$name});
                    $e->{$key} = $text !== '' ? $model::firstOrCreate(['name' => mb_substr($text, 0, 80)])->id : null;
                }
            }
            $e->number ??= \App\Services\WorkforceService::nextNumber();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'manager_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Employee::class, 'manager_id');
    }

    public function leave(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /** The department record. The column "department" keeps its name for lists and older pages. */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /** The position record. The column "position" keeps its name for lists and older pages. */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'position_id');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(Checklist::class);
    }

    /**
     * How much this person may approve on one document, in cents: their own limit when one is set, otherwise
     * the limit of the position. Null means no figure applies (no limit set, or a position without a limit).
     */
    public function limitCents(): ?int
    {
        if ($this->approval_limit_cents !== null) {
            return (int) $this->approval_limit_cents;
        }

        return $this->post && ! $this->post->no_limit ? $this->post->approval_limit_cents : null;
    }

    /** Where the limit comes from: own, position, unlimited or none. */
    public function limitSource(): string
    {
        return match (true) {
            $this->approval_limit_cents !== null => 'own',
            (bool) $this->post?->no_limit => 'unlimited',
            $this->post?->approval_limit_cents !== null => 'position',
            default => 'none',
        };
    }

    public function onProbation(): bool
    {
        return $this->status !== 'left' && $this->probation_until !== null && ! $this->probation_until->isPast();
    }

    public function notStarted(): bool
    {
        return $this->status !== 'left' && $this->join_date !== null && $this->join_date->gt(today());
    }

    /**
     * The status as people see it, with the badge colour: [key, label, date].
     * The label is one fixed text; the date is shown next to it by the page.
     *
     * @return array{0:string,1:string,2:?string}
     */
    public function shown(bool $away = false): array
    {
        return match (true) {
            $this->status === 'left' => ['bad', 'Left', $this->last_day?->format('j M Y')],
            $this->notStarted() => ['info', 'Starts', $this->join_date->format('j M')],
            $this->last_day !== null => ['bad', 'Leaves', $this->last_day->format('j M')],
            $away => ['warn', 'Away', null],
            $this->onProbation() => ['info', 'Probation', null],
            default => ['ok', 'Active', null],
        };
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    }
}
