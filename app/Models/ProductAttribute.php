<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One characteristic of a product: a labelled value in a group, with an optional unit of measure. */
class ProductAttribute extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['product_id', 'group', 'label', 'value', 'uom', 'sort'];

    /** Groups in the order a spec sheet reads, with their display titles. */
    public const GROUPS = [
        'technical' => 'Technical specification',
        'identification' => 'Identification',
        'compliance' => 'Compliance and standards',
        'packaging' => 'Packaging and logistics',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
