<?php

namespace App\Services;

use App\Models\User;

/**
 * The task map of Ask 48Source: every procedure of the handbook keyed by what it is done to (an order, an invoice, a
 * request…) and what is done (send, approve, receive…), each in the words people use in the three languages: the
 * site's own, loanwords ("zakaz", "postavşik", "кп"), slang and Russian typed in Latin letters ("kak sozdat zayavku").
 *
 * A how-to question that names one thing and one doing gets the procedure for them, whatever the other words are:
 * "zakazı postavşikə necə yollayım?" is "issue the order to the supplier". A follow-up that names only a doing ("bəs
 * göndərdikdən sonra dəyişə bilərəm?") takes the thing from the question before it.
 *
 * Null when no task fits, or when two fit equally: the handbook search then answers.
 */
class AskTasks
{
    /** What a task is done to: word beginnings, folded ("=" for a whole word). */
    private const THINGS = [
        'order' => ['order', '=po', '=pos', 'sifaris', 'zakaz', 'заказ', 'дозаказ', 'purchase order'],
        'rfq' => ['rfq', 'tender', 'назвать цен', 'nazvat cen', 'request for price', 'ask for prices', 'qiymet istey', 'sorgu', 'zapros', 'запрос', 'тендер', '=request', '=requests', 'price request', 'qiymet sorgu', 'qiymet iste', 'запросить цен', 'запрос цен', '=invitation', '=invitations', 'devet', 'приглашен', 'cagirislar'],
        'quote' => ['quot', 'offer', '=bid', '=bids', 'teklif', 'kommersiya', '=kp', '=кп', 'коммерческ', 'предложен', 'котиров', 'my price', 'qiymet ver', 'qiymetimi', 'price after', 'verdiyim qiymet', 'yazdigim qiymet', 'my bid', 'ставк', 'bidder', 'yazdigi reqem', 'yazdiqlari reqem', 'their prices', 'prices from', 'цены от', 'цены поставщик', 'qiymetlerini'],
        'invoice' => ['invoic', 'invoys', 'invoyc', '=billed', 'schot', 'shet', '=bill', '=bills', 'faktur', 'qaime', '=hesab', 'счет', 'счёт', 'инвойс', 'schet', '=hesabi', '=hesablari', '=hesabda', '=hesabini', '=hesablarin', '=hesabim', '=hesabimi'],
        'requisition' => ['requisit', '=pr', 'purchase request', 'teleb', 'zayavk', 'заявк', 'daxili istek', 'alis istey', 'alis istek', 'потребност', 'internal request', 'erize', '=istek', '=isteyi', '=istegi', '=isteyim', '=isteyimi', 'internal order', 'purchase req', 'внутренн', 'icerid', 'daxili'],
        'contract' => ['contract', 'agreement', 'muqavile', 'dogovor', 'договор', 'контракт', 'framework', 'рамочн', 'cerceve', 'зафиксир', 'fixed price', 'agreed price', 'price agreement', 'sabit qiymet', 'фиксированн цен', 'framework deal'],
        'goods' => ['goods', 'stuff', '=mal', '=mali', '=malin', '=mala', '=maldan', '=malim', '=mallari', 'mallar', 'tovar', 'товар', '=boxes', 'shipment', 'gruz', 'груз', 'receipt', 'qebz', 'new item', 'new position', 'позици', '=item', '=items', '=yuk', '=yuku', '=yukler', '=bag', '=parcel', '=paket', 'пакет', 'посылк', 'new batch', 'нов парти', 'teze partiya'],
        'supplier' => ['supplier', 'vendor', 'techizatci', 'tedarukcu', 'postavs', 'поставщик', 'контрагент', '=firma', '=firmani', '=firmaya', '=firmadan', 'firmalar', 'фирм', 'firmam'],
        'user' => ['=user', '=users', 'employee', 'new hire', 'staff', 'isci', 'istifadeci', 'yuzer', 'юзер', 'пользовател', 'сотрудник', 'новичк', 'новенк', 'teze oglan', 'yeni isci', '=giris', 'login', 'доступ к систем', 'учетн запис', 'аккаунт'],
        'budget' => ['budget', 'budce', 'бюджет', 'лимит', 'бабл', '=pul', 'pul asma', 'xerc limit', 'planned to spend', 'spending limit', 'cap what', 'cap spend', 'xerci mehdud', 'ограничить расход', 'лимит расход'],
        'payrun' => ['payment run', 'odenis paket', 'bank file', 'banka fayl', 'платежн', 'one go', 'bir defeye', 'hamisini birden', 'разом', 'пачк', 'several invoices', 'bunch of invoices', 'birdefelik', 'toplu ode', 'bulk pay', 'at once', 'сразу несколько', 'массов'],
        'auction' => ['auction', 'auksion', 'herrac', 'аукцион', 'на понижение', 'real time', 'реальном времени', 'bid down', 'each other down', 'outbid', 'bir birini', 'birbirini', 'перебива', 'друг друга', 'торговал', 'торги', 'torgi'],
        'rfi' => ['=rfi', 'information request', 'melumat sorgu', 'запрос информац', 'questions before', 'sual gonder', 'qiymet istemeden', 'before going out to tender', 'вопрос поставщик', 'before any pricing', 'before pricing', 'qiymet sorusmamis', 'qiymet sorusmadan', 'до запроса цен', 'вопросы до', 'evvel suallar'],
        'field' => ['field assess', 'yerinde', 'saha yoxla', 'выездн', 'на месте', 'site visit', 'in person', 'obyekte bax', 'check the site', 'на объект', 'выезд', 'on-site', 'on site', 'inspection', 'yoxlamani', 'проверку на объект', 'проверка на объект', 'checking the site', 'checked the site', 'yoxlama', 'workshop', 'premises', 'factory', 'площадк', 'производств', 'zavod', 'assessment', 'site check', 'field worker', 'sahe isci'],
        'stock' => ['stock', 'ostatok', 'sklad', 'anbar', '=stok', 'остат', 'склад', 'inventor', '=qaliq', 'running low', 'low on', 'qurtarir', 'azalir', 'azalan', 'qurtaranda', 'gets low', 'goes low', 'low in stock', 'low stock', 'заканчива', 'мало остал', 'закончится', 'shelves', '=shelf', 'на полках', '=refde', '=refler'],
        'docs' => ['document', 'sened', 'документ', 'sertifikat', 'сертификат', 'licens', 'lisenz', '=skan', '=scan', 'скан', 'лицензи', 'sehadetnam', 'certificate', 'свидетельств', 'справк', 'spravk'],
        'basket' => ['basket', '=cart', 'korzin', 'sebet', 'корзин', 'zenbil'],
        'feature' => ['module', 'feature', 'modul', 'функци', 'модул', '=flag', '=flags', 'возможност', 'funksiya', 'xususiyyet', 'register themselves', 'self-registration', 'self registration', 'sign up on their own', 'sign up by themselves', 'ozunu qeydiyyat', 'ozlerini qeydiyyat', 'ozbasina qeydiyyat', 'саморегистрац', 'регистрироваться сам', 'регистрируются сам'],
        'today' => ['=today', 'bu gun', 'сегодня', 'yigib', 'yigmaq', 'yigdim', 'собрать', 'собирать', 'what to pick', 'hazirlayim', 'hazirlamaliyam', 'what to prepare', 'что собрать', 'что подготов'],
        'scorecard' => ['scorecard', 'rating', 'reyting', 'оценк', 'рейтинг', 'qiymetlendir', 'ulduz', '=stars', 'звезд', '=bal', '=bali', 'bal qoy', 'rate the', 'rate them', 'rate our', 'rate a vendor', 'rate a supplier', 'give a score', 'оценить поставщик', 'поставить оценк', 'how a vendor did', 'how the vendor did', 'how the supplier did', 'quality and delivery', 'keyfiyyet ve catdirilma', 'качество и срок', 'качество и доставк', '=rate'],
        'excel' => ['excel', 'export', 'eksport', 'экспорт', 'выгруз', 'eksel', 'эксел', 'spreadsheet', '=xlsx', '=csv', 'таблиц'],
        'language' => ['language', '=dil', 'dili', 'язык'],
        'approval' => ['approval rule', 'approval chain', 'approval limit', 'tesdiq qayda', 'tesdiq zenc', 'tesdiqlesin', 'правил согласован', 'правило согласован', 'цепочк согласован', 'утверждал', 'утверждает руковод', 'boss approve', 'manager approve', 'mueyyen mebleg', 'certain amount', 'определенн сумм', 'свыше суммы', 'threshold', 'sert qoy', 'maliyye yoxla'],
        'role' => ['=rol', '=role', '=roles', '=роль', 'роли', 'permission', 'icaze', 'права рол', 'gore biler', 'могут видеть', 'who can see', 'kim gore', 'gormesin', 'не видели', 'не видел'],
        'accounting' => ['buxalter', 'bookkeep', 'accounting', 'бухгалт', 'учетн систем', '=1c', '=1с', 'muhasib'],
        'tax' => ['=vat', '=edv', '=ндс', 'tax code', 'tax rate', 'vergi', 'налог'],
        'outbox' => ['email', 'e-mail', 'e poct', 'mail', 'письм', 'почт'],
        'logs' => ['audit trail', 'activity log', 'who changed', 'kim deyis', 'кто изменил', 'журнал', '=logs', 'jurnal', 'tarixce', 'kimse deyis', 'kimin ne etdiy', 'who did what', 'kim deyisib', 'kim deyisdi', 'kim oldugunu', 'кто поменял'],
        'reminder' => ['remind', 'xatirlat', 'напомин', '=sla', '=nag', '=nags', 'yada sal', 'yadina sal'],
        'sup360' => ['360', 'full picture', 'one screen', 'bir ekranda', 'одном экране', 'полная картина', 'tam menzere'],
        'credit' => ['credit note', 'kredit not', 'reduce what we owe', 'owe less', 'уменьшить долг', 'уменьшить задолж', 'borcu azalt', 'borcumuzu azalt', 'borcunu azalt', 'кредит-нот', 'кредитн', 'hesabi azalt', 'reduce the invoice', 'lower the invoice', 'уменьшить сч', 'meblegi azalt', 'mebleg azalt', 'уменьшить сумм', 'reduce the amount', 'lower the amount', 'overcharg', 'overbill', 'billed too much', 'billed us too much', 'charged too much', 'charged us too much', 'knock it off', 'off the bill', 'artiq yaz', 'cox yaz', 'artiq hesabla', 'лишн', 'переплат'],
        'savings' => ['saving', 'qenaet', 'экономи', 'сэконом', 'pulu saxla', 'ucuz basa'],
        'split' => ['batches', 'partiya', 'hisse hisse', 'частями', 'несколько поставок', 'several deliveries', 'split', 'bolum', 'bolek', 'bolmek', 'ayri ayri tarix', 'in parts', 'partial deliver', 'delivery schedule', 'several dates', 'different dates', 'разбить', 'разделить постав', 'по датам', 'defeye'],
        'qualification' => ['kvalifik', 'qualif', 'допуск', 'квалификац', 'anket', 'анкет', 'questionnaire', 'onboarding', 'vetting', 'пройти проверк', 'регистрац'],
        'profile' => ['profile', 'profil', 'профил', 'firm s details', 'company details', 'sirket melumat', 'реквизит', 'bank details', 'bank account', '=iban', 'bank melumat', 'bank rekvizit', 'bank hesab', 'банковск'],
        'notifications' => ['notification', 'alert', 'bildiris', 'xeberdarliq', 'уведомлен', 'оповещен', 'колокольч', 'zeng'],
        'catalogue' => ['catalog', 'katalog', 'каталог', 'номенклатур', 'kataloq'],
        'products' => ['product', 'mehsul', 'продукт', 'item price', 'price list', 'qiymet siyahi', 'прайс'],
        'messages' => ['message', 'mesaj', 'сообщен', 'yazis', 'переписк', 'chat with', 'write to the', 'написать', 'mektub', 'letter', 'письмо'],
        'spend' => ['=spend', 'spending', 'expenditure', '=xerc', 'xercler', 'расход', 'затрат'],
        'settings' => ['setting', 'ayarlar', 'настройк', 'preferences', 'parol', 'password', 'пароль'],
        'places' => ['delivery address', 'delivery site', 'address', 'unvan', 'адрес', 'catdirilma yeri', 'место доставк'],
        'kpi' => ['=kpi', 'kpis', 'performance indicator', 'показател'],
        'dashboard' => ['dashboard', 'ana sehife', 'главн', 'home page', 'overview page'],
        'pdf' => ['=pdf', 'print', 'cap et', 'capa', 'распечат', 'печат'],
        'bafo' => ['bafo', 'best and final', 'son tur', 'last round', 'final round', 'son raund', 'последн раунд', 'финальн', 'last shot', 'last chance', 'son sans', 'son shans', 'последний шанс', 'sharpen', 'улучшить цен', 'improve their price', 'son qiymet', 'final offer', 'последнюю цену', 'окончательн цен'],
        'health' => ['scheduler', 'mail server', 'server', 'healthy', 'system up', 'system down', 'site down', 'is the system', 'sistem isleyir', 'sistem islemir', 'sistem dayan', 'sayt islemir', 'sayt isleyir', 'система работает', 'сайт не работает', 'сайт работает', 'система не работает', 'cron', 'queue', 'system health', 'сервер', 'очеред', 'планировщик', 'planlayici'],
        'auditpack' => ['audit pack', 'one file', 'bir faylda', 'одном файле', 'один файл', 'all the paperwork', 'butun kagiz', 'yoxlamaya gelen', 'auditor', 'аудитор', 'проверяющ'],
        'service' => ['maintenance', 'service job', 'work got done', 'work done', 'work was done', 'xidmet', 'услуг', 'работ выполн', '=akt', 'акт выполн', 'acceptance act'],
        'customer' => ['customer', 'musteri', 'клиент', 'покупател', 'alici'],
        'category' => ['categor', 'kateqori', 'категор', 'mal qrup', 'товарн групп', 'групп товар', 'product group', 'alt qrup', 'подкатегор'],
        'rate' => ['exchange rate', 'mezenne', '=kurs', '=kursu', '=kursunu', 'курс валют', 'курс доллар', 'курс евро', '=курс', 'currency rate', 'dollar rate'],
        'apikey' => ['api key', 'api acar', 'api ключ', 'api-ключ', '=token', '=tokeni', 'токен'],
        'webhook' => ['webhook', 'вебхук', 'ping our', 'ping the', 'other app', 'another app', 'basqa proqram', 'diger proqram', 'другое приложение', 'другую систему', 'other system'],
        'company' => ['legal entit', 'юрлиц', 'юр лиц', 'huquqi sexs', 'new company', 'yeni sirket', 'новая компани', 'новую компани', 'obyekt', '=объект', 'объекты'],
        'costcentre' => ['cost cent', 'xerc merkez', 'центр затрат', 'центра затрат', '=mvz', 'department', '=sobe', 'sobesi', 'sobeye', 'отдел', 'подразделен'],
        'writeoff' => ['write off', 'write-off', 'writeoff', 'silinme', 'silmek', 'списан', 'списать', 'spoil', 'испорт', 'xarab', 'damaged', '=брак'],
        'shop' => ['marketplace', 'bazar', 'маркет', '=shop', 'magaza', 'магазин', 'точк'],
    ];

