<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Rfq;
use App\Models\Supplier;
use App\Models\User;
use App\Support\AskTemplates;
use App\Support\Money;
use App\Support\Translator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The part of Ask 48Source that answers from live records.
 *
 * Every answer is read through the same visibility rules and permissions as the pages,
 * and nothing here changes a record. A question is understood by its words in English,
 * Azerbaijani and Russian; when nothing fits, null is returned and the handbook answers.
 */
class AskData
{
    /** Invoices that are still to be paid. */
    private const UNPAID = ['submitted', 'matched', 'disputed', 'approved'];

    /** Orders that are on their way. */
    private const MOVING = ['issued', 'acknowledged', 'in_transit'];

    /** The subject of figures given before, added to a follow-up that names none ("and the overdue ones?"). */
    private const CARRY_NOUN = [
        'spend' => ['' => 'spend'],
        'invoices' => ['' => 'invoices', 'unpaid' => 'unpaid invoices', 'overdue' => 'overdue invoices'],
        'orders' => ['' => 'orders', 'late' => 'late orders', 'coming' => 'upcoming orders'],
        'contracts' => ['' => 'contracts', 'ending' => 'contracts expiring', 'used' => 'contracts remaining'],
        'budgets' => ['' => 'budget'],
    ];

    private const W = [
        'invoice' => 'invoic|bill |bills |faktura|qaime|счет|инвойс',
        'overdue' => 'overdue|past due|late |delay|gecik|vaxti kec|vaxti ot|muddeti kec|muddeti ot|просроч|опозда|опазд|задерж',
        'unpaid' => 'unpaid|not paid|outstanding|owe|payable|to pay|odenilme|odenme|borc|неоплач|не оплач|долг|должн|задолж|к оплате',
        'order' => 'order|deliver|shipment|sifaris|catdiril|tehvil|заказ|поставк|доставк',
        'upcoming' => 'arriv|expected|coming|upcoming|gelecek|gozlenil|catacaq|прибуд|ожида|придет|придут|приедет',
        'spend' => 'spend|spent|expens|purchased|bought|buy from|xerc|потрат|расход|затрат|закупили|закупки на',
        'top' => 'top |biggest|largest|most |main |en cox|en boyuk|esas|крупнейш|больше всего|топ|основн|главн',
        // "From whom do we buy most?" asks for suppliers too.
        'supplier' => 'supplier|vendor|techizatci|поставщик|kimden |kimlerden |у кого |from whom|who do we buy|who we buy',
        'category' => 'categor|kateqoriya|категори',
        'budget' => 'budget|budce|бюджет',
        'contract' => 'contract|agreement|muqavile|договор|контракт',
        'expire' => 'expir|ending|ends |end soon|renew|run out|biten|bitir|bitm|bitec|qurtar|истека|истеч|заканчива|закончатся|закончится|продл',
        'remain' => 'remain|left |balance|consum|used |qalib|qaliq|istifade|остат|осталось|использован',
        'quote' => 'quot|offer|bid |bids |compar|cheap|lowest|best |teklif|muqayise|ucuz|предложен|котиров|сравн|дешев|лучш',
        'price' => 'price|pay for|paid for|cost|qiymet|цена|цену|цены|стоил|стоит|платили|почем',
        'about' => 'about|tell me|info|profile|who is|haqqinda|melumat|kimdir|о поставщике|расскажи|информаци|кто так',
        'compare' => 'compar|muqayise|сравн|versus|vs ',
        'share' => 'share|percent|faiz|payi|payini|paylar|доля|долю|доли|процент',
    ];

    /** Words that never name a product or a supplier. */
    private const FILLER = ['the', 'for', 'and', 'with', 'from', 'what', 'how', 'much', 'many', 'did', 'does', 'was', 'were', 'are', 'our', 'we', 'us', 'my', 'me', 'you', 'last', 'this', 'that', 'time', 'per', 'unit', 'show', 'tell', 'give', 'list', 'history', 'average', 'latest', 'recent', 'price', 'prices', 'pay', 'paid', 'cost', 'costs', 'buy', 'bought', 'year', 'month', 'week', 'quarter', 'days', 'day', 'is', 'of', 'to', 'in', 'on', 'at', 'by', 'do', 'it', 'an',
        'ne', 'nece', 'neye', 'qeder', 'ucun', 'ile', 've', 'biz', 'bizim', 'menim', 'bu', 'kecen', 'oten', 'son', 'ay', 'il', 'hefte', 'gun', 'qiymet', 'qiymeti', 'qiymetler', 'qiymetleri', 'almisiq', 'aldiq', 'odemisik', 'odedik', 'goster', 'tarixce', 'olub', 'idi', 'var',
        'что', 'как', 'какая', 'какие', 'какой', 'сколько', 'мы', 'нас', 'наш', 'наши', 'за', 'на', 'по', 'от', 'для', 'это', 'этот', 'этом', 'прошлый', 'прошлом', 'год', 'году', 'месяц', 'месяце', 'неделя', 'цена', 'цены', 'цену', 'стоил', 'стоила', 'стоило', 'стоит', 'платили', 'покупали', 'купили', 'покажи', 'история', 'был', 'была', 'были', 'почем'];

    /** Words of a company name that many companies share. */
    private const COMMON = ['llc', 'ltd', 'inc', 'co', 'company', 'group', 'mmc', 'asc', 'qsc', 'ooo', 'ооо', 'зао', 'оао', 'ао', 'trading', 'trade', 'supply', 'supplies', 'services', 'service', 'solutions', 'industrial', 'international', 'global', 'the', 'and'];

    private string $q = '';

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

