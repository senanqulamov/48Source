<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * The knowledge database of Ask 48Source (built by `php artisan assistant:knowledge`): every record of the site,
 * the names, dates and texts in it, and which account can see which record.
 *
 * It finds what a question names: a person ("Aysel Məmmədova"), a company, a product, a market, a title, or a date
 * ("12.11.2026", "12 noyabr", "dünən"). Only records the asking account can see are found, and every record found is
 * checked again against the live site rules (visibleTo and the role permissions) before it is shown, so a database
 * built a while ago never shows more than the site would.
 */
class AskKnowledge
{
    private static ?PDO $db = null;

    private static ?bool $ok = null;

    private const MONTHS = [
        1 => ['yanvar', 'january', 'jan', 'январ', 'янв'], 2 => ['fevral', 'february', 'feb', 'феврал', 'фев'], 3 => ['mart', 'march', 'mar', 'март', 'мар'],
        4 => ['aprel', 'april', 'apr', 'апрел', 'апр'], 5 => ['may', 'май', 'мая'], 6 => ['iyun', 'june', 'jun', 'июн'], 7 => ['iyul', 'july', 'jul', 'июл'],
        8 => ['avqust', 'august', 'aug', 'август', 'авг'], 9 => ['sentyabr', 'september', 'sep', 'sept', 'сентябр', 'сен'], 10 => ['oktyabr', 'october', 'oct', 'октябр', 'окт'],
        11 => ['noyabr', 'november', 'nov', 'ноябр', 'ноя'], 12 => ['dekabr', 'december', 'dec', 'декабр', 'дек'],
    ];

    /** Which records the site runs on: the connection and its database. */
    public static function source(): string
    {
        $c = (string) config('database.default');
        $db = (string) config('database.connections.'.$c.'.database');

        return $c.':'.(is_file($db) ? realpath($db) : $db);
    }

    public static function forget(): void
    {
        self::$db = null;
        self::$ok = null;
    }

    public function available(): bool
    {
        // Only a database built from the records the site runs on now (a copy, a test database or a restored backup
        // is another source: then nothing is found here, and the other answers work as before).
        return self::$ok ??= is_file(storage_path(\App\Console\Commands\AssistantKnowledge::FILE)) && $this->db() !== null
            && ($this->all("SELECT value FROM meta WHERE key = 'source'")[0]['value'] ?? null) === self::source();
    }

    private function db(): ?PDO
    {
        if (self::$db === null) {
            try {
                self::$db = new PDO('sqlite:'.storage_path(\App\Console\Commands\AssistantKnowledge::FILE), null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY]);
                self::$db->query('SELECT 1 FROM records LIMIT 1');
            } catch (\Throwable) {
                self::$db = null;
            }
        }

