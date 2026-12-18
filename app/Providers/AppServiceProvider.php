<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\PurchaseOrder;
use App\Models\Quote;
use App\Models\Rfq;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Dates bound into queries are turned into UTC, the zone they are stored in (see UserTime).
        \Illuminate\Database\Connection::resolverFor('sqlite', fn ($pdo, $database, $prefix, $config) => new \App\Database\UtcSQLiteConnection($pdo, $database, $prefix, $config));
    }

    public function boot(): void
    {
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
        Model::preventAccessingMissingAttributes(! $this->app->isProduction());

        Relation::enforceMorphMap([
            'user' => User::class, 'demo_request' => \App\Models\DemoRequest::class, 'supplier' => Supplier::class, 'category' => Category::class,
            'rfq' => Rfq::class, 'quote' => Quote::class, 'purchase_order' => PurchaseOrder::class,
            'requisition' => \App\Models\Requisition::class, 'contract' => \App\Models\Contract::class, 'invoice' => \App\Models\Invoice::class, 'goods_receipt' => \App\Models\GoodsReceipt::class,
            'field_assessment' => \App\Models\FieldAssessment::class, 'rfi' => \App\Models\Rfi::class, 'conversation' => \App\Models\Conversation::class, 'contract_release' => \App\Models\ContractRelease::class, 'market_order' => \App\Models\MarketOrder::class, 'product' => \App\Models\Product::class,
            'payment_run' => \App\Models\PaymentRun::class, 'offer' => \App\Models\Offer::class, 'warehouse' => \App\Models\Warehouse::class, 'stock_count' => \App\Models\StockCount::class, 'contract_amendment' => \App\Models\ContractAmendment::class, 'supplier_qualification' => \App\Models\SupplierQualification::class, 'employee' => \App\Models\Employee::class, 'message' => \App\Models\Message::class,
        ]);

        // The password rule follows the security policy (Users & access, Security policy).
        Password::defaults(fn () => \App\Services\AccountSecurity::base());
        \App\Support\SecurityPolicy::applyLinkLifetime();

        // The Inspector checks a document right after it is saved (web requests only).
        \App\Inspector\Watch::register();

        // Other systems: 120 calls a minute per API key.
        RateLimiter::for('integrations', fn (Request $r) => Limit::perMinute(120)->by(hash('sha256', (string) $r->bearerToken()) ?: $r->ip()));

        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by(mb_strtolower((string) $r->input('email')).'|'.$r->ip()));

        // @perm('rfqs', 'C') ... @endperm
        Blade::if('perm', fn (string $module, string $ability = 'V') => (bool) auth()->user()?->allowed($module, $ability));
    }
}
