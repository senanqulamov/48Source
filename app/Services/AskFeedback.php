<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\AssistantMessage;
use App\Models\AssistantReview;
use App\Models\User;
use Illuminate\Support\Facades\File;

/**
 * What people think of the helper's answers, kept so it can learn from them.
 *
 * An administrator reviews any answer (score 1 to 5, a comment, the answer it should have given) from the Ask page.
 * Other people say whether an answer helped and, when services.assistant.user_comments is switched on, comment on
 * their own answers and write the answer it should have given. That answer is only a suggestion: it never reaches
 * anybody until an administrator checks it and teaches it (the reviews tab, "Teach this answer"), because every fact
 * the helper gives comes from the handbook, an administrator's taught answer or the records. export() writes everything to one JSON line per answer, the
 * same format Claude's own reviews use (tests/Assistant/feedback/claude-reviews.jsonl).
 */
class AskFeedback
{
    public const DIR = 'ask-feedback';

    public function canComment(User $user, AssistantMessage $m): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return (bool) config('services.assistant.user_comments') && $m->user_id === $user->id;
    }

    /** Saves the reviewer's one review of the answer, replacing an earlier one. Empty fields keep nothing. */
    public function save(User $reviewer, AssistantMessage $m, array $d): AssistantReview
    {
        if (! $this->canComment($reviewer, $m)) {
            throw new BusinessRule('Only an administrator can review the helper\'s answers.');
        }
        $admin = $reviewer->isAdmin();
        $score = isset($d['score']) && $d['score'] !== '' && $d['score'] !== null ? (int) $d['score'] : null;
        if ($score !== null && ($score < 1 || $score > 5)) {
            throw new BusinessRule('The score is from 1 to 5.');
        }
        $comment = trim((string) ($d['comment'] ?? ''));
        $better = trim((string) ($d['corrected_answer'] ?? ''));
        $helpful = array_key_exists('helpful', $d) && $d['helpful'] !== '' && $d['helpful'] !== null ? (bool) (int) $d['helpful'] : null;
        if (mb_strlen($comment) > 2000 || mb_strlen($better) > 4000) {
            throw new BusinessRule('The comment can be 2000 characters long and the better answer 4000.');
        }
        if ($comment === '' && $better === '' && $score === null && $helpful === null) {
            throw new BusinessRule('Write a comment or the right answer, give a score or say whether the answer helped.');
        }

        $review = AssistantReview::updateOrCreate(
            ['assistant_message_id' => $m->id, 'reviewer_id' => $reviewer->id],
            ['source' => $admin ? 'admin' : 'user', 'score' => $admin ? $score : null, 'helpful' => $helpful,
                'comment' => $comment !== '' ? $comment : null, 'corrected_answer' => $better !== '' ? $better : null],
        );
        $this->refresh();

        return $review;
    }

    /**
     * Keeps storage/app/ask-feedback/feedback-latest.jsonl up to date after every rating, comment and review, so the
     * file always matches what people said. A failure to write never stops the person's action.
     */
    public static function latest(): string
    {
        return storage_path('app/'.self::DIR.'/feedback-latest.jsonl');
    }

    public function refresh(): void
    {
        try {
            // Tests write beside their own data, never over the real file.
            $this->export(false, null, app()->runningUnitTests() ? storage_path('framework/testing/feedback-latest.jsonl') : self::latest());
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Writes storage/app/ask-feedback/feedback-<date>.jsonl: every answer someone rated or reviewed (or, with $all,
     * every answer), newest last. Returns the path and the number of lines.
     */
    public function export(bool $all = false, ?string $since = null, ?string $to = null): array
    {
        $q = AssistantMessage::with(['user:id,role', 'reviews.reviewer:id,role'])->orderBy('id');
        if (! $all) {
            $q->where(fn ($w) => $w->whereNotNull('helpful')->orWhereHas('reviews'));
        }
        if ($since) {
            $q->where('created_at', '>=', $since);
        }
        $path = $to ?? storage_path('app/'.self::DIR.'/feedback-'.now()->format('Y-m-d').'.jsonl');
        File::ensureDirectoryExists(dirname($path));
        $n = 0;
        $out = fopen($path, 'w');
        $q->chunk(500, function ($rows) use ($out, &$n) {
            foreach ($rows as $m) {
                fwrite($out, json_encode($m->feedback(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
                $n++;
            }
        });
        fclose($out);

        return [$path, $n];
    }
}
