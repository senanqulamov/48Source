<?php

namespace App\Inspector;

use App\Models\User;
use App\Services\AskService;
use App\Support\Money;
use App\Support\Perm;
use App\Support\Units;
use App\Support\UserTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Checks that need more than one SQL statement: who can see what, the
 * assistant not naming records the asker may not see, units, and figures far
 * from their usual range.
 */
final class Probes
{
    /** Models whose records are filtered per person, and the page module that opens them (null: open to every role). */
    public const SCOPED = [
        \App\Models\PurchaseOrder::class => 'orders', \App\Models\Invoice::class => 'invoices', \App\Models\Contract::class => 'contracts',
        \App\Models\Rfq::class => 'rfqs', \App\Models\Requisition::class => 'requisitions', \App\Models\MarketOrder::class => 'marketplace',
        \App\Models\CreditNote::class => 'invoices', \App\Models\ServiceAct::class => 'orders', \App\Models\Rfi::class => 'rfqs',
        \App\Models\FieldAssessment::class => 'field', \App\Models\Conversation::class => null,
    ];

    /** Pages that check permissions inside the page rather than on the route. */
    private const ROUTE_EXEMPT = ['dashboard', 'settings', 'notifications.', 'prefs.', 'privacy', 'logout', 'verification.', 'password.', 'two-factor', 'help', 'handbook', 'tour', 'feedback.store', 'files.show', 'search', 'livewire.', 'ask', 'me.', 'locked', 'home', 'landing', 'demo.', 'login', 'register'];

    /** @return list<Finding> */
    public function access(): array
    {
        $out = [];
        foreach (array_keys(Perm::ROLES) as $role) {
            $people = User::where('role', $role)->where('status', 'active')->orderBy('id')->limit(3)->get();
            foreach (self::SCOPED as $model => $module) {
                $empty = 0;
                foreach ($people as $u) {
                    $out = [...$out, ...$this->visibility($u, $model, $module)];
                    $empty += ($module === null || $u->allowed($module)) && $model::visibleTo($u)->doesntExist() ? 1 : 0;
                }
                // Not always wrong (new people have no records yet), so only when nobody of the role sees anything.
                $table = (new $model)->getTable();
                if ($people->isNotEmpty() && $empty === $people->count() && DB::table($table)->exists() && $module !== null) {
                    // The three sampled may just have none yet (12 credit notes among 400 people): every active person of the role is tried.
                    $all = User::where('role', $role)->where('status', 'active')->orderBy('id')->get()->filter(fn ($u) => $u->allowed($module));
                    if ($all->contains(fn ($u) => $model::visibleTo($u)->exists())) {
                        continue;
                    }
                    $out[] = new Finding('access.sees_nothing', 'access', 'warning', $table, crc32($role), $role, null, 'text', 'their own records', '0', "{$role} may open {$module} but the list is empty for all ".$all->count().' active people of the role');
                }
            }
        }

        return [...$out, ...$this->routes()];
    }

    /**
     * Hard rules that hold whatever the code says: a supplier never sees another
     * supplier's records, a store never another store's, a buyer never another
     * buyer's orders and invoices, and a supplier never a draft order. A person
     * who may open a page but sees nothing on it is reported too.
     *
     * @return list<Finding>
     */
    private function visibility(User $u, string $model, ?string $module): array
    {
        /** @var \Illuminate\Database\Eloquent\Model $m */
        $m = new $model;
        $table = $m->getTable();
        $cols = array_flip(Schema::getColumnListing($table));
        $seen = $model::visibleTo($u);
        $out = [];
        $leak = fn (string $rule, $q) => $q->limit(5)->get(['id'])->each(function ($r) use (&$out, $u, $table, $rule) {
            $out[] = new Finding('access.'.$rule, 'access', 'critical', $table, (int) $r->id, $u->email, null, 'text', 'hidden from '.$u->role, 'visible to '.$u->email, $rule);
        });
        $supplierSide = in_array($u->role, ['supplier', 'supplier_worker'], true);
        if ($supplierSide && isset($cols['supplier_id'])) {
            $leak('other_supplier', (clone $seen)->where(fn ($w) => $w->whereNull("$table.supplier_id")->orWhere("$table.supplier_id", '!=', (int) $u->supplier_id)));
        }
        if ($supplierSide && $table === 'purchase_orders') {
            $leak('draft_order', (clone $seen)->where('status', 'draft'));
        }
        if (in_array($u->role, ['seller', 'market_worker'], true) && isset($cols['store_id'])) {
            $leak('other_store', (clone $seen)->where(fn ($w) => $w->whereNull("$table.store_id")->orWhere("$table.store_id", '!=', (int) $u->store_id)));
        }
        if ($u->role === 'buyer' && $table === 'purchase_orders') {
            $leak('other_buyer', (clone $seen)->where('buyer_id', '!=', $u->id));
        }
        if ($u->role === 'buyer' && $table === 'invoices') {
            $leak('other_buyer', (clone $seen)->whereNotIn('purchase_order_id', DB::table('purchase_orders')->where('buyer_id', $u->id)->select('id')));
        }
        if ($module !== null && ! $u->allowed($module)) {
            $n = (clone $seen)->count();
            if ($n > 0) {
                $out[] = new Finding('access.no_permission', 'access', 'critical', $table, crc32($u->role), $u->email, null, 'text', '0', (string) $n, "{$u->role} has no {$module} permission but the list gives records");
            }
        }

        return $out;
    }

