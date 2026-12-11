<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\FieldAssessment;
use App\Models\Invoice;
use App\Models\MarketOrder;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Models\Rfq;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Translator;
use Illuminate\Http\Request;

/**
 * Questions a person can ask about what is in front of them: the page they are on, or a piece of text they selected.
 * Built from the page's own labels (the statuses of a list, the fields of a record) and the names on the site, so they
 * fit any company's data. Only what the person's role can open is offered; each question is one Ask answers itself.
 */
class AskSuggest
{
    /** A record page: route => [AskFacts kind, model, module, stats entity]. */
    private const RECORD = [
        'orders.show' => ['order', PurchaseOrder::class, 'orders', 'order'],
        'invoices.show' => ['invoice', Invoice::class, 'invoices', 'invoice'],
        'requisitions.show' => ['requisition', Requisition::class, 'requisitions', 'requisition'],
        'rfqs.show' => ['rfq', Rfq::class, 'rfqs', 'rfq'],
        'contracts.show' => ['contract', Contract::class, 'contracts', 'contract'],
        'market.orders.show' => ['market', MarketOrder::class, 'marketplace', 'market'],
        'assessments.show' => ['FA', FieldAssessment::class, 'field', 'assessment'],
    ];

    /** A list page: route => stats entity. */
    private const LIST = ['orders.index' => 'order', 'invoices.index' => 'invoice', 'requisitions.index' => 'requisition', 'rfqs.index' => 'rfq',
        'contracts.index' => 'contract', 'market.orders.index' => 'market', 'assessments.index' => 'assessment'];

    /** Stats entity => [model, module, the records in each language: English plural, Azerbaijani after "neçə", Russian after "сколько"]. */
    private const THINGS = [
        'order' => [PurchaseOrder::class, 'orders', ['orders', 'sifariş', 'заказов']],
        'invoice' => [Invoice::class, 'invoices', ['invoices', 'hesab-faktura', 'счетов']],
        'requisition' => [Requisition::class, 'requisitions', ['requisitions', 'tələbnamə', 'заявок']],
        'rfq' => [Rfq::class, 'rfqs', ['requests for quotation', 'sorğu', 'запросов']],
        'contract' => [Contract::class, 'contracts', ['contracts', 'müqavilə', 'договоров']],
        'market' => [MarketOrder::class, 'marketplace', ['marketplace orders', 'bazar sifarişi', 'заказов маркетплейса']],
        'assessment' => [FieldAssessment::class, 'field', ['field assessments', 'sahə yoxlaması', 'выездных проверок']],
    ];

    /** Whose records each entity counts by person (as AskStats::OWNER). */
    private const OWNED = ['order', 'rfq', 'contract', 'requisition', 'market', 'assessment'];

    /** The question words of each kind of fact, put after the record and its label: "PO-1 — Delivered: when?". */
    private const CUE = [
        'person' => ['who', 'kim', 'кто'],
        'date' => ['when', 'nə vaxt', 'когда'],
        'days' => ['how many days', 'neçə gün', 'сколько дней'],
        'count' => ['how many', 'neçə', 'сколько'],
        'money' => ['how much', 'nə qədər', 'сколько'],
    ];

    private const T = [
        'How many :things are “:status”?' => ['az' => '“:status” statusunda neçə :things var?', 'ru' => 'Сколько :things в статусе «:status»?'],
        'How many :things this month?' => ['az' => 'Bu ay neçə :things var?', 'ru' => 'Сколько :things в этом месяце?'],
        'How many :things does :person have?' => ['az' => ':person üzrə neçə :things var?', 'ru' => 'Сколько :things у :person?'],
        'How many :things with :supplier?' => ['az' => ':supplier ilə neçə :things var?', 'ru' => 'Сколько :things с :supplier?'],
        'How much did we spend with :supplier this year?' => ['az' => 'Bu il :supplier ilə nə qədər xərcləmişik?', 'ru' => 'Сколько мы потратили с :supplier в этом году?'],
        'What does “:text” mean?' => ['az' => '“:text” nə deməkdir?', 'ru' => 'Что значит «:text»?'],
        'Where is :number?' => ['az' => ':number haradadır?', 'ru' => 'Где :number?'],
        'What you can ask about “:text”' => ['az' => '“:text” haqqında nə soruşa bilərsiniz', 'ru' => 'Что можно спросить о «:text»'],
        'Pick a question, or type your own.' => ['az' => 'Sualı seçin və ya özünüz yazın.', 'ru' => 'Выберите вопрос или напишите свой.'],
        'You can also ask' => ['az' => 'Bunu da soruşa bilərsiniz', 'ru' => 'Можно также спросить'],
        'Nothing to suggest for this text. Ask in your own words.' => ['az' => 'Bu mətn üçün təklif yoxdur. Öz sözlərinizlə soruşun.', 'ru' => 'Для этого текста подсказок нет. Спросите своими словами.'],
    ];

