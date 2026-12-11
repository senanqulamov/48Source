<?php

namespace App\Support;

/**
 * The words the built-in helper (AskService) understands across English, Azerbaijani and Russian.
 *
 * - ACTIONS and OBJECTS give a question and a handbook topic a "frame": what is to be done, and to what.
 *   A topic's frame is read from its English source text, a question's from any of the three languages,
 *   so "Təklif sorğusunu necə yaradım?" and "Create the request with New RFQ" meet on create + rfq.
 * - Transliteration turns Russian typed in Latin letters, and Azerbaijani typed in Cyrillic, back into
 *   the alphabet the handbook is written in.
 *
 * Every entry is folded the way AskService::fold() folds text: lower case, ə→e ı→i ö→o ü→u ş→s ç→c ğ→g, ё→е.
 * An entry is a word prefix; "=word" is a whole word; an entry with a space is a phrase.
 */
final class AskLexicon
{
    public const ACTIONS = [
        'create' => ['creat', 'make', '=new', '=add', '=adding', 'raise', 'register', 'yarat', 'yarad', '=yeni', 'elave', 'созда', 'добав', 'оформ', 'завест', 'заве', 'новы', 'нову', 'новог', 'eklen', 'ekle', 'sozda', 'dobav', 'oform', 'duzeld'],
        'send' => ['send', 'submit', 'publish', 'gonder', 'teqdim', 'derc', 'отправ', 'подат', 'подай', 'опублик', 'разосл', 'разошл', 'otprav', 'out to'],
        'approve' => ['approv', 'tesdiql', 'утверд', 'onay', 'utverd'],
        'reject' => ['reject', 'redd', 'отклон', 'otklon', 'declin', 'imtina', 'отказа', 'отказыва'],
        'cancel' => ['cancel', '=stop', 'legv', 'dayandir', 'отмен', 'iptal', 'останов', 'otmen'],
        'change' => ['chang', '=edit', '=update', 'yenile', 'обнов', 'obnov', 'modif', 'amend', 'extend', 'correct', 'deyis', 'duzelt', 'uzat', 'измен', 'поправ', 'продл', 'редакт', 'поменя', 'смен', 'izmen', 'smen', 'pomen'],
        'withdraw' => ['withdraw', 'delet', 'remov', 'geri got', '=sil', 'silmek', 'отозв', 'удал', 'отзыв'],
        'compare' => ['compar', 'side by side', 'muqayis', 'yan-yana', 'yan yana', 'сравн', 'sravn'],
        'award' => ['award', 'winner', 'winning', 'qalib', 'победит', 'присуд', 'выбрать победителя'],
        'record' => ['record', '=log', '=mark', 'qeyd', 'отмет', 'зафикс', 'оприход'],
        'issue' => ['issue', '=give', '=ver', 'verim', 'vermek', 'veril', 'verir', 'verek', 'выдат', 'выда', 'vydat'],
        'import' => ['=import', '=imports', '=imported', '=importing', 'idxal', 'импорт', 'from excel', 'из excel', 'excel-den', 'excelden'],
        'export' => ['export', 'excel', 'ixrac', 'cixar', 'выгруз', 'экспорт', 'vygruz'],
        'upload' => ['upload', 'yukle', 'загруз', 'zagruz'],
        'find' => ['=where', '=see', '=find', 'search', 'harada', 'axtar', '=где', 'найт', 'посмотр', 'поиск', '=gde', 'posmotr', '=look', 'baxa'],
        'rate' => ['=rate', 'rating', 'score', 'qiymetlendir', 'оцен', 'ocen', 'grading', '=graded', 'grade us', 'report card', '=scorecard', 'scorecard'],
        'block' => ['block', 'blok', 'заблок', 'disabl', 'deactiv', 'deaktiv', 'отключ', 'revoke', 'cut off access', 'close access', 'закрыть доступ', 'закрой доступ', 'закрыть ему доступ', 'girisi bagla', 'girisini bagla', 'erisimi bagla'],
        'activate' => ['activ', 'aktiv', 'активн', 'enabl', 'turn on', 'switch on', '=turn', 'yandir', 'qosul', '=qosum', '=qosun', '=qosmaq', 'включ', 'vkluch', 'vklyuch'],
        'convert' => ['convert', 'turn into', 'turn an', 'cevir', 'превра', 'преобраз'],
        'count' => ['=count', 'sayim', '=sayım', 'инвентар', 'пересчит'],
        'setup' => ['set up', 'setup', 'configur', '=set', '=qur', 'qurum', 'teyin', 'настро', 'задат', 'задай', '=назначить', '=назначьте', '=назначу', '=назначаю', 'nastro', 'name a', '=name'],
        'connect' => ['connect', 'qos', 'подключ', 'integrat', 'inteqra', 'hook up', 'hook that up', 'hook it up', 'webhook', '=ping'],
        'print' => ['print', '=pdf', 'распечат', 'печат'],
        'ask' => ['=ask', 'question', '=sual', 'вопрос'],
        'acknowledge' => ['acknowledg', 'qebul etdiy', 'подтвердить заказ'],
        'buy' => ['=buy', 'buying', 'alis', 'almaq', 'купит', 'покуп', 'kupit'],
        'fill' => ['fill', 'complete', 'doldur', 'заполн'],
        // "Did we win?" is the supplier's side: not the same as awarding.
        'win' => ['=won', '=win', 'qazan', 'выигр', 'viigr'],
        'transfer' => ['transfer', '=move', 'kocur', 'перемест', 'перенес', 'peremest'],
        'writeoff' => ['write off', 'write-off', 'writeoff', 'списа', 'spisa'],
        // "How does it work": asks for the whole process, not one step of it.
        'explain' => ['=work', '=works', 'isleyir', 'islediy', 'prosesi', '=работают', '=работает', 'устроен', 'explain', 'izah', 'объясн', 'обьясн', 'overview'],
    ];