    /** @param  array{tool?:string,args?:array}|null  $before what the previous answer was about, for "and last month?" */
    public function answer(User $user, string $question, string $lang, ?array $before = null): ?array
    {
        $this->q = AskService::plain($question);
        $this->lang = $lang;
        $period = $this->periodKey();
        $supplier = $this->supplier($user, $question);
        // "How do I pay an invoice?" is a question for the handbook, not for the records.
        if ($this->has('how do|how to|how can|how does|how should|what does|what is a |what is an |what is the difference|where do i|where can i|как |где |что такое|что означает|harada|ne demekdir|nedir')
            || (str_contains($this->q, ' nece ') && ! preg_match('~neç[əe]~iu', $question))
            // "What should I do if…", "nə edim", "что делать": what to do, a question for the handbook. "nce" is "necə" typed short.
            || $this->has('ne edim|ne edek|ne etmeli|ne elemeli|what should i do|what do i do|what to do|что делать|что мне делать|nce ')
            // "Tell me about budgets", "büdcələr haqqında məlumat ver": the subject, not its figures; a supplier named is its profile.
            || (! $supplier && $this->has('haqqinda|tell me about|what can you tell|расскажи|что ты знаешь'))) {
            return null;
        }
        $args = ['period' => $period, 'supplier' => $supplier?->id];
        // Rankings first: best and worst products, most ordered, growth and fall, low and unused stock (AskRank).
        if ($rank = app(AskRank::class)->answer($user, $this->q, $lang, $before)) {
            return $rank;
        }

        $found = $this->found($user, $question, $args, $supplier, $period);
        if ($found) {
            return $found;
        }
        $short = count(array_filter(explode(' ', trim($this->q)))) <= 6;
        // "And last month?", "and for Caspian Steel?" continue the answer before.
        if ($short && $before && isset($before['tool']) && ($period || $supplier) && method_exists($this, $before['tool']) && in_array($before['tool'], ['spend', 'invoices', 'orders', 'contracts', 'budgets'], true)) {
            $merged = array_merge($before['args'] ?? [], array_filter($args, fn ($v) => $v !== null));

            return $this->{$before['tool']}($user, $merged);
        }
        // Part B Step 9: "kateqoriyalar üzrə?", "and the overdue ones?", "bəs 90 gündə?" change the figures before in
        // another way: read with the subject of those figures, and their period and supplier unless new ones are named.
        $own = $this->is('spend') || $this->is('order') || $this->is('invoice') || $this->is('contract') || $this->is('budget');
        if ($short && ! $own && $before && isset(self::CARRY_NOUN[$before['tool'] ?? '']) && config('services.assistant.thread', true)) {
            $prev = (array) ($before['args'] ?? []);
            $nouns = self::CARRY_NOUN[$before['tool']];
            $keep = $this->q;
            $this->q = ' '.trim($this->q).' '.($nouns[$prev['mode'] ?? ''] ?? $nouns['']).' ';
            $again = $this->found($user, $question, ['period' => $period ?? ($prev['period'] ?? null), 'supplier' => $supplier?->id ?? ($prev['supplier'] ?? null)], $supplier, $period ?? ($prev['period'] ?? null));
            $this->q = $keep;
            if ($again && (($again['ctx']['tool'] ?? null) !== $before['tool'] || ($again['ctx']['args'] ?? []) != $prev)) {
                return $again;
            }
        }
        // "And with Caspian Steel?" after figures, and no supplier of that name can be seen: say so, never other figures.
        if ($short && ! $supplier && $before && isset(self::CARRY_NOUN[$before['tool'] ?? '']) && $user->isSourcing() && $user->allowed('suppliers')
            && (preg_match('~^\s*(?:and |but |bəs |bes |а |и )?(?:with|for|from|для|по|у|от|с)\s+(\p{Lu}[\p{L}\-]*(?:\s+\p{Lu}[\p{L}\-]*)*)~u', trim($question), $m)
                || preg_match('~^\s*(?:bəs |bes )?(\p{Lu}[\p{L}\-]*(?:\s+\p{Lu}[\p{L}\-]*)*)\s*(?:ilə|ile|-?(?:la|lə|le|dan|dən|den))(?!\pL)~u', trim($question), $m))) {
            $a = $this->blank($before['tool'], (array) ($before['args'] ?? []), $this->say('No such supplier'));
            $a['text'][] = $this->say('I found no supplier named ":name" among the suppliers you can see.', [':name' => $m[1]]);
            $a['text'][] = $this->say('Check the name on the Suppliers page, or ask again with the name as it is written there.');
            $a['links'][] = [$this->say('Open the list'), route('suppliers.index')];

            return $a;
        }
        if ($supplier && ! AskService::acting($question) && ($short || $this->is('about'))) {
            return $this->card($user, $supplier);
        }

        return null;
    }

    /** The figures a question asks for, by its words; null when it names none. */
    private function found(User $user, string $question, array $args, ?Supplier $supplier, ?string $period): ?array
    {
        return match (true) {
            $this->rfqNumber($question) !== null && $this->is('quote') => $this->quotes($user, (string) $this->rfqNumber($question)),
            $this->is('budget') => $this->budgets($user, $args),
            $this->is('contract') && $this->is('expire') => $this->contracts($user, $args + ['mode' => 'ending', 'days' => $this->days(60)]),
            $this->is('contract') && $this->is('remain') => $this->contracts($user, $args + ['mode' => 'used']),
            $this->is('overdue') && ! $this->is('invoice') && $this->is('order') => $this->orders($user, $args + ['mode' => 'late']),
            $this->is('upcoming') => $this->orders($user, $args + ['mode' => 'coming', 'days' => $this->days(7)]),
            $this->is('overdue') && ($this->is('invoice') || $this->has('pay|oden|плат|оплат')) => $this->invoices($user, $args + ['mode' => 'overdue']),
            $this->is('unpaid') => $this->invoices($user, $args + ['mode' => 'unpaid']),
            $this->is('top') && $this->is('supplier') => $this->spend($user, $args + ['mode' => 'suppliers']),
            // "The share of each supplier in %": the spend by supplier, with the share of each.
            $this->is('share') && $this->is('supplier') && ! $supplier => $this->spend($user, $args + ['mode' => 'suppliers']),
            // "Compare this year with last year": the spend, which is always shown against the period before.
            $this->is('compare') && $period !== null && ! $this->has('quot|offer|bid |bids |teklif|предложен|котиров') && ! $this->is('contract') && ! $this->is('invoice') && ! $this->is('order') => $this->spend($user, $args + ['mode' => 'total']),
            $this->is('spend') => $this->spend($user, $args + ['mode' => $this->is('category') ? 'categories' : ($this->is('supplier') && ! $supplier ? 'suppliers' : 'total')]),
            $this->is('price') && ! $this->has('cost cent|price list') => $this->prices($user, $question, $supplier),
            default => null,
        };
    }

