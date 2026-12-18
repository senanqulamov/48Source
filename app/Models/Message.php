<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * One line of a conversation. Kinds: text (everybody in the conversation reads it), note (an internal note in a
 * conversation with a supplier, the supplier never gets it) and system (a line the program wrote, such as "added").
 */
class Message extends Model
{
    use \App\Models\Concerns\LocalTimes;

    /** Lines the program writes: what the person did. A second name or a title follows where the action has one. */
    public const LINES = [
        'created' => 'created the group', 'added' => 'added', 'removed' => 'removed', 'left' => 'left the group', 'renamed' => 'renamed the group to', 'owner' => 'handed the group over to',
        'approval_sent' => 'sent it for approval', 'approved' => 'approved a step', 'rejected' => 'did not approve it',
    ];

    protected $fillable = ['conversation_id', 'user_id', 'body', 'kind', 'reply_to_id', 'edited_at', 'deleted_at', 'pinned_at', 'pinned_by', 'mentions'];

    protected $attributes = ['kind' => 'text', 'reply_to_id' => null, 'edited_at' => null, 'deleted_at' => null, 'pinned_at' => null, 'pinned_by' => null, 'mentions' => null];

    protected function casts(): array
    {
        return ['edited_at' => 'datetime', 'deleted_at' => 'datetime', 'pinned_at' => 'datetime', 'mentions' => 'array'];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(MessageReaction::class);
    }

    public function files(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /** A line of the program: [what was done, the second name or title]. */
    public function line(): array
    {
        $data = (array) json_decode((string) $this->body, true);

        return [self::LINES[$data['k'] ?? ''] ?? '', (string) ($data['b'] ?? '')];
    }

    public function gone(): bool
    {
        return $this->deleted_at !== null;
    }

    /** Whether this message names the person, by name or with @everyone. */
    public function names(User|int $user): bool
    {
        $id = $user instanceof User ? $user->id : $user;

        return in_array($id, array_map('intval', $this->mentions ?? []), true);
    }
}
