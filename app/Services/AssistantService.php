<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Rfq;
use App\Models\Supplier;
use App\Support\Money;

/**
 * Three rule-based helpers. They read text and data and make a proposal; they never save, send or award anything.
 * There is no language model behind them.
 */
class AssistantService
{
    private const UNITS = ['t' => ['t', 'ton', 'tons', 'tonne', 'tonnes', 'т', 'тонн', 'тонна', 'тонны', 'тонну'], 'kg' => ['kg', 'kilo', 'kilos', 'kilogram', 'kilograms', 'кг', 'килограмм', 'килограммов'],
        'pcs' => ['pcs', 'pc', 'piece', 'pieces', 'units', 'unit', 'x', 'ədəd', 'eded', 'dənə', 'dene', 'adet', 'шт', 'штук', 'штуки', 'штука'], 'm' => ['m', 'meter', 'meters', 'metre', 'metres', 'metr', 'м', 'метр', 'метров', 'метра'],
        'm2' => ['m2', 'sqm', 'm²', 'м2', 'кв.м'], 'm3' => ['m3', 'cbm', 'm³', 'м3', 'куб'], 'bag' => ['bag', 'bags', 'kisə', 'kise', 'torba', 'çuval', 'cuval', 'мешок', 'мешков', 'мешка'],
        'box' => ['box', 'boxes', 'qutu', 'kutu', 'коробка', 'коробок', 'коробки'], 'set' => ['set', 'sets', 'dəst', 'dest', 'takım', 'комплект', 'комплектов', 'комплекта'],
        'l' => ['l', 'liter', 'liters', 'litre', 'litres', 'litr', 'lt', 'л', 'литр', 'литров', 'литра'], 'h' => ['h', 'hour', 'hours', 'saat', 'час', 'часов', 'часа'],
        'months' => ['month', 'months'], 'sheets' => ['sheet', 'sheets', 'vərəq', 'vereq', 'list', 'tabaka', 'лист', 'листов', 'листа']];

    /** What the Assistant says about a draft, in the language of the sentence. */
    private const SAY = [
        'need' => ['en' => 'You need it in :n days, so the quotation deadline is set :d days from now.', 'az' => ':n günə lazımdır, ona görə təklif qəbulunun son tarixi :d gün sonraya qoyuldu.', 'ru' => 'Нужно через :n дн., поэтому срок приёма предложений — через :d дн.'],
        'none' => ['en' => 'No quantities were found. Write each item as a number, a unit and a name, for example "40 t rebar 16 mm".', 'az' => 'Miqdar tapılmadı. Hər malı rəqəm, vahid və adla yazın, məsələn: "40 ton armatur 16 mm".', 'ru' => 'Количество не найдено. Пишите каждую позицию как число, единицу и название, например: «40 т арматура 16 мм».'],
        'category' => ['en' => 'Category guessed from your words: :c.', 'az' => 'Kateqoriya sözlərinizə görə təxmin edildi: :c.', 'ru' => 'Категория угадана по вашим словам: :c.'],
        'typo' => ['en' => '":w" was read as the unit :u.', 'az' => '":w" :u vahidi kimi oxundu.', 'ru' => '«:w» прочитано как единица :u.'],
        'more' => ['en' => ' and :n more', 'az' => ' və daha :n', 'ru' => ' и ещё :n'],
        'new' => ['en' => 'New request', 'az' => 'Yeni sorğu', 'ru' => 'Новый запрос'],
        'turkish' => ['en' => '', 'az' => 'Türk dilində yazdığınızı gördüm; qeydlər Azərbaycan dilindədir.', 'ru' => ''],
    ];

    private function say(string $key, string $lang, array $values = []): string
    {
        return strtr(self::SAY[$key][$lang] ?? self::SAY[$key]['en'], $values);
    }

