<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalRule extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const DOCUMENTS = ['purchase_order' => 'Purchase order', 'contract' => 'Contract', 'invoice' => 'Invoice', 'contract_amendment' => 'Contract amendment'];

    public const ROLES = ['buyer' => 'Company approver', 'admin' => 'Administrator'];

    protected $fillable = ['document', 'min_cents', 'only_mismatch', 'role', 'label', 'is_active'];

    protected $attributes = ['min_cents' => 0, 'only_mismatch' => false, 'is_active' => true];

    protected function casts(): array
    {
        return ['min_cents' => 'integer', 'only_mismatch' => 'boolean', 'is_active' => 'boolean'];
    }
}
