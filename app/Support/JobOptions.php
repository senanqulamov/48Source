<?php

namespace App\Support;

use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Site;
use Illuminate\Support\Collection;

/**
 * The choices of a job, each depending on the one before it: the company decides the departments and the sites,
 * the department decides the positions and the manager. Every form that places a person uses these, so that
 * a department of another company or a position nobody holds there is never offered.
 */
final class JobOptions
{
    /** @return Collection<int, object> the holding first, then its companies */
    public static function companies(): Collection
    {
        return Company::orderByDesc('is_group')->orderBy('name')->get(['id', 'name', 'is_group']);
    }

    public static function companyOf(?int $departmentId): ?int
    {
        return $departmentId ? Department::whereKey($departmentId)->value('company_id') : null;
    }

    /** The departments of one company. With no company chosen: every department, each with its company, so that two "Finance" are told apart. */
    public static function departments(?int $companyId): Collection
    {
        if ($companyId) {
            return Department::where('company_id', $companyId)->orderBy('name')->pluck('name', 'id');
        }

        return self::departmentsNamed();
    }

    /** Every department as "Finance · Company". */
    public static function departmentsNamed(): Collection
    {
        return Department::with('company:id,name')->orderBy('name')->get()->sortBy(fn ($d) => [$d->name, (string) $d->company?->name])
            ->mapWithKeys(fn ($d) => [$d->id => $d->name.($d->company ? ' · '.$d->company->name : '')]);
    }

    /**
     * The positions of a department: the ones its people hold, and the one the person already has.
     * A department nobody works in yet, or no department at all, offers every position.
     */
    public static function positions(?int $departmentId, ?int $keep = null): Collection
    {
        $held = $departmentId ? Employee::where('department_id', $departmentId)->where('status', '!=', 'left')->whereNotNull('position_id')->distinct()->pluck('position_id') : collect();

        return Position::when($held->isNotEmpty(), fn ($q) => $q->whereIn('id', $held->push($keep)->filter()->all()))->orderBy('name')->pluck('name', 'id');
    }

    /** True when the list above is narrowed to a department. */
    public static function narrowed(?int $departmentId): bool
    {
        return $departmentId && Employee::where('department_id', $departmentId)->where('status', '!=', 'left')->whereNotNull('position_id')->exists();
    }

    public static function sites(?int $companyId): Collection
    {
        return Site::when($companyId, fn ($q) => $q->where('company_id', $companyId))->orderBy('name')->pluck('name', 'id');
    }

    /** The head of a department, as the manager of somebody who joins it. Nobody is their own manager. */
    public static function headOf(?int $departmentId, ?int $exceptEmployee = null): ?int
    {
        $head = $departmentId ? Department::whereKey($departmentId)->value('head_id') : null;

        return $head && $head !== $exceptEmployee ? (int) $head : null;
    }
}