    /** Checked in this order; a phrase that matches is taken out of the text before shorter entries are tried. */
    public const OBJECTS = [
        'rfi' => ['=rfi', 'information request', 'request for information', 'melumat sorgu', 'запрос информац', 'запросы информац'],
        'credit' => ['credit note', 'kredit', 'кредит', 'overbill', 'overcharg', 'переплат', 'лишнего выстав', 'artiq pul yaz', 'artiq yazib', 'artiq hesab'],
        'receipt' => ['goods receipt', 'mal qebul', 'receipt', 'приемк', 'приёмк', 'оприход', 'поступлен', 'showed up', 'has arrived', 'have arrived', 'just arrived', 'arrived at', 'пришел на склад', 'пришёл на склад', 'пришли на склад', 'привезли на склад', 'anbara gel', 'anbara cat', 'anbara daxil', 'mal gelib', 'mallar gelib', 'mal catib', 'mallar catib', 'mal catdi', 'mallar catdi'],
        'rfq' => ['request for quotation', 'requests for quotation', 'teklif sorgu', '=rfq', '=rfqs', 'tender', 'sorgu', 'запрос котир', 'запрос', 'тендер', 'zapros', '=request', '=requests'],
        'requisition' => ['requisition', 'teleb', 'заявк', 'zayavk'],
        'order' => ['purchase order', 'release order', '=po', '=pos', 'order', 'sifaris', 'siparis', 'заказ', 'zakaz'],
        'quotation' => ['quotation', '=quote', '=quotes', '=bid', '=bids', 'offer', 'teklif', 'котиров', 'предложен', 'kotirov', 'predlozhen'],
        'invoice' => ['invoic', '=bill', '=bills', 'hesab-faktura', 'hesab faktura', 'faktura', 'fatura', 'счет', 'счёт', 'инвойс', 'schet', 'invoys', '=invoysu', '=invoyslar'],
        'contract' => ['contract', 'muqavile', 'договор', 'контракт', 'dogovor'],
        'supplier' => ['supplier', 'vendor', 'techizatci', 'tedarikci', 'поставщик', 'postavshchik', 'postavshik', 'postavsik', 'postavsic', 'postavsc'],
        'approval' => ['approval', 'tesdiqler', 'tesdiqe', '=tesdiq', '=tesdiqi', 'утвержден'],
        'user' => ['=user', '=users', 'istifadeci', 'пользоват', 'colleague', 'hemkar', 'коллег', '=account', '=accounts', 'учетн', 'учётн'],
        'password' => ['password', '=pwd', 'parol', 'sifre', 'пароль'],
        'language' => ['language', '=dil', '=dili', 'язык'],
        'budget' => ['budget', 'budce', 'бюджет', 'byudzhet'],
        'stock' => ['stock', 'warehouse', 'inventor', 'ehtiyat', 'anbar', 'склад', 'остат', 'инвентар'],
        'market' => ['marketplace', 'basket', '=bazar', '=bazarda', 'маркетплейс', 'sebet', 'корзин'],
        'auction' => ['auction', '=bafo', 'best and final', 'herrac', 'аукцион', 'окончательного', 'reverse auction', 'bidding war', 'торги', '=torg', 'финальную цен', 'final price', 'one more round'],
        'document' => ['document', 'sened', 'документ', 'certificat', 'sertifikat', 'сертифик'],
        'rule' => ['=rule', '=rules', 'qayda', 'правил'],
        'standin' => ['stand-in', 'stand in', 'evezedici', 'замест', 'vacation', 'on leave', 'out of office', 'отпуск', 'mezuniyy', 'mezuniyyet'],
        'template' => ['template', 'sablon', 'шаблон'],
        'assessment' => ['field assessment', 'sahe qiymet', 'выездн', 'site check', 'site visit', 'on-site check', 'yerinde yoxla', 'obyekti yoxla'],
        'savings' => ['=saved', 'saving', 'qenaet', 'эконом'],
        'tax' => ['tax code', 'tax rate', 'cost centre', 'cost center', '=tax', 'vergi', 'xerc merkez', 'налог', 'центр затрат'],
        'qualification' => ['qualificat', 'kvalifikas', 'квалифик', 'questionnaire', 'anket', 'анкет', 'sign-up question', 'signup question'],
        'accounting' => ['accounting', 'muhasib', 'бухгалтер', 'their books', 'our books', 'into the books', 'бухгалтери', 'muhasibat'],
        'reminder' => ['reminder', 'xatirlat', 'напомин'],
        'email' => ['email', 'e-mail', 'mektub', 'письм', '=mail', '=maili', '=mailler', 'почта не', 'письма не'],
        'page' => ['=page', 'sehife', 'страниц'],
        'price' => ['price list', 'pricelist', 'qiymet siyahi', 'прайс', 'priceliste'],
        'worker' => ['worker', '=staff', 'employee', 'isci', 'iscisi', 'iscile', 'работник', 'сотрудник'],
        'category' => ['categor', 'kateqoriya', 'категор'],
        'log' => ['=logs', 'activity log', 'what i did', 'my activity', 'jurnal', 'журнал', 'etdiyim', 'clicked', 'what he did', 'what she did', 'what they did', 'who did what', 'кто что делал', 'действия пользоват', 'kim ne edib'],
        'notification' => ['notification', 'bildiris', 'уведомл'],
        'number' => ['by number', 'by its number', '=number', 'nomre', 'номер', 'nomer'],
        'sign' => ['two-step', 'two step', 'two-factor', 'two factor', '=2fa', 'iki addim', 'iki merhele', 'iki faktor', 'ikifaktor', 'двухэтап', 'двухфактор', 'двухшаг', 'двух шаг', '=2фа'],
    ];

