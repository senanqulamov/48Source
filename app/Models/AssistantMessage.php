<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One question to the built-in helper and the answer it gave. */
class AssistantMessage extends Model
{
    use \App\Models\Concerns\LocalTimes;

    protected $fillable = ['user_id', 'question', 'lang', 'kind', 'topic', 'confident', 'answer', 'helpful'];

    protected $attributes = ['topic' => null, 'confident' => true, 'helpful' => null];

    protected function casts(): array
    {
        return ['answer' => 'array', 'confident' => 'boolean', 'helpful' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(AssistantReview::class);
    }

    /** The answer as plain text, the way it was shown: title, text, figures, table, steps and points. */
    public function plain(): string
    {
        $a = $this->answer ?? [];
        $out = [];
        if (($a['title'] ?? '') !== '') {
            $out[] = $a['title'];
        }
        foreach ($a['text'] ?? [] as $t) {
            $out[] = $t;
        }
        foreach ($a['facts'] ?? [] as $f) {
            $out[] = $f[0].': '.$f[1].(empty($f[2]) ? '' : ' ('.$f[2].')');
        }
        if (! empty($a['table']['rows'])) {
            $out[] = implode(' | ', $a['table']['head'] ?? []);
            foreach ($a['table']['rows'] as $row) {
                $out[] = implode(' | ', array_map(fn ($c) => is_array($c) ? $c[0] : (string) $c, $row));
            }
        }
        foreach ($a['steps'] ?? [] as $i => $s) {
            $out[] = ($i + 1).'. '.(($s['who'] ?? '') !== '' ? '['.$s['who'].'] ' : '').$s['text'];
        }
        foreach ($a['points'] ?? [] as $p) {
            $out[] = '- '.$p;
        }

        return implode("\n", $out);
    }

    /**
     * One line of the feedback file, the same shape for every reviewer (administrator, person, Claude):
     * what was asked, how the helper got there, what it said, and what people thought of it. No names or e-mails.
     */
    public function feedback(): array
    {
        $a = $this->answer ?? [];

        return [
            'message_id' => $this->id,
            'asked_at' => $this->created_at?->toIso8601String(),
            'role' => $this->user?->role,
            'lang' => $this->lang,
            'question' => $this->question,
            'kind' => $this->kind,
            'topic' => $this->topic,
            'route' => $a['route'] ?? null,
            'confident' => $this->confident,
            'ml' => $a['ctx']['ml'] ?? null,
            'answer' => $this->plain(),
            'helpful' => $this->helpful,
            'reviews' => $this->reviews->sortBy('id')->map(fn (AssistantReview $r) => [
                'source' => $r->source,
                'reviewer_role' => $r->reviewer?->role,
                'score' => $r->score,
                'helpful' => $r->helpful,
                'comment' => $r->comment,
                'corrected_answer' => $r->corrected_answer,
                'at' => $r->updated_at?->toIso8601String(),
            ])->values()->all(),
        ];
    }
}
