<?php

namespace App\Services;

use App\Models\MarketOrder;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Support\Money;
use App\Support\Translator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Rankings from the records, for Ask 48Source: "which product is the best for the last 1 month?", "most ordered
 * items", "worst categories this year", "which suppliers grew the most", "what stock is running low", "what has not
 * sold".
 *
 * A question becomes a fixed spec (mode, measure, group, period, order, domain), never SQL: every query is built here
 * from that spec with bound values, and reads only the orders the person can see (the same visibleTo() scopes as the
 * pages) and only the modules their role may open. Nothing is changed.
 *
 * The rules are those of the existing reports: purchase orders count from "issued" on (no drafts, no cancelled ones),
 * by the date they were made, like the spend report; marketplace orders count unless cancelled; stock that needs
 * reordering and stock without a sale in 90 days are defined as on the stock page. Amounts are never added across
 * currencies (the ranking is in the currency most orders use, and the others are said to be left out) and quantities
 * are never added across units (each unit is its own row).
 *
 * Periods: "last 1 month", "son 1 ay", "за последний месяц" are the last 30 days; "last month", "keçən ay",
 * "в прошлом месяце" the previous calendar month. Every answer shows its exact dates.
 */
class AskRank
{
    private const W = [
        'product' => 'product|item|goods|mehsul|mallar|mali |mal |malim|malimiz|malin |malini |товар|продукт|позици|наименован',
        'category' => 'categor|kateqor|категор',
        // "From whom do we buy most?" asks for suppliers too.
        'supplier' => 'supplier|vendor|techizatci|поставщик|kimden |kimlerden |у кого |from whom|who do we buy|who we buy',
        'store' => 'store|stores|shop|magaza|магазин',
        'warehouse' => 'warehouse|anbar|склад',
        'best' => 'best|top |most |highest|biggest|largest|popular|leading|en yaxsi|en cox|en boyuk|en populyar|en coxu|en yuksek|lider|лучш|топ|самы|больше всего|больше всех|больше других|лучше всех|популяр|наибольш|лидир',
        'worst' => 'worst|least|lowest|smallest|fewest|bottom|en pis|en az|en kicik|en zeif|en asagi|худш|меньше всего|наименьш|слабе|хуже',
        'orders' => 'number of orders|order count|orders count|most orders|fewest orders|least orders|most purchase orders|больше всего заказ|меньше всего заказ|en az sifaris|most ordered|ordered most|ordered the most|most often|frequent|sifaris sayi|en cox sifaris|nece sifaris|количеств\w* заказ|числ\w* заказ|чаще|заказывали чаще|чаще всего заказ',
        'quantity' => 'quantit|units|pieces|volume|miqdar|eded|hecm|количеств|штук|объем|объём',
        'value' => 'value|amount|money|revenue|spend|cost|turnover|deyer|mebleg|pul|gelir|dovriyye|xerc|сумм|стоимост|выручк|оборот|денег|расход',
        'grow' => 'grow|grew|growth|increas|rose|rising|went up|artim|artib|artan|artdi|рост|вырос|растущ|увелич',
        'fall' => 'fall|fell|drop|declin|decreas|went down|shrink|azal|dusub|dusen|dusdu|упал|паден|сниж|сократ|уменьш',
        'low' => 'low stock|running low|run out|runs out|reorder|out of stock|almost out|az qal|bitmek uzre|bitir|ehtiyat az|мало|заканчива|низк\w* остат|дозаказ|на исходе|кончает',
        'unused' => 'unused|satilma|dead stock|not sold|unsold|no sales|no sale|slow moving|slow-moving|not moving|satilmayan|satilmir|istifade olunmayan|hereketsiz|не прода|непрода|неиспользуем|залежал|без продаж|без движ',
        'stock' => 'stock|inventory|ehtiyat|qaliq|запас|остат',
        'market' => 'marketplace|market |sold|sales|sell|selling|satil|satis|satdig|продаж|продан|прода|маркетплейс',
        'purchase' => 'purchas|bought|buy |procure|alis|alinan|aldig|satinalma|закуп|купил|покуп',
    ];

    private string $q = '';

    /** "Ən çox qalan", "most stock left", "меньше всего осталось": the free stock on hand, ranked. */
    public const ONHAND = '~ (?:en cox qal\w*|en az qal\w*|most (?:left|remaining|in stock|on hand)|least (?:left|remaining|in stock|on hand)|(?:больше|меньше) всего остал\w*|остал\w* (?:больше|меньше) всего|наибольш\w* остат\w*|наименьш\w* остат\w*|(?:most|least|largest|smallest|lowest|highest|biggest) (?:stock|quantity|qty)|(?:stock|quantity) is (?:the )?(?:lowest|highest|smallest|largest)|en (?:az|cox) stoc?k\w*|stoc?ku en (?:az|cox)\w*|(?:меньше|больше) всего на склад\w*|(?:самый|самым) (?:маленьк|больш|низк)\w* (?:остат|запас)\w*|(?:the )?most (?:\w+ )?(?:stock )?left|least (?:\w+ )?(?:stock )?left|ehtiyati? en (?:cox|az)|en (?:cox|az) ehtiyat\w*|(?:больш|меньш|наибольш|наименьш)\w* запас\w*) ~u';

    /** The plain word starts of the keywords (five letters or more), for putting a slip right ("eding", "склае"). */
    public static function stems(): array
    {
        $out = [];
        foreach (self::W as $alts) {
            foreach (explode('|', $alts) as $w) {
                $w = trim($w);
                if (mb_strlen($w) >= 5 && preg_match('~^\pL+$~u', $w)) {
                    $out[$w] = true;
                }
            }
        }

        return array_keys($out);
    }

