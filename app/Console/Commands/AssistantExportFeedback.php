<?php

namespace App\Console\Commands;

use App\Services\AskFeedback;
use Illuminate\Console\Command;

/** Writes what people and administrators thought of the helper's answers to storage/app/ask-feedback/, one JSON line per answer. */
class AssistantExportFeedback extends Command
{
    protected $signature = 'assistant:export-feedback {--all : Every answer, also those nobody rated} {--since= : Only answers from this date (YYYY-MM-DD)} {--to= : Write to this file instead}';

    protected $description = 'Export the helper\'s answers with their ratings and reviews as JSON lines';

    public function handle(AskFeedback $fb): int
    {
        [$path, $n] = $fb->export((bool) $this->option('all'), $this->option('since') ?: null, $this->option('to') ?: null);
        $this->info("$n answers written to $path");

        return self::SUCCESS;
    }
}