    /**
     * One tool by name, for the language model. The same permission checks apply as for typed questions.
     *
     * @return array an answer, or ['error' => why there is none]
     */
    public function run(User $user, string $tool, array $in, string $lang): array
    {
        $this->lang = $lang;
        $this->q = ' ';
        $name = trim((string) ($in['supplier'] ?? $in['name'] ?? ''));
        $supplier = $name !== '' ? $this->supplier($user, $name) : null;
        if ($name !== '' && ! $supplier && $user->role !== 'supplier') {
            return ['error' => 'No supplier with a name like "'.$name.'" was found among the suppliers this person may see. Ask for the exact name.'];
        }
        $period = preg_match('~^(week|month|last_month|quarter|last_quarter|year|last_year|y:20\d\d|days:\d{1,3})$~', (string) ($in['period'] ?? '')) ? (string) $in['period'] : null;
        $args = ['period' => $period, 'supplier' => $supplier?->id];
        $mode = (string) ($in['mode'] ?? '');
        $days = fn (int $default) => max(1, min(365, (int) ($in['days'] ?? $default)));
        $found = match ($tool) {
            'invoices' => $this->invoices($user, $args + ['mode' => $mode === 'overdue' ? 'overdue' : 'unpaid']),
            'orders' => $this->orders($user, $args + ['mode' => $mode === 'coming' ? 'coming' : 'late', 'days' => $days(7)]),
            'spend' => $this->spend($user, $args + ['mode' => in_array($mode, ['suppliers', 'categories'], true) ? $mode : 'total']),
            'budgets' => $this->budgets($user, ['period' => preg_match('~^20\d\d$~', (string) ($in['year'] ?? '')) ? 'y:'.$in['year'] : null]),
            'contracts' => $this->contracts($user, $args + ['mode' => $mode === 'used' ? 'used' : 'ending', 'days' => $days(60)]),
            'quotes' => $this->quotes($user, strtoupper(trim((string) ($in['number'] ?? '')))),
            'prices' => $this->pricesOf($user, (string) ($in['item'] ?? ''), $supplier),
            'supplier' => $supplier ? $this->card($user, $supplier) : null,
            default => null,
        };

        return $found ?? ['error' => 'Nothing is available: this person has no permission for it, or the record does not exist.'];
    }

    private function pricesOf(User $user, string $item, ?Supplier $supplier): ?array
    {
        // Asked by name, so "nothing found" is an answer too.
        $this->q = ' how much '.trim(AskService::plain($item)).' ';

        return $this->prices($user, $item, $supplier);
    }

    /* ---------- tools ---------- */

    /** Invoices that are overdue or simply not paid yet. */
    private function invoices(User $user, array $args): ?array
    {
        if (! $user->allowed('invoices')) {
            return null;
        }
        $overdue = ($args['mode'] ?? 'unpaid') === 'overdue';
        $own = $user->role === 'supplier';
        $supplier = $own ? null : $this->supplierById($args['supplier'] ?? null);
        $base = Invoice::visibleTo($user)->whereIn('status', self::UNPAID)
            ->when($overdue, fn ($w) => $w->whereDate('due_on', '<', now()->toDateString()))
            ->when($supplier, fn ($w) => $w->where('supplier_id', $supplier->id));
        $all = (clone $base)->get(['id', 'currency', 'total_cents', 'tax_cents', 'due_on']);
        $a = $this->blank('invoices', $args, $this->say($overdue ? 'Overdue invoices' : 'Invoices not paid yet').($supplier ? ' - '.$supplier->name : ''));
        if ($all->isEmpty()) {
            $a['text'][] = $this->say($overdue ? 'No invoice is overdue.' : 'Every invoice is paid.');
        } else {
            $late = $all->filter(fn (Invoice $i) => $i->due_on && $i->due_on->isPast() && ! $i->due_on->isToday());
            $toPay = $this->sums($all->groupBy('currency')->map(fn ($g) => (int) $g->sum(fn (Invoice $i) => $i->payableCents())));
            $a['facts'][] = [$this->say('Invoices'), (string) $all->count()];
            $a['facts'][] = [$this->say($own ? 'To be paid to you' : 'To pay'), $toPay];
            if (! $overdue && ($line = AskTemplates::fill('invoices.unpaid', $this->lang, ['n' => $all->count(), 'to_pay' => $toPay] + ($late->count() ? ['overdue' => $late->count()] : ['none_overdue' => ''])))) {
                $a['text'][] = $line;
            }
            if (! $overdue) {
                $a['facts'][] = [$this->say('Overdue'), $late->count().($late->count() ? ' - '.$this->sums($late->groupBy('currency')->map(fn ($g) => (int) $g->sum(fn (Invoice $i) => $i->payableCents()))) : '')];
            }
            $rows = (clone $base)->with('supplier:id,name')->orderByRaw('due_on is null')->orderBy('due_on')->limit(8)->get();
            $a['table'] = ['head' => array_values(array_filter([$this->say('Invoice'), $own ? null : $this->say('Supplier'), $this->say('Due'), $this->say('Days late'), $this->say('Amount')])), 'num' => $own ? [2, 3] : [3, 4], 'rows' => []];
            foreach ($rows as $i) {
                $days = $i->due_on && $i->due_on->isPast() ? (int) $i->due_on->diffInDays(now()->startOfDay()) : 0;
                $a['table']['rows'][] = array_values(array_filter([[$i->number, route('invoices.show', ['number' => $i->number])], $own ? null : $i->supplier->name, $i->due_on?->format('d.m.Y') ?? '-', $days > 0 ? (string) $days : '-', Money::format($i->payableCents(), $i->currency)], fn ($c) => $c !== null));
            }
            if ($all->count() > $rows->count()) {
                $a['text'][] = $this->say('The :n with the earliest due date are shown.', [':n' => $rows->count()]);
            }
        }
        $a['links'][] = [$this->say('Open invoices'), route('invoices.index')];
        $a['more'] = [$this->say($overdue ? 'Invoices not paid yet' : 'Overdue invoices'), $this->say('Late orders')];

        return $a;
    }

