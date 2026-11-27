<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\Category;
use App\Models\CostCenter;
use App\Models\Invoice;
use App\Models\LedgerAccount;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\RequisitionItem;
use App\Models\RfqItem;
use App\Models\TaxCode;
use App\Models\User;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Setting;
use App\Support\Tax;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Tax codes and account assignment.
 * Amounts on documents stay net (total_cents); tax is kept beside them. The rate is copied onto each line,
 * so changing a tax code later never changes a document that already exists.
 */
class FinanceService
{
    public const DEFAULT_TAX = 'finance.default_tax_code';

    public const REQUIRE_CC = 'finance.require_cost_center';

    /** The four master lists: key => [model, singular name]. */
    public const LISTS = [
        'tax' => [TaxCode::class, 'tax code'],
        'cc' => [CostCenter::class, 'cost centre'],
        'proj' => [Project::class, 'project'],
        'gl' => [LedgerAccount::class, 'ledger account'],
    ];

    private function guard(User $user): void
    {
        if (! $user->isAdmin() || ! $user->allowed('system', 'E')) {
            throw new BusinessRule('Only an administrator can change tax codes and accounts.');
        }
    }

    private function code(string $class, array $data, ?Model $row, int $max): string
    {
        $code = mb_strtoupper(trim($data['code'] ?? ''));
        if ($code === '' || mb_strlen($code) > $max || ! preg_match('/^[A-Z0-9._\-]+$/u', $code)) {
            throw new BusinessRule("Enter a code of up to {$max} letters, digits, dots or hyphens.");
        }
        if ($class::where('code', $code)->when($row, fn ($q) => $q->whereKeyNot($row->getKey()))->exists()) {
            throw new BusinessRule("Code {$code} is already used.");
        }

        return $code;
    }

    private function name(array $data): string
    {
        $name = trim($data['name'] ?? '');
        if ($name === '' || mb_strlen($name) > 160) {
            throw new BusinessRule('Enter a name of up to 160 characters.');
        }

        return $name;
    }

    private function person(mixed $id): ?int
    {
        if ($id === null || $id === '') {
            return null;
        }
        $user = User::whereKey((int) $id)->whereIn('role', ['admin', 'buyer'])->first();
        if (! $user) {
            throw new BusinessRule('Choose a person from your own organisation.');
        }

        return $user->id;
    }

    /** Creates or changes a row of one of the four lists. */
    public function save(User $by, string $list, array $data, ?int $id = null): Model
    {
        $this->guard($by);
        [$class, $noun] = self::LISTS[$list] ?? throw new BusinessRule('Unknown list.');
        $row = $id ? $class::findOrFail($id) : null;
        $attrs = ['code' => $this->code($class, $data, $row, $list === 'tax' ? 12 : 20), 'name' => $this->name($data)];
        if ($list === 'tax') {
            $kind = $data['kind'] ?? 'standard';
            if (! isset(TaxCode::KINDS[$kind])) {
                throw new BusinessRule('Choose how the tax is applied.');
            }
            $rate = in_array($kind, ['zero', 'exempt'], true) ? 0 : Tax::parsePercent($data['rate'] ?? null);
            if ($rate === null) {
                throw new BusinessRule('Enter the rate as a percentage between 0 and 100, for example 18.');
            }
            if (in_array($kind, ['standard', 'reverse'], true) && $rate === 0) {
                throw new BusinessRule('This kind of tax needs a rate above zero. Use "Zero rate" or "Exempt" for 0%.');
            }
            if ($row && ($row->rate_bp !== $rate || $row->kind !== $kind) && PurchaseOrderItem::where('tax_code_id', $row->id)->exists()) {
                throw new BusinessRule("{$row->code} is already used on orders. Add a new code for the new rate and switch this one off.");
            }
            $attrs += ['rate_bp' => $rate, 'kind' => $kind];
        } elseif ($list === 'cc') {
            try {
                $budget = Money::parse($data['budget'] ?? null);
            } catch (InvalidArgumentException) {
                throw new BusinessRule('The budget is not a number.');
            }
            if ($budget !== null && $budget < 0) {
                throw new BusinessRule('The budget cannot be negative.');
            }
            $attrs += ['owner_id' => $this->person($data['owner_id'] ?? null), 'budget_cents' => $budget];
        } elseif ($list === 'proj') {
            $attrs += ['manager_id' => $this->person($data['manager_id'] ?? null), 'ends_on' => ($data['ends_on'] ?? null) ?: null];
        } else {
            $type = $data['type'] ?? 'expense';
            if (! isset(LedgerAccount::TYPES[$type])) {
                throw new BusinessRule('Choose the type of account.');
            }
            $attrs += ['type' => $type];
        }
        $row ? $row->update($attrs) : $row = $class::create($attrs);
        Audit::log('Finance', ($id ? 'Changed ' : 'Added ').$noun, null, $row->code);

        return $row;
    }

