<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierQualification extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const STATUSES = ['draft' => 'Not sent yet', 'submitted' => 'Waiting for review', 'returned' => 'Returned for changes', 'approved' => 'Qualified', 'rejected' => 'Rejected'];

    protected $fillable = ['supplier_id', 'status', 'score', 'submitted_at', 'submitted_by', 'reviewed_by', 'reviewed_at', 'review_note'];

    protected $attributes = ['status' => 'draft', 'score' => null, 'submitted_at' => null, 'submitted_by' => null, 'reviewed_by' => null, 'reviewed_at' => null, 'review_note' => null];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'reviewed_at' => 'datetime', 'score' => 'integer'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(QualificationAnswer::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** The supplier may change answers until they are sent, and again after they are returned. */
    public function editable(): bool
    {
        return in_array($this->status, ['draft', 'returned'], true);
    }
}
