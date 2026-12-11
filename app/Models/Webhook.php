<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An address that is told when something happens. Every message is signed with the secret. */
class Webhook extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const EVENTS = [
        'order.issued' => 'Purchase order issued', 'order.cancelled' => 'Purchase order cancelled', 'receipt.posted' => 'Goods receipt recorded',
        'invoice.approved' => 'Invoice approved for payment', 'invoice.paid' => 'Invoice paid', 'supplier.approved' => 'Supplier approved',
    ];

    protected $fillable = ['name', 'url', 'secret', 'events', 'is_active', 'failures', 'last_ok_at'];

    protected $attributes = ['is_active' => true, 'failures' => 0, 'last_ok_at' => null];

    protected $hidden = ['secret'];

    protected function casts(): array
    {
        return ['events' => 'array', 'secret' => 'encrypted', 'is_active' => 'boolean', 'failures' => 'integer', 'last_ok_at' => 'datetime'];
    }
}
