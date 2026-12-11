<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One answer. The question text is copied, so a later change of the form does not rewrite what the supplier answered. */
class QualificationAnswer extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['supplier_qualification_id', 'qualification_question_id', 'section', 'question', 'type', 'weight', 'value', 'path', 'original_name', 'verdict', 'reviewer_note'];

    protected $attributes = ['weight' => 1, 'value' => null, 'path' => null, 'original_name' => null, 'verdict' => null, 'reviewer_note' => null, 'qualification_question_id' => null];

    protected function casts(): array
    {
        return ['weight' => 'integer'];
    }

    public function qualification(): BelongsTo
    {
        return $this->belongsTo(SupplierQualification::class, 'supplier_qualification_id');
    }

    public function filled(): bool
    {
        return $this->type === 'file' ? $this->path !== null : trim((string) $this->value) !== '';
    }
}
