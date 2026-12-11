<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Someone asked for a demonstration on the public page. */
class DemoRequest extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'closed' => 'Closed'];

    protected $attributes = ['status' => 'new', 'locale' => 'en', 'phone' => null, 'note' => null, 'handled_by' => null, 'handled_at' => null];

    protected $fillable = ['name', 'company', 'email', 'phone', 'note', 'locale', 'status', 'handled_by', 'handled_at'];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }
}
