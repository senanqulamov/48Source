<?php

namespace App\Console\Commands;

use App\Support\Setting;
use Illuminate\Console\Command;

class SetAttribution extends Command
{
    protected $signature = 'app:attribution {name? : The name displayed after "by"} {--remove : Remove the attribution}';

    protected $description = 'Set or remove the attribution displayed below the 48Source brand.';

    public function handle(): int
    {
        if ($this->option('remove')) {
            Setting::set('branding.attribution', '');
            $this->info('Attribution removed.');

            return self::SUCCESS;
        }

        $name = trim((string) $this->argument('name'));

        if ($name === '') {
            $this->error('Provide a name, for example: php artisan app:attribution maffin');

            return self::FAILURE;
        }

        if (mb_strlen($name) > 100) {
            $this->error('The attribution name may not exceed 100 characters.');

            return self::FAILURE;
        }

        Setting::set('branding.attribution', $name);
        $this->info("Attribution set to: by {$name}");

        return self::SUCCESS;
    }
}
