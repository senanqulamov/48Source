<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A place goods are delivered to. */
class Site extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const TYPES = ['office' => 'Office', 'site' => 'Construction site', 'warehouse' => 'Warehouse', 'depot' => 'Depot', 'store' => 'Store', 'other' => 'Other'];

    protected $fillable = ['company_id', 'code', 'name', 'type', 'address', 'contact_name', 'contact_phone', 'receiving_hours', 'is_active', 'keeper_id'];

    protected $attributes = ['type' => 'office', 'contact_name' => null, 'contact_phone' => null, 'receiving_hours' => null, 'is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** The person who receives what is delivered here. */
    public function keeper(): BelongsTo
    {
        return $this->belongsTo(User::class, 'keeper_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** One line for forms and documents: "Head office, Nizami St 96, Baku". */
    public function line(): string
    {
        return "{$this->name}, {$this->address}";
    }
}