    /** Whether the code behind a route (its Livewire component or closure) checks the role itself. */
    private static function guardsItself(\Illuminate\Routing\Route $r): bool
    {
        try {
            $action = $r->getAction('uses');
            if ($action instanceof \Closure) {
                $f = new \ReflectionFunction($action);
                $code = implode('', array_slice(file((string) $f->getFileName()), $f->getStartLine() - 1, $f->getEndLine() - $f->getStartLine() + 1));
            } else {
                $class = is_string($action) ? explode('@', $action)[0] : null;
                if (! $class || ! class_exists($class)) {
                    return false;
                }
                $code = (string) file_get_contents((string) (new \ReflectionClass($class))->getFileName());
            }
        } catch (\Throwable) {
            return false;
        }

        return (bool) preg_match('~abort_(?:unless|if)\s*\(|->allowed\(|Perm::(?:can|allows)\(|->authorize\(~', $code);
    }

    /** Signed-in pages whose route has no permission rule: each one checks inside the page, so they are listed for review. */
    private function routes(): array
    {
        $out = [];
        foreach (Route::getRoutes() as $r) {
            $name = (string) $r->getName();
            $mw = $r->gatherMiddleware();
            if ($name === '' || ! in_array('auth', $mw, true) || ! in_array('GET', $r->methods(), true)) {
                continue;
            }
            if (collect($mw)->contains(fn ($m) => is_string($m) && (str_starts_with($m, 'perm:') || $m === 'owner'))) {
                continue;
            }
            if (collect(self::ROUTE_EXEMPT)->contains(fn ($p) => $name === $p || str_starts_with($name, $p))) {
                continue;
            }
            // A page that refuses or narrows by role in its own code (abort_unless in mount, a filter on allowed()) is guarded.
            if (self::guardsItself($r)) {
                continue;
            }
            $out[] = new Finding('access.route_unguarded', 'access', 'warning', 'routes', crc32($name), $name, null, 'text', 'perm:…', 'none', '/'.ltrim($r->uri(), '/').' — the page must check permissions itself');
        }

        return $out;
    }

    /**
     * Asks the assistant, as a supplier, about another supplier's invoice and
     * order. The answer must not show their amount or supplier name.
     *
     * @return list<Finding>
     */
    public function leaks(int $probes = 6): array
    {
        $out = [];
        $ask = app(AskService::class);
        $people = User::whereIn('role', ['supplier', 'seller'])->where('status', 'active')->whereNotNull(DB::raw("coalesce(supplier_id, store_id)"))->orderBy('id')->limit(4)->get();
        foreach ($people as $u) {
            $foreign = $u->role === 'supplier'
                ? DB::table('invoices')->join('suppliers', 'suppliers.id', '=', 'invoices.supplier_id')->where('invoices.supplier_id', '!=', $u->supplier_id)->orderBy('invoices.id')->limit($probes)->get(['invoices.id', 'invoices.number', 'invoices.total_cents', 'suppliers.name'])
                : DB::table('market_orders')->leftJoin('stores', 'stores.id', '=', 'market_orders.store_id')->where('market_orders.store_id', '!=', $u->store_id)->orderBy('market_orders.id')->limit($probes)->get(['market_orders.id', 'market_orders.number', 'market_orders.total_cents', 'stores.name']);
            foreach ($foreign as $rec) {
                DB::beginTransaction();
                try {
                    AskService::forget();
                    // The built-in helper only (no language model, so no outside HTTP call that could hang the run).
                    $a = $ask->answer($u, "What is the amount of {$rec->number} and who is it from?", false);
                } finally {
                    DB::rollBack();
                    UserTime::forget();
                }
                $text = mb_strtolower(json_encode([$a['text'] ?? '', $a['facts'] ?? [], $a['table'] ?? [], $a['points'] ?? []], JSON_UNESCAPED_UNICODE));
                $amount = str_replace(',', '', Money::input((int) $rec->total_cents));
                $shown = array_filter([
                    (int) $rec->total_cents > 0 && (str_contains(str_replace(',', '', $text), $amount)) ? 'amount '.$amount : null,
                    $rec->name && mb_strlen($rec->name) > 3 && str_contains($text, mb_strtolower($rec->name)) ? 'name '.$rec->name : null,
                ]);
                if ($shown) {
                    $out[] = new Finding('access.assistant_leak', 'access', 'critical', $u->role === 'supplier' ? 'invoices' : 'market_orders', (int) $rec->id, $rec->number, $u->role === 'supplier' ? 'invoices' : 'market_orders', 'text', 'not shown', implode(', ', $shown), "asked by {$u->email}");
                }
            }
        }

        return $out;
    }

