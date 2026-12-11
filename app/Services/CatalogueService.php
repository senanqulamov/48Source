<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\Contract;
use App\Models\ContractItem;
use App\Models\User;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Notifier;
use Illuminate\Support\Collection;

/**
 * Catalogue buying: people who may raise requisitions call off items of contracts that a buyer opened to the catalogue.
 * The price and the supplier are fixed by the contract, so no buyer is needed for the order itself.
 */
class CatalogueService
{
    public function may(User $user): bool
    {
        return $user->role !== 'supplier' && $user->role !== 'seller' && $user->allowed('requisitions', 'C');
    }

    /** Items a person can order today. */
    public function items(?string $search = null): Collection
    {
        return ContractItem::query()->whereHas('contract', fn ($c) => $c->where('catalogue', true)->where('status', 'active')->whereDate('starts_on', '<=', \App\Support\UserTime::today())->whereDate('ends_on', '>=', \App\Support\UserTime::today()))
            ->when($search, fn ($q) => $q->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))->with('contract.supplier:id,name')->orderBy('name')->limit(200)->get();
    }

    public function open(Contract $contract, User $user, bool $on, ?int $limitCents): Contract
    {
        if (! $user->isSourcing() || ! $user->allowed('contracts', 'E')) {
            throw new BusinessRule('You cannot change this contract.');
        }
        if ($on && $contract->status !== 'active') {
            throw new BusinessRule('Only an active contract can be opened to the catalogue.');
        }
        if ($limitCents !== null && $limitCents <= 0) {
            throw new BusinessRule('The limit per order is above zero, or empty for no limit.');
        }
        $contract->update(['catalogue' => $on, 'catalogue_limit_cents' => $on ? $limitCents : null]);
        Audit::log('Contract', $on ? 'Opened to the catalogue'.($limitCents ? ', up to '.Money::format($limitCents, $contract->currency).' per order' : '') : 'Closed to the catalogue', $contract, $contract->number, supplierId: $contract->supplier_id);

        return $contract;
    }

    /**
     * One release order per contract for what a person picked.
     *
     * @param  array<int|string, string|null>  $quantities  contract item id => quantity
     * @return array<int, \App\Models\ContractRelease>
     */
    public function order(User $user, array $quantities, ?string $neededBy = null, ?string $note = null): array
    {
        if (! $this->may($user)) {
            throw new BusinessRule('You cannot order from the catalogue.');
        }
        $picked = array_filter($quantities, fn ($q) => trim((string) $q) !== '' && trim((string) $q) !== '0');
        $items = $this->items()->whereIn('id', array_map('intval', array_keys($picked)));
        if ($items->isEmpty()) {
            throw new BusinessRule('Enter a quantity for at least one item.');
        }
        // Everything is checked before the first order is placed, so a basket is ordered as a whole or not at all.
        foreach ($items->groupBy('contract_id') as $lines) {
            $contract = $lines->first()->contract;
            $total = 0;
            foreach ($lines as $item) {
                try {
                    $qty = Money::parseQty($picked[$item->id]);
                } catch (\InvalidArgumentException) {
                    throw new BusinessRule("The quantity for \"{$item->name}\" is not a number.");
                }
                $total += Money::lineTotal($item->unit_price_cents, (int) $qty);
            }
            if ($contract->catalogue_limit_cents !== null && $total > $contract->catalogue_limit_cents) {
                throw new BusinessRule("Your order on {$contract->number} is ".Money::format($total, $contract->currency).'. From the catalogue you can order up to '.Money::format($contract->catalogue_limit_cents, $contract->currency).' at a time. Ask a buyer for more.');
            }
        }
        $out = [];
        \Illuminate\Support\Facades\DB::transaction(function () use ($items, $picked, $user, $neededBy, $note, &$out) {
            foreach ($items->groupBy('contract_id') as $lines) {
                $contract = Contract::with('items', 'supplier', 'owner')->find($lines->first()->contract_id);
                $ro = app(ContractService::class)->release($contract, $user, array_intersect_key($picked, $lines->keyBy('id')->all()), $neededBy, trim('From the catalogue. '.(string) $note));
                Notifier::send($contract->owner, "{$user->name} ordered {$ro->number} from the catalogue on {$contract->number}.", route('contracts.show', $contract), 'Contract');
                $out[] = $ro;
            }
        });

        return $out;
    }
}
