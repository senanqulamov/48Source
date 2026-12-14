<?php

namespace App\Console\Commands;

use Database\Seeders\ProductSpecSeeder;
use Illuminate\Console\Command;

/** Fills catalogue products with their specification sheet. Safe to run on a live database: existing specs are kept unless --fresh is passed. */
class CatalogSpecs extends Command
{
    protected $signature = 'catalog:specs {--fresh : Clear and rebuild every product specification}';

    protected $description = 'Generate SAP-style product specification sheets for the catalogue';

    public function handle(): int
    {
        $made = ProductSpecSeeder::generate((bool) $this->option('fresh'));
        $this->info($made === 0 ? 'All products already have a specification sheet.' : "{$made} products given a specification sheet.");

        return self::SUCCESS;
    }
}