    /** Things a document has rather than documents: they help find a topic but are never what a topic is mainly about. */
    public const ATTRIBUTES = ['price', 'number'];

    /**
     * Things people mix up: two documents of the same kind of work that are not the same thing (a request for prices and
     * a request for information, a purchase order and a marketplace order). When the two best topics are about the two
     * things of such a pair and the question names neither, Ask asks which one is meant.
     */
    public const CONFUSABLE = [
        ['rfq', 'rfi'], ['rfq', 'requisition'], ['rfq', 'quotation'], ['requisition', 'order'], ['order', 'market'],
        ['order', 'contract'], ['invoice', 'credit'], ['receipt', 'stock'], ['supplier', 'qualification'],
        ['assessment', 'qualification'], ['email', 'notification'], ['notification', 'reminder'], ['contract', 'document'],
    ];

    /** The two things of a confusable pair, one from each list, that the other list does not have. */
    public static function confused(array $a, array $b): ?array
    {
        foreach (self::CONFUSABLE as [$x, $y]) {
            foreach ([[$x, $y], [$y, $x]] as [$p, $q]) {
                if (in_array($p, $a, true) && in_array($q, $b, true) && ! in_array($q, $a, true) && ! in_array($p, $b, true)) {
                    return [$p, $q];
                }
            }
        }

        return null;
    }

    /** Objects a process is about, so its steps carry the object even when the step text does not name it. */
    public const PROCESS_OBJECT = ['requisition' => 'requisition', 'rfq' => 'rfq', 'order' => 'order', 'invoice' => 'invoice', 'contract' => 'contract', 'supplier' => 'supplier', 'market' => 'market', 'rfi' => 'rfi', 'field' => 'assessment', 'approval' => 'approval', 'supreg' => 'qualification', 'stock' => 'stock'];

    /** Words that cancel the action after them: "not cancel but issue", "ləğv etmək yox", "не отменить, а выдать". */
    private const NOT = ['not', "don't", 'dont', 'no', 'не', 'yox', 'deyil'];

    /** A bare word that names a kind of document or a vague subject: on its own it needs a question back. */
    public const VAGUE = ['order', 'orders', 'invoice', 'invoices', 'price', 'prices', 'status', 'supplier', 'suppliers', 'document', 'documents', 'contract', 'contracts', 'quotation', 'rfq', 'request', 'problem', 'payment',
        'sifaris', 'sifarisler', 'faktura', 'hesab-faktura', 'qiymet', 'qiymetler', 'techizatci', 'sened', 'senedler', 'muqavile', 'teklif', 'sorgu', 'problem', 'odenis',
        'заказ', 'заказы', 'счет', 'счета', 'цена', 'цены', 'статус', 'поставщик', 'поставщики', 'документ', 'документы', 'договор', 'котировка', 'запрос', 'проблема', 'оплата'];

    /** Words of a problem report: with an object and no action the question is too vague to answer. */
    public const PROBLEM = ['problem', 'issue with', 'trouble', 'problem var', 'проблем'];

    /** @return array{a: array<int,string>, o: array<int,string>, lead: ?string} the frame of a folded text; lead: an object named in several words */
    public static function frame(string $folded, bool $firstSentence = false, bool $tolerant = false): array
    {
        if ($firstSentence && preg_match('~^(.+?[.!?:])\s~u', $folded, $m)) {
            $folded = $m[1];
        }
        $text = ' '.trim((string) preg_replace('~[^\pL\pN\-]+~u', ' ', $folded)).' ';
        $ix = self::compiled();
        $objects = [];
        $lead = null;
        // Phrases first, blanked out, so "purchase order" is not also some other "order".
        foreach ($ix['o']['phrases'] as [$name, $phrase]) {
            if (str_contains($text, ' '.$phrase)) {
                $objects[$name] = true;
                // A thing named in several words ("information request", "two-step") is what the question is about.
                $lead ??= $name;
                $text = str_replace(' '.$phrase, ' '.str_repeat('_', strlen($phrase)), $text);
            }
        }
        $words = array_values(array_filter(explode(' ', $text), fn ($w) => $w !== ''));
        if ($tolerant) {
            // A question may carry a slip ("поставика"); the handbook text never does, so only questions are read this way.
            foreach ($words as $i => $w) {
                if (! self::lookup($ix['o'], $w) && ! self::lookup($ix['a'], $w) && ! str_starts_with($w, 'проблем') && ! str_starts_with($w, 'problem') && ($fix = self::correct($w)) !== null) {
                    $words[$i] = $fix;
                }
            }
        }
        foreach ($words as $w) {
            foreach (self::lookup($ix['o'], $w) as $name) {
                $objects[$name] = true;
            }
        }
        $actions = [];
        $negated = [];
        foreach ($ix['a']['phrases'] as [$name, $phrase]) {
            if (str_contains($text, ' '.$phrase)) {
                $actions[$name] = true;
            }
        }
        foreach ($words as $i => $w) {
            foreach (self::lookup($ix['a'], $w) as $name) {
                // "not cancel", "ləğv etmək yox", "не отменить": the word next to a negation is not what is wanted.
                if (in_array($words[$i - 1] ?? '', self::NOT, true) || array_intersect(['yox', 'deyil'], array_slice($words, $i + 1, 3))) {
                    $negated[$name] = true;
                } else {
                    $actions[$name] = true;
                }
            }
        }

        return ['a' => array_keys(array_diff_key($actions, $negated)), 'o' => array_keys($objects), 'lead' => $lead];
    }

