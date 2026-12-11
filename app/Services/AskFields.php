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
use App\Support\Money;
use App\Support\Translator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * The fields of one record, as its page shows them: "PO-2026-W0190 hara çatdırılır?", "who approved INV-…", "what items
 * are on PO-…", "сколько стоит позиция … в заказе …", "W0236 sorğusunun son tarixi?".
 *
 * The record is named by its number (whole, or its short end "W0204" with the kind of document in words), or it is the
 * record of the conversation. A field is read from the words of the question in the three languages; every field asked
 * is answered, and only from a record this person can see, with what their role may see of it (no budget of a request
 * and no other supplier's prices for a supplier, no prices of a sealed request before quoting closes).
 *
 * Null when no field is asked: the status card of the record (AskService::record) answers then.
 */
class AskFields
{
    private string $lang = 'en';

    /** The kinds of records: model, number prefix, page of one record, label, the words that name the kind. */
    /** Set while the newest record is answered for "my latest RFQ": its card is shown when no field is asked. */
    private bool $latest = false;

    private const KINDS = [
        'market' => [MarketOrder::class, 'MO', 'market.orders.show', 'Marketplace order', '~ (?:market\w*|bazar\w*|маркет\w*|mo) ~u'],
        'rfq' => [Rfq::class, 'RFQ', 'rfqs.show', 'Request for quotation', '~ (?:rfq\w*|tender\w*|sorgu\w*|zapros\w*|запрос\w*|тендер\w*|request\w*|quot\w*|offer\w*|bids?|teklif\w*|предложени\w*|котиров\w*) ~u'],
        'order' => [PurchaseOrder::class, 'PO', 'orders.show', 'Purchase order', '~ (?:order\w*|po|sifaris\w*|zakaz\w*|заказ\w*) ~u'],
        'invoice' => [Invoice::class, 'INV', 'invoices.show', 'Invoice', '~ (?:invoic\w*|bill\w*|faktur\w*|hesab\w*|schet\w*|сч[её]т\w*|инвойс\w*|qaime\w*) ~u'],
        'contract' => [Contract::class, 'CT', 'contracts.show', 'Contract', '~ (?:contract\w*|agreement\w*|muqavile\w*|dogovor\w*|договор\w*|контракт\w*) ~u'],
        'requisition' => [Requisition::class, 'REQ', 'requisitions.show', 'Requisition', '~ (?:requisit\w*|teleb\w*|zayavk\w*|заявк\w*) ~u'],
    ];

    /**
     * The fields: key => [kinds it belongs to, the words that ask for it (folded)]. Read in this order; a question may ask
     * several ("which city do I ship it to and when is it due?").
     */
    private const FIELDS = [
        'quotestats' => [['rfq'], '~ (?:cheapest|cheaper|dearest|деш[её]вле|дороже|ucuzdur|daha ucuz\w*|kiminki ucuz\w*|kiminki baha\w*|bahadir|lowest|highest|most expensive|best price|en ucuz\w*|en bahali\w*|en asagi\w*|en yuksek\w*|сам[ыоаяу]\w* (?:деш[её]в|дорог|выгодн|коротк|быстр)\w*|over (?:the )?budget|under (?:the )?budget|budceden (?:yuxari|cox|asagi|az)|выше бюджет\w*|дороже бюджет\w*|сверх бюджет\w*|average|avg|orta\w*|средн\w*|ferq\w*|difference|spread|разниц\w*|fastest|shortest|quickest|en tez|en qisa\w*|how many (?:quotes|offers|bids)|nece teklif\w*|сколько (?:предложени|котировок)\w*) ~u'],
        'percent' => [['contract'], '~ (?:percent\w*|faiz\w*|процент\w*|%|what share|ne qeder hisse\w*|какая доля) ~u'],
        'maxline' => [['order', 'invoice', 'market', 'requisition'], '~ (?:most expensive|priciest|dearest|costliest|biggest|largest|cheapest|least expensive|highest (?:unit )?price|lowest (?:unit )?price|en bahali\w*|en baha\w*|en boyuk\w*|en ucuz\w*|en yuksek qiymet\w*|en asagi qiymet\w*|сам[ыоаяу]\w* (?:дорог|деш[её]в|крупн|больш)\w*|дороже всего|дешевле всего|наибольш\w* цен\w*|most units|most pieces|fewest units|fewest pieces|(?:highest|biggest|largest|greatest|lowest|smallest) quantit\w*|en (?:cox|az) (?:sayda|say|eded|dene|miqdar)\w*|(?:sayi|miqdari) en (?:cox|az)\w*|больше всего (?:штук|единиц)|меньше всего (?:штук|единиц)|(?:наибольш|наименьш|самое больш|самое мал)\w* количеств\w*) ~u'],
        'myquote' => [['rfq'], '~ (?:did we (?:already )?(?:quote|bid|send (?:a |our )?(?:quote|offer))|have we (?:already )?(?:quoted|bid|sent)|teklif (?:vermisik|gondermisik|vermisem|gondermisem)|teklif verdik\w*|мы (?:уже )?(?:подали|отправили|дали)\w*|our quot\w*|our offer\w*|our bid\w*|we (?:sent|submitted) (?:the |a |our )?(?:quot|offer|bid)\w*|teklifimiz\w*|gonderdiyimiz teklif\w*|verdiyimiz teklif\w*|нашу котировк\w*|наше предложени\w*|(?:мы )?отправили (?:котировк|предложени)\w*|my quot\w*|my offer\w*|my bid\w*|my price\w*|teklifim\w*|verdiyim teklif\w*|gonderdiyim teklif\w*|verdiyim qiymet\w*|мо[её] предложени\w*|мою котировк\w*|моя котировк\w*|мое кп|мо[её] кп) ~u'],
        'winner' => [['rfq', 'requisition'], '~ (?:did (?:we|i|it|that one) win|has it won|have (?:we|i) won|did (?:our|my) (?:quote|offer|bid) win|мы выиграли|я выиграл\w*|выиграли ли мы|победили ли мы|мы победили|qalib gelmisik|qalib gelmisem|qalib gelmisikmi|qazanmisiq|qazanmisam|udmusuq|udmusam|who won|winner|won it|who got (?:it|the order)|awarded to|who was (?:chosen|awarded|selected)|qalib\w*|kim qazan\w*|kim udub|kime verildi|кто (?:\w+ ){0,2}выиграл\w*|кто (?:\w+ ){0,2}победил\w*|победител\w*|выигра\w*|кого выбрал\w*|кому (?:достал|отдал)\w*) ~u'],
        'quotes' => [['rfq'], '~^(?!.* (?:deadline|dedlayn\w*|son (?:qebul )?tarix\w*|срок подачи|при[её]м\w* (?:предложени\w* )?(?:до|закрыва\w*)))(?:.*) (?:quotes|quotations|offers|bids|teklifler\w*|teklif ver\w*|предложени[яй]|котировк[иа]|дали предложени\w*|who quoted|kim teklif\w*|кто подал) ~u'],
        'invited' => [['rfq'], '~ (?:invited|invitation\w*|devet\w*|приглаш\w*|priglash\w*|звал\w*|позвал\w*) ~u'],
        'budget' => [['rfq'], '~ (?:budget\w*|budce\w*|бюджет\w*) ~u'],
        'sealed' => [['rfq'], '~ (?:sealed|qapali\w*|mohurlu|запечатан\w*|закрыт\w* цен\w*|скрыт\w* цен\w*) ~u'],
        'signed' => [['contract'], '~ (?:signed|signature\w*|sign|signer\w*|imzala\w*|imza\w*|подписа\w*|подпис\w*) ~u'],
        'deadline' => [['rfq'], '~ (?:deadline|dedlayn\w*|son teklif (?:tarix|gun)\w*|hansi gunedek|hansi gune qeder|hansi tarixedek|hansi tarixe qeder|ne vaxtadek|до какого числа (?:принима|подава)\w*|until when (?:were|are|could) (?:quotes|offers|bids)|deadlay\w*|son tarix\w*|son qebul tarix\w*|last day for (?:quotes|offers|bids)|quoting clos\w*|clos\w*|bagla\w*|закрыва\w*|срок подачи|при[её]м предложений) ~u'],
        'needed' => [['rfq', 'requisition'], '~ (?:need\w* (?:the stuff|it|them|by)|need it|required by|required|lazim\w*|lazimdir|нужн\w*|ne vaxta|к какому числу|needed) ~u'],
        'valid' => [['rfq'], '~ (?:valid\w*|etibarli\w*|quvvede\w*|действ\w* до|действительн\w*) ~u'],
        'leadtime' => [['rfq'], '~ (?:lead time|delivery days|дней поставки|дня поставки|дней доставки|дня доставки|catdirilma gun\w*|days (?:of )?delivery|days to deliver|deliver in|deliver within|promis\w* (?:to deliver|delivery)|days did (?:we|i) promise|soz verdiy\w*|vaxt verdiy\w*|nece gune (?:soz|vaxt)\w*|обещал\w* (?:доставить|поставить|привезти|срок)\w*|срок\w* (?:доставки|поставки) (?:мы|я) (?:указал|обещал|дал)\w*|nece gune catdir\w*|catdirilma muddet\w*|срок поставки|дней на поставку|за сколько дней) ~u'],
        'ceiling' => [['contract'], '~ (?:ceiling|tavan\w*|потол\w*|contract value|max\w* (?:value|amount)) ~u'],
        'catalogue' => [['contract'], '~ (?:catalog\w*|katalog\w*|каталог\w*|каталож\w*|katalozh\w*|cap|capped|per person|per order|at a time|one person|bir defe\w*|bir neferin\w*|bir sifaris\w* (?:limit|hedd)\w*|limit\w*|hedd\w*|лимит\w*|за раз|за один раз|на одного|на человека) ~u'],
        'notquoted' => [['rfq'], '~ (?:not (?:yet )?(?:quoted|answered|responded|replied|sent (?:a )?(?:quote|offer|bid))|(?:haven t|hasn t|have not|has not|didn t|did not) (?:yet )?(?:quoted|answered|responded|replied|sent)|no (?:quote|answer|response) (?:yet|from)|who (?:has not|hasn t|didn t)|teklif (?:verme\w*|gonderme\w*)|hele (?:teklif|cavab)\w* (?:verme|gonderme)\w*|cavab verme\w*|cavabsiz|не (?:ответил\w*|прислал\w*|подал\w*|отправил\w*)|без ответа|кто (?:ещ[её] )?не) ~u'],
        // "which PO came out of it?", "sifariş nömrəsi nədir?" about a request: the order made from it.
        'rfqorder' => [['rfq'], '~ (?:order\w*|po|pos|sifaris\w*|zakaz\w*|заказ\w*) ~u'],
        'number' => [['market', 'order', 'rfq', 'requisition', 'contract'], '~ (?:which (?:order|one|record|document) is (?:it|this|that)|(?:which|what) order is it|what s its number|its number|number of (?:it|the order)|hansi sifaris\w*(?: ucun)?|hansi sifarisdir|nomresi ne\w*|nomresi\w*|какой (?:это )?заказ|номер заказа|какого заказа|для какого заказа) ~u'],
        'rfqref' => [['requisition', 'order'], '~ (?:rfq\w* (?:\w+ ){0,2}(?:какой|какая|каков|which one)|hansi rfq\w*|rfq\w* (?:ye |ya )?cevril\w*|cevrildiyi (?:rfq|sorgu)\w*|which (?:rfq|request|tender)|what (?:rfq|request|tender)|turn(?:ed)? into|convert\w* (?:to|into)|became|hansi sorgu\w*|hansi tender\w*|sorguya cevril\w*|ne sorgu\w*|в какой (?:запрос|тендер|rfq)|какой (?:запрос|тендер|rfq)|из какого (?:запроса|тендера)|по какому (?:запросу|тендеру)|rfq (?:number|nomre\w*)|номер (?:запроса|rfq)) ~u'],
        'released' => [['contract'], '~ (?:released|used|drawn|called off|ordered so far|already ordered|заказал\w*|заказано|sifaris (?:edilib|verilib|etmisik|etdik)|istifade\w*|xercle\w*|освоен\w*|использ\w*|выбран\w*|выбрал\w*|buraxil\w*|release orders?|releases|call ?offs?|релиз\w*) ~u'],
        'remaining' => [['contract'], '~ (?:left|remain\w*|qalib\w*|qaliq\w*|остал\w*|остат\w*|still free|free|available|bos\w*|istifade olunmayan|свобод\w*|доступн\w*|still (?:order|use|spend)|hele ne qeder sifaris|ещ[её] (?:можно )?заказать) ~u'],
        // "какая валюта у счёта INV-…", "sifarişin valyutası": the currency of the record.
        'currency' => [['invoice', 'order', 'contract', 'market'], '~ (?:currency|valyuta\w*|валют\w*|in what money|hansi pul\w*) ~u'],
        'start' => [['contract'], '~ (?:start\w*|basla\w*|начал\w*|nece vaxtdan|since when) ~u'],
        'end' => [['contract'], '~ (?:end\w*|expir\w*|finish\w*|run out|runs out|lapse\w*|bitir\w*|bitme\w*|bitec\w*|истека\w*|оконч\w*|заканчива\w*|закончится|until when|ne vaxta qeder|до какого) ~u'],
        'owner' => [['contract'], '~ (?:owner|owns?|in charge|who runs it|kim cavabdeh\w*|kim baxir|кто вед[её]т|за кем|sahib\w*|ответствен\w*|владел\w*|cavabdeh\w*|responsible|manager) ~u'],
        'requester' => [['requisition'], '~ (?:requester|whose request\w*|whose requisition|kimin teleb\w*|чья заявк\w*|kim acib|kim acmisdi|kim acmis\w*|who (?:asked|requested|raised)|kim isteyib|kim yazib|kim terefinden (?:acilib|yaradilib|yazilib|gonderilib)|who opened|opened by|кем (?:создан|открыт)\w*|кто запросил|инициатор\w*|who created|kim yaradib|кто создал) ~u'],
        'justification' => [['requisition', 'order'], '~ (?:justif\w*|esaslandir\w*|обоснован\w*|why (?:do we|is it) need\w*|niye lazim\w*|зачем|why (?:this|that|the) (?:supplier|vendor|firm|company)|why (?:was it|were they|did we) (?:award\w*|give\w*|chose|choose|pick\w*|select\w*)|why (?:was|were|did|is) (?:\S+ ){1,5}(?:given|awarded|chosen|picked|selected|placed with|go to|went to)|award reason|reason for the award|niye bu (?:firma|techizatci|sirket)\w*|niye (?:bu|o) (?:\w+ )?(?:verilib|secilib)|почему (?:именно )?(?:этому|этот|эта|этой|ему|они) \w*|почему выбрал\w*|основани\w* выбор\w*) ~u'],
        'receipt' => [['order'], '~ (?:goods receipts?|receipts?|received on|who (?:\w+ ){0,2}received|received by|(?:mali|mallari) kim|kim (?:mali |mallari )?qebul (?:edib|etdi|etmisdi|elib)|кто (?:\w+ )?(?:принял|получил)|кем (?:\w+ )?принят\w*|mal qebul\w*|qebul akt\w*|qebul tarix\w*|приемк\w*|при[её]мк\w*|gr) ~u'],
        'schedule' => [['order'], '~ (?:schedule\w*|partial\w*|part deliver\w*|in parts|hisse\w*|qrafik\w*|частичн\w*|график\w*|по частям|первая поставк\w*|first deliver\w*|next deliver\w*|следующая поставк\w*|ilk catdirilma|novbeti catdirilma) ~u'],
        'category' => [['rfq', 'requisition'], '~ (?:category|categories|kateqoriya\w*|категори\w*) ~u'],
        'buyer' => [['order', 'rfq', 'market'], '~ (?:buyer|client contact|contact person|our contact|contact on|elaqe sexs\w*|kontakt sexs\w*|контактн\w* лиц\w*|alici\w*|покупател\w*|закупщик\w*|customer|musteri\w*|клиент\w*|заказчик\w*|who opened|who created|who placed|kim acib|kim yaradib|kim sifaris\w*|kim verib|who ordered|who bought|kim alib|alan kim\w*|alani kim\w*|кто купил\w*|кто создал|кто открыл|кто заказал|кто оформил|кто разместил) ~u'],
        'supplier' => [['order', 'invoice', 'contract', 'market'], '~ (?:supplier\w*|с кем|with whom|who (?:is it|was it) with|kimle|kiminle|vendor\w*|postavs\w*|techizatci\w*|tedarukcu\w*|поставщик\w*|kimden\w*|kime (?:verilib|gonderilib|verildi|aid\w*|mexsus\w*)|kimindir|kimin\w* (?:fakturasi|sifarisi)\w*|whose|чей|чья|чь[её]|hansi firma\w*|from whom|to whom|which company|у кого|от кого|кому) ~u'],
        'store' => [['market'], '~ (?:store|shop|magaza\w*|магазин\w*|satici\w*|seller|продав\w*) ~u'],
        'ref' => [['invoice'], '~ (?:ref|refs|reference\w*|own number|their number|own invoice number|their invoice number|supplier s (?:own )?(?:invoice )?number|(?:invoice )?number (?:did|does|has) the (?:supplier|vendor) (?:put|use|give|write)\w*|supplier invoice number|vendor s (?:own )?(?:invoice )?number|oz nomre\w*|techizatcinin nomre\w*|faktura nomresi|номер сч[её]та поставщик\w*|собственн\w* номер|istinad\w*|номер поставщик\w*|внутренн\w* номер) ~u'],
        'order' => [['invoice', 'contract'], '~ (?:which (?:order|po)|what order|hansi (?:zakaz|sifaris)\w*|zakaza aid\w*|sifarise aid\w*|aiddir|по какому заказу|к какому заказу|какому заказу|related order|for which order) ~u'],
        'tax' => [['order', 'invoice'], '~ (?:tax|vat|edv|ндс|налог\w*|vergi\w*) ~u'],
        'terms' => [['order', 'invoice', 'rfq', 'contract'], '~ (?:payment term\w*|terms of payment|odenis sert\w*|sertler\w*|услови\w* оплат\w*|оплат\w* через|nece gune pul|pul kecir\w*|через сколько дней|net \d+) ~u'],
        'place' => [['order', 'rfq', 'market'], '~ (?:deliver\w* (?:to|address|location|place|site)|where (?:\S+ ){0,4}(?:supposed to be|to be|meant to be) (?:deliver|ship|sent|brought)\w*|where (?:do|does|should|must|shall) (?:we|i|they|it) (?:have to |need to )?(?:deliver|ship|send|bring|take)|deliver (?:\S+ ){1,2}to|(?:hara|haraya) (?:\S+ )?(?:catdir|apar|gonder|getir)\w*|куда (?:\w+ )?(?:достав|везти|отвез|привез|отправ)\w*|ship (?:it|them) to|(?:where s|wheres) it (?:going|headed|heading|bound)|where (?:to|does it go|is it going|is it headed|is it heading|is it bound|do i ship|does it ship|will it (?:go|end up)|does it end up)|destination|which city|what city|city|seher\w*|hara|haraya|unvan\w*|адрес\w*|куда|город\w*|catdirilma yer\w*|место поставк\w*|kuda|dostavk\w*|adres\w*) ~u'],
        'expected' => [['order', 'rfq'], '~ (?:expected|due|eta|getirmeli\w*|gelmeli\w*|delivery deadline|deadline for (?:the )?delivery|deliver(?:ed)? by when|срок доставк\w*|ne vaxt getirecek\w*|arrival date|delivery date|when (?:will|is|does) it (?:arriv\w*|deliver\w*|due|come|get here)|ne vaxt catacaq|ne vaxt gelecek|ne vaxt catdirilacaq|ne vaxt gozlenilir|ne vaxt catdirilmalidir|catdirilmali\w*|catdirmali\w*|catdirmaq lazim\w*|ne vaxt catmalidir|ne vaxt gelmelidir|ne vaxt teslim\w*|catdirilma tarix\w*|catdirma tarix\w*|tehvil tarix\w*|gozlenilen tarix\w*|срок поставк\w*|дата поставк\w*|ожида\w*|когда (?:\w+ )?(?:привез\w*|достав\w*|ждать|будет|придет|прид[её]т|прибуд\w*)) ~u'],
        'due' => [['invoice'], '~ (?:due|overdue|past due|late|просроч\w*|gecik\w*|vaxti kec\w*|muddeti kec\w*|son odenis tarix\w*|odenis tarix\w*|son odeme\w*|odeme tarix\w*|odeme muddet\w*|срок оплат\w*|когда (?:надо )?оплат\w*|until when pay) ~u'],
        'issued' => [['order'], '~ (?:sent to the supplier|sent|issued|bize (?:\S+ )?(?:gonderib|gonderdi|gonderiblar|gonderibler|yollayib)\w*|verilib|verildi|gonderil\w*|gonderdik|gonderm\w*|gonderdi\w*|yollam\w*|yolladi\w*|отправлен\w* поставщик\w*|отправ\w*|выдан\w*) ~u'],
        'issuedon' => [['invoice'], '~ (?:issued|invoice date|date of the invoice|hesab tarix\w*|kesilib|дата сч[её]та|выставлен\w*) ~u'],
        'ack' => [['order', 'market'], '~ (?:acknowledg\w*|accepted|confirm\w*|подтвержд\w*|tesdiqlemis\w*|tesdiqleyib|qebul (?:etmis|edib|olunub)\w*|подтверд\w*|принял\w*|принят\w*) ~u'],
        'shipped' => [['order'], '~ (?:shipped|ship date|dispatch\w*|yukleme tarix\w*|yuklenib|yuklendi|yola salinma tarix\w*|mali (?:\S+ )?(?:ne vaxt )?gonderib\w*|дата отгрузк\w*|отгрузк\w*|yola cix\w*|yola sal\w*|yola dus\w*|yola duş\w*|отгруж\w*|отгрузил\w*) ~u'],
        'ready' => [['market'], '~ (?:ready|hazir\w*|готов\w*|yigilib|yigildi|yigilmis\w*|packed|собран\w*) ~u'],
        'delivered' => [['order', 'market'], '~ (?:arriv\w*|delivered|received|hand\w* over|handing over|catdi|catib|catdiril(?:ib|di|mis|ibdir)\w*|gelib|gelib catdi|teslim\w*|доставлен\w*|доставил\w*|пришл\w*|получ\w*|привезл\w*) ~u'],
        'sender' => [['invoice'], '~ (?:who (?:\w+ ){0,4}(?:sent|submitted|uploaded|filed|raised)|sent by|submitted by|uploaded by|kim (?:\w+ )?(?:gonderib|gonderdi|yukleyib|teqdim edib|kesib)|gonderen\w*|кто (?:\w+ ){0,3}(?:отправил|прислал|выставил|загрузил)\w*|кем (?:отправлен|выставлен|загружен)\w*) ~u'],
        'credit' => [['invoice'], '~ (?:credit\w*|kredit\w*|кредит\w*) ~u'],
        'forapproval' => [['order'], '~ (?:tesdiqe\w*|for approval|to approval|on approval|approval request\w*|requested (?:the )?approval|на утверждени\w*|на согласовани\w*|на одобрени\w*|na utverzhdeni\w*|na soglasovani\w*) ~u'],
        // "the invoice for PO-…", "sifarişin fakturası", "счёт по заказу": the invoices of the order.
        'orderinv' => [['order'], '~ (?:invoic\w*|faktur\w*|qaime\w*|сч[её]т\w*|schet\w*|инвойс\w*) ~u'],
        'paid' => [['invoice', 'order'], '~ (?:paid|odemis\w*|odenib|odenil\w*|оплачен\w*|оплатил\w*|pul kocur\w*) ~u'],
        'approved' => [['invoice', 'requisition', 'order'], '~ (?:approv\w*|tesdiq\w*|утверд\w*|одобр\w*|визир\w*|завизир\w*|согласова\w*|sign(?:ed)? off\w*|signoff|okay\w*|okd|ok d|gave (?:the |it the |it an |an )?ok\w*|go ?ahead|green ?light\w*|rubber ?stamp\w*|decided|qerar\w*) ~u'],
        'cancelled' => [['order', 'market', 'rfq'], '~ (?:cancel\w*|legv\w*|отмен\w*) ~u'],
        'note' => [['market', 'rfq'], '~ (?:note|notes|qeyd\w*|примечан\w*|комментар\w*|requirement\w*|teleb\w*|требован\w*) ~u'],
        'created' => [['order', 'invoice', 'rfq', 'contract', 'requisition', 'market'], '~ (?:created|placing|yaradil\w*|создан\w*|оформлен\w*|оформил\w*|размещ[её]н\w*|opened|acilib|when was it made|placed|put in|sifaris verilib|ne vaxt verilib|ne vaxt (?:sifaris )?(?:etmisem|etmisik|etdim|etdik|vermisem|vermisik|verdim|verdik)|when did (?:i|we) (?:order|place|buy)\w*|when (?:was it|were they) ordered|когда (?:я |мы )?(?:его |её |ее |это )?(?:заказал\w*|оформил\w*)) ~u'],
        'total' => [['order', 'invoice', 'contract', 'requisition', 'market'], '~ (?:total|amount|nece manat\w*|manatliq\w*|neceye|neçəyə|kaca|сколько (?:он |она |это )?стоит|на какую сумму|mebleg\w*|cemi|сумм\w*|на сколько(?! дн)|итого\w*|итог(?!е )\w*|стоимост\w*|value|deyer\w*|how much|ne qeder|сколько стоит) ~u'],
        'items' => [['order', 'invoice', 'rfq', 'contract', 'requisition', 'market'], '~ (?:what s in it|whats in it|what is in it|icinde ne var|ne var icinde|что в н[её]м|что внутри|items?|positions?|lines?|setir\w*|setr\w*|bend\w*|pozisiya\w*|строк\w*|mallar\w*|mehsullar\w*|xidmet\w*|services?|позици\w*|товар\w*|услуг\w*|what (?:did i order|is on|is in|s on|s in)|ne var|nə var|состав\w*|names|what s in|what is ordered) ~u'],
    ];

    /** Labels in Azerbaijani and Russian (the rest through the site's translations). */
    private const T = [
        'You have no invoices yet.' => ['az' => 'Hələ heç bir hesab-fakturanız yoxdur.', 'ru' => 'У вас пока нет счетов.'],
        'Every invoice of yours is paid.' => ['az' => 'Bütün hesab-fakturalarınız ödənilib.', 'ru' => 'Все ваши счета оплачены.'],
        'Marketplace order' => ['az' => 'Bazar sifarişi', 'ru' => 'Заказ маркетплейса'],
        'A marketplace order has no expected delivery date; the seller marks it ready and then delivered.' => ['az' => 'Bazar sifarişinin gözlənilən çatdırılma tarixi yoxdur: satıcı onu əvvəlcə hazır, sonra çatdırılmış kimi qeyd edir.', 'ru' => 'У заказа маркетплейса нет ожидаемой даты доставки: продавец отмечает его готовым, затем доставленным.'],
        'The deadline has passed: :n days ago.' => ['az' => 'Son tarix keçib: :n gün əvvəl.', 'ru' => 'Срок прошёл: :n дн. назад.'],
        'Still open for quotations: :n days left.' => ['az' => 'Təkliflər hələ qəbul olunur: :n gün qalıb.', 'ru' => 'Предложения ещё принимаются: осталось :n дн.'],
        'Sealed bids' => ['az' => 'Qapalı təkliflər', 'ru' => 'Закрытые цены'],
        ':n days past the due date.' => ['az' => 'Ödəmə tarixindən :n gün keçib.', 'ru' => 'Срок оплаты прошёл :n дн. назад.'],
        'It is not in a payment run yet.' => ['az' => 'Hələ heç bir ödəniş paketinə daxil edilməyib.', 'ru' => 'Он ещё не включён в платёжный пакет.'],
        'Signed by' => ['az' => 'İmzalayan', 'ru' => 'Подписал'],
        'Answered by' => ['az' => 'Cavab verən', 'ru' => 'Ответил'],
        ':n days between :from and :to' => ['az' => ':from ilə :to arasında :n gün', 'ru' => ':n дн. между :from и :to'],
        'Not yet; :n days since it was created (:date).' => ['az' => 'Hələ yox; yaradılandan (:date) :n gün keçib.', 'ru' => 'Ещё нет; с создания (:date) прошло :n дн.'],
        'Service act' => ['az' => 'Xidmət aktı', 'ru' => 'Акт об оказании услуг'],
        'Delivery site' => ['az' => 'Çatdırılma məntəqəsi', 'ru' => 'Площадка доставки'],
        'Contact person' => ['az' => 'Əlaqə şəxsi', 'ru' => 'Контактное лицо'],
        'Receiving hours' => ['az' => 'Qəbul saatları', 'ru' => 'Часы приёмки'],
        'Address' => ['az' => 'Ünvan', 'ru' => 'Адрес'],
        'Warehouse' => ['az' => 'Anbar', 'ru' => 'Склад'],
        'Keeper' => ['az' => 'Anbardar', 'ru' => 'Кладовщик'],
        'Lead time (days)' => ['az' => 'Çatdırılma müddəti (gün)', 'ru' => 'Срок поставки (дней)'],
        'Stock' => ['az' => 'Stok', 'ru' => 'Остаток'],
        'Minimum order' => ['az' => 'Minimum sifariş', 'ru' => 'Минимальный заказ'],
        'On hand' => ['az' => 'Anbarda', 'ru' => 'В наличии'],
        'Reserved' => ['az' => 'Rezerv', 'ru' => 'Зарезервировано'],
        'Free' => ['az' => 'Sərbəst', 'ru' => 'Свободно'],
        'Period' => ['az' => 'Dövr', 'ru' => 'Период'],
        'accepted' => ['az' => 'qəbul edilib', 'ru' => 'принято'],
        'claimed' => ['az' => 'bildirilib', 'ru' => 'заявлено'],
        'Decided by' => ['az' => 'Qərar verən', 'ru' => 'Решение принял'],
        'Decision note' => ['az' => 'Qərar qeydi', 'ru' => 'Комментарий к решению'],
        'I cannot tell this from the record: :part' => ['az' => 'Bunu qeyddən deyə bilmirəm: :part', 'ru' => 'Этого я не могу сказать по записи: :part'],
        'Signed' => ['az' => 'İmzalanıb', 'ru' => 'Подписан'],
        'Supplier' => ['az' => 'Təchizatçı', 'ru' => 'Поставщик'],
        'Rating' => ['az' => 'Reytinq', 'ru' => 'Рейтинг'],
        'City' => ['az' => 'Şəhər', 'ru' => 'Город'],
        'Contact' => ['az' => 'Əlaqə', 'ru' => 'Контакт'],
        'Phone' => ['az' => 'Telefon', 'ru' => 'Телефон'],
        'Status' => ['az' => 'Status', 'ru' => 'Статус'],
        'Legal name' => ['az' => 'Hüquqi adı', 'ru' => 'Юридическое название'],
        'Purchase order' => ['az' => 'Satınalma sifarişi', 'ru' => 'Заказ на закупку'],
        'Buyer' => ['az' => 'Alıcı', 'ru' => 'Покупатель'],
        'Owner' => ['az' => 'Məsul şəxs', 'ru' => 'Ответственный'],
        'Requester' => ['az' => 'Tələb edən', 'ru' => 'Инициатор'],
        'Total' => ['az' => 'Cəmi', 'ru' => 'Итого'],
        'Tax' => ['az' => 'Vergi (ƏDV)', 'ru' => 'Налог (НДС)'],
        'Payment terms' => ['az' => 'Ödəniş şərtləri', 'ru' => 'Условия оплаты'],
        'Delivery location' => ['az' => 'Çatdırılma yeri', 'ru' => 'Место поставки'],
        'Deliver to' => ['az' => 'Çatdırılma ünvanı', 'ru' => 'Адрес доставки'],
        'Expected delivery' => ['az' => 'Gözlənilən çatdırılma', 'ru' => 'Ожидаемая поставка'],
        'Due date' => ['az' => 'Son ödəniş tarixi', 'ru' => 'Срок оплаты'],
        'Sent to the supplier' => ['az' => 'Təchizatçıya göndərilib', 'ru' => 'Отправлен поставщику'],
        'Invoice date' => ['az' => 'Hesab-fakturanın tarixi', 'ru' => 'Дата счёта'],
        'Accepted by the supplier' => ['az' => 'Təchizatçı qəbul edib', 'ru' => 'Принят поставщиком'],
        'Confirmed by the store' => ['az' => 'Mağaza təsdiqləyib', 'ru' => 'Подтверждён магазином'],
        'Shipped' => ['az' => 'Yola salınıb', 'ru' => 'Отгружен'],
        'Ready' => ['az' => 'Hazırdır', 'ru' => 'Готов'],
        'Delivered' => ['az' => 'Çatdırılıb', 'ru' => 'Доставлен'],
        'Paid' => ['az' => 'Ödənilib', 'ru' => 'Оплачен'],
        'Approved by' => ['az' => 'Təsdiqləyən', 'ru' => 'Утвердил'],
        'Decided' => ['az' => 'Qərar tarixi', 'ru' => 'Дата решения'],
        'Approvals' => ['az' => 'Təsdiqlər', 'ru' => 'Согласования'],
        'Financial review' => ['az' => 'Maliyyə yoxlaması', 'ru' => 'Финансовая проверка'],
        'Award justification' => ['az' => 'Seçimin əsaslandırması', 'ru' => 'Обоснование выбора'],
        'Early payment discount' => ['az' => 'Tez ödəniş endirimi', 'ru' => 'Скидка за досрочную оплату'],
        'if paid within :n days' => ['az' => ':n gün ərzində ödənilərsə', 'ru' => 'при оплате в течение :n дн.'],
        'Credit note' => ['az' => 'Kredit-nota', 'ru' => 'Кредит-нота'],
        'Goods receipts' => ['az' => 'Mal qəbulları', 'ru' => 'Приёмки'],
        'Delivery schedule' => ['az' => 'Çatdırılma qrafiki', 'ru' => 'График поставок'],
        'First delivery' => ['az' => 'İlk çatdırılma', 'ru' => 'Первая поставка'],
        'Next delivery' => ['az' => 'Növbəti çatdırılma', 'ru' => 'Следующая поставка'],
        'Second lowest' => ['az' => 'İkinci ən ucuz', 'ru' => 'Второе по дешевизне'],
        'Second highest' => ['az' => 'İkinci ən baha', 'ru' => 'Второе по дороговизне'],
        'Winner\'s delivery days' => ['az' => 'Qalibin çatdırılma müddəti (gün)', 'ru' => 'Срок поставки победителя (дней)'],
        'Cancelled' => ['az' => 'Ləğv edilib', 'ru' => 'Отменён'],
        'Reason' => ['az' => 'Səbəb', 'ru' => 'Причина'],
        'Note' => ['az' => 'Qeyd', 'ru' => 'Примечание'],
        'Requirements' => ['az' => 'Tələblər', 'ru' => 'Требования'],
        'Created' => ['az' => 'Yaradılıb', 'ru' => 'Создан'],
        'Supplier reference' => ['az' => 'Təchizatçının nömrəsi', 'ru' => 'Номер поставщика'],
        'Deadline' => ['az' => 'Son tarix', 'ru' => 'Срок подачи'],
        'Needed by' => ['az' => 'Lazım olduğu tarix', 'ru' => 'Нужно к'],
        'Budget' => ['az' => 'Büdcə', 'ru' => 'Бюджет'],
        'Invited suppliers' => ['az' => 'Dəvət olunan təchizatçılar', 'ru' => 'Приглашённые поставщики'],
        'Quotations' => ['az' => 'Təkliflər', 'ru' => 'Предложения'],
        'Your quotation' => ['az' => 'Sizin təklifiniz', 'ru' => 'Ваше предложение'],
        'Valid until' => ['az' => 'Qüvvədədir', 'ru' => 'Действительно до'],
        'Delivery days' => ['az' => 'Çatdırılma müddəti (gün)', 'ru' => 'Срок поставки (дней)'],
        'Category' => ['az' => 'Kateqoriya', 'ru' => 'Категория'],
        'Justification' => ['az' => 'Əsaslandırma', 'ru' => 'Обоснование'],
        'Ceiling' => ['az' => 'Tavan məbləğ', 'ru' => 'Потолок'],
        'Released' => ['az' => 'İstifadə olunub', 'ru' => 'Освоено'],
        'Reorder at' => ['az' => 'Yenidən sifariş həddi', 'ru' => 'Точка заказа'],
        'Fill up to' => ['az' => 'doldurma həddi', 'ru' => 'пополнять до'],
        'not set' => ['az' => 'təyin edilməyib', 'ru' => 'не задано'],
        'Remaining' => ['az' => 'Qalıb', 'ru' => 'Остаток'],
        'Open to the catalogue' => ['az' => 'Kataloqa açıqdır', 'ru' => 'Открыт для каталога'],
        'Catalogue order limit' => ['az' => 'Kataloq sifarişi limiti', 'ru' => 'Лимит каталожного заказа'],
        'Starts' => ['az' => 'Başlayır', 'ru' => 'Начало'],
        'Ends' => ['az' => 'Bitir', 'ru' => 'Окончание'],
        'Store' => ['az' => 'Mağaza', 'ru' => 'Магазин'],
        'Items' => ['az' => 'Mallar', 'ru' => 'Позиции'],
        'Quantity' => ['az' => 'Miqdar', 'ru' => 'Количество'],
        'Unit price' => ['az' => 'Vahid qiyməti', 'ru' => 'Цена за единицу'],
        'Line total' => ['az' => 'Sətir cəmi', 'ru' => 'Итого по строке'],
        'yes' => ['az' => 'bəli', 'ru' => 'да'],
        'no' => ['az' => 'xeyr', 'ru' => 'нет'],
        'not yet' => ['az' => 'hələ yox', 'ru' => 'ещё нет'],
        'Invited suppliers who have not quoted' => ['az' => 'Dəvət olunub, hələ təklif verməyən təchizatçılar', 'ru' => 'Приглашённые поставщики без предложения'],
        'none' => ['az' => 'yoxdur', 'ru' => 'нет'],
        'no order yet' => ['az' => 'hələ sifariş yoxdur', 'ru' => 'заказа ещё нет'],
        'days' => ['az' => 'gün', 'ru' => 'дн.'],
        'Not shown to your role' => ['az' => 'Rolunuza göstərilmir', 'ru' => 'Не показывается вашей роли'],
        'Yes, your quotation won.' => ['az' => 'Bəli, sizin təklifiniz qalib gəlib.', 'ru' => 'Да, ваше предложение победило.'],
        'No, another supplier was chosen.' => ['az' => 'Xeyr, başqa təchizatçı seçilib.', 'ru' => 'Нет, выбран другой поставщик.'],
        'No winner has been chosen yet.' => ['az' => 'Qalib hələ seçilməyib.', 'ru' => 'Победитель ещё не выбран.'],
        'The prices of a sealed request open when quoting closes.' => ['az' => 'Qapalı sorğunun qiymətləri təklif qəbulu bağlananda açılır.', 'ru' => 'Цены закрытого запроса открываются после окончания приёма предложений.'],
        'No quotation yet.' => ['az' => 'Hələ təklif yoxdur.', 'ru' => 'Предложений пока нет.'],
        'Open the record' => ['az' => 'Sənədi açın', 'ru' => 'Открыть документ'],
        ':n days left' => ['az' => ':n gün qalıb', 'ru' => 'осталось :n дн.'],
        ':n days ago' => ['az' => ':n gün keçib', 'ru' => 'прошло :n дн.'],
        'Days' => ['az' => 'Gün', 'ru' => 'Дней'],
        'Used' => ['az' => 'İstifadə faizi', 'ru' => 'Использовано'],
        'Cheapest' => ['az' => 'Ən ucuz', 'ru' => 'Самое дешёвое'],
        'Over the budget' => ['az' => 'Büdcədən yuxarı', 'ru' => 'Выше бюджета'],
        'Within the budget' => ['az' => 'Büdcə daxilində', 'ru' => 'В пределах бюджета'],
        'Dearest' => ['az' => 'Ən bahalı', 'ru' => 'Самое дорогое'],
        'Average' => ['az' => 'Orta', 'ru' => 'Среднее'],
        'Difference' => ['az' => 'Fərq', 'ru' => 'Разница'],
        'Fastest delivery' => ['az' => 'Ən tez çatdırılma', 'ru' => 'Самый короткий срок поставки'],
        'Average delivery time' => ['az' => 'Orta çatdırılma müddəti', 'ru' => 'Средний срок поставки'],
        'Latest scorecard' => ['az' => 'Son qiymətləndirmə kartı', 'ru' => 'Последний скоркард'],
        'Score' => ['az' => 'Bal', 'ru' => 'Оценка'],
        'Quality' => ['az' => 'Keyfiyyət', 'ru' => 'Качество'],
        'Delivery' => ['az' => 'Çatdırılma', 'ru' => 'Поставка'],
        'Price' => ['az' => 'Qiymət', 'ru' => 'Цена'],
        'Service' => ['az' => 'Xidmət', 'ru' => 'Сервис'],
        'Open actions' => ['az' => 'Açıq tədbirlər', 'ru' => 'Открытые действия'],
        'Due' => ['az' => 'Son tarix', 'ru' => 'Срок'],
        'Documents' => ['az' => 'Sənədlər', 'ru' => 'Документы'],
        'Expires' => ['az' => 'Bitmə tarixi', 'ru' => 'Истекает'],
        'Accounts' => ['az' => 'Hesablar', 'ru' => 'Аккаунты'],
        'Field workers' => ['az' => 'Sahə işçiləri', 'ru' => 'Выездные сотрудники'],
        'Since' => ['az' => 'Sistemdədir', 'ru' => 'В системе с'],
        'Sent by' => ['az' => 'Göndərən', 'ru' => 'Отправил'],
        'Credit notes' => ['az' => 'Kredit notları', 'ru' => 'Кредит-ноты'],
        'Sent for approval by' => ['az' => 'Təsdiqə göndərən', 'ru' => 'Отправил на утверждение'],
        'Quotation sent' => ['az' => 'Təklif göndərilib', 'ru' => 'Предложение отправлено'],
        'Created by' => ['az' => 'Yaradan', 'ru' => 'Создал'],
        'Pay on' => ['az' => 'Ödəniş tarixi', 'ru' => 'Дата оплаты'],
        'Planned pay date (the run is still a draft)' => ['az' => 'Planlaşdırılan ödəniş tarixi (paket hələ qaralamadır)', 'ru' => 'Плановая дата оплаты (пакет ещё черновик)'],
        'Invoices' => ['az' => 'Hesab-fakturalar', 'ru' => 'Счета'],
        'Asked by' => ['az' => 'Sifariş edən', 'ru' => 'Запросил'],
        'Assigned to' => ['az' => 'İcraçı', 'ru' => 'Исполнитель'],
        'Request for quotation' => ['az' => 'Təklif sorğusu', 'ru' => 'Запрос котировок'],
        'Contract' => ['az' => 'Müqavilə', 'ru' => 'Договор'],
        'Accepted' => ['az' => 'Qəbul edilib', 'ru' => 'Принят'],
        'Submitted' => ['az' => 'Təqdim edilib', 'ru' => 'Отправлено'],
        'Title' => ['az' => 'Ad', 'ru' => 'Название'],
        'Findings' => ['az' => 'Nəticələr', 'ru' => 'Выводы'],
        'Release order' => ['az' => 'Çağırış sifarişi', 'ru' => 'Заказ по договору'],
        'Payment run' => ['az' => 'Ödəniş paketi', 'ru' => 'Платёжный пакет'],
        'Field assessment' => ['az' => 'Sahə qiymətləndirməsi', 'ru' => 'Выездная оценка'],
        'Approved' => ['az' => 'Təsdiqlənib', 'ru' => 'Утверждено'],
        'Winner' => ['az' => 'Qalib', 'ru' => 'Победитель'],
        'Stand-ins' => ['az' => 'Əvəzedicilər', 'ru' => 'Замещающие'],
        'No stand-in is set.' => ['az' => 'Əvəzedici təyin edilməyib.', 'ru' => 'Замещающий не назначен.'],
        ':user is covered by :delegate from :from to :to' => ['az' => ':user əvəzinə :delegate təsdiqləyir: :from - :to', 'ru' => ':delegate замещает :user с :from по :to'],
    ];

    /**
     * Everyday ways of asking for one field, in the three languages, each read as the word the fields above know
     * ("when did the money go out?" is the payment date, "qarşı tərəf" the supplier, "крайний день оплаты" the due date).
     * The word is added to the question, never put in place of it.
     */
    private const CONCEPTS = [
        'paid' => '~ (?:money (?:\w+ )?(?:go|went|gone|leave|left|hit|reach|arrive)\w*|(?:did|was) (?:it|that|this) (?:get )?(?:paid|settled)|settled on|transferred|wire[ds]?|pul\w* (?:\S+ ){0,3}(?:kocur|kecir|kecib|dusub|gonderil|odenil)\w*|(?:kocurmus|kecirmis|kocurul|kecirilib)\w*|hesaba (?:duşub|dusub|kecib|gelib)\w*|деньги (?:\S+ ){0,2}(?:ушли|пришли|перевели|перечислил\w*|зачислил\w*|поступил\w*)|перечислил\w*|перевели|зачислен\w*|поступила оплата|оплата (?:прошла|пришла)) ~u',
        'due' => '~ (?:last day to pay|pay(?:ment)? (?:deadline|by when)|by when (?:do|should|must) (?:we|i) pay|son odenis gun\w*|odemek ucun son\w*|nece gune (?:qeder )?odenmeli\w*|ne vaxta qeder odenmeli\w*|крайн\w* (?:\S+ )?(?:срок|день|дата) оплат\w*|крайн\w* (?:день|срок|дата)|до какого (?:числа|дня) (?:\S+ ){0,3}(?:оплатить|оплачивать|платить|заплатить)|когда (?:\S+ )?(?:надо|нужно|должны) (?:\S+ )?(?:оплатить|заплатить)) ~u',
        'total' => '~ (?:the bill|how much (?:is|was|does|did) (?:it|that|this)|what (?:does|did) (?:it|that) (?:come|add) (?:to|up)|comes to|adds up|worth|cost of it|pul baximindan|neceye (?:basa )?gel\w*|ne qederlik\w*|qiymeti ne\w*|mebleg\w*|по деньгам|сколько (?:\S+ )?выходит|во сколько (?:\S+ )?обош\w*|сколько (?:\S+ )?стоит|на какую сумму|какая сумма) ~u',
        'supplier' => '~ (?:counterparty|counter party|other party|other side|which (?:company|firm)|what company|who (?:is|was) (?:it|that|this) (?:with|from)|qarsi teref\w*|hansi (?:sirket|firma|techizatci)\w*|kimle\w*|kiminle|kimden (?:gelir|alinib|gelib|alir\w*)|контрагент\w*|друг\w* сторон\w*|как\w* (?:компани|фирм)\w*|с кем|от кого) ~u',
        'needed' => '~ (?:when (?:do|did) they (?:need|want) it|by what date|by which date|needed by|(?:hansi|ne) tarix\w* (?:\S+ )?(?:catma|catdir|lazim|olmali|istey)\w*|catmasini istey\w*|ne vaxta lazim\w*|к какому (?:сроку|числу)|когда (?:\S+ )?(?:нужно|нужен|нужна|нужны|надо)|к какой дате) ~u',
        'approved' => '~ (?:who signed off|last sign\w*|final sign\w*|signature|imzani kim|son imza\w*|kim imzala\w*|kim razi\w*|razilig\w*|кто (?:\S+ )?(?:подписал|согласовал|одобрил|утвердил)\w*|последн\w* подпис\w*|чья подпись) ~u',
        'winner' => '~ (?:who got (?:it|the job|the contract|the order)|who did (?:it|they) go to|awarded|kime (?:\S+ )?(?:verdiler|verildi|verilib|getdi)|kim (?:\S+ )?(?:udub|qazanib|qalib)\w*|кому (?:\S+ ){0,2}(?:отдали|досталось|достался|ушел|ушёл|присудил\w*)|кто (?:\S+ ){0,2}(?:выиграл|победил|получил заказ)) ~u',
        'deliver to' => '~ (?:where (?:do|should|must|will|does|is) (?:\S+ ){1,2}(?:ship|send|deliver|take|bring|go|going|headed)|ship (?:it|them) where|hara (?:\S+ )?(?:gonder|catdir|tehvil|apar|getir|yolla)\w*|haraya (?:\S+ )?(?:gonder|catdir|tehvil|apar)\w*|kime (?:\S+ )?(?:tehvil|catdir)\w*|куда (?:\S+ ){0,2}(?:везти|доставить|отправить|отгрузить|привезти|отвезти)|адрес доставки) ~u',
        'expires' => '~ (?:runs (?:out|until|till)|valid (?:until|till)|good until|muddet\w* (?:\S+ )?(?:qurtar|bit|bitir)\w*|ne vaxt (?:qurtarir|bitir)|qurtarir|действует до|до какого (?:числа|времени) действ\w*|срок действия) ~u',
        'submitted' => '~ (?:handed (?:it )?in|turned (?:it )?in|tehvil ver\w*|teqdim et\w*|gonderdim|gondermisem|сдал\w*|отправил (?:е[её]|его)?) ~u',
    ];

    /** The question with the field words its everyday wording stands for added (CONCEPTS). */
    private function concepts(string $q): string
    {
        foreach (self::CONCEPTS as $word => $re) {
            if (preg_match($re, $q)) {
                $q .= $word.' ';
            }
        }

        return $q;
    }

    public function answer(User $user, string $question, string $lang): ?array
    {
        $this->lang = $lang;
        $q = AskService::plain($question);
        $q = $this->concepts($q);
        if ($standins = $this->standIns($user, $question, $q)) {
            return $standins;
        }
        // A release order, payment run or field assessment named by its number: the fields asked of it.
        if (preg_match('~\b(CR|PR|FA|CN|RFI|GR|SA)-([A-Z0-9-]*\d)\b~i', $question, $m)) {
            return $this->otherRecord($user, strtoupper($m[1]), strtoupper($m[0]), $q);
        }
        // "and when will it be paid?" after a payment run, release order or assessment: the same record.
        if (! preg_match('~\b[A-Za-z]{2,4}-[A-Za-z0-9-]*\d~', $question) && count(AskService::words($question)) <= 12) {
            $last = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', \App\Support\UserTime::now()->subMinutes(max(1, (int) config('services.assistant.context_minutes', 60))))->latest('id')->first();
            $prev = (string) (((array) ($last?->answer ?? []))['ctx']['record'] ?? '');
            if (preg_match('~^(CR|PR|FA|CN|RFI|GR|SA)-~', $prev, $p) && ($other = $this->otherRecord($user, $p[1], $prev, $q))) {
                return $other;
            }
        }
        [$kind, $row] = $this->record($user, $question, $q);
        if ($row === null) {
            return $this->payWhen($user, $question, $q, $lang) ?? $this->latestOne($user, $question, $q, $lang) ?? $this->fewRecords($user, $question, $q, $lang) ?? $this->supplierFields($user, $question, $q)
                ?? $this->placeFields($user, $q) ?? $this->offerFields($user, $q);
        }
        // "а сам заказ когда доставили?" on an invoice, "the order's delivery date": a field of the record this one is
        // linked to, when that kind is named and this one is not.
        $poOf = fn ($rfq) => PurchaseOrder::visibleTo($user)->where('rfq_id', $rfq->id)->where('status', '!=', 'cancelled')->latest('id')->first();
        $invoiceOf = fn ($po) => $po ? Invoice::visibleTo($user)->where('purchase_order_id', $po->id)->where('status', '!=', 'rejected')->latest('id')->first() : null;
        $links = [
            'invoice' => ['order' => fn ($r) => $r->purchase_order_id ? PurchaseOrder::visibleTo($user)->find($r->purchase_order_id) : null],
            'requisition' => ['rfq' => fn ($r) => $r->rfq_id ? Rfq::visibleTo($user)->find($r->rfq_id) : null,
                'order' => fn ($r) => $r->rfq_id && ($rfq = Rfq::visibleTo($user)->find($r->rfq_id)) ? $poOf($rfq) : null,
                'invoice' => fn ($r) => $r->rfq_id && ($rfq = Rfq::visibleTo($user)->find($r->rfq_id)) ? $invoiceOf($poOf($rfq)) : null],
            'order' => ['rfq' => fn ($r) => $r->rfq_id ? Rfq::visibleTo($user)->find($r->rfq_id) : null, 'invoice' => fn ($r) => $invoiceOf($r)],
            // "RFQ-… → kim qalib gəlib → fakturası ödənilib?": the order of the award, and its invoice.
            'rfq' => ['order' => fn ($r) => $poOf($r), 'invoice' => fn ($r) => $invoiceOf($poOf($r))],
        ];
        // "fakturası gəlib?", "а счёт по нему есть?", "is there a contract?": whether the record is there, and its card.
        $exists = (bool) preg_match('~ (?:gelib|gelibmi|gelmeyib|varmi|var mi|var|yoxdur|kesilib|есть|имеется|пришел|пришёл|пришла|выставлен\w*|is there|are there|any|has (?:it|one|the \w+) (?:come|arrived|been sent)|did (?:it|they|one) (?:come|arrive)|exist\w*) ~u', $q);
        $summary = false;
        if (isset($links[$kind]) && ! preg_match('~\b(?:MO|RFQ|PO|INV|CT|REQ)-~i', $question)) {
            foreach ($links[$kind] as $to => $find) {
                if (preg_match(self::KINDS[$to][4], $q) && ! preg_match(self::KINDS[$kind][4], $q) && $user->allowed($this->module($to))) {
                    $own = array_filter(self::FIELDS, fn ($f) => in_array($kind, $f[0], true) && preg_match($f[1], $q));
                    $theirs = array_filter(self::FIELDS, fn ($f) => in_array($to, $f[0], true) && preg_match($f[1], $q));
                    // The kind named ("sifarişin məbləği" after a requisition) has the field: its record answers, even when
                    // this one has a field of the same name.
                    $fieldOf = (bool) array_diff_key($theirs, ['rfqref' => 1, 'order' => 1, 'number' => 1, 'created' => 1]);
                    // "and its order?", "bəs sifarişi?", "а заказ?": the linked record named alone, its card.
                    $bare = ! $own && ! $fieldOf && count(AskService::words($question)) <= 4;
                    if (($fieldOf || (($exists || $bare) && ! $own)) && ($linked = $find($row))) {
                        [$kind, $row, $summary] = [$to, $linked, ! $fieldOf];
                        break;
                    }
                    // "fakturası gəlib?" when there is none: said so, not another field of this record.
                    if ($exists && ! $fieldOf && ! $own && ! $find($row)) {
                        return ['lang' => $lang, 'kind' => 'record', 'topic' => $kind, 'confident' => true, 'title' => $row->number.' - '.$this->t(self::KINDS[$kind][3]),
                            'text' => [$this->t(self::KINDS[$to][3]).': '.$this->t('none')], 'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [[$this->t(self::KINDS[$to][3]), $this->t('none')]], 'table' => null,
                            'ctx' => ['record' => $row->number, 'tool' => 'fields', 'fields' => ['none:'.$to]], 'route' => 'fields'];
                    }
                }
            }
        }
        $asked = [];
        foreach (self::FIELDS as $key => [$kinds, $re]) {
            if (in_array($kind, $kinds, true) && preg_match($re, $q)) {
                $asked[] = $key;
            }
        }
        // The selling side asks "whose order is it?", "kimin sifarişidir?", "чей это заказ?": the buyer, not themselves.
        if (in_array($user->role, ['supplier', 'supplier_worker', 'seller', 'market_worker'], true) && in_array($kind, ['order', 'market'], true)
            && in_array('supplier', $asked, true) && preg_match('~ (?:whose|kimin\w*|kimindir|чей|чья|чь[её]|who|kim|кто|от кого) ~u', $q)) {
            $asked = array_values(array_unique([...array_diff($asked, ['supplier']), 'buyer']));
        }
        // "MO-… what happened to it?", "nə olub?", "что с ним случилось?" of a cancelled record: when and why.
        if (! $asked && in_array($kind, ['order', 'market', 'rfq'], true) && ($row->status ?? null) === 'cancelled'
            && preg_match('~ (?:what happened|what s happened|whats happened|what went wrong|ne olub|ne oldu|ne bas verib|что случилось|что произошло|что с ним|что с н[её]й) ~u', $q)) {
            $asked = ['cancelled'];
        }
        // "why?", "what was the reason?", "səbəbi nə idi?", "почему?" of a cancelled or rejected record: the reason given.
        if (! $asked && preg_match('~ (?:why|reason\w*|how come|sebeb\w*|niye|niy[eə]|почему|причин\w*|из-за чего|за что) ~u', $q)) {
            $state = (string) ($row->status ?? '');
            $asked = match (true) {
                $state === 'cancelled' && in_array($kind, ['order', 'market', 'rfq'], true) => ['cancelled'],
                default => [],
            };
        }
        // A supplier's "RFQ-… qiyməti nə vaxta qədər göndərməliyəm?", "until when can I quote?": the deadline of quoting,
        // not the date the goods are needed by.
        if ($kind === 'rfq' && in_array($user->role, ['supplier', 'supplier_worker'], true) && in_array('needed', $asked, true)
            && preg_match('~ (?:send|submit|quote|quoting|offer|bid|gonder\w*|teqdim\w*|teklif\w*|qiymet\w*|ver(?:im|mek|meli\w*)|подать|подам|отправить|прислать|предложени\w*|котиров\w*|цен\w*) ~u', $q)) {
            $asked = array_values(array_unique([...array_diff($asked, ['needed']), 'deadline']));
        }
        // "How much did we save against the budget": the saving is AskStats's figure of the record.
        if (preg_match('~ (?:save|saved|saving\w*|qenaet\w*|qazanc\w*|эконом\w*|сэконом\w*) ~u', $q)) {
            return null;
        }
        // "Compare the quotes for RFQ-…": the side-by-side table of the quotes (AskData), sealed bids kept sealed there.
        if ($kind === 'rfq' && preg_match('~ (?:compare|comparison|muqayis\w*|tutusdur\w*|сравн\w*|сопостав\w*) ~u', $q)) {
            return null;
        }
        // "nə vaxt?", "when?", "кто?" alone after a field of this record ("ödənilib?" → "nə vaxt?"): the same fields again,
        // now with the date or the person.
        if (! $asked && count(AskService::words($question)) <= 3 && preg_match('~ (?:when|ne vaxt|ne zaman|когда|kogda|who|kim|кто|by whom|kim terefinden|кем) ~u', $q)) {
            $last = AssistantMessage::where('user_id', $user->id)->latest('id')->first();
            $ctx = (array) ($last?->answer['ctx'] ?? []);
            if (($ctx['tool'] ?? null) === 'fields' && ($ctx['record'] ?? null) === $row->number) {
                $asked = array_values(array_filter((array) ($ctx['fields'] ?? []), fn ($f) => isset(self::FIELDS[$f]) && in_array($kind, self::FIELDS[$f][0], true)));
            }
        }
        // "for how much?" from a supplier about a request: the price of their own quotation.
        $untilWhen = (bool) preg_match('~ (?:until when|till when|by when|how long (?:do|can) (?:i|we)|ne vaxta qeder|neceye qeder|haçana qeder|hacana qeder|до какого (?:числа|срока|времени)|до когда|когда последний срок) ~u', $q);
        if ($kind === 'rfq' && in_array($user->role, ['supplier', 'supplier_worker'], true) && $untilWhen) {
            $asked = array_values(array_unique([...array_diff($asked, ['needed', 'myquote']), 'deadline']));
        }
        if ($kind === 'rfq' && in_array($user->role, ['supplier', 'supplier_worker'], true) && ! $untilWhen && ! array_intersect($asked, ['myquote', 'quotes', 'quotestats', 'budget', 'deadline'])
            && preg_match('~ (?:how much|for how much|total|amount|price|ne qeder|neceye|mebleg\w*|qiymet\w*|сколько|на какую сумму|сумм\w*|цен\w*) ~u', $q)) {
            $asked[] = 'myquote';
        }
        $item = $this->item($kind, $row, $q);
        // "neçə gün qalıb?", "how many days left?", "сколько дней осталось?" with no date named: the date that counts down on
        // that kind of record (delivery of an order, payment of an invoice, quoting of an RFQ, end of a contract).
        $countdown = ['order' => 'expected', 'invoice' => 'due', 'rfq' => 'deadline', 'contract' => 'end', 'requisition' => 'needed'];
        if (! $asked && ! $item && isset($countdown[$kind]) && preg_match('~ (?:how many days|days|nece gun\w*|сколько (?:ещ[её] )?дн\w*|через сколько дн\w*) ~u', $q)
            && preg_match('~ (?:left|until|till|to go|remain\w*|qalib|qalir|qaldi|qalmis\w*|остал\w*|до срока|до конца|до дедлайна|через сколько) ~u', $q)
            && ! preg_match('~ (?:deliver\w*|promis\w*|lead|catdir\w*|soz ver\w*|достав\w*|постав\w*|обещ\w*) ~u', $q)) {
            $asked = [$countdown[$kind]];
        }
        if (! $asked && ! $item && ($summary || $exists || $this->latest)) {
            $asked = ['summary'];
        }
        if (! $asked && ! $item) {
            // A fact of the record no field above reads ("who picked it?", "neçə partiya ilə qəbul edilib?").
            return $this->factsOnly($user, $kind, $row, $question, $lang);
        }
        // Words that ask about the record as a whole are not a field: "status of", "where is" (the card answers).
        if (! $item && $asked === ['place'] && preg_match('~ (?:hara|haradadir|harda|where is|где) ~u', $q) && ! preg_match('~ (?:catdir\w*|deliver\w*|ship\w*|достав\w*|везти|везут|ед[её]т|направля\w*|going|headed|heading|bound|gedir|gedecek|aparil\w*|apar\w*|отвез\w*|отнест\w*|gonderil\w*|city|seher\w*|город\w*|адрес\w*|unvan\w*) ~u', $q)) {
            return null;
        }
        // "а самый дешёвый?" after "the dearest market order in November": the other end of the same ranking (AskStats),
        // not the cheapest line of that one order.
        if ($asked === ['maxline'] && ! $item && ! preg_match('~\b(?:MO|RFQ|PO|INV|CT|REQ)-~i', $question)) {
            $last = AssistantMessage::where('user_id', $user->id)->latest('id')->first();
            if (($last?->answer['ctx']['tool'] ?? null) === 'stats' && ! empty($last?->answer['ctx']['args']['sort'] ?? null)) {
                return null;
            }
        }
        // "how do I approve it?", "onu necə ləğv edim?", "как его отменить?": doing it, the steps of the handbook; not the
        // record's approvals or cancellation date.
        $raw = ' '.mb_strtolower(str_replace(['?', ',', '.', '!'], ' ', $question)).' ';
        if (! $item && $asked && ! array_diff($asked, ['approved', 'paid', 'cancelled', 'issued', 'ack', 'delivered', 'shipped', 'ready', 'forapproval', 'created'])
            && preg_match('~ (?:how (?:do|can|should|would) (?:i|we|you)|how to|necə|nətər|neter|nece edim|nece eleyim|как (?:\w+ ){0,2}\w+(?:ть|ться)|каким образом) ~u', $raw)) {
            return null;
        }
        // A supplier "confirms" an order; its approval chain is the buyer side's.
        if ($kind === 'order' && in_array('approved', $asked, true) && in_array('ack', $asked, true) && in_array($user->role, ['supplier', 'supplier_worker'], true)) {
            $asked = array_values(array_diff($asked, ['approved']));
        }
        $before = $asked;
        $asked = $this->narrow($kind, $asked, $q, (bool) $item);
        // A question in parts ("какой потолок и сколько ещё можно заказать?", "total, and the credit note?"): a field one
        // part asks alone is kept, even when a field of another part would take its place in one phrase.
        $parts = $this->parts($question);
        foreach (count($parts) > 1 ? $parts : [] as $p) {
            $pq = $this->concepts(AskService::plain($p));
            $mine = array_values(array_intersect(array_keys(array_filter(self::FIELDS, fn ($f) => in_array($kind, $f[0], true) && preg_match($f[1], $pq))), $before));
            $mine = $this->narrow($kind, $mine, $pq, (bool) $item);
            // "лимит и остаток", "limit and what is left": beside what is left, the limit is the contract's ceiling.
            if ($kind === 'contract' && $mine === ['catalogue'] && in_array('remaining', $asked, true)
                && ! preg_match('~ (?:catalog\w*|katalog\w*|каталог\w*|каталож\w*|per person|per order|at a time|one person|bir defe\w*|bir nefer\w*|bir sifaris\w*|за раз|на одного|на заказ) ~u', $pq)) {
                $mine = ['ceiling'];
            }
            if ($mine && ! array_intersect($mine, $asked)) {
                $asked = [...$asked, ...$mine];
            }
        }
        [$model, , $show, $label] = self::KINDS[$kind];
        $a = ['lang' => $lang, 'kind' => 'record', 'topic' => $kind, 'confident' => true, 'title' => $row->number.' - '.$this->t($label),
            'text' => [], 'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [], 'table' => null,
            'ctx' => ['record' => $row->number, 'tool' => 'fields', 'fields' => $asked], 'route' => 'fields'];
        if ($item) {
            $this->itemLines($a, $kind, $row, $item, $q, $user);
        }
        foreach ($asked as $key) {
            $this->field($a, $key, $kind, $row, $user, $q);
        }
        // "How many days until / since": from today to the date asked.
        if (preg_match('~ (?:how many days|days (?:left|until|since|ago|late|to go|remain\w*)|nece gun\w*|nece gundur|сколько (?:ещ[её] )?дн\w*|через сколько дн\w*) ~u', $q)) {
            $cols = ['needed' => $kind === 'rfq' ? 'required_by' : 'needed_by', 'expected' => 'expected_at', 'due' => 'due_on', 'deadline' => 'deadline_at', 'end' => 'ends_on', 'valid' => null];
            foreach ($asked as $key) {
                $col = $cols[$key] ?? null;
                if ($col && $row->{$col}) {
                    $d = \App\Support\UserTime::daysFromToday($row->{$col});
                    $a['text'][] = $d >= 0 ? $this->t(':n days left', [':n' => $d]) : $this->t(':n days ago', [':n' => -$d]);
                    $a['facts'][] = [$this->t('Days'), (string) abs($d)];
                }
            }
        }
        // The other part of a question that asks two things ("who approved it and when was it sent?").
        foreach (app(AskFacts::class)->ask($user, $kind, $row, $question, $lang, [...$asked, ...array_column($a['facts'], 0)]) as [$key, $label, $value]) {
            // The best-and-final round's label shares words with the deadline ("son təklif"): only when the round is named.
            if ($key === 'bafo' && ! preg_match(self::BAFO, $q)) {
                continue;
            }
            $a['facts'][] = [$label, $value];
            $a['text'][] = $label.': '.$value;
            $a['ctx']['fields'][] = $key;
        }
        // A part left is said only when fewer things were answered than the question has parts: a fact the whole question
        // found may answer it in words the part alone does not show.
        if (count($parts) > 1 && ! $item && ($open = $this->eachPart($a, $parts, $kind, $row, $user, $lang)) && $a['text'] && count(array_unique((array) $a['ctx']['fields'])) < count($parts)) {
            $a['text'][] = $this->t('I cannot tell this from the record: :part', [':part' => implode('; ', $open)]);
        }
        $this->daysOf($a, $kind, $row, $q);
        if (! $a['text'] && ! $a['table']) {
            return null;
        }
        if ($show && Route::has($show)) {
            $a['links'][] = [(string) $row->number, route($show, ['number' => $row->number])];
        }

        return $a;
    }

    /** The day each event of a record happened, by the key of the field or fact that shows it. */
    private const EVENT_DAYS = [
        'order' => ['created' => 'created_at', 'issued' => 'issued_at', 'ack' => 'acknowledged_at', 'shipped' => 'shipped_at', 'delivered' => 'delivered_at', 'receipt' => 'delivered_at'],
        'market' => ['created' => 'created_at', 'ack' => 'confirmed_at', 'confirmed' => 'confirmed_at', 'ready' => 'ready_at', 'delivered' => 'delivered_at', 'deliveredby' => 'delivered_at', 'pickedby' => 'ready_at'],
        'invoice' => ['issuedon' => 'issued_on', 'paid' => 'paid_at', 'decided' => 'decided_at', 'approved' => 'decided_at', 'created' => 'created_at'],
        'rfq' => ['created' => 'created_at', 'published' => 'published_at', 'closed' => 'closed_at', 'awarded' => 'awarded_at'],
        'requisition' => ['created' => 'created_at', 'submitted' => 'submitted_at', 'decided' => 'decided_at', 'approved' => 'decided_at'],
        'contract' => ['start' => 'starts_on', 'signed' => 'signed_at'],
    ];

    /**
     * "how many days from issuing to delivery?", "отгрузили сколько дней назад?", "сколько дней висит без подтверждения?":
     * the days between two events the answer shows, or since the one it shows; an event not yet happened counts from the
     * day the record was made. Dates that count down (due, expected, deadline) are counted above.
     */
    private function daysOf(array &$a, string $kind, $row, string $q): void
    {
        if (! preg_match('~ (?:how many days|how long|days (?:ago|since|passed|between)|nece gun\w*|nece gundur|ne qeder vaxt|сколько (?:ещ[её] |уже )?дн\w*|за сколько дн\w*|сколько времени|скольк\w* дней) ~u', $q)
            || in_array($this->t('Days'), array_column($a['facts'], 0), true)) {
            return;
        }
        $cols = self::EVENT_DAYS[$kind] ?? [];
        $shown = [];
        foreach (array_unique((array) $a['ctx']['fields']) as $key) {
            if (isset($cols[$key]) && ! isset($shown[$cols[$key]])) {
                $shown[$cols[$key]] = $row->{$cols[$key]} ?? null;
            }
        }
        // "from placing it to …", "yaradılandan …", "с момента оформления": the day it was made is one end.
        if (isset($cols['created']) && ! isset($shown[$cols['created']]) && preg_match('~ (?:plac\w*|creat\w*|made|ordered|opened|yarad\w*|sifaris ver\w*|acil\w*|оформ\w*|размещ\w*|созда\w*|заказал\w*) ~u', $q)) {
            $shown = [$cols['created'] => $row->{$cols['created']} ?? null] + $shown;
        }
        if (! $shown) {
            return;
        }
        $day = fn ($v) => \App\Support\UserTime::day($v);
        $set = array_filter(array_map($day, $shown));
        $between = preg_match('~ (?:between|from|took|take|it took|to the day|until it|till it|arasinda|qeder\w*|kimi|-dan|-den|cekib|cekdi|aldi|от|до|между|заняло|прошло от|ушло) ~u', $q);
        if ($between && count($set) >= 2) {
            sort($set);
            $n = (int) \Carbon\CarbonImmutable::parse(reset($set))->diffInDays(\Carbon\CarbonImmutable::parse(end($set)));
            $a['text'][] = $this->t(':n days between :from and :to', [':n' => $n, ':from' => \Carbon\CarbonImmutable::parse(reset($set))->format('d.m.Y'), ':to' => \Carbon\CarbonImmutable::parse(end($set))->format('d.m.Y')]);
            $a['facts'][] = [$this->t('Days'), (string) $n];

            return;
        }
        if ($set) {
            $d = -\App\Support\UserTime::daysFromToday(reset($set));
            $a['text'][] = $d >= 0 ? $this->t(':n days ago', [':n' => $d]) : $this->t(':n days left', [':n' => -$d]);
            $a['facts'][] = [$this->t('Days'), (string) abs($d)];

            return;
        }
        // Not happened yet ("висит без подтверждения"): the days since the record was made.
        if (count($shown) === 1 && ($made = $day($row->created_at ?? null))) {
            $d = -\App\Support\UserTime::daysFromToday($made);
            $a['text'][] = $this->t('Not yet; :n days since it was created (:date).', [':n' => $d, ':date' => \Carbon\CarbonImmutable::parse($made)->format('d.m.Y')]);
            $a['facts'][] = [$this->t('Days'), (string) $d];
        }
    }

    /**
     * The parts of a question that asks several things: split at "?", ",", ";", "+" and the words that join two asks
     * ("and", "və", "и", "а также", "həm də"). Parts with no word of their own (only the record's number) are left out.
     */
    private function parts(string $question): array
    {
        $parts = preg_split('~\s*(?:[?;,]|\s\+\s|\s(?:and also|and|also|plus|və|ve|həm də|hem de|habelə|habele|и|а также|а ещё|а еще|плюс)\s)\s*~iu', ' '.$question.' ') ?: [];
        $parts = array_map('trim', $parts);

        return array_values(array_filter($parts, fn ($p) => count(array_filter(AskService::words(preg_replace('~\b[A-Za-z]{2,4}-[A-Za-z0-9-]*\d\b~', ' ', $p)), fn ($w) => mb_strlen($w) > 1)) > 0));
    }

    /** Words that name the best-and-final round of a request ("son təklif raundu"), not its deadline ("son təklif tarixi"). */
    private const BAFO = '~ (?:best and final|best final|bafo|final round|son teklif (?:tur|raund|merhele)\w*|en yaxsi ve son teklif\w*|лучш\w* (?:и )?окончательн\w*|раунд\w*) ~u';

    /** Whose a record is, when a part asks only that ("kimin sçotudu", "whose request is it", "MO-… kim alıb"). */
    private const WHOSE = ['order' => 'buyer', 'invoice' => 'supplier', 'requisition' => 'requester', 'market' => 'buyer', 'rfq' => 'buyer', 'contract' => 'owner'];

    /** "who brought it, which day?": the day of what the part before asked about. */
    private const DAY_OF = ['deliveredby' => 'delivered', 'pickedby' => 'ready', 'receivedby' => 'receipt', 'requester' => 'created', 'buyer' => 'created'];

    /**
     * Each part of a question in parts gets its answer: a part no field and no fact has answered so far gets the fact its
     * words name alone; failing that, a part that asks only "whose", "how much" or "which day" gets the record's owner,
     * its total, or the day of what the part before it asked about. A part none of these fits is left unanswered, not
     * guessed.
     */
    private function eachPart(array &$a, array $parts, string $kind, $row, User $user, string $lang): array
    {
        $open = [];
        $selling = in_array($user->role, ['supplier', 'supplier_worker', 'seller', 'market_worker'], true);
        $prev = null;
        foreach ($parts as $p) {
            $pq = $this->concepts(AskService::plain($p));
            $fields = array_keys(array_filter(self::FIELDS, fn ($f) => in_array($kind, $f[0], true) && preg_match($f[1], $pq)));
            if ($fields) {
                $prev = end($fields);

                continue;
            }
            // "… and how many days left?": the days to or since the date another part asks, counted above.
            if (preg_match('~ (?:how many days|days (?:left|until|since|ago|late|to go|remain\w*)|nece gun\w*|nece gundur|сколько (?:ещ[её] )?дн\w*|на сколько дн\w*|через сколько дн\w*) ~u', $pq) && in_array($this->t('Days'), array_column($a['facts'], 0), true)) {
                continue;
            }
            // "status and total?", "в каком статусе и …": where the record stands.
            if (preg_match('~ (?:status\w*|veziyyet\w*|статус\w*|what stage|which stage|hansi merhele\w*|на каком этапе|where does it stand) ~u', $pq)) {
                if (! in_array($this->t('Status'), array_column($a['facts'], 0), true)) {
                    $model = self::KINDS[$kind][0];
                    $this->fact($a, 'Status', $this->t((string) ($model::STATUSES[$row->status] ?? $row->status)));
                    $a['ctx']['fields'][] = 'status';
                }
                $prev = 'status';

                continue;
            }
            $facts = app(AskFacts::class)->ask($user, $kind, $row, $p, $lang);
            if ($facts) {
                $have = [...(array) $a['ctx']['fields'], ...array_column($a['facts'], 0)];
                if (! array_filter($facts, fn ($f) => in_array($f[0], $have, true) || in_array($f[1], $have, true))) {
                    foreach ($facts as [$key, $label, $value]) {
                        $a['facts'][] = [$label, $value];
                        $a['text'][] = $label.': '.$value;
                        $a['ctx']['fields'][] = $key;
                    }
                }
                $prev = $facts[0][0];

                continue;
            }
            $key = match (true) {
                (bool) preg_match('~ (?:whose|kimin\w*|kimindir|чей|чья|чь[её]|kim alib|alan kim\w*|alani kim\w*|who bought|кто купил\w*|кто покупал\w*) ~u', $pq) => self::WHOSE[$kind] ?? null,
                preg_match('~ (?:how much|ne qeder\w*|neceye|nece manat\w*|сколько стоит|на сколько(?! дн)|на какую сумму|what is the total|what s the total) ~u', $pq) && ! preg_match('~ (?:days?|gun\w*|дн\w*|день|percent\w*|faiz\w*|процент\w*) ~u', $pq) => 'total',
                (bool) preg_match('~^ (?:\S+ )?(?:when|which day|what day|on what day|what date|ne vaxt|hansi gun\w*|hansi tarix\w*|когда|какого числа|в какой день)(?: \S+)? $~u', $pq) => self::DAY_OF[$prev] ?? null,
                default => null,
            };
            if ($key === 'supplier' && $kind === 'invoice' && $selling) {
                $key = null;
            }
            if ($key && isset(self::FIELDS[$key]) && in_array($kind, self::FIELDS[$key][0], true)) {
                if (! in_array($key, (array) $a['ctx']['fields'], true)) {
                    $this->field($a, $key, $kind, $row, $user, $pq);
                    $a['ctx']['fields'][] = $key;
                }
            } elseif (preg_match(self::ASKS, $pq)) {
                // A part that asks something this record does not tell: said, not dropped.
                $open[] = trim(preg_replace('~\s*\b[A-Za-z]{2,4}-[A-Za-z0-9-]*\d\b[-\w]*[:\s-]*~u', ' ', $p));
            }
            $prev = $key ?? $prev;
        }

        return $open;
    }

    /** The words that make a part of a question ask something. */
    private const ASKS = '~ (?:who|whom|whose|when|what|which|how|where|why|is it|are there|did|kim\w*|ne|nece\w*|neyin|hansi\w*|hara\w*|harada|niye|niy[eə]|nə|кто|кого|кем|чей|чья|когда|что|какой|какая|какие|каком|каких|скольк\w*|сколько|где|куда|почему|зачем|ли) ~u';

    /** The facts of a record (AskFacts) when no field of this class is asked: its answer, or null. */
    private function factsOnly(User $user, string $kind, $row, string $question, string $lang): ?array
    {
        $facts = app(AskFacts::class)->ask($user, $kind, $row, $question, $lang);
        $parts = $this->parts($question);
        if (! $facts && count($parts) < 2) {
            return null;
        }
        [, , $show, $label] = self::KINDS[$kind];
        $a = ['lang' => $lang, 'kind' => 'record', 'topic' => $kind, 'confident' => true, 'title' => $row->number.' - '.$this->t($label),
            'text' => [], 'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [], 'table' => null,
            'ctx' => ['record' => $row->number, 'tool' => 'fields', 'fields' => array_column($facts, 0)], 'route' => 'fields'];
        foreach ($facts as [, $l, $v]) {
            $a['facts'][] = [$l, $v];
            $a['text'][] = $l.': '.$v;
        }
        $open = count($parts) > 1 ? $this->eachPart($a, $parts, $kind, $row, $user, $lang) : [];
        // Nothing the question names is a fact of the record, or a part is left: the other ways of answering go first.
        if (! $a['text'] || ($open && ! $facts)) {
            return null;
        }
        if ($open && count(array_unique((array) $a['ctx']['fields'])) < count($parts)) {
            $a['text'][] = $this->t('I cannot tell this from the record: :part', [':part' => implode('; ', $open)]);
        }
        if ($show && Route::has($show)) {
            $a['links'][] = [(string) $row->number, route($show, ['number' => $row->number])];
        }

        return $a;
    }

    /**
     * "покажи заказ W0195", "W0204 sifarişim": the short end of a number written out whole ("PO-2026-W0195"), when the
     * words or the records this person can see leave one record it can be. Otherwise the question as it was.
     */
    public static function expand(User $user, string $question): string
    {
        if (! preg_match('~(?<![-\w])(W\d{3,6})\b~i', $question, $m)) {
            return $question;
        }
        $end = strtoupper($m[1]);
        $q = AskService::plain($question);
        $kinds = array_keys(array_filter(self::KINDS, fn ($k) => (bool) preg_match($k[4], $q)));
        if (in_array($user->role, ['seller', 'market_worker'], true) && in_array('order', $kinds, true)) {
            $kinds = ['market'];
        }
        $found = [];
        foreach ($kinds ?: array_keys(self::KINDS) as $kind) {
            if (! $user->allowed(['market' => 'marketplace', 'rfq' => 'rfqs', 'order' => 'orders', 'invoice' => 'invoices', 'contract' => 'contracts', 'requisition' => 'requisitions'][$kind])) {
                continue;
            }
            if ($number = self::KINDS[$kind][0]::visibleTo($user)->where('number', 'like', '%-'.$end)->value('number')) {
                $found[] = $number;
            }
        }

        return count($found) === 1 ? (string) preg_replace('~(?<![-\w])'.$m[1].'\b~i', $found[0], $question, 1) : $question;
    }

    /** The record the question names, or the record of the conversation; [kind, row] or [null, null]. Only a record this person can see. */
    private function record(User $user, string $question, string $q): array
    {
        $market = in_array($user->role, ['seller', 'market_worker'], true);
        if (preg_match('~\b(MO|RFQ|PO|INV|CT|REQ)-(?:\d{4}-)?([A-Z]?\d+)\b~i', $question, $m)) {
            $kind = ['MO' => 'market', 'RFQ' => 'rfq', 'PO' => 'order', 'INV' => 'invoice', 'CT' => 'contract', 'REQ' => 'requisition'][strtoupper($m[1])];
            $number = strtoupper($m[0]);

            return [$kind, self::KINDS[$kind][0]::visibleTo($user)->where('number', $number)->first()];
        }
        // The short end of a number ("W0204"): the kind from the words, or the one kind that has it.
        if (preg_match('~\b(W\d{3,6})\b~i', $question, $m)) {
            $end = strtoupper($m[1]);
            $kinds = array_keys(array_filter(self::KINDS, fn ($k) => (bool) preg_match($k[4], $q)));
            if ($market && in_array('order', $kinds, true)) {
                $kinds = ['market'];
            }
            $found = [];
            foreach ($kinds ?: array_keys(self::KINDS) as $kind) {
                if (! $user->allowed($this->module($kind))) {
                    continue;
                }
                if ($row = self::KINDS[$kind][0]::visibleTo($user)->where('number', 'like', '%-'.$end)->first()) {
                    $found[] = [$kind, $row];
                }
            }

            return count($found) === 1 ? $found[0] : [null, null];
        }
        // "My contract" when there is one: the one record of that kind this person has.
        // "My biggest PO", "ən böyük sifarişim": a superlative over the records is a figure of all of them (AskStats).
        $over = (bool) preg_match('~ (?:biggest|largest|smallest|most expensive|cheapest|latest|oldest|newest|first|last|en boyuk|en kicik|en bahali|en ucuz|en son|ilk|сам\w+ (?:больш|крупн|мал|дорог|дешев|послед|перв)\w*|крупнейш\w*|последн\w*) (?:\w+ ){0,1}(?:po|pos|order\w*|sifaris\w*|zakaz\w*|заказ\w*|invoice\w*|faktura\w*|сч[её]т\w*|contract\w*|muqavile\w*|договор\w*|rfq\w*|sorgu\w*|запрос\w*) ~u', $q);
        // "How many of my invoices are paid?", "сколько моих счетов": a count of them is a figure, even when there is one.
        $plural = (bool) preg_match('~ (?:how many|number of|count|nece|neche|сколько|invoices|orders|contracts|rfqs|requisitions|fakturalar\w*|qaimeler\w*|sifarisler\w*|muqavileler\w*|sorgular\w*|telebler\w*|счета|сч[её]тов|заказы|заказов|договоры|договоров|запросы|запросов|заявки|заявок) ~u', $q);
        if (! $over && ! $plural && preg_match('~ (?:my|our|menim|bizim|мо\w+|наш\w*) ~u', $q)) {
            $kinds = array_keys(array_filter(self::KINDS, fn ($k) => (bool) preg_match($k[4], $q)));
            if (count($kinds) === 1 && $user->allowed($this->module($kinds[0]))) {
                $query = self::KINDS[$kinds[0]][0]::visibleTo($user);
                if ($kinds[0] === 'contract' && ! $user->isSourcing()) {
                    $query->where('supplier_id', $user->supplier_id);
                } elseif (! in_array($user->role, ['supplier', 'supplier_worker', 'seller', 'market_worker'], true)) {
                    $owner = ['order' => 'buyer_id', 'rfq' => 'buyer_id', 'contract' => 'owner_id', 'requisition' => 'requester_id', 'market' => 'buyer_id'][$kinds[0]] ?? null;
                    $owner && $query->where($owner, $user->id);
                }
                if ((clone $query)->count() === 1) {
                    return [$kinds[0], $query->first()];
                }
            }
        }
        // "Şimal Elektrik ilə müqaviləmiz var?", "a contract with Kür?", or after a supplier's card "tavanı nə qədərdir?": the
        // one record of that kind with that supplier, when there is exactly one the asker can see.
        if ($user->isSourcing() && ! preg_match('~ (?:how many|which|list|all|nece|neçe|hansilar\w*|hansi\w*|сколько|какие|все|список) ~u', $q) && ($supplier = $this->contextSupplier($user, $question))) {
            $kinds = array_keys(array_filter(self::KINDS, fn ($k) => (bool) preg_match($k[4], $q)));
            if (! $kinds && preg_match('~ (?:ceiling|tavan\w*|потол\w*) ~u', $q)) {
                $kinds = ['contract'];
            }
            if (count($kinds) === 1 && $kinds[0] !== 'market' && $user->allowed($this->module($kinds[0]))) {
                $query = self::KINDS[$kinds[0]][0]::visibleTo($user)->where('supplier_id', $supplier->id);
                if ((clone $query)->count() === 1) {
                    return [$kinds[0], $query->first()];
                }
            }
        }
        // The record of the conversation, for a short question that asks a field of it ("and when was it shipped?").
        // The last three turns are looked at, nearest first: one answer between ("a list", "I am not sure") does not lose it.
        // A question about many records ("how many orders are expected in December?") is not about the one before.
        $many = preg_match('~ (?:each|every|her bir|her|каждо\w*|кажд\w*|invoices|orders|contracts|requisitions|rfqs|quotes|deliveries|fakturalar\w*|qaimeler\w*|hesablar\w*|sifarisler\w*|muqavileler\w*|sorgular\w*|telebler\w*|telebnameler\w*|счета|сч[её]тов|заказы|заказов|договоры|договоров|заявки|заявок|запросы|запросов|how many|number of|nece dene\w*|nece eded\w*|neche|сколько|skolko|list|all|every|each|which ones|какие|какими|все|всех|hamisi|hamisini|butun|siyahi\w*) ~u', $q)
            && ! preg_match('~ (?:that one|this one|it|its|у них|у не[её]|у него|какие (?:услови\w*|срок\w*|цен\w*)|hansi (?:sertler\w*|qiymetler\w*)|that (?:rfq|request|order|invoice|contract)|o sorgu\w*|bu sorgu\w*|onun|ona|о н[её]м|его|ему|этот|этого|тот|того|how many (?:quotes|offers|bids|items|lines|positions)|nece (?:teklif|setir|mal|pozisiya)\w*|сколько (?:предложени|котиров|позици|строк)\w*|на сколько|на какую сумму|how many (?:days|units|pieces)|nece gun\w*|nece (?:eded|dene) (?:mal|mehsul)|сколько (?:ещ[её] )?(?:дн|штук|единиц)\w*|сколько стоит) ~u', $q);
        if (! $many && count(AskService::words($question)) <= 12) {
            $recent = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', \App\Support\UserTime::now()->subMinutes(max(1, (int) config('services.assistant.context_minutes', 60))))->latest('id')->limit(3)->get();
            foreach ($recent as $prev) {
                // The subject the answer before moved to ("which RFQ did it turn into?" → that request).
                $subject = (string) (((array) $prev->answer)['ctx']['from'] ?? '') !== '' ? (string) ((array) $prev->answer)['ctx']['record'] : null;
                if ((($number = $subject) || ($number = AskService::previousNumber($prev, $q))) && preg_match('~^(MO|RFQ|PO|INV|CT|REQ)-~', $number, $p)) {
                    $kind = ['MO' => 'market', 'RFQ' => 'rfq', 'PO' => 'order', 'INV' => 'invoice', 'CT' => 'contract', 'REQ' => 'requisition'][$p[1]];

                    return [$kind, self::KINDS[$kind][0]::visibleTo($user)->where('number', $number)->first()];
                }
            }
        }

        return [null, null];
    }

    /**
     * The supplier the question names, or for a short question ("какой у него рейтинг?", "bəs kontaktı?") the supplier the
     * answer before was about (its card, its facts). Buyer's side only.
     */
    private function contextSupplier(User $user, string $question): ?Supplier
    {
        if ($named = app(AskData::class)->supplierNamed($user, $question)) {
            return $named;
        }
        if (count(AskService::words($question)) > 8 || preg_match('~\b[A-Za-z]{2,4}-[A-Za-z0-9-]*\d~', $question)) {
            return null;
        }
        $last = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', \App\Support\UserTime::now()->subMinutes(max(1, (int) config('services.assistant.context_minutes', 60))))->latest('id')->first();
        if (! $last) {
            return null;
        }
        $answer = (array) $last->answer;
        $id = (int) ($answer['ctx']['supplier'] ?? 0);
        // The supplier's card ("find supplier …", "Supplier 360 of …"): the supplier it showed.
        $id = $id ?: (($answer['ctx']['tool'] ?? null) === 'card' ? (int) ($answer['ctx']['args']['supplier'] ?? 0) : 0);
        if (! $id && preg_match('~^know:supplier:(\d+)$~', (string) ($answer['topic'] ?? ''), $m)) {
            $id = (int) $m[1];
        }

        return $id ? Supplier::find($id) : null;
    }

    private function module(string $kind): string
    {
        return ['market' => 'marketplace', 'rfq' => 'rfqs', 'order' => 'orders', 'invoice' => 'invoices', 'contract' => 'contracts', 'requisition' => 'requisitions'][$kind];
    }

    /** Fields that overlap are read as the one meant: "when is it due" on an order is the delivery, "deadline" not the end. */
    private function narrow(string $kind, array $asked, string $q, bool $item): array
    {
        // A line of the document named: its total is the line's, not the document's.
        if ($item) {
            // "how many lines, and how many of the couch": the count of lines stays.
            $count = preg_match('~ (?:how many (?:items|lines|positions)|nece (?:setir|mal|pozisiya|bend)\w*|сколько (?:позици|строк|товар)\w*) ~u', $q);
            $asked = array_values(array_diff($asked, $count ? ['total'] : ['total', 'items']));
        }
        if (in_array('notquoted', $asked, true)) {
            $asked = array_values(array_diff($asked, ['invited', 'quotes', 'quotestats', 'myquote']));
        }
        if (in_array('quotestats', $asked, true)) {
            $asked = array_values(array_diff($asked, ['quotes', 'leadtime', 'items', 'myquote', 'supplier', 'buyer', 'budget']));
        }
        if (in_array('maxline', $asked, true)) {
            $asked = array_values(array_diff($asked, ['items', 'total']));
        }
        if (in_array('percent', $asked, true)) {
            $asked = array_values(array_diff($asked, ['ceiling', 'catalogue']));
        }
        if (in_array('remaining', $asked, true)) {
            $asked = array_values(array_diff($asked, ['ceiling', 'catalogue', 'total']));
        }
        // "how much have the release orders added up to": what was released, not the contract's value.
        if (in_array('released', $asked, true) && ! preg_match('~ (?:ceiling|tavan\w*|потол\w*) ~u', $q)) {
            $asked = array_values(array_diff($asked, ['total']));
        }
        // "the total of my quote", "how many days to deliver" are parts of the quote.
        if (in_array('myquote', $asked, true)) {
            $asked = array_values(array_diff($asked, ['quotes', 'total', 'terms', 'valid', 'leadtime', 'items']));
        }
        if (in_array('forapproval', $asked, true)) {
            $asked = array_values(array_diff($asked, ['issued', 'buyer']));
        }
        if (in_array('credit', $asked, true)) {
            $asked = array_values(array_diff($asked, ['total']));
        }
        if (array_intersect($asked, ['shipped', 'delivered', 'paid', 'approved', 'cancelled', 'ack', 'ready']) ) {
            $asked = array_values(array_diff($asked, ['created', 'issued']));
        }
        // "when was it delivered", "когда доставили", "nə vaxt çatdırıldı": the past is the delivery itself; "when is it
        // due", "когда доставят": the date expected.
        if (in_array('delivered', $asked, true) && in_array('expected', $asked, true)) {
            $past = preg_match('~ (?:actually|really|faktiki|фактически|already|artiq|уже|was delivered|were delivered|got delivered|did it (?:arrive|get delivered)|arrived|доставили|доставлен\w*|привезли|пришл[оаи]?|catdirildi|catdirilib|catdi|geldi|gelib|teslim (?:edildi|olundu|alindi)) ~u', $q);
            $asked = array_values(array_diff($asked, [$past ? 'expected' : 'delivered']));
        }
        if (in_array('delivered', $asked, true) && in_array('place', $asked, true) && preg_match('~ (?:hara|haraya|куда|where|which city|what city|city|город\w*|seher\w*) ~u', $q) && ! preg_match('~ (?:when|ne vaxt|когда|tarix\w*|дат\w*|date) ~u', $q)) {
            $asked = array_values(array_diff($asked, ['delivered']));
        }
        // An order: "kim təsdiqləyib", "who approved it", "кто утвердил" is the approval chain; "has the supplier confirmed",
        // "təchizatçı təsdiqləyib?", "принял" is the supplier's acknowledgement.
        if ($kind === 'order' && in_array('approved', $asked, true) && in_array('ack', $asked, true)) {
            $supplierSide = preg_match('~ (?:supplier\w*|vendor\w*|techizatci\w*|postavs\w*|firma\w*|поставщик\w*|acknowledg\w*|accepted|qebul\w*|подтверд\w*|принял\w*|принят\w*) ~u', $q);
            $asked = array_values(array_diff($asked, [$supplierSide && ! preg_match('~ (?:approv\w*|утверд\w*|одобр\w*|визир\w*) ~u', $q) ? 'approved' : 'ack']));
        }
        if ($kind === 'order' && in_array('approved', $asked, true) && in_array('supplier', $asked, true) && preg_match('~ (?:who|kim|кто|кем) ~u', $q)) {
            $asked = array_values(array_diff($asked, ['supplier']));
        }
        // "neçə dənə antiseptik lazımdır?": the quantity of the line, not the date it is needed by.
        if ($item && in_array('needed', $asked, true) && preg_match('~ (?:how many|how much|nece|сколько) ~u', $q) && ! preg_match('~ (?:when|ne vaxt|когда|date|tarix\w*|дат\w*) ~u', $q)) {
            $asked = array_values(array_diff($asked, ['needed']));
        }
        if (in_array('receipt', $asked, true)) {
            $asked = array_values(array_diff($asked, ['delivered', 'ack', 'created']));
        }
        if (in_array('schedule', $asked, true)) {
            $asked = array_values(array_diff($asked, ['expected', 'delivered']));
        }
        if ($kind === 'order' && in_array('justification', $asked, true)) {
            $asked = array_values(array_diff($asked, ['issued', 'supplier']));
        }
        if ($kind === 'order' && in_array('issued', $asked, true) && in_array('supplier', $asked, true) && preg_match('~ (?:techizatciya|postavsike|to the supplier|to the vendor|поставщику) ~u', $q) && ! preg_match('~ (?:hansi|which|what|kime|kim|who|какому|кому|какой) ~u', $q)) {
            $asked = array_values(array_diff($asked, ['supplier']));
        }
        // "when did the best-and-final round close?": that round (AskFacts), not the deadline of quoting.
        if ($kind === 'rfq' && in_array('deadline', $asked, true) && preg_match(self::BAFO, $q)) {
            $asked = array_values(array_diff($asked, ['deadline']));
        }
        if (in_array('winner', $asked, true) && in_array('leadtime', $asked, true)) {
            $asked = ['leadtime'];
        }
        // "approved … supplier" on an invoice: who approved it, not the supplier.
        if (in_array('approved', $asked, true) && in_array('requester', $asked, true)) {
            $asked = array_values(array_diff($asked, ['requester']));
        }
        if ($kind === 'contract' && in_array('catalogue', $asked, true)) {
            $asked = array_values(array_diff($asked, ['ceiling', 'end']));
        }
        if (in_array('winner', $asked, true)) {
            $asked = array_values(array_diff($asked, ['quotes', 'supplier', 'quotestats', 'total']));
        }
        if (in_array('quotes', $asked, true) && in_array('supplier', $asked, true)) {
            $asked = array_values(array_diff($asked, ['supplier']));
        }
        if (in_array('items', $asked, true) && in_array('total', $asked, true) && ! preg_match('~ (?:total|cemi|umumi|mebleg\w*|amount|итог\w*|сумм\w*|общ\w* стоимост\w*) ~u', $q)) {
            $asked = array_values(array_diff($asked, ['total']));
        }

        return array_values(array_unique($asked));
    }

    /** The line of the document the question names by its item ("Linear guide 20 mm"), or null. */
    private function item(string $kind, $row, string $q): ?object
    {
        $best = null;
        $score = 0.0;
        foreach ($this->lines($kind, $row) as $line) {
            $words = AskService::words((string) $line->name);
            $words = array_values(array_filter($words, fn ($w) => mb_strlen($w) > 1));
            if (! $words) {
                continue;
            }
            // A number of the item ("20-20-20", "72-cell") counts only whole: "20" is not the start of the year in "MO-2026-…".
            $hit = count(array_filter($words, fn ($w) => str_contains($q, ' '.$w.(preg_match('~^\d+$~', $w) ? ' ' : ''))));
            // "antiseptik" for "antiseptic", "kabel" for "cable": a long word of the item with the same beginning counts.
            $hit += count(array_filter($words, fn ($w) => mb_strlen($w) >= 6 && ! str_contains($q, ' '.$w) && str_contains($q, ' '.mb_substr($w, 0, 6)))) * 0.75;
            $s = $hit / count($words);
            if ($s > $score) {
                [$best, $score] = [$line, $s];
            }
        }

        return $score >= 0.35 && $best && count(array_filter(AskService::words((string) $best->name), fn ($w) => mb_strlen($w) >= 6)) ? ($score >= 0.6 || $this->uniqueStem($kind, $row, $best, $q) ? $best : null) : ($score >= 0.6 ? $best : null);
    }

    /** Whether the long word that matched by its beginning belongs to this line only. */
    private function uniqueStem(string $kind, $row, object $best, string $q): bool
    {
        $stems = array_map(fn ($w) => mb_substr($w, 0, 6), array_filter(AskService::words((string) $best->name), fn ($w) => mb_strlen($w) >= 6 && str_contains($q, ' '.mb_substr($w, 0, 6))));
        foreach ($this->lines($kind, $row) as $line) {
            if ($line !== $best && $line->name !== $best->name && array_filter(AskService::words((string) $line->name), fn ($w) => in_array(mb_substr($w, 0, 6), $stems, true))) {
                return false;
            }
        }

        return (bool) $stems;
    }

    /** The lines of a document, each with name, quantity, unit, unit price and line total. */
    private function lines(string $kind, $row): array
    {
        $out = [];
        $add = function ($name, $qty, $unit, $price, $total) use (&$out) {
            $out[] = (object) ['name' => (string) $name, 'qty' => $qty, 'unit' => (string) $unit, 'price' => $price, 'total' => $total];
        };
        switch ($kind) {
            case 'order':
            case 'market':
            case 'requisition':
                foreach ($row->items as $i) {
                    $add($i->name, $i->quantity_milli, $i->unit ?? '', $kind === 'requisition' ? $i->est_price_cents : $i->unit_price_cents, $i->total_cents);
                }
                break;
            case 'invoice':
                foreach ($row->items()->with('orderItem')->get() as $i) {
                    $add($i->orderItem?->name ?? '-', $i->quantity_milli, $i->orderItem?->unit ?? '', $i->unit_price_cents, $i->total_cents);
                }
                break;
            case 'rfq':
                foreach ($row->items as $i) {
                    $add($i->name, $i->quantity_milli, $i->unit ?? '', null, null);
                }
                break;
            case 'contract':
                foreach ($row->items as $i) {
                    $add($i->name, null, $i->unit ?? '', $i->unit_price_cents, null);
                }
                break;
        }

        return $out;
    }

    private function itemLines(array &$a, string $kind, $row, object $line, string $q, User $user): void
    {
        $cur = (string) ($row->currency ?? 'AZN');
        $price = (bool) preg_match('~ (?:price\w*|qiymet\w*|цен\w*|за штуку|per unit|vahid\w*|стоит|cost\w*) ~u', $q);
        $lineTotal = (bool) preg_match('~ (?:line total|total|setir\w*|cemi|итог\w*|сумм\w*|по строке) ~u', $q);
        $qty = (bool) preg_match('~ (?:how many|nece|neçe|ne qeder|сколько|quantity|miqdar\w*|количеств\w*|eded|dene|шт\w*) ~u', $q);
        if ($qty && $lineTotal === false && $price === false) {
            // "how many … are ordered": the quantity only.
        } elseif (! $price && ! $lineTotal && ! $qty) {
            [$price, $lineTotal, $qty] = [true, true, true];
        }
        // A supplier is not shown another supplier's price, nor a buyer the prices of a sealed request: not a case of lines.
        $a['text'][] = $line->name.':';
        if ($qty && $line->qty !== null) {
            $this->fact($a, 'Quantity', $this->qty((int) $line->qty).($line->unit !== '' ? ' '.$line->unit : ''));
        }
        if ($price && $line->price !== null) {
            $this->fact($a, 'Unit price', Money::format((int) $line->price, $cur));
        }
        if (($lineTotal || ($price && $qty)) && $line->total !== null) {
            $this->fact($a, 'Line total', Money::format((int) $line->total, $cur));
        }
    }

    /** One field, as text and fact; a field this role may not see says so. */
    private function field(array &$a, string $key, string $kind, $row, User $user, string $q): void
    {
        $cur = (string) ($row->currency ?? 'AZN');
        $sourcing = $user->isSourcing();
        $who = (bool) preg_match('~ (?:who|kim|кто|кем|whom|name) ~u', $q);
        $when = (bool) preg_match('~ (?:when|ne vaxt|hansi tarix\w*|tarix\w*|когда|дат\w*|date|what day|which day|gun) ~u', $q);
        $date = fn ($v) => $v ? \App\Support\UserTime::read($v)->format('d.m.Y') : $this->t('not yet');
        $name = fn ($id) => $id ? (string) User::whereKey($id)->value('name') : '-';
        switch ($key) {
            case 'supplier':
                $this->fact($a, 'Supplier', (string) ($row->supplier?->name ?? '-'));
                break;
            case 'buyer':
                // The order and request pages show the buyer to everyone who can open them, the supplier too.
                $this->fact($a, 'Buyer', $name($row->buyer_id));
                break;
            case 'owner':
                $this->fact($a, 'Owner', $name($row->owner_id));
                break;
            case 'requester':
                $this->fact($a, 'Requester', $name($row->requester_id));
                break;
            case 'store':
                $store = $row->store;
                $this->fact($a, 'Store', trim(($store?->name ?? '-').($store?->stall ? ' ('.$store->stall.')' : '')));
                break;
            case 'total':
                $this->fact($a, $kind === 'contract' ? 'Ceiling' : 'Total', Money::format((int) ($kind === 'contract' ? $row->ceiling_cents : $row->total_cents), $cur));
                break;
            case 'order':
                $po = $kind === 'invoice' ? $row->order : PurchaseOrder::find($row->purchase_order_id);
                $this->fact($a, 'Purchase order', (string) ($po?->number ?? '-'));
                break;
            case 'number':
                if ($kind === 'rfq' && preg_match(self::FIELDS['rfqorder'][1], $q)) {
                    break;
                }
                $this->fact($a, 'Number', (string) $row->number);
                break;
            case 'rfqorder':
                // The orders made from the request: the buyer's side sees them all, a supplier its own (visibleTo).
                $pos = PurchaseOrder::visibleTo($user)->where('rfq_id', $row->id)->where('status', '!=', 'cancelled')->orderBy('id')->pluck('number');
                // A supplier that did not win sees no order: whether there is one is not theirs to know.
                if ($pos->isEmpty() && ! $sourcing && PurchaseOrder::where('rfq_id', $row->id)->exists()) {
                    $this->hidden($a, 'Purchase order');
                    break;
                }
                $this->fact($a, 'Purchase order', $pos->isEmpty() ? $this->t('none') : $pos->implode(', '));
                $pos->count() === 1 && $a['ctx']['also'] = (string) $pos->first();
                break;
            case 'notquoted':
                // Invited suppliers without a live quote: names to the buyer side only, as the request page shows them.
                if (! $sourcing) {
                    $this->hidden($a, 'Invited suppliers who have not quoted');
                    break;
                }
                $quoted = \App\Models\Quote::where('rfq_id', $row->id)->whereIn('status', ['submitted', 'won', 'lost'])->pluck('supplier_id')->all();
                $silent = $row->invitations()->with('supplier:id,name')->get()->filter(fn ($i) => ! in_array($i->supplier_id, $quoted, true));
                $this->fact($a, 'Invited suppliers who have not quoted', (string) $silent->count());
                foreach ($silent as $i) {
                    $a['points'][] = (string) ($i->supplier->name ?? '-');
                }
                break;
            case 'rfqref':
                $rfq = $row->rfq_id ? Rfq::visibleTo($user)->find($row->rfq_id) : null;
                $this->fact($a, 'Request for quotation', (string) ($rfq?->number ?? $this->t('none')));
                if ($rfq) {
                    // The conversation goes on about the request: "and how many quotes has it got?".
                    $a['ctx']['record'] = $rfq->number;
                    $a['ctx']['from'] = $row->number;
                    $a['text'][] = $this->t('Status').': '.$this->t(Rfq::STATUSES[$rfq->status] ?? (string) $rfq->status);
                    if (Route::has('rfqs.show')) {
                        $a['links'][] = [(string) $rfq->number, route('rfqs.show', ['number' => $rfq->number])];
                    }
                }
                break;
            case 'tax':
                $this->fact($a, 'Tax', Money::format((int) $row->tax_cents, $cur));
                break;
            case 'terms':
                if ($kind === 'rfq' && in_array($user->role, ['supplier', 'supplier_worker'], true) && preg_match('~ (?:my|men\w*|gonderdiyim|verdiyim|мо\w*) ~u', $q)) {
                    $mine = $row->quotes()->where('supplier_id', $user->supplier_id)->latest('id')->first();
                    $this->fact($a, 'Payment terms', (string) ($mine?->payment_terms ?: '-'));
                } else {
                    $this->fact($a, 'Payment terms', (string) ($row->payment_terms ?: '-'));
                }
                break;
            case 'place':
                $this->fact($a, $kind === 'market' ? 'Deliver to' : 'Delivery location', (string) (($kind === 'market' ? $row->deliver_to : $row->delivery_location) ?: '-'));
                break;
            case 'expected':
                if ($kind === 'rfq') {
                    // "who won it?" → "and when is the delivery expected?": the order made from the request, when it is due.
                    $orders = PurchaseOrder::visibleTo($user)->where('rfq_id', $row->id)->orderBy('number')->get(['number', 'expected_at']);
                    foreach ($orders as $o) {
                        $this->fact($a, 'Expected delivery', $date($o->expected_at).' ('.$o->number.')');
                    }
                    $orders->isEmpty() && $this->fact($a, 'Expected delivery', $this->t('no order yet'));
                    break;
                }
                $this->fact($a, 'Expected delivery', $date($row->expected_at));
                break;
            case 'due':
                $this->fact($a, 'Due date', $date($row->due_on));
                break;
            case 'issued':
                $this->fact($a, 'Sent to the supplier', $date($row->issued_at));
                break;
            case 'issuedon':
                $this->fact($a, 'Invoice date', $date($row->issued_on));
                break;
            case 'ack':
                $kind === 'market' ? $this->fact($a, 'Confirmed by the store', $date($row->confirmed_at)) : $this->fact($a, 'Accepted by the supplier', $date($row->acknowledged_at));
                break;
            case 'shipped':
                $this->fact($a, 'Shipped', $date($row->shipped_at));
                break;
            case 'ready':
                $this->fact($a, 'Ready', $date($row->ready_at));
                break;
            case 'delivered':
                if (! $row->delivered_at && $kind === 'order' && $row->expected_at) {
                    $this->fact($a, 'Delivered', $this->t('not yet'));
                    $this->fact($a, 'Expected delivery', $date($row->expected_at));
                    break;
                }
                $this->fact($a, 'Delivered', $row->delivered_at ? $date($row->delivered_at) : $this->t('not yet'));
                break;
            case 'orderinv':
            case 'paid':
                // An order is paid through its invoices: each one, with where it stands and the day it was paid.
                if ($kind === 'order') {
                    if ($key === 'orderinv' && preg_match(self::FIELDS['paid'][1], $q)) {
                        break;
                    }
                    $invs = Invoice::visibleTo($user)->where('purchase_order_id', $row->id)->orderBy('id')->get();
                    if ($invs->isEmpty()) {
                        $this->fact($a, 'Invoice', $this->t('none'));
                        break;
                    }
                    foreach ($invs as $inv) {
                        $st = $this->t((string) (Invoice::STATUSES[$inv->status] ?? $inv->status));
                        if ($invs->count() === 1) {
                            $this->fact($a, 'Invoice', (string) $inv->number);
                            $this->fact($a, 'Status', $st);
                            $this->fact($a, 'Amount', Money::format((int) $inv->total_cents, (string) ($inv->currency ?: $cur)));
                            $this->fact($a, 'Paid', $date($inv->paid_at));
                            ! $inv->paid_at && $inv->due_on && $this->fact($a, 'Due date', $date($inv->due_on));
                        } else {
                            $a['text'][] = $inv->number.' - '.$st.' - '.Money::format((int) $inv->total_cents, (string) ($inv->currency ?: $cur)).' - '.$this->t('Paid').': '.$date($inv->paid_at);
                        }
                    }
                    $invs->count() === 1 && $a['ctx']['also'] = (string) $invs->first()->number;
                    break;
                }
                $this->fact($a, 'Paid', $date($row->paid_at));
                // "When will it be paid?", "nə vaxt ödəniləcək?", "когда оплатят?": the due date, how late it is, and the
                // payment run it is in with the day that run pays, when it is in one.
                if ($row->paid_at === null && preg_match('~ (?:when|will|ne vaxt|nece gune|когда|будет|odenilecek|odenecek|оплатят) ~u', $q)) {
                    $this->fact($a, 'Status', $this->t((string) (\App\Models\Invoice::STATUSES[$row->status] ?? $row->status)));
                    if ($row->due_on) {
                        $this->fact($a, 'Due date', $date($row->due_on));
                        $late = -\App\Support\UserTime::daysFromToday($row->due_on);
                        $late > 0 && $a['text'][] = $this->t(':n days past the due date.', [':n' => $late]);
                    }
                    $run = \Illuminate\Support\Facades\DB::table('payment_run_items as i')->join('payment_runs as r', 'r.id', '=', 'i.payment_run_id')
                        ->where('i.invoice_id', $row->id)->whereNotIn('r.status', ['cancelled'])->orderByDesc('r.id')->first(['r.number', 'r.pay_on', 'r.status']);
                    $run ? $this->fact($a, $run->status === 'draft' ? 'Planned pay date (the run is still a draft)' : 'Pay on', $date($run->pay_on).' ('.$run->number.')') : $a['text'][] = $this->t('It is not in a payment run yet.');
                }
                break;
            case 'summary':
                $model = self::KINDS[$kind][0];
                $this->fact($a, 'Number', (string) $row->number);
                $this->fact($a, 'Status', $this->t((string) ($model::STATUSES[$row->status] ?? $row->status)));
                if ($kind === 'contract') {
                    $this->fact($a, 'Ceiling', Money::format((int) $row->ceiling_cents, $cur));
                    $this->fact($a, 'Ends', $date($row->ends_on));
                } elseif (isset($row->total_cents)) {
                    $this->fact($a, 'Total', Money::format((int) $row->total_cents, $cur));
                }
                $kind === 'invoice' && $this->fact($a, 'Due date', $date($row->due_on));
                $kind === 'order' && $this->fact($a, 'Expected delivery', $date($row->expected_at));
                break;
            case 'winner':
                $rfq = $kind === 'rfq' ? $row : ($row->rfq_id ? Rfq::visibleTo($user)->find($row->rfq_id) : null);
                if (! $rfq) {
                    $this->fact($a, 'Request for quotation', $this->t('none'));
                    break;
                }
                $won = Quote::where('rfq_id', $rfq->id)->where('status', 'won')->with('supplier:id,name')->latest('id')->first();
                $po = PurchaseOrder::visibleTo($user)->where('rfq_id', $rfq->id)->where('status', '!=', 'cancelled')->latest('id')->first();
                // The winner of a request: the buyer's side sees it; a supplier learns only whether it was them.
                if (! $sourcing) {
                    $mine = $won && $won->supplier_id === $user->supplier_id;
                    // "did we win?": yes or no first, then the order it brought.
                    $a['text'][] = $this->t($mine ? 'Yes, your quotation won.' : ($won ? 'No, another supplier was chosen.' : 'No winner has been chosen yet.'));
                    $this->fact($a, 'Winner', $won ? ($mine ? (string) $won->supplier?->name : $this->t('Not shown to your role')) : $this->t('not yet'));
                    $mine && $po && $this->fact($a, 'Purchase order', (string) $po->number);
                    break;
                }
                $winner = $won?->supplier?->name ?? ($po ? Supplier::whereKey($po->supplier_id)->value('name') : null);
                $this->fact($a, 'Winner', $winner ? (string) $winner : $this->t('not yet'));
                if ($kind !== 'rfq') {
                    $this->fact($a, 'Request for quotation', (string) $rfq->number);
                }
                if ($won) {
                    $this->fact($a, 'Total', Money::format((int) $won->total_cents, (string) $won->currency));
                }
                if ($po) {
                    $this->fact($a, 'Purchase order', (string) $po->number);
                }
                break;
            case 'sender':
                // "who sent INV-…?": the person and the company they sent it for.
                $company = $row->supplier_id ? (string) (Supplier::whereKey($row->supplier_id)->value('name') ?? '') : '';
                $this->fact($a, 'Sent by', $name($row->submitted_by).($company !== '' ? ' ('.$company.')' : ''));
                break;
            case 'credit':
                $notes = \App\Models\CreditNote::visibleTo($user)->where('invoice_id', $row->id)->orderBy('id')->get();
                $this->fact($a, 'Credit notes', $notes->isEmpty() ? $this->t('none') : (string) $notes->count());
                foreach ($notes as $cn) {
                    $line = $cn->number.' - '.Money::format((int) $cn->total_cents, (string) $cn->currency).' ('.$this->t(\App\Models\CreditNote::STATUSES[$cn->status] ?? (string) $cn->status).')';
                    $a['text'][] = $line;
                    $a['points'][] = $line;
                }
                break;
            case 'forapproval':
                // The approval inbox of the buyer's side: who asked, and where each step stands.
                if (! $sourcing) {
                    $this->hidden($a, 'Approvals');
                    break;
                }
                $steps = \App\Models\Approval::where('subject_type', 'purchase_order')->where('subject_id', $row->id)->orderByDesc('round')->orderBy('step')->get();
                $round = $steps->max('round');
                $steps = $steps->where('round', $round);
                $this->fact($a, 'Sent for approval by', $steps->isEmpty() ? $this->t('none') : $name($steps->first()->requested_by));
                foreach ($steps as $ap) {
                    $a['points'][] = trim($this->t((string) $ap->label).': '.($ap->approver_id ? $name($ap->approver_id) : '-').' - '.$this->t((string) (\App\Models\Approval::STATUSES[$ap->status] ?? $ap->status)).($ap->decided_at ? ' ('.$date($ap->decided_at).')' : ''));
                }
                break;
            case 'approved':
                if ($kind === 'order') {
                    // "who approved PO-…": the approval steps of its last round, each with its approver and decision.
                    if (! $sourcing) {
                        $this->hidden($a, 'Approvals');
                        break;
                    }
                    $steps = \App\Models\Approval::where('subject_type', 'purchase_order')->where('subject_id', $row->id)->orderByDesc('round')->orderBy('step')->get();
                    $steps = $steps->where('round', $steps->max('round'));
                    if ($steps->isEmpty()) {
                        $this->fact($a, 'Approvals', $this->t('none'));
                    }
                    foreach ($steps as $ap) {
                        $line = trim($this->t((string) $ap->label).': '.($ap->approver_id ? $name($ap->approver_id) : '-').' - '.$this->t((string) (\App\Models\Approval::STATUSES[$ap->status] ?? $ap->status)).($ap->decided_at ? ' ('.$date($ap->decided_at).')' : ''));
                        $a['points'][] = $line;
                        $a['text'][] = $line;
                    }
                } elseif ($kind === 'invoice') {
                    if ($who || ! $when) {
                        $this->fact($a, 'Approved by', $name($row->decided_by));
                    }
                    if ($when || ! $who) {
                        $this->fact($a, 'Decided', $date($row->decided_at));
                    }
                } else {
                    // "has it been approved?": the status first; "who approved it?": each step with its approver, in the text too.
                    $model = self::KINDS[$kind][0];
                    $this->fact($a, 'Status', $this->t((string) ($model::STATUSES[$row->status] ?? $row->status)));
                    $this->fact($a, 'Decided', $date($row->decided_at));
                    foreach ($row->approvals()->orderBy('step')->get() as $ap) {
                        $line = trim($this->t((string) $ap->label).': '.($ap->approver_id ? $name($ap->approver_id) : '-').' - '.$this->t((string) (\App\Models\Approval::STATUSES[$ap->status] ?? $ap->status)).($ap->decided_at ? ' ('.$date($ap->decided_at).')' : ''));
                        $a['points'][] = $line;
                        $who && $a['text'][] = $line;
                    }
                }
                break;
            case 'cancelled':
                $this->fact($a, 'Cancelled', $date($row->cancelled_at));
                if ($row->cancel_reason ?? null) {
                    $this->fact($a, 'Reason', (string) $row->cancel_reason);
                }
                break;
            case 'note':
                $kind === 'rfq' ? $this->fact($a, 'Requirements', (string) ($row->requirements ?: '-')) : $this->fact($a, 'Note', (string) ($row->note ?: '-'));
                break;
            case 'created':
                $this->fact($a, 'Created', $date($row->created_at));
                break;
            case 'ref':
                $this->fact($a, 'Supplier reference', (string) ($row->supplier_ref ?: '-'));
                break;
            case 'deadline':
                $this->fact($a, 'Deadline', $row->deadline_at ? \App\Support\UserTime::read($row->deadline_at)->format('d.m.Y H:i') : '-');
                // "Has the deadline passed?", "son tarix keçib?", "срок прошёл?": said in so many words.
                if ($row->deadline_at && \App\Support\UserTime::read($row->deadline_at)->isPast()) {
                    $a['text'][] = $this->t('The deadline has passed: :n days ago.', [':n' => -\App\Support\UserTime::daysFromToday($row->deadline_at)]);
                } elseif ($row->deadline_at) {
                    $a['text'][] = $this->t('Still open for quotations: :n days left.', [':n' => \App\Support\UserTime::daysFromToday($row->deadline_at)]);
                }
                break;
            case 'sealed':
                $this->fact($a, 'Sealed bids', $this->t($row->sealed ? 'yes' : 'no'));
                break;
            case 'signed':
                $signs = \Illuminate\Support\Facades\DB::table('contract_signatures as s')->join('contract_documents as d', 'd.id', '=', 's.contract_document_id')
                    ->where('d.contract_id', $row->id)->orderBy('s.signed_at')->get(['s.party', 's.name', 's.signed_at', 'd.title']);
                if ($signs->isEmpty()) {
                    $this->fact($a, 'Signed', $this->t('not yet'));
                    break;
                }
                foreach ($signs as $sg) {
                    $this->fact($a, 'Signed by', $sg->name.' ('.$this->t(ucfirst((string) $sg->party)).') - '.\App\Support\UserTime::read($sg->signed_at)->format('d.m.Y H:i'));
                }
                break;
            case 'needed':
                $this->fact($a, 'Needed by', $date($kind === 'rfq' ? $row->required_by : $row->needed_by));
                break;
            case 'budget':
                $sourcing ? $this->fact($a, 'Budget', $row->budget_cents !== null ? Money::format((int) $row->budget_cents, $cur) : '-') : $this->hidden($a, 'Budget');
                break;
            case 'category':
                $this->fact($a, 'Category', $this->t((string) ($row->category?->name ?? '-')));
                break;
            case 'justification':
                if ($kind === 'order') {
                    $sourcing ? $this->fact($a, 'Award justification', (string) ($row->award_justification ?: '-')) : $this->hidden($a, 'Award justification');
                    break;
                }
                $this->fact($a, 'Justification', (string) ($row->justification ?: '-'));
                break;
            case 'receipt':
                $receipts = \App\Models\GoodsReceipt::where('purchase_order_id', $row->id)->with('receiver:id,name')->orderBy('received_on')->get();
                // "who received the goods?", "malı kim qəbul edib?", "кто принял товар?": the person on each receipt too.
                $whoGot = (bool) preg_match('~ (?:who|whom|kim|kimdir|кто|кем|received by) ~u', $q);
                $this->fact($a, 'Goods receipts', $receipts->isEmpty() ? $this->t('none') : $receipts->map(fn ($r) => $r->number.': '.$date($r->received_on).($whoGot && $r->receiver ? ' - '.$this->t('Received by').': '.$r->receiver->name : ''))->implode('; '));
                break;
            case 'schedule':
                $lines = \App\Models\DeliveryScheduleLine::where('purchase_order_id', $row->id)->orderBy('due_on')->get();
                if ($lines->isEmpty()) {
                    $this->fact($a, 'Delivery schedule', $this->t('none'));
                    break;
                }
                $qty = fn ($l) => rtrim(rtrim(number_format(((int) $l->quantity_milli) / 1000, 3, '.', ''), '0'), '.');
                $on = fn ($d) => $lines->filter(fn ($l) => (string) $l->due_on === (string) $d)->map($qty)->implode(' + ');
                if (preg_match('~ (?:first|ilk|birinci|перв\w*) ~u', $q)) {
                    $this->fact($a, 'First delivery', $date($lines->first()->due_on).' ('.$on($lines->first()->due_on).')');
                } elseif (preg_match('~ (?:next|novbeti|gelen|следующ\w*|ближайш\w*) ~u', $q)) {
                    $next = $lines->first(fn ($l) => (string) $l->due_on >= \App\Support\UserTime::now()->toDateString());
                    $this->fact($a, 'Next delivery', $next ? $date($next->due_on).' ('.$on($next->due_on).')' : $this->t('none'));
                }
                $this->fact($a, 'Delivery schedule', $lines->groupBy(fn ($l) => (string) $l->due_on)->map(fn ($g) => $date($g->first()->due_on).' ('.$g->map($qty)->implode(' + ').')')->implode('; '));
                break;
            case 'invited':
                if (! $sourcing) {
                    $this->hidden($a, 'Invited suppliers');
                    break;
                }
                $names = Supplier::whereIn('id', $row->invitations()->pluck('supplier_id'))->orderBy('name')->pluck('name')->all();
                $this->fact($a, 'Invited suppliers', (string) count($names));
                foreach ($names as $n) {
                    $a['points'][] = $n;
                }
                break;
            case 'quotes':
                $this->quotes($a, $row, $user, $q);
                break;
            case 'myquote':
            case 'valid':
            case 'leadtime':
                // "сколько дней поставки обещал победитель": the winning quotation's days.
                if ($user->isSourcing() && preg_match('~ (?:winner\w*|won|winning|awarded|qalib\w*|udan|победител\w*|выигра\w*) ~u', $q)) {
                    $won = $row->quotes()->where('status', 'won')->with('supplier')->first();
                    $this->fact($a, 'Winner\'s delivery days', $won && $won->delivery_days !== null ? $won->delivery_days.' - '.$won->supplier?->name : '-');
                    break;
                }
                $this->quoteOf($a, $row, $user, $q);
                break;
            case 'ceiling':
                $this->fact($a, 'Ceiling', Money::format((int) $row->ceiling_cents, $cur));
                break;
            case 'released':
                $this->fact($a, 'Released', Money::format((int) $row->released_cents, $cur));
                break;
            case 'remaining':
                $this->fact($a, 'Remaining', Money::format(max(0, (int) $row->ceiling_cents - (int) $row->released_cents), $cur));
                break;
            case 'catalogue':
                // "bəs limiti?", "what's its limit?" on a contract not open to the catalogue: the limit it has is its ceiling.
                if (! $row->catalogue && $row->catalogue_limit_cents === null && ! preg_match('~ (?:catalog\w*|katalog\w*|каталог\w*|каталож\w*|per person|per order|at a time|bir defe\w*|bir neferin\w*|за раз|на одного|на человека) ~u', $q)) {
                    in_array('ceiling', $a['ctx']['fields'], true) || $this->fact($a, 'Ceiling', Money::format((int) $row->ceiling_cents, $cur));
                    break;
                }
                if (! preg_match('~ (?:limit\w*|лимит\w*|how much|ne qeder|сколько|max\w*) ~u', $q)) {
                    $this->fact($a, 'Open to the catalogue', $this->t($row->catalogue ? 'yes' : 'no'));
                }
                if ($row->catalogue_limit_cents !== null) {
                    $this->fact($a, 'Catalogue order limit', Money::format((int) $row->catalogue_limit_cents, $cur));
                }
                break;
            case 'currency':
                $this->fact($a, 'Currency', (string) $row->currency);
                break;
            case 'start':
                $this->fact($a, 'Starts', $date($row->starts_on));
                break;
            case 'end':
                $this->fact($a, 'Ends', $date($row->ends_on));
                break;
            case 'quotestats':
                $this->quoteFigures($a, $row, $user, $q);
                break;
            case 'percent':
                $ceiling = (int) $row->ceiling_cents;
                $this->fact($a, 'Released', Money::format((int) $row->released_cents, $cur).' / '.Money::format($ceiling, $cur));
                $this->fact($a, 'Used', $ceiling > 0 ? (int) round(100 * (int) $row->released_cents / $ceiling).'%' : '-');
                break;
            case 'maxline':
                $lines = $this->lines($kind, $row);
                $cheap = (bool) preg_match('~ (?:cheapest|least expensive|lowest|en ucuz\w*|en asagi\w*|дешев\w*|дешёв\w*) ~u', $q);
                // "the highest unit price" is by the price of one unit; otherwise by what the line costs in all.
                $unit = (bool) preg_match('~ (?:unit price|price per|per unit|vahid qiymet\w*|bir ededin\w*|bir vahid\w*|цен\w* за (?:единиц|штук)\w*|за штуку|за единицу) ~u', $q);
                // "which item has the biggest quantity", "ən çox sayda olan mal", "больше всего штук": by the quantity ordered.
                $byQty = (bool) preg_match('~ (?:units|pieces|quantit\w*|sayda|say|sayi|eded|dene|miqdar\w*|штук|единиц|количеств\w*) ~u', $q);
                $byQty && $cheap = (bool) preg_match('~ (?:fewest|lowest|smallest|least|en az|наименьш\w*|меньше всего|самое мал\w*) ~u', $q);
                usort($lines, fn ($x, $y) => ($cheap ? 1 : -1) * ($byQty ? ((int) ($x->qty ?? 0) <=> (int) ($y->qty ?? 0)) : ($unit ? ((int) ($x->price ?? 0) <=> (int) ($y->price ?? 0)) : ((int) ($x->total ?? $x->price ?? 0) <=> (int) ($y->total ?? $y->price ?? 0)))));
                if ($lines) {
                    $l = $lines[0];
                    $a['text'][] = $l->name.':';
                    $this->fact($a, 'Line total', $l->total !== null ? Money::format((int) $l->total, $cur) : '-');
                    $this->fact($a, 'Quantity', $l->qty !== null ? $this->qty((int) $l->qty).($l->unit !== '' ? ' '.$l->unit : '') : '-');
                    $this->fact($a, 'Unit price', $l->price !== null ? Money::format((int) $l->price, $cur) : '-');
                }
                break;
            case 'items':
                $lines = $this->lines($kind, $row);
                if (! $lines) {
                    $this->fact($a, 'Items', $this->t('none'));
                    break;
                }
                $this->fact($a, 'Items', (string) count($lines));
                // A few lines are named in the answer too ("Fire hose cabinet, Sprinkler head 68 °C").
                if (count($lines) <= 6) {
                    $a['text'][] = implode(', ', array_map(fn ($l) => $l->name, $lines));
                }
                $priced = ! ($kind === 'rfq');
                $a['table'] = ['head' => array_values(array_filter([$this->t('Items'), $this->t('Quantity'), $priced ? $this->t('Unit price') : null, $priced && $kind !== 'contract' ? $this->t('Line total') : null])), 'num' => [1, 2, 3], 'rows' => []];
                foreach ($lines as $l) {
                    $a['table']['rows'][] = array_values(array_filter([$l->name, $l->qty !== null ? $this->qty((int) $l->qty).($l->unit !== '' ? ' '.$l->unit : '') : '-',
                        $priced ? ($l->price !== null ? Money::format((int) $l->price, $cur) : '-') : null, $priced && $kind !== 'contract' ? ($l->total !== null ? Money::format((int) $l->total, $cur) : '-') : null], fn ($c) => $c !== null));
                    $a['points'][] = $l->name.($l->qty !== null ? ' - '.$this->qty((int) $l->qty).($l->unit !== '' ? ' '.$l->unit : '') : '');
                }
                break;
        }
    }

    /** The quotations of a request, per supplier: for the buyer's side only, and never the prices of a sealed open request. */
    private function quotes(array &$a, Rfq $rfq, User $user, string $q): void
    {
        if (! $user->isSourcing()) {
            // A supplier sees their own quotation only.
            $this->quoteOf($a, $rfq, $user, $q);

            return;
        }
        $quotes = $rfq->quotes()->whereIn('status', ['submitted', 'won', 'lost'])->with('supplier')->orderBy('total_cents')->get();
        if ($quotes->isEmpty()) {
            $a['text'][] = $this->t('No quotation yet.');

            return;
        }
        $this->fact($a, 'Quotations', (string) $quotes->count());
        if ($rfq->pricesHidden()) {
            foreach ($quotes as $qt) {
                $a['points'][] = (string) $qt->supplier?->name;
            }
            $a['text'][] = $this->t('The prices of a sealed request open when quoting closes.');

            return;
        }
        $a['table'] = ['head' => [$this->t('Supplier'), $this->t('Total'), $this->t('Delivery days'), $this->t('Valid until')], 'num' => [1, 2], 'rows' => []];
        foreach ($quotes as $qt) {
            $a['table']['rows'][] = [(string) $qt->supplier?->name, Money::format((int) $qt->total_cents, (string) $qt->currency), (string) ($qt->delivery_days ?? '-'), $qt->valid_until ? \App\Support\UserTime::read($qt->valid_until)->format('d.m.Y') : '-'];
            $a['points'][] = $qt->supplier?->name.': '.Money::format((int) $qt->total_cents, (string) $qt->currency);
        }
    }

    /** One quotation of a request: the supplier's own, or for the buyer's side the one of a supplier the question names. */
    private function quoteOf(array &$a, Rfq $rfq, User $user, string $q): void
    {
        if ($user->isSourcing()) {
            $supplier = app(AskData::class)->supplierNamed($user, $q);
            if (! $supplier) {
                $this->quotes($a, $rfq, $user, $q);

                return;
            }
            $quote = $rfq->quotes()->where('supplier_id', $supplier->id)->latest('id')->first();
            if ($quote && $rfq->pricesHidden()) {
                $a['text'][] = $supplier->name.': '.$this->t('The prices of a sealed request open when quoting closes.');

                return;
            }
        } elseif (in_array($user->role, ['supplier', 'supplier_worker'], true)) {
            // Another supplier's quotation is never shown; the question gets the asker's own.
            $named = Supplier::where('id', '!=', $user->supplier_id)->get(['id', 'name'])->first(fn ($s) => str_contains($q, AskService::plain(explode(' ', (string) $s->name)[0].' '.(explode(' ', (string) $s->name)[1] ?? ''))));
            if ($named) {
                $this->hidden($a, 'Quotations');

                return;
            }
            $quote = $rfq->quotes()->where('supplier_id', $user->supplier_id)->latest('id')->first();
            $supplier = null;
        } else {
            return;
        }
        if (! $quote) {
            $a['text'][] = $this->t('No quotation yet.');

            return;
        }
        $label = $supplier ? (string) $supplier->name : $this->t('Your quotation');
        $a['text'][] = $label.':';
        $any = false;
        if (preg_match('~ (?:when|ne vaxt|когда|kogda|date|tarix\w*|дат\w*) ~u', $q) && preg_match('~ (?:sent|submitted|send|gonder\w*|teqdim\w*|verdi\w*|verib|отправ\w*|подал\w*|подан\w*|otpravil\w*) ~u', $q)) {
            $this->fact($a, 'Quotation sent', $quote->submitted_at ? \App\Support\UserTime::read($quote->submitted_at)->format('d.m.Y') : $this->t('not yet'));
            $any = true;
        }
        if (preg_match('~ (?:valid\w*|etibarli\w*|quvvede\w*|действ\w*) ~u', $q)) {
            $this->fact($a, 'Valid until', $quote->valid_until ? \App\Support\UserTime::read($quote->valid_until)->format('d.m.Y') : '-');
            $any = true;
        }
        if (preg_match('~ (?:days|gun\w*|дн\w*|lead time|deliver\w*|catdir\w*|срок\w*) ~u', $q)) {
            $this->fact($a, 'Delivery days', (string) ($quote->delivery_days ?? '-'));
            $any = true;
        }
        if (preg_match('~ (?:term\w*|sert\w*|услови\w*) ~u', $q)) {
            $this->fact($a, 'Payment terms', (string) ($quote->payment_terms ?: '-'));
            $any = true;
        }
        if (! $any || preg_match('~ (?:total|amount|mebleg\w*|cemi|сумм\w*|итог\w*|how much|ne qeder|сколько|price|qiymet\w*|цен\w*) ~u', $q)) {
            $this->fact($a, 'Total', Money::format((int) $quote->total_cents, (string) $quote->currency));
        }
    }

    /**
     * A supplier asking when they will be paid ("pulumu nə vaxt ödəyəcəksiz?", "когда мне заплатят за последний счёт?",
     * "when do I get paid?"): their invoices not paid yet, each with its due date and payment run; "the last one" is the
     * newest invoice only, also when it is paid already.
     */
    /**
     * "my latest RFQ", "мой последний счёт", "son müqaviləm nə vaxt bitir?": the newest record of that kind this person can
     * see, answered as if its number had been asked, so "how many quotes did it get?" goes on from it.
     */
    private function latestOne(User $user, string $question, string $q, string $lang): ?array
    {
        if (count(AskService::words($question)) > 8
            || ! preg_match('~ (?:latest|last|newest|most recent|sonuncu\w*|en son|en yeni\w*|son|последн\w*|новейш\w*|самы\w* нов\w*|свеж\w*) ~u', $q)
            || preg_match('~ (?:last|latest|son|en son|последн\w*) (?:\d|week|month|year|quarter|days?|ay\w*|il\w*|hefte\w*|gun\w*|tarix\w*|rub\w*|vaxt\w*|дн\w*|недел\w*|месяц\w*|год\w*|квартал\w*|срок\w*) ~u', $q)
            || preg_match('~ (?:how many|how much|total|sum|average|how do|how to|how can|nece|ne qeder|cemi|umumi|orta\w*|сколько|итого|всего|сумм\w*|средн\w*|как ) ~u', $q)) {
            return null;
        }
        // "son qiymətləndirməm", "my latest assessment", "моя последняя оценка": the newest field assessment.
        if (preg_match('~ (?:assessment\w*|qiymetlendirme\w*|yoxlama\w*|оценк\w*|осмотр\w*|проверк\w*) ~u', $q)
            && ! preg_match('~ (?:scorecard\w*|score\w*|skorkart\w*|скоркард\w*|scorkard\w*|rating\w*|reyting\w*|reytinq\w*|рейтинг\w*|балл\w*|bal|ballar\w*) ~u', $q)) {
            $fa = \App\Models\FieldAssessment::visibleTo($user)->orderByDesc('created_at')->orderByDesc('id')->first();

            return $fa ? ($this->otherRecord($user, 'FA', (string) $fa->number, $q) ?? $this->otherRecord($user, 'FA', (string) $fa->number, $q.' title status due ')) : null;
        }
        $kinds = array_keys(array_filter(self::KINDS, fn ($k) => (bool) preg_match($k[4], $q)));
        if (count($kinds) !== 1) {
            return null;
        }
        $kind = $kinds[0] === 'order' && in_array($user->role, ['seller', 'market_worker'], true) ? 'market' : $kinds[0];
        $module = ['market' => 'marketplace', 'rfq' => 'rfqs', 'order' => 'orders', 'invoice' => 'invoices', 'contract' => 'contracts', 'requisition' => 'requisitions'][$kind] ?? null;
        if ($module === null || ! $user->allowed($module)) {
            return null;
        }
        $model = self::KINDS[$kind][0];
        $query = $model::visibleTo($user);
        if ($user->role === 'buyer' && preg_match('~ (?:my|mine|menim|\w+(?:im|em|am|um)|мой|моя|мои|моего|моей|мою|у меня) ~u', $q)
            && \Illuminate\Support\Facades\Schema::hasColumn((new $model)->getTable(), 'buyer_id')) {
            $query->where('buyer_id', $user->id);
        }
        // "the last paid invoice", "son ödənilmiş fakturamız", "последний доставленный заказ": the newest of that state, by the
        // date it reached it - never the newest record whatever its state.
        $by = 'created_at';
        if ($kind === 'invoice' && preg_match('~ (?:paid|odenil\w*|odenmis\w*|odenib|оплачен\w*|оплатил\w*) ~u', $q) && ! preg_match('~ (?:unpaid|not paid|odenilmeyen\w*|odenilmemis\w*|неоплач\w*|не оплач\w*) ~u', $q)) {
            $query->where('status', 'paid');
            $by = 'paid_at';
        } elseif ($kind === 'order' && preg_match('~ (?:delivered|arrived|catdiril(?:ib|mis|an)\w*|gelib|gelmis|доставлен\w*|пришедш\w*|пришл\w*) ~u', $q) && ! preg_match('~ (?:not|undelivered|catdirilmay\w*|catdirilmam\w*|не доставлен\w*) ~u', $q)) {
            $query->whereIn('status', ['delivered', 'invoiced'])->whereNotNull('delivered_at');
            $by = 'delivered_at';
        }
        $row = $query->orderByDesc($by)->orderByDesc('id')->first();
        if (! $row || ! $row->number) {
            return null;
        }

        $this->latest = true;
        try {
            return $this->answer($user, $row->number.' '.$question, $lang);
        } finally {
            $this->latest = false;
        }
    }

    private function payWhen(User $user, string $question, string $q, string $lang): ?array
    {
        if (! in_array($user->role, ['supplier', 'supplier_worker'], true) || ! $user->allowed('invoices')
            || ! preg_match('~ (?:when|ne vaxt|hacan|когда|ne zaman) ~u', $q)
            || ! preg_match('~ (?:pay|paid|payment|get paid|pul\w*|ode\w*|odey\w*|odeni\w*|заплат\w*|оплат\w*|выплат\w*|деньг\w*|получ\w* (?:деньг|оплат)\w*) ~u', $q)) {
            return null;
        }
        $last = (bool) preg_match('~ (?:last|latest|newest|son|sonuncu|en son|последн\w*) ~u', $q);
        $query = Invoice::visibleTo($user)->latest('id');
        $rows = $last ? $query->limit(1)->get() : $query->whereNotIn('status', ['paid', 'rejected'])->limit(6)->get();
        $a = ['lang' => $lang, 'kind' => 'record', 'topic' => 'invoice', 'confident' => true, 'title' => $this->t('Invoice'),
            'text' => [], 'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [], 'table' => null, 'ctx' => ['tool' => 'fields', 'fields' => ['paid']], 'route' => 'fields'];
        if ($rows->isEmpty()) {
            $a['text'][] = $this->t(Invoice::visibleTo($user)->exists() ? 'Every invoice of yours is paid.' : 'You have no invoices yet.');

            return $a;
        }
        if ($rows->count() > 5) {
            return null;
        }
        $whenQ = ' '.trim($q).' when ';
        foreach ($rows as $row) {
            $b = ['text' => [], 'facts' => [], 'points' => [], 'links' => [], 'table' => null];
            $this->field($b, 'paid', 'invoice', $row, $user, $whenQ);
            $a['text'][] = $row->number.' ('.Money::format((int) $row->total_cents, (string) $row->currency).'): '.implode('; ', array_map(fn ($t) => rtrim((string) $t, '.'), $b['text'])).'.';
            $a['links'][] = [(string) $row->number, route('invoices.show', ['number' => $row->number])];
        }
        if ($rows->count() === 1) {
            $a['ctx']['record'] = $rows->first()->number;
        }

        return $a;
    }

    /**
     * "When does my contract start?", "sifarişimin məbləği nə qədərdir?" with no number, from someone with only a few such
     * records: the field asked, for each of them, so nothing is guessed. One record is the record's own answer.
     */
    private function fewRecords(User $user, string $question, string $q, string $lang): ?array
    {
        if (preg_match('~\b[A-Za-z]{2,4}-[A-Za-z0-9-]*\d~', $question)
            || ! preg_match('~ (?:my|mine|our|menim|bizim|\w+(?:im|em|am|um|imin|emin|amin|umun|imiz|emiz|amiz|umuz|imizin|emizin|amizin)|мой|моя|мои|моего|моей|моих|мою|наш\w*|у меня|у нас) ~u', $q)) {
            return null;
        }
        $kinds = array_keys(array_filter(self::KINDS, fn ($k) => (bool) preg_match($k[4], $q)));
        if (count($kinds) !== 1) {
            return null;
        }
        $kind = $kinds[0];
        // In a store every order is a marketplace order.
        if ($kind === 'order' && in_array($user->role, ['seller', 'market_worker'], true)) {
            $kind = 'market';
        }
        // "sifarişim nə vaxt çatdırılacaq?" from a store: a marketplace order has no expected date - where each one is and
        // the dates it has.
        if ($kind === 'market' && preg_match('~ (?:when|ne vaxt|hacan|когда) ~u', $q)
            && ! preg_match('~ (?:how many|how much|total|sum|nece|ne qeder|cemi|umumi|сколько|сумм\w*|итого|всего) ~u', $q)) {
            $rows = MarketOrder::visibleTo($user)->latest('id')->limit(6)->get();
            if ($rows->count() < 1 || $rows->count() > 5) {
                return null;
            }
            $a = ['lang' => $lang, 'kind' => 'record', 'topic' => 'market', 'confident' => true, 'title' => $this->t('Marketplace order').' ('.$rows->count().')',
                'text' => [], 'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [], 'table' => null, 'ctx' => ['tool' => 'fields', 'fields' => ['status']], 'route' => 'fields'];
            foreach ($rows as $row) {
                $dates = array_filter(['Confirmed' => $row->confirmed_at, 'Ready' => $row->ready_at, 'Delivered' => $row->delivered_at]);
                $a['text'][] = $row->number.' - '.$this->t((string) $row->statusLabel()).($dates ? ': '.implode(', ', array_map(fn ($k, $d) => $this->t($k).' '.\App\Support\UserTime::read($d)->format('d.m.Y'), array_keys($dates), $dates)) : '').'.';
                if (Route::has('market.orders.show')) {
                    $a['links'][] = [(string) $row->number, route('market.orders.show', ['number' => $row->number])];
                }
            }
            if ($rows->contains(fn ($r) => ! in_array($r->status, ['delivered', 'cancelled'], true))) {
                $a['text'][] = $this->t('A marketplace order has no expected delivery date; the seller marks it ready and then delivered.');
            }

            return $a;
        }
        $module = ['market' => 'marketplace', 'rfq' => 'rfqs', 'order' => 'orders', 'invoice' => 'invoices', 'contract' => 'contracts', 'requisition' => 'requisitions'][$kind];
        if (! $user->allowed($module)) {
            return null;
        }
        $asked = [];
        // Sums, counts and averages over the records ("the total of my orders", "neçə", "orta") and "how do I…" are other answers.
        if (preg_match('~ (?:total|sum|all|average|how many|how do|how to|how can|cemi|umumi|hamisi|butun|orta\w*|nece|nece dene|nece eded|nece\w*|итого|всего|все\w*|сумм\w*|средн\w*|сколько|как |how much|ne qeder\w*|на какую сумму|\d+|next|within|this|yaxin|gelen|novbeti|bu|ближайш\w*|следующ\w*|этот|этом|эту) ~u', $q)) {
            return null;
        }
        foreach (['start', 'end', 'currency', 'due', 'expected', 'deadline', 'needed', 'ceiling'] as $key) {
            if (isset(self::FIELDS[$key]) && in_array($kind, self::FIELDS[$key][0], true) && preg_match(self::FIELDS[$key][1], $q)) {
                $asked[] = $key;
            }
        }
        if (! $asked) {
            return null;
        }
        [$model, , $show, $label] = self::KINDS[$kind];
        $query = $model::visibleTo($user);
        if (in_array($user->role, ['buyer'], true) && \Illuminate\Support\Facades\Schema::hasColumn((new $model)->getTable(), 'buyer_id')) {
            $query->where('buyer_id', $user->id);
        }
        $n = (clone $query)->count();
        if ($n < 2 || $n > 5) {
            return null;
        }
        $a = ['lang' => $lang, 'kind' => 'record', 'topic' => $kind, 'confident' => true, 'title' => $this->t($label).' ('.$n.')',
            'text' => [], 'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [], 'table' => null,
            'ctx' => ['tool' => 'fields', 'fields' => $asked], 'route' => 'fields'];
        foreach ((clone $query)->latest('id')->get() as $row) {
            $b = ['text' => [], 'facts' => [], 'points' => [], 'links' => [], 'table' => null];
            foreach ($this->narrow($kind, $asked, $q, false) as $key) {
                $this->field($b, $key, $kind, $row, $user, $q);
            }
            $status = method_exists($row, 'statusLabel') ? ' ('.$this->t((string) $row->statusLabel()).')' : '';
            $a['text'][] = $row->number.$status.': '.implode('; ', array_map(fn ($f) => $f[0].': '.$f[1], $b['facts']) ?: $b['text']).'.';
            if ($show && Route::has($show)) {
                $a['links'][] = [(string) $row->number, route($show, ['number' => $row->number])];
            }
        }

        return $a;
    }

    private function fact(array &$a, string $label, string $value): void
    {
        $a['facts'][] = [$this->t($label), $value];
        $a['text'][] = $this->t($label).': '.$value;
    }

    private function hidden(array &$a, string $label): void
    {
        $a['text'][] = $this->t($label).': '.$this->t('Not shown to your role').'.';
    }

    /** A quantity in thousandths, as the site writes it: whole numbers without decimals. */
    private function qty(int $milli): string
    {
        return $milli % 1000 === 0 ? number_format(intdiv($milli, 1000), 0, '.', ',') : rtrim(rtrim(number_format($milli / 1000, 3, '.', ','), '0'), '.');
    }

    private function t(string $text, array $values = []): string
    {
        $out = $this->lang === 'en' ? $text : (self::T[$text][$this->lang] ?? Translator::text($text, $this->lang));

        return strtr($out, array_map('strval', $values));
    }

    /**
     * "Who stands in for Aysel while she is away?", "kim mənim yerimə təsdiqləyir?": the stand-ins of the Approvals page,
     * for the buyer's side (the page is theirs), current and planned, of the person named or the asker.
     */
    private function standIns(User $user, string $question, string $q): ?array
    {
        if (! preg_match('~ (?:stand ?-?ins?|standing in|stands in|deputy|deputies|delegat\w*|covers? for (?:me|him|her|them)|cover\w* (?:my |his |her )?approvals|evez ed\w*|evezle\w*|evezi\w*|evez\w* kim|yerine kim|yerime kim|vekil\w*|замещ\w*|заменя\w*|замен\w* на утвержд\w*|делегир\w*|заместител\w*|zameshch\w*|вместо меня|instead of me|in my place|menim yerime|yerime|while i m (?:away|off|on leave|on holiday)|when i m (?:away|off|on leave|on holiday)) ~u', $q)) {
            return null;
        }
        if (! $user->isSourcing()) {
            return null;
        }
        $person = null;
        foreach (User::whereNotNull('name')->get(['id', 'name']) as $u) {
            if (str_contains($q, ' '.AskService::plain((string) $u->name).' ') && (! $person || mb_strlen($u->name) > mb_strlen($person->name))) {
                $person = $u;
            }
        }
        $person ??= preg_match('~ (?:me|my|mine|i|menim|meni|men|mene|yerime|меня|мне|мой|я) ~u', $q) ? $user : null;
        // "who was covering for her while she was on leave?", "kim əvəz edirdi?", "кто замещал?": the stand-ins that have ended
        // too, the latest first; otherwise those still to come or in force.
        $past = (bool) preg_match('~ (?:was|were|did|had|used to|last|previous\w*|earlier|before|evvel\w*|kecen|idi|edirdi|ederdi|edib|evez etmisdi|был|была|были|замещал\w*|заменял\w*|прошл\w*|раньше) ~u', $q);
        $rows = \App\Models\ApprovalDelegation::with('user:id,name', 'delegate:id,name')->when(! $past, fn ($w) => $w->whereDate('ends_on', '>=', \App\Support\UserTime::today()))
            ->when($person, fn ($w) => $w->where(fn ($x) => $x->where('user_id', $person->id)->orWhere('delegate_id', $person->id)))
            ->orderBy('starts_on', $past ? 'desc' : 'asc')->limit($past ? 5 : 100)->get();
        $a = ['lang' => $this->lang, 'kind' => 'record', 'topic' => 'standins', 'confident' => true, 'title' => $this->t('Stand-ins').($person ? ' - '.$person->name : ''),
            'text' => [], 'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [], 'table' => null,
            'ctx' => ['tool' => 'fields', 'fields' => ['standins']], 'route' => 'fields'];
        if ($rows->isEmpty()) {
            $a['text'][] = $this->t('No stand-in is set.');
        }
        foreach ($rows as $d) {
            $line = $this->t(':user is covered by :delegate from :from to :to', [':user' => $d->user?->name ?? '-', ':delegate' => $d->delegate?->name ?? '-',
                ':from' => \App\Support\UserTime::read($d->starts_on)->format('d.m.Y'), ':to' => \App\Support\UserTime::read($d->ends_on)->format('d.m.Y')]).($d->reason ? ' ('.$d->reason.')' : '').'.';
            $a['text'][] = $line;
            $a['points'][] = $line;
        }
        if (Route::has('approvals.index')) {
            $a['links'][] = [$this->t('Stand-ins'), route('approvals.index', ['tab' => 'standins'])];
        }

        return $a;
    }

    /** Whether the words of a name ("Sumqayıt qəbul məntəqəsi") are all in the question, endings allowed ("məntəqəsində"). */
    private function namedIn(string $name, string $q): float
    {
        $words = array_values(array_filter(AskService::words(AskService::plain($name)), fn ($w) => mb_strlen($w) >= 3));
        if (! $words) {
            return 0.0;
        }

        return count(array_filter($words, fn ($w) => str_contains($q, ' '.(mb_strlen($w) > 5 ? mb_substr($w, 0, 5) : $w.' ')))) / count($words);
    }

    /**
     * A receiving site ("Sumqayıt qəbul məntəqəsi") or the warehouse of a store ("the warehouse of Lamiyə Store"), named in
     * the question, with what is asked of it: the contact or keeper, the receiving hours, the address. Read from the
     * names the company gave them; only what this account may see (AskKnowledge::visibleIds).
     */
    private function placeFields(User $user, string $q): ?array
    {
        // Figures about a place ("how many receipts at …") are the figures'.
        if (preg_match('~ (?:how many|count|total|sum|nece (?!saat)\w*|ne qeder|сколько(?! час)|orders?|receipts?|sifaris\w*|заказ\w*|при[её]мок|qebullar\w*) ~u', $q)) {
            return null;
        }
        $k = app(AskKnowledge::class);
        $who = (bool) preg_match('~ (?:who|whom|contact\w*|responsible|in charge|keeper|manager|kim\w*|elaqe\w*|cavabdeh\w*|mesul\w*|кто|контакт\w*|отвеча\w*|ответствен\w*|заведу\w*) ~u', $q);
        $hours = (bool) preg_match('~ (?:hours?|open\w*|when|saat\w*|isleyir\w*|acıq|aciq\w*|ne vaxt|час\w*|работа\w*|открыт\w*|когда) ~u', $q);
        $where = (bool) preg_match('~ (?:address|where|location|unvan\w*|harada|hardadir|harda|адрес\w*|где) ~u', $q);
        $sites = DB::table('sites')->whereIn('id', $k->visibleIds($user, 'site'))->get();
        $site = $sites->map(fn ($s) => [$s, $this->namedIn((string) $s->name, $q)])->filter(fn ($x) => $x[1] >= 0.99)->sortByDesc(fn ($x) => $x[1])->values();
        $place = null;
        if ($site->count() === 1) {
            $s = $site[0][0];
            $place = [$s->name, 'Delivery site', array_filter([
                ($who || ! ($hours || $where)) ? ['Contact person', trim(($s->contact_name ?: '-').($s->contact_phone ? ', '.$s->contact_phone : ''))] : null,
                ($hours || ! ($who || $where)) ? ['Receiving hours', (string) ($s->receiving_hours ?: '-')] : null,
                ($where || ! ($who || $hours)) ? ['Address', (string) ($s->address ?: '-')] : null,
            ])];
        } elseif (preg_match('~ (?:warehouse\w*|anbar\w*|склад\w*) ~u', $q)) {
            $stores = DB::table('stores')->whereIn('id', $k->visibleIds($user, 'store'))->get(['id', 'name'])
                ->filter(fn ($s) => $this->namedIn((string) $s->name, $q) >= 0.99)->values();
            $houses = $stores->count() === 1 ? DB::table('warehouses')->where('store_id', $stores[0]->id)->whereIn('id', $k->visibleIds($user, 'warehouse'))->get() : collect();
            if ($houses->count() === 1) {
                $w = $houses[0];
                $place = [$w->name.' - '.$stores[0]->name, 'Warehouse', array_filter([
                    ($who || ! $where) ? ['Keeper', (string) ($w->keeper ?: '-')] : null,
                    ($where || ! $who) ? ['Address', (string) ($w->address ?: '-')] : null,
                ])];
            }
        }
        if (! $place) {
            return null;
        }
        [$title, $label, $facts] = $place;
        $a = ['lang' => $this->lang, 'kind' => 'record', 'topic' => strtolower(str_replace(' ', '_', $label)), 'confident' => true, 'title' => $title.' - '.$this->t($label),
            'text' => [], 'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [], 'table' => null,
            'ctx' => ['tool' => 'fields', 'fields' => array_column($facts, 0)], 'route' => 'fields'];
        foreach ($facts as [$l, $v]) {
            $this->fact($a, $l, $v);
        }

        return $a;
    }

    /**
     * A product the store of this seller offers, named in the question ("the Portable pH meter", "NPK"): its price, days
     * to deliver, stock or minimum order. The name is matched on its distinctive words; two products that fit leave it.
     */
    private function offerFields(User $user, string $q): ?array
    {
        if (! $user->store_id || ! $user->allowed('marketplace')) {
            return null;
        }
        // The reorder level of stock ("minimum səviyyə", "точка заказа"): the levels of the stock page, warehouse by warehouse.
        $reorder = (bool) preg_match('~ (?:reorder\w*|re order|level|seviyye\w*|yeniden sifaris\w*|точк\w* заказ\w*|уровень|уровня|порог\w*|target stock|hedef stok|целев\w*) ~u', $q);
        $offers = DB::table('offers as o')->join('products as p', 'p.id', '=', 'o.product_id')->where('o.store_id', $user->store_id)
            ->get(['o.*', 'p.name']);
        $count = [];
        foreach ($offers as $o) {
            foreach (array_unique(array_filter(AskService::words(AskService::plain((string) $o->name)), fn ($w) => mb_strlen($w) >= 3 && ! ctype_digit($w))) as $w) {
                $count[$w] = ($count[$w] ?? 0) + 1;
            }
        }
        // A product whose own words (those no other product of the store has) are in the question.
        $fit = $offers->filter(function ($o) use ($q, $count) {
            $own = array_filter(AskService::words(AskService::plain((string) $o->name)), fn ($w) => mb_strlen($w) >= 3 && ! ctype_digit($w) && ($count[$w] ?? 0) === 1);
            $all = array_filter(AskService::words(AskService::plain((string) $o->name)), fn ($w) => mb_strlen($w) >= 3 && ! ctype_digit($w));

            // A word of the name, or its plural ("bins", "trays").
            $in = fn ($w) => (bool) preg_match('~ '.preg_quote($w, '~').'(?:s|es)? ~u', $q);
            $hit = array_filter($all, $in);
            // Half the name, or a word of it no other product has and that is not an everyday word ("NPK", "pH").
            $rare = array_filter($own, fn ($w) => $in($w) && ! \App\Support\AskVocabulary::known($w) && ! \App\Support\AskLexicon::knownWord($w));

            return $own && array_intersect($own, $hit) && (count($hit) * 2 >= count($all) || $rare);
        })->values();
        if ($fit->count() !== 1) {
            return null;
        }
        $o = $fit[0];
        $cur = (string) ($o->currency ?: 'AZN');
        // "bəs Enterprise firewall appliance-dan?" right after a product's stock or price: the same facts of this one.
        if (count(AskService::words($q)) <= 8 && ! $reorder
            && ! preg_match('~ (?:price\w*|cost\w*|how much|how many|days?|deliver\w*|stock|left|available|qiymet\w*|neceye|manat\w*|gun\w*|catdir\w*|anbar\w*|stok\w*|qalib|nece|цен\w*|стоит|сколько|дн\w*|срок\w*|остат\w*|налич\w*) ~u', $q)) {
            $last = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', \App\Support\UserTime::now()->subMinutes(max(1, (int) config('services.assistant.context_minutes', 60))))->latest('id')->first();
            $prev = (array) ($last?->answer ?? []);
            if (($prev['topic'] ?? null) === 'offer' || ($prev['topic'] ?? null) === 'stats:product') {
                $cue = ['Price' => ' price ', 'Lead time (days)' => ' days ', 'Stock' => ' stock ', 'Minimum order' => ' moq ', 'Reorder at' => ' reorder '];
                $before = (array) ($prev['ctx']['fields'] ?? []);
                ($prev['topic'] ?? null) === 'stats:product' && $before = ['Stock'];
                foreach ($before as $f) {
                    $q .= $cue[$f] ?? '';
                }
                $reorder = $reorder || in_array('Reorder at', $before, true);
            }
        }
        $qty = fn ($m) => rtrim(rtrim(number_format(((int) $m) / 1000, 3, '.', ''), '0'), '.');
        if ($reorder) {
            $levels = DB::table('stock_levels as s')->join('warehouses as w', 'w.id', '=', 's.warehouse_id')->where('s.offer_id', $o->id)
                ->orderBy('w.name')->get(['w.name', 's.reorder_milli', 's.target_milli']);
            $facts = $levels->isEmpty() ? [['Reorder at', $this->t('not set')]] : $levels->map(fn ($l) => [
                'Reorder at', ($levels->count() > 1 ? $l->name.': ' : '').($l->reorder_milli === null ? $this->t('not set') : $qty($l->reorder_milli))
                    .($l->target_milli === null ? '' : ' ('.$this->t('Fill up to').' '.$qty($l->target_milli).')'),
            ])->all();
        } else {
            $facts = null;
        }
        $facts = $facts ?? array_filter([
            preg_match('~ (?:price\w*|charge\w*|cost\w*|sell\w* (?:it|for)|how much|qiymet\w*|neceye|nece manat\w*|satiriq|цен\w*|стоит|почем|почём|продаем|продаём) ~u', $q) ? ['Price', Money::format((int) $o->price_cents, $cur)] : null,
            preg_match('~ (?:days?|lead time|deliver\w*|how (?:long|fast|soon)|gun\w*|catdir\w*|teslim\w*|дн\w*|день|срок\w*|достав\w*|привоз\w*) ~u', $q) ? ['Lead time (days)', (string) (int) $o->lead_days] : null,
            preg_match('~ (?:stock|in stock|left|available|how many|anbarda|qalib|qaliq\w*|stokda|neces?i\w*|nece (?:eded|dene|qutu|paket|kq|kilo\w*|litr\w*)|elimizde|elimde|остат\w*|налич\w*|осталось|сколько) ~u', $q)
                ? ['Stock', ($l = DB::table('stock_levels')->where('offer_id', $o->id)->selectRaw('coalesce(sum(on_hand_milli),0) as h, coalesce(sum(reserved_milli),0) as r')->first())
                    ? $this->t('On hand').' '.$qty($l->h).', '.$this->t('Reserved').' '.$qty($l->r).', '.$this->t('Free').' '.$qty(max(0, $l->h - $l->r)) : '-'] : null,
            preg_match('~ (?:minimum order|min order|moq|smallest order|minimum sifaris\w*|en az sifaris\w*|минимальн\w* (?:заказ|парти)\w*) ~u', $q) ? ['Minimum order', $qty($o->moq_milli)] : null,
        ]);
        if (! $facts) {
            return null;
        }
        $a = ['lang' => $this->lang, 'kind' => 'record', 'topic' => 'offer', 'confident' => true, 'title' => (string) $o->name,
            'text' => [], 'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [], 'table' => null,
            'ctx' => ['tool' => 'fields', 'fields' => array_column($facts, 0)], 'route' => 'fields'];
        foreach ($facts as [$l, $v]) {
            $this->fact($a, $l, $v);
        }

        return $a;
    }

    /**
     * The fields of a contract release order (CR-), payment run (PR-) or field assessment (FA-), as their pages show them,
     * to whoever can open them: release orders with their contract, payment runs to the buyer's side with invoices,
     * assessments to the buyer's side and the supplier assessed. Null when the record is not theirs or no field is asked.
     */
    private function otherRecord(User $user, string $prefix, string $number, string $q): ?array
    {
        $date = fn ($v) => $v ? \App\Support\UserTime::read($v)->format('d.m.Y') : $this->t('not yet');
        $name = fn ($id) => $id ? (string) User::whereKey($id)->value('name') : '-';
        $who = (bool) preg_match('~ (?:who|kim|кто|кем|kto) ~u', $q);
        $cue = fn (string $re) => (bool) preg_match('~ (?:'.$re.') ~u', $q);
        $total = 'total|amount|sum|mebleg\w*|cemi|umumi|ne qeder\w*|neceye|how much|сумм\w*|итог\w*|сколько|стоимост\w*|deyer\w*|value';
        $created = 'created|made|opened|prepared|yarad\w*|hazirla\w*|acib|acilib|созда\w*|составил\w*|sozdal\w*';
        $fields = [];
        if ($prefix === 'CR') {
            $row = \App\Models\ContractRelease::where('number', $number)->first();
            if (! $row || ! $user->allowed('contracts') || ! Contract::visibleTo($user)->whereKey($row->contract_id)->exists()) {
                return null;
            }
            $cur = (string) (Contract::whereKey($row->contract_id)->value('currency') ?: 'AZN');
            $label = 'Release order';
            $cue('arriv\w*|delivered|received|catdi\w*|catdiril\w*|gelib|teslim\w*|tehvil\w*|handed over|доставлен\w*|доставил\w*|пришл\w*|получ\w*|привезл\w*') && $fields['Delivered'] = $date($row->delivered_at);
            $cue('accept\w*|qebul\w*|принят\w*|принял\w*') && $fields['Accepted'] = $date($row->accepted_at);
            $cue('need\w*|lazim\w*|нужн\w*|required') && $fields['Needed by'] = $date($row->needed_by);
            $cue($total) && $fields['Total'] = Money::format((int) $row->total_cents, $cur);
            $cue('contract\w*|muqavile\w*|договор\w*|контракт\w*') && $fields['Contract'] = (string) Contract::whereKey($row->contract_id)->value('number');
            ($who || $cue($created)) && $fields['Created by'] = $name($row->created_by);
            $cue('status\w*|veziyyet\w*|статус\w*|state') && $fields['Status'] = $this->t($row->statusLabel());
            $cue('note|qeyd\w*|примечан\w*') && $fields['Note'] = (string) ($row->note ?: '-');
            $show = null;
        } elseif ($prefix === 'CN') {
            // A credit note, to whoever sees its invoice: why it was given, how much, for which invoice, where it stands.
            $row = \App\Models\CreditNote::visibleTo($user)->where('number', $number)->first();
            if (! $row) {
                return null;
            }
            $cur = (string) ($row->currency ?: 'AZN');
            $label = 'Credit note';
            $cue('why|reason\w*|sebeb\w*|niye|niyə|причин\w*|почему|зачем|for what|ne ucun') && $fields['Reason'] = (string) ($row->reason ?: '-');
            ($cue($total) || $cue('why|reason\w*|sebeb\w*|niye|причин\w*|почему')) && $fields['Total'] = Money::format((int) $row->total_cents, $cur);
            $cue('invoic\w*|faktur\w*|qaime\w*|hesab\w*|сч[её]т\w*|инвойс\w*|which') && $fields['Invoice'] = (string) (Invoice::whereKey($row->invoice_id)->value('number') ?? '-');
            $cue('supplier\w*|techizatci\w*|поставщик\w*') && ! in_array($user->role, ['supplier', 'supplier_worker'], true) && $fields['Supplier'] = (string) (Supplier::whereKey($row->supplier_id)->value('name') ?? '-');
            $cue('applied|tetbiq\w*|применен\w*|учтен\w*|учт[её]н\w*') && $fields['Applied'] = $date($row->applied_at);
            $cue('issued|date|tarix\w*|дат\w*|when|ne vaxt|когда') && $fields['Issued'] = $date($row->issued_on);
            $cue('status\w*|veziyyet\w*|статус\w*|state') && $fields['Status'] = $this->t(\App\Models\CreditNote::STATUSES[$row->status] ?? (string) $row->status);
            $show = null;
        } elseif ($prefix === 'PR') {
            $row = \App\Models\PaymentRun::where('number', $number)->first();
            if (! $row || ! $user->isSourcing() || ! $user->allowed('invoices')) {
                return null;
            }
            $cur = (string) ($row->currency ?: 'AZN');
            $label = 'Payment run';
            $cue($total) && $fields['Total'] = Money::format((int) $row->total_cents, $cur);
            $cue('invoic\w*|faktur\w*|qaime\w*|hesab\w*|сч[её]т\w*|инвойс\w*|what s in(?: it)?|whats in|what is in|icinde ne var|ne var icinde|nelerdir|что в (?:н[её]м|пакете)|что внутри|состав\w*') && $fields['Invoices'] = (string) $row->items()->count();
            ($cue($created) || ($who && ! $cue('approv\w*|tesdiq\w*|утверд\w*|одобр\w*'))) && $fields['Created by'] = $name($row->created_by);
            $cue('approv\w*|tesdiq\w*|утверд\w*|одобр\w*') && $fields['Approved by'] = $name($row->approved_by).($row->approved_at ? ' ('.$date($row->approved_at).')' : '');
            $cue('pay on|pay date|pay day|payday|payment day|payment date|odenilmeli\w*|odenmeli\w*|hansi gun\w*|which day|what day|в какой день|когда (?:надо|нужно|должн\w*) (?:\w+ )?оплат\w*|odenis gunu|odeme gunu|день оплаты|день выплаты|will (?:it|this|they|the run) be paid|when (?:is|does) it (?:get )?pa(?:id|y)|odenecek|nə vaxt odenecek|будет оплачен\w*|когда (?:его |их )?оплат\w*|odenis tarix\w*|ne vaxt oden\w*|дата оплат\w*|когда (?:будет )?оплат\w*') && $fields['Pay on'] = $date($row->pay_on);
            $cue('paid|odenib|odenil(?!meli|meyib)\w*|оплачен\w*') && ! $cue('odenilmeli\w*|odenmeli\w*|hansi gun\w*|which day|what day|в какой день') && $fields['Paid'] = $date($row->paid_at);
            $cue('status\w*|veziyyet\w*|статус\w*|state') && $fields['Status'] = $this->t($row->statusLabel());
            $show = null;
        } elseif ($prefix === 'RFI') {
            // A request for information: its request for quotation, when answers close, who asked, how many answered.
            $row = \App\Models\Rfi::visibleTo($user)->where('number', $number)->first();
            if (! $row) {
                return null;
            }
            $label = 'Request for information';
            $cue('rfq\w*|tender\w*|sorgu\w*|запрос\w* котиров\w*|какому запрос\w*|belong\w*|tied|linked|bagli\w*|aid\w*|связан\w*|относит\w*') && $fields['Request for quotation'] = (string) ($row->rfq_id ? (Rfq::whereKey($row->rfq_id)->value('number') ?? '-') : $this->t('none'));
            $cue('deadline|close\w*|closing|due|until when|answers? (?:close|due)|son tarix\w*|bagla\w*|ne vaxta qeder|срок\w*|до какого|закрыва\w*|закрыл\w*|when') && $fields['Deadline'] = $row->deadline_at ? \App\Support\UserTime::read($row->deadline_at)->format('d.m.Y H:i') : $this->t('not yet');
            ($cue($created) || ($who && ! $cue('answer\w*|respond\w*|cavab\w*|ответ\w*'))) && $fields['Created by'] = $name($row->buyer_id);
            // "kim cavab verib?", "who answered?": the companies that answered, to the buying side.
            $who && $cue('answer\w*|respon\w*|repl\w*|cavab\w*|ответ\w*') && $user->isSourcing() && $fields['Answered by'] = $row->responses()->whereNotNull('answered_at')->with('supplier:id,name')->get()->map(fn ($r) => (string) ($r->supplier?->name ?? '-'))->implode(', ') ?: $this->t('none');
            $cue('answer\w*|respon\w*|repl\w*|cavab\w*|ответ\w*') && $user->isSourcing() && $fields['Answers'] = (string) $row->responses()->whereNotNull('answered_at')->count().' / '.$row->responses()->count();
            $cue('title|name|about|what is it|adi|nedir|haqqinda|название|о ч[её]м') && $fields['Title'] = (string) $row->title;
            $cue('status\w*|veziyyet\w*|статус\w*|state|open|aciq\w*|открыт\w*') && $fields['Status'] = $this->t($row->statusLabel());
            $show = null;
        } elseif ($prefix === 'SA') {
            // A service act, to whoever sees its order: where it stands, the period, what was claimed and accepted per line,
            // who decided and what they wrote.
            $row = \App\Models\ServiceAct::visibleTo($user)->where('number', $number)->first();
            if (! $row) {
                return null;
            }
            $label = 'Service act';
            $qty = fn ($milli) => $milli === null ? $this->t('not yet') : rtrim(rtrim(number_format(((int) $milli) / 1000, 3, '.', ''), '0'), '.');
            $lines = \App\Models\ServiceActLine::where('service_act_id', $row->id)->join('purchase_order_items as i', 'i.id', '=', 'service_act_lines.purchase_order_item_id')
                ->get(['i.name', 'i.unit', 'service_act_lines.claimed_milli', 'service_act_lines.accepted_milli']);
            $cue('status\w*|veziyyet\w*|статус\w*|state|stand\w*') && $fields['Status'] = $this->t(\App\Models\ServiceAct::STATUSES[$row->status] ?? (string) $row->status);
            $cue('period\w*|dovr\w*|период\w*|which dates|what dates|from when|hansi tarixler\w*|за какой срок|за какие (?:дни|даты)|за какое время|какой срок') && $fields['Period'] = $date($row->period_from).' - '.$date($row->period_to);
            // "how many Cold-chain trips were accepted of those claimed?": the line named; no line named, every line.
            // A line is named by a word of its name no other line of the act has ("Cold-chain", "customs").
            $seen = [];
            foreach ($lines as $l) {
                foreach (array_unique(AskService::words(AskService::plain((string) $l->name))) as $x) {
                    $seen[$x] = ($seen[$x] ?? 0) + 1;
                }
            }
            $named = $lines->filter(fn ($l) => (bool) array_filter(AskService::words(AskService::plain((string) $l->name)),
                fn ($x) => mb_strlen($x) >= 4 && $seen[$x] === 1 && str_contains($q, ' '.mb_substr($x, 0, 5))));
            $claim = $cue('claim\w*|reported|submitted for|заявл\w*|заявил\w*|заявили|teleb etdi\w*|teleb etmis\w*|bildirdi\w*|bildirmis\w*|iddia\w*|units?|eded|сколько');
            $accept = $cue('accept\w*|approved|qebul\w*|tesdiq\w*|принял\w*|приняли|принят\w*|утвердил\w*');
            if ($named->isNotEmpty() || ($claim && $accept)) {
                $fields['Lines'] = ($named->isNotEmpty() ? $named : $lines)->map(fn ($l) => $l->name.': '
                    .$this->t('accepted').' '.$qty($l->accepted_milli).' / '.$this->t('claimed').' '.$qty($l->claimed_milli).' '.$l->unit)->implode('; ');
            } elseif ($cue('lines?|items?|positions?|строк\w*|позици\w*|setir\w*|setr\w*|bend\w*|pozisiya\w*')) {
                $fields['Lines'] = (string) $lines->count();
            }
            // "who signed off on it on our side and what did they write?": who decided, when, and the note of the decision.
            $decide = $cue('decid\w*|sign\w* off|signed|approv\w*|reject\w*|accepted it|who accepted|qerar\w*|tesdiq\w*|redd\w*|qebul ed\w*|kim qebul\w*|решени\w*|утверд\w*|отклон\w*|кто прин\w*|подписал\w*');
            ($decide || ($who && ! $cue('submit\w*|sent|teqdim\w*|gonder\w*|подал\w*|отправ\w*'))) && $fields['Decided by'] = $row->decided_by ? $name($row->decided_by).($row->decided_at ? ' ('.$date($row->decided_at).')' : '') : $this->t('not yet');
            $cue('write|wrote|written|say|said|comment\w*|note|reason\w*|why|yazib|yazdi\w*|qeyd\w*|serh\w*|sebeb\w*|написал\w*|коммент\w*|примечан\w*|причин\w*|почему') && $fields['Decision note'] = (string) ($row->decision_note ?: ($row->note ?: '-'));
            $cue('submit\w*|sent|teqdim\w*|gonder\w*|подал\w*|отправ\w*') && $fields['Submitted by'] = $name($row->submitted_by).' ('.$date($row->created_at).')';
            $cue('order\w*|po|sifaris\w*|zakaz\w*|заказ\w*|purchase') && $fields['Purchase order'] = (string) (PurchaseOrder::whereKey($row->purchase_order_id)->value('number') ?? '-');
            $cue('supplier\w*|vendor\w*|techizatci\w*|поставщик\w*|company|sirket\w*|компани\w*') && $user->isSourcing() && $fields['Supplier'] = (string) (Supplier::whereKey($row->supplier_id)->value('name') ?? '-');
            $show = null;
        } elseif ($prefix === 'GR') {
            // A goods receipt, to the buying side that sees its order: who received it, on which day, for which order.
            $row = \App\Models\GoodsReceipt::where('number', $number)->first();
            if (! $row || ! $user->isSourcing() || ! PurchaseOrder::visibleTo($user)->whereKey($row->purchase_order_id)->exists()) {
                return null;
            }
            $label = 'Goods receipt';
            // "what was received?", "nə qəbul edilib?", "что приняли?": the lines received, accepted and turned back.
            $what = $cue('what (?:(?:was|were|got|did (?:we|they)) )?(?:receiv\w*|accept\w*)|items?|lines?|goods|mallar\w*|mehsul\w*|ne (?:qebul|teslim)\w*|neler\w*|позици\w*|товар\w*|что (?:принял\w*|принят\w*|получ\w*|пришл\w*)|rejected|qebul edilmeyen|geri qaytar\w*|отклон\w*|не принят\w*');
            if ($what) {
                $names = \App\Models\PurchaseOrderItem::whereIn('id', \App\Models\GoodsReceiptItem::where('goods_receipt_id', $row->id)->select('purchase_order_item_id'))->get(['id', 'name', 'unit'])->keyBy('id');
                $qty = fn (int $milli) => rtrim(rtrim(number_format($milli / 1000, 3, '.', ''), '0'), '.');
                $fields['Items'] = \App\Models\GoodsReceiptItem::where('goods_receipt_id', $row->id)->get()->map(fn ($i) => ($names[$i->purchase_order_item_id]->name ?? '-').': '.$qty((int) $i->accepted_milli).' '.($names[$i->purchase_order_item_id]->unit ?? '')
                    .((int) $i->rejected_milli > 0 ? ' ('.$this->t('Rejected').': '.$qty((int) $i->rejected_milli).')' : ''))->implode('; ') ?: $this->t('none');
            }
            // "who supplied it?", "кто поставщик?": the supplier of the order received, not who signed for it.
            $bySupplier = $cue('supplier\w*|vendor\w*|techizatci\w*|postavs\w*|поставщик\w*|who supplied|who sent|who delivered|kim gonderib|kim getirib|кто постав\w*|кто привез\w*|от кого');
            $bySupplier && $fields['Supplier'] = (string) (Supplier::whereKey(PurchaseOrder::whereKey($row->purchase_order_id)->value('supplier_id'))->value('name') ?? '-');
            (($who && ! $bySupplier) || (! $what && $cue('receiv\w*|qebul\w*|teslim\w*|принял\w*|получил\w*|принят\w*'))) && $fields['Received by'] = $name($row->received_by);
            $cue('when|date|day|ne vaxt|hansi gun\w*|tarix\w*|когда|дат\w*|день|какого числа|on what') && $fields['Received on'] = $date($row->received_on);
            $cue('order\w*|po|pos|sifaris\w*|zakaz\w*|заказ\w*|purchase') && $fields['Purchase order'] = (string) (PurchaseOrder::whereKey($row->purchase_order_id)->value('number') ?? '-');
            $cue('note|qeyd\w*|примечан\w*|comment\w*|коммент\w*') && $fields['Note'] = (string) ($row->note ?: '-');
            $show = null;
        } else {
            $row = \App\Models\FieldAssessment::visibleTo($user)->where('number', $number)->first();
            if (! $row) {
                return null;
            }
            $label = 'Field assessment';
            $cue('due|deadline|son tarix\w*|muddet\w*|срок\w*|until when|ne vaxta qeder|nece\w* qeder|hansi tarixe qeder|verilmeli\w*|teqdim edilmeli\w*|до какого') && $fields['Due'] = $date($row->due_on);
            // "кто ездил на проверку?", "who went on the visit?", "kim gedib yoxlayıb?": the field worker, not who asked for it.
            $went = $cue('assigned|field worker\w*|which worker|inspector|sahe isci\w*|sahe emekdas\w*|полев\w* сотрудник\w*|who (?:does|did|will do|is doing|checks|checked|went|visited|inspected|carried)|icraci\w*|kim (?:yoxla\w*|gedib|getdi|gedecek|baxib|baxdi)|kime tapsir\w*|исполнител\w*|кто (?:проводит|провод\w*|провер\w*|делает|делал|ездил|ездит|поедет|выезжал)|назначен\w*|ездил\w*|выезжал\w*');
            ($cue('asked|requested|ordered|sifaris\w*|isteyib|запросил\w*|заказал\w*|инициат\w*') || ($who && ! $went && $cue('request\w*|tələb|teleb\w*|запрос\w*|проверк\w*'))) && $fields['Asked by'] = $name($row->requested_by);
            $went && $fields['Assigned to'] = $name($row->assigned_to);
            $cue('rfq\w*|tender\w*|sorgu\w*|запрос\w* котиров\w*|какому запрос\w*|tied|linked|bagli\w*|связан\w*') && $fields['Request for quotation'] = (string) ($row->rfq_id ? Rfq::whereKey($row->rfq_id)->value('number') : $this->t('none'));
            // The supplier assessed: a sourcing user's to see, and a supplier's own people's when it is their company.
            $cue('supplier\w*|vendor\w*|company|techizatci\w*|sirket\w*|firma\w*|поставщик\w*|компани\w*|фирм\w*') && (! in_array($user->role, ['supplier', 'supplier_worker'], true) || ((int) $row->supplier_id && (int) $row->supplier_id === (int) $user->supplier_id)) && $fields['Supplier'] = (string) (Supplier::whereKey($row->supplier_id)->value('name') ?? '-');
            $cue('title|name|about|what is it|adi|nedir|haqqinda|название|о ч[её]м') && $fields['Title'] = (string) $row->title;
            $cue('submitted|sent|teqdim\w*|gonderil\w*|отправ\w*|сдан\w*') && $fields['Submitted'] = $date($row->submitted_at);
            $cue('decid\w*|approv\w*|reject\w*|accept\w*|sign\w* off|qerar\w*|tesdiq\w*|redd\w*|qebul\w*|решени\w*|утверд\w*|отклон\w*|принят\w*|принял\w*') && $fields['Decided'] = $date($row->decided_at).($row->decided_by ? ' - '.$name($row->decided_by) : '');
            $cue('finding\w*|result\w*|netice\w*|tapinti\w*|вывод\w*|результат\w*|замечан\w*') && $fields['Findings'] = (string) ($row->findings ?: '-');
            $cue('status\w*|veziyyet\w*|статус\w*|state') && $fields['Status'] = $this->t($row->statusLabel());
            $show = 'assessments.show';
        }
        // "FA-… сколько дней назад приняли?": the days since the one date shown.
        if (preg_match('~ (?:how many days|days ago|nece gun\w*|сколько (?:\S+ )?дн\w*) ~u', $q)) {
            $dated = array_filter($fields, fn ($v) => preg_match('~^(\d{2})\.(\d{2})\.(\d{4})~', (string) $v));
            if (count($dated) === 1 && preg_match('~^(\d{2})\.(\d{2})\.(\d{4})~', (string) reset($dated), $m)) {
                $d = -\App\Support\UserTime::daysFromToday($m[3].'-'.$m[2].'-'.$m[1]);
                $fields['Days'] = $d >= 0 ? $this->t(':n days ago', [':n' => $d]) : $this->t(':n days left', [':n' => -$d]);
            }
        }
        // A fact no cue above reads, or the other part of a question that asks two things.
        $extra = app(AskFacts::class)->ask($user, $prefix, $row, $q, $this->lang, array_keys($fields));
        foreach ($extra as [, $l, $v]) {
            $fields[$l] = $v;
        }
        // "show me PR-W00002", "GR-2026-W0101 nədir?", "что за CN-WF127?": no field named - the card of the record, its main fields.
        if (! $fields) {
            $fields = match ($prefix) {
                'PR' => ['Status' => $this->t($row->statusLabel()), 'Total' => Money::format((int) $row->total_cents, $cur), 'Invoices' => (string) $row->items()->count(), 'Pay on' => $date($row->pay_on), 'Paid' => $date($row->paid_at)],
                'GR' => ['Purchase order' => (string) (PurchaseOrder::whereKey($row->purchase_order_id)->value('number') ?? '-'), 'Received on' => $date($row->received_on), 'Received by' => $name($row->received_by)],
                'CN' => array_filter(['Invoice' => (string) (Invoice::whereKey($row->invoice_id)->value('number') ?? '-'), 'Total' => Money::format((int) $row->total_cents, $cur),
                    'Status' => $this->t(\App\Models\CreditNote::STATUSES[$row->status] ?? (string) $row->status), 'Reason' => (string) ($row->reason ?: '-'),
                    'Supplier' => in_array($user->role, ['supplier', 'supplier_worker'], true) ? null : (string) (Supplier::whereKey($row->supplier_id)->value('name') ?? '-')], fn ($v) => $v !== null),
                'SA' => ['Status' => $this->t(\App\Models\ServiceAct::STATUSES[$row->status] ?? (string) $row->status), 'Period' => $date($row->period_from).' - '.$date($row->period_to),
                    'Purchase order' => (string) (PurchaseOrder::whereKey($row->purchase_order_id)->value('number') ?? '-'), 'Lines' => (string) \App\Models\ServiceActLine::where('service_act_id', $row->id)->count()],
                'CR' => ['Contract' => (string) Contract::whereKey($row->contract_id)->value('number'), 'Total' => Money::format((int) $row->total_cents, $cur), 'Status' => $this->t($row->statusLabel()), 'Delivered' => $date($row->delivered_at)],
                'RFI' => ['Title' => (string) $row->title, 'Request for quotation' => (string) ($row->rfq_id ? (Rfq::whereKey($row->rfq_id)->value('number') ?? '-') : $this->t('none')),
                    'Deadline' => $row->deadline_at ? \App\Support\UserTime::read($row->deadline_at)->format('d.m.Y H:i') : $this->t('not yet'), 'Status' => $this->t($row->statusLabel())],
                default => ['Title' => (string) $row->title, 'Due' => $date($row->due_on), 'Assigned to' => $name($row->assigned_to), 'Status' => $this->t($row->statusLabel())],
            };
        }
        $a = ['lang' => $this->lang, 'kind' => 'record', 'topic' => strtolower($prefix), 'confident' => true, 'title' => $number.' - '.$this->t($label),
            'text' => [], 'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [], 'table' => null,
            'ctx' => ['record' => $number, 'tool' => 'fields', 'fields' => array_keys($fields)], 'route' => 'fields'];
        foreach ($fields as $l => $v) {
            $this->fact($a, $l, $v);
        }
        if ($prefix === 'PR' && isset($fields['Invoices'])) {
            foreach ($row->items()->with('invoice:id,number', 'supplier:id,name')->get() as $it) {
                $line = (string) ($it->invoice?->number ?? '-').' - '.($it->supplier?->name ?? '-').' - '.Money::format((int) $it->amount_cents, (string) ($row->currency ?: 'AZN'));
                $a['text'][] = $line;
                $a['points'][] = $line;
            }
        }
        if ($show && Route::has($show)) {
            $a['links'][] = [$number, route($show, ['number' => $number])];
        }

        return $a;
    }

    /**
     * A supplier named in the question, for the buyer's side: its rating, city, contact, status, category, the date it
     * joined, its latest scorecard, open action plan, documents and the people on its account. A supplier asks the same of
     * its own company profile ("our rating", "bizim sənədlərimiz"), never of another company.
     */
    private function supplierFields(User $user, string $question, string $q): ?array
    {
        $cues = [
            'Rating' => '~ (?:rating\w*|reyting\w*|reytinq\w*|рейтинг\w*|ulduz\w*|stars?|звезд\w*) ~u',
            'Early payment discount' => '~ (?:early[- ]?payment\w*|early pay\w*|pay early|discount\w*|endirim\w*|erken odeme\w*|tez odeme\w*|tez odesek|скидк\w*|досрочн\w*) ~u',
            'Scorecard' => '~ (?:scorecard\w*|score card\w*|карточк\w*|оценк\w* за (?:январ|феврал|март|апрел|ма[йя]|июн|июл|август|сентябр|октябр|ноябр|декабр)\w*|(?:score|qiymet\w*|bal\w*) (?:for|ucun) (?:january|february|march|april|may|june|july|august|september|october|november|december|yanvar|fevral|mart|aprel|may|iyun|iyul|avqust|sentyabr|oktyabr|noyabr|dekabr)\w*|skorkart\w*|скоркард\w*|скоркарт\w*|оценочн\w* карт\w*|qiymetlendirme kart\w*|last score|son qiymet\w*|последн\w* оценк\w*|оценк\w* в последн\w*) ~u',
            'Action plan' => '~ (?:action plan\w*|actions?|корректир\w*|план\w* (?:действ|мероприят)\w*|tedbir plan\w*|tedbirler\w*|islah\w*|feday?l\w* plan\w*) ~u',
            'Documents' => '~ (?:document\w*|sened\w*|документ\w*|certificat\w*|справк\w*|arayis\w*|sertifikat\w*|сертификат\w*|licen[sc]\w*|lisenziya\w*|лицензи\w*|insurance|sigorta\w*|страхов\w*|rekvizit\w*|реквизит\w*|bank details) ~u',
            'People' => '~ (?:accounts?|users?|people|who works|employees|istifadeci\w*|hesablar\w*|emekdas\w*|isci\w*|аккаунт\w*|пользовател\w*|сотрудник\w*|учетн\w* запис\w*|уч[её]тк\w*) ~u',
            'Since' => '~ (?:since when|since|how long|joined|registered|member since|nece vaxtdan|ne vaxtdan|ne vaxt qeydiyyat\w*|qeydiyyatdan ne vaxt|с какого (?:времени|числа|года)|как давно|когда (?:зарегистр|добав|появил)\w*|s kakogo vremeni|kak davno) ~u',
            'City' => '~ (?:city|seher\w*|город\w*|where is|where are|harda|haradadir|hardandir|haradandir|откуда|из какого) ~u',
            'Contact' => '~ (?:contact\w*|elaqe\w*|контакт\w*|who to call|kimle elaqe|с кем связ\w*) ~u',
            'Email' => '~ (?:e ?mail\w*|e poct\w*|почт\w*) ~u',
            'Phone' => '~ (?:phone\w*|telefon\w*|телефон\w*) ~u',
            'Status' => '~ (?:status\w*|veziyyet\w*|статус\w*|active|aktiv\w*|blocked|blok\w*|активн\w*|заблок\w*) ~u',
            'Category' => '~ (?:category|kateqoriya\w*|категори\w*) ~u',
            'Legal name' => '~ (?:legal name|huquqi ad\w*|юридическ\w* (?:назван|имя)\w*|full name|tam ad\w*|полное название) ~u',
        ];
        // The words of a name ("Ulduz Sənaye", "Aktiv Tikinti") are not a field asked.
        $unnamed = ' '.implode(' ', array_filter(explode(' ', trim($q)), fn ($w) => ! isset(\App\Support\AskVocabulary::nameWords()[$w]))).' ';
        $asked = array_keys(array_filter($cues, fn ($re) => (bool) preg_match($re, $unnamed)));
        // "my assessments in status assigned", "statuses of our invoices": the status of records, not of the company.
        if ($asked === ['Status'] && preg_match('~ (?:assessment\w*|yoxlama\w*|проверк\w*|orders?|invoices?|rfqs?|quotes?|contracts?|sifaris\w*|faktura\w*|muqavile\w*|sorgu\w*|teklif\w*|заказ\w*|сч[её]т\w*|договор\w*|запрос\w*) ~u', $unnamed)) {
            return null;
        }
        // "How do I upload a document?", "sənədi hara yükləyim?": a how-to, the handbook's; not the figures.
        if (preg_match('~ (?:how (?:do|can|should|to|would)|nece (?:\w+ )?(?:yukle|elave|deyis|yenile|edim|edek|yarad|atim|gonder)\w*|hara\w* (?:yukle|at|gonder|elave)\w*|harda (?:yukle|at|gonder|elave)\w*|где (?:загруз|добав|измен)\w*|как (?:\w+ )?(?:загруз|добав|измен|обнов|прикреп|прилож|приклад|отправ|постав|указ)\w*|how (?:do|can) (?:i|we) (?:add|attach|upload|change|update)|nece (?:\w+ )?(?:elave|yerlesdir|qos|bagla)\w*|upload\w*|yukle(?:yim|mek|yek|me)\w*|atim|загруз\w*|прикреп\w*|where (?:do|can|should) i|(?:hara\w*|harda|harada) (?:\S+ )?\S+(?:im|yim|aq|ek|yaq|yek)|куда (?:\S+ )?(?:вписа|ввест|внест|вбит|записа|постав|загруз)\w*|где (?:\S+ )?(?:поменя|указа|вписа|ввест|внест|измен)\w*) ~u', $q)) {
            return null;
        }
        // "score", "bal", "оценка" alone: the rating, unless a scorecard is named.
        if (! in_array('Scorecard', $asked, true) && preg_match('~ (?:score|bal|ballari|балл\w*|оценк\w*) ~u', $q)) {
            $asked[] = 'Rating';
        }
        // "the documents' expiry", "sənədin bitmə tarixi": the documents, the date is in them; "action plan … deadline" too.
        if (array_intersect($asked, ['Documents', 'Action plan', 'Scorecard', 'People'])) {
            $asked = array_values(array_diff($asked, ['Status', 'Contact']));
        }
        // "Где моя оценка?", "where can I see my rating?": where on the site, the handbook's; "where is it based" is the city.
        if (! in_array('City', $asked, true) && preg_match('~ (?:где|where|harada|harda|hardadir|haradadir|hansi sehife\w*|which page|на какой странице) ~u', $q)) {
            return null;
        }
        if (! $asked) {
            return null;
        }
        if ($user->isSourcing() && $user->allowed('suppliers')) {
            $supplier = $this->contextSupplier($user, $question);
        } elseif (in_array($user->role, ['supplier', 'supplier_worker'], true) && $user->supplier_id
            && preg_match('~ (?:\w+(?:imiz|imizin|imize|imizi|umuz|umuzun)|our|my|we|us|bizim|menim|bizde|наш\w*|мо\w+|у нас|company profile|profile|profil\w*|профил\w*|sirketimiz\w*|shirketimiz\w*) ~u', $q)
            && ! preg_match('~ (?:all|every|average|butun|hamisi|все|средн\w*) ~u', $q)) {
            $supplier = Supplier::find($user->supplier_id);
        } else {
            return null;
        }
        if (! $supplier) {
            return null;
        }
        $a = ['lang' => $this->lang, 'kind' => 'record', 'topic' => 'supplier', 'confident' => true, 'title' => (string) $supplier->name,
            'text' => [], 'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [], 'table' => null,
            'ctx' => ['tool' => 'fields', 'supplier' => $supplier->id, 'fields' => $asked], 'route' => 'fields'];
        $date = fn ($v) => $v ? \App\Support\UserTime::read($v)->format('d.m.Y') : '-';
        foreach ($asked as $label) {
            switch ($label) {
                case 'Early payment discount':
                    if (! $user->isSourcing() && ! in_array($user->role, ['supplier', 'supplier_worker'], true)) {
                        $this->hidden($a, 'Early payment discount');
                        break;
                    }
                    $this->fact($a, 'Early payment discount', $supplier->early_discount_bp ? rtrim(rtrim(number_format($supplier->early_discount_bp / 100, 2, '.', ''), '0'), '.').'% - '.$this->t('if paid within :n days', [':n' => (int) $supplier->early_discount_days]) : $this->t('none'));
                    break;
                case 'Scorecard':
                    // "оценка за ноябрь", "the scorecard for October": that month's card; else the latest.
                    $months = ['01' => 'jan|yanvar|январ', '02' => 'feb|fevral|феврал', '03' => 'march|mart|март', '04' => 'april|aprel|апрел', '05' => 'may|ма[йя]', '06' => 'june|iyun|июн', '07' => 'july|iyul|июл', '08' => 'august|avqust|август', '09' => 'september|sentyabr|сентябр', '10' => 'october|oktyabr|октябр', '11' => 'november|noyabr|ноябр', '12' => 'december|dekabr|декабр'];
                    $month = null;
                    foreach ($months as $mm => $re) {
                        if (preg_match('~ (?:'.$re.')\w* ~u', $q)) {
                            $month = $mm;
                        }
                    }
                    $card = \App\Models\SupplierScorecard::where('supplier_id', $supplier->id)->when($month, fn ($w) => $w->where('period', 'like', '%-'.$month))->orderByDesc('period')->orderByDesc('id')->first();
                    if (! $card) {
                        $this->fact($a, 'Latest scorecard', $this->t('none'));
                        break;
                    }
                    $this->fact($a, $month ? 'Scorecard' : 'Latest scorecard', (string) $card->period);
                    $this->fact($a, 'Score', number_format($card->score_tenths / 10, 1).' / 5');
                    foreach (['quality' => 'Quality', 'delivery' => 'Delivery', 'price' => 'Price', 'service' => 'Service'] as $col => $l) {
                        if ($card->{$col} !== null) {
                            $a['points'][] = $this->t($l).': '.$card->{$col};
                        }
                    }
                    break;
                case 'Action plan':
                    $open = \App\Models\SupplierAction::where('supplier_id', $supplier->id)->where('status', 'open')->orderBy('due_on')->get();
                    $this->fact($a, 'Open actions', (string) $open->count());
                    foreach ($open as $act) {
                        $a['text'][] = $act->title.' - '.$this->t('Due').': '.$date($act->due_on);
                        $a['points'][] = $act->title.' - '.$date($act->due_on);
                    }
                    break;
                case 'Documents':
                    // The documents tab: the buyer's side, and the supplier's own administrator (as the download allows).
                    if (! $user->isSourcing() && $user->role !== 'supplier') {
                        $this->hidden($a, 'Documents');
                        break;
                    }
                    $docs = \App\Models\SupplierDocument::where('supplier_id', $supplier->id)->orderBy('expires_on')->get();
                    // "the bank details letter": only the type named, when one is.
                    $types = ['bank' => '~ (?:bank\w*|rekvizit\w*|реквизит\w*|банк\w*) ~u', 'insurance' => '~ (?:insurance|sigorta\w*|страхов\w*) ~u', 'tax' => '~ (?:tax|vergi\w*|налог\w*) ~u', 'iso' => '~ (?:iso|quality|keyfiyyet\w*|качеств\w*) ~u', 'registration' => '~ (?:registration|qeydiyyat\w*|регистрац\w*) ~u'];
                    $only = array_keys(array_filter($types, fn ($re) => (bool) preg_match($re, $q)));
                    if ($only) {
                        $docs = $docs->whereIn('type', $only);
                    }
                    $this->fact($a, 'Documents', (string) $docs->count());
                    foreach ($docs as $d) {
                        $line = $this->t(\App\Models\SupplierDocument::TYPES[$d->type] ?? (string) $d->type).($d->title ? ' ('.$d->title.')' : '').' - '.$this->t('Expires').': '.$date($d->expires_on);
                        $a['text'][] = $line;
                        $a['points'][] = $line;
                    }
                    break;
                case 'People':
                    // "Field workers", "sahə işçiləri", "выездные сотрудники": those accounts only; else every account, with its role.
                    $field = (bool) preg_match('~ (?:field workers?|sahe isci\w*|sahe emekdas\w*|выездн\w*|полев\w*) ~u', $q);
                    $people = User::where('supplier_id', $supplier->id)->when($field, fn ($w) => $w->where('role', 'supplier_worker'))->orderBy('name')->get(['name', 'role']);
                    $this->fact($a, $field ? 'Field workers' : 'Accounts', (string) $people->count());
                    foreach ($people as $p) {
                        $line = $p->name.($field ? '' : ' - '.$this->t(\App\Support\Perm::ROLES[$p->role] ?? $p->role));
                        $a['text'][] = $line;
                        $a['points'][] = $line;
                    }
                    break;
                default:
                    $value = match ($label) {
                        'Rating' => $supplier->rating_tenths !== null ? number_format($supplier->rating_tenths / 10, 1).' / 5' : '-',
                        'Since' => $date($supplier->created_at),
                        'City' => trim(($supplier->city ?? '-').($supplier->country ? ', '.$supplier->country : '')),
                        'Contact' => trim(($supplier->contact_name ?? '-').($supplier->email ? ', '.$supplier->email : '').($supplier->phone ? ', '.$supplier->phone : '')),
                        'Email' => (string) ($supplier->email ?: '-'),
                        'Phone' => (string) ($supplier->phone ?: '-'),
                        'Status' => $this->t(Supplier::STATUSES[$supplier->status] ?? (string) $supplier->status),
                        'Category' => $this->t((string) ($supplier->category?->name ?? '-')),
                        'Legal name' => (string) ($supplier->legal_name ?: $supplier->name),
                    };
                    $this->fact($a, $label, $value);
            }
        }
        if ($user->isSourcing() && Route::has('suppliers.show')) {
            $a['links'][] = [(string) $supplier->name, route('suppliers.show', $supplier)];
        }

        return $a;
    }

    /** Figures of the quotations of one request: count, cheapest and dearest with who, average, the gap, delivery days. */
    private function quoteFigures(array &$a, Rfq $rfq, User $user, string $q): void
    {
        if (! $user->isSourcing()) {
            $this->hidden($a, 'Quotations');

            return;
        }
        $quotes = $rfq->quotes()->whereIn('status', ['submitted', 'won', 'lost'])->with('supplier')->get();
        $this->fact($a, 'Quotations', (string) $quotes->count());
        if ($quotes->isEmpty()) {
            return;
        }
        $cur = (string) $quotes->first()->currency;
        $days = $quotes->whereNotNull('delivery_days');
        $daysAsked = (bool) preg_match('~ (?:days?|gun\w*|дн\w*|срок\w*|muddet\w*|lead time|deliver\w*|catdir\w*|постав\w*|fastest|shortest|quickest|en tez|en qisa\w*|коротк\w*|быстр\w*) ~u', $q);
        if (! $rfq->pricesHidden() && (! $daysAsked || preg_match('~ (?:cheap\w*|dear\w*|price\w*|qiymet\w*|цен\w*|ucuz\w*|bahali\w*|дешев\w*|дорог\w*|mebleg\w*|сумм\w*|ferq\w*|difference|разниц\w*|average|orta\w*|средн\w*) ~u', $q))) {
            $low = $quotes->sortBy('total_cents')->first();
            $high = $quotes->sortByDesc('total_cents')->first();
            $this->fact($a, 'Cheapest', Money::format((int) $low->total_cents, $cur).' - '.$low->supplier?->name);
            $this->fact($a, 'Dearest', Money::format((int) $high->total_cents, $cur).' - '.$high->supplier?->name);
            $this->fact($a, 'Average', Money::format((int) round($quotes->avg('total_cents')), $cur));
            $this->fact($a, 'Difference', Money::format((int) $high->total_cents - (int) $low->total_cents, $cur));
            // "the second-lowest quote", "ikinci ən ucuz", "второе по дешевизне".
            if ($quotes->count() >= 2 && preg_match('~ (?:second|ikinci|втор\w*|2nd) ~u', $q)) {
                $dear = (bool) preg_match('~ (?:highest|dearest|most expensive|baha\w*|дорог\w*|высок\w*) ~u', $q);
                $two = ($dear ? $quotes->sortByDesc('total_cents') : $quotes->sortBy('total_cents'))->values()[1];
                $this->fact($a, $dear ? 'Second highest' : 'Second lowest', Money::format((int) $two->total_cents, $cur).' - '.$two->supplier?->name);
            }
        } elseif ($rfq->pricesHidden()) {
            $a['text'][] = $this->t('The prices of a sealed request open when quoting closes.');
        }
        // Against the budget: how many came in over it, how many under.
        if (! $rfq->pricesHidden() && $rfq->budget_cents && preg_match('~ (?:budget\w*|budce\w*|бюджет\w*) ~u', $q)) {
            $this->fact($a, 'Budget', Money::format((int) $rfq->budget_cents, $cur));
            $this->fact($a, 'Over the budget', (string) $quotes->where('total_cents', '>', $rfq->budget_cents)->count());
            $this->fact($a, 'Within the budget', (string) $quotes->where('total_cents', '<=', $rfq->budget_cents)->count());
        }
        if ($daysAsked && $days->count()) {
            $fast = $days->sortBy('delivery_days')->first();
            $this->fact($a, 'Fastest delivery', $fast->delivery_days.' '.$this->t('days').' - '.$fast->supplier?->name);
            $this->fact($a, 'Average delivery time', (int) round($days->avg('delivery_days')).' '.$this->t('days'));
        }
    }
}
