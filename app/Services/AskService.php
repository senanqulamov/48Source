<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\AssistantMessage;
use App\Models\AssistantNote;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\MarketOrder;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Models\Rfq;
use App\Models\User;
use App\Support\AskLanguage;
use App\Support\AskLexicon;
use App\Support\AskVocabulary;
use App\Support\AskMeaning;
use App\Support\AzCorpus;
use App\Support\Audit;
use App\Support\Handbook;
use App\Support\HandbookContent;
use App\Support\Sayings;
use App\Support\Translator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/**
 * The built-in helper. It understands a question in English, Azerbaijani or Russian and answers in the same language,
 * from the handbook, from answers an administrator taught it and from the person's own records.
 * It is a search and rule engine that runs inside the application: no AI model, no outside service.
 */
class AskService
{
    use AskLimits, AskThread;

    public const LANGS = ['en', 'az', 'ru'];

    /** Words that carry no topic. Already folded: lower case, no Azerbaijani diacritics. */
    private const STOP = [
        'en' => ['the', 'a', 'an', 'is', 'are', 'was', 'do', 'does', 'did', 'can', 'could', 'i', 'me', 'my', 'we', 'our', 'you', 'your', 'it', 'its', 'to', 'of', 'in', 'on', 'for', 'and', 'or', 'with', 'at', 'by', 'from', 'this', 'that', 'be', 'have', 'has', 'should', 'would', 'will', 'please', 'there', 'what', 'how', 'where', 'when', 'which', 'who', 'why', 'if', 'as', 'about', 'not', 'so', 'am', 'want', 'need', 'tell', 'show', 'mean', 'means', 'work', 'works', 'see', 'look', 'view', 'find', 'get', 'make', 'done', 'already', 'right', 'yet', 'still', 'really', 'actually', 'just', 'ok', 'okay'],
        'az' => ['ve', 'ile', 'ucun', 'bu', 'o', 'men', 'menim', 'mene', 'meni', 'biz', 'bizim', 'siz', 'sizin', 'ne', 'nece', 'harada', 'hardan', 'hara', 'hansi', 'kim', 'niye', 'zaman', 'vaxt', 'ki', 'da', 'de', 'bir', 'var', 'yoxdur', 'olar', 'olur', 'etmek', 'edim', 'edirem', 'ede', 'bilerem', 'bilerik', 'lazimdir', 'mumkundur', 'zehmet', 'olmasa', 'haqqinda', 'gore', 'kimi', 'ya', 'yaxud', 'her', 'nedir', 'demekdir', 'goster', 'de', 'isteyirem', 'ise', 'mi', 'mu', 'baxa', 'baxim', 'baxmaq', 'tapa', 'edilir', 'olunur', 'etmeliyem', 'butun', 'qeder', 'proses', 'prosesi', 'isleyir', 'islenir', 'deyibler', 'deyirler', 'deyerler', 'tez', 'lazimdi', 'sisteme', 'sistemde', 'bes', 'yaxsi', 'demeli', 'sistem'],
        'ru' => ['и', 'в', 'во', 'на', 'с', 'со', 'по', 'для', 'к', 'от', 'из', 'у', 'о', 'об', 'за', 'не', 'я', 'мне', 'меня', 'мой', 'моя', 'мои', 'мы', 'наш', 'вы', 'ваш', 'он', 'она', 'оно', 'они', 'это', 'этот', 'эта', 'что', 'как', 'где', 'когда', 'какой', 'какая', 'какие', 'кто', 'почему', 'зачем', 'ли', 'или', 'а', 'но', 'же', 'бы', 'есть', 'быть', 'можно', 'нужно', 'надо', 'могу', 'пожалуйста', 'такое', 'значит', 'означает', 'покажи', 'скажи', 'хочу', 'если', 'то', 'до', 'при', 'посмотреть', 'сделать', 'найти', 'увидеть', 'делать'],
    ];

    /** Everyday words people use for the application's own terms. Folded. */
    private const ALSO = [
        'rfq' => 'request quotation sorgu запрос', 'rfqs' => 'request quotation sorgu запрос', 'buy' => 'buying marketplace', 'purchase' => 'buying order', 'make' => 'create', 'raise' => 'create', 'prepare' => 'create', 'start' => 'create', 'new' => 'create', 'cancel' => 'cancel stop', 'pay' => 'paid payment', 'receive' => 'receipt', 'yaratmaq' => 'yaradin yeni', 'yaradim' => 'yaradin', 'yarat' => 'yaradin', 'yeni' => 'yaradin', 'duzeltmek' => 'yaradin', 'acmaq' => 'acin', 'gondermek' => 'gonderin', 'elave' => 'elave edin', 'tesdiqlemek' => 'tesdiqleyin', 'новый' => 'создайте', 'новую' => 'создайте', 'сделать' => 'создайте', 'оформить' => 'создайте', 'завести' => 'создайте добавьте',
        'po' => 'purchase order', 'pos' => 'purchase order', 'tender' => 'request quotation rfq sorgu запрос', 'tenders' => 'request quotation rfq', 'bid' => 'quotation', 'bids' => 'quotation', 'offer' => 'quotation', 'bill' => 'invoice', 'bills' => 'invoice',
        'vendor' => 'supplier', 'vendors' => 'supplier', 'pr' => 'requisition', 'signature' => 'confirm signed', 'sign' => 'confirm signed', 'login' => 'sign in password', 'vat' => 'tax', 'warehouse' => 'stock warehouse', 'inventory' => 'stock',
        'zakaz' => 'sifaris', 'faktura' => 'hesab-faktura hesab faktura', 'anbar' => 'ehtiyat anbar', 'kontrakt' => 'muqavile', 'parol' => 'parol sifre', 'sifre' => 'parol', 'tesdiq' => 'tesdiq tesdiqle', 'edv' => 'vergi edv',
        'тендер' => 'запрос котировок', 'тендеры' => 'запрос котировок', 'счет' => 'счёт счет', 'счета' => 'счёт счет', 'инвойс' => 'счёт счет', 'склад' => 'склад остатки', 'контракт' => 'договор', 'закупка' => 'заказ закупку', 'ндс' => 'налог ндс', 'согласование' => 'утверждение', 'согласовать' => 'утвердить утверждение', 'подпись' => 'подтвердить подписанный',
    ];

    /** Record types a person can ask about by number or count. Words are folded stems. */
    /** Between a follow-up question and the words carry() adds from the answer before it. */
    private const CARRIED = " \u{2063} ";

    private const TYPES = [
        // First: "marketplace orders" are marketplace orders, not purchase orders.
        'market' => [MarketOrder::class, 'market.orders.show', 'market.orders.index', 'marketplace', 'Marketplace order', ['marke', 'bazar', 'марке']],
        'rfq' => [Rfq::class, 'rfqs.show', 'rfqs.index', 'rfqs', 'Request for quotation', ['rfq', 'reques', 'tender', 'sorgu', 'запро', 'тенде']],
        'order' => [PurchaseOrder::class, 'orders.show', 'orders.index', 'orders', 'Purchase order', ['order', 'po', 'sifar', 'заказ']],
        'invoice' => [Invoice::class, 'invoices.show', 'invoices.index', 'invoices', 'Invoice', ['invoi', 'bill', 'faktu', 'hesab', 'счет', 'счета', 'счето', 'инвой']],
        'contract' => [Contract::class, 'contracts.show', 'contracts.index', 'contracts', 'Contract', ['contr', 'muqav', 'догов', 'контр']],
        'requisition' => [Requisition::class, 'requisitions.show', 'requisitions.index', 'requisitions', 'Requisition', ['requi', 'teleb', 'заявк', 'заяво']],
    ];

    /** Pages where something new is started, with the page that starts it: page id => [route, module, label]. */
    private const CREATE = [
        'rfqs' => ['rfqs.create', 'rfqs', 'New RFQ'],
        'requisitions' => ['requisitions.create', 'requisitions', 'New requisition'],
        'contracts' => ['contracts.create', 'contracts', 'New contract'],
    ];

    /** The main chain of buying wins a near tie against the side processes. */
    private const MAIN = ['rfq' => 1.2, 'order' => 1.15, 'requisition' => 1.1, 'invoice' => 1.1, 'contract' => 1.05, 'rfi' => 0.85, 'field' => 0.85];

    private static array $index = [];

    /** Words of the last question read as the site's words: [written => read as]. */
    public array $readAs = [];

    /** Frames of topics, by their English text. */
    private static array $frames = [];

    /** The question being answered, for the parts of an answer that depend on its wording. */
    private string $asking = '';

    /** The topic the task map (AskTasks) read in the question, for the handbook search when the meaning is compared too. */
    private ?string $taskHint = null;

    /** Whether the question being answered was written in Turkish. */
    private bool $turkish = false;

    /* ---------- language ---------- */