    /** Entries arranged for fast lookup: phrases, whole words, and prefixes by their first three letters. */
    private static function compiled(): array
    {
        static $ix = null;
        if ($ix !== null) {
            return $ix;
        }
        foreach (['a' => self::ACTIONS, 'o' => self::OBJECTS] as $kind => $all) {
            $ix[$kind] = ['phrases' => [], 'exact' => [], 'prefix' => []];
            foreach ($all as $name => $entries) {
                foreach ($entries as $e) {
                    if (str_starts_with($e, '=')) {
                        $ix[$kind]['exact'][mb_substr($e, 1)][] = $name;
                    } elseif (str_contains($e, ' ')) {
                        $ix[$kind]['phrases'][] = [$name, $e];
                    } else {
                        $ix[$kind]['prefix'][mb_substr($e, 0, 3)][] = [$name, $e];
                    }
                }
            }
        }

        return $ix;
    }

    /** @return array<int,string> canonical names a word belongs to */
    private static function lookup(array $ix, string $w): array
    {
        $out = $ix['exact'][$w] ?? [];
        foreach ($ix['prefix'][mb_substr($w, 0, 3)] ?? [] as [$name, $e]) {
            if (str_starts_with($w, $e)) {
                $out[] = $name;
            }
        }

        return $out;
    }

    /**
     * A word one slip away from a word of the lexicon ("aprove", "invoce", "поставика"), corrected to that entry; null when
     * nothing is that close. The first letter must agree: people rarely get it wrong, and it keeps the search small.
     */
    public static function correct(string $w): ?string
    {
        static $by = null;
        static $names = [];
        if ($by === null) {
            $by = [];
            foreach (['a' => self::ACTIONS, 'o' => self::OBJECTS] as $kind => $all) {
                foreach ($all as $name => $entries) {
                    foreach ($entries as $e) {
                        $e = ltrim($e, '=');
                        if (! str_contains($e, ' ') && mb_strlen($e) >= 5) {
                            $by[mb_substr($e, 0, 1)][$e] = mb_str_split($e);
                            $names[$e][] = $kind.':'.$name;
                        }
                    }
                }
            }
        }
        $chars = mb_str_split($w);
        $n = count($chars);
        if ($n < 5) {
            return null;
        }
        $found = [];
        foreach ($by[$chars[0]] ?? [] as $e => $ec) {
            $m = count($ec);
            foreach ([$m, $m + 1, $m - 1] as $len) {
                if ($len >= 4 && $len <= $n && self::distance(array_slice($chars, 0, $len), $ec) <= 1) {
                    $found[$e] = $names[$e];
                    break;
                }
            }
        }
        // One slip from two different meanings ("отмеить": отметить or отменить?) is not guessed.
        $meanings = array_unique(array_merge(...array_values($found ?: [[]])));

        return count($meanings) === 1 ? array_key_first($found) : null;
    }

    /** Edit distance with adjacent swaps, cut off above $max (returns $max + 1 then). */
    public static function distance(array $a, array $b, int $max = 1): int
    {
        $n = count($a);
        $m = count($b);
        if (abs($n - $m) > $max) {
            return $max + 1;
        }
        $prev2 = [];
        $prev = range(0, $m);
        for ($i = 1; $i <= $n; $i++) {
            $cur = [$i];
            $best = $i;
            for ($j = 1; $j <= $m; $j++) {
                $cost = $a[$i - 1] === $b[$j - 1] ? 0 : 1;
                $cur[$j] = min($prev[$j] + 1, $cur[$j - 1] + 1, $prev[$j - 1] + $cost);
                if ($i > 1 && $j > 1 && $a[$i - 1] === $b[$j - 2] && $a[$i - 2] === $b[$j - 1]) {
                    $cur[$j] = min($cur[$j], $prev2[$j - 2] + 1);
                }
                $best = min($best, $cur[$j]);
            }
            if ($best > $max) {
                return $max + 1;
            }
            $prev2 = $prev;
            $prev = $cur;
        }

        return $prev[$m];
    }

    /** Stems (as AskService makes them) of every single-word entry of a canonical action or object, for expanding a question. */
    public static function synonyms(string $kind, string $name): array
    {
        $list = ($kind === 'a' ? self::ACTIONS : self::OBJECTS)[$name] ?? [];
        $out = [];
        foreach ($list as $e) {
            $e = ltrim($e, '=');
            if (! str_contains($e, ' ') && mb_strlen($e) >= 3) {
                $out[] = mb_strlen($e) > 5 ? mb_substr($e, 0, 5) : $e;
            }
        }

        return array_values(array_unique($out));
    }

    /** The canonical action or object a single folded word belongs to. @return array{0:?string,1:?string} */
    public static function canon(string $word): array
    {
        $ix = self::compiled();

        return [self::lookup($ix['a'], $word)[0] ?? null, self::lookup($ix['o'], $word)[0] ?? null];
    }

    /* ---------- other alphabets ---------- */

    /** Words that show Russian typed in Latin letters. */
    private const RU_LATIN = ['kak', 'gde', 'chto', 'mne', 'nado', 'nuzhno', 'mozhno', 'pochemu', 'yanvare', 'fevrale', 'marte', 'aprele', 'mae', 'iyune', 'iyule', 'avguste', 'sentyabre', 'oktyabre', 'noyabre', 'dekabre', 'zakaz', 'zakaza', 'otmenit', 'otmenili', 'otmenil', 'otmenila', 'otmenen', 'otmeneno', 'otmenyon', 'sozdat', 'schet', 'scheta', 'parol', 'postavshchika', 'postavshika', 'postavshchik', 'kotirovok', 'kotirovku', 'zapros', 'dogovor', 'smenit', 'dobavit', 'utverdit', 'posmotret', 'byudzhet', 'privet', 'spasibo', 'dobriy', 'dobryi', 'dobryy', 'poka', 'takoe', 'sravnit', 'predlozheniya', 'izmenit', 'zayavku', 'vsego', 'horosho', 'khorosho', 'den', 'utro', 'vecher', 'pozhaluysta', 'pozhalujsta',
        'kakoy', 'kakoi', 'kakaya', 'kakie', 'kakiye', 'kakoe', 'kakoye', 'skolko', 'skolka', 'kogda', 'kuda', 'otkuda', 'srok', 'sroki', 'oplaty', 'oplata', 'oplatit', 'dostavka', 'dostavki', 'dostavili', 'dostavit',
        'vezti', 'privezti', 'zakazov', 'zakazy', 'zakazu', 'postavshchikov', 'postavshiki', 'postavshchiki', 'schetov', 'eshche', 'eshe', 'uzhe', 'kotoryy', 'kotoryi', 'sdelat', 'tovar', 'tovary', 'tovarov', 'sklad', 'tsena', 'tseny',
        'dogovora', 'kontrakt', 'kontrakta', 'summa', 'summu', 'itogo', 'nuzhen', 'nuzhna', 'pokazhi', 'pokazat', 'skazhi', 'mozhesh'];

