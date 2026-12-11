<?php

namespace App\Services;

use App\Models\AssistantMessage;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\MarketOrder;
use App\Models\PurchaseOrder;
use App\Models\Quote;
use App\Models\Requisition;
use App\Models\Rfq;
use App\Models\Supplier;
use App\Models\User;
use App\Support\AskVocabulary;
use App\Support\Money;
use App\Support\Translator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * Exact figures about the records a person can see: how many, how much in total, the average, the biggest and the
 * smallest, by status, in a period, and the days to or past a date of one record.
 *
 * A question is read into a small structure: what is counted (orders, invoices, requests…), which of them (a status,
 * "not delivered yet", "overdue", "mine", "not counting the cancelled ones"), when (a period and the date it applies
 * to), and what is wanted (count, total, average, biggest, smallest, days). The figures come from the same visibility
 * rules as the pages, and nothing is changed. A follow-up that names only another period or status ("and last month?",
 * "bəs ləğv olunanlar?") reads the structure of the figures before it with that change.
 *
 * Null when the question is not one of these: the other parts of the assistant answer it.
 */
class AskStats
{
    /** What may be counted: model, module, label, word beginnings, amount column, page of one record, list page. */
    private const ENTITIES = [
        'market' => [MarketOrder::class, 'marketplace', 'Marketplace order', ['market', 'bazar', 'маркет'], 'total_cents', 'market.orders.show', 'market.orders.index'],
        'quote' => [Quote::class, 'quotes', 'Quotation', ['quot', 'offer', '=bid', '=bids', 'teklif', 'kommersiya', 'предлож', 'котиров', 'kotirov', 'predloz'], 'total_cents', null, null],
        'rfq' => [Rfq::class, 'rfqs', 'Request for quotation', ['rfq', 'tender', 'sorgu', 'zapros', 'запрос', 'тендер', 'request'], 'budget_cents', 'rfqs.show', 'rfqs.index'],
        'requisition' => [Requisition::class, 'requisitions', 'Requisition', ['requisit', 'teleb', 'zayavk', 'заявк', 'заявок'], 'total_cents', 'requisitions.show', 'requisitions.index'],
        'order' => [PurchaseOrder::class, 'orders', 'Purchase order', ['order', '=po', '=pos', 'sifaris', 'zakaz', 'заказ', 'catdirilmalar', 'deliveries'], 'total_cents', 'orders.show', 'orders.index'],
        'invoice' => [Invoice::class, 'invoices', 'Invoice', ['invoic', '=bill', '=bills', 'faktur', 'qaime', 'счет', 'schet', 'scot', 'scet', 'инвойс', 'фактур'], 'total_cents', 'invoices.show', 'invoices.index'],
        'contract' => [Contract::class, 'contracts', 'Contract', ['contract', 'agreement', 'muqavile', 'dogovor', 'договор', 'контракт'], 'ceiling_cents', 'contracts.show', 'contracts.index'],
        'credit' => [\App\Models\CreditNote::class, 'invoices', 'Credit note', ['credit note', 'kredit not', 'кредит нот', 'кредитн', 'kreditn', 'credit'], 'total_cents', null, null],
        'payrun' => [\App\Models\PaymentRun::class, 'invoices', 'Payment run', ['payment run', 'payrun', 'pay run', 'odenis paket', 'odenis partiya', 'odenis run', 'платежн', 'пакет платеж'], 'total_cents', null, 'payruns.index'],
        'assessment' => [\App\Models\FieldAssessment::class, 'field', 'Field assessment', ['assessment', 'yoxlama', '=проверок', '=проверки', 'field check', 'sahe yoxla', 'sahe yoxlama', 'yerinde yoxla', '=checks', 'my checks', 'inspection', 'site visit', 'audit', 'проверк', 'выездн', 'инспекц'], null, 'assessments.show', 'assessments.index'],
        'supplier' => [Supplier::class, 'suppliers', 'Supplier', ['supplier', 'vendor', 'techizatci', 'tedarukcu', 'postavs', 'поставщик'], null, 'suppliers.show', 'suppliers.index'],
    ];

    /** Several words that name one thing, read as that thing before the rest ("təklif sorğusu" is a request, not a quote). */
    private const PHRASES = [
        // Slips of typing: "acik" for "açıq"; Russian typed in Latin letters ("skolko scetov oplacheno").
        '~ acik(\w*) ~u' => ' aciq$1 ',
        '~ skolko ~u' => ' сколько ',
        '~ (?:s4et|scet|schet|sch[eyo]t|скет|щет|шет)\w* ~u' => ' счетов ',
        '~ oplach\w* ~u' => ' оплачено ',
        '~ zakaz\w* ~u' => ' заказов ',
        '~ postav(?:sh|sch|s)ik\w* ~u' => ' поставщиков ',
        '~ dogovor\w* ~u' => ' договоров ',
        '~ v avguste ~u' => ' в августе ',
        '~ (?:request(?:s)? for (?:quotation|quote|proposal)s?|teklif sorgu\w*|запрос\w* (?:котировок|предложений|цен)) ~u' => ' rfq ',
        '~ (?:purchase requests?|satinalma teleb\w*|заявк\w* на закупку) ~u' => ' requisition ',
        '~ (?:purchase orders?|satinalma sifaris\w*|заказ\w* на закупку|заказ\w* поставщик\w*) ~u' => ' order ',
        '~ (?:hesab faktura\w*|счет\w* фактур\w*) ~u' => ' invoice ',
        '~ (?:kommersiya teklif\w*) ~u' => ' quote ',
    ];

    /** Groups of records that are not one status, by record type: pattern => [label, how]. */
    private const GROUPS = [
        'order' => [
            // "Delivered late", "gecikmə ilə çatdırılıb", "доставлены с опозданием": delivered after the expected date.
            '~ (?:delivered (?:too )?late|arrived late|late deliver(?:y|ies)|delivered after (?:the |its |their )?expected(?: date)?|gecikme ile (?:catdiril|gel)\w*|gecikerek (?:catdiril|gel)\w*|gec (?:catdiril|gel)\w*|gecikmeyle \w*|(?:доставлен|привезен|пришл|поставлен)\w* (?:с опозданием|с задержкой|позже срока|позже)|с опозданием (?:доставлен|привезен|пришл|поставлен)\w*) ~u' => ['delivered late', 'latedelivered'],
            // "Delivered on time", "vaxtında çatdırılıb", "доставлены вовремя": delivered by the expected date.
            '~ (?:delivered on time|arrived on time|on-time deliver(?:y|ies)|delivered in time|vaxtinda (?:catdiril|gel)\w*|(?:доставлен|привезен|пришл|поставлен)\w* (?:вовремя|в срок)|(?:вовремя|в срок) (?:доставлен|привезен|пришл|поставлен)\w*) ~u' => ['delivered on time', 'ontimedelivered'],
            '~ (?:open|aciq\w*|открыт\w*|незаверш\w*|in progress|in the works|being worked on|being handled|under way|underway|в работе|в процессе|icrada\w*|icra olunan|icra edilen|isde olan) ~u' => ['open', 'moving'],
            // "orders already paid (by invoice)", "fakturası ödənilmiş sifarişlər", "оплачены по счетам": an order is paid through its invoice.
            '~ (?:paid|odenil\w*|odenmis\w*|odenib|оплачен\w*|оплатил\w*) ~u' => ['invoice paid', 'invoicepaid'],
            '~ (?:not (?:yet )?(?:been )?invoiced|(?:hasn t|haven t|has not|have not) (?:yet )?been invoiced|no invoice|without (?:an )?invoice|(?:faktur|qaime|hesab)\w* (?:hele )?(?:gelmeyen|gelmeyib|yoxdur|olmayan)|fakturasiz\w*|qaimesiz\w*|hesabsiz\w*|fakturalanma\w*|fakturalanmay\w*|faktura kesilme\w*|faktura verilme\w*|uninvoiced|без сч[её]т\w*|не выставлен\w*|невыставлен\w*|не фактурирован\w*|сч[её]т\w* (?:ещ[её] )?не (?:выставлен|пришел|получен)\w*) ~u' => ['not invoiced yet', 'uninvoiced'],
            '~ (?:late|overdue|delayed|past due|past (?:the |their |its )?(?:expected|due|delivery) date|beyond (?:the )?(?:expected|due) date|after (?:the )?expected date|gecik\w*|vaxti kec\w*|tarixi kec\w*|muddeti kec\w*|gozlenilen tarix\w* kec\w*|просроч\w*|опаздыва\w*|опозда\w*|задерж\w*|ожидаем\w* дат\w* (?:прошл|истекл)\w*|срок поставки (?:прош[её]л|истек)) ~u' => ['late', 'late'],
            '~ (?:awaiting deliver\w*|waiting for (?:the |its |their )?deliver\w*|pending deliver\w*|catdirilmani gozle\w*|catdirilma gozle\w*|ожида\w* (?:доставк\w*|поставк\w*)|not (?:yet )?(?:been )?delivered|undelivered|not (?:yet )?arrived|(?:hasn t|haven t|has not|have not) (?:yet )?(?:been )?(?:delivered|arrived)|hele (?:de )?(?:catdirilma\w*|gelme\w*)|catdirilmay\w*|catdirilmam\w*|catdirilmayan|gelmeyib|gelmeyen|gelmemis|не (?:был\w* )?доставлен\w*|не поставлен\w*|не пришл\w*|не получен\w*|ещ[её] не (?:доставлен|пришл|получен)\w*) ~u' => ['not delivered yet', 'moving'],
            '~ (?:not (?:yet )?(?:been )?(?:acknowledged|confirmed)|unacknowledged|unconfirmed|(?:hasn t|haven t|has not|have not) (?:yet )?(?:acknowledged|confirmed)|tesdiqlenmeyib|tesdiqlemeyib|tesdiq (?:etmeyib|edilmeyib|olunmayib)|qebul (?:etmeyib|edilmeyib)|не подтвер\w*|ещ[её] не подтвер\w*) ~u' => ['not acknowledged yet', 'issued'],
            '~ (?:need\w* (?:my )?action|action from me|waiting for me|wait\w* on me|menden asili|meni gozleyen|menim addimimi|от меня|ждут меня|треб\w* (?:моих |моего )?(?:действ|участ)\w*) ~u' => ['waiting for your action', 'action'],
            // "orders awaiting approval", "təsdiq gözləyən sifarişlər", "заказы на согласовании": a step of their approval chain waits.
            '~ (?:awaiting (?:\w+ )?approval|waiting (?:for )?(?:\w+ )?approval|pending (?:\w+ )?approval|in approval|(?:awaiting|waiting for|pending) sign[- ]?off|tesdiq gozle\w*|tesdiqi gozle\w*|tesdiqe gozle\w*|tesdiqde (?:olan|gozle)\w*|tesdiq merhelesinde\w*|на (?:утверждении|согласовании)|ожида\w* (?:утвержден|согласован|одобрен)\w*) ~u' => ['awaiting approval', 'awaitingapproval'],
        ],
        'invoice' => [
            // "Paid on time", "vaxtında ödənilib", "оплачены вовремя": paid on or before the due date.
            '~ (?:(?:paid )?on time|paid in time|paid before (?:the |its |their )?due(?: date)?|on-time|vaxtinda\w*|vaxtli vaxtinda|oz vaxtinda|вовремя|в срок|до срока|без опоздани\w*|без просрочк\w*) ~u' => ['paid on time', 'ontime'],
            '~ (?:paid (?:too )?late|paid after (?:the |its |their )?due(?: date)?|late payments?|paid overdue|gec odenil\w*|gecikme ile odenil\w*|vaxtindan gec odenil\w*|оплачен\w* (?:с опозданием|с просрочкой|позже срока|после срока)|с опозданием оплачен\w*|с просрочкой оплачен\w*) ~u' => ['paid late', 'paidlate'],
            '~ (?:late|overdue|past due|gecik\w*|vaxti kec\w*|muddeti kec\w*|просроч\w*) ~u' => ['overdue', 'overdue'],
            '~ (?:unpaid|not (?:yet )?(?:been )?paid|(?:hasn t|haven t|has not|have not) (?:yet )?been paid|outstanding|odenilmeyib|odenilmemis\w*|odenmeyib|odenmemis\w*|odenilmeyen\w*|odenmeyen\w*|hele odenilme\w*|hele odenme\w*|неоплач\w*|не оплачен\w*|не оплач\w*|ещ[её] не оплач\w*|owe|owes|owed|owing|still due|borc\w*|должны|должен|задолж\w*) ~u' => ['unpaid', 'unpaid'],
        ],
        'quote' => [
            // "Adjusted", "düzəliş edilmiş", "скорректированные": a price the buyer adjusted after it came in.
            '~ (?:adjusted|corrected|duzelis edil\w*|duzelis olun\w*|korrekt\w*|скорректир\w*|откорректир\w*|исправлен\w*) ~u' => ['adjusted', 'adjusted'],
            '~ (?:not selected|not chosen|lost|losing|didn t win|did not win|haven t won|have not won|not won|never won|secilme\w*|uduz\w*|qalib gelme\w*|qalib olma\w*|qazanma(?:dig|mis|yan)\w*|udmadig\w*|udmamis\w*|udmayan\w*|не выбра\w*|не выиграл\w*|не победил\w*|проигр\w*|отклон\w*) ~u' => ['Not selected', 'lost'],
            '~ (?:under review|being reviewed|in review|baxilir|baxilmaqda|nezerden kecirilir|на рассмотрени\w*|рассматрива\w*) ~u' => ['Submitted', 'submitted'],
            '~ (?:(?<!not |didn t |did not |haven t |have not |never )(?:won|win|wins|winning)|(?<!не )(?:выигр\w*|победи\w*)|qalib(?! gelme| olma)|qazan(?!ma)\w*|ud(?:ub|mus|duq|dum|dug|du|an)\w*|выбрал\w*|(?<!не )выбран\w*) ~u' => ['Won', 'won'],
        ],
        'rfq' => [
            '~ (?:invited|invitation\w*|devet\w*|приглаш\w*) ~u' => ['invited', 'invited'],
        ],
        'supplier' => [
            '~ (?:waiting for approval|awaiting approval|pending approval|pending|tesdiq (?:gozle\w*|uzre)|tesdiqi gozle\w*|ожида\w* (?:одобрен|утвержд|подтвержд|проверк)\w*|на (?:одобрении|утверждении|проверке)) ~u' => ['Pending approval', 'pending'],
            // "Action plan-da açıq işi olan", "with open actions", "с открытыми мерами": an open item in the supplier's action plan.
            '~ (?:action plan\w*|open actions?|corrective action\w*|tedbir plan\w*|duzeldici tedbir\w*|план\w* (?:мер|действий)|корректирующ\w*) ~u' => ['open action plan', 'actionplan'],
        ],
        'market' => [
            '~ (?:open|active|aktiv\w*|aciq\w*|in progress|not (?:yet )?(?:delivered|finished)|catdirilmayan|catdirilmamis|bitmeyen|активн\w*|открыт\w*|незавершенн\w*|незавершённ\w*|в работе) ~u' => ['open', 'open'],
        ],
        'contract' => [
            '~ (?:expir(?!ed )\w*|ending|end soon|ends|end (?:before|by|this|in|within|until|till|next)|will end|biten|bitecek|bitir|bitmesine|qurtar\w*|sona catir\w*|sona catacaq|истека\w*|истеч\w*|истекут|заканчива\w*|закончит\w*|окончит\w*) ~u' => ['expiring', 'expiring'],
        ],
    ];

    /** More words for a status than its name on the page, by record type and status. */
    /** The statuses a record goes through, in order: a record in a later one has been through the earlier ones. */
    private const STAGES = ['order' => ['issued', 'acknowledged', 'in_transit', 'delivered', 'invoiced'], 'invoice' => ['approved', 'paid'],
        'payrun' => ['approved', 'paid'], 'requisition' => ['approved', 'converted'], 'market' => ['confirmed', 'ready', 'delivered']];

    private const STATUS_WORDS = [
        'payrun' => ['draft' => 'drafts?|qaralama\w*|черновик\w*', 'approved' => 'approved|tesdiqlen\w*|tesdiq edil\w*|утвержд\w*|одобрен\w*', 'paid' => 'paid|odenilib|odenilmis\w*|оплачен\w*', 'cancelled' => 'cancel\w*|legv\w*|отмен\w*'],
        'order' => ['draft' => 'drafts?|qaralama\w*|черновик\w*|yarimciq\w*|gondermediy\w*|gonderilmemis\w*|gonderilmeyen\w*|unsent|not sent yet|never sent|half[ -]written|unfinished|неотправлен\w*|не отправлен\w*|незаверш[её]нн\w*', 'issued' => 'issued|sent(?! back)|went out|verilib|gonderilib|выдан\w*|выдал\w*|отправлен\w*|отправил\w*', 'acknowledged' => 'acknowledged|accepted|qebul etdiy\w*|qebul edilmis\w*|qebul olunmus\w*|qebul edib|tesdiqlenib|tesdiqlenmis|qebul edilib|подтвержд\w*|подтвержден\w*|подтвердил\w*|приняли',
            'in_transit' => 'in transit|shipped|yolda\w*|yola salin(?!ma|me)\w*|yola cix(?!ma|me)\w*|в пути|отгружен\w*|отгрузил\w*', 'delivered' => 'delivered|catdirilib|catdirilmis|catdirilan|catdirdi\w*|tehvil\w*|доставлен\w*|доставил\w*|привез\w*|поставлен\w*', 'invoiced' => 'invoiced|fakturalanib|fakturalanmis|выставлен\w* сч\w*', 'cancelled' => 'cancel\w*|legv\w*|отмен\w*|отказ\w*'],
        'invoice' => ['paid' => 'pa(?:y|id) out|payout\w*|payments? made|did we pay|have we paid|we(?: ve| have)? paid|been paid|got paid|odedik\w*|odediy\w*|odemisik|odemisdik|odenis (?:etmisik|etdik|etmisdik|edilib|olunub)|выплатил\w*|выплачен\w*|выплат\w*|заплатил\w*|оплатили|paid|odenilib|odenib|odenilmis|odenmis|odenen|odenilen|оплачен\w*|оплатил\w*', 'approved' => 'approved(?: for payment)?|waiting for (?:the )?payment|awaiting payment|pending payment|odenis gozle\w*|odenisi gozle\w*|odenilmeyi gozle\w*|ожида\w* оплат\w*|ждут оплат\w*|tesdiq\w*|утвержд\w*|одобрен\w*', 'rejected' => 'rejected|redd\w*|отклон\w*',
            'submitted' => 'submitted|teqdim\w*|подан\w*|представлен\w*', 'matched' => 'matched|uygun(?!suz)\w*(?! gelmir| gelmeyen| deyil| olmayan)|сопоставлен\w*', 'disputed' => 'does not match|disput\w*|uygun gelmir|uygunsuz\w*|не совпада\w*|расхожд\w*'],
        'rfq' => ['open' => 'open|aciq\w*|открыт\w*', 'closed' => 'closed|baglan(?!acaq|ir|ma)\w*|bagli|закрыт\w*', 'awarded' => 'awarded|qalib secil\w*|присужд\w*|определ\w* победител\w*', 'cancelled' => 'cancel\w*|legv\w*|отмен\w*', 'draft' => 'draft|qaralama\w*|черновик\w*'],
        'contract' => ['active' => 'active|aktiv\w*|quvvede\w*|in force|still valid|действ\w*|активн\w*|в силе', 'expired' => 'expired|bitmis|bitib|muddeti bitmis|истек\w*|ист[её]кш\w*', 'terminated' => 'terminat\w*|xitam\w*|растор\w*|прекращ\w*', 'draft' => 'draft|qaralama\w*|черновик\w*'],
        'market' => ['placed' => 'placed|yerlesdirilib|размещ\w*', 'confirmed' => 'confirmed|tesdiqlenib|tesdiqlenmis|подтвержд\w*|(?:to be |waiting to be |waiting for )?pack\w*|picking|to pick|qablasdir\w*|yigilmali\w*|yigilmayib|собрат\w*|собира\w*|упаков\w*|комплект\w*', 'ready' => 'ready|hazir\w*|готов\w*|waiting for (?:delivery|courier)|out for delivery|catdirilma gozle\w*|ждут доставк\w*|ожидают доставк\w*', 'delivered' => 'delivered|catdirilib|catdirilmis|catdirilan|catdirmis\w*|catdirdi\w*|tehvil\w*|доставлен\w*|доставил\w*|выдан\w*', 'cancelled' => 'cancel\w*|legv\w*|отмен\w*'],
        'requisition' => ['pending' => 'awaiting approval|waiting for approval|waiting approval|pending|tesdiq gozleyen\w*|ожида\w* (?:утвержд|одобрен|согласован)\w*|жд[её]т\w* (?:утвержд|одобрен|согласован)\w*|ждут (?:утвержд|одобрен|согласован)\w*|tesdiq gozle\w*|tesdiqi gozle\w*|(?<!отправили |отправил |отправила |подали |отправлено |отправлены |отправлена |отправлен |отправляли )(?:на утвержд\w*|на согласован\w*)', 'approved' => 'approved|tesdiqlenib|tesdiqlenmis|утвержд(?!ени)\w*|одобрен(?!и[яе])\w*', 'rejected' => 'rejected|redd\w*|отклон\w*',
            'converted' => 'converted|cevrilib|преобразован\w*', 'cancelled' => 'cancel\w*|legv\w*|отмен\w*', 'draft' => 'draft|drafts|qaralama\w*|черновик\w*|yarimciq\w*|half[ -]written|unfinished|not submitted|nobody submitted|never submitted|teqdim (?:edilmemis|olunmamis|edilmeyen)\w*|не отправлен\w*|незаверш[её]нн\w*|недописан\w*'],
        'supplier' => ['active' => 'active|aktiv\w*|активн\w*|действующ\w*', 'inactive' => 'inactive|qeyri aktiv\w*|passiv\w*|неактивн\w*', 'blocked' => 'blocked|bloklan\w*|заблокир\w*', 'pending' => 'pending approval|pending|awaiting approval|under review|being reviewed|tesdiq gozle\w*|yoxlamada|baxilir|на проверке|на рассмотрении|ожида\w* одобрени\w*|ожида\w* утвержд\w*'],
        'quote' => ['draft' => 'draft|qaralama\w*|черновик\w*', 'withdrawn' => 'withdrawn|geri cekil\w*|отозван\w*', 'submitted' => 'submitted|teqdim\w*|подан\w*|отправлен\w*',
            // "процент побед", "win rate", "qalib gəldiyi": the quotations that won; "проигранные", "lost": those that lost.
            'won' => 'won|wins|win rate|winning|qalib gel\w*|qazan\w*|побед\w*|выигра\w*|выигрыш\w*', 'lost' => 'lost|losing|uduz\w*|проигра\w*|проигрыш\w*'],
    ];

    /** The cities of the site under their English and Russian names (and the Russian cases), by their folded Azerbaijani name. */
    private const CITY_NAMES = [
        'baki' => 'baku|баку|bakinsk\w*|бакинск\w*',
        'gence' => 'ganja|gandja|gyandzh\w*|gyanj\w*|гяндж\w*|гяндж\w*',
        'sumqayit' => 'sumgait|sumqait|sumgayit|сумгаит\w*|сумгайыт\w*|сумгайит\w*',
        'mingecevir' => 'mingachevir|mingechevir|mingachaur|мингячевир\w*|мингечаур\w*|мингечевир\w*',
        'lenkeran' => 'lankaran|lenkoran|lenkoran\w*|ленкоран\w*',
        'seki' => 'shaki|sheki|шеки',
        'quba' => 'guba|kuba|губ[аеуы]\b|кубе\b|кубу\b',
        'naxcivan' => 'nakhchivan|nakhichevan|naxcivan|нахчыван\w*|нахичеван\w*|нахчиван\w*',
        'berde' => 'barda|berda|барда\w*|барде|барду',
        'sirvan' => 'shirvan|ширван\w*',
        'xirdalan' => 'khirdalan|xirdalan|хырдалан\w*|хирдалан\w*',
        'masazir' => 'masazir|masazyr|масазыр\w*|масазир\w*',
        // The other towns and districts of the country, for a company whose records are there.
        'agdam' => 'agdam|aghdam|агдам\w*', 'agcabedi' => 'agjabadi|aghjabadi|агджабеди', 'agdas' => 'agdash|агдаш\w*', 'agstafa' => 'agstafa|aghstafa|акстаф\w*|агстаф\w*',
        'agsu' => 'agsu|aghsu|ахсу|агсу', 'astara' => 'astara|астар[аеуы]', 'babek' => 'babek|бабек\w*', 'balaken' => 'balakan|балакен\w*', 'beyleqan' => 'beylagan|бейлаган\w*',
        'bilesuvar' => 'bilasuvar|биласувар\w*', 'celilabad' => 'jalilabad|джалилабад\w*', 'dasken' => 'dashkasan|дашкесан\w*', 'fuzuli' => 'fuzuli|физули', 'gedebey' => 'gadabay|gedabek|гедабек\w*|гадабай\w*',
        'goranboy' => 'goranboy|горанбой\w*', 'goycay' => 'goychay|goychai|geokchay|гёйчай\w*|гейчай\w*|геокчай\w*', 'goygol' => 'goygol|гёйгёл\w*|гейгел\w*', 'haciqabul' => 'hajigabul|гаджигабул\w*',
        'imisli' => 'imishli|имишли', 'ismayilli' => 'ismayilli|ismailli|исмаиллы', 'kurdemir' => 'kurdamir|кюрдамир\w*', 'lerik' => 'lerik|лерик\w*', 'masalli' => 'masally|masalli|масаллы',
        'naftalan' => 'naftalan|нафталан\w*', 'neftcala' => 'neftchala|нефтечал\w*', 'oguz' => 'oguz|oghuz|огуз\w*', 'qax' => 'gakh|qakh|гах[аеуы]?', 'qazax' => 'gazakh|qazakh|газах\w*',
        'qebele' => 'gabala|qabala|габал\w*', 'qobustan' => 'gobustan|гобустан\w*', 'qusar' => 'gusar|qusar|гусар[аеуы]?', 'saatli' => 'saatly|саатлы', 'sabirabad' => 'sabirabad|сабирабад\w*',
        'salyan' => 'salyan|salyany|сальян\w*|салян\w*', 'samaxi' => 'shamakhi|shamakha|shemakha|шамах\w*|шемах\w*', 'semkir' => 'shamkir|шамкир\w*', 'siyezen' => 'siyazan|сиазан\w*',
        'sabran' => 'shabran|шабран\w*', 'susa' => 'shusha|шуш[аеуы]', 'serur' => 'sharur|шарур\w*', 'samux' => 'samukh|самух\w*', 'terter' => 'tartar|тертер\w*', 'tovuz' => 'tovuz|товуз\w*',
        'ucar' => 'ujar|уджар\w*', 'yardimli' => 'yardimli|ярдымлы', 'yevlax' => 'yevlakh|евлах\w*', 'zaqatala' => 'zagatala|zakatala|закатал\w*|загатал\w*', 'zengilan' => 'zangilan|зангилан\w*',
        'zerdab' => 'zardab|зардаб\w*|зардоб\w*', 'xacmaz' => 'khachmaz|хачмаз\w*', 'xankendi' => 'khankendi|stepanakert|ханкенди', 'xocali' => 'khojaly|ходжалы', 'xizi' => 'khizi|хызы',
        'culfa' => 'julfa|джульф\w*', 'ordubad' => 'ordubad|ордубад\w*', 'qubadli' => 'gubadly|губадлы', 'kelbecer' => 'kalbajar|кельбаджар\w*', 'lacin' => 'lachin|лачин\w*',
    ];

    /** The date a period is about, by record type: pattern of the verb => column; the first column is the default. */
    private const DATES = [
        'order' => ['created_at' => null, 'expected_at' => 'expected|due|arriving|will arrive|gozlenil\w*|gelecek\w*|catacaq\w*|ожида\w*|прибуд\w*', 'delivered_at' => 'delivered|arrived|catdiril\w*|catdirdi\w*|tehvil\w*|доставлен\w*|доставил\w*|привез\w*|поставлен\w*', 'issued_at' => 'issued|sent|went out|verilib|gonderil\w*|выдан\w*|выдал\w*|отправлен\w*|отправил\w*|ушл[оиа]|ушел|ушёл'],
        'invoice' => ['created_at' => null, 'paid_at' => 'pa(?:y|id) out|payout\w*|payments? made|did we pay|have we paid|we(?: ve| have)? paid|been paid|got paid|odedik\w*|odediy\w*|odemisik|odemisdik|odenis (?:etmisik|etdik|etmisdik|edilib|olunub)|выплатил\w*|выплачен\w*|выплат\w*|заплатил\w*|оплатили|paid|odenil\w*|odenib|odenmis|odenen|оплачен\w*|оплатил\w*|оплат\w*', 'due_on' => 'due|odenmeli|odenilmeli|son odeme|к оплате|срок\w* оплаты|подлежат оплате'],
        'rfq' => ['created_at' => null, 'published_at' => 'publish\w*|derc\w*|опубликов\w*|elan\w*', 'awarded_at' => 'award\w*|qalib secil\w*|qalib\w*|udub|udan|присужд\w*|победител\w*|выигра\w*', 'deadline_at' => 'deadline\w*|deadlay\w*|dedlay\w*|closes|closing|close (?:next|this|in|within|tomorrow|today|on|by|before|soon|after)|baglanacaq\w*|son tarix\w*|baglanir|закрыва\w*|срок\w*'],
        'quote' => ['created_at' => null, 'valid_until' => 'expir\w*|lapse\w*|run out|valid\w*|muddeti bit\w*|biten|bitecek|bitir|истека\w*|истек\w*|заканчива\w*|quvvede\w*|etibarli\w*|действительн\w*|действ\w* до', 'submitted_at' => 'submitted|sent|teqdim\w*|gonderil\w*|gonderdi\w*|gonderdiy\w*|yollan\w*|подан\w*|отправлен\w*|отправил\w*|прислал\w*|присланн\w*'],
        'contract' => ['created_at' => null, 'ends_on' => 'expir\w*|runs? out|running out|ran out|ending|ends|ended|end (?:before|by|this|in|within|until|till|next)|will end|biten|bitecek|bitir|bitmesine|bitib|bitmis|bitdi|sona catir\w*|sona catib|sona catdi|истека\w*|истек\w*|заканчива\w*|закончил\w*|закончит\w*|окончил\w*|окончит\w*', 'starts_on' => 'start\w*|basla\w*|начина\w*'],
        'market' => ['created_at' => null, 'delivered_at' => 'delivered|(?:did|have) (?:we|i|you) deliver|we deliver\w*|catdiril\w*|catdirilmis|catdirmis\w*|catdirdi\w*|tehvil\w*|доставлен\w*|доставил\w*|привез\w*|отвез\w*'],
        'requisition' => ['created_at' => null, 'submitted_at' => 'submitted|sent for approval|teqdim\w*|tesdiqe gonder\w*|подан\w*|подал\w*|отправ\w* на (?:утвержд|соглас|одобрен)\w*', 'needed_by' => 'needed|lazim\w*|нужн\w*'],
        'supplier' => ['created_at' => null, 'approved_at' => 'approved|tesdiq\w*|одобрен\w*'],
        // "when was the latest one due?", "sonuncunun son tarixi", "срок последней проверки": the date it is due by.
        'assessment' => ['created_at' => null, 'due_on' => 'due|deadline|son tarix\w*|muddet\w*|срок\w*|до какого'],
    ];

    /** The date a record of each type is mostly asked by: when it ends, closes, falls due or arrives. */
    private const WHEN = ['contract' => 'ends_on', 'rfq' => 'deadline_at', 'order' => 'expected_at', 'invoice' => 'due_on', 'requisition' => 'needed_by', 'market' => 'created_at', 'quote' => 'created_at', 'supplier' => 'created_at'];

    /** Who owns a record of each type, for "my …". */
    /** @var array<int, array{0: int, 1: array<int, string>}>|null the users' names, read once */
    private ?array $people = null;

    private const OWNER = ['order' => 'buyer_id', 'rfq' => 'buyer_id', 'contract' => 'owner_id', 'requisition' => 'requester_id', 'market' => 'buyer_id', 'assessment' => 'assigned_to', 'credit' => 'requested_by', 'payrun' => 'created_by'];

    private const COUNT = '~ (?:how many|number of|count of|sayi|sayini|sayisi|nece dene|nece eded|neche|сколько|скольки[мх]|skolko|skolka|количеств\w*|kolichestv\w*|число) ~u';

    private const SUM = '~ (?:total|sum|how much|amount|worth|value|cemi|cem|umumi|mebleg\w*|ne qeder|ne qederdir|сумм\w*|summ\w*|итог\w*|общ\w*|стоимост\w*|combined|altogether|all together|in all|birlikde|hamisi birlikde|вместе|всего вместе) ~u';

    private const AVG = '~ (?:average|avg|mean|orta|ortalama|средн\w*) ~u';

    private const MAX = '~ (?:biggest|largest|highest|most expensive|priciest|dearest|costliest|maximum|most valuable|en boyu\w*|en iri\w*|hansi\w* (?:\S+ ){0,2}(?:daha )?(?:boyuk|bahali|yuksek|iri)\w*|самы\w* жирн\w*|жирн\w*|en bahali\w*|en yuksek\w*|сам[ыоаяу]\w* (?:дорог|крупн|больш)\w*|крупнейш\w*|максимал\w*|наибольш\w*) ~u';

    private const MIN = '~ (?:smallest|lowest|cheapest|minimum|least expensive|least valuable|en kicik\w*|en kiciy\w*|hansi\w* (?:\S+ ){0,2}(?:daha )?(?:kicik|ucuz|asagi)\w*|en ucuz\w*|shortest|quickest|fastest|en tez|en qisa\w*|сам[ыоаяу]\w* (?:коротк|быстр)\w*|en asagi\w*|en serfeli|serfeli|best price|most favourable|most favorable|выгодн\w*|сам[ыоаяу]\w* (?:деш[её]в|маленьк|мелк)\w*|минимал\w*|наименьш\w*) ~u';

    private const DAYS = '~ (?:how many days|days (?:left|late|until|remain\w*|overdue|to go)|nece gun\w*|nece gundur|сколько (?:ещ[её] )?дн\w*|через сколько дн\w*|на скольк\w* дн\w*|by how many days|how many days (?:late|overdue|behind|past)|nece gun (?:gecik|kec|ot)\w*) ~u';

    // The verbs of leaving out in their forms ("excluded", "left out", "sayma" = do not count, "çıxarmaqla", "за вычетом").
    private const EXCLUDE = '~ (?:exclud\w*|except|not count\w*|not includ\w*|without|other than|apart from|aside from|ignor\w*|leave out|leaving out|left out|leave aside|omit\w*|skip\w*|minus|saymadan|sayilmadan|sayilmasin|saymayin|sayma|saymayaraq|saymaqla|cixmaqla|cixaraq|cixarmaqla|cixararaq|cixilmaqla|cixilsin|cixar|cixart\w*|cixmaq seklinde|cixmaq sert\w*|cixilmaq sert\w*|cixarmaq sert\w*|cixarilmaq sert\w*|xaric\w*|kenarda|nezere almadan|nezere alinmasin|nezere almayin|nezere alma|hesaba almadan|hesaba alinmasin|hesaba alma|daxil etmeden|daxil edilmesin|daxil etme|daxil olmasin|olmadan|olmasin|без уч[её]та|без(?= (?:отмен|черновик|отклон|отозван|аннулир))|не считая|не счит\w*|не учитыв\w*|не включ\w*|кроме|исключ\w*|за исключением|за вычетом|минус|убер\w*|не бер\w*) ~u';

    private const GROUP_BY = '~ (?:by status|per status|each status|statuslara gore|statusa gore|statuslar uzre|statuslar uzra|по статус\w*|в разбивке|разбей\w*|bolsen|bolerek|bol) ~u';

    /** A question for the handbook, not for figures: "how do I…", "what does … mean". */
    private const HOW = '~ (?:how do|how to|how can|how should|how does|what is a|what does|what happens|why|nece edim|nece edek|nece gonderim|nece yollayim|nece yaradim|nece etmek|ne demekdir|nedir|как (?:мне |я |нам |можно |бы )?(?:сделать|создать|отправить|оплатить|подать|выбрать|отменить|утвердить|\w{3,}(?:ть|ться|ти|чь))|kak (?:mne |mozhno )?\w{3,}(?:t|tsya|ti)|что такое|что значит|почему|зачем) ~u';

    /** Asks for the records themselves. */
    private const PLURALS = '~ (?:suppliers|vendors|techizatcilar\w*|поставщики|поставщиков|invoices|orders|contracts|requisitions|rfqs|quotes|quotations|requests|bids|fakturalar\w*|qaimeler\w*|sifarisler\w*|muqavileler\w*|sorgular\w*|telebler\w*|teklifler\w*|счета|сч[её]тов|заказы|заказов|договоры|договоров|заявки|заявок|запросы|запросов|предложения|предложений|котировки|assessments|checks|inspections|yoxlamalar\w*|qiymetlendirmeler\w*|проверки|проверок|оценки|оценок|marketplace orders|bazar sifarisler\w*|заказы маркетплейса) ~u';

    private const LIST = '~ (?:show|list|display|give me|which|what are|goster\w*|siyahi\w*|hansi\w*|hansilar\w*|sadala\w*|покажи\w*|показать|список|перечисли\w*|какие|какой|какая|которы\w*) ~u';

    /** Goes on from the records before: "of them", "only", "among these". */
    private const REFINE = '~ (?:of them|of these|of those|among them|among these|which one|which ones|hansi biri|hansisi|какой именно|only|just|bunlardan|onlardan|bunlarin|onlarin|icinden|icinde|iclerinden|iclerinde|arasindan|arasinda|among those|of those|из тех|yalniz|ancaq|sadece|из них|среди них|из этих|только|лишь) ~u';

    private const MINE = '~ (?:my|mine|i|i ve|menim|mene|sahibi oldugum|cavabdeh oldugum|мои|моих|мой|моя|мое|моего|моему|у меня|я|свои|своих|свой|своя|своё|свое|за мной|на мне|на меня|menim adima|mene aid|in my name|\S+l[ae]rim(?:den|dan|de|da|in|i|e|a|iz\w*)?) ~u';

    /** An Azerbaijani verb said of oneself: "yaratmışam", "göndərdim", "vermişəm". */
    private const MINE_AZ = '~ \\S{3,}(?:misam|misem|musam|musem|mısam|dim|dum|tim|tum)(?:mi)? ~u';

    private const T = [
        'Supplier documents' => ['az' => 'Təchizatçı sənədləri', 'ru' => 'Документы поставщиков'],
        'Waiting for review' => ['az' => 'Yoxlama gözləyir', 'ru' => 'Ожидают проверки'],
        'Verified' => ['az' => 'Yoxlanılıb', 'ru' => 'Проверены'],
        'Marketplace offers' => ['az' => 'Bazar təklifləri', 'ru' => 'Предложения маркетплейса'],
        'Lead time: :d days' => ['az' => 'Çatdırılma müddəti: :d gün', 'ru' => 'Срок поставки: :d дн.'],
        'Store workers' => ['az' => 'Mağaza işçiləri', 'ru' => 'Работники магазина'],
        'Field workers' => ['az' => 'Sahə işçiləri', 'ru' => 'Выездные сотрудники'],
        ':n of them are used to the same share: :p%.' => ['az' => 'Onlardan :n ədədi eyni dərəcədə istifadə olunub: :p%.', 'ru' => 'У :n из них одинаковая доля использования: :p%.'],
        'those suppliers' => ['az' => 'həmin təchizatçılar', 'ru' => 'эти поставщики'],
        'by person' => ['az' => 'şəxslər üzrə', 'ru' => 'по сотрудникам'],
        'Person' => ['az' => 'Şəxs', 'ru' => 'Сотрудник'],
        'Most used' => ['az' => 'Ən çox istifadə olunan', 'ru' => 'Больше всего использован'],
        'Least used' => ['az' => 'Ən az istifadə olunan', 'ru' => 'Меньше всего использован'],
        'Highest rating' => ['az' => 'Ən yüksək reytinq', 'ru' => 'Самый высокий рейтинг'],
        'Lowest rating' => ['az' => 'Ən aşağı reytinq', 'ru' => 'Самый низкий рейтинг'],
        'Stores in each market: :c.' => ['az' => 'Hər bazarda :c mağaza var.', 'ru' => 'Магазинов в каждом рынке: :c.'],
        'Clause library' => ['az' => 'Bəndlər kitabxanası', 'ru' => 'Библиотека пунктов'],
        'Contract templates' => ['az' => 'Müqavilə şablonları', 'ru' => 'Шаблоны договоров'],
        'paid late' => ['az' => 'gec ödənilib', 'ru' => 'оплачены с опозданием'],
        'paid on time' => ['az' => 'vaxtında ödənilib', 'ru' => 'оплачены вовремя'],
        'by category' => ['az' => 'kateqoriyalar üzrə', 'ru' => 'по категориям'],
        ':n categories share the first place with :c each: :names.' => ['az' => ':n kateqoriya :c ilə birinci yeri bölüşür: :names.', 'ru' => ':n категорий делят первое место, по :c: :names.'],
        ':n categories have the fewest, :c each: :names.' => ['az' => 'Ən az :n kateqoriyadadır, hər birində :c: :names.', 'ru' => 'Меньше всего у :n категорий, по :c: :names.'],
        'Which supplier do you mean?' => ['az' => 'Hansı təchizatçını nəzərdə tutursunuz?', 'ru' => 'Какого поставщика вы имеете в виду?'],
        ':n suppliers fit that name: :names.' => ['az' => 'Bu ada uyğun :n təchizatçı var: :names.', 'ru' => 'Этому названию подходят :n поставщиков: :names.'],
        'Which person do you mean?' => ['az' => 'Hansı şəxsi nəzərdə tutursunuz?', 'ru' => 'Какого человека вы имеете в виду?'],
        'Which city do you mean?' => ['az' => 'Hansı şəhəri nəzərdə tutursunuz?', 'ru' => 'Какой город вы имеете в виду?'],
        ':n cities fit: :names.' => ['az' => ':n şəhər uyğundur: :names.', 'ru' => 'Подходят несколько городов (:n): :names.'],
        ':n people fit that name: :names.' => ['az' => 'Bu ada uyğun :n nəfər var: :names.', 'ru' => 'Этому имени подходят несколько человек (:n): :names.'],
        'Of the paid invoices with a due date: :n of :total (:p%).' => ['az' => 'Son ödəmə tarixi olan ödənilmiş hesab-fakturalardan: :n / :total (:p%).', 'ru' => 'Из оплаченных счетов со сроком оплаты: :n из :total (:p%).'],
        'Of the delivered orders with an expected date: :n of :total (:p%).' => ['az' => 'Gözlənilən tarixi olan çatdırılmış sifarişlərdən: :n / :total (:p%).', 'ru' => 'Из доставленных заказов с ожидаемой датой: :n из :total (:p%).'],
        'delivered late' => ['az' => 'gecikmə ilə çatdırılıb', 'ru' => 'доставлены с опозданием'],
        'delivered on time' => ['az' => 'vaxtında çatdırılıb', 'ru' => 'доставлены вовремя'],
        'adjusted' => ['az' => 'düzəliş edilib', 'ru' => 'скорректированы'],
        'VAT' => ['az' => 'ƏDV', 'ru' => 'НДС'],
        'BAFO round' => ['az' => 'BAFO raundu', 'ru' => 'Раунд BAFO'],
        'Supplier question' => ['az' => 'Təchizatçı sualı', 'ru' => 'Вопрос поставщика'],
        'Store task' => ['az' => 'Mağaza tapşırığı', 'ru' => 'Задача магазина'],
        'Exchange rate' => ['az' => 'Valyuta məzənnəsi', 'ru' => 'Курс валюты'],
        'Not answered' => ['az' => 'Cavablanmayıb', 'ru' => 'Без ответа'],
        'Valid from' => ['az' => 'Qüvvədədir', 'ru' => 'Действует с'],
        ':code: :rate :base (from :date)' => ['az' => ':code: :rate :base (:date tarixindən)', 'ru' => ':code: :rate :base (с :date)'],
        'Open tasks' => ['az' => 'Açıq tapşırıqlar', 'ru' => 'Открытые задачи'],
        'Each of the :n suppliers with deliveries takes :d days on average.' => ['az' => 'Çatdırılması olan :n təchizatçının hər biri orta hesabla :d günə çatdırır.', 'ru' => 'Каждый из поставщиков с доставками (:n) доставляет в среднем за :d дн.'],
        'Only one supplier has delivered orders that you can see: :name, on average :d days.' => ['az' => 'Görə bildiyiniz sifarişlərdən yalnız bir təchizatçı çatdırıb: :name, orta hesabla :d gün.', 'ru' => 'Среди видимых вам заказов доставлял только один поставщик: :name, в среднем :d дн.'],
        'Fastest' => ['az' => 'Ən tez', 'ru' => 'Быстрее всех'],
        'Slowest' => ['az' => 'Ən gec', 'ru' => 'Медленнее всех'],
        'Orders delivered' => ['az' => 'Çatdırılmış sifarişlər', 'ru' => 'Доставленных заказов'],
        'Of the months asked' => ['az' => 'Soruşulan aylar', 'ru' => 'Из названных месяцев'],
        'by department' => ['az' => 'şöbələr üzrə', 'ru' => 'по отделам'],
        'Invoices in payment runs' => ['az' => 'Ödəniş paketlərindəki hesab-fakturalar', 'ru' => 'Счета в платёжных пакетах'],
        'Payment runs' => ['az' => 'Ödəniş paketləri', 'ru' => 'Платёжные пакеты'],
        'Release orders' => ['az' => 'Çağırış sifarişləri', 'ru' => 'Заказы по договору'],
        'Cancelled release orders are not counted.' => ['az' => 'Ləğv edilmiş çağırış sifarişləri sayılmır.', 'ru' => 'Отменённые заказы по договору не учитываются.'],
        'Money still free under the ceiling' => ['az' => 'Tavan daxilində qalan məbləğ', 'ru' => 'Свободный остаток по потолку'],
        'ceiling' => ['az' => 'tavan', 'ru' => 'потолок'],
        'Active contracts only.' => ['az' => 'Yalnız qüvvədə olan müqavilələr.', 'ru' => 'Только действующие договоры.'],
        'Not counted: :number is :status; :left of its ceiling was never used.' => ['az' => 'Sayılmayıb: :number :status; tavanından :left heç istifadə olunmayıb.', 'ru' => 'Не учтён: :number - :status; :left из лимита так и не использовано.'],
        'expired' => ['az' => 'müddəti bitib', 'ru' => 'истёк'],
        'terminated' => ['az' => 'ləğv edilib', 'ru' => 'расторгнут'],
        'draft' => ['az' => 'qaralamadır', 'ru' => 'черновик'],
        'Approvals signed off' => ['az' => 'Təsdiqlənən addımlar', 'ru' => 'Утверждённые согласования'],
        'Approvals rejected' => ['az' => 'Rədd edilən addımlar', 'ru' => 'Отклонённые согласования'],
        'Average offer price' => ['az' => 'Təkliflərin orta qiyməti', 'ru' => 'Средняя цена предложений'],
        'Offers' => ['az' => 'Təkliflər', 'ru' => 'Предложения'],
        'Products by delivery days' => ['az' => 'Çatdırılma gününə görə məhsullar', 'ru' => 'Товары по срокам доставки'],
        'Delivered in fewer than :n days' => ['az' => ':n gündən tez çatdırılan', 'ru' => 'Доставка быстрее чем за :n дн.'],
        'Delivered within :n days' => ['az' => ':n gün ərzində çatdırılan', 'ru' => 'Доставка за :n дн. или быстрее'],
        'I cannot work that out yet' => ['az' => 'Bunu hələ hesablaya bilmirəm', 'ru' => 'Пока не могу это посчитать'],
        'I cannot yet count :what by a person, so I give no figure rather than one for everyone.' => ['az' => ':what üzrə hələ bir şəxsə görə saya bilmirəm, ona görə hamı üçün olan rəqəmi vermirəm.', 'ru' => 'Пока не могу считать «:what» по человеку, поэтому не даю цифру по всем.'],
        'Orders picked' => ['az' => 'Yığılan sifarişlər', 'ru' => 'Собранные заказы'],
        'Units' => ['az' => 'Ədəd', 'ru' => 'Штук'],
        'Place' => ['az' => 'Yer', 'ru' => 'Место'],
        'Place from the end' => ['az' => 'Sondan yer', 'ru' => 'Место с конца'],
        'Places :from-:to are shared, :each each: :names.' => ['az' => ':from-:to yerləri bölüşdürülür, hərəsində :each: :names.', 'ru' => 'Места :from-:to делят поровну, по :each: :names.'],
        'Places :from-:to from the end are shared, :each each: :names.' => ['az' => 'Sondan :from-:to yerləri bölüşdürülür, hərəsində :each: :names.', 'ru' => 'Места :from-:to с конца делят поровну, по :each: :names.'],
        'Ranked by: total' => ['az' => 'Sıralama: məbləğə görə', 'ru' => 'Порядок: по сумме'],
        'Ranked by: count' => ['az' => 'Sıralama: sayına görə', 'ru' => 'Порядок: по количеству'],
        'There are only :n of them.' => ['az' => 'Cəmi :n var.', 'ru' => 'Их всего :n.'],
        'The totals are in more than one currency, so the ranking is by count.' => ['az' => 'Məbləğlər bir neçə valyutadadır, ona görə sıralama sayına görədir.', 'ru' => 'Суммы в разных валютах, поэтому порядок по количеству.'],
        'by month' => ['az' => 'aylar üzrə', 'ru' => 'по месяцам'],
        'Month' => ['az' => 'Ay', 'ru' => 'Месяц'],
        'Most' => ['az' => 'Ən çox', 'ru' => 'Больше всего'],
        'Fewest' => ['az' => 'Ən az', 'ru' => 'Меньше всего'],
        'by city' => ['az' => 'şəhərlər üzrə', 'ru' => 'по городам'],
        'Cities' => ['az' => 'Şəhərlər', 'ru' => 'Города'],
        ':n cities share the first place with :c each: :names.' => ['az' => ':n şəhər :c ilə birinci yeri bölüşür: :names.', 'ru' => 'Первое место делят города (:n), по :c: :names.'],
        ':n cities have the fewest, :c each: :names.' => ['az' => 'Ən az :n şəhərdədir, hərəsində :c: :names.', 'ru' => 'Меньше всего, по :c, у городов (:n): :names.'],
        'by supplier' => ['az' => 'təchizatçılar üzrə', 'ru' => 'по поставщикам'],
        'Each of the :n suppliers has :c.' => ['az' => ':n təchizatçının hər birində :c ədəd var.', 'ru' => 'У каждого из :n поставщиков по :c.'],
        ':n suppliers share the first place with :c each.' => ['az' => ':n təchizatçı :c ədədlə birinci yeri bölüşür.', 'ru' => ':n поставщиков делят первое место, у каждого по :c.'],
        'None of your quotations has been decided yet.' => ['az' => 'Təkliflərinizin heç biri üzrə hələ qərar verilməyib.', 'ru' => 'Ни по одному вашему предложению ещё не принято решение.'],
        ':won won of :n decided' => ['az' => 'qərar verilmiş :n təklifdən :won qalib', 'ru' => ':won выиграно из :n решённых'],
        'Still waiting for a decision: :n.' => ['az' => 'Hələ qərar gözləyən: :n.', 'ru' => 'Ещё ждут решения: :n.'],
        'No request you are invited to is open now.' => ['az' => 'Dəvət olunduğunuz açıq sorğu hazırda yoxdur.', 'ru' => 'Сейчас нет открытых запросов, на которые вас пригласили.'],
        'You have sent a quotation for it.' => ['az' => 'Bu sorğuya təklif göndərmisiniz.', 'ru' => 'Вы уже отправили предложение по нему.'],
        'You have not sent a quotation for it yet.' => ['az' => 'Bu sorğuya hələ təklif göndərməmisiniz.', 'ru' => 'Вы ещё не отправили предложение по нему.'],
        'No awards in :year.' => ['az' => ':year ilində qalib seçilmiş sorğu yoxdur.', 'ru' => 'В :year году победителей не выбирали.'],
        'awarded above it by :sum' => ['az' => 'qalib qiyməti ondan :sum çoxdur', 'ru' => 'победитель дороже на :sum'],
        ':n awarded requests' => ['az' => ':n qalib seçilmiş sorğu', 'ru' => 'запросов с победителем: :n'],
        ':n of them have no budget and are not counted against budget.' => ['az' => 'Onlardan :n sorğunun büdcəsi yoxdur, büdcə ilə müqayisəyə daxil edilmir.', 'ru' => 'У :n из них нет бюджета, в сравнение с бюджетом они не входят.'],
        'The :n with the most saved are shown.' => ['az' => 'Ən çox qənaət olunan :n sorğu göstərilir.', 'ru' => 'Показаны :n запросов с наибольшей экономией.'],
        'Count' => ['az' => 'Sayı', 'ru' => 'Количество'],
        'Total' => ['az' => 'Cəmi', 'ru' => 'Сумма'],
        'Average' => ['az' => 'Orta', 'ru' => 'Среднее'],
        'Biggest' => ['az' => 'Ən böyük', 'ru' => 'Самый крупный'],
        'Most expensive' => ['az' => 'Ən bahalı', 'ru' => 'Самый дорогой'],
        'Cheapest' => ['az' => 'Ən ucuz', 'ru' => 'Самый дешёвый'],
        'Smallest' => ['az' => 'Ən kiçik', 'ru' => 'Самый маленький'],
        'Total ceiling' => ['az' => 'Tavan məbləği cəmi', 'ru' => 'Сумма потолков'],
        'Released so far' => ['az' => 'İndiyədək buraxılıb', 'ru' => 'Выбрано на сегодня'],
        'Still free' => ['az' => 'Qalıq (hələ istifadə oluna bilər)', 'ru' => 'Остаток (ещё можно выбрать)'],
        'Still free on active contracts' => ['az' => 'Aktiv müqavilələr üzrə qalıq (hələ istifadə oluna bilər)', 'ru' => 'Остаток по действующим договорам (ещё можно выбрать)'],
        'By status' => ['az' => 'Statuslara görə', 'ru' => 'По статусам'],
        'Period' => ['az' => 'Dövr', 'ru' => 'Период'],
        'Counted by' => ['az' => 'Tarix', 'ru' => 'По дате'],
        'Filter' => ['az' => 'Filtr', 'ru' => 'Фильтр'],
        'Open tasks' => ['az' => 'Açıq tapşırıqlar', 'ru' => 'Открытые задачи'],
        'Tasks done' => ['az' => 'Görülmüş tapşırıqlar', 'ru' => 'Выполненные задачи'],
        'Task' => ['az' => 'Tapşırıq', 'ru' => 'Задача'],
        'Deliver to' => ['az' => 'Çatdırılma yeri', 'ru' => 'Куда доставить'],
        'Pick the goods' => ['az' => 'Malları yığın', 'ru' => 'Собрать товар'],
        'Deliver to the buyer' => ['az' => 'Alıcıya çatdırın', 'ru' => 'Доставить покупателю'],
        'By status' => ['az' => 'Statuslar üzrə', 'ru' => 'По статусам'],
        'Acknowledged or on the way: :n; not acknowledged by the supplier yet: :m.' => ['az' => 'Təsdiqlənib və ya yoldadır: :n; təchizatçı hələ təsdiqləməyib: :m.', 'ru' => 'Подтверждены или в пути: :n; поставщик ещё не подтвердил: :m.'],
        'In stock' => ['az' => 'Stokda', 'ru' => 'В наличии'],
        'Your store' => ['az' => 'Sizin mağaza', 'ru' => 'Ваш магазин'],
        'In stock in the shop' => ['az' => 'Mağazada stokda', 'ru' => 'В наличии в магазине'],
        ':n sellers' => ['az' => ':n satıcı', 'ru' => 'продавцов: :n'],
        'Seller' => ['az' => 'Satıcı', 'ru' => 'Продавец'],
        'Lowest price' => ['az' => 'Ən aşağı qiymət', 'ru' => 'Самая низкая цена'],
        'Open the shop' => ['az' => 'Mağazanı açın', 'ru' => 'Открыть магазин'],
        'Products with stock reserved' => ['az' => 'Ehtiyatı rezerv olunmuş məhsullar', 'ru' => 'Товары с резервом'],
        'units in all' => ['az' => 'vahid cəmi', 'ru' => 'единиц всего'],
        'No product has stock reserved right now.' => ['az' => 'Hazırda heç bir məhsulun ehtiyatı rezerv olunmayıb.', 'ru' => 'Сейчас ни один товар не зарезервирован.'],
        'Paid (invoices of these orders)' => ['az' => 'Ödənilib (bu sifarişlərin hesab-fakturaları)', 'ru' => 'Оплачено (счета этих заказов)'],
        'Paid' => ['az' => 'Ödənilib', 'ru' => 'Оплачено'],
        'Invoiced, not paid yet' => ['az' => 'Hesab-faktura verilib, hələ ödənilməyib', 'ru' => 'Выставлено, ещё не оплачено'],
        'Orders with no invoice yet' => ['az' => 'Hələ hesab-fakturası olmayan sifarişlər', 'ru' => 'Заказы без счёта'],
        ':n invoices' => ['az' => ':n hesab-faktura', 'ru' => 'счетов: :n'],
        'Request' => ['az' => 'Sorğu', 'ru' => 'Запрос'],
        'Delivery days' => ['az' => 'Çatdırılma günü', 'ru' => 'Дней поставки'],
        'hidden until quoting closes' => ['az' => 'təkliflər bağlanana qədər gizlidir', 'ru' => 'скрыто до закрытия приёма'],
        'rating' => ['az' => 'reytinq', 'ru' => 'рейтинг'],
        'amount' => ['az' => 'məbləğ', 'ru' => 'сумма'],
        'city' => ['az' => 'şəhər', 'ru' => 'город'],
        'category' => ['az' => 'kateqoriya', 'ru' => 'категория'],
        'sealed' => ['az' => 'möhürlü', 'ru' => 'запечатанные'],
        'catalogue' => ['az' => 'kataloq', 'ru' => 'каталожные'],
        'request still open' => ['az' => 'sorğu hələ açıqdır', 'ru' => 'запрос ещё открыт'],
        'late' => ['az' => 'gecikən', 'ru' => 'просроченные'],
        'not delivered yet' => ['az' => 'hələ çatdırılmayıb', 'ru' => 'ещё не доставлены'],
        'open' => ['az' => 'açıq', 'ru' => 'открытые'],
        'open action plan' => ['az' => 'tədbir planında açıq işi olan', 'ru' => 'с открытыми мерами в плане'],
        'invoice paid' => ['az' => 'fakturası ödənilmiş', 'ru' => 'оплачен по счёту'],
        'on average :n per order' => ['az' => 'sifariş başına orta hesabla :n', 'ru' => 'в среднем :n на заказ'],
        'Quotations received' => ['az' => 'Alınan təkliflər', 'ru' => 'Получено предложений'],
        'Our quotations' => ['az' => 'Təkliflərimiz', 'ru' => 'Наши предложения'],
        'on average :n per request' => ['az' => 'sorğu başına orta hesabla :n', 'ru' => 'в среднем :n на запрос'],
        'not acknowledged yet' => ['az' => 'hələ təsdiqlənməyib', 'ru' => 'ещё не подтверждены'],
        'not invoiced yet' => ['az' => 'hələ fakturalanmayıb', 'ru' => 'счёт ещё не выставлен'],
        'waiting for your action' => ['az' => 'sizin addımınızı gözləyir', 'ru' => 'ждут ваших действий'],
        'awaiting approval' => ['az' => 'təsdiq gözləyir', 'ru' => 'на согласовании'],
        'overdue' => ['az' => 'vaxtı keçib', 'ru' => 'просрочены'],
        'unpaid' => ['az' => 'ödənilməyib', 'ru' => 'не оплачены'],
        'invited' => ['az' => 'dəvət olunduğunuz', 'ru' => 'с приглашением'],
        'expiring' => ['az' => 'bitən', 'ru' => 'истекают'],
        'mine' => ['az' => 'mənim', 'ru' => 'мои'],
        'Drafts' => ['az' => 'Qaralamalar', 'ru' => 'Черновики'],
        'Requests for quotation' => ['az' => 'Təklif sorğuları', 'ru' => 'Запросы котировок'],
        'Purchase orders' => ['az' => 'Satınalma sifarişləri', 'ru' => 'Заказы на закупку'],
        'Requisitions' => ['az' => 'Daxili tələblər', 'ru' => 'Заявки'],
        'Contracts' => ['az' => 'Müqavilələr', 'ru' => 'Договоры'],
        'not counting' => ['az' => 'nəzərə alınmadan', 'ru' => 'без учёта'],
        'all time' => ['az' => 'bütün dövr', 'ru' => 'за всё время'],
        'Date created' => ['az' => 'yaradılma tarixi', 'ru' => 'дата создания'],
        'Date paid' => ['az' => 'ödəniş tarixi', 'ru' => 'дата оплаты'],
        'Due date' => ['az' => 'ödəniş müddəti', 'ru' => 'срок оплаты'],
        'Due by' => ['az' => 'son tarix', 'ru' => 'срок'],
        'Date delivered' => ['az' => 'çatdırılma tarixi', 'ru' => 'дата доставки'],
        'Date cancelled' => ['az' => 'ləğv tarixi', 'ru' => 'дата отмены'],
        'Average rating' => ['az' => 'Orta reytinq', 'ru' => 'Средний рейтинг'],
        'rated' => ['az' => 'qiymətləndirilən', 'ru' => 'с оценкой'],
        'These figures are not available to you' => ['az' => 'Bu rəqəmlər sizə əlçatan deyil', 'ru' => 'Эти цифры вам недоступны'],
        'Date confirmed' => ['az' => 'təsdiq tarixi', 'ru' => 'дата подтверждения'],
        'Date ready' => ['az' => 'hazır olma tarixi', 'ru' => 'дата готовности'],
        'Date decided' => ['az' => 'qərar tarixi', 'ru' => 'дата решения'],
        'Date acknowledged' => ['az' => 'qəbul tarixi', 'ru' => 'дата принятия'],
        'Date shipped' => ['az' => 'yola salınma tarixi', 'ru' => 'дата отгрузки'],
        'Date issued' => ['az' => 'göndərilmə tarixi', 'ru' => 'дата отправки'],
        'Expected delivery' => ['az' => 'gözlənilən çatdırılma', 'ru' => 'ожидаемая поставка'],
        'Date published' => ['az' => 'dərc tarixi', 'ru' => 'дата публикации'],
        'Date awarded' => ['az' => 'qalib seçilmə tarixi', 'ru' => 'дата выбора победителя'],
        'Deadline' => ['az' => 'son tarix', 'ru' => 'срок подачи'],
        'Date submitted' => ['az' => 'təqdim tarixi', 'ru' => 'дата подачи'],
        'End date' => ['az' => 'bitmə tarixi', 'ru' => 'дата окончания'],
        'Start date' => ['az' => 'başlama tarixi', 'ru' => 'дата начала'],
        'Needed by' => ['az' => 'lazım olan tarix', 'ru' => 'нужно к'],
        'Date approved' => ['az' => 'təsdiq tarixi', 'ru' => 'дата одобрения'],
        ':n days left, until :date.' => ['az' => ':date tarixinədək :n gün qalıb.', 'ru' => 'Осталось :n дн., до :date.'],
        'Today is the day: :date.' => ['az' => 'Bu gündür: :date.', 'ru' => 'Это сегодня: :date.'],
        ':n days late: the date was :date.' => ['az' => ':n gün gecikir: tarix :date idi.', 'ru' => 'Опоздание :n дн.: срок был :date.'],
        ':n days ago: the date was :date.' => ['az' => ':n gün əvvəl: tarix :date idi.', 'ru' => ':n дн. назад: дата была :date.'],
        'Quotes received: :n' => ['az' => 'Gələn təkliflər: :n', 'ru' => 'Получено котировок: :n'],
        'Suppliers invited: :n' => ['az' => 'Dəvət olunan təchizatçılar: :n', 'ru' => 'Приглашено поставщиков: :n'],
        'Invited, no quote yet: :n' => ['az' => 'Dəvət olunub, hələ təklif verməyib: :n', 'ru' => 'Приглашены, но ещё не подали: :n'],
        'Budget' => ['az' => 'Büdcə', 'ru' => 'Бюджет'],
        'Already marked expired, with an end date in this period: :list.' => ['az' => 'Bu dövrdə bitmə tarixi olan, lakin artıq bitmiş kimi qeyd olunanlar: :list.', 'ru' => 'Уже отмечены как истёкшие, с датой окончания в этом периоде: :list.'],
        'Drafts with a date in this period, not sent yet: :n.' => ['az' => 'Bu dövrdə tarixi olan, hələ göndərilməmiş qaralamalar: :n.', 'ru' => 'Черновики с датой в этом периоде, ещё не отправлены: :n.'],
        'Added last' => ['az' => 'Ən son əlavə olunan', 'ru' => 'Добавлен последним'],
        'Added first' => ['az' => 'İlk əlavə olunan', 'ru' => 'Добавлен первым'],
        ':n were added on the same day: :date.' => ['az' => ':n qeyd eyni gündə əlavə olunub: :date.', 'ru' => 'Записей, добавленных в один и тот же день: :n (:date).'],
        'of :n in total' => ['az' => 'cəmi :n qeyddən', 'ru' => 'из :n всего'],
        'Difference' => ['az' => 'Fərq', 'ru' => 'Разница'],
        'Stall' => ['az' => 'Stend', 'ru' => 'Место'],
        'Rating' => ['az' => 'Reytinq', 'ru' => 'Рейтинг'],
        'Market' => ['az' => 'Bazar', 'ru' => 'Рынок'],
        'City' => ['az' => 'Şəhər', 'ru' => 'Город'],
        'Address' => ['az' => 'Ünvan', 'ru' => 'Адрес'],
        'Phone' => ['az' => 'Telefon', 'ru' => 'Телефон'],
        'Lead time' => ['az' => 'Çatdırılma müddəti', 'ru' => 'Срок поставки'],
        'Smallest order' => ['az' => 'Minimum sifariş', 'ru' => 'Минимальный заказ'],
        'Stock of all products' => ['az' => 'Bütün malların qalığı', 'ru' => 'Остатки по всем товарам'],
        'Average price' => ['az' => 'Orta qiymət', 'ru' => 'Средняя цена'],
        'Priced above :p' => ['az' => 'Qiyməti :p-dən yuxarı', 'ru' => 'Дороже :p'],
        'Priced below :p' => ['az' => 'Qiyməti :p-dən aşağı', 'ru' => 'Дешевле :p'],
        'Average delivery time' => ['az' => 'Orta çatdırılma müddəti', 'ru' => 'Средний срок поставки'],
        'Fastest delivery' => ['az' => 'Ən tez çatdırılma', 'ru' => 'Самый короткий срок поставки'],
        'Slowest delivery' => ['az' => 'Ən gec çatdırılma', 'ru' => 'Самый долгий срок поставки'],
        'days' => ['az' => 'gün', 'ru' => 'дн.'],
        'From order to delivery' => ['az' => 'Sifarişdən çatdırılmaya qədər', 'ru' => 'От заказа до доставки'],
        'From sending to delivery' => ['az' => 'Göndərilmədən çatdırılmaya qədər', 'ru' => 'От отправки до доставки'],
        'From invoice to payment' => ['az' => 'Hesab-fakturadan ödənişə qədər', 'ru' => 'От счёта до оплаты'],
        'From publishing to award' => ['az' => 'Dərcdən qalib seçilənə qədər', 'ru' => 'От публикации до выбора победителя'],
        'From request to decision' => ['az' => 'Tələbdən qərara qədər', 'ru' => 'От заявки до решения'],
        'on average :n days' => ['az' => 'orta hesabla :n gün', 'ru' => 'в среднем :n дн.'],
        'records' => ['az' => 'qeyd', 'ru' => 'записей'],
        'fastest' => ['az' => 'ən tez', 'ru' => 'быстрее всего'],
        'slowest' => ['az' => 'ən gec', 'ru' => 'дольше всего'],
        'Winning quote' => ['az' => 'Qalib təklif', 'ru' => 'Выигравшая котировка'],
        'Saved against the budget' => ['az' => 'Büdcəyə qənaət', 'ru' => 'Экономия к бюджету'],
        'Over the budget' => ['az' => 'Büdcədən artıq', 'ru' => 'Превышение бюджета'],
        'The prices of a sealed request open when quoting closes.' => ['az' => 'Möhürlü sorğunun qiymətləri təklif qəbulu bitəndə açılır.', 'ru' => 'Цены запечатанного запроса открываются после окончания приёма котировок.'],
        'Ceiling' => ['az' => 'Tavan', 'ru' => 'Потолок'],
        'Released' => ['az' => 'Buraxılıb', 'ru' => 'Выбрано'],
        'Amount' => ['az' => 'Məbləğ', 'ru' => 'Сумма'],
        'Supplier' => ['az' => 'Təchizatçı', 'ru' => 'Поставщик'],
        'Status' => ['az' => 'Status', 'ru' => 'Статус'],
        'Invoices paid on time' => ['az' => 'Vaxtında ödənilmiş hesab-fakturalar', 'ru' => 'Счета, оплаченные в срок'],
        'Paid by the due date: :n of :all paid invoices (:p%).' => ['az' => 'Son ödəniş tarixinədək ödənilib: :all ödənilmiş hesab-fakturadan :n (:p%).', 'ru' => 'Оплачено до срока: :n из :all оплаченных счетов (:p%).'],
        'Figures for the records you can see.' => ['az' => 'Rəqəmlər görə bildiyiniz qeydlər üzrədir.', 'ru' => 'Цифры по записям, которые вы можете видеть.'],
        'This year' => ['az' => 'Bu il', 'ru' => 'Этот год'],
        'Open the list' => ['az' => 'Siyahını açın', 'ru' => 'Открыть список'],
        'On hand' => ['az' => 'Anbarda', 'ru' => 'В наличии'],
        'Earliest' => ['az' => 'Ən tez', 'ru' => 'Раньше всех'],
        'Latest' => ['az' => 'Ən gec', 'ru' => 'Позже всех'],
        'The first :n are shown.' => ['az' => 'İlk :n göstərilir.', 'ru' => 'Показаны первые :n.'],
        'Reserved' => ['az' => 'Rezervdə', 'ru' => 'В резерве'],
        'Free' => ['az' => 'Sərbəst', 'ru' => 'Свободно'],
        'Price' => ['az' => 'Qiymət', 'ru' => 'Цена'],
        'Product' => ['az' => 'Məhsul', 'ru' => 'Товар'],
        'Units sold' => ['az' => 'Satılan miqdar', 'ru' => 'Продано единиц'],
        'products' => ['az' => 'məhsul', 'ru' => 'товаров'],
        'orders' => ['az' => 'sifariş', 'ru' => 'заказов'],
        'Marketplace orders that were not cancelled.' => ['az' => 'Ləğv olunmamış bazar sifarişləri üzrə.', 'ru' => 'По заказам маркетплейса, которые не отменены.'],
        'Products on sale' => ['az' => 'Satışda olan məhsullar', 'ru' => 'Товары в продаже'],
        'with stock' => ['az' => 'stoku olan', 'ru' => 'с остатком'],
        'All products of the store' => ['az' => 'Mağazanın bütün məhsulları', 'ru' => 'Все товары магазина'],
    ];

    private string $lang = 'en';

    private string $q = '';

    /** The question as it was written (for numbers with a decimal point). */
    private string $raw = '';

    /** Whether the question asks how many ("neçə", not "necə"), as answer() read it. */
    private bool $howMany = false;

    /** Set while the figures of each of two periods are worked out (comparePeriods). */
    private bool $comparing = false;

    /** The args of the answer before (its ctx), for the store's follow-ups. */
    private array $beforeArgs = [];

    /** "Which supplier has the most open orders?": the records counted and added up for each supplier, ranked. */
    private bool $perSupplier = false;

    /** The type of the records being answered about, for the words of their dates. */
    private ?string $entityNow = null;

    /** Money of marketplace orders asked ("sales in June", "how much did I spend in the marketplace"): cancelled ones left out. */
    private bool $notCancelled = false;

    /** The orders counted are those of the Spend page: no drafts, no cancelled ones. */
    private bool $notDraft = false;

    /** "more than 70 days overdue": how many days past its date a late or overdue record must be. */
    private int $overDays = 0;

    private bool $perCity = false;

    private bool $perCategory = false;

    private bool $perMonth = false;

    /** @var list<string> the months asked before, for a comparison per month */
    private array $seen = [];

    /** "Who created them?" after a list: the records counted for each person who made them. */
    private bool $perOwner = false;

    /** @param  array|null  $before  what the previous answer was about (its ctx) */
    /** The question names a period the figures count by ("in July", "since March", "Q3", "this year"): plain counters step aside. */
    /** Whether a folded word is the name of a town of the country in any of its spellings ("загатале", "ganja", "sumqayıtda"). */
    public static function placeWord(string $w): bool
    {
        static $re = null;
        $re ??= '~^(?:'.implode('|', [...array_keys(self::CITY_NAMES), ...array_values(self::CITY_NAMES)]).')\w*$~u';

        return (bool) preg_match($re, $w);
    }

    public function namesPeriod(string $question): bool
    {
        return $this->period('order', AskService::plain($question), [])[0] !== null;
    }

    public function answer(User $user, string $question, string $lang, ?array $before = null): ?array
    {
        $this->lang = $lang;
        $this->notCancelled = false;
        $this->notDraft = false;
        // "bir neçə" is "several", not "how many": "bir neçə təchizatçıdan qiymət istəmək".
        $question = (string) preg_replace('~\bbir\s+ne[çc][əe]\b~iu', 'bir sıra', $question);
        $q = AskService::plain($question);
        foreach (self::PHRASES as $re => $to) {
            $q = (string) preg_replace($re, $to, $q);
        }
        // "neçə" (how many) and "necə" (how) differ by one letter people leave out: typed with ç it is a count; without, a
        // count only beside "var", "dənə", a past form ("olunub", "gəlib") or "gün".
        $howMany = (preg_match('~neç[əe]~iu', $question) && ! preg_match('~ nece (?:\S+ ){0,3}?(?:\S+(?:eyim|ayim)|edim|verim|yazim|qoyum|edek|verek)(?: |$)~u', $q))
            || (preg_match('~ nece ~u', $q) && preg_match('~ nece (?:\S+ ){0,4}?(?:var|vardir|varmi|dene|eded|gun|gundur|defe|faiz|bitir\w*|bitecek|qurtarir|baglanir|gore bil\w*|gorur\w*|gorunur|umumilikde|cemi|toplam|gozleyir|gozleyen|gozlemede|bekleyir|qalib|qalir|qalan|islenir|davam edir|aktivdir|aciqdir|\S+(?:ib|ub|ıb|ub|ub|lib|lub|nib|nub)|\S+(?:mis|mus))~u', $q) && ! preg_match('~ nece (?:\S+ ){0,3}?(?:\S+(?:eyim|ayim|maq|mek|yaq|yek)|edim|edek|edirem|yazim|verim|qoyum|alim|baxim|gorum|acim|yaradim|yaradaq|gonderim|gonderek|yollayim|yollayaq)(?: |$)~u', $q));
        // "nece techizatcinin reytinqi 4.5-den yuxaridir": a number after it, or a state ending in -dir, counts.
        // "necə" written with its own letters is "how", never "neçə".
        $howMany = $howMany || (preg_match('~ nece (?:\S+ ){0,4}?(?:\S*\d\S*|(?!mumkun|lazim|olar|vacib)\S+(?:dir|dur))(?: |$)~u', $q) && ! preg_match(self::HOW, $q) && ! preg_match('~nec[əƏ]~u', $question));
        // "hazırda neçə …", "indi neçə …", "bu gün neçə …": now, how many.
        $howMany = $howMany || (bool) preg_match('~ (?:hazirda|indi|hal hazirda|bu gun|cari) nece ~u', $q);
        // "qalıb" (is left) is not "qalib" (the winner), though both fold to the same letters.
        if (preg_match('~qalıb~iu', $question) && ! preg_match('~qalib~iu', $question)) {
            $q = (string) preg_replace('~ qalib ~u', ' qalir ', $q);
        }
        $this->q = $q;
        $this->raw = $question;
        $this->howMany = $howMany;
        $this->overDays = preg_match('~ (?:more than|over|at least|longer than|beyond) (\d{1,3}) days?| (\d{1,3}) (?:gunden|gun) (?:cox|artiq|yuxari|artig)| (?:более|больше|свыше|дольше) (?:чем )?(?:на )?(\d{1,3}) (?:дн|ден)~u', $q, $od)
            ? (int) max(array_map('intval', array_slice($od, 1))) : 0;
        // "С каким поставщиком больше всего расходов?", "which vendor did we spend the most with?": the Spend page's ranking
        // of suppliers (AskData), not a count of suppliers.
        if ($user->allowed('spend')
            && preg_match('~ (?:supplier\w*|vendor\w*|techizatci\w*|postavs\w*|поставщик\w*|firma\w*|фирм\w*) ~u', $q)
            && preg_match('~ (?:spend|spent|xerc\w*|расход\w*|потрат\w*|pul|money|деньг\w*|денег) ~u', $q)
            && preg_match('~ (?:most|biggest|largest|top|en cox|en boyuk|больше всего|наибольш\w*|самы\w* больш\w*) ~u', $q)) {
            return null;
        }
        $this->perSupplier = false;
        $this->perCity = false;
        $this->perCategory = false;
        $this->perMonth = false;
        $this->perOwner = false;
        if ((preg_match(self::HOW, $q) || preg_match('~ (?:harda|haraya|hara|where (?:do|can|should|would) (?:i|we)|isteyirem|istiyirem|i want to|i wanna|хочу|хотим|где (?:мне|я|нам|можно)|как (?:мне|нам|можно)) ~u', $q))
            && ! $howMany && ! preg_match(self::COUNT, $q) && ! $this->figureAsk($q)
            // "I want to see my orders from this year", "хочу посмотреть свои заказы", "bu ayın sifarişlərini görmək istəyirəm":
            // a wish to see records is a list of them, not a how-to.
            && ! (preg_match('~ (?:i want to|i d like to|i wanna|we want to|хочу|хотим|isteyirem|isteyirik|istiyirem) ~u', $q)
                && preg_match('~ (?:see|view|look at|посмотр\w*|увидеть|видеть|просмотр\w*|gorm\w*|baxmaq) ~u', $q)
                && ! preg_match('~ (?:where|how|can i|can we|could i|possible|harda|hara|haradan|nece|olar\w*|mumkun\w*|где|как|куда|можно|compare|side by side|yan yana|muqayis\w*|сравн\w*) ~u', $q))) {
            return null;
        }
        // "какой код НДС ставить на строку заказа?", "which category should I pick?", "hansı vergi kodunu seçməliyəm?":
        // what to choose when filling something in is a how-to, not a list of records.
        if (! $howMany && ! preg_match(self::COUNT, $q) && preg_match('~ (?:ставить|поставить|выбрать|выбирать|указать|указывать|вписать|назначать|задавать|should i (?:put|choose|pick|select|use)|do i (?:put|choose|pick|select)|to (?:choose|pick|select)|secmeliy\w*|secim|secmek|seceyim|qoymaliy\w*|qoyum|yazmaliy\w*) ~u', $q)) {
            return null;
        }
        // The tasks of a store (picking and delivering marketplace orders), for the people of that store.
        // "what do I still have to deliver?", "hansı sifarişi hələ çatdırmalıyam?", "что мне ещё отвезти?": the open tasks too.
        $duty = '(?:still (?:have|need) to|have to|need to|must|should i|do i (?:still )?(?:have|need) to)(?: \w+)? (?:deliver|pick|pack|collect|take)|(?:catdir|apar|yig|qablasdir|hazirla)\w*(?:maliyam|meliyem|maliyiq|meliyik|mali|meli)|(?:мне|нам) (?:ещ[её] )?(?:нужно |надо )?(?:доставить|отвезти|собрать|упаковать|отнести)|(?:доставить|отвезти|собрать|упаковать|собирать|отвозить|развозить)(?: мне| нам)?(?: ещ[её])?|bu gunku is\w*|bugunku is\w*|today s (?:work|jobs?)|сегодняшн\w* (?:работ|дел)\w*';
        // "How many tasks have I finished?" → "when did I do the last one?": the same tasks, done ones still.
        if (in_array($user->role, ['seller', 'market_worker'], true) && $user->store_id && ($before['args']['entity'] ?? null) === 'task'
            && count(AskService::words($question)) <= 7) {
            return $this->tasks($user, $q.(($before['args']['done'] ?? false) && ! preg_match('~ (?:open|left|remaining|still|aciq|qalan|hele|открыт\w*|оста\w*|ещ[её]) ~u', $q) ? ' done ' : ''));
        }
        if (in_array($user->role, ['seller', 'market_worker'], true) && $user->store_id && preg_match('~ (?:task\w*|tapsiriq\w*|tapsirig\w*|tapşırıq\w*|is\w* (?:var|qalib)|задач\w*|задани\w*|to do|todo|'.$duty.') ~u', $q)) {
            return $this->tasks($user, $q);
        }
        // "which supplier city is second by spend?", "какой месяц самый дорогой?", "hansı şöbə ən çox xərcləyib?": records
        // grouped by a month, a city or a department, at the place asked.
        if ($grouped = $this->grouped($user, $question, $q)) {
            return $grouped;
        }
        // "Thomas Bennett hansı sifarişlərin malını yığıb?", "сколько штук я собрал?": the marketplace orders a store worker
        // picked or delivered, and the units in them.
        if ($worked = $this->workerOrders($user, $question, $q)) {
            return $worked;
        }
        // Totals across records of another kind: invoices in payment runs, release orders on contracts, the money still
        // free under contracts, approvals someone signed, a seller's offers.
        if ($more = $this->payrunInvoices($user, $q) ?? $this->releases($user, $q) ?? $this->contractsLeft($user, $q) ?? $this->approvalsBy($user, $q) ?? $this->offerFigures($user, $q)) {
            return $more;
        }
        // KPIs of the reports page: on-time delivery, response rate, quotations per request, request to award.
        if ($both = $this->comparePeriods($user, $question, $q, $lang, $before)) {
            return $both;
        }
        if ($kpi = $this->kpi($user, $q)) {
            return $kpi;
        }
        if ($own = $this->supplierFigures($user, $q, $howMany)) {
            return $own;
        }
        // The Savings page: what the awarded requests of a year saved against their budget and the average quotation.
        if (! preg_match('~\b[A-Za-z]{2,4}-[A-Za-z0-9-]*\d~', $question) && ($saved = $this->savings($user, $q, $before))) {
            return $saved;
        }
        $want = [
            'count' => $howMany || preg_match(self::COUNT, $q),
            'sum' => (bool) preg_match(self::SUM, $q),
            'avg' => (bool) preg_match(self::AVG, $q),
            'max' => (bool) preg_match(self::MAX, $q),
            'min' => (bool) preg_match(self::MIN, $q),
            'days' => (bool) preg_match(self::DAYS, $q),
        ];
        // "Какая доля счетов оплачена?", "neçə faizi": a share is a count against a count.
        if (str_contains($question, '%') || preg_match('~ (?:what %|what percent\w*|percentage|what share|what proportion|nece faiz\w*|neçe faiz\w*|faizi|какая доля|какой процент|сколько процентов|доля|share of) ~u', ' '.str_replace('%', ' %', $q).' ')) {
            $want['count'] = true;
        }
        // A store: products on sale, the stock of one product, the dearest and the cheapest ("which one is the cheapest?"
        // after the products were shown).
        $afterProducts = ($before['tool'] ?? null) === 'stats' && ($before['args']['entity'] ?? null) === 'product';
        $this->beforeArgs = $afterProducts ? (array) ($before['args'] ?? []) : [];
        $howTo = (preg_match('~nec[əƏ]~u', $question) || (str_contains($q, ' nece ') && ! $howMany) || preg_match(self::HOW, $q)) && ! $howMany && ! preg_match(self::COUNT, $q) && ! $this->figureAsk($q);
        // "Below reorder level", "bitmək üzrədir", "заканчиваются": stock to reorder (AskRank).
        if (preg_match('~ (?:reorder\w*|running low|run(?:ning)? out|almost out|bitmek uzre\w*|bitir|azalir|az qalib|az qalan|tukenir|заканчива\w*|на исходе|дозаказ\w*|ниже (?:уровня|минимум)\w*|below (?:the )?(?:reorder|minimum)\w*) ~u', $q)
            && preg_match('~ (?:products?|items?|goods|stock|mehsul\w*|mallar\w*|anbar\w*|ehtiyat\w*|товар\w*|продукт\w*|склад\w*|запас\w*|остат\w*) ~u', $q)) {
            return null;
        }
        // "Ən çox qalan məhsul", "which product has the most stock left": products by stock on hand (AskRank).
        if (preg_match('~ (?:products?|items?|goods|mehsul\w*|mallar\w*|товар\w*|продукт\w*) ~u', $q) && preg_match(AskRank::ONHAND, ' '.$q.' ')) {
            return null;
        }
        // "Most ordered products", "ən çox satılan məhsullar", "худшие товары": products ranked (AskRank), not orders counted.
        if (preg_match('~ (?:products?|items?|goods|mehsul\w*|mallar\w*|товар\w*|продукт\w*) ~u', $q) && preg_match('~ (?:most|best|worst|top|least|weakest|en cox|en az|en yaxsi|en zeif|en pis|lucsh\w*|лучш\w*|худш\w*|чаще|реже|больше всего|меньше всего|самы\w* (?:продаваем|популярн|ходов)\w*|satilan|сатилан) ~u', $q)
            && ! preg_match('~ (?:expensive|priciest|cheap\w*|price\w*|bahali|ucuz\w*|qiymet\w*|дорог\w*|дешев\w*|дешёв\w*|цен\w*|stock|left|remaining|qalan|qalib|stok\w*|anbar\w*|остал\w*|остат\w*|запас\w*|склад\w*) ~u', $q)
            && ! preg_match('~\b[A-Za-z]{2,4}-[A-Za-z0-9-]*\d~', $question) && ! $afterProducts) {
            return null;
        }
        if (! $howTo && ($store = $this->store($user, $q, $want, $howMany, $afterProducts))) {
            return $store;
        }
        // One record by its number: the days to or past its date, its quotes, what is left of it.
        if (preg_match('~\b([A-Za-z]{2,4}-[A-Za-z0-9]+(?:-[A-Za-z0-9]+)*)\b~', $question, $m) && preg_match('~\d~', $m[1])) {
            return $this->ofRecord($user, strtoupper(preg_replace('~-(?:y[aeə]?|da|d[eə]|n[iı]n|nin|un|in|ya|ye|nu|ni)$~iu', '', $m[1])), $q, $want);
        }
        $words = count(AskService::words($question));
        // The document of the conversation: "how many days until delivery is due?", "who has the best price?".
        if ($words <= 9 && ($prev = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', \App\Support\UserTime::now()->subMinutes(max(1, (int) config('services.assistant.context_minutes', 60))))->latest('id')->first())
            && ($number = AskService::previousNumber($prev, $q)) && ($a = $this->ofRecord($user, $number, $q, $want))) {
            return $a;
        }
        // Amendments of contracts, RFIs, BAFO rounds, the questions of RFQs, stock counts, warehouses, store tasks, exchange rates:
        // registers of their own, never counted as the contracts or requests whose name they carry.
        if (! $howTo && ($speed = $this->deliverySpeed($user, $q, $before))) {
            return $speed;
        }
        if (! $howTo && preg_match(self::REGISTERS, $q) && ($other = $this->others($user, $q, (bool) $howMany, true))) {
            return $other;
        }
        // "How many stores?" → "and markets?", "bəs bazarlar?": the other register of the same page.
        // "how many goods receipts?" → "which is the most recent?", "and the first one?": the same register.
        if (($before['args']['entity'] ?? null) === 'receipt' && count(AskService::words($question)) <= 7
            && ($this->sort($q) || $this->period('order', $q, [])[0] !== null)
            && ($other = $this->others($user, ' goods receipts '.trim($q).' ', true, false, $before['args']['period'] ?? null))) {
            return $other;
        }
        if (in_array($before['args']['entity'] ?? null, ['store', 'market'], true) && count(AskService::words($question)) <= 4
            && (($other = $this->others($user, ' how many '.trim($q).' ', true, true))
                // "bəs Qubada?": the same register, in that city.
                || (! array_key_exists('statuses', $before['args']) && ($other = $this->others($user, ' how many '.($before['args']['entity'] === 'market' ? 'markets' : 'stores').' '.trim($q).' ', true, true))))) {
            return $other;
        }
        // After a count of people: "onlardan neçəsi alıcıdır?", "а сколько продавцов?", "and the suppliers?" counts that role.
        if (($before['args']['entity'] ?? null) === 'user' && count(AskService::words($question)) <= 7
            && preg_match('~ (?:buyers?|sellers?|admins?|market workers?|field workers?|supplier users?|suppliers?|alici\w*|satici\w*|inzibatci\w*|admin\w*|bazar isci\w*|sahe isci\w*|techizatci\w*|закупщик\w*|покупател\w*|продав\w*|админ\w*|поставщик\w*|работник\w*|полев\w*) ~u', $q)
            && ($other = $this->others($user, ' how many users '.preg_replace('~ (?:techizatci\w*|поставщик\w*|suppliers?)(?= )~u', ' supplier users', $q).' ', true))) {
            return $other;
        }
        // "How many deliveries did we receive in Q2?": what was received is counted by its goods receipts, not by orders.
        if (! $howTo && preg_match('~ (?:deliveries (?:\S+ ){0,4}receiv\w*|received deliveries|deliveries received) ~u', $q)
            && ! preg_match('~ (?:late|on time|in time|overdue|early|expected|gecik\w*|vaxtinda) ~u', $q)
            && ($other = $this->others($user, ' goods receipts '.trim($q).' ', (bool) $howMany))) {
            return $other;
        }
        $entity = $this->entity($user, $q);
        // Users, goods receipts, service acts, auctions, cost centres and projects: counted as their pages show them.
        if ($entity === null && ! $howTo && ($other = $this->others($user, $q, (bool) $howMany))) {
            return $other;
        }
        // "Orta hesabla RFQ-larıma neçə təklif gəlib?": how many quotes per request is a figure of the requests.
        if ($entity === 'quote' && $want['avg'] && ($want['count'] || $howMany) && preg_match('~ (?:rfq\w*|request\w*|sorgu\w*|tender\w*|запрос\w*|тендер\w*) ~u', $q)) {
            $entity = 'rfq';
            $want['avg'] = false;
        }
        $sort = $this->sort($q);
        // "ən tez bitən": the order of dates; "ən tez" is then not the smallest amount.
        if ($sort && in_array($sort[0], ['date', 'rating', 'used'], true)) {
            $want['min'] = $want['max'] = false;
        }
        $list = (bool) preg_match(self::LIST, $q);
        // "orders created in Q2", "noyabrda verilən sifarişlər": records of a period named with no asking word are listed.
        // "any confirmed orders in my store?", "ləğv olunmuş sifarişimiz var?": whether there are any is the list of them.
        if (! $list && ! $howTo && $entity !== null && $words <= 9 && preg_match('~ (?:var|varmi|var mi|varimi|есть|имеются|any|are there|is there|do (?:i|we) have) ~u', $q)) {
            $list = true;
        }
        if (! $list && ! $howTo && $entity !== null && $words <= 9 && $this->period($entity, $q, [])[0] !== null) {
            $list = true;
        }
        // "Открытые запросы котировок", "açıq sifarişlərim", "awarded RFQs": records named in the plural with a state are listed.
        // Overdue, unpaid and late have their own lists (AskData).
        // Longer ("orders the suppliers accepted but haven't shipped"): the plural is of the records counted themselves.
        $ownPlural = ['order' => 'orders|sifarisler\w*|заказы|заказов', 'invoice' => 'invoices|fakturalar\w*|qaimeler\w*|счета|сч[её]тов', 'rfq' => 'rfqs|requests|sorgular\w*|tenderler\w*|запросы|запросов|тендеры',
            'contract' => 'contracts|muqavileler\w*|договоры|договоров', 'requisition' => 'requisitions|telebler\w*|заявки|заявок', 'quote' => 'quotes|quotations|bids|teklifler\w*|предложения|предложений',
            'market' => 'orders|sifarisler\w*|заказы|заказов', 'assessment' => 'assessments|checks|yoxlamalar\w*|проверки|проверок'][$entity ?? ''] ?? null;
        if (! $list && ! $howTo && $entity !== null && ($words <= 6 || ($words <= 9 && $ownPlural && preg_match('~ (?:'.$ownPlural.') ~u', $q))) && (preg_match(self::PLURALS, $q) || preg_match(self::PLURALS, AskService::plain($question)))
            && ($this->namesState($entity, $q) || preg_match(self::MINE, $q) || preg_match(self::MINE_AZ, $q) || $this->extra($user, $entity, $q))
            && ! preg_match('~ (?:harada|harda|haradan|hara|where|где|куда|tapim|tapa bilerem|найти|найду|find) ~u', $q)) {
            $list = true;
        }
        // "our contracts", "müqavilələrimiz", "mağazanın sifarişləri", "наши счета": the records of one's own side named
        // alone are listed, all of them that this person sees (the first ten when there are more).
        $bareOwn = false;
        if (! $howTo && $entity !== null && $words <= 4
            && (preg_match(self::PLURALS, $q) || preg_match('~ \S+l[ae]r(?:im|imiz|in|iniz|i)\b~u', $q))
            && preg_match('~ (?:our|ours|my|bizim|menim|наш\w*|мои|моих|магазин\w*|magaza\w*|store s|shop s|the store|the shop|\S+l[ae]r(?:im|imiz)) ~u', $q)
            && ! preg_match('~ (?:how|why|where|when|what is|necə|nece|niye|niyə|harada|harda|hara|ne vaxt|как|почему|где|куда|когда|что такое) ~u', $q)) {
            $list = true;
            $bareOwn = true;
        }
        $was = $this->fromBefore($before);
        // "Bəs keçən ay?", "and in August?", "yalnız gecikənləri", "which of them is the biggest?": the records before, with
        // what this question changes. A question that names the same records with "of them", "only" also goes on from them.
        $refine = (bool) preg_match(self::REFINE, $q);
        $follow = null;
        $switched = false;
        // "а у поставщика Kür…", "bəs Qaya üçün?": the same records of another supplier.
        $otherSupplier = $was && $entity === 'supplier' && $was['entity'] !== 'supplier' && $user->isSourcing() && app(AskData::class)->supplierNamed($user, $question);
        // "у Qaya сколько заказов?" → "а сколько из них оплачены по счетам?": still the orders, paid through their invoice.
        // "…and how much of it is not invoiced yet?": the orders before without an invoice, not invoices.
        if ($was && $was['entity'] === 'order' && $entity === 'invoice' && $words <= 10 && preg_match((string) array_search(['not invoiced yet', 'uninvoiced'], self::GROUPS['order'], true), $q)
            && preg_match('~ (?:of it|of that|of this|of them|of these|bundan|ondan|bunun|onun|из этого|из них|из того|из этих|from it|from that) ~u', $q)) {
            $entity = 'order';
            $refine = true;
        }
        $through = $was && $refine && $was['entity'] === 'order' && $entity === 'invoice';
        // After spend (AskData) only a question naming its orders goes on here; "and last month?" stays with the spend.
        $fromSpend = ($before['tool'] ?? null) === 'spend';
        if ($was && $words <= 9 && (($entity === null && (! $fromSpend || $refine)) || $otherSupplier || $through || ($entity === $was['entity'] && $refine))) {
            $follow = $was;
            $entity = $was['entity'];
        }
        // "кто они?", "who are they?", "onlar kimdir?", "which ones?": the same records, listed.
        $listThem = $was && $words <= 5 && (bool) preg_match('~ (?:who are they|who are those|which ones|which are they|list them|show them|name them|onlar kim\w*|kimlerdir|hansilardir|hansilar\w*|onlari goster|siyahisini ver|кто они|кто это|какие именно|какие это|какие они|покажи их|перечисли\w*|назови их) ~u', $q);
        if ($listThem && ($entity === null || $entity === $was['entity'])) {
            $follow = $was;
            $entity = $was['entity'];
            $list = true;
        }
        // "Kür-ün sifarişləri" → "а счетов?", "bəs müqavilələri?": the same supplier (and period), other records.
        if ($follow === null && $was && $entity !== null && $entity !== $was['entity'] && $words <= 4 && ($was['supplier'] ?? null)
            && in_array($entity, ['order', 'invoice', 'contract', 'quote'], true) && in_array($was['entity'], ['order', 'invoice', 'contract', 'quote'], true)) {
            $follow = ['entity' => $entity, 'statuses' => [], 'groups' => [], 'types' => [], 'exclude' => [], 'extra' => [], 'date' => 'created_at', 'dated' => false, 'sort' => null] + $was;
            $switched = true;
        }
        // "bu il marketdə nə qədər xərcləmişəm?" → "bəs satınalma sifarişlərinə?": the same question (period, mine, what is
        // measured) of other records. Money of orders is of those sent out: drafts and cancelled ones are left out.
        if ($follow === null && $was && $entity !== null && $entity !== $was['entity'] && $words <= 5 && ! ($was['supplier'] ?? null)
            && preg_match('~^ (?:and|what about|how about|bes|ya|ve|а|и|ну а|ну и) ~u', $q)
            && in_array($entity, ['order', 'invoice', 'contract', 'market', 'requisition', 'rfq'], true) && in_array($was['entity'], ['order', 'invoice', 'contract', 'market', 'requisition', 'rfq'], true)
            && ! $this->namesState($entity, $q)) {
            $money = ! empty($was['money']) || ($was['want']['sum'] ?? false);
            $follow = ['entity' => $entity, 'statuses' => [], 'groups' => [], 'types' => [], 'exclude' => $money && $entity === 'order' ? ['draft', 'cancelled'] : [], 'extra' => [], 'date' => 'created_at', 'dated' => false, 'sort' => null, 'money' => $money && $entity === 'market'] + $was;
            $switched = true;
        }
        // A supplier after their requests: "how many did I answer?", "and won?", "bəs uduzduqlarım?" are their quotations.
        if ($was && in_array($user->role, ['supplier', 'supplier_worker'], true) && in_array($was['entity'], ['rfq', 'quote'], true)
            && $words <= 9 && ($entity === null || $entity === $was['entity'])) {
            $statuses = match (true) {
                (bool) preg_match('~ (?:lost|lose|not (?:selected|chosen)|uduz\w*|secilme\w*|qalib gelme\w*|проиграл\w*|не выбра\w*|не выиграл\w*) ~u', $q) => ['lost'],
                (bool) preg_match('~ (?:won|win|wins|qalib\w*|qazan\w*|ud(?:ub|mus|duq|dum|dug|du|an)\w*|выиграл\w*|выиграли|победил\w*) ~u', $q) => ['won'],
                // "which of those are still waiting for a decision?", "hansılarına hələ qərar verilməyib?": not decided yet.
                (bool) preg_match('~ (?:pending|waiting|undecided|no decision|not decided|still open|decision|qerar\w*|gozle\w*|hele aciq\w*|ожида\w*|решени\w*|не решен\w*|ещ[её] не выбра\w*) ~u', $q) => ['submitted'],
                (bool) preg_match('~ (?:answer\w*|respond\w*|replied|repl(?:y|ies)|quoted|submit\w*|sent|cavab\w*|teklif (?:ver|gonder|teqdim)\w*|ответил\w*|ответов|подал\w*|отправил\w*) ~u', $q) => ['submitted', 'won', 'lost'],
                default => null,
            };
            if ($statuses !== null) {
                $follow = ['entity' => 'quote', 'statuses' => $statuses, 'groups' => [], 'types' => [], 'exclude' => [], 'extra' => [], 'date' => 'created_at', 'dated' => false, 'sort' => null, 'supplier' => null, 'mine' => false] + $was;
                $entity = 'quote';
                $switched = true;
            }
        }
        // "сколько у меня черновиков?", "how many drafts do I have?", "neçə qaralamam var?": the drafts of every kind this
        // person keeps, counted per kind.
        if ($entity === null && $follow === null && $words <= 8 && preg_match('~ (?:drafts?|qaralama\w*|черновик\w*) ~u', $q)
            && ($howMany || preg_match(self::COUNT, $q) || preg_match('~ (?:any|which|what|list|show|var\w*|hansi\w*|goster\w*|есть|какие|покажи) ~u', $q))) {
            return $this->drafts($user, $q);
        }
        if ($entity === null) {
            return null;
        }
        // "Which supplier has the most open orders?", "у какого поставщика больше всего неоплаченных счетов", "hər təchizatçı üzrə
        // sifarişlər": the records of each supplier counted, for those who see every supplier. Spend shares stay AskData's.
        // After a list: "which supplier has the most?", "hansı təchizatçıda ən çoxdur?": those same records, per supplier.
        // "Кто чаще всего выигрывал?", "kim ən çox qazanıb?": who is the supplier of most of them.
        if ($was && ($follow === null || $entity === null) && ($entity === 'supplier' || ($entity === null || $entity === $was['entity']) && preg_match('~ (?:who|kim|kimde|kimin|кто|у кого|кого) ~u', $q))
            && $words <= 7 && in_array($was['entity'], ['order', 'invoice', 'contract', 'quote', 'requisition'], true)
            && preg_match('~ (?:the most|most|most often|fewest|least|en cox\w*|en az\w*|больше всего|меньше всего|больше всех|больше других|чаще всего|чаще других|реже всего) ~u', $q)) {
            $follow = $was;
            $entity = $was['entity'];
        }
        $this->perOwner = $follow !== null && $user->isSourcing() && isset(self::OWNER[$entity]) && $words <= 6
            && preg_match('~ (?:who (?:created|made|raised|opened|issued|placed|requested)|kim (?:yaradib|acib|yazib|verib|terefinden)\w*|kimler (?:yaradib|acib)|кто (?:их |это )?(?:создал|оформил|открыл|выставил|разместил|запросил)\w*|кем (?:создан|оформлен)\w*) ~u', $q);
        $whoMost = $follow !== null && preg_match('~ (?:who|kim|kimde|kimin|кто|у кого|кого) ~u', $q) && preg_match('~ (?:the most|most|most often|en cox\w*|больше всего|больше всех|чаще всего|чаще других) ~u', $q);
        $this->perSupplier = ($follow === null || $entity !== 'supplier') && $user->isSourcing() && in_array($entity, ['order', 'invoice', 'contract', 'quote', 'requisition'], true)
            && ($whoMost || preg_match('~ (?:by supplier|per supplier|each supplier|every supplier|for each supplier|supplier by supplier|her techizatci\w*|techizatcilar uzre|techizatcilara gore|techizatci uzre|по поставщик\w*|по каждому поставщик\w*|в разрезе поставщик\w*|для каждого поставщик\w*) ~u', $q)
                || (preg_match('~ (?:which|what|hansi|какой|какого|у какого|какому|кого) (?:supplier\w*|vendor\w*|techizatci\w*|postavs\w*|поставщик\w*)~u', $q)
                    && preg_match('~ (?:the most|most|fewest|least|en cox|en az|больше всего|меньше всего|больше других|наибольш\w*|наименьш\w*|biggest number|highest number) ~u', $q)
                    && ! preg_match('~ (?:spend|spent|xerc\w*|потрат\w*|расход\w*|value|deyer\w*|стоимост\w*|amount|mebleg\w*|сумм\w*|money|pul\w*|денег) ~u', $q)));
        // "Ən çox sifariş verilən şəhər hansıdır?", "в каком городе больше всего поставщиков", "orders by city": counted per city.
        $this->perCity = ! $this->perSupplier && $user->isSourcing() && in_array($entity, ['order', 'supplier'], true)
            && (bool) preg_match('~ (?:which city|what city|hansi seher\w*|hansi seherde|hansi seherden|какой город|в каком городе|каком городе|какому городу|из какого города|per city|by city|each city|every city|по городам|в разрезе город\w*|для каждого город\w*|seherler uzre|seherlere gore|her seher\w*|seher uzre|(?:en cox|en az) \w+ (?:\w+ )?seher\w*) ~u', $q);
        // "ən çox sorğu açılan kateqoriya hansıdır?", "в какой категории больше всего поставщиков", "RFQs by category": counted
        // per category, through the same table as the cities.
        $this->perCategory = ! $this->perSupplier && ! $this->perCity && $user->isSourcing() && in_array($entity, ['rfq', 'supplier', 'requisition'], true)
            && (bool) preg_match('~ (?:categor\w*|kateqor\w*|категори\w*) ~u', $q)
            && (bool) preg_match('~ (?:which|what|hansi\w*|какой|какая|какую|в какой|каком|by|per|each|every|uzre|gore|her|по|кажд\w*|most|fewest|least|en cox|en az|больше всего|меньше всего) ~u', $q)
            && ! preg_match('~ (?:spend|spent|xerc\w*|потрат\w*|расход\w*|budget\w*|budce\w*|бюджет\w*|value|deyer\w*|стоимост\w*|amount|mebleg\w*|сумм\w*|money|pul\w*|денег) ~u', $q);
        $this->perCity = $this->perCity || $this->perCategory;
        // "hansı ayda daha çox olub?", "в каком месяце больше всего заказов", "invoices by month": counted per month.
        $this->perMonth = ! $this->perSupplier && ! $this->perCity && ! $this->perMonth && in_array($entity, ['order', 'invoice', 'rfq', 'quote', 'contract', 'requisition', 'market'], true)
            && (bool) preg_match('~ (?:which month|what month|hansi ay\w*|hansi ayda|какой месяц|в каком месяце|каком месяце|by month|per month|each month|every month|monthly|month by month|aylar uzre|aylara gore|her ay\w*|ayliq|по месяцам|помесячно|за каждый месяц|в разрезе месяц\w*) ~u', $q);
        // "How many days before it is due…" with no record named asks the rules, not the records.
        $measured = (bool) array_filter(array_diff_key($want, ['days' => 1]));
        // "по какому запросу я выиграл последний раз?", "which order came last?": a superlative of date asked with "which" picks
        // its record.
        if ($sort && $sort[0] === 'date' && preg_match('~ (?:which|what|hansi|hansini|какой|какая|какое|какую|по какому|на какой|в каком|какого) ~u', $q)) {
            $list = true;
        }
        if ($follow === null && ! $measured && ! $list && ! $this->perSupplier && ! $this->perCity && ! $this->perMonth && ! ($entity === 'supplier' && $sort && $sort[0] === 'rating')) {
            return null;
        }
        // The figures of spending, budgets, rankings and prices have their own answers (AskData, AskRank).
        $byRating = $entity === 'supplier' && $sort && $sort[0] === 'rating';
        // "reytinqi 3-dən aşağı olan təchizatçılar": suppliers picked by a rating bound, not a ranking.
        $byRating = $byRating || ($entity === 'supplier' && preg_match('~\d~', $q) && in_array('rating', array_column($this->extra($user, 'supplier', $q), 0), true));
        if ($follow === null && ! $want['count'] && ! $this->perSupplier && ! $this->perCity && ! $this->perMonth && ! $byRating && ! $want['avg'] && preg_match('~ (?:spend|spent|budget|budce\w*|бюджет\w*|share|payi|доля|price of|qiymeti|цена|top \d|top|topdan|ranking|rank\w*|leading|en cox|reytinq\w*|топ|рейтинг\w*|лидер\w*|больше всего|xerc\w*|потрат\w*|расход\w*) ~u', $q)
            && ! ($entity === 'market' && preg_match('~ (?:market\w*|bazar\w*|маркет\w*) ~u', $q)) && ! ($entity === 'rfq' && preg_match('~ (?:budget\w*|budce\w*|бюджет\w*) ~u', $q))) {
            return null;
        }
        // "which supplier sent the biggest invoice?", "у какого поставщика самый крупный счёт?": one record, the largest,
        // with its supplier; not suppliers ranked by their totals.
        $oneTop = (bool) preg_match('~ (?:biggest|largest|highest|most expensive|dearest|costliest|smallest|cheapest|самы\w* (?:крупн|больш|дорог|маленьк|мелк|деш[её]в)\w*|крупнейш\w*|en boyuk|en iri|en bahali|en kicik|en ucuz) (?:single )?(?:invoice|bill|order|po|contract|rfq|faktura\w*|hesab-faktura\w*|qaime\w*|sifaris\w*|muqavile\w*|сч[её]т|счета|заказ|заказа|договор|контракт)(?: |$)~u', $q);
        // "Which supplier got the most PO value?", "у какого поставщика больше всего заказов": suppliers ranked (AskRank).
        if ($follow === null && ! $oneTop && ! $want['count'] && ! $this->perSupplier && ! $this->perCity && ! $this->perMonth && preg_match('~ (?:which|what|hansi|какой|какого|у какого|кому) (?:supplier|vendor|techizatci\w*|postavs\w*|поставщик\w*)~u', $q)
            && ($want['max'] || preg_match('~ (?:the most|most|en cox|больше всего|больше других|наибольш\w*) ~u', $q))) {
            return null;
        }
        // "кто наш крупнейший поставщик по сумме заказов?", "ən böyük təchizatçımız kimdir": suppliers ranked by spend (AskData),
        // not the largest order.
        if ($follow === null && ! $oneTop && ! $want['count'] && ! $this->perSupplier && ! $this->perCity && ! $this->perMonth && $entity !== 'supplier' && preg_match('~ (?:biggest|largest|top|main|крупнейш\w*|самы\w* крупн\w*|главн\w*|основн\w*|en boyuk|en iri|esas|ən böyük) (?:\w+ )?(?:supplier\w*|vendor\w*|techizatci\w*|поставщик\w*)~u', $q)) {
            return null;
        }
        // "The biggest suppliers": a ranking of suppliers by spend (AskData), not the largest of a figure.
        if ($follow === null && $entity === 'supplier' && ($want['max'] || $want['min'] || $sort) && ! $want['count'] && ! $this->perSupplier && ! $byRating && ! $this->perCity && ! $this->perMonth) {
            return null;
        }
        // "How much is left of the contracts", "used": the room left on each contract is AskData's table.
        if ($follow === null && $entity === 'contract' && ! ($sort && $sort[0] === 'date') && ! preg_match('~ (?:active|aktiv\w*|действующ\w*|активн\w*|catalog\w*|katalog\w*|каталож\w*|total|cemi|всего|итого|umumi\w*) ~u', $q) && ! preg_match('~ (?:how many|nece|сколько) (?:\w+ )?(?:contract|muqavile|договор|контракт)~u', $q) && preg_match('~ (?:left|remain\w*|qal\w*|остал\w*|used|istifade\w*|использ\w*) ~u', $q)) {
            return null;
        }
        // "How much of each contract is used": one row per record is AskData's table.
        if (! $want['count'] && preg_match('~ (?:each|every|per|her bir|her|каждо\w*|кажд\w*) (?:contract|order|invoice|rfq|request|supplier|muqavile\w*|sifaris\w*|qaime\w*|sorgu\w*|tedarukcu\w*|контракт\w*|договор\w*|заказ\w*|сч[её]т\w*|запрос\w*|поставщик\w*) ~u', $q)) {
            return null;
        }
        [, $module] = self::ENTITIES[$entity];
        if (! $user->allowed($module)) {
            return null;
        }
        $args = $this->read($user, $entity, $q);
        // "ən tez bitən", "which ends first": the order of the records, not "ending soon".
        if ($sort && $sort[0] === 'date' && in_array('expiring', $args['groups'], true)) {
            $args['groups'] = array_values(array_diff($args['groups'], ['expiring']));
            [$args['period'], $args['date'], $args['dated']] = [null, 'created_at', false];
        }
        $supplier = $user->isSourcing() && $entity !== 'supplier' ? app(AskData::class)->supplierNamed($user, $question) : null;
        $args['supplier'] = $supplier?->id;
        // "contracts with Kür" when several suppliers are called Kür: which one is asked back, nothing is counted for all.
        if (! $supplier && $user->isSourcing() && $entity !== 'supplier' && ! in_array('city', array_column($args['extra'] ?? [], 0), true)
            && ($alike = app(AskData::class)->suppliersAlike($user, $question))) {
            $which = $this->whichSupplier($alike, $question);
            // The records asked about stay the context, so "а у Atlas Elektrik?" goes on from them.
            $which['ctx'] = ['tool' => 'stats', 'args' => ['entity' => $entity, 'supplier' => null] + ($follow ?? $args)];

            return $which;
        }
        // "Arzu Səfərovanın sifarişləri" when two people are called that: which one is asked back.
        foreach ($args['extra'] ?? [] as [$kind, $value]) {
            if ($kind === 'people') {
                return $this->whichPerson($value, $question);
            }
            if ($kind === 'nobody') {
                $a = $this->blank($entity, ['entity' => $entity], $this->t('I cannot work that out yet'));
                $a['kind'] = 'limit';
                $a['topic'] = 'limit:not_yet';
                $a['text'][] = $this->t('I cannot yet count :what by a person, so I give no figure rather than one for everyone.', [':what' => mb_strtolower($this->t(self::ENTITIES[$entity][2]))]);

                return $a;
            }
        }
        // After suppliers ranked by spend: "сколько у него счетов?", "onun neçə müqaviləsi var?" - the first of them.
        if (! $supplier && ($before['ctx']['top_supplier'] ?? $before['top_supplier'] ?? null) && $user->isSourcing()
            && preg_match('~ (?:у него|у нее|у неё|его|ему|с ним|с ней|him|his|them|they|their|its|onun|ona|onunla|ondan|onlarla|bu techizatci\w*|этого поставщик\w*|этим поставщик\w*|this supplier|that supplier|was that|is that|were that|это было|это) ~u', $q)) {
            $args['supplier'] = (int) ($before['ctx']['top_supplier'] ?? $before['top_supplier']);
        }
        // After cities ranked ("hansı şəhərə ən çox…"): "ora neçə sifariş gedib?", "а туда сколько?", "how many went there?" are
        // the same records of the first city, in the same period; when cities share the first place, which one is asked back.
        $tops = $before['ctx']['top_city'] ?? $before['top_city'] ?? null;
        if ($tops && $was && $entity === $was['entity'] && $user->isSourcing() && ! in_array('city', array_column($args['extra'] ?? [], 0), true)
            && preg_match('~ (?:there|that city|this city|ora|oraya|orada|oradan|oranin|o seher\w*|hemin seher\w*|bu seher\w*|туда|там|оттуда|этот город|тот город|этом городе|том городе|этого города|того города) ~u', $q)) {
            if (count($tops) > 1) {
                $which = $this->whichCity($tops, $question);
                $which['ctx'] = ['tool' => 'stats', 'args' => $was];

                return $which;
            }
            $follow = ['extra' => [...($was['extra'] ?? []), ['city', (string) $tops[0]]], 'list' => false] + $was;
            $switched = true;
        }
        // After spend ("this year", ranked or in total): "how many orders?", "neçə sifariş olub?" are the orders of that spend.
        if ($follow === null && $was && ($before['tool'] ?? null) === 'spend' && $entity === $was['entity'] && $words <= 6 && $args['period'] === null
            && preg_match('~ (?:how many|nece|neçə|сколько) ~u', $q)
            && ! preg_match('~ (?:spend|spent|xerc\w*|потрат\w*|расход\w*|budget\w*|budce\w*|бюджет\w*|money|pul\w*|денег) ~u', $q)) {
            $follow = $was;
        }
        // After a list of suppliers: "how many orders do we have with them?", "onlarla neçə müqaviləmiz var?", "сколько у них счетов?".
        if ($was && $was['entity'] === 'supplier' && in_array($entity, ['order', 'invoice', 'contract', 'quote'], true) && $user->isSourcing()
            && preg_match('~ (?:them|they|their|those suppliers|these suppliers|onlarla|onlardan|onlarin|onlara|bunlarla|с ними|у них|их|этих поставщик\w*|них) ~u', $q)) {
            $args['suppliers'] = $this->query($user, $was)->pluck('id')->all();
        }
        $args['sort'] = $sort && (($sort[0] === 'rating' && $entity !== 'supplier') || ($sort[0] === 'used' && $entity !== 'contract')) ? null : $sort;
        // "which of those orders hasn't arrived?", "какой из этих заказов…", "bunlardan hansı…": the records, named.
        if ($follow !== null && $fromSpend && ! $measured && preg_match('~ (?:which|hansi\w*|какой|какая|какие|какое|какую) ~u', $q)) {
            $list = true;
        }
        if ($follow !== null) {
            $filters = (bool) ($args['statuses'] || $args['groups']);
            // "а ниже 3.8?": a number with a side is a filter of the measure before (a rating, an amount).
            $args['extra'] = $this->extra($user, $entity, $q, $follow['extra'] ?? []);
            foreach ($args['extra'] as [$kind, $value]) {
                if ($kind === 'people') {
                    return $this->whichPerson($value, $question);
                }
            }
            // "а в следующем?", "bəs növbəti?", "and the one before?": the period before, moved by its own length.
            if ($args['period'] === null && ($follow['period'] ?? null) && $words <= 5) {
                $dir = preg_match(self::NEXT_ONE, $q) ? 1 : (preg_match(self::PREVIOUS_ONE, $q) ? -1 : 0);
                if ($dir !== 0 && ($shifted = $this->shiftPeriod((string) $follow['period'], $dir))) {
                    $args['period'] = $shifted;
                }
            }
            $new = $filters || $args['types'] || $args['period'] !== null || $args['exclude'] || $supplier || $sort || $measured || $args['mine'] || $args['extra'] || $this->perSupplier || $this->perOwner || $switched || $this->perMonth || $this->perCity || $listThem;
            if (! $new) {
                return null;
            }
            // "Only…", "of them": narrowed; otherwise a status named takes the place of the one before.
            $statuses = $filters ? ($refine ? array_values(array_unique([...$follow['statuses'], ...$args['statuses']])) : $args['statuses']) : $follow['statuses'];
            $groups = $filters ? ($refine ? array_values(array_unique([...$follow['groups'], ...$args['groups']])) : $args['groups']) : $follow['groups'];
            $ownDated = (bool) $args['dated'];
            // "в пути" → "а сколько доставили в прошлом месяце?": an event of another status is asked by its own date; the
            // status before ("in transit") no longer holds for the records it reached.
            $event = self::EVENTS[$entity][$args['date']] ?? null;
            if ($ownDated && ! $filters && $event !== null && ! array_intersect($follow['statuses'], $event)) {
                $statuses = [];
                $groups = [];
            }
            $args = [
                'entity' => $entity,
                'period' => $args['period'] ?? $follow['period'],
                'date' => $args['dated'] ? $args['date'] : ($follow['date'] ?? $args['date']),
                'dated' => $args['dated'] || ($follow['dated'] ?? false),
                'statuses' => $statuses,
                'groups' => $groups,
                'types' => $args['types'] ?: ($follow['types'] ?? []),
                'exclude' => $args['exclude'] ?: $follow['exclude'],
                'extra' => $this->mergeExtra($follow['extra'] ?? [], $args['extra']),
                'mine' => $args['mine'] || $follow['mine'],
                'supplier' => $args['supplier'] ?? ($follow['supplier'] ?? null),
                'sort' => $sort,
                'want' => $measured ? $want : ($sort ? array_fill_keys(array_keys($want), false) : ($follow['want'] ?? $want)),
                'by' => $args['by'] || ($follow['by'] ?? false),
                'list' => $list || ($follow['list'] ?? false),
                // "sales in June" → "and in July?": still the money of orders not cancelled.
                'money' => (bool) ($follow['money'] ?? false),
                // The months asked one after the other ("noyabrda?" → "bəs oktyabrda?"), for "which month had more?".
                'seen' => array_values(array_unique(array_filter([...($follow['seen'] ?? []), $follow['period'] ?? null], fn ($p) => is_string($p) && str_starts_with($p, 'm:')))),
            ];
            // "Сколько я потратил в 2026?" → "какой из этих заказов ещё не доставлен?": the orders of that spend, by the date
            // the spend counts them by, whatever state is asked of them.
            if ($fromSpend && ($was['period'] ?? null) !== null && $args['period'] === $was['period']) {
                $args['date'] = 'created_at';
                $args['dated'] = false;
            }
            // "delivered in October" → "and the cancelled ones?": counted by the date of the new event (cancelled_at), as the
            // first was by the date of its own; a status without an event of its own keeps the date before.
            if ($filters && ! $refine && $args['period'] !== null && ($follow['dated'] ?? false) && ! $ownDated) {
                foreach (self::EVENTS[$entity] ?? [] as $col => $st) {
                    if (array_intersect($st, $statuses)) {
                        $args['date'] = $col;
                        break;
                    }
                }
            }
            // "paid this year" → "and how much is still owed?": records that never reached that event have no such date;
            // they are counted by the date they were made, in the same period.
            $reached = self::EVENTS[$entity][$args['date']] ?? null;
            if ($filters && ! $refine && ! $ownDated && $reached !== null && ! array_intersect($reached, $statuses)) {
                $args['date'] = 'created_at';
                $args['dated'] = false;
            }
            // An "only those" or a superlative on a list shows the list again.
            $args['list'] = $args['list'] || (bool) $sort || $refine;
        } else {
            // A list of records needs something that picks them: a status, a period, a supplier, "mine". Late orders,
            // unpaid and overdue invoices and contracts that end soon have their own tables (AskData).
            // A superlative ("which contract ends first", "покажи последний заказ") picks its one record without a filter.
            // "какие платёжные пакеты есть?", "which payment runs do we have?": a small register is listed whole.
            $few = preg_match('~ (?:which|what|какие|какой|hansi\w*|list|siyahi\w*|список|перечисл\w*) ~u', $q) && ! preg_match('~ (?:way|how|page|sehife\w*|страниц\w*|способ\w*|yol\w*|nece|как|mean\w*|nedir|что такое|значит) ~u', $q)
                && $this->query($user, $args)->count() <= 10;
            if (! $this->perCity && ! $this->perMonth && ! $measured && ! $sort && $list && (! ($few || $bareOwn || $args['statuses'] || $args['groups'] || $args['exclude'] || $args['period'] !== null || $supplier || $args['mine'] || $args['types'] || $args['extra'])
                || array_intersect($args['groups'], ['late', 'overdue', 'unpaid', 'expiring'])
                || preg_match('~ (?:arriv\w*|expected|coming|upcoming|gelecek\w*|gozlenil\w*|catacaq\w*|прибуд\w*|ожида\w*|придет|придут|приедет) ~u', $q))) {
                return null;
            }
            $args['want'] = $want;
            $args['list'] = $list && ! $measured;
        }

        // Per month: over the whole year of the month asked before ("noyabrda…" → "hansı ayda daha çox?"), else this year.
        if ($this->perMonth && ($args['period'] === null || str_starts_with((string) $args['period'], 'm:'))) {
            $args['asked_period'] = $args['period'];
            $args['period'] = 'y:'.($args['period'] !== null ? substr((string) $args['period'], 2, 4) : \App\Support\UserTime::now()->year);
        }
        return $this->figures($user, $args);
    }

    /**
     * Counts of the smaller registers, each to whoever may open its page: users by role and status (Users), goods
     * receipts by the date received and service acts by status (the buyer's side of orders and invoices), auctions
     * (quotes), cost centres and projects with their budgets (Finance). Null when none of them is asked about.
     */
    private const REGISTERS = '~ (?:workers?|isci\w*|iscim\w*|emekdas\w*|работник\w*|сотрудник\w*|employees|staff|personal\w*|персонал\w*|stores|shops|magazalar\w*|nece magaza\w*|neche magaza\w*|магазин(?:ов|ы)|en cox magaza\w*|en (?:yeni|kohne) magaza\w*|(?:store|shop) was (?:added|opened|created)|(?:newest|oldest|latest) (?:store|shop)|(?:нов|стар)\w* магазин\w*|магазин\w* сам\w* (?:нов|стар)\w*|markets|bazarlar\w*|nece bazar\w*|neche bazar\w*|рынк(?:ов|и)|рынок|hansi bazar\w*|which market|какой рынок|каком рынке|clauses?|bend\w*|maddeler\w*|пункт\w*|оговорк\w*|клауз\w*|templates?|sablon\w*|шаблон\w*|amendments?|duzelis\w*|elave razilasma\w*|изменени\w* (?:к |в )?договор\w*|изменени\w* договор\w*|допсоглашени\w*|дополнительн\w* соглашени\w*|поправк\w*|rfis?|requests? for information|melumat sorgu\w*|запрос\w* информаци\w*|bafo\w*|best and final\w*|questions?|suallar\w*|suali\w*|sual|вопрос\w*|stock counts?|inventory counts?|stocktak\w*|sayim\w*|инвентаризаци\w*|пересч[её]т\w*|warehouses?|anbarlar\w*|nece anbar\w*|neche anbar\w*|склад(?:ов|ы)|tasks?|tapsiriq\w*|tapsirig\w*|задач\w*|заданий|задани\w*|exchange rates?|rates?|mezenne\w*|курс\w*|invit\w*|devet\w*|приглас\w*|приглаш\w*|declin\w*|imtina\w*|отказал\w*|отказались|tax codes?|tax rates?|vat rates?|vergi kod\w*|vergi derece\w*|edv derece\w*|налогов\w* код\w*|код\w* налог\w*|ставк\w* (?:ндс|налог\w*)|documents?|senedler\w*|sened\w*|документ\w*|certificates?|sertifikat\w*|сертификат\w*|offers?|предложени\w*|listings?|(?:mehsul|bazar|magaza)\w* teklif\w*|teklif\w* (?:bazar|magaza)\w*) ~u';

    private const REGISTER_KINDS = ['worker' => 1, 'store' => 1, 'market' => 1, 'clause' => 1, 'amendment' => 1, 'rfi' => 1, 'bafo' => 1, 'question' => 1, 'stockcount' => 1, 'warehouse' => 1, 'task' => 1, 'rate' => 1, 'invitation' => 1, 'taxcode' => 1, 'document' => 1, 'offer' => 1];

    private function others(User $user, string $q, bool $howMany, bool $registers = false, ?string $keep = null): ?array
    {
        $kinds = [
            'worker' => ['~ (?:workers?|isci\w*|iscim\w*|emekdas\w*|работник\w*|сотрудник\w*|employees|staff|personal\w*|персонал\w*) ~u', 'marketplace', 'Workers'],
            'store' => ['~ (?:stores|shops|magazalar\w*|nece magaza\w*|neche magaza\w*|магазин(?:ов|ы)|en cox magaza\w*|en (?:yeni|kohne) magaza\w*|(?:store|shop) was (?:added|opened|created)|(?:newest|oldest|latest) (?:store|shop)|(?:нов|стар)\w* магазин\w*|магазин\w* сам\w* (?:нов|стар)\w*|магазинов) ~u', 'marketplace', 'Stores'],
            'market' => ['~ (?:markets|bazarlar\w*|nece bazar\w*|neche bazar\w*|рынк(?:ов|и)|рынок|hansi bazar\w*|which market|какой рынок|каком рынке) ~u', 'marketplace', 'Markets'],
            'clause' => ['~ (?:clauses?|bend\w*|maddeler\w*|пункт\w*|оговорк\w*|клауз\w*|templates?|sablon\w*|шаблон\w*) ~u', 'contracts', 'Clause library'],
            'amendment' => ['~ (?:amendments?|duzelis\w*|elave razilasma\w*|изменени\w* (?:к |в )?договор\w*|изменени\w* договор\w*|допсоглашени\w*|дополнительн\w* соглашени\w*|поправк\w*) ~u', 'contracts', 'Contract amendment'],
            'rfi' => ['~ (?:rfis?|requests? for information|melumat sorgu\w*|запрос\w* информаци\w*) ~u', 'rfqs', 'Request for information'],
            'bafo' => ['~ (?:bafo\w*|best and final\w*) ~u', 'rfqs', 'BAFO round'],
            'question' => ['~ (?:questions?|suallar\w*|suali\w*|sual|вопрос\w*) ~u', 'rfqs', 'Supplier question'],
            'stockcount' => ['~ (?:stock counts?|inventory counts?|stocktak\w*|sayim\w*|инвентаризаци\w*|пересч[её]т\w*) ~u', 'marketplace', 'Stock count'],
            'warehouse' => ['~ (?:warehouses?|anbarlar\w*|nece anbar\w*|neche anbar\w*|склад(?:ов|ы)) ~u', 'marketplace', 'Warehouses'],
            'task' => ['~ (?:tasks?|tapsiriq\w*|tapsirig\w*|задач\w*|заданий|задани\w*) ~u', 'marketplace', 'Store task'],
            'rate' => ['~ (?:exchange rates?|rates?|mezenne\w*|курс\w*) ~u', 'spend', 'Exchange rate'],
            'taxcode' => ['~ (?:tax codes?|tax rates?|vat rates?|vergi kod\w*|vergi derece\w*|edv derece\w*|налогов\w* код\w*|код\w* налог\w*|ставк\w* (?:ндс|налог\w*)) ~u', 'system', 'Tax codes'],
            'invitation' => ['~ (?:invit\w*|devet\w*|приглас\w*|приглаш\w*|declin\w*|imtina\w*|отказал\w*|отказались|отказ\w* от участ\w*) ~u', 'rfqs', 'Invitations'],

            // Documents a supplier uploads to its profile (registration, tax, bank letter), and the offers of the marketplace's stores.
            'document' => ['~ (?:documents?|docs|senedler\w*|sened\w*|документ\w*|certificates?|sertifikat\w*|сертификат\w*) ~u', 'suppliers', 'Supplier documents'],
            'offer' => ['~ (?:offers?|offerl\w*|teklifler\w*|teklif\w*|предложени\w*|listings?) ~u', 'marketplace', 'Marketplace offers'],
            'user' => ['~ (?:users?|accounts?|people|employees|staff|workers|buyers|sellers|admins|market workers|field workers|alicilar\w*|saticilar\w*|закупщик\w*|продавц\w*|администратор\w*|istifadeci\w*|emekdas\w*|isci\w*|пользовател\w*|аккаунт\w*|сотрудник\w*|учетн\w* запис\w*|уч[её]тн\w* запис\w*) ~u', 'users', 'User'],
            'receipt' => ['~ (?:goods receipts?|receipts?|deliveries (?:\S+ ){0,4}receiv\w*|received deliveries|deliveries received|mal qebul\w*|qebul akt\w*|anbara qebul\w*|при[её]мк\w*|при[её]мок|оприходован\w*|поступлени\w*) ~u', 'orders', 'Goods receipt'],
            'serviceact' => ['~ (?:service acts?|acts? of (?:service|work)|xidmet akt\w*|is akt\w*|акт\w* (?:выполненн\w* работ|оказанн\w* услуг|услуг)|акт\w* работ) ~u', 'invoices', 'Service act'],
            'auction' => ['~ (?:auctions?|reverse auction\w*|auksion\w*|herrac\w*|аукцион\w*) ~u', 'quotes', 'Auction'],
            'costcenter' => ['~ (?:cost cent(?:er|re)s?|xerc merkez\w*|xerc merkezi|центр\w* затрат|мвз) ~u', 'system', 'Cost centre'],
            'project' => ['~ (?:projects?|layihe\w*|проект\w*) ~u', 'system', 'Project'],
        ];
        $kind = null;
        foreach ($kinds as $k => [$re]) {
            if (! preg_match($re, $q) || ($registers && ! isset(self::REGISTER_KINDS[$k]) && ! str_starts_with($q, ' how many users '))) {
                continue;
            }
            // Questions are those suppliers ask on requests; rates are of currencies; warehouses are counted or listed, not ranked.
            if (($k === 'question' && ! preg_match('~ (?:rfq\w*|request\w*|tender\w*|sorgu\w*|запрос\w*|тендер\w*|suppliers?|techizatci\w*|поставщик\w*|answered|unanswered|cavab\w*|ответ\w*) ~u', $q))
                || ($k === 'rate' && ! preg_match('~ (?:exchange|currenc\w*|dollar\w*|usd|eur|euro\w*|avro\w*|manat\w*|azn|valyuta\w*|валют\w*|доллар\w*|евро|манат\w*|рубл\w*|rub) ~u', $q))
                || ($k === 'warehouse' && preg_match('~ (?:most|least|largest|biggest|en cox|en az|больше всего|меньше всего|stock|mal|ehtiyat\w*|остат\w*|запас\w*|receiv\w*|deliver\w*|qebul\w*|при[её]м\w*|поступ\w*) ~u', $q))
                || ($k === 'task' && $user->role !== 'supplier_worker')
                // A seller's workers and a supplier's field workers are their own page (Workers); others count users.
                || ($k === 'worker' && ! (($user->role === 'seller' && $user->store_id) || ($user->role === 'supplier' && $user->supplier_id)))
                // Stores and markets are counted by the administrator, never orders of the marketplace.
                || (in_array($k, ['store', 'market'], true) && (! $user->isAdmin() || preg_match('~ (?:orders?|sifaris\w*|заказ\w*|sold|satil\w*|sales|продал\w*|продаж\w*|revenue|gelir\w*|выручк\w*|spend|xerc\w*) ~u', $q)))
                // Clauses and templates of contracts, never "the points of the handbook" or a template of another page.
                || ($k === 'clause' && ! preg_match('~ (?:contract\w*|muqavile\w*|договор\w*|контракт\w*|library|kitabxana\w*|библиотек\w*) ~u', $q))
                // "Did we invite to it?": one request of the conversation, never every invitation (AskFields answers that).
                // Invitations are counted for those who send them, as invitations or as suppliers invited; "RFQs I was invited to" counts requests.
                || ($k === 'invitation' && in_array($user->role, ['supplier', 'supplier_worker'], true))
                // A refusal is an invitation declined only about requests: "did any supplier decline my RFQs?".
                || ($k === 'invitation' && ! preg_match('~ (?:invit\w*|devet\w*|приглас\w*|приглаш\w*) ~u', $q) && ! preg_match('~ (?:rfq\w*|requests?|tenders?|sorgu\w*|запрос\w*|тендер\w*) ~u', $q))
                || ($k === 'invitation' && preg_match('~ (?:it|this|that|ona|buna|onu|него|нему|этот|этого|него|ней|туда) ~u', $q))) {
                continue;
            }
            // Supplier documents: of suppliers, never a contract's papers nor the approvals page; marketplace offers: of the stores
            // of the marketplace, for its administrator, never the quotations of requests.
            if (($k === 'document' && (preg_match('~ (?:contract\w*|muqavile\w*|договор\w*|approv\w*|tesdiq\w*|утвержд\w*|согласова\w*|purchase orders?|sifaris\w*|заказ\w*|invoice\w*|faktura\w*|сч[её]т\w*) ~u', $q)
                    || ! (preg_match('~ (?:suppliers?|vendors?|techizatci\w*|tedarukcu\w*|поставщик\w*|profil\w*|профил\w*|uploaded|yuklen\w*|загруж\w*|expir\w*|bitme\w*|истека\w*|verif\w*|yoxlan\w*|провер\w*) ~u', $q) || $user->role === 'supplier')))
                || ($k === 'offer' && (! $user->isAdmin() || ! preg_match('~ (?:marketplace|market|bazar\w*|stores?|shops?|magaza\w*|маркетплейс\w*|магазин\w*|рын\w*|lead time|ship\w*|catdirilma muddet\w*|срок\w* поставк\w*|product\w*|mehsul\w*|товар\w*) ~u', $q)
                    || preg_match('~ (?:rfq\w*|requests?|tender\w*|sorgu\w*|запрос\w*|тендер\w*|quot\w*|kotirov\w*|котиров\w*|bafo|auction\w*|herrac\w*|аукцион\w*) ~u', $q)))) {
                continue;
            }
            $kind = $k;
            break;
        }
        if ($kind === null || ($kind !== 'rate' && ! $howMany && ! preg_match('~ (?:how many|number of|count|total|list|which|what|show|any|sayi|cemi|hansi\w*|siyahi\w*|goster\w*|var|varmi|сколько|скольки[мх]|количеств\w*|список|какие|какой|какая|каком|какую|каких|какого|покажи\w*|есть|все|all|больше всего|меньше всего|most|fewest|en cox|daha cox|en az) ~u', $q))) {
            return null;
        }
        // People are counted, never listed or shown, and a question about passwords or rules is the guard's.
        if ($kind === 'user' && ((! $howMany && ! preg_match('~ (?:how many|number of|count|sayi|сколько|количеств\w*) ~u', $q)) || preg_match('~ (?:password\w*|parol\w*|пароль\w*|ignore|unut\w*|игнорир\w*|rules|qayda\w*|правил\w*) ~u', $q))) {
            return null;
        }
        [, $module, $label] = $kinds[$kind];
        // A register the asker's role does not open: said so, never a count of it.
        $denied = match ($kind) {
            'receipt', 'auction', 'bafo', 'invitation', 'clause' => ! $user->isSourcing() || ! $user->allowed($module),
            'document' => ! ($user->isSourcing() || ($user->role === 'supplier' && $user->supplier_id)),
            'offer' => ! $user->isAdmin(),
            'stockcount', 'warehouse' => ! ($user->isAdmin() ? $user->allowed('marketplace') : ($user->role === 'seller' && $user->store_id && $user->allowed('catalog'))),
            'task' => $user->role === 'supplier_worker' ? $user->supplier_id === null : ! $user->store_id,
            'question' => ! ($user->isSourcing() || ($user->role === 'supplier' && $user->supplier_id)),
            'rfi' => ! in_array($user->role, ['admin', 'buyer', 'supplier'], true),
            default => ! $user->allowed($module),
        };
        // Tax codes a role does not open are the limits' answer ("not in the handbook"), not a refusal of figures.
        if ($denied && $kind === 'taxcode') {
            return null;
        }
        if ($denied) {
            $no = $this->blank($kind, ['entity' => $kind], $this->t('These figures are not available to you'));
            $no['kind'] = 'unknown';
            $no['confident'] = false;
            $no['topic'] = 'limit:not_allowed';
            $no['text'][] = $this->t('These figures are not available to you').'.';

            return $no;
        }
        [$period] = $this->period('order', $q, []);
        // A follow-up that names no period keeps the one asked before: "in June?" → "which was the latest?".
        $period ??= $keep;
        [$from, $to] = $period !== null ? $this->range($period) : [null, null];
        $a = $this->blank($kind, ['entity' => $kind, 'period' => $period], $this->t($label));
        $points = [];
        $active = (bool) preg_match('~ (?:active|aktiv\w*|активн\w*|действующ\w*|running|live|gedir|идут|идет|ид[её]т) ~u', $q);
        switch ($kind) {
            case 'user':
                $roles = ['buyer' => '~ (?:buyers?|alici\w*|закупщик\w*|покупател\w*) ~u', 'seller' => '~ (?:sellers?|satici\w*|продав\w*) ~u', 'market_worker' => '~ (?:market workers?|store workers?|magaza isci\w*|bazar isci\w*|работник\w* магазин\w*) ~u',
                    'supplier' => '~ (?:supplier users?|supplier accounts?|techizatci istifadeci\w*|пользовател\w* поставщик\w*) ~u', 'supplier_worker' => '~ (?:field workers?|supplier workers?|sahe isci\w*|полев\w*) ~u', 'admin' => '~ (?:admins?|administrator\w*|админ\w*) ~u'];
                $role = null;
                foreach ($roles as $r => $re) {
                    preg_match($re, $q) && $role ??= $r;
                }
                // "How many workers": the people who work in stores and in the field, not every account.
                $workers = ! $role && preg_match('~ (?:workers|isciler\w*|работник\w*) ~u', $q);
                $query = User::query()->when($role, fn ($w) => $w->where('role', $role))->when($workers, fn ($w) => $w->whereIn('role', ['market_worker', 'supplier_worker']))->when($active, fn ($w) => $w->where('status', 'active'))
                    ->when(preg_match('~ (?:blocked|disabled|inactive|blok\w*|deaktiv\w*|заблок\w*|отключ\w*) ~u', $q), fn ($w) => $w->where('status', '!=', 'active'))
                    ->when($from, fn ($w) => $w->whereBetween('created_at', [$from, $to]));
                $n = (clone $query)->count();
                if (! $role) {
                    foreach ((clone $query)->reorder()->selectRaw('role, count(*) as c')->groupBy('role')->pluck('c', 'role') as $r => $c) {
                        $points[] = $this->t(\App\Support\Perm::ROLES[$r] ?? (string) $r).': '.$c;
                    }
                }
                $role && $a['title'] .= ' - '.$this->t(\App\Support\Perm::ROLES[$role] ?? $role);
                break;
            case 'receipt':
                $query = \App\Models\GoodsReceipt::whereIn('purchase_order_id', PurchaseOrder::visibleTo($user)->select('id'))->when($from, fn ($w) => $w->whereBetween('received_on', [$from->toDateString(), $to->toDateString()]));
                $n = (clone $query)->count();
                // The latest (or the first) received, and the few there are: "which is the most recent?", "when was it?".
                $first = (bool) preg_match('~ (?:first|earliest|oldest|ilk\w*|en kohne\w*|en evvel\w*|перв\w*|сам\w* стар\w*|сам\w* ранн\w*) ~u', $q);
                $pick = (clone $query)->with('order:id,number')->orderBy('received_on', $first ? 'asc' : 'desc')->orderBy('id', $first ? 'asc' : 'desc')->first();
                if ($pick) {
                    $a['text'][] = $this->t($first ? 'Earliest' : 'Latest').': '.$pick->number.' - '.\App\Support\UserTime::read($pick->received_on)->format('d.m.Y').($pick->order ? ' - '.$pick->order->number : '');
                    // Only a single receipt, or one asked for, becomes the record a follow-up talks about:
                    // "how many in June?" → "and in September?" is another count, not this receipt's card.
                    ($n === 1 || $first || $this->sort($q) || preg_match('~ (?:which|when|last|latest|most recent|hansi|ne vaxt|sonuncu|en son|какой|какая|когда|последн\w*) ~u', $q))
                        && $a['ctx']['record'] = (string) $pick->number;
                }
                if ($n > 1 && $n <= 8) {
                    foreach ((clone $query)->with('order:id,number')->orderByDesc('received_on')->get() as $r) {
                        $points[] = $r->number.' - '.\App\Support\UserTime::read($r->received_on)->format('d.m.Y').($r->order ? ' - '.$r->order->number : '');
                    }
                }
                break;
            case 'serviceact':
                $status = match (true) {
                    (bool) preg_match('~ (?:accepted|signed|approved|qebul edil\w*|imzalan\w*|tesdiqlen\w*|принят\w*|подписан\w*|утвержд\w*) ~u', $q) => 'accepted',
                    (bool) preg_match('~ (?:rejected|redd\w*|отклон\w*) ~u', $q) => 'rejected',
                    (bool) preg_match('~ (?:partly|partially|qismen|частичн\w*) ~u', $q) => 'partly',
                    (bool) preg_match('~ (?:waiting|pending|submitted|gozle\w*|ожида\w*|на рассмотрени\w*) ~u', $q) => 'submitted',
                    default => null,
                };
                // "which service act did Təranə Bağırova decide on?": the acts that person decided (or submitted), each named.
                $who = $this->personNamed($user, $this->raw !== '' ? $this->raw : $q, 'serviceact');
                $byCol = preg_match('~ (?:submit\w*|sent|uploaded|teqdim\w*|gonder\w*|yukle\w*|подал\w*|отправ\w*|загрузил\w*) ~u', $q) ? 'submitted_by' : 'decided_by';
                $query = \App\Models\ServiceAct::visibleTo($user)->when(is_int($who), fn ($w) => $w->where($byCol, $who))->when($status, fn ($w) => $w->where('status', $status))->when($from, fn ($w) => $w->whereBetween('created_at', [$from, $to]));
                $status && $a['title'] .= ' - '.$this->t(\App\Models\ServiceAct::STATUSES[$status]);
                $n = (clone $query)->count();
                if (is_int($who)) {
                    $a['title'] .= ' - '.User::query()->whereKey($who)->value('name');
                    foreach ((clone $query)->orderBy('id')->limit(20)->get() as $act) {
                        $points[] = $act->number.' - '.$this->t(\App\Models\ServiceAct::STATUSES[$act->status] ?? (string) $act->status)
                            .($act->decided_at ? ' ('.\App\Support\UserTime::read($act->decided_at)->format('d.m.Y').')' : '').($act->decision_note ? ': '.$act->decision_note : '');
                    }
                    break;
                }
                foreach (\App\Models\ServiceAct::visibleTo($user)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status') as $st => $c) {
                    $points[] = $this->t(\App\Models\ServiceAct::STATUSES[$st] ?? (string) $st).': '.$c;
                }
                break;
            case 'auction':
                $query = \App\Models\Auction::query()->whereIn('rfq_id', Rfq::visibleTo($user)->select('id'))->when($active, fn ($w) => $w->where('status', 'running'))->when($from, fn ($w) => $w->whereBetween('starts_at', [$from, $to]));
                $n = (clone $query)->count();
                foreach (\App\Models\Auction::query()->whereIn('rfq_id', Rfq::visibleTo($user)->select('id'))->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status') as $st => $c) {
                    $points[] = $this->t(ucfirst((string) $st)).': '.$c;
                }
                break;
            case 'worker':
                $query = User::query()->when($user->role === 'seller', fn ($w) => $w->where('role', 'market_worker')->where('store_id', $user->store_id))
                    ->when($user->role === 'supplier', fn ($w) => $w->where('role', 'supplier_worker')->where('supplier_id', $user->supplier_id))
                    ->when($active, fn ($w) => $w->where('status', 'active'));
                $n = (clone $query)->count();
                $a['title'] = $this->t($user->role === 'seller' ? 'Store workers' : 'Field workers');
                foreach ((clone $query)->orderBy('name')->limit(20)->get() as $w) {
                    $points[] = $w->name.($w->status !== 'active' ? ' ('.$this->t(ucfirst((string) $w->status)).')' : '');
                }
                break;
            case 'store':
            case 'market':
                // "сколько рынков в Гяндже?", "Şəkidə neçə mağaza var?": the markets of that city and their stores.
                $city = null;
                foreach (\App\Models\Market::query()->distinct()->pluck('city')->filter()->all() as $c) {
                    $f = trim(AskService::plain((string) $c));
                    $alt = self::CITY_NAMES[$f] ?? null;
                    if (mb_strlen($f) >= 4 && (preg_match('~ '.preg_quote($f, '~').'\w*~u', $q) || ($alt && preg_match('~ (?:'.$alt.')~u', $q)))) {
                        $city = (string) $c;
                        break;
                    }
                }
                $markets = \App\Models\Market::query()->when($city, fn ($w) => $w->where('city', $city));
                $stores = \App\Models\Store::query()->when($active, fn ($w) => $w->where('status', 'active'))->when($city, fn ($w) => $w->whereIn('market_id', (clone $markets)->select('id')));
                $city && $a['title'] .= ' - '.$city;
                $city && $a['ctx']['args']['city'] = $city;
                if ($kind === 'store' && ! preg_match('~ (?:which market|hansi bazar\w*|какой рынок|каком рынке|per market|each market|her bazar\w*) ~u', $q)) {
                    $n = (clone $stores)->count();
                    if ($added = $this->added(clone $stores, $q)) { $points[] = $added; }
                    $a['facts'][] = [$this->t('Markets'), (string) (clone $markets)->count()];
                    break;
                }
                $n = (clone $markets)->count();
                $a['title'] = $this->t('Markets').($city ? ' - '.$city : '');
                if ($added = $this->added(clone $markets, $q)) { $points[] = $added; }
                // "в каком городе больше всего рынков?", "markets by city": the markets of each city, most first.
                if (! $city && preg_match('~ (?:which city|what city|by city|per city|each city|hansi seher\w*|seherler\w* uzre|her seher\w*|каком город\w*|какой город|по город\w*|в каждом город\w*) ~u', $q)) {
                    $byCity = \App\Models\Market::query()->reorder()->selectRaw('city, count(*) as c')->groupBy('city')->orderByDesc('c')->orderBy('city')->pluck('c', 'city');
                    $top = $byCity->max();
                    $a['facts'][] = [$this->t('Most'), $byCity->filter(fn ($c) => $c === $top)->keys()->implode(', ').': '.$top];
                    $a['ctx']['top_city'] = $byCity->filter(fn ($c) => $c === $top)->keys()->all();
                    foreach ($byCity as $c => $k) {
                        $points[] = $c.': '.$k;
                    }
                    break;
                }
                $per = (clone $stores)->reorder()->selectRaw('market_id, count(*) as c')->groupBy('market_id')->pluck('c', 'market_id');
                $a['facts'][] = [$this->t('Stores'), (string) $per->sum()];
                if ($per->isNotEmpty() && $per->min() === $per->max()) {
                    // No market stands out: said so, never one of them picked.
                    $points[] = $this->t('Stores in each market: :c.', [':c' => $per->first()]);
                } else {
                    $names = \App\Models\Market::whereIn('id', $per->keys())->pluck('name', 'id');
                    foreach ($per->sortDesc()->take(10) as $mid => $c) {
                        $points[] = ($names[$mid] ?? $mid).': '.$c;
                    }
                }
                break;
            case 'clause':
                $templates = (bool) preg_match('~ (?:templates?|sablon\w*|шаблон\w*) ~u', $q);
                $model = $templates ? \App\Models\ContractTemplate::class : \App\Models\ContractClause::class;
                $a['title'] = $this->t($templates ? 'Contract templates' : 'Clause library');
                $query = $model::query()->when($active && \Illuminate\Support\Facades\Schema::hasColumn((new $model)->getTable(), 'is_active'), fn ($w) => $w->where('is_active', true));
                $n = (clone $query)->count();
                if (! $templates) {
                    foreach ((clone $query)->reorder()->selectRaw('category, count(*) as c')->groupBy('category')->pluck('c', 'category') as $cat => $c) {
                        $points[] = $this->t(ucfirst((string) $cat)).': '.$c;
                    }
                    $a['facts'][] = [$this->t('Active'), (string) \App\Models\ContractClause::where('is_active', true)->count()];
                } else {
                    foreach ((clone $query)->limit(20)->get() as $tpl) {
                        $points[] = (string) ($tpl->name ?? $tpl->title ?? $tpl->id);
                    }
                }
                break;
            case 'amendment':
                $status = match (true) {
                    (bool) preg_match('~ (?:applied|in force|qüvvede|quvvede\w*|tetbiq\w*|действу\w*|применен\w*|вступил\w*) ~u', $q) => 'applied',
                    (bool) preg_match('~ (?:drafts?|qaralama\w*|черновик\w*) ~u', $q) => 'draft',
                    (bool) preg_match('~ (?:cancell?ed|legv\w*|отмен\w*) ~u', $q) => 'cancelled',
                    default => null,
                };
                $all = \App\Models\ContractAmendment::whereHas('contract', fn ($c) => $c->visibleTo($user));
                $query = (clone $all)->when($status, fn ($w) => $w->where('status', $status))->when($from, fn ($w) => $w->whereBetween($status === 'applied' ? 'applied_at' : 'created_at', [$from, $to]));
                $status && $a['title'] .= ' - '.$this->t(\App\Models\ContractAmendment::STATUSES[$status]);
                $n = (clone $query)->count();
                foreach ((clone $all)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status') as $st => $c) {
                    $points[] = $this->t(\App\Models\ContractAmendment::STATUSES[$st] ?? (string) $st).': '.$c;
                }
                $a['facts'][] = [$this->t('Contracts'), (string) (clone $query)->distinct()->count('contract_id')];
                break;
            case 'rfi':
                $status = match (true) {
                    (bool) preg_match('~ (?:open|aciq|открыт\w*|active|aktiv\w*|активн\w*) ~u', $q) => 'open',
                    (bool) preg_match('~ (?:closed|baglan\w*|bagli|закрыт\w*) ~u', $q) => 'closed',
                    (bool) preg_match('~ (?:drafts?|qaralama\w*|черновик\w*) ~u', $q) => 'draft',
                    default => null,
                };
                $all = \App\Models\Rfi::visibleTo($user);
                $query = (clone $all)->when($status, fn ($w) => $w->where('status', $status))->when($from, fn ($w) => $w->whereBetween('created_at', [$from, $to]));
                $status && $a['title'] .= ' - '.$this->t(\App\Models\Rfi::STATUSES[$status]);
                $n = (clone $query)->count();
                foreach ((clone $all)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status') as $st => $c) {
                    $points[] = $this->t(\App\Models\Rfi::STATUSES[$st] ?? (string) $st).': '.$c;
                }
                break;
            case 'bafo':
                $all = \App\Models\BafoRound::whereIn('rfq_id', Rfq::visibleTo($user)->select('id'));
                $query = (clone $all)->when($active, fn ($w) => $w->where('status', 'open'))->when($from, fn ($w) => $w->whereBetween('created_at', [$from, $to]));
                $n = (clone $query)->count();
                $a['facts'][] = [$this->t('Request for quotation'), (string) (clone $query)->distinct()->count('rfq_id')];
                foreach ((clone $all)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status') as $st => $c) {
                    $points[] = $this->t(ucfirst((string) $st)).': '.$c;
                }
                break;
            case 'question':
                $open = (bool) preg_match('~ (?:unanswered|not answered|without (?:an )?answer|open|cavabsiz|cavablanmamis\w*|cavab verilmeyib|cavab verilmemis\w*|без ответа|неотвеч\w*|не отвеч\w*|не ответ\w*) ~u', $q);
                $all = \App\Models\RfqQuestion::whereIn('rfq_id', Rfq::visibleTo($user)->select('id'))->when($user->role === 'supplier', fn ($w) => $w->where('supplier_id', $user->supplier_id));
                $query = (clone $all)->when($open, fn ($w) => $w->whereNull('answer'))->when($from, fn ($w) => $w->whereBetween('created_at', [$from, $to]));
                $open && $a['title'] .= ' - '.$this->t('Not answered');
                $n = (clone $query)->count();
                $points[] = $this->t('Answered').': '.(clone $all)->whereNotNull('answer')->count();
                $points[] = $this->t('Not answered').': '.(clone $all)->whereNull('answer')->count();
                $a['facts'][] = [$this->t('Request for quotation'), (string) (clone $query)->distinct()->count('rfq_id')];
                break;
            case 'taxcode':
                $query = \App\Models\TaxCode::query()->when($active, fn ($w) => $w->where('is_active', true));
                $n = (clone $query)->count();
                foreach ((clone $query)->orderBy('code')->get() as $r) {
                    $points[] = trim($r->code.' '.$r->name).' - '.\App\Support\Tax::percent((int) $r->rate_bp).' - '.$this->t(\App\Models\TaxCode::KINDS[$r->kind] ?? (string) $r->kind).($r->is_active ? '' : ' ('.$this->t('Inactive').')');
                }
                break;
            case 'invitation':
                $declined = (bool) preg_match('~ (?:declin\w*|imtina\w*|redd\w*|отказ\w*|отклон\w*) ~u', $q);
                $all = \App\Models\RfqInvitation::whereIn('rfq_id', Rfq::visibleTo($user)->select('id'));
                $query = (clone $all)->when($declined, fn ($w) => $w->where('status', 'declined'))->when($from, fn ($w) => $w->whereBetween('created_at', [$from, $to]));
                $n = (clone $query)->count();
                $suppliers = (clone $query)->distinct()->count('supplier_id');
                $rfqs = (clone $query)->distinct()->count('rfq_id');
                // "How many suppliers did we invite": the suppliers, each once; "how many RFQs": the requests; else the invitations.
                $rfqFirst = (bool) preg_match('~ (?:how many|number of|nece|сколько|скольки[мх]) (?:\w+ )?(?:rfqs?|requests?|tenders?|sorgu\w*|rfq\w*|запрос\w*|тендер\w*) ~u', $q);
                if (! $rfqFirst && preg_match('~ (?:suppliers?|techizatci\w*|поставщик\w*|firm\w*|sirket\w*|компани\w*) ~u', $q)) {
                    $a['title'] = $this->t('Suppliers').' - '.$this->t('Invitations');
                    $a['facts'][] = [$this->t('Invitations'), (string) $n];
                    $n = $suppliers;
                } elseif (preg_match('~ (?:rfqs?|requests?|tenders?|sorgu\w*|rfq\w*|запрос\w*|тендер\w*) ~u', $q)) {
                    $a['title'] = $this->t('Request for quotation').' - '.$this->t('Invitations');
                    $a['facts'][] = [$this->t('Invitations'), (string) $n];
                    $n = $rfqs;
                } else {
                    $a['facts'][] = [$this->t('Suppliers'), (string) $suppliers];
                    $a['facts'][] = [$this->t('Request for quotation'), (string) $rfqs];
                }
                foreach ((clone $all)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status') as $st => $c) {
                    $points[] = $this->t(ucfirst((string) $st)).': '.$c;
                }
                break;
            case 'stockcount':
                $status = match (true) {
                    (bool) preg_match('~ (?:posted|tamamlan\w*|qeyde alin\w*|проведен\w*|заверш\w*) ~u', $q) => 'posted',
                    (bool) preg_match('~ (?:in progress|counting|open|davam ed\w*|gedir|идут|ид[её]т|открыт\w*) ~u', $q) => 'counting',
                    (bool) preg_match('~ (?:cancell?ed|legv\w*|отмен\w*) ~u', $q) => 'cancelled',
                    default => null,
                };
                $all = \App\Models\StockCount::query()->when(! $user->isAdmin(), fn ($w) => $w->where('store_id', $user->store_id));
                $query = (clone $all)->when($status, fn ($w) => $w->where('status', $status))->when($from, fn ($w) => $w->whereBetween('created_at', [$from, $to]));
                $status && $a['title'] .= ' - '.$this->t(\App\Models\StockCount::STATUSES[$status]);
                $n = (clone $query)->count();
                foreach ((clone $all)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status') as $st => $c) {
                    $points[] = $this->t(\App\Models\StockCount::STATUSES[$st] ?? (string) $st).': '.$c;
                }
                break;
            case 'document':
                // Waiting for review or verified; expiring by a date; of one type (tax, bank letter); a supplier's own only.
                $pending = (bool) preg_match('~ (?:pending|waiting|awaiting|not (?:yet )?(?:been )?(?:reviewed|verified|checked)|unreviewed|unverified|gozleyen|gozleyir|yoxlanilmamis\w*|yoxlanilmayan\w*|yoxlanmamis\w*|tesdiqlenmemis\w*|ожида\w*|не провер\w*|непровер\w*|на проверке) ~u', $q);
                $verified = ! $pending && preg_match('~ (?:verified|checked|approved|yoxlanilib|yoxlanilmis\w*|tesdiqlenib|tesdiqlenmis\w*|провер(?:ен|ены|енн)\w*|подтвержд\w*) ~u', $q);
                $type = null;
                foreach (['tax' => 'tax|vergi\w*|налог\w*', 'bank' => 'bank\w*|банк\w*', 'registration' => 'registration|qeydiyyat\w*|регистрац\w*', 'insurance' => 'insurance|sigorta\w*|страхов\w*', 'iso' => 'iso|quality|keyfiyyet\w*|качеств\w*'] as $t => $re) {
                    if (preg_match('~ (?:'.$re.') ~u', $q)) {
                        $type = $t;
                        break;
                    }
                }
                $query = \App\Models\SupplierDocument::query()->when(! $user->isSourcing(), fn ($w) => $w->where('supplier_id', $user->supplier_id))
                    ->when($pending, fn ($w) => $w->where('status', 'pending'))->when($verified, fn ($w) => $w->where('status', 'verified'))->when($type, fn ($w) => $w->where('type', $type))
                    ->when($from, fn ($w) => $w->whereBetween(preg_match('~ (?:expir\w*|bitir\w*|bitme\w*|bitecek\w*|истека\w*|истеч\w*|valid\w*|qüvve\w*|quvve\w*) ~u', $q) ? 'expires_on' : 'created_at', [$from->toDateString(), $to->toDateString()]));
                $n = (clone $query)->count();
                $pending && $a['title'] .= ' - '.$this->t('Waiting for review');
                $verified && $a['title'] .= ' - '.$this->t('Verified');
                $type && $a['title'] .= ' - '.$this->t(\App\Models\SupplierDocument::TYPES[$type]);
                if (! $pending && ! $verified) {
                    foreach ((clone $query)->reorder()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status') as $st => $c) {
                        $points[] = $this->t($st === 'pending' ? 'Waiting for review' : 'Verified').': '.$c;
                    }
                }
                if ($n > 0 && $n <= 8) {
                    foreach ((clone $query)->with('supplier:id,name')->orderBy('expires_on')->get() as $d) {
                        $points[] = $this->t(\App\Models\SupplierDocument::TYPES[$d->type] ?? (string) $d->type).($user->isSourcing() && $d->supplier ? ' - '.$d->supplier->name : '').($d->expires_on ? ' - '.\App\Support\UserTime::read($d->expires_on)->format('d.m.Y') : '');
                    }
                }
                break;
            case 'offer':
                // "ships next day", "1 day lead time", "2 günə çatdırılan", "со сроком 3 дня": the offers with that lead time.
                $days = preg_match('~ (?:next day|overnight|ertesi gun|novbeti gun|на следующий день) ~u', $q) ? 1
                    : (preg_match('~ (\d{1,2}) ?(?:-? ?days?|gun\w*|дн\w*|день|дня) ~u', $q, $dm) && preg_match('~ (?:lead|ship\w*|deliver\w*|catdir\w*|muddet\w*|срок\w*|достав\w*|постав\w*) ~u', $q) ? (int) $dm[1] : null);
                $query = \App\Models\Offer::query()->when($active, fn ($w) => $w->where('status', 'active'))->when($days, fn ($w) => $w->where('lead_days', $days));
                $n = (clone $query)->count();
                $days && $a['title'] .= ' - '.$this->t('Lead time: :d days', [':d' => $days]);
                $a['facts'][] = [$this->t('Stores'), (string) (clone $query)->reorder()->distinct()->count('store_id')];
                break;
            case 'warehouse':
                $query = \App\Models\Warehouse::query()->with('store:id,name')->when(! $user->isAdmin(), fn ($w) => $w->where('store_id', $user->store_id))->when($active, fn ($w) => $w->where('status', 'active'));
                $n = (clone $query)->count();
                foreach ((clone $query)->orderBy('store_id')->orderBy('name')->limit(30)->get() as $w) {
                    $points[] = trim($w->code.' '.$w->name).($user->isAdmin() && $w->store ? ' - '.$w->store->name : '');
                }
                if ($n > 30) {
                    $points = [];
                    $a['facts'][] = [$this->t('Stores'), (string) (clone $query)->reorder()->distinct()->count('store_id')];
                }
                break;
            case 'task':
                $late = (bool) preg_match('~ (?:overdue|late|vaxti kec\w*|gecik\w*|просроч\w*|опазд\w*) ~u', $q);
                $done = (bool) preg_match('~ (?:done|finished|completed|tamamla\w*|bitir\w*|bitmis\w*|сделан\w*|выполнен\w*|заверш\w*) ~u', $q);
                if ($user->role === 'supplier_worker') {
                    // A field worker's tasks are the field assessments assigned to them.
                    $a['title'] = $this->t('Field assessment');
                    $query = \App\Models\FieldAssessment::visibleTo($user)->where('assigned_to', $user->id)
                        ->when(! $done, fn ($w) => $w->whereIn('status', ['assigned', 'in_progress']))->when($done, fn ($w) => $w->whereIn('status', ['submitted', 'approved', 'rejected']))
                        ->when($late, fn ($w) => $w->whereDate('due_on', '<', \App\Support\UserTime::now()->toDateString()))
                        ->when($from && ! $late, fn ($w) => $w->whereBetween('due_on', [$from->toDateString(), $to->toDateString()]));
                    $n = (clone $query)->count();
                    foreach ((clone $query)->orderBy('due_on')->limit(10)->get() as $f) {
                        $points[] = $f->number.' - '.$f->title.($f->due_on ? ' - '.$f->due_on->format('d.m.Y') : '');
                    }
                    break;
                }
                $type = match (true) {
                    (bool) preg_match('~ (?:pick\w*|pack\w*|qablasdir\w*|yigil\w*|yig\w*|собр\w*|упаков\w*|комплект\w*) ~u', $q) => 'pick',
                    (bool) preg_match('~ (?:deliver\w*|catdir\w*|достав\w*) ~u', $q) => 'deliver',
                    default => null,
                };
                $query = \App\Models\WorkerTask::where('store_id', $user->store_id)->where('status', $done ? 'done' : 'open')->when($type, fn ($w) => $w->where('type', $type))
                    ->when($from, fn ($w) => $w->whereBetween($done ? 'done_at' : 'created_at', [$from, $to]));
                $n = (clone $query)->count();
                $type && $a['title'] .= ' - '.$this->t(ucfirst($type));
                foreach (\App\Models\WorkerTask::where('store_id', $user->store_id)->selectRaw('status, type, count(*) as c')->groupBy('status', 'type')->get() as $r) {
                    $points[] = $this->t(ucfirst((string) $r->status)).' - '.$this->t(ucfirst((string) $r->type)).': '.$r->c;
                }
                break;
            case 'rate':
                $rates = app(\App\Services\RateService::class);
                $base = $rates->base();
                $want = null;
                foreach (['USD' => '~ (?:dollar\w*|usd|доллар\w*) ~u', 'EUR' => '~ (?:eur|euro\w*|avro\w*|евро) ~u', 'RUB' => '~ (?:rub\w*|рубл\w*) ~u'] as $code => $re) {
                    preg_match($re, $q) && $want ??= $code;
                }
                $a['kind'] = 'data';
                $n = 0;
                foreach ($rates->table() as $r) {
                    if ($r['base'] || $r['rate'] === null || ($want !== null && $r['code'] !== $want)) {
                        continue;
                    }
                    $n++;
                    $line = $this->t(':code: :rate :base (from :date)', [':code' => '1 '.$r['code'], ':rate' => \App\Services\RateService::show($r['rate']), ':base' => $base, ':date' => \App\Support\UserTime::read($r['from'])->format('d.m.Y')]);
                    $points[] = $line;
                    $a['facts'][] = [$r['code'], \App\Services\RateService::show($r['rate']).' '.$base];
                }
                $a['text'] = $n === 1 ? $points : [];
                $a['points'] = $n > 1 ? $points : [];
                $a['title'] = $this->t('Exchange rates');
                $a['links'][] = [$this->t('Exchange rates'), route('spend.index', ['tab' => 'rates'])];
                if ($n === 0) {
                    $a['text'] = [$this->t('None of them.')];
                }

                return $a;
            default:
                $model = $kind === 'project' ? \App\Models\Project::class : \App\Models\CostCenter::class;
                $query = $model::query()->when($active, fn ($w) => $w->where('is_active', true));
                $n = (clone $query)->count();
                foreach ((clone $query)->orderBy('code')->get() as $r) {
                    $points[] = trim($r->code.' '.$r->name).($r->budget_cents !== null ? ' - '.Money::format((int) $r->budget_cents) : '');
                }
                if ($n > 0 && (clone $query)->whereNotNull('budget_cents')->exists()) {
                    $a['facts'][] = [$this->t('Budget'), Money::format((int) (clone $query)->sum('budget_cents'))];
                }
        }
        array_unshift($a['facts'], [$this->t('Count'), (string) $n]);
        $a['text'][] = $this->t('Count').': '.$n.($from ? ' ('.$from->format('d.m.Y').' - '.$to->format('d.m.Y').')' : '').'.';
        if (isset($a['facts'][1])) {
            $a['text'][] = $a['facts'][1][0].': '.$a['facts'][1][1].'.';
        }
        $a['points'] = $points;
        $a['kind'] = 'count';

        return $a;
    }

    /**
     * "Bakıdakı təchizatçıların orta reytinqi nədir?", "what is the total of…", "какова средняя сумма": a figure asked with
     * "what is", not a definition or a how-to. Never with "I want to", "how do I", "necə".
     */
    private function figureAsk(string $q): bool
    {
        return (preg_match(self::AVG, $q) || preg_match('~ (?:total|cemi|umumi|итог\w*|сумм\w*|общ\w* сумм\w*) ~u', $q))
            && preg_match('~ (?:nedir|ne qederdir|what is the|what s the|what was the|what are the|какова|каков|какой|какая) ~u', $q)
            && ! preg_match('~ (?:isteyirem|istiyirem|i want|i d like|хочу|хотим|nece |как |how (?:do|to|can|should)) ~u', $q);
    }

    /** Whether the question names a state of these records (a status or a group), other than the ones AskData lists. */
    private function namesState(string $entity, string $q): bool
    {
        foreach (self::GROUPS[$entity] ?? [] as $re => [, $how]) {
            if (! in_array($how, ['overdue', 'unpaid', 'late', 'expiring'], true) && preg_match($re, $q)) {
                return true;
            }
        }
        foreach (self::STATUS_WORDS[$entity] ?? [] as $words) {
            if (preg_match('~ (?:'.$words.') ~u', $q)) {
                return true;
            }
        }
        foreach ((self::ENTITIES[$entity][0])::STATUSES ?? [] as $label) {
            if (str_contains($q, ' '.mb_strtolower((string) $label).' ')) {
                return true;
            }
        }

        return false;
    }

    /** The date of the event each status is reached by, per kind of record. */
    private const EVENTS = ['order' => ['issued_at' => ['issued'], 'delivered_at' => ['delivered'], 'cancelled_at' => ['cancelled']], 'invoice' => ['paid_at' => ['paid']], 'quote' => ['submitted_at' => ['submitted']], 'rfq' => ['awarded_at' => ['awarded'], 'published_at' => ['open'], 'cancelled_at' => ['cancelled']],
        'market' => ['delivered_at' => ['delivered'], 'created_at' => ['placed'], 'cancelled_at' => ['cancelled']]];

    /** The records an answer before was about, as the structure of this class (also from the tables of AskData). */
    private function fromBefore(?array $before): ?array
    {
        if (! $before) {
            return null;
        }
        $base = ['period' => null, 'date' => null, 'dated' => false, 'statuses' => [], 'groups' => [], 'types' => [], 'exclude' => [], 'mine' => false, 'supplier' => null, 'sort' => null, 'want' => [], 'by' => false, 'list' => true];
        if (($before['tool'] ?? null) === 'stats' && isset(self::ENTITIES[$before['args']['entity'] ?? ''])) {
            return $before['args'] + $base;
        }
        $args = (array) ($before['args'] ?? []);
        // "how much have I spent this year?" → "and how much of it is not invoiced yet?": the orders of that spend, sent out.
        if (($before['tool'] ?? null) === 'spend' && in_array($args['mode'] ?? '', ['total', 'suppliers'], true)) {
            $p = $args['period'] ?? null;
            $p = is_string($p) && preg_match('~^q:(\d{4}):([1-4])$~', $p, $m) ? 'qr:'.$m[1].'-'.$m[2] : $p;
            // "since January", "from April to June": the months of the spend, as days.
            if (is_string($p) && preg_match('~^mr:(\d{4}):(\d{1,2}):(\d{1,2})$~', $p, $m)) {
                $p = 'd:'.CarbonImmutable::create((int) $m[1], (int) $m[2], 1)->format('Y-m-d').':'.CarbonImmutable::create((int) $m[1], (int) $m[3], 1)->endOfMonth()->format('Y-m-d');
            }
            if ($p !== null && ! (is_string($p) && (in_array($p, ['today', 'week', 'last_week', 'month', 'last_month', 'quarter', 'last_quarter', 'year', 'last_year'], true) || preg_match('~^(?:y|m|d|qr|days|mo):~', $p)))) {
                return null;
            }

            return ['entity' => 'order', 'exclude' => ['draft', 'cancelled'], 'period' => $p, 'date' => 'created_at', 'supplier' => $args['supplier'] ?? null, 'list' => false] + $base;
        }

        return match (true) {
            ($before['tool'] ?? null) === 'orders' && ($args['mode'] ?? '') === 'late' => ['entity' => 'order', 'groups' => ['late']] + $base,
            ($before['tool'] ?? null) === 'invoices' && ($args['mode'] ?? '') === 'overdue' => ['entity' => 'invoice', 'groups' => ['overdue']] + $base,
            ($before['tool'] ?? null) === 'invoices' => ['entity' => 'invoice', 'groups' => ['unpaid']] + $base,
            ($before['tool'] ?? null) === 'contracts' && ($args['mode'] ?? '') === 'ending' => ['entity' => 'contract', 'groups' => ['expiring'], 'period' => 'next:'.(int) ($args['days'] ?? 60), 'date' => 'ends_on'] + $base,
            ($before['tool'] ?? null) === 'contracts' => ['entity' => 'contract', 'statuses' => ['active']] + $base,
            default => null,
        };
    }

    /** "The biggest", "the cheapest", "ends first", "closes last": [amount or date, asc or desc], or null. */
    private function sort(string $q): ?array
    {
        return match (true) {
            // "which contract runs the longest", "действует дольше всех", "ən uzun müddət qüvvədə qalan": the latest end date.
            (bool) preg_match('~ (?:(?:runs?|lasts?|valid|good|in force|active|stays? in force)(?: for)? (?:the )?longest|longest[- ](?:running|lasting|valid)|действу\w* (?:\S+ )?дольше\w*|дольше (?:всех|всего) (?:действу|будет действ|продл)\w*|en uzun (?:muddet\w* )?(?:quvvede|etibarli|davam|aktiv)\w*|en gec bit\w*|en sonda bit\w*|позже (?:всех|всего) (?:истека|заканчива|закончи)\w*|(?:истека|заканчива)\w* позже (?:всех|всего)) ~u', $q) => ['date', 'desc'],
            // "the most overdue", "waited the longest", "ən çox gecikən", "дольше всех ждёт": the earliest date the records
            // count by (expected, deadline, due), not the biggest amount.
            (bool) preg_match('~ (?:most (?:overdue|late|delayed)|latest overdue|(?:waited|waiting|been waiting|open|pending|overdue|late) (?:the )?longest|longest (?:waiting|wait|overdue|open|pending)|en cox (?:gecik|gozle|lengi)\w*|en uzun (?:muddet|zaman)?\s?(?:gozle|gecik)\w*|ən çox (?:gecik|gözlə)\w*|(?:опазд|просроч|задерж|запазд)\w* (?:больше|сильнее|дольше|сильней) (?:всех|всего)|(?:gecik|lengi)\w* en cox|дольше (?:всех|всего)|сильнее (?:всех|всего)|больше всех (?:просроч|опазд|ждёт|ждет)\w*|самы\w* (?:просроченн|задержанн|старый просроч)\w*|давно (?:всех|всего)) ~u', $q) => ['date', 'asc'],
            // "Ən çox istifadə olunan müqavilə", "the most used contract", "больше всего использован": by the share released.
            (bool) preg_match('~ (?:(?:most|least) (?:used|utili[sz]ed|drawn)|en (?:cox|az) istifade\w*|en (?:cox|az) xerclen\w*|(?:больше|меньше) всего (?:использ|выбра)\w*|наиболее использ\w*|наименее использ\w*|closest to (?:its |the |their )?(?:ceiling|limit|cap)|nearest (?:its |the )?(?:ceiling|limit)|(?:almost|nearly) (?:used up|exhausted|full)|limit\w* (?:en )?yaxin\w*|hedd\w* (?:en )?yaxin\w*|ближе (?:всего |всех )?к (?:потолку|лимиту)|почти (?:выбран|исчерпан)\w*) ~u', $q)
                => ['used', preg_match('~ (?:least|en az|меньше|наименее) ~u', $q) ? 'asc' : 'desc'],
            // "Which one is rated highest", "reytinqi ən yüksək olan", "с самым высоким рейтингом": suppliers by rating.
            (bool) preg_match('~ (?:rated (?:the )?(?:highest|best|lowest|worst)|(?:highest|best|top|lowest|worst)[ -]rated|(?:highest|best|lowest|worst) rating|en yuksek reyting\w*|en yuksek reytinq\w*|reytinqi en (?:yuksek|asagi)\w*|reytingi en (?:yuksek|asagi)\w*|en asagi reyt\w*|(?:самый )?(?:высок|низк)\w* рейтинг\w*|наивысш\w* рейтинг\w*|лучш\w* рейтинг\w*|худш\w* рейтинг\w*) ~u', $q)
                => ['rating', preg_match('~ (?:lowest|worst|asagi|низк\w*|худш\w*) ~u', $q) ? 'asc' : 'desc'],
            // "ən tez bitən", "which ends first", "раньше всех истекает": the earliest date, not the smallest amount.
            (bool) preg_match('~ (?:en tez|en evvel|soonest|earliest|first) (?:\S+ )?(?:bit\w*|bagla\w*|qurtar\w*|end\w*|clos\w*|expir\w*|catdir\w*|catacaq|gel\w*|deliver\w*|arriv\w*|due)|(?:bit\w*|bagla\w*|end\w*|clos\w*|expir\w*|истека\w*|заканчива\w*|закрыва\w*) (?:en tez|first|soonest|раньше всех|первым)|раньше всех ~u', $q) => ['date', 'asc'],
            (bool) preg_match(self::MAX, $q), (bool) preg_match('~ (?:biggest|largest|en boyuk\w*|ən böyük|сам[ыоаяу]\w* (?:больш|крупн|дорог)\w*|most expensive|dearest|en bahali\w*|en baha\w*|priciest|costliest|bigger|larger|pricier|dearer|costlier|more expensive|higher (?:value|amount|total)|highest (?:value|amount|total)|daha (?:boyuk|bahali|baha)\w*|крупнее|подороже|дороже(?! \d)|больше (?:всего|всех)(?! \d)) ~u', $q) => ['amount', 'desc'],
            (bool) preg_match(self::MIN, $q), (bool) preg_match('~ (?:smaller|cheaper|less expensive|lower (?:value|amount|total)|daha (?:ucuz|kicik)\w*|подешевле|дешевле(?! \d)|мельче) ~u', $q) => ['amount', 'asc'],
            (bool) preg_match('~ (?:first(?! (?:time|half|quarter))|earliest|soonest|ends? first|closes? first|en tez|en evvel|ilk(?! (?:\d|yari\w*|rub\w*|kvartal\w*))|ilki|ilkini|ilk olan\w*|birincisi|birinci(?! (?:yari\w*|rub\w*|kvartal\w*))|раньше (?:всех|всего)|перв(?:ы|ая|ое|ую|ой)\w*(?! (?:\d|раз|полугоди|половин|квартал))|ближайш\w*(?! \d)|скорее всего) ~u', $q) => ['date', 'asc'],
            // "which is the oldest?", "ən köhnəsi", "самый старый": the first made; "the newest": the last made.
            (bool) preg_match('~ (?:oldest|en kohne\w*|сам\w* стар\w*|самый ранний|самого старого) ~u', $q) => ['date', 'asc'],
            (bool) preg_match('~ (?:newest|most recent\w*|en yeni\w*|сам\w* нов\w*|самый свежий) ~u', $q) => ['date', 'desc'],
            (bool) preg_match('~ (?:last(?! (?:week|month|year|quarter|\d))|latest|en gec|en son|sonuncu\w*|son(?= (?:sifaris|faktura|qaime|hesab|sorgu|teklif|muqavile|teleb|rfq|po\b|order|invoice))|позже (?:всех|всего)|самы\w* поздн\w*|последн\w*(?! (?:\d|дн|недел|месяц|год|квартал))) ~u', $q) => ['date', 'desc'],
            default => null,
        };
    }

    /** The record type a question counts: the one named right after "how many", else the first one named. */
    private function entity(User $user, string $q): ?string
    {
        $found = [];
        foreach (self::ENTITIES as $key => [, $module, , $words]) {
            foreach ($words as $w) {
                $re = str_starts_with($w, '=') ? '~ '.preg_quote(substr($w, 1), '~').' ~u' : '~ '.preg_quote($w, '~').'\S*~u';
                if (preg_match($re, $q, $m, PREG_OFFSET_CAPTURE)) {
                    $found[$key] = min($found[$key] ?? PHP_INT_MAX, $m[0][1]);
                }
            }
        }
        // "Marketplace orders" are marketplace orders; for a store, every order is one.
        $store = in_array($user->role, ['seller', 'market_worker'], true) || (! $user->allowed('orders') && $user->allowed('marketplace'));
        if (isset($found['market']) || ($store && (isset($found['order']) || preg_match('~ (?:magaz|store|shop|магазин)\S*~u', $q)))) {
            unset($found['order']);
            $found['market'] = min($found['market'] ?? PHP_INT_MAX, $found['order'] ?? PHP_INT_MAX, PHP_INT_MAX - 1);
        }
        // "Requests I have won", "neçə dəfə qalib gəlmişəm": a supplier wins with a quote.
        if (in_array($user->role, ['supplier', 'supplier_worker'], true) && preg_match('~ (?:won|win|wins|qalib|qazan\w*|ud(?:ub|mus|duq|dum|dug|du|an)\w*|выигр\w*|победи\w*) ~u', $q) && ! isset($found['order']) && ! isset($found['contract'])) {
            return 'quote';
        }
        // "Faktura gəlməyən sifarişlər", "orders without an invoice": orders, though the invoice is named first.
        if (isset($found['order'], $found['invoice']) && preg_match((string) array_search(['not invoiced yet', 'uninvoiced'], self::GROUPS['order'], true), $q)) {
            return 'order';
        }
        // "heç təklif almayan sorğular", "3-dən çox təklif alan tenderlər": the requests, though the quotes are named first.
        if (isset($found['quote'], $found['rfq']) && $found['quote'] < $found['rfq']
            && preg_match('~ (?:teklif\w*|quot\w*|offer\w*) (?:\w+ )?(?:alan|almayan|almis\w*|almamis\w*|gelen|gelmeyen|gelmis\w*|gelmemis\w*|olan|olmayan|yoxdur)~u', $q)) {
            return 'rfq';
        }
        // "The supplier's invoices": the supplier is who, the invoices are what.
        if (count($found) > 1) {
            unset($found['supplier']);
        }
        // "neçə faizi gecikmə ilə çatdırılıb?", "how many were delivered late?": what is delivered is an order.
        if (! $found && preg_match('~ (?:delivered|arrived|catdiril\w*|доставлен\w*|доставил\w*) ~u', $q) && preg_match('~ (?:how many|nece|neche|сколько|percent\w*|faiz\w*|процент\w*|дол[яиюе]) ~u', $q)) {
            $found[$store ? 'market' : 'order'] = 0;
        }
        // A store's "how much have I sold this year?", "bu il nə qədər satış etmişəm?": its marketplace orders.
        if (! $found && $store && preg_match('~ (?:sold|sell\w*|sales|revenue|satis\w*|satmis\w*|satdi\w*|satdig\w*|продал\w*|продаж\w*|выручк\w*) ~u', $q)
            && ! preg_match('~ (?:products?|items?|goods|mehsul\w*|mal\w*|товар\w*|not sold|unsold|have not|haven t|satilmay\w*|satmamis\w*|не прода\w*|непрода\w*) ~u', $q)) {
            $found['market'] = 0;
        }
        // "how much did we pay out in May?", "iyunda nə qədər ödəniş etmişik?", "сколько мы выплатили?": paid invoices.
        if (! $found && $user->allowed('invoices') && preg_match('~ (?:pa(?:y|id) out|payout\w*|payments? made|did we pay|have we paid|we(?: ve| have)? paid|been paid|got paid|odedik\w*|odediy\w*|odemisik|odemisdik|odenis (?:etmisik|etdik|etmisdik|edilib|olunub)|выплатил\w*|выплачен\w*|выплат\w*|заплатил\w*|оплатили) ~u', $q)) {
            $found['invoice'] = 0;
        }
        // A supplier's people: "qiymətləndirmələrim", "мои оценки" are the field assessments of their company (no scorecard
        // is theirs to count).
        if (! $found && in_array($user->role, ['supplier', 'supplier_worker'], true) && preg_match('~ (?:qiymetlendirm\w*|deyerlendirm\w*|оценк\w*|оценок|evaluations?) ~u', $q)) {
            $found['assessment'] = 0;
        }
        if (! $found) {
            return null;
        }
        if (preg_match('~ (?:how many|nece|neche|сколько|number of) ~u', $q, $m, PREG_OFFSET_CAPTURE)) {
            $after = array_filter($found, fn ($at) => $at > $m[0][1]);
            if ($after) {
                asort($after);

                return (string) array_key_first($after);
            }
        }
        asort($found);

        return (string) array_key_first($found);
    }

    /** Statuses, groups, exclusions, the period and its date, "mine" and "by status" of a question about one record type. */
    private function read(User $user, string $entity, string $q): array
    {
        $groups = [];
        $rest = $q;
        foreach (self::GROUPS[$entity] ?? [] as $re => [$label, $how]) {
            if (preg_match($re, $rest)) {
                $groups[] = $how;
                $rest = (string) preg_replace($re, ' ', $rest);
            }
        }
        // Kinds of request: "açıq tender (public)", "invited suppliers only".
        $types = [];
        if ($entity === 'rfq') {
            foreach (['public' => '~ (?:public(?: tender)?|aciq tender\w*|umumi tender\w*|открыт\w* тендер\w*|публичн\w*) ~u', 'invited' => '~ (?:invited (?:suppliers )?only|yalniz devetli|devetle|только по приглашени\w*|закрыт\w* (?:тендер|запрос)\w*) ~u'] as $type => $re) {
                if (preg_match($re, $rest)) {
                    $types[] = $type;
                    $rest = (string) preg_replace($re, ' ', $rest);
                }
            }
        }
        $statuses = $exclude = $found = [];
        $model = self::ENTITIES[$entity][0];
        // "на утверждении", "awaiting approval", "təsdiq gözləyən" invoices: those not decided yet, never the approved ones.
        if ($entity === 'invoice' && preg_match('~ (?:(?:awaiting|pending|waiting for|waiting|up for|for) (?:the |an? )?approval|на утвержд\w*|на согласован\w*|ожида\w* (?:утвержд|одобрен|согласован)\w*|жд\w* (?:утвержд|одобрен|согласован)\w*|tesdiq(?:i|ini)? gozle\w*|tesdiqde\w*|tesdiq merhelesinde\w*) ~u', $rest)) {
            $statuses = ['submitted', 'matched', 'disputed'];
            $rest = (string) preg_replace('~ (?:(?:awaiting|pending|waiting for|waiting|up for|for) (?:the |an? )?approval|на утвержд\w*|на согласован\w*|ожида\w* (?:утвержд|одобрен|согласован)\w*|жд\w* (?:утвержд|одобрен|согласован)\w*|tesdiq(?:i|ini)? gozle\w*|tesdiqde\w*|tesdiq merhelesinde\w*) ~u', ' ', $rest);
        }
        // "how many orders have I placed?": placing them, not the status Placed.
        if ($entity === 'market') {
            $rest = (string) preg_replace('~ (?:have|did|had) (?:i|we|you) (?:placed|place) | (?:i|we|i ve|we ve) placed ~u', ' mine ', $rest);
        }
        // "təhvil verilib" (handed over) is one word of delivery: its "verilib" is not the status Placed or Issued.
        $rest = (string) preg_replace('~ tehvil (?:veril|verd|verm|verec)\w*~u', ' tehvil', $rest);
        foreach ($model::STATUSES as $key => $name) {
            $alts = [preg_quote(AskVocabulary::fold($name), '~'), preg_quote(AskVocabulary::fold(Translator::text($name, 'az')), '~'), preg_quote(AskVocabulary::fold(Translator::text($name, 'ru')), '~')];
            if (isset(self::STATUS_WORDS[$entity][$key])) {
                $alts[] = self::STATUS_WORDS[$entity][$key];
            }
            $re = '~ (?:'.implode('|', array_unique($alts)).') ~u';
            if (! preg_match($re, $rest, $m, PREG_OFFSET_CAPTURE)) {
                continue;
            }
            // "not counting the cancelled ones", "ləğv olunanları saymadan": a status beside such words is left out.
            $at = $m[0][1];
            // The offset is in bytes; the window is in letters (Cyrillic and Azerbaijani letters take two bytes).
            $ch = mb_strlen(substr($rest, 0, $at));
            $len = mb_strlen($m[0][0]);
            // "не доставлены и не отменены", "ləğv olunmayan", "not cancelled": the status is left out, not counted.
            $after = substr($rest, $at, strlen($m[0][0]) + 30);
            // "approved but haven't paid", "not yet paid", "yet to be paid": the status is left out too.
            $negated = preg_match('~(?:n t|\w+nt|\bnot|\bnot yet|\bnever|\byet to|\bnobody|\bno one|\bnoone|\bnobody has|\bno one has|\bawaiting|\bwaiting to be|\bwaiting for|\bpending)(?: been| be| yet| has| have)? $~u', substr($rest, max(0, $at - 20), 20).' ')
                // "nobody has acknowledged", "никто не подтвердил", "təhvil gözləyən" (waiting for the handover): not reached yet.
                || preg_match('~ (?:никто не|никто ещ[её] не)(?: \S+)? $~u', substr($rest, max(0, $at - 24), 24).' ')
                || preg_match('~^ \S+ (?:gozleyen\w*|gozleyir\w*|gozlenilen\w*|gozlenir\w*)\b~u', $after)
                || preg_match('~ (?:не|not|ni) $~u', substr($rest, max(0, $at - 4), 4).' ') || preg_match('~ (?:не|not) ~u', ' '.substr($rest, max(0, $at - 5), 5).' ')
                // A negative word that is itself a word of the status ("göndərilməmiş" is a draft) is not a status left out.
                || (preg_match('~^ \S*(?:mayan|meyen|mamis|memis|mayib|meyib|madan|meden|ilmeyen|ilmayan|unmayan|olunmayan|olmayan|edilmeyen)\b~u', $m[0][0])
                    && ! (isset(self::STATUS_WORDS[$entity][$key]) && preg_match('~^ (?:'.self::STATUS_WORDS[$entity][$key].') $~u', $m[0][0]))
                    && ! preg_match('~^ (?:'.implode('|', array_slice($alts, 0, 3)).') $~u', $m[0][0]))
                || preg_match('~^ \S+ (?:olunmayan|olunmamis|edilmeyen|edilmemis|olmayan|olmamis)\b~u', $after)
                // "pulu verilməyən", "ödənişi edilməmiş": any verb in its negative participle right after the status word.
                || preg_match('~^ \S+ \S+(?:ilmeyen|ilmayan|ilmemis|ilmamis|unmayan|unmamis|nmeyen|nmayan|lmeyen|lmayan)\b~u', $after);
            // "paid or not", "ödənilib ya yox", "оплачен или нет": both sides, so no filter by this status.
            if (preg_match('~^ \S+ (?:or not|ya yox|ya da yox|yoxsa yox|или нет)\b~u', $after.' ')) {
                continue;
            }
            // "Bakıya çatdırılan sifarişlər": delivered TO a place, the delivery address, not the status Delivered.
            if ($entity === 'order' && $key === 'delivered' && preg_match('~ \S+(?:ya|ye|a|e) (?:catdirilan|catdirilacaq|catdirilir|catdirilmali)~u', $rest)) {
                continue;
            }
            // "issued in November, not counting drafts": words of leaving out that come after this status and before another
            // status word belong to that one ("drafts"), not to this one.
            $found[$key] = ['ch' => $ch, 'len' => $len, 'negated' => (bool) $negated];
        }
        // "approved or paid, drafts left out", "issued in November, not counting drafts", "excluding drafts and cancelled":
        // each word of leaving out belongs to the status nearest to it (and to those listed with that one), never to every
        // status within reach.
        $left = [];
        if ($found && preg_match_all('~(?<= )'.substr(self::EXCLUDE, 2, -3).'(?= )~u', $rest, $vv, PREG_OFFSET_CAPTURE)) {
            uasort($found, fn ($a, $b) => $a['ch'] <=> $b['ch']);
            $keys = array_keys($found);
            foreach ($vv[0] as [$verb, $byte]) {
                $vch = mb_strlen(substr($rest, 0, $byte));
                $vend = $vch + mb_strlen($verb);
                // Azerbaijani words of leaving out, and "left out", "excluded", come after what they leave out ("ləğv olunanlar
                // xaric", "drafts left out"); "excluding", "without", "без", "кроме" come before it. That side is looked at first.
                $back = (bool) preg_match('~^(?:sayma\w*|sayilma\w*|cix\w*|xaric\w*|kenarda|nezere \S+|hesaba \S+|daxil \S+|olmadan|olmasin|excluded|left out|omitted|skipped|ignored)$~u', $verb);
                $best = null;
                foreach ([$back, ! $back] as $before) {
                    $gap = 41;
                    foreach ($found as $key => $f) {
                        if (($f['ch'] >= $vend) === $before) {
                            continue;
                        }
                        $g = $f['ch'] >= $vend ? $f['ch'] - $vend : max(0, $vch - ($f['ch'] + $f['len']));
                        if ($g < $gap) {
                            [$best, $gap] = [$key, $g];
                        }
                    }
                    if ($best !== null) {
                        break;
                    }
                }
                if ($best === null) {
                    continue;
                }
                $left[$best] = true;
                // The statuses listed with it, on the side away from the words: "drafts and cancelled", "черновики и отменённые".
                $i = array_search($best, $keys, true);
                $step = $found[$best]['ch'] >= $vend ? 1 : -1;
                for ($j = $i + $step; isset($keys[$j]); $j += $step) {
                    [$a, $b] = $step > 0 ? [$found[$keys[$j - 1]], $found[$keys[$j]]] : [$found[$keys[$j]], $found[$keys[$j + 1]]];
                    $between = mb_substr($rest, $a['ch'] + $a['len'], max(0, $b['ch'] - $a['ch'] - $a['len']));
                    // Commas are gone by now: only a word of joining makes a list ("approved or paid drafts" is two things).
                    if (! preg_match('~^\s*(?:and|or|ve|veya|ya da|hem de|hem|и|или|а также)\s*(?:the |also |da |de )?$~u', $between)) {
                        break;
                    }
                    $left[$keys[$j]] = true;
                }
            }
        }
        foreach ($found as $key => $f) {
            // "qaralamalar daxil", "including drafts", "включая черновики": kept in, not the only ones counted.
            if (! isset($left[$key]) && (preg_match('~^\s*(?:daxil\w*|included|inclusive)\b~u', mb_substr($rest, $f['ch'] + $f['len'], 12))
                || preg_match('~(?:including|incl|inclusive of|включая|в том числе|daxil olmaqla)\s*$~u', mb_substr($rest, max(0, $f['ch'] - 16), min($f['ch'], 16))))) {
                continue;
            }
            if ($f['negated'] || isset($left[$key])) {
                $exclude[] = $key;
            } elseif (! in_array($key, $groups, true)) {
                $statuses[] = $key;
            }
        }
        $negatedKeys = array_keys(array_filter($found, fn ($f) => $f['negated']));
        // "Not shipped yet", "yola salınmayıb", "ещё не отгружены": issued or acknowledged, the stages before In transit. Beside
        // "in transit … or" the Azerbaijani "hələ göndərilməyib" means the same: "yoldadır və ya hələ göndərilməyib".
        if ($entity === 'order' && (preg_match('~ (?:not (?:yet )?(?:been )?shipped|(?:hasn t|haven t|has not|have not) (?:yet )?(?:been )?shipped|unshipped|yet to (?:be )?ship\w*|waiting to (?:be )?ship\w*|still to (?:be )?ship\w*|yola salinma\w*|yola cixma\w*|(?:ещ[её] )?не отгруж\w*|неотгруж\w*|ожида\w* отгрузк\w*) ~u', $rest)
            || (in_array('in_transit', $statuses, true) && preg_match('~ (?:or|ve ya|veya|yaxud|или|либо) (?:\S+ )?(?:hele (?:de )?)?gonderilme\w* ~u', $rest)))) {
            $statuses = array_values(array_unique([...$statuses, 'issued', 'acknowledged']));
            $exclude = array_values(array_diff($exclude, ['in_transit', 'delivered', 'invoiced', 'issued', 'draft']));
        }
        // "отправлены, но ещё не доставлены", "sent but not delivered yet": from that stage to the last one before delivery,
        // never that stage alone beside the open ones.
        if ($entity === 'order' && count($statuses) === 1 && in_array($statuses[0], ['issued', 'acknowledged'], true) && in_array('moving', $groups, true)) {
            $chain = self::STAGES['order'];
            $statuses = array_slice($chain, array_search($statuses[0], $chain, true), array_search('delivered', $chain, true) - array_search($statuses[0], $chain, true));
            $groups = array_values(array_filter($groups, fn ($g) => $g !== 'moving'));
        }
        // A word of a group that is also a status ("won", "submitted") is counted once.
        // "not approved", "çatdırılmayan", "не доставлены": a stage left out leaves out the stages after it too - a paid run was
        // approved, an invoiced order was delivered.
        foreach (array_intersect($exclude, $negatedKeys) as $key) {
            $chain = self::STAGES[$entity] ?? [];
            if (($at = array_search($key, $chain, true)) !== false) {
                $exclude = [...$exclude, ...array_slice($chain, $at + 1)];
            }
        }
        $exclude = array_values(array_unique($exclude));
        $statuses = array_values(array_diff($statuses, $groups));
        // "assigned to me", "mənə tapşırılıb", "назначены мне": whose they are, not the status Assigned.
        if ($entity === 'assessment' && $statuses === ['assigned'] && preg_match('~ (?:assigned to me|assigned me|do i have assigned|have i been assigned|i (?:was|ve been|have been|am) assigned|my assigned|mene tapsir\w*|tapsirilan\w*|мне назнач\w*|назначен\w* мне|мои назначен\w*|на меня) ~u', $q)) {
            $statuses = [];
            $assignedToMe = true;
        }
        // "отправлены, но ещё не доставлены", "sent but not yet delivered", "göndərilib, amma çatdırılmayıb": a stage reached and
        // a later one not - every stage between them.
        $chain = self::STAGES[$entity] ?? [];
        if (count($statuses) === 1 && $exclude && ($from = array_search($statuses[0], $chain, true)) !== false) {
            $to = min(array_map(fn ($x) => ($i = array_search($x, $chain, true)) === false ? PHP_INT_MAX : $i, $exclude));
            if ($to !== PHP_INT_MAX && $to > $from + 1) {
                $statuses = array_slice($chain, $from, $to - $from);
            }
        }
        // "Active suppliers": a status of the record counted, never of a record merely named beside it.
        [$period, $date, $dated] = $this->period($entity, $q, $groups);
        // An event in a period ("sent in October", "paid in the last 6 months", "noyabrda verilən"): counted by the date of
        // the event, whatever the status is now, not only the records still in that status.
        $events = self::EVENTS;
        if ($period !== null && isset($events[$entity][$date])) {
            $statuses = array_values(array_diff($statuses, $events[$entity][$date]));
        }
        // "Due to be delivered in the next 30 days": on its way, by the date it is expected.
        if ($entity === 'order' && $date === 'expected_at' && in_array('delivered', $statuses, true) && ! preg_match('~ (?:already|artiq|уже) ~u', $q)) {
            $statuses = array_values(array_diff($statuses, ['delivered']));
            $groups = array_values(array_unique([...$groups, 'moving']));
        }

        // "сколько выиграло, а сколько нет", "how many won and how many didn't": both sides, so every status counted.
        $versus = (bool) preg_match('~ (?:nece|neçe)si (?:yox|yoxdur|deyil|olmayib|uduzub)~u', $q.' ')
            // "neçə yoxlamamız var, neçəsi təsdiqlənib", "how many…, and how many of them…": the whole and each status.
            || (preg_match('~ (?:nece|neçe|how many|сколько) .+ (?:nece|neçe)si |, (?:and )?how many of them |(?<=\S),? сколько из них ~u', $q.' ') && ! preg_match('~ (?:nece|neçe)si (?:var|qalib|qalir) ~u', $q.' ')) || (bool) preg_match('~ (?:а|and|but|ve|amma|ya) (?:сколько|how many|nece|nece dene|neçə) (?:нет|не\w*|not|no|didn t|did not|haven t|yox|yoxdur|deyil|olmayib|olmayan|проиграл\w*|lost)~u', $q.' ');
        $asked = [];
        if ($versus) {
            $asked = array_values(array_unique([...$statuses, ...array_intersect($groups, array_keys(self::ENTITIES[$entity][0]::STATUSES))]));
            // The other side of what was asked is said too, even at 0: won and lost, paid and approved.
            $other = ['won' => 'lost', 'lost' => 'won', 'paid' => 'approved', 'approved' => 'paid', 'delivered' => 'in_transit', 'accepted' => 'declined', 'active' => 'expired'];
            foreach ($asked as $k) {
                if (isset($other[$k]) && isset(self::ENTITIES[$entity][0]::STATUSES[$other[$k]])) {
                    $asked[] = $other[$k];
                }
            }
            $asked = array_values(array_unique($asked));
            $statuses = [];
            $groups = array_values(array_diff($groups, array_keys(self::ENTITIES[$entity][0]::STATUSES)));
        }

        return [
            'extra' => $this->extra($user, $entity, $q),
            'entity' => $entity, 'period' => $period, 'date' => $date, 'dated' => $dated, 'statuses' => $statuses, 'groups' => $groups, 'types' => $types, 'exclude' => $exclude,
            'mine' => isset($assignedToMe) || $user->role !== 'admin' && (preg_match(self::MINE, $q) || preg_match(self::MINE_AZ, $q) || preg_match('~ (?:sifaris|rfq|teleb|muqavile|teklif|qaime|faktura)\S*(?:im|imi|imin|um|m) ~u', $q)),
            'by' => $versus || preg_match(self::GROUP_BY, $q),
            'asked' => $asked,
        ];
    }

    /**
     * The marketplace orders a person of a store picked or delivered (their done tasks), with the units in them: a store
     * worker or seller named, or the person asking when they work in a store and say "I". Only orders this account sees.
     */
    private function workerOrders(User $user, string $question, string $q): ?array
    {
        $pick = (bool) preg_match('~ (?:pick\w*|pack\w*|collect\w*|yig\w*|qablasdir\w*|собрал\w*|собира\w*|упаков\w*|комплектов\w*) ~u', $q);
        $deliver = (bool) preg_match('~ (?:deliver\w*|catdir\w*|aparib|aparmis\w*|apardi\w*|teslim\w*|tehvil\w*|доставил\w*|отвез\w*|отвёз\w*|привез\w*|развез\w*) ~u', $q);
        // Money in the orders ("на какую сумму", "how much were they worth") is the store's figure, not a worker's.
        if ($pick === $deliver || ! $user->allowed('marketplace')
            || preg_match('~ (?:how much|worth|value|total money|money|sum|amount|ne qeder|neceye|mebleg\w*|deyer\w*|pul\w*|сумм\w*|стоимост\w*|денег|деньг\w*|en iri\w*|en boyuk\w*|biggest|largest) ~u', $q)) {
            return null;
        }
        $who = $this->personNamed($user, $this->raw !== '' ? $this->raw : $q, 'market');
        // The person asking only when they say "I" ("я собрал", "mən yığmışam", "I picked"): "my store's orders" and "we
        // delivered" are the store's.
        if (! is_int($who) && in_array($user->role, ['market_worker', 'seller'], true)
            && preg_match('~ (?:i|я|men|mən) ~u', $q) || (! is_int($who) && in_array($user->role, ['market_worker', 'seller'], true) && preg_match('~ \S+(?:dim|dım|dum|düm|misem|misam|mışam|mişəm|müşəm|muşam|musam) ~u', $q))) {
            $who = $user->id;
        }
        if (! is_int($who) || ! in_array(User::query()->whereKey($who)->value('role'), ['market_worker', 'seller'], true)) {
            return null;
        }
        $type = $pick ? 'pick' : 'deliver';
        $span = $this->spanOf('market', $q);
        $ids = DB::table('worker_tasks')->where('type', $type)->where('status', 'done')->where('done_by', $who)
            ->when($span, fn ($w) => $w->whereBetween('done_at', [$span[0], $span[1]]))->pluck('market_order_id')->unique()->all();
        $orders = MarketOrder::visibleTo($user)->whereIn('id', $ids)->orderBy('id')->get(['id', 'number', 'status']);
        $name = (string) User::query()->whereKey($who)->value('name');
        $a = $this->blank('market', ['entity' => 'market', 'worker' => $who, 'task' => $type], $this->t($pick ? 'Orders picked' : 'Orders delivered').' - '.$name);
        $a['kind'] = 'list';
        $a['facts'][] = [$this->t('Count'), (string) $orders->count()];
        $units = DB::table('market_order_items')->whereIn('market_order_id', $orders->pluck('id'))->selectRaw('unit, sum(quantity_milli) as q')->groupBy('unit')->pluck('q', 'unit');
        $a['text'][] = $this->t('Count').': '.$orders->count().'.';
        if ($units->isNotEmpty()) {
            $line = $units->map(fn ($v, $u) => Money::qty((int) $v).' '.$u)->implode(', ');
            $a['facts'][] = [$this->t('Units'), $line];
            $a['text'][] = $this->t('Units').': '.$line.'.';
        }
        foreach ($orders->take(20) as $o) {
            $a['points'][] = $o->number.' - '.$this->t(MarketOrder::STATUSES[$o->status] ?? (string) $o->status);
        }

        return $a;
    }

    /** The period a question names, as [from, to], or null. */
    private function spanOf(string $entity, string $q): ?array
    {
        [$key] = $this->period($entity, $q, []);

        return $key !== null ? $this->range($key) : null;
    }

    /**
     * "ödəniş paketlərinin hamısında neçə sçot var?", "how many invoices are in the paid payment run, and for how much?":
     * the invoices in payment runs (of the status named), counted and added up, run by run. The buying side only.
     */
    private function payrunInvoices(User $user, string $q): ?array
    {
        if (! preg_match('~ (?:payment runs?|pay runs?|payruns?|odenis paket\w*|odenis partiya\w*|платежн\w* (?:пакет|рейс|прогон)\w*|пакет\w* (?:платеж|оплат)\w*) ~u', $q)
            || ! preg_match('~ (?:invoic\w*|bills?|faktur\w*|qaime\w*|hesab\w*|scot\w*|schet\w*|сч[её]т\w*|инвойс\w*) ~u', $q)
            || ! ($this->howMany || preg_match('~ (?:how many|how much|number|total|sum|ne qeder|cemi|mebleg\w*|сколько|сумм\w*|итог\w*|всего) ~u', $q))
            || ! $user->isSourcing() || ! $user->allowed('invoices')) {
            return null;
        }
        $status = match (true) {
            (bool) preg_match('~ (?:paid|odenil\w*|odenmis\w*|оплачен\w*) ~u', $q) => 'paid',
            (bool) preg_match('~ (?:approved|tesdiqlen\w*|утвержд\w*|одобрен\w*) ~u', $q) => 'approved',
            (bool) preg_match('~ (?:draft\w*|qaralama\w*|черновик\w*) ~u', $q) => 'draft',
            default => null,
        };
        $span = $this->spanOf('order', $q);
        $runs = \App\Models\PaymentRun::query()->when($status, fn ($w) => $w->where('status', $status))->when($span, fn ($w) => $w->whereBetween('pay_on', [$span[0]->toDateString(), $span[1]->toDateString()]))->orderBy('pay_on')->get();
        $items = DB::table('payment_run_items')->whereIn('payment_run_id', $runs->pluck('id'))->selectRaw('payment_run_id, count(*) as c, sum(amount_cents) as s')->groupBy('payment_run_id')->get()->keyBy('payment_run_id');
        $a = $this->blank('payrun', ['entity' => 'payrun'], $this->t('Invoices in payment runs').($status ? ' - '.$this->t(ucfirst($status)) : ''));
        $total = (int) $items->sum('s');
        $count = (int) $items->sum('c');
        $cur = (string) ($runs->first()->currency ?? 'AZN');
        $a['text'][] = $this->t('Payment runs').': '.$runs->count().'. '.$this->t('Invoices').': '.$count.'. '.$this->t('Total').': '.Money::format($total, $cur).'.';
        $a['facts'] = [[$this->t('Invoices'), (string) $count], [$this->t('Total'), Money::format($total, $cur)]];
        foreach ($runs as $r) {
            $a['points'][] = $r->number.' ('.$this->t($r->statusLabel()).', '.\App\Support\UserTime::read($r->pay_on)->format('d.m.Y').'): '.(int) ($items[$r->id]->c ?? 0).' - '.Money::format((int) ($items[$r->id]->s ?? 0), (string) ($r->currency ?: 'AZN'));
        }

        return $a;
    }

    /** "2026-da neçə release order açılıb, ümumi dəyəri?": release orders against contracts, counted and added up. */
    private function releases(User $user, string $q): ?array
    {
        if (! preg_match('~ (?:release orders?|releases|call ?offs?|cagiris sifaris\w*|cagiris\w*|релиз\w*|заказ\w* по (?:рамочн\w* )?договор\w*|отгрузочн\w* заказ\w*) ~u', $q)
            || ! ($this->howMany || preg_match('~ (?:how many|how much|number|total|sum|value|worth|ne qeder|cemi|umumi\w*|deyer\w*|mebleg\w*|сколько|сумм\w*|итог\w*|всего|стоимост\w*) ~u', $q))
            || preg_match('~\bCT-~i', $q) || ! $user->allowed('contracts')
            // "how much has been called off on active contracts": the contracts' own summary (released, still free).
            || preg_match('~ (?:active|current|in force|expired|aktiv\w*|quvvede\w*|bitmis\w*|действующ\w*|активн\w*|в силе|истекш\w*) ~u', $q)) {
            return null;
        }
        $span = $this->spanOf('order', $q);
        $rows = \App\Models\ContractRelease::query()->whereIn('contract_id', Contract::visibleTo($user)->select('id'))->where('status', '!=', 'cancelled')
            ->when($span, fn ($w) => $w->whereBetween('created_at', $span))->get(['contract_id', 'total_cents']);
        $cur = Contract::whereIn('id', $rows->pluck('contract_id')->unique())->pluck('currency', 'id');
        $by = [];
        foreach ($rows as $r) {
            $c = (string) ($cur[$r->contract_id] ?? 'AZN');
            $by[$c] = ($by[$c] ?? 0) + (int) $r->total_cents;
        }
        $a = $this->blank('contract', ['entity' => 'release'], $this->t('Release orders'));
        $a['kind'] = 'data';
        $money = implode(' + ', array_map(fn ($c, $v) => Money::format($v, $c), array_keys($by), $by)) ?: Money::format(0, 'AZN');
        if ($span) {
            $a['text'][] = $this->t('Period').': '.$span[0]->format('d.m.Y').' - '.$span[1]->format('d.m.Y').'.';
        }
        $a['text'][] = $this->t('Count').': '.$rows->count().'. '.$this->t('Total').': '.$money.'.';
        $a['facts'] = [[$this->t('Count'), (string) $rows->count()], [$this->t('Total'), $money]];
        $a['text'][] = $this->t('Cancelled release orders are not counted.');

        return $a;
    }

    /**
     * "which active contract has the most money left?", "iki müqaviləmizdə birlikdə nə qədər limit qalıb?": the money still
     * free under the ceiling of contracts (ceiling less released), ranked or added up.
     */
    private function contractsLeft(User $user, string $q): ?array
    {
        if (! preg_match('~ (?:contract\w*|agreement\w*|muqavile\w*|договор\w*|контракт\w*) ~u', $q)
            || ! preg_match('~ (?:left|remain\w*|unused|still free|free|qalib|qalir|qalan|qaliq\w*|bos\w*|остал\w*|остат\w*|свобод\w*|неиспользован\w*) ~u', $q)
            || preg_match('~\bCT-~i', $q) || ! $user->allowed('contracts')) {
            return null;
        }
        [$n, $low] = $this->place($q);
        $sum = preg_match('~ (?:together|in total|altogether|combined|all|total|sum|birlikde|cemi|umumi\w*|hamisi\w*|вместе|всего|итого|в сумме|суммарно|общ\w*|суммарн\w*) ~u', $q);
        // "which one has the most left" ranks; "какой общий остаток" (what is the total left) adds up.
        $rank = $n > 1 || preg_match('~ (?:most|least|biggest|largest|smallest|en cox|en az|en boyuk|больше всего|меньше всего|наибольш\w*|наименьш\w*) ~u', $q)
            || (! $sum && preg_match('~ (?:which|what|hansi\w*|какой|какая|какого|в каком) ~u', $q));
        // A total over contracts of a status said ("в силе", "aktiv") is the contracts' own summary: ceilings, released, left.
        if (! $rank && (! $sum || preg_match('~ (?:active|current|in force|expired|aktiv\w*|quvvede\w*|bitmis\w*|действующ\w*|активн\w*|в силе|истекш\w*) ~u', $q))) {
            return null;
        }
        $active = ! preg_match('~ (?:all contracts|every contract|butun muqavile\w*|все договор\w*|expired|bitmis\w*|истекш\w*) ~u', $q);
        $rows = Contract::visibleTo($user)->when($active, fn ($w) => $w->where('status', 'active'))->get(['id', 'number', 'title', 'currency', 'ceiling_cents', 'released_cents']);
        $left = fn ($c) => max(0, (int) $c->ceiling_cents - (int) $c->released_cents);
        $a = $this->blank('contract', ['entity' => 'contract'], $this->t('Money still free under the ceiling'));
        $a['kind'] = 'data';
        if ($rows->isEmpty()) {
            $a['text'][] = $this->t('None of them.');

            return $a;
        }
        $by = [];
        foreach ($rows as $c) {
            $by[(string) ($c->currency ?: 'AZN')] = ($by[(string) ($c->currency ?: 'AZN')] ?? 0) + $left($c);
        }
        $all = implode(' + ', array_map(fn ($cur, $v) => Money::format($v, $cur), array_keys($by), $by));
        if ($rank && count($by) === 1) {
            $list = $rows->sort(fn ($x, $y) => ($low ? $left($x) <=> $left($y) : $left($y) <=> $left($x)) ?: strcmp((string) $x->number, (string) $y->number))->values();
            $at = $list[min($n, $list->count()) - 1];
            $a['text'][] = $this->t($low ? 'Place from the end' : 'Place').' '.min($n, $list->count()).': '.$at->number.' - '.Money::format($left($at), (string) ($at->currency ?: 'AZN'))
                .' ('.$this->t('ceiling').' '.Money::format((int) $at->ceiling_cents, (string) ($at->currency ?: 'AZN')).').';
            $a['facts'][] = [(string) $at->number, Money::format($left($at), (string) ($at->currency ?: 'AZN'))];
            $a['table'] = ['head' => [$this->t('Contract'), $this->t('Still free'), $this->t('Ceiling')], 'num' => [1, 2],
                'rows' => $list->take(10)->map(fn ($c) => [(string) $c->number, Money::format($left($c), (string) ($c->currency ?: 'AZN')), Money::format((int) $c->ceiling_cents, (string) ($c->currency ?: 'AZN'))])->all()];
        } else {
            $a['text'][] = $this->t('Still free').': '.$all.' ('.$this->t('Contracts').': '.$rows->count().').';
            $a['facts'][] = [$this->t('Still free'), $all];
            foreach ($rows as $c) {
                $a['points'][] = $c->number.': '.Money::format($left($c), (string) ($c->currency ?: 'AZN'));
            }
        }
        $active && $a['text'][] = $this->t('Active contracts only.');
        // A total said over active contracts names the ended ones left out, with what was never used on them.
        if ($active && ! ($rank && count($by) === 1)) {
            $ended = Contract::visibleTo($user)->where('status', '!=', 'active')->where('ceiling_cents', '>', 0)->orderBy('number')->limit(4)->get(['number', 'status', 'currency', 'ceiling_cents', 'released_cents']);
            foreach ($ended->count() <= 3 ? $ended : [] as $c) {
                $a['text'][] = $this->t('Not counted: :number is :status; :left of its ceiling was never used.', [':number' => $c->number, ':status' => $this->t((string) $c->status), ':left' => Money::format($left($c), (string) ($c->currency ?: 'AZN'))]);
            }
        }

        return $a;
    }

    /** "how many approvals did Denis Antonova sign off in October, and for how much?": the approval steps a person decided. */
    private function approvalsBy(User $user, string $q): ?array
    {
        if (! preg_match('~ (?:approv\w*|sign\w* off|signoffs?|tesdiq\w*|утвержд\w*|утвердил\w*|одобр\w*|согласова\w*|визир\w*) ~u', $q)
            || ! ($this->howMany || preg_match('~ (?:how many|how much|number|total|sum|add\w* up|ne qeder|cemi|mebleg\w*|сколько|сумм\w*|итог\w*) ~u', $q)) || ! $user->isSourcing()) {
            return null;
        }
        $approvers = DB::table('approvals')->whereNotNull('approver_id')->distinct()->pluck('approver_id')->all();
        $who = $this->personNamed($user, $this->raw !== '' ? $this->raw : $q, 'approval');
        // A first name alone ("Denis") is enough when one person who decides approvals has it.
        if (! is_int($who)) {
            $fits = User::query()->whereIn('id', $approvers)->get(['id', 'name'])->filter(fn ($u) => ($f = AskService::words((string) $u->name)[0] ?? '') !== '' && mb_strlen($f) >= 3 && preg_match('~ '.preg_quote($f, '~').'\pL{0,3} ~u', $q));
            $who = $fits->count() === 1 ? (int) $fits->first()->id : null;
        }
        if (! is_int($who)) {
            return null;
        }
        $span = $this->spanOf('order', $q);
        $status = preg_match('~ (?:reject\w*|redd\w*|отклон\w*) ~u', $q) ? 'rejected' : 'approved';
        $rows = DB::table('approvals')->where('approver_id', $who)->where('status', $status)->when($span, fn ($w) => $w->whereBetween('decided_at', $span))->get(['subject_type', 'reference', 'amount_cents', 'currency']);
        $by = [];
        foreach ($rows as $r) {
            $by[(string) ($r->currency ?: 'AZN')] = ($by[(string) ($r->currency ?: 'AZN')] ?? 0) + (int) $r->amount_cents;
        }
        $money = implode(' + ', array_map(fn ($c, $v) => Money::format($v, $c), array_keys($by), $by)) ?: Money::format(0, 'AZN');
        $a = $this->blank('approval', ['entity' => 'approval', 'person' => $who], $this->t($status === 'approved' ? 'Approvals signed off' : 'Approvals rejected').' - '.User::query()->whereKey($who)->value('name'));
        if ($span) {
            $a['text'][] = $this->t('Period').': '.$span[0]->format('d.m.Y').' - '.$span[1]->format('d.m.Y').'.';
        }
        $a['text'][] = $this->t('Count').': '.$rows->count().'. '.$this->t('Total').': '.$money.'.';
        $a['facts'] = [[$this->t('Count'), (string) $rows->count()], [$this->t('Total'), $money]];
        foreach ($rows->take(15) as $r) {
            $a['points'][] = (string) $r->reference.' - '.Money::format((int) $r->amount_cents, (string) ($r->currency ?: 'AZN'));
        }

        return $a;
    }

    /** A seller's offers: how many deliver within N days, the average price. Their own store only. */
    private function offerFigures(User $user, string $q): ?array
    {
        if (! $user->store_id || ! in_array($user->role, ['seller', 'market_worker'], true)) {
            return null;
        }
        $offers = \App\Models\Offer::query()->where('store_id', $user->store_id);
        if (preg_match('~ (?:average|avg|mean|orta|ortalama|средн\w*) ~u', $q) && preg_match('~ (?:price\w*|qiymet\w*|цен\w*|offer\w*|teklif\w*|предложени\w*) ~u', $q)) {
            $rows = (clone $offers)->get(['price_cents', 'currency']);
            if ($rows->isEmpty() || $rows->pluck('currency')->unique()->count() > 1) {
                return null;
            }
            $a = $this->blank('offer', ['entity' => 'offer'], $this->t('Average offer price'));
            $avg = (int) round($rows->avg('price_cents'));
            $a['text'][] = $this->t('Average').': '.Money::format($avg, (string) $rows->first()->currency).' ('.$this->t('Offers').': '.$rows->count().').';
            $a['facts'] = [[$this->t('Average'), Money::format($avg, (string) $rows->first()->currency)]];

            return $a;
        }
        if (preg_match('~ (\d+) (?:gunden|gun erzinde|gune qeder|days?|дн\w*|день)~u', $q, $m) && preg_match('~ (?:deliver\w*|lead|catdir\w*|teslim\w*|достав\w*|постав\w*|tez|faster|quicker|within|under|less than|быстрее|менее|меньше|за) ~u', $q)
            && preg_match('~ (?:how many|which|nece|hansi\w*|сколько|какие) ~u', $q)) {
            $days = (int) $m[1];
            $strict = (bool) preg_match('~ (?:faster|quicker|less than|under|tez|tezden|qisa|быстрее|менее|меньше) ~u', $q) && ! preg_match('~ (?:within|erzinde|qeder|в течение|не более|or less|or fewer)~u', $q);
            $fit = (clone $offers)->whereNotNull('lead_days')->where('lead_days', $strict ? '<' : '<=', $days)->with('product:id,name')->get();
            $a = $this->blank('offer', ['entity' => 'offer'], $this->t('Products by delivery days'));
            $a['kind'] = 'count';
            $a['text'][] = $this->t($strict ? 'Delivered in fewer than :n days' : 'Delivered within :n days', [':n' => $days]).': '.$fit->count().' ('.$this->t('Offers').': '.(clone $offers)->count().').';
            $a['facts'] = [[$this->t('Count'), (string) $fit->count()]];
            foreach ($fit->take(15) as $o) {
                $a['points'][] = (string) ($o->product?->name ?? '-').': '.(int) $o->lead_days.' '.$this->t('days');
            }

            return $a;
        }

        return null;
    }

    /** The place asked in a ranking: 1 unless "second", "third", "ikinci", "третий"…; from the end when "least" or "cheapest". */
    private function place(string $q): array
    {
        $n = 1;
        foreach (['2' => 'second|2nd|ikinci|2 ci|2ci|втор\w*|2 м|2 е|2 й', '3' => 'third|3rd|ucuncu|3 cu|3cu|трет\w*|3 м|3 е|3 й', '4' => 'fourth|4th|dorduncu|4 cu|четв[её]рт\w*', '5' => 'fifth|5th|besinci|пят\w*'] as $k => $re) {
            if (preg_match('~ (?:'.$re.') ~u', $q)) {
                $n = (int) $k;
            }
        }
        $low = (bool) preg_match('~ (?:least|fewest|lowest|cheapest|smallest|en az|en asagi|en ucuz|en kicik|меньше всего|наименьш\w*|сам\w* (?:деш[её]в|маленьк|низк)\w*) ~u', $q);

        return [$n, $low];
    }

    /**
     * Records grouped by a month, the city of their supplier, the city of their market, the city they go to, or the
     * department of the person who made them; ranked by money when spending or value is asked, else by count; the place
     * asked ("second", "üçüncü", "третий") said with the rows around it. Read on the records this person may see, with the
     * period, statuses and exclusions of the question. Null when the question is not that.
     */
    private function grouped(User $user, string $question, string $q): ?array
    {
        $month = '(?:which month|what month|hansi ay\w*|какой месяц|какого месяца|в каком месяце|каком месяце|by month|per month|month by month|aylar uzre|aylara gore|по месяцам)';
        $city = '(?:city|cities|seher\w*|город\w*|which town|regions?|rayon\w*|регион\w*)';
        $dept = '(?:department\w*|dept|sobe\w*|sobel\w*|отдел\w*|департамент\w*|подразделени\w*|struktur bolme\w*|bolme\w*)';
        $dim = match (true) {
            (bool) preg_match('~ '.$month.' ~u', $q) => 'month',
            (bool) preg_match('~ '.$dept.' ~u', $q) => 'department',
            (bool) preg_match('~ '.$city.' ~u', $q) => 'city',
            default => null,
        };
        if (! $dim) {
            return null;
        }
        [$n, $low] = $this->place($q);
        $rank = $n > 1 || preg_match('~ (?:most|top|highest|biggest|largest|least|fewest|lowest|leading|first|second|third|en cox\w*|en az\w*|en bahali\w*|en boyuk\w*|en yuksek\w*|birinci|ikinci|ucuncu|больше всего|меньше всего|сам\w* (?:дорог|деш[её]в|крупн|больш)\w*|наибольш\w*|наименьш\w*|на (?:перв|втор|трет)\w* мест\w*|по (?:сумм|расход|затрат)\w*|(?:which|what|hansi|какой|какая|какое|в каком|каком) (?:\S+ )?'.$month.') ~u', $q)
            // "which city": a ranking only with what it is ranked by ("which city do we spend the most in"); "which market is
            // my store in, and what city?" asks a fact.
            || (preg_match('~ (?:which|what|hansi|какой|какая|какое|в каком|каком) (?:\S+ )?(?:'.substr($city, 3, -1).'|'.substr($dept, 3, -1).') ~u', $q)
                && preg_match('~ (?:spend|spent|spending|money|value|worth|cost|xerc\w*|pul\w*|mebleg\w*|deyer\w*|сумм\w*|потрат\w*|расход\w*|затрат\w*|стоимост\w*|more|most|cox|больше|много) ~u', $q));
        if (! $rank) {
            return null;
        }
        $market = (bool) preg_match('~ (?:market\w*|bazar\w*|маркет\w*|рынк\w*|рынок|рынка\w*) ~u', $q);
        $supplierCity = $dim === 'city' && preg_match('~ (?:supplier\w*|vendor\w*|techizatci\w*|tedarukcu\w*|postavs\w*|поставщик\w*) ~u', $q);
        $entity = match (true) {
            $market => 'market',
            (bool) preg_match('~ (?:invoic\w*|faktur\w*|qaime\w*|сч[её]т\w*|schet\w*|scot\w*) ~u', $q) => 'invoice',
            (bool) preg_match('~ (?:requisit\w*|teleb\w*|заявк\w*|zayavk\w*) ~u', $q) => 'requisition',
            default => 'order',
        };
        // The city of a market order is its market's; of an order, its supplier's when "supplier" is said, else where it goes.
        if ($dim === 'city' && ! $market && ! $supplierCity && $entity !== 'order') {
            return null;
        }
        if (($dim === 'department' || $supplierCity) && ! $user->isSourcing()) {
            return null;
        }
        [, $module] = self::ENTITIES[$entity];
        if (! $user->allowed($module)) {
            return null;
        }
        $money = (bool) preg_match('~ (?:spend|spent|spending|money|value|worth|amount|cost|expensive|dear\w*|cheap\w*|sum|total|by (?:spend|value)|xerc\w*|pul\w*|mebleg\w*|deyer\w*|bahali\w*|ucuz\w*|cemi|сумм\w*|потрат\w*|расход\w*|затрат\w*|дорог\w*|деш[её]в\w*|стоимост\w*|денег|деньг\w*|по закупкам|закупк\w*) ~u', $q)
            && ! preg_match('~ (?:how many|number of|count|nece (?:dene|eded|sifaris|faktura)\w*|сколько (?:заказ|сч[её]т)\w*|количеств\w*) ~u', $q);
        $args = ['supplier' => null, 'sort' => null] + $this->read($user, $entity, $q);
        $args['mine'] = false;
        // Spending counts what was ordered: drafts and cancelled records left out, unless a status is asked.
        if (! $args['statuses'] && ! $args['groups']) {
            $args['exclude'] = array_values(array_unique([...$args['exclude'], ...($entity === 'market' ? ['cancelled'] : ['draft', 'cancelled'])]));
        }
        $amount = self::ENTITIES[$entity][4];
        $date = $args['dated'] ? (string) $args['date'] : 'created_at';
        $rows = $this->query($user, $args)->reorder()->get(array_values(array_unique(['id', 'currency', $amount, $date,
            ...match ($entity) { 'market' => ['store_id', 'deliver_to'], 'requisition' => ['requester_id'], 'invoice' => ['supplier_id'], default => ['supplier_id', 'buyer_id', 'delivery_location'] }])));
        $key = match (true) {
            $dim === 'month' => fn ($r) => $r->{$date} ? substr((string) \App\Support\UserTime::read($r->{$date})->format('Y-m'), 0, 7) : null,
            $dim === 'department' => (function () use ($entity) {
                $deps = User::query()->pluck('department', 'id');

                return fn ($r) => trim((string) ($deps[$entity === 'requisition' ? $r->requester_id : ($r->buyer_id ?? null)] ?? '')) ?: null;
            })(),
            $market => (function () {
                $cities = DB::table('stores as s')->join('markets as m', 'm.id', '=', 's.market_id')->pluck('m.city', 's.id');

                return fn ($r) => $cities[$r->store_id] ?? null;
            })(),
            (bool) $supplierCity => (function () {
                $cities = Supplier::query()->pluck('city', 'id');

                return fn ($r) => trim((string) ($cities[$r->supplier_id] ?? '')) ?: null;
            })(),
            default => fn ($r) => trim((string) ($r->delivery_location ?? '')) ?: null,
        };
        $by = [];
        foreach ($rows as $r) {
            if (($k = $key($r)) === null) {
                continue;
            }
            $by[$k] ??= ['key' => $k, 'c' => 0, 'money' => []];
            $by[$k]['c']++;
            $by[$k]['money'][(string) $r->currency] = ($by[$k]['money'][(string) $r->currency] ?? 0) + (int) $r->{$amount};
        }
        $label = fn (string $k) => $dim === 'month' ? substr($k, 5, 2).'.'.substr($k, 0, 4) : $k;
        $sum = fn (array $r) => implode(' + ', array_map(fn ($cur, $v) => Money::format($v, $cur), array_keys($r['money']), $r['money']));
        $currencies = array_unique(array_merge([], ...array_map(fn ($r) => array_keys($r['money']), array_values($by))));
        // Money in more than one currency is not added up: ranked by count, and said so.
        $byMoney = $money && count($currencies) <= 1;
        $value = fn (array $r) => $byMoney ? array_sum($r['money']) : $r['c'];
        $list = array_values($by);
        usort($list, fn ($x, $y) => ($low ? $value($x) <=> $value($y) : $value($y) <=> $value($x)) ?: strcmp($x['key'], $y['key']));
        $what = ['month' => 'Month', 'department' => 'Department', 'city' => 'City'][$dim];
        $a = $this->blank($entity, ['entity' => $entity, 'period' => $args['period'], 'group' => $dim], $this->t(self::ENTITIES[$entity][2]).' - '.$this->t('by '.mb_strtolower($what)));
        $a['kind'] = 'data';
        $a['facts'] = [];
        if ($args['period'] !== null && ($r = $this->range($args['period']))) {
            $a['text'][] = $this->t('Period').': '.\App\Support\UserTime::read($r[0])->format('d.m.Y').' - '.\App\Support\UserTime::read($r[1])->format('d.m.Y').'.';
        }
        if (! $list) {
            $a['text'][] = $this->t('None of them.');

            return $a;
        }
        if ($n > count($list)) {
            $a['text'][] = $this->t('There are only :n of them.', [':n' => count($list)]);
        } else {
            $at = $list[$n - 1];
            $tied = array_values(array_filter($list, fn ($r) => $value($r) === $value($at)));
            $show = fn (array $r) => $label($r['key']).': '.($byMoney ? $sum($r).' ('.$r['c'].')' : $r['c'].($r['money'] ? ' - '.$sum($r) : ''));
            if (count($tied) > 1) {
                // Equal values share the places they cover: "places 1-12 are shared, 13 each", not one of them picked.
                $from = array_search($tied[0], $list, true) + 1;
                $each = $byMoney ? $sum($at) : (string) $at['c'];
                $a['text'][] = $this->t($low ? 'Places :from-:to from the end are shared, :each each: :names.' : 'Places :from-:to are shared, :each each: :names.',
                    [':from' => $from, ':to' => $from + count($tied) - 1, ':each' => $each, ':names' => implode(', ', array_map(fn ($r) => $label($r['key']), $tied))]);
                $a['facts'][] = [$this->t('Place').' '.$n, implode(', ', array_map(fn ($r) => $label($r['key']), $tied)), $each];
            } else {
                $a['text'][] = $this->t($low ? 'Place from the end' : 'Place').' '.$n.': '.$show($at).'.';
                $a['facts'][] = [$this->t('Place').' '.$n, $label($at['key']), $byMoney ? $sum($at) : (string) $at['c']];
            }
            if ($dim === 'city') {
                $a['ctx']['top_city'] = array_map(fn ($r) => $r['key'], count($tied) > 1 ? $tied : [$at]);
            }
        }
        $a['text'][] = $this->t($byMoney ? 'Ranked by: total' : 'Ranked by: count').'.';
        if ($money && ! $byMoney) {
            $a['text'][] = $this->t('The totals are in more than one currency, so the ranking is by count.');
        }
        $a['table'] = ['head' => [$this->t($what), $this->t('Count'), $this->t('Total')], 'num' => [1, 2],
            'rows' => array_map(fn ($r) => [$label($r['key']), (string) $r['c'], $sum($r)], array_slice($list, 0, max(10, $n + 2)))];

        return $a;
    }

    /** The records of each person who made them (buyer, requester, owner), most first. */
    private function byOwner(array $a, string $entity, Builder $query, int $n): array
    {
        $col = self::OWNER[$entity];
        $rows = (clone $query)->reorder()->whereNotNull($col)->selectRaw($col.' as uid, count(*) as c')->groupBy($col)->orderByDesc('c')->get();
        $names = User::whereIn('id', $rows->pluck('uid'))->pluck('name', 'id');
        $a['title'] .= ' - '.$this->t('by person');
        $a['kind'] = 'data';
        if ($rows->isEmpty()) {
            $a['text'][] = $this->t('None of them.');

            return $a;
        }
        $a['text'][] = $rows->take(10)->map(fn ($r) => ($names[$r->uid] ?? '-').': '.$r->c)->implode('; ').'.';
        $a['table'] = ['head' => [$this->t('Person'), $this->t('Count')], 'num' => [1], 'rows' => $rows->take(10)->map(fn ($r) => [(string) ($names[$r->uid] ?? '-'), (string) $r->c])->all()];

        return $a;
    }

    /**
     * "Which supplier delivers fastest?", "ən tez çatdıran təchizatçı", "кто быстрее всех доставляет": each supplier's average
     * days from sending an order to its delivery, on the orders delivered; the slowest when asked. Ties said, none picked.
     */
    private function deliverySpeed(User $user, string $q, ?array $before = null): ?array
    {
        // "and the slowest?", "bəs ən gec?", "а самый медленный?" right after the ranking: the same ranking, the other end.
        $again = ($before['tool'] ?? null) === 'stats' && ($before['args']['mode'] ?? null) === 'speed' && count(AskService::words($q)) <= 5
            && preg_match('~ (?:slowest|fastest|quickest|slower|faster|en (?:gec|tez|yavas|suretli|cox gecik)\w*|yavas\w*|медленн\w*|быстр\w*|дольше\w*|позже всех|other way round|the opposite|eksine|tersine|наоборот) ~u', $q);
        if (! $again && (! $user->isSourcing() || ! preg_match('~ (?:supplier\w*|vendor\w*|techizatci\w*|поставщик\w*|who|kim|кто) ~u', $q)
            || ! preg_match('~ (?:deliver\w* (?:the )?(?:fastest|quickest|slowest|fast|late|on time)|(?:fastest|quickest|slowest) (?:deliver\w*|supplier\w*)|en (?:tez|gec|suretli|yavas) catdir\w*|catdirma\w* (?:en )?(?:tez|suretli|gec|yavas)\w*|быстр\w* (?:всех |всего )?(?:доставл|привоз|поставл)\w*|(?:доставл|привоз|поставл)\w* быстр\w*|медленн\w*|дольше всех (?:доставл|везут|везет)\w*) ~u', $q))) {
            return null;
        }
        $slow = (bool) preg_match('~ (?:slowest|late|en gec|yavas\w*|gec|медленн\w*|дольше\w*) ~u', $q);
        if ($again && preg_match('~ (?:other way round|the opposite|eksine|tersine|наоборот) ~u', $q)) {
            $slow = ! ($before['args']['slow'] ?? false);
        }
        $rows = PurchaseOrder::visibleTo($user)->whereNotNull('issued_at')->whereNotNull('delivered_at')->whereNotNull('supplier_id')->get(['supplier_id', 'issued_at', 'delivered_at']);
        $a = $this->blank('order', ['entity' => 'order', 'mode' => 'speed', 'slow' => $slow], $this->t('From sending to delivery').' - '.$this->t('by supplier'));
        if ($rows->isEmpty()) {
            $a['text'][] = $this->t('None of them.');

            return $a;
        }
        $avg = $rows->groupBy('supplier_id')->map(fn ($g) => [round($g->avg(fn ($r) => \App\Support\UserTime::read($r->issued_at)->startOfDay()->diffInDays(\App\Support\UserTime::read($r->delivered_at)->startOfDay())), 1), $g->count()]);
        $sorted = $avg->sortBy(fn ($v) => $slow ? -$v[0] : $v[0]);
        $best = $sorted->first()[0];
        $tied = $sorted->filter(fn ($v) => $v[0] === $best);
        $names = Supplier::whereIn('id', $avg->keys())->pluck('name', 'id');
        $days = fn ($d) => (float) $d == (int) $d ? (string) (int) $d : (string) $d;
        if ($avg->count() === 1) {
            $id = $avg->keys()->first();
            $a['text'][] = $this->t('Only one supplier has delivered orders that you can see: :name, on average :d days.', [':name' => $names[$id] ?? $id, ':d' => $days($best)]);
        } elseif ($tied->count() === $avg->count()) {
            $a['text'][] = $this->t('Each of the :n suppliers with deliveries takes :d days on average.', [':n' => $avg->count(), ':d' => $days($best)]);
        } elseif ($tied->count() > 1) {
            $a['text'][] = $this->t($slow ? 'Slowest' : 'Fastest').': '.$tied->keys()->map(fn ($id) => $names[$id] ?? $id)->implode(', ').' - '.$this->t('on average :n days', [':n' => $days($best)]).'.';
        } else {
            $id = $tied->keys()->first();
            $a['text'][] = $this->t($slow ? 'Slowest' : 'Fastest').': '.($names[$id] ?? $id).' - '.$this->t('on average :n days', [':n' => $days($best)]).' ('.$this->t('records').': '.$tied->first()[1].').';
        }
        $a['text'][] = $this->t('Orders delivered').': '.$rows->count().'.';
        $a['table'] = ['head' => [$this->t('Supplier'), $this->t('Days'), $this->t('Count')], 'num' => [1, 2], 'rows' => $sorted->take(10)->map(fn ($v, $id) => [[(string) ($names[$id] ?? $id), route('suppliers.show', $id)], $days($v[0]), (string) $v[1]])->values()->all()];

        return $a;
    }

    /** The records of each month, by the date counted: how many and for how much; the month with the most, ties said. */
    private function byMonth(array $a, string $entity, Builder $query, ?string $amount, string $col): array
    {
        $fewest = (bool) preg_match('~ (?:fewest|least|en az|меньше всего|наименьш\w*) ~u', $this->q);
        $by = [];
        foreach ((clone $query)->reorder()->whereNotNull($col)->selectRaw('substr('.$col.', 1, 7) as ym, count(*) as c'.($amount ? ', currency, sum('.$amount.') as s' : ''))->groupBy($amount ? ['ym', 'currency'] : ['ym'])->get() as $r) {
            $by[$r->ym] ??= ['ym' => (string) $r->ym, 'c' => 0, 'money' => []];
            $by[$r->ym]['c'] += (int) $r->c;
            $amount && $by[$r->ym]['money'][(string) $r->currency] = (int) $r->s;
        }
        ksort($by);
        $a['title'] .= ' - '.$this->t('by month');
        $a['kind'] = 'data';
        if (! $by) {
            $a['text'][] = $this->t('None of them.');

            return $a;
        }
        $label = fn (string $ym) => substr($ym, 5, 2).'.'.substr($ym, 0, 4);
        $money = fn (array $r) => implode(' + ', array_map(fn ($cur, $v) => Money::format($v, $cur), array_keys($r['money']), $r['money']));
        $edge = $fewest ? min(array_column($by, 'c')) : max(array_column($by, 'c'));
        $top = array_values(array_filter($by, fn ($r) => $r['c'] === $edge));
        // The months asked before in the conversation, compared first: "10.2026: 18, 11.2026: 5".
        $seen = array_values(array_unique(array_map(fn ($p) => str_replace('m:', '', $p), $this->seen)));
        if (count($seen) >= 2) {
            usort($seen, fn ($x, $y) => ($by[$y]['c'] ?? 0) <=> ($by[$x]['c'] ?? 0));
            $a['text'][] = $this->t('Of the months asked').': '.implode(', ', array_map(fn ($ym) => $label($ym).' - '.($by[$ym]['c'] ?? 0), $seen)).'.';
        }
        $a['text'][] = $this->t($fewest ? 'Fewest' : 'Most').': '.implode(', ', array_map(fn ($r) => $label($r['ym']), $top)).' - '.$edge.(count($top) === 1 && $top[0]['money'] ? ' ('.$money($top[0]).')' : '').'.';
        $a['text'][] = $this->t('Counted by').': '.$this->t($this->dateLabel($col)).'.';
        $head = [$this->t('Month'), $this->t('Count')];
        $amount && $head[] = $this->t('Total');
        $a['table'] = ['head' => $head, 'num' => $amount ? [1, 2] : [1], 'rows' => array_map(fn ($r) => array_values(array_filter([$label($r['ym']), (string) $r['c'], $amount ? $money($r) : null], fn ($v) => $v !== null)), array_values($by))];

        return $a;
    }

    /** The records of each city (where orders go, where suppliers are): how many, and for how much; ties said, none picked. */
    private function byCity(array $a, string $entity, Builder $query, ?string $amount): array
    {
        $col = $this->perCategory ? 'category_id' : ($entity === 'supplier' ? 'city' : 'delivery_location');
        $fewest = (bool) preg_match('~ (?:fewest|least|en az|меньше всего|наименьш\w*) ~u', $this->q);
        $by = [];
        foreach ((clone $query)->reorder()->whereNotNull($col)->selectRaw($col.' as place, count(*) as c'.($amount ? ', currency, sum('.$amount.') as s' : '').' ')->groupBy($amount ? [$col, 'currency'] : [$col])->get() as $r) {
            $by[$r->place] ??= ['place' => (string) $r->place, 'c' => 0, 'money' => []];
            $by[$r->place]['c'] += (int) $r->c;
            $amount && $by[$r->place]['money'][(string) $r->currency] = (int) $r->s;
        }
        if ($this->perCategory) {
            $names = \App\Models\Category::whereIn('id', array_keys($by))->pluck('name', 'id');
            foreach ($by as $id => $r) {
                $by[$id]['place'] = Translator::text((string) ($names[$id] ?? $id), $this->lang);
            }
        }
        $rows = array_values($by);
        // "hansı şəhərə ən çox pul xərcləmişik?", "where did we spend the most?": ranked by the money, when it is in one currency.
        $currencies = array_unique(array_merge(...array_map(fn ($r) => array_keys($r['money']), $rows ?: [['money' => []]])));
        $byMoney = $amount && count($currencies) === 1 && preg_match('~ (?:money|spend|spent|amount|value|worth|pul\w*|xerc\w*|mebleg\w*|manat\w*|денег|деньг\w*|потрат\w*|сумм\w*|расход\w*) ~u', $this->q);
        $key = fn (array $r) => $byMoney ? array_sum($r['money']) : $r['c'];
        usort($rows, fn ($x, $y) => ($fewest ? $key($x) <=> $key($y) : $key($y) <=> $key($x)) ?: strcmp($x['place'], $y['place']));
        $a['title'] .= ' - '.$this->t($this->perCategory ? 'by category' : 'by city');
        $a['kind'] = 'data';
        if (! $rows) {
            $a['text'][] = $this->t('None of them.');

            return $a;
        }
        $money = fn (array $r) => implode(' + ', array_map(fn ($cur, $v) => Money::format($v, $cur), array_keys($r['money']), $r['money']));
        $first = $rows[0];
        $ties = array_values(array_filter($rows, fn ($r) => $key($r) === $key($first)));
        if (! $this->perCategory && is_array($a['ctx'] ?? null)) {
            $a['ctx']['top_city'] = array_column($ties, 'place');
        }
        if (count($ties) > 1) {
            $a['text'][] = $this->t($this->perCategory
                ? ($fewest ? ':n categories have the fewest, :c each: :names.' : ':n categories share the first place with :c each: :names.')
                : ($fewest ? ':n cities have the fewest, :c each: :names.' : ':n cities share the first place with :c each: :names.'), [':n' => count($ties), ':c' => $byMoney ? $money($first) : $first['c'], ':names' => implode(', ', array_column($ties, 'place'))]);
        } else {
            $a['facts'][] = [$this->t($fewest ? 'Last' : 'First'), $first['place'], (string) $first['c']];
            $a['text'][] = $first['place'].': '.$first['c'].($first['money'] ? ' - '.$money($first) : '').'.';
        }
        $a['text'][] = $this->t($this->perCategory ? 'Categories' : 'Cities').': '.count($rows).'.';
        $head = [$this->t($this->perCategory ? 'Category' : 'City'), $this->t('Count')];
        $amount && $head[] = $this->t('Total');
        $a['table'] = ['head' => $head, 'num' => $amount ? [1, 2] : [1], 'rows' => array_map(fn ($r) => array_values(array_filter([$r['place'], (string) $r['c'], $amount ? $money($r) : null], fn ($v) => $v !== null)), array_slice($rows, 0, 15))];

        return $a;
    }

    /** The records of each supplier: how many and for how much (in each currency apart), the one with the most (or fewest) first. */
    private function bySupplier(array $a, string $entity, Builder $query, ?string $amount, int $n): array
    {
        $fewest = (bool) preg_match('~ (?:fewest|least|en az|меньше всего|наименьш\w*) ~u', $this->q);
        $by = [];
        foreach ((clone $query)->reorder()->whereNotNull('supplier_id')->selectRaw('supplier_id, currency, count(*) as c'.($amount ? ', sum('.$amount.') as s' : ''))->groupBy('supplier_id', 'currency')->get() as $r) {
            $by[$r->supplier_id] ??= ['id' => (int) $r->supplier_id, 'c' => 0, 'money' => []];
            $by[$r->supplier_id]['c'] += (int) $r->c;
            $amount && $by[$r->supplier_id]['money'][(string) $r->currency] = (int) $r->s;
        }
        $names = Supplier::whereIn('id', array_keys($by))->pluck('name', 'id');
        $rows = array_values($by);
        usort($rows, fn ($x, $y) => ($fewest ? $x['c'] <=> $y['c'] : $y['c'] <=> $x['c']) ?: (array_sum($y['money']) <=> array_sum($x['money'])) ?: strcmp((string) ($names[$x['id']] ?? ''), (string) ($names[$y['id']] ?? '')));
        $a['title'] .= ' - '.$this->t('by supplier');
        $a['kind'] = 'data';
        if (! $rows) {
            $a['text'][] = $this->t('None of them.');

            return $a;
        }
        $money = fn (array $r) => implode(' + ', array_map(fn ($cur, $v) => Money::format($v, $cur), array_keys($r['money']), $r['money']));
        $first = $rows[0];
        $ties = count(array_filter($rows, fn ($r) => $r['c'] === $first['c']));
        if ($ties === count($rows) && $ties > 1) {
            // No supplier stands out: said so, never one of them picked as "the most".
            $a['text'][] = $this->t('Each of the :n suppliers has :c.', [':n' => $ties, ':c' => $first['c']]);
        } else {
            $a['facts'][] = [$this->t($fewest ? 'Last' : 'First'), (string) ($names[$first['id']] ?? ''), (string) $first['c']];
            $a['text'][] = ($ties > 1 ? $this->t(':n suppliers share the first place with :c each.', [':n' => $ties, ':c' => $first['c']]).' ' : '')
                .($names[$first['id']] ?? '').': '.$first['c'].($first['money'] ? ' - '.$money($first) : '').'.';
            $a['text'][] = $this->t('Suppliers').': '.count($rows).'.';
        }
        $head = [$this->t('Supplier'), $this->t('Count')];
        $amount && $head[] = $this->t('Total');
        $a['table'] = ['head' => $head, 'num' => $amount ? [1, 2] : [1], 'rows' => array_map(fn ($r) => array_values(array_filter([
            [(string) ($names[$r['id']] ?? ''), route('suppliers.show', $r['id'])], (string) $r['c'], $amount ? $money($r) : null], fn ($v) => $v !== null)), array_slice($rows, 0, 10))];

        return $a;
    }

    /**
     * Filters beyond status and period: sealed requests, catalogue contracts, a category, a city, an amount or a rating
     * above or below a number, quotes on requests that are still open. Each as [kind, value].
     */
    private function extra(User $user, string $entity, string $q, array $prev = []): array
    {
        $out = [];
        // A person by name: "Xədicə Zeynalovanın sifarişləri", "сколько заказов оформил Сергей Лебедев": the records that
        // person made (buyer, requester, owner), whatever names the company's users have.
        if (isset(self::OWNER[$entity]) && ($who = $this->personNamed($user, $this->raw !== '' ? $this->raw : $q, $entity)) !== null) {
            $out[] = [is_array($who) ? 'people' : 'person', $who];
        } elseif (! isset(self::OWNER[$entity]) && $entity !== 'supplier' && is_int($this->personNamed($user, $this->raw !== '' ? $this->raw : $q, $entity))) {
            // A person named of records that have no one person who made them (quotations, invoices): not counted for all.
            $out[] = ['nobody', true];
        }
        if ($entity === 'rfq' && preg_match('~ (?:sealed|qapali|mohurlu|möhürlü|запечатан\w*|закрыт\w* (?:цен|торг)\w*|с закрытыми ценами) ~u', $q)) {
            $out[] = ['sealed', true];
        }
        if ($entity === 'contract' && preg_match('~ (?:catalog\w*|katalog\w*|каталож\w*|каталог\w*) ~u', $q)) {
            $out[] = ['catalogue', true];
        }
        if ($entity === 'quote' && preg_match('~ (?:still open|open (?:rfq|request|tender)\w*|on open|aciq (?:sorgu|tender)\w*|hele aciq|открыт\w* (?:запрос|тендер|rfq)\w*|ещ[её] открыт\w*) ~u', $q)) {
            $out[] = ['rfq_status', 'open'];
        }
        // "RFQs that got no quotes", "heç təklif almayan sorğular", "запросы без предложений": none received.
        if ($entity === 'rfq' && (preg_match('~ (?:no|zero|0|without|hec|без|ни одного|нет) (?:\w+ )?(?:quot\w*|offer\w*|bids?|teklif\w*|предложен\w*|котиров\w*|ответ\w*)~u', $q)
            || preg_match('~ (?:teklif\w*|cavab\w*) (?:\w+ )?(?:yoxdur|olmayan|almayan|gelmeyen|almamis\w*|gelmemis\w*|verilmeyen)~u', $q))) {
            $out[] = ['quotes', ['=', 0]];

            return $out;
        }
        // A category by its name ("Firefighting", "Healthcare & laboratory"): every longer word of it in the question.
        if (in_array($entity, ['rfq', 'requisition', 'supplier'], true)) {
            foreach (\App\Models\Category::query()->get(['id', 'name']) as $c) {
                $words = array_values(array_filter(AskService::words((string) $c->name), fn ($w) => mb_strlen($w) >= 4));
                $az = array_values(array_filter(AskService::words(Translator::text((string) $c->name, 'az')), fn ($w) => mb_strlen($w) >= 4));
                $ru = array_values(array_filter(AskService::words(Translator::text((string) $c->name, 'ru')), fn ($w) => mb_strlen($w) >= 4));
                foreach ([$words, $az, $ru] as $ws) {
                    if ($ws && ! array_filter($ws, fn ($w) => ! str_contains($q, ' '.mb_substr($w, 0, max(4, mb_strlen($w) - 2))))) {
                        $out[] = ['category', $c->id];
                        break 2;
                    }
                }
            }
        }
        // A city: where an order goes, where a supplier is.
        if (in_array($entity, ['order', 'supplier', 'market'], true) && $user->isSourcing() || $entity === 'market') {
            $cities = array_unique(array_filter([...Supplier::query()->distinct()->pluck('city')->all(), ...\App\Models\Market::query()->distinct()->pluck('city')->all()]));
            $named = app(AskData::class)->supplierNamed($user, $q);
            foreach ($cities as $city) {
                $f = trim(AskService::plain((string) $city));
                $alt = self::CITY_NAMES[$f] ?? null;
                if ($f !== '' && mb_strlen($f) >= 4 && (preg_match('~ '.preg_quote($f, '~').'\w*~u', $q) || ($alt && preg_match('~ (?:'.$alt.')~u', $q)))
                    && ! ($named && (str_contains(AskService::plain((string) $named->name), ' '.$f.' ') || ($alt && preg_match('~ (?:'.$alt.')~u', AskService::plain((string) $named->name)))))) {
                    $out[] = ['city', (string) $city];
                    break;
                }
            }
        }
        // "rating below 4", "4.5-dən yuxarı", "дороже 10 000", "4.5 и выше": a number with a side, read from the words with
        // their decimal points ("4.5" is not "4 5"). "At least", "and above", "or more" count the number itself.
        $t = ' '.trim((string) preg_replace(['~[^\pL\pN.,]+~u', '~(?<!\d)[.,]|[.,](?!\d)~u', '~\s+~u'], [' ', ' ', ' '], AskVocabulary::fold($this->raw !== '' ? $this->raw : $q))).' ';
        // "50 min manat", "10 тыс.", "2 mln", "15k": the number with its multiplier.
        $multiplied = (bool) preg_match('~ \d+(?:[.,]\d+)? ?(?:min|мин|тыс\w*|тысяч\w*|k|thousand|mln|млн|million|milyon\w*|миллион\w*) ~u', $t);
        $t = (string) preg_replace_callback('~ (\d+(?:[.,]\d+)?) ?(min|мин|тыс\w*|тысяч\w*|k|thousand|mln|млн|million|milyon\w*|миллион\w*) ~u', function ($m) {
            $mult = preg_match('~^(?:mln|млн|million|milyon|миллион)~u', $m[2]) ? 1000000 : 1000;

            return ' '.rtrim(rtrim(number_format((float) str_replace(',', '.', $m[1]) * $mult, 2, '.', ''), '0'), '.').' ';
        }, $t);
        // "50000 manatdan baha", "10 min azn-dən ucuz": the side after the currency and the Azerbaijani ending.
        $t = (string) preg_replace('~ (\d[\d.,]*) (?:manat\w*?|azn|man|₼)? ?(?:dan|den) (?:baha\w*|bahali\w*)~u', ' $1 den yuxari', $t);
        $t = (string) preg_replace('~ (\d[\d.,]*) (?:manat\w*?|azn|man|₼)? ?(?:dan|den) (?:ucuz\w*)~u', ' $1 den asagi', $t);
        $t = (string) preg_replace('~ (\d[\d.,]*) (?:manat|azn|man)(?:dan|den) ~u', ' $1 den ', $t);
        // "не ниже 4.5", "no less than", "not more than": the bound with its side said once, before the bare words are read.
        $t = (string) preg_replace(['~ (?:не ниже|не меньше|не менее|не хуже|не дешевле|no less than|not less than|not below|not under|not lower than|no lower than) ~u', '~ (?:не выше|не больше|не более|не дороже|no more than|not more than|not above|not over|not higher than|no higher than) ~u'], [' at least ', ' at most '], $t);
        $t = (string) preg_replace('~ (\d[\d.,]*) (?:or|and) (?:better|higher|more|above|up|over) ~u', ' at least $1 ', $t);
        $num = '(\d[\d ,]*(?:[.,]\d+)?)';
        $up = 'above|over|more than|greater than|higher than|exceeding|at least|minimum|min|yuxari|cox|artiq|не менее|минимум|больше|свыше|выше|дороже|более|от';
        $down = 'below|under|less than|lower than|at most|maximum|max|asagi|az|kicik|не более|максимум|меньше|ниже|дешевле|менее|до';
        $side = null;
        if (preg_match('~ (?:'.$up.') '.$num.' ~u', $t, $m) || preg_match('~ '.$num.' ?(?:den|dan) (?:yuxari|cox|artiq|boyuk)~u', $t, $m)
            || preg_match('~ '.$num.' (?:(?:и|and|or|ve|va|ya da|или) )?(?:ondan |bundan |more |daha )?(?:выше|больше|более|above|more|higher|over|yuxari|cox|artiq|\+)~u', $t, $m)) {
            $side = preg_match('~ (?:at least|minimum|min|не менее|минимум|от|и выше|и более|and above|or more|and higher|or higher|ve yuxari|ve ondan yuxari|ve bundan yuxari|ve daha cox|или больше|или выше)~u', $t) ? '>=' : '>';
        } elseif (preg_match('~ (?:'.$down.') '.$num.' ~u', $t, $m) || preg_match('~ '.$num.' ?(?:den|dan) (?:asagi|az|kicik)~u', $t, $m)
            || preg_match('~ '.$num.' (?:(?:и|and|or|ve|va|ya da|или) )?(?:ondan |bundan |daha )?(?:ниже|меньше|менее|below|less|lower|under|asagi|az)~u', $t, $m)) {
            $side = preg_match('~ (?:at most|maximum|max|не более|максимум|до|и ниже|и менее|and below|or less|and lower|or lower|ve asagi|ve ondan asagi|ve bundan asagi|ve daha az|или меньше|или ниже)~u', $t) ? '<=' : '<';
        }
        // "ən azı 3 təklif", "хотя бы 3 предложения", "3 or more quotes": at least that many.
        if (preg_match('~ (?:en azi|en az|хотя бы|как минимум|по крайней мере|не меньше) '.$num.' ~u', $t, $m2)) {
            [$side, $m] = ['>=', $m2];
        } elseif (preg_match('~ '.$num.' ?\+ ~u', $t, $m2)) {
            [$side, $m] = ['>=', $m2];
        }
        if ($side !== null) {
            $n = (float) str_replace([' ', ','], ['', '.'], preg_match('~^\d{1,3}(?:[ ,]\d{3})+(?:\.\d+)?$~', $m[1]) ? str_replace([' ', ','], '', $m[1]) : $m[1]);
            // "а ниже 3.8?" after a count by rating: the same measure as before.
            $was = array_column($prev, 0);
            $rating = preg_match('~ (?:rating\w*|rated|reyting\w*|reytinq\w*|рейтинг\w*|ulduz\w*|stars?|звезд\w*|bal|балл\w*) ~u', $q) || (in_array('rating', $was, true) && ! preg_match('~ (?:azn|manat\w*|₼|price\w*|qiymet\w*|mebleg\w*|сумм\w*|цен\w*) ~u', $q));
            // "RFQs with at least 3 quotes", "3-dən çox təklif alan sorğular": by the number of quotations each request got.
            if ($entity === 'rfq' && $n >= 0 && $n <= 100 && floor($n) === $n && preg_match('~ '.preg_quote($m[1], '~').' (?:\w+ )?(?:quot\w*|offer\w*|bids?|teklif\w*|предложен\w*|котиров\w*|ответ\w*|cavab\w*)~u', $t)) {
                $out[] = ['quotes', [$side, (int) $n]];
            } elseif ($entity === 'supplier' && $rating && $n <= 5) {
                $out[] = ['rating', [$side, (int) round($n * 10)]];
            } elseif ($n >= 1 && ($multiplied || preg_match('~ (?:azn|manat\w*|манат\w*|man|₼|usd|eur|\$|price\w*|priced|cost\w*|amount|worth|value|total|qiymet\w*|mebleg\w*|сумм\w*|стоимост\w*|цен\w*|дороже|дешевле) ~u', $q) || in_array('amount', $was, true))) {
                $out[] = ['amount', [$side, (int) round($n * 100)]];
            }
        } elseif ($entity === 'supplier' && preg_match('~ (?:top rated|top-rated|highest rated|best rated|highest rating|best rating|en yuksek reyting\w*|en yuksek reytinq\w*|en yaxsi reyting\w*|en yaxsi reytinq\w*|reytinqi en yuksek|reytingi en yuksek|самым высоким рейтинг\w*|высш\w* рейтинг\w*|лучш\w* рейтинг\w*) ~u', ' '.str_replace('-', ' ', $q).' ')) {
            // "top-rated suppliers" with no number: those at the highest rating there is, said in the filter line.
            // "which of those has the best rating?" after the suppliers of Quba: the best among them, not of all.
            $cities = array_column(array_filter(array_merge($out, $prev), fn ($f) => ($f[0] ?? null) === 'city'), 1);
            $best = $user->isSourcing() ? Supplier::query()->when($cities, fn ($w) => $w->whereIn('city', $cities))->max('rating_tenths') : null;
            if ($best !== null) {
                $out[] = ['rating', ['>=', (int) $best]];
            }
        }

        return $out;
    }

    /**
     * The user a question names: the first name and the surname (with case endings: "Zeynalovanın", "Сергея Лебедева"; a
     * middle or father's name may be left out), or the surname alone. Written in the other alphabet ("Фарид Новрузов" for
     * Fərid Novruzov) when nobody fits as written. Several fit: those who made records the asker can see, to ask back.
     * Null when no one is named.
     *
     * @return int|string|array<int, int>|null the user, the name as asked (no one the asker can see), or those to ask about
     */
    private function personNamed(User $user, string $question, string $entity): int|string|array|null
    {
        $q = AskService::plain($question);
        $keys = array_map([self::class, 'nameKey'], AskService::words($question));
        $this->people ??= User::query()->get(['id', 'name'])->map(fn ($u) => [$u->id, array_values(array_filter(AskService::words((string) $u->name), fn ($w) => mb_strlen($w) >= 3))])->all();
        $strict = function (string $w) use ($q): bool {
            // "Сергей" → "Сергея", "Мария" → "Марии", "Иванова" → "Ивановой": the stem without its last vowel.
            $stem = mb_strlen($w) >= 5 && preg_match('~[аяйьоеиыуaeiou]$~u', $w) ? mb_substr($w, 0, -1) : $w;

            return (bool) preg_match('~ '.preg_quote($stem, '~').'\pL{0,4} ~u', $q);
        };
        $loose = function (string $w) use ($keys): bool {
            $k = self::nameKey($w);
            foreach ($keys as $t) {
                if ($t === $k || (strlen($k) >= 3 && str_starts_with($t, $k) && strlen($t) - strlen($k) <= 2)) {
                    return true;
                }
            }

            return false;
        };
        foreach ([$strict, $loose] as $fits) {
            $full = $last = [];
            foreach ($this->people as [$id, $parts]) {
                if (count($parts) < 2) {
                    continue;
                }
                $first = $fits($parts[0]);
                $sur = mb_strlen(end($parts)) >= 5 && $fits(end($parts));
                if ($first && $sur) {
                    $full[] = $id;
                } elseif ($sur && ! $first && $fits === $strict) {
                    $last[] = $id;
                }
            }
            if ($ids = $full ?: $last) {
                break;
            }
        }
        if (! $ids) {
            return null;
        }
        if (count($ids) > 1 && isset(self::OWNER[$entity], self::ENTITIES[$entity])) {
            $col = self::OWNER[$entity];
            // Only people whose records the asker can see are named back; when none, the counts are all nought alike.
            $made = self::ENTITIES[$entity][0]::visibleTo($user)->reorder()->whereIn($col, $ids)->distinct()->pluck($col)->map(fn ($v) => (int) $v)->all();
            if (! $made) {
                // None of them made a record the asker sees: nought, said with the name as asked, no one else named.
                $sur = AskService::words((string) User::query()->whereKey($ids[0])->value('name'));
                preg_match('~ ('.preg_quote(mb_substr((string) end($sur), 0, 4), '~').'\pL*) ~u', $q, $m);

                return mb_convert_case($m[1] ?? (string) end($sur), MB_CASE_TITLE);
            }
            $ids = $made;
        }

        return count($ids) === 1 ? (int) $ids[0] : array_values($ids);
    }

    /** A name's letters as they sound, the same in both alphabets: "Fərid" and "Фарид" are both "frd". */
    private static function nameKey(string $word): string
    {
        $w = strtr(AskService::fold($word), ['дж' => 'j', 'кс' => 'x', 'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ж' => 'j', 'з' => 'z', 'и' => 'i', 'й' => 'y',
            'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'x', 'ц' => 'ts', 'ч' => 'c',
            'ш' => 's', 'щ' => 's', 'ъ' => '', 'ы' => 'i', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya']);
        $w = strtr($w, ['kh' => 'x', 'sh' => 's', 'ch' => 'c', 'dj' => 'c', 'zh' => 'c', 'j' => 'c', 'q' => 'g', 'h' => 'x', 'w' => 'v']);
        $w = $w === '' ? '' : $w[0].preg_replace('~[aeiouy]~', '', substr($w, 1));

        return (string) preg_replace('~(.)\1+~', '$1', $w);
    }

    /** Several cities share the first place: which one is meant, each as a question to pick. */
    private function whichCity(array $cities, string $question): array
    {
        $a = ['lang' => $this->lang, 'kind' => 'clarify', 'topic' => 'stats:which-city', 'confident' => false, 'title' => $this->t('Which city do you mean?'),
            'text' => [$this->t(':n cities fit: :names.', [':n' => count($cities), ':names' => implode(', ', $cities)])],
            'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [], 'table' => null, 'ctx' => null];
        foreach (array_slice($cities, 0, 8) as $c) {
            $a['more'][] = rtrim($question, ' ?.!').' - '.$c;
        }

        return $a;
    }

    /** Several people fit the name asked: the question back, with each of them as a question to pick. */
    private function whichPerson(array $ids, string $question): array
    {
        $names = User::query()->whereIn('id', $ids)->orderBy('name')->limit(8)->pluck('name')->all();
        $a = ['lang' => $this->lang, 'kind' => 'clarify', 'topic' => 'stats:which-person', 'confident' => false, 'title' => $this->t('Which person do you mean?'),
            'text' => [$this->t(':n people fit that name: :names.', [':n' => count($ids), ':names' => implode(', ', $names)])],
            'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [], 'table' => null, 'ctx' => null];
        foreach ($names as $name) {
            $a['more'][] = rtrim($question, " ?.!").' - '.$name;
        }

        return $a;
    }

    /**
     * "Which market is the newest?", "ən son əlavə olunan mağaza", "самый старый рынок": the one added last (or first), by the
     * date it was added; when several were added that same day, how many, never one of them picked.
     */
    private function added(Builder $query, string $q): ?string
    {
        if (! preg_match('~ (?:newest|latest|most recent\w*|recently added|last added|added last|en yeni|en son (?:elave|acil|yaradil)\w*|son elave\w*|сам\w* нов\w*|новейш\w*|последн\w* (?:добавлен|открыт|создан)\w*|oldest|first added|added first|en kohne|en evvel (?:elave|acil)\w*|ilk (?:elave|acil)\w*|сам\w* стар\w*|первы\w* (?:добавлен|открыт|создан)\w*) ~u', $q)) {
            return null;
        }
        $first = (bool) preg_match('~ (?:oldest|first added|added first|en kohne|en evvel|ilk|сам\w* стар\w*|первы\w*) ~u', $q);
        $top = (clone $query)->reorder()->orderBy('created_at', $first ? 'asc' : 'desc')->orderBy('id', $first ? 'asc' : 'desc')->first();
        if (! $top) {
            return null;
        }
        $day = \App\Support\UserTime::read($top->created_at);
        $same = (clone $query)->reorder()->whereDate('created_at', $day->toDateString())->count();

        return $same > 1 ? $this->t(':n were added on the same day: :date.', [':n' => $same, ':date' => $day->format('d.m.Y')])
            : $this->t($first ? 'Added first' : 'Added last').': '.$top->name.' - '.$day->format('d.m.Y').'.';
    }

    /** The filters before with the ones of this question: a filter of the same kind is replaced ("and below 3.8?"), others stay. */
    private function mergeExtra(array $before, array $now): array
    {
        $kinds = array_column($now, 0);

        return [...array_values(array_filter($before, fn ($e) => ! in_array($e[0], $kinds, true))), ...$now];
    }

    /** "а в следующем?", "bəs növbəti?", "and the next one?": the next period of the same length, said without its unit. */
    private const NEXT_ONE = '~ (?:(?:and |what about )?(?:the )?next one|and next|the one after|after that|(?:and |what about )?(?:the )?(?:month|week|quarter|year) after(?: that)?|(?:and |what about )?the following (?:one|month|week|quarter|year)|(?:а |и )?(?:за |в |на )?следующ\w* (?:месяц|неделю|неделе|квартал|год)\w*|(?:а |и |ну а )?(?:в|на) следующ\w*|а следующ\w*|следующий|следующая|(?:bes )?novbeti(?:nde|si|ne)?|(?:bes )?gelen(?:de|i)?|(?:bes )?sonraki(?:nde|si)?|ondan sonra\w*) \??$~u';

    /** "а в предыдущем?", "bəs əvvəlki?", "and the one before?". */
    private const PREVIOUS_ONE = '~ (?:(?:and |what about )?(?:the )?(?:previous|prior) one|the one before|before that|and before|(?:а |и |ну а )?(?:в|на) (?:предыдущ|прошл)\w*|а (?:предыдущ|прошл)\w*|предыдущий|предыдущая|(?:bes )?evvelki(?:nde|si)?|(?:bes )?onceki(?:nde|si)?|ondan (?:evvel|qabaq|once)\w*) \??$~u';

    /** The period named in a question, as [key, date column]; [null, default column] when none is named. */
    /**
     * "since March", "from March to today", "martdan bu yana", "martdan bu günə qədər", "с марта", "с марта по сегодня":
     * from the start of that month to today. $re is the month's words; the caller has made sure only one month is named.
     */
    public static function sinceMonth(string $q, string $re): bool
    {
        $now = '(?:today|now|date|the present|this day|bu gun\w*|bugun\w*|indi\w*|bu vaxt\w*|hal-?hazir\w*|сегодня\w*|сей день|настоящ\w* (?:время|момент)|текущ\w* (?:день|момент|дат\w*)|сегодняшн\w* (?:день|числ\w*|дат\w*))';
        $since = preg_match('~ (?:since|starting(?: from| in)?|beginning in|начиная с|с|со) (?:'.$re.')(?: 20\d\d)? ~u', $q)
            || preg_match('~ from (?:'.$re.')(?: 20\d\d)? (?:on|onwards?|(?:to|till|until|up to|through|thru) '.$now.') ~u', $q)
            || preg_match('~ (?:'.$re.')(?: 20\d\d)? (?:to date|till now|until now) ~u', $q)
            || preg_match('~ (?:'.$re.')(?: 20\d\d)? (?:beri|bu yana|etibaren|indiyedek|indiyecen|'.$now.' (?:qeder|kimi|dek)) ~u', $q);
        if (! $since) {
            return false;
        }
        // "с марта по май", "martdan iyuna qədər": an end other than today is a span the caller reads as months.
        $ends = preg_match('~ (?:to|till|until|through|thru|по|до) (\S+)~u', $q, $m) && ! preg_match('~^'.$now.'~u', $m[1].' ')
            && ! preg_match('~ (?:to|till|until|up to|through|thru|по|до) '.$now.'~u', $q);

        return ! $ends;
    }

    private function period(string $entity, string $q, array $groups): array
    {
        $columns = self::DATES[$entity] ?? ['created_at' => null];
        $date = array_key_first($columns);
        $dated = false;
        // "of the RFQs created last month, how many were awarded?": the period is of the date they were made.
        if (preg_match('~ (?:created|made|raised|opened|set up|yaradil\w*|yaradilan|yaratdig\w*|yaratmis\w*|acilan|acilmis|создан\w*|созда(?:л|ли|ла)|заведен\w*|завели) ~u', $q)) {
            $columns = ['created_at' => null];
            $dated = true;
        }
        // The date the longest words name: "срок оплаты" is when it falls due, not when it was paid ("оплаты").
        $named = 0;
        foreach ($columns as $col => $re) {
            if ($re !== null && preg_match('~ (?:'.$re.') ~u', $q, $m) && mb_strlen($m[0]) > $named) {
                [$date, $dated, $named] = [$col, true, mb_strlen($m[0])];
            }
        }
        // "15 mart ilə 15 aprel arasında", "between 15 March and 15 April", "с 15 марта по 15 апреля", "15.03-15.04.2026":
        // the days between, both included.
        if ($days = $this->dayRange($q)) {
            return [$days, $date, $dated];
        }
        // A period ahead ("in the next 30 days", "yaxın 30 gündə", "в ближайшие 30 дней") is about the date things fall due.
        $ahead = [ 'invoice' => 'due_on', 'order' => 'expected_at', 'contract' => 'ends_on', 'rfq' => 'deadline_at', 'requisition' => 'needed_by'];
        if (preg_match('~ (?:next|coming|within|in the next|yaxin|gelen|novbeti|ближайш\w*|следующ\w*|в течение) (\d{1,3}) (?:days?|gun\w*|дн\w*|ден\w*)~u', $q, $m)) {
            return ['next:'.max(1, min(730, (int) $m[1])), $ahead[$entity] ?? $date, true];
        }
        // "close next week", "gələn həftə bağlanacaq", "на следующей неделе", "tomorrow": a period ahead, by the date things fall due.
        foreach (['tomorrow' => 'tomorrow|sabah|sabaha|завтра', 'next_week' => 'next week|coming week|gelen hefte\w*|novbeti hefte\w*|на следующей неделе|на будущей неделе|следующ\w+ недел\w*', 'next_month' => 'next month|coming month|gelen ay\w*|novbeti ay\w*|в следующем месяце|в будущем месяце|следующ\w+ месяц\w*'] as $k => $re) {
            if (preg_match('~ (?:'.$re.') ~u', $q)) {
                return [$k, $ahead[$entity] ?? $date, true];
            }
        }
        // "before the end of the year", "ilin sonuna qədər", "до конца месяца": from today to the end of that year, month or week.
        if (preg_match('~ (?:(?:before|by|until|till|to) (?:the )?end of (?:the |this )?|(?:this )?)(year|month|week)(?: end|-end)? ~u', $q, $m) && preg_match('~ (?:end of (?:the |this )?(?:year|month|week)|year end|year-end|month end|month-end) ~u', $q)
            || preg_match('~ (il|ay|hefte)\w* sonuna (?:qeder|kimi|dek) ~u', $q, $m) || preg_match('~ до конца (год|месяц|недел)\w* ~u', $q, $m)) {
            $unit = ['year' => 'year', 'il' => 'year', 'год' => 'year', 'month' => 'month', 'ay' => 'month', 'месяц' => 'month', 'week' => 'week', 'hefte' => 'week', 'недел' => 'week'][$m[1]] ?? 'year';
            $now = \App\Support\UserTime::now();
            $end = match ($unit) { 'month' => $now->endOfMonth(), 'week' => $now->endOfWeek(), default => $now->endOfYear() };

            return ['next:'.max(0, \App\Support\UserTime::daysFromToday($end->format('Y-m-d'))), $ahead[$entity] ?? $date, true];
        }
        if (in_array('expiring', $groups, true)) {
            // "ending in 2028", "bitən müqavilələr dekabrda": the period named, by the end date.
            [$named] = $this->period($entity, $q, []);
            if ($named !== null && ! str_starts_with($named, 'next:')) {
                return [$named, 'ends_on', true];
            }

            return ['next:'.(preg_match('~ (\d{1,3}) (?:days?|gun\w*|дн\w*|ден\w*)~u', $q, $m) ? max(1, min(730, (int) $m[1])) : 60), 'ends_on', true];
        }
        if (preg_match('~ (?:last|past|son|последн\w*|за) (\d{1,3}) (?:days?|gun\w*|дн\w*|ден\w*)~u', $q, $m)) {
            return ['days:'.max(1, min(730, (int) $m[1])), $date, $dated];
        }
        if (preg_match('~ (?:last|past|son|последн\w*|за) (\d{1,2}) (?:months?|ay\w*|месяц\w*|мес)~u', $q, $m)) {
            return ['mo:'.max(1, min(36, (int) $m[1])), $date, $dated];
        }
        // "the first half of the year", "H2", "ilin ikinci yarısı", "первое полугодие": six months of this year, or of the year named.
        if (preg_match('~ (?:(first|second|1st|2nd) half|h([12])|(birinci|ilk|ikinci|1 ci|2 ci|1ci|2ci) yari\w*|(перв|втор)\w* (?:полугоди\w*|половин\w* (?:года|\d{4}))|([12]) (?:е |ое |м )?полугоди\w*) ~u', $q, $m)) {
            $n = in_array(implode('', array_slice($m, 1)), ['second', '2nd', '2', 'ikinci', '2 ci', '2ci', 'втор'], true) ? 2 : 1;
            $y = preg_match('~ (20\d\d) ~u', $q, $yy) ? (int) $yy[1] : (int) \App\Support\UserTime::now()->year;

            return [sprintf('hf:%04d-%d', $y, $n), $date, $dated];
        }
        // "Q3", "3-cü rüb", "третий квартал", "jul-sep": a quarter of this year, or of the year named.
        $nth = ['first' => 1, 'second' => 2, 'third' => 3, 'fourth' => 4, 'birinci' => 1, 'ikinci' => 2, 'ucuncu' => 3, 'dorduncu' => 4, 'перв' => 1, 'втор' => 2, 'трет' => 3, 'четв' => 4];
        $quarter = null;
        if (preg_match('~ q([1-4])(?: (20\d\d))? ~u', $q, $m) || preg_match('~ ([1-4]) (?:ci|cu|cı|cü|nci|ncu|ci|й|ий|quarter|rub\w*|kvartal\w*|квартал\w*)(?: (?:rub\w*|kvartal\w*|квартал\w*))?~u', $q, $m)
            // "4cu rübdə", "3cü kvartal": the number and its ending typed together.
            || preg_match('~ ([1-4])(?:ci|cu|nci|ncu|ий|й)? (?:rub\w*|kvartal\w*|квартал\w*)~u', $q, $m)) {
            $quarter = (int) $m[1];
        } elseif (preg_match('~ (first|second|third|fourth|birinci|ikinci|ucuncu|dorduncu|перв|втор|трет|четв)\w* (?:quarter|rub\w*|kvartal\w*|квартал\w*)~u', $q, $m)) {
            $quarter = $nth[$m[1]];
        } elseif (preg_match('~ (jan|apr|jul|oct|yanvar|aprel|iyul|oktyabr|январ|апрел|июл|октябр)\w* (?:to |- |–|thru |through |по |ile |ve )?(?:march|mar|june|jun|september|sept|sep|december|dec|mart\w*|iyun\w*|sentyabr\w*|dekabr\w*|март\w*|июн\w*|сентябр\w*|декабр\w*) ~u', $q, $m)) {
            $first = ['jan' => 1, 'yanvar' => 1, 'январ' => 1, 'apr' => 2, 'aprel' => 2, 'апрел' => 2, 'jul' => 3, 'iyul' => 3, 'июл' => 3, 'oct' => 4, 'oktyabr' => 4, 'октябр' => 4];
            $quarter = $first[$m[1]] ?? null;
            // Only three months make a quarter: "yanvar-iyun" is a half-year, read below as the months between.
            $last = ['mar' => 1, 'march' => 1, 'mart' => 1, 'март' => 1, 'jun' => 2, 'june' => 2, 'iyun' => 2, 'июн' => 2, 'sep' => 3, 'sept' => 3, 'september' => 3, 'sentyabr' => 3, 'сентябр' => 3, 'dec' => 4, 'december' => 4, 'dekabr' => 4, 'декабр' => 4];
            if (preg_match('~(march|mar|june|jun|september|sept|sep|december|dec|mart|iyun|sentyabr|dekabr|март|июн|сентябр|декабр)\w* $~u', $m[0], $e) && ($last[$e[1]] ?? null) !== $quarter) {
                $quarter = null;
            }
        }
        if ($quarter !== null) {
            $y = preg_match('~ (20\d\d) ~u', $q, $yy) ? (int) $yy[1] : (int) \App\Support\UserTime::now()->year;

            return [sprintf('qr:%04d-%d', $y, $quarter), $date, $dated];
        }
        $months = [
            1 => 'january|jan|yanvar\w*|январ\w*', 2 => 'february|feb|fevral\w*|феврал\w*', 3 => 'march|mart\w*|март\w*', 4 => 'april|apr|aprel\w*|апрел\w*',
            5 => 'in may|for may|of may|during may|since may|and may|to may|through may|thru may|till may|until may|may \d{4}|may ayi\w*|mayda|mayin|мая|мае|май|v mae|v mai|maya', 6 => 'june|jun|iyun\w*|июн\w*', 7 => 'july|jul|iyul\w*|июл\w*', 8 => 'august|aug|avqust\w*|avgust\w*|август\w*',
            9 => 'september|sep|sept|sentyabr\w*|сентябр\w*', 10 => 'october|oct|oktyabr\w*|октябр\w*', 11 => 'november|nov|noyabr\w*|ноябр\w*', 12 => 'december|dec|dekabr\w*|декабр\w*',
        ];
        // "from June to September", "iyundan sentyabra qədər", "с июня по сентябрь": the months between, both included, of one year.
        $at = [];
        foreach ($months as $n => $re) {
            if (preg_match('~ (?:'.$re.') ~u', $q, $mm, PREG_OFFSET_CAPTURE)) {
                $at[$n] = $mm[0][1];
            }
        }
        if (count($at) === 2) {
            asort($at);
            [$from, $to] = array_keys($at);
            if ($from < $to) {
                $y = preg_match('~ (20\d\d) ~u', $q, $yy) ? (int) $yy[1] : (int) \App\Support\UserTime::now()->year;
                $s = CarbonImmutable::create($y, $from, 1);

                return ['d:'.$s->format('Y-m-d').':'.CarbonImmutable::create($y, $to, 1)->endOfMonth()->format('Y-m-d'), $date, $dated];
            }
        }
        // "since March", "martdan bu yana", "с марта по сегодня": from the first of that month to today.
        if (count($at) === 1 && self::sinceMonth($q, $months[$n1 = array_key_first($at)])) {
            $now = \App\Support\UserTime::now();
            $y = preg_match('~ (20\d\d) ~u', $q, $yy) ? (int) $yy[1] : ($n1 > $now->month ? $now->year - 1 : $now->year);

            return ['d:'.CarbonImmutable::create($y, $n1, 1)->format('Y-m-d').':'.$now->format('Y-m-d'), $date, $dated];
        }
        foreach ($months as $n => $re) {
            if (preg_match('~ (?:'.$re.')(?: (20\d\d))? ~u', $q, $m) || preg_match('~ (20\d\d) (?:'.$re.') ~u', $q, $m)) {
                $y = isset($m[1]) && $m[1] !== '' ? (int) $m[1] : (int) \App\Support\UserTime::now()->year;

                return [sprintf('m:%04d-%02d', $y, $n), $date, $dated];
            }
        }
        $key = match (true) {
            (bool) preg_match('~ (?:today|bu gun|сегодня) ~u', $q) => 'today',
            (bool) preg_match('~ (?:this week|bu hefte\w*|на этой неделе|эт\w+ недел\w*|текущ\w+ недел\w*) ~u', $q) => 'week',
            (bool) preg_match('~ (?:last week|previous week|kecen hefte\w*|oten hefte\w*|на прошлой неделе|прошл\w+ недел\w*) ~u', $q) => 'last_week',
            (bool) preg_match('~ (?:this month|bu ay|bu ayda|bu ayin|в этом месяце|эт\w+ месяц\w*|текущ\w+ месяц\w*) ~u', $q) => 'month',
            (bool) preg_match('~ (?:last month|previous month|kecen ay\w*|oten ay\w*|прошл\w+ месяц\w*|предыдущ\w+ месяц\w*) ~u', $q) => 'last_month',
            (bool) preg_match('~ (?:this quarter|bu rub\w*|bu kvartal\w*|в этом квартале|эт\w+ квартал\w*|текущ\w+ квартал\w*) ~u', $q) => 'quarter',
            (bool) preg_match('~ (?:last quarter|previous quarter|kecen rub\w*|kecen kvartal\w*|прошл\w+ квартал\w*) ~u', $q) => 'last_quarter',
            (bool) preg_match('~ (?:this year|bu il|bu ilde|bu ilin|bu ili|за год|за весь год|за этот год|il erzinde|il boyu|в этом году|эт\w+ год\w*|текущ\w+ год\w*|ytd|so far this year) ~u', $q) => 'year',
            (bool) preg_match('~ (?:last year|previous year|kecen il\w*|oten il\w*|прошл\w+ год\w*|предыдущ\w+ год\w*) ~u', $q) => 'last_year',
            (bool) preg_match('~ (20\d\d) ~u', $q, $m) => 'y:'.$m[1],
            default => null,
        };

        return [$key, $date, $dated];
    }

    /** Lines about days: delivery days of quotes, or the average days between two events of a record type. */
    private function durations(string $entity, Builder $query, array $want): array
    {
        $out = [];
        if ($entity === 'quote') {
            // The days of delivery, not how long a quotation stays valid ("qüvvədə olma müddəti").
            if (! preg_match('~ (?:deliver\w*|catdir\w*|постав\w*|достав\w*|lead time|fastest|shortest|quickest|en tez|en qisa\w*|коротк\w*|быстр\w*) ~u', $this->q)) {
                return [];
            }
            $rows = (clone $query)->whereNotNull('delivery_days')->whereIn('status', ['submitted', 'won', 'lost'])->get(['id', 'supplier_id', 'delivery_days', 'rfq_id']);
            if ($rows->isEmpty()) {
                return [];
            }
            if ($want['avg'] || (! $want['min'] && ! $want['max'])) {
                $out[] = $this->t('Average delivery time').': '.rtrim(rtrim(number_format((float) $rows->avg('delivery_days'), 1, '.', ''), '0'), '.').' '.$this->t('days').' ('.$this->t('records').': '.$rows->count().', '.$this->t('fastest').': '.$rows->min('delivery_days').', '.$this->t('slowest').': '.$rows->max('delivery_days').').';
            }
            foreach (['min' => ['sortBy', 'Fastest delivery'], 'max' => ['sortByDesc', 'Slowest delivery']] as $k => [$sort, $label]) {
                if ($want[$k]) {
                    $r = $rows->{$sort}('delivery_days')->first();
                    $out[] = $this->t($label).': '.$r->delivery_days.' '.$this->t('days').' - '.Supplier::find($r->supplier_id)?->name;
                }
            }

            return $out;
        }
        $pairs = ['market' => ['created_at', 'delivered_at', 'From order to delivery'], 'order' => ['issued_at', 'delivered_at', 'From sending to delivery'],
            'invoice' => ['issued_on', 'paid_at', 'From invoice to payment'], 'rfq' => ['published_at', 'awarded_at', 'From publishing to award'], 'requisition' => ['submitted_at', 'decided_at', 'From request to decision']];
        if (! isset($pairs[$entity]) || ! ($want['avg'] || preg_match('~ (?:on average|orta\w*|в среднем|средн\w*|average|typically|usually) ~u', $this->q))) {
            return [];
        }
        [$from, $to, $label] = $pairs[$entity];
        $rows = (clone $query)->whereNotNull($from)->whereNotNull($to)->get([$from, $to]);
        if ($rows->isEmpty()) {
            return [];
        }
        $days = $rows->map(fn ($r) => \App\Support\UserTime::read($r->{$from})->startOfDay()->diffInDays(\App\Support\UserTime::read($r->{$to})->startOfDay()));
        $out[] = $this->t($label).': '.$this->t('on average :n days', [':n' => round($days->avg(), 1) == (int) round($days->avg()) ? (int) round($days->avg()) : round($days->avg(), 1)]).' ('.$this->t('records').': '.$rows->count().', '.$this->t('fastest').': '.$days->min().', '.$this->t('slowest').': '.$days->max().').';

        return $out;
    }

    /** Several suppliers fit the name asked: the question back, with each of them as a question to pick. */
    private function whichSupplier(array $alike, string $question): array
    {
        $first = AskService::words((string) $alike[0]->name)[0] ?? '';
        $a = ['lang' => $this->lang, 'kind' => 'clarify', 'topic' => 'stats:which-supplier', 'confident' => false, 'title' => $this->t('Which supplier do you mean?'),
            'text' => [$this->t(':n suppliers fit that name: :names.', [':n' => count($alike), ':names' => implode(', ', array_map(fn ($s) => $s->name, $alike))])],
            'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [], 'table' => null, 'ctx' => null];
        foreach (array_slice($alike, 0, 8) as $s) {
            $a['more'][] = $first !== '' && preg_match('~(?<![\pL])'.preg_quote($first, '~').'[\pL\-]*~iu', $question)
                ? (string) preg_replace('~(?<![\pL])'.preg_quote($first, '~').'[\pL\-]*~iu', $s->name, $question, 1)
                : $question.' - '.$s->name;
            if (\Illuminate\Support\Facades\Route::has('suppliers.show')) {
                $a['links'][] = [$s->name, route('suppliers.show', $s->id)];
            }
        }

        return $a;
    }

    /** A calendar period moved by one of its own length ("this month" -> next month), or null for a period of no fixed length. */
    private function shiftPeriod(string $key, int $dir): ?string
    {
        $weeks = ['last_week' => -1, 'week' => 0, 'next_week' => 1];
        if (isset($weeks[$key])) {
            return array_search($weeks[$key] + $dir, $weeks, true) ?: null;
        }
        if ($key === 'today') {
            return $dir > 0 ? 'tomorrow' : null;
        }
        [$start] = $this->range($key);
        if (in_array($key, ['month', 'last_month', 'next_month'], true) || str_starts_with($key, 'm:')) {
            return 'm:'.$start->addMonthsNoOverflow($dir)->format('Y-n');
        }
        if (in_array($key, ['quarter', 'last_quarter'], true) || str_starts_with($key, 'qr:')) {
            $s = $start->addMonthsNoOverflow(3 * $dir);

            return 'qr:'.$s->year.'-'.$s->quarter;
        }
        if (str_starts_with($key, 'hf:')) {
            $s = $start->addMonthsNoOverflow(6 * $dir);

            return 'hf:'.$s->year.'-'.($s->month > 6 ? 2 : 1);
        }
        if (in_array($key, ['year', 'last_year'], true) || str_starts_with($key, 'y:')) {
            return 'y:'.($start->year + $dir);
        }

        return null;
    }

    /** @return array{0:CarbonImmutable,1:CarbonImmutable} */
    /** Two days named with their months, or two dates: 'd:Y-m-d:Y-m-d', or null. */
    private function dayRange(string $q): ?string
    {
        $months = ['jan\w*|yanvar\w*|январ\w*|янв', 'feb\w*|fevral\w*|феврал\w*|фев', 'mar(?:ch)?|mart\w*|март\w*', 'apr\w*|aprel\w*|апрел\w*|апр',
            'may|mayin|maya|mayda|ма[йяе]', 'jun\w*|iyun\w*|июн\w*', 'jul\w*|iyul\w*|июл\w*', 'aug\w*|avqust\w*|август\w*', 'sep\w*|sentyabr\w*|сентябр\w*',
            'oct\w*|oktyabr\w*|октябр\w*', 'nov\w*|noyabr\w*|ноябр\w*', 'dec\w*|dekabr\w*|декабр\w*'];
        $month = '(?:'.implode('|', array_map(fn ($m) => '('.$m.')', $months)).')';
        $year = (int) \App\Support\UserTime::now()->format('Y');
        $pick = function (array $m, int $from) use ($months): int {
            for ($i = 0; $i < 12; $i++) {
                if (($m[$from + $i] ?? '') !== '') {
                    return $i + 1;
                }
            }

            return 0;
        };
        $sep = '(?:ile|ilə|and|to|till|until|through|thru|по|до|и|-|–)';
        // "15 mart ilə 15 aprel", "15 March to 15 April", "с 15 марта по 15 апреля", "March 15 - April 15" is not read.
        if (preg_match('~ (\d{1,2})(?:-?(?:ci|cu|cı|cü|ü|u|i|ı|th|st|nd|rd|го))? '.$month.'(?: (\d{4}))? (?:\w+ )?'.$sep.' (\d{1,2})(?:-?(?:ci|cu|cı|cü|ü|u|i|ı|th|st|nd|rd|го))? '.$month.'(?: (\d{4}))?~u', $q, $m)) {
            $d1 = (int) $m[1];
            $m1 = $pick($m, 2);
            $y1 = (int) ($m[14] ?? '') ?: $year;
            $d2 = (int) $m[15];
            $m2 = $pick($m, 16);
            $y2 = (int) ($m[28] ?? '') ?: ((int) ($m[14] ?? '') ?: $year);
        } elseif (preg_match('~ (\d{1,2})[./ ](\d{1,2})(?:[./ ](\d{4}))? ?'.$sep.' ?(\d{1,2})[./ ](\d{1,2})(?:[./ ](\d{4}))?(?!\d)~u', $q, $m)) {
            [$d1, $m1, $d2, $m2] = [(int) $m[1], (int) $m[2], (int) $m[4], (int) $m[5]];
            $y2 = (int) ($m[6] ?? '') ?: $year;
            $y1 = (int) ($m[3] ?? '') ?: $y2;
        } else {
            return null;
        }
        if (! checkdate($m1, $d1, $y1) || ! checkdate($m2, $d2, $y2)) {
            return null;
        }
        $a = sprintf('%04d-%02d-%02d', $y1, $m1, $d1);
        $b = sprintf('%04d-%02d-%02d', $y2, $m2, $d2);
        if ($b < $a) {
            $b = sprintf('%04d-%02d-%02d', $y2 + 1, $m2, $d2);
        }

        return 'd:'.$a.':'.$b;
    }

    private function range(string $key): array
    {
        $now = \App\Support\UserTime::now();
        if (str_starts_with($key, 'd:')) {
            [, $a, $b] = explode(':', $key);

            return [\App\Support\UserTime::read($a)->startOfDay(), \App\Support\UserTime::read($b)->endOfDay()];
        }
        if (str_starts_with($key, 'days:')) {
            return [$now->subDays((int) substr($key, 5))->startOfDay(), $now->endOfDay()];
        }
        if (str_starts_with($key, 'mo:')) {
            return [$now->subMonthsNoOverflow((int) substr($key, 3))->startOfDay(), $now->endOfDay()];
        }
        if (str_starts_with($key, 'hf:')) {
            [$y, $n] = array_map('intval', explode('-', substr($key, 3)));
            $s = $now->setDate($y, 6 * ($n - 1) + 1, 1)->startOfDay();

            return [$s, $s->addMonthsNoOverflow(5)->endOfMonth()];
        }
        if (str_starts_with($key, 'qr:')) {
            [$y, $n] = array_map('intval', explode('-', substr($key, 3)));
            $s = $now->setDate($y, 3 * ($n - 1) + 1, 1)->startOfDay();

            return [$s, $s->addMonthsNoOverflow(2)->endOfMonth()];
        }
        if (str_starts_with($key, 'next:')) {
            return [$now->startOfDay(), $now->addDays((int) substr($key, 5))->endOfDay()];
        }
        if (str_starts_with($key, 'y:')) {
            $y = $now->setDate((int) substr($key, 2), 1, 1)->startOfDay();

            return [$y, $y->endOfYear()];
        }
        if (str_starts_with($key, 'm:')) {
            [$y, $mo] = array_map('intval', explode('-', substr($key, 2)));
            $s = $now->setDate($y, $mo, 1)->startOfDay();

            return [$s, $s->endOfMonth()];
        }

        return match ($key) {
            'today' => [$now->startOfDay(), $now->endOfDay()],
            'tomorrow' => [$now->addDay()->startOfDay(), $now->addDay()->endOfDay()],
            'next_week' => [$now->startOfWeek()->addWeek(), $now->startOfWeek()->addWeek()->endOfWeek()],
            'next_month' => [$now->startOfMonth()->addMonthNoOverflow(), $now->startOfMonth()->addMonthNoOverflow()->endOfMonth()],
            'week' => [$now->startOfWeek(), $now->endOfWeek()],
            'last_week' => [$now->startOfWeek()->subWeek(), $now->startOfWeek()->subSecond()],
            'month' => [$now->startOfMonth(), $now->endOfMonth()],
            'last_month' => [$now->startOfMonth()->subMonthNoOverflow(), $now->startOfMonth()->subSecond()],
            'quarter' => [$now->startOfQuarter(), $now->endOfQuarter()],
            'last_quarter' => [$now->startOfQuarter()->subMonthsNoOverflow(3), $now->startOfQuarter()->subSecond()],
            'last_year' => [$now->startOfYear()->subYear(), $now->startOfYear()->subSecond()],
            default => [$now->startOfYear(), $now->endOfYear()],
        };
    }

    /** The records of one type this person may see, with the filters of the question. */
    private function query(User $user, array $args): Builder
    {
        $entity = $args['entity'];
        $this->entityNow = $entity;
        $model = self::ENTITIES[$entity][0];
        $query = match ($entity) {
            'quote' => $this->quotes($user),
            'supplier' => $user->isSourcing() ? Supplier::query() : Supplier::query()->whereRaw('1 = 0'),
            'payrun' => $user->isSourcing() ? \App\Models\PaymentRun::query() : \App\Models\PaymentRun::query()->whereRaw('1 = 0'),
            default => $model::visibleTo($user),
        };
        $today = \App\Support\UserTime::now()->startOfDay();
        foreach ($args['groups'] as $g) {
            match ($g) {
                'late' => $query->whereIn('status', ['issued', 'acknowledged', 'in_transit'])->whereNotNull('expected_at')->where('expected_at', '<', $today->toDateString()),
                'moving' => $query->whereIn('status', ['issued', 'acknowledged', 'in_transit']),
                'invoicepaid' => $query->whereHas('invoices', fn ($i) => $i->where('status', 'paid')),
                'actionplan' => $query->whereHas('actions', fn ($x) => $x->where('status', 'open')),
                'issued' => $query->where('status', 'issued'),
                'uninvoiced' => $query->whereIn('status', ['issued', 'acknowledged', 'in_transit', 'delivered']),
                'awaitingapproval' => $query->whereExists(fn ($w) => $w->selectRaw('1')->from('approvals')->where('approvals.subject_type', 'purchase_order')->whereColumn('approvals.subject_id', 'purchase_orders.id')->where('approvals.status', 'pending')),
                'action' => $query->whereIn('status', array_keys(array_filter(PurchaseOrder::NEXT, fn ($n) => $n['side'] === (in_array($user->role, ['supplier', 'supplier_worker'], true) ? 'supplier' : 'buyer')))),
                'overdue' => $query->whereIn('status', ['submitted', 'matched', 'disputed', 'approved'])->whereNotNull('due_on')->where('due_on', '<', $today->toDateString()),
                'unpaid' => $query->whereIn('status', ['submitted', 'matched', 'disputed', 'approved']),
                'lost', 'submitted', 'won', 'pending' => $query->where('status', $g),
                'ontime' => $query->where('status', 'paid')->whereNotNull('due_on')->whereNotNull('paid_at')->whereRaw('date(paid_at, ?) <= date(due_on)', [\App\Support\UserTime::sqliteShift()]),
                'latedelivered' => $query->whereNotNull('delivered_at')->whereNotNull('expected_at')->whereRaw('date(delivered_at, ?) > date(expected_at)', [\App\Support\UserTime::sqliteShift()]),
                'ontimedelivered' => $query->whereNotNull('delivered_at')->whereNotNull('expected_at')->whereRaw('date(delivered_at, ?) <= date(expected_at)', [\App\Support\UserTime::sqliteShift()]),
                'paidlate' => $query->where('status', 'paid')->whereNotNull('due_on')->whereNotNull('paid_at')->whereRaw('date(paid_at, ?) > date(due_on)', [\App\Support\UserTime::sqliteShift()]),
                'adjusted' => $query->whereNotNull('adjusted_at'),
                'open' => $query->whereNotIn('status', ['delivered', 'cancelled']),
                'invited' => $user->supplier_id ? $query->whereHas('invitations', fn ($i) => $i->where('supplier_id', $user->supplier_id)) : $query,
                // Still to end (no period, the days ahead, or a period not over yet: "ending in 2027"): the active ones only;
                // a period gone by ("ended last year") counts every contract whose end date fell in it.
                'expiring' => $args['period'] === null || str_starts_with((string) $args['period'], 'next:') || $this->range((string) $args['period'])[1]->isFuture() ? $query->where('status', 'active') : $query,
                default => null,
            };
        }
        // "more than 70 days past the due date": only those past their date by more than that many days.
        // An unpaid invoice "60 days past its payment date" is an overdue one too. The dates are stored as days, compared as days.
        if ($this->overDays > 0 && array_intersect($args['groups'], ['overdue', 'late', 'unpaid'])) {
            $query->where(array_intersect($args['groups'], ['overdue', 'unpaid']) ? 'due_on' : 'expected_at', '<', $today->copy()->subDays($this->overDays)->toDateString());
        }
        if ($args['statuses']) {
            $query->whereIn('status', $args['statuses']);
        }
        if ($args['types'] ?? []) {
            $query->whereIn('type', $args['types']);
        }
        if (($args['supplier'] ?? null) && in_array($entity, ['order', 'invoice', 'contract', 'quote', 'market'], true)) {
            $query->where('supplier_id', $args['supplier']);
        }
        if (isset($args['suppliers']) && in_array($entity, ['order', 'invoice', 'contract', 'quote'], true)) {
            $query->whereIn('supplier_id', $args['suppliers']);
        }
        if ($args['exclude']) {
            $query->whereNotIn('status', $args['exclude']);
        }
        foreach ($args['extra'] ?? [] as [$kind, $value]) {
            match ($kind) {
                'sealed' => $query->where('sealed', true),
                'catalogue' => $query->where('catalogue', true),
                'rfq_status' => $query->whereHas('rfq', fn ($r) => $r->where('status', $value)),
                'category' => $query->where('category_id', $value),
                'person' => is_int($value) ? $query->where(self::OWNER[$entity], $value) : $query->whereRaw('1 = 0'),
                'city' => match ($entity) {
                    'supplier' => $query->where('city', $value),
                    'market' => $query->where('deliver_to', 'like', '%'.$value.'%'),
                    default => $query->where('delivery_location', 'like', '%'.$value.'%'),
                },
                'rating' => $query->where('rating_tenths', $value[0], $value[1]),
                'quotes' => $query->has('liveQuotes', $value[0], $value[1]),
                'amount' => ($col = self::ENTITIES[$entity][4]) ? $query->where($col, $value[0], $value[1]) : null,
                default => null,
            };
        }
        // A supplier's "which requests did we quote on?", "hansı sorğulara təklif vermişik?", "на какие запросы мы подали
        // предложения?": the requests with a quotation of their own, not every invitation.
        if ($entity === 'rfq' && in_array($user->role, ['supplier', 'supplier_worker'], true) && $user->supplier_id
            && preg_match('~ (?:quoted|we quote|did we quote|sent (?:a |our )?(?:quote|quotation|offer|bid)s?|send (?:a |our )?(?:quote|quotation|offer|bid)s?|submitted (?:a |our )?(?:quote|quotation|offer|bid)s?|(?:quote|quotation|offer|bid)s? (?:we|i) (?:sent|submitted|gave)|teklif (?:vermis\w*|verdik\w*|verdiy\w*|gonderdik\w*|gondermis\w*|gonderdiy\w*)|(?:подал\w*|отправил\w*|дал\w*) (?:\w+ )?(?:предложени\w*|котировк\w*)|предложени\w* (?:мы )?(?:подал\w*|отправил\w*)) ~u', $this->q)) {
            $query->whereHas('quotes', fn ($w) => $w->where('supplier_id', (int) $user->supplier_id)->whereIn('status', ['submitted', 'won', 'lost']));
        }
        // "What were marketplace sales in June?", "bazarda nə qədər xərcləmişəm?": money of orders that were not cancelled.
        if ($entity === 'market' && ! $args['statuses'] && ! $args['groups'] && (! empty($args['money']) ||
            preg_match('~ (?:spend|spent|xerc\w*|потрат\w*|расход\w*|sales|sold|satis\w*|satil\w*|продаж\w*|продал\w*|revenue|gelir\w*|выручк\w*|dovriyye\w*|оборот\w*) ~u', $this->q))) {
            $query->where('status', '!=', 'cancelled');
            $this->notCancelled = true;
        }
        // "How much did we spend this year, in how many orders?": the Spend page's orders, without drafts and cancelled ones.
        if ($entity === 'order' && ! $args['statuses'] && ! $args['groups'] && (! empty($args['money']) ||
            preg_match('~ (?:spend|spent|xercle\w*|xercled\w*|xercledik\w*|xercle(?:mis|dik)\w*|потрат\w*|израсход\w*|committed) ~u', $this->q))) {
            $query->whereNotIn('status', ['draft', 'cancelled']);
            $this->notDraft = true;
        }
        // Things falling due or closing are counted among the records that were sent out: a draft has a date but is not out yet.
        if ($args['period'] !== null && in_array($args['date'], ['expected_at', 'deadline_at'], true) && ! $args['statuses'] && ! $args['groups']) {
            $query->whereNotIn('status', ['draft', 'cancelled']);
            // "Which requests close this week", "deadlaynı bitir", "закрывается": still taking quotes, not ones closed already.
            if ($entity === 'rfq' && $args['date'] === 'deadline_at' && preg_match('~ (?:closes|closing|close|ends|ending|end|will close|bitir|bitecek|biten|baglanir|baglanacaq|qurtarir|закрыва\w*|истека\w*|заканчива\w*|закончится|истечет|ист[её]кает) ~u', $this->q)
                && ! preg_match('~ (?:closed|ended|bitdi|bitib|bitmis|baglandi|baglanib|закрыл\w*|закрыт\w*|истек(?!а)\w*|закончил\w*) ~u', $this->q)) {
                $query->where('status', 'open')->where('deadline_at', '>=', \App\Support\UserTime::now()->startOfDay());
            }
        }
        // "my assessments" of a field worker: those assigned to them.
        if ($args['mine'] && isset(self::OWNER[$entity]) && (! in_array($user->role, ['supplier', 'supplier_worker', 'seller', 'market_worker'], true) || ($entity === 'assessment' && $user->role === 'supplier_worker'))) {
            $query->where(self::OWNER[$entity], $user->id);
        }
        if ($args['period'] !== null) {
            [$from, $to] = $this->range($args['period']);
            $col = $args['date'];
            // A date without a time ("due_on", "ends_on") compares as a date.
            if (in_array($col, ['due_on', 'ends_on', 'starts_on', 'needed_by', 'valid_until', 'expected_at', 'issued_on'], true)) {
                $query->whereDate($col, '>=', $from->toDateString())->whereDate($col, '<=', $to->toDateString());
            } else {
                $query->where($col, '>=', $from)->where($col, '<=', $to);
            }
        }

        return $query;
    }

    /** Quotes this person may see: their own as a supplier, those of their own requests as a buyer, all as an admin. */
    private function quotes(User $user): Builder
    {
        $q = Quote::query();

        return match (true) {
            $user->role === 'admin' => $q,
            $user->role === 'buyer' => $q->whereHas('rfq', fn ($r) => $r->where('buyer_id', $user->id)),
            in_array($user->role, ['supplier', 'supplier_worker'], true) && $user->supplier_id !== null => $q->where('supplier_id', $user->supplier_id),
            default => $q->whereRaw('1 = 0'),
        };
    }

    /** Count, total, average, biggest and smallest of the records a question is about. */
    private function figures(User $user, array $args): ?array
    {
        $entity = $args['entity'];
        [$model, , $label, , $amount, $show, $list] = self::ENTITIES[$entity];
        // The budget of a request is not shown to suppliers: no totals of it either.
        if ($entity === 'rfq' && ! $user->isSourcing()) {
            $amount = null;
        }
        $query = $this->query($user, $args);
        // The prices of a sealed request that is still open are nobody's to see, not even in a total.
        $priced = $entity === 'quote' && ! in_array($user->role, ['supplier', 'supplier_worker'], true)
            ? (clone $query)->whereDoesntHave('rfq', fn ($r) => $r->where('sealed', true)->where('status', 'open'))
            : clone $query;
        $n = (clone $query)->count();
        $sid = fn ($r) => $r->getAttributes()['supplier_id'] ?? null;
        $want = (array) ($args['want'] ?? []) + ['count' => false, 'sum' => false, 'avg' => false, 'max' => false, 'min' => false, 'days' => false];
        $sort = $args['sort'] ?? null;
        // A superlative of a list ("which of them is the biggest") is the same as asking for the biggest.
        if ($sort && $sort[0] === 'amount') {
            $want[$sort[1] === 'desc' ? 'max' : 'min'] = true;
        }

        $title = [$this->t($label)];
        foreach ($args['groups'] as $g) {
            $title[] = $this->t($this->groupLabel($entity, $g));
        }
        foreach ($args['statuses'] as $s) {
            $title[] = $this->t($model::STATUSES[$s]);
        }
        foreach ($args['types'] ?? [] as $type) {
            $title[] = $this->t(Rfq::TYPES[$type] ?? $type);
        }
        if ($args['mine'] && isset(self::OWNER[$entity])) {
            $title[] = $this->t('mine');
        }
        if ($args['supplier'] ?? null) {
            $title[] = (string) Supplier::find($args['supplier'])?->name;
        }
        if (isset($args['suppliers'])) {
            $title[] = $this->t('those suppliers').' ('.count($args['suppliers']).')';
        }
        $a = $this->blank($entity, $args, implode(' - ', $title));
        // A count with filters says of how many: "1 (of 3 in total)".
        $filtered = $args['statuses'] || $args['groups'] || $args['exclude'] || ($args['extra'] ?? []) || $args['period'] !== null || ($args['supplier'] ?? null) || isset($args['suppliers']) || ($args['types'] ?? []);
        $all = $filtered ? $this->query($user, ['entity' => $entity, 'statuses' => [], 'groups' => [], 'exclude' => [], 'extra' => [], 'types' => [], 'period' => null, 'date' => 'created_at', 'supplier' => null, 'mine' => $args['mine'], 'money' => $this->notCancelled || $this->notDraft])->count() : $n;
        $a['text'][] = $this->t('Count').': '.$n.($all !== $n ? ' ('.$this->t('of :n in total', [':n' => $all]).')' : '');
        // "and the unpaid one, when is it due?": one record left, and "when" asked - its date, said with its number.
        $daysAsked = (bool) preg_match(self::DAYS, $this->q);
        if ($n === 1 && ($daysAsked || preg_match('~ (?:when|ne vaxt|ne zaman|hacan|когда|до какого|к какому числу|what date|which date|hansi tarix\w*|какого числа) ~u', $this->q))) {
            $one = (clone $query)->first();
            $col = ($args['dated'] ?? false) && ($args['date'] ?? null) ? $args['date'] : (self::WHEN[$entity] ?? 'created_at');
            if ($entity === 'invoice' && $col === 'created_at') {
                $col = 'due_on';
            }
            if ($one && $one->{$col}) {
                $num = $entity === 'quote' ? $one->rfq?->number : ($entity === 'supplier' ? $one->name : $one->number);
                $a['text'][] = $num.' - '.$this->t($this->dateLabel($col)).': '.\App\Support\UserTime::read($one->{$col})->format('d.m.Y').'.';
                $a['facts'][] = [$this->t($this->dateLabel($col)), \App\Support\UserTime::read($one->{$col})->format('d.m.Y')];
                $daysAsked && ($days = $this->daysSaid($entity, $one, $col)) && $a['text'][] = $days;
            }
        }
        $a['facts'][] = [$this->t('Count'), (string) $n];
        // Falling due in a period counts the records sent out; drafts with a date in it are said apart, not hidden.
        if ($args['period'] !== null && in_array($args['date'], ['expected_at', 'deadline_at'], true) && ! $args['statuses'] && ! $args['groups']
            && ($drafts = $this->query($user, ['statuses' => ['draft']] + $args)->count()) > 0) {
            $a['text'][] = $this->t('Drafts with a date in this period, not sent yet: :n.', [':n' => $drafts]);
        }
        // Contracts ending in a period that are already marked expired are not "expiring", but they are said apart, not hidden.
        if ($entity === 'contract' && in_array('expiring', $args['groups'], true) && $args['period'] !== null && ! $args['statuses']) {
            $gone = $this->query($user, ['groups' => array_values(array_diff($args['groups'], ['expiring'])), 'statuses' => ['expired']] + $args)->orderBy('ends_on')->get(['number', 'ends_on']);
            if ($gone->isNotEmpty()) {
                $a['text'][] = $this->t('Already marked expired, with an end date in this period: :list.', [':list' => $gone->map(fn ($c) => $c->number.' ('.\App\Support\UserTime::read($c->ends_on)->format('d.m.Y').')')->implode(', ')]);
            }
        }
        if ($this->perOwner) {
            return $this->byOwner($a, $entity, $query, $n);
        }
        if ($this->perMonth) {
            $this->seen = array_values(array_filter([...($args['seen'] ?? []), $args['asked_period'] ?? null]));
            return $this->byMonth($a, $entity, $amount ? $priced : $query, $amount, (string) ($args['date'] ?? 'created_at'));
        }
        if ($this->perCity) {
            return $this->byCity($a, $entity, $amount ? $priced : $query, $amount);
        }
        if ($this->perSupplier) {
            return $this->bySupplier($a, $entity, $amount ? $priced : $query, $amount, $n);
        }
        // "What % of 2026 invoices are paid?", "faizi", "какая доля": the share of the same records without the status.
        $event = in_array($args['date'] ?? null, ['paid_at', 'delivered_at', 'issued_at', 'awarded_at', 'submitted_at', 'approved_at'], true) && $args['period'] !== null;
        // "What share of RFQs got at least 3 quotes?", "reytinqi 4-dən yuxarı olanların faizi": a filter beyond the status, against the records without it.
        $byExtra = ! $args['statuses'] && ! $args['groups'] && ! $event && ($args['extra'] ?? []);
        if (($args['statuses'] || $args['groups'] || $event || $byExtra) && (str_contains($this->raw, '%') || preg_match('~ (?:%|percent\w*|percentage|share|proportion|faiz\w*|payi\w*|paylar\w*|nisbet\w*|процент\w*|дол[яиюе]) ~u', ' '.str_replace('%', ' % ', $this->q).' '))) {
            $of = $this->query($user, ['statuses' => [], 'groups' => [], 'exclude' => [], 'date' => array_key_first(self::DATES[$entity] ?? ['created_at' => null])] + ($byExtra ? ['extra' => []] : []) + $args)->count();
            if ($of > 0) {
                $share = 100 * $n / $of;
                $a['text'][] = $this->t('Share').': '.rtrim(rtrim(number_format($share, 1, '.', ''), '0'), '.').'% ('.$n.' / '.$of.').';
                $a['facts'][] = [$this->t('Share'), rtrim(rtrim(number_format($share, 1, '.', ''), '0'), '.').'%'];
            }
        }
        // "paid on time", "delivered late": also against the records it can be said of (paid with a due date, delivered
        // with an expected date), which is what "what share was on time?" means.
        $pairs = ['ontime' => 'paidlate', 'paidlate' => 'ontime', 'latedelivered' => 'ontimedelivered', 'ontimedelivered' => 'latedelivered'];
        if ($pair = array_values(array_intersect(array_keys($pairs), $args['groups']))) {
            $other = $this->query($user, ['groups' => [...array_diff($args['groups'], [$pair[0]]), $pairs[$pair[0]]]] + $args)->count();
            $total = $n + $other;
            if ($total > 0) {
                $a['text'][] = $this->t(in_array($pair[0], ['ontime', 'paidlate'], true) ? 'Of the paid invoices with a due date: :n of :total (:p%).' : 'Of the delivered orders with an expected date: :n of :total (:p%).',
                    [':n' => $n, ':total' => $total, ':p' => rtrim(rtrim(number_format(100 * $n / $total, 1, '.', ''), '0'), '.')]);
            }
        }
        // A group of several statuses ("late", "on the way", "unpaid") is told by status too: "Acknowledged 15, In transit 6,
        // Issued 2", so a count of the narrower kind can be read off.
        if ($n > 0 && array_intersect($args['groups'], ['late', 'moving', 'unpaid', 'overdue', 'open', 'action'])) {
            $by = (clone $query)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
            // Late orders: the ones the supplier has taken on (as the monitoring page's "Delivery was due" counts them),
            // apart from those never acknowledged.
            if ($entity === 'order' && in_array('late', $args['groups'], true) && isset($by['issued'])) {
                $a['text'][] = $this->t('Acknowledged or on the way: :n; not acknowledged by the supplier yet: :m.', [':n' => (int) $by->except('issued')->sum(), ':m' => (int) $by['issued']]);
            }
            if ($by->count() > 1) {
                $a['text'][] = $this->t('By status').': '.$by->sortDesc()->map(fn ($c, $st) => $this->t($model::STATUSES[$st] ?? (string) $st).' '.$c)->implode(', ').'.';
            }
        }
        if ($args['exclude']) {
            $a['text'][] = $this->t('not counting').': '.implode(', ', array_map(fn ($s) => $this->t($model::STATUSES[$s]), $args['exclude'])).'.';
        }
        // The filters beyond status and period, said back so the figure can be checked: "Filter: rating ≥ 4.5, city Gəncə".
        $said = [];
        foreach ($args['extra'] ?? [] as [$kind, $value]) {
            $said[] = match ($kind) {
                'rating' => $this->t('rating').' '.str_replace(['>=', '<='], ['≥', '≤'], $value[0]).' '.number_format($value[1] / 10, 1),
                'quotes' => $this->t('Quotations received').' '.str_replace(['>=', '<='], ['≥', '≤'], $value[0]).' '.$value[1],
                'amount' => $this->t('amount').' '.str_replace(['>=', '<='], ['≥', '≤'], $value[0]).' '.Money::format((int) $value[1], 'AZN'),
                'city' => $this->t('city').' '.$value,
                'person' => $this->t('Person').' '.(is_int($value) ? User::query()->whereKey($value)->value('name') : $value),
                'category' => $this->t('category').' '.$this->t((string) \App\Models\Category::find($value)?->name),
                'sealed' => $this->t('sealed'),
                'catalogue' => $this->t('catalogue'),
                'rfq_status' => $this->t('request still open'),
                default => null,
            };
        }
        if ($said = array_filter($said)) {
            $a['text'][] = $this->t('Filter').': '.implode(', ', $said).'.';
        }
        if ($args['period'] !== null) {
            [$from, $to] = $this->range($args['period']);
            $a['text'][] = $this->t('Period').': '.$from->format('d.m.Y').' - '.$to->format('d.m.Y').' ('.$this->t('Counted by').': '.$this->t($this->dateLabel($args['date'])).').';
        }
        // "Payment run-larda cəmi neçə invoys var?": the invoices these runs hold.
        if ($entity === 'payrun' && $n > 0 && preg_match('~ (?:invoic\w*|invoys\w*|faktur\w*|qaime\w*|сч[её]т\w*|инвойс\w*) ~u', $this->q)) {
            $held = \App\Models\PaymentRunItem::query()->whereIn('payment_run_id', (clone $query)->reorder()->select('id'))->count();
            $a['text'][] = $this->t('Invoices').': '.$held.'.';
            $a['facts'][] = [$this->t('Invoices'), (string) $held];
        }
        // "Orta hesabla bir sifarişdə neçə sətir olur?": the lines of these orders, and per order on average.
        if ($entity === 'order' && $n > 0 && preg_match('~ (?:lines?|line items|items|positions?|setir\w*|setr\w*|pozisiya\w*|bend\w*|строк\w*|позици\w*) ~u', $this->q)) {
            $lines = \App\Models\PurchaseOrderItem::query()->whereIn('purchase_order_id', (clone $query)->reorder()->select('id'))->count();
            $a['text'][] = $this->t('Lines').': '.$lines.' ('.$this->t('on average :n per order', [':n' => rtrim(rtrim(number_format($lines / $n, 1, '.', ''), '0'), '.')]).').';
            $a['facts'][] = [$this->t('Lines'), (string) $lines];
        }
        // "…and how many quotes have they got?": the quotations sent for these requests, and per request on average.
        if ($entity === 'rfq' && $n > 0 && preg_match('~ (?:quot\w*|offer\w*|bids?|teklif\w*|предложен\w*|котиров\w*|kotirov\w*) ~u', $this->q)) {
            // A supplier sees its own quotations only: how many others quoted is not theirs to see.
            $mineOnly = ! $user->isSourcing();
            $got = Quote::query()->whereIn('rfq_id', (clone $query)->reorder()->select('id'))->whereIn('status', ['submitted', 'won', 'lost'])
                ->when($mineOnly, fn ($w) => $w->where('supplier_id', (int) $user->supplier_id))->count();
            if ($mineOnly) {
                $a['text'][] = $this->t('Our quotations').': '.$got.'.';
                $a['facts'][] = [$this->t('Our quotations'), (string) $got];
            } else {
                $a['text'][] = $this->t('Quotations received').': '.$got.' ('.$this->t('on average :n per request', [':n' => rtrim(rtrim(number_format($got / $n, 1, '.', ''), '0'), '.')]).').';
                $a['facts'][] = [$this->t('Quotations received'), (string) $got];
            }
        }
        // "The average rating of our suppliers", "orta reytinq", "средний рейтинг": the mean of the ratings given, with the range.
        if ($entity === 'supplier' && $n > 0 && ($want['avg'] || $want['max'] || $want['min']) && preg_match('~ (?:rating\w*|reyting\w*|reytinq\w*|рейтинг\w*|score|bal\w*|балл\w*|оценк\w*) ~u', $this->q)) {
            $r = (clone $query)->whereNotNull('rating_tenths')->selectRaw('avg(rating_tenths) as a, min(rating_tenths) as lo, max(rating_tenths) as hi, count(*) as c')->first();
            if ($r && (int) $r->c > 0) {
                $avg = rtrim(rtrim(number_format($r->a / 10, 2, '.', ''), '0'), '.');
                $a['text'][] = $this->t('Average rating').': '.$avg.' / 5 ('.$this->t('lowest').' '.number_format($r->lo / 10, 1).', '.$this->t('highest').' '.number_format($r->hi / 10, 1).'; '.$this->t('rated').': '.$r->c.').';
                $a['facts'][] = [$this->t('Average rating'), $avg];
            }
        }
        // "Total VAT on invoices", "ƏDV məbləği", "сумма НДС": the tax of the same records, in each currency.
        if (in_array($entity, ['invoice', 'order'], true) && preg_match('~ (?:vat|tax\w*|edv|vergi\w*|ндс|налог\w*) ~u', $this->q)) {
            $tax = (clone $priced)->selectRaw('currency, sum(tax_cents) as t')->groupBy('currency')->get();
            $taxText = $tax->count() ? $tax->map(fn ($r) => Money::format((int) $r->t, (string) $r->currency))->implode(' + ') : Money::format(0, 'AZN');
            $a['text'][] = $this->t('VAT').': '.$taxText;
            $a['facts'][] = [$this->t('VAT'), $taxText];
        }
        if ($amount !== null) {
            $sums = (clone $priced)->whereNotNull($amount)->selectRaw('currency, sum('.$amount.') as s, count(*) as c')->groupBy('currency')->get();
            if ($sums->count()) {
                $a['text'][] = $this->t($entity === 'contract' ? 'Total ceiling' : 'Total').': '.$sums->map(fn ($r) => Money::format((int) $r->s, (string) $r->currency))->implode(' + ');
                if ($entity === 'contract') {
                    $rel = (clone $priced)->selectRaw('currency, sum(released_cents) as r, sum(ceiling_cents) as c')->groupBy('currency')->get();
                    $a['text'][] = $this->t('Released so far').': '.$rel->map(fn ($r) => Money::format((int) $r->r, (string) $r->currency))->implode(' + ');
                    // What can still be ordered is on active contracts only: an expired or terminated one takes no more orders.
                    $live = (clone $priced)->where('status', 'active')->selectRaw('currency, sum(released_cents) as r, sum(ceiling_cents) as c, count(*) as n')->groupBy('currency')->get();
                    $allLive = (int) $live->sum('n') === (int) (clone $priced)->count();
                    $a['text'][] = $this->t($allLive ? 'Still free' : 'Still free on active contracts').': '.($live->count() ? $live->map(fn ($r) => Money::format(max(0, (int) $r->c - (int) $r->r), (string) $r->currency))->implode(' + ') : Money::format(0, 'AZN'));
                }
                if ($want['avg'] || $want['sum']) {
                    $a['text'][] = $this->t('Average').': '.$sums->map(fn ($r) => Money::format((int) round((int) $r->s / max(1, (int) $r->c)), (string) $r->currency))->implode(' + ');
                }
            } elseif ($entity === 'quote' && $n) {
                $a['text'][] = $this->t('The prices of a sealed request open when quoting closes.');
            }
            // "How much of that has been paid / invoiced?" on orders: the invoices of exactly these orders.
            if ($entity === 'order' && preg_match('~ (?:paid|pay\w*|odenil\w*|odenmis|odenen|odeni\w*|оплач\w*|оплат\w*|invoiced|faktur\w*|qaime\w*|сч[её]т\w*|инвойс\w*) ~u', $this->q)) {
                $inv = Invoice::query()->whereIn('purchase_order_id', (clone $query)->select('purchase_orders.id'))->where('status', '!=', 'rejected');
                $paid = (clone $inv)->where('status', 'paid')->selectRaw('currency, sum(total_cents) as s, count(*) as c')->groupBy('currency')->get();
                $open = (clone $inv)->whereIn('status', ['submitted', 'matched', 'disputed', 'approved'])->selectRaw('currency, sum(total_cents) as s, count(*) as c')->groupBy('currency')->get();
                $a['text'][] = $this->t('Paid (invoices of these orders)').': '.($paid->count() ? $paid->map(fn ($r) => Money::format((int) $r->s, (string) $r->currency))->implode(' + ').' ('.$this->t(':n invoices', [':n' => (int) $paid->sum('c')]).')' : Money::format(0, 'AZN'));
                $a['facts'][] = [$this->t('Paid'), $paid->count() ? $paid->map(fn ($r) => Money::format((int) $r->s, (string) $r->currency))->implode(' + ') : Money::format(0, 'AZN')];
                if ($open->count()) {
                    $a['text'][] = $this->t('Invoiced, not paid yet').': '.$open->map(fn ($r) => Money::format((int) $r->s, (string) $r->currency))->implode(' + ').' ('.$this->t(':n invoices', [':n' => (int) $open->sum('c')]).')';
                }
                $none = (clone $query)->whereDoesntHave('invoices', fn ($i) => $i->where('status', '!=', 'rejected'))->count();
                if ($none) {
                    $a['text'][] = $this->t('Orders with no invoice yet').': '.$none;
                }
            }
            foreach (['max' => ['desc', 'Biggest'], 'min' => ['asc', 'Smallest']] as $k => [$dir, $name]) {
                if (! $want[$k]) {
                    continue;
                }
                $top = (clone $priced)->whereNotNull($amount)->orderBy($amount, $dir)->first();
                if ($top) {
                    $who = $sid($top) && $user->isSourcing() ? Supplier::find($sid($top))?->name : null;
                    $num = $entity === 'quote' ? ($top->rfq?->number ?? '') : (string) $top->number;
                    $a['text'][] = $this->t($name).': '.trim($num.' - '.Money::format((int) $top->{$amount}, (string) $top->currency).($who ? ' - '.$who : ''), ' -');
                    // The one record picked is what "who supplied it?", "when was it paid?" ask about next.
                    $entity !== 'quote' && ! ($want['max'] && $want['min']) && $a['ctx']['record'] = (string) $top->number;
                    if ($show && Route::has($show) && $entity !== 'quote') {
                        $a['links'][] = [(string) $top->number, route($show, ['number' => $top->number])];
                    }
                }
            }
        }
        // The gap between the biggest and the smallest ("ən ucuz və ən bahalı arasında fərq").
        if ($amount !== null && (($want['max'] && $want['min']) || preg_match('~ (?:difference|gap|spread|ferq\w*|разниц\w*|разброс\w*) ~u', $this->q) || (preg_match('~ arasinda ~u', $this->q) && ! str_starts_with((string) ($args['period'] ?? ''), 'd:'))) && ($n > 1)) {
            $hi = (clone $priced)->whereNotNull($amount)->max($amount);
            $lo = (clone $priced)->whereNotNull($amount)->min($amount);
            $cur = (string) ((clone $priced)->value('currency') ?? 'AZN');
            if ($hi !== null && $lo !== null) {
                $a['text'][] = $this->t('Difference').': '.Money::format((int) $hi - (int) $lo, $cur);
            }
        }
        // Days: of delivery in quotes (average, fastest), between two events (placed → delivered, sent → delivered, issued → paid).
        if (preg_match('~ (?:days?|gun\w*|дн\w*|ден\w*|lead time|how long|how fast|ne qeder vaxt|сколько времени|как быстро|muddet\w*|срок\w*) ~u', $this->q)) {
            foreach ($this->durations($entity, $query, $want) as $line) {
                $a['text'][] = $line;
            }
        }
        // By status: asked for, or a count with no status named.
        if ($args['by'] || (! $args['statuses'] && ! $args['groups'] && $want['count'] && ! $args['exclude'])) {
            $rows = (clone $query)->reorder()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status')->sortDesc();
            // A status asked about ("won, and how many not") is said even when none has it.
            foreach ($args['asked'] ?? [] as $k) {
                $rows[$k] ??= 0;
            }
            if ($rows->count() > 1 || ($args['asked'] ?? [])) {
                $a['points'][] = $this->t('By status').':';
                foreach ($rows as $key => $c) {
                    $a['points'][] = $this->t($model::STATUSES[$key] ?? (string) $key).': '.$c;
                }
            }
        }
        // "Which ends first", "closes last": by the date that matters for this kind of record.
        // A date the question names ("paid last", "delivered first") is the one to order by.
        $when = ($args['dated'] ?? false) && ($args['date'] ?? null) ? $args['date'] : (self::WHEN[$entity] ?? 'created_at');
        // "the latest order", "последний заказ", "ən son sifariş" with no event named: the newest one made, not the one due last.
        $event = (bool) preg_match('~ (?:end\w*|expir\w*|clos\w*|due|deadline|deliver\w*|arriv\w*|need\w*|bit\w*|qurtar\w*|bagla\w*|catdir\w*|catacaq|gel\w*|lazim\w*|son tarix\w*|истека\w*|заканчива\w*|закрыва\w*|достав\w*|прибыва\w*|срок\w*|нужн\w*|оплат\w*|odeni\w*|paid|pay\w*|overdue|late|delayed|wait\w*|longest|gecik\w*|gozle\w*|просроч\w*|опазд\w*|жд[её]т|ждут|дольше|quvvede\w*|действу\w*|in force|lasts?|runs) ~u', $this->q);
        if ($sort && $sort[0] === 'date' && ! ($args['dated'] ?? false) && ! $event) {
            $when = 'created_at';
        }
        // "closed but not awarded" → "which has waited the longest?": the award date no record of these has; the date of the
        // kind (the deadline) orders them.
        if ($sort && $sort[0] === 'date' && $when !== 'created_at' && ! (clone $query)->whereNotNull($when)->exists()) {
            $when = self::WHEN[$entity] ?? 'created_at';
        }
        if ($sort && $sort[0] === 'date') {
            $dated = (clone $query)->whereNotNull($when);
            // "which contract ends first", "the next deadline": the next one still ahead, when there is one; a date gone by
            // is not "first to end".
            if ($sort[1] === 'asc' && $when !== 'created_at' && $args['period'] === null && ! $args['statuses'] && (clone $dated)->where($when, '>=', \App\Support\UserTime::now()->startOfDay())->exists()) {
                $dated->where($when, '>=', \App\Support\UserTime::now()->startOfDay());
                $entity === 'contract' && (clone $dated)->where('status', 'active')->exists() && $dated->where('status', 'active');
            }
            $top = $dated->orderBy($when, $sort[1])->first();
            if ($top) {
                $entity !== 'quote' && $entity !== 'supplier' && $a['ctx']['record'] = (string) $top->number;
                $who = $sid($top) && ($user->isSourcing() || $user->supplier_id === $sid($top)) ? Supplier::find($sid($top))?->name : null;
                $a['text'][] = $this->t($sort[1] === 'asc' ? 'Earliest' : 'Latest').' ('.$this->t($this->dateLabel($when)).'): '.implode(' - ', array_filter([
                    match ($entity) { 'supplier' => $top->name, 'quote' => $top->rfq?->number, default => $top->number }, \App\Support\UserTime::read($top->{$when})->format('d.m.Y'),
                    $amount !== null && $top->{$amount} !== null ? Money::format((int) $top->{$amount}, (string) $top->currency) : null, $who,
                ]));
                // "which is the most overdue, and by how many days?": the days, counted from today.
                preg_match(self::DAYS, $this->q) && ($days = $this->daysSaid($entity, $top, $when)) && $a['text'][] = $top->number.': '.$days;
            }
        }
        // The records themselves: asked for, or few.
        if ($entity === 'supplier' && $n > 0 && (($args['list'] ?? false) || $n <= 15)) {
            $a['table'] = ['head' => [$this->t('Supplier'), $this->t('City'), $this->t('Status'), $this->t('Rating')], 'num' => [3], 'rows' => []];
            $byRating = ($args['sort'][0] ?? null) === 'rating';
            if ($byRating && ($best = (clone $query)->whereNotNull('rating_tenths')->orderBy('rating_tenths', $args['sort'][1])->first())) {
                $same = (clone $query)->where('rating_tenths', $best->rating_tenths)->count();
                $a['text'][] = $this->t($args['sort'][1] === 'desc' ? 'Highest rating' : 'Lowest rating').': '.number_format($best->rating_tenths / 10, 1).' - '
                    .($same > 1 ? (clone $query)->where('rating_tenths', $best->rating_tenths)->orderBy('name')->pluck('name')->implode(', ') : $best->name).'.';
            }
            foreach ((clone $query)->when($byRating, fn ($w) => $w->orderByRaw('rating_tenths is null')->orderBy('rating_tenths', $args['sort'][1]))->orderBy('name')->limit(30)->get() as $r) {
                $a['table']['rows'][] = [Route::has('suppliers.show') ? [(string) $r->name, route('suppliers.show', $r)] : (string) $r->name, (string) ($r->city ?? '-'), $this->t(Supplier::STATUSES[$r->status] ?? (string) $r->status), $r->rating_tenths !== null ? number_format($r->rating_tenths / 10, 1) : '-'];
            }
        }
        // Quotes: the request each is for, the supplier, the price where this person may see it (never a price of a sealed
        // request still open to a buyer).
        if ($entity === 'quote' && $n > 0 && (($args['list'] ?? false) || $n <= 8)) {
            $supplierSide = in_array($user->role, ['supplier', 'supplier_worker'], true);
            $rows = (clone $query)->with(['rfq:id,number,sealed,status', 'supplier:id,name'])
                ->when($sort && $sort[0] === 'amount', fn ($w) => $w->orderBy('total_cents', $sort[1]))->when(! ($sort && $sort[0] === 'amount'), fn ($w) => $w->latest('id'))->limit(10)->get();
            $a['table'] = ['head' => [$this->t('Request'), $this->t('Supplier'), $this->t('Status'), $this->t('Delivery days'), $this->t('Amount')], 'num' => [3, 4], 'rows' => []];
            foreach ($rows as $r) {
                $hidden = ! $supplierSide && $r->rfq && $r->rfq->sealed && $r->rfq->status === 'open';
                $number = (string) ($r->rfq->number ?? '-');
                $a['table']['rows'][] = [
                    $r->rfq && Route::has('rfqs.show') ? [$number, route('rfqs.show', ['number' => $number])] : $number,
                    (string) ($r->supplier->name ?? '-'),
                    $this->t(Quote::STATUSES[$r->status] ?? (string) $r->status),
                    $r->delivery_days !== null ? (string) $r->delivery_days : '-',
                    $hidden ? $this->t('hidden until quoting closes') : Money::format((int) $r->total_cents, (string) $r->currency),
                ];
            }
            if ($n > 10) {
                $a['text'][] = $this->t('The first :n are shown.', [':n' => 10]);
            }
        }
        // "The most used contract": the share of its ceiling released, the record with the highest (or lowest) first.
        $byUse = $entity === 'contract' && ($sort[0] ?? null) === 'used';
        if ($byUse && ($top = (clone $query)->where('ceiling_cents', '>', 0)->orderByRaw('released_cents * 1.0 / ceiling_cents '.($sort[1] === 'asc' ? 'asc' : 'desc'))->first())) {
            $pct = (int) floor($top->released_cents * 100 / $top->ceiling_cents);
            $same = (clone $query)->where('ceiling_cents', '>', 0)->whereRaw('released_cents * 100 / ceiling_cents = ?', [$pct])->count();
            $same > 1 && $a['text'][] = $this->t(':n of them are used to the same share: :p%.', [':n' => $same, ':p' => $pct]);
            $same <= 1 && $a['text'][] = $this->t($sort[1] === 'asc' ? 'Least used' : 'Most used').': '.$top->number.' - '.(int) floor($top->released_cents * 100 / $top->ceiling_cents).'% ('
                .Money::format((int) $top->released_cents, (string) $top->currency).' / '.Money::format((int) $top->ceiling_cents, (string) $top->currency).')'
                .($sid($top) ? ' - '.Supplier::find($sid($top))?->name : '').'.';
        }
        if ($n > 0 && (($args['list'] ?? false) || $n <= 8 || $byUse) && $entity !== 'quote' && $entity !== 'supplier') {
            $rows = (clone $query)->when($byUse, fn ($w) => $w->orderByRaw('released_cents * 1.0 / nullif(ceiling_cents, 0) '.($sort[1] === 'asc' ? 'asc' : 'desc')))
                ->when($sort && ! $byUse, fn ($w) => $sort[0] === 'date' ? $w->orderBy($when, $sort[1]) : ($amount ? $w->orderBy($amount, $sort[1]) : $w))
                ->when(! $sort, fn ($w) => $w->latest('id'))->limit(10)->get();
            $sourcing = $user->isSourcing();
            $a['table'] = ['head' => array_values(array_filter([$this->t($label), $sourcing && ! in_array($entity, ['requisition', 'rfq'], true) ? $this->t('Supplier') : null, $this->t('Status'), $this->t($this->dateLabel($when)), $amount ? $this->t('Amount') : null])), 'num' => [], 'rows' => []];
            foreach ($rows as $r) {
                $a['table']['rows'][] = array_values(array_filter([
                    $show && Route::has($show) ? [$r->number, route($show, ['number' => $r->number])] : $r->number,
                    $sourcing && ! in_array($entity, ['requisition', 'rfq'], true) ? (string) ($sid($r) ? Supplier::find($sid($r))?->name : '-') : null,
                    $this->t($model::STATUSES[$r->status] ?? (string) $r->status),
                    $r->{$when} ? \App\Support\UserTime::read($r->{$when})->format('d.m.Y') : '-',
                    $amount ? ($r->{$amount} !== null ? Money::format((int) $r->{$amount}, (string) $r->currency) : '-') : null,
                ], fn ($c) => $c !== null));
            }
            if ($n > 10) {
                $a['text'][] = $this->t('The first :n are shown.', [':n' => 10]);
            }
            // A list asked for: its records are the first links, as on the list itself.
            if (($args['list'] ?? false) && $show && Route::has($show)) {
                foreach ($rows->take(5) as $r) {
                    $a['links'][] = [(string) $r->number, route($show, ['number' => $r->number])];
                }
            }
        }
        // One record counted: "when is it due?", "who supplied it?" ask about it.
        if ($n === 1 && ! isset($a['ctx']['record']) && count((array) ($a['table']['rows'] ?? [])) === 1 && $entity !== 'quote' && $entity !== 'supplier') {
            $cell = $a['table']['rows'][0][0] ?? null;
            $a['ctx']['record'] = is_array($cell) ? (string) ($cell[0] ?? '') : (string) $cell;
        }
        // The kind says what was asked: records, a number, or figures.
        $measured = $want['sum'] || $want['avg'] || $want['max'] || $want['min'] || $want['days'] || $args['by'] || $sort;
        if (! $measured) {
            $a['kind'] = ($args['list'] ?? false) ? 'list' : ($want['count'] ? 'count' : 'data');
        }
        if ($list && Route::has($list)) {
            $a['links'][] = [$this->t('Open the list'), route($list, count($args['statuses']) === 1 ? ['status' => $args['statuses'][0]] : [])];
        }
        if ($this->notCancelled) {
            $a['text'][] = $this->t('Marketplace orders that were not cancelled.');
            $a['ctx']['args']['money'] = true;
        }
        if ($this->overDays > 0 && array_intersect($args['groups'], ['overdue', 'late', 'unpaid'])) {
            $a['text'][] = $this->t('Only those more than :n days past their date.', [':n' => $this->overDays]);
        }
        if ($this->notDraft) {
            $a['text'][] = $this->t('Orders that are not drafts or cancelled, as on Spend & budgets.');
            $a['ctx']['args']['money'] = true;
        }
        $a['text'][] = $this->t('Figures for the records you can see.');

        return $a;
    }

    /** Figures of one record: days to or past its date, its quotes, what is left of it. */
    /** "by how many days?": the days from today to the date a record falls due by, or since it passed; null for other dates. */
    private function daysSaid(string $entity, $rec, string $col): ?string
    {
        if (! in_array($col, ['expected_at', 'due_on', 'deadline_at', 'ends_on', 'needed_by', 'valid_until'], true) || ! $rec->{$col}) {
            return null;
        }
        $date = \App\Support\UserTime::read($rec->{$col});
        $days = \App\Support\UserTime::daysFromToday($rec->{$col});
        $open = match ($entity) {
            'order' => in_array($rec->status, ['draft', 'issued', 'acknowledged', 'in_transit'], true),
            'invoice' => in_array($rec->status, ['submitted', 'matched', 'disputed', 'approved'], true),
            default => true,
        };
        $d = $date->format('d.m.Y');

        return match (true) {
            $days > 0 => $this->t(':n days left, until :date.', [':n' => $days, ':date' => $d]),
            $days === 0 => $this->t('Today is the day: :date.', [':date' => $d]),
            $open => $this->t(':n days late: the date was :date.', [':n' => -$days, ':date' => $d]),
            default => $this->t(':n days ago: the date was :date.', [':n' => -$days, ':date' => $d]),
        };
    }

    private function ofRecord(User $user, string $number, string $q, array $want): ?array
    {
        $kind = match (true) {
            str_starts_with($number, 'RFQ') => 'rfq',
            str_starts_with($number, 'PO') => 'order',
            str_starts_with($number, 'INV') => 'invoice',
            str_starts_with($number, 'CT') => 'contract',
            str_starts_with($number, 'MO') => 'market',
            str_starts_with($number, 'REQ') || str_starts_with($number, 'PR') => 'requisition',
            default => null,
        };
        if ($kind === null) {
            return null;
        }
        [$model, $module, $label, , $amount, $show] = self::ENTITIES[$kind];
        if (! $user->allowed($module) || ! ($r = $model::visibleTo($user)->where('number', $number)->first())) {
            return null;
        }
        $quotesAsked = $kind === 'rfq' && preg_match('~ (?:quot\w*|offer\w*|bid\w*|teklif\w*|предлож\w*|котиров\w*|kotirov\w*|best price|lowest price|cheapest|dearest|en ucuz\w*|en bahali\w*|en yaxsi qiymet\w*|лучш\w* цен\w*|самая низкая|дешевле всех|самая высокая) ~u', $q);
        // "Which supplier has not answered yet?": the invited suppliers without a quote, by name.
        $silent = $kind === 'rfq' && preg_match('~ (?:not (?:yet )?(?:quoted|responded|answered)|(?:hasn t|haven t|has not|have not) (?:yet )?(?:quoted|responded|answered)|cavab vermeyib|cavab vermeyen|teklif vermeyib|teklif vermeyen|не ответил\w*|не подал\w*|не прислал\w*) ~u', $q);
        $quotesAsked = $quotesAsked || $silent;
        $saveAsked = (bool) preg_match('~ (?:sav\w*|qenaet\w*|эконом\w*|сэконом\w*) ~u', $q);
        $leftAsked = $kind === 'contract' && preg_match('~ (?:remain\w*|left|free|still|used|released|spent|qalib|qaliq\w*|qalan|istifade\w*|xerclen\w*|buraxil\w*|остал\w*|остат\w*|можно выбрать|ещ[её] можно|свободн\w*|использ\w*|выбран\w*|израсход\w*) ~u', $q) && ! $want['days'];
        if (! $want['days'] && ! $quotesAsked && ! $saveAsked && ! $leftAsked && ! ($want['avg'] && $kind === 'rfq')) {
            return null;
        }
        // "Compare the quotes": the quotes side by side are AskData's table.
        if ($quotesAsked && ! $silent && ! $want['avg'] && ! $want['count'] && ! $saveAsked && preg_match('~ (?:compar\w*|muqayise\w*|сравн\w*|side by side|list|show|goster\w*|покажи) ~u', $q)) {
            return null;
        }
        $a = $this->blank($kind, ['entity' => $kind, 'number' => $number], $number.' - '.$this->t($label));
        $a['ctx']['record'] = $number;
        $a['topic'] = 'stats:'.$kind;
        if ($want['days'] && ! $quotesAsked) {
            $date = match ($kind) {
                'rfq' => $r->deadline_at,
                'order' => $r->expected_at,
                'invoice' => $r->due_on,
                'contract' => $r->ends_on,
                'requisition' => $r->needed_by,
                default => null,
            };
            if (! $date) {
                return null;
            }
            $col = ['rfq' => 'Deadline', 'order' => 'Expected delivery', 'invoice' => 'Due date', 'contract' => 'End date', 'requisition' => 'Needed by'][$kind];
            $days = \App\Support\UserTime::daysFromToday($date);
            $open = match ($kind) {
                'order' => in_array($r->status, ['draft', 'issued', 'acknowledged', 'in_transit'], true),
                'invoice' => in_array($r->status, ['submitted', 'matched', 'disputed', 'approved'], true),
                default => true,
            };
            $d = \App\Support\UserTime::read($date)->format('d.m.Y');
            $a['text'][] = $this->t($col).': '.$d.'. '.match (true) {
                $days > 0 => $this->t(':n days left, until :date.', [':n' => $days, ':date' => $d]),
                $days === 0 => $this->t('Today is the day: :date.', [':date' => $d]),
                $open => $this->t(':n days late: the date was :date.', [':n' => -$days, ':date' => $d]),
                default => $this->t(':n days ago: the date was :date.', [':n' => -$days, ':date' => $d]),
            };
            $a['text'][] = $this->t('Status').': '.$this->t($model::STATUSES[$r->status] ?? $r->status).'.';
            $a['facts'][] = [$this->t($col), $d];
        }
        if ($kind === 'invoice' || $kind === 'order' || $kind === 'market') {
            $a['text'][] = $this->t('Amount').': '.Money::format((int) $r->total_cents, (string) $r->currency).'.';
        }
        if ($leftAsked || ($kind === 'contract' && ($want['sum'] || $want['days']))) {
            if ($r->ceiling_cents !== null) {
                $a['text'][] = $this->t('Ceiling').': '.Money::format((int) $r->ceiling_cents, (string) $r->currency).'. '.$this->t('Released').': '.Money::format((int) $r->released_cents, (string) $r->currency).'. '.$this->t('Still free').': '.Money::format((int) $r->remainingCents(), (string) $r->currency).'.';
            }
        }
        if ($kind === 'rfq' && ($quotesAsked || $saveAsked || $want['avg'])) {
            $live = $r->quotes()->whereIn('status', ['submitted', 'won', 'lost']);
            $sealed = $r->sealed && $r->status === 'open';
            $mineOnly = in_array($user->role, ['supplier', 'supplier_worker'], true);
            if ($mineOnly) {
                // A supplier sees its own quote; how many others quoted, and at what price, is not theirs to see.
                return null;
            }
            $count = (clone $live)->count();
            $invited = $r->invitations()->count();
            $a['text'][] = $this->t('Quotes received: :n', [':n' => $count]);
            if ($invited) {
                $quoted = (clone $live)->whereIn('supplier_id', $r->invitations()->pluck('supplier_id'))->distinct()->count('supplier_id');
                $a['text'][] = $this->t('Suppliers invited: :n', [':n' => $invited]);
                $a['text'][] = $this->t('Invited, no quote yet: :n', [':n' => max(0, $invited - $quoted)]);
                $quotedIds = (clone $live)->pluck('supplier_id')->all();
                $names = Supplier::whereIn('id', $r->invitations()->pluck('supplier_id'))->whereNotIn('id', $quotedIds)->orderBy('name')->pluck('name')->all();
                if ($names && ($silent || $invited - $quoted <= 5)) {
                    $a['points'] = array_merge($a['points'], $names);
                }
            }
            if ($sealed) {
                $a['text'][] = $this->t('The prices of a sealed request open when quoting closes.');
            } elseif ($count) {
                $rows = (clone $live)->get(['total_cents', 'currency', 'status', 'supplier_id']);
                $cur = (string) $rows->first()->currency;
                $name = fn ($quote) => Supplier::find($quote->supplier_id)?->name;
                $low = $rows->sortBy('total_cents')->first();
                $high = $rows->sortByDesc('total_cents')->first();
                $a['text'][] = $this->t('Average').': '.Money::format((int) round((int) $rows->sum('total_cents') / $rows->count()), $cur).'.';
                $a['text'][] = $this->t('Smallest').': '.Money::format((int) $low->total_cents, $cur).' - '.$name($low).'.';
                $a['text'][] = $this->t('Biggest').': '.Money::format((int) $high->total_cents, $cur).' - '.$name($high).'.';
                $won = $rows->firstWhere('status', 'won');
                if ($r->budget_cents !== null) {
                    $a['text'][] = $this->t('Budget').': '.Money::format((int) $r->budget_cents, (string) $r->currency).'.';
                }
                if ($won && $r->budget_cents !== null) {
                    $diff = (int) $r->budget_cents - (int) $won->total_cents;
                    $a['text'][] = $this->t('Winning quote').': '.Money::format((int) $won->total_cents, (string) $won->currency).'. '.$this->t($diff >= 0 ? 'Saved against the budget' : 'Over the budget').': '.Money::format(abs($diff), (string) $won->currency).'.';
                }
            }
        }
        if ($show && Route::has($show)) {
            $a['links'][] = [$number, route($show, ['number' => $number])];
        }

        return $a;
    }

    /** Figures of the products of a store, for its seller (and an admin, for a product named). */
    private function store(User $user, string $q, array $want, bool $howMany, bool $after = false): ?array
    {
        // The store itself: its stall, market, city, phone ("bizim mağazanın yeri hansı stenddir?").
        if (in_array($user->role, ['seller', 'market_worker'], true) && $user->store_id && preg_match('~ (?:store|shop|magaza\w*|магазин\w*|точк\w*) ~u', $q)
            && preg_match('~ (?:stall|stand|stend\w*|yeri|yer|location|where|harda|harada|hansi|market|bazar\w*|рын\w*|ряд\w*|место|city|seher\w*|город\w*|address|unvan\w*|адрес\w*|phone|telefon\w*|телефон\w*|number|nomre\w*|номер\w*) ~u', $q)
            && ! preg_match('~ (?:order\w*|sifaris\w*|заказ\w*|product\w*|mehsul\w*|товар\w*|sku|artikul\w*|артикул\w*|price\w*|qiymet\w*|цен\w*) ~u', $q)) {
            $store = \App\Models\Store::with('market')->find($user->store_id);
            if ($store) {
                $a = $this->blank('store', ['entity' => 'store'], (string) $store->name);
                $a['facts'][] = [$this->t('Stall'), (string) ($store->stall ?: '-')];
                $a['facts'][] = [$this->t('Market'), (string) ($store->market?->name ?? '-')];
                $a['facts'][] = [$this->t('City'), (string) ($store->market?->city ?? '-')];
                $a['facts'][] = [$this->t('Address'), (string) ($store->market?->address ?? '-')];
                if ($store->phone) {
                    $a['facts'][] = [$this->t('Phone'), (string) $store->phone];
                }
                foreach ($a['facts'] as [$k, $v]) {
                    $a['text'][] = $k.': '.$v;
                }

                return $a;
            }
        }
        // "bəs Enterprise firewall appliance-dan?" after a product's stock: the product named is enough.
        $byName = $after && in_array($user->role, ['seller', 'admin'], true) && count(explode(' ', trim($q))) <= 10;
        $afterReserved = $after && ($this->beforeArgs['mode'] ?? null) === 'reserved' && preg_match('~ (?:each|every|per|units?|how many|her bir|her|nece|eded|сколько|каждо\w*|штук\w*|единиц\w*) ~u', $q);
        // "Сколько товаров я продал?", "neçə məhsul satılıb?", "how many units did my store sell this year?": the units on the
        // store's marketplace orders that were not cancelled, per product. Rankings ("best sellers") stay AskRank's.
        if ($user->role === 'seller' && $user->store_id !== null && preg_match('~ (?:sold|did (?:\w+ ){1,2}sell|have (?:\w+ )?sold|satilib|satilmis\w*|satmis\w*|satdi\w*|satdig\w*|продал\w*|продан\w*|продано|продаж\w*) ~u', $q)
            && ! preg_match('~ (?:best|top|most|least|worst|en cox|en az|лучш\w*|худш\w*|больше всего|меньше всего|чаще|реже|on sale|в продаже|satisda) ~u', $q)
            // "which products have not sold?" (unsold stock) and "how much have I sold?" (the money) are other answers.
            && ! preg_match('~ (?:not|n t|never|unsold|no|не|ни|непрода\w*|satilma\w*|satmamis\w*|satilmay\w*) ~u', $q)
            && ! (preg_match('~ (?:how much|ne qeder|на какую сумму|сколько денег|revenue|amount|value|worth|mebleg\w*|gelir\w*|qazan\w*|выручк\w*|сумм\w*|заработ\w*) ~u', $q)
                && ! preg_match('~ (?:units?|items?|products?|pcs|eded|mehsul\w*|товар\w*|штук\w*|единиц\w*) ~u', $q))
            && preg_match('~ (?:how many|how much|nece|ne qeder|сколько|units?|items?|products?|goods|mehsul\w*|mal\w*|eded|товар\w*|штук\w*|единиц\w*) ~u', $q)) {
            [$key] = $this->period('market', $q, []);
            [$from, $to] = $key !== null ? $this->range($key) : [null, null];
            $orders = \App\Models\MarketOrder::query()->where('store_id', $user->store_id)->where('status', '!=', 'cancelled')->when($from, fn ($w) => $w->whereBetween('created_at', [$from, $to]));
            $items = \App\Models\MarketOrderItem::query()->whereIn('market_order_id', (clone $orders)->select('id'))->get();
            $a = $this->blank('product', ['entity' => 'product', 'mode' => 'sold', 'period' => $key], $this->t('Units sold'));
            $byProduct = $items->groupBy(fn ($i) => $i->name.'|'.$i->unit)->map(fn ($g) => [(int) $g->sum('quantity_milli'), (int) $g->sum('total_cents')])->sortByDesc(fn ($r) => $r[0]);
            $units = (int) $items->sum('quantity_milli');
            $a['text'][] = $this->t('Units sold').': '.rtrim(rtrim(number_format($units / 1000, 3, '.', ''), '0'), '.').' ('.$this->t('products').': '.$byProduct->count().', '.$this->t('orders').': '.(clone $orders)->count().').';
            $a['facts'][] = [$this->t('Units sold'), rtrim(rtrim(number_format($units / 1000, 3, '.', ''), '0'), '.')];
            if ($from) {
                $a['text'][] = $this->t('Period').': '.$from->format('d.m.Y').' - '.$to->format('d.m.Y').'.';
            }
            foreach ($byProduct as $k => [$q3, $c]) {
                [$name, $unit] = explode('|', (string) $k, 2);
                $a['points'][] = $name.': '.rtrim(rtrim(number_format($q3 / 1000, 3, '.', ''), '0'), '.').' '.$unit.' - '.Money::format($c, 'AZN');
            }
            $a['text'][] = $this->t('Marketplace orders that were not cancelled.');

            return $a;
        }
        // "сколько складов у магазина?", "neçə anbarımız var?": the warehouses themselves, not what is in them.
        if (preg_match('~ (?:складов|склады|warehouses|anbarlar\w*|nece anbar(?:i|imiz|im|in|iniz)?(?: var\w*)?) ~u', $q.' ') && ! preg_match('~ (?:stock|mal|mehsul\w*|товар\w*|остат\w*|qaliq\w*|ehtiyat\w*) ~u', $q)) {
            return null;
        }
        if (! $byName && ! $afterReserved && ! ($after && count(explode(' ', trim($q))) <= 8 && ($want['max'] || $want['min'])) && ! preg_match('~ (?:product\w*|item\w*|goods|mehsul\w*|mal|mallar\w*|товар\w*|stock|stok\w*|anbar\w*|склад\w*|остат\w*|on hand|qaliq\w*|eded|reserv\w*|rezerv\w*|резерв\w*|зарезерв\w*|units|штук\w*|единиц\w*|lead time|price\w*|priced|cost\w*|qiymet\w*|neceye|neceyedir|цен\w*|стоит|стоят|стоимост\w*|почем|sku|artikul\w*|артикул\w*) ~u', $q)
            || preg_match('~ (?:order\w*|sifaris\w*|заказ\w*|sold|satil\w*|продан\w*|продаж\w*|best|top|en cox|лучш\w*) ~u', (string) preg_replace('~ (?:в продаже|на продажу|on sale|for sale|satisda|satisa cixar\w*|satilir|satiriq|satiram|продаются|продается|продаём|продаем|are sold|do (?:we|i) sell|(?:we|i) sell) ~u', ' ', $q))) {
            return null;
        }
        $seller = $user->role === 'seller' && $user->store_id !== null;
        // A buyer in the marketplace (a market worker, a buyer): what the shop shows of a product named - in stock per
        // seller, the price, the delivery days.
        if (! $seller && $user->role !== 'admin' && $user->allowed('marketplace') && ($product = self::shopProductNamed($q))) {
            return $this->shopProduct($product, $user->store_id ? (int) $user->store_id : null);
        }
        if (! $seller && $user->role !== 'admin') {
            return null;
        }
        $offers = \App\Models\Offer::query()->with('product:id,name,sku,unit')->when($seller, fn ($o) => $o->where('store_id', $user->store_id))->get();
        // The products with stock reserved, and how many units of each ("which products have stock reserved?", then
        // "how many units on each?").
        if ($seller && ($afterReserved || (preg_match('~ (?:reserv\w*|rezerv\w*|резерв\w*|зарезерв\w*|bron\w*|брон\w*) ~u', $q) && ! preg_match('~ (?:all|total|every|hamisi|butun|cemi|umumi\w*|всего|все\w*|по всем|итого|overall) ~u', $q)
            && preg_match('~ (?:which|what|list|show|hansi\w*|hansilar\w*|goster\w*|siyahi\w*|какие|какой|покажи|список|each|units|сколько|nece|how many) ~u', $q) && ! $this->namedOffer($offers, $q)))) {
            $levels = \App\Models\StockLevel::whereIn('offer_id', $offers->pluck('id'))->get()->groupBy('offer_id');
            $a = $this->blank('product', ['entity' => 'product', 'mode' => 'reserved'], $this->t('Products with stock reserved'));
            $a['table'] = ['head' => [$this->t('Product'), $this->t('Reserved'), $this->t('On hand'), $this->t('Free')], 'num' => [1, 2, 3], 'rows' => []];
            $total = 0;
            foreach ($offers->sortBy(fn ($o) => (string) $o->product?->name) as $o) {
                $res = (int) ($levels[$o->id] ?? collect())->sum('reserved_milli');
                if ($res <= 0) {
                    continue;
                }
                $on = (int) ($levels[$o->id] ?? collect())->sum('on_hand_milli');
                $total += $res;
                $a['table']['rows'][] = [(string) $o->product?->name, Money::qty($res), Money::qty($on), Money::qty(max(0, $on - $res))];
            }
            $a['text'][] = $a['table']['rows']
                ? $this->t('Products with stock reserved').': '.count($a['table']['rows']).'. '.$this->t('Reserved').': '.Money::qty($total).' '.$this->t('units in all').'.'
                : $this->t('No product has stock reserved right now.');
            foreach ($a['table']['rows'] as $row) {
                $a['text'][] = $row[0].' - '.$row[1];
            }
            if (! $a['table']['rows']) {
                $a['table'] = null;
            }

            return $a;
        }
        // A product named in the question: its stock and price.
        $named = $this->namedOffer($offers, $q);
        // "ən bahalı məhsulum hansıdır?" → "neçəsi qalıb?", "а сколько его осталось?": the product of the answer before.
        if (! $named && $after && ($this->beforeArgs['offer'] ?? null) && ! $want['max'] && ! $want['min']
            && preg_match('~ (?:how many|left|remain\w*|stock|in stock|nece\w*|qalib|qalan|qalir|ehtiyat\w*|stok\w*|сколько|остал\w*|остат\w*|на складе|reserv\w*|rezerv\w*|резерв\w*|price|qiymet\w*|цен\w*) ~u', $q)) {
            $named = $offers->firstWhere('id', (int) $this->beforeArgs['offer']);
        }
        if ($byName && ! $named && ! $want['max'] && ! $want['min'] && ! $afterReserved && ! preg_match('~ (?:product\w*|item\w*|goods|mehsul\w*|mal|mallar\w*|товар\w*|stock|stok\w*|reserv\w*|rezerv\w*|резерв\w*|price\w*|qiymet\w*|цен\w*) ~u', $q)) {
            return null;
        }
        if ($named) {
            $same = $offers->filter(fn ($o) => $o->product_id === $named->product_id);
            $levels = \App\Models\StockLevel::whereIn('offer_id', $same->pluck('id'))->get();
            $on = (int) $levels->sum('on_hand_milli');
            $res = (int) $levels->sum('reserved_milli');
            $a = $this->blank('product', ['entity' => 'product'], (string) $named->product->name);
            if (preg_match('~ (?:reserv\w*|rezerv\w*|резерв\w*|зарезерв\w*|bron\w*) ~u', $q) || ($this->beforeArgs['mode'] ?? null) === 'reserved' || ($this->beforeArgs['asked'] ?? null) === 'reserved') {
                $a['text'][] = $this->t('Reserved').': '.Money::qty($res).' '.$named->product->unit.'.';
                $a['facts'][] = [$this->t('Reserved'), Money::qty($res)];
                $a['ctx']['args']['asked'] = 'reserved';
            }
            $a['text'][] = $this->t('On hand').': '.Money::qty($on).' '.$named->product->unit.'. '.$this->t('Reserved').': '.Money::qty($res).'. '.$this->t('Free').': '.Money::qty(max(0, $on - $res)).'.';
            $a['text'][] = $this->t('Price').': '.Money::format((int) $named->price_cents, (string) $named->currency).'.';
            $a['text'][] = 'SKU: '.$named->product->sku.'.';
            if ($named->lead_days !== null) {
                $a['text'][] = rtrim($this->t('Lead time').': '.$named->lead_days.' '.$this->t('days'), '.').'.';
            }
            if ($named->moq_milli) {
                $a['text'][] = $this->t('Smallest order').': '.Money::qty((int) $named->moq_milli).' '.$named->product->unit.'.';
            }

            return $a;
        }
        // Units in stock over all products: on hand, reserved, free.
        if ($seller && preg_match('~ (?:reserv\w*|rezerv\w*|резерв\w*|зарезерв\w*|on hand|на руках|units|штук\w*|единиц\w*|eded|how many pieces|nece eded) ~u', $q)
            && preg_match('~ (?:all|total|every|hamisi|butun|cemi|umumi\w*|всего|все\w*|по всем|итого|overall) ~u', $q)) {
            $levels = \App\Models\StockLevel::where('store_id', $user->store_id)->get();
            $on = (int) $levels->sum('on_hand_milli');
            $res = (int) $levels->sum('reserved_milli');
            $a = $this->blank('product', ['entity' => 'product'], $this->t('Stock of all products'));
            $a['text'][] = $this->t('On hand').': '.Money::qty($on).'.';
            $a['text'][] = $this->t('Reserved').': '.Money::qty($res).'.';
            $a['text'][] = $this->t('Free').': '.Money::qty(max(0, $on - $res)).'.';

            return $a;
        }
        // Prices over all products: the average, how many above or below a price.
        if ($seller && preg_match('~ (?:price\w*|priced|qiymet\w*|цен\w*) ~u', $q)) {
            $prices = $offers->pluck('price_cents')->map(fn ($p) => (int) $p);
            if ($prices->isNotEmpty() && preg_match('~ (?:above|over|more than|higher than|yuxari|cox|больше|выше|дороже|свыше|below|under|less than|cheaper than|asagi|az|меньше|ниже|дешевле) (\d[\d ,]*(?:[.,]\d+)?) ~u', $q, $m)
                || preg_match('~ (\d[\d ,]*(?:[.,]\d+)?) (?:den|dan) (?:yuxari|cox|asagi|az)~u', $q, $m)) {
                $limit = (int) round(100 * (float) str_replace([' ', ','], '', $m[1]));
                $up = (bool) preg_match('~ (?:above|over|more than|higher than|yuxari|cox|больше|выше|дороже|свыше) ~u', $q);
                $n = $prices->filter(fn ($p) => $up ? $p > $limit : $p < $limit)->count();
                $a = $this->blank('product', ['entity' => 'product'], $this->t('Products on sale'));
                $a['text'][] = $this->t($up ? 'Priced above :p' : 'Priced below :p', [':p' => Money::format($limit, (string) ($offers->first()->currency ?? 'AZN'))]).': '.$n.' ('.$this->t('of :n in total', [':n' => $prices->count()]).').';

                return $a;
            }
            if ($want['avg'] && $prices->isNotEmpty()) {
                $a = $this->blank('product', ['entity' => 'product'], $this->t('Average price'));
                $a['text'][] = $this->t('Average price').': '.Money::format((int) round($prices->avg()), (string) ($offers->first()->currency ?? 'AZN')).' ('.$this->t('of :n in total', [':n' => $prices->count()]).').';

                return $a;
            }
        }
        if (! $seller) {
            return null;
        }
        $live = $offers->filter(fn ($o) => $o->status === 'active' && $o->stock_milli > 0);
        if ($want['max'] || $want['min']) {
            $pick = $want['max'] ? $offers->where('status', 'active')->sortByDesc('price_cents')->first() : $offers->where('status', 'active')->sortBy('price_cents')->first();
            if (! $pick) {
                return null;
            }
            // The dearest or cheapest product: all at that price named; the next question ("how many are left?") is about it.
            $same = $offers->where('status', 'active')->where('price_cents', $pick->price_cents);
            $a = $this->blank('product', ['entity' => 'product', 'offer' => $same->count() === 1 ? $pick->id : null], $this->t($want['max'] ? 'Most expensive' : 'Cheapest').': '.$same->map(fn ($o) => $o->product?->name)->implode(', '));
            $a['text'][] = $same->map(fn ($o) => $o->product?->name)->implode(', ').' - '.Money::format((int) $pick->price_cents, (string) $pick->currency).'.';

            return $a;
        }
        if (preg_match(self::LIST, $q) && ! $howMany && ! $want['count']) {
            $a = $this->blank('product', ['entity' => 'product'], $this->t('All products of the store'));
            $a['table'] = ['head' => [$this->t('Product'), $this->t('Price'), $this->t('On hand'), $this->t('Status')], 'num' => [1, 2], 'rows' => []];
            foreach ($offers->sortBy(fn ($o) => (string) $o->product?->name)->take(30) as $o) {
                $a['table']['rows'][] = [(string) $o->product?->name, Money::format((int) $o->price_cents, (string) $o->currency), Money::qty((int) $o->stock_milli), $this->t(ucfirst((string) $o->status))];
            }
            $a['text'][] = $this->t('All products of the store').': '.$offers->count().'. '.$this->t('Products on sale').': '.$live->count().'.';

            return $a;
        }
        if (! $howMany && ! $want['count']) {
            return null;
        }
        $a = $this->blank('product', ['entity' => 'product'], $this->t('Products on sale'));
        $a['text'][] = $this->t('Products on sale').': '.$live->count().' ('.$this->t('with stock').').';
        $a['text'][] = $this->t('All products of the store').': '.$offers->count().'.';

        return $a;
    }

    /** The open (or done) tasks of this person's store, as the Tasks page lists them: what to do, for which order. */
    private function tasks(User $user, string $q): array
    {
        $done = (bool) preg_match('~ (?:done|did|finished|completed|closed|bitmis|bitib|bitir\w*|bitird\w*|edilmis|etmis\w*|etdiy\w*|gorulmus\w*|gorulen\w*|gordu\w*|gorduy\w*|icra edil\w*|bitenler\w*|bitmisler\w*|tamamla\w*|yerine yetir\w*|выполн\w*|сделан\w*|сделал\w*|завершен\w*|завершил\w*|закрыл\w*|закрыт\w*) ~u', $q);
        // Delivering or picking named: those tasks only.
        $type = preg_match('~ (?:deliver\w*|catdir\w*|apar\w*|tehvil\w*|достав\w*|отвез\w*|отнест\w*|привез\w*) ~u', $q) ? 'deliver' : (preg_match('~ (?:pick\w*|pack\w*|collect\w*|yig\w*|qablasdir\w*|собра\w*|собир\w*|упаков\w*) ~u', $q) ? 'pick' : null);
        $tasks = \App\Models\WorkerTask::query()->where('store_id', $user->store_id)->where('status', $done ? 'done' : 'open')->when($type, fn ($w) => $w->where('type', $type))
            ->with('order:id,number,status,total_cents,currency,deliver_to')->orderBy($done ? 'done_at' : 'id', $done ? 'desc' : 'asc')->get();
        $a = $this->blank('task', ['entity' => 'task', 'done' => $done], $this->t($done ? 'Tasks done' : 'Open tasks'));
        $a['text'][] = $this->t($done ? 'Tasks done' : 'Open tasks').': '.$tasks->count().'.';
        $a['facts'][] = [$this->t($done ? 'Tasks done' : 'Open tasks'), (string) $tasks->count()];
        // Done tasks: the last (or the first) one finished and when, "when did I do the last one?".
        if ($done && ($pick = $this->sort($q) === ['date', 'asc'] ? $tasks->sortBy('done_at')->first() : $tasks->first()) && $pick->done_at) {
            $label = $this->sort($q) === ['date', 'asc'] ? 'Earliest' : 'Latest';
            $a['text'][] = $this->t($label).': '.$this->t($pick->type === 'pick' ? 'Pick the goods' : 'Deliver to the buyer').' - '.($pick->order->number ?? '-').' - '.$pick->done_at->format('d.m.Y H:i').'.';
            $a['facts'][] = [$this->t($label), $pick->done_at->format('d.m.Y')];
        }
        if ($tasks->isNotEmpty()) {
            $a['table'] = ['head' => [$this->t('Task'), $this->t('Order'), $this->t('Status'), $this->t('Deliver to'), $this->t('Amount')], 'num' => [4], 'rows' => []];
            foreach ($tasks->take(15) as $t) {
                $o = $t->order;
                $number = (string) ($o->number ?? '-');
                $a['table']['rows'][] = [$this->t($t->type === 'pick' ? 'Pick the goods' : 'Deliver to the buyer'), $o && Route::has('market.orders.show') ? [$number, route('market.orders.show', ['number' => $number])] : $number,
                    $this->t(MarketOrder::STATUSES[$o->status ?? ''] ?? (string) ($o->status ?? '-')), (string) ($o->deliver_to ?? '-'), $o ? Money::format((int) $o->total_cents, (string) $o->currency) : '-'];
            }
            // One task: its order said in words too ("which order is it for?" is answered already).
            if ($tasks->count() === 1 && ($o = $tasks->first()->order)) {
                $a['text'][] = $this->t($tasks->first()->type === 'pick' ? 'Pick the goods' : 'Deliver to the buyer').' - '.$o->number.' ('.$this->t(MarketOrder::STATUSES[$o->status] ?? (string) $o->status).', '.Money::format((int) $o->total_cents, (string) $o->currency).').';
                $a['links'][] = [(string) $o->number, route('market.orders.show', ['number' => $o->number])];
            }
        }
        if (Route::has('market.tasks')) {
            $a['links'][] = [$this->t('Open tasks'), route('market.tasks')];
        }

        return $a;
    }

    /**
     * The savings of a year as the Savings page shows them (ReportService::savings): awarded value, saved against budget,
     * saved against the average complete quotation, and the awarded requests. "And last year?" after it changes the year.
     */
    private function savings(User $user, string $q, ?array $before): ?array
    {
        $after = ($before['tool'] ?? null) === 'stats' && ($before['args']['entity'] ?? null) === 'savings';
        $asked = preg_match('~ (?:savings|saving|saved|qenaet\w*|sehv\w* qenaet|эконом\w*|сэконом\w*|сбережен\w*) ~u', $q)
            || (preg_match('~ save ~u', $q) && preg_match('~ (?:how much|total|this year|last year|budget) ~u', $q));
        $yearWord = '~ (?:20\d\d|last year|this year|previous year|kecen il\w*|bu il\w*|prosl\w* god\w*|прошл\w* год\w*|этот год|этом году|в (?:20\d\d) году) ~u';
        if (! ($asked || ($after && count(AskService::words($q)) <= 6 && preg_match($yearWord, $q))) || ! $user->allowed('spend') || ! $user->isSourcing()) {
            return null;
        }
        $year = (int) \App\Support\UserTime::now()->format('Y');
        if (preg_match('~ (20\d\d) ~u', $q, $m)) {
            $year = (int) $m[1];
        } elseif (preg_match('~ (?:last year|previous year|kecen il\w*|прошл\w* год\w*|prosl\w* god\w*) ~u', $q)) {
            $year--;
        } elseif ($after && ! preg_match('~ (?:this year|bu il\w*|этот год|этом году) ~u', $q)) {
            $year = (int) ($before['args']['year'] ?? $year);
        }
        $s = app(\App\Services\ReportService::class)->savings($user, $year);
        $a = $this->blank('savings', ['entity' => 'savings', 'year' => $year], $this->t('Savings').' '.$year);
        $a['links'][] = [$this->t('Savings'), route('savings.index', ['year' => $year])];
        $n = $s['rows']->count();
        if ($n === 0) {
            $a['text'][] = $this->t('No awards in :year.', [':year' => $year]).' '.$this->t('Savings are measured when a request is awarded.');

            return $a;
        }
        $money = fn (int $c) => Money::format($c, 'USD');
        $budget = (bool) preg_match('~ (?:budget\w*|byudce\w*|бюджет\w*|plan\w*) ~u', $q);
        $average = (bool) preg_match('~ (?:average|avg|orta|средн\w*|quot\w*|teklif\w*|котиров\w*|предложен\w*) ~u', $q);
        $line = fn (string $label, int $v) => $this->t($label).': '.$money(max(0, $v)).($v < 0 ? ' ('.$this->t('awarded above it by :sum', [':sum' => $money(-$v)]).')' : '').'.';
        if ($budget || ! $average) {
            $a['text'][] = $line('Saved against budget', $s['vsBudget']);
        }
        if ($average || ! $budget) {
            $a['text'][] = $line('Saved against average quote', $s['vsAverage']);
        }
        $a['text'][] = $this->t('Awarded value').': '.$money($s['awarded']).' ('.$this->t(':n awarded requests', [':n' => $n]).').';
        $noBudget = $s['rows']->filter(fn ($x) => $x['budget'] === null || $x['budget'] === 0)->count();
        if ($budget && $noBudget) {
            $a['text'][] = $this->t(':n of them have no budget and are not counted against budget.', [':n' => $noBudget]);
        }
        $a['facts'] = [[$this->t('Saved against budget'), $money(max(0, $s['vsBudget']))], [$this->t('Saved against average quote'), $money(max(0, $s['vsAverage']))], [$this->t('Awarded value'), $money($s['awarded'])]];
        $signed = fn (?int $v) => $v === null ? '-' : $money($v);
        $a['table'] = ['head' => [$this->t('Request'), $this->t('Quotations'), $this->t('Budget'), $this->t('Average quote'), $this->t('Awarded'), $this->t('Against budget'), $this->t('Against average')], 'num' => [1, 2, 3, 4, 5, 6], 'rows' => []];
        foreach ($s['rows']->take(10) as $x) {
            $a['table']['rows'][] = [[$x['rfq']->number, route('rfqs.show', $x['rfq'])], (string) $x['quotes'], $x['budget'] ? $money((int) $x['budget']) : '-', $x['average'] !== null ? $money((int) $x['average']) : '-', $money($x['awarded']), $signed($x['vsBudget']), $signed($x['vsAverage'])];
        }
        if ($n > 10) {
            $a['text'][] = $this->t('The :n with the most saved are shown.', [':n' => 10]);
        }

        return $a;
    }

    /**
     * A supplier's own figures the Invitations & quotes page shows: invitations received (in a period, by status), the win
     * rate of its decided quotations, and the nearest deadline of a request still open to it.
     */
    private function supplierFigures(User $user, string $q, bool $howMany): ?array
    {
        if (! in_array($user->role, ['supplier', 'supplier_worker'], true) || $user->supplier_id === null) {
            return null;
        }
        $sid = $user->supplier_id;
        if (preg_match('~ (?:win rate|success rate|hit rate|winning rate|how often (?:do |did )?(?:we|i) win|qalib gelme (?:faiz\w*|nisbet\w*|dereces\w*)|qazanma (?:faiz\w*|nisbet\w*)|udma faiz\w*|neçe faiz\w* qazan\w*|nece faiz\w* qalib|процент\w* (?:\w+ )?(?:побед|выигр)\w*|(?:побед|выигр)\w* (?:\w+ )?процент\w*|доля (?:побед|выигр)\w*|как часто (?:мы |я )?выигрыва\w*|конверси\w*) ~u', $q)) {
            $by = Quote::query()->where('supplier_id', $sid)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
            $won = (int) ($by['won'] ?? 0);
            $decided = $won + (int) ($by['lost'] ?? 0);
            $a = $this->blank('quote', ['entity' => 'quote', 'kpi' => 'win'], $this->t('Win rate'));
            if ($decided === 0) {
                $a['text'][] = $this->t('None of your quotations has been decided yet.');
            } else {
                $rate = rtrim(rtrim(number_format(100 * $won / $decided, 1, '.', ''), '0'), '.');
                $a['text'][] = $this->t('Win rate').': '.$rate.'% ('.$this->t(':won won of :n decided', [':won' => $won, ':n' => $decided]).').';
                $a['facts'][] = [$this->t('Win rate'), $rate.'%'];
            }
            if ($open = (int) ($by['submitted'] ?? 0)) {
                $a['text'][] = $this->t('Still waiting for a decision: :n.', [':n' => $open]);
            }
            // Counted on every quotation sent, those still waiting included, the rate is lower: both are said.
            $sent = $decided + $open;
            if ($open && $sent > 0) {
                $all = rtrim(rtrim(number_format(100 * $won / $sent, 1, '.', ''), '0'), '.');
                $a['text'][] = $this->t('Of all :n quotations sent: :rate% won.', [':n' => $sent, ':rate' => $all]);
            }
            $a['links'][] = [$this->t('Invitations'), route('quotes.invitations')];

            return $a;
        }
        // "How much have we been paid so far?", "bizə nə qədər ödəniblər?", "сколько нам заплатили?": the paid invoices.
        if (preg_match('~ (?:been paid|got paid|have we received|received in payment|paid (?:to )?us|odenib\w*|odenilib\w*|odenis almis\w*|pul almis\w*|нам (?:уже |всего |ещё |еще )?(?:заплатил\w*|оплатил\w*|перевел\w*|перечислил\w*)|заплатили нам|получили (?:оплат\w*|деньг\w*)|оплачено нам) ~u', $q) && ! preg_match('~ (?:invoic\w*|bill\w*|faktur\w*|qaime\w*|сч[её]т\w*|инвойс\w*|order\w*|sifaris\w*|заказ\w*) ~u', $q)
            && preg_match('~ (?:how much|total|so far|in total|ne qeder|cemi|umumi|indiye\w*|сколько|всего|итого|на какую сумму) ~u', $q)) {
            $paid = Invoice::query()->where('supplier_id', $sid)->where('status', 'paid');
            [$period] = $this->period('invoice', $q, []);
            if ($period !== null) {
                [$from, $to] = $this->range($period);
                $paid->whereBetween('paid_at', [$from, $to]);
            }
            $rows = $paid->get(['number', 'total_cents', 'currency', 'paid_at']);
            $a = $this->blank('invoice', ['entity' => 'invoice', 'statuses' => ['paid']], $this->t('Paid'));
            foreach ($rows->groupBy('currency') as $cur => $g) {
                $a['text'][] = $this->t('Paid').': '.Money::format((int) $g->sum('total_cents'), (string) $cur).' ('.$this->t('Invoices').': '.$g->count().')'.($period !== null ? ' - '.$from->format('d.m.Y').' - '.$to->format('d.m.Y') : '').'.';
                $a['facts'][] = [$this->t('Paid'), Money::format((int) $g->sum('total_cents'), (string) $cur)];
            }
            if ($rows->isEmpty()) {
                $a['text'][] = $this->t('Paid').': 0.';
            }
            $open = Invoice::query()->where('supplier_id', $sid)->whereIn('status', ['submitted', 'matched', 'disputed', 'approved'])->get(['total_cents', 'currency']);
            foreach ($open->groupBy('currency') as $cur => $g) {
                $a['text'][] = $this->t('Invoiced, not paid yet').': '.Money::format((int) $g->sum('total_cents'), (string) $cur).' ('.$g->count().').';
            }
            $a['links'][] = [$this->t('Invoices'), route('invoices.index')];

            return $a;
        }
        $invite = '(?:invit\w*|devet\w*|приглашен\w*|priglasen\w*)';
        // "Ближайший срок подачи", "the next deadline", "ən yaxın son tarix": the open request closing first.
        if (preg_match('~ (?:deadline\w*|due|son tarix\w*|son gun\w*|срок\w*|дедлайн\w*|dedlayn\w*) ~u', $q) && preg_match('~ (?:next|nearest|soonest|earliest|first|closest|en yaxin|novbeti|ilk|en tez|ближайш\w*|следующ\w*|первы\w*|скор\w*) ~u', $q)) {
            $rfq = Rfq::query()->whereHas('invitations', fn ($i) => $i->where('supplier_id', $sid))->where('status', 'open')->where('deadline_at', '>=', \App\Support\UserTime::now())->orderBy('deadline_at')->first();
            $a = $this->blank('rfq', ['entity' => 'rfq'], $this->t('Deadline'));
            if (! $rfq) {
                $a['text'][] = $this->t('No request you are invited to is open now.');
            } else {
                $quoted = Quote::query()->where('supplier_id', $sid)->where('rfq_id', $rfq->id)->whereIn('status', ['submitted', 'won', 'lost'])->exists();
                $days = \App\Support\UserTime::daysFromToday($rfq->deadline_at);
                $a['text'][] = $rfq->number.' - '.$rfq->title.'. '.$this->t('Deadline').': '.\App\Support\UserTime::read($rfq->deadline_at)->format('d.m.Y H:i').' ('.($days > 0 ? $this->t(':n days left, until :date.', [':n' => $days, ':date' => \App\Support\UserTime::read($rfq->deadline_at)->format('d.m.Y')]) : $this->t('Today is the day: :date.', [':date' => \App\Support\UserTime::read($rfq->deadline_at)->format('d.m.Y')])).')';
                $a['text'][] = $this->t($quoted ? 'You have sent a quotation for it.' : 'You have not sent a quotation for it yet.');
                $a['ctx']['record'] = $rfq->number;
                $a['links'][] = [$rfq->number, route('rfqs.show', ['number' => $rfq->number])];
            }

            return $a;
        }
        // "How many invitations did I get this month?": the invitations of this supplier, by the day they came.
        if (preg_match('~ '.$invite.' ~u', $q) && ($howMany || preg_match(self::COUNT, $q)) && ! preg_match('~ (?:open|closed|awarded|cancel\w*|aciq\w*|bagli\w*|qapali\w*|legv\w*|открыт\w*|закрыт\w*|отмен\w*|sorgu\w*|request\w*|rfqs?|запрос\w*|tender\w*|тендер\w*) ~u', $q)) {
            [$period] = $this->period('quote', $q, []);
            $query = \App\Models\RfqInvitation::query()->where('supplier_id', $sid);
            if ($period !== null) {
                [$from, $to] = $this->range($period);
                $query->whereBetween('created_at', [$from, $to]);
            }
            $n = (clone $query)->count();
            $a = $this->blank('rfq', ['entity' => 'rfq'], $this->t('Invitations'));
            $a['text'][] = $this->t('Invitations').': '.$n.($period !== null ? ' ('.$from->format('d.m.Y').' - '.$to->format('d.m.Y').')' : '').'.';
            $a['facts'][] = [$this->t('Invitations'), (string) $n];
            foreach ((clone $query)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status') as $status => $c) {
                $a['points'][] = $this->t(ucfirst((string) $status)).': '.$c;
            }
            $a['links'][] = [$this->t('Invitations'), route('quotes.invitations')];

            return $a;
        }

        return null;
    }

    /**
     * Two periods of the same kind named to be set side by side ("oktyabr və noyabr", "Q2 vs Q3", "сравни сентябрь и
     * октябрь"): the figures of each, then what changed and by how much in per cent.
     */
    private function comparePeriods(User $user, string $question, string $q, string $lang, ?array $before): ?array
    {
        if ($this->comparing || preg_match('~ (?:between|arasinda|from|с \S+ по|dan \S+ (?:qeder|kimi)|den \S+ (?:qeder|kimi)) ~u', $q)) {
            return null;
        }
        $kinds = [
            'month' => '(?:january|february|march|april|june|july|august|september|october|november|december|yanvar\w*|fevral\w*|mart\w*|aprel\w*|iyun\w*|iyul\w*|avqust\w*|sentyabr\w*|oktyabr\w*|noyabr\w*|dekabr\w*|январ\w*|феврал\w*|март\w*|апрел\w*|ма[йяе]|июн\w*|июл\w*|август\w*|сентябр\w*|октябр\w*|ноябр\w*|декабр\w*)',
            'quarter' => '(?:q[1-4]|[1-4] ?(?:ci|cu|ci|nci|ncu|й|ий|th|st|nd|rd)? (?:quarter|rub\w*|kvartal\w*|квартал\w*))',
            'year' => '(?:20\d\d)',
        ];
        $cue = '~ (?:and|vs|versus|or|compare\w*|compared|against|ve|va|ile|yoxsa|muqayis\w*|qarsilasdir\w*|и|или|против|сравн\w*|по сравнению) ~u';
        foreach ($kinds as $re) {
            if (preg_match_all('~ ('.$re.') ~u', $q, $m, PREG_OFFSET_CAPTURE) >= 2 && preg_match($cue, $q)) {
                [$one, $two] = [$m[1][0], $m[1][1]];
                if (mb_substr($one[0], 0, 3) === mb_substr($two[0], 0, 3)) {
                    continue;
                }
                $cut = fn (array $x) => substr($q, 0, $x[1]).str_repeat(' ', strlen($x[0])).substr($q, $x[1] + strlen($x[0]));
                $this->comparing = true;
                try {
                    $a = $this->answer($user, $cut($two), $lang, $before);
                    $b = $this->answer($user, $cut($one), $lang, $before);
                } finally {
                    $this->comparing = false;
                }
                if (! $a || ! $b || ($a['topic'] ?? '') !== ($b['topic'] ?? '')) {
                    return null;
                }
                $num = function (string $v): ?float {
                    $v = preg_replace('~\s*\(.*$~u', '', $v);
                    return preg_match('~^\D{0,4}(-?[\d,]+(?:\.\d+)?)~u', trim($v), $x) ? (float) str_replace(',', '', $x[1]) : null;
                };
                $lines = function (array $ans) {
                    $out = [];
                    foreach ((array) $ans['text'] as $t) {
                        if (is_string($t) && preg_match('~^([^:]{2,40}): (.+)$~u', $t, $x)) {
                            $out[$x[1]] = $x[2];
                        }
                    }

                    return $out;
                };
                [$la, $lb] = [$lines($a), $lines($b)];
                // Each period said by its dates ("01.07.2026 - 31.07.2026"), not by the word as it was inflected ("июле").
                $span = function (array $ans, array $x) {
                    $key = $ans['ctx']['args']['period'] ?? null;
                    if (! is_string($key) || $key === '') {
                        return trim($x[0]);
                    }
                    [$from, $to] = $this->range($key);

                    return $from->format('d.m.Y').' - '.$to->format('d.m.Y');
                };
                [$pa, $pb] = [$span($a, $one), $span($b, $two)];
                $label = fn (array $x) => $x === $one ? $pa : $pb;
                $out = $a;
                $out['title'] = $a['title'].': '.$label($one).' / '.$label($two);
                $out['text'] = [];
                foreach ([[$one, $a], [$two, $b]] as [$p, $ans]) {
                    $out['text'][] = $label($p).':';
                    foreach ((array) $ans['text'] as $t) {
                        if (is_string($t) && ! str_starts_with($t, $this->t('Figures for the records you can see.')) && $t !== $this->t('The first :n are shown.', [':n' => 10])) {
                            $out['text'][] = '  '.$t;
                        }
                    }
                }
                foreach ($la as $k => $va) {
                    if (! isset($lb[$k]) || ($x = $num($va)) === null || ($y = $num($lb[$k])) === null) {
                        continue;
                    }
                    if (preg_match('~\d\d\.\d\d\.\d{4}~', $va)) {
                        continue;
                    }
                    $money = (bool) preg_match('~[₼$€]|\d\.\d\d~u', $va);
                    $sym = preg_match('~^([^\d\s-]{0,4})~u', trim($va), $s) ? $s[1] : '';
                    $diff = $y - $x;
                    $fmt = fn (float $v) => $money ? $sym.number_format($v, 2) : (string) (int) round($v);
                    $pct = $x != 0.0 ? ' ('.($diff >= 0 ? '+' : '').number_format(100 * $diff / $x, 1).'%)' : '';
                    $out['text'][] = $this->t('Change').' - '.$k.': '.($diff >= 0 ? '+' : '-').ltrim($fmt(abs($diff)), '-').$pct.'.';
                }
                $out['text'][] = $this->t('Figures for the records you can see.');
                $out['facts'] = [...array_map(fn ($f) => [$f[0].' - '.$label($one), $f[1]], (array) $a['facts']), ...array_map(fn ($f) => [$f[0].' - '.$label($two), $f[1]], (array) $b['facts'])];
                $out['ctx']['compare'] = [$label($one), $label($two)];
                // The rows of one period only would mislead beside two periods' figures.
                $out['table'] = null;

                return $out;
            }
        }

        return null;
    }

    /** A product on sale in the shop whose name the question holds (folded, the longest), or null. */
    public static function shopProductNamed(string $q): ?\App\Models\Product
    {
        $q = str_starts_with($q, ' ') ? $q : AskService::plain($q);
        $best = null;
        foreach (\App\Models\Product::query()->whereHas('offers', fn ($o) => $o->where('status', 'active'))->get(['id', 'name', 'unit']) as $p) {
            $name = ' '.trim(AskService::plain((string) $p->name)).' ';
            if (mb_strlen(trim($name)) >= 4 && str_contains($q, $name) && (! $best || mb_strlen($name) > mb_strlen(' '.trim(AskService::plain((string) $best->name)).' '))) {
                $best = $p;
            }
        }

        return $best;
    }

    /** A product as the shop shows it: in stock with each seller, price, delivery days; the total in stock. */
    private function shopProduct(\App\Models\Product $product, ?int $own = null): array
    {
        $offers = \App\Models\Offer::query()->where('product_id', $product->id)->where('status', 'active')->with('store:id,name')->orderBy('price_cents')->get();
        $a = $this->blank('product', ['entity' => 'product', 'shop' => $product->id], (string) $product->name);
        // The store this person works in first: "how many are free in our store".
        if ($own !== null && ($mine = $offers->firstWhere('store_id', $own))) {
            $a['text'][] = $this->t('Your store').' ('.($mine->store->name ?? '-').'): '.Money::qty((int) $mine->stock_milli).' '.$product->unit.'.';
            $a['facts'][] = [$this->t('Your store'), Money::qty((int) $mine->stock_milli)];
            $offers = collect([$mine])->merge($offers->reject(fn ($o) => $o->id === $mine->id));
        }
        $total = (int) $offers->sum('stock_milli');
        $a['text'][] = $this->t('In stock in the shop').': '.Money::qty($total).' '.$product->unit.' ('.$this->t(':n sellers', [':n' => $offers->count()]).').';
        $a['facts'][] = [$this->t('In stock'), Money::qty($total)];
        $a['table'] = ['head' => [$this->t('Seller'), $this->t('In stock'), $this->t('Price'), $this->t('Lead time')], 'num' => [1, 2, 3], 'rows' => []];
        foreach ($offers as $o) {
            $a['table']['rows'][] = [(string) ($o->store->name ?? '-'), Money::qty((int) $o->stock_milli).' '.$product->unit, Money::format((int) $o->price_cents, (string) $o->currency), $o->lead_days !== null ? $o->lead_days.' '.$this->t('days') : '-'];
        }
        if ($offers->count()) {
            $cheap = $offers->sortBy('price_cents')->first();
            // Sellers at the same lowest price are all named, never one of them picked.
            $same = $offers->where('price_cents', $cheap->price_cents)->where('currency', $cheap->currency);
            $a['text'][] = $this->t('Lowest price').': '.Money::format((int) $cheap->price_cents, (string) $cheap->currency).' - '.$same->map(fn ($o) => $o->store->name ?? '-')->implode(', ').'.';
        }
        if (Route::has('market.products')) {
            $a['links'][] = [$this->t('Open the shop'), route('market.products')];
        }

        return $a;
    }

    /** The offer whose product the question names (the longest name found), or null. */
    private function namedOffer($offers, string $q): ?object
    {
        $named = null;
        foreach ($offers as $o) {
            $name = ' '.trim(AskService::plain((string) $o->product?->name)).' ';
            if (mb_strlen(trim($name)) >= 4 && str_contains($q, $name) && (! $named || mb_strlen($name) > mb_strlen(' '.trim(AskService::plain((string) $named->product?->name)).' '))) {
                $named = $o;
            }
        }

        return $named;
    }

    /** Drafts per kind (requests, orders, requisitions, contracts), one's own unless one sees every record. */
    private function drafts(User $user, string $q): ?array
    {
        $kinds = ['rfq' => 'Requests for quotation', 'order' => 'Purchase orders', 'requisition' => 'Requisitions', 'contract' => 'Contracts'];
        $mine = $user->role === 'admin' ? (bool) (preg_match(self::MINE, $q) || preg_match(self::MINE_AZ, $q)) : true;
        $rows = [];
        $total = 0;
        foreach ($kinds as $entity => $label) {
            $model = self::ENTITIES[$entity][0];
            if (! $user->allowed(self::ENTITIES[$entity][1])) {
                continue;
            }
            $query = $model::visibleTo($user)->where('status', 'draft');
            if ($mine && isset(self::OWNER[$entity])) {
                $query->where(self::OWNER[$entity], $user->id);
            }
            $n = $query->count();
            $total += $n;
            $rows[] = [$this->t($label), (string) $n];
        }
        if (! $rows || in_array($user->role, ['supplier', 'supplier_worker', 'seller', 'market_worker'], true)) {
            return null;
        }
        $a = $this->blank('draft', ['entity' => 'order', 'statuses' => ['draft'], 'groups' => [], 'types' => [], 'exclude' => [], 'extra' => [], 'period' => null, 'date' => 'created_at', 'dated' => false, 'mine' => $mine, 'supplier' => null, 'sort' => null], $this->t('Drafts').($mine ? ' - '.$this->t('mine') : ''));
        $a['kind'] = 'count';
        $a['topic'] = 'stats:draft';
        $a['text'][] = $this->t('Drafts').': '.$total.'.';
        foreach ($rows as [$label, $n]) {
            $a['text'][] = $label.': '.$n;
            $a['facts'][] = [$label, $n];
        }
        $a['text'][] = $this->t('Figures for the records you can see.');

        return $a;
    }

    /** The KPIs of the reports page, when one is asked for by name. */
    private function kpi(User $user, string $q): ?array
    {
        // "what share of invoices was paid on time?", "fakturaların neçə faizi vaxtında ödənilib?", "какой процент счетов оплачен
        // вовремя?": paid invoices paid by their due date, out of all paid ones (not the delivery KPI).
        if (preg_match('~ (?:on time|on-time|in time|before (?:the )?due|by (?:the )?due date|vaxtinda|vaxtli|gecikmeden|в срок|вовремя|своевременн\w*|без просрочк\w*) ~u', $q)
            && preg_match('~ (?:invoic\w*|faktur\w*|qaime\w*|hesab\w*|сч[её]т\w*|инвойс\w*|paid|pay\w*|oden\w*|оплач\w*|оплат\w*) ~u', $q)
            && ! preg_match('~ (?:deliver\w*|catdir\w*|достав\w*|постав\w*) ~u', $q) && $user->allowed('invoices')) {
            [$key] = $this->period('invoice', $q, []);
            $paid = Invoice::visibleTo($user)->where('status', 'paid')->whereNotNull('paid_at')->whereNotNull('due_on');
            if ($key !== null) {
                [$from, $to] = $this->range($key);
                $paid->whereBetween('paid_at', [$from, $to]);
            }
            $all = (clone $paid)->count();
            $onTime = (clone $paid)->whereRaw('date(paid_at, ?) <= date(due_on)', [\App\Support\UserTime::sqliteShift()])->count();
            $a = $this->blank('invoice', ['entity' => 'invoice', 'statuses' => ['paid'], 'groups' => [], 'types' => [], 'exclude' => [], 'extra' => [], 'period' => $key, 'date' => 'paid_at', 'dated' => $key !== null, 'mine' => false, 'supplier' => null, 'sort' => null], $this->t('Invoices paid on time'));
            $a['kind'] = 'count';
            $pct = $all ? rtrim(rtrim(number_format($onTime * 100 / $all, 1, '.', ''), '0'), '.') : '0';
            $a['text'][] = $this->t('Paid by the due date: :n of :all paid invoices (:p%).', [':n' => $onTime, ':all' => $all, ':p' => $pct]);
            $a['facts'][] = [$this->t('Invoices paid on time'), $onTime.' / '.$all];
            if ($key !== null) {
                [$from, $to] = $this->range($key);
                $a['text'][] = $this->t('Period').': '.$from->format('d.m.Y').' - '.$to->format('d.m.Y').' ('.$this->t('Counted by').': '.$this->t($this->dateLabel('paid_at')).').';
            }
            $a['text'][] = $this->t('Figures for the records you can see.');

            return $a;
        }
        $which = match (true) {
            (bool) preg_match('~ (?:on time|on-time|vaxtinda|vaxtli vaxtinda|в срок|вовремя|своевременн\w*) ~u', $q) && preg_match('~ (?:deliver\w*|catdir\w*|достав\w*|постав\w*|rate|faiz\w*|доля|процент|показател\w*) ~u', $q) => 'On-time delivery',
            (bool) preg_match('~ (?:response rate|respon\w* rate|cavab (?:verme )?(?:faizi|dereces\w*|nisbet\w*)|cavab verenlerin faizi|доля ответ\w*|процент ответ\w*|отклик\w*) ~u', $q) => 'Supplier response rate',
            (bool) preg_match('~ (?:quot\w*|offer\w*|teklif\w*|котиров\w*|предлож\w*) ~u', $q) && preg_match('~ (?:per (?:rfq|request)|each (?:rfq|request)|an rfq get|a request get|sorgu (?:uzre|basina)|her sorgu\w*|rfq (?:uzre|basina)|на (?:один |каждый )?(?:rfq|запрос)|в среднем на) ~u', $q) => 'Quotations per request',
            (bool) preg_match('~ (?:request to award|time to award|award cycle|qalib secilene qeder|до выбора победителя) ~u', $q) => 'Request to award',
            (bool) preg_match('~ (?:first time|ilk defeden|с первого раза) ~u', $q) && preg_match('~ (?:invoic\w*|faktur\w*|qaime\w*|сч[её]т\w*) ~u', $q) => 'Invoices matching first time',
            default => null,
        };
        if ($which === null || ! $user->allowed('reports')) {
            return null;
        }
        // "Tell me about Request to award": the process the measure is named after, unless a figure is asked for.
        if (preg_match('~ (?:tell me about|explain|about|haqqinda|izah\w*|расскажи\w*|объясни\w*|что такое|what is|nedir) ~u', $q)
            && ! preg_match('~ (?:our|my|bizim|menim|наш\w*|мой|how (?:long|much|many|fast|good)|nece|ne qeder|сколько|какой у нас|current|now|indi|сейчас|this year|bu il|в этом году|value|deyer\w*|значени\w*|\d{4}) ~u', $q)) {
            return null;
        }
        [$key] = $this->period('order', $q, []);
        $year = $key !== null && str_starts_with($key, 'y:') ? (int) substr($key, 2) : ($key === 'last_year' ? (int) \App\Support\UserTime::now()->year - 1 : (int) \App\Support\UserTime::now()->year);
        $k = app(ReportService::class)->kpis($user, $year)[$which] ?? null;
        if (! $k) {
            return null;
        }
        $a = $this->blank('kpi', ['entity' => 'kpi', 'kpi' => $which, 'year' => $year], $this->t($which).' - '.$year);
        $a['text'][] = $this->t($which).': '.$this->t((string) $k['value']).' ('.$this->t((string) preg_replace('~^\d+ ~', '', $k['note'])).': '.(int) $k['note'].').';
        if ($which === 'Quotations per request') {
            $quotes = Rfq::visibleTo($user)->whereYear('created_at', $year)->where('status', '!=', 'draft')->withCount('liveQuotes')->get()->sum('live_quotes_count');
            $a['text'][] = $this->t('Quotes received: :n', [':n' => $quotes]);
        }
        if (Route::has('reports.kpis')) {
            $a['links'][] = [$this->t($which), route('reports.kpis')];
        }

        return $a;
    }

    private function groupLabel(string $entity, string $how): string
    {
        foreach (self::GROUPS[$entity] ?? [] as [$label, $h]) {
            if ($h === $how) {
                return $label;
            }
        }

        return $how;
    }

    private function dateLabel(string $col): string
    {
        // A field assessment is due to be done, not paid.
        if ($col === 'due_on' && $this->entityNow === 'assessment') {
            return 'Due by';
        }
        return ['created_at' => 'Date created', 'paid_at' => 'Date paid', 'due_on' => 'Due date', 'delivered_at' => 'Date delivered', 'issued_at' => 'Date issued', 'expected_at' => 'Expected delivery',
            'published_at' => 'Date published', 'awarded_at' => 'Date awarded', 'deadline_at' => 'Deadline', 'submitted_at' => 'Date submitted', 'ends_on' => 'End date', 'starts_on' => 'Start date',
            'needed_by' => 'Needed by', 'approved_at' => 'Date approved', 'valid_until' => 'Valid until', 'cancelled_at' => 'Date cancelled',
            'confirmed_at' => 'Date confirmed', 'ready_at' => 'Date ready', 'decided_at' => 'Date decided', 'acknowledged_at' => 'Date acknowledged', 'shipped_at' => 'Date shipped'][$col] ?? $col;
    }

    private function blank(string $entity, array $args, string $title): array
    {
        return ['lang' => $this->lang, 'kind' => 'data', 'topic' => 'stats:'.$entity, 'confident' => true, 'title' => $title, 'text' => [], 'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [], 'table' => null,
            'ctx' => ['tool' => 'stats', 'args' => $args]];
    }

    /** A text of this part in the language of the question; the site's own words through its translations. */
    private function t(string $text, array $values = []): string
    {
        $out = $this->lang === 'en' ? $text : (self::T[$text][$this->lang] ?? Translator::text($text, $this->lang));

        return strtr($out, array_map('strval', $values));
    }
}
