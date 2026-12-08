<?php

namespace Tests\Feature;

use App\Livewire\Ask;
use App\Models\Invoice;
use App\Models\Supplier;
use App\Services\AskService;
use App\Services\AwardService;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

/** Ask 48Source answers from live records: read-only, and only what the person asking may see. */
class AskDataTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        AskService::forget();
    }

    /** A buyer with one late order, one overdue invoice and two quotations. */
    private function world(): array
    {
        $buyer = $this->buyer();
        $win = $this->supplierUser();
        $lose = $this->supplierUser();
        Supplier::whereKey($win->supplier_id)->update(['name' => 'Caspian Steel Works LLC']);
        Supplier::whereKey($lose->supplier_id)->update(['name' => 'Baku Cable Factory']);
        $rfq = $this->openRfq($buyer, [$win, $lose]);
        $q = $this->quote($rfq, $win, ['100', '200']);
        $this->quote($rfq, $lose, ['120', '240']);
        Auth::setUser($buyer);
        $po = app(AwardService::class)->award($this->closeRfq($rfq), $q, $buyer);
        $po->forceFill(['status' => 'issued', 'issued_at' => now()->subDays(20), 'expected_at' => now()->subDays(5)])->save();
        $invoice = (new Invoice)->forceFill(['number' => 'INV-T-0001', 'supplier_ref' => 'S-77', 'purchase_order_id' => $po->id, 'supplier_id' => $po->supplier_id, 'submitted_by' => $win->id, 'status' => 'approved', 'currency' => $po->currency, 'total_cents' => 150000, 'issued_on' => now()->subDays(40)->toDateString(), 'due_on' => now()->subDays(10)->toDateString()]);
        $invoice->save();

        return [$buyer, $win, $lose, $po->fresh(), $rfq->fresh(), $invoice];
    }

    public function test_it_answers_with_figures_from_the_records(): void
    {
        [$buyer, , , $po, $rfq, $invoice] = $this->world();
        $ask = app(AskService::class);

        $a = $ask->answer($buyer, 'Which orders are late?');
        $this->assertSame('data', $a['kind']);
        $this->assertSame($po->number, $a['table']['rows'][0][0][0]);
        $this->assertSame('Caspian Steel Works LLC', $a['table']['rows'][0][1]);
        $this->assertSame('5', $a['table']['rows'][0][3]);

        $a = $ask->answer($buyer, 'overdue invoices');
        $this->assertSame($invoice->number, $a['table']['rows'][0][0][0]);
        $this->assertSame('10', $a['table']['rows'][0][3]);
        $this->assertStringContainsString('1,500.00', $a['facts'][1][1]);
        $this->assertSame('invoices', $ask->answer($buyer, 'How much do we owe Caspian Steel?')['topic']);
        $this->assertSame([], $ask->answer($buyer, 'How much do we owe Baku Cable Factory?')['facts']);

        $a = $ask->answer($buyer, 'How much did we spend this year?');
        $this->assertSame('spend', $a['topic']);
        $this->assertStringContainsString(\App\Support\Money::format($po->total_cents, $po->currency), $a['facts'][0][1]);
        $this->assertSame('Caspian Steel Works LLC', $a['table']['rows'][0][0]);
        $this->assertSame('100%', $a['table']['rows'][0][3]);
        $this->assertSame([], $ask->answer($buyer, 'spend in 2019')['facts']);

        $a = $ask->answer($buyer, 'Compare the quotes for '.$rfq->number);
        $this->assertSame('quotes', $a['topic']);
        $this->assertCount(2, $a['table']['rows']);
        $this->assertSame('Caspian Steel Works LLC', $a['table']['rows'][0][0]);

        $a = $ask->answer($buyer, 'Tell me about Caspian Steel');
        $this->assertSame('card', $a['topic']);
        $facts = collect($a['facts'])->keyBy(0);
        $this->assertSame('1', $facts['Open orders'][1]);
        $this->assertSame('Late: 1', $facts['Open orders'][2]);
        $this->assertSame('1', $facts['Invoices not paid yet'][1]);

        $item = $po->items()->first();
        $a = $ask->answer($buyer, 'What did we pay for '.mb_strtolower($item->name).'?');
        $this->assertSame('prices', $a['topic']);
        $this->assertContains(\App\Support\Money::format($item->unit_price_cents, $po->currency), array_column($a['table']['rows'], 5));

        // A document number now comes with its figures.
        $a = $ask->answer($buyer, $po->number);
        $this->assertSame('record', $a['kind']);
        $this->assertSame('Caspian Steel Works LLC', collect($a['facts'])->keyBy(0)['Supplier'][1]);
    }

    /** Figures follow the calendar as the pages do, include tax, and round a change honestly. */
    public function test_figures_follow_the_calendar_and_round_honestly(): void
    {
        [$buyer, , , $po, , $invoice] = $this->world();
        $ask = app(AskService::class);

        // An order due today is not late yet, and it is expected this week.
        // Stored as a plain date, as the records of the running system are.
        \Illuminate\Support\Facades\DB::table('purchase_orders')->where('id', $po->id)->update(['expected_at' => now()->toDateString()]);
        $this->assertSame([], $ask->answer($buyer, 'Which orders are late?')['facts']);
        $a = $ask->answer($buyer, 'Orders arriving this week');
        $this->assertSame($po->number, $a['table']['rows'][0][0][0]);
        $this->assertNotSame('Late: 1', collect($ask->answer($buyer, 'Tell me about Caspian Steel')['facts'])->keyBy(0)['Open orders'][2] ?? '');

        // What is to be paid includes the tax, as the invoice page shows it.
        $invoice->forceFill(['total_cents' => 150000, 'tax_cents' => 27000, 'due_on' => now()->toDateString()])->save();
        $a = $ask->answer($buyer, 'Which invoices are not paid yet?');
        $this->assertStringContainsString('1,770.00', collect($a['facts'])->keyBy(0)['To pay'][1]);
        $this->assertSame('0', collect($a['facts'])->keyBy(0)['Overdue'][1]);

        // The change against the same stretch of last year: rounded, never "-0%".
        $before = $po->replicate()->forceFill(['number' => 'PO-T-PREV']);
        $before->total_cents = (int) round($po->total_cents / 1.2349);
        $before->created_at = now()->subYear()->startOfYear()->addDay();
        $before->save();
        $want = (int) round(($po->total_cents - $before->total_cents) * 100 / $before->total_cents);
        $a = $ask->answer($buyer, 'How much did we spend this year?');
        $this->assertStringStartsWith('+'.$want.'%', collect($a['facts'])->keyBy(0)['Against the period before'][1]);
        $before->forceFill(['total_cents' => $po->total_cents + 1])->save();
        $this->assertStringStartsWith('0%', collect($ask->answer($buyer, 'How much did we spend this year?')['facts'])->keyBy(0)['Against the period before'][1]);
    }

    public function test_budgets_count_orders_of_the_categories_below_and_shares_round_like_the_spend_page(): void
    {
        [$buyer, , $lose, $po, $rfq] = $this->world();
        $ask = app(AskService::class);
        // The budget is set on the parent category; the order is booked on the category below it.
        $parent = \App\Models\Category::create(['name' => 'Construction materials', 'slug' => 'construction-materials-t']);
        $child = \App\Models\Category::create(['name' => 'Rebar & structural steel', 'slug' => 'rebar-t', 'parent_id' => $parent->id]);
        \App\Models\Rfq::whereKey($rfq->id)->update(['category_id' => $child->id]);
        app(\App\Services\ReportService::class)->setBudget((int) now()->format('Y'), $parent->id, $po->total_cents * 2);
        $row = app(\App\Services\ReportService::class)->budgets($buyer, (int) now()->format('Y'))->firstWhere('name', 'Construction materials');
        $this->assertSame([$po->total_cents, 50], [$row['used'], $row['pct']]);
        $a = $ask->answer($buyer, 'Budgets this year');
        $this->assertSame(\App\Support\Money::format($po->total_cents, $po->currency), collect($a['facts'])->keyBy(0)['Used'][1]);

        // 71.17% and 28.83%: shown as 71% and 29%, as the spend page rounds them.
        $po->forceFill(['total_cents' => 8763810, 'created_at' => now()])->save();
        $other = $po->replicate()->forceFill(['number' => 'PO-T-OTHER', 'supplier_id' => $lose->supplier_id, 'total_cents' => 3550120]);
        $other->save();
        $a = $ask->answer($buyer, 'Spend by supplier this year');
        $this->assertSame(['71%', '29%'], array_column($a['table']['rows'], 3));
        $this->assertSame(71, \App\Services\AskData::share(8763810, 12313930));

        // "This month compared with last month" is about this month, compared with the same days of last month.
        $a = $ask->answer($buyer, 'How much have we spent this month compared with last month?');
        $this->assertStringEndsWith(__('this month'), $a['title']);
    }

    public function test_figure_answers_open_with_a_sentence_from_the_templates_and_never_with_a_gap(): void
    {
        [$buyer, , , $po] = $this->world();
        $ask = app(AskService::class);
        $late = $ask->answer($buyer, 'Which orders are late?');
        $this->assertSame('1 order is late, worth '.\App\Support\Money::format($po->total_cents, $po->currency).'. The longest is 5 days late.', $late['text'][0]);
        $unpaid = $ask->answer($buyer, 'Which invoices are not paid yet?');
        $this->assertStringContainsString('1 invoice is not paid yet', $unpaid['text'][0]);
        $this->assertStringContainsString('and 1 is overdue', $unpaid['text'][0]);
        $ru = $ask->answer($buyer, 'Какие заказы опаздывают?');
        $this->assertStringStartsWith('1 заказ опаздывает', $ru['text'][0]);
        $this->assertStringContainsString('5 дней', $ru['text'][0]);

        // Russian agreement, and a wording that needs a slot nobody gave is never used.
        $this->assertSame(['заказ', 'заказа', 'заказов', 'заказ', 'заказов'], array_map(fn ($n) => \App\Support\AskTemplates::plural($n, ['заказ', 'заказа', 'заказов'], 'ru'), [1, 3, 5, 21, 12]));
        $this->assertNull(\App\Support\AskTemplates::fill('orders.late', 'en', ['n' => 2, 'value' => '₼1.00']));
        $none = \App\Support\AskTemplates::fill('invoices.unpaid', 'en', ['n' => 2, 'to_pay' => '₼1.00', 'none_overdue' => '']);
        $this->assertSame('2 invoices are not paid yet, ₼1.00 in total. None is overdue.', $none);
        $this->assertStringNotContainsString('{', (string) \App\Support\AskTemplates::fill('invoices.unpaid', 'az', ['n' => 2, 'to_pay' => '₼1.00', 'overdue' => 1]));
    }

    public function test_the_handbook_still_answers_how_to_questions(): void
    {
        [$buyer] = $this->world();
        $ask = app(AskService::class);
        foreach (['How do I pay an invoice?', 'How do I create a contract?', 'What is a credit note?', 'Как утвердить счёт?', 'Hesab-fakturanı necə təsdiqləyim?'] as $q) {
            $this->assertNotSame('data', $ask->answer($buyer, $q)['kind'], $q);
        }
    }

    public function test_a_person_only_gets_what_the_pages_would_show(): void
    {
        [$buyer, $win, $lose, $po, $rfq] = $this->world();
        $ask = app(AskService::class);

        // Another buyer has no orders, and cannot open the request of the first.
        $other = $this->buyer();
        $this->assertSame([], $ask->answer($other, 'late orders')['facts']);
        $this->assertSame([], $ask->answer($other, 'overdue invoices')['facts']);
        $this->assertNotSame('data', $ask->answer($other, 'compare quotes for '.$rfq->number)['kind']);
        $this->assertSame([], $ask->answer($other, 'what did we pay for '.mb_strtolower($po->items()->first()->name))['facts']);

        // A supplier sees its own order and invoice, never spend, other suppliers or quotations.
        $a = $ask->answer($win, 'late orders');
        $this->assertSame($po->number, $a['table']['rows'][0][0][0]);
        $this->assertNotContains('Supplier', $a['table']['head']);
        $this->assertSame('To be paid to you', $ask->answer($win, 'unpaid invoices')['facts'][1][0]);
        $this->assertSame([], $ask->answer($lose, 'late orders')['facts']);
        $this->assertSame([], $ask->answer($lose, 'unpaid invoices')['facts']);
        foreach (['how much did we spend this year', 'budgets', 'top suppliers', 'tell me about Baku Cable Factory', 'compare quotes for '.$rfq->number] as $q) {
            $this->assertNotSame('data', $ask->answer($win, $q)['kind'], $q);
        }

        // Sealed bids stay sealed in the chat too.
        $rfq->forceFill(['status' => 'open', 'sealed' => true, 'deadline_at' => now()->addDay()])->save();
        $a = $ask->answer($buyer, 'compare quotes for '.$rfq->number);
        $this->assertSame('quotes', $a['topic']);
        $this->assertNull($a['table']);
    }

    public function test_it_understands_three_languages_and_its_own_suggestions(): void
    {
        [$buyer] = $this->world();
        $ask = app(AskService::class);
        $cases = [
            'invoices' => ['overdue invoices', 'gecikmiş hesab-fakturalar', 'просроченные счета', 'how much do we owe', 'nə qədər borcumuz var', 'сколько мы должны'],
            'orders' => ['late orders', 'gecikən sifarişlər', 'просроченные заказы', 'what arrives this week', 'bu həftə gözlənilən sifarişlər', 'какие заказы ожидаются на этой неделе'],
            'spend' => ['how much did we spend this month', 'bu ay nə qədər xərcləmişik', 'сколько мы потратили в этом месяце', 'top suppliers', 'ən böyük təchizatçılar', 'крупнейшие поставщики'],
            'budgets' => ['budgets', 'büdcələr', 'бюджеты'],
            'contracts' => ['contracts ending in 90 days', '90 gün ərzində bitən müqavilələr', 'договоры, истекающие за 90 дней', 'how much of each contract is used', 'müqavilələrdən nə qədər qalıb', 'сколько осталось по договорам'],
        ];
        foreach ($cases as $tool => $questions) {
            foreach ($questions as $q) {
                $a = $ask->answer($buyer, $q);
                // Top suppliers by spend is a ranking: kind "rank" since Step 4, still from the spend report.
                $kind = in_array($q, ['top suppliers', 'ən böyük təchizatçılar', 'крупнейшие поставщики'], true) ? 'rank' : 'data';
                $this->assertSame([$kind, $tool], [$a['kind'], $a['topic']], $q);
            }
        }
        $this->assertSame(90, $ask->answer($buyer, '90 gün ərzində bitən müqavilələr')['ctx']['args']['days']);
        $this->assertSame('last_month', $ask->answer($buyer, 'расходы за прошлый месяц')['ctx']['args']['period']);

        // Every suggestion the helper offers must be a question it can answer, in each language.
        foreach (['en', 'az', 'ru'] as $lang) {
            $buyer->forceFill(['locale' => $lang])->save();
            $seen = [];
            $queue = $ask->starters($buyer, ['more' => []], $lang)['more'];
            while ($queue && count($seen) < 40) {
                $q = array_shift($queue);
                if (isset($seen[$q])) {
                    continue;
                }
                $seen[$q] = true;
                $a = $ask->answer($buyer, $q);
                if ($a['kind'] === 'data') {
                    $this->assertSame($lang, $a['lang'], $q);
                    $queue = array_merge($queue, $a['more']);
                }
            }
            foreach (['Overdue invoices', 'Late orders', 'Spend this month', 'Contracts that end soon', 'Spend by category', 'Budgets this year', 'Orders expected this week', 'How much of each contract is used', 'Invoices not paid yet', 'Spend last month', 'Spend this year'] as $chip) {
                $said = $lang === 'en' ? $chip : \App\Support\Translator::text($chip, $lang);
                if ($lang !== 'en') {
                    $this->assertNotSame($chip, $said, 'Not translated: '.$chip);
                }
                // Spend by category (and by supplier) is a ranking: kind "rank" since Step 4, still from the spend report.
                $this->assertContains($ask->answer($buyer, $said)['kind'], $chip === 'Spend by category' ? ['rank'] : ['data'], $said);
            }
        }
    }

    public function test_a_short_follow_up_continues_the_answer_before(): void
    {
        [$buyer] = $this->world();
        Livewire::actingAs($buyer)->test(Ask::class)->set('question', 'How much did we spend this year?')->call('send')->assertSee('Committed spend')->assertSee('Caspian Steel Works LLC')
            ->set('question', 'and last year?')->call('send')->assertSee('Committed spend - last year')
            ->set('question', 'and for Caspian Steel?')->call('send')->assertSee('Spend with Caspian Steel Works LLC - last year');
    }
}