    /** What is done: word beginnings, folded. */
    private const DOINGS = [
        'sendapproval' => ['tesdiqe', 'razilig versin', 'tesdiq etsin', 'tesdiqlesin', 'rehber bax', 'reis bax', 'mudir bax', 'so they can approve', 'so the boss', 'чтобы утвердил', 'чтобы одобрил', 'чтобы согласовал', 'requisition for approval', 'reise', 'reisime', 'rehbere', 'rehberime', 'mudire', 'mudirime', 'to my manager', 'up to my manager', 'pass it up', 'начальнику', 'шефу', 'send for approval', 'order for approval', 'contract for approval', 'invoice for approval', 'it for approval', 'them for approval', 'отправить на согласование', 'send it for approval', 'на согласование', 'на утверждение', 'tesdiqe gonder', 'get it to them', 'boss s ok', 'my boss', 'rehberin tesdiq', 'руководител'],
        'control' => ['budget control', 'контроль бюджета', 'budce nezaret', 'only show', '=warn', 'предупрежда', 'запреща', 'block the order', 'не уходил', '=refuse', 'qadagan'],
        'reply' => ['=answer', 'reply', 'ответить', 'ответ на', 'cavab verim', 'cavab vermek', 'cavablandir'],
        'download' => ['download', 'скача', 'скачив', 'endir', 'in a single file', 'in one file', 'одним файлом', 'одном файле', 'bir faylda'],
        'notarrived' => ['never arrived', 'did not arrive', 'didn t arrive', 'not arrive', 'bounc', 'не дош', 'не приш', 'gelmeyib', 'gelmedi', 'catmayib', 'catmadi'],
        'invite' => ['invit', 'devet', 'пригла', 'priglas', 'add one more supplier', 'add another supplier', 'add a supplier', 'one more supplier', 'another supplier', 'докин', 'подкин', 'dokin', 'podkin', 'добавить поставщик', 'добавить ещё поставщик', 'еще фирм', 'ещё фирм', 'daha bir techizatci', 'daha bir firma', 'bir techizatci da'],
        'create' => ['creat', '=new', 'make', '=start', '=add', '=open', '=raise', 'yarat', 'yarad', 'acilir', 'acila', 'yaradilir', 'yaradila', 'создается', 'создаётся', 'is created', 'gets created', 'draft a', 'draft an', 'draft the', 'draft new', '=ac', '=acim', '=acmaq', '=acaq', 'basla', 'elave', '=sal', 'salim', 'создат', 'созда', 'завест', 'завед', 'добав', 'оформ', 'sozda', 'oform', 'объяв', 'obyav', 'elan', 'set up', 'размест', '=list a', 'с чего начат', '=put', 'sisteme sal', 'salmaq', '=salim', '=salaq'],
        'send' => ['get it over to', 'over to the vendor', 'over to the supplier', 'fire it off', 'fire off', 'shoot it over', 'send', 'issue', 'submit', 'yolla', 'gonder', 'отправ', 'выда', 'послат', 'otprav', '=at', '=atim', '=atmaq', 'yazib', 'выстав', 'vystav', 'give price', 'qiymet ver', 'qiymet teklif', '=verim', '=verek', '=vermek', 'подать', 'podat', '=yazim', '=yazaq', 'yazmaq', 'write', '=oturum', '=oturek', '=oturmek', 'get out', 'перед', 'nudge', 'remind', 'напомн', 'xatirlat', 'teqdim', 'разослат', '=catsin', 'reach the supplier', 'supplier can see', 'supplier sees', 'писат', 'pisat', 'yaziram', 'getsin', 'gonderilsin'],
        'publish' => ['publish', 'derc', 'опублик', 'elan', 'объяв', 'obyav', 'announce', 'go live', 'canli', 'gorsun', 'чтобы видел', 'чтобы увидел', 'so they see', 'so they can see', 'visible to', 'gorecek', 'gorecekler', 'увидят', 'увидит', 'will see it', 'will they see', 'get to see', 'suppliers see', 'supplier see', 'suppliers will see', 'suppliers can see', 'suppliers get it', 'satisa cixar', 'на продажу', 'put on sale', 'list it for sale', 'list for sale', 'for sale', '=satisa'],
        'approve' => ['approv', '=ok', 'sign off', 'signs off', 'tesdiq', 'утверд', 'одобр', 'согласов', 'imzala', 'onayla', 'raziliq', 'razilig', 'визир', 'завизир', 'vizir', 'zavizir', 'green light', 'okay it', 'okey', 'okay', 'окей'],
        'accept' => ['acknowledg', 'accept', 'confirm', 'qebul', 'tesdiq', 'подтверд', 'принят', 'prinya', 'принять', 'take up', 'gotur', '=take it', 'take that', 'we take', 'qebul etdiy'],
        'ship' => ['in transit', 'on the truck', 'shipped', '=ship', 'yola cix', 'yola sal', '=yolda', 'уехал', 'отгруз', 'в пути', 'отправил товар', 'left the', 'выехал', 'yola dus', 'departed', 'dispatched'],
        'receive' => ['receiv', 'arriv', 'showed up', 'came in', 'got new', '=log', 'record', 'geldi', 'gelib', 'qeyde al', 'qeyd et', 'anbara', 'пришел', 'пришл', 'прибыл', 'оприход', 'приход', 'bump up', 'qeyd ed', 'gelis', 'поступивш', 'поступлен', 'приёмк', 'приемк', 'принять товар', 'принять поставк', 'привез', 'privez', 'getirdi'],
        'mismatch' => ['uygun gelme', 'uygun deyil', 'uygunlas', 'not match', 'doesn t match', 'doesnt match', 'dont match', 'mismatch', 'tutmur', 'uygun gelmir', 'uygunsuz', 'не совпада', 'расхожд', 'ne sovpada', 'differ', '=sehv', 'sehvdi', 'wrong amount', 'ошибк', 'неправильн', 'billed us wrong', 'billed wrong', 'неверн'],
        'pay' => ['=pay', '=paid', 'odenis', 'odeye', 'odemek', 'kocur', 'оплат', 'плат', 'bank'],
        'markpaid' => ['галочк', 'galochk', 'что заплатил', 'что оплатил', 'tick it', 'tick the', 'tick off', 'as settled', 'mark settled', 'mark paid', 'mark as paid', 'as paid', 'mark it paid', 'как оплаченн', 'odenilmis kimi', 'odenildi olaraq', 'odenilib olaraq', 'odenildi kimi', 'odenilib kimi', 'отметить оплач', 'отметить как оплач', 'close out', 'wired', 'pulu kocurmus', 'pul kocurdu', 'оплатили', 'odemisik', 'kocurduk', 'kocurmusuk', 'odedik', 'already paid', 'money went out', 'уже ушли', 'ушли деньги', 'gone out', 'went out to', 'pul getdi', 'pul gedib', 'pul cixdi', 'pul cixib', 'деньги ушли', 'уже оплат', 'перевели деньги'],
        'change' => ['chang', '=edit', 'modif', 'correct', '=fix', 'extend', 'prolong', 'amend', 'uzat', 'продл', 'prodl', 'deyis', 'duzel', 'изменит', 'поменя', 'исправ', 'корректир', 'izmenit', 'pomenya'],
        'withdraw' => ['kill it', 'scrap it', 'drop it', 'не актуален', 'не актуальн', 'неактуальн', 'больше не нужен', 'больше не нужна', 'снять', 'artiq lazim deyil', 'lazim deyil', 'withdraw', 'take back', 'geri al', 'geri isteye', 'geri cek', 'geri gotur', 'отозва', 'otozva', 'cancel', 'legv', 'отмен', 'otmen', 'annul', 'аннулир', 'iptal', 'call off', 'geri cagir'],
        'block' => ['block', '=blok', 'bloka', 'заблок', 'stop working', 'daha isleme', 'islemeyece', 'deactivat', 'revoke', 'cut off', 'lock out', 'закрыть доступ', 'закрой доступ', 'закрыть ему доступ', 'закрыть ей доступ', 'отключить', 'отключи', 'отозвать доступ', 'girisini bagla', 'girisi bagla', 'erisimini bagla', 'erisimi bagla', 'hesabini bagla', 'hesabi bagla'],
        'compare' => ['compar', 'muqayise', 'сравн', 'sravn', 'side by side', 'line up', 'next to each other', 'yan yana', 'рядом', 'tutusdur', 'сопостав'],
        'upload' => ['upload', 'yukle', '=import', 'bulk load', 'yerlesdir', 'прикреп', 'attach', 'загруз', 'renew', 'tezele', 'tezesini', 'yenile', 'обнов', '=qoyum', 'загрузить'],
        'set' => ['=set', '=qoy', 'qoymaq', 'teyin', 'установ', 'задат', 'limit qoy', '=cap', 'warned', 'warn me', '=alert', 'alerted', 'notify me', 'xeberdar', 'предупре', 'уведомит', 'уведомля', 'put a limit', 'default', 'defolt', 'по умолчанию', 'ozu dussun', 'avtomatik', 'автоматичес', 'assign', 'назнач', '=secirem', 'standart', '=secim', '=выставить', 'give the job', 'give it to one of', 'hand it to', 'поручить'],
        'off' => ['turn off', 'switch off', 'disable', 'sondur', 'deaktiv', 'отключ', 'выключ', 'nobody uses', 'запрет', 'forbid', 'stop letting', 'qadagan', 'bagla'],
        'activate' => ['activat', 'aktiv', 'активир', 'switch it on', 'switch on', 'turn it on', 'turn on', 'включить', 'aktivlesdir', 'ise sal'],
        'award' => ['award', 'winner', '=qalibi', 'qalib gel', 'qalib olan', 'qalib sec', 'qalib elan', 'qalib teyin', 'победител', 'выбрать поставщик', 'winning', 'pick the winner', 'hand them the job', 'qalibi sec', 'выбрать победител', 'otdat', 'отдать', 'give it to', 'give the tender', 'kime ver', 'firmani sec', 'secmek istey', 'отдат'],
        'count' => ['stock count', 'sayim', 'say ', 'инвентариз', 'пересчит', 'count the'],
        'release' => ['call off more', 'call off from', 'framework deal', 'our deal', 'existing deal', 'under the contract', 'under our contract', 'movcud muqavile', 'по договору', 'по рамочн', 'release', 'buraxilis', 'cagiris', 'дозаказ', 'elave mal', 'more goods', 'order from', 'заказ по договор', 'zakaz po dogovor'],
        'conclude' => ['bagla', 'заключ', 'zaklyuch', 'sign a contract', 'imzala', 'зафиксир', 'fix prices', 'qiymeti sabitle'],
        'see' => ['where', 'harda', 'hara', 'hardan', 'haradan', 'где', 'gde', 'глянуть', 'посмотр', '=see', '=bax', 'baxim', 'gorunur', 'gorum', 'left', 'qalib', 'остал', 'izle', 'track', 'отслед'],
        'fill' => ['doldur', '=fill', 'fill in', 'заполн', 'complete', 'запис', 'zapis', 'findings', 'what i found', 'что увидел', 'neticeler'],
        'ask' => ['=question', '=questions', 'questions to', 'questions before', '=sual', 'вопрос', 'ask vendors', 'ask suppliers'],
        'reject' => ['на доработк', 'na dorabotk', 'заверн', 'zavern', 'kick it back', 'kick back', 'geri cevir', 'qaytarim', 'qaytaraq', 'reject', '=redd', 'reddet', 'отклон', 'geri qaytar', 'вернуть', 'return it', 'send back', 'geri gonder', 'bounce', 'push back', 'back to them', 'geri yolla'],
        'connect' => ['connect', 'qosul', 'baglant', 'подключ', 'integra', 'интегр', '=hook', 'hook up', 'plug in', 'link up'],
        'convert' => ['convert', 'cevir', 'преобраз', 'превратить', 'turn into', 'duzeld', 'zayavkadan', 'из заявки', 'from the requisition', 'from a requisition'],
        'without' => ['without', 'acmadan', 'olmadan', 'tendersiz', 'sorgusuz', 'без тендер', 'без нового', 'без запрос', 'не делая', 'не проводя', 'without running', 'kecirmeden'],
        'buy' => ['купить', 'kupit', '=buy', 'satin al', 'оформить покупк'],
        'ready' => ['=ready', 'hazirdi', '=hazir', 'hazirdir', 'готов', 'handed', 'tehvil ver', 'verdim', 'вручил', 'отдал клиент', 'передал', 'as delivered', 'mark delivered', 'catdirildi qeyd', 'отметить доставлен'],
        'exceed' => ['exceed', 'go over', 'goes over', 'blow past', 'blows past', 'over the budget', 'asarsa', '=assa', 'превыс', 'превыш', 'выйдет за'],
        'notsent' => ['atmir', 'gonderilmir', 'gelmir', 'not being sent', 'not sent', 'не приход', 'не отправля', 'никому не'],
        'self' => ['ozleri', 'themselves', 'on their own', 'self service', 'сами заказ'],
    ];

