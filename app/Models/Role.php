<?php

namespace App\Models;

use App\Support\Perm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A role of your own. It behaves as the built-in role it is based on, with its own permissions. */
class Role extends Model
{
    protected $fillable = ['name', 'base', 'description'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** The name under which this role's permissions are kept. */
    public function key(): string
    {
        return Perm::CUSTOM.$this->id;
    }
}