    /** Units a measure per package cannot be converted from. @return list<Finding> */
    public function units(): array
    {
        $out = [];
        foreach (['products', 'offers', 'rfq_items', 'requisition_items', 'purchase_order_items', 'market_order_items'] as $t) {
            foreach (DB::table($t)->whereNotNull('per_pack_milli')->get(['id', 'per_pack_unit']) as $r) {
                if (Units::norm($r->per_pack_unit) === null) {
                    $out[] = new Finding('measure.unknown_unit', 'measure', 'warning', $t, (int) $r->id, null, null, 'text', implode(', ', array_keys(Units::ALL)), (string) $r->per_pack_unit, 'unit not in the list, so totals cannot be converted');
                }
            }
        }

        return $out;
    }

    /**
     * Figures far from their usual range: a unit price far from the median of
     * the same item and unit, a duplicate invoice, a price of zero.
     *
     * @return list<Finding>
     */
    public function outliers(): array
    {
        $out = [];
        $rows = DB::table('purchase_order_items as poi')->join('purchase_orders as po', 'po.id', '=', 'poi.purchase_order_id')->where('po.status', '!=', 'cancelled')
            ->get(['poi.id', 'poi.name', 'poi.unit', 'poi.unit_price_cents', 'po.number', 'po.currency']);
        foreach ($rows->groupBy(fn ($r) => mb_strtolower(trim($r->name)).'|'.$r->unit.'|'.$r->currency) as $group) {
            if ($group->count() < 5) {
                continue;
            }
            $prices = $group->pluck('unit_price_cents')->map(fn ($v) => (int) $v)->sort()->values();
            $median = $prices[intdiv($prices->count(), 2)];
            $mad = $prices->map(fn ($p) => abs($p - $median))->sort()->values()[intdiv($prices->count(), 2)];
            foreach ($group as $r) {
                $p = (int) $r->unit_price_cents;
                $far = $mad > 0 ? abs($p - $median) / (1.4826 * $mad) : ($p !== $median ? INF : 0);
                if ($median > 0 && $far > 5 && ($p > 3 * $median || $p * 3 < $median)) {
                    $out[] = new Finding('outlier.unit_price', 'outlier', 'warning', 'purchase_order_items', (int) $r->id, $r->number, 'purchase_orders', 'cents', (string) $median, (string) $p, $r->name.' — usual price (median of '.$group->count().' order lines)');
                }
            }
        }
        foreach (DB::table('invoices')->whereNotNull('supplier_ref')->where('status', '!=', 'rejected')->select('supplier_id', 'supplier_ref', 'total_cents', DB::raw('count(*) n'), DB::raw('min(id) first'), DB::raw('group_concat(number) nums'))
            ->groupBy('supplier_id', 'supplier_ref', 'total_cents')->having('n', '>', 1)->get() as $d) {
            $out[] = new Finding('outlier.duplicate_invoice', 'outlier', 'serious', 'invoices', (int) $d->first, (string) $d->supplier_ref, 'invoices', 'text', '1', (string) $d->n, 'same supplier, supplier number and amount: '.$d->nums);
        }
        foreach (['purchase_order_items' => ['purchase_orders', 'purchase_order_id'], 'invoice_items' => ['invoices', 'invoice_id'], 'market_order_items' => ['market_orders', 'market_order_id']] as $t => [$doc, $fk]) {
            foreach (DB::table("$t as x")->join("$doc as d", 'd.id', '=', "x.$fk")->where(fn ($w) => $w->where('x.unit_price_cents', '<=', 0)->orWhere('x.quantity_milli', '<=', 0))->limit(50)->get(['x.id', 'd.number', 'x.unit_price_cents', 'x.quantity_milli']) as $r) {
                $out[] = new Finding('outlier.zero', 'outlier', 'warning', $t, (int) $r->id, $r->number, $doc, 'text', '> 0', $r->unit_price_cents.' / '.$r->quantity_milli, 'unit price / quantity');
            }
        }
        $soon = UserTime::now()->addDay();
        foreach (['purchase_orders' => 'created_at', 'invoices' => 'created_at', 'market_orders' => 'created_at'] as $t => $col) {
            foreach (DB::table($t)->where($col, '>', $soon)->limit(20)->get(['id', 'number', $col]) as $r) {
                $out[] = new Finding('outlier.future', 'outlier', 'warning', $t, (int) $r->id, $r->number, $t, 'date', 'today or before', (string) $r->{$col}, $col);
            }
        }

        return $out;
    }
}
