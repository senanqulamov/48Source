<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuyingPolicy extends Model
{
    public const CHANNELS = ['catalogue' => 'Catalogue', 'contract' => 'Contract release', 'rfq' => 'Request for quotation', 'marketplace' => 'Marketplace'];

    protected $fillable = ['category_id', 'channel', 'preferred_supplier_id', 'contract_id', 'threshold_cents', 'require_quotes', 'note', 'is_active'];

    protected function casts(): array
    {
        return ['threshold_cents' => 'integer', 'require_quotes' => 'integer', 'is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function preferredSupplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'preferred_supplier_id');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function channelLabel(): string
    {
        return self::CHANNELS[$this->channel] ?? $this->channel;
    }
}
