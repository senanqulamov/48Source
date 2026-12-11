<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntegrationLog extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const STATUSES = ['pending' => 'Waiting to send', 'ok' => 'Delivered', 'failed' => 'Failed'];

    protected $fillable = ['direction', 'channel', 'event', 'reference', 'status', 'http_status', 'message', 'payload', 'webhook_id', 'api_key_id', 'attempts', 'next_try_at'];

    protected $attributes = ['status' => 'pending', 'reference' => null, 'http_status' => null, 'message' => null, 'payload' => null, 'webhook_id' => null, 'api_key_id' => null, 'attempts' => 0, 'next_try_at' => null];

    protected function casts(): array
    {
        return ['next_try_at' => 'datetime', 'attempts' => 'integer', 'http_status' => 'integer'];
    }

    public function webhook(): BelongsTo
    {
        return $this->belongsTo(Webhook::class);
    }

    public function apiKey(): BelongsTo
    {
        return $this->belongsTo(ApiKey::class);
    }
}