    /**
     * The tasks, the most particular first: [topic, things (every group needs one of its things), doings (any), roles].
     * A topic "faq:<English question>" is found by its question, since the numbers of the FAQ differ by role.
     */
    private const TASKS = [
        ['faq:How do I add a new user or change what a role may do?', [['user']], ['invite', 'create'], ['admin']],
        // "How do I cancel an RFQ?", "тендер больше не нужен": Cancel request on the request page.
        ['can:rfq-page:7', [['rfq']], ['withdraw'], ['buyer', 'admin']],
        // "Как отклонить заявку?", "kick it back to the requester": the approver's step.
        ['step:requisition:3', [['requisition']], ['reject'], ['buyer', 'admin']],
        // "Daxili tələbi təsdiqə necə göndərim?", "send my requisition to the boss": Submit for approval.
        ['step:requisition:2', [['requisition']], ['sendapproval'], ['buyer', 'admin']],
        ['step:approval:0', [['approval']], [], ['admin']],
        ['step:approval:1', [['order', 'contract', 'invoice']], ['sendapproval'], ['buyer', 'admin']],
        ['can:rfq-page:4', [['rfq'], ['supplier']], ['reply'], ['buyer', 'admin']],
        ['faq:What happens when an order goes over the budget?', [['budget']], ['control', 'exceed'], ['buyer', 'admin']],
        ['can:spend:0', [['budget']], ['set', 'create', 'change'], ['buyer', 'admin']],
        ['can:stock:0', [['writeoff']], [], ['seller', 'admin']],
        ['can:offers:0', [['products', 'shop']], ['create', 'change', 'publish'], ['seller']],
        ['step:catalogue:0', [['contract'], ['catalogue', 'user']], [], ['buyer', 'admin']],
        ['can:order-page:2', [['costcentre', 'tax']], ['set'], ['buyer']],
        ['faq:What happens when an order goes over the budget?', [['budget'], ['order']], [], ['buyer', 'admin']],
        ['can:finance:1', [['tax'], ['order']], ['set', 'create'], ['admin']],
        ['can:finance:1', [['tax']], ['set'], ['admin']],
        ['faq:Where do I add a tax rate or a cost centre?', [['costcentre']], ['create', 'set'], ['admin']],
        ['can:order-page:2', [['costcentre', 'tax'], ['order']], [], ['buyer']],
        ['can:categories:0', [['category']], ['create', 'change'], ['admin']],
        ['can:spend:4', [['rate']], [], ['admin', 'buyer']],
        ['can:integrations:0', [['apikey']], [], ['admin']],
        ['can:integrations:1', [['webhook']], [], ['admin']],
        ['page:outbox', [['outbox', 'supplier', 'user']], ['notarrived'], ['admin']],
        ['can:companies:0', [['company']], [], ['admin']],
        ['step:field:1', [['field']], ['set', 'send'], ['supplier']],
        ['faq:What is a credit note and when do I use one?', [['credit']], [], ['buyer', 'admin', 'supplier']],
        ['step:market:4', [['order', 'goods', 'customer']], ['ready'], ['market_worker']],
        ['step:contract:3', [['contract']], ['accept', 'release', 'withdraw'], ['supplier']],
        ['step:order:2', [['order']], ['accept'], ['supplier']],
        ['page:health', [['health']], [], ['admin']],
        ['faq:What is in the audit pack of a request?', [['auditpack']], [], ['buyer', 'admin']],
        ['faq:What happens when an order goes over the budget?', [['budget', 'order', 'spend']], ['exceed'], ['buyer', 'admin']],
        ['faq:Reminders are not being sent.', [['reminder', 'outbox']], ['notsent'], ['admin']],
        ['step:catalogue:0', [['contract']], ['self'], ['buyer', 'admin']],
        ['step:contract:2', [['contract'], ['goods', 'order']], ['release', 'accept', 'create', 'without'], ['buyer', 'admin']],
        ['faq:Can I order without a request for quotation?', [['contract', 'rfq', 'order']], ['without'], []],
        ['step:requisition:4', [['requisition'], ['rfq']], ['convert', 'create', 'change'], ['buyer', 'admin']],
        ['can:messages:0', [['messages']], ['send', 'create', 'ask'], []],
        ['step:contract:2', [['contract']], ['release'], ['buyer', 'admin']],
        ['faq:How do I change a contract that is already active?', [['contract']], ['change'], []],
        ['step:contract:1', [['contract']], ['activate'], []],
        ['step:contract:0', [['contract']], ['create', 'conclude'], []],
        ['step:payrun:0', [['payrun']], ['create', 'pay', 'send'], []],
        ['step:payrun:0', [['invoice'], ['payrun']], [], []],
        ['faq:What is a credit note and when do I use one?', [['credit']], [], ['buyer', 'admin', 'supplier']],
        ['step:invoice:1', [['invoice']], ['mismatch', 'reject'], ['buyer', 'admin']],
        ['step:invoice:3', [['invoice']], ['markpaid'], []],
        ['step:invoice:2', [['invoice']], ['approve', 'pay'], ['buyer', 'admin']],
        ['step:invoice:0', [['invoice']], ['send', 'create'], ['supplier']],
        ['can:invitations:1', [['quote']], ['change', 'withdraw', 'cancel'], ['supplier']],
        ['step:rfi:1', [['rfi']], [], ['supplier']],
        ['step:rfq:2', [['quote', 'rfq']], ['send'], ['supplier']],
        ['can:invitations:0', [['rfq']], ['see'], ['supplier']],
        ['can:services:0', [['service']], [], ['supplier']],
        ['can:services:1', [['service']], [], ['buyer', 'admin']],
        ['step:rfq:5', [['quote', 'supplier', 'rfq']], ['compare'], ['buyer', 'admin']],
        ['can:compare:2', [['bafo']], [], ['buyer', 'admin']],
        ['step:rfq:6', [['auction']], [], ['buyer', 'admin']],
        ['step:rfq:7', [['rfq', 'quote', 'order']], ['award'], ['buyer', 'admin']],
        ['step:rfi:0', [['rfi']], [], ['buyer', 'admin']],
        ['step:rfi:0', [['supplier']], ['ask'], ['buyer', 'admin']],
        ['step:rfq:1', [['rfq']], ['publish', 'send'], ['buyer', 'admin']],
        ['step:rfq:0', [['rfq']], ['create'], ['buyer', 'admin']],
        ['step:rfq:0', [['rfq'], ['supplier']], ['invite'], ['buyer', 'admin']],
        ['step:requisition:3', [['requisition']], ['approve'], []],
        ['step:requisition:0', [['requisition']], ['create', 'send', 'fill'], []],
        ['step:market:3', [['order']], ['accept'], ['seller']],
        ['step:market:4', [['order', 'goods', 'customer', 'today']], ['send', 'ship', 'ready'], ['market_worker']],
        ['page:tasks', [['today']], [], ['market_worker']],
        ['step:stock:0', [['stock', 'goods']], ['receive'], ['seller']],
        ['can:offers:0', [['goods']], ['create', 'change'], ['seller']],
        ['step:market:2', [['basket']], [], []],
        ['step:market:2', [['shop'], ['goods']], ['buy'], ['buyer', 'admin']],
        ['step:stock:1', [['stock']], ['set'], ['seller', 'admin']],
        ['step:order:3', [['order', 'goods']], ['ship'], ['supplier']],
        ['step:order:2', [['order']], ['accept'], ['supplier']],
        ['tip:order:3', [['split']], [], ['buyer', 'admin']],
        ['tip:order:1', [['order'], ['pdf']], [], []],
        // "how do I order from the catalogue?", "заказ в маркетплейсе": the catalogue order and the basket.
        ['faq:Can I order without a request for quotation?', [['catalogue'], ['order']], [], ['buyer', 'admin']],
        ['step:market:2', [['shop'], ['order']], ['create', 'buy', 'send'], ['buyer', 'admin']],
        // "yeni sifariş necə yaradılır?": a purchase order is made by the award (a draft for each winner).
        ['step:rfq:7', [['order']], ['create'], ['buyer', 'admin']],
        ['tip:order:0', [['order']], ['withdraw'], ['buyer', 'admin']],
        ['step:order:1', [['order']], ['send', 'release', 'publish'], ['buyer', 'admin']],
        ['faq:An order, contract or invoice says it needs approval. What now?', [['order', 'contract']], ['approve'], ['buyer', 'admin']],
        ['step:stock:3', [['stock']], ['change', 'count'], ['seller', 'admin']],
        ['step:order:4', [['goods', 'order']], ['receive'], ['buyer', 'admin']],
        ['step:supplier:2', [['docs']], ['upload', 'send'], ['supplier']],
        ['page:profile', [['profile']], [], ['supplier']],
        ['page:qualification', [['qualification']], [], ['supplier']],
        ['page:sup360', [['supplier', 'sup360'], ['sup360']], [], ['buyer', 'admin']],
        ['can:supplier-page:0', [['supplier']], ['block'], ['buyer', 'admin']],
        ['can:users:0', [['user']], ['block'], ['admin']],
        ['can:users:0', [['user']], ['off'], ['admin']],
        ['step:supplier:3', [['supplier']], ['activate'], ['buyer', 'admin']],
        ['step:supplier:4', [['scorecard']], [], ['buyer', 'admin']],
        ['process:supreg', [['qualification']], [], ['buyer', 'admin']],
        ['step:supplier:0', [['supplier']], ['create'], ['buyer', 'admin']],
        ['step:field:1', [['field']], ['send', 'set'], ['supplier']],
        ['step:field:2', [['field']], ['send', 'create', 'receive', 'fill'], ['supplier_worker', 'supplier']],
        ['step:field:0', [['field']], [], ['buyer', 'admin']],
        ['can:savings:0', [['savings']], [], ['buyer', 'admin']],
        ['can:spend:0', [['budget']], ['set', 'create', 'change'], ['buyer', 'admin']],
        ['can:spend:0', [['spend']], ['set'], ['buyer', 'admin']],
        ['can:spend:1', [['budget']], ['see'], ['buyer', 'admin']],
        ['faq:How do I add a new user or change what a role may do?', [['user']], ['create'], ['admin']],
        ['faq:How do I add a new user or change what a role may do?', [['role']], [], ['admin']],
        ['step:approval:0', [['approval']], [], ['admin']],
        ['faq:How do I connect the accounting system?', [['accounting']], ['connect'], ['admin']],
        ['step:invoice:4', [['accounting']], [], ['admin', 'buyer']],
        ['can:finance:1', [['tax']], ['set'], ['admin']],
        ['faq:Where do I add a tax rate or a cost centre?', [['tax']], [], ['admin']],
        ['page:outbox', [['outbox']], [], ['admin']],
        ['page:logs', [['logs']], [], ['admin']],
        ['can:sla:2', [['reminder']], ['change', 'set'], ['admin']],
        ['can:sla:1', [['reminder']], [], ['admin']],
        ['can:flags:0', [['feature']], ['off'], ['admin']],
        ['step:supplier:0', [['supplier'], ['excel']], ['upload'], ['buyer', 'admin']],
        ['faq:How do I get a list into Excel?', [['excel']], [], []],
        ['faq:How do I change the language?', [['language']], ['change'], []],
        ['step:invoice:0', [['invoice']], [], ['supplier']],
    ];