    /** Orders that are late, or that should arrive soon. */
    private function orders(User $user, array $args): ?array
    {
        if (! $user->allowed('orders')) {
            return null;
        }
        $late = ($args['mode'] ?? 'late') === 'late';
        $days = (int) ($args['days'] ?? 7);
        $own = $user->role === 'supplier';
        $supplier = $own ? null : $this->supplierById($args['supplier'] ?? null);
        $base = PurchaseOrder::visibleTo($user)->whereIn('status', self::MOVING)->whereNotNull('expected_at')
            // Dates are compared as dates, as the pages do: an order due today is not late yet, and it is expected this week.
            ->when($late, fn ($w) => $w->whereDate('expected_at', '<', now()->toDateString()), fn ($w) => $w->whereDate('expected_at', '>=', now()->toDateString())->whereDate('expected_at', '<=', now()->addDays($days)->toDateString()))
            ->when($supplier, fn ($w) => $w->where('supplier_id', $supplier->id));
        $n = (clone $base)->count();
        $a = $this->blank('orders', $args, ($late ? $this->say('Late orders') : $this->say('Orders expected in the next :n days', [':n' => $days])).($supplier ? ' - '.$supplier->name : ''));
        if ($n === 0) {
            $a['text'][] = $this->say($late ? 'No order is late.' : 'No order is expected in that time.');
        } else {
            $value = $this->sums((clone $base)->selectRaw('currency, sum(total_cents) as s')->groupBy('currency')->pluck('s', 'currency')->map(fn ($s) => (int) $s));
            $a['facts'][] = [$this->say('Orders'), (string) $n];
            $a['facts'][] = [$this->say('Value'), $value];
            if ($late) {
                // Days late counted as the table counts them: whole days from the expected date to today.
                $oldest = CarbonImmutable::parse((clone $base)->min('expected_at'))->startOfDay();
                $line = AskTemplates::fill('orders.late', $this->lang, ['n' => $n, 'value' => $value, 'max_days' => max(1, (int) $oldest->diffInDays(now()->startOfDay()))]);
                if ($line) {
                    $a['text'][] = $line;
                }
            }
            $rows = (clone $base)->with('supplier:id,name')->orderBy('expected_at')->limit(8)->get();
            $a['table'] = ['head' => array_values(array_filter([$this->say('Order'), $own ? null : $this->say('Supplier'), $this->say('Expected'), $late ? $this->say('Days late') : null, $this->say('Status'), $this->say('Amount')])), 'num' => [], 'rows' => []];
            foreach ($rows as $o) {
                $a['table']['rows'][] = array_values(array_filter([[$o->number, route('orders.show', ['number' => $o->number])], $own ? null : $o->supplier->name, $o->expected_at->format('d.m.Y'), $late ? (string) max(1, (int) $o->expected_at->diffInDays(now()->startOfDay())) : null, $this->say(PurchaseOrder::STATUSES[$o->status]), Money::format($o->total_cents, $o->currency)], fn ($c) => $c !== null));
            }
            $a['table']['num'] = [count($a['table']['head']) - 1];
            if ($n > $rows->count()) {
                $a['text'][] = $this->say($late ? 'The :n that are late the longest are shown.' : 'The :n that arrive first are shown.', [':n' => $rows->count()]);
            }
        }
        $a['links'][] = [$this->say('Open orders'), route('orders.index')];
        $a['more'] = [$this->say($late ? 'Orders expected this week' : 'Late orders'), $this->say('Overdue invoices')];

        return $a;
    }

    /** A part of a whole in whole percent, rounded half up like the spend page (28.8% is 29%, not 28%). */
    public static function share(int $part, int $whole): int
    {
        return $whole > 0 ? (int) round($part * 100 / $whole) : 0;
    }

    /** Committed spend of a period: in total, by supplier or by category. */
    private function spend(User $user, array $args): ?array
    {
        if (! $user->allowed('spend')) {
            return null;
        }
        $mode = $args['mode'] ?? 'total';
        [$from, $to, $label, $prevFrom, $prevTo] = $this->period($args['period'] ?? null);
        $supplier = $this->supplierById($args['supplier'] ?? null);
        $query = fn ($f, $t) => PurchaseOrder::visibleTo($user)->whereNotIn('status', ['draft', 'cancelled'])->whereBetween('created_at', [$f, $t])->when($supplier, fn ($w) => $w->where('supplier_id', $supplier->id));
        $orders = $query($from, $to)->with('supplier:id,name', 'rfq:id,category_id', 'rfq.category:id,name')->latest('id')->get();
        $title = match (true) {
            $supplier !== null => $this->say('Spend with :name', [':name' => $supplier->name]),
            $mode === 'suppliers' => $this->say('Suppliers by spend'),
            $mode === 'categories' => $this->say('Spend by category'),
            default => $this->say('Committed spend'),
        };
        $a = $this->blank('spend', $args, $title.' - '.$label);
        $a['from'] = $from->format('d.m.Y').' - '.$to->format('d.m.Y').'. '.$this->say('Orders issued or later, without cancelled ones.');
        if ($orders->isEmpty()) {
            $a['text'][] = $this->say('There is no order in this period.');
            $a['more'] = [$this->say('Spend this year'), $this->say('Spend last month')];

            return $a;
        }
        $main = (string) $orders->groupBy('currency')->map->count()->sortDesc()->keys()->first();
        $totals = $orders->groupBy('currency')->map(fn ($g) => (int) $g->sum('total_cents'));
        $a['facts'][] = [$this->say('Spend'), $this->sums($totals)];
        $a['facts'][] = [$this->say('Orders'), (string) $orders->count()];
        $a['text'][] = (string) AskTemplates::fill('spend.summary', $this->lang, ['spend' => $this->sums($totals), 'n' => $orders->count(), 'from' => $from->format('d.m.Y'), 'to' => $to->format('d.m.Y')]);
        $before = (int) $query($prevFrom, $prevTo)->where('currency', $main)->sum('total_cents');
        if ($before > 0) {
            // Rounded to the nearest whole percent; a change that rounds to nothing has no sign.
            $pct = (int) round((($totals[$main] ?? 0) - $before) * 100 / $before);
            $change = ($pct > 0 ? '+' : '').$pct.'%';
            $a['facts'][] = [$this->say('Against the period before'), $change.' ('.Money::format($before, $main).')', $prevFrom->format('d.m.Y').' - '.$prevTo->format('d.m.Y')];
            $a['text'][] = (string) AskTemplates::fill('spend.change', $this->lang, ['change' => $change, 'before' => Money::format($before, $main), 'prev_from' => $prevFrom->format('d.m.Y'), 'prev_to' => $prevTo->format('d.m.Y')]);
        }
        $a['text'] = array_values(array_filter($a['text']));
        $inMain = $orders->where('currency', $main);
        $total = max(1, (int) $inMain->sum('total_cents'));
        $rank = function (callable $key, string $head) use ($inMain, $total, $main, &$a) {
            $groups = $inMain->groupBy($key)->map(fn (Collection $g, $name) => [(string) $name, $g->count(), (int) $g->sum('total_cents')])->sortByDesc(fn ($r) => $r[2])->values();
            $a['table'] = ['head' => [$head, $this->say('Orders'), $this->say('Amount'), $this->say('Share')], 'num' => [1, 2, 3], 'rows' => $groups->take(8)->map(fn ($r) => [$r[0], (string) $r[1], Money::format($r[2], $main), self::share($r[2], $total).'%'])->all()];
            if ($groups->count() > 1) {
                $a['text'][] = $this->say(':name takes :pct% of the spend.', [':name' => $groups[0][0], ':pct' => self::share($groups[0][2], $total)]);
            }
        };
        if ($supplier) {
            $a['table'] = ['head' => [$this->say('Order'), $this->say('Date'), $this->say('Status'), $this->say('Amount')], 'num' => [3], 'rows' => $orders->take(8)->map(fn (PurchaseOrder $o) => [[$o->number, route('orders.show', ['number' => $o->number])], $o->created_at->format('d.m.Y'), $this->say(PurchaseOrder::STATUSES[$o->status]), Money::format($o->total_cents, $o->currency)])->all()];
        } elseif ($mode === 'categories') {
            $rank(fn (PurchaseOrder $o) => $o->rfq?->category?->name ?? $this->say('No category'), $this->say('Category'));
        } else {
            $rank(fn (PurchaseOrder $o) => $o->supplier->name, $this->say('Supplier'));
        }
        if ($totals->count() > 1 && ! $supplier) {
            $a['text'][] = $this->say('The table counts orders in :currency only.', [':currency' => $main]);
        }
        if (! $supplier && in_array($mode, ['suppliers', 'categories'], true)) {
            // Suppliers or categories by spend: a ranking, from the spend report.
            $a['kind'] = 'rank';
        }
        $a['links'][] = [$this->say('Open spend and budgets'), route('spend.index')];
        $a['more'] = array_values(array_diff([$this->say('Spend by category'), $this->say('Spend last month'), $this->say('Budgets this year')], [$title]));

        return $a;
    }