    private string $lang = 'en';

    /**
     * Questions about the page at $path: about the record it shows, or about the list it shows.
     *
     * @return array<int, array{0: string, 1: string}> [chip label, question]
     */
    public function forPage(User $user, string $path, string $lang): array
    {
        $this->lang = $lang;
        $route = $this->route($path);
        if (! $route) {
            return [];
        }
        $name = (string) $route->getName();
        if (isset(self::RECORD[$name]) && ($number = $route->parameter('number'))) {
            return $this->record($user, $name, (string) $number);
        }
        if (isset(self::LIST[$name])) {
            return $this->list($user, self::LIST[$name]);
        }

        return [];
    }

    /**
     * Questions about a text the person selected on a page: a document number, a status, a person, a supplier, or a term.
     *
     * @return array{title: string, asks: array<int, array{0: string, 1: string}>}
     */
    public function forText(User $user, string $text, string $path, string $lang): array
    {
        $this->lang = $lang;
        $text = trim((string) preg_replace('~\s+~u', ' ', $text), " \t\n\"'“”«».,:;");
        $text = mb_substr($text, 0, 120);
        $asks = [];
        // A document number: where it is, and what its page holds when this person can open it.
        if (preg_match('~^[A-Z]{2,4}-[A-Z0-9]+(?:-[A-Z0-9]+)*$~', $text)) {
            $where = $this->t('Where is :number?', [':number' => $text]);
            $asks = [[$where, $where]];
            foreach (self::RECORD as $route => [$kind, $model, $module]) {
                if ($user->allowed($module) && $model::visibleTo($user)->where('number', $text)->exists()) {
                    $asks = [...$asks, ...$this->record($user, $route, $text)];
                    break;
                }
            }
        }
        $plain = AskService::plain($text);
        // A status as a list shows it: what it means, and how many are in it.
        if (! $asks) {
            foreach (self::THINGS as $entity => [$model, $module]) {
                if (! $user->allowed($module)) {
                    continue;
                }
                foreach ($model::STATUSES as $label) {
                    // As any of the three languages writes it; asked in the person's own.
                    if (in_array($plain, [AskService::plain($label), AskService::plain(Translator::text($label, 'az')), AskService::plain(Translator::text($label, 'ru'))], true)) {
                        $status = $lang === 'en' ? $label : Translator::text($label, $lang);
                        $asks[] = [$this->t('What does “:text” mean?', [':text' => $status]), $this->t('What does “:text” mean?', [':text' => $status])];
                        $q = $this->t('How many :things are “:status”?', [':things' => $this->things($entity), ':status' => $status]);
                        $asks[] = [$q, $q];
                        break;
                    }
                }
            }
        }
        // A person on the site: the records they made, of the kinds this person sees records of (the buying side, and a
        // store for its marketplace orders); those they have any of first.
        if (! $asks && mb_strlen($text) >= 5 && ($user->isSourcing() || in_array($user->role, ['seller', 'market_worker'], true))
            && ($person = User::query()->get(['id', 'name'])->first(fn ($u) => AskService::plain((string) $u->name) === $plain))) {
            $kinds = array_values(array_filter(self::OWNED, fn ($e) => $user->allowed(self::THINGS[$e][1]) && ($user->isSourcing() || $e === 'market')));
            $col = ['order' => 'buyer_id', 'rfq' => 'buyer_id', 'contract' => 'owner_id', 'requisition' => 'requester_id', 'market' => 'buyer_id', 'assessment' => 'assigned_to'];
            $made = array_values(array_filter($kinds, fn ($e) => self::THINGS[$e][0]::visibleTo($user)->where($col[$e], $person->id)->exists()));
            foreach ($made ?: array_slice($kinds, 0, 1) as $entity) {
                $q = $this->t('How many :things does :person have?', [':things' => $this->things($entity), ':person' => $person->name]);
                $asks[] = [$q, $q];
            }
        }
        // A supplier, for the buying side: its orders, and what was spent with it.
        // The name as written, or a part of it of one word or more ("ЭлектроЩит-Баку" of "ООО «ЭлектроЩит-Баку»"), when only one supplier has it.
        $alike = ! $asks && $user->isSourcing() && mb_strlen($text) >= 4
            ? Supplier::query()->get(['id', 'name'])->filter(fn ($s) => str_contains(AskService::plain((string) $s->name), $plain))->values() : collect();
        $supplier = $alike->first(fn ($s) => AskService::plain((string) $s->name) === $plain) ?? ($alike->count() === 1 ? $alike->first() : null);
        if ($supplier) {
            foreach (['order', 'invoice', 'contract'] as $entity) {
                if ($user->allowed(self::THINGS[$entity][1])) {
                    $q = $this->t('How many :things with :supplier?', [':things' => $this->things($entity), ':supplier' => $supplier->name]);
                    $asks[] = [$q, $q];
                }
            }
            if ($user->allowed('spend')) {
                $q = $this->t('How much did we spend with :supplier this year?', [':supplier' => $supplier->name]);
                $asks[] = [$q, $q];
            }
        }
        // Any other words: what they mean, as the handbook explains them.
        // (Not a person's name: what a name "means" is no question.)
        if (! $asks && mb_strlen($text) >= 2 && preg_match('~\pL~u', $text) && count(AskService::words($text)) <= 6
            && ! User::query()->get(['name'])->contains(fn ($u) => AskService::plain((string) $u->name) === $plain)) {
            $q = $this->t('What does “:text” mean?', [':text' => $text]);
            $asks[] = [$q, $q];
        }

        return ['title' => $this->t('What you can ask about “:text”', [':text' => mb_strimwidth($text, 0, 60, '…')]), 'asks' => array_slice($asks, 0, 8)];
    }