    /** Switches a row on or off. A row in use is never deleted, only switched off. */
    public function toggle(User $by, string $list, int $id): Model
    {
        $this->guard($by);
        [$class, $noun] = self::LISTS[$list] ?? throw new BusinessRule('Unknown list.');
        $row = $class::findOrFail($id);
        if ($list === 'tax' && $row->is_active && Setting::get(self::DEFAULT_TAX) === $row->code) {
            throw new BusinessRule("{$row->code} is the default tax code. Choose another default first.");
        }
        $row->update(['is_active' => ! $row->is_active]);
        Audit::log('Finance', ($row->is_active ? 'Switched on ' : 'Switched off ').$noun, null, $row->code);

        return $row;
    }

    /** Removes a row that no document uses. */
    public function delete(User $by, string $list, int $id): void
    {
        $this->guard($by);
        [$class, $noun] = self::LISTS[$list] ?? throw new BusinessRule('Unknown list.');
        $row = $class::findOrFail($id);
        if ($this->usage($list, [$row->id])[$row->id] ?? 0) {
            throw new BusinessRule("{$row->code} is used on documents. Switch it off instead of deleting it.");
        }
        if ($list === 'tax' && Setting::get(self::DEFAULT_TAX) === $row->code) {
            throw new BusinessRule("{$row->code} is the default tax code. Choose another default first.");
        }
        $row->delete();
        Audit::log('Finance', "Deleted {$noun}", null, $row->code);
    }

    /** How many document lines use each row. @return array<int, int> */
    public function usage(string $list, array $ids): array
    {
        $col = ['tax' => 'tax_code_id', 'cc' => 'cost_center_id', 'proj' => 'project_id', 'gl' => 'ledger_account_id'][$list];
        $out = array_fill_keys($ids, 0);
        $tables = ['purchase_order_items'];
        if ($list === 'tax') {
            $tables[] = 'invoice_items';
        }
        if (in_array($list, ['cc', 'proj'], true)) {
            array_push($tables, 'requisition_items', 'rfq_items');
        }
        foreach ($tables as $table) {
            foreach (DB::table($table)->whereIn($col, $ids)->selectRaw("{$col} as k, count(*) as n")->groupBy($col)->pluck('n', 'k') as $k => $n) {
                $out[$k] += (int) $n;
            }
        }
        if ($list === 'gl') {
            foreach (Category::whereIn('ledger_account_id', $ids)->selectRaw('ledger_account_id as k, count(*) as n')->groupBy('ledger_account_id')->pluck('n', 'k') as $k => $n) {
                $out[$k] += (int) $n;
            }
        }

        return $out;
    }

    public function defaultTax(): ?TaxCode
    {
        $code = Setting::get(self::DEFAULT_TAX);

        return $code ? TaxCode::where('code', $code)->where('is_active', true)->first() : null;
    }

    public function requiresCostCenter(): bool
    {
        return Setting::int(self::REQUIRE_CC, 0) === 1;
    }

