<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeDocument extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const KINDS = ['contract' => 'Contract', 'certificate' => 'Certificate', 'identity' => 'Identity', 'medical' => 'Medical', 'other' => 'Other'];

    protected $fillable = ['employee_id', 'kind', 'name', 'path', 'original_name', 'size', 'valid_until', 'restricted', 'uploaded_by'];

    protected $attributes = ['restricted' => false, 'size' => 0];

    protected function casts(): array
    {
        return ['valid_until' => 'date', 'restricted' => 'boolean', 'size' => 'integer'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** Days until it stops being valid; negative when it already has; null when it never does. */
    public function daysLeft(): ?int
    {
        return $this->valid_until ? (int) today()->diffInDays($this->valid_until, false) : null;
    }
}