    /** The language of a sentence: en, az or ru (Turkish is read as Azerbaijani). @return array{0:string,1:bool} */
    private function language(string $text): array
    {
        if (preg_match('~\p{Cyrillic}~u', $text)) {
            return ['ru', false];
        }
        if (\App\Support\AskLexicon::fromTurkish($text) !== null || preg_match('~\b(adet|hafta|içinde|icinde|için)\b~iu', $text)) {
            return ['az', true];
        }
        $lang = app(AskService::class)->language($text, 'en');
        // Words of a request that only Azerbaijani uses, typed with or without its letters.
        if ($lang === 'en' && preg_match('~\b(ədəd|eded|dənə|vərəq|vereq|kisə|kise|həftə|hefte|gün|ərzində|erzinde|üçün|ucun|lazımdır|lazimdir|büdcə|budce|və|ve)\b~iu', $text)) {
            $lang = 'az';
        }

        return [in_array($lang, ['en', 'az', 'ru'], true) ? $lang : 'en', false];
    }

    /** The unit code of a word, exactly or one typing slip away ("tonns", "peices"). @return array{0:?string,1:bool} */
    private function unit(string $word): array
    {
        $f = AskService::fold(rtrim($word, '.'));
        foreach (self::UNITS as $code => $words) {
            foreach ($words as $w) {
                if ($f === AskService::fold($w)) {
                    return [$code, false];
                }
            }
        }
        if (mb_strlen($f) >= 4) {
            foreach (self::UNITS as $code => $words) {
                foreach ($words as $w) {
                    $w = AskService::fold($w);
                    if (mb_strlen($w) >= 4 && preg_match('~^[\pL]+$~u', $w) && (levenshtein($f, $w) === 1 || self::swapped($f, $w))) {
                        return [$code, true];
                    }
                }
            }
        }

        return [null, false];
    }

    /** Two words that differ only by two neighbouring letters swapped ("peices", "pieces"). */
    private static function swapped(string $a, string $b): bool
    {
        if (strlen($a) !== strlen($b)) {
            return false;
        }
        $diff = [];
        for ($i = 0; $i < strlen($a); $i++) {
            if ($a[$i] !== $b[$i]) {
                $diff[] = $i;
            }
        }

        return count($diff) === 2 && $diff[1] === $diff[0] + 1 && $a[$diff[0]] === $b[$diff[1]] && $a[$diff[1]] === $b[$diff[0]];
    }

