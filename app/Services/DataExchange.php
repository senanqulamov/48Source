<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Contract;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Models\Rfq;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Support\Str;

/**
 * Every list that can leave 48Source as a file, and every list that can come in from one.
 *
 * A set has a label, the module whose permission it needs, the page where its rows are seen, and for an import the
 * columns of its template. Documents with a workflow (requests, orders, invoices, contracts, requisitions) are only
 * exported: they are created in 48Source, where their rules and approvals apply.
 */
class DataExchange
{
    public const MAX_ROWS = 5000;

    /** key => [label, description, icon, module, route of the list, can be imported] */
    public const SETS = [
        'suppliers' => ['Suppliers', 'Companies you buy from, with contact and category.', 'building', 'suppliers', 'suppliers.index', true],
        'categories' => ['Categories', 'The tree of categories used by requests, suppliers and budgets.', 'box', 'catalog', 'categories.index', true],
        'products' => ['Products', 'Products of the marketplace catalogue, by SKU.', 'store', 'catalog', 'market.products', true],
        'budgets' => ['Budgets', 'The budget of a category for a year.', 'chart', 'spend', 'spend.index', true],
        'rfqs' => ['Requests for quotation', 'Every request with its status, deadline and budget.', 'file', 'rfqs', 'rfqs.index', false],
        'orders' => ['Purchase orders', 'Orders with supplier, total and delivery dates.', 'truck', 'orders', 'orders.index', false],
        'requisitions' => ['Requisitions', 'Internal purchase requests and their decisions.', 'inbox', 'requisitions', 'requisitions.index', false],
        'contracts' => ['Contracts', 'Contracts with their ceiling, released amount and dates.', 'clip', 'contracts', 'contracts.index', false],
        'invoices' => ['Invoices', 'Supplier invoices with totals, due dates and payment.', 'file', 'invoices', 'invoices.index', false],
        'users' => ['Users', 'People with access, their role and status. Passwords are never exported.', 'users', 'users', 'users.index', false],
    ];

    /** The sets a person may use: export needs V on the module, import needs C. */
    public function sets(User $user, string $mode): array
    {
        return array_filter(self::SETS, fn ($s) => ($mode !== 'import' || $s[5]) && $user->allowed($s[3], $mode === 'import' ? 'C' : 'V'));
    }

    /**
     * The columns of an import template.
     *
     * @return array<int, array{0:string,1:bool,2:string,3:string}> name, required, what goes in it, example
     */
    public function columns(string $set): array
    {
        return match ($set) {
            'suppliers' => [
                ['name', true, 'The name of the company. It must not exist yet.', 'Example Supplies Ltd'],
                ['email', false, 'The address invitations are sent to.', 'sales@example.test'],
                ['city', false, 'City of the main office.', 'Baku'],
                ['contact', false, 'The person you speak to.', 'Jane Doe'],
                ['phone', false, 'Any format.', '+994 12 000 00 00'],
                ['category', false, 'The name of an existing category.', 'Steel & metals'],
            ],
            'categories' => [
                ['name', true, 'The name of the category. It must not exist yet.', 'Safety equipment'],
                ['parent', false, 'The name of the category above it. Empty for a top category.', 'Industrial supplies'],
            ],
            'products' => [
                ['sku', true, 'Your code of the product, up to 40 characters. It must not exist yet.', 'PPE-0001'],
                ['name', true, 'The name people search for.', 'Safety helmet, white'],
                ['unit', true, 'How it is counted: pcs, kg, m, box.', 'pcs'],
                ['category', false, 'The name of an existing category.', 'Safety equipment'],
                ['description', false, 'A short text for the product page.', 'EN 397, adjustable'],
            ],
            'budgets' => [
                ['year', true, 'Four digits.', (string) now()->year],
                ['category', true, 'The name of an existing category.', 'Steel & metals'],
                ['amount', true, 'A number above zero, without a currency sign.', '250000.00'],
                ['currency', false, 'An active currency code. Empty means the first active currency.', $this->currency()],
            ],
            default => [],
        };
    }

    /** @return array{0:array<int,string>,1:array<int,array<int,string>>} the heading and one example row */
    public function template(string $set): array
    {
        $cols = $this->columns($set);

        return [array_column($cols, 0), [array_column($cols, 3)]];
    }

    public function count(string $set): int
    {
        return $this->query($set)->count();
    }