    private string $lang = 'en';

    /** @param  array{tool?:string,args?:array}|null  $before  the previous answer, for "by quantity" after a ranking */
    public function answer(User $user, string $plain, string $lang, ?array $before = null): ?array
    {
        $this->q = $plain;
        $this->lang = $lang;
        $spec = $this->parse($before);

        return $spec ? $this->run($user, $spec) : null;
    }

    /** Whether one word starts like a word of the rankings ("worst" is a word, not a slip of "works"). */
    public static function knows(string $word): bool
    {
        foreach (self::W as $starts) {
            foreach (explode('|', $starts) as $w) {
                $w = trim($w);
                if ($w !== '' && ! str_contains($w, ' ') && ! str_contains($w, '\\') &&str_starts_with($word, $w)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function has(string $starts): bool
    {
        return (bool) preg_match('~ (?:'.$starts.')~u', $this->q);
    }

    private function is(string $group): bool
    {
        return $this->has(self::W[$group]);
    }

    /** The spec of a ranking question, or null when it is not one. */
    private function parse(?array $before): ?array
    {
        $group = match (true) {
            $this->has('kimden |kimlerden |у кого |from whom|who do we buy|who we buy') => 'supplier',
            $this->is('product') => 'product',
            $this->is('category') => 'category',
            $this->is('supplier') => 'supplier',
            $this->is('store') => 'store',
            $this->is('warehouse') => 'warehouse',
            default => null,
        };
        $measure = match (true) {
            // "Məbləğə görə ən çox sifariş verdiyimiz…", "by amount", "по сумме": the measure named with "by" wins.
            (bool) preg_match('~ (?:mebleg\w*|deyer\w*|amount|value|сумм\w*|стоимост\w*) (?:gore|uzre) | (?:by|по) (?:the )?(?:amount|value|сумм\w*|стоимост\w*) ~u', ' '.$this->q.' ') => 'value',
            $this->is('orders') => 'orders',
            $this->is('quantity') => 'quantity',
            $this->is('value') => 'value',
            default => null,
        };
        $worst = $this->is('worst');
        $best = $this->is('best');
        $change = $this->is('grow') ? 'grow' : ($this->is('fall') ? 'fall' : null);
        // "ən çox xərc hansı təchizatçıya düşüb?": "düşüb" is "fell to" (whose share), not a fall, beside "the most".
        if ($change === 'fall' && preg_match('~ (?:en cox|en boyuk|most) ~u', ' '.$this->q.' ') && ! preg_match('~ (?:azal\w*|fall\w*|fell|drop\w*|declin\w*|decreas\w*) ~u', ' '.$this->q.' ')) {
            $change = null;
        }
        $domain = $this->is('market') ? 'market' : ($this->is('purchase') ? 'po' : null);
        $period = $this->periodKey();

        // "By quantity", "worst first", "in the marketplace", "last 90 days" after a ranking: the same ranking, changed.
        $words = count(array_filter(explode(' ', trim($this->q))));
        if ($before && ($before['tool'] ?? null) === 'rank' && in_array($before['args']['mode'] ?? null, ['rank', 'change', 'warehouse'], true) && $words <= 5 && ! $group && ($measure || $worst || $best || $domain || $period)) {
            $spec = $before['args'];
            $spec['measure'] = $measure ?? $spec['measure'];
            $spec['said'] = null;
            $spec['order'] = $worst ? 'bottom' : ($best ? 'top' : $spec['order']);
            $spec['domain'] = $domain ?? $spec['domain'];
            $spec['period'] = $period ?? $spec['period'];

            return $spec;
        }

        // "Mağazamda ən çox qalan məhsul", "what do we have most of in stock", "какого товара меньше всего осталось": products by
        // the free stock on hand now, not by what was sold or bought.
        if (($best || $worst) && ($group === 'product' || $group === null) && ! $this->is('market') && ! $this->is('purchase')
            && preg_match(self::ONHAND, ' '.$this->q.' ')) {
            return ['mode' => 'onhand', 'order' => $worst && ! preg_match('~ (?:en cox|most|больше|наибольш|largest) ~u', ' '.$this->q.' ') ? 'bottom' : 'top', 'period' => null];
        }
        if ($this->is('unused') && ($group === 'product' || $this->is('stock') || $group === null)) {
            return ['mode' => 'unused', 'period' => $period];
        }
        if ($this->is('low') && ($this->is('stock') || $group === 'product' || $group === 'warehouse')) {
            return ['mode' => 'low', 'period' => null];
        }
        if (! $group) {
            return null;
        }
        if ($group === 'warehouse') {
            // Warehouses hold stock, not orders: ranked by what is on hand now.
            return $best || $worst || $measure ? ['mode' => 'warehouse', 'measure' => $measure === 'quantity' ? 'quantity' : 'value', 'order' => $worst ? 'bottom' : 'top', 'period' => null] : null;
        }
        if ($change) {
            return ['mode' => 'change', 'change' => $change, 'group' => $group === 'warehouse' ? 'product' : $group, 'measure' => $measure ?? 'value', 'period' => $period, 'domain' => $domain, 'order' => 'top', 'said' => null];
        }
        if (! $best && ! $worst && ! ($measure && $this->has('which|what|hansi|hansilar|ne |какой|какие|какая|что '))) {
            return null;
        }
        // Suppliers and categories by value are the spend report: left to it, as before.
        if (in_array($group, ['supplier', 'category'], true) && ($measure ?? 'value') === 'value' && ! $worst && $domain !== 'market') {
            return null;
        }

        return ['mode' => 'rank', 'group' => $group, 'measure' => $measure ?? 'value', 'said' => $measure ? null : ($worst ? 'worst' : 'best'),
            'order' => $worst ? 'bottom' : 'top', 'period' => $period, 'domain' => $domain];
    }

    /** The period named, as a key kept with the answer; null when none is named. */
    private function periodKey(): ?string
    {
        $n = '(\d{1,3}|one|a|bir|один|одну|один)';
        if (preg_match('~ (?:last|past|son|последн\w*|за последн\w*|за) '.$n.' (day|days|week|weeks|month|months|gun|gunde|gunluk|hefte|ay|ayda|дн\w*|ден\w*|недел\w*|месяц\w*)~u', $this->q, $m)) {
            $k = ctype_digit($m[1]) ? (int) $m[1] : 1;
            $per = match (true) {
                (bool) preg_match('~^(week|weeks|hefte|недел)~u', $m[2]) => 7,
                (bool) preg_match('~^(month|months|ay|ayda|месяц)~u', $m[2]) => 30,
                default => 1,
            };

            return 'days:'.max(1, min(730, $k * $per));
        }

        return match (true) {
            $this->has('last month|previous month|kecen ay|oten ay|прошл\w* месяц|предыдущ\w* месяц') => 'last_month',
            $this->has('past month|son ay|последн\w* месяц|за месяц') => 'days:30',
            $this->has('this month|bu ay |bu ayda|bu ayin|в этом месяц|эт\w+ месяц|текущ\w+ месяц') => 'month',
            $this->has('last week|previous week|kecen hefte|oten hefte|прошл\w* недел') => 'last_week',
            $this->has('past week|son hefte|последн\w* недел|за неделю') => 'days:7',
            $this->has('this week|bu hefte|на этой недел|эт\w+ недел') => 'week',
            $this->has('last quarter|previous quarter|kecen rub|oten rub|kecen kvartal|прошл\w* квартал') => 'last_quarter',
            $this->has('quarter|kvartal|rub |квартал') => 'quarter',
            $this->has('last year|previous year|kecen il|oten il|прошл\w* год') => 'last_year',
            $this->has('this year|bu il |bu ilde|в этом году|эт\w+ год|ytd') => 'year',
            (bool) preg_match('~ (20\d\d) ~', $this->q, $m) => 'y:'.$m[1],
            default => null,
        };
    }

    /** @return array{0:CarbonImmutable,1:CarbonImmutable,2:string,3:CarbonImmutable,4:CarbonImmutable} from, to, name, and the same stretch before */
    public function period(?string $key): array
    {
        $now = CarbonImmutable::now();
        $key ??= 'year';
        if (str_starts_with($key, 'days:')) {
            $n = (int) substr($key, 5);
            $from = $now->subDays($n)->startOfDay();

            return [$from, $now, $this->say('last :n days', [':n' => $n]), $from->subDays($n), $from->subSecond()];
        }
        if (str_starts_with($key, 'y:')) {
            $y = $now->setDate((int) substr($key, 2), 1, 1)->startOfYear();

            return [$y, $y->endOfYear(), $y->format('Y'), $y->subYear(), $y->subYear()->endOfYear()];
        }

        return match ($key) {
            'week' => [$now->startOfWeek(), $now, $this->say('this week'), $now->startOfWeek()->subWeek(), $now->subWeek()],
            'last_week' => [$now->startOfWeek()->subWeek(), $now->startOfWeek()->subSecond(), $this->say('last week'), $now->startOfWeek()->subWeeks(2), $now->startOfWeek()->subWeek()->subSecond()],
            'month' => [$now->startOfMonth(), $now, $this->say('this month'), $now->startOfMonth()->subMonthNoOverflow(), $now->subMonthNoOverflow()],
            'last_month' => [$now->startOfMonth()->subMonthNoOverflow(), $now->startOfMonth()->subSecond(), $this->say('last month'), $now->startOfMonth()->subMonthsNoOverflow(2), $now->startOfMonth()->subMonthNoOverflow()->subSecond()],
            'quarter' => [$now->startOfQuarter(), $now, $this->say('this quarter'), $now->startOfQuarter()->subMonthsNoOverflow(3), $now->subMonthsNoOverflow(3)],
            'last_quarter' => [$now->startOfQuarter()->subMonthsNoOverflow(3), $now->startOfQuarter()->subSecond(), $this->say('last quarter'), $now->startOfQuarter()->subMonthsNoOverflow(6), $now->startOfQuarter()->subMonthsNoOverflow(3)->subSecond()],
            'last_year' => [$now->startOfYear()->subYear(), $now->startOfYear()->subSecond(), $this->say('last year'), $now->startOfYear()->subYears(2), $now->startOfYear()->subYear()->subSecond()],
            default => [$now->startOfYear(), $now, $this->say('this year'), $now->startOfYear()->subYear(), $now->subYear()],
        };
    }

    /** Which records: purchase orders or marketplace orders, by what was asked and what the role may open. */
    private function domain(User $user, array $spec): ?string
    {
        $po = $user->allowed('orders') && in_array($user->role, ['admin', 'buyer', 'supplier'], true);
        $market = $user->allowed('marketplace') && in_array($user->role, ['admin', 'buyer', 'supplier', 'seller', 'market_worker'], true);
        $want = $spec['domain'] ?? (in_array($user->role, ['seller', 'market_worker'], true) ? 'market' : 'po');
        // Suppliers are a purchase-order grouping, stores a marketplace one.
        if ($spec['group'] === 'supplier') {
            $want = 'po';
        } elseif ($spec['group'] === 'store') {
            $want = 'market';
        }

        return match (true) {
            $want === 'po' && $po => 'po',
            $want === 'market' && $market => 'market',
            $spec['group'] === 'supplier' || $spec['group'] === 'store' => null,
            $po => 'po',
            $market => 'market',
            default => null,
        };
    }

    public function run(User $user, array $spec): array
    {
        return match ($spec['mode']) {
            'low' => $this->low($user),
            'onhand' => $this->onHand($user, $spec),
            'unused' => $this->unused($user, $spec),
            'warehouse' => $this->warehouses($user, $spec),
            default => $this->ranking($user, $spec),
        };
    }

    /**
     * The rows of a ranking, in one currency, best (or worst) first: [name, unit, value cents, quantity milli, orders].
     * Ties are broken by name, so the order is always the same.
     *
     * @return array{rows: array<int, array>, currency: ?string, others: int}
     */
    public function rows(User $user, string $domain, string $group, string $measure, string $order, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $q = $domain === 'po'
            ? DB::table('purchase_order_items as i')->join('purchase_orders as o', 'o.id', '=', 'i.purchase_order_id')
                ->whereIn('o.id', PurchaseOrder::visibleTo($user)->select('id'))->whereNotIn('o.status', ['draft', 'cancelled'])
            : DB::table('market_order_items as i')->join('market_orders as o', 'o.id', '=', 'i.market_order_id')
                ->whereIn('o.id', MarketOrder::visibleTo($user)->select('id'))->where('o.status', '!=', 'cancelled');
        $q->whereBetween('o.created_at', [$from->toDateTimeString(), $to->toDateTimeString()]);
        // The currency most orders use; the others are left out of the ranking and said to be.
        $currencies = (clone $q)->selectRaw('o.currency as c, count(distinct o.id) as n')->groupBy('o.currency')->orderByDesc('n')->orderBy('o.currency')->pluck('n', 'c');
        if ($currencies->isEmpty()) {
            return ['rows' => [], 'currency' => null, 'others' => 0];
        }
        $currency = (string) $currencies->keys()->first();
        $q->where('o.currency', $currency);
        $name = match ($group) {
            'product' => $domain === 'market' ? 'coalesce(p.name, i.name)' : 'i.name',
            'category' => 'c.name',
            'supplier' => 's.name',
            'store' => 'st.name',
        };
        if ($group === 'product' && $domain === 'market' || $group === 'category' && $domain === 'market') {
            $q->leftJoin('products as p', 'p.id', '=', 'i.product_id');
        }
        if ($group === 'category') {
            $domain === 'po'
                ? $q->leftJoin('rfqs as r', 'r.id', '=', 'o.rfq_id')->leftJoin('categories as c', 'c.id', '=', 'r.category_id')
                : $q->leftJoin('categories as c', 'c.id', '=', 'p.category_id');
        } elseif ($group === 'supplier') {
            $q->join('suppliers as s', 's.id', '=', 'o.supplier_id');
        } elseif ($group === 'store') {
            $q->join('stores as st', 'st.id', '=', 'o.store_id');
        }
        // Each unit is its own row: quantities in different units are never added.
        $q->selectRaw("$name as name, i.unit as unit, sum(i.total_cents) as value, sum(i.quantity_milli) as qty, count(distinct o.id) as orders")
            ->groupByRaw("$name, i.unit");
        if ($measure !== 'quantity' && $group !== 'product') {
            // By value or by orders a category or supplier is one row whatever the units.
            $q = DB::query()->fromSub($q, 'u')->selectRaw('name, null as unit, sum(value) as value, null as qty, 0 as orders')->groupBy('name');
        }
        $rows = collect($q->get())->map(fn ($r) => [(string) ($r->name ?? ''), $r->unit, (int) $r->value, $r->qty === null ? null : (int) $r->qty, (int) $r->orders]);
        if ($measure !== 'quantity' && $group !== 'product') {
            // Orders of a category or supplier, counted once each, not once per unit.
            $orders = $this->ordersBy($user, $domain, $group, $currency, $from, $to);
            $rows = $rows->map(fn ($r) => [$r[0], null, $r[2], null, (int) ($orders[$r[0]] ?? 0)]);
        }
        $col = ['value' => 2, 'quantity' => 3, 'orders' => 4][$measure];
        $sorted = $rows->sort(fn ($a, $b) => ($order === 'top' ? $b[$col] <=> $a[$col] : $a[$col] <=> $b[$col]) ?: strcmp($a[0], $b[0]))->values()->all();

        return ['rows' => $sorted, 'currency' => $currency, 'others' => (int) $currencies->except($currency)->sum()];
    }

    /** @return array<string, int> orders by category or supplier name, each order once */
    private function ordersBy(User $user, string $domain, string $group, string $currency, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $q = $domain === 'po'
            ? DB::table('purchase_orders as o')->whereIn('o.id', PurchaseOrder::visibleTo($user)->select('id'))->whereNotIn('o.status', ['draft', 'cancelled'])
            : DB::table('market_orders as o')->whereIn('o.id', MarketOrder::visibleTo($user)->select('id'))->where('o.status', '!=', 'cancelled');
        $q->where('o.currency', $currency)->whereBetween('o.created_at', [$from->toDateTimeString(), $to->toDateTimeString()]);
        if ($group === 'supplier') {
            $q->join('suppliers as s', 's.id', '=', 'o.supplier_id')->selectRaw('s.name as name, count(distinct o.id) as n')->groupBy('s.name');
        } elseif ($group === 'store') {
            $q->join('stores as st', 'st.id', '=', 'o.store_id')->selectRaw('st.name as name, count(distinct o.id) as n')->groupBy('st.name');
        } elseif ($domain === 'po') {
            $q->leftJoin('rfqs as r', 'r.id', '=', 'o.rfq_id')->leftJoin('categories as c', 'c.id', '=', 'r.category_id')->selectRaw('c.name as name, count(distinct o.id) as n')->groupBy('c.name');
        } else {
            $q->join('market_order_items as i', 'i.market_order_id', '=', 'o.id')->leftJoin('products as p', 'p.id', '=', 'i.product_id')
                ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')->selectRaw('c.name as name, count(distinct o.id) as n')->groupBy('c.name');
        }

        return collect($q->get())->mapWithKeys(fn ($r) => [(string) ($r->name ?? '') => (int) $r->n])->all();
    }

    private function ranking(User $user, array $spec): array
    {
        $domain = $this->domain($user, $spec);
        if (! $domain) {
            $a = $this->blank($spec, $this->say('These figures are not available to you'));
            $a['kind'] = 'unknown';
            $a['confident'] = false;
            $a['text'][] = $this->say('Your role cannot see the orders these figures come from.');

            return $a;
        }
        $spec['domain'] = $domain;
        [$from, $to, $label, $prevFrom, $prevTo] = $this->period($spec['period']);
        $measure = $spec['measure'];
        $change = $spec['mode'] === 'change';
        $now = $this->rows($user, $domain, $spec['group'], $measure, $spec['order'], $from, $to);
        $groupName = $this->say(['product' => 'Products', 'category' => 'Categories', 'supplier' => 'Suppliers', 'store' => 'Stores', 'warehouse' => 'Warehouses'][$spec['group']] ?? 'Products');
        $title = $change
            ? $groupName.': '.$this->say($spec['change'] === 'grow' ? 'the biggest growth' : 'the biggest fall')
            : $groupName.': '.$this->say([
                'top' => ['value' => 'highest value first', 'quantity' => 'largest quantity first', 'orders' => 'most orders first'],
                'bottom' => ['value' => 'lowest value first', 'quantity' => 'smallest quantity first', 'orders' => 'fewest orders first'],
            ][$spec['order']][$measure]);
        $a = $this->blank($spec, $title.' - '.$label);
        $a['from'] = $from->format('d.m.Y').' - '.$to->format('d.m.Y').'. '.$this->say($domain === 'po'
            ? 'Purchase order lines, from issued on, without drafts and cancelled orders, by the date of the order.'
            : 'Marketplace order lines, without cancelled orders, by the date of the order.');
        if (! $now['rows']) {
            $a['text'][] = $this->say('There are no orders between :from and :to.', [':from' => $from->format('d.m.Y'), ':to' => $to->format('d.m.Y')]);
            $a['more'] = array_values(array_unique(array_filter([$spec['period'] !== 'days:90' ? $this->say('Last 90 days') : null, $spec['period'] !== null ? $this->say('This year') : $this->say('Last year')])));

            return $a;
        }
        $cur = (string) $now['currency'];
        $fmt = fn (array $r, string $m) => match ($m) {
            'value' => Money::format($r[2], $cur),
            'quantity' => $r[3] === null ? '-' : Money::qty($r[3]).($r[1] ? ' '.$this->say((string) $r[1]) : ''),
            default => (string) $r[4],
        };
        $name = fn (array $r) => ($r[0] !== '' ? $r[0] : $this->say('No category')).($spec['group'] !== 'product' && $r[1] ? ' ('.$this->say((string) $r[1]).')' : '');
        if ($change) {
            $before = $this->rows($user, $domain, $spec['group'], $measure, 'top', $prevFrom, $prevTo);
            $col = ['value' => 2, 'quantity' => 3, 'orders' => 4][$measure];
            $key = fn (array $r) => $r[0]."\u{1F}".$r[1];
            $old = [];
            foreach ($before['currency'] === $cur ? $before['rows'] : [] as $r) {
                $old[$key($r)] = $r;
            }
            $diff = [];
            foreach ($now['rows'] as $r) {
                $o = $old[$key($r)] ?? null;
                $diff[] = [$r, $o, (int) $r[$col] - (int) ($o[$col] ?? 0)];
            }
            foreach ($old as $k => $o) {
                if (! array_filter($now['rows'], fn ($r) => $key($r) === $k)) {
                    $diff[] = [[$o[0], $o[1], 0, $o[3] === null ? null : 0, 0], $o, -(int) $o[$col]];
                }
            }
            usort($diff, fn ($x, $y) => ($spec['change'] === 'grow' ? $y[2] <=> $x[2] : $x[2] <=> $y[2]) ?: strcmp($x[0][0], $y[0][0]));
            $diff = array_values(array_filter($diff, fn ($d) => $spec['change'] === 'grow' ? $d[2] > 0 : $d[2] < 0));
            $a['facts'][] = [$this->say('Compared with'), $prevFrom->format('d.m.Y').' - '.$prevTo->format('d.m.Y')];
            if (! $diff) {
                $a['text'][] = $this->say($spec['change'] === 'grow' ? 'Nothing grew against the period before.' : 'Nothing fell against the period before.');
            }
            $show = fn (?array $r) => $r ? $fmt($r, $measure) : $fmt([0 => '', 1 => null, 2 => 0, 3 => 0, 4 => 0], $measure);
            $a['table'] = ['head' => ['#', $this->say(ucfirst($spec['group'] === 'product' ? 'Product' : ($spec['group'] === 'category' ? 'Category' : ($spec['group'] === 'store' ? 'Store' : 'Supplier')))), $this->say('Before'), $this->say('Now'), $this->say('Change')], 'num' => [0, 2, 3, 4],
                'rows' => array_map(fn ($d, $i) => [(string) ($i + 1), $name($d[0]), $show($d[1]), $show($d[0]), ($d[2] > 0 ? '+' : '').($measure === 'value' ? Money::format($d[2], $cur) : ($measure === 'quantity' ? Money::qty($d[2]) : (string) $d[2]))], array_slice($diff, 0, 10), array_keys(array_slice($diff, 0, 10)))];
        } else {
            $rows = array_slice($now['rows'], 0, 10);
            $first = $rows[0];
            $a['facts'][] = [$this->say($spec['order'] === 'top' ? 'First' : 'Last'), $name($first), $fmt($first, $measure)];
            // The answer in words; several level at the top said as such, the tie broken by value when there is one.
            $col = ['value' => 2, 'quantity' => 3, 'orders' => 4][$measure];
            $level = array_values(array_filter($rows, fn ($r) => (string) $r[$col] === (string) $first[$col]));
            if (count($level) > 1) {
                $all = count(array_filter($now['rows'], fn ($r) => (string) $r[$col] === (string) $first[$col]));
                $a['text'][] = $all > 5
                    ? $this->say(':n are level at :value; the first 5: :names.', [':n' => $all, ':value' => $fmt($first, $measure), ':names' => implode(', ', array_map($name, array_slice($level, 0, 5)))])
                    : $this->say('Level at :value: :names.', [':value' => $fmt($first, $measure), ':names' => implode(', ', array_map($name, array_slice($level, 0, 5)))]);
                if ($measure !== 'value') {
                    usort($level, fn ($x, $y) => (int) $y[2] <=> (int) $x[2]);
                    if ((int) $level[0][2] !== (int) $level[1][2]) {
                        $a['text'][] = $this->say('By value :name is ahead, with :value.', [':name' => $name($level[0]), ':value' => $fmt($level[0], 'value')]);
                    }
                }
            } else {
                $a['text'][] = $this->say(':name is :place, with :value.', [':name' => $name($first), ':place' => $this->say($spec['order'] === 'top' ? 'first' : 'last'), ':value' => $fmt($first, $measure)]);
            }
            $head = ['#', $this->say(['product' => 'Product', 'category' => 'Category', 'supplier' => 'Supplier', 'store' => 'Store'][$spec['group']]), $this->say('Value'), $this->say('Quantity'), $this->say('Orders')];
            $a['table'] = ['head' => $head, 'num' => [0, 2, 3, 4], 'rows' => array_map(fn ($r, $i) => [(string) ($i + 1), $name($r), $fmt($r, 'value'), $fmt($r, 'quantity'), $fmt($r, 'orders')], $rows, array_keys($rows))];
            if ($spec['said']) {
                $a['text'][] = $this->say($spec['said'] === 'best'
                    ? '"Best" is taken as the highest value. You can rank by quantity or by number of orders instead.'
                    : '"Worst" is taken as the lowest value among those ordered at least once. You can rank by quantity or by number of orders instead.');
            }
            if ($spec['order'] === 'bottom' && $spec['said'] !== 'worst') {
                $a['text'][] = $this->say('Only what was ordered at least once in the period is ranked.');
            }
        }
        if ($now['others'] > 0) {
            $a['text'][] = $this->say('Ranked in :currency only; :n orders in other currencies are left out.', [':currency' => $cur, ':n' => $now['others']]);
        }
        if ($domain === 'po') {
            $a['links'][] = [$this->say('Open purchase orders'), route('orders.index')];
        } elseif (\Illuminate\Support\Facades\Route::has('market.orders.index')) {
            $a['links'][] = [$this->say('Open marketplace orders'), route('market.orders.index')];
        }
        $more = [];
        foreach (['value' => 'By value', 'quantity' => 'By quantity', 'orders' => 'By number of orders'] as $m => $label) {
            if ($m !== $measure && ! $change) {
                $more[] = $this->say($label);
            }
        }
        if (! $change) {
            $more[] = $this->say($spec['order'] === 'top' ? 'Worst first' : 'Best first');
        }
        $other = $domain === 'po' ? 'market' : 'po';
        if (! in_array($spec['group'], ['supplier', 'store'], true) && $this->domain($user, ['domain' => $other] + $spec) === $other) {
            $more[] = $this->say($other === 'market' ? 'In the marketplace' : 'In purchase orders');
        }
        $a['more'] = $more;

        return $a;
    }

    /** Stock below its reorder level, as on the stock page: free stock (on hand less reserved) under the level set. */
    /** Products by the free stock on hand now (on hand less reserved), each unit apart; as the stock page shows it. */
    private function onHand(User $user, array $spec): array
    {
        $store = $this->stockScope($user);
        $top = ($spec['order'] ?? 'top') === 'top';
        $a = $this->blank($spec, $this->say('Products').': '.$this->say($top ? 'largest quantity first' : 'smallest quantity first'));
        if ($store === false) {
            return $this->noStock($a);
        }
        $rows = DB::table('stock_levels as l')->join('offers as f', 'f.id', '=', 'l.offer_id')->join('products as p', 'p.id', '=', 'f.product_id')
            ->when($store, fn ($w) => $w->where('l.store_id', $store))
            ->groupBy('p.id', 'p.name', 'p.unit')->selectRaw('p.name as name, p.unit as unit, sum(l.on_hand_milli - l.reserved_milli) as free, sum(l.on_hand_milli) as hand')
            ->orderBy('free', $top ? 'desc' : 'asc')->orderBy('p.name')->limit(10)->get();
        $a['from'] = $this->say('Today, :date. Free stock is what is on hand less what is reserved.', [':date' => now()->format('d.m.Y')]);
        if ($rows->isEmpty()) {
            $a['text'][] = $this->say('There is no stock on hand.');

            return $a;
        }
        $first = $rows->first();
        $a['facts'][] = [$this->say($top ? 'First' : 'Last'), (string) $first->name, Money::qty((int) $first->free).' '.$this->say((string) $first->unit)];
        $a['table'] = ['head' => ['#', $this->say('Product'), $this->say('Free'), $this->say('On hand')], 'num' => [0, 2, 3],
            'rows' => $rows->values()->map(fn ($r, $i) => [(string) ($i + 1), $r->name, Money::qty((int) $r->free).' '.$this->say((string) $r->unit), Money::qty((int) $r->hand).' '.$this->say((string) $r->unit)])->all()];
        $a['links'][] = [$this->say('Open stock'), route('market.stock')];
        $a['more'] = [$this->say('What stock is running low?')];

        return $a;
    }

    private function low(User $user): array
    {
        $store = $this->stockScope($user);
        $a = $this->blank(['mode' => 'low'], $this->say('Stock that needs reordering'));
        if ($store === false) {
            return $this->noStock($a);
        }
        $q = DB::table('stock_levels as l')->join('offers as f', 'f.id', '=', 'l.offer_id')->join('products as p', 'p.id', '=', 'f.product_id')
            ->join('warehouses as w', 'w.id', '=', 'l.warehouse_id')
            ->when($store, fn ($w) => $w->where('l.store_id', $store))
            ->whereNotNull('l.reorder_milli')->whereRaw('l.on_hand_milli - l.reserved_milli < l.reorder_milli');
        $n = (clone $q)->count();
        $rows = $q->selectRaw('p.name as name, p.unit as unit, w.name as wh, l.on_hand_milli - l.reserved_milli as free, l.reorder_milli as level')
            ->orderByRaw('(l.on_hand_milli - l.reserved_milli) - l.reorder_milli')->orderBy('p.name')->limit(10)->get();
        $a['from'] = $this->say('Today, :date. Free stock is what is on hand less what is reserved.', [':date' => now()->format('d.m.Y')]);
        $a['facts'][] = [$this->say('Below the reorder level'), (string) $n];
        if (! $n) {
            $a['text'][] = $this->say('No stock is below its reorder level.');
        }
        $a['table'] = $n ? ['head' => [$this->say('Product'), $this->say('Warehouse'), $this->say('Free'), $this->say('Reorder level')], 'num' => [2, 3],
            'rows' => $rows->map(fn ($r) => [$r->name, $r->wh, Money::qty((int) $r->free).' '.$this->say((string) $r->unit), Money::qty((int) $r->level).' '.$this->say((string) $r->unit)])->all()] : null;
        $a['links'][] = [$this->say('Open stock'), route('market.stock', ['tab' => 'reorder'])];
        $a['more'] = [$this->say('What stock has not sold?')];

        return $a;
    }

    /** Stock on hand without a sale in the period (90 days unless asked), as on the stock page, by value at average cost. */
    private function unused(User $user, array $spec): array
    {
        $store = $this->stockScope($user);
        $days = str_starts_with((string) $spec['period'], 'days:') ? (int) substr($spec['period'], 5) : 90;
        $a = $this->blank(['mode' => 'unused', 'period' => 'days:'.$days], $this->say('Stock without a sale in :n days', [':n' => $days]));
        if ($store === false) {
            return $this->noStock($a);
        }
        $since = now()->subDays($days);
        $sold = DB::table('stock_moves')->where('type', 'sale')->where('created_at', '>=', $since->toDateTimeString())->when($store, fn ($w) => $w->where('store_id', $store))->select('offer_id');
        $rows = DB::table('stock_levels as l')->join('offers as f', 'f.id', '=', 'l.offer_id')->join('products as p', 'p.id', '=', 'f.product_id')
            ->when($store, fn ($w) => $w->where('l.store_id', $store))->whereNotIn('l.offer_id', $sold)
            ->selectRaw('l.offer_id as id, p.name as name, p.unit as unit, f.currency as currency, sum(case when l.on_hand_milli > 0 then l.on_hand_milli else 0 end) as qty, f.avg_cost_cents as cost')
            ->groupBy('l.offer_id', 'p.name', 'p.unit', 'f.currency', 'f.avg_cost_cents')->havingRaw('sum(case when l.on_hand_milli > 0 then l.on_hand_milli else 0 end) > 0')->get()
            // A product without an average cost has no value: null, never zero.
            ->map(fn ($r) => [$r->name, $r->unit, (int) $r->qty, $r->cost ? Money::lineTotal((int) $r->cost, (int) $r->qty) : null, (string) ($r->currency ?: 'AZN')])
            ->sort(fn ($x, $y) => ($y[3] ?? -1) <=> ($x[3] ?? -1) ?: ($y[2] <=> $x[2] ?: strcmp($x[0], $y[0])))->values();
        $a['from'] = $since->format('d.m.Y').' - '.now()->format('d.m.Y').'. '.$this->say('On hand, with no sale in the period; valued at average cost.');
        $a['facts'][] = [$this->say('Products'), (string) $rows->count()];
        if ($rows->isEmpty()) {
            $a['text'][] = $this->say('Everything on hand sold at least once in this period.');
        } else {
            foreach ($rows->whereNotNull(3)->groupBy(4) as $currency => $g) {
                $a['facts'][] = [$this->say('Value at cost'), Money::format((int) $g->sum(3), (string) $currency)];
            }
            $noCost = $rows->whereNull(3)->count();
            if ($noCost) {
                $a['text'][] = $this->say('No average cost is recorded for :n of these products, so their value is not given.', [':n' => $noCost]);
            }
            $a['table'] = ['head' => [$this->say('Product'), $this->say('On hand'), $this->say('Value at cost')], 'num' => [1, 2],
                'rows' => $rows->take(10)->map(fn ($r) => [$r[0], Money::qty($r[2]).' '.$this->say((string) $r[1]), $r[3] === null ? '-' : Money::format($r[3], $r[4])])->all()];
        }
        $a['links'][] = [$this->say('Open stock'), route('market.stock', ['tab' => 'analysis'])];
        $a['more'] = [$this->say('What stock is running low?')];

        return $a;
    }

    /** Warehouses by the stock on hand now: its value at average cost, or its quantity (each unit apart). As the stock page. */
    private function warehouses(User $user, array $spec): array
    {
        $store = $this->stockScope($user);
        $a = $this->blank($spec, $this->say('Warehouses').': '.$this->say($spec['order'] === 'top'
            ? ($spec['measure'] === 'value' ? 'highest value first' : 'largest quantity first')
            : ($spec['measure'] === 'value' ? 'lowest value first' : 'smallest quantity first')));
        if ($store === false) {
            return $this->noStock($a);
        }
        $levels = DB::table('stock_levels as l')->join('offers as f', 'f.id', '=', 'l.offer_id')->join('products as p', 'p.id', '=', 'f.product_id')
            ->join('warehouses as w', 'w.id', '=', 'l.warehouse_id')->leftJoin('stores as st', 'st.id', '=', 'w.store_id')->when($store, fn ($q) => $q->where('l.store_id', $store))
            ->where('l.on_hand_milli', '>', 0)->get(['w.id as wid', 'w.name as wh', 'st.name as store', 'p.unit as unit', 'f.currency as currency', 'l.on_hand_milli as qty', 'f.avg_cost_cents as cost']);
        if ($spec['measure'] === 'value' && $levels->isNotEmpty() && $levels->every(fn ($l) => ! $l->cost)) {
            // Without any average cost there is no value to rank by: quantities instead, and said so.
            $spec['measure'] = 'quantity';
            $a = $this->blank($spec, $this->say('Warehouses').': '.$this->say($spec['order'] === 'top' ? 'largest quantity first' : 'smallest quantity first'));
            $a['text'][] = $this->say('No average cost is recorded for this stock, so warehouses are ranked by quantity.');
        } elseif ($spec['measure'] === 'value' && ($noCost = $levels->filter(fn ($l) => ! $l->cost)->count())) {
            $a['text'][] = $this->say(':n stock lines have no average cost and are left out of the value.', [':n' => $noCost]);
        }
        $rows = [];
        foreach ($levels as $l) {
            // Value in each currency apart, quantity in each unit apart.
            $apart = $spec['measure'] === 'value' ? (string) ($l->currency ?: 'AZN') : (string) $l->unit;
            // Each warehouse apart (many stores call theirs "Main warehouse"): its store named beside it for those who see every store.
            $rows[$l->wid.'|'.$apart] ??= [$l->wh.(! $store && $l->store ? ' - '.$l->store : ''), $apart, 0];
            $rows[$l->wid.'|'.$apart][2] += $spec['measure'] === 'value' ? Money::lineTotal((int) ($l->cost ?? 0), (int) $l->qty) : (int) $l->qty;
        }
        $rows = array_values($rows);
        usort($rows, fn ($x, $y) => ($spec['order'] === 'top' ? $y[2] <=> $x[2] : $x[2] <=> $y[2]) ?: strcmp($x[0], $y[0]));
        $a['from'] = $this->say('Today, :date. Stock on hand; value at average cost.', [':date' => now()->format('d.m.Y')]);
        if (! $rows) {
            $a['text'][] = $this->say('There is no stock on hand.');

            return $a;
        }
        $show = fn ($r) => $spec['measure'] === 'value' ? Money::format($r[2], $r[1]) : Money::qty($r[2]).' '.$this->say($r[1]);
        $a['facts'][] = [$this->say($spec['order'] === 'top' ? 'First' : 'Last'), $rows[0][0], $show($rows[0])];
        $top = array_slice($rows, 0, 10);
        $a['table'] = ['head' => ['#', $this->say('Warehouse'), $this->say($spec['measure'] === 'value' ? 'Value at cost' : 'On hand')], 'num' => [0, 2],
            'rows' => array_map(fn ($r, $i) => [(string) ($i + 1), $r[0], $show($r)], $top, array_keys($top))];
        $a['links'][] = [$this->say('Open stock'), route('market.stock', ['tab' => 'whs'])];
        // "By value" only when there is a cost to value the stock at.
        $a['more'] = array_values(array_filter([$spec['measure'] === 'value' ? $this->say('By quantity') : ($levels->contains(fn ($l) => $l->cost) ? $this->say('By value') : null), $this->say('What stock is running low?')]));

        return $a;
    }

    /** The store whose stock this person sees: null for all (administrator), its id (seller), false for none. As the stock page. */
    private function stockScope(User $user): int|false|null
    {
        if ($user->isAdmin()) {
            return $user->allowed('marketplace') ? null : false;
        }

        return $user->role === 'seller' && $user->store_id && $user->allowed('catalog') ? (int) $user->store_id : false;
    }

    private function noStock(array $a): array
    {
        $a['kind'] = 'unknown';
        $a['confident'] = false;
        $a['title'] = $this->say('These figures are not available to you');
        $a['text'][] = $this->say('Only administrators and store sellers can see stock.');

        return $a;
    }

    private function blank(array $spec, string $title): array
    {
        return ['lang' => $this->lang, 'kind' => 'rank', 'topic' => 'rank', 'confident' => true, 'title' => $title, 'text' => [], 'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [], 'table' => null,
            'ctx' => ['tool' => 'rank', 'args' => $spec]];
    }

    private function say(string $text, array $values = []): string
    {
        return strtr($this->lang === 'en' ? $text : Translator::text($text, $this->lang), $values);
    }
}
