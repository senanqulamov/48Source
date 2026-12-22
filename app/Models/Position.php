<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A job in the organisation. It carries a grade and how much its holder may approve on one document. */
class Position extends Model
{
    protected $fillable = ['name', 'grade', 'approval_limit_cents', 'no_limit', 'role_id'];

    protected static function booted(): void
    {
        // A position always gives a role: the one chosen, else the one its name stands for.
        static::creating(function (Position $p) {
            \App\Support\CompanyRoles::ready() && $p->role_id ??= \App\Support\CompanyRoles::id(\App\Support\CompanyRoles::guess((string) $p->name));
        });
        // When the role of a position changes, the people who hold it change with it.
        static::saved(function (Position $p) {
            if (\App\Support\CompanyRoles::ready() && $p->role_id && ($p->wasRecentlyCreated || $p->wasChanged('role_id'))) {
                User::whereIn('id', Employee::where('position_id', $p->id)->whereNotNull('user_id')->select('user_id'))->where('role', 'buyer')->update(['role_id' => $p->role_id]);
                \App\Support\Perm::flush();
            }
        });
    }

    /** The role everyone who holds this position gets. */
    public function role(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    protected $attributes = ['no_limit' => false];

    protected function casts(): array
    {
        return ['grade' => 'integer', 'approval_limit_cents' => 'integer', 'no_limit' => 'boolean'];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
