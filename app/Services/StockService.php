<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\MarketOrder;
use App\Models\Offer;
use App\Models\Sequence;
use App\Models\StockCount;
use App\Models\StockLevel;
use App\Models\StockMove;
use App\Models\Store;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Notifier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Stock of a store: what is on hand in each warehouse, what is reserved for marketplace orders and every movement that changed it.
 * The quantity buyers can order (offers.stock_milli) is always on hand minus reserved, added up over the store's warehouses.
 * All quantities are whole thousandths; costs are whole cents.
 */
class StockService
{
    /** True while this service writes offers.stock_milli itself, so the write is not read as a manual change. */
    private static bool $syncing = false;

    private static bool $adopting = false;

    /** Sellers manage the stock of their own store; an administrator may manage any store. */
    public function canManage(User $user, int $storeId): bool
    {
        if ($user->isAdmin()) {
            return $user->allowed('marketplace', 'E');
        }

        return $user->role === 'seller' && $user->store_id === $storeId && $user->allowed('catalog', 'E');
    }

    private function guard(User $user, int $storeId): void
    {
        if (! $this->canManage($user, $storeId)) {
            throw new BusinessRule('You cannot change the stock of this store.');
        }
    }

    private function qty(?string $typed, string $what = 'The quantity'): int
    {
        try {
            $q = Money::parseQty(trim((string) $typed));
        } catch (InvalidArgumentException) {
            throw new BusinessRule("{$what} is not a number.");
        }
        if ($q === null || $q <= 0) {
            throw new BusinessRule("{$what} must be above zero.");
        }

        return $q;
    }

    /** The warehouse a store uses when nothing else is said. Made on first use. */
    public function mainWarehouse(int $storeId): Warehouse
    {
        return Warehouse::where('store_id', $storeId)->where('status', 'active')->orderByDesc('is_default')->orderBy('id')->first()
            ?? Warehouse::create(['store_id' => $storeId, 'code' => $this->nextCode($storeId), 'name' => 'Main warehouse', 'is_default' => true])->fresh();
    }

    private function nextCode(int $storeId): string
    {
        $n = Warehouse::where('store_id', $storeId)->count();
        do {
            $code = 'WH-'.str_pad((string) ++$n, 2, '0', STR_PAD_LEFT);
        } while (Warehouse::where('store_id', $storeId)->where('code', $code)->exists());

        return $code;
    }