    /** The heading said over page questions, and the line said when there are none. */
    public function say(string $text, string $lang): string
    {
        $this->lang = $lang;

        return $this->t($text);
    }

    /** @return array<int, array{0: string, 1: string}> */
    private function record(User $user, string $route, string $number): array
    {
        [$kind, $model, $module] = self::RECORD[$route];
        if (! $user->allowed($module) || ! $model::visibleTo($user)->where('number', $number)->exists()) {
            return [];
        }
        $out = [];
        foreach (app(AskFacts::class)->offer($user, $kind, $this->lang) as [$key, $label, $type]) {
            $cue = self::CUE[$type][$this->index()] ?? null;
            $out[] = [$label, $number.' — '.$label.($cue ? ': '.$cue : '').'?'];
        }

        return array_slice($out, 0, 10);
    }

    /** @return array<int, array{0: string, 1: string}> */
    private function list(User $user, string $entity): array
    {
        [$model, $module] = self::THINGS[$entity];
        if (! $user->allowed($module)) {
            return [];
        }
        $out = [];
        // The statuses this person has records in, the most used first.
        $counts = $model::visibleTo($user)->reorder()->selectRaw('status, count(*) as c')->groupBy('status')->orderByDesc('c')->pluck('c', 'status');
        foreach ($counts->keys()->take(3) as $status) {
            if (isset($model::STATUSES[$status])) {
                $label = $this->lang === 'en' ? $model::STATUSES[$status] : Translator::text($model::STATUSES[$status], $this->lang);
                $q = $this->t('How many :things are “:status”?', [':things' => $this->things($entity), ':status' => $label]);
                $out[] = [$q, $q];
            }
        }
        $q = $this->t('How many :things this month?', [':things' => $this->things($entity)]);
        $out[] = [$q, $q];

        return $out;
    }

    private function things(string $entity): string
    {
        return self::THINGS[$entity][2][$this->index()];
    }

    private function index(): int
    {
        return ['en' => 0, 'az' => 1, 'ru' => 2][$this->lang] ?? 0;
    }

    private function route(string $path): ?\Illuminate\Routing\Route
    {
        try {
            return app('router')->getRoutes()->match(Request::create('/'.ltrim(parse_url($path, PHP_URL_PATH) ?: '/', '/'), 'GET'));
        } catch (\Throwable) {
            // An address that is not a page of the application.
            return null;
        }
    }

    private function t(string $text, array $values = []): string
    {
        return strtr($this->lang === 'en' ? $text : (self::T[$text][$this->lang] ?? Translator::text($text, $this->lang)), $values);
    }
}
