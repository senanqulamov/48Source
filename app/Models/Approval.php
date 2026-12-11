<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** One step of an approval round on a purchase order, contract or invoice. */
class Approval extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const STATUSES = ['waiting' => 'Not yet due', 'pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected'];

    protected $fillable = ['subject_type', 'subject_id', 'round', 'step', 'role', 'label', 'status', 'amount_cents', 'currency', 'reference', 'title', 'supplier_id', 'requested_by', 'note', 'approver_id', 'comment', 'decided_at'];

    protected $attributes = ['round' => 1, 'status' => 'waiting', 'amount_cents' => 0, 'currency' => 'USD', 'title' => null, 'supplier_id' => null, 'requested_by' => null, 'note' => null, 'approver_id' => null, 'comment' => null, 'decided_at' => null];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime', 'step' => 'integer', 'round' => 'integer', 'amount_cents' => 'integer'];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function documentLabel(): string
    {
        return ApprovalRule::DOCUMENTS[$this->subject_type] ?? $this->subject_type;
    }

    public function url(): string
    {
        return route(['purchase_order' => 'orders.show', 'contract' => 'contracts.show', 'invoice' => 'invoices.show', 'contract_amendment' => 'contracts.show'][$this->subject_type], $this->reference);
    }
}
