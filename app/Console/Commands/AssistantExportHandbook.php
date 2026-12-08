<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AskService;
use App\Support\Handbook;
use App\Support\HandbookContent;
use Illuminate\Console\Command;

/**
 * Writes the handbook topics of every role in English, Azerbaijani and Russian, and the example questions of the
 * training split, for the semantic index of Ask 48Source (tools/ask_ml/build_index.py).
 *
 *   php artisan assistant:export-handbook
 *
 * Output in storage/app/ask-ml/: handbook.json ({role: {lang: {id: {kind,title,show,body}}}}) and examples.jsonl
 * ({role, lang, id, text}). Only questions marked "train" become examples, so the test split stays unseen.
 */
class AssistantExportHandbook extends Command
{
    protected $signature = 'assistant:export-handbook';

    protected $description = 'Export the handbook topics and training questions for the semantic search of Ask 48Source.';

    public function handle(AskService $ask): int
    {
        $dir = storage_path('app/ask-ml');
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $out = [];
        $users = [];
        $roles = User::query()->select('role')->distinct()->pluck('role')->all();
        foreach ($roles as $role) {
            $user = $users[$role] = User::where('role', $role)->orderBy('id')->first();
            AskService::forget();
            foreach (AskService::LANGS as $lang) {
                $out[$role][$lang] = $ask->documents($user, $lang);
            }
            $this->line(sprintf('%-16s %d topics', $role, count($out[$role]['en'])));
        }
        file_put_contents("$dir/handbook.json", json_encode($out, JSON_UNESCAPED_UNICODE));

        // Training questions with one plain topic id as the answer: "~^(step:rfq:0|can:rfqs:0)$~" gives step:rfq:0.
        $examples = [];
        $sources = [base_path('tests/Assistant/eval/questions.jsonl'), base_path('tests/Assistant/bank/questions.jsonl')];
        foreach ($sources as $file) {
            if (! is_file($file)) {
                continue;
            }
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $row = json_decode($line, true);
                if (! is_array($row) || ($row['split'] ?? 'train') !== 'train' || ($row['expected']['type'] ?? '') !== 'handbook') {
                    continue;
                }
                $key = (string) ($row['expected']['key'] ?? '');
                $ids = preg_match('~^\~\^\((.+)\)\$\~$~', $key, $m) ? explode('|', $m[1]) : [trim($key, '~^$')];
                $id = str_replace('\\', '', $ids[0]);
                $role = $row['role'] ?? 'buyer';
                // Expected keys number the FAQ as HandbookContent::FAQ does; the topics of a role number its own FAQ list.
                if (preg_match('~^faq:(\d+)$~', $id, $f)) {
                    $q = HandbookContent::FAQ[(int) $f[1]]['q'] ?? null;
                    $local = $q === null || ! isset($users[$role]) ? false : array_search($q, array_column(Handbook::for($users[$role])['faq'], 'q'), true);
                    if ($local === false) {
                        continue;
                    }
                    $id = 'faq:'.$local;
                }
                if (! isset($out[$role]['en'][$id])) {
                    continue;
                }
                // The group lets a calibration run leave out every wording of the need being asked (EVAL_HOLDOUT).
                $examples[] = json_encode(['role' => $role, 'lang' => $row['lang'], 'id' => $id, 'text' => $row['text'], 'group' => $row['group'] ?? $row['id']], JSON_UNESCAPED_UNICODE);
            }
        }
        file_put_contents("$dir/examples.jsonl", implode("\n", $examples)."\n");
        $this->info(count($examples).' training questions; written to '.$dir);

        return self::SUCCESS;
    }
}