    /** Budgets of a year against what is committed. */
    private function budgets(User $user, array $args): ?array
    {
        if (! $user->allowed('spend')) {
            return null;
        }
        [$from] = $this->period($args['period'] ?? null);
        $year = (int) $from->format('Y');
        $rows = app(ReportService::class)->budgets($user, $year);
        $a = $this->blank('budgets', $args, $this->say('Budgets').' - '.$year);
        if ($rows->isEmpty()) {
            $a['text'][] = $this->say('No budget is set for this year.');
        } else {
            $over = $rows->where('left', '<', 0);
            $a['facts'][] = [$this->say('Budget'), $this->sums($rows->groupBy('currency')->map(fn ($g) => (int) $g->sum('amount')))];
            $a['facts'][] = [$this->say('Used'), $this->sums($rows->groupBy('currency')->map(fn ($g) => (int) $g->sum('used')))];
            $a['facts'][] = [$this->say('Over budget'), (string) $over->count()];
            if ($over->isNotEmpty()) {
                $a['text'][] = $this->say('Over budget: :names.', [':names' => $over->pluck('name')->take(5)->implode(', ')]);
            }
            $a['table'] = ['head' => [$this->say('Category'), $this->say('Budget'), $this->say('Used'), $this->say('Left'), '%'], 'num' => [1, 2, 3, 4], 'rows' => $rows->take(10)->map(fn ($r) => [$r['name'], Money::format($r['amount'], $r['currency']), Money::format($r['used'], $r['currency']), Money::format($r['left'], $r['currency']), $r['pct'].'%'])->all()];
        }
        $a['links'][] = [$this->say('Open spend and budgets'), route('spend.index')];
        $a['more'] = [$this->say('Spend by category'), $this->say('Spend this year')];

        return $a;
    }

    /** Contracts that end soon, or how much of each contract is used. */
    private function contracts(User $user, array $args): ?array
    {
        if (! $user->allowed('contracts')) {
            return null;
        }
        $ending = ($args['mode'] ?? 'ending') === 'ending';
        $days = (int) ($args['days'] ?? 60);
        $own = $user->role === 'supplier';
        $supplier = $own ? null : $this->supplierById($args['supplier'] ?? null);
        $base = Contract::visibleTo($user)->where('status', 'active')->when($supplier, fn ($w) => $w->where('supplier_id', $supplier->id));
        $a = $this->blank('contracts', $args, ($ending ? $this->say('Contracts that end in the next :n days', [':n' => $days]) : $this->say('How much of each contract is used')).($supplier ? ' - '.$supplier->name : ''));
        if ($ending) {
            $rows = (clone $base)->whereBetween('ends_on', [now()->toDateString(), now()->addDays($days)->toDateString()])->with('supplier:id,name')->orderBy('ends_on')->limit(10)->get();
            if ($rows->isEmpty()) {
                $a['text'][] = $this->say('No active contract ends in that time.');
            } else {
                $a['table'] = ['head' => array_values(array_filter([$this->say('Contract'), $own ? null : $this->say('Supplier'), $this->say('Ends'), $this->say('Days left'), $this->say('Still free')])), 'num' => $own ? [2, 3] : [3, 4], 'rows' => []];
                foreach ($rows as $c) {
                    $a['table']['rows'][] = array_values(array_filter([[$c->number, route('contracts.show', ['number' => $c->number])], $own ? null : $c->supplier->name, $c->ends_on->format('d.m.Y'), (string) (int) now()->startOfDay()->diffInDays($c->ends_on), $c->remainingCents() === null ? $this->say('No ceiling') : Money::format($c->remainingCents(), $c->currency)], fn ($v) => $v !== null));
                }
                $a['text'][] = $this->say('The first to end is :number, on :date.', [':number' => $rows[0]->number, ':date' => $rows[0]->ends_on->format('d.m.Y')]);
            }
        } else {
            $rows = (clone $base)->whereNotNull('ceiling_cents')->where('ceiling_cents', '>', 0)->with('supplier:id,name')->get()->sortByDesc(fn (Contract $c) => intdiv($c->released_cents * 100, $c->ceiling_cents))->take(10)->values();
            if ($rows->isEmpty()) {
                $a['text'][] = $this->say('No active contract has a ceiling.');
            } else {
                $a['table'] = ['head' => array_values(array_filter([$this->say('Contract'), $own ? null : $this->say('Supplier'), $this->say('Ceiling'), $this->say('Still free'), $this->say('Used')])), 'num' => $own ? [1, 2, 3] : [2, 3, 4], 'rows' => []];
                foreach ($rows as $c) {
                    $a['table']['rows'][] = array_values(array_filter([[$c->number, route('contracts.show', ['number' => $c->number])], $own ? null : $c->supplier->name, Money::format($c->ceiling_cents, $c->currency), Money::format($c->remainingCents(), $c->currency), intdiv($c->released_cents * 100, $c->ceiling_cents).'%'], fn ($v) => $v !== null));
                }
                $full = $rows->filter(fn (Contract $c) => $c->released_cents * 100 >= $c->ceiling_cents * 80)->count();
                if ($full) {
                    $a['text'][] = $this->say('Contracts used by 80% or more: :n.', [':n' => $full]);
                }
            }
        }
        $a['links'][] = [$this->say('Open contracts'), route('contracts.index')];
        $a['more'] = [$this->say($ending ? 'How much of each contract is used' : 'Contracts that end soon')];

        return $a;
    }

