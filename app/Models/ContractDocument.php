<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One version of a file on a contract. A new version of the same document shares its group. */
class ContractDocument extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const KINDS = ['draft' => 'Draft', 'signed' => 'Signed copy', 'annex' => 'Annex', 'other' => 'Other'];

    /** Kinds the supplier may see. Drafts stay with the buyer. */
    public const SHARED = ['signed', 'annex'];

    protected $fillable = ['contract_id', 'group_id', 'version', 'kind', 'title', 'path', 'original_name', 'size', 'note', 'is_current', 'uploaded_by'];

    protected $attributes = ['group_id' => null, 'version' => 1, 'kind' => 'draft', 'size' => 0, 'note' => null, 'is_current' => true, 'uploaded_by' => null];

    protected function casts(): array
    {
        return ['version' => 'integer', 'size' => 'integer', 'is_current' => 'boolean'];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function signatures(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ContractSignature::class);
    }

    public function sizeLabel(): string
    {
        return $this->size >= 1048576 ? number_format($this->size / 1048576, 1).' MB' : max(1, intdiv($this->size, 1024)).' KB';
    }
}
