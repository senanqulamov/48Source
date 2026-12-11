<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractAmendment extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const STATUSES = ['draft' => 'Draft', 'applied' => 'In force', 'cancelled' => 'Cancelled'];

    protected $fillable = ['contract_id', 'sequence', 'status', 'reason', 'changes', 'before', 'created_by', 'applied_by', 'applied_at'];

    protected $attributes = ['status' => 'draft', 'before' => null, 'created_by' => null, 'applied_by' => null, 'applied_at' => null];

    protected function casts(): array
    {
        return ['changes' => 'array', 'before' => 'array', 'applied_at' => 'datetime', 'sequence' => 'integer'];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function label(): string
    {
        return 'Amendment '.$this->sequence;
    }
}
