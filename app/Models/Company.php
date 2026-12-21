<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A legal entity of the buying organisation. */
class Company extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['code', 'name', 'tax_number', 'address', 'city', 'currency', 'vat_payer', 'is_default', 'is_active', 'parent_id', 'is_group', 'head_id'];

    protected $attributes = ['tax_number' => null, 'address' => null, 'city' => null, 'currency' => 'USD', 'vat_payer' => true, 'is_default' => false, 'is_active' => true, 'parent_id' => null, 'is_group' => false, 'head_id' => null];

    protected function casts(): array
    {
        return ['vat_payer' => 'boolean', 'is_default' => 'boolean', 'is_active' => 'boolean', 'is_group' => 'boolean'];
    }

    /** The holding this company is part of. */
    public function parent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** The companies of a holding. */
    public function companies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** The person who leads the company or the holding. */
    public function head(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Employee::class, 'head_id');
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }

    /** Buyers limited to this company. Nobody listed anywhere means everybody may use every company. */
    public function users(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /** Lines for a printed document: name, tax number, address. @return array<int, string> */
    public function printLines(): array
    {
        return array_values(array_filter([$this->name, $this->tax_number ? 'Tax number '.$this->tax_number : null, trim(($this->address ?? '').($this->city ? ', '.$this->city : ''), ', ') ?: null]));
    }
}