    /** One of these alone is enough to show Russian in Latin letters. */
    private const RU_LATIN_STRONG = ['kak', 'gde', 'chto', 'privet', 'spasibo', 'poka', 'pozhaluysta', 'zdravstvuyte', 'skolko', 'kogda', 'kuda', 'otkuda', 'kakoy', 'kakaya', 'kakie', 'kakoe', 'pochemu', 'pokazhi', 'skazhi'];

    private const RU_LATIN_MAP = ['shch' => 'щ', 'sch' => 'сч', 'yo' => 'ё', 'zh' => 'ж', 'kh' => 'х', 'ts' => 'ц', 'ch' => 'ч', 'sh' => 'ш', 'yu' => 'ю', 'ya' => 'я', 'iy' => 'ий', 'yy' => 'ый', 'yi' => 'ый',
        'a' => 'а', 'b' => 'б', 'v' => 'в', 'g' => 'г', 'd' => 'д', 'e' => 'е', 'z' => 'з', 'i' => 'и', 'j' => 'й', 'y' => 'ы', 'k' => 'к', 'l' => 'л', 'm' => 'м', 'n' => 'н', 'o' => 'о', 'p' => 'п', 'r' => 'р', 's' => 'с', 't' => 'т', 'u' => 'у', 'f' => 'ф', 'h' => 'х', 'c' => 'к', "'" => 'ь'];

    /** Letters only Azerbaijani Cyrillic has. */
    private const AZ_CYR_ONLY = '~[әӘғҒҹҸҝҜјЈөӨүҮһҺ]~u';

    /** Azerbaijani Cyrillic (and the Russian keyboard used for it) to the Latin alphabet. */
    private const AZ_CYR_MAP = ['а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'q', 'ғ' => 'ğ', 'д' => 'd', 'е' => 'e', 'ә' => 'ə', 'ж' => 'j', 'з' => 'z', 'и' => 'i', 'ы' => 'ı', 'ј' => 'y', 'й' => 'y', 'к' => 'k', 'ҝ' => 'g', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o', 'ө' => 'ö', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u', 'ү' => 'ü', 'ф' => 'f', 'х' => 'x', 'һ' => 'h', 'ч' => 'ç', 'ҹ' => 'c', 'ш' => 'ş', 'ь' => '', 'ъ' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya', 'ё' => 'yo', 'щ' => 'ş', 'ц' => 's'];

    /** Azerbaijani words that are common in questions, written without the special letters. */
    private const AZ_WORDS = ['nece', 'nedir', 'harada', 'hansi', 'ucun', 'menim', 'mene', 'meni', 'sifaris', 'sifarisi', 'tesdiq', 'teleb', 'sorgu', 'muqavile', 'techizatci', 'edim', 'edin', 'olar', 'legv', 'leqv', 'faktura', 'fakturani', 'tesdiqleyim', 'yaradim', 'gonderim', 'deyisim', 'isteyirem', 'var', 'yox', 'bilerem', 'teklif', 'teklifi', 'teklifleri', 'muqayise', 'yeni', 'yaratmaq', 'salam', 'sagol'];

    /** Russian words that show a Cyrillic question is Russian, not Azerbaijani. */
    private const RU_WORDS = ['как', 'что', 'где', 'мне', 'это', 'можно', 'нужно', 'не', 'и', 'в', 'на', 'с', 'по', 'для', 'заказ', 'счёт', 'счет', 'привет', 'спасибо', 'пока', 'есть', 'мой', 'я', 'вы', 'ты', 'а', 'или'];

    /**
     * Russian written in Latin letters ("kak otmenit zakaz"), back in Cyrillic; null when the text does not look like it.
     */
    /** The Russian keyboard (ЙЦУКЕН) under the keys of the English one. */
    private const RU_LAYOUT = ['q' => 'й', 'w' => 'ц', 'e' => 'у', 'r' => 'к', 't' => 'е', 'y' => 'н', 'u' => 'г', 'i' => 'ш', 'o' => 'щ', 'p' => 'з', '[' => 'х', ']' => 'ъ',
        'a' => 'ф', 's' => 'ы', 'd' => 'в', 'f' => 'а', 'g' => 'п', 'h' => 'р', 'j' => 'о', 'k' => 'л', 'l' => 'д', ';' => 'ж', "'" => 'э',
        'z' => 'я', 'x' => 'ч', 'c' => 'с', 'v' => 'м', 'b' => 'и', 'n' => 'т', 'm' => 'ь', ',' => 'б', '.' => 'ю', '`' => 'ё'];

    private static ?array $ruWords = null;

    private static ?array $latinWords = null;

