<?php

namespace App\Services;

use App\Models\BuyingPolicy;
use App\Models\Contract;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Guided buying: for a need, the policy says which channel to use, the preferred supplier and the
 * contract to release against, and whether competition is required. It also finds off-policy buying,
 * where an order went to a supplier other than the one the policy names.
 */
class BuyingGuide
{
    public function policies(): Collection
    {
        return BuyingPolicy::with('category', 'preferredSupplier', 'contract')->orderByRaw('category_id is null desc')->orderBy('category_id')->get();
    }

    public function resolve(?int $categoryId): ?BuyingPolicy
    {
        return BuyingPolicy::where('is_active', true)->where('category_id', $categoryId)->first()
            ?? BuyingPolicy::where('is_active', true)->whereNull('category_id')->first();
    }

    /** The channel a request should use, given its amount and the policy; a large request is sent to competition. */
    public function guide(?BuyingPolicy $policy, ?int $amountCents): array
    {
        if (! $policy) {
            return ['channel' => 'rfq', 'reason' => 'No policy set for this category, so run a competitive request.', 'quotes' => 2, 'escalated' => false];
        }
        $overThreshold = $policy->threshold_cents !== null && $amountCents !== null && $amountCents > $policy->threshold_cents;
        if ($overThreshold && in_array($policy->channel, ['catalogue', 'marketplace'], true)) {
            return ['channel' => 'rfq', 'reason' => 'Above the catalogue limit, so this must go to a competitive request.', 'quotes' => max(2, $policy->require_quotes), 'escalated' => true];
        }

        return ['channel' => $policy->channel, 'reason' => $policy->note ?: 'Follow the set channel for this category.', 'quotes' => $policy->require_quotes, 'escalated' => false];
    }

    public function contractsFor(?int $categoryId): Collection
    {
        return Contract::where('status', 'active')->whereDate('ends_on', '>=', now()->toDateString())
            ->when($categoryId, fn ($q) => $q->whereHas('supplier', fn ($s) => $s->where('category_id', $categoryId)))
            ->with('supplier:id,name')->orderBy('ends_on')->limit(20)->get();
    }

    /** Orders of the last 90 days that went to a supplier the category's policy does not name. */
    public function offPolicy(User $user): Collection
    {
        $policies = BuyingPolicy::where('is_active', true)->whereNotNull('preferred_supplier_id')->get()->keyBy('category_id');
        if ($policies->isEmpty()) {
            return collect();
        }

        return PurchaseOrder::visibleTo($user)->whereNotIn('status', ['draft', 'cancelled'])->where('created_at', '>=', now()->subDays(90))
            ->with('supplier:id,name,category_id', 'rfq:id,category_id')->latest('id')->get()
            ->map(function ($p) use ($policies) {
                $categoryId = $p->rfq?->category_id ?? $p->supplier?->category_id;
                $policy = $categoryId ? $policies->get($categoryId) : null;
                if (! $policy || $policy->preferred_supplier_id === $p->supplier_id) {
                    return null;
                }

                return ['po' => $p, 'preferred' => $policy->preferredSupplier?->name, 'spent' => $p->total_cents];
            })->filter()->values();
    }
}