    /** The quotations of one request, side by side. */
    private function quotes(User $user, string $number): ?array
    {
        if (! $user->isSourcing() || ! $user->allowed('quotes') || ! $user->allowed('rfqs')) {
            return null;
        }
        $rfq = Rfq::visibleTo($user)->where('number', $number)->first();
        if (! $rfq) {
            return null;
        }
        $a = $this->blank('quotes', ['number' => $number], $number.' - '.$this->say('Quotations'));
        $a['from'] = (string) $rfq->title;
        $a['links'][] = [$this->say('Open :name', [':name' => $number]), route('rfqs.show', ['number' => $number])];
        if ($rfq->pricesHidden()) {
            $a['text'][] = $this->say('The bids of this request are sealed. Prices open when quoting ends.');
            $a['facts'][] = [$this->say('Quotations received'), (string) $rfq->liveQuotes()->count()];

            return $a;
        }
        $quotes = $rfq->liveQuotes()->with('supplier:id,name')->orderBy('total_cents')->get();
        if ($quotes->isEmpty()) {
            $a['text'][] = $this->say('No quotation has arrived yet.');

            return $a;
        }
        $low = $quotes->first();
        $high = $quotes->last();
        $a['facts'][] = [$this->say('Quotations'), (string) $quotes->count()];
        $a['facts'][] = [$this->say('Lowest total'), Money::format($low->total_cents, $low->currency), $low->supplier->name];
        if ($rfq->budget_cents) {
            $diff = $rfq->budget_cents - $low->total_cents;
            $a['facts'][] = [$this->say('Against the budget'), ($diff >= 0 ? '-' : '+').intdiv(abs($diff) * 100, $rfq->budget_cents).'%', Money::format($rfq->budget_cents, $rfq->currency)];
        }
        if ($quotes->count() > 1 && $high->total_cents > 0) {
            $a['text'][] = $this->say('The lowest total is :pct% below the highest.', [':pct' => intdiv(($high->total_cents - $low->total_cents) * 100, $high->total_cents)]);
            $fast = $quotes->whereNotNull('delivery_days')->sortBy('delivery_days')->first();
            if ($fast && $fast->id !== $low->id && $fast->delivery_days < $low->delivery_days) {
                $a['text'][] = $this->say('Fastest delivery: :name, :days days.', [':name' => $fast->supplier->name, ':days' => $fast->delivery_days]);
            }
        }
        $a['text'][] = $this->say('A low total is not the whole picture: the comparison page also scores quality, delivery and terms.');
        $a['table'] = ['head' => [$this->say('Supplier'), $this->say('Total'), $this->say('Delivery, days'), $this->say('Payment terms'), $this->say('Status')], 'num' => [1, 2], 'rows' => $quotes->take(10)->map(fn ($q) => [$q->supplier->name, Money::format($q->total_cents, $q->currency), $q->delivery_days === null ? '-' : (string) $q->delivery_days, (string) ($q->payment_terms ?: '-'), $this->say($q->statusLabel())])->all()];
        $a['links'][] = [$this->say('Compare quotations'), route('rfqs.compare', ['number' => $number])];

        return $a;
    }

    /** What was paid for an item on earlier orders. */
    private function prices(User $user, string $question, ?Supplier $supplier): ?array
    {
        if (! $user->allowed('orders')) {
            return null;
        }
        $skip = array_flip(self::FILLER);
        $names = $supplier ? AskService::words($supplier->name) : [];
        $terms = array_values(array_filter(AskService::words($question), fn ($w) => ! isset($skip[$w]) && mb_strlen($w) >= 3 && ! in_array($w, $names, true) && ! preg_match('~^\d+$~', $w)));
        if (! $terms || count($terms) > 4) {
            return null;
        }
        // "pipes" finds "pipe"; longer words are matched by their beginning, so endings do not matter.
        $like = array_map(fn ($w) => mb_strlen($w) > 6 ? mb_substr($w, 0, mb_strlen($w) - 2) : (preg_match('~^[a-z]{4,}s$~', $w) ? substr($w, 0, -1) : $w), $terms);
        $lines = PurchaseOrderItem::query()
            ->whereHas('purchaseOrder', fn ($o) => $o->visibleTo($user)->whereNotIn('status', ['draft', 'cancelled'])->when($supplier, fn ($w) => $w->where('supplier_id', $supplier->id)))
            ->where(function ($w) use ($like) {
                foreach ($like as $term) {
                    $w->whereRaw('lower(name) like ?', ['%'.addcslashes($term, '%_\\').'%']);
                }
            })
            ->with('purchaseOrder:id,number,supplier_id,currency,created_at', 'purchaseOrder.supplier:id,name')->latest('id')->limit(60)->get();
        $what = implode(' ', $terms);
        $a = $this->blank('prices', ['terms' => $terms], $this->say('Prices paid for ":what"', [':what' => $what]));
        if ($lines->isEmpty()) {
            if (! $this->has('pay for|paid for|price of|cost of|how much|ne qeder|neceye|сколько|почем|цена на|цены на|qiymeti|платили')) {
                return null;
            }
            $a['confident'] = false;
            $a['text'][] = $this->say('I found no order line with ":what" among the orders you can see. Try the name as it is written on the order.', [':what' => $what]);

            return $a;
        }
        $last = $lines->first();
        $main = $last->purchaseOrder->currency;
        $same = $lines->filter(fn ($l) => $l->purchaseOrder->currency === $main);
        $a['facts'][] = [$this->say('Last price'), Money::format($last->unit_price_cents, $main).' / '.$last->unit, $last->purchaseOrder->supplier->name.', '.$last->purchaseOrder->created_at->format('d.m.Y')];
        $a['facts'][] = [$this->say('Lowest'), Money::format((int) $same->min('unit_price_cents'), $main)];
        $a['facts'][] = [$this->say('Highest'), Money::format((int) $same->max('unit_price_cents'), $main)];
        $a['facts'][] = [$this->say('Order lines'), (string) $lines->count()];
        if ($lines->pluck('name')->map(fn ($n) => mb_strtolower($n))->unique()->count() > 1) {
            $a['text'][] = $this->say('More than one item matches, so compare the lines with the same name and unit.');
        }
        $a['table'] = ['head' => [$this->say('Date'), $this->say('Order'), $this->say('Supplier'), $this->say('Item'), $this->say('Quantity'), $this->say('Unit price')], 'num' => [4, 5], 'rows' => $lines->take(8)->map(fn ($l) => [$l->purchaseOrder->created_at->format('d.m.Y'), [$l->purchaseOrder->number, route('orders.show', ['number' => $l->purchaseOrder->number])], $l->purchaseOrder->supplier->name, $l->name, Money::qty($l->quantity_milli).' '.$l->unit, Money::format($l->unit_price_cents, $l->purchaseOrder->currency)])->all()];

        return $a;
    }