        return self::$db;
    }

    private function all(string $sql, array $args = []): array
    {
        $st = $this->db()->prepare($sql);
        $st->execute($args);

        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** The scope of an account; null when the account is newer than the database (then only the live check decides). */
    private function scope(User $user): ?int
    {
        $r = $this->all('SELECT scope_id FROM accounts WHERE user_id = ?', [$user->id]);

        return $r ? (int) $r[0]['scope_id'] : null;
    }

    /**
     * Records of this account's scope whose text matches an FTS5 query, best first: [rk => [kind, text]]. The internal
     * facts are searched and returned for sourcing roles only. Empty for an account newer than the database. Every
     * record is checked live again before anything of it is shown (record()).
     *
     * @return array<string,array{0:string,1:string}>
     */
    public function searchRecords(User $user, string $match, int $limit = 40): array
    {
        if ($match === '' || ! $this->available() || ($scope = $this->scope($user)) === null) {
            return [];
        }
        $inner = $user->isSourcing();
        try {
            $rows = $this->all('SELECT x.rk, x.kind, x.body'.($inner ? ", x.inner" : ", '' inner").' FROM record_fts x JOIN scope_records s ON s.rk = x.rk AND s.scope_id = ? WHERE record_fts MATCH ? ORDER BY bm25(record_fts) LIMIT '.max(1, $limit),
                [$scope, ($inner ? '{kind body inner}' : '{kind body}').' : ('.$match.')']);
        } catch (\Throwable) {
            return [];
        }
        $out = [];
        foreach ($rows as $r) {
            $out[$r['rk']] = [(string) $r['kind'], $r['kind'].' '.$r['body'].' '.$r['inner']];
        }

        return $out;
    }

    /** How many records of this account's scope match an FTS5 query, and how many it has: for the weight of a word. */
    public function countRecords(User $user, string $match): array
    {
        if (! $this->available() || ($scope = $this->scope($user)) === null) {
            return [0, 0];
        }
        try {
            $cols = $user->isSourcing() ? '{kind body inner}' : '{kind body}';
            $n = (int) ($this->all('SELECT count(*) n FROM record_fts x JOIN scope_records s ON s.rk = x.rk AND s.scope_id = ? WHERE record_fts MATCH ?', [$scope, $cols.' : ('.$match.')'])[0]['n'] ?? 0);
            $all = (int) ($this->all('SELECT records n FROM scopes WHERE scope_id = ?', [$scope])[0]['n'] ?? 0);
        } catch (\Throwable) {
            return [0, 0];
        }

        return [$n, $all];
    }

    /** The record a document number or a code belongs to ("RFQ-2026-W0212", "WF-P2"), or null. */
    public function rkOf(string $key): ?string
    {
        if (! $this->available()) {
            return null;
        }
        $r = $this->all('SELECT rk FROM records WHERE key = ? COLLATE NOCASE LIMIT 1', [$key]);
        if (! $r) {
            $r = $this->all("SELECT rk FROM facts WHERE kind = 'code' AND folded = ? LIMIT 1", [mb_strtolower($key)]);
        }

        return $r ? (string) $r[0]['rk'] : null;
    }

    /** Whether this account may see this record now, by the live site rules. */
    public function canSee(User $user, string $type, int $id): bool
    {
        $def = self::types()[$type] ?? null;
        if (! $def) {
            return false;
        }
        if (isset($def['model'])) {
            return $user->allowed($def['module']) && $def['model']::visibleTo($user)->whereKey($id)->exists();
        }

        return in_array($id, $this->visibleIds($user, $type), true);
    }

    /**
     * The documents and named things, with the module whose permission they need and how to find what one
     * account sees. 'scope' is a model with visibleTo; 'rule' a named rule below. Fields: column => [label, kind].
     * Kinds: person, company, date, money, status, title, place, code, text. A third element true marks a field of
     * the buyer side (the RFQ budget, the buyer's name): the site shows it to buyers and administrators only, and so
     * does the assistant.
     */
    public static function types(): array
    {
        return [
            'rfq' => ['table' => 'rfqs', 'model' => \App\Models\Rfq::class, 'module' => 'rfqs', 'label' => 'Request for quotation', 'route' => 'rfqs.show', 'key' => 'number', 'name' => 'title',
                'fields' => ['title' => ['Title', 'title'], 'status' => ['Status', 'status'], 'buyer_id' => ['Buyer', 'person', true], 'category_id' => ['Category', 'category'], 'budget_cents' => ['Budget', 'money', true],
                    'deadline_at' => ['Deadline', 'date'], 'required_by' => ['Needed by', 'date'], 'delivery_location' => ['Delivery location', 'place'], 'published_at' => ['Published', 'date'], 'awarded_at' => ['Awarded', 'date'], 'created_at' => ['Created', 'date'], 'id' => ['Awarded to', 'winner', true]]],
            'order' => ['table' => 'purchase_orders', 'model' => \App\Models\PurchaseOrder::class, 'module' => 'orders', 'label' => 'Purchase order', 'route' => 'orders.show', 'key' => 'number',
                'fields' => ['status' => ['Status', 'status'], 'supplier_id' => ['Supplier', 'company'], 'buyer_id' => ['Buyer', 'person', true], 'total_cents' => ['Amount', 'money'], 'expected_at' => ['Expected', 'date'],
                    'issued_at' => ['Issued', 'date'], 'delivered_at' => ['Delivered', 'date'], 'delivery_location' => ['Delivery location', 'place'], 'created_at' => ['Created', 'date'], 'rfq_id' => ['Request for quotation', 'rfqno'], 'contract_id' => ['Contract', 'ctno'], 'id' => ['Contract', 'ctbypo']]],
            'invoice' => ['table' => 'invoices', 'model' => \App\Models\Invoice::class, 'module' => 'invoices', 'label' => 'Invoice', 'route' => 'invoices.show', 'key' => 'number',
                'fields' => ['supplier_ref' => ['Supplier reference', 'code'], 'status' => ['Status', 'status'], 'supplier_id' => ['Supplier', 'company'], 'total_cents' => ['Amount', 'money'], 'issued_on' => ['Issued', 'date'],
                    'due_on' => ['Due', 'date'], 'paid_at' => ['Paid', 'date'], 'submitted_by' => ['Submitted by', 'person'], 'created_at' => ['Created', 'date'], 'purchase_order_id' => ['Purchase order', 'pono']]],
            'contract' => ['table' => 'contracts', 'model' => \App\Models\Contract::class, 'module' => 'contracts', 'label' => 'Contract', 'route' => 'contracts.show', 'key' => 'number', 'name' => 'title',
                'fields' => ['title' => ['Title', 'title'], 'status' => ['Status', 'status'], 'supplier_id' => ['Supplier', 'company'], 'owner_id' => ['Owner', 'person', true], 'ceiling_cents' => ['Ceiling', 'money'],
                    'starts_on' => ['Starts', 'date'], 'ends_on' => ['Ends', 'date'], 'created_at' => ['Created', 'date'], 'rfq_id' => ['Request for quotation', 'rfqno'], 'purchase_order_id' => ['Purchase order', 'pono']]],
            'requisition' => ['table' => 'requisitions', 'model' => \App\Models\Requisition::class, 'module' => 'requisitions', 'label' => 'Requisition', 'route' => 'requisitions.show', 'key' => 'number', 'name' => 'title',
                'fields' => ['title' => ['Title', 'title'], 'status' => ['Status', 'status'], 'requester_id' => ['Requester', 'person'], 'category_id' => ['Category', 'category'], 'total_cents' => ['Amount', 'money'],
                    'needed_by' => ['Needed by', 'date'], 'submitted_at' => ['Submitted', 'date'], 'created_at' => ['Created', 'date']]],
            'market' => ['table' => 'market_orders', 'model' => \App\Models\MarketOrder::class, 'module' => 'marketplace', 'label' => 'Marketplace order', 'route' => 'market.orders.show', 'key' => 'number',
                'fields' => ['status' => ['Status', 'status'], 'store_id' => ['Store', 'store'], 'supplier_id' => ['Supplier', 'company'], 'buyer_id' => ['Buyer', 'person'], 'total_cents' => ['Amount', 'money'],
                    'deliver_to' => ['Deliver to', 'place'], 'delivered_at' => ['Delivered', 'date'], 'created_at' => ['Created', 'date']]],
            'rfi' => ['table' => 'rfis', 'model' => \App\Models\Rfi::class, 'module' => 'rfqs', 'label' => 'Request for information', 'route' => 'rfis.show', 'key' => 'number', 'name' => 'title',
                'fields' => ['title' => ['Title', 'title'], 'status' => ['Status', 'status'], 'buyer_id' => ['Buyer', 'person', true], 'deadline_at' => ['Deadline', 'date'], 'created_at' => ['Created', 'date']]],
            'assessment' => ['table' => 'field_assessments', 'model' => \App\Models\FieldAssessment::class, 'module' => 'field', 'label' => 'Field assessment', 'route' => 'assessments.show', 'key' => 'number', 'name' => 'title',
                'fields' => ['title' => ['Title', 'title'], 'status' => ['Status', 'status'], 'supplier_id' => ['Supplier', 'company'], 'assigned_to' => ['Assigned to', 'person'], 'due_on' => ['Due', 'date'], 'created_at' => ['Created', 'date']]],
            'service_act' => ['table' => 'service_acts', 'model' => \App\Models\ServiceAct::class, 'module' => 'invoices', 'label' => 'Service act', 'route' => null, 'key' => 'number',
                'fields' => ['status' => ['Status', 'status'], 'supplier_id' => ['Supplier', 'company'], 'period_from' => ['From', 'date'], 'period_to' => ['To', 'date'], 'created_at' => ['Created', 'date']]],
            'credit_note' => ['table' => 'credit_notes', 'model' => \App\Models\CreditNote::class, 'module' => 'invoices', 'label' => 'Credit note', 'route' => null, 'key' => 'number',
                'fields' => ['status' => ['Status', 'status'], 'supplier_id' => ['Supplier', 'company'], 'total_cents' => ['Amount', 'money'], 'issued_on' => ['Issued', 'date'], 'reason' => ['Reason', 'text'], 'created_at' => ['Created', 'date']]],
            // Named things without a visibleTo scope: the rule says who sees them, as the site's pages do.
            'supplier' => ['table' => 'suppliers', 'rule' => 'supplier', 'module' => 'suppliers', 'label' => 'Supplier', 'route' => null, 'key' => 'name',
                'fields' => ['legal_name' => ['Legal name', 'company'], 'city' => ['City', 'place'], 'contact_name' => ['Contact person', 'person'], 'status' => ['Status', 'status'], 'category_id' => ['Category', 'category'], 'approved_at' => ['Approved', 'date']]],
            'product' => ['table' => 'products', 'rule' => 'catalog', 'module' => 'catalog', 'label' => 'Product', 'route' => null, 'key' => 'name',
                'fields' => ['sku' => ['SKU', 'code'], 'category_id' => ['Category', 'category'], 'unit' => ['Unit', 'code'], 'status' => ['Status', 'status']]],
            'category' => ['table' => 'categories', 'rule' => 'catalog', 'module' => 'catalog', 'label' => 'Category', 'route' => null, 'key' => 'name', 'fields' => ['parent_id' => ['Parent category', 'category']]],
            'market_place' => ['table' => 'markets', 'rule' => 'marketplace', 'module' => 'marketplace', 'label' => 'Market', 'route' => null, 'key' => 'name', 'fields' => ['city' => ['City', 'place'], 'address' => ['Address', 'place'], 'status' => ['Status', 'status']]],
            'store' => ['table' => 'stores', 'rule' => 'marketplace', 'module' => 'marketplace', 'label' => 'Store', 'route' => null, 'key' => 'name', 'fields' => ['market_id' => ['Market', 'market'], 'stall' => ['Stall', 'code'], 'status' => ['Status', 'status']]],
            'warehouse' => ['table' => 'warehouses', 'rule' => 'store', 'module' => 'marketplace', 'label' => 'Warehouse', 'route' => null, 'key' => 'name', 'fields' => ['code' => ['Code', 'code'], 'store_id' => ['Store', 'store'], 'address' => ['Address', 'place'], 'keeper' => ['Keeper', 'person']]],
            'project' => ['table' => 'projects', 'rule' => 'sourcing', 'module' => 'spend', 'label' => 'Project', 'route' => null, 'key' => 'name', 'fields' => ['code' => ['Code', 'code'], 'manager_id' => ['Manager', 'person'], 'budget_cents' => ['Budget', 'money'], 'ends_on' => ['Ends', 'date']]],
            'cost_center' => ['table' => 'cost_centers', 'rule' => 'sourcing', 'module' => 'spend', 'label' => 'Cost center', 'route' => null, 'key' => 'name', 'fields' => ['code' => ['Code', 'code'], 'owner_id' => ['Owner', 'person'], 'budget_cents' => ['Budget', 'money']]],
            'site' => ['table' => 'sites', 'rule' => 'sourcing', 'module' => 'orders', 'label' => 'Delivery site', 'route' => null, 'key' => 'name', 'fields' => ['code' => ['Code', 'code'], 'address' => ['Address', 'place'], 'contact_name' => ['Contact person', 'person'], 'receiving_hours' => ['Receiving hours', 'text']]],
            'person' => ['table' => 'users', 'rule' => 'people', 'module' => 'users', 'label' => 'Person', 'route' => null, 'key' => 'name', 'fields' => ['role' => ['Role', 'role'], 'department' => ['Department', 'text'], 'supplier_id' => ['Company', 'company'], 'store_id' => ['Store', 'store']]],
        ];
    }

    /** The ids of one type an account can see, by the site's own rules. */
    public function visibleIds(User $user, string $type): array
    {
        $def = self::types()[$type];
        if (isset($def['model'])) {
            if (! $user->allowed($def['module'])) {
                return [];
            }

            return $def['model']::visibleTo($user)->pluck('id')->all();
        }
        $all = fn () => DB::table($def['table'])->when(\Illuminate\Support\Facades\Schema::hasColumn($def['table'], 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))->pluck('id')->all();

        return match ($def['rule']) {
            // Buyers and administrators have the supplier list; a supplier sees its own company.
            'supplier' => $user->allowed('suppliers') ? $all() : ($user->supplier_id ? [(int) $user->supplier_id] : []),
            'catalog', 'marketplace' => $user->allowed('catalog') || $user->allowed('marketplace') ? $all() : [],
            // A warehouse belongs to a store: its own people and administrators.
            'store' => $user->isAdmin() ? $all() : ($user->store_id ? DB::table('warehouses')->where('store_id', $user->store_id)->pluck('id')->all() : []),
            'sourcing' => $user->isSourcing() ? $all() : [],
            // People: administrators have the user list. Others see the names on their own documents, as facts of
            // those documents; their own account is the top of their tree.
            'people' => $user->allowed('users') ? DB::table('users')->where('role', '!=', 'owner')->pluck('id')->all() : [],
            default => [],
        };
    }

    /** Kinds of fact that name something: what a question can point at. */
    private const NAMES = ['name', 'person', 'company', 'title', 'place', 'category', 'store', 'market', 'code'];

    /**
     * What a question names, among the records this account can see.
     *
     * @param  callable(string):bool  $common  whether a folded word is an ordinary word (then it alone never names anything)
     * @return array<int, array{value:string, kind:string, rks:array, exact:bool, words:int, span:string}> best first
     */
    public function find(User $user, string $question, callable $common): array
    {
        if (! $this->available()) {
            return [];
        }
        $words = preg_split('~[^\pL\pN-]+~u', \App\Console\Commands\AssistantKnowledge::fold($question), -1, PREG_SPLIT_NO_EMPTY);
        $words = array_values(array_filter($words, fn ($w) => mb_strlen($w) > 1));
        if (! $words) {
            return [];
        }
        $grams = [];
        for ($n = min(6, count($words)); $n >= 1; $n--) {
            for ($i = 0; $i + $n <= count($words); $i++) {
                $grams[implode(' ', array_slice($words, $i, $n))] = $n;
            }
        }
        $scope = $this->scope($user);
        $in = implode(',', array_fill(0, count($grams), '?'));
        $kinds = "'".implode("','", self::NAMES)."'";
        $own = $user->isSourcing() ? '' : ' AND f.internal = 0';
        $sql = "SELECT f.value, f.kind, f.folded, f.rk FROM facts f".($scope ? ' JOIN scope_records s ON s.rk = f.rk AND s.scope_id = '.$scope : '')." WHERE f.kind IN ($kinds) AND f.folded IN ($in)".$own;
        $found = [];
        foreach ($this->all($sql, array_keys($grams)) as $r) {
            $n = $grams[$r['folded']];
            // One ordinary word ("sement", "bazar") names nothing on its own.
            if ($n === 1 && (mb_strlen($r['folded']) < 4 || $common($r['folded']))) {
                continue;
            }
            $k = $r['folded'].'|'.$r['kind'];
            $found[$k] ??= ['value' => $r['value'], 'kind' => $r['kind'], 'rks' => [], 'exact' => true, 'words' => $n, 'span' => $r['folded']];
            $found[$k]['rks'][] = $r['rk'];
        }
        // The start of a name of two words or more ("Bərəkət Tikinti Təchizatı" for "... MMC"), when only one name starts so.
        foreach ($grams as $gram => $n) {
            if ($n < 2 || mb_strlen($gram) < 8) {
                continue;
            }
            $rows = $this->all('SELECT f.value, f.kind, f.folded, f.rk FROM facts f'.($scope ? ' JOIN scope_records s ON s.rk = f.rk AND s.scope_id = '.$scope : '')
                ." WHERE f.kind IN ('person','company','name','title','store','market') AND substr(f.folded, 1, ?) = ?".$own, [mb_strlen($gram) + 1, $gram.' ']);
            if ($rows && count(array_unique(array_column($rows, 'folded'))) === 1) {
                foreach ($rows as $r) {
                    $k = $r['folded'].'|'.$r['kind'];
                    $found[$k] ??= ['value' => $r['value'], 'kind' => $r['kind'], 'rks' => [], 'exact' => true, 'words' => $n, 'span' => $gram];
                    $found[$k]['rks'][] = $r['rk'];
                }
                break;
            }
        }
        // A part of a name: "Məmmədova" for "Aysel Məmmədova", when the word is no ordinary word.
        $taken = implode(' ', array_column($found, 'span'));
        foreach ($words as $w) {
            if (mb_strlen($w) < 4 || $common($w) || str_contains(' '.$taken.' ', ' '.$w.' ') || preg_match('~\d~', $w)) {
                continue;
            }
            $sql = "SELECT f.value, f.kind, f.folded, f.rk FROM facts_fts x JOIN facts f ON f.rowid = x.rowid".($scope ? ' JOIN scope_records s ON s.rk = f.rk AND s.scope_id = '.$scope : '')
                ." WHERE facts_fts MATCH ? AND f.kind IN ('person','company','name','title','store','market')".$own.' LIMIT 60';
            foreach ($this->all($sql, ['"'.str_replace('"', '', $w).'"']) as $r) {
                $k = $r['folded'].'|'.$r['kind'];
                $found[$k] ??= ['value' => $r['value'], 'kind' => $r['kind'], 'rks' => [], 'exact' => false, 'words' => 1, 'span' => $w];
                $found[$k]['rks'][] = $r['rk'];
            }
        }
        foreach ($found as &$f) {
            $f['rks'] = array_values(array_unique($f['rks']));
        }
        unset($f);
        $found = array_values($found);
        usort($found, fn ($a, $b) => [$b['exact'], $b['words'], count($b['rks'])] <=> [$a['exact'], $a['words'], count($a['rks'])]);

        return $found;
    }

    /**
     * The dates a question names, as Y-m-d: 12.11.2026, 2026-11-12, "12 noyabr", "November 12", "12 ноября", today,
     * yesterday, tomorrow. A day and month without a year are of the current year.
     */
    public static function dates(string $question): array
    {
        $q = \App\Console\Commands\AssistantKnowledge::fold($question);
        $out = [];
        $add = function (int $y, int $m, int $d) use (&$out) {
            if (checkdate($m, $d, $y)) {
                $out[] = sprintf('%04d-%02d-%02d', $y, $m, $d);
            }
        };
        if (preg_match_all('~\b(\d{1,2})[./](\d{1,2})[./](\d{4}|\d{2})\b~u', $q, $m, PREG_SET_ORDER)) {
            foreach ($m as $x) {
                $add(strlen($x[3]) === 2 ? 2000 + (int) $x[3] : (int) $x[3], (int) $x[2], (int) $x[1]);
            }
        }
        if (preg_match_all('~\b(\d{4})-(\d{2})-(\d{2})\b~', $q, $m, PREG_SET_ORDER)) {
            foreach ($m as $x) {
                $add((int) $x[1], (int) $x[2], (int) $x[3]);
            }
        }
        foreach (self::MONTHS as $month => $names) {
            $alt = implode('|', array_map(fn ($n) => preg_quote(\App\Console\Commands\AssistantKnowledge::fold($n), '~'), $names));
            // 12 noyabr, 12-ci noyabr, 12 ноября 2026
            if (preg_match_all('~\b(\d{1,2})(?:-?(?:ci|cı|cu|cü|ü|u|i|ı|го|е|th|st|nd|rd))?\s+(?:'.$alt.')\w*(?:\s+(\d{4}))?~u', $q, $m, PREG_SET_ORDER)) {
                foreach ($m as $x) {
                    $add(isset($x[2]) && $x[2] !== '' ? (int) $x[2] : (int) now()->year, $month, (int) $x[1]);
                }
            }
            // November 12, noyabrın 12-si
            // (not the "20" of "декабря 2025")
            if (preg_match_all('~\b(?:'.$alt.')\w*\s+(\d{1,2})(?!\d)(?:-?\pL{0,3})?(?:,?\s+(\d{4}))?\b~u', $q, $m, PREG_SET_ORDER)) {
                foreach ($m as $x) {
                    $add(isset($x[2]) && $x[2] !== '' ? (int) $x[2] : (int) now()->year, $month, (int) $x[1]);
                }
            }
        }
        $rel = ['today' => 0, 'bu gun' => 0, 'bugun' => 0, 'сегодня' => 0, 'yesterday' => -1, 'dunen' => -1, 'вчера' => -1, 'tomorrow' => 1, 'sabah' => 1, 'завтра' => 1];
        foreach ($rel as $w => $d) {
            if (preg_match('~(?<!\pL)'.preg_quote($w, '~').'(?!\pL)~u', $q)) {
                $out[] = now()->addDays($d)->toDateString();
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * Records this account can see with a date of these days: [rk, label of the date, value].
     *
     * @return array<int, array{rk:string, label:string, value:string}>
     */
    public function onDates(User $user, array $isos): array
    {
        if (! $isos || ! $this->available()) {
            return [];
        }
        $scope = $this->scope($user);
        $in = implode(',', array_fill(0, count($isos), '?'));

        $own = $user->isSourcing() ? '' : ' AND f.internal = 0';

        return $this->all("SELECT f.rk, f.label, f.value FROM facts f".($scope ? ' JOIN scope_records s ON s.rk = f.rk AND s.scope_id = '.$scope : '')." WHERE f.kind = 'date' AND f.iso IN ($in)".$own.' ORDER BY f.rk', $isos);
    }

    /** One record with its facts, if this account may see it now (live check). */
    public function record(User $user, string $rk): ?array
    {
        [$type, $id] = explode(':', $rk, 2) + [1 => 0];
        if (! $this->canSee($user, $type, (int) $id)) {
            return null;
        }
        $r = $this->all('SELECT * FROM records WHERE rk = ?', [$rk]);
        if (! $r) {
            return null;
        }
        $r = $r[0];
        $r['facts'] = $this->all('SELECT field, label, kind, value FROM facts WHERE rk = ?'.($user->isSourcing() ? '' : ' AND internal = 0').' ORDER BY rowid', [$rk]);

        return $r;
    }

    /**
     * The tree of one account: the account first (name, role), then module > type > record > fields, then the
     * handbook texts of its role. Only what this account can see.
     */
    public function tree(User $user, string $lang = 'en'): array
    {
        $say = fn (string $t) => $lang === 'en' ? $t : \App\Support\Translator::text($t, $lang);
        $acc = $this->all('SELECT * FROM accounts WHERE user_id = ?', [$user->id])[0] ?? null;
        $tree = ['account' => ['name' => $user->name, 'role' => $user->role, 'role_label' => $say($user->roleLabel()), 'department' => $user->department,
            'company' => $acc['company'] ?? null, 'store' => $acc['store'] ?? null, 'records' => (int) ($acc['records'] ?? 0)], 'data' => [], 'texts' => []];
        $scope = $this->scope($user);
        if ($scope === null) {
            return $tree;
        }
        $rows = $this->all('SELECT r.rk, r.module, r.type_label, r.key, r.name, f.label, f.value FROM scope_records s JOIN records r ON r.rk = s.rk JOIN facts f ON f.rk = r.rk WHERE s.scope_id = ?'.($user->isSourcing() ? '' : ' AND f.internal = 0').' ORDER BY r.module, r.type_label, r.key, f.rowid', [$scope]);
        foreach ($rows as $r) {
            $name = $r['name'] !== '' && $r['name'] !== $r['key'] ? $r['key'].' - '.$r['name'] : $r['key'];
            $tree['data'][$say(ucfirst($r['module']))][$say($r['type_label'])][$name][$say($r['label'])] = $r['value'];
        }
        foreach ($this->all('SELECT section, ref, text FROM texts WHERE role = ? AND lang = ? ORDER BY rowid', [$user->role, $lang]) as $t) {
            $tree['texts'][$t['section']][$t['ref']][] = $t['text'];
        }

        return $tree;
    }
}
