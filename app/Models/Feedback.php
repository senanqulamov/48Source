<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One piece of feedback sent from a page: the text, the page, the place that was pointed at and an optional file. */
class Feedback extends Model
{
    use \App\Models\Concerns\LocalTimes;

    public const KINDS = ['problem' => 'Something is wrong', 'idea' => 'An idea', 'question' => 'A question', 'praise' => 'I like this'];

    public const STATUSES = ['new' => 'New', 'seen' => 'Seen', 'done' => 'Done'];

    protected $table = 'feedback';

    protected $fillable = ['user_id', 'kind', 'message', 'url', 'page_title', 'element', 'context', 'file_path', 'file_name', 'status', 'admin_note', 'handled_by', 'handled_at'];

    protected $attributes = ['status' => 'new', 'kind' => 'idea'];

    protected function casts(): array
    {
        return ['context' => 'array', 'handled_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? 'An idea';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? 'New';
    }

    public function isImage(): bool
    {
        return (bool) preg_match('/\.(png|jpe?g|webp)$/i', (string) $this->file_path);
    }
}