    /** @param array{name?:string,code?:string,address?:string,keeper?:string} $data */
    public function saveWarehouse(User $user, int $storeId, array $data, ?Warehouse $warehouse = null): Warehouse
    {
        $this->guard($user, $storeId);
        if ($warehouse && $warehouse->store_id !== $storeId) {
            throw new BusinessRule('This warehouse belongs to another store.');
        }
        $name = trim((string) ($data['name'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            throw new BusinessRule('Give the warehouse a name of 2 to 120 characters.');
        }
        $code = mb_strtoupper(trim((string) ($data['code'] ?? ''))) ?: ($warehouse?->code ?? $this->nextCode($storeId));
        if (! preg_match('/^[A-Z0-9][A-Z0-9._-]{1,19}$/', $code)) {
            throw new BusinessRule('The code needs 2 to 20 letters, digits, dots or dashes.');
        }
        if (Warehouse::where('store_id', $storeId)->where('code', $code)->when($warehouse, fn ($q) => $q->whereKeyNot($warehouse->id))->exists()) {
            throw new BusinessRule("Code {$code} is already used by another warehouse.");
        }
        $fields = ['code' => $code, 'name' => $name, 'address' => trim((string) ($data['address'] ?? '')) ?: null, 'keeper' => trim((string) ($data['keeper'] ?? '')) ?: null];
        if ($warehouse) {
            $warehouse->update($fields);
        } else {
            $warehouse = Warehouse::create($fields + ['store_id' => $storeId, 'is_default' => ! Warehouse::where('store_id', $storeId)->where('status', 'active')->exists()]);
        }
        Audit::log('Stock', "Saved warehouse {$code}", $warehouse, $code);

        return $warehouse->fresh();
    }

    public function makeDefault(User $user, Warehouse $warehouse): Warehouse
    {
        $this->guard($user, $warehouse->store_id);
        if ($warehouse->status !== 'active') {
            throw new BusinessRule('A closed warehouse cannot be the main one.');
        }
        DB::transaction(function () use ($warehouse) {
            Warehouse::where('store_id', $warehouse->store_id)->update(['is_default' => false]);
            $warehouse->update(['is_default' => true]);
        });

        return $warehouse;
    }

    /** A warehouse can be closed once it is empty. Its history stays. */
    public function closeWarehouse(User $user, Warehouse $warehouse): Warehouse
    {
        $this->guard($user, $warehouse->store_id);
        if ($warehouse->status === 'closed') {
            $warehouse->update(['status' => 'active']);

            return $warehouse;
        }
        if ($warehouse->is_default) {
            throw new BusinessRule('Choose another main warehouse first.');
        }
        if (StockLevel::where('warehouse_id', $warehouse->id)->where(fn ($q) => $q->where('on_hand_milli', '!=', 0)->orWhere('reserved_milli', '!=', 0))->exists()) {
            throw new BusinessRule('Move or write off the stock of this warehouse first.');
        }
        if (StockCount::where('warehouse_id', $warehouse->id)->where('status', 'counting')->exists()) {
            throw new BusinessRule('Finish the stock count of this warehouse first.');
        }
        $warehouse->update(['status' => 'closed']);
        Audit::log('Stock', "Closed warehouse {$warehouse->code}", $warehouse, $warehouse->code);

        return $warehouse;
    }

    private function sameStore(Offer $offer, Warehouse $warehouse): void
    {
        if ($offer->store_id !== $warehouse->store_id) {
            throw new BusinessRule('This warehouse belongs to another store.');
        }
        if ($warehouse->status !== 'active') {
            throw new BusinessRule("{$warehouse->name} is closed.");
        }
    }

    /** The stock row of a product in a warehouse, locked for the running transaction. */
    private function level(Offer $offer, Warehouse $warehouse): StockLevel
    {
        $this->adopt($offer);
        StockLevel::firstOrCreate(['offer_id' => $offer->id, 'warehouse_id' => $warehouse->id], ['store_id' => $offer->store_id]);

        return StockLevel::where('offer_id', $offer->id)->where('warehouse_id', $warehouse->id)->lockForUpdate()->first();
    }

    /**
     * Stock that was written straight onto the offer (an import, a script) has no warehouse row.
     * Before anything is posted it gets one in the main warehouse, so a first receipt adds to it.
     */
    private function adopt(Offer $offer): void
    {
        $have = (int) Offer::whereKey($offer->id)->value('stock_milli');
        if (self::$adopting || $have <= 0 || StockLevel::where('offer_id', $offer->id)->exists()) {
            return;
        }
        $main = $this->mainWarehouse($offer->store_id);
        $level = StockLevel::create(['offer_id' => $offer->id, 'warehouse_id' => $main->id, 'store_id' => $offer->store_id, 'on_hand_milli' => $have]);
        StockMove::create(['store_id' => $offer->store_id, 'offer_id' => $offer->id, 'warehouse_id' => $main->id, 'type' => 'opening', 'quantity_milli' => $have,
            'reserved_milli' => 0, 'balance_milli' => $level->on_hand_milli, 'reason' => 'Stock found on the price list', 'user_id' => null]);
    }

    /** Every product with stock on its offer and no warehouse row gets one. Returns how many were fixed. */
    public function adoptMissing(?int $storeId): int
    {
        $n = 0;
        Offer::where('stock_milli', '>', 0)->when($storeId, fn ($q) => $q->where('store_id', $storeId))
            ->whereNotIn('id', StockLevel::select('offer_id'))->orderBy('id')->get()->each(function (Offer $offer) use (&$n) {
                DB::transaction(fn () => $this->adopt($offer));
                $n++;
            });

        return $n;
    }

    /** Change a stock row and write the ledger line for it. */
    private function post(StockLevel $level, string $type, int $qty, int $reserved, ?User $user, array $extra = []): StockMove
    {
        $before = $level->available();
        if ($level->on_hand_milli + $qty < 0) {
            throw new BusinessRule('There is not that much on hand.');
        }
        if ($level->reserved_milli + $reserved < 0) {
            throw new BusinessRule('There is not that much reserved.');
        }
        if ($qty < 0 && $reserved >= 0 && $level->on_hand_milli + $qty < $level->reserved_milli + $reserved) {
            $free = Money::qty(max(0, $before));
            throw new BusinessRule("Only {$free} are free. The rest is reserved for orders.");
        }
        $level->update(['on_hand_milli' => $level->on_hand_milli + $qty, 'reserved_milli' => $level->reserved_milli + $reserved]);
        $move = StockMove::create($extra + ['store_id' => $level->store_id, 'offer_id' => $level->offer_id, 'warehouse_id' => $level->warehouse_id, 'type' => $type,
            'quantity_milli' => $qty, 'reserved_milli' => $reserved, 'balance_milli' => $level->on_hand_milli, 'user_id' => $user?->id]);
        $this->sync($level->offer_id);
        if ($level->reorder_milli !== null && $before >= $level->reorder_milli && $level->available() < $level->reorder_milli) {
            $offer = Offer::with('product:id,name,unit')->find($level->offer_id);
            Notifier::send(User::where('store_id', $level->store_id)->where('role', 'seller')->where('status', 'active')->get(),
                "Low stock: {$offer->product->name} has ".Money::qty(max(0, $level->available()))." {$offer->product->unit} free.", route('market.stock', ['tab' => 'reorder']), 'Stock');
        }

        return $move;
    }

    /** Bring the quantity buyers can order in line with the warehouses. */
    public function sync(int $offerId): void
    {
        $free = (int) StockLevel::where('offer_id', $offerId)->selectRaw('COALESCE(SUM(on_hand_milli - reserved_milli), 0) as free')->value('free');
        self::$syncing = true;
        try {
            Offer::whereKey($offerId)->update(['stock_milli' => max(0, $free)]);
        } finally {
            self::$syncing = false;
        }
    }

    /**
     * Called whenever an offer is saved. A stock number written straight onto the offer (price list, import, seeding)
     * becomes a movement in the main warehouse, so the warehouses and the offer always agree.
     */
    public static function mirror(Offer $offer): void
    {
        if (self::$syncing || ! ($offer->wasRecentlyCreated || $offer->wasChanged('stock_milli'))) {
            return;
        }
        app(self::class)->setAvailable($offer, max(0, (int) $offer->stock_milli), Auth::user(), $offer->wasRecentlyCreated ? 'Stock entered with the product' : 'Stock set on the price list');
    }

    /** Make the free stock of an offer equal to a number, by posting the difference as a movement. */
    public function setAvailable(Offer $offer, int $target, ?User $user = null, string $reason = 'Stock set on the price list'): void
    {
        DB::transaction(function () use ($offer, $target, $user, $reason) {
            // The number being set is the new truth, so nothing is adopted from the offer here.
            self::$adopting = true;
            try {
                $this->setTo($offer, $target, $user, $reason);
            } finally {
                self::$adopting = false;
            }
        });
    }

    private function setTo(Offer $offer, int $target, ?User $user, string $reason): void
    {
        (function () use ($offer, $target, $user, $reason) {
            $levels = StockLevel::where('offer_id', $offer->id)->lockForUpdate()->get();
            $diff = $target - (int) $levels->sum(fn (StockLevel $l) => $l->available());
            // The very first stock of a product is its opening stock; later changes are corrections.
            $first = ! StockMove::where('offer_id', $offer->id)->exists();
            if ($diff === 0 && $levels->isNotEmpty()) {
                $this->sync($offer->id);

                return;
            }
            $main = $this->mainWarehouse($offer->store_id);
            if ($diff >= 0) {
                $level = $this->level($offer, $main);
                if ($diff > 0) {
                    $this->post($level, $first ? 'opening' : 'count', $diff, 0, $user, ['reason' => $reason]);
                } else {
                    $this->sync($offer->id);
                }

                return;
            }
            // Less than before: take it from the main warehouse first, then from the others.
            $left = -$diff;
            foreach ($levels->sortByDesc(fn (StockLevel $l) => $l->warehouse_id === $main->id) as $level) {
                $take = min($left, max(0, $level->available()));
                if ($take > 0) {
                    $this->post($level, 'count', -$take, 0, $user, ['reason' => $reason]);
                    $left -= $take;
                }
            }
            $this->sync($offer->id);
        })();
    }

    /** Goods that arrived from the store's own supplier. A cost updates the average cost of the product. */
    public function receive(User $user, Offer $offer, Warehouse $warehouse, ?string $quantity, ?string $cost = null, ?string $reference = null, ?string $note = null): StockMove
    {
        $this->guard($user, $offer->store_id);
        $this->sameStore($offer, $warehouse);
        $qty = $this->qty($quantity);
        try {
            $unit = trim((string) $cost) === '' ? null : Money::parse($cost);
        } catch (InvalidArgumentException) {
            throw new BusinessRule('The cost is not a number.');
        }
        if ($unit !== null && $unit < 0) {
            throw new BusinessRule('The cost cannot be below zero.');
        }

        return DB::transaction(function () use ($user, $offer, $warehouse, $qty, $unit, $reference, $note) {
            $level = $this->level($offer, $warehouse);
            if ($unit !== null) {
                $held = max(0, (int) StockLevel::where('offer_id', $offer->id)->sum('on_hand_milli'));
                $old = Offer::whereKey($offer->id)->value('avg_cost_cents');
                // Moving average, rounded half up, in whole cents.
                $avg = $old === null || $held === 0 ? $unit : intdiv(2 * ($held * (int) $old + $qty * $unit) + ($held + $qty), 2 * ($held + $qty));
                Offer::whereKey($offer->id)->update(['avg_cost_cents' => $avg]);
            }
            $move = $this->post($level, 'receipt', $qty, 0, $user, ['unit_cost_cents' => $unit, 'reference' => trim((string) $reference) ?: Sequence::next('GRN'), 'reason' => trim((string) $note) ?: null]);
            Audit::log('Stock', 'Received '.Money::qty($qty)." of {$offer->product->sku} into {$warehouse->code}", $offer, $offer->product->sku);

            return $move;
        });
    }

    private function reason(?string $reason): string
    {
        $reason = trim((string) $reason);
        if (mb_strlen($reason) < 3) {
            throw new BusinessRule('Write the reason. It stays in the movement history.');
        }

        return mb_substr($reason, 0, 255);
    }

    /** A correction up or down, typed with its sign: "-2" or "5". */
    public function adjust(User $user, Offer $offer, Warehouse $warehouse, ?string $change, ?string $reason): StockMove
    {
        $this->guard($user, $offer->store_id);
        $this->sameStore($offer, $warehouse);
        $typed = trim((string) $change);
        $down = str_starts_with($typed, '-');
        $qty = $this->qty(ltrim($typed, '+-'), 'The change');
        $why = $this->reason($reason);

        return DB::transaction(function () use ($user, $offer, $warehouse, $qty, $down, $why) {
            $move = $this->post($this->level($offer, $warehouse), 'adjust', $down ? -$qty : $qty, 0, $user, ['reference' => Sequence::next('ADJ'), 'reason' => $why]);
            Audit::log('Stock', 'Adjusted '.$offer->product->sku.' by '.($down ? '-' : '+').Money::qty($qty)." in {$warehouse->code}", $offer, $offer->product->sku);

            return $move;
        });
    }

    /** Damaged, expired or lost goods leave stock. */
    public function writeOff(User $user, Offer $offer, Warehouse $warehouse, ?string $quantity, ?string $reason): StockMove
    {
        $this->guard($user, $offer->store_id);
        $this->sameStore($offer, $warehouse);
        $qty = $this->qty($quantity);
        $why = $this->reason($reason);

        return DB::transaction(function () use ($user, $offer, $warehouse, $qty, $why) {
            $move = $this->post($this->level($offer, $warehouse), 'write_off', -$qty, 0, $user, ['reference' => Sequence::next('WO'), 'reason' => $why, 'unit_cost_cents' => Offer::whereKey($offer->id)->value('avg_cost_cents')]);
            Audit::log('Stock', 'Wrote off '.Money::qty($qty)." of {$offer->product->sku} in {$warehouse->code}", $offer, $offer->product->sku);

            return $move;
        });
    }

    /** Stock leaves one warehouse and arrives in another. What buyers can order does not change. */
    public function transfer(User $user, Offer $offer, Warehouse $from, Warehouse $to, ?string $quantity, ?string $note = null): string
    {
        $this->guard($user, $offer->store_id);
        $this->sameStore($offer, $from);
        $this->sameStore($offer, $to);
        if ($from->id === $to->id) {
            throw new BusinessRule('Choose a different warehouse to move the stock to.');
        }
        $qty = $this->qty($quantity);

        return DB::transaction(function () use ($user, $offer, $from, $to, $qty, $note) {
            $ref = Sequence::next('TR');
            $note = trim((string) $note);
            $this->post($this->level($offer, $from), 'transfer_out', -$qty, 0, $user, ['reference' => $ref, 'reason' => trim("To {$to->name}. {$note}")]);
            $this->post($this->level($offer, $to), 'transfer_in', $qty, 0, $user, ['reference' => $ref, 'reason' => trim("From {$from->name}. {$note}")]);
            Audit::log('Stock', 'Moved '.Money::qty($qty)." of {$offer->product->sku} from {$from->code} to {$to->code}", $offer, $offer->product->sku);

            return $ref;
        });
    }

    /** The level below which the product is on the reorder list, and the level to fill up to. Empty switches them off. */
    public function setLevels(User $user, StockLevel $level, ?string $reorder, ?string $target): StockLevel
    {
        $this->guard($user, $level->store_id);
        $r = trim((string) $reorder) === '' ? null : $this->qty($reorder, 'The reorder level');
        $t = trim((string) $target) === '' ? null : $this->qty($target, 'The fill-up level');
        if ($r !== null && $t !== null && $t < $r) {
            throw new BusinessRule('The fill-up level cannot be below the reorder level.');
        }
        $level->update(['reorder_milli' => $r, 'target_milli' => $t]);

        return $level;
    }

    /** Keep goods for a marketplace order. Taken from the main warehouse first. */
    public function reserve(MarketOrder $order, Offer $offer, int $qty, ?User $user = null): void
    {
        if (! StockLevel::where('offer_id', $offer->id)->exists()) {
            $this->setAvailable($offer, max(0, (int) $offer->stock_milli), $user, 'Stock entered with the product');
        }
        $levels = StockLevel::where('offer_id', $offer->id)->lockForUpdate()->get();
        $main = $this->mainWarehouse($offer->store_id)->id;
        $left = $qty;
        foreach ($levels->sortBy(fn (StockLevel $l) => [$l->warehouse_id === $main ? 0 : 1, -$l->available()])->values() as $level) {
            $take = min($left, max(0, $level->available()));
            if ($take > 0) {
                $this->post($level, 'reserve', 0, $take, $user, ['market_order_id' => $order->id, 'reference' => $order->number]);
                $left -= $take;
            }
        }
        if ($left > 0) {
            $name = $offer->product->name;
            throw new BusinessRule("\"{$name}\": only ".Money::qty($qty - $left)." {$offer->product->unit} in stock.");
        }
    }

    /** What is still reserved for an order, per stock row. @return Collection<int, object{offer_id:int,warehouse_id:int,open:int}> */
    private function reservedFor(MarketOrder $order): Collection
    {
        return StockMove::where('market_order_id', $order->id)->selectRaw('offer_id, warehouse_id, SUM(reserved_milli) as open')
            ->groupBy('offer_id', 'warehouse_id')->havingRaw('SUM(reserved_milli) > 0')->get();
    }

    /** The order was cancelled: the goods are free to sell again. */
    public function release(MarketOrder $order, ?User $user = null): void
    {
        foreach ($this->reservedFor($order) as $row) {
            $level = StockLevel::where('offer_id', $row->offer_id)->where('warehouse_id', $row->warehouse_id)->lockForUpdate()->first();
            if ($level) {
                $this->post($level, 'release', 0, -min((int) $row->open, $level->reserved_milli), $user, ['market_order_id' => $order->id, 'reference' => $order->number]);
            }
        }
    }

    /** The order was delivered: the reserved goods leave the warehouse. */
    public function issue(MarketOrder $order, ?User $user = null): void
    {
        foreach ($this->reservedFor($order) as $row) {
            $level = StockLevel::where('offer_id', $row->offer_id)->where('warehouse_id', $row->warehouse_id)->lockForUpdate()->first();
            if ($level) {
                $q = min((int) $row->open, $level->reserved_milli, $level->on_hand_milli);
                $this->post($level, 'sale', -$q, -$q, $user, ['market_order_id' => $order->id, 'reference' => $order->number, 'unit_cost_cents' => Offer::whereKey($row->offer_id)->value('avg_cost_cents')]);
            }
        }
    }

    /** Warehouse names an order is picked from, per offer. @return array<int, string> */
    public function pickedFrom(MarketOrder $order): array
    {
        return StockMove::where('market_order_id', $order->id)->where('type', 'reserve')->with('warehouse:id,name')->get()
            ->groupBy('offer_id')->map(fn ($g) => $g->pluck('warehouse.name')->unique()->implode(', '))->all();
    }

    /** Start counting a warehouse. The sheet lists what the system holds now. */
    public function startCount(User $user, Warehouse $warehouse): StockCount
    {
        $this->guard($user, $warehouse->store_id);
        if ($warehouse->status !== 'active') {
            throw new BusinessRule("{$warehouse->name} is closed.");
        }
        if (StockCount::where('warehouse_id', $warehouse->id)->where('status', 'counting')->exists()) {
            throw new BusinessRule("A count of {$warehouse->name} is already open. Finish or cancel it first.");
        }
        $levels = StockLevel::where('warehouse_id', $warehouse->id)->get();
        if ($levels->isEmpty()) {
            throw new BusinessRule("{$warehouse->name} holds no products to count.");
        }

        return DB::transaction(function () use ($user, $warehouse, $levels) {
            $count = StockCount::create(['number' => Sequence::next('SC'), 'store_id' => $warehouse->store_id, 'warehouse_id' => $warehouse->id, 'started_by' => $user->id]);
            foreach ($levels as $level) {
                $count->lines()->create(['offer_id' => $level->offer_id, 'system_milli' => $level->on_hand_milli]);
            }
            Audit::log('Stock', "Started stock count {$count->number} of {$warehouse->code}", $count, $count->number);

            return $count->fresh();
        });
    }

    /** @param array<int|string, string|null> $counted line id => what was counted; empty means not counted yet */
    public function saveCount(User $user, StockCount $count, array $counted): StockCount
    {
        $this->guard($user, $count->store_id);
        if ($count->status !== 'counting') {
            throw new BusinessRule('This count is already closed.');
        }
        foreach ($count->lines as $line) {
            if (! array_key_exists($line->id, $counted)) {
                continue;
            }
            $typed = trim((string) $counted[$line->id]);
            if ($typed === '') {
                $line->update(['counted_milli' => null]);

                continue;
            }
            try {
                $q = Money::parseQty($typed);
            } catch (InvalidArgumentException) {
                $q = null;
            }
            if ($q === null || $q < 0) {
                throw new BusinessRule('A counted quantity is not a number, or is below zero.');
            }
            $line->update(['counted_milli' => $q]);
        }

        return $count->fresh();
    }

    /** Close the count: every difference becomes one movement. */
    public function postCount(User $user, StockCount $count): StockCount
    {
        $this->guard($user, $count->store_id);
        if ($count->status !== 'counting') {
            throw new BusinessRule('This count is already closed.');
        }
        if ($count->lines()->whereNull('counted_milli')->exists()) {
            throw new BusinessRule('Count every product first. Type 0 for a product that is not there.');
        }

        return DB::transaction(function () use ($user, $count) {
            foreach ($count->lines()->get() as $line) {
                $level = StockLevel::where('offer_id', $line->offer_id)->where('warehouse_id', $count->warehouse_id)->lockForUpdate()->first();
                if (! $level) {
                    continue;
                }
                // Stock may have moved while the count was open: the difference found on the shelf is what gets posted.
                $diff = $line->counted_milli - $line->system_milli;
                if ($diff === 0) {
                    continue;
                }
                if ($level->on_hand_milli + $diff < $level->reserved_milli) {
                    $name = Offer::with('product:id,name')->find($line->offer_id)->product->name;
                    throw new BusinessRule("\"{$name}\": the counted quantity is below what is reserved for orders. Cancel or deliver those orders first.");
                }
                $this->post($level, 'count', $diff, 0, $user, ['stock_count_id' => $count->id, 'reference' => $count->number,
                    'reason' => 'Counted '.Money::qty($line->counted_milli).', system had '.Money::qty($line->system_milli)]);
            }
            $count->update(['status' => 'posted', 'posted_by' => $user->id, 'posted_at' => now()]);
            Audit::log('Stock', "Posted stock count {$count->number}", $count, $count->number);

            return $count->fresh();
        });
    }

    public function cancelCount(User $user, StockCount $count): StockCount
    {
        $this->guard($user, $count->store_id);
        if ($count->status !== 'counting') {
            throw new BusinessRule('This count is already closed.');
        }
        $count->update(['status' => 'cancelled']);

        return $count;
    }

    /** Headline figures for one store, or for every store. @return array{value:int,reserved:int,low:int,out:int,lines:int} */
    /**
     * What the stock is worth and how it behaves: the few products that carry most of the value,
     * how many days each product lasts at the pace of the last 30 days, and what has not sold for 90 days.
     */
    public function analysis(?int $storeId): array
    {
        $levels = StockLevel::query()->when($storeId, fn ($q) => $q->where('stock_levels.store_id', $storeId))->with('offer.product:id,name,sku,unit', 'warehouse:id,name')->get();
        $offers = [];
        $byWh = [];
        foreach ($levels as $l) {
            $o = $offers[$l->offer_id] ??= ['id' => $l->offer_id, 'name' => $l->offer->product->name, 'unit' => $l->offer->product->unit, 'on_hand' => 0, 'free' => 0, 'value' => 0, 'cost' => (int) ($l->offer->avg_cost_cents ?? 0)];
            $o['on_hand'] += max(0, $l->on_hand_milli);
            $o['free'] += max(0, $l->on_hand_milli - $l->reserved_milli);
            $value = Money::lineTotal((int) ($l->offer->avg_cost_cents ?? 0), max(0, $l->on_hand_milli));
            $o['value'] += $value;
            $offers[$l->offer_id] = $o;
            $byWh[$l->warehouse->name] = ($byWh[$l->warehouse->name] ?? 0) + $value;
        }
        $sold = fn (int $days) => StockMove::query()->when($storeId, fn ($q) => $q->where('store_id', $storeId))->where('type', 'sale')->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('offer_id, sum(-quantity_milli) as q, max(created_at) as last_at')->groupBy('offer_id')->get()->keyBy('offer_id');
        $sold30 = $sold(30);
        $sold90 = $sold(90);

        $total = array_sum(array_column($offers, 'value'));
        uasort($offers, fn ($a, $b) => $b['value'] <=> $a['value']);
        $abc = ['A' => ['n' => 0, 'value' => 0], 'B' => ['n' => 0, 'value' => 0], 'C' => ['n' => 0, 'value' => 0]];
        $run = 0;
        foreach ($offers as $id => $o) {
            // The class is decided by where the product starts in the running total, so the biggest one is always an A.
            $class = $total <= 0 ? 'C' : ($run < $total * 0.8 ? 'A' : ($run < $total * 0.95 ? 'B' : 'C'));
            $run += $o['value'];
            $offers[$id]['class'] = $class;
            $abc[$class]['n']++;
            $abc[$class]['value'] += $o['value'];
        }
        $cover = [];
        $dead = [];
        $cogs30 = 0;
        foreach ($offers as $id => $o) {
            $q30 = (int) ($sold30[$id]->q ?? 0);
            $cogs30 += Money::lineTotal($o['cost'], $q30);
            if ($q30 > 0) {
                $cover[] = $o + ['sold' => $q30, 'days' => (int) floor($o['free'] * 30 / $q30)];
            }
            if ($o['on_hand'] > 0 && ! isset($sold90[$id])) {
                $dead[] = $o;
            }
        }
        usort($cover, fn ($a, $b) => $a['days'] <=> $b['days']);
        usort($dead, fn ($a, $b) => $b['value'] <=> $a['value']);
        arsort($byWh);

        return [
            'total' => $total, 'products' => count($offers), 'abc' => $abc, 'top' => array_slice(array_values($offers), 0, 8),
            'cover' => array_slice($cover, 0, 8), 'moving' => count($cover),
            'dead' => array_slice($dead, 0, 8), 'deadCount' => count($dead), 'deadValue' => array_sum(array_column($dead, 'value')),
            'sold30' => $cogs30, 'daysOfStock' => $cogs30 > 0 ? (int) round($total * 30 / $cogs30) : null,
            'byWarehouse' => $byWh, 'noCost' => count(array_filter($offers, fn ($o) => $o['cost'] === 0 && $o['on_hand'] > 0)),
        ];
    }

    public function summary(?int $storeId): array
    {
        $levels = StockLevel::query()->when($storeId, fn ($q) => $q->where('stock_levels.store_id', $storeId))
            ->join('offers', 'offers.id', '=', 'stock_levels.offer_id')
            ->get(['stock_levels.on_hand_milli', 'stock_levels.reserved_milli', 'stock_levels.reorder_milli', 'stock_levels.target_milli', 'offers.avg_cost_cents', 'offers.price_cents']);
        $value = $reserved = $low = $out = 0;
        foreach ($levels as $l) {
            $cost = (int) ($l->avg_cost_cents ?? 0);
            $value += Money::lineTotal($cost, max(0, $l->on_hand_milli));
            $reserved += Money::lineTotal((int) $l->price_cents, max(0, $l->reserved_milli));
            $state = $l->state();
            $low += $state === 'low' ? 1 : 0;
            $out += $state === 'out' ? 1 : 0;
        }

        return ['value' => $value, 'reserved' => $reserved, 'low' => $low, 'out' => $out, 'lines' => $levels->count()];
    }
}