    /** @return array{0:array<int,string>,1:\Generator} */
    public function export(string $set): array
    {
        $d = fn ($v) => $v ? $v->format('Y-m-d') : '';
        $m = fn ($c) => $c === null ? '' : number_format($c / 100, 2, '.', '');
        [$head, $row] = match ($set) {
            'suppliers' => [['name', 'legal_name', 'category', 'city', 'country', 'contact', 'email', 'phone', 'status', 'rating', 'created'],
                fn ($s) => [$s->name, $s->legal_name, $s->category?->name, $s->city, $s->country, $s->contact_name, $s->email, $s->phone, $s->status, $s->rating_tenths ? $s->rating_tenths / 10 : '', $d($s->created_at)]],
            'categories' => [['name', 'parent'], fn ($c) => [$c->name, $c->parent?->name]],
            'products' => [['sku', 'name', 'unit', 'category', 'description', 'status'], fn ($p) => [$p->sku, $p->name, $p->unit, $p->category?->name, $p->description, $p->status]],
            'budgets' => [['year', 'category', 'amount', 'currency'], fn ($b) => [$b->year, $b->category?->name, $m($b->amount_cents), $b->currency]],
            'rfqs' => [['number', 'title', 'type', 'category', 'buyer', 'status', 'currency', 'budget', 'deadline', 'published', 'awarded'],
                fn ($r) => [$r->number, $r->title, $r->type, $r->category?->name, $r->buyer?->name, $r->status, $r->currency, $m($r->budget_cents), $d($r->deadline_at), $d($r->published_at), $d($r->awarded_at)]],
            'orders' => [['number', 'request', 'supplier', 'buyer', 'status', 'currency', 'total', 'tax', 'expected', 'issued', 'delivered'],
                fn ($o) => [$o->number, $o->rfq?->number, $o->supplier?->name, $o->buyer?->name, $o->status, $o->currency, $m($o->total_cents), $m($o->tax_cents), $d($o->expected_at), $d($o->issued_at), $d($o->delivered_at)]],
            'requisitions' => [['number', 'title', 'requester', 'category', 'status', 'currency', 'total', 'needed_by', 'submitted', 'decided'],
                fn ($q) => [$q->number, $q->title, $q->requester?->name, $q->category?->name, $q->status, $q->currency, $m($q->total_cents), $d($q->needed_by), $d($q->submitted_at), $d($q->decided_at)]],
            'contracts' => [['number', 'title', 'supplier', 'owner', 'status', 'currency', 'ceiling', 'released', 'starts', 'ends'],
                fn ($c) => [$c->number, $c->title, $c->supplier?->name, $c->owner?->name, $c->status, $c->currency, $m($c->ceiling_cents), $m($c->released_cents), $d($c->starts_on), $d($c->ends_on)]],
            'invoices' => [['number', 'supplier_reference', 'order', 'supplier', 'status', 'currency', 'total', 'tax', 'issued', 'due', 'paid'],
                fn ($i) => [$i->number, $i->supplier_ref, $i->order?->number, $i->supplier?->name, $i->status, $i->currency, $m($i->total_cents), $m($i->tax_cents), $d($i->issued_on), $d($i->due_on), $d($i->paid_at)]],
            'users' => [['name', 'email', 'role', 'status', 'department', 'phone', 'supplier', 'last_login'],
                fn ($u) => [$u->name, $u->email, $u->role, $u->status, $u->department, $u->phone, $u->supplier?->name, $d($u->last_login_at)]],
            default => throw new BusinessRule('Choose what to export.'),
        };
        $rows = (function () use ($set, $row) {
            foreach ($this->query($set)->lazy(500) as $model) {
                yield array_map(fn ($v) => $v ?? '', $row($model));
            }
        })();

        return [$head, $rows];
    }

    private function query(string $set)
    {
        return match ($set) {
            'suppliers' => Supplier::with('category')->orderBy('name'),
            'categories' => Category::with('parent')->orderBy('name'),
            'products' => Product::with('category')->orderBy('sku'),
            'budgets' => Budget::with('category')->orderByDesc('year')->orderBy('id'),
            'rfqs' => Rfq::with(['category', 'buyer'])->orderByDesc('id'),
            'orders' => PurchaseOrder::with(['rfq', 'supplier', 'buyer'])->orderByDesc('id'),
            'requisitions' => Requisition::with(['requester', 'category'])->orderByDesc('id'),
            'contracts' => Contract::with(['supplier', 'owner'])->orderByDesc('id'),
            'invoices' => Invoice::with(['order', 'supplier'])->orderByDesc('id'),
            'users' => User::with('supplier')->where('role', '!=', 'owner')->orderBy('name'),
            default => throw new BusinessRule('Choose what to export.'),
        };
    }

    /**
     * Reads the sheet of an import: checks its first row against the template and returns the rows by column name.
     *
     * @param  array<int, array<int, mixed>>  $sheet
     * @return array<int, array<string, string>>
     */
    public function read(string $set, array $sheet): array
    {
        $cols = $this->columns($set);
        if (! $cols) {
            throw new BusinessRule('This list cannot be imported.');
        }
        $head = array_map(fn ($h) => mb_strtolower(trim((string) $h)), array_shift($sheet) ?? []);
        $missing = array_values(array_diff(array_column(array_filter($cols, fn ($c) => $c[1]), 0), $head));
        if ($missing) {
            throw new BusinessRule('The first row of the file needs the column'.(count($missing) > 1 ? 's' : '').' "'.implode('", "', $missing).'". Download the template to see the layout.');
        }
        $known = array_column($cols, 0);
        $rows = [];
        foreach ($sheet as $cells) {
            $row = [];
            foreach ($head as $i => $name) {
                if (in_array($name, $known, true)) {
                    $row[$name] = is_scalar($cells[$i] ?? null) ? trim((string) $cells[$i]) : '';
                }
            }
            // The line number of the file stays with the row, so a mistake can be found.
            $rows[] = implode('', $row) === '' ? null : $row;
        }
        while ($rows && end($rows) === null) {
            array_pop($rows);
        }
        if (! array_filter($rows)) {
            throw new BusinessRule('The file has no rows under its first row.');
        }
        if (count($rows) > self::MAX_ROWS) {
            throw new BusinessRule('The file has more than '.number_format(self::MAX_ROWS).' rows. Split it into smaller files.');
        }

        return $rows;
    }