    /**
     * Russian typed with the English keyboard on ("lj,hjt enhj" for "доброе утро"), put back into Russian letters. Only
     * when the Latin words are not English or Azerbaijani (most of them unknown in the interface texts) and at least
     * half of the Russian words that come out are known: from the Russian interface texts and the small talk lexicon.
     */
    public static function fromWrongLayout(string $text): ?string
    {
        if (preg_match('~[^\x00-\x7F]~', $text) || ! preg_match('~[a-z]~i', $text)) {
            return null;
        }
        $original = preg_split('~\s+~', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        $tokens = array_map('strtolower', $original);
        $latin = array_filter(array_map(fn ($t) => preg_replace('~[^a-z]~', '', $t), $tokens), fn ($t) => strlen($t) >= 2);
        if (! $latin) {
            return null;
        }
        // Words with digits (codes, numbers) and Latin names stay as they are; only the rest is read.
        $known = fn (string $w, array $set) => isset($set[$w]) || (mb_strlen($w) >= 5 && isset($set['>'.mb_substr($w, 0, 5)]));
        self::loadWords();
        $plain = count(array_filter($latin, fn ($w) => $known($w, self::$latinWords)));
        if ($plain * 3 > count($latin)) {
            return null;
        }
        $out = [];
        $hits = 0;
        $tried = 0;
        foreach ($tokens as $i => $t) {
            if (preg_match('~\d~', $t) || preg_match('~^[a-z]+$~', $t) && $known($t, self::$latinWords)) {
                $out[] = $original[$i];

                continue;
            }
            // Keys that are letters in Russian: ;'[]` anywhere, , and . only between letters.
            $ru = preg_replace_callback("~[a-z;'\\[\\]`]|(?<=[a-z;'\\[\\]`])[,.](?=[a-z;'\\[\\]`])~", fn ($m) => self::RU_LAYOUT[$m[0]], $t);
            $word = preg_replace('~[^\p{Cyrillic}]~u', '', $ru);
            if (mb_strlen($word) >= 2) {
                $tried++;
                $hits += $known($word, self::$ruWords) ? 1 : 0;
            }
            $out[] = $ru;
        }

        return $tried > 0 && $hits * 2 >= $tried ? implode(' ', $out) : null;
    }

    /** Whether a folded word is a word of the interface texts or the small talk, in any of the three languages, as written. */
    public static function knownWord(string $w): bool
    {
        self::loadWords();

        return isset(self::$ruWords[$w]) || isset(self::$latinWords[$w]);
    }

    private static function loadWords(): void
    {
        if (self::$ruWords !== null) {
            return;
        }
        $add = function (array &$set, string $text) {
            preg_match_all('~[\pL]+~u', mb_strtolower($text), $m);
            foreach ($m[0] as $w) {
                $set[$w] = true;
                if (mb_strlen($w) >= 5) {
                    $set['>'.mb_substr($w, 0, 5)] = true;
                }
            }
        };
        $ru = [];
        $latin = [];
        foreach ((array) require lang_path('ui/ru.php') as $en => $tr) {
            $add($ru, (string) $tr);
            $add($latin, (string) $en);
        }
        foreach ((array) require lang_path('ui/az.php') as $tr) {
            $add($latin, \App\Services\AskService::fold((string) $tr));
        }
        foreach (\App\Services\AskTalk::data()['entries'] ?? [] as $e) {
            $add($ru, implode(' ', array_merge([(string) ($e['ru'] ?? '')], $e['variants_ru'] ?? [])));
            $add($latin, implode(' ', [(string) ($e['en'] ?? ''), \App\Services\AskService::fold((string) ($e['az'] ?? ''))]));
        }
        self::$ruWords = $ru;
        self::$latinWords = $latin;
    }

    public static function fromRussianLatin(string $folded, string $original = ''): ?string
    {
        // Names stay as written: a capitalised word after the first ("s Sahil Elektrik Sistemləri") is not Russian.
        $names = [];
        if ($original !== '' && preg_match_all('~(?<=[\pL\pN,]\s)\p{Lu}[\pL\'’.-]*~u', $original, $nm)) {
            foreach ($nm[0] as $n) {
                $names[strtolower(\App\Services\AskService::fold($n))] = true;
            }
        }
        if (preg_match('~[^\x00-\x7F]~', $folded)) {
            return null;
        }
        // A document number ("mo-2026-w0001") is not a word of either language.
        $words = preg_split('~[^a-z\'\-]+~', (string) preg_replace('~\S*\d\S*~', ' ', $folded), -1, PREG_SPLIT_NO_EMPTY);
        $hits = count(array_intersect($words, self::RU_LATIN));
        $strong = count(array_intersect($words, self::RU_LATIN_STRONG));
        // Azerbaijani typed without its letters is Latin too: its own words rule Russian out.
        if (array_intersect($words, self::AZ_WORDS) || ($hits < 2 && ! ($strong === 1 && count($words) <= 2))) {
            return null;
        }
        // Word by word; a document number ("po-2026-w0190"), a code and the figures stay as they were written.
        return (string) preg_replace_callback('~[a-z0-9][a-z0-9\x27\-]*~', function ($m) use ($names) {
            $w = $m[0];
            if (isset($names[$w])) {
                return $w;
            }
            if (preg_match('~\d~', $w)) {
                return preg_match('~^[a-z]{1,4}-~', $w) ? strtoupper($w) : $w;
            }
            // Words written without their soft sign or й ("skolko", "tolko", "vsego"): as they are spelled.
            $whole = ['yanvare' => 'январе', 'yanvarya' => 'января', 'fevrale' => 'феврале', 'fevralya' => 'февраля', 'marte' => 'марте', 'marta' => 'марта', 'aprele' => 'апреле', 'aprelya' => 'апреля', 'mae' => 'мае', 'maya' => 'мая', 'iyune' => 'июне', 'iyunya' => 'июня', 'iyun' => 'июнь', 'iyule' => 'июле', 'iyulya' => 'июля', 'iyul' => 'июль', 'avguste' => 'августе', 'avgusta' => 'августа', 'sentyabre' => 'сентябре', 'sentyabrya' => 'сентября', 'oktyabre' => 'октябре', 'oktyabrya' => 'октября', 'noyabre' => 'ноябре', 'noyabrya' => 'ноября', 'dekabre' => 'декабре', 'dekabrya' => 'декабря', 'skolko' => 'сколько', 'skoka' => 'сколько', 'tolko' => 'только', 'seychas' => 'сейчас', 'seichas' => 'сейчас', 'sejchas' => 'сейчас', 'mozhno' => 'можно', 'nuzhno' => 'нужно',
                'den' => 'день', 'dney' => 'дней', 'dnej' => 'дней', 'mesyats' => 'месяц', 'mesyac' => 'месяц', 'mesyatse' => 'месяце', 'protsent' => 'процент', 'protsentov' => 'процентов', 'deystvuyushchikh' => 'действующих',
                'postavshchik' => 'поставщик', 'postavshchikov' => 'поставщиков', 'postavshik' => 'поставщик', 'postavshikov' => 'поставщиков', 'schet' => 'счёт', 'schetov' => 'счетов', 'scheta' => 'счета', 'otchet' => 'отчёт',
                'dolzhny' => 'должны', 'oplatit' => 'оплатить', 'utverdit' => 'утвердить', 'otmenit' => 'отменить', 'izmenit' => 'изменить', 'udalit' => 'удалить', 'posmotret' => 'посмотреть', 'nayti' => 'найти', 'naiti' => 'найти'];
            if (isset($whole[$w])) {
                return $whole[$w];
            }
            // "kakoy", "moy", "novey", "seychas": a y after a vowel, before a consonant or at the end of a word, is й.
            $w = (string) preg_replace('~(?<=[aeou])y(?![aeiou])~', 'j', $w);

            // "vyigral": ы then и, not ый.
            return str_replace(['выйгр', 'выйд'], ['выигр', 'выйд'], strtr($w, self::RU_LATIN_MAP));
        }, $folded);
    }

    /**
     * Azerbaijani written in Cyrillic ("сифариши неҹә ләғв едим", or on a Russian keyboard "сифариши нече легв едим"),
     * in the Latin alphabet; null when the text is Russian.
     */
    public static function fromAzerbaijaniCyrillic(string $text): ?string
    {
        if (! preg_match('~\p{Cyrillic}~u', $text)) {
            return null;
        }
        // Azerbaijani in the Latin alphabet with a Cyrillic name in it ("ООО «ЭлектроЩит-Баку» ilə neçə sifariş var?"): the
        // Cyrillic words are a name, kept as written.
        if (preg_match_all('~(?<![\pL\pN])[a-zəğıöüşç][a-zA-ZəğıöüşçƏĞİÖÜŞÇ]*(?![\pL\pN])~u', $text) >= 2) {
            return null;
        }
        $lower = mb_strtolower($text);
        $latin = strtr($lower, self::AZ_CYR_MAP);
        if (preg_match(self::AZ_CYR_ONLY, $text)) {
            return $latin;
        }
        preg_match_all('~[\pL]+~u', $lower, $ru);
        $folded = strtr($latin, ['ə' => 'e', 'ı' => 'i', 'ö' => 'o', 'ü' => 'u', 'ş' => 's', 'ç' => 'c', 'ğ' => 'g']);
        preg_match_all('~[a-z]+~', $folded, $az);
        $azHits = count(array_intersect($az[0], self::AZ_WORDS));
        $ruHits = count(array_intersect($ru[0], self::RU_WORDS));

        return $azHits >= 2 && $azHits > $ruHits ? $latin : null;
    }

    /* ---------- Turkish and Azerbaijani variants ---------- */

    /** Turkish words with their Azerbaijani form. Keys folded (no ş, ç, ğ, ı, ö, ü). */
    public const TURKISH = [
        'nasil' => 'necə', 'nasilsin' => 'necəsən', 'nasilsiniz' => 'necəsiniz', 'nerede' => 'harada', 'neden' => 'niyə', 'degil' => 'deyil',
        'istiyorum' => 'istəyirəm', 'istiyoruz' => 'istəyirik', 'olusturmak' => 'yaratmaq', 'olustur' => 'yarat', 'olustururum' => 'yaradım', 'olusturabilirim' => 'yarada bilərəm',
        'onaylarim' => 'təsdiqləyim', 'onaylamak' => 'təsdiqləmək', 'onayla' => 'təsdiqlə', 'onay' => 'təsdiq', 'tedarikci' => 'təchizatçı', 'tedarikciyi' => 'təchizatçını',
        'tedarikciler' => 'təchizatçılar', 'tedarikcileri' => 'təchizatçıları', 'eklerim' => 'əlavə edim', 'eklemek' => 'əlavə etmək', 'ekle' => 'əlavə et', 'ekleyebilirim' => 'əlavə edə bilərəm',
        'fatura' => 'faktura', 'faturayi' => 'fakturanı', 'faturami' => 'fakturamı', 'faturalar' => 'fakturalar', 'siparis' => 'sifariş', 'siparisi' => 'sifarişi', 'siparisim' => 'sifarişim',
        'siparisimi' => 'sifarişimi', 'siparisler' => 'sifarişlər', 'talep' => 'sorğu', 'talebi' => 'sorğusu', 'icin' => 'üçün', 'ben' => 'mən', 'bana' => 'mənə', 'benim' => 'mənim',
        'odeme' => 'ödəniş', 'odemesi' => 'ödənişi', 'iptal' => 'ləğv', 'ederim' => 'edim', 'yapabilirim' => 'edə bilərəm', 'yapmak' => 'etmək', 'yaparim' => 'edim', 'merhaba' => 'salam',
        'lutfen' => 'zəhmət olmasa', 'tesekkurler' => 'təşəkkürlər', 'tesekkur' => 'təşəkkür', 'kac' => 'neçə', 'yok' => 'yox', 'fiyat' => 'qiymət', 'fiyatlar' => 'qiymətlər', 'urun' => 'məhsul',
        'urunler' => 'məhsullar', 'adet' => 'ədəd', 'hafta' => 'həftə', 'icinde' => 'ərzində', 'gonderirim' => 'göndərim', 'karsilastiririm' => 'müqayisə edim', 'karsilastirmak' => 'müqayisə etmək',
        'iyi' => 'yaxşı', 'gunler' => 'günlər', 'sozlesme' => 'müqavilə', 'sozlesmeyi' => 'müqaviləni', 'sirket' => 'şirkət', 'kullanici' => 'istifadəçi', 'sifre' => 'şifrə', 'sifremi' => 'şifrəmi',
        'degistiririm' => 'dəyişdirim', 'degistirmek' => 'dəyişdirmək', 'gorebilirim' => 'görə bilərəm', 'nereden' => 'haradan', 'hangi' => 'hansı', 'teklifler' => 'təkliflər', 'teklifleri' => 'təklifləri', 'eklenir' => 'əlavə edilir', 'tane' => 'dənə', 'acik' => 'açıq', 'kapali' => 'bağlı', 'bekleyen' => 'gözləyən', 'olusturulur' => 'yaradılır', 'onaylanir' => 'təsdiqlənir', 'gonderilir' => 'göndərilir', 'iptal edilir' => 'ləğv edilir', 'nasil eklenir' => 'necə əlavə edilir',
    ];

    /** Words only Turkish uses this way (Azerbaijani has another word). Folded. */
    private const TURKISH_ONLY = ['nasil', 'nasilsin', 'nasilsiniz', 'nerede', 'neden', 'degil', 'istiyorum', 'istiyoruz', 'olusturmak', 'olustur', 'olustururum', 'olusturabilirim', 'onaylarim', 'onaylamak', 'onay', 'tedarikci', 'tedarikciyi', 'tedarikciler', 'eklerim', 'eklemek', 'ekleyebilirim', 'fatura', 'faturayi', 'faturami', 'siparis', 'siparisi', 'siparisim', 'siparisimi', 'talep', 'talebi', 'icin', 'ben', 'bana', 'benim', 'odeme', 'iptal', 'yapabilirim', 'yapmak', 'merhaba', 'lutfen', 'kac', 'yok', 'fiyat', 'urun', 'adet', 'hafta', 'karsilastiririm', 'sozlesme', 'kullanici', 'degistiririm', 'gorebilirim', 'hangi', 'bilgisayar', 'tesekkurler', 'eklenir', 'olusturulur', 'onaylanir'];

    /** Signs of Azerbaijani that Turkish never has. */
    private const AZ_ONLY = '~[əƏ]|\b(nece|necə|ucun|üçün|mene|mənə|menim|mənim|yox|qiymet|qiymət|edim|harada|niye|niyə|sifaris|sifariş|xahiş|zəhmət|zehmet|isteyirem|istəyirəm)\b~iu';

    /**
     * A question written in Turkish, put into Azerbaijani word by word so the helper can read it, or null when it is
     * not Turkish. Azerbaijani is the closest language the helper answers in.
     */
    public static function fromTurkish(string $text): ?string
    {
        if (preg_match('~\p{Cyrillic}~u', $text) || preg_match(self::AZ_ONLY, $text) || preg_match('~[qxQX]~', $text)) {
            return null;
        }
        $words = array_map(fn ($w) => \App\Services\AskService::fold($w), preg_split('~[^\pL]+~u', $text, -1, PREG_SPLIT_NO_EMPTY));
        $hits = count(array_intersect($words, self::TURKISH_ONLY));
        // Turkish letters with Turkish words, or two Turkish words without its letters.
        if ($hits < 1 || ($hits < 2 && ! preg_match('~[şçğıöüŞÇĞİÖÜ]~u', $text))) {
            return null;
        }

        return (string) preg_replace_callback('~[\pL]+~u', function ($m) {
            $f = \App\Services\AskService::fold($m[0]);

            return self::TURKISH[$f] ?? $m[0];
        }, $text);
    }

    /** Spoken or older Azerbaijani forms people type, with the word the handbook uses: prefix => replacement. Folded. */
    private const VARIANTS = [
        'neter' => 'necə', 'nətər' => 'necə', 'tedarukcu' => 'təchizatçı', 'tədarükçü' => 'təchizatçı', 'tedarikci' => 'təchizatçı', 'postavsik' => 'təchizatçı', 'postavsiq' => 'təchizatçı',
        'invoys' => 'faktura', 'mukafatlandira' => 'qalibi seçə', 'mükafatlandıra' => 'qalibi seçə', 'mukafatlandir' => 'qalib seç', 'mükafatlandır' => 'qalib seç', 'qalibi secmek' => 'qalib seç', 'qaqa' => '', 'qardas' => '', 'qardaş' => '',
    ];

    /** Replace spoken forms by the handbook's word, keeping the rest of the word ("tədarükçünü" -> "təchizatçınu" reads as təchizatçı). */
    public static function variants(string $text): string
    {
        return trim((string) preg_replace('~\s{2,}~u', ' ', preg_replace_callback('~[\pL]+~u', function ($m) {
            $f = \App\Services\AskService::fold($m[0]);
            foreach (self::VARIANTS as $from => $to) {
                $from = \App\Services\AskService::fold($from);
                if (str_starts_with($f, $from) && mb_strlen($f) - mb_strlen($from) <= 4) {
                    return $to === '' ? '' : $to.mb_substr($f, mb_strlen($from));
                }
            }

            return $m[0];
        }, $text)));
    }
}
