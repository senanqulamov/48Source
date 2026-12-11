<?php

namespace App\Inspector;

use Illuminate\Support\Facades\Log;

/**
 * After someone saves an order, invoice, payment run, contract or marketplace
 * order, that document alone is checked once the page has been sent, so a
 * figure that does not add up shows in the log the same day. Not during
 * artisan commands, seeding or tests.
 */
final class Watch
{
    public const DOCUMENTS = [
        \App\Models\PurchaseOrder::class => 'purchase_orders', \App\Models\Invoice::class => 'invoices', \App\Models\PaymentRun::class => 'payment_runs',
        \App\Models\Contract::class => 'contracts', \App\Models\MarketOrder::class => 'market_orders', \App\Models\Requisition::class => 'requisitions',
    ];

    /** @var array<string, true> */
    private static array $touched = [];

    public static function register(): void
    {
        if (app()->runningInConsole()) {
            return;
        }
        foreach (self::DOCUMENTS as $model => $table) {
            $model::saved(fn ($doc) => self::touch($table, (int) $doc->getKey()));
        }
    }

    private static function touch(string $table, int $id): void
    {
        if (! self::$touched) {
            app()->terminating(function () {
                $docs = self::$touched;
                self::$touched = [];
                foreach (array_keys($docs) as $doc) {
                    [$t, $id] = explode(':', $doc);
                    try {
                        app(Inspector::class)->document($t, (int) $id);
                    } catch (\Throwable $e) {
                        Log::warning('Inspector: could not check '.$doc.': '.$e->getMessage());
                    }
                }
            });
        }
        self::$touched["$table:$id"] = true;
    }
}