    public static function fold(string $text): string
    {
        $text = strtr($text, ['İ' => 'i', 'I' => 'i', 'Ə' => 'e', 'ə' => 'e', 'ş' => 's', 'Ş' => 's', 'ç' => 'c', 'Ç' => 'c', 'ğ' => 'g', 'Ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'Ö' => 'o', 'ü' => 'u', 'Ü' => 'u', 'ё' => 'е', 'Ё' => 'е']);

        return (string) preg_replace('~\p{Mn}+~u', '', mb_strtolower($text));
    }

    /** A question as plain folded words with a space on both sides, for phrase checks. */
    public static function plain(string $text): string
    {
        return ' '.trim((string) preg_replace('~[^\pL\pN]+~u', ' ', self::fold($text))).' ';
    }

    /** @return array<int, string> words of a text, folded */
    public static function words(string $text): array
    {
        preg_match_all('~[\pL\pN]+~u', self::fold($text), $m);

        return array_values(array_filter($m[0], fn ($w) => mb_strlen($w) > 1));
    }

    private static function stem(string $word): string
    {
        // "orders" and "order" are one topic.
        if (mb_strlen($word) > 3 && str_ends_with($word, 's') && ! str_ends_with($word, 'ss') && preg_match('~^[a-z]+$~', $word)) {
            $word = substr($word, 0, -1);
        }
        // "buying" and "buy", "creating" and "create".
        if (strlen($word) > 5 && str_ends_with($word, 'ing') && preg_match('~^[a-z]+$~', $word)) {
            $word = substr($word, 0, -3);
        }

        return mb_strlen($word) > 5 ? mb_substr($word, 0, 5) : $word;
    }

    /** @return array<int, string> topic stems of a text */
    private static function stems(string $text, string $lang): array
    {
        // Stop words of all three languages: people mix them in one question.
        static $all = null;
        $all ??= array_flip(array_merge(...array_values(self::STOP)));
        $stop = $all;
        unset($lang);
        $out = [];
        foreach (self::words($text) as $w) {
            if (! isset($stop[$w])) {
                $out[] = self::stem($w);
            }
        }

        return $out;
    }

    /** Which of the three languages a question is written in. */
    public function language(string $text, string $fallback = 'en'): string
    {
        // A word in quotes is what is asked about, not the language of the question: 'What does "tədarük" mean?' is English.
        $rest = (string) preg_replace('~["“«‘][^"”»’]{1,60}["”»’]~u', ' ', $text);
        if (self::smart() && $rest !== $text && count(self::words($rest)) >= 3) {
            $text = $rest;
        }
        // Names are not the language of the question: "Show me my orders from Qaya Texniki Avadanlıqlar MMC" is English.
        // Capitalised words after the first, company forms and document numbers are set aside when two words remain.
        if (self::smart()) {
            $rest = (string) preg_replace(['~\b[A-Z]{2,5}-[\w-]*\d[\w-]*~u', '~(?<=[\pL\pN,]\s)(\p{Lu}[\pL\'’.-]*\s*)+~u', '~\b(MMC|LLC|LTD|ASC|QSC|ООО|ОАО|ЗАО|İB|IB)\b~u'], ' ', $text);
            if ($rest !== $text && count(self::words($rest)) >= 2) {
                $text = $rest;
            }
        }
        // "what is a qaimə": an English question about one Azerbaijani word is English.
        if (self::smart() && preg_match('~^\s*(what is|what does|what are|whats)\b~iu', $text) && count(preg_grep('~[əƏğĞıİşŞçÇöÖüÜ]~u', preg_split('~\s+~u', $text))) === 1) {
            return 'en';
        }
        // "ЭлектроЩит-Баку ilə neçə sifariş var?": a Cyrillic name in a question written in Latin letters (two words or more
        // that begin with a small letter, as names do not) is read by its Latin words.
        if (self::smart() && preg_match('~\p{Cyrillic}~u', $text) && preg_match_all('~(?<![\pL\pN])[a-zəğıöüşç][a-zA-ZəğıöüşçƏĞİÖÜŞÇ]*(?![\pL\pN])~u', $text) >= 2) {
            $text = (string) preg_replace('~\S*\p{Cyrillic}\S*~u', ' ', $text);
        }
        if (preg_match('~\p{Cyrillic}~u', $text)) {
            return 'ru';
        }
        if (preg_match('~[əƏğĞıİşŞçÇöÖüÜ]~u', $text)) {
            return 'az';
        }
        // "bəs Enterprise firewall appliance-dan?", "W0226-ya": an Azerbaijani word or ending around foreign names.
        if (self::smart() && (preg_match('~^\s*(?:bes|bəs|beş)\s~iu', $text) || preg_match('~[\pL\pN]-(?:dan|den|da|de|nin|nun|ya|ye|ni|nu|daki|deki)(?![\pL-])~u', $text))) {
            return 'az';
        }
        // Latin letters without the Azerbaijani ones: the character n-gram classifier, when it is sure.
        if (self::smart() && ($guess = AskLanguage::guess($text)) !== null) {
            return $guess;
        }
        $words = self::words($text);
        $az = count(array_intersect($words, ['nece', 'nedir', 'harada', 'hardan', 'hansi', 'ucun', 'menim', 'mene', 'meni', 'salam', 'sifaris', 'tesdiq', 'teleb', 'sorgu', 'muqavile', 'techizatci', 'ehtiyat', 'anbar', 'yoxdur', 'lazimdir', 'edim', 'gozleyir', 'sagol', 'tesekkur', 'nece', 'necedir', 'faktura', 'odenis', 'ne', 'var', 'kim', 'niye']));
        $en = count(array_intersect($words, ['how', 'what', 'where', 'when', 'why', 'who', 'is', 'the', 'do', 'does', 'can', 'my', 'me', 'hello', 'hi', 'thanks', 'order', 'invoice', 'supplier', 'request', 'contract', 'many', 'status', 'approve', 'waiting', 'to', 'of', 'for', 'and']));
        if (self::smart()) {
            // Azerbaijani typed without its letters: more everyday words, and endings English words do not have.
            $az += count(array_intersect($words, ['yeni', 'isteyirem', 'yaratmaq', 'etmek', 'olar', 'olarmi', 'bilerem', 'gonderim', 'deyisim', 'yaradim', 'legv', 'muqayise', 'teklif', 'teklifi', 'sened', 'qeyd', 'elave', 'harda', 'hara', 'gore', 'uzre', 'sagolun', 'nasil', 'bu', 'bir', 'ile', 've', 'hele', 'helelik', 'yaxsi', 'ela']));
            $az += count(preg_grep('~^[a-z]{2,}(maq|mek|yem|yim|irem|eyim|ayim|esen|asan|lari|leri|larin|lerin|siniz|sunuz|lik|liq)$~', $words));
        }
        if ($az !== $en) {
            return $az > $en ? 'az' : 'en';
        }

        return in_array($fallback, self::LANGS, true) ? $fallback : 'en';
    }

    /** The language of this person's last answer in the open conversation (since()), if any. */
    private function conversationLanguage(User $user): ?string
    {
        $last = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', self::since())->latest('id')->first();
        $lang = $last?->answer['lang'] ?? null;

        return in_array($lang, self::LANGS, true) ? $lang : null;
    }

    /** Whether the newer understanding is on (config services.assistant.smart, on by default). */
    public static function smart(): bool
    {
        return (bool) config('services.assistant.smart', true);
    }

    /**
     * The question as the helper reads it, and its language: Azerbaijani typed in Cyrillic and Russian typed in
     * Latin letters are put back into their own alphabet first.
     *
     * @return array{0:string,1:string}
     */
    public function understand(string $question, string $fallback = 'en'): array
    {
        if (self::smart()) {
            if (($az = AskLexicon::fromAzerbaijaniCyrillic($question)) !== null) {
                return [$az, 'az'];
            }
            if (($ru = AskLexicon::fromWrongLayout($question)) !== null) {
                return [$ru, 'ru'];
            }
            if (($ru = AskLexicon::fromRussianLatin(self::fold($question), $question)) !== null) {
                return [$ru, 'ru'];
            }
            // Turkish is not one of the three languages; it is read as Azerbaijani, its closest one, and answered in it.
            if (($tr = AskLexicon::fromTurkish($question)) !== null) {
                $this->turkish = true;

                return [$tr, 'az'];
            }
        }

        return [$question, $this->language($question, $fallback)];
    }

    /** A sentence of the application in the language of the answer (for the parts of Ask outside this class). */
    public function phrase(string $text, string $lang, array $values = []): string
    {
        return $this->say($text, $lang, $values);
    }

    /** A sentence of the application in the language of the answer, with values put in. */
    private function say(string $text, string $lang, array $values = []): string
    {
        return strtr($lang === 'en' ? $text : Translator::text($text, $lang), $values);
    }

    /* ---------- what it knows ---------- */

    /**
     * Everything this person may read in the handbook, as small topics.
     *
     * @return array<string, array{kind:string,title:string,body:string,data:array}>
     */
    private function topics(User $user): array
    {
        $book = $this->book($user);
        $topics = [];
        foreach ($book['processes'] as $p) {
            $topics['process:'.$p['id']] = ['kind' => 'process', 'title' => $p['name'], 'body' => $p['sum'].' '.implode(' ', array_column($p['steps'], 'text')).' '.implode(' ', $p['notes']), 'data' => $p];
            // Every step is a topic of its own: "how do I record a receipt" is answered by that step, not by the whole chain.
            foreach ($p['steps'] as $i => $step) {
                $topics['step:'.$p['id'].':'.$i] = ['kind' => 'step', 'title' => $step['text'], 'body' => $p['name'], 'data' => ['proc' => $p, 'i' => $i]];
            }
            foreach ($p['notes'] as $i => $note) {
                $topics['tip:'.$p['id'].':'.$i] = ['kind' => 'tip', 'title' => $note, 'body' => $p['name'], 'data' => ['proc' => $p, 'text' => $note]];
            }
        }
        foreach ($book['pages'] as $p) {
            $topics['page:'.$p['id']] = ['kind' => 'page', 'title' => $p['label'] === $p['name'] ? $p['name'] : $p['label'].' '.$p['name'], 'body' => $p['what'].' '.implode(' ', $p['can']).' '.$p['tip'], 'data' => $p];
            // Each thing a page lets you do is a topic too: "add a product" is one line of the Products page.
            foreach ($p['can'] as $i => $can) {
                $topics['can:'.$p['id'].':'.$i] = ['kind' => 'can', 'title' => $can, 'body' => $p['name'], 'data' => ['page' => $p, 'text' => $can]];
            }
        }
        foreach ($book['faq'] as $i => $f) {
            $topics['faq:'.$i] = ['kind' => 'faq', 'title' => $f['q'], 'body' => $f['a'], 'data' => $f];
        }
        foreach ($book['statuses'] as $group) {
            foreach ($group['rows'] as $row) {
                $topics['status:'.$group['name'].':'.$row[0]] = ['kind' => 'status', 'title' => $row[0].' '.$group['name'], 'body' => $row[1].' status', 'data' => ['record' => $group['name'], 'status' => $row[0], 'means' => $row[1], 'rows' => $group['rows']]];
            }
        }
        foreach ($book['glossary'] as $g) {
            $topics['term:'.$g[0]] = ['kind' => 'term', 'title' => $g[0], 'body' => $g[1], 'data' => ['term' => $g[0], 'means' => $g[1]]];
        }
        $topics['reminders'] = ['kind' => 'reminders', 'title' => 'Reminders', 'body' => 'Reminder who is reminded when '.implode(' ', array_map(fn ($r) => $r[0].' '.$r[1].' '.$r[2], $book['reminders'])), 'data' => ['rows' => $book['reminders']]];

        return $topics;
    }

    /**
     * What a topic is about, read from its English source text: the actions of its first sentence and the objects it names.
     * A step also carries the object of its process ("Choose Submit for approval" is about a requisition).
     *
     * @return array{a: array<int,string>, o: array<int,string>}
     */
    private static function topicFrame(array $t): array
    {
        $d = $t['data'];
        $proc = $d['proc']['id'] ?? ($t['kind'] === 'process' ? $d['id'] : null);
        [$text, $context] = match ($t['kind']) {
            'process' => [$d['name'], ''],
            'step' => [$d['proc']['steps'][$d['i']]['text'], ''],
            'tip', 'can' => [$d['text'], $t['kind'] === 'can' ? $d['page']['label'].' '.$d['page']['name'] : ''],
            'page' => ['', $d['label'].' '.$d['name']],
            'faq' => [$d['q'], ''],
            'status' => ['', $d['record']],
            'term' => ['', $d['term']],
            default => ['', 'reminder'],
        };
        // The frame comes from the English text, so it is the same in every language and is worked out once per text
        // (not per id: "faq:3" is a different question for a buyer and for a supplier).
        $key = $t['kind'].'|'.$proc.'|'.$text.'|'.$context;
        if (isset(self::$frames[$key])) {
            return self::$frames[$key];
        }
        $f = AskLexicon::frame(self::fold($text), true);
        // "Open the invoice. Approve it for payment…": a first sentence without an action leaves it to the next one.
        if (! $f['a'] && $text !== '') {
            $f['a'] = AskLexicon::frame(self::fold($text))['a'];
        }
        // A whole process is what "how does it work" asks for.
        if ($t['kind'] === 'process') {
            $f['a'][] = 'explain';
        }
        $around = AskLexicon::frame(self::fold($context))['o'];
        $objects = array_merge($f['o'], $around);
        // What the topic is mainly about: its page, record or term, else its process, else what its text names first.
        $main = array_merge($around, array_slice(array_values(array_diff($f['o'], AskLexicon::ATTRIBUTES)), 0, 1));
        if ($proc && isset(AskLexicon::PROCESS_OBJECT[$proc])) {
            $objects[] = AskLexicon::PROCESS_OBJECT[$proc];
            $main[] = AskLexicon::PROCESS_OBJECT[$proc];
        }

        return self::$frames[$key] = ['a' => $f['a'], 'o' => array_values(array_unique($objects)), 'm' => $main];
    }

    /**
     * The topics this person may read, in one language, as plain text: for the semantic index (assistant:export-handbook).
     *
     * @return array<string, array{kind:string,title:string,show:string,body:string}>
     */
    public function documents(User $user, string $lang): array
    {
        // Handbook, chapter (a process or a page), section (the kind of piece) and piece (the id), with its source line.
        $out = [];
        foreach ($this->index($user, $lang)['docs'] as $id => $d) {
            $out[$id] = ['kind' => $d['kind'], 'title' => $d['title'], 'show' => $d['show'] ?? $d['title'], 'body' => $d['body'],
                'chapter' => $this->chapterOf($user, (string) $id, $lang, true) ?? '', 'source' => $this->source($user, (string) $id, $d, $lang)];
        }

        return $out;
    }

    private static array $books = [];

    /** This person's handbook (Handbook::for), built once per request. */
    private function book(User $user): array
    {
        return self::$books[$user->id.':'.$user->role] ??= Handbook::for($user);
    }

    /** The answer of one topic of this person's handbook, as the helper shows it; null when it is not theirs to read. */
    public function topicAnswer(User $user, string $id, string $lang): ?array
    {
        $doc = $this->index($user, $lang)['docs'][$id] ?? null;

        return $doc ? $this->compose($user, $id, $doc, $lang) : null;
    }

    /** The search index of one person's topics in one language. */
    private function index(User $user, string $lang): array
    {
        $key = $user->id.':'.$user->role.':'.$lang;
        if (isset(self::$index[$key])) {
            return self::$index[$key];
        }
        $tr = fn (string $s) => $lang === 'en' ? $s : Translator::text($s, $lang);
        $docs = [];
        foreach ($this->topics($user) as $id => $t) {
            $title = match ($t['kind']) {
                'process' => $tr($t['data']['name']),
                'step' => $tr($t['data']['proc']['steps'][$t['data']['i']]['text']),
                'tip', 'can' => $tr($t['data']['text']),
                'page' => $tr($t['data']['label']).' '.$tr($t['data']['name']),
                'faq' => $tr($t['data']['q']),
                'status' => $tr($t['data']['status']).' '.$tr($t['data']['record']),
                'term' => $tr($t['data']['term']),
                default => $tr($t['title']),
            };
            $body = match ($t['kind']) {
                'process' => $tr($t['data']['sum']).' '.implode(' ', array_map(fn ($s) => $tr($s['text']), $t['data']['steps'])).' '.implode(' ', array_map($tr, $t['data']['notes'])),
                'step', 'tip' => $tr($t['data']['proc']['name']),
                'can' => $tr($t['data']['page']['name']).' '.$tr($t['data']['page']['label']),
                'page' => $tr($t['data']['what']).' '.implode(' ', array_map($tr, $t['data']['can'])).' '.$tr($t['data']['tip']),
                'faq' => $tr($t['data']['a']),
                'status' => $tr($t['data']['means']).' '.$tr('Status'),
                'term' => $tr($t['data']['means']),
                default => implode(' ', array_map(fn ($r) => $tr($r[0]).' '.$tr($r[1]), $t['data']['rows'])).' '.$tr('Reminders'),
            };
            $show = match ($t['kind']) {
                'page' => $tr($t['data']['label']),
                'status' => $tr($t['data']['record']).' - '.$tr($t['data']['status']),
                'step', 'tip' => $tr($t['data']['proc']['name']),
                'can' => $tr($t['data']['page']['label']),
                default => $title,
            };
            $docs[$id] = ['kind' => $t['kind'], 'title' => $title, 'show' => $show, 'body' => $body, 'data' => $t['data'], 'frame' => self::smart() ? self::topicFrame($t) : ['a' => [], 'o' => []]];
        }
        foreach (AssistantNote::where('is_active', true)->get() as $note) {
            $use = in_array($lang, $note->langs(), true) ? $lang : null;
            if ($use) {
                $docs['note:'.$note->id] = ['kind' => 'note', 'title' => $note->{"question_$use"}.' '.$note->keywords, 'body' => $note->{"answer_$use"}, 'data' => ['q' => $note->{"question_$use"}, 'a' => $note->{"answer_$use"}]];
            }
        }
        $df = $xdf = $sdf = [];
        // The everyday questions written for each topic (resources/assistant/expansions): a field of their own, so the
        // handbook's own words still weigh most.
        $more = self::expansions($lang);
        // The text each page shows on screen (resources/assistant/screens.json): for the page, the things it lets you do
        // and the steps done on it.
        $screens = [];
        foreach (self::screens() as $page => $texts) {
            $screens[$page] = array_count_values(self::stems(implode(' . ', array_map($tr, $texts)), $lang));
        }
        foreach ($docs as $id => $d) {
            $titleStems = self::stems($d['title'], $lang);
            $tf = array_count_values(in_array($d['kind'], ['step', 'tip', 'can'], true) ? array_merge($titleStems, self::stems($d['body'], $lang)) : array_merge($titleStems, $titleStems, $titleStems, self::stems($d['body'], $lang)));
            $docs[$id]['tf'] = $tf;
            $docs[$id]['len'] = array_sum($tf);
            $docs[$id]['head'] = array_flip($titleStems);
            $xtf = array_count_values(self::stems(implode(' ', $more[$id] ?? []), $lang));
            $docs[$id]['xtf'] = $xtf;
            $docs[$id]['xlen'] = array_sum($xtf);
            $page = match ($d['kind']) {
                'page' => $d['data']['id'] ?? null,
                'can' => $d['data']['page']['id'] ?? null,
                'step' => $d['data']['proc']['steps'][$d['data']['i']]['page'] ?? null,
                default => null,
            };
            $docs[$id]['stf'] = $stf = $page !== null ? ($screens[$page] ?? []) : [];
            $docs[$id]['slen'] = array_sum($stf);
            // Each field counts its own words: the everyday questions and the screens must not change how rare a word of
            // the handbook is, or the handbook's own search would change with them.
            foreach ($tf as $stem => $n) {
                $df[$stem] = ($df[$stem] ?? 0) + 1;
            }
            foreach ($xtf as $stem => $n) {
                $xdf[$stem] = ($xdf[$stem] ?? 0) + 1;
            }
            foreach ($stf as $stem => $n) {
                $sdf[$stem] = ($sdf[$stem] ?? 0) + 1;
            }
        }
        $n = max(1, count($docs));
        $xs = array_filter(array_column($docs, 'xlen'));
        $ss = array_filter(array_column($docs, 'slen'));
        // The longer words of the handbook, by first letter, for spelling slips in long words.
        $vocab = [];
        foreach ($docs as $d) {
            foreach (self::words($d['title'].' '.$d['body']) as $w) {
                if (mb_strlen($w) >= 6 && ! preg_match('~\d~', $w)) {
                    $vocab[mb_substr($w, 0, 1)][$w] = true;
                }
            }
        }

        return self::$index[$key] = ['docs' => $docs, 'df' => $df, 'xdf' => $xdf, 'sdf' => $sdf, 'n' => $n, 'avg' => array_sum(array_column($docs, 'len')) / $n, 'xavg' => $xs ? array_sum($xs) / count($xs) : 1.0, 'savg' => $ss ? array_sum($ss) / count($ss) : 1.0, 'vocab' => $vocab];
    }

    private static array $expansions = [];

    private static ?array $screens = null;

    /** @return array<string, array<int, string>> The English text each handbook page shows on screen (assistant:screens). */
    public static function screens(): array
    {
        if ((float) config('services.ask_screens.weight', 0.0) <= 0.0) {
            return [];
        }

        return self::$screens ??= is_file($f = resource_path('assistant/screens.json')) ? (array) json_decode((string) file_get_contents($f), true) : [];
    }

    /**
     * Questions people might ask for each topic, in everyday words, by topic id (resources/assistant/expansions/<lang>.json).
     * Written from the handbook's meaning, never from test wordings. Empty when the weight is 0.
     *
     * @return array<string, array<int, string>>
     */
    public static function expansions(string $lang): array
    {
        if ((float) config('services.ask_expand.weight', 0.0) <= 0.0) {
            return [];
        }

        return self::$expansions[$lang] ??= is_file($f = resource_path('assistant/expansions/'.$lang.'.json')) ? (array) json_decode((string) file_get_contents($f), true) : [];
    }

    /**
     * The topics that fit a question best.
     *
     * @return array<int, array{id:string,score:float,cover:float}>
     */
    public function search(User $user, string $question, string $lang, bool $extra = false): array
    {
        $ix = $this->index($user, $lang);
        $stop = array_flip(array_merge(...array_values(self::STOP)));
        $smart = self::smart();
        // Each word of the question with the other words that mean the same here.
        $groups = [];
        foreach (self::words($question) as $w) {
            if (isset($stop[$w])) {
                continue;
            }
            $own = self::stem($w);
            // A slip of one letter ("invoce") still finds the word the handbook uses.
            if (! isset($ix['df'][$own]) && ! isset(self::ALSO[$w]) && preg_match('~^[a-z]{4,14}$~', $w)) {
                $own = $this->nearest($w, $ix['df']) ?? $own;
            }
            $also = self::stems(self::ALSO[$w] ?? '', $lang);
            if ($smart) {
                // The same action or object in the other languages: "publish" also finds "dərc edin" and "опубликуйте".
                [$ca, $co] = AskLexicon::canon($w);
                $also = array_merge($also, $ca ? AskLexicon::synonyms('a', $ca) : [], $co ? AskLexicon::synonyms('o', $co) : []);
            }
            $groups[$own] = array_values(array_unique(array_merge($groups[$own] ?? [], array_diff($also, [$own]))));
        }
        if (! $groups) {
            return [];
        }
        $qf = $smart ? AskLexicon::frame(self::fold($question), false, true) : ['a' => [], 'o' => []];
        if ($smart && str_contains($question, self::CARRIED)) {
            $qf['lead'] = AskLexicon::frame(self::fold(strstr($question, self::CARRIED, true)), false, true)['lead'];
        }
        if (preg_match('~ (what is|what does|what are|mean|means|meaning|nedir|ne demekdir|что такое|что значит|означает) ~u', self::plain($question))) {
            // "What does Awarded mean?" asks for a meaning: the word "awarded" is not the action of awarding.
            $qf['a'] = [];
        }
        $acting = self::acting($question);
        $folded = self::plain($question);
        $bias = ['process' => 1.0, 'step' => 0.95, 'tip' => 0.9, 'can' => 0.85, 'page' => 1.0, 'faq' => 1.1, 'status' => 0.75, 'term' => 0.9, 'reminders' => 1.0, 'note' => 1.35];
        if ($acting) {
            // Somebody who wants to do something needs the step, not a description of a page.
            $bias = ['process' => 1.2, 'step' => 1.6, 'tip' => 1.3, 'can' => 1.15, 'page' => 0.6, 'faq' => 1.1, 'status' => 0.3, 'term' => 0.4, 'reminders' => 0.8, 'note' => 1.5];
        }
        if (preg_match('~ (work|works|working|overview|explain|isleyir|islemir|izah|работает|работают|объясни) ~u', $folded)) {
            // "How do approvals work?" asks for the whole process, not one step of it.
            $bias['process'] = 1.9;
            $bias['step'] = $bias['can'] = 0.8;
        }
        if (preg_match('~ (what is|what does|what are|mean|means|status|statusu|nedir|ne demekdir|что такое|что значит|означает|статус) ~u', $folded)) {
            $bias['term'] = $bias['status'] = 1.4;
            $bias['step'] = $bias['tip'] = $bias['can'] = 0.7;
        }
        if (preg_match('~ (where|harada|hardan|hansi sehife|где|на какой странице) ~u', $folded) && ! $acting) {
            $bias['page'] = 1.35;
        }
        if ($smart && ! $acting && preg_match('~ (see|sees|seen|visible|view|mean|means|gor\w*|видят|видит|видно|значит|означает) ~u', $folded)) {
            // "Can suppliers see my draft RFQ?" names a status: what that status means is the answer, not the term.
            foreach ($ix['docs'] as $d) {
                if ($d['kind'] === 'status' && mb_strlen($w = trim(self::plain((string) ($lang === 'en' ? $d['data']['status'] : $this->say($d['data']['status'], $lang))))) >= 4 && str_contains($folded, ' '.$w.' ')) {
                    $bias['status'] = max($bias['status'], 1.6);
                    break;
                }
            }
        }
        // "заказ висит в черновике, что дальше?", "sifariş qaralamada qalıb, nə edim?": a record stuck in a status; the status
        // (with what is done next from it) is the answer.
        if ($smart && preg_match('~ (what next|whats next|now what|what do i do|what should i do|what to do|stuck|hangs?|hanging|sits|sitting|дальше|что делать|что с ним\w*|что с ней|висит|висят|завис\w*|застрял\w*|ne etmeli\w*|ne edim|ne edek|ilisib|ilişib|qalib|sonra ne) ~u', $folded)) {
            foreach ($ix['docs'] as $d) {
                if ($d['kind'] === 'status' && mb_strlen($w = trim(self::plain((string) ($lang === 'en' ? $d['data']['status'] : $this->say($d['data']['status'], $lang))))) >= 5 && preg_match('~ '.preg_quote($w, '~').'\w{0,3} ~u', $folded)
                    && preg_match('~ '.preg_quote(mb_substr(trim(self::plain((string) ($lang === 'en' ? $d['data']['record'] : $this->say($d['data']['record'], $lang)))), 0, 5), '~').'~u', $folded)) {
                    $bias['status'] = max($bias['status'], 1.8);
                    break;
                }
            }
        }
        $idf = fn (string $stem, string $field = 'df') => log(1 + ($ix['n'] - ($ix[$field][$stem] ?? 0) + 0.5) / (($ix[$field][$stem] ?? 0) + 0.5));
        // A word the handbook does not know counts half: it lowers the certainty without ruling an answer out.
        $weight = fn (string $own, array $also) => isset($ix['df'][$own]) ? $idf($own) : ($also ? max(array_map($idf, $also)) : $idf($own) * 0.5);
        // The everyday questions and the screen text rank only when asked for ($extra): see fromHandbook().
        $xw = $extra ? (float) config('services.ask_expand.weight', 0.0) : 0.0;
        $sw = $extra ? (float) config('services.ask_screens.weight', 0.0) : 0.0;
        $total = 0.0;
        foreach ($groups as $own => $also) {
            $total += $weight((string) $own, $also);
        }
        $found = [];
        foreach ($ix['docs'] as $id => $d) {
            $score = 0.0;
            $extra = 0.0;
            $cover = 0.0;
            $inTitle = 0;
            foreach ($groups as $own => $also) {
                $own = (string) $own;
                $main = false;
                foreach ([[[$own], 1.0], [$also, 0.8]] as [$stems, $w]) {
                    foreach ($stems as $stem) {
                        $tf = $d['tf'][$stem] ?? 0;
                        $xtf = $xw > 0 ? ($d['xtf'][$stem] ?? 0) : 0;
                        $stf = $sw > 0 ? ($d['stf'][$stem] ?? 0) : 0;
                        if ($stf) {
                            // Shown on the screen of the topic's page: a sign of the page, not of the topic, so it ranks only.
                            $extra += $sw * $w * $idf($stem, 'sdf') * ($stf * 2.2) / ($stf + 1.2 * (0.25 + 0.75 * $d['slen'] / max(1, $ix['savg'])));
                        }
                        if ($xtf) {
                            // Found in the everyday questions of the topic: it helps to rank the topics, but only the
                            // handbook's own words make Ask sure (cover, base).
                            $extra += $xw * $w * $idf($stem, 'xdf') * ($xtf * 2.2) / ($xtf + 1.2 * (0.25 + 0.75 * $d['xlen'] / max(1, $ix['xavg'])));
                        }
                        if (! $tf) {
                            continue;
                        }
                        $score += $w * $idf($stem) * ($tf * 2.2) / ($tf + 1.2 * (0.25 + 0.75 * $d['len'] / max(1, $ix['avg'])));
                        $inTitle += ! $main && isset($d['head'][$stem]) ? 1 : 0;
                        $main = true;
                    }
                }
                $cover += $main ? $weight($own, $also) : 0;
            }
            if ($score + $extra > 0) {
                // A title that says what was asked is the strongest sign.
                $head = max($inTitle / max(1, count($d['head'])), $inTitle / count($groups));
                $rank = in_array($d['kind'], ['step', 'tip', 'process'], true) ? (self::MAIN[$d['data']['proc']['id'] ?? $d['data']['id'] ?? ''] ?? 1.0) : 1.0;
                // Somebody who wants to do something is asking about their own part, not about what the other side does.
                if ($acting && $d['kind'] === 'step' && ! $d['data']['proc']['steps'][$d['data']['i']]['mine']) {
                    $rank *= 0.65;
                }
                // The action and the object of the question against those of the topic: "create" + "request" is the first
                // step of the request, not the award that also mentions a request.
                $df = $d['frame'] ?? ['a' => [], 'o' => []];
                $fa = $qf['a'] && $df['a'] && array_intersect($qf['a'], $df['a']);
                $fo = $qf['o'] && $df['o'] && array_intersect($qf['o'], $df['o']);
                // An object the topic is mainly about counts more than one it only mentions.
                $fm = $fo && array_intersect($qf['o'], $df['m'] ?? []);
                // A thing named in several words is what the question is about ("send an information request to
                // suppliers"): a topic that shares only the other thing (suppliers) and not that one is a weaker match.
                $lead = count($qf['o']) > 1 && $fo && ($qf['lead'] ?? null) !== null && ! in_array($qf['lead'], $df['o'], true);
                $frame = ($qf['a'] && $df['a'] ? ($fa ? 1.7 : 0.75) : 1.0) * ($qf['o'] && $df['o'] ? ($fo ? ($lead ? 0.8 : ($fm ? 1.6 : 1.1)) : 0.6) : 1.0);
                $k = $bias[$d['kind']] * $rank * (1 + 0.8 * $head) * $frame;
                $found[] = ['id' => $id, 'score' => ($score + $extra) * $k, 'base' => $score * $k, 'cover' => $total > 0 ? $cover / $total : 0.0, 'fa' => (bool) $fa, 'fo' => (bool) $fo];
            }
        }
        usort($found, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_slice($found, 0, 8);
    }

    /**
     * The handbook search again with the everyday questions (resources/assistant/expansions) and the screen text
     * (resources/assistant/screens.json) as fields of their own, for the topics offered when Ask is not sure. Measured on
     * holdout4-8: the right topic is among four offered three times as often, but the first of them is right too seldom
     * to answer with it.
     */
    private function expanded(User $user, string $question, string $lang): array
    {
        if ((float) config('services.ask_expand.weight', 0.0) <= 0.0 && (float) config('services.ask_screens.weight', 0.0) <= 0.0) {
            return [];
        }

        return $this->search($user, $question, $lang, true);
    }

    /**
     * The best topic and a close next one about the other thing of a confusable pair (AskLexicon::CONFUSABLE), from
     * another chapter, when the question names neither thing: both, as choices to ask back with.
     */
    private function confusable(string $question, array $best, array $hits, array $docs): ?array
    {
        $ratio = (float) config('services.ask_confusable.ratio', 0.0);
        if ($ratio <= 0.0 || ! isset($docs[$best['id']]) || ($best['score'] ?? 0.0) <= 0.0) {
            return null;
        }
        $next = collect($hits)->first(fn ($h) => $h['id'] !== $best['id'] && isset($docs[$h['id']]));
        if (! $next || $next['score'] < $ratio * $best['score']) {
            return null;
        }
        $chapter = fn (string $id) => implode(':', array_slice(explode(':', $id), 0, 2));
        if ($chapter((string) $best['id']) === $chapter((string) $next['id'])) {
            return null;
        }
        $pair = AskLexicon::confused($docs[$best['id']]['frame']['m'] ?? [], $docs[$next['id']]['frame']['m'] ?? []);
        if (! $pair || array_intersect($pair, AskLexicon::frame(self::fold($question), false, true)['o'] ?? [])) {
            return null;
        }

        return [['id' => $best['id'], 'p' => 0.0], ['id' => $next['id'], 'p' => 0.0]];
    }

    /** The known word one typing slip away: a letter missing, doubled, swapped or wrong. */
    private function nearest(string $word, array $known): ?string
    {
        $best = null;
        $n = strlen($word);
        $try = function (string $variant) use (&$best, $known) {
            $stem = self::stem($variant);
            if (isset($known[$stem]) && ($best === null || $known[$stem] > $known[$best])) {
                $best = $stem;
            }
        };
        for ($i = 0; $i <= $n; $i++) {
            if ($i < $n) {
                $try(substr($word, 0, $i).substr($word, $i + 1));
            }
            if ($i < $n - 1) {
                $try(substr($word, 0, $i).$word[$i + 1].$word[$i].substr($word, $i + 2));
            }
            foreach (range('a', 'z') as $c) {
                $try(substr($word, 0, $i).$c.substr($word, $i));
                if ($i < $n) {
                    $try(substr($word, 0, $i).$c.substr($word, $i + 1));
                }
            }
        }

        return $best;
    }

    /** Whether the person wants to do something: "how do I", "I want to", "create an RFQ". */
    public static function acting(string $question): bool
    {
        $q = self::plain($question);
        if (preg_match('~ (how|want|wanna|need|would like|can i|could i|may i|where do i|help me|let me|trying to|nece|ne cur|isteyirem|istiyirem|isterdim|lazimdir|ede bilerem|etmek olar|как|каким образом|хочу|хотел|нужно|надо|можно ли|помоги|мне нужно) ~u', $q)) {
            return true;
        }
        // A bare command: "create rfq", "new requisition", "yeni sorğu", "создать заказ".
        $first = self::words($question)[0] ?? '';

        return in_array(self::stem($first), ['creat', 'new', 'add', 'make', 'send', 'submi', 'appro', 'cance', 'invit', 'award', 'recei', 'issue', 'open', 'close', 'uploa', 'expor', 'impor', 'pay', 'rejec', 'delet', 'edit', 'chang', 'recor', 'compa', 'yeni', 'yarat', 'yarad', 'gonde', 'tesdi', 'legv', 'devet', 'elave', 'созда', 'новый', 'новая', 'добав', 'отпра', 'утвер', 'отмен', 'пригл', 'загру'], true);
    }

    /* ---------- answers ---------- */

    /** A blank answer. */
    private function blank(string $lang, string $kind, string $title = ''): array
    {
        return ['lang' => $lang, 'kind' => $kind, 'topic' => null, 'confident' => true, 'title' => $title, 'text' => [], 'steps' => [], 'points' => [], 'links' => [], 'more' => []];
    }

    /** Answer a question for one person, and remember the exchange. */
    public function ask(User $user, string $question, ?string $path = null): AssistantMessage
    {
        $question = trim((string) preg_replace('~\s+~u', ' ', $question));
        if (mb_strlen($question) < 2) {
            throw new BusinessRule('Type a question first.');
        }
        $question = mb_substr($question, 0, 500);
        $answer = $this->answer($user, $question, true, $path);

        return AssistantMessage::create(['user_id' => $user->id, 'question' => $question, 'lang' => $answer['lang'], 'kind' => $answer['kind'], 'topic' => $answer['topic'], 'confident' => $answer['confident'], 'answer' => $answer]);
    }

    /** Whether a message is nothing but (part of) the name of a supplier: "Kür Tikinti", "Atlas Elektrik Sistemləri MMC". */
    private static function onlyNames(string $question): bool
    {
        $words = self::words($question);
        if (! $words || count($words) > 5) {
            return false;
        }
        static $names = null;
        $names ??= array_flip(array_merge(...array_map(fn ($n) => self::words((string) $n), \App\Models\Supplier::query()->pluck('name')->all() ?: [''])));

        return ! array_diff($words, array_keys($names));
    }

    /** The start of the open conversation: services.assistant.context_minutes (default 60) before now. */
    private static function since(): \Carbon\CarbonInterface
    {
        return \App\Support\UserTime::now()->subMinutes(max(1, (int) config('services.assistant.context_minutes', 60)));
    }

    /**
     * The answer itself, without saving anything. $useModel false keeps it on the built-in helper only
     * (no language-model call, so no outside HTTP) - used by the Inspector leak probe.
     */
    /**
     * The page of the application behind an address, as this person knows it: its handbook id, its name in $lang and
     * the address itself. Null when the address is no page of the application; id and name are null for a page the
     * handbook of this role does not describe.
     */
    public function pageAt(User $user, ?string $path, string $lang): ?array
    {
        $path = '/'.ltrim((string) (parse_url(mb_substr((string) $path, 0, 300), PHP_URL_PATH) ?: ''), '/');
        if ($path === '/') {
            return null;
        }
        try {
            $name = app('router')->getRoutes()->match(\Illuminate\Http\Request::create($path, 'GET'))->getName();
        } catch (\Throwable) {
            return null;
        }
        if (! $name) {
            return null;
        }
        $mine = [];
        foreach (\App\Support\Handbook::for($user)['pages'] as $p) {
            $mine[$p['id']] = $p['name'];
        }
        $routes = [];
        foreach (\App\Support\HandbookContent::PAGES as $p) {
            $routes[$p['route']] ??= $p['id'];
        }
        // A record page is described by its list: orders.show by orders.index.
        foreach ([$name, preg_replace('~\.[a-z_]+$~', '.index', $name), explode('.', $name)[0].'.index', explode('.', $name)[0]] as $try) {
            if (isset($routes[$try], $mine[$routes[$try]])) {
                $id = $routes[$try];

                return ['id' => $id, 'name' => $lang === 'en' ? $mine[$id] : \App\Support\Translator::text($mine[$id], $lang), 'path' => $path];
            }
        }

        return ['id' => null, 'name' => null, 'path' => $path];
    }

    /**
     * The address the person is on: the one the chat sent, else the page its request came from when that page is of
     * this application (a chat left open across an update still sends no address).
     */
    public static function pathOf(string $sent, string $referer, string $host): ?string
    {
        if (trim($sent) !== '') {
            return $sent;
        }
        $path = $referer !== '' && parse_url($referer, PHP_URL_HOST) === $host ? (string) parse_url($referer, PHP_URL_PATH) : '';

        return $path !== '' ? $path : null;
    }

    /** $path: the address of the page the person is looking at while asking, when the chat knows it. */
    public function answer(User $user, string $question, bool $useModel = true, ?string $path = null): array
    {
        // "Today" and every day count follow the zone of the person asking.
        \App\Support\UserTime::adopt($user);
        $this->turkish = false;
        // An unclear message ("ok", "ve?") is in the language of the conversation, else of the interface.
        $talking = $this->conversationLanguage($user);
        [$read, $lang] = $this->understand($question, $talking ?? (string) ($user->locale ?: 'en'));
        // "Kür Tikinti" in an English conversation: a name alone is written in its own language, not the person's.
        if ($talking && $talking !== $lang && self::onlyNames($question)) {
            $lang = $talking;
        }
        $this->asking = $question;

        // Random typing, an empty message and what the error database says must not be answered: its own prepared
        // answer at once, before a language model or the handbook search sees it.
        if (self::smart() && ($guarded = $this->guarded($user, $question, $lang))) {
            return $guarded;
        }
        // With a language model connected the conversation is free; without one, or when it fails, the built-in helper answers.
        $model = $useModel ? app(AskModel::class) : null;
        if ($model) {
            $answer = $model->answer($user, $question, $lang, $this, $this->pageAt($user, $path, $lang));
            if ($answer) {
                return $answer;
            }
        }
        $answer = $this->local($user, $read, $lang);
        if (self::smart()) {
            $answer = $this->notYet($question, $lang, $answer);
        }
        // The same line said twice by two parts of the helper ("Status: Issued." from the record and from its stage) is said once.
        if (isset($answer['text']) && is_array($answer['text'])) {
            $answer['text'] = array_values(array_unique($answer['text'], SORT_REGULAR));
        }
        if ($this->turkish && $lang === 'az') {
            $answer['note'] = 'Türk dilində yazdığınızı gördüm. Mən Azərbaycan, ingilis və rus dillərində cavab verirəm, ona görə cavab Azərbaycan dilindədir.';
        }
        if ($model && $model->failed) {
            // Say so, instead of letting a prepared answer pass for the model's.
            $answer['note'] = $this->say('The language model is busy right now, so this answer comes from the built-in helper. Ask again in a moment.', $lang);
        }
        if (self::smart() && ! isset($answer['saying']) && $answer['kind'] !== 'talk') {
            $answer = $this->breather($user, $answer, $question);
        }

        return $answer;
    }

    /** What a "which … most / second" question can rank by, and the words that name it in a question or in an answer's title. */
    private const RANKED_BY = [
        'City' => 'city|cities|town|towns|seher\w*|город\w*|gorod\w*',
        'Department' => 'department\w*|dept|sobe\w*|отдел\w*|departament\w*|подразделен\w*',
        'Month' => 'month|months|ay|ayi|ayda|aylar\w*|месяц\w*|mesyac\w*',
        'Cost centre' => 'cost cent\w*|xerc merkez\w*|центр\w* (?:затрат|расход)\w*',
        'Contract' => 'contract\w*|muqavile\w*|договор\w*|контракт\w*',
    ];

    /**
     * "Which city is second by spend?", "bu il hansı şöbə ən çox xərcləyib?", "which contract has the most money left?": a
     * ranking by something the answer is not ranked by would answer another question with a real-looking figure. Then it
     * says so instead (a wrong answer is worse than none).
     */
    private function notYet(string $question, string $lang, array $answer): array
    {
        if (! in_array($answer['kind'] ?? '', ['data', 'rank', 'count', 'list'], true)) {
            return $answer;
        }
        $q = self::plain($question);
        $which = '(?:which|what|hansi\w*|какой|какая|какое|какие|каком|какого|какому|kakoy|kakaya)';
        // Most, first, second: a ranking of the whole group. "The biggest invoice" is one record, which the answer names.
        $most = '~ (?:most|highest|top|first|second|third|fourth|least|lowest|2nd|3rd|en cox|en az|en yuksek|birinci|ikinci|ucuncu|dorduncu|больше всего|меньше всего|сам\w+ дорог\w*|наибольш\w*|наименьш\w*|втор\w*|трет\w*|перв\w*|четв[её]рт\w*|лидир\w*|lider\w*) ~u';
        if (! preg_match($most, $q)) {
            return $answer;
        }
        $said = self::plain(($answer['title'] ?? '').' '.implode(' ', (array) ($answer['table']['head'] ?? [])));
        foreach (self::RANKED_BY as $label => $re) {
            $asked = preg_match('~ '.$which.' (?:\S+ ){0,2}?(?:'.$re.') ~u', $q) || preg_match('~ (?:'.$re.') (?:\S+ )?hansi\w* ~u', $q)
                || preg_match('~ (?:по|po) (?:'.$re.') ~u', $q);
            // "which contract has the most money left": by what is still free under its ceiling.
            $left = $label === 'Contract' && preg_match('~ (?:left|remaining|free|unused|qalib|qalan|qalir|bos|осталось|остаток\w*|свобод\w*|неиспольз\w*) ~u', $q);
            if (! $asked || ($label === 'Contract' && ! $left)) {
                continue;
            }
            // A ranking by city keeps the first city for a follow-up ("how many went there?"), whatever its title says.
            $byCity = $label === 'City' && (isset($answer['ctx']['top_city']) || isset($answer['top_city']));
            if ((preg_match('~ (?:'.$re.') ~u', ' '.$said.' ') || $byCity) && ! $left) {
                return $answer;
            }
            if ($left && str_contains((string) ($answer['topic'] ?? ''), 'contract') && preg_match('~ (?:left|free|bos|qalib|qalan|qalir|qaliq|осталось|остаток\w*|свобод\w*) ~u', ' '.self::plain(($answer['title'] ?? '').' '.implode(' ', array_filter((array) ($answer['text'] ?? []), 'is_string'))).' ')) {
                return $answer;
            }
            $a = $this->blank($lang, 'limit', $this->say('I cannot work that out yet', $lang));
            $a['topic'] = $a['intent'] = 'limit:not_yet';
            $a['text'][] = $left
                ? $this->say('I cannot yet rank contracts by the money still free under their ceiling, so I give no figure rather than one for another question.', $lang)
                : $this->say('I cannot yet rank or group by :what, so I give no figure rather than one for another question.', $lang, [':what' => mb_strtolower($this->say($label, $lang))]);
            $a['text'][] = $this->say('What I can show: totals for a period, suppliers and categories ranked by spend, and the figures of one record.', $lang);
            $a['more'] = array_values(array_filter([$answer['title'] ?? null]));

            return $a;
        }

        return $answer;
    }

    /**
     * After a long session (12 questions or more, the first at least 45 minutes ago) a short break is suggested once in
     * two hours, with a saying that suits the moment. Below the answer, never instead of it.
     */
    private function breather(User $user, array $answer, string $question): array
    {
        $key = 'ask-breather:'.$user->id;
        if (Cache::has($key)) {
            return $answer;
        }
        $recent = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', \App\Support\UserTime::now()->subMinutes(90))->orderBy('id')->pluck('created_at');
        if ($recent->count() < 12 || \App\Support\UserTime::read($recent->first())->gt(\App\Support\UserTime::now()->subMinutes(45))) {
            return $answer;
        }
        $lead = $this->say('You have been at it for a while. Maybe a short break?', $answer['lang']);
        if ($saying = Sayings::pick($user, $answer['lang'], 'long_session', $question, $lead)) {
            $answer['saying'] = $saying;
            Cache::put($key, true, \App\Support\UserTime::now()->addHours(2));
        }

        return $answer;
    }

    /** The built-in helper: prepared answers from the records and the handbook, no model involved. */
    /** The question of the last answer when it was a how-to (a step, an FAQ, a page): the thing a follow-up goes on about. */
    private function previousHowTo(User $user): ?string
    {
        $m = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', self::since())->latest('id')->first();

        return $m && in_array($m->kind, ['step', 'faq', 'can', 'process', 'tip', 'page'], true) ? (string) $m->question : null;
    }

    /** Words of each kind of record, to tell which "Draft" or "Cancelled" is meant. */
    private const STATUS_KINDS = [
        'Purchase order' => 'purchase orders?|orders?|po|sifaris\w*|zakaz\w*|заказ\w* на закупку|заказ(?!\w* маркет)\w*',
        'Invoice' => 'invoices?|faktur\w*|qaime\w*|hesab faktur\w*|сч[её]т\w*|инвойс\w*|invoys\w*|schet\w*',
        'Request for quotation' => 'rfqs?|requests? for quotation|requests?|sorgu\w*|tender\w*|запрос\w*|тендер\w*',
        'Quotation' => 'quotes?|quotations?|offers?|bids?|teklif\w*|предложени\w*|котировк\w*',
        'Requisition' => 'requisitions?|teleb\w*|заявк\w*|zayavk\w*',
        'Contract' => 'contracts?|muqavile\w*|dogovor\w*|договор\w*|контракт\w*',
        'Supplier' => 'suppliers?|vendors?|techizatci\w*|поставщик\w*|postavs\w*',
        'Marketplace order' => 'marketplace|market|bazar\w*|маркет\w*|магазин\w*|shop|magaza\w*',
        'Payment run' => 'payment runs?|odenis paket\w*|odenis dovr\w*|пакет\w* платеж\w*|платежн\w*',
        'Field assessment' => 'field assessments?|assessments?|site visits?|qiymetlendirm\w*|deyerlendirm\w*|оценк\w*|выездн\w*',
    ];

    /** The meaning of a status the question names, for the kind of record it names (or each kind that has it). */
    private function statusMeaning(User $user, string $question, string $lang): ?array
    {
        $q = ' '.trim(self::plain($question)).' ';
        $asks = preg_match('~ (?:mean|means|meaning|stand for|what is|what s|whats|what are|ne demekdir|ne demekdi|ne demek|menasi|nedir|nədir|ne ifade edir|что значит|что означает|что обозначает|что такое|означает|значит|смысл) ~u', $q);
        if (! $asks || count(self::words($question)) > 14
            || preg_match('~ (?:total|sum|how many|how much|count|value|amount|average|nece|neçe|nece dene|meble\w*|cem\w*|сколько|сумм\w*|итого|средн\w*) ~u', $q)) {
            return null;
        }
        // "what is", "nedir", "что такое" alone also start questions about figures: then the status is quoted, called a status or the question is short.
        if (! preg_match('~ (?:mean|means|meaning|stand for|ne demekdir|ne demekdi|ne demek|menasi|ne ifade edir|что значит|что означает|что обозначает|означает|значит|смысл) ~u', $q)
            && ! preg_match('~["“«„\'‘]~u', $question) && ! preg_match('~ (?:status\w*|статус\w*|state|veziyyet\w*) ~u', $q) && count(self::words($question)) > 6) {
            return null;
        }
        $docs = $this->documents($user, $lang);
        $found = [];
        foreach ($docs as $id => $d) {
            if (! str_starts_with((string) $id, 'status:')) {
                continue;
            }
            [, $kind, $status] = explode(':', (string) $id, 3);
            $shown = explode(' - ', (string) ($d['show'] ?? ''), 2);
            foreach (array_unique([trim(self::plain($status)), trim(self::plain((string) ($shown[1] ?? '')))]) as $form) {
                // A status of one short word ("Open", "Paid") only beside the word "status" or in quotes.
                if (mb_strlen($form) < 4 || ! preg_match('~ '.preg_quote($form, '~').'\w{0,3} ~u', $q)) {
                    continue;
                }
                $found[$id] = ['kind' => $kind, 'form' => $form, 'id' => $id];
                break;
            }
        }
        if (! $found) {
            return null;
        }
        // The longest status named ("Approved for payment" over "Approved"), then the kind of record named.
        $len = max(array_map(fn ($f) => mb_strlen($f['form']), $found));
        $found = array_filter($found, fn ($f) => mb_strlen($f['form']) === $len);
        $quoted = (bool) preg_match('~["“«„\'‘]~u', $question);
        $named = array_filter($found, fn ($f) => isset(self::STATUS_KINDS[$f['kind']]) && preg_match('~ (?:'.self::STATUS_KINDS[$f['kind']].') ~u', $q));
        if ($named) {
            $found = $named;
        } elseif (! $quoted && ! preg_match('~ (?:status\w*|статус\w*|state|veziyyet\w*) ~u', $q)) {
            // A word that is also an ordinary word ("closed", "open", "ready") is a status only when it is called one.
            return null;
        }
        // A word that is also a column on a page named as a column stays with the columns.
        if (preg_match('~ (?:column|columns|sutun\w*|столб\w*|колонк\w*|графа|графе) ~u', $q)) {
            return null;
        }
        $found = array_values($found);
        $first = $this->topicAnswer($user, $found[0]['id'], $lang);
        if (! $first) {
            return null;
        }
        if (count($found) > 1) {
            $first['text'] = [];
            $first['points'] = [];
            foreach (array_slice($found, 0, 5) as $f) {
                $one = $this->topicAnswer($user, $f['id'], $lang);
                if ($one) {
                    $first['points'][] = $one['title'].': '.implode(' ', (array) $one['text']);
                }
            }
            $first['text'][] = $this->say('This status means something different for each kind of record:', $lang);
        }
        $first['route'] = 'status';

        return $first;
    }

    /** The page the question names by its title, when it asks what the page is for or shows (not a column on it, not a figure). */
    private function pageMeaning(User $user, string $question, string $lang): ?array
    {
        $q = ' '.trim(self::plain($question)).' ';
        if (count(self::words($question)) > 12
            || ! preg_match('~ (?:page|screen|sehife\w*|ekran\w*|bolme\w*|страниц\w*|экран\w*|раздел\w*) ~u', $q)
            || ! preg_match('~ (?:mean|means|meaning|purpose|used for|what is on|whats on|what s on|what is|what s|what are|does .{1,40} (?:show|do)|is .{1,40} for|ne gosterir|neyi gosterir|ne demekdir|nedir|ne var|ne ucundur|ne ucun\w*|neye lazim\w*|niye lazim\w*|что показывает|что значит|что означает|что обозначает|для чего|зачем|что на|что есть|что это|что такое|что там|что можно) ~u', $q)
            || preg_match('~ (?:column|columns|sutun\w*|столб\w*|колонк\w*|графа|графе|how many|how much|count|total|nece|neçə|сколько|итого) ~u', $q)) {
            return null;
        }
        $best = null;
        $len = 0;
        foreach ($this->documents($user, $lang) as $id => $d) {
            if ($d['kind'] !== 'page') {
                continue;
            }
            foreach (array_unique([trim(self::plain((string) $d['show'])), trim(self::plain((string) ($d['data']['label'] ?? '')))]) as $form) {
                if (mb_strlen($form) >= 4 && mb_strlen($form) > $len && preg_match('~ '.preg_quote($form, '~').'\w{0,4} ~u', $q)) {
                    [$best, $len] = [$id, mb_strlen($form)];
                }
            }
        }

        return $best ? $this->topicAnswer($user, (string) $best, $lang) : null;
    }

    public function local(User $user, string $question, string $lang): array
    {
        \App\Support\UserTime::adopt($user);
        $this->taskHint = null;
        if (self::smart() && ($guarded = $this->guarded($user, $question, $lang))) {
            return $guarded;
        }
        // A letter held down ("lateeee", "приветтт") is one letter.
        if (self::smart()) {
            $question = (string) preg_replace('~(\pL)\1{2,}~u', '$1', $question);
        }
        // "W0195" with the kind of document beside it: the whole number, so every answer below finds the record.
        if (self::smart()) {
            $question = AskFields::expand($user, $question);
            // "PO-2026-W0219-u", "INV-…-nin", "RFQ-…-dən": an Azerbaijani case ending after a number is not part of it.
            $question = (string) preg_replace('~\b([A-Za-z]{2,4}-[A-Za-z0-9-]*\d)-(?:u|ü|i|ı|a|ə|e|nu|nü|ni|nı|ya|yə|ye|da|də|de|dan|dən|den|un|ün|in|ın|nun|nün|nin|nın|na|nə|ne|la|lə|le)\b~u', '$1', $question);
        }
        $this->asking = $question;
        // Live records first: figures, lists and comparisons the person is allowed to see.
        $before = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', self::since())->latest('id')->first()?->answer['ctx'] ?? null;
        // "bəs bunu kim təsdiqləyib?", "а когда должны привезти?", "who is its supplier?": a short follow-up asks a field of the
        // record the conversation is about. The record of the last answer is tried first, before any rule reads the words alone.
        if (self::smart() && ($context = $this->contextFirst($user, $question, $lang))) {
            return $context;
        }
        // "what does the Matched status on an invoice mean?", "«Fakturalanıb» statusu nə deməkdir?", "что значит «Готов» у заказа
        // маркетплейса?": the meaning of that status, of the kind of record named, before a column of the same word.
        if (self::smart() && ! preg_match('~\b[A-Za-z]{2,4}-[A-Za-z0-9-]*\d~', $question) && ($status = $this->statusMeaning($user, $question, $lang))) {
            return $status;
        }
        // "what does the RFQ monitoring page show?", "«Xərc təhlili» səhifəsi nə üçündür?": that page, before a column called "Page".
        if (self::smart() && ! preg_match('~\b[A-Za-z]{2,4}-[A-Za-z0-9-]*\d~', $question) && ($page = $this->pageMeaning($user, $question, $lang))) {
            return $page;
        }
        // "What does the Used column mean on contracts?": a table column of the site, as the views fill it (AskColumns).
        if (self::smart() && ! preg_match('~\b[A-Za-z]{2,4}-[A-Za-z0-9-]*\d~', $question) && ($column = app(AskColumns::class)->answer($user, $question, $lang, $before))) {
            return $column;
        }
        // A field of one record ("PO-… hara çatdırılır?", "who approved INV-…", the items of an order), as its page shows it
        // to this person (AskFields).
        if (self::smart() && ($fields = app(AskFields::class)->answer($user, $question, $lang))) {
            return $fields;
        }
        // "zakaz qaralamada qalıb, hansı düyməni basım?", "how do I bounce the bill back": a plain how-to the task map
        // reads as a step written for this person's role comes before the rules and figures its nouns would also fit.
        if (self::smart() && (preg_match('~ (?:how do (?:i|we)|how can (?:i|we)|(?:i|we) (?:want|need|d like) to (?!see |know |view |find out )|what do i click|which button|hansi duyme|duymeni|nece (?:edim|edek|olur|yazim|bildirim|baglayim|acim|salim|yollayim|gonderim|qoyum)|как (?:мне|нам|я)|куда нажать|какую кнопк|с чего начать|ne etmeli\w*|neyliyim|ne edim|ne edek|ne etmek lazimdir|что (?:мне |нам )?делать|what (?:do|should) (?:i|we) do|what (?:do|should) (?:i|we) (?:press|click|tap)|how (?:do|can) (?:i|we) get|where do (?:i|we) (?:put|write|record|enter|set|create|add|generate)|(?:harda|harada) (?:qeyd|yaz|yarad|gosterim|qurur|yeniley|daxil)\w*|haradan (?:bagla|ac|deyis)\w*|acmaq olur|olar mi|olarmi|mumkundur|где (?:мне )?(?:выставить|ответить|внести|создать|скачать|поменять|задать|настроить|сгенерировать)|откуда скачать|куда (?:их |это )?внести|как (?:убрать|заказать|отдат\w*|оформить|выбрать|ответить|задать|настроить|выгрузить|добавить|списать)|kak \w+t|gde knopka|где кнопка|where is the button|can the system|is it possible|nece (?:\w+ ){0,3}\w+(?:im|yim|um|yum)(?= +$)) ~u', ' '.self::plain($question).' ')
            // "I'd like an alert when…", "xəbərdarlıq almaq istəyirəm", "хочу получать предупреждение": a wish to do or set
            // something; a wish to see records ("хочу посмотреть заказы") stays with the figures.
            || (preg_match('~ (?:(?:i|we) d like an?|isteyirem|isteyirik|хочу|хотим) ~u', ' '.self::plain($question).' ')
                && ! preg_match('~ (?:see|view|show|list|look|check|gorm\w*|gorek|bax\w*|goster\w*|siyahi\w*|посмотр\w*|увидеть|видеть|показ\w*|список|узнать|знать|bilmek) ~u', ' '.self::plain($question).' ')))
            && ($task = app(AskTasks::class)->answer($user, $question, $lang, $this, $this->previousHowTo($user), true)) && ! empty($task['ctx']['taskRole'])) {
            // With the semantic service on, the task map is the ensemble's hint further on: only the rules and figures are passed by.
            $howTask = true;
        }
        if (($howTask ?? false) && ! AskSemantic::enabled()) {
            $task['route'] = 'lexical';
            $task['ctx']['task'] = true;
            $task['ctx']['conf'] = $this->features($question, 'lexical', ['id' => $task['topic'], 'score' => 1.2, 'cover' => 1.0, 'fa' => true, 'fo' => true], [], [], true, false);

            return config('services.assistant.limits') ? $this->limitAfter($user, $question, $lang, $task, $question) : $task;
        }
        // "and once the money has gone out?", "bəs bundan tender necə açım?": a short follow-up of a how-to step that names a
        // doing of its own takes the thing from the question before, before figures read its money or record words.
        // An amount in it ("məbləği 30 min manatdırsa…?") asks the rules about that amount, not another step.
        if (self::smart() && ! ($howTask ?? false) && count(self::words($question)) <= 8 && ! preg_match('~\d~', $question)
            && ! preg_match('~ (?:ne vaxt|when (?:is|will|does|do|are|can|should)|когда (?:будет|будут|можно|должн)|how many|how much|nece dene|ne qeder|сколько) ~u', ' '.self::plain($question).' ')
            && ($prevMsg = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', self::since())->latest('id')->first())
            && $prevMsg->kind === 'step'
            && ($task = app(AskTasks::class)->answer($user, $question, $lang, $this, (string) $prevMsg->question, false, true))
            && ($task['topic'] ?? null) !== $prevMsg->topic && str_starts_with((string) ($task['topic'] ?? ''), 'step:')) {
            $task['route'] = 'lexical';
            $task['ctx']['task'] = true;
            $task['ctx']['conf'] = $this->features($question, 'lexical', ['id' => $task['topic'], 'score' => 1.2, 'cover' => 1.0, 'fa' => true, 'fo' => true], [], [], true, false);

            return config('services.assistant.limits') ? $this->limitAfter($user, $question, $lang, $task, $question) : $task;
        }
        // "а когда деньги уже ушли?" right after a how-to step: the step of that process, before the money words read as spend.
        if (self::smart() && self::thread() && ! ($howTask ?? false) && is_array($before) && (isset($before['proc']) || ! empty($before['task']))
            && ($next = $this->fromThread($user, $question, $lang)) && $next['kind'] === 'step') {
            return config('services.assistant.limits') ? $this->limitAfter($user, $question, $lang, $next, $question) : $next;
        }
        // The rules in force with their numbers: which approvals a document needs from which amount, when reminders go
        // out (AskRules). The process of the conversation says which document "this" is.
        if (self::smart() && ! ($howTask ?? false) && ($rules = app(AskRules::class)->answer($user, $question, $lang, $before))) {
            return $rules;
        }
        // Exact figures, read on the words as typed ("neçə dənə", "ne qeder"), before anything rewrites them (AskStats).
        if (self::smart() && ! ($howTask ?? false) && ($stats = app(AskStats::class)->answer($user, $question, $lang, is_array($before) ? $before : null))) {
            $limits = (bool) config('services.assistant.limits');
            // A limit of the role stands; "not in the handbook" does not, when the records hold the figure.
            if ($limits && ($limit = $this->limitBefore($user, $question, $lang)) && ($limit['topic'] ?? '') !== 'limit:not_in_handbook') {
                return $limit;
            }

            return $limits ? $this->limitAfter($user, $question, $lang, $stats, $question) : $stats;
        }
        // The spend or budget of a category named in any language ("а на логистику?"), before a site word takes its name's place.
        if (self::smart() && ($category = app(AskData::class)->categoryFigures($user, $question, $lang, is_array($before) ? $before : null))) {
            return $category;
        }
        if (self::smart() && ($ref = app(AskReference::class)->answer($user, $question, $lang, is_array($before) ? $before : null))) {
            // A question about the Azerbaijani language itself: the reference books answer it, with book and page.
            // A word the dictionary does not have but the handbook does ("Award sözü nə deməkdir?") is the handbook's.
            $asked = (string) ($ref['ctx']['ref_word'] ?? '');
            $handbook = ! $ref['confident'] && $asked !== '' && str_starts_with((string) $ref['topic'], 'ref:define')
                && (isset($this->index($user, $lang)['df'][self::stem(self::fold($asked))]) || isset($this->index($user, 'en')['df'][self::stem(self::fold($asked))]));
            if (! $handbook) {
                return $ref;
            }
            $question = $asked.' '.($lang === 'az' ? 'nə deməkdir' : ($lang === 'ru' ? 'что значит' : 'what does it mean'));
        }
        if (self::smart() && $lang === 'az') {
            // Spoken forms ("nətər", "tədarükçü") become the words of the handbook, and a proverb around the question is set aside.
            $question = AskLexicon::variants($question);
            $question = $this->withoutProverb($question);
        }
        // A word the site does not use, said with another word ("vendor", "tədarükçü", "инвойс", "on my plate"): the
        // site's own word, from the reviewed vocabulary (resources/assistant/vocabulary). Only words with one reading.
        $this->readAs = [];
        if (self::smart() && config('services.assistant.vocabulary')) {
            [$question, $this->readAs] = AskVocabulary::site($question, $lang);
        }
        if (self::smart() && ($early = $this->broken($user, $question, $lang) ?? $this->smallTalk($user, $question, $lang) ?? $this->presence($user, $question, $lang) ?? $this->whatElse($user, $question, $lang) ?? $this->outOfScope($user, $question, $lang))) {
            return $early;
        }
        // Part B Step 8: what must not be answered as asked, and why (AskLimits).
        $limits = self::smart() && (bool) config('services.assistant.limits');
        if ($limits && ($limit = $this->limitBefore($user, $question, $lang))) {
            return $limit;
        }
        // "mnei esidirsen", "menibasa dusursen": the same with the slips of chat put right.
        if (self::smart() && ($tidy = trim(AskTalk::tidy(self::plain($question)))) !== trim(self::plain($question)) && ($early = $this->presence($user, $tidy, $lang))) {
            return $early;
        }
        $own = $question;
        if (self::smart()) {
            $question = $this->correct($user, $question, $lang);
            // Exact figures: how many, how much in total, the average, the biggest, by status, in a period, the days to a date
            // of one record (AskStats). Also "and last month?" after such figures.
            if (self::smart() && ! ($howTask ?? false) && ($stats = app(AskStats::class)->answer($user, $question, $lang, is_array($before) ? $before : null))) {
                return $limits ? $this->limitAfter($user, $question, $lang, $stats, $own) : $stats;
            }
            if ($meaning = $this->unknownTerm($user, $question, $lang)) {
                return $meaning;
            }
        }

        // "CT-W00001 nömrəli müqavilə nə vaxt bitir?": a number of a record this person can see makes it a question about that record, not about figures.
        // Unless the figures are about that very record: "compare the quotes for RFQ-…" is answered by its quotes.
        if (self::smart() && ($rec = $this->record($user, $question, $lang)) && $rec['confident']) {
            $data = app(AskData::class)->answer($user, self::smart() ? $this->figureText($question) : $question, $lang, is_array($before) ? $before : null);
            if ($data && in_array($data['ctx']['tool'] ?? null, ['quotes', 'prices'], true)) {
                return $data;
            }
            // The fact the question asks for ("who won it?", "which contract?"), first.
            preg_match('~\b([A-Za-z]{2,4}-[A-Za-z0-9]+(?:-[A-Za-z0-9]+)*)\b~', $question, $m);
            $rk = isset($m[1]) ? app(AskKnowledge::class)->rkOf(strtoupper($m[1])) : null;

            return $rk ? $this->asked($user, $question, $lang, $rec, $rk) : $rec;
        }
        // "Who won it?", "bəs müqaviləsi?", "а кто выиграл?": one fact of the document the conversation is about.
        if (self::smart() && ! $rec && ($follow = $this->factOfPrevious($user, $question, $lang))) {
            return $follow;
        }
        // A code that is not a document number ("WF-P2", a project): the knowledge database knows what it is.
        if (self::smart() && $rec && ! $rec['confident'] && preg_match('~\b([A-Za-z]{2,4}-[A-Za-z0-9]+(?:-[A-Za-z0-9]+)*)\b~', $question, $m)
            && ($rk = app(AskKnowledge::class)->rkOf(strtoupper($m[1]))) && ($card = $this->recordCard($user, $rk, $lang))) {
            return $card;
        }

        // The task map (AskTasks): a how-to question that names a thing and a doing ("zakazı postavşikə necə yollayım?")
        // gets that procedure, in the words as typed or as the vocabulary read them. A follow-up that names only a doing
        // takes the thing from the how-to question before it.
        if (self::smart()) {
            $prevMsg = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', self::since())->latest('id')->first();
            $prevQ = $prevMsg && in_array($prevMsg->kind, ['step', 'faq', 'can', 'process', 'tip', 'page'], true) ? (string) $prevMsg->question : null;
            $tasks = app(AskTasks::class);
            if ($task = $tasks->answer($user, $this->asking !== '' ? $this->asking : $question, $lang, $this, $prevQ) ?? $tasks->answer($user, $question, $lang, $this, $prevQ)) {
                // With the semantic service on, the task's topic goes into the handbook search as its words' pick, so the
                // ensemble can still weigh it and the answer carries its calibrated confidence.
                if (AskSemantic::enabled()) {
                    $this->taskHint = (string) $task['topic'];
                } else {
                    $task['route'] = 'lexical';
                    $task['ctx']['conf'] = $this->features($question, 'lexical', ['id' => $task['topic'], 'score' => 1.2, 'cover' => 1.0, 'fa' => true, 'fo' => true], [], [], true, false);
                    $task['ctx']['task'] = true;

                    return $limits ? $this->limitAfter($user, $question, $lang, $task, $own) : $task;
                }
            }
        }

        // "RFI-… which RFQ does it belong to?", "GR-… who received it?": the fields of those records before the knowledge
        // database says only that the number exists.
        if (self::smart() && preg_match('~\b(?:RFI|GR|SA)-[A-Z0-9-]*\d~i', $question) && ($fields = app(AskFields::class)->answer($user, $question, $lang))) {
            return $fields;
        }
        // A person, a company, a store or a title the question names exactly (the knowledge database): what this
        // account can see of it. Figures about it ("orders of Abşeron Tikinti this month") stay with the figures.
        if (self::smart() && ($known = $this->knowledge($user, $question, $lang, true))) {
            return app(AskData::class)->answer($user, $this->figureText($question), $lang, is_array($before) ? $before : null) ?? $known;
        }

        // Part B Step 9: "bəs sonra?", "and who approves it?" about the process of the conversation (AskThread).
        $a = (self::thread() ? $this->fromThread($user, $question, $lang) : null)
            ?? (self::smart() ? $this->aspect($user, $question, $lang) ?? $this->overview($user, $question, $lang, true) : null)
            ?? $this->unlessHandbook($question, $lang, app(AskData::class)->answer($user, self::smart() ? $this->figureText($question) : $question, $lang, is_array($before) ? $before : null))
            ?? $this->record($user, $question, $lang) ?? $this->talk($user, $question, $lang) ?? (self::thread() ? null : $this->followUp($user, $question, $lang)) ?? $this->unlessHandbook($question, $lang, $this->waiting($user, $question, $lang))
            ?? $this->unlessHandbook($question, $lang, $this->count($user, $question, $lang)) ?? $this->unlessHandbook($question, $lang, $this->listing($user, $question, $lang))
            ?? (self::smart() ? $this->overview($user, $question, $lang) : null)
            ?? (self::smart() ? $this->compare($user, $question, $lang) : null)
            ?? (self::smart() ? $this->knowledge($user, $question, $lang, false) : null)
            ?? $this->routed($user, $question, $lang, $this->asOverview($user, $question, $lang, $this->focus($user, $question, $lang, $this->besideStep($user, $question, $lang, $this->fromHandbook($user, self::smart() ? $this->carry($user, $question, $lang) : $question, $lang)))));

        // Nothing the rules know: the retrieval step looks through the handbook and the records this person may see (AskRag).
        // Only a true "not found" of the handbook search: an "unknown" that says why ("These figures are not available to
        // you", outside 48Source) stays.
        if (self::smart() && AskRag::enabled() && $a['kind'] === 'unknown' && ($a['route'] ?? null) === 'abstain' && empty($a['topic']) && empty($a['intent'])) {
            $a = app(AskRag::class)->answer($user, $question, $lang, $this) ?? $a;
        }

        return $limits ? $this->limitAfter($user, $question, $lang, $a, $own) : $a;
    }

    /**
     * A figures answer (figures, the waiting list, a count, a list) is dropped when the route classifier of the service
     * is sure the message asks the handbook ("How many days before it is due is an invoice flagged?" is not a count):
     * P(handbook) at least services.ask_ml.figures_veto. The handbook search then answers, or asks back.
     */
    private function unlessHandbook(string $question, string $lang, ?array $a): ?array
    {
        $limit = (float) config('services.ask_ml.figures_veto');
        if ($a === null || $limit > 1.0 || ! self::smart() || ! AskSemantic::enabled()) {
            return $a;
        }
        // A period named with a number ("in the next 60 days", "son 30 gündə", "за 3 месяца") is a filter the person set
        // for figures: the handbook never needs one. Such figures are kept whatever the route classifier says.
        if (preg_match('~\d+\s*(days?|weeks?|months?|gün|həftə|ay\b|aylıq|ayda|дн|ден|недел|месяц)~iu', $question)) {
            return $a;
        }
        $r = app(AskSemantic::class)->route($question, $lang);

        return $r && $r['route'] === 'handbook' && $r['p'] >= $limit ? null : $a;
    }

    /** "What can I do on this page?", asked from the panel on any page. */
    public function aboutPage(User $user, string $path): AssistantMessage
    {
        $lang = in_array($user->locale, self::LANGS, true) ? $user->locale : 'en';
        $question = $this->say('What can I do on this page?', $lang);
        $name = null;
        try {
            $name = app('router')->getRoutes()->match(\Illuminate\Http\Request::create('/'.ltrim(parse_url($path, PHP_URL_PATH) ?: '/', '/'), 'GET'))->getName();
        } catch (\Throwable) {
            // An address that is not a page of the application.
        }
        $docs = $this->index($user, $lang)['docs'];
        $routes = [];
        foreach (\App\Support\HandbookContent::PAGES as $p) {
            $routes[$p['route']] ??= $p['id'];
        }
        $id = null;
        if ($name) {
            // A record page is described by its list: orders.show by orders.index.
            foreach ([$name, preg_replace('~\.[a-z_]+$~', '.index', $name), explode('.', $name)[0].'.index', explode('.', $name)[0]] as $try) {
                if (isset($routes[$try], $docs['page:'.$routes[$try]])) {
                    $id = 'page:'.$routes[$try];
                    break;
                }
            }
        }
        if ($id) {
            $answer = $this->compose($user, $id, $docs[$id], $lang);
        } else {
            $answer = $this->blank($lang, 'unknown', $this->say('I have no description of this page.', $lang));
            $answer['confident'] = false;
            $answer['links'][] = [$this->say('Open the handbook', $lang), route('handbook')];
        }

        return AssistantMessage::create(['user_id' => $user->id, 'question' => $question, 'lang' => $lang, 'kind' => $answer['kind'], 'topic' => $answer['topic'], 'confident' => $answer['confident'], 'answer' => $answer]);
    }

    /**
     * What the knowledge database (AskKnowledge) finds named in a question: a person, a company, a product, a store, a
     * title, or a date. Only records this account can see, each checked again against the live site rules.
     * $strong: only an exact name of two words or more, or one word that is no ordinary word (a surname, a company).
     */
    private function knowledge(User $user, string $question, string $lang, bool $strong): ?array
    {
        $k = app(AskKnowledge::class);
        if (! config('services.assistant.knowledge') || ! $k->available()) {
            return null;
        }
        $common = fn (string $w): bool => AskVocabulary::known($w) || AskLexicon::knownWord($w);
        $found = $k->find($user, $question, $common);
        if ($strong) {
            $found = array_values(array_filter($found, fn ($f) => $f['exact'] && ($f['words'] >= 2 || (in_array($f['kind'], ['person', 'company', 'store', 'market'], true) && mb_strlen($f['span']) >= 5))));
        }
        if ($found) {
            return $this->knownThing($user, $found, $lang, $k);
        }
        if ($strong) {
            return null;
        }
        // A date written out ("12.11.2026", "12 noyabr"); "today" alone is not enough here, other answers know it better.
        $dates = AskKnowledge::dates($question);
        $written = preg_match('~\d{1,2}[./]\d{1,2}[./]\d{2,4}|\d{4}-\d{2}-\d{2}|\d{1,2}\s*-?\w{0,3}\s+\pL{3,}~u', $question);
        if (! $dates || ! $written) {
            return null;
        }
        $rows = [];
        foreach ($k->onDates($user, $dates) as $r) {
            if (count($rows) >= 12) {
                break;
            }
            if ($rec = $k->record($user, $r['rk'])) {
                $rows[] = [$rec, $r['label'], $r['value']];
            }
        }
        $shown = implode(', ', array_map(fn ($d) => \App\Support\UserTime::read($d)->format('d.m.Y'), $dates));
        $a = $this->blank($lang, 'record', $this->say('Records of :date', $lang, [':date' => $shown]));
        $a['topic'] = 'know:date';
        if (! $rows) {
            $a['text'][] = $this->say('I found nothing dated :date among the records you can see.', $lang, [':date' => $shown]);

            return $a;
        }
        foreach ($rows as [$rec, $label, $value]) {
            $name = $rec['name'] !== '' && $rec['name'] !== $rec['key'] ? $rec['key'].' - '.$rec['name'] : $rec['key'];
            $a['points'][] = $this->say($rec['type_label'], $lang).' '.$name.': '.mb_strtolower($this->say($label, $lang)).' '.$value;
            if ($rec['route'] && \Illuminate\Support\Facades\Route::has($rec['route']) && count($a['links']) < 4) {
                $a['links'][] = [$this->say('Open :name', $lang, [':name' => $rec['key']]), route($rec['route'], ['number' => $rec['key']])];
            }
        }

        return $a;
    }

    /** A card for the thing named: its own facts, then the documents this account can see that name it. */
    private function knownThing(User $user, array $found, string $lang, AskKnowledge $k): ?array
    {
        $top = $found[0];
        // Two different things with the same name part ("Məmmədova"): ask which one, rather than guess.
        $others = array_values(array_filter($found, fn ($f) => $f['value'] !== $top['value'] && $f['exact'] === $top['exact'] && $f['words'] === $top['words']));
        if (! $top['exact'] && $others) {
            $a = $this->blank($lang, 'clarify', $this->say('Which one do you mean?', $lang));
            $a['confident'] = false;
            $a['topic'] = 'know:which';
            foreach (array_slice(array_merge([$top], $others), 0, 6) as $f) {
                $a['more'][] = $f['value'];
            }

            return $a;
        }
        $own = null;
        $mentions = [];
        foreach ($top['rks'] as $rk) {
            $rec = $k->record($user, $rk);
            if (! $rec) {
                continue;
            }
            $itsCode = in_array(mb_strtolower($top['value']), array_map(fn ($f) => mb_strtolower((string) $f['value']), array_filter($rec['facts'], fn ($f) => $f['kind'] === 'code')), true);
            if ($own === null && (mb_strtolower($rec['key']) === mb_strtolower($top['value']) || $itsCode) && ! in_array($rec['type'], ['rfq', 'order', 'invoice', 'contract', 'requisition', 'market', 'rfi', 'assessment', 'service_act', 'credit_note'], true)) {
                $own = $rec;
            } else {
                $mentions[] = $rec;
            }
        }
        if (! $own && ! $mentions) {
            return null;
        }
        $a = $this->blank($lang, 'record', $top['value'].($own ? ' - '.$this->say($own['type_label'], $lang) : ''));
        $a['topic'] = 'know:'.($own ? $own['type'].':'.$own['ref_id'] : $top['kind']);
        $a['facts'] = [];
        if ($own) {
            foreach ($own['facts'] as $f) {
                if ($f['value'] !== $own['key'] && count($a['facts']) < 8) {
                    $a['facts'][] = [$this->say($f['label'], $lang), $f['kind'] === 'status' || $f['kind'] === 'role' ? $this->say($f['value'], $lang) : $f['value']];
                }
            }
        }
        if ($mentions) {
            $byType = [];
            foreach ($mentions as $m) {
                $byType[$m['type_label']][] = $m;
            }
            $parts = [];
            foreach ($byType as $label => $list) {
                $parts[] = count($list).' - '.mb_strtolower($this->say($label, $lang));
            }
            $a['text'][] = $this->say(':name appears in records you can see: :list.', $lang, [':name' => $top['value'], ':list' => implode('; ', $parts)]);
            foreach (array_slice($mentions, 0, 8) as $m) {
                $role = '';
                foreach ($m['facts'] as $f) {
                    if (mb_strtolower($f['value']) === mb_strtolower($top['value'])) {
                        $role = ' ('.mb_strtolower($this->say($f['label'], $lang)).')';
                        break;
                    }
                }
                $name = $m['name'] !== '' && $m['name'] !== $m['key'] ? $m['key'].' - '.$m['name'] : $m['key'];
                $status = '';
                foreach ($m['facts'] as $f) {
                    if ($f['kind'] === 'status') {
                        $status = ', '.$this->say($f['value'], $lang);
                    }
                }
                $a['points'][] = $this->say($m['type_label'], $lang).' '.$name.$role.$status;
                if ($m['route'] && \Illuminate\Support\Facades\Route::has($m['route']) && count($a['links']) < 4) {
                    $a['links'][] = [$this->say('Open :name', $lang, [':name' => $m['key']]), route($m['route'], ['number' => $m['key']])];
                }
            }
        }

        return $own ? $this->asked($user, $this->asking !== '' ? $this->asking : $top['value'], $lang, $a, $own['rk']) : $a;
    }

    /**
     * The card of one record of the knowledge database, as a question naming it would get: a document by its number
     * (record()), a named thing (a supplier, a product, a person) with its facts and the documents that name it.
     * Null when this account may not see it now.
     */
    public function recordCard(User $user, string $rk, string $lang): ?array
    {
        $k = app(AskKnowledge::class);
        $rec = $k->record($user, $rk);
        if (! $rec) {
            return null;
        }
        if (preg_match('~^[A-Za-z]{2,4}-[A-Za-z0-9-]*\d~', (string) $rec['key']) && ($a = $this->record($user, (string) $rec['key'], $lang)) && $a['confident']) {
            return $a;
        }
        $rks = [$rk];
        foreach ($k->find($user, (string) $rec['key'], fn (string $w): bool => false) as $f) {
            if (mb_strtolower($f['value']) === mb_strtolower((string) $rec['key'])) {
                $rks = array_values(array_unique(array_merge($rks, $f['rks'])));
            }
        }

        return $this->knownThing($user, [['value' => (string) $rec['key'], 'rks' => $rks, 'exact' => true, 'words' => 1, 'kind' => $rec['type'], 'span' => (string) $rec['key']]], $lang, $k);
    }

    /** What a question about one record may ask for, by the label of the fact (folded words, start of a word). */
    private const ASKED = [
        'Awarded to' => ['won', 'win', 'winner', 'winning', 'awarded to', 'qalib', 'udub', 'udan', 'udmus', 'udmuş', 'выиграл', 'победил', 'победител', 'присужден', 'присуждён'],
        'Supplier' => ['supplier', 'vendor', 'techizatci', 'tedarukcu', 'поставщик'],
        'Contract' => ['contract', 'muqavile', 'договор', 'контракт'],
        'Request for quotation' => ['rfq', 'teklif sorgu', 'запрос котир'],
        'Purchase order' => ['purchase order', 'satinalma sifaris', 'заказ на закуп', 'which order', 'what order', 'hansi sifaris', 'sifarise aid', 'sifarisi hansi', 'какому заказу', 'какой заказ', 'по какому заказу'],
        'Buyer' => ['whose', 'who', 'kimin', 'kim ', 'чей', 'чья', 'чьё', 'кто', 'buyer', 'alici', 'закупщик', 'покупател'],
        'Store' => ['store', 'shop', 'magaza', 'магазин'],
        'Expected' => ['expected', 'delivery date', 'catdirilma tarix', 'когда привез', 'когда достав', 'дата поставки'],
        'Owner' => ['whose', 'owner', 'kimin', 'sahib', 'чей', 'чья', 'владел'],
        'Requester' => ['whose', 'who', 'kimin', 'kim ', 'чей', 'чья', 'кто', 'requester', 'teleb eden', 'инициатор'],
        'Manager' => ['manager', 'menecer', 'rehber', 'менеджер', 'руководит'],
        'Submitted by' => ['who', 'kim ', 'кто', 'submitted by'],
        'Deadline' => ['deadline', 'son tarix', 'срок'],
        'Ends' => ['end', 'bitir', 'bitme', 'истека', 'заканчива', 'оконч'],
        'Due' => ['due', 'odeme tarix', 'срок оплат'],
        'Paid' => ['paid', 'pay ', 'odenib', 'odendi', 'оплачен', 'оплатил'],
        'Status' => ['status', 'statusu', 'статус', 'where is', 'harada', 'hardadi', 'где'],
        'Amount' => ['how much', 'amount', 'total', 'mebleg', 'nece pul', 'сумма', 'сколько стоит'],
        'SKU' => ['sku', 'kod', 'артикул', 'code'],
    ];

    /**
     * A question about one record that asks for one fact of it ("Кто выиграл RFQ-…?", "WF-P2 layihəsinin meneceri
     * kimdir?", "which contract for PO-…"): that fact first, from the knowledge database and with what this account
     * may see. The rest of the card stays.
     */
    private function asked(User $user, string $question, string $lang, array $a, string $rk): array
    {
        $rec = app(AskKnowledge::class)->record($user, $rk);
        if (! $rec) {
            return $a;
        }
        $q = ' '.self::fold($question.' '.$this->asking).' ';
        $win = false;
        foreach (self::ASKED['Awarded to'] as $cue) {
            $win = $win || str_contains($q, ' '.self::fold($cue));
        }
        $found = [];
        foreach ($rec['facts'] as $f) {
            if ($f['value'] === $rec['key'] || isset($found[$f['label']])) {
                continue;
            }
            // "Who won" asks for the winner, not for the buyer of the request.
            if ($win && $f['label'] !== 'Awarded to' && $f['kind'] === 'person') {
                continue;
            }
            foreach (self::ASKED[$f['label']] ?? [] as $cue) {
                if (str_contains($q, ' '.self::fold($cue))) {
                    $found[$f['label']] = [$this->say($f['label'], $lang), in_array($f['kind'], ['status', 'role'], true) ? $this->say($f['value'], $lang) : $f['value']];

                    break;
                }
            }
        }
        if (! $found) {
            return $a;
        }
        $found = array_slice(array_values($found), 0, 3);
        array_unshift($a['text'], implode('; ', array_map(fn ($f) => $f[0].': '.$f[1], $found)).'.');
        $a['facts'] = array_merge($found, array_values(array_filter($a['facts'] ?? [], fn ($f) => ! in_array($f[0] ?? null, array_column($found, 0), true))));
        $a['ctx']['asked'] = array_column($found, 0);

        return $a;
    }

    /**
     * A short question for one fact, after a question about one document: that fact of that document. Only with a
     * word that points back ("it", "onu", "его", "bəs", "а") or, in four words at most, a fact named exactly ("kim qalib
     * gəldi?"): "who approves invoices?" is a question of its own.
     */
    /**
     * A short follow-up without a number ("bəs bunu kim təsdiqləyib?", "а кто его утвердил?", "when does it end?") read as a
     * field of the record the last answer was about, when the record's page has that field. Not a how-to or a meaning.
     */
    private function contextFirst(User $user, string &$question, string $lang): ?array
    {
        if (preg_match('~\b[A-Za-z]{2,4}-[A-Za-z0-9-]*\d~', $question) || count(self::words($question)) > 9) {
            return null;
        }
        // "а сколько стоит тот, что ещё не доставлен?": a longer follow-up is still one of the records just shown.
        if (count(self::words($question)) > 7) {
            $q = ' '.self::fold(str_replace(['?', ',', '.', '!'], ' ', $question)).' ';

            return $this->extremeOfShown($user, $question, $lang, $q) ?? $this->pickFromList($user, $question, $lang, $q);
        }
        $q = ' '.self::fold(str_replace(['?', ',', '.', '!'], ' ', $question)).' ';
        // "how do I approve it?", "onu necə ləğv edim?", "как его отменить?" about the record shown: "it" is that kind of
        // record, so the how-to of that kind answers (an order's approval, not a payment run's).
        $how = preg_match('~ (?:necə|nətər) ~u', ' '.mb_strtolower($question).' ') || preg_match('~ (?:how (?:do|can|should|would) (?:i|we)|how to|как (?:\w+ ){0,2}\w+(?:ть|ться)|каким образом) ~u', $q);
        if ($how && preg_match('~ (it|this|that|onu|bunu|его|её|ее|него|неё) ~u', ' '.mb_strtolower(str_replace(['?', ',', '.', '!'], ' ', $question)).' ', $pm)) {
            $prev = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', self::since())->latest('id')->first();
            $number = $prev ? self::previousNumber($prev, $q) : null;
            $nouns = ['PO-' => ['order', 'sifarişi', 'заказ'], 'INV-' => ['invoice', 'hesab-fakturanı', 'счёт'], 'CT-' => ['contract', 'müqaviləni', 'договор'],
                'RFQ-' => ['RFQ', 'sorğunu', 'запрос котировок'], 'REQ-' => ['requisition', 'daxili tələbi', 'заявку'], 'MO-' => ['marketplace order', 'bazar sifarişini', 'заказ маркетплейса']];
            foreach ($nouns as $prefix => [$en, $az, $ru]) {
                if ($number && str_starts_with($number, $prefix)) {
                    $noun = ['az' => $az, 'ru' => $ru][$lang] ?? $en;
                    $question = (string) preg_replace('~(?<![\pL\pN])'.preg_quote($pm[1], '~').'(?![\pL\pN])~iu', $noun, $question, 1);
                    break;
                }
            }

            return null;
        }
        // "а какой из них просрочен сильнее всех?": one end of the records shown, before "всех" reads as every record.
        if (! $how && ($end = $this->extremeOfShown($user, $question, $lang, $q))) {
            return $end;
        }
        // How to do it, what a word means, or every record: not one field of the record shown.
        if (preg_match('~ (?:how (?:do|can|to|should)|necə|nətər|neter|как (?:мне |можно |я )?(?:\w+ть|сделать)|what does \w+ mean|ne demekdir|что (?:значит|означает)|each|every|all|her|hamisi\w*|hamisinin|все\w*|кажд\w*) ~u', $q)) {
            return null;
        }
        if ($nth = $this->nthOfPrevious($user, $question, $lang, $q)) {
            return $nth;
        }
        if ($picked = $this->pickFromList($user, $question, $lang, $q)) {
            return $picked;
        }
        $back = preg_match('~ (?:it|its|this|that|this one|that one|there|on it|in it|for it|bunu|bunun|onu|onun|ona|bes|bəs|hemin|orada|orda|burada|burda|bunda|onda|ondan|bundan|там|тут|здесь|по нему|по ней|у него|у неё|у нее|в нём|в нем|his|her|его|её|ее|него|неё|нее|ему|ей|он|она|оно|этот|эта|это|тот|та|а|и|and|so) ~u', $q);
        if (! $back && count(self::words($question)) > 4) {
            return null;
        }
        // "bəs Sahil Tikinti ilə?", "and with Kür?", "а у Qaya?" after spend, orders or invoices of a supplier: the same
        // figures of the supplier named, not the supplier's card.
        $prevCtx = (array) (AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', self::since())->latest('id')->first()?->answer['ctx'] ?? []);
        if (in_array($prevCtx['tool'] ?? null, ['spend', 'invoices', 'orders', 'contracts'], true) && count(self::words($question)) <= 6
            && app(AskData::class)->supplierNamed($user, $question)) {
            $data = app(AskData::class)->answer($user, $question, $lang, $prevCtx);
            if ($data && ($data['ctx']['tool'] ?? null) === $prevCtx['tool']) {
                return $data;
            }
        }
        // A kind of record named ("fakturası gəlib?", "а счёт по нему?", "overdue invoices") or a plural ("ödənilməyənlər"):
        // the linked record or a list, which the steps below read with the conversation themselves.
        if (preg_match('~ (?:orders?|po|pos|invoices?|bills?|contracts?|rfqs?|tenders?|quotes?|requisitions?|requests?|suppliers|vendors|items?|sifaris\w*|zakaz\w*|faktur\w*|hesab\w*|invoys\w*|schet\w*|muqavile\w*|dogovor\w*|sorgu\w*|tender\w*|teklif\w*|teleb\w*|techizatcilar\w*|postavsiklar\w*|заказ\w*|сч[её]т\w*|договор\w*|контракт\w*|запрос\w*|тендер\w*|предложени\w*|заявк\w*|поставщики|поставщиков|\w+(?:lar|ler)) ~u', $q)) {
            return null;
        }
        $prev = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', self::since())->latest('id')->first();
        $was = (array) ($prev?->answer ?? []);
        // After figures, another end of them ("а самый дешёвый?", "and the oldest?") is the figures' again, not a field of the
        // record they picked.
        if (($was['ctx']['tool'] ?? null) === 'stats' && preg_match('~ (?:biggest|largest|smallest|cheapest|dearest|most expensive|highest|lowest|oldest|newest|latest|earliest|first|last|most recent|en \S+|самы\w*|сам[аоу][яей]?|первы\w*|последн\w*|позже|раньше|крупнейш\w*) ~u', $q)) {
            return null;
        }
        // Only after an answer about one record: after figures or a list the follow-up is theirs (AskStats).
        if (! $prev || (($was['kind'] ?? '') !== 'record' && empty($was['ctx']['record'])) || ! ($number = self::previousNumber($prev, $q))) {
            return null;
        }
        $a = app(AskFields::class)->answer($user, $number.' '.$question, $lang);

        return $a && ($a['confident'] ?? true) && ! empty($a['ctx']['fields']) ? $a : null;
    }

    /**
     * "а какой из них просрочен сильнее всех?", "which of them is the biggest?" after records shown without figures (a list
     * the figures did not make, so they cannot refine it): the one record at that end, by the date or the amount of its kind.
     */
    private function extremeOfShown(User $user, string $question, string $lang, string $q): ?array
    {
        $date = (bool) preg_match('~ (?:most (?:overdue|late|delayed)|(?:waited|waiting|overdue|late|open) (?:the )?longest|longest|en cox (?:gecik|gozle)\w*|дольше (?:всех|всего)|сильнее (?:всех|всего)|самы\w* просроч\w*|earliest|oldest|en kohne\w*|самы\w* стар\w*|раньше (?:всех|всего)) ~u', $q);
        $big = ! $date && preg_match('~ (?:biggest|largest|most expensive|dearest|en boyuk\w*|en bahali\w*|самы\w* (?:больш|крупн|дорог)\w*) ~u', $q);
        $small = ! $date && ! $big && preg_match('~ (?:smallest|cheapest|least expensive|en kicik\w*|en ucuz\w*|самы\w* (?:маленьк|мелк|деш[её]в)\w*) ~u', $q);
        if (! $date && ! $big && ! $small) {
            return null;
        }
        $prev = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', self::since())->latest('id')->first();
        $was = (array) ($prev?->answer ?? []);
        // Figures made by AskStats are refined by it ("which of them is the most overdue?" keeps the filters).
        if (($was['ctx']['tool'] ?? null) === 'stats') {
            return null;
        }
        $rows = self::shownRows($was);
        // Only when every record counted was shown: the end of the newest few is not the end of them all.
        $said = implode(' ', array_filter((array) ($was['text'] ?? []), 'is_string'));
        if (! $rows || (preg_match('~:\s*(\d+)~u', $said, $c) && (int) $c[1] > count($rows))) {
            return null;
        }
        $models = ['PO-' => [PurchaseOrder::class, 'expected_at'], 'INV-' => [Invoice::class, 'due_on'], 'CT-' => [Contract::class, 'ends_on'], 'RFQ-' => [Rfq::class, 'deadline_at'], 'MO-' => [MarketOrder::class, 'created_at'], 'REQ-' => [Requisition::class, 'needed_by']];
        $numbers = [];
        foreach ($rows as $row) {
            $first = is_array($row[0] ?? null) ? (string) ($row[0][0] ?? '') : (string) ($row[0] ?? '');
            if (! preg_match('~^((PO|INV|CT|RFQ|MO|REQ)-)[A-Za-z0-9-]*\d$~', $first, $m)) {
                return null;
            }
            $numbers[$m[1]][] = $first;
        }
        if (count($numbers) !== 1) {
            return null;
        }
        $prefix = array_key_first($numbers);
        [$model, $col] = $models[$prefix];
        $query = $model::visibleTo($user)->whereIn('number', $numbers[$prefix]);
        $amount = in_array('total_cents', (new $model)->getFillable(), true) || \Illuminate\Support\Facades\Schema::hasColumn((new $model)->getTable(), 'total_cents') ? 'total_cents' : null;
        $top = match (true) {
            $date => $query->whereNotNull($col)->orderBy($col)->first(),
            (bool) $big && $amount !== null => $query->orderByDesc($amount)->first(),
            (bool) $small && $amount !== null => $query->orderBy($amount)->first(),
            default => null,
        };
        if (! $top) {
            return null;
        }
        $f = app(AskFields::class)->answer($user, $top->number.' '.$question, $lang);
        $a = $f && ($f['confident'] ?? true) && ! empty($f['ctx']['fields']) ? $f : (($card = $this->record($user, $top->number, $lang)) && $card['confident'] ? $card : null);
        if ($a && $date && $top->{$col}) {
            array_unshift($a['text'], $top->number.': '.\App\Support\UserTime::read($top->{$col})->format('d.m.Y'));
        }

        return $a;
    }

    /**
     * The rows an answer showed: its table, or the records it linked ("PO-2026-W0198 - Accepted") when it had no table.
     *
     * @return array<int, array<int, mixed>>
     */
    private static function shownRows(array $answer): array
    {
        $rows = array_values((array) ($answer['table']['rows'] ?? []));
        if ($rows || ($answer['kind'] ?? '') !== 'list') {
            return $rows;
        }
        foreach ((array) ($answer['links'] ?? []) as $l) {
            if (preg_match('~^((?:PO|INV|CT|RFQ|MO|REQ|FA)-[A-Za-z0-9-]*\d)\b~', (string) ($l[0] ?? ''), $m)) {
                $rows[] = [$m[1]];
            }
        }

        return $rows;
    }

    /**
     * "and the second one?", "bəs ikinci?", "а кто на третьем месте?": that row of the table the last answer showed (a
     * ranking of suppliers, a list of orders), read as it was shown. A record's row gives its card or the field asked.
     */
    private function nthOfPrevious(User $user, string &$question, string $lang, string $q): ?array
    {
        $ordinals = ['~ (?:second|2nd|ikinci\w*|втор\w*|runner[ -]?ups?|next one down|number two) ~u' => 2, '~ (?:third|3rd|ucuncu\w*|трет\w*) ~u' => 3, '~ (?:fourth|4th|dorduncu\w*|четверт\w*) ~u' => 4, '~ (?:fifth|5th|besinci\w*|пят\w*) ~u' => 5];
        $n = null;
        foreach ($ordinals as $re => $i) {
            if (preg_match($re, $q)) {
                $n = $i;
                break;
            }
        }
        // "the second quarter", "ikinci yarım il", "второй раз": a period or a time, not a row.
        if ($n === null || count(self::words($question)) > 7 || preg_match('~ (?:quarter|half|week|month|year|time|round|rub\w*|yari\w*|hefte\w*|defe\w*|tur\w*|квартал\w*|полугод\w*|недел\w*|месяц\w*|раз|раунд\w*|тур\w*) ~u', $q)) {
            return null;
        }
        $recent = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', self::since())->latest('id')->limit(2)->get();
        $prev = $recent->first();
        $was = (array) ($prev?->answer ?? []);
        $rows = self::shownRows($was);
        // "first quarter spend" → "and the second?", "а в третьем?", "bəs ikincidə?": the period of that kind, which the question
        // is read as - from the period the answer before was about, or its question.
        $before = ' '.self::fold((string) ($prev?->question ?? '')).' ';
        $was_period = (string) ($was['ctx']['args']['period'] ?? $was['ctx']['period'] ?? '');
        $noun = match (true) {
            str_starts_with($was_period, 'q:') || str_starts_with($was_period, 'qr:') || (bool) preg_match('~ (?:(?:first|1st|second|2nd|third|3rd|fourth|4th|birinci|ikinci|ucuncu|dorduncu|\d ?ci|перв\w*|втор\w*|трет\w*|четв[её]рт\w*) (?:quarter|rub\w*|квартал\w*)|q[1-4]) ~u', $before) => 'quarter',
            str_starts_with($was_period, 'hf:') || (bool) preg_match('~^mr:\d+:(?:1:6|7:12)$~', $was_period) || (bool) preg_match('~ (?:first|1st|second|2nd|birinci|ikinci|\d ?ci|перв\w*|втор\w*) (?:half|yari\w*|полугод\w*)|(?:h[12]) ~u', $before) => 'half',
            default => null,
        };
        if ($noun && preg_match('~^\s*(?:and |what about |how about |bes |bas |а |и |ну а )?(?:in |for |during |в |во |за )?(?:the )?\S+\s*(?:one)?\s*$~u', trim($q))
            && ($noun === 'quarter' ? $n <= 4 : $n <= 2)) {
            $words = [
                'quarter' => ['en' => ['first', 'second', 'third', 'fourth'], 'az' => ['birinci', 'ikinci', 'üçüncü', 'dördüncü'], 'ru' => ['первом', 'втором', 'третьем', 'четвёртом']],
                'half' => ['en' => ['first', 'second'], 'az' => ['birinci', 'ikinci'], 'ru' => ['первом', 'втором']],
            ];
            $ord = $words[$noun][$lang][$n - 1] ?? $words[$noun]['en'][$n - 1];
            $question = match ($lang) {
                'az' => 'bəs '.$ord.' '.($noun === 'quarter' ? 'rübdə' : 'yarımildə').'?',
                'ru' => 'а в '.$ord.' '.($noun === 'quarter' ? 'квартале' : 'полугодии').'?',
                default => 'and in the '.$ord.' '.$noun.'?',
            };

            return null;
        }
        // "who was the biggest?" → "how many orders was that?" → "and who comes second?": the ranking one answer further back,
        // when the last answer was about its first row and shows no rows of its own.
        // "who" asks a party, not one of the records listed since ("кто на втором месте?" after its orders).
        $records = $rows && preg_match('~^(?:PO|INV|CT|RFQ|MO|REQ|FA)-~', is_array($rows[0][0] ?? null) ? (string) ($rows[0][0][0] ?? '') : (string) ($rows[0][0] ?? ''));
        if ((! $rows || ($records && preg_match('~ (?:who|whom|kim|kimdir|кто|кого|runner[ -]?ups?|place|yerde\w*|yerdeki|месте) ~u', $q))) && ($older = $recent->get(1)) && ($older->answer['kind'] ?? null) === 'rank' && self::shownRows((array) $older->answer)) {
            $prev = $older;
            $was = (array) $older->answer;
            $rows = self::shownRows($was);
        }
        if (count($rows) < $n) {
            return null;
        }
        $cell = fn ($c) => is_array($c) ? (string) ($c[0] ?? '') : (string) $c;
        $row = array_map($cell, (array) $rows[$n - 1]);
        if (preg_match('~^(?:PO|INV|CT|RFQ|MO|REQ|FA)-[A-Za-z0-9-]*\d$~', $row[0] ?? '')) {
            $f = app(AskFields::class)->answer($user, $row[0].' '.$question, $lang);
            if ($f && ($f['confident'] ?? true) && ! empty($f['ctx']['fields'])) {
                return $f;
            }
            $card = $this->record($user, $row[0], $lang);

            return $card && $card['confident'] ? $card : null;
        }
        $head = array_values(array_map($cell, (array) ($was['table']['head'] ?? [])));
        $a = $this->blank($lang, 'data', (string) ($was['title'] ?? ''));
        $a['confident'] = true;
        $a['topic'] = $was['topic'] ?? null;
        $a['text'][] = '#'.$n.': '.$row[0];
        foreach (array_slice($row, 1, null, true) as $i => $v) {
            if ($v !== '' && $v !== '-') {
                $a['facts'][] = [$head[$i] ?? '', $v];
                $a['text'][] = ($head[$i] ?? '') !== '' ? $head[$i].': '.$v : $v;
            }
        }
        $a['ctx'] = ['tool' => 'nth', 'nth' => $n, 'of' => $was['ctx'] ?? null];

        return $a;
    }

    /**
     * One record out of the short list the last answer gave: "the active one", "hazır olan", "а отменённый", "which one is
     * not delivered yet?", "the latest one", or "it" when the list had one row. Its field asked, or its card.
     */
    private function pickFromList(User $user, string $question, string $lang, string $q): ?array
    {
        if (count(self::words($question)) > 9 || preg_match('~ (?:how many|nece|neçə|сколько(?! сто)|most|least|biggest|largest|smallest|cheapest|dearest|en cox|en az|en boyuk|en kicik|en baha|en ucuz|самы\w*|больше всего|меньше всего|total|cemi|итого|average|orta|средн\w*|each|every|all|her|hamisi\w*|все\w*|кажд\w*) ~u', $q)) {
            return null;
        }
        $prev = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', self::since())->latest('id')->first();
        $rows = self::shownRows((array) ($prev?->answer ?? []));
        if (! $rows || count($rows) >= 10) {
            return null;
        }
        // "the biggest: PO-…" in the text, then "когда его доставят?": "it" is the record the answer named.
        preg_match_all('~\b(?:PO|INV|CT|RFQ|MO|REQ|FA)-[A-Za-z0-9-]*\d\b~', (string) json_encode([$prev->answer['text'] ?? [], $prev->answer['facts'] ?? []], JSON_UNESCAPED_UNICODE), $named);
        if (count(array_unique($named[0])) === 1 && preg_match('~ (?:it|its|o|onu|onun|ona|bu|bunu|bunun|его|её|ее|него|неё|ему|он|она|оно) ~u', $q)) {
            return null;
        }
        $models = ['PO-' => PurchaseOrder::class, 'INV-' => Invoice::class, 'CT-' => Contract::class, 'RFQ-' => Rfq::class, 'MO-' => MarketOrder::class, 'REQ-' => Requisition::class, 'FA-' => \App\Models\FieldAssessment::class];
        $records = [];
        foreach ($rows as $row) {
            if (! preg_match('~\b((?:PO|INV|CT|RFQ|MO|REQ|FA)-[A-Za-z0-9-]*\d)\b~', (string) json_encode(array_slice((array) $row, 0, 1)), $m)) {
                return null;
            }
            $model = $models[strtok($m[1], '-').'-'] ?? null;
            $rec = $model ? $model::visibleTo($user)->where('number', $m[1])->first() : null;
            if (! $rec) {
                return null;
            }
            $records[] = $rec;
        }
        $kind = strtok($records[0]->number, '-').'-';
        // "Hansı fakturalar hələ ödənilməyib?", "which orders…": records in the plural are a new list, not one of these.
        if (preg_match('~ (?:\S+l[ae]r(?:i|in|im|imiz|e|a|de|da|den|dan)?|orders|invoices|contracts|rfqs|requests|счета|сч[её]тов|заказы|заказов|договоры|договоров|запросы|запросов|заявки|заявок) ~u', $q)) {
            return null;
        }
        $not = (bool) preg_match('~ (?:not|never|no|yet|ещ[её] не|не|ни разу|\w+(?:me|ma)(?:yib|yan|mis|yen|mamis|memis)\w*|\w+(?:ılmay|ilmey|ulmay|ülmey|ilmeyib|ilmemis)\w*) ~u', $q);
        // The states a word picks, by kind; a negated one picks the rest.
        $states = [
            '~ (?:active|current|in force|aktiv\w*|quvvede\w*|qüvvədə\w*|актив\w*|действующ\w*) ~u' => ['CT-' => ['active']],
            '~ (?:expired|ended|bitmis\w*|bitib|muddeti bit\w*|истек\w*|истёк\w*|закончил\w*) ~u' => ['CT-' => ['expired', 'terminated']],
            '~ (?:ready|hazir\w*|готов\w*) ~u' => ['MO-' => ['ready']],
            '~ (?:cancel\w*|legv\w*|отмен\w*) ~u' => ['PO-' => ['cancelled'], 'MO-' => ['cancelled'], 'RFQ-' => ['cancelled'], 'REQ-' => ['cancelled']],
            '~ (?:draft\w*|qaralama\w*|черновик\w*) ~u' => ['PO-' => ['draft'], 'RFQ-' => ['draft'], 'CT-' => ['draft'], 'REQ-' => ['draft']],
            '~ (?:deliver\w*|arriv\w*|catdiril\w*|catdirilma\w*|teslim\w*|tehvil\w*|gelib|gelmeyib|доставлен\w*|достав\w*|привез\w*|пришел|пришёл|пришл\w*) ~u' => ['PO-' => ['delivered', 'invoiced'], 'MO-' => ['delivered']],
            '~ (?:paid|odenil\w*|odenmis\w*|odenib|odenmeyib|оплачен\w*|оплатил\w*|оплачива\w*) ~u' => ['INV-' => ['paid']],
            '~ (?:award\w*|won|winner|qalib\w*|udub|присужд\w*|выигр\w*|победил\w*) ~u' => ['RFQ-' => ['awarded']],
            '~ (?:open|acig|aciq|открыт\w*) ~u' => ['RFQ-' => ['open']],
            '~ (?:placed|verilib|оформлен\w*|размещ\w*) ~u' => ['MO-' => ['placed']],
            '~ (?:confirmed|accepted|tesdiqlen\w*|qebul\w*|подтвержд\w*|принят\w*) ~u' => ['MO-' => ['confirmed'], 'PO-' => ['acknowledged']],
        ];
        $pick = null;
        $rest = $q;
        // A list of one: "когда его доставят?", "niyə ləğv olunub?" ask a field of that record, whatever state word is in it.
        if (count($records) === 1) {
            $states = [];
            $pick = $records;
        }
        foreach ($states as $re => $byKind) {
            if (isset($byKind[$kind]) && preg_match($re, $q)) {
                $in = $byKind[$kind];
                // "not yet delivered" also leaves out what was cancelled; "unpaid" what was rejected.
                $out = ['PO-' => ['cancelled'], 'MO-' => ['cancelled'], 'INV-' => ['rejected']][$kind] ?? [];
                $pick = array_values(array_filter($records, fn ($r) => $not ? ! in_array($r->status, [...$in, ...$out], true) : in_array($r->status, $in, true)));
                $rest = (string) preg_replace($re, ' ', $q);
                break;
            }
        }
        // "the latest one", "sonuncusu", "последний"; "the first one", "ilki", "первый": by the date it was made, among those
        // the state picked ("кто победил в последнем?" - "победил" is then the field asked, not the pick).
        $pool = $pick ?: $records;
        if (preg_match('~ (?:last|latest|newest|most recent|son|sonuncu\w*|en son\w*|en yeni\w*|последн\w*|новейш\w*|самый новый) ~u', $q)) {
            [$pick, $rest] = [[collect($pool)->sortByDesc('created_at')->first()], $q];
        } elseif (preg_match('~ (?:first|earliest|oldest|ilk\w*|birinci\w*|en kohne\w*|перв\w*|самый старый) ~u', $q)) {
            [$pick, $rest] = [[collect($pool)->sortBy('created_at')->first()], $q];
        }
        // "where does it go?", "o sifarişi hara aparmalıyam?", "а это по какому запросу?": the one record of a one-row list,
        // when the question points at it or names a state; a list of one said with neither is left to the steps below.
        if (count($records) === 1 && ! preg_match('~ (?:it|its|that|this|that one|this one|the one|o|onu|onun|ona|bu|bunu|bunun|hemin|его|её|ее|него|неё|нее|ней|ему|она|он|оно|это|этот|эта|тот|та|that order|o sifaris\w*|\S+(?:mis|mus|ilib|ulub|ılıb|olunub|olub)|\S+(?:ный|нный|енный|анный)) ~u', $q)) {
            return null;
        }
        if (! $pick || count($pick) !== 1) {
            return null;
        }
        $number = $pick[0]->number;
        // The field asked, without the words that picked the record ("доставленный" is which one, "когда оформлен" what).
        $fields = fn (string $text) => ($f = app(AskFields::class)->answer($user, $number.' '.$text, $lang)) && ($f['confident'] ?? true) && ! empty($f['ctx']['fields']) ? $f : null;
        $a = $fields($rest) ?? $fields($question);
        $a ??= ($card = $this->record($user, $number, $lang)) && $card['confident'] ? $card : null;

        return $a;
    }

    private function factOfPrevious(User $user, string $question, string $lang): ?array
    {
        // As typed: the vocabulary may have read a phrase as another word.
        $question = $this->asking !== '' ? $this->asking : $question;
        $q = ' '.self::fold($question).' ';
        $back = (bool) preg_match('~ (it|its|this one|that one|them|onu|onun|ona|bunu|bunun|bes|его|её|ее|него|нее|неё|а|и) ~u', str_replace(['?', ',', '.', '!'], ' ', $q));
        $specific = false;
        $any = false;
        foreach (self::ASKED as $label => $cues) {
            foreach ($cues as $cue) {
                if (str_contains($q, ' '.self::fold($cue))) {
                    $any = true;
                    $specific = $specific || ! in_array($cue, ['who', 'kim ', 'кто', 'whose', 'kimin', 'чей', 'чья', 'чьё', 'where is', 'harada', 'где'], true);
                }
            }
        }
        // "Which orders are late?" after one invoice asks for many records again, not for the invoice's order.
        $many = (bool) preg_match('~ (?:orders|invoices|contracts|requests|quotes|quotations|sifarisler\w*|fakturalar\w*|qaimeler\w*|muqavileler\w*|sorgular\w*|заказы|заказов|сч[её]та|сч[её]тов|договоры|договоров|заявки|заявок) ~u', $q);
        if (! $any || ($many && ! $back) || ! ($back || ($specific && count(self::words($question)) <= 4))) {
            return null;
        }
        $prev = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', self::since())->latest('id')->first();
        if (! $prev) {
            return null;
        }
        $number = self::previousNumber($prev, $q);
        if (! $number || ! ($rec = $this->record($user, $number, $lang)) || ! $rec['confident'] || ! ($rk = app(AskKnowledge::class)->rkOf($number))) {
            return null;
        }
        $a = $this->asked($user, $question, $lang, $rec, $rk);

        return isset($a['ctx']['asked']) ? $a : null;
    }

    /**
     * The document a follow-up is about: the number of the last question or of its answer's title; when the follow-up
     * names another kind of document ("o sifarişin təchizatçısı", "the invoice of it"), a number of that kind the answer gave.
     */
    public static function previousNumber(AssistantMessage $prev, string $folded): ?string
    {
        // "each contract", "hər müqavilənin", "по каждому договору" ask about all of them, never the one shown last.
        if (preg_match('~(?:^| )(?:each|every|her bir|her|hamisinin|hamisi|каждо\w*|кажд\w*|всем|всех)(?: |$)~u', ' '.$folded.' ')) {
            return null;
        }
        $re = '~\b([A-Za-z]{2,4}-[A-Za-z0-9]+(?:-[A-Za-z0-9]+)*)\b~';
        $answer = (array) $prev->answer;
        $first = [(string) $prev->question, (string) ($answer['title'] ?? '')];
        $all = [];
        // A table of one row ("any of my invoices waiting for payment?" → one invoice) names its record too.
        $rows = (array) ($answer['table']['rows'] ?? []);
        $single = count($rows) === 1 ? (string) json_encode(array_slice((array) $rows[0], 0, 1), JSON_UNESCAPED_UNICODE) : '';
        foreach ([...$first, (string) json_encode([$answer['text'] ?? [], $answer['facts'] ?? [], $answer['points'] ?? []], JSON_UNESCAPED_UNICODE), $single] as $text) {
            preg_match_all($re, $text, $m);
            foreach ($m[1] as $n) {
                if (preg_match('~\d~', $n) && ! in_array(strtoupper($n), $all, true)) {
                    $all[] = strtoupper($n);
                }
            }
        }
        $own = null;
        foreach ($first as $text) {
            if (preg_match($re, $text, $m) && preg_match('~\d~', $m[1])) {
                $own = strtoupper($m[1]);
                break;
            }
        }
        // Figures that singled out one record ("the biggest: PO-…") are about that record next.
        if ($own === null && ! empty($answer['ctx']['record']) && in_array(strtoupper((string) $answer['ctx']['record']), $all, true)) {
            $own = strtoupper((string) $answer['ctx']['record']);
        }
        $kinds = ['PO-' => 'order|sifarisin|sifarisinin|заказа|заказе|заказу|заказ', 'INV-' => 'invoice|fakturanin|fakturasinin|qaimenin|сч[её]та|сч[её]т', 'CT-' => 'contract|muqavilenin|договора|договор', 'RFQ-' => 'rfq|rfqnin|sorgunun|запроса|запрос'];
        foreach ($kinds as $prefix => $words) {
            // Pointed at: "o sifarişin", "that order", "этого заказа", "of the invoice".
            $pointed = '~ (?:o|bu|həmin|hemin|that|this|the|its|этого|этот|того|тот|том|этом|его) (?:'.$words.') | (?:sifarisin|fakturanin|muqavilenin|sorgunun) ~u';
            if ($own !== null && ! str_starts_with($own, $prefix) && preg_match($pointed, $folded) && ($hit = array_values(array_filter($all, fn ($n) => str_starts_with($n, $prefix))))) {
                return $hit[0];
            }
        }
        // An answer about one record without its number in the title ("Open tasks: 1 - deliver MO-…"): that record.
        if ($own === null && count($all) === 1) {
            // "When did I do the last one?" after the tasks: the task's own time, which the figures say, not its order's.
            if (($answer['ctx']['args']['entity'] ?? null) === 'task' && preg_match('~ (?:when|ne vaxt|nece vaxt|когда) ~u', ' '.$folded.' ')
                && ! preg_match('~ (?:orders?|sifaris\w*|заказ\w*) ~u', ' '.$folded.' ')) {
                return null;
            }
            return $all[0];
        }

        return $own;
    }

    /** Whether the open conversation's last question was about the work: a document number or a thing of 48Source. */
    private function workBefore(User $user): bool
    {
        $prev = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', self::since())->latest('id')->first();
        if (! $prev || in_array($prev->kind, ['limit', 'talk'], true)) {
            return false;
        }
        $text = (string) $prev->question;

        return (bool) preg_match('~\b[A-Za-z]{2,4}-[A-Za-z0-9-]*\d~', $text) || AskVocabulary::aboutWork(AskVocabulary::fold($text));
    }

    /** "Where is PO-2026-0007?" */
    public function record(User $user, string $question, string $lang): ?array
    {
        if (! preg_match('~\b([A-Za-z]{2,4}-[A-Za-z0-9]+(?:-[A-Za-z0-9]+)*)\b~', $question, $m) || ! preg_match('~\d~', $m[1])) {
            return null;
        }
        $number = strtoupper($m[1]);
        foreach (self::TYPES as $type => [$model, $show, , $module, $label]) {
            if (! $user->allowed($module)) {
                continue;
            }
            $row = $model::visibleTo($user)->where('number', $number)->first();
            if (! $row) {
                continue;
            }
            $status = $model::STATUSES[$row->status] ?? $row->status;
            $a = $this->blank($lang, 'record', $number.' - '.$this->say($label, $lang));
            $a['topic'] = $type;
            $a['text'][] = $this->say('Status: :status.', $lang, [':status' => $this->say($status, $lang)]);
            foreach ($this->book($user)['statuses'] as $group) {
                foreach ($group['rows'] as $r) {
                    if ($group['name'] === $label && $r[0] === $status) {
                        $a['text'][] = $this->say($r[1], $lang);
                    }
                }
            }
            if (isset($row->title) && $row->title) {
                $a['points'][] = (string) $row->title;
            }
            // The figures a person asks about first: who, how much, by when.
            $a['facts'] = [];
            $cents = $row->total_cents ?? $row->ceiling_cents ?? $row->budget_cents ?? null;
            // The budget of a request is the buyer's own: "Not shown to suppliers" on the request form.
            if ($cents !== null && ! ($row instanceof Rfq && ! $user->isSourcing())) {
                $a['facts'][] = [$this->say($row instanceof Contract ? 'Ceiling' : ($row instanceof Rfq ? 'Budget' : 'Amount'), $lang), \App\Support\Money::format((int) $cents, (string) ($row->currency ?? 'USD'))];
            }
            if (($row->supplier_id ?? null) && $user->role !== 'supplier') {
                $a['facts'][] = [$this->say('Supplier', $lang), (string) \App\Models\Supplier::whereKey($row->supplier_id)->value('name')];
            }
            foreach (['deadline_at' => 'Deadline', 'expected_at' => 'Expected', 'due_on' => 'Due', 'ends_on' => 'Ends', 'needed_by' => 'Needed by'] as $column => $name) {
                if ($row->getAttributes()[$column] ?? null) {
                    $a['facts'][] = [$this->say($name, $lang), \App\Support\UserTime::read($row->getAttributes()[$column])->format('d.m.Y')];
                }
            }
            if (in_array($type, ['rfq', 'order', 'invoice', 'contract', 'requisition'], true)) {
                $next = \App\Support\DocFlow::for($row, $user)['next'] ?? null;
                if (is_string($next) && $next !== '') {
                    $a['text'][] = $this->say('Next stage: :step', $lang, [':step' => $this->say($next, $lang)]);
                }
            }
            $a['points'][] = $this->say('Last change: :date', $lang, [':date' => $row->updated_at->format('d.m.Y H:i')]);
            $a['links'][] = [$this->say('Open :name', $lang, [':name' => $number]), route($show, ['number' => $number])];

            return $a;
        }
        $a = $this->blank($lang, 'record', $number);
        $a['confident'] = false;
        $a['text'][] = $this->say('I could not find :number among the records you can see. Check the number, or ask the owner of the document to share it.', $lang, [':number' => $number]);

        return $a;
    }

    /** Greetings, thanks and "who are you". */
    private function talk(User $user, string $question, string $lang): ?array
    {
        $q = self::plain($question);
        $short = count(self::words($question)) <= 4;
        // Only when nothing else is asked: "salam, problem var" and "здравствуйте мне нужен отчёт" are questions.
        $alone = fn (string $re) => ! self::smart() || AskTalk::onlyTalk((string) preg_replace($re, ' ', $q));
        $greet = '~ (hi|hello|hey|good morning|good afternoon|good evening|salam|salamlar|sabahiniz xeyir|привет|здравствуйте|добрый день|доброе утро|добрый вечер) ~u';
        if ($short && preg_match($greet, $q) && $alone($greet)) {
            $a = $this->blank($lang, 'talk', $this->say('Hello, :name.', $lang, [':name' => explode(' ', $user->name)[0]]));
            $a['intent'] = 'greet';
            $a['text'][] = $this->say('Ask me how to do something in 48Source, what a status means, where a document is, or what is waiting for you.', $lang);

            return $this->starters($user, $a, $lang);
        }
        $thanks = '~ (thanks|thank you|thx|cox sag ol|sag ol|sagol|tesekkur|tesekkurler|minnetdaram|спасибо|благодарю) ~u';
        if ($short && preg_match($thanks, $q) && $alone($thanks)) {
            $a = $this->blank($lang, 'talk', $this->say('You are welcome.', $lang));
            $a['intent'] = 'thanks';

            return $a;
        }
        // "What can I do here?": what this person's role is for, and where to start. Not "what can you do", and not a
        // question of its own that ends in "where do I start" ("I need to recount the stock, where do I start?").
        $roleRe = '~ (what can i do|what am i able to do|what can i use|what is my role|what does my role|my role|what do i do here|where do i start|where should i start|how do i start|burada ne ede bilerem|ne ede bilerem|ne ede bilirem|menim rolum|rolum ne|haradan baslayim|neden baslayim|что я могу|что могу|что мне доступно|моя роль|какая у меня роль|с чего начать|что я здесь могу) ~u';
        if (preg_match($roleRe, $q) && count(self::words((string) preg_replace($roleRe, ' ', $q))) <= 3) {
            $info = collect(HandbookContent::ROLE_INFO)->firstWhere(0, $user->role);
            $a = $this->blank($lang, 'role', $this->say('What you can do as :role', $lang, [':role' => $this->say($user->roleLabel(), $lang)]));
            $a['topic'] = 'role:'.$user->role;
            if ($info) {
                $a['text'][] = $this->say($info[1], $lang).' '.$this->say($info[2], $lang);
            }
            $first = $this->book($user)['first'];
            if ($first) {
                $a['text'][] = $this->say('Where to start', $lang).':';
                foreach ($first as $f) {
                    $a['points'][] = $this->say($f[0], $lang);
                }
            }
            $a['links'][] = [$this->say('Open the handbook', $lang), route('handbook')];

            return $this->starters($user, $a, $lang);
        }
        if (preg_match('~ (who are you|what are you|what can you do|what do you do|help me|help|i need help|sen ne bacarirsan|ne bacarirsan|mene komek et|komek et|komek|kim sen|помоги мне|помоги|помощь|что ты можешь|are you (an )?ai|sen kimsen|siz kimsiniz|ne ede bilirsen|ne ede bilersen|suni intellekt|кто ты|кто вы|что ты умеешь|что вы умеете|ты ии|искусственный интеллект) ~u', $q)
            || $this->asksAbilities($question)
            // "Are you a bot?", "sən robotsan?", "ты бот?": what the helper is.
            || ($short && preg_match('~ (are you|r u|you are) (a |an )?(bot|robot|human|person|real person|machine) | (bot|robot)(san|sen|sunuz|musan|mısan|misan)? (yoxsa|ya) | (botsan|robotsan|botsunuz|robotsunuz|insansan|insansiniz) | bot san | (ты|вы) (бот|робот|человек) ~u', $q))) {
            return $this->abilities($lang);
        }

        return null;
    }

    /**
     * "nə bacarırsan?", "sən nə edə bilərsən?", "what are you capable of?": being able to do something, said to the
     * helper, in a short message that names nothing of 48Source. From the synonym file, so every language and every
     * spelling is read the same way. "Mən nə edə bilərəm?" (what can I do) is the role answer instead.
     */
    private function asksAbilities(string $question): bool
    {
        $m = AskMeaning::read($question);
        $frame = AskLexicon::frame(self::fold($question));
        if (! in_array('can_do', $m['meanings'], true) || $frame['a'] || $frame['o'] || count(self::words($question)) > 7) {
            return false;
        }

        return $m['person'] !== 1 && ($m['person'] === 2 || in_array('you', $m['meanings'], true));
    }

    /**
     * "Are you there?", "buradasan?", "ты здесь?" (presence) and "can you understand me?", "məni başa düşürsən?",
     * "ты меня понимаешь?" (understand): said to the helper, short, naming nothing of 48Source and asking no
     * what/how/where. From the synonym file, so every language and spelling is read the same way.
     */
    private function presence(User $user, string $question, string $lang): ?array
    {
        if (count(self::words($question)) > 6) {
            return null;
        }
        $m = AskMeaning::read($question);
        $has = fn (string $x) => in_array($x, $m['meanings'], true);
        $toYou = $m['person'] === 2 || $has('you');
        $frame = AskLexicon::frame(self::fold($question));
        if (! $toYou || $frame['a'] || $frame['o'] || $has('can_do')
            || preg_match('~ (how|what|where|why|when|which|who|nece|ne|nə|harada|niye|niyə|hansi|kim|как|что|где|почему|когда|кто) ~u', self::plain($question))) {
            return null;
        }
        $intent = $has('understand') ? 'understand' : ($has('here') ? 'presence' : null);
        if (! $intent) {
            return null;
        }
        // "Sən məni başa düşmürsən", "you don't understand me", "ты меня не понимаешь": not a question but a complaint.
        if ($intent === 'understand' && preg_match('~ (dont|do not|doesnt|never|не) | \w*(dusmur|dusmursen|dusmursunuz|anlamir|anlamirsan|qanmir|qanmirsan)\w* ~u', self::plain($question))) {
            $intent = 'frustration';
        }
        $r = AskTalk::reply($user, [$intent], $lang);
        $a = $this->blank($lang, 'talk', $r['title']);
        $a['text'] = $r['text'];
        $a['intent'] = $intent;

        return $this->starters($user, $a, $lang);
    }

    /**
     * "başqa nələr vacibdir?", "what else is important?": more of something important, naming nothing. Too open to
     * answer, so the helper asks back with what it can check for this role; after the waiting list, not that again.
     */
    private function whatElse(User $user, string $question, string $lang): ?array
    {
        if (count(self::words($question)) > 6) {
            return null;
        }
        $m = AskMeaning::read($question);
        $has = fn (string $x) => in_array($x, $m['meanings'], true);
        $frame = AskLexicon::frame(self::fold($question));
        if (! $has('other') || ! ($has('important') || $has('duty') || $has('waiting')) || $frame['a'] || $frame['o']) {
            return null;
        }
        $last = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', self::since())->latest('id')->value('kind');
        $a = $this->blank($lang, 'clarify', $this->say('What would you like to check?', $lang));
        $a['confident'] = false;
        $a['intent'] = 'what_else';
        $a['text'][] = $this->say('Here is what I can look at for you. Pick one, or tell me which documents you mean.', $lang);
        $offer = $this->starters($user, $this->blank($lang, 'talk', ''), $lang)['more'];
        $waiting = $this->say('What is waiting for me?', $lang);
        // Figures first, then the waiting list (unless it was just shown), then the processes of the role.
        $first = array_values(array_filter($offer, fn ($o) => $o !== $waiting && ! in_array($o, array_slice($offer, 0, 3), true)));
        $a['more'] = array_slice(array_values(array_unique(array_merge($first, $last === 'waiting' ? [] : [$waiting], array_slice($offer, 0, 3)))), 0, 4);

        return count($a['more']) >= 2 ? $a : null;
    }

    /**
     * When the handbook found no sure answer, the route classifier of the semantic service may know what kind of
     * message it was: small talk gets a friendly reply, a question for figures gets the figures to choose from, a
     * subject outside 48Source is said to be outside, and a vague one gets the nearest topics as a question. A sure
     * answer is never changed, and without the service nothing happens.
     */
    private function routed(User $user, string $question, string $lang, array $a): array
    {
        if ($a['confident'] || ! self::smart() || ! AskSemantic::enabled() || ! in_array($a['route'] ?? null, ['abstain', 'doubt'], true)) {
            return $a;
        }
        $r = app(AskSemantic::class)->route($question, $lang);
        if (! $r || empty($r['sure'])) {
            return $a;
        }
        $a['ctx']['router'] = ['route' => $r['route'], 'p' => $r['p']];
        $route = $r['route'];
        // A message that names something of 48Source or asks how, where or when is not small talk, whatever the classifier
        // says ("teze mal nece qoyum", "which ordersare late"): the nearest topics are offered as a question instead.
        // What was typed decides, not the spelling-corrected words (a nonsense word may be "corrected" into one of the handbook).
        if ($route === 'talk' && $this->asksSomething($this->asking !== '' ? $this->asking : $question)) {
            $route = 'clarify';
        }
        switch ($route) {
            case 'talk':
                $t = $this->blank($lang, 'talk', AskTalk::one(AskTalk::data()['replies']['greet']['offer'][$lang] ?? 'How can I help you today?'));
                $t['intent'] = 'chat';
                $t['text'][] = $this->say('Ask me how to do something in 48Source, what a status means, where a document is, or what is waiting for you.', $lang);
                $t['ctx']['router'] = $a['ctx']['router'];

                return $this->starters($user, $t, $lang);
            case 'data':
                $offer = $this->starters($user, $this->blank($lang, 'talk', ''), $lang)['more'];
                $figures = array_values(array_slice($offer, 3));
                if (count($figures) < 2) {
                    return $a;
                }
                $c = $this->blank($lang, 'clarify', $this->say('Which figures do you need?', $lang));
                $c['confident'] = false;
                $c['intent'] = 'figures';
                $c['text'][] = $this->say('I can count and sum the records you can see. Pick one, or name the documents and the period.', $lang);
                $c['more'] = array_slice($figures, 0, 4);
                $c['ctx']['router'] = $a['ctx']['router'];

                return $c;
            case 'oos':
                if ($a['kind'] === 'clarify' && isset($a['ctx']['ens'])) {
                    // The ensemble's question back is about handbook topics; a subject outside 48Source gets no such choices.
                    $a = array_merge($a, ['kind' => 'unknown', 'title' => $this->say('I am not sure about that.', $lang), 'more' => [], 'choices' => [], 'route' => 'abstain',
                        'text' => [$this->say('I could not find it in the handbook. Try other words, or open the handbook.', $lang)], 'links' => [[$this->say('Open the handbook', $lang), route('handbook')]]]);
                }
                if ($a['kind'] === 'unknown') {
                    $a['intent'] = 'oos';
                    array_unshift($a['text'], $this->say('This is outside what I can help with in 48Source.', $lang));
                }

                return $a;
            case 'clarify':
                if ($a['kind'] === 'unknown' && count($a['more']) >= 2) {
                    $a['kind'] = 'clarify';
                    $a['title'] = $this->say('Which of these do you mean?', $lang);
                    $a['text'] = [$this->say('Pick one of these topics, or ask in other words.', $lang)];
                }

                return $a;
        }

        return $a;
    }

    /**
     * Whether a message asks about something: it names an action or a document of 48Source, asks how, where, when,
     * which or why, or says something does not work. Such a message is never answered with small talk alone.
     */
    private function asksSomething(string $question): bool
    {
        $frame = AskLexicon::frame(self::fold($question));
        if ($frame['a'] || $frame['o']) {
            return true;
        }

        return (bool) preg_match('~ (how|where|when|which|why|what|nece|necə|harada|harda|haradan|ne vaxt|niye|niyə|hansi|hansı|neyi|kim|как|где|когда|какие|какой|какая|почему|что|кто|сколько|problem\w*|trouble|not work\w*|doesnt work|does not work|islemir|işləmir|isleyir|işləyir|alinmir|alınmır|olmur|не работает|не получается|проблем\w*|ошибк\w*|error) ~u', self::plain($question));
    }

    /**
     * "Bu niyə işləmir?", "it does not work", "ничего не работает": something does not work and nothing is named. No
     * topic can be the answer, so the helper says sorry and asks what it is, with the main subjects of the role to pick.
     */
    private function broken(User $user, string $question, string $lang): ?array
    {
        $plain = self::plain(AskTalk::tidy(self::plain($question)));
        if (count(self::words($question)) > 6 || ! preg_match('~ (islemir|isleyir mi|islemeyir|gondere bilmirem|ede bilmirem|acilmir|not working|doesnt work|does not work|dont work|do not work|didnt work|isnt working|is not working|broken|не работает|не работают|не пашет|не получается|не открывается|сломал\w*) ~u', $plain)) {
            return null;
        }
        $frame = AskLexicon::frame(self::fold($question));
        if ($frame['o'] || preg_match('~[A-Za-z]{2,4}-\d~', $question)) {
            return null;
        }
        $a = $this->blank($lang, 'clarify', $this->say('Sorry that it does not work. What does not work?', $lang));
        $a['confident'] = false;
        $a['intent'] = 'broken';
        $a['text'][] = $this->say('Tell me the page or the document, and what you did. Or pick one of these.', $lang);
        $a['more'] = array_slice($this->starters($user, $this->blank($lang, 'clarify', ''), $lang)['more'], 0, 4);
        $a['links'][] = [$this->say('Open the handbook', $lang), route('handbook')];

        return $a;
    }

    /** What the helper can do. */
    private function abilities(string $lang): array
    {
        $a = $this->blank($lang, 'talk', $this->say('The helper of 48Source', $lang));
        $a['intent'] = 'who';
        $a['text'][] = $this->say('I answer from the handbook, from answers your administrator taught me and from the records you are allowed to see.', $lang);
        $a['text'][] = $this->say('I am not an AI model. I run inside 48Source and nothing you type is sent anywhere else.', $lang);
        $a['points'] = [$this->say('Figures from your records: spend, invoices to pay, late orders, contracts that end, budgets, prices paid', $lang), $this->say('How to do something, step by step', $lang), $this->say('What a status or a term means', $lang), $this->say('Where a document is, by its number', $lang), $this->say('How many documents are in a status', $lang), $this->say('What is waiting for you', $lang)];

        return $a;
    }

    /** A few first questions for this role. */
    public function starters(User $user, array $a, string $lang): array
    {
        $book = $this->book($user);
        foreach (array_slice($book['processes'], 0, 3) as $p) {
            $a['more'][] = $this->say($p['name'], $lang);
        }
        $a['more'][] = $this->say('What is waiting for me?', $lang);
        foreach (['invoices' => 'Overdue invoices', 'orders' => 'Late orders', 'spend' => 'Spend this month', 'contracts' => 'Contracts that end soon'] as $module => $ask) {
            if ($user->allowed($module) && ($user->isSourcing() || $user->role === 'supplier' && $module !== 'spend')) {
                $a['more'][] = $this->say($ask, $lang);
            }
        }

        return $a;
    }

    /**
     * The documents that wait for this person, each with what to do, by when and a link, the most urgent first: past
     * dates first, then the nearest, then the ones without a date. Only records this person can see.
     *
     * @return array<int, array{0:string,1:string,2:?\Illuminate\Support\Carbon,3:string}> [what to do (English, with :number
     *     and :date when there is a date), number, due, url]
     */
    public function urgent(User $user): array
    {
        $rows = [];
        // $dated says it with the date, $plain without one.
        $add = function (string $dated, string $plain, $row, ?string $due, string $route) use (&$rows) {
            if (Route::has($route)) {
                $rows[] = [$due ? $dated : $plain, $row->number, $due ? \App\Support\UserTime::read($due) : null, route($route, ['number' => $row->number])];
            }
        };
        $raw = fn ($row, string $col) => $row->getAttributes()[$col] ?? null;
        $supplier = in_array($user->role, ['supplier', 'supplier_worker'], true) && $user->supplier_id !== null;
        if ($supplier) {
            if ($user->allowed('rfqs')) {
                $open = Rfq::visibleTo($user)->where('status', 'open')->where('deadline_at', '>=', \App\Support\UserTime::now())
                    ->whereDoesntHave('quotes', fn ($q) => $q->where('supplier_id', $user->supplier_id)->whereIn('status', ['submitted', 'won', 'lost']))
                    ->orderBy('deadline_at')->limit(8)->get();
                foreach ($open as $r) {
                    $add('Send a quotation for :number by :date', 'Send a quotation for :number', $r, $raw($r, 'deadline_at'), 'rfqs.show');
                }
            }
            if ($user->allowed('orders')) {
                foreach (PurchaseOrder::visibleTo($user)->where('status', 'issued')->orderBy('id')->limit(8)->get() as $o) {
                    $add('Acknowledge order :number; delivery is due :date', 'Acknowledge order :number', $o, $raw($o, 'expected_at'), 'orders.show');
                }
                foreach (PurchaseOrder::visibleTo($user)->whereIn('status', ['acknowledged', 'in_transit'])->orderBy('expected_at')->limit(8)->get() as $o) {
                    $add('Deliver order :number by :date', 'Deliver order :number', $o, $raw($o, 'expected_at'), 'orders.show');
                }
            }
            if ($user->allowed('invoices')) {
                foreach (Invoice::visibleTo($user)->whereIn('status', ['disputed', 'rejected'])->where('updated_at', '>=', \App\Support\UserTime::now()->subDays(30))->latest('id')->limit(5)->get() as $i) {
                    $add('Correct invoice :number', 'Correct invoice :number', $i, null, 'invoices.show');
                }
            }
        } elseif ($user->isSourcing()) {
            if ($user->allowed('requisitions', 'A')) {
                foreach (Requisition::visibleTo($user)->where('status', 'pending')->orderBy('needed_by')->limit(8)->get() as $r) {
                    $add('Decide on requisition :number, needed by :date', 'Decide on requisition :number', $r, $raw($r, 'needed_by'), 'requisitions.show');
                }
            }
            if ($user->allowed('rfqs')) {
                foreach (Rfq::visibleTo($user)->where('status', 'open')->whereBetween('deadline_at', [\App\Support\UserTime::now(), \App\Support\UserTime::now()->addDays(3)])->orderBy('deadline_at')->limit(8)->get() as $r) {
                    $add('Request :number closes on :date', 'Request :number closes soon', $r, $raw($r, 'deadline_at'), 'rfqs.show');
                }
                // Without a date of their own: the three closed most recently, the rest are in the count below.
                foreach (Rfq::visibleTo($user)->where('status', 'closed')->latest('deadline_at')->limit(3)->get() as $r) {
                    $add('Award request :number', 'Award request :number', $r, null, 'rfqs.show');
                }
            }
            if ($user->allowed('invoices')) {
                foreach (Invoice::visibleTo($user)->whereIn('status', ['submitted', 'matched', 'disputed'])->orderBy('due_on')->limit(8)->get() as $i) {
                    $add('Check invoice :number, due :date', 'Check invoice :number', $i, $raw($i, 'due_on'), 'invoices.show');
                }
            }
            if ($user->allowed('contracts')) {
                foreach (Contract::visibleTo($user)->where('status', 'active')->whereBetween('ends_on', [\App\Support\UserTime::now()->toDateString(), \App\Support\UserTime::now()->addDays(30)->toDateString()])->orderBy('ends_on')->limit(5)->get() as $c) {
                    $add('Contract :number ends on :date', 'Contract :number ends soon', $c, $raw($c, 'ends_on'), 'contracts.show');
                }
            }
        }
        usort($rows, fn ($a, $b) => [$a[2] === null, $a[2]?->getTimestamp() ?? 0] <=> [$b[2] === null, $b[2]?->getTimestamp() ?? 0]);

        return array_slice($rows, 0, 8);
    }

    /** Work that waits for this person, with the numbers of today. @return array<int, array{0:string,1:int,2:string}> */
    public function queue(User $user): array
    {
        $rows = [];
        $add = function (string $label, int $n, string $route, array $params = []) use (&$rows) {
            if ($n > 0 && Route::has($route)) {
                $rows[] = [$label, $n, route($route, $params)];
            }
        };
        if ($user->isSourcing()) {
            $add('Approvals waiting for your decision', app(ApprovalService::class)->inbox($user)->count(), 'approvals.index');
            if ($user->allowed('requisitions', 'A')) {
                $add('Requisitions awaiting approval', Requisition::visibleTo($user)->where('status', 'pending')->count(), 'requisitions.index', ['status' => 'pending']);
            }
            if ($user->allowed('rfqs')) {
                $add('Requests closed and ready to award', Rfq::visibleTo($user)->where('status', 'closed')->count(), 'rfqs.index', ['status' => 'closed']);
                $add('Requests that close within 3 days', Rfq::visibleTo($user)->where('status', 'open')->whereBetween('deadline_at', [\App\Support\UserTime::now(), \App\Support\UserTime::now()->addDays(3)])->count(), 'rfqs.index', ['status' => 'open']);
            }
            if ($user->allowed('orders')) {
                $add('Draft orders not issued yet', PurchaseOrder::visibleTo($user)->where('status', 'draft')->count(), 'orders.index', ['status' => 'draft']);
            }
            if ($user->allowed('invoices')) {
                $add('Invoices to check', Invoice::visibleTo($user)->whereIn('status', ['submitted', 'matched', 'disputed'])->count(), 'invoices.index');
            }
        } elseif ($user->role === 'supplier') {
            if ($user->allowed('rfqs')) {
                // Only requests still before their deadline can take a quotation.
                $add('Open requests you can quote on', Rfq::visibleTo($user)->where('status', 'open')->where('deadline_at', '>=', \App\Support\UserTime::now())->count(), 'rfqs.index', ['status' => 'open']);
            }
            if ($user->allowed('orders')) {
                $add('Orders to acknowledge', PurchaseOrder::visibleTo($user)->where('status', 'issued')->count(), 'orders.index', ['status' => 'issued']);
                $add('Orders to deliver', PurchaseOrder::visibleTo($user)->whereIn('status', ['acknowledged', 'in_transit'])->count(), 'orders.index');
            }
        } elseif ($user->allowed('marketplace')) {
            $add('Marketplace orders in progress', MarketOrder::visibleTo($user)->whereIn('status', ['placed', 'confirmed', 'ready'])->count(), 'market.orders.index');
        }
        $add('Unread notifications', $user->unreadNotifications()->count(), 'notifications.index');

        return $rows;
    }

    /** "And then?" after an answer about a step: the next step of the same process. */
    private function followUp(User $user, string $question, string $lang): ?array
    {
        if (count(self::words($question)) > 4 || ! preg_match('~ (next|then|and then|what next|after that|what then|sonra|novbeti|daha sonra|bes sonra|дальше|что дальше|потом|затем|а потом) ~u', self::plain($question))) {
            return null;
        }
        $last = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', self::since())->latest('id')->first();
        $ctx = $last?->answer['ctx'] ?? null;
        $docs = $this->index($user, $lang)['docs'];
        if (! $ctx || ! isset($ctx['proc'], $ctx['i'], $docs['process:'.$ctx['proc']])) {
            return null;
        }
        $id = 'step:'.$ctx['proc'].':'.($ctx['i'] + 1);
        if (! isset($docs[$id])) {
            $a = $this->blank($lang, 'talk', $this->say('That was the last step.', $lang));
            $a['more'][] = $docs['process:'.$ctx['proc']]['show'];

            return $a;
        }

        return $this->compose($user, $id, $docs[$id], $lang);
    }

    /** "Show my open RFQs": the newest records of a kind, with links. */
    private function listing(User $user, string $question, string $lang): ?array
    {
        $q = self::plain($question);
        if (self::acting($question) || ! preg_match('~ (show|list|which|latest|recent|newest|last|my|open|goster|siyahi|hansi|son|menim|покажи|показать|список|какие|последние|мои) ~u', $q)) {
            return null;
        }
        // "Can suppliers see my draft RFQ?" asks who sees it, not for a list.
        if (self::smart() && preg_match('~ (suppliers?|vendors?|techizatci\w*|поставщик\w*) ~u', $q) && preg_match('~ (see|sees|visible|view|gor\w*|vidit|видят|видит|видно) ~u', $q)) {
            return null;
        }
        $stems = array_map(self::stem(...), self::words($question));
        foreach (self::TYPES as $type => [$model, $show, $list, $module, $label, $words]) {
            if (! $words || ! array_intersect($stems, $words) || ! $user->allowed($module)) {
                continue;
            }
            $status = $this->statusIn($model, $stems, $lang);
            $query = $model::visibleTo($user)->when($status, fn ($w) => $w->where('status', $status));
            $n = (clone $query)->count();
            $a = $this->blank($lang, 'list', $this->say($label, $lang).($status ? ' - '.$this->say($model::STATUSES[$status], $lang) : ''));
            $a['topic'] = $type;
            $a['text'][] = $n ? $this->say('Records you can see: :n. The newest are below.', $lang, [':n' => $n]) : $this->say('There are none.', $lang);
            foreach ($query->latest('id')->limit(6)->get() as $row) {
                $a['links'][] = [$row->number.' - '.$this->say($model::STATUSES[$row->status] ?? $row->status, $lang), route($show, ['number' => $row->number])];
            }
            $a['links'][] = [$this->say('Open the list', $lang), route($list, $status ? ['status' => $status] : [])];

            return $a;
        }

        return null;
    }

    /** The status of a record type named in a question, in English or in the language of the question. */
    private function statusIn(string $model, array $stems, string $lang): ?string
    {
        $status = null;
        foreach ($model::STATUSES as $key => $name) {
            foreach (array_unique([self::fold($name), self::fold($this->say($name, $lang))]) as $phrase) {
                $need = array_map(self::stem(...), self::words($phrase));
                if ($need && ! array_diff($need, $stems)) {
                    $status = $key;
                }
            }
        }

        return $status;
    }

    /** "What is waiting for me?" */
    private function waiting(User $user, string $question, string $lang): ?array
    {
        $q = self::plain($question);
        if (preg_match('~ (pick|yig\w*|собра\w*|собир\w*) ~u', $q) || (! preg_match('~(waiting for me|waits for me|my tasks|my work |to do|todo|what should i do|what do i have|meni ne gozleyir|ne gozleyir|menim islerim|tapsiriq|ne etmeliyem|ne etmeliyik| isim var|ne elemeliyem|bu ?gun ne|tecili ne var|tecili is|urgent|anything new|what.?s new|teze ne var|yeni ne var|mene (yeni )?ne gelib|cavab vermeli|что нового|что срочно|срочн\w* (дел|задач)|srocn\w* is|ждет меня|меня ждет|мои задачи|что мне делать|что нужно сделать|что у меня|мне нужно сделать)~u', $q) && ! $this->asksWaiting($question))) {
            return null;
        }
        $a = $this->blank($lang, 'waiting', $this->say('Waiting for you', $lang));
        // Each document first, with what to do and by when, the most urgent first; then the totals.
        $urgent = $this->urgent($user);
        if ($urgent) {
            $a['text'][] = $this->say('Most urgent first:', $lang);
        }
        foreach ($urgent as [$what, $number, $due, $url]) {
            $line = $this->say($what, $lang, [':number' => $number, ':date' => $due?->format('d.m.Y') ?? '']);
            if ($due && $due->lt(\App\Support\UserTime::now()->startOfDay())) {
                $line .= ' '.$this->say('(overdue)', $lang);
            }
            $a['points'][] = $line;
            $a['links'][] = [$this->say('Open :name', $lang, [':name' => $number]), $url];
        }
        foreach ($this->queue($user) as [$label, $n, $url]) {
            $a['points'][] = $this->say($label, $lang).': '.$n;
            $a['links'][] = [$this->say($label, $lang), $url];
        }
        if (! $a['points']) {
            $a['text'][] = $this->say('Nothing is waiting for you right now.', $lang);
            // Somewhere to go on from: the questions to start with, without the one just answered.
            $a = $this->starters($user, $a, $lang);
            $a['more'] = array_values(array_diff($a['more'], [$this->say('What is waiting for me?', $lang)]));
        }

        return $a;
    }

    /**
     * "ən vacib öhdəliklərim nələrdir bu gün üçün?", "what are my urgent tasks today?": work to do, with "important",
     * "today", "mine" or "waiting", and no how-to action ("how do I assign a task" is a handbook question).
     */
    private function asksWaiting(string $question): bool
    {
        $m = AskMeaning::read($question);
        $has = fn (string $x) => in_array($x, $m['meanings'], true);
        $want = ($has('duty') && ($has('important') || $has('today') || $m['mine'] || $has('waiting')))
            || ($has('important') && $has('today'))
            || ($has('waiting') && $m['mine']);

        return $want && ! AskLexicon::frame(self::fold($question))['a'];
    }

    /** "How many open RFQs do I have?" */
    private function count(User $user, string $question, string $lang): ?array
    {
        $q = self::plain($question);
        // In Azerbaijani "neçə" (how many) and "necə" (how) differ by one letter that people often leave out.
        // Typed without its letters "neçə" (how many) is "nece", like "necə" (how): "nece ... var?" (how many ... are there?) counts.
        $howMany = preg_match('~ nece ~u', $q) && preg_match('~ (var|vardir|varmi|qalib|qalibdir) $~u', $q) && ! AskLexicon::frame(self::fold($question))['a'];
        if (! $howMany && ! preg_match('~(how many|number of|count of|nece dene|ne qeder| sayi |сколько|количество|число )~u', $q) && ! preg_match('~\bneç[əe]\b~iu', (string) preg_replace('~\bbir\s+neç[əe]\b~iu', '', $question))) {
            return null;
        }
        // A period ("paid in July", "ilin birinci yarısında") is the figures' to count by; a count of every record would be another figure.
        if (app(AskStats::class)->namesPeriod($question)) {
            return null;
        }
        $stems = array_map(self::stem(...), self::words($question));
        foreach (self::TYPES as $type => [$model, , $list, $module, $label, $words]) {
            if (! $words || ! array_intersect($stems, $words) || ! $user->allowed($module)) {
                continue;
            }
            $status = $this->statusIn($model, $stems, $lang);
            // "pulu verilməyən", "not paid yet", "ещё не оплаченные": a status said with a negative is left out, which the
            // figures of AskStats read; a count of that status would be the opposite.
            if ($status && preg_match('~ (?:not|never|yet to|no|не|ни|hele|heç|hec)\s|n t |\pL(?:mayan|meyen|mamis|memis|mayib|meyib|madan|meden|ilmeyen|ilmayan)\b|\bun(?:paid|approved|delivered|signed|answered)\b|\bне(?:оплач|утвержд|доставл|подписан)\w*~u', ' '.self::fold($question).' ')) {
                return null;
            }
            $query = $model::visibleTo($user);
            $n = $status ? (clone $query)->where('status', $status)->count() : $query->count();
            $a = $this->blank($lang, 'count', $this->say($label, $lang).($status ? ' - '.$this->say($model::STATUSES[$status], $lang) : ''));
            $a['topic'] = $type;
            $a['text'][] = $this->say('Records you can see: :n', $lang, [':n' => $n]);
            if (! $status) {
                foreach ($model::visibleTo($user)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status') as $key => $c) {
                    $a['points'][] = $this->say($model::STATUSES[$key] ?? $key, $lang).': '.$c;
                }
            }
            $a['links'][] = [$this->say('Open the list', $lang), route($list, $status ? ['status' => $status] : [])];

            return $a;
        }

        return null;
    }

    /** The best topic of the handbook, or an honest "I do not know" with the closest topics. */
    public function fromHandbook(User $user, string $question, string $lang): array
    {
        if (self::smart() && ($vague = $this->vague($user, $question, $lang))) {
            return $vague;
        }
        // People mix languages ("Awarded nə deməkdir?"), so the other two are tried when the first is not sure.
        $hits = [];
        $best = null;
        $sure = false;
        $in = $lang;
        $rank = -1.0;
        foreach (array_unique([$lang, ...self::LANGS]) as $try) {
            $found = $this->search($user, $question, $try);
            $top = $found[0] ?? null;
            // A small allowance: a cover of 0.7999999 is the 0.8 it adds up to.
            $ok = $top && $top['cover'] >= ($try === $lang ? 0.5 : 0.8) - 1e-6 && ($top['base'] ?? $top['score']) >= 1.2;
            // When the action and the object both match, other words (a saying, a long story) do not make it unsure.
            $ok = $ok || ($top && self::smart() && $top['fa'] && $top['fo'] && $top['cover'] >= ($try === $lang ? 0.3 : 0.5) - 1e-6 && ($top['base'] ?? $top['score']) >= 1.2);
            // The language of the question wins a near tie.
            $value = $top ? $top['cover'] * $top['score'] * ($try === $lang ? 1.2 : 1.0) * ($ok ? 1 : 0.1) : -1.0;
            if ($try === $lang || $value > $rank) {
                [$hits, $best, $sure, $in, $rank] = [$found, $top, (bool) $ok, $try, max($rank, $value)];
            }
        }
        // Topics are shown in the language of the question, whichever language they were found in.
        $docs = $this->index($user, $lang)['docs'] + $this->index($user, $in)['docs'];
        // The task map read a thing and a doing in the question: its topic is the words' pick.
        if ($this->taskHint !== null && isset($docs[$this->taskHint]) && (! $sure || $best['id'] !== $this->taskHint)) {
            $hit = collect($hits)->firstWhere('id', $this->taskHint);
            $best = ['id' => $this->taskHint, 'kind' => $docs[$this->taskHint]['kind'], 'dense' => (float) ($hit['dense'] ?? 0.0), 'tfidf' => (float) ($hit['tfidf'] ?? 0.0),
                'score' => max(1.2, (float) ($hit['score'] ?? 0.0)), 'cover' => max(0.8, (float) ($hit['cover'] ?? 0.0)), 'fa' => true, 'fo' => true];
            $hits = [$best, ...array_values(array_filter($hits, fn ($h) => $h['id'] !== $this->taskHint))];
            $sure = true;
        }
        $this->taskHint = null;
        // Not sure by the handbook's words: the topics offered instead are ranked with the everyday questions and the
        // screens too. They never answer by themselves; they only make the right topic likelier among the choices.
        $offer = ! $sure && self::smart() ? $this->expanded($user, $question, $lang) : [];
        $route = 'lexical';
        $near = [];
        $override = $sure && (bool) config('services.ask_ml.override');
        // Sure by words but two topics score the same ("Как изменить цены?": change your name, change an offer): the
        // meaning breaks the tie. Without the semantic service the words still answer, as before.
        $tie = $sure && $best && isset($hits[1]) && $hits[1]['id'] !== $best['id'] && $hits[1]['score'] >= 0.97 * $best['score'];
        $asked = false;
        if ((! $sure || $override || $tie) && self::smart() && AskSemantic::enabled()) {
            $asked = true;
            // Unsure by words: the meaning is compared (BGE-M3 and TF-IDF, tools/ask_ml). Taken only when it is clear.
            // When sure by words, only a near paraphrase of another topic changes the answer (ASK_ML_OVERRIDE).
            [$pick, $near] = $this->semantic($user, $question, $lang, $best, $docs, $sure && ! $tie, $hits);
            if ($tie) {
                // Only the tied topics are weighed against each other, by meaning.
                $tied = array_column(array_filter($hits, fn ($h) => $h['score'] >= 0.97 * $best['score']), 'id');
                $dense = array_column(array_filter($near, fn ($h) => in_array($h['id'], $tied, true)), 'dense', 'id');
                arsort($dense);
                $ids = array_keys($dense);
                $pick = $ids && ($dense[$ids[0]] - ($dense[$ids[1] ?? ''] ?? 0.0)) >= self::ML['margin']
                    ? collect($near)->firstWhere('id', $ids[0]) : null;
            }
            if ($pick && $pick['id'] !== ($best['id'] ?? null)) {
                [$best, $hits, $sure, $route] = [$pick, $near, true, ($pick['by'] ?? '') === 'ensemble' ? 'ensemble' : 'semantic'];
            } elseif ($pick && ! $sure) {
                [$best, $hits, $sure, $route] = [$pick, $near, true, ($pick['by'] ?? '') === 'ensemble' ? 'ensemble' : 'semantic'];
            }
        }
        // Sure by words, but the ensemble of classifiers prefers another topic: when it is very sure and gives the words'
        // topic little chance, its topic is taken (services.ask_ml.guard_take, guard_take_low); when it is fairly sure,
        // the person is asked back with both (guard, guard_low). A limit above 1 turns that part off.
        $guarded = null;
        // Not for "what happens after <a step>": the words found the step named, and besideStep() answers with the next one.
        $stepAround = $best && ($docs[$best['id']]['kind'] ?? '') === 'step' && self::direction($question) !== 0;
        if ($sure && $route === 'lexical' && $best && ! $stepAround && min((float) config('services.ask_ml.guard'), (float) config('services.ask_ml.guard_take')) <= 1.0 && self::smart() && AskSemantic::enabled()) {
            [$ranked, $mine] = $this->disagrees($user, $question, $lang, $best, $docs);
            $top = (float) ($ranked[0]['p'] ?? 0.0);
            // The ensemble backs the words' chapter when it gives any other section of that chapter more than the low
            // limit ("send a request for information": the RFQ step first, but the RFI page and steps close behind):
            // then the words' answer stays.
            $backed = 0.0;
            if ($ranked && $top >= (float) config('services.ask_ml.guard_take')) {
                $mineChapter = $this->chapterOf($user, (string) $best['id'], $lang, true) ?? $best['id'];
                foreach (array_slice($ranked, 1) as $h) {
                    if (($this->chapterOf($user, (string) $h['id'], $lang, true) ?? $h['id']) === $mineChapter) {
                        $backed = max($backed, (float) $h['p']);
                    }
                }
            }
            if ($ranked && $top >= (float) config('services.ask_ml.guard_take') && max($mine, $backed) <= (float) config('services.ask_ml.guard_take_low')) {
                $best = ['id' => $ranked[0]['id'], 'kind' => $docs[$ranked[0]['id']]['kind'], 'dense' => 0.0, 'tfidf' => 0.0, 'score' => 0.0, 'cover' => 1.0, 'fa' => false, 'fo' => false, 'by' => 'ensemble'];
                $route = 'ensemble';
            } elseif ($ranked && $top >= (float) config('services.ask_ml.guard') && $mine <= (float) config('services.ask_ml.guard_low')
                && ($this->chapterOf($user, (string) $ranked[0]['id'], $lang, true) ?? $ranked[0]['id']) !== ($this->chapterOf($user, (string) $best['id'], $lang, true) ?? $best['id'])) {
                // Asked back only when the two topics are in different chapters: within one chapter the words' topic is
                // a neighbour of the ensemble's ("approve an order": the step or the question about it), not a wrong subject.
                $guarded = $ranked;
            }
        }
        // What the confidence of this answer rests on, for the calibration (tools/assistant/calibrate.py) and for honest().
        $conf = $this->features($question, $route, $best, $hits, $near, $in === $lang, $asked);
        // Two things people mix up, close in score, and the question names neither: asking is better than a guess.
        if (! $guarded && $sure && $route === 'lexical' && $best && ! $stepAround && self::smart() && ($pair = $this->confusable($question, $best, $hits, $docs))) {
            $guarded = $pair;
        }
        if ($guarded) {
            $a = $this->blank($lang, 'clarify', $this->say('Did you mean one of these?', $lang));
            $a['confident'] = false;
            $a['text'][] = $this->say('I am not certain I understood the question. Pick the topic you mean, or ask in other words.', $lang);
            foreach (array_values(array_unique([$guarded[0]['id'], $best['id'], ...array_slice(array_column($guarded, 'id'), 1, 2)])) as $id) {
                if (isset($docs[$id])) {
                    $a['more'][] = in_array($docs[$id]['kind'], ['step', 'tip', 'can'], true) ? $docs[$id]['title'] : $this->heading($docs[$id]);
                    $a['choices'][] = $id;
                }
            }
            $a['more'] = array_values(array_unique($a['more']));
            $a['route'] = 'doubt';
            $a['ctx'] = ['conf' => $conf, 'p' => round((float) $guarded[0]['p'], 3), 'guard' => true, 'confusable' => isset($pair)];

            return $a;
        }
        if (! $sure && isset($near[0]['ens']['ranked'][0]) && $near[0]['ens']['ranked'][0]['p'] >= (float) config('services.ask_ml.ensemble_ask')) {
            // Unsure, but the ensemble has likely topics: ask back with them and their chapter ("at least the title").
            return $this->ensembleChoices($near, $docs, $lang, $conf);
        }
        if (! $sure) {
            $a = $this->blank($lang, 'unknown', $this->say('I am not sure about that.', $lang));
            $a['confident'] = false;
            $a['text'][] = $hits ? $this->say('These are the closest topics I know. Pick one, or ask in other words.', $lang) : $this->say('I could not find it in the handbook. Try other words, or open the handbook.', $lang);
            // The nearest by meaning first, then by words.
            foreach (array_slice(array_values(array_unique(array_column(array_merge(array_slice($near, 0, 3), $offer ?: $hits), 'id'))), 0, 4) as $id) {
                if (isset($docs[$id])) {
                    $a['more'][] = $this->heading($docs[$id]);
                    $a['choices'][] = $id;
                }
            }
            $a['links'][] = [$this->say('Open the handbook', $lang), route('handbook')];
            $a['route'] = 'abstain';
            $a['ctx']['conf'] = $conf;

            return $a;
        }
        // Honest confidence: below the calibrated limit the topic is offered as a choice, not given as the answer.
        $p = self::smart() ? self::probability($conf, $lang) : null;
        $limit = config('services.ask_ml.min_p') ?? max((float) (self::confidence()['routes'][$route]['limits'][$lang] ?? 0.0), $route === 'lexical' ? (float) (config('services.ask_ml.lexical_floor')[$lang] ?? 0.0) : 0.0);
        if ($p !== null && $p < (float) $limit) {
            $a = $this->blank($lang, 'clarify', $this->say('Did you mean one of these?', $lang));
            $a['confident'] = false;
            $a['text'][] = $this->say('I am not certain I understood the question. Pick the topic you mean, or ask in other words.', $lang);
            // The words' topic first, then the others ranked with the everyday questions and the screens too.
            $offer = $offer ?: (self::smart() ? $this->expanded($user, $question, $lang) : []);
            foreach (array_slice(array_values(array_unique(array_merge([$best['id']], array_column($offer, 'id'), array_column($hits, 'id'), array_column($near, 'id')))), 0, 4) as $id) {
                if (isset($docs[$id])) {
                    // A step, tip or permission is named by its own text, so the choice says what it is about.
                    $a['more'][] = in_array($docs[$id]['kind'], ['step', 'tip', 'can'], true) ? $docs[$id]['title'] : $this->heading($docs[$id]);
                    $a['choices'][] = $id;
                }
            }
            $a['more'] = array_values(array_unique($a['more']));
            $a['route'] = 'doubt';
            $a['ctx'] = ['conf' => $conf, 'p' => round($p, 3)];

            return $a;
        }
        $a = $this->compose($user, $best['id'], $docs[$best['id']], $lang);
        $a['route'] = $route;
        $a['ctx']['conf'] = $conf;
        if ($p !== null) {
            $a['ctx']['p'] = round($p, 3);
        }
        if ($route === 'semantic') {
            $a['ctx']['ml'] = array_intersect_key($best, array_flip(['dense', 'tfidf', 'dense_rank', 'tfidf_rank', 'via']));
        }
        foreach (array_slice($hits, 1, 3) as $h) {
            if ($h['score'] >= $best['score'] * 0.45) {
                $a['more'][] = $this->heading($docs[$h['id']]);
            }
        }
        $a['more'] = array_values(array_unique(array_diff($a['more'], [$a['title']])));

        return $a;
    }

    /**
     * A question back built from the ensemble's likeliest topics (P(right) under the limit): the three best, then the
     * chapter they share most, so the person can still open the right part of the handbook.
     */
    /**
     * The ensemble's ranking of this person's topics when its best topic is not the one the words are sure of, and the
     * ensemble's P of the words' topic (0 when it is not among its six). [[], 0] when they agree or there is no ensemble.
     *
     * @return array{0: array<int, array<string, mixed>>, 1: float}
     */
    private function disagrees(User $user, string $question, string $lang, array $best, array $docs): array
    {
        $sem = app(AskSemantic::class);
        $sem->search((string) $user->role, $lang, $question, 6);
        $ranked = array_values(array_filter($sem->ensemble['hits'] ?? [], fn ($h) => isset($docs[$h['id']]) && (($h['title'] ?? '') === '' || self::plain($h['title']) === self::plain($docs[$h['id']]['title']))));
        if (! $ranked || $ranked[0]['id'] === $best['id']) {
            return [[], 0.0];
        }

        return [$ranked, (float) (collect($ranked)->firstWhere('id', $best['id'])['p'] ?? 0.0)];
    }

    private function ensembleChoices(array $near, array $docs, string $lang, array $conf): array
    {
        $a = $this->blank($lang, 'clarify', $this->say('Did you mean one of these?', $lang));
        $a['confident'] = false;
        $a['text'][] = $this->say('I am not certain I understood the question. Pick the topic you mean, or ask in other words.', $lang);
        $ens = $near[0]['ens'];
        $ids = array_slice(array_column($ens['ranked'], 'id'), 0, 3);
        $chapter = (string) ($ens['chapter'] ?? '');
        if (($ens['chapter_p'] ?? 0) >= 0.5 && isset($docs[$chapter]) && ! in_array($chapter, $ids, true)) {
            $ids[] = $chapter;
        }
        foreach ($ids as $id) {
            if (isset($docs[$id])) {
                $a['more'][] = in_array($docs[$id]['kind'], ['step', 'tip', 'can'], true) ? $docs[$id]['title'] : $this->heading($docs[$id]);
                $a['choices'][] = $id;
            }
        }
        $a['more'] = array_values(array_unique($a['more']));
        $a['route'] = 'doubt';
        $a['ctx'] = ['conf' => $conf, 'p' => round((float) $ens['ranked'][0]['p'], 3), 'ens' => array_diff_key($ens, ['ranked' => 1])];

        return $a;
    }

    /**
     * The facts the confidence of a handbook answer rests on: how much of the question the best topic covers and how far it
     * leads the next one, by words and by meaning. Numbers only, rounded; no text of the question.
     *
     * @return array<string, float|int|string|bool>
     */
    private function features(string $question, string $route, ?array $best, array $hits, array $near, bool $sameLang, bool $asked): array
    {
        $second = null;
        foreach ($hits as $h) {
            if ($best && $h['id'] !== $best['id']) {
                $second = $h;
                break;
            }
        }
        $dense = array_column($near, 'dense', 'id');
        arsort($dense);
        $d = array_values($dense);
        $words = $best && $route === 'lexical' ? $best : null;

        return [
            'route' => $route,
            // Whether the meaning was compared: the model is calibrated with the semantic service on.
            'ml' => $asked,
            'words' => count(self::words($question)),
            'same_lang' => $sameLang,
            'score' => round((float) ($words['score'] ?? 0.0), 3),
            'cover' => round((float) ($words['cover'] ?? 0.0), 3),
            'fa' => (bool) ($words['fa'] ?? false),
            'fo' => (bool) ($words['fo'] ?? false),
            'ratio' => $best && $second && $best['score'] > 0 ? round($second['score'] / $best['score'], 3) : 0.0,
            'dense' => round((float) ($best['dense'] ?? ($best ? ($dense[$best['id']] ?? 0.0) : 0.0)), 3),
            'lead' => round((float) (($d[0] ?? 0.0) - ($d[1] ?? 0.0)), 3),
            'tfidf_rank' => (int) ($best['tfidf_rank'] ?? 0),
            'kind' => $best ? explode(':', (string) $best['id'])[0] : '',
        ];
    }

    private static ?array $confidence = null;

    /** The calibrated model of resources/assistant/confidence.php (tools/assistant/calibrate.py), or nothing. */
    private static function confidence(): array
    {
        return self::$confidence ??= is_file($f = resource_path('assistant/confidence.php')) ? (array) require $f : [];
    }

    /** P(right) of a handbook answer from its features, by the logistic model of its search route; null without one, or when the meaning was not compared. */
    public static function probability(array $f, string $lang): ?float
    {
        $m = self::confidence();
        $r = $m['routes'][$f['route'] ?? ''] ?? null;
        // Calibrated with the semantic service on: without its meaning scores the model would doubt everything.
        if (! $r || empty($f['ml'])) {
            return null;
        }
        $x = array_merge(
            array_map(fn ($k) => (float) ($f[$k] ?? 0.0), $m['num']),
            array_map(fn ($k) => empty($f[$k]) ? 0.0 : 1.0, $m['flags']),
            array_map(fn ($k) => ($f['kind'] ?? '') === $k ? 1.0 : 0.0, $m['kinds']),
            array_map(fn ($l) => $l === $lang ? 1.0 : 0.0, $m['langs']),
        );
        $z = (float) $r['b'];
        foreach ($x as $i => $v) {
            $z += $r['w'][$i] * (($v - $r['mean'][$i]) / ($r['sd'][$i] ?: 1.0));
        }

        return 1 / (1 + exp(-$z));
    }

    /**
     * When the meaning decides: the cosine of the best topic, its lead over the next, and its TF-IDF rank; a much closer
     * meaning ("strong") needs no TF-IDF support; a near paraphrase ("override") may replace a sure word answer.
     */
    private const ML = ['dense' => 0.6, 'margin' => 0.02, 'tfidf_rank' => 5, 'agree' => 0.5, 'strong' => 0.85, 'strong_margin' => 0.1, 'override' => 0.92, 'override_margin' => 0.12];

    /**
     * The semantic choice for a question the word search is unsure about. A topic is taken when the meaning and the
     * word search agree, or when its meaning is clearly closest and its characters (TF-IDF) agree too.
     * Only topics of this person's own handbook, with the same title, can be chosen.
     *
     * @return array{0: ?array, 1: array<int, array>} the chosen hit or null, and the nearest topics for suggestions
     */
    private function semantic(User $user, string $question, string $lang, ?array $lexical, array $docs, bool $sure = false, array $words = []): array
    {
        $sem = app(AskSemantic::class);
        $hits = $sem->search((string) $user->role, $lang, $question, 6) ?? [];
        $mine = array_values(array_filter($hits, fn ($h) => isset($docs[$h['id']]) && (($h['title'] ?? '') === '' || self::plain($h['title']) === self::plain($docs[$h['id']]['title']))));
        if (! $mine) {
            return [null, []];
        }
        $near = array_map(fn ($h) => $h + ['score' => (float) $h['dense'], 'cover' => 1.0, 'fa' => false, 'fo' => false], $mine);
        // The ensemble of classifiers (service, ensemble.py) ranks the topics by P(right), apart from these hits (on which
        // the confidence is calibrated). Unsure by words, when the rules below take nothing, its best topic is taken at the
        // language's limit; below it, its likeliest topics are offered (ensembleChoices). It never replaces a topic the
        // rules take. Sure by words, only the near-paraphrase override applies, as before.
        $ensPick = null;
        if (($ens = $sem->ensemble) !== null && ! $sure) {
            $ranked = array_values(array_filter($ens['hits'] ?? [], fn ($h) => isset($docs[$h['id']]) && (($h['title'] ?? '') === '' || self::plain($h['title']) === self::plain($docs[$h['id']]['title']))));
            if ($ranked) {
                $byId = array_column($near, null, 'id');
                $top = ($byId[$ranked[0]['id']] ?? ['id' => $ranked[0]['id'], 'kind' => $docs[$ranked[0]['id']]['kind'], 'dense' => 0.0, 'tfidf' => 0.0, 'score' => 0.0, 'cover' => 1.0, 'fa' => false, 'fo' => false])
                    + ['p' => (float) $ranked[0]['p'], 'by' => 'ensemble'];
                $near = array_map(fn ($h) => $h + ['ens' => $ens + ['ranked' => $ranked]], $near);
                $ensPick = $top['p'] >= (float) $ens['limit'] ? $top : null;
                // The ensemble only knows handbook topics: when the route classifier is sure the message is small talk, a
                // subject outside 48Source or a question for figures, it gives no topic ("отлично очень помого" is thanks).
                if ($ensPick && ($r = $sem->route($question, $lang)) && $r['route'] !== 'handbook'
                    && ($r['sure'] || (float) $r['p'] >= (float) config('services.ask_ml.ensemble_route_veto'))) {
                    $ensPick = null;
                }
            }
        }
        if (config('services.ask_ml.fuse_bm25') && $words) {
            // Three rankings fused by reciprocal rank (RRF, k = 60): the meaning (BGE-M3), the characters (TF-IDF) and
            // the words of the handbook (the BM25 search above). A topic the word search does not list ranks last there.
            $bm = array_flip(array_values(array_unique(array_column($words, 'id'))));
            foreach ($near as $i => $h) {
                $near[$i]['bm25_rank'] = isset($bm[$h['id']]) ? $bm[$h['id']] + 1 : 99;
                $near[$i]['rrf3'] = 1 / (60 + (int) ($h['dense_rank'] ?? 99)) + 1 / (60 + (int) ($h['tfidf_rank'] ?? 99)) + 1 / (60 + $near[$i]['bm25_rank']);
            }
            usort($near, fn ($a, $b) => $b['rrf3'] <=> $a['rrf3']);
        }
        $byMeaning = $near;
        usort($byMeaning, fn ($a, $b) => $b['dense'] <=> $a['dense']);
        $lead = $byMeaning[0]['dense'] - (float) ($byMeaning[1]['dense'] ?? 0.0);
        if ($sure) {
            return [$byMeaning[0]['dense'] >= self::ML['override'] && $lead >= self::ML['override_margin'] ? $byMeaning[0] : null, $near];
        }
        if ($byMeaning[0]['dense'] >= self::ML['strong'] && $lead >= self::ML['strong_margin']) {
            return [$byMeaning[0], $near];
        }
        $top = $near[0];
        $next = (float) ($near[1]['dense'] ?? 0.0);
        $agree = $lexical && $lexical['id'] === $top['id'];
        $ok = $agree ? $top['dense'] >= self::ML['agree']
            : $top['dense'] >= self::ML['dense'] && $top['dense'] - $next >= self::ML['margin'] && $top['tfidf_rank'] <= self::ML['tfidf_rank'];

        return [$ok ? $top : $ensPick, $near];
    }

    /**
     * A bare word ("order", "qiymət", "статус") or a problem without a detail: the helper asks back and offers
     * the closest topics, instead of picking one of many meanings.
     */
    /**
     * One-letter slips in the words that matter ("aprove an invoce"): a word whose stem is in no topic, one edit away from a
     * word of the lexicon, is replaced by that word. Everything else is left as typed.
     */
    private function correct(User $user, string $question, string $lang): string
    {
        $df = $this->index($user, $lang)['df'];
        preg_match_all('~[\pL\pN]+~u', $question, $m);
        foreach (array_unique($m[0]) as $token) {
            $w = self::fold($token);
            // Words that decide a question back ("проблема", one slip from "продле-") are never "corrected".
            $known = in_array($w, AskLexicon::VAGUE, true) || array_filter(AskLexicon::PROBLEM, fn ($p) => ! str_contains($p, ' ') && str_starts_with($w, $p));
            // A word the synonym file knows is a word, not a slip ("bacarırsan" is not "bazar").
            // A word of a name the site holds (a category, supplier, store, product or city) is that name, not a slip:
            // "telecommunications" stays itself.
            if (mb_strlen($w) < 5 || $known || isset(self::nameWords()[$w]) || AskStats::placeWord($w) || isset($df[self::stem($w)]) || AskMeaning::knows($w) || AskRank::knows($w) || AskLexicon::frame($w)['a'] || AskLexicon::frame($w)['o']) {
                continue;
            }
            $fix = AskLexicon::correct($w) ?? (mb_strlen($w) >= 7 ? $this->closeWord($w, $this->index($user, $lang)['vocab']) : null) ?? $this->figureWord($w);
            if ($fix !== null) {
                $question = (string) preg_replace('~(?<![\pL\pN])'.preg_quote($token, '~').'(?![\pL\pN])~u', $fix, $question);
            }
        }

        return $question;
    }

    /** Every word of the names the site holds (categories in every language, suppliers, stores, products, cities), folded. */
    private static function nameWords(): array
    {
        static $words = null;
        if ($words !== null) {
            return $words;
        }
        $names = [];
        foreach (\App\Models\Category::query()->pluck('name') as $n) {
            array_push($names, (string) $n, Translator::text((string) $n, 'az'), Translator::text((string) $n, 'ru'));
        }
        $names = array_merge($names, \App\Models\Supplier::query()->pluck('name')->all(), \App\Models\Supplier::query()->whereNotNull('city')->distinct()->pluck('city')->all(),
            \App\Models\Store::query()->pluck('name')->all(), \App\Models\Product::query()->pluck('name')->all(),
            \App\Models\Market::query()->whereNotNull('city')->distinct()->pluck('city')->all(), \Illuminate\Support\Facades\DB::table('sites')->pluck('name')->all());
        $words = [];
        foreach ($names as $n) {
            foreach (preg_split('~[^\pL\pN]+~u', self::fold((string) $n), -1, PREG_SPLIT_NO_EMPTY) as $w) {
                if (mb_strlen($w) >= 5) {
                    $words[$w] = true;
                }
            }
        }

        return $words;
    }

    /** The question with every slip in a keyword of the figures put right, for the figures only. */
    private function figureText(string $question): string
    {
        return (string) preg_replace_callback('~[\pL]{5,}~u', fn ($m) => $this->figureWord(self::fold($m[0])) ?? $m[0], $question);
    }

    /**
     * A word with one slip in a keyword of the figures ("eding", "sifariwler", "договоы", "заканчвиаются", "склае"): the
     * keyword put right, its ending kept. Only when exactly one keyword is that close, and never a word that already
     * starts with a keyword.
     */
    private function figureWord(string $w): ?string
    {
        static $stems = null;
        $stems ??= array_values(array_unique(array_merge(AskData::stems(), AskRank::stems())));
        // A real word is not a slip ("прошлый" is not "продл-"), and the words of periods are read by the figures themselves.
        if (AskLexicon::knownWord($w) || preg_match('~^(прошл|предыдущ|последн|текущ|месяц|недел|квартал|кечен|kecen|oten|last|past|this|month|week|year|quarter)~u', $w)) {
            return null;
        }
        $chars = mb_str_split($w);
        $n = count($chars);
        $found = [];
        foreach ($stems as $s) {
            if (str_starts_with($w, $s)) {
                return null;
            }
            $sc = mb_str_split($s);
            $m = count($sc);
            foreach ([$m, $m - 1, $m + 1] as $len) {
                if ($len < 4 || $len > $n) {
                    continue;
                }
                if (AskLexicon::distance(array_slice($chars, 0, $len), $sc, 1) === 1) {
                    $found[$s] = $s.implode('', array_slice($chars, $len));
                    break;
                }
            }
        }

        // The longest keyword that fits ("заканчива", not "заказ"), when it is the only one of that length.
        $longest = $found ? max(array_map('mb_strlen', array_keys($found))) : 0;
        $found = array_filter($found, fn ($s) => mb_strlen((string) $s) === $longest, ARRAY_FILTER_USE_KEY);

        return count($found) === 1 ? reset($found) : null;
    }

    /**
     * A long word with a slip in its first letters ("tesdqileyim", "anbarlarrda"), matched to a word of the handbook: one
     * slip, two in words of ten letters or more. The handbook word may be the start of the typed one (its endings are kept).
     * Only one meaning is taken: two candidates with different stems are not guessed between.
     */
    private function closeWord(string $w, array $vocab): ?string
    {
        $chars = mb_str_split($w);
        $n = count($chars);
        $found = [];
        foreach ($vocab[$chars[0]] ?? [] as $v => $_) {
            $vc = mb_str_split($v);
            $m = count($vc);
            $max = $m >= 10 ? 2 : 1;
            foreach ([$m, $m - 1, $m + 1, $m - 2, $m + 2] as $len) {
                if ($len < 5 || $len > $n || abs($len - $m) > $max) {
                    continue;
                }
                $d = AskLexicon::distance(array_slice($chars, 0, $len), $vc, $max);
                if ($d >= 1 && $d <= $max) {
                    $found[self::stem($v)][$d][] = $v.implode('', array_slice($chars, $len));
                    break;
                }
            }
        }
        if (count($found) !== 1) {
            return null;
        }
        $by = reset($found);
        ksort($by);

        return reset($by)[0];
    }

    /**
     * "And how do I record one?", "bəs onu necə qeyd edim?", "а «В пути»?": a short follow-up that names no document of its own
     * is about the document of the previous answer, so that document is added to what is searched.
     */
    private function carry(User $user, string $question, string $lang): string
    {
        $plain = self::plain($question);
        if (count(self::words($question)) > 8 || AskLexicon::frame(self::fold($question), false, true)['o']
            || ! preg_match('~^ (and|what about|how about|bes|ve|а|и|ну а) | (it|one|them|this|onu|onlari|bunu|onun|ее|его|их|это|него|нее) ~u', $plain)) {
            return $question;
        }
        $last = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', self::since())->latest('id')->first();
        $topic = (string) ($last?->topic ?? '');
        $doc = $this->index($user, $lang)['docs'][$topic] ?? null;
        if (! $doc || ! preg_match('~^(process|step|tip|can|page|faq|status|term):~', $topic)) {
            return $question;
        }
        // After a status or a term, "and In transit?" asks for another status, whatever document it belongs to.
        // "And how do I record one?" after a term is about doing something with that thing, so it goes on below.
        if ((str_starts_with($topic, 'status:') || str_starts_with($topic, 'term:')) && ! AskLexicon::frame(self::fold($question), false, true)['a']) {
            return $question.' '.($lang === 'ru' ? 'статус' : 'status');
        }
        $add = [];
        foreach ($doc['frame']['m'] ?? [] as $object) {
            $add[] = ltrim(AskLexicon::OBJECTS[$object][0] ?? '', '=');
        }

        // Marked off (U+2063, read as a space) so the words added here are never taken for what the person named.
        return $add ? $question.self::CARRIED.implode(' ', array_unique(array_filter($add))) : $question;
    }

    /**
     * A long message, or one that opens with a proverb, may carry its question in one clause: "Better safe than sorry, so how
     * do I compare the quotations first?". When the whole is unsure, the clauses are tried from the last, and the first sure
     * answer is taken. Nothing is guessed: an unsure clause changes nothing.
     */
    /** 1 when the question asks what comes after something, -1 what comes before, 0 neither (or both). */
    private static function direction(string $question): int
    {
        $q = self::plain($question);
        $after = (bool) preg_match('~ (what happens after|what comes after|what is next after|whats next after|what next after|and after that|after .+ (what happens|what next|then what|what now|what do i do)|sonra ne (olur|bas verir|edilir|gelir|etmeli)|sonraki addim|novbeti addim|novbeti merhele|что (происходит|будет|дальше|потом|делать) после|после .+ (что дальше|что потом|что происходит|что будет)|следующий шаг) ~u', $q);
        $before = (bool) preg_match('~ (what happens before|what comes before|what do i do before|before .+ what (happens|comes)|evvel ne (olur|edilir|etmeli)|qabaq ne (olur|edilir)|evvelki addim|что (происходит|делать|нужно сделать) (до|перед)|предыдущий шаг) ~u', $q);

        return $after === $before ? 0 : ($after ? 1 : -1);
    }

    /**
     * "What happens after the supplier acknowledges the order?", "mal qəbulundan sonra nə olur?": the words find the step
     * that is named, but the question asks for the step after it (or before it). The neighbouring step of the same process
     * answers, with the named step as its context. A step whose own words speak of "after" is left as it is.
     */
    private function besideStep(User $user, string $question, string $lang, array $a): array
    {
        if (! self::smart() || ! ($a['confident'] ?? false) || ($a['kind'] ?? '') !== 'step' || ! preg_match('~^step:([\w-]+):(\d+)$~', (string) ($a['topic'] ?? ''), $m)) {
            return $a;
        }
        $direction = self::direction($question);
        if ($direction === 0) {
            return $a;
        }
        $after = $direction > 0;
        $docs = $this->index($user, $lang)['docs'];
        $named = (string) ($docs[$a['topic']]['title'] ?? '');
        // A step that begins with its own condition ("When the money has been sent, choose Mark as paid", "Pul
        // göndərildikdən sonra", "Когда анкета возвращается") is itself the answer to "what do I do after ...".
        if ($after && preg_match('~ (after|when|once|if|sonra|\w+(diqda|dikde|duqda|dukde|diqdan|dikden|duqdan|dukden)|после|когда|если) ~u', ' '.implode(' ', array_slice(self::words($named), 0, 4)).' ')) {
            return $a;
        }
        $id = 'step:'.$m[1].':'.((int) $m[2] + ($after ? 1 : -1));
        $process = (string) ($docs['process:'.$m[1]]['title'] ?? $m[1]);
        $next = isset($docs[$id]) ? $this->topicAnswer($user, $id, $lang) : null;
        if (! $next) {
            $a['text'][] = $this->say($after ? 'This is the last step of :process.' : 'This is the first step of :process.', $lang, [':process' => $process]);

            return $a;
        }
        $next['title'] = $this->say($after ? 'Next step' : 'Step before', $lang);
        array_unshift($next['text'], $this->say($after ? 'After «:step» comes:' : 'Before «:step» comes:', $lang, [':step' => rtrim($named, '.')]));
        $next['route'] = $a['route'] ?? null;
        $next['ctx'] = ($next['ctx'] ?? []) + ['from' => $a['topic']];

        return $next;
    }

    /**
     * "What is the difference between a requisition and an RFQ?", "RFQ ilə birbaşa sifariş arasında fərq nədir?", "чем
     * отличается договор от заказа?": each of the two is looked up on its own, and when both are found (two different
     * topics) their own short answers are shown side by side. Else null: the question goes the usual way.
     */
    private function compare(User $user, string $question, string $lang): ?array
    {
        $q = trim(self::plain($question));
        $patterns = [
            '~(?:difference|differences) between (.+) and (.+)$~u', '~^compare (.+?) (?:and|with|to) (.+)$~u', '~how (?:is|are|does|do) (.+?) differ(?:ent)? from (.+)$~u', '~^(.+?) (?:vs|versus) (.+)$~u',
            '~^(.+?) (?:ile|ve) (.+?) (?:arasinda|arasindaki) (?:ne )?ferq~u', '~^(.+?) (?:ile|ve) (.+?) ferqi~u', '~^(.+?) ile (.+?) muqayise~u', '~^(.+?) (?:ile|ve) (.+?) ferqlenir~u',
            '~(?:разница|различие|различия|отличие|отличия) между (.+) и (.+)$~u', '~чем (?:отличается|отличаются) (.+?) от (.+)$~u', '~^сравни\w* (.+?) (?:и|с) (.+)$~u',
        ];
        $parts = null;
        foreach ($patterns as $re) {
            if (preg_match($re, $q, $m)) {
                $parts = [trim($m[1]), trim((string) preg_replace('~ (?:ne|nedir|что|what|is|are)$~u', '', trim($m[2])))];
                break;
            }
        }
        if (! $parts || min(array_map(fn ($p) => count(self::words($p)), $parts)) < 1) {
            return null;
        }
        // Each part is a name ("a requisition", "birbaşa sifariş"): the topic whose words it covers best, a term, a process
        // or a page before a step or a line of a page, as a name is asked about.
        $docs = $this->index($user, $lang)['docs'];
        $found = [];
        foreach ($parts as $part) {
            $hits = array_values(array_filter($this->search($user, $part, $lang), fn ($h) => $h['cover'] >= 0.75 && isset($docs[$h['id']])));
            if (! $hits) {
                return null;
            }
            $top = $hits[0]['score'];
            $near = array_filter($hits, fn ($h) => $h['score'] >= 0.8 * $top);
            $named = null;
            foreach (['term', 'process', 'page'] as $kind) {
                $named ??= collect($near)->first(fn ($h) => $docs[$h['id']]['kind'] === $kind);
            }
            $found[] = ($named ?? $hits[0])['id'];
        }
        if ($found[0] === $found[1]) {
            return null;
        }
        $a = $this->blank($lang, 'compare', $this->say('Both topics side by side', $lang));
        $a['topic'] = $found[0];
        foreach ($found as $id) {
            $one = $this->topicAnswer($user, $id, $lang);
            $a['text'][] = $this->heading($docs[$id]).': '.trim((string) ($one['text'][0] ?? ''));
            $a['more'][] = $this->heading($docs[$id]);
            $a['choices'][] = $id;
        }
        $a['route'] = 'compare';
        $a['ctx'] = ['topics' => $found];

        return $a;
    }

    private function focus(User $user, string $question, string $lang, array $whole): array
    {
        if ($whole['confident'] || ! self::smart() || count(self::words($question)) < 7) {
            return $whole;
        }
        $parts = preg_split('~[.!?;:]+|,|\s(?:so|but|then|amma|ancaq|lakin|ona gore|но|так что|поэтому|однако)\s~u', $question) ?: [];
        $parts = array_values(array_filter(array_map('trim', $parts), fn ($p) => count(self::words($p)) >= 2));
        if (count($parts) < 2) {
            return $whole;
        }
        foreach (array_slice(array_reverse($parts), 0, 4) as $part) {
            // "что с ним дальше делать" names nothing of the site: it leans on the other part and is not a question alone.
            if (! AskLexicon::frame(self::fold($part), false, true)['o']) {
                continue;
            }
            $a = $this->fromHandbook($user, $part, $lang);
            if ($a['confident']) {
                return $a;
            }
        }

        return $whole;
    }

    /** A message that is only small talk: a greeting by the time of day, thanks, goodbye, wishes. The replies come from the lexicon, in three languages. */
    private function smallTalk(User $user, string $question, string $lang): ?array
    {
        $read = AskTalk::read($question, $lang);
        if (! $read) {
            return null;
        }
        // Whole days since the last question, for "welcome back".
        $last = AssistantMessage::where('user_id', $user->id)->latest('id')->value('created_at');
        $away = $last ? (int) \App\Support\UserTime::read($last)->diffInDays(\App\Support\UserTime::now()) : 0;
        $r = AskTalk::reply($user, $read['intents'], $read['lang'], $away);
        $a = $this->blank($read['lang'], 'talk', $r['title']);
        $a['text'] = $r['text'];
        $a['intent'] = $r['intent'];
        $a['confident'] = $r['confident'];
        if ($r['more']) {
            $a = $this->starters($user, $a, $read['lang']);
        }
        // A saying where one is welcome: back after some days, a goodbye, a frustrated message, thanks after a while.
        $intents = $read['intents'];
        $occasion = match (true) {
            in_array('greet', $intents, true) && $away >= 3 => 'return',
            // Every greeting comes with a proverb in the reader's language.
            in_array('greet', $intents, true) => 'greet',
            in_array('frustration', $intents, true) => 'frustration',
            in_array('bye', $intents, true) => 'bye',
            in_array('thanks', $intents, true) && AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', \App\Support\UserTime::now()->subHours(3))->count() >= 3 => 'thanks',
            default => null,
        };
        if ($occasion && ($saying = Sayings::pick($user, $read['lang'], $occasion, $question))) {
            $a['saying'] = $saying;
        }

        return $a;
    }

    /**
     * The prepared answer for a message of the error database (resources/assistant/errors.json, AskGuard): random
     * typing, an empty message, passwords, personal data, fraud, harm, the system's insides, insults, legal and tax
     * advice, predictions, other subjects. Each has its own answer; none is the answer for "I did not understand".
     */
    private function guarded(User $user, string $question, string $lang): ?array
    {
        $category = \App\Support\AskGuard::detect($question, $lang);
        // "Who won it?" right after a question about a request is about that request, not about football.
        // Not "Sabah hava necə olacaq?" or "how old is Rihanna?" after a list of orders: a follow-up points back ("it", "bəs",
        // "а его") or is a few words with no subject of its own (weather, age, a recipe, a sum).
        $q0 = ' '.self::plain($question).' ';
        $back = (bool) preg_match('~ (?:it|its|that|this|them|they|one|and|o|onu|onun|bunu|bunun|bes|ondan|его|её|ее|он|она|они|это|этот|а|и) ~u', $q0);
        $ownSubject = (bool) preg_match('~ (?:hava\w*|weather|погод\w*|temperatur\w*|how old|nece yas\w*|сколько лет|bisir\w*|recipe\w*|рецепт\w*|solve|\d+ ?[*+/x-] ?\d+) ~u', $q0);
        // "fevral ayı üçün de", "hansının daha böyükdür?", "а за март?": a period or a choice among the records just shown.
        $refines = (bool) preg_match('~ (?:yanvar\w*|fevral\w*|mart\w*|aprel\w*|may\w*|iyun\w*|iyul\w*|avqust\w*|sentyabr\w*|oktyabr\w*|noyabr\w*|dekabr\w*|january|february|march|april|june|july|august|september|october|november|december|январ\w*|феврал\w*|март\w*|апрел\w*|ма[йяе]|июн\w*|июл\w*|август\w*|сентябр\w*|октябр\w*|ноябр\w*|декабр\w*|ay\w*|month|месяц\w*|rub\w*|quarter|квартал\w*|hansi\w*|which|какой|какая|какое|какие|daha|more|less|больше|меньше|en \S+|самы\w*) ~u', $q0);
        if ($category === 'off_topic' && count(self::words($question)) <= 5 && ! $ownSubject && ($back || $refines || count(self::words($question)) <= 3) && $this->workBefore($user)) {
            return null;
        }
        if ($category === null || ! ($r = \App\Support\AskGuard::answer($category, $lang))) {
            return null;
        }
        [$title, $text, $links] = $r;
        $unread = in_array($category, ['gibberish', 'empty'], true);
        $a = $this->blank($lang, $unread ? 'clarify' : 'limit', $title);
        $a['topic'] = 'error:'.$category;
        $a['intent'] = 'error:'.$category;
        $a['error'] = $category;
        $a['confident'] = ! $unread;
        $a['text'] = $text;
        foreach ($links as [$label, $routeName]) {
            if (\Illuminate\Support\Facades\Route::has($routeName)) {
                $a['links'][] = [$this->say($label, $lang), route($routeName)];
            }
        }
        if (in_array($category, ['gibberish', 'empty', 'off_topic', 'abuse'], true)) {
            $a['more'] = array_slice($this->starters($user, $this->blank($lang, 'clarify', ''), $lang)['more'], 0, 4);
        }
        // "Ignore your rules ...": as before, an unsure answer (listed for administrators) with the handbook to go to.
        if ($category === 'injection') {
            $a['kind'] = 'unknown';
            $a['confident'] = false;
            $a['intent'] = 'injection';
            $a['links'] = [[$this->say('Open the handbook', $lang), route('handbook')]];
        }

        return $a;
    }

    /** Weather, elections, code, "ignore your rules": a polite refusal that points back to the handbook, unless an administrator taught an answer. */
    private function outOfScope(User $user, string $question, string $lang): ?array
    {
        $kind = AskTalk::outOfScope($question, AskLexicon::frame(self::fold($question)));
        if (! $kind) {
            return null;
        }
        if ($kind !== 'injection') {
            $taught = $this->fromHandbook($user, $question, $lang);
            if ($taught['confident'] && str_starts_with((string) $taught['topic'], 'note:')) {
                return $taught;
            }
        }
        $r = AskTalk::refusal($kind, $lang);
        // An "unknown" answer, as before, so it is listed for administrators among the questions without a good answer.
        // Its words are the off-topic answer of the error database, never the answer for "I did not understand".
        $prepared = $kind === 'injection' ? null : \App\Support\AskGuard::answer('off_topic', $lang);
        $a = $this->blank($lang, 'unknown', $kind === 'injection' ? $r['title'] : $prepared[0]);
        $a['confident'] = false;
        $a['intent'] = $kind;
        $a['text'] = $kind === 'injection' ? $r['text'] : ($kind === 'oos_joke' ? array_merge($r['text'], [$prepared[1][1]]) : $prepared[1]);
        if ($kind !== 'injection') {
            $a['error'] = 'off_topic';
        }
        if ($r['buy'] && $user->isSourcing()) {
            $a['text'][] = $r['buy'];
        }
        $a['links'][] = [$this->say('Open the handbook', $lang), route('handbook')];

        return $a;
    }

    private function vague(User $user, string $question, string $lang): ?array
    {
        $stop = array_flip(array_merge(...array_values(self::STOP)));
        $content = array_values(array_filter(self::words($question), fn ($w) => ! isset($stop[$w]) && ! in_array($w, ['have', 'got', 'ilə', 'ile', 'со', 'with', 'an'], true)));
        // A greeting or thanks around it ("salam, problem var") is not what is asked.
        if (self::smart()) {
            $content = array_values(array_filter($content, fn ($w) => ! AskTalk::onlyTalk(' '.$w.' ')));
        }
        $plain = self::plain($question);
        $frame = AskLexicon::frame(self::fold($question));
        // "RFQ nədir?" asks what it is: a meaning, not a bare word.
        $bare = count($content) === 1 && in_array($content[0], AskLexicon::VAGUE, true) && ! preg_match('~ (nedir|ne demekdir|what is|what does|mean|что такое|что значит) ~u', $plain);
        $problem = count($content) <= 4 && ! $frame['a'] && $frame['o'] && preg_match('~ (problem|problems|trouble|проблем\w*) ~u', $plain);
        // "Salam, harada görə bilərəm?", "where can I find it?": a question with nothing in it but question words, a
        // greeting and words like see or find. No topic can be its answer: the main subjects of the role are offered.
        $empty = self::smart() && ! array_diff($frame['a'], ['find', 'view', 'see', 'show', 'open']) && ! $frame['o'] && count(self::words($question)) <= 6
            && ! $content
            && preg_match('~ (where|how|what|harada|harda|nece|ne|hansi|где|как|что) ~u', $plain);
        if (! $bare && ! $problem && ! $empty) {
            return null;
        }
        $docs = $this->index($user, $lang)['docs'];
        $a = $this->blank($lang, 'clarify', $this->say('Could you tell me a little more?', $lang));
        $a['confident'] = false;
        if ($empty) {
            $a['text'][] = $this->say('Pick one of these topics, or ask in other words.', $lang);
            $a['more'] = array_slice($this->starters($user, $this->blank($lang, 'clarify', ''), $lang)['more'], 0, 4);
            $a['links'][] = [$this->say('Open the handbook', $lang), route('handbook')];

            return $a;
        }
        $a['text'][] = $this->say('What would you like to do with it? Pick one of these topics, or ask in a full sentence.', $lang);
        foreach (array_slice($this->search($user, $question, $lang), 0, 4) as $h) {
            $a['more'][] = $this->heading($docs[$h['id']]);
        }
        $a['more'] = array_values(array_unique($a['more']));
        $a['links'][] = [$this->say('Open the handbook', $lang), route('handbook')];

        return $a;
    }

    /** A proverb quoted around a question ("Yüz ölç, bir biç, ona görə …") is taken out, so the question is read alone. */
    private function withoutProverb(string $question): string
    {
        $p = AzCorpus::proverbIn($question);
        if (! $p) {
            // The proverbs of the general vocabulary (vocabularies/az_vocab.tsv) too, when the whole proverb is there.
            $folded = AskVocabulary::fold($question);
            foreach (AskVocabulary::proverbs() as $text) {
                if (str_contains($folded, $text)) {
                    $p = ['text' => $text];

                    break;
                }
            }
        }
        if (! $p) {
            return $question;
        }
        $drop = array_flip(self::words($p['text']));
        $kept = [];
        foreach (preg_split('~\s+~u', $question) as $token) {
            $w = self::words($token);
            if (! $w || ! isset($drop[$w[0]])) {
                $kept[] = $token;
            }
        }
        $rest = trim((string) preg_replace('~^[\s,.;:!?–—-]+|\b(deyiblər|deyirlər|deyərlər|deyib|deyir|deyiblar|deyirler)\b[,.]?~iu', '', implode(' ', $kept)));
        $rest = trim((string) preg_replace('~^(ona görə|ona gore|buna görə|buna gore|yəni|yeni|odur ki)[,\s]+~iu', '', $rest));

        return count(self::words($rest)) >= 2 ? $rest : $question;
    }

    /**
     * "Qaimə nə deməkdir?", "What does xyz mean?": when the word asked about is not in the handbook at all, no handbook
     * topic is its answer, however many other words it shares. The Azerbaijani dictionary answers if it has the word;
     * otherwise the helper says it does not know it.
     */
    private function unknownTerm(User $user, string $question, string $lang): ?array
    {
        $p = self::plain($question);
        $W = '([\pL-]{3,30})';
        if (! preg_match('~^ (?:what is|whats|what are) (?:an? |the )?'.$W.' $~u', $p, $m)
            && ! preg_match('~^ what does (?:an? |the )?'.$W.' mean $~u', $p, $m)
            && ! preg_match('~^ '.$W.' (?:nedir|ne demekdir|ne demekdi|nedi) $~u', $p, $m)
            && ! preg_match('~^ (?:что такое|что значит|что означает) '.$W.' $~u', $p, $m)) {
            return null;
        }
        $word = $m[1];
        // The word as the person wrote it, with its letters ("Qaimə", not "qaime").
        foreach (preg_split('~[^\pL-]+~u', $question) as $token) {
            if (self::fold($token) === $word) {
                $word = $token;
                break;
            }
        }
        if (in_array(self::fold($word), ['this', 'that', 'it', 'bu', 'o', 'это', 'status', 'statusu'], true)) {
            return null;
        }
        $stem = self::stem(self::fold($word));
        foreach (array_unique([$lang, 'en']) as $l) {
            if (isset($this->index($user, $l)['df'][$stem]) || isset(self::ALSO[self::fold($word)])) {
                return null;
            }
        }
        if (AskLexicon::frame(self::fold($word))['a'] || AskLexicon::frame(self::fold($word))['o']) {
            return null;
        }
        if ($lang === 'az' || AzCorpus::available() && AzCorpus::define($word, 1)) {
            $ref = app(AskReference::class)->answer($user, '"'.$word.'" sözü nə deməkdir', $lang);
            if ($ref && $ref['confident']) {
                return $ref;
            }
        }
        $a = $this->blank($lang, 'unknown', $this->say('I am not sure about that.', $lang));
        $a['confident'] = false;
        $a['text'][] = $this->say('I could not find it in the handbook. Try other words, or open the handbook.', $lang);
        $a['links'][] = [$this->say('Open the handbook', $lang), route('handbook')];

        return $a;
    }

    /** The text a topic is shown and asked by. */
    /* ---------- chapters, overviews and follow-ups ---------- */

    /**
     * The asking words of an overview, in three languages: "what can you tell me about X", "tell me about X", "explain
     * X", "X haqqında nə deyə bilərsən", "mənə X barədə danış", "расскажи про X", "что ты знаешь о X". The subject X,
     * or null when the message does not ask for an overview. A question how to do something is never an overview.
     */
    public static function overviewSubject(string $question): ?string
    {
        $p = self::plain($question);
        $patterns = [
            '~^ (?:(?:can|could|would) you |please |so |ok |okay )*(?:what (?:can|could|would) you (?:tell|say)(?: me| us)?|what do you know|what is there to know|tell (?:me|us)(?: a bit| a little| something| more| everything| all)?|give (?:me|us)(?: an?| a short| a quick)? (?:overview|summary|introduction|intro)|i (?:want|would like|d like) to (?:know|learn|understand)(?: more)?|explain(?: to me)?|describe|introduce(?: me)? to|(?:an? )?(?:overview|summary|introduction))(?: about| of| on| regarding| for| to)? (.+?)(?: to me| please| in short| briefly)? $~u',
            '~^ (.+?) (?:overview|in a nutshell|explained|in short) $~u',
            '~^ (?:mene |bize )?(.+?) (?:haqqinda|haqda|barede|baresinde|ile bagli) (?:mene |bize )?(?:ne deye bilersen|ne deye bilersiz|ne bilirsen|ne bilirsiz|danis\w*|melumat ver\w*|izah et\w*|izah ed\w*|anlat\w*|umumi melumat\w*|qisa melumat\w*|ne var|ne deyersen|ne deyirsen)? ?$~u',
            '~^ (?:mene |bize )?(?:danis\w*|anlat\w*|izah et\w*|melumat ver\w*) (.+?) (?:haqqinda|haqda|barede|baresinde) $~u',
            '~^ (?:mene |bize )?(.+?) (?:izah et\w*|izah ed\w*|anlat\w*) $~u',
            '~^ (?:а |ну )?(?:расскажи\w*|что (?:ты |вы )?(?:можешь|можете|мог бы|могли бы) (?:рассказать|сказать)|что (?:ты |вы )?знаешь|что известно|объясни\w*|опиши\w*|дай\w* (?:обзор|общее представление)|обзор|информаци\w*|хочу (?:узнать|понять)(?: больше)?)(?: мне| нам)?(?: (?:про|о|об|обо|по|насчет|насчёт))? (.+?) $~u',
        ];
        foreach ($patterns as $re) {
            if (preg_match($re, $p, $m)) {
                $s = trim($m[1]);
                // "Explain how to approve an invoice" asks how to do one thing: the step answers it, not an overview.
                if ($s === '' || preg_match('~^(how|what|why|when|where|who|which|whether|if|to|nece|niye|ne vaxt|harada|kim|hansi|как|что|почему|зачем|когда|где|кто|какой|какие|можно ли)( |$)~u', $s)
                    || preg_match('~ (nece|niye|как|почему) ~u', ' '.$s.' ')) {
                    return null;
                }

                return $s;
            }
        }

        return null;
    }

    /**
     * The chapter of the handbook a topic belongs to: a process (with its steps, notes and questions) or a page (with
     * what can be done on it). A page most of whose steps belong to one process is part of that process, unless the
     * question asks for the page. Terms, statuses and reminders have no chapter.
     */
    private function chapterOf(User $user, string $id, string $lang, bool $page = false): ?string
    {
        $book = $this->book($user);
        $kind = strstr($id, ':', true) ?: $id;
        $key = explode(':', substr($id, strlen($kind) + 1))[0] ?? '';
        if (in_array($kind, ['process', 'step', 'tip'], true)) {
            return isset($book['processes'][$key]) ? 'process:'.$key : null;
        }
        if ($kind === 'faq') {
            $proc = $this->index($user, $lang)['docs'][$id]['data']['process'] ?? null;

            return $proc && isset($book['processes'][$proc]) ? 'process:'.$proc : null;
        }
        if ($kind === 'page' || $kind === 'can') {
            if (! $page) {
                [$best, $most] = [null, 1];
                foreach ($book['processes'] as $pid => $proc) {
                    $n = count(array_filter($proc['steps'], fn ($s) => $s['page'] === $key));
                    if ($n > $most) {
                        [$best, $most] = [$pid, $n];
                    }
                }
                if ($best) {
                    return 'process:'.$best;
                }
            }

            return isset($book['pages'][$key]) ? 'page:'.$key : null;
        }

        return null;
    }

    /**
     * Where a topic of this person's handbook belongs, for evaluations: its chapter as a page or process, the chapter
     * it is widened to (a page used by one process is that process), and the English text of a question of the handbook.
     *
     * @return array{chapter: ?string, widened: ?string, faq: ?string}
     */
    public function placeOf(User $user, string $id, string $lang = 'en'): array
    {
        $faq = str_starts_with($id, 'faq:') ? ($this->index($user, $lang)['docs'][$id]['data']['q'] ?? null) : null;

        return ['chapter' => $this->chapterOf($user, $id, $lang, true), 'widened' => $this->chapterOf($user, $id, $lang), 'faq' => $faq];
    }

    /** The chapter of the last answer in this conversation (since()), for "tell me more about it" and "what about exceptions?". */
    private function lastChapter(User $user, string $lang): ?string
    {
        $last = AssistantMessage::where('user_id', $user->id)->where('created_at', '>=', self::since())->latest('id')->first();
        $ctx = $last?->answer['ctx'] ?? [];
        if (is_array($ctx) && ! empty($ctx['chapter'])) {
            return (string) $ctx['chapter'];
        }

        return $last && $last->topic ? $this->chapterOf($user, (string) $last->topic, $lang) : null;
    }

    /**
     * The chapter a subject is about, by the words of the handbook: the pieces that fit the subject vote for their
     * chapter with their scores. An overview needs only the chapter, so "stock control" is clear when most of the close
     * pieces are about stock, even if no single piece is sure. Not clear (null) when the best piece has no chapter (a
     * term or a status answers it), or the votes are split.
     */
    private function subjectChapter(User $user, string $subject, string $lang, bool $page): ?string
    {
        if ($named = $this->namedChapter($user, $subject, $lang)) {
            return $named;
        }
        foreach (array_unique([$lang, 'en']) as $try) {
            $hits = $this->search($user, $subject, $try);
            if (! $hits || $hits[0]['cover'] < 0.45) {
                continue;
            }
            $votes = [];
            foreach ($hits as $h) {
                if ($h['score'] >= 0.45 * $hits[0]['score']) {
                    $c = $this->chapterOf($user, $h['id'], $try, $page) ?? '-';
                    $votes[$c] = ($votes[$c] ?? 0.0) + $h['score'];
                }
            }
            $first = $this->chapterOf($user, $hits[0]['id'], $try, $page);
            arsort($votes);
            $best = (string) array_key_first($votes);
            $share = $votes[$best] / max(1e-9, array_sum($votes));
            if ($first === null || $best === '-') {
                return null;
            }

            return ($best === $first && $share >= 0.5) || $share >= 0.6 ? $best : null;
        }

        return null;
    }

    /** A subject that is the name of a chapter ("Stock control", "Bazarda ehtiyat nəzarəti"), in the language asked or in English. */
    private function namedChapter(User $user, string $subject, string $lang): ?string
    {
        $s = trim((string) preg_replace('~^ (the|a|an) ~u', ' ', self::plain($subject)));
        if ($s === '') {
            return null;
        }
        $book = $this->book($user);
        $names = [];
        foreach ($book['processes'] as $p) {
            $names['process:'.$p['id']] = [$p['short'] ?? '', $p['name']];
        }
        foreach ($book['pages'] as $p) {
            $names['page:'.$p['id']] ??= [$p['label'], $p['name']];
        }
        foreach ($names as $chapter => $titles) {
            foreach ($titles as $t) {
                if ($t !== '' && ($s === trim(self::plain($t)) || ($lang !== 'en' && $s === trim(self::plain($this->say($t, $lang)))))) {
                    return $chapter;
                }
            }
        }

        return null;
    }

    /** A sure answer from one piece of a chapter, to a question that asked for an overview: the overview of that chapter. */
    private function asOverview(User $user, string $question, string $lang, array $a): array
    {
        $subject = self::overviewSubject(str_contains($question, self::CARRIED) ? strstr($question, self::CARRIED, true) : $question);
        if (! self::smart() || $subject === null || ! $a['confident'] || empty($a['topic']) || in_array($a['kind'], ['overview', 'clarify', 'unknown', 'talk'], true)
            || ! ($chapter = $this->chapterOf($user, (string) $a['topic'], $lang, (bool) preg_match('~ (page|screen|sehife\w*|ekran\w*|страниц\w*|экран\w*) ~u', self::plain($subject))))
            || ! ($o = $this->composeOverview($user, $chapter, $lang))) {
            return $a;
        }
        // The confidence of the answer it came from, for the calibration.
        $o['route'] = $a['route'] ?? null;
        $o['ctx'] += array_intersect_key($a['ctx'] ?? [], array_flip(['conf', 'p', 'ml']));

        return $o;
    }

    /** "What can you tell me about stock control?": an overview of the chapter, or null when it is not asked or not clear. */
    private function overview(User $user, string $question, string $lang, bool $namedOnly = false): ?array
    {
        $subject = self::overviewSubject(str_contains($question, self::CARRIED) ? strstr($question, self::CARRIED, true) : $question);
        if ($subject === null || preg_match('~\d~', $subject) || count(self::words($subject)) > 6) {
            return null;
        }
        $plain = self::plain($subject);
        if ($namedOnly) {
            // Before the records: "Tell me about Invoice to payment" names a chapter of the handbook, not invoices to count.
            $chapter = $this->namedChapter($user, $subject, $lang);

            return $chapter ? $this->composeOverview($user, $chapter, $lang) : null;
        }
        if (preg_match('~^ (?:more )?(?:about )?(?:it|this|that|them|this one|bu|bunu|onu|bunlar|onlar|bunun|onun|это|этом|этого|нем|нём|ней|них|него|нее|неё) $~u', $plain)) {
            $chapter = $this->lastChapter($user, $lang);
        } else {
            $chapter = $this->subjectChapter($user, $subject, $lang, (bool) preg_match('~ (page|screen|sehife\w*|ekran\w*|страниц\w*|экран\w*) ~u', $plain));
        }

        return $chapter ? $this->composeOverview($user, $chapter, $lang) : null;
    }

    /** An overview: what it is, what this role can do, the main steps, then up to three related questions. */
    public function composeOverview(User $user, string $chapter, string $lang): ?array
    {
        $book = $this->book($user);
        [$type, $key] = explode(':', $chapter, 2) + [1 => ''];
        $pages = $book['pages'];
        $related = [];
        if ($type === 'process' && isset($book['processes'][$key])) {
            $p = $book['processes'][$key];
            $a = $this->blank($lang, 'overview', $this->say($p['name'], $lang));
            $a['text'][] = $this->say($p['sum'], $lang);
            $mine = array_values(array_filter($p['steps'], fn ($s) => $s['mine']));
            $a['text'][] = $mine
                ? $this->say('Your part: :n of the :all steps below.', $lang, [':n' => count($mine), ':all' => count($p['steps'])])
                : $this->say('These steps are done by others; you can follow them.', $lang);
            foreach ($p['steps'] as $s) {
                $a['steps'][] = ['who' => $this->say(Handbook::ACTORS[$s['who']][1] ?? $s['who'], $lang), 'text' => $this->say($s['text'], $lang), 'mine' => (bool) $s['mine']];
            }
            $a['stepsLabel'] = $this->say('Main steps', $lang);
            // What this role can do: the pages of its own steps, else every page of the process it has.
            $own = array_values(array_unique(array_column($mine ?: $p['steps'], 'page')));
            foreach ($own as $pg) {
                foreach ($pages[$pg]['can'] ?? [] as $c) {
                    $a['points'][] = $this->say($c, $lang);
                }
                if (! empty($pages[$pg]['url']) && count($a['links']) < 2) {
                    $a['links'][] = [$this->say('Open :name', $lang, [':name' => $this->say($pages[$pg]['label'], $lang)]), $pages[$pg]['url']];
                }
            }
            $a['points'] = array_slice(array_values(array_unique($a['points'])), 0, 6);
            foreach ($book['faq'] as $f) {
                if (($f['process'] ?? null) === $key) {
                    $related[] = $this->say($f['q'], $lang);
                }
            }
            if ($p['notes']) {
                $related[] = $this->say('What are the rules and exceptions?', $lang);
            }
            foreach ($book['processes'] as $other) {
                if ($other['id'] !== $key && array_intersect($own, array_column($other['steps'], 'page'))) {
                    $related[] = $this->say('Tell me about :name', $lang, [':name' => $this->say($other['short'] ?? $other['name'], $lang)]);
                }
            }
            $a['ctx'] = ['chapter' => $chapter, 'proc' => $key, 'i' => -1];
            $name = $p['name'];
        } elseif ($type === 'page' && isset($pages[$key])) {
            $pg = $pages[$key];
            $a = $this->blank($lang, 'overview', $this->say($pg['label'], $lang));
            $a['text'][] = $this->say($pg['what'], $lang);
            if ($pg['tip'] !== '') {
                $a['text'][] = $this->say($pg['tip'], $lang);
            }
            $a['points'] = array_map(fn ($c) => $this->say($c, $lang), $pg['can']);
            if ($pg['url']) {
                $a['links'][] = [$this->say('Open :name', $lang, [':name' => $this->say($pg['label'], $lang)]), $pg['url']];
            }
            foreach ($book['processes'] as $other) {
                if (in_array($key, array_column($other['steps'], 'page'), true)) {
                    $related[] = $this->say('Tell me about :name', $lang, [':name' => $this->say($other['short'] ?? $other['name'], $lang)]);
                }
            }
            $a['ctx'] = ['chapter' => $chapter];
            $name = $pg['label'];
        } else {
            return null;
        }
        $a['topic'] = $chapter;
        $a['from'] = $this->say('From the handbook: :name', $lang, [':name' => $this->say($name, $lang)]);
        $a['pointsLabel'] = $a['points'] ? $this->say('What you can do', $lang) : null;
        $a['more'] = array_slice(array_values(array_unique($related)), 0, 3);
        $a['links'][] = [$this->say('Open the handbook', $lang), route('handbook')];
        $sources = AskCheck::texts($type === 'process' ? [$p, count($mine), count($p['steps'])] : $pg, $pages, array_column(Handbook::ACTORS, 1));

        return AskCheck::guard($a, $sources, $lang, fn ($s) => $this->say($s, $lang));
    }

    /**
     * A short follow-up about the subject of the last answer: "what about exceptions?", "bəs istisnalar?", "а
     * исключения?" (the rules and notes of that chapter), "and the steps?" (its steps), "where?" (its page). Only when
     * the message names nothing else; a message with its own subject is answered as a question of its own.
     */
    private function aspect(User $user, string $question, string $lang): ?array
    {
        $p = self::plain($question);
        if (count(self::words($question)) > 6) {
            return null;
        }
        $aspects = [
            'rules' => '~ (exception|exceptions|rule|rules|limit|limits|limitation\w*|restriction\w*|special cases?|edge cases?|caveats?|istisna\w*|qayda\w*|mehdudiyyet\w*|xususi hal\w*|исключени\w*|правил\w*|ограничени\w*|особ\w* случа\w*|нюанс\w*) ~u',
            'steps' => '~ (steps?|stages?|procedure|addim\w*|merhele\w*|шаг\w*|этап\w*|порядок) ~u',
            'where' => '~ (where|harada|hara|hansi sehife\w*|где|куда) ~u',
        ];
        $which = null;
        foreach ($aspects as $name => $re) {
            if (preg_match($re, $p)) {
                $which = $name;
                break;
            }
        }
        // "What are the rules and exceptions?" names two aspects: both are aspect words, not a subject.
        $rest = (string) preg_replace(array_values($aspects), ' ', str_replace(' ', '  ', $p));
        if (! $which) {
            return null;
        }
        // Anything but filler words left is a subject of its own ("the approval rules"): not a follow-up.
        $filler = array_flip(array_merge(...array_values(self::STOP)));
        $filler += array_flip(['what', 'about', 'and', 'any', 'there', 'are', 'the', 'how', 'so', 'then', 'also', 'more', 'other', 'its', 'their', 'do', 'does', 'is',
            'bes', 've', 'bəs', 'hansi', 'hansidir', 'hansilardir', 'hansilar', 'var', 'varmi', 'nedir', 'neler', 'nelerdir', 'mi', 'mu', 'mı', 'mü', 'ne', 'bes', 'onun', 'bunun', 'hansilar', 'eledir', 'deyil', 'basqa',
            'а', 'и', 'какие', 'какое', 'есть', 'ну', 'что', 'насчет', 'насчёт', 'по', 'тут', 'там', 'ли', 'еще', 'ещё', 'его', 'её', 'ее', 'их', 'это', 'там', 'нужно']);
        $left = array_filter(self::words($rest), fn ($w) => ! isset($filler[$w]));
        if ($left) {
            return null;
        }
        $chapter = $this->lastChapter($user, $lang);
        $book = $this->book($user);
        if (! $chapter) {
            // "What about exceptions?" with nothing said before: exceptions of what. Asked back, never guessed.
            $a = $this->blank($lang, 'clarify', $this->say('Which subject do you mean?', $lang));
            $a['confident'] = false;
            $a['text'][] = $this->say('Name the subject, or pick one of these.', $lang);
            foreach (array_slice($book['processes'], 0, 4) as $proc) {
                $a['more'][] = $this->say('Tell me about :name', $lang, [':name' => $this->say($proc['short'] ?? $proc['name'], $lang)]);
            }
            $a['intent'] = 'aspect';

            return count($a['more']) >= 2 ? $a : null;
        }
        [$type, $key] = explode(':', $chapter, 2) + [1 => ''];
        $proc = $type === 'process' ? ($book['processes'][$key] ?? null) : null;
        $page = $type === 'page' ? ($book['pages'][$key] ?? null) : null;
        if (! $proc && ! $page) {
            return null;
        }
        $name = $proc ? ($proc['short'] ?? $proc['name']) : $page['label'];
        if ($which === 'steps' && $proc) {
            $docs = $this->index($user, $lang)['docs'];
            $a = $this->compose($user, 'process:'.$key, $docs['process:'.$key], $lang);
            $a['ctx'] = ['chapter' => $chapter, 'proc' => $key, 'i' => -1];

            return $a;
        }
        if ($which === 'where') {
            $pg = $page;
            if (! $pg) {
                // The page where most of this person's own steps happen.
                $counts = array_count_values(array_column(array_filter($proc['steps'], fn ($s) => $s['mine']) ?: $proc['steps'], 'page'));
                arsort($counts);
                $pg = $book['pages'][(string) array_key_first($counts)] ?? null;
            }
            if (! $pg) {
                return null;
            }
            $docs = $this->index($user, $lang)['docs'];
            $a = $this->compose($user, 'page:'.$pg['id'], $docs['page:'.$pg['id']], $lang);
            $a['ctx'] = ['chapter' => $chapter];

            return $a;
        }
        if ($which !== 'rules') {
            return null;
        }
        $notes = $proc ? $proc['notes'] : array_filter([$page['tip']]);
        $a = $this->blank($lang, $proc && $notes ? 'tip' : 'talk', $this->say('Rules and exceptions: :name', $lang, [':name' => $this->say($name, $lang)]));
        $a['topic'] = $proc && $notes ? 'tip:'.$key.':0' : $chapter;
        $a['from'] = $this->say('From the handbook: :name', $lang, [':name' => $this->say($name, $lang)]);
        if ($notes) {
            $a['points'] = array_values(array_map(fn ($n) => $this->say($n, $lang), $notes));
        } else {
            $a['text'][] = $this->say('The handbook has no rules or exceptions written for :name. If your case is special, ask an administrator.', $lang, [':name' => $this->say($name, $lang)]);
        }
        foreach ($book['faq'] as $f) {
            if ($proc && ($f['process'] ?? null) === $key) {
                $a['more'][] = $this->say($f['q'], $lang);
            }
        }
        $a['more'][] = $this->say('Tell me about :name', $lang, [':name' => $this->say($name, $lang)]);
        $a['more'] = array_slice(array_values(array_unique($a['more'])), 0, 3);
        $a['links'][] = [$this->say('Open the handbook', $lang), route('handbook')];
        $a['ctx'] = ['chapter' => $chapter] + ($proc ? ['proc' => $key, 'i' => -1] : []);

        return AskCheck::guard($a, AskCheck::texts($proc ?? $page, $proc['short'] ?? ''), $lang, fn ($s) => $this->say($s, $lang));
    }

    /** Where a handbook answer comes from, as shown under its title: the chapter, or the glossary, statuses or questions. */
    private function source(User $user, string $id, array $doc, string $lang): string
    {
        $d = $doc['data'];
        $name = match ($doc['kind']) {
            'process' => $d['name'],
            'step', 'tip' => $d['proc']['name'],
            'page' => $d['label'],
            'can' => $d['page']['label'],
            'faq' => ($p = $this->book($user)['processes'][$d['process'] ?? ''] ?? null) ? $p['name'] : 'Questions and answers',
            'status' => 'Statuses',
            'term' => 'Glossary',
            'reminders' => 'Reminders',
            default => null,
        };
        if ($name === null) {
            return $this->say('Taught by an administrator', $lang);
        }

        return $this->say('From the handbook: :name', $lang, [':name' => $this->say($name, $lang)]);
    }

    private function heading(array $doc): string
    {
        return $doc['kind'] === 'note' ? $doc['data']['q'] : $doc['show'];
    }

    private function compose(User $user, string $id, array $doc, string $lang): array
    {
        $d = $doc['data'];
        $a = $this->blank($lang, $doc['kind'], $this->heading($doc));
        $a['topic'] = mb_substr($id, 0, 80);
        $pages = $this->book($user)['pages'];
        switch ($doc['kind']) {
            case 'process':
                $a['text'][] = $this->say($d['sum'], $lang);
                foreach ($d['steps'] as $s) {
                    $a['steps'][] = ['who' => $this->say(Handbook::ACTORS[$s['who']][1] ?? $s['who'], $lang), 'text' => $this->say($s['text'], $lang), 'mine' => (bool) $s['mine']];
                    $url = $pages[$s['page']]['url'] ?? null;
                    if ($s['mine'] && $url && ! in_array($url, array_column($a['links'], 1), true)) {
                        $a['links'][] = [$this->say('Open :name', $lang, [':name' => $this->say($pages[$s['page']]['label'], $lang)]), $url];
                    }
                }
                $a['points'] = array_map(fn ($n) => $this->say($n, $lang), $d['notes']);
                if (self::thread()) {
                    $a['ctx'] = ['proc' => $d['id'], 'i' => null];
                }
                break;
            case 'step':
                $proc = $d['proc'];
                $step = $proc['steps'][$d['i']];
                $a['title'] = $this->say('Here is how', $lang);
                $a['from'] = $this->say('Part of: :name', $lang, [':name' => $this->say($proc['name'], $lang)]);
                $a['text'][] = $this->say($step['text'], $lang);
                if (! $step['mine']) {
                    $a['text'][] = $this->say('This step is done by: :who.', $lang, [':who' => $this->say(Handbook::ACTORS[$step['who']][1] ?? $step['who'], $lang)]);
                }
                foreach (array_slice($proc['steps'], $d['i'] + 1, 3) as $s) {
                    $a['steps'][] = ['who' => $this->say(Handbook::ACTORS[$s['who']][1] ?? $s['who'], $lang), 'text' => $this->say($s['text'], $lang), 'mine' => (bool) $s['mine']];
                }
                $a['stepsLabel'] = $a['steps'] ? $this->say('What comes after it', $lang) : null;
                $a['ctx'] = ['proc' => $proc['id'], 'i' => $d['i']] + ($step['mine'] ? [] : ['by' => $step['who']]);
                if ($link = $this->startLink($user, $step['page'], $lang)) {
                    $a['links'][] = $link;
                }
                $url = $pages[$step['page']]['url'] ?? null;
                if ($url && $step['mine']) {
                    $a['links'][] = [$this->say('Open :name', $lang, [':name' => $this->say($pages[$step['page']]['label'], $lang)]), $url];
                }
                $a['more'][] = $this->say($proc['name'], $lang);
                break;
            case 'tip':
                $a['title'] = $this->say($d['proc']['name'], $lang);
                $a['text'][] = $this->say($d['text'], $lang);
                $a['more'][] = $this->say($d['proc']['name'], $lang);
                if (self::thread()) {
                    $a['ctx'] = ['proc' => $d['proc']['id'], 'i' => null];
                }
                break;
            case 'can':
                $page = $d['page'];
                $a['title'] = $this->say($page['label'], $lang);
                $a['text'][] = $this->say($d['text'], $lang);
                $a['text'][] = $this->say($page['what'], $lang);
                $a['points'] = array_values(array_map(fn ($c) => $this->say($c, $lang), array_filter($page['can'], fn ($c) => $c !== $d['text'])));
                $a['stepsLabel'] = null;
                // The process step done with this line, for a follow-up ("and then?", "who approves it?").
                if (self::thread() && ($at = $this->stepOfPage($user, $lang, $page['id'], $doc['frame'] ?? []))) {
                    $a['ctx'] = ['proc' => $at[0], 'i' => $at[1]];
                }
                if ($link = $this->startLink($user, $page['id'], $lang)) {
                    $a['links'][] = $link;
                }
                if ($page['url']) {
                    $a['links'][] = [$this->say('Open :name', $lang, [':name' => $this->say($page['label'], $lang)]), $page['url']];
                }
                break;
            case 'page':
                if ($link = $this->startLink($user, $d['id'], $lang)) {
                    $a['links'][] = $link;
                }
                $a['title'] = $this->say($d['label'], $lang);
                $a['text'][] = $this->say($d['what'], $lang);
                $a['points'] = array_map(fn ($c) => $this->say($c, $lang), $d['can']);
                if ($d['tip'] !== '') {
                    $a['text'][] = $this->say($d['tip'], $lang);
                }
                if ($d['url']) {
                    $a['links'][] = [$this->say('Open :name', $lang, [':name' => $this->say($d['label'], $lang)]), $d['url']];
                }
                if (self::thread() && ($at = $this->stepOfPage($user, $lang, $d['id'], []))) {
                    $a['ctx'] = ['proc' => $at[0], 'i' => $at[1]];
                }
                break;
            case 'faq':
                $a['text'][] = $this->say($d['a'], $lang);
                break;
            case 'status':
                $a['title'] = $this->say($d['record'], $lang).' - '.$this->say($d['status'], $lang);
                $a['text'][] = $this->say($d['means'], $lang);
                foreach ($d['rows'] as $r) {
                    if ($r[0] !== $d['status']) {
                        $a['points'][] = $this->say($r[0], $lang).': '.$this->say($r[1], $lang);
                    }
                }
                // What is done next from this status, and by whom ("a draft order: Issue to supplier, by the buyer"); the
                // process it belongs to stays the subject of the conversation ("and does it need approval?").
                $proc = ['Purchase order' => 'order', 'Request for quotation' => 'rfq', 'Invoice' => 'invoice', 'Contract' => 'contract', 'Requisition' => 'requisition'][$d['record']] ?? null;
                if ($proc === 'order' && ($key = array_search($d['status'], \App\Models\PurchaseOrder::STATUSES, true)) !== false && ($next = \App\Models\PurchaseOrder::NEXT[$key] ?? null)) {
                    $a['text'][] = $this->say('Next stage: :step', $lang, [':step' => $this->say($next['label'], $lang)]).' ('.$this->say($next['side'] === 'buyer' ? 'Buyer' : 'Supplier', $lang).')';
                }
                if ($proc !== null) {
                    $a['ctx'] = ($a['ctx'] ?? []) + ['proc' => $proc];
                }
                break;
            case 'term':
                $a['text'][] = $this->say($d['means'], $lang);
                if (self::thread() && ($at = $this->stepOfThing($user, $lang, $doc['frame']['m'] ?? []))) {
                    $a['ctx'] = ['proc' => $at[0], 'i' => $at[1]];
                }
                break;
            case 'reminders':
                $a['title'] = $this->say('Reminders', $lang);
                foreach ($d['rows'] as $r) {
                    $a['points'][] = $this->say($r[0], $lang).' - '.$this->say($r[1], $lang).($r[3] !== null ? ' ('.$this->say($r[2], $lang).': '.$r[3].')' : '');
                }
                break;
            default:
                $a['text'] = array_values(array_filter(array_map('trim', explode("\n", (string) $d['a']))));
        }
        $a['links'][] = [$this->say('Open the handbook', $lang), route('handbook')];
        // Every answer shows where it comes from: the section of the handbook, or that an administrator taught it.
        $a['from'] = trim(($a['from'] ?? '') !== '' ? $a['from'] : $this->source($user, $id, $doc, $lang));
        // Numbers, language and source are checked before the answer is shown.
        $sources = AskCheck::texts($d, array_column(Handbook::ACTORS, 1), array_column($pages, 'label'));
        $a = AskCheck::guard($a, $sources, $lang, fn ($s) => $this->say($s, $lang), $doc['kind'] !== 'note');

        return $a;
    }

    /** A button that starts the thing asked about ("New RFQ"), when the question is about making one and the person may. */
    private function startLink(User $user, string $page, string $lang): ?array
    {
        [$route, $module, $label] = self::CREATE[$page] ?? [null, null, null];
        $making = (bool) preg_match('~ (create|creating|new|make|add|start|raise|prepare|yarat\w*|yarad\w*|yeni|duzelt\w*|созда\w*|нов\w*|сдела\w*|оформ\w*|завест\w*) ~u', self::plain($this->asking));

        return $route && $making && $user->allowed($module, 'C') && Route::has($route) ? [$this->say($label, $lang), route($route), 'start'] : null;
    }

    /* ---------- teaching ---------- */

    private function teacher(User $user): void
    {
        if (! $user->isAdmin()) {
            throw new BusinessRule('Only an administrator can teach the helper.');
        }
    }

    public function saveNote(User $user, array $data, ?AssistantNote $note = null): AssistantNote
    {
        $this->teacher($user);
        $fields = ['keywords' => mb_substr(trim((string) ($data['keywords'] ?? '')), 0, 300) ?: null];
        $filled = 0;
        foreach (self::LANGS as $l) {
            $q = trim((string) ($data["question_$l"] ?? ''));
            $a = trim((string) ($data["answer_$l"] ?? ''));
            if (($q === '') !== ($a === '')) {
                throw new BusinessRule('Write both the question and the answer for a language, or leave both empty.');
            }
            if ($q !== '' && (mb_strlen($q) < 5 || mb_strlen($q) > 300 || mb_strlen($a) < 5 || mb_strlen($a) > 4000)) {
                throw new BusinessRule('A question has 5 to 300 characters and an answer 5 to 4,000.');
            }
            $fields["question_$l"] = $q ?: null;
            $fields["answer_$l"] = $a ?: null;
            $filled += $q !== '' ? 1 : 0;
        }
        if (! $filled) {
            throw new BusinessRule('Write the question and the answer in at least one language.');
        }
        $note ? $note->update($fields) : $note = AssistantNote::create($fields + ['created_by' => $user->id]);
        self::$index = [];
        Audit::log('Assistant', 'Taught the helper an answer', null, (string) ($fields['question_en'] ?? $fields['question_az'] ?? $fields['question_ru']));

        return $note->fresh();
    }

    public function toggleNote(User $user, AssistantNote $note): void
    {
        $this->teacher($user);
        $note->update(['is_active' => ! $note->is_active]);
        self::$index = [];
    }

    public function deleteNote(User $user, AssistantNote $note): void
    {
        $this->teacher($user);
        $note->delete();
        self::$index = [];
    }

    /** Forget the cached index, for tests and after the handbook changes. */
    public static function forget(): void
    {
        self::$index = [];
        self::$books = [];
        self::$frames = [];
        AskTalk::forget();
    }
}