    /**
     * Saves one row. Returns null when it was saved, or the reason it was skipped.
     *
     * @param  array<string, string>  $row
     */
    public function save(string $set, array $row): ?string
    {
        $cat = function (string $name) {
            return $name === '' ? null : Category::where('name', $name)->value('id');
        };
        switch ($set) {
            case 'suppliers':
                if (($row['name'] ?? '') === '') {
                    return 'the name is empty.';
                }
                if (Supplier::where('name', $row['name'])->exists()) {
                    return "\"{$row['name']}\" already exists.";
                }
                if (($row['email'] ?? '') !== '' && ! filter_var($row['email'], FILTER_VALIDATE_EMAIL)) {
                    return "\"{$row['email']}\" is not an email address.";
                }
                if (($row['category'] ?? '') !== '' && ! $cat($row['category'])) {
                    return "the category \"{$row['category']}\" does not exist.";
                }
                Supplier::create(['name' => $row['name'], 'email' => ($row['email'] ?? '') ?: null, 'city' => ($row['city'] ?? '') ?: null, 'contact_name' => ($row['contact'] ?? '') ?: null,
                    'phone' => ($row['phone'] ?? '') ?: null, 'category_id' => $cat($row['category'] ?? ''), 'status' => 'pending']);

                return null;
            case 'categories':
                if (($row['name'] ?? '') === '') {
                    return 'the name is empty.';
                }
                if (mb_strlen($row['name']) > 120) {
                    return 'the name is longer than 120 characters.';
                }
                if (Category::where('name', $row['name'])->exists()) {
                    return "\"{$row['name']}\" already exists.";
                }
                $parent = $cat($row['parent'] ?? '');
                if (($row['parent'] ?? '') !== '' && ! $parent) {
                    return "the category above, \"{$row['parent']}\", does not exist. Put it in an earlier row.";
                }
                $slug = $base = Str::slug($row['name']) ?: 'category';
                for ($n = 2; Category::where('slug', $slug)->exists(); $n++) {
                    $slug = $base.'-'.$n;
                }
                Category::create(['name' => $row['name'], 'parent_id' => $parent, 'slug' => $slug]);

                return null;
            case 'products':
                foreach (['sku', 'name', 'unit'] as $need) {
                    if (($row[$need] ?? '') === '') {
                        return "the {$need} is empty.";
                    }
                }
                if (mb_strlen($row['sku']) > 40) {
                    return 'the SKU is longer than 40 characters.';
                }
                if (Product::where('sku', $row['sku'])->exists()) {
                    return "the SKU \"{$row['sku']}\" already exists.";
                }
                if (($row['category'] ?? '') !== '' && ! $cat($row['category'])) {
                    return "the category \"{$row['category']}\" does not exist.";
                }
                Product::create(['sku' => $row['sku'], 'name' => $row['name'], 'unit' => mb_substr($row['unit'], 0, 20), 'category_id' => $cat($row['category'] ?? ''), 'description' => ($row['description'] ?? '') ?: null]);

                return null;
            case 'budgets':
                $year = (int) ($row['year'] ?? 0);
                if ($year < 2000 || $year > 2100) {
                    return 'the year must be four digits.';
                }
                $category = $cat($row['category'] ?? '');
                if (! $category) {
                    return 'the category "'.($row['category'] ?? '').'" does not exist.';
                }
                $cents = Money::parse($row['amount'] ?? '');
                if ($cents === null || $cents <= 0) {
                    return 'the amount must be a number above zero.';
                }
                $currency = mb_strtoupper(($row['currency'] ?? '') ?: $this->currency());
                if (! Currency::where('code', $currency)->where('active', true)->exists()) {
                    return "the currency \"{$currency}\" is not active.";
                }
                app(BudgetService::class)->set($year, $category, $cents, $currency);

                return null;
        }

        return 'this list cannot be imported.';
    }

    public function logImport(string $set, int $saved, int $skipped): void
    {
        Audit::log('Import', 'Imported '.mb_strtolower(self::SETS[$set][0]).": {$saved} saved, {$skipped} skipped");
    }

    public function logExport(string $set, int $rows): void
    {
        Audit::log('Export', 'Exported '.mb_strtolower(self::SETS[$set][0]).": {$rows} rows");
    }

    private function currency(): string
    {
        return (string) (Currency::where('active', true)->orderBy('code')->value('code') ?? 'USD');
    }
}
