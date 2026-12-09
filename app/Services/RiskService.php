<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\RiskAlert;
use App\Models\Supplier;
use App\Models\SupplierRiskScore;
use Illuminate\Support\Collection;

/**
 * Supplier risk, scored from the records 48Source already holds: rating, delivery reliability,
 * invoice disputes, document and status compliance, and how much of the spend one supplier carries.
 * Each dimension is 0 (safe) to 100 (risky); the total is a weighted blend, banded low / medium / high.
 */
class RiskService
{
    /** Weight of each dimension in the total score. */
    public const WEIGHTS = ['financial' => 0.20, 'delivery' => 0.25, 'quality' => 0.20, 'compliance' => 0.25, 'concentration' => 0.10];

    private function clamp(int|float $n): int
    {
        return (int) max(0, min(100, round($n)));
    }

    public function band(int $total): string
    {
        return $total >= 60 ? 'high' : ($total >= 35 ? 'medium' : 'low');
    }

    /** Score every supplier, store the snapshot and refresh the alerts. Returns the fresh scores. */
    public function recompute(): Collection
    {
        $suppliers = Supplier::query()->get();
        $totalSpend = (int) PurchaseOrder::whereNotIn('status', ['draft', 'cancelled'])->sum('total_cents');

        return $suppliers->map(fn (Supplier $s) => $this->scoreFor($s, $totalSpend))->values();
    }

    public function scoreFor(Supplier $s, ?int $totalSpend = null): SupplierRiskScore
    {
        $totalSpend ??= (int) PurchaseOrder::whereNotIn('status', ['draft', 'cancelled'])->sum('total_cents');

        // Delivery: how many completed orders arrived after the expected date.
        $delivered = PurchaseOrder::where('supplier_id', $s->id)->whereIn('status', ['delivered', 'invoiced'])->whereNotNull('expected_at')->whereNotNull('delivered_at')->get(['expected_at', 'delivered_at']);
        $late = $delivered->filter(fn ($p) => $p->delivered_at->gt($p->expected_at->copy()->endOfDay()))->count();
        $deliveryRisk = $delivered->count() ? $this->clamp($late * 100 / $delivered->count()) : 25;

        // Quality: the share of this supplier's invoices that are disputed.
        $invoices = Invoice::where('supplier_id', $s->id)->count();
        $disputed = Invoice::where('supplier_id', $s->id)->where('status', 'disputed')->count();
        $qualityRisk = $invoices ? $this->clamp($disputed * 100 / $invoices) : 20;

        // Financial: from the held rating (0 to 50).
        $financialRisk = $this->clamp((50 - (int) $s->rating_tenths) * 2);

        // Compliance: supplier status, plus expired or soon-expiring documents.
        $expired = $s->documents()->whereNotNull('expires_on')->whereDate('expires_on', '<', now()->toDateString())->count();
        $expiring = $s->documents()->whereNotNull('expires_on')->whereDate('expires_on', '>=', now()->toDateString())->whereDate('expires_on', '<=', now()->addDays(30)->toDateString())->count();
        $complianceRisk = match ($s->status) {
            'blocked' => 100,
            'inactive' => 60,
            'pending' => 45,
            default => 0,
        };
        $complianceRisk = $this->clamp($complianceRisk + $expired * 35 + $expiring * 12);

        // Concentration: the share of committed spend that runs through this one supplier.
        $supplierSpend = (int) PurchaseOrder::where('supplier_id', $s->id)->whereNotIn('status', ['draft', 'cancelled'])->sum('total_cents');
        $share = $totalSpend > 0 ? $supplierSpend / $totalSpend : 0;
        $concentrationRisk = $this->clamp($share * 150);

        $dims = ['financial' => $financialRisk, 'delivery' => $deliveryRisk, 'quality' => $qualityRisk, 'compliance' => $complianceRisk, 'concentration' => $concentrationRisk];
        $total = $this->clamp(array_sum(array_map(fn ($k, $v) => $v * self::WEIGHTS[$k], array_keys($dims), $dims)));
        // A blocked supplier is a supplier you must not use: it is high risk whatever the blend says.
        if ($s->status === 'blocked') {
            $total = max($total, 75);
        }
        $band = $this->band($total);

        $score = SupplierRiskScore::updateOrCreate(['supplier_id' => $s->id], $dims + [
            'total' => $total, 'band' => $band,
            'detail' => ['late' => $late, 'deliveries' => $delivered->count(), 'disputed' => $disputed, 'invoices' => $invoices, 'expired_docs' => $expired, 'share_bp' => (int) round($share * 10000)],
            'computed_at' => now(),
        ]);

        $this->refreshAlerts($s, $dims, ['late' => $late, 'deliveries' => $delivered->count(), 'disputed' => $disputed, 'expired' => $expired, 'share' => $share]);

        return $score;
    }

    /** Raise, update or close an alert per dimension so the register shows only what is still true. */
    private function refreshAlerts(Supplier $s, array $dims, array $facts): void
    {
        $wanted = [];
        if ($dims['delivery'] >= 50 && $facts['deliveries'] > 0) {
            $wanted['delivery'] = ['bad', "{$facts['late']} of {$facts['deliveries']} deliveries arrived late"];
        }
        if ($dims['quality'] >= 50 && $facts['disputed'] > 0) {
            $wanted['quality'] = ['warn', "{$facts['disputed']} invoices are disputed"];
        }
        if ($facts['expired'] > 0) {
            $wanted['compliance'] = ['bad', "{$facts['expired']} documents have expired"];
        } elseif ($s->status === 'blocked') {
            $wanted['compliance'] = ['bad', 'The supplier is blocked but still on record'];
        }
        if ($dims['concentration'] >= 60) {
            $wanted['concentration'] = ['warn', 'Carries '.round($facts['share'] * 100).'% of committed spend'];
        }
        if ($dims['financial'] >= 60) {
            $wanted['financial'] = ['warn', 'Rating is below the acceptable level'];
        }

        foreach (['delivery', 'quality', 'compliance', 'concentration', 'financial'] as $kind) {
            if (isset($wanted[$kind])) {
                [$sev, $detail] = $wanted[$kind];
                $existing = RiskAlert::where('supplier_id', $s->id)->where('kind', $kind)->first();
                if ($existing && $existing->status === 'closed') {
                    $existing->update(['status' => 'open', 'severity' => $sev, 'detail' => $detail]);
                } else {
                    RiskAlert::updateOrCreate(['supplier_id' => $s->id, 'kind' => $kind], ['severity' => $sev, 'detail' => $detail, 'status' => $existing->status ?? 'open']);
                }
            } else {
                RiskAlert::where('supplier_id', $s->id)->where('kind', $kind)->where('status', '!=', 'closed')->update(['status' => 'closed']);
            }
        }
    }
}
