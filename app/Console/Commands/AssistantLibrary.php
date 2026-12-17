<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AskLibrary;
use Illuminate\Console\Command;

/**
 * The knowledge library of Ask 48Source (resources/assistant/knowledge): builds its search index and shows what a
 * question finds in it.
 *
 *   php artisan assistant:library                                   build the index and print its size
 *   php artisan assistant:library --ask="How do I pay invoices?"    the passages a question finds
 *   php artisan assistant:library --ask="..." --as=buyer --lang=az  for one role (or an account's email), in one language
 */
class AssistantLibrary extends Command
{
    protected $signature = 'assistant:library {--ask= : Show the passages found for this question} {--as=admin : A role or the email of an account} {--lang=en : en, az or ru}';

    protected $description = 'Build the search index of the assistant knowledge library, or show what a question finds in it';

    public function handle(AskLibrary $library): int
    {
        if (! AskLibrary::enabled()) {
            $this->error('The knowledge library is off (ASSISTANT_LIBRARY=false) or resources/assistant/knowledge is missing.');

            return self::FAILURE;
        }
        $question = trim((string) $this->option('ask'));
        if ($question === '') {
            AskLibrary::forget();
            $rows = [];
            foreach ($library->stats() as $lang => $s) {
                $rows[] = [$lang, $s['files'], $s['passages'], $s['words']];
            }
            $this->table(['Language', 'Files', 'Passages', 'Different words'], $rows);
            $this->info('The index is ready.');

            return self::SUCCESS;
        }
        $as = (string) $this->option('as');
        $user = str_contains($as, '@') ? User::where('email', $as)->first() : User::where('role', $as)->orderBy('id')->first();
        if (! $user) {
            $this->error('No account found for "'.$as.'".');

            return self::FAILURE;
        }
        $found = $library->search($user, $question, (string) $this->option('lang'), 6, 7000);
        if (! $found) {
            $this->warn('Nothing found.');

            return self::SUCCESS;
        }
        foreach ($found as $i => $p) {
            $this->line('');
            $this->info('['.($i + 1).'] '.$p['title'].'   ('.$p['file'].', score '.$p['score'].')');
            $this->line($p['text']);
        }

        return self::SUCCESS;
    }
}
