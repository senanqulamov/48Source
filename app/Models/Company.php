<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A legal entity of the buying organisation. */
class Company extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['code', 'name', 'tax_number', 'address', 'city', 'currency', 'vat_payer', 'is_default', 'is_active'];

    protected $attributes = ['tax_number' => null, 'address' => null, 'city' => null, 'currency' => 'USD', 'vat_payer' => true, 'is_default' => false, 'is_active' => true];

    protected function casts(): array
    {
        return ['vat_payer' => 'boolean', 'is_default' => 'boolean', 'is_active' => 'boolean'];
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
