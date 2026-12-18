<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    use \App\Models\Concerns\LocalTimes;

    /** The four kinds of conversation and who reads each. */
    public const KINDS = ['direct' => 'Direct', 'group' => 'Group', 'supplier' => 'Supplier', 'document' => 'About a document'];

    /** Roles of your own organisation that write to each other. Supplier accounts only see their own conversations. */
    public const STAFF = ['admin', 'buyer', 'market_worker'];

    protected $fillable = ['supplier_id', 'created_by', 'subject', 'subject_ref_type', 'subject_ref_id', 'last_message_at', 'kind', 'description', 'direct_key'];
    protected $attributes = ['supplier_id' => null, 'subject_ref_type' => null, 'subject_ref_id' => null, 'last_message_at' => null, 'kind' => 'supplier', 'description' => null, 'direct_key' => null];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function reads(): HasMany
    {
        return $this->hasMany(ConversationRead::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(ConversationMember::class);
    }

    public function people(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'conversation_members')->withPivot('role', 'muted')->withTimestamps();
    }

    public function about(): \Illuminate\Database\Eloquent\Relations\MorphTo
    {
        return $this->morphTo('about', 'subject_ref_type', 'subject_ref_id');
    }

    /**
     * Who may read what. Direct chats and groups: only the people in them, administrators included.
     * Conversations with a supplier: the buyer side and that supplier. About a document: the people who joined
     * the thread, and joining needs the right to open the document.
     */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        $mine = fn (Builder $w) => $w->whereIn('conversations.kind', ['direct', 'group', 'document'])->whereExists(fn ($m) => $m->selectRaw('1')->from('conversation_members')->whereColumn('conversation_members.conversation_id', 'conversations.id')->where('conversation_members.user_id', $user->id));

        return match (true) {
            $user->isSourcing() => $q->where(fn (Builder $w) => $w->where('conversations.kind', 'supplier')->orWhere($mine)),
            $user->role === 'supplier' && $user->supplier_id !== null => $q->where('conversations.kind', 'supplier')->where('conversations.supplier_id', $user->supplier_id),
            in_array($user->role, self::STAFF, true) => $q->where($mine),
            default => $q->whereRaw('1 = 0'),
        };
    }

    public function isPrivate(): bool
    {
        return in_array($this->kind, ['direct', 'group'], true);
    }

    /** The name shown to this person: the colleague in a direct chat, otherwise the subject. */
    public function titleFor(User $user): string
    {
        if ($this->kind === 'direct') {
            $other = $this->people->firstWhere('id', '!=', $user->id) ?? $this->people->first();

            return $other?->name ?? 'Direct chat';
        }
        return $this->subject;
    }

    public function initials(): string
    {
        return collect(preg_split('/[\s,]+/u', trim($this->kind === 'supplier' ? (string) $this->supplier?->name : $this->subject)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    }
}