    /** The organisation-wide choices: default tax code and whether a cost centre is required. */
    public function saveRules(User $by, ?string $defaultTaxCode, bool $requireCostCenter): void
    {
        $this->guard($by);
        $code = trim((string) $defaultTaxCode);
        if ($code !== '' && ! TaxCode::where('code', $code)->where('is_active', true)->exists()) {
            throw new BusinessRule('Choose an active tax code as the default.');
        }
        if ($requireCostCenter && ! CostCenter::where('is_active', true)->exists()) {
            throw new BusinessRule('Add at least one cost centre before making it required.');
        }
        Setting::set(self::DEFAULT_TAX, $code);
        Setting::set(self::REQUIRE_CC, $requireCostCenter ? 1 : 0);
        Audit::log('Finance', 'Changed the tax and account rules', null, $code === '' ? 'No default tax' : $code);
    }

    /** Sets which ledger account a category proposes. */
    public function categoryAccount(User $by, int $categoryId, mixed $accountId): void
    {
        $this->guard($by);
        $account = $accountId ? LedgerAccount::where('is_active', true)->findOrFail((int) $accountId) : null;
        Category::findOrFail($categoryId)->update(['ledger_account_id' => $account?->id]);
    }

    /** Values a line of a requisition may carry. Throws when a value is not an active row. @return array{cost_center_id:?int,project_id:?int} */
    public function lineAssignment(array $row): array
    {
        $cc = ($row['cost_center_id'] ?? null) ?: null;
        $pr = ($row['project_id'] ?? null) ?: null;
        if ($cc && ! CostCenter::where('is_active', true)->whereKey((int) $cc)->exists()) {
            throw new BusinessRule('Choose an active cost centre.');
        }
        if ($pr && ! Project::where('is_active', true)->whereKey((int) $pr)->exists()) {
            throw new BusinessRule('Choose an active project.');
        }

        return ['cost_center_id' => $cc ? (int) $cc : null, 'project_id' => $pr ? (int) $pr : null];
    }

    /**
     * Fills a new order's lines: the default tax code, the cost centre and project carried from the request,
     * and the ledger account proposed by the category. Called once, when the order is raised.
     */
    public function applyDefaults(PurchaseOrder $po): PurchaseOrder
    {
        $tax = $this->defaultTax();
        $po->loadMissing('items', 'rfq.category');
        $account = $po->rfq?->category?->ledger_account_id;
        $from = RfqItem::whereIn('id', $po->items->pluck('rfq_item_id')->filter())->get(['id', 'cost_center_id', 'project_id'])->keyBy('id');
        foreach ($po->items as $item) {
            $src = $from[$item->rfq_item_id] ?? null;
            $item->update([
                'tax_code_id' => $tax?->id, 'tax_rate_bp' => $tax?->rate_bp ?? 0, 'tax_kind' => $tax?->kind,
                'tax_cents' => $tax ? Tax::of($item->total_cents, $tax->rate_bp) : 0,
                'cost_center_id' => $src?->cost_center_id, 'project_id' => $src?->project_id, 'ledger_account_id' => $account,
            ]);
        }

        return $this->retotal($po);
    }

    /** Recomputes the order's tax from its lines. */
    public function retotal(PurchaseOrder $po): PurchaseOrder
    {
        $items = $po->items()->get(['id', 'tax_kind', 'tax_cents']);
        $po->update([
            'tax_cents' => $items->where('tax_kind', '!=', 'reverse')->sum('tax_cents'),
            'reverse_tax_cents' => $items->where('tax_kind', 'reverse')->sum('tax_cents'),
        ]);

        return $po;
    }

    public function canAssign(PurchaseOrder $po, User $user): bool
    {
        return $po->status !== 'cancelled' && $user->allowed('orders', 'E') && ($user->isAdmin() || ($user->role === 'buyer' && $po->buyer_id === $user->id));
    }

    /** The tax code can change only while nothing has been invoiced on the order. */
    public function taxLocked(PurchaseOrder $po): bool
    {
        return Invoice::where('purchase_order_id', $po->id)->where('status', '!=', 'rejected')->exists();
    }