    /**
     * Turn a sentence such as "40 t rebar 16 mm and 200 sheets welded mesh for the bridge deck, needed in 3 weeks"
     * (or "40 ton armatur və 200 vərəq tor körpü üçün, 3 həftəyə lazımdır", "40 тонн арматуры, нужно через 3 недели")
     * into a title, items and a suggested deadline.
     *
     * @return array{title:string,items:array<int,array{name:string,quantity:string,unit:string}>,deadline_days:int,needed_days:int,category_id:?int,notes:array<int,string>,lang:string}
     */
    public function draftFromSentence(string $text): array
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        [$lang, $turkish] = $this->language($text);
        $notes = $turkish ? [$this->say('turkish', 'az')] : [];
        $days = 14;
        $neededDays = 30;
        $when = [
            '/\b(?:in|within)\s+(\d{1,3})\s*(day|days|week|weeks|month|months)\b/iu',
            '/(?<![\p{L}\d])(\d{1,3})\s*(gün|gun|həftə|hefte|hafta|ay)(?:\s+(?:ərzində|erzinde|içində|icinde|içinde|sonra)|(?:ə|e|a|yə|ye|ya|lük|luk|lik)(?![\p{L}]))/iu',
            '/(?:через|за|в течение)\s+(\d{1,3})\s*(дн\p{L}*|день|недел\p{L}*|месяц\p{L}*)/iu',
        ];
        foreach ($when as $re) {
            if (preg_match($re, $text, $m)) {
                $u = AskService::fold(mb_strtolower($m[2]));
                $n = (int) $m[1] * (preg_match('~^(week|heft|haft|недел)~u', $u) ? 7 : (preg_match('~^(month|ay$|месяц)~u', $u) ? 30 : 1));
                $neededDays = $n;
                $days = max(3, min(60, intdiv($n, 2)));
                $notes[] = $this->say('need', $lang, [':n' => $n, ':d' => $days]);
                $text = trim(str_replace($m[0], '', $text));
                break;
            }
        }
        $text = trim(preg_replace('/\s*,?\s*(?<![\p{L}])(?:needed|required|due|lazımdır|lazimdir|lazımdı|lazimdi|lazımdır|lazım|lazim|gerekli|нужно|нужны|нужен|нужна|требуется)(?![\p{L}])\s*/iu', ' ', $text));
        $budget = '';
        if (preg_match('/(?<![\p{L}])(?:budget|büdcə|budce|bütçe|butce|бюджет)\s*:?\s*(\d+(?:[.,]\d+)?)\s*(k|m|min|mln|milyon|bin|тыс\.?|млн)?(?![\p{L}])/iu', $text, $m)) {
            $mult = match (mb_strtolower(rtrim($m[2] ?? '', '.'))) {
                'm', 'mln', 'milyon', 'млн' => 1000000,
                'k', 'min', 'bin', 'тыс' => 1000,
                default => 1,
            };
            $budget = Money::input(Money::parse(str_replace(',', '.', $m[1])) * $mult);
            $text = trim(str_replace($m[0], '', $text));
        }
        $location = '';
        $purpose = '';
        if ($lang === 'en') {
            if (preg_match('/\bfor\s+([\p{L}][^,.;]+?)(?=\s+(?:within|in|budget)|,|\.|;|$)/iu', $text, $m)) {
                $location = trim($m[1]);
            }
            if (preg_match('/\bfor\s+(?:the\s+)?([^,.;]+?)(?:,|\.|;|$|\bneeded\b|\bby\b)/iu', $text, $m)) {
                $purpose = trim($m[1]);
                $text = trim(str_replace($m[0], ' ', $text));
            }
        } elseif ($lang === 'ru') {
            if (preg_match('/(?<![\p{L}])для\s+([^,.;]+?)(?=,|\.|;|$)/iu', $text, $m)) {
                $location = $purpose = trim($m[1]);
                $text = trim(str_replace($m[0], ' ', $text));
            }
        } elseif (preg_match('/(?:^|(?<=[\s,]))((?:\p{Lu}[\p{L}]*\s+)?[\p{L}]+)\s+(?:üçün|ucun|için|icin)(?![\p{L}])/u', $text, $m)) {
            // "Bakı anbarı üçün", "körpü üçün": the word before "üçün", with a name before it ("Bakı").
            $location = $purpose = trim($m[1]);
            $text = trim(str_replace($m[0], ' ', $text));
        }
        $items = [];
        foreach (preg_split('/\s*(?:,|;|\+|(?<![\p{L}])(?:and|plus|və|ve|ilə|и|а также)(?![\p{L}]))\s*/iu', $text, -1, PREG_SPLIT_NO_EMPTY) as $part) {
            if (! preg_match('/^(?:about\s+|approx\.?\s+|we need\s+|need\s+|i need\s+|təxminən\s+|texminen\s+|около\s+|примерно\s+)?(\d[\d\s.,]*)\s*([\p{L}²³][\p{L}\d²³.]*)?\s*(.*)$/iu', trim($part), $m)) {
                continue;
            }
            $unit = 'pcs';
            $name = trim($m[3]);
            if (($m[2] ?? '') !== '') {
                [$code, $slip] = $this->unit($m[2]);
                if ($code) {
                    $unit = $code;
                    if ($slip) {
                        $notes[] = $this->say('typo', $lang, [':w' => $m[2], ':u' => $code]);
                    }
                } else {
                    $name = trim($m[2].' '.$name);
                }
            }
            $name = preg_replace('/^of\s+/iu', '', $name);
            if (mb_strlen($name) < 2) {
                continue;
            }
            try {
                $qty = Money::parseQty(str_replace(' ', '', rtrim($m[1], ' .,')));
            } catch (\InvalidArgumentException) {
                continue;
            }
            if ($qty && $qty > 0) {
                $items[] = ['name' => mb_strtoupper(mb_substr(trim($name, ' .'), 0, 1)).mb_substr(trim($name, ' .'), 1), 'quantity' => Money::qtyInput($qty), 'unit' => $unit];
            }
        }
        if (! $items) {
            $notes[] = $this->say('none', $lang);
        }
        $first = $items[0]['name'] ?? $this->say('new', $lang);
        $title = mb_strimwidth($first.(count($items) > 1 ? $this->say('more', $lang, [':n' => count($items) - 1]) : '').($purpose !== '' ? ' - '.mb_strtoupper(mb_substr($purpose, 0, 1)).mb_substr($purpose, 1) : ''), 0, 160, '');
        $category = null;
        $hay = mb_strtolower($text.' '.$purpose);
        foreach (Category::whereNotNull('parent_id')->orWhereDoesntHave('children')->get() as $c) {
            foreach (preg_split('/[^\p{L}]+/u', mb_strtolower($c->name), -1, PREG_SPLIT_NO_EMPTY) as $word) {
                if (mb_strlen($word) >= 4 && str_contains($hay, mb_substr($word, 0, mb_strlen($word) - 1))) {
                    $category = $c;
                    break 2;
                }
            }
        }
        if ($category) {
            $notes[] = $this->say('category', $lang, [':c' => $category->name]);
        }

