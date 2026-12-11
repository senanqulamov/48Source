<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A party confirmed a contract document in the application, with its password. Not a qualified electronic signature. */
class ContractSignature extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['contract_document_id', 'user_id', 'party', 'name', 'file_hash', 'ip', 'signed_at'];

    protected $attributes = ['user_id' => null, 'ip' => null];

    protected function casts(): array
    {
        return ['signed_at' => 'datetime'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(ContractDocument::class, 'contract_document_id');
    }
}