    /**
     * Sets tax and account assignment on order lines.
     *
     * @param  array<int|string, array{tax_code_id?:mixed,cost_center_id?:mixed,project_id?:mixed,ledger_account_id?:mixed}>  $lines  order item id => values
     */
    public function assign(PurchaseOrder $po, User $user, array $lines): PurchaseOrder
    {
        if (! $this->canAssign($po, $user)) {
            throw new BusinessRule('You cannot change the tax and account assignment of this order.');
        }
        $locked = $this->taxLocked($po);
        $pick = function (string $class, mixed $id, ?int $current, string $what) {
            $id = $id ? (int) $id : null;
            if ($id === null || $id === $current) {
                return $id;
            }

            return $class::where('is_active', true)->whereKey($id)->value('id') ?? throw new BusinessRule("Choose an active {$what}.");
        };

        return DB::transaction(function () use ($po, $lines, $locked, $pick) {
            foreach ($po->items as $item) {
                if (! array_key_exists($item->id, $lines)) {
                    continue;
                }
                $row = $lines[$item->id];
                $attrs = [
                    'cost_center_id' => $pick(CostCenter::class, $row['cost_center_id'] ?? null, $item->cost_center_id, 'cost centre'),
                    'project_id' => $pick(Project::class, $row['project_id'] ?? null, $item->project_id, 'project'),
                    'ledger_account_id' => $pick(LedgerAccount::class, $row['ledger_account_id'] ?? null, $item->ledger_account_id, 'ledger account'),
                ];
                $taxId = ($row['tax_code_id'] ?? null) ? (int) $row['tax_code_id'] : null;
                if ($taxId !== $item->tax_code_id) {
                    if ($locked) {
                        throw new BusinessRule('The tax code cannot change after an invoice was received for this order.');
                    }
                    $tax = $taxId ? (TaxCode::where('is_active', true)->find($taxId) ?? throw new BusinessRule('Choose an active tax code.')) : null;
                    $attrs += ['tax_code_id' => $tax?->id, 'tax_rate_bp' => $tax?->rate_bp ?? 0, 'tax_kind' => $tax?->kind, 'tax_cents' => $tax ? Tax::of($item->total_cents, $tax->rate_bp) : 0];
                }
                $item->update($attrs);
            }
            Audit::log('Order', 'Changed tax and account assignment', $po, $po->number, supplierId: $po->supplier_id);

            return $this->retotal($po->fresh());
        });
    }

    /** The lines that still need a cost centre, when the organisation requires one. @return array<int, string> */
    public function missingCostCenters(PurchaseOrder $po): array
    {
        return $this->requiresCostCenter() ? $po->items()->whereNull('cost_center_id')->pluck('name')->all() : [];
    }

    /** Tax of an invoice line: the order line's code and rate, applied to what was invoiced. */
    public function invoiceLineTax(PurchaseOrderItem $item, int $netCents): array
    {
        return ['tax_code_id' => $item->tax_code_id, 'tax_rate_bp' => $item->tax_rate_bp, 'tax_kind' => $item->tax_kind, 'tax_cents' => Tax::of($netCents, (int) $item->tax_rate_bp)];
    }

    /** Net ordered per cost centre this year, on orders that are not cancelled. @return array<int, int> */
    public function committedByCostCenter(?int $year = null): array
    {
        $year ??= (int) now()->year;

        return PurchaseOrderItem::query()->whereNotNull('cost_center_id')
            ->whereHas('purchaseOrder', fn ($q) => $q->where('status', '!=', 'cancelled')->whereYear('created_at', $year))
            ->selectRaw('cost_center_id, sum(total_cents) as n')->groupBy('cost_center_id')->pluck('n', 'cost_center_id')->map(fn ($n) => (int) $n)->all();
    }

    /** Lines of requisitions in progress that still lack a cost centre. */
    public function requisitionLinesWithoutCostCenter(): int
    {
        return RequisitionItem::whereNull('cost_center_id')->whereHas('requisition', fn ($q) => $q->whereIn('status', ['draft', 'pending']))->count();
    }
}