        return ['title' => $title, 'items' => $items, 'deadline_days' => $days, 'needed_days' => $neededDays, 'category_id' => $category?->id, 'budget' => $budget, 'delivery_location' => $location, 'notes' => $notes, 'lang' => $lang];
    }

    /** Plain sentences about the quotations on a request. @return array<int, array{kind:string,text:string}> */
    public function reviewQuotations(Rfq $rfq, QuoteEvaluator $evaluator, AwardService $awards): array
    {
        $rows = $evaluator->evaluate($rfq);
        if ($rows->isEmpty()) {
            return [['kind' => 'info', 'text' => 'No quotations have arrived on this request yet.']];
        }
        $out = [];
        $n = $rfq->items()->count();
        $quotes = $rfq->liveQuotes()->with(['supplier.documents', 'supplier.scorecards', 'supplier.actions', 'items'])->get();
        $out[] = ['kind' => 'ok', 'text' => "{$rows->count()} quotation(s) received; " . $rows->filter(fn ($r) => $r['complete'])->count() . ' cover every item.'];
        $full = $rows->filter(fn ($r) => $r['complete']);
        $currencies = $quotes->pluck('currency')->unique()->values();
        if ($currencies->count() > 1) {
            $out[] = ['kind' => 'warn', 'text' => 'Quotations use different currencies (' . $currencies->join(', ') . '). Align currencies before comparing totals or the budget.'];
        } elseif ($full->isNotEmpty()) {
            $full = $full->sortBy(fn ($r) => $r['quote']->total_cents)->values();
            $lowest = $full->first()['quote'];
            $out[] = ['kind' => 'ok', 'text' => 'Lowest complete quotation: ' . $lowest->supplier->name . ' at ' . Money::format($lowest->total_cents, $lowest->currency) . '.'];
            if ($rfq->budget_cents) {
                $difference = $rfq->budget_cents - $lowest->total_cents;
                $out[] = ['kind' => $difference >= 0 ? 'ok' : 'bad', 'text' => 'The lowest complete quotation is ' . Money::format(abs($difference), $rfq->currency) . ($difference >= 0 ? ' under' : ' over') . ' the budget of ' . Money::format($rfq->budget_cents, $rfq->currency) . '.'];
            }
        }
        if ($currencies->count() === 1 && $full->count() >= 2) {
            $min = $full->first()['quote']->total_cents;
            $next = $full->get(1)['quote'];
            $max = $full->last()['quote']->total_cents;
            $spread = $min > 0 ? intdiv(($max - $min) * 100, $min) : 0;
            $nextDifference = $min > 0 ? intdiv(($next->total_cents - $min) * 100, $min) : 0;
            $out[] = ['kind' => $spread > 25 ? 'warn' : 'info', 'text' => 'Next lowest: ' . $next->supplier->name . ' at ' . Money::format($next->total_cents, $next->currency) . " ({$nextDifference}% higher). The spread from lowest to highest is {$spread}%" . ($spread > 25 ? '; check that suppliers understood the same scope.' : '.')];
        }
        foreach ($rows->reject(fn ($r) => $r['complete']) as $r) {
            $out[] = ['kind' => 'warn', 'text' => "{$r['quote']->supplier->name} priced {$r['coverage']} of {$n} items and cannot be awarded alone."];
        }
        foreach ($rows->filter(fn ($r) => $r['quote']->isExpired()) as $r) {
            $out[] = ['kind' => 'bad', 'text' => "The quotation from {$r['quote']->supplier->name} is no longer valid (until {$r['quote']->valid_until->format('j M Y')})."];
        }
        if ($rows->count() === 1) {
            $out[] = ['kind' => 'warn', 'text' => 'Only one supplier quoted. Consider a best-and-final round or inviting more suppliers before awarding.'];
        }
        $fast = $rows->sortBy(fn ($r) => $r['quote']->delivery_days)->first();
        $out[] = ['kind' => 'info', 'text' => "Fastest delivery: {$fast['quote']->supplier->name}, {$fast['quote']->delivery_days} days."];
        $risk = app(SupplierInsightService::class);
        foreach ($quotes as $quote) {
            $level = $risk->risk($quote->supplier);
            if ($level['level'] === 'high') {
                $out[] = ['kind' => 'bad', 'text' => $quote->supplier->name . ' has high supplier risk' . ($level['reasons'] ? ': ' . $level['reasons'][0] : '.')];
            }
        }

        return $out;
    }

    /** Unit prices more than 20% from their item median, with no float arithmetic. */
    public function unusualPrices(Rfq $rfq): array
    {
        // Values in different currencies cannot share a median until an exchange rate is chosen.
        $quotes = $rfq->liveQuotes()->where('currency', $rfq->currency)->with(['supplier', 'items'])->get(); $out = [];
        foreach ($rfq->items as $item) {
            $lines = $quotes->map(fn ($q) => [$q, $q->items->firstWhere('rfq_item_id', $item->id)])->filter(fn ($x) => $x[1]?->unit_price_cents !== null)->sortBy(fn ($x) => $x[1]->unit_price_cents)->values();
            if ($lines->count() < 3) continue;
            $median = $lines[intdiv($lines->count(), 2)][1]->unit_price_cents;
            foreach ($lines as [$quote, $line]) { $delta = $line->unit_price_cents - $median; if (abs($delta) * 100 > $median * 20) $out[] = ['supplier' => $quote->supplier->name, 'item' => $item->name, 'price' => $line->unit_price_cents, 'median' => $median, 'difference' => intdiv($delta * 100, $median), 'check' => $delta > 0 ? 'Room to negotiate' : 'Possible mistake or missing scope']; }
        }
        return $out;
    }

    /** Active suppliers for a category, best first, each with the reasons for its place. */
    public function suggestSuppliers(int $categoryId): array
    {
        return Supplier::where('status', 'active')->where('category_id', $categoryId)->withCount(['invitations', 'purchaseOrders', 'quotes as quoted' => fn ($q) => $q->whereIn('status', ['submitted', 'won', 'lost'])])->with('documents', 'scorecards', 'actions')->get()
            ->map(function (Supplier $s) {
                $risk = app(SupplierInsightService::class)->risk($s);
                $resp = $s->invitations_count ? min(100, intdiv($s->quoted * 100, $s->invitations_count)) : null;
                $points = $s->rating_tenths * 2 + ($resp ?? 50) / 2 + min(20, $s->purchase_orders_count * 5) - $risk['points'];
                $why = array_filter(['Rated ' . $s->rating() . ' of 5', $resp === null ? 'Never invited before' : "Answers {$resp}% of invitations", $s->purchase_orders_count ? "{$s->purchase_orders_count} order(s) won" : null, ucfirst($risk['level']) . ' risk']);

                return ['supplier' => $s, 'points' => (int) round($points), 'why' => array_values($why), 'risk' => $risk['level']];
            })->sortByDesc('points')->values()->all();
    }
}