    /** One supplier at a glance. */
    private function card(User $user, Supplier $s): ?array
    {
        $a = $this->blank('card', ['supplier' => $s->id], $s->name);
        $a['from'] = implode(', ', array_filter([$s->category?->name, $s->city, $s->country]));
        $year = now()->startOfYear();
        $orders = PurchaseOrder::visibleTo($user)->where('supplier_id', $s->id)->whereNotIn('status', ['draft', 'cancelled']);
        $a['facts'][] = [$this->say('Status'), $this->say($s->statusLabel())];
        $a['facts'][] = [$this->say('Rating'), $s->rating()];
        if ($user->allowed('orders')) {
            $a['facts'][] = [$this->say('Spend this year'), $this->sums((clone $orders)->where('created_at', '>=', $year)->selectRaw('currency, sum(total_cents) as s')->groupBy('currency')->pluck('s', 'currency')->map(fn ($v) => (int) $v)), $this->say('Orders: :n', [':n' => (clone $orders)->where('created_at', '>=', $year)->count()])];
            $open = (clone $orders)->whereIn('status', self::MOVING);
            $late = (clone $open)->whereNotNull('expected_at')->whereDate('expected_at', '<', now()->toDateString())->count();
            $a['facts'][] = [$this->say('Open orders'), (string) (clone $open)->count(), $late ? $this->say('Late: :n', [':n' => $late]) : ''];
            $done = (clone $orders)->whereNotNull('delivered_at')->whereNotNull('expected_at')->get(['id', 'delivered_at', 'expected_at']);
            if ($done->isNotEmpty()) {
                $onTime = $done->filter(fn (PurchaseOrder $o) => $o->delivered_at <= $o->expected_at->copy()->endOfDay())->count();
                $a['facts'][] = [$this->say('Delivered on time'), intdiv($onTime * 100, $done->count()).'%', $this->say('Orders: :n', [':n' => $done->count()])];
            }
        }
        if ($user->allowed('invoices')) {
            $unpaid = Invoice::visibleTo($user)->where('supplier_id', $s->id)->whereIn('status', self::UNPAID)->get(['id', 'currency', 'total_cents', 'tax_cents']);
            $a['facts'][] = [$this->say('Invoices not paid yet'), (string) $unpaid->count(), $unpaid->isEmpty() ? '' : $this->sums($unpaid->groupBy('currency')->map(fn ($g) => (int) $g->sum(fn (Invoice $i) => $i->payableCents())))];
        }
        if ($user->allowed('contracts')) {
            $a['facts'][] = [$this->say('Active contracts'), (string) Contract::visibleTo($user)->where('supplier_id', $s->id)->where('status', 'active')->count()];
        }
        if ($user->allowed('quotes')) {
            $sent = $s->quotes()->whereIn('status', ['submitted', 'won', 'lost'])->count();
            $won = $s->quotes()->where('status', 'won')->count();
            if ($sent) {
                $a['facts'][] = [$this->say('Quotations won'), $won.' / '.$sent, intdiv($won * 100, $sent).'%'];
            }
        }
        if ($s->status !== 'active') {
            $a['text'][] = $this->say('This supplier is not active, so it cannot be invited or awarded.');
        }
        $a['links'][] = [$this->say('Open the supplier'), route('suppliers.show', ['supplier' => $s->id])];
        $a['more'] = [$this->say('Spend with :name', [':name' => $s->name]), $this->say('Invoices not paid yet').' '.$s->name];

        return $a;
    }

    /* ---------- understanding ---------- */

    private function is(string $group): bool
    {
        return $this->has(self::W[$group]);
    }

    /** Whether a word of the question starts with one of these beginnings. */
    private function has(string $starts): bool
    {
        return (bool) preg_match('~ (?:'.$starts.')~u', $this->q);
    }

    private function rfqNumber(string $question): ?string
    {
        return preg_match('~\b([A-Za-z]{2,4}-[A-Za-z0-9]+(?:-[A-Za-z0-9]+)*)\b~', $question, $m) && preg_match('~\d~', $m[1]) ? strtoupper($m[1]) : null;
    }

    /** "in the next 30 days", "90 gün", "за 14 дней", "this month". */
    private function days(int $default): int
    {
        if (preg_match('~ (\d{1,3}) (?:day|gun|дн|ден)~u', $this->q, $m)) {
            return max(1, min(365, (int) $m[1]));
        }
        if (preg_match('~ (\d{1,2}) (?:month|ay|месяц)~u', $this->q, $m)) {
            return max(1, min(365, (int) $m[1] * 30));
        }

        return match (true) {
            $this->has('this week|next week|bu hefte|gelen hefte|на этой недел|эт\w+ недел|следующ\w+ недел') => 7,
            $this->has('this month|next month|bu ay |gelen ay |в этом месяц|эт\w+ месяц|следующ\w+ месяц') => 30,
            $this->has('quarter|rub |kvartal|квартал') => 90,
            $this->has('this year|bu il |в этом году|эт\w+ год') => 365,
            default => $default,
        };
    }

