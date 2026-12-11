<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A review of one answer of the helper: score 1 to 5, a comment and, when it was wrong, the answer it should have given. */
class AssistantReview extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['assistant_message_id', 'reviewer_id', 'source', 'score', 'helpful', 'comment', 'corrected_answer'];

    protected function casts(): array
    {
        return ['score' => 'integer', 'helpful' => 'boolean'];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(AssistantMessage::class, 'assistant_message_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