    /** A question for a place: "where", "which page", "harada", "где". */
    private const WHERE = '~ (?:where|which page|what page|harda|harada|hara|hardan|haradan|hansi sehife|где|gde|на какой странице|в каком разделе|find the|tapim|tapa bilerem|найти) ~u';

    /** The pages of a thing, the first one this role has wins. */
    private const PAGES = [
        'order' => ['page:orders', 'page:market-orders'], 'rfq' => ['page:rfqs', 'page:invitations'], 'quote' => ['page:invitations', 'page:compare'],
        'invoice' => ['page:invoices'], 'requisition' => ['page:requisitions'], 'contract' => ['page:contracts'], 'supplier' => ['page:suppliers'],
        'user' => ['page:users'], 'role' => ['page:users'], 'budget' => ['page:spend'], 'spend' => ['page:spend'], 'payrun' => ['page:payruns'],
        'rfi' => ['page:rfis'], 'field' => ['page:assessments'], 'stock' => ['page:stock', 'page:products'], 'basket' => ['page:basket'],
        'feature' => ['page:flags'], 'today' => ['page:tasks'], 'approval' => ['page:approvals'], 'accounting' => ['page:accounting'],
        'tax' => ['page:finance'], 'outbox' => ['page:outbox'], 'logs' => ['page:logs'], 'reminder' => ['page:sla'], 'sup360' => ['page:sup360'],
        'savings' => ['page:savings'], 'qualification' => ['page:qualification', 'page:supreg'], 'profile' => ['page:profile'],
        'notifications' => ['page:notifications'], 'catalogue' => ['page:catalogue'], 'products' => ['page:products', 'page:offers'],
        'messages' => ['page:messages'], 'settings' => ['page:settings'], 'places' => ['page:places'], 'shop' => ['page:shop', 'page:market-orders'],
        'kpi' => ['page:kpi'], 'dashboard' => ['page:dashboard'], 'scorecard' => ['page:sup360'], 'excel' => ['page:impex'],
    ];