    /** The period named in the question, as a key that can be kept with the answer. */
    private function periodKey(): ?string
    {
        if (preg_match('~ (?:last|past|son|последни\w+|за) (\d{1,3}) (?:day|gun|дн|ден)~u', $this->q, $m)) {
            return 'days:'.max(1, min(730, (int) $m[1]));
        }
        // "son 3 ayın", "last 2 weeks", "за последние 3 месяца": as that many days, the dates said in the answer.
        if (preg_match('~ (?:last|past|son|последни\w+|за) (\d{1,2}) (?:month|ay|месяц|мес)~u', $this->q, $m)) {
            return 'days:'.max(1, min(730, 30 * (int) $m[1]));
        }
        if (preg_match('~ (?:last|past|son|последни\w+|за) (\d{1,2}) (?:week|hefte|недел)~u', $this->q, $m)) {
            return 'days:'.max(1, min(730, 7 * (int) $m[1]));
        }

        return match (true) {
            $this->has('this week|bu hefte|на этой недел|эт\w+ недел|текущ\w+ недел') => 'week',
            // "This month compared with last month" is about this month: the answer compares it with the one before.
            $this->has('this month|bu ay |bu ayda|bu ayin|в этом месяц|эт\w+ месяц|текущ\w+ месяц') => 'month',
            $this->has('last month|previous month|kecen ay|oten ay|прошл\w+ месяц|предыдущ\w+ месяц') => 'last_month',
            $this->has('this quarter|bu rub|bu kvartal|в этом квартал|эт\w+ квартал|текущ\w+ квартал') => 'quarter',
            $this->has('last quarter|previous quarter|kecen rub|oten rub|kecen kvartal|oten kvartal|прошл\w+ квартал|предыдущ\w+ квартал') => 'last_quarter',
            $this->has('quarter|kvartal|квартал') => 'quarter',
            $this->has('this year|bu il |bu ili |bu ilde|bu ilin|в этом году|эт\w+ год|текущ\w+ год|ytd') => 'year',
            $this->has('last year|previous year|kecen il|oten il|прошл\w+ год|предыдущ\w+ год') => 'last_year',
            (bool) preg_match('~ (20\d\d) ~', $this->q, $m) => 'y:'.$m[1],
            default => null,
        };
    }

    /** @return array{0:CarbonImmutable,1:CarbonImmutable,2:string,3:CarbonImmutable,4:CarbonImmutable} from, to, name, and the period before it */
    private function period(?string $key): array
    {
        $now = CarbonImmutable::now();
        $key ??= 'year';
        if (str_starts_with($key, 'days:')) {
            $n = (int) substr($key, 5);

            return [$now->subDays($n)->startOfDay(), $now, $this->say('last :n days', [':n' => $n]), $now->subDays(2 * $n)->startOfDay(), $now->subDays($n)->startOfDay()->subSecond()];
        }
        if (str_starts_with($key, 'y:')) {
            $y = $now->setDate((int) substr($key, 2), 1, 1)->startOfYear();

            return [$y, $y->endOfYear(), $y->format('Y'), $y->subYear(), $y->subYear()->endOfYear()];
        }

        // A running period is compared with the same stretch of the period before it.
        return match ($key) {
            'week' => [$now->startOfWeek(), $now, $this->say('this week'), $now->startOfWeek()->subWeek(), $now->subWeek()],
            'month' => [$now->startOfMonth(), $now, $this->say('this month'), $now->startOfMonth()->subMonthNoOverflow(), $now->subMonthNoOverflow()],
            'last_month' => [$now->startOfMonth()->subMonthNoOverflow(), $now->startOfMonth()->subSecond(), $this->say('last month'), $now->startOfMonth()->subMonthsNoOverflow(2), $now->startOfMonth()->subMonthNoOverflow()->subSecond()],
            'quarter' => [$now->startOfQuarter(), $now, $this->say('this quarter'), $now->startOfQuarter()->subMonthsNoOverflow(3), $now->subMonthsNoOverflow(3)],
            'last_quarter' => [$now->startOfQuarter()->subMonthsNoOverflow(3), $now->startOfQuarter()->subSecond(), $this->say('last quarter'), $now->startOfQuarter()->subMonthsNoOverflow(6), $now->startOfQuarter()->subMonthsNoOverflow(3)->subSecond()],
            'last_year' => [$now->startOfYear()->subYear(), $now->startOfYear()->subSecond(), $this->say('last year'), $now->startOfYear()->subYears(2), $now->startOfYear()->subYear()->subSecond()],
            default => [$now->startOfYear(), $now, $this->say('this year'), $now->startOfYear()->subYear(), $now->subYear()],
        };
    }

    /** The supplier named in the question, for people who work with all suppliers. */
    private function supplier(User $user, string $question): ?Supplier
    {
        if (! $user->isSourcing() || ! $user->allowed('suppliers')) {
            return null;
        }
        $words = AskService::words($question);
        $best = null;
        $bestScore = 0;
        $tie = false;
        foreach (Supplier::query()->get(['id', 'name']) as $s) {
            $own = array_values(array_filter(AskService::words($s->name), fn ($w) => ! in_array($w, self::COMMON, true) && mb_strlen($w) >= 3));
            if (! $own) {
                continue;
            }
            $hit = 0;
            foreach ($own as $w) {
                foreach ($words as $x) {
                    // Endings change in Azerbaijani and Russian: "Azmetalın", "Азметалу".
                    if ($x === $w || (mb_strlen($w) >= 4 && str_starts_with($x, $w)) || (mb_strlen($x) >= 5 && str_starts_with($w, $x) && mb_strlen($w) - mb_strlen($x) <= 2)) {
                        $hit++;
                        break;
                    }
                }
            }
            // A name of several words needs its first two words; a one-word name needs that word.
            if ($hit < min(2, count($own))) {
                continue;
            }
            $score = $hit * 10 - count($own);
            if ($score > $bestScore) {
                [$best, $bestScore, $tie] = [$s, $score, false];
            } elseif ($score === $bestScore) {
                $tie = true;
            }
        }

        return $tie || ! $best ? null : Supplier::with('category:id,name')->find($best->id);
    }

    private function supplierById(?int $id): ?Supplier
    {
        return $id ? Supplier::find($id) : null;
    }

    /* ---------- wording ---------- */

    private function blank(string $tool, array $args, string $title): array
    {
        return ['lang' => $this->lang, 'kind' => 'data', 'topic' => $tool, 'confident' => true, 'title' => $title, 'text' => [], 'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [], 'table' => null, 'ctx' => ['tool' => $tool, 'args' => $args]];
    }

    private function say(string $text, array $values = []): string
    {
        return strtr($this->lang === 'en' ? $text : Translator::text($text, $this->lang), $values);
    }

    /** "$1,200.00 + AZN 300.00" for totals in several currencies. */
    private function sums(Collection $byCurrency): string
    {
        $parts = $byCurrency->filter(fn ($cents) => $cents !== 0)->sortDesc()->map(fn ($cents, $currency) => Money::format((int) $cents, (string) $currency));

        return $parts->isEmpty() ? Money::format(0) : $parts->implode(' + ');
    }
}