    /** A question for the way to do something: "how", "where", "can I", "I want to", "what now". */
    private const HOW = '~ (?:how|where|can i|can we|could i|possible|is there a way|wanna|want to|need to|what now|what do i do|i want|we want|i d like|we d like|which button|what do i click|what button|hansi duyme|duymeni|basim|нажать|какую кнопк|с чего начать|nece|harda|hara|hardan|haradan|olar|olarmi|mumkun|isteyirem|lazimdir|neyliyim|ne edim|ne etmeliyem|ne etmeli|ne elemeliyem|bilerem|как(?!\pL)|kak(?!\pL)|где|gde|can the system|does the system|can it |is it possible|what do i press|what should i press|is there a button|acmaq olur|olurmu|olur mu|откуда|otkuda|можно|mozhno|хочу|нужно|что делать|chto delat|куда|kuda)~u';

    public function answer(User $user, string $question, string $lang, AskService $svc, ?string $previous = null, bool $rowsOnly = false, bool $follow = false): ?array
    {
        $q = AskService::plain($question);
        $how = (bool) preg_match(self::HOW, $q);
        // A record number, or figures asked ("how many", "nə qədər") without "where" or "how": not a task.
        if (preg_match('~\b[A-Za-z]{2,4}-[A-Za-z0-9-]*\d~', $question)
            || (preg_match('~ (?:how many|how much|nece dene|ne qeder|neçə|сколько|скока) ~u', ' '.preg_replace('~\bbir\s+neç[əe]\b~iu', '', mb_strtolower($question)).' ') && ! preg_match('~ (?:where|harda|hara|hardan|haradan|где|gde|how do|how can|nece edim|как) ~u', $q))) {
            return null;
        }
        $things = $this->found(self::THINGS, $q);
        $doings = $this->found(self::DOINGS, $q);
        // "sistem xatırlatma atmır, niyə?": a thing that does not work is asked about as a how-to.
        $how = $how || in_array('notsent', $doings, true);
        // "с чего начать", "where do I start": the first step, creating, even with sending named.
        if (in_array('create', $doings, true) && preg_match('~ (?:с чего начат|where do i start|where to start|haradan basla)~u', $q)) {
            $doings = array_values(array_diff($doings, ['send', 'publish']));
        }
        // "внутренний запрос", "daxili sorğu": a requisition, not a request for quotation.
        if (in_array('requisition', $things, true) && preg_match('~ (?:внутренн|daxili|icerid|internal)~u', $q) && ! array_intersect(['convert'], $doings)) {
            $things = array_values(array_diff($things, ['rfq']));
        }
        // "bəs göndərdikdən sonra dəyişə bilərəm?": the thing of the question before.
        if (! $things && $doings && $previous !== null) {
            $things = $this->found(self::THINGS, AskService::plain($previous));
        } elseif ($doings && $previous !== null && preg_match('~ (?:it|from it|from this|from that|out of it|bundan|ondan|onu|bunu|onun\w*|bunun\w*|его|ее|её|из него|из нее|из неё|из этого|на его основе|на основе) ~u', $q)) {
            // "how do I make an RFQ from it?" after a requisition: the thing before too.
            $things = array_values(array_unique(array_merge($things, $this->found(self::THINGS, AskService::plain($previous)))));
        }
        // Without "how" a task is read only from a short request that is all thing and doing ("turn off a module nobody uses",
        // "pay a bunch of invoices in one go?"): a doing that is an act, never a state ("not paid yet", "arriving this week"),
        // no period, and not a question for records ("which…", "show…").
        $acts = ['fill', 'create', 'send', 'publish', 'approve', 'accept', 'pay', 'reject', 'connect', 'convert', 'change', 'withdraw', 'block', 'compare', 'upload', 'set', 'off', 'activate', 'release', 'conclude', 'ask', 'markpaid'];
        // A follow-up of a how-to ("and once the money has gone out?") may say "when" or "then"; it still asks no records.
        $follow = $follow && array_intersect($doings, array_merge($acts, ['receive', 'see']))
            && ! preg_match('~ (?:which|what|show|list|who|my|mine|open|hansi|goster|siyahi|menim|acig|какие|какой|покажи|список|кто|мои|открыт\w*) ~u', $q);
        if (! $things || (! $how && ! $follow && (count(AskService::words($question)) > 7 || ! array_intersect($doings, $acts)
            || preg_match('~ (?:which|what|show|list|who|when|today|this|last|next|week|month|year|hansi|goster|siyahi|bu gun|bu hefte|bu ay|kecen|какие|какой|покажи|список|сегодня|недел|месяц|кто|когда|not|yet|hele|ещ[её]|не) ~u', $q)))) {
            return null;
        }
        $docs = $svc->documents($user, 'en');
        $byQuestion = [];
        foreach ($docs as $id => $d) {
            if (str_starts_with((string) $id, 'faq:')) {
                $byQuestion[mb_strtolower(trim((string) ($d['title'] ?? '')))] = $id;
            }
        }
        foreach (self::TASKS as [$topic, $groups, $need, $roles]) {
            if ($roles && ! in_array($user->role, $roles, true)) {
                continue;
            }
            foreach ($groups as $any) {
                if (! array_intersect($any, $things)) {
                    continue 2;
                }
            }
            if ($need && ! array_intersect($need, $doings)) {
                continue;
            }
            $id = str_starts_with($topic, 'faq:') ? ($byQuestion[mb_strtolower(substr($topic, 4))] ?? null) : $topic;
            if ($id === null || ! isset($docs[$id])) {
                continue;
            }
            $a = $svc->topicAnswer($user, $id, $lang);
            // Another role's step on a row open to every role (a supplier asking how to mark an invoice paid): the
            // handbook search and the role check say whose work it is.
            if ($a && ! $roles && ! in_array($a['ctx']['by'] ?? 'system', ['system'], true)) {
                return null;
            }
            if ($a) {
                $a['route'] = 'task';
                // A row written for some roles only, this person's among them: the step is theirs (AskLimits does not
                // send it to another role).
                $a['ctx']['taskRole'] = (bool) $roles;

                return $a;
            }
        }

        // "Where are my alerts?", "Sistem loglarına harada baxım?": a place, not a task. The page of the first thing
        // named that this role has, when nothing but looking is asked.
        if (! $rowsOnly && preg_match(self::WHERE, $q) && ! array_diff($doings, ['see'])) {
            foreach ($things as $thing) {
                foreach (self::PAGES[$thing] ?? [] as $page) {
                    if (isset($docs[$page]) && ($a = $svc->topicAnswer($user, $page, $lang))) {
                        $a['route'] = 'task';

                        return $a;
                    }
                }
            }
        }

        return null;
    }

    /** @return array<int,string> the groups of $map with a word in $q */
    private function found(array $map, string $q): array
    {
        $out = [];
        foreach ($map as $key => $words) {
            foreach ($words as $w) {
                $re = str_starts_with($w, '=') ? '~ '.preg_quote(substr($w, 1), '~').' ~u' : '~ '.preg_quote($w, '~').'~u';
                if (preg_match($re, $q)) {
                    $out[] = $key;
                    break;
                }
            }
        }

        return $out;
    }
}
