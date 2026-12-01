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
use App\Support\Audit;
use App\Support\Handbook;
use App\Support\Translator;
use Illuminate\Support\Facades\Route;

/**
 * The built-in helper. It understands a question in English, Azerbaijani or Russian and answers in the same language,
 * from the handbook, from answers an administrator taught it and from the person's own records.
 * It is a search and rule engine that runs inside the application: no AI model, no outside service.
 */
class AskService
{
    public const LANGS = ['en', 'az', 'ru'];

    /** Words that carry no topic. Already folded: lower case, no Azerbaijani diacritics. */
    private const STOP = [
        'en' => ['the', 'a', 'an', 'is', 'are', 'was', 'do', 'does', 'did', 'can', 'could', 'i', 'me', 'my', 'we', 'our', 'you', 'your', 'it', 'its', 'to', 'of', 'in', 'on', 'for', 'and', 'or', 'with', 'at', 'by', 'from', 'this', 'that', 'be', 'have', 'has', 'should', 'would', 'will', 'please', 'there', 'what', 'how', 'where', 'when', 'which', 'who', 'why', 'if', 'as', 'about', 'not', 'so', 'am', 'want', 'need', 'tell', 'show', 'mean', 'means', 'work', 'works', 'see', 'look', 'view', 'find', 'get', 'make', 'done'],
        'az' => ['ve', 'ile', 'ucun', 'bu', 'o', 'men', 'menim', 'mene', 'meni', 'biz', 'bizim', 'siz', 'sizin', 'ne', 'nece', 'harada', 'hardan', 'hara', 'hansi', 'kim', 'niye', 'zaman', 'vaxt', 'ki', 'da', 'de', 'bir', 'var', 'yoxdur', 'olar', 'olur', 'etmek', 'edim', 'edirem', 'ede', 'bilerem', 'bilerik', 'lazimdir', 'mumkundur', 'zehmet', 'olmasa', 'haqqinda', 'gore', 'kimi', 'ya', 'yaxud', 'her', 'nedir', 'demekdir', 'goster', 'de', 'isteyirem', 'ise', 'mi', 'mu', 'baxa', 'baxim', 'baxmaq', 'tapa', 'edilir', 'olunur', 'etmeliyem'],
        'ru' => ['и', 'в', 'во', 'на', 'с', 'со', 'по', 'для', 'к', 'от', 'из', 'у', 'о', 'об', 'за', 'не', 'я', 'мне', 'меня', 'мой', 'моя', 'мои', 'мы', 'наш', 'вы', 'ваш', 'он', 'она', 'оно', 'они', 'это', 'этот', 'эта', 'что', 'как', 'где', 'когда', 'какой', 'какая', 'какие', 'кто', 'почему', 'зачем', 'ли', 'или', 'а', 'но', 'же', 'бы', 'есть', 'быть', 'можно', 'нужно', 'надо', 'могу', 'пожалуйста', 'такое', 'значит', 'означает', 'покажи', 'скажи', 'хочу', 'если', 'то', 'до', 'при', 'посмотреть', 'сделать', 'найти', 'увидеть', 'делать'],
    ];

    /** Everyday words people use for the application's own terms. Folded. */
    private const ALSO = [
        'po' => 'purchase order', 'pos' => 'purchase order', 'tender' => 'request quotation rfq sorgu запрос', 'tenders' => 'request quotation rfq', 'bid' => 'quotation', 'bids' => 'quotation', 'offer' => 'quotation', 'bill' => 'invoice', 'bills' => 'invoice',
        'vendor' => 'supplier', 'vendors' => 'supplier', 'pr' => 'requisition', 'signature' => 'confirm signed', 'sign' => 'confirm signed', 'login' => 'sign in password', 'vat' => 'tax', 'warehouse' => 'stock warehouse', 'inventory' => 'stock',
        'zakaz' => 'sifaris', 'faktura' => 'hesab-faktura hesab faktura', 'anbar' => 'ehtiyat anbar', 'kontrakt' => 'muqavile', 'parol' => 'parol sifre', 'sifre' => 'parol', 'tesdiq' => 'tesdiq tesdiqle', 'edv' => 'vergi edv',
        'тендер' => 'запрос котировок', 'тендеры' => 'запрос котировок', 'счет' => 'счёт счет', 'счета' => 'счёт счет', 'инвойс' => 'счёт счет', 'склад' => 'склад остатки', 'контракт' => 'договор', 'закупка' => 'заказ закупку', 'ндс' => 'налог ндс', 'согласование' => 'утверждение', 'согласовать' => 'утвердить утверждение', 'подпись' => 'подтвердить подписанный',
    ];

    /** Record types a person can ask about by number or count. Words are folded stems. */
    private const TYPES = [
        'rfq' => [Rfq::class, 'rfqs.show', 'rfqs.index', 'rfqs', 'Request for quotation', ['rfq', 'reques', 'tender', 'sorgu', 'запро', 'тенде']],
        'order' => [PurchaseOrder::class, 'orders.show', 'orders.index', 'orders', 'Purchase order', ['order', 'po', 'sifar', 'заказ']],
        'invoice' => [Invoice::class, 'invoices.show', 'invoices.index', 'invoices', 'Invoice', ['invoi', 'bill', 'faktu', 'hesab', 'счет', 'счета', 'счето', 'инвой']],
        'contract' => [Contract::class, 'contracts.show', 'contracts.index', 'contracts', 'Contract', ['contr', 'muqav', 'догов', 'контр']],
        'requisition' => [Requisition::class, 'requisitions.show', 'requisitions.index', 'requisitions', 'Requisition', ['requi', 'teleb', 'заявк', 'заяво']],
        'market' => [MarketOrder::class, 'market.orders.show', 'market.orders.index', 'marketplace', 'Marketplace order', []],
    ];

    private static array $index = [];

    /* ---------- language ---------- */

    public static function fold(string $text): string
    {
        $text = strtr($text, ['İ' => 'i', 'I' => 'i', 'Ə' => 'e', 'ə' => 'e', 'ş' => 's', 'Ş' => 's', 'ç' => 'c', 'Ç' => 'c', 'ğ' => 'g', 'Ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'Ö' => 'o', 'ü' => 'u', 'Ü' => 'u', 'ё' => 'е', 'Ё' => 'е']);

        return (string) preg_replace('~\p{Mn}+~u', '', mb_strtolower($text));
    }

    /** A question as plain folded words with a space on both sides, for phrase checks. */
    private static function plain(string $text): string
    {
        return ' '.trim((string) preg_replace('~[^\pL\pN]+~u', ' ', self::fold($text))).' ';
    }

    /** @return array<int, string> words of a text, folded */
    private static function words(string $text): array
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
        if (preg_match('~\p{Cyrillic}~u', $text)) {
            return 'ru';
        }
        if (preg_match('~[əƏğĞıİşŞçÇöÖüÜ]~u', $text)) {
            return 'az';
        }
        $words = self::words($text);
        $az = count(array_intersect($words, ['nece', 'nedir', 'harada', 'hardan', 'hansi', 'ucun', 'menim', 'mene', 'meni', 'salam', 'sifaris', 'tesdiq', 'teleb', 'sorgu', 'muqavile', 'techizatci', 'ehtiyat', 'anbar', 'yoxdur', 'lazimdir', 'edim', 'gozleyir', 'sagol', 'tesekkur', 'nece', 'necedir', 'faktura', 'odenis', 'ne', 'var', 'kim', 'niye']));
        $en = count(array_intersect($words, ['how', 'what', 'where', 'when', 'why', 'who', 'is', 'the', 'do', 'does', 'can', 'my', 'me', 'hello', 'hi', 'thanks', 'order', 'invoice', 'supplier', 'request', 'contract', 'many', 'status', 'approve', 'waiting', 'to', 'of', 'for', 'and']));
        if ($az !== $en) {
            return $az > $en ? 'az' : 'en';
        }

        return in_array($fallback, self::LANGS, true) ? $fallback : 'en';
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
        $book = Handbook::for($user);
        $topics = [];
        foreach ($book['processes'] as $p) {
            $topics['process:'.$p['id']] = ['kind' => 'process', 'title' => $p['name'], 'body' => $p['sum'].' '.implode(' ', array_column($p['steps'], 'text')).' '.implode(' ', $p['notes']), 'data' => $p];
        }
        foreach ($book['pages'] as $p) {
            $topics['page:'.$p['id']] = ['kind' => 'page', 'title' => $p['label'] === $p['name'] ? $p['name'] : $p['label'].' '.$p['name'], 'body' => $p['what'].' '.implode(' ', $p['can']).' '.$p['tip'], 'data' => $p];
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
                'page' => $tr($t['data']['label']).' '.$tr($t['data']['name']),
                'faq' => $tr($t['data']['q']),
                'status' => $tr($t['data']['status']).' '.$tr($t['data']['record']),
                'term' => $tr($t['data']['term']),
                default => $tr($t['title']),
            };
            $body = match ($t['kind']) {
                'process' => $tr($t['data']['sum']).' '.implode(' ', array_map(fn ($s) => $tr($s['text']), $t['data']['steps'])).' '.implode(' ', array_map($tr, $t['data']['notes'])),
                'page' => $tr($t['data']['what']).' '.implode(' ', array_map($tr, $t['data']['can'])).' '.$tr($t['data']['tip']),
                'faq' => $tr($t['data']['a']),
                'status' => $tr($t['data']['means']).' '.$tr('Status'),
                'term' => $tr($t['data']['means']),
                default => implode(' ', array_map(fn ($r) => $tr($r[0]).' '.$tr($r[1]), $t['data']['rows'])).' '.$tr('Reminders'),
            };
            $show = match ($t['kind']) {
                'page' => $tr($t['data']['label']),
                'status' => $tr($t['data']['record']).' - '.$tr($t['data']['status']),
                default => $title,
            };
            $docs[$id] = ['kind' => $t['kind'], 'title' => $title, 'show' => $show, 'body' => $body, 'data' => $t['data']];
        }
        foreach (AssistantNote::where('is_active', true)->get() as $note) {
            $use = in_array($lang, $note->langs(), true) ? $lang : null;
            if ($use) {
                $docs['note:'.$note->id] = ['kind' => 'note', 'title' => $note->{"question_$use"}.' '.$note->keywords, 'body' => $note->{"answer_$use"}, 'data' => ['q' => $note->{"question_$use"}, 'a' => $note->{"answer_$use"}]];
            }
        }
        $df = [];
        foreach ($docs as $id => $d) {
            $titleStems = self::stems($d['title'], $lang);
            $tf = array_count_values(array_merge($titleStems, $titleStems, $titleStems, self::stems($d['body'], $lang)));
            $docs[$id]['tf'] = $tf;
            $docs[$id]['len'] = array_sum($tf);
            $docs[$id]['head'] = array_flip($titleStems);
            foreach ($tf as $stem => $n) {
                $df[$stem] = ($df[$stem] ?? 0) + 1;
            }
        }
        $n = max(1, count($docs));

        return self::$index[$key] = ['docs' => $docs, 'df' => $df, 'n' => $n, 'avg' => array_sum(array_column($docs, 'len')) / $n];
    }

    /**
     * The topics that fit a question best.
     *
     * @return array<int, array{id:string,score:float,cover:float}>
     */
    public function search(User $user, string $question, string $lang): array
    {
        $ix = $this->index($user, $lang);
        $extra = '';
        foreach (self::words($question) as $w) {
            $extra .= ' '.(self::ALSO[$w] ?? '');
        }
        $query = array_values(array_unique(self::stems($question, $lang)));
        $more = array_values(array_diff(array_unique(self::stems($extra, $lang)), $query));
        if (! $query) {
            return [];
        }
        $folded = self::plain($question);
        $bias = ['process' => 1.0, 'page' => 1.0, 'faq' => 1.1, 'status' => 0.75, 'term' => 0.9, 'reminders' => 1.0, 'note' => 1.35];
        if (preg_match('~ (how|nece|ne cur|как|каким образом) ~u', $folded)) {
            $bias['process'] = 1.5;
            $bias['faq'] = 1.0;
            $bias['status'] = 0.3;
            $bias['term'] = 0.5;
        }
        if (preg_match('~ (what is|what does|what are|mean|means|status|statusu|nedir|ne demekdir|что такое|что значит|означает|статус) ~u', $folded)) {
            $bias['term'] = $bias['status'] = 1.4;
        }
        if (preg_match('~ (where|harada|hardan|hansi sehife|где|на какой странице) ~u', $folded)) {
            $bias['page'] = 1.35;
        }
        $idf = fn (string $stem) => log(1 + ($ix['n'] - ($ix['df'][$stem] ?? 0) + 0.5) / (($ix['df'][$stem] ?? 0) + 0.5));
        // A word the handbook does not know counts half: it lowers the certainty without ruling an answer out.
        $total = array_sum(array_map(fn ($stem) => $idf($stem) * (isset($ix['df'][$stem]) ? 1 : 0.5), $query));
        $found = [];
        foreach ($ix['docs'] as $id => $d) {
            $score = 0.0;
            $cover = 0.0;
            foreach ([[$query, 1.0], [$more, 0.6]] as [$stems, $weight]) {
                foreach ($stems as $stem) {
                    $tf = $d['tf'][$stem] ?? 0;
                    if (! $tf) {
                        continue;
                    }
                    $score += $weight * $idf($stem) * ($tf * 2.2) / ($tf + 1.2 * (0.25 + 0.75 * $d['len'] / max(1, $ix['avg'])));
                    if ($weight === 1.0) {
                        $cover += $idf($stem);
                    }
                }
            }
            if ($score > 0) {
                // A title that says what was asked is the strongest sign.
                $inTitle = count(array_intersect_key(array_flip($query), $d['head']));
                $head = max($inTitle / max(1, count($d['head'])), $inTitle / count($query));
                $found[] = ['id' => $id, 'score' => $score * $bias[$d['kind']] * (1 + 0.8 * $head), 'cover' => $total > 0 ? $cover / $total : 0.0];
            }
        }
        usort($found, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_slice($found, 0, 6);
    }

    /* ---------- answers ---------- */

    /** A blank answer. */
    private function blank(string $lang, string $kind, string $title = ''): array
    {
        return ['lang' => $lang, 'kind' => $kind, 'topic' => null, 'confident' => true, 'title' => $title, 'text' => [], 'steps' => [], 'points' => [], 'links' => [], 'more' => []];
    }

    /** Answer a question for one person, and remember the exchange. */
    public function ask(User $user, string $question): AssistantMessage
    {
        $question = trim((string) preg_replace('~\s+~u', ' ', $question));
        if (mb_strlen($question) < 2) {
            throw new BusinessRule('Type a question first.');
        }
        $question = mb_substr($question, 0, 500);
        $answer = $this->answer($user, $question);

        return AssistantMessage::create(['user_id' => $user->id, 'question' => $question, 'lang' => $answer['lang'], 'kind' => $answer['kind'], 'topic' => $answer['topic'], 'confident' => $answer['confident'], 'answer' => $answer]);
    }

    /** The answer itself, without saving anything. */
    public function answer(User $user, string $question): array
    {
        $lang = $this->language($question, (string) ($user->locale ?: 'en'));

        return $this->record($user, $question, $lang) ?? $this->talk($user, $question, $lang) ?? $this->waiting($user, $question, $lang) ?? $this->count($user, $question, $lang) ?? $this->fromHandbook($user, $question, $lang);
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

    /** "Where is PO-2026-0007?" */
    private function record(User $user, string $question, string $lang): ?array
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
            foreach (Handbook::for($user)['statuses'] as $group) {
                foreach ($group['rows'] as $r) {
                    if ($group['name'] === $label && $r[0] === $status) {
                        $a['text'][] = $this->say($r[1], $lang);
                    }
                }
            }
            if (isset($row->title) && $row->title) {
                $a['points'][] = (string) $row->title;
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
        if ($short && preg_match('~ (hi|hello|hey|good morning|good afternoon|good evening|salam|salamlar|sabahiniz xeyir|привет|здравствуйте|добрый день|доброе утро|добрый вечер) ~u', $q)) {
            $a = $this->blank($lang, 'talk', $this->say('Hello, :name.', $lang, [':name' => explode(' ', $user->name)[0]]));
            $a['text'][] = $this->say('Ask me how to do something in 48Source, what a status means, where a document is, or what is waiting for you.', $lang);

            return $this->starters($user, $a, $lang);
        }
        if ($short && preg_match('~ (thanks|thank you|thx|cox sag ol|sag ol|sagol|tesekkur|tesekkurler|minnetdaram|спасибо|благодарю) ~u', $q)) {
            $a = $this->blank($lang, 'talk', $this->say('You are welcome.', $lang));

            return $a;
        }
        if (preg_match('~ (who are you|what are you|what can you do|are you (an )?ai|sen kimsen|siz kimsiniz|ne ede bilirsen|ne ede bilersen|suni intellekt|кто ты|кто вы|что ты умеешь|что вы умеете|ты ии|искусственный интеллект) ~u', $q)) {
            $a = $this->blank($lang, 'talk', $this->say('The helper of 48Source', $lang));
            $a['text'][] = $this->say('I answer from the handbook, from answers your administrator taught me and from the records you are allowed to see.', $lang);
            $a['text'][] = $this->say('I am not an AI model. I run inside 48Source and nothing you type is sent anywhere else.', $lang);
            $a['points'] = [$this->say('How to do something, step by step', $lang), $this->say('What a status or a term means', $lang), $this->say('Where a document is, by its number', $lang), $this->say('How many documents are in a status', $lang), $this->say('What is waiting for you', $lang)];

            return $a;
        }

        return null;
    }

    /** A few first questions for this role. */
    public function starters(User $user, array $a, string $lang): array
    {
        $book = Handbook::for($user);
        foreach (array_slice($book['processes'], 0, 3) as $p) {
            $a['more'][] = $this->say($p['name'], $lang);
        }
        $a['more'][] = $this->say('What is waiting for me?', $lang);

        return $a;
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
                $add('Requests that close within 3 days', Rfq::visibleTo($user)->where('status', 'open')->whereBetween('deadline_at', [now(), now()->addDays(3)])->count(), 'rfqs.index', ['status' => 'open']);
            }
            if ($user->allowed('orders')) {
                $add('Draft orders not issued yet', PurchaseOrder::visibleTo($user)->where('status', 'draft')->count(), 'orders.index', ['status' => 'draft']);
            }
            if ($user->allowed('invoices')) {
                $add('Invoices to check', Invoice::visibleTo($user)->whereIn('status', ['submitted', 'matched', 'disputed'])->count(), 'invoices.index');
            }
        } elseif ($user->role === 'supplier') {
            if ($user->allowed('rfqs')) {
                $add('Open requests you can quote on', Rfq::visibleTo($user)->where('status', 'open')->count(), 'rfqs.index', ['status' => 'open']);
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

    /** "What is waiting for me?" */
    private function waiting(User $user, string $question, string $lang): ?array
    {
        $q = self::plain($question);
        if (! preg_match('~(waiting for me|waits for me|my tasks|my work|to do|todo|what should i do|what do i have|meni ne gozleyir|ne gozleyir|menim islerim|tapsiriq|ne etmeliyem|ne etmeliyik|isim var|ждет меня|меня ждет|мои задачи|что мне делать|что нужно сделать|что у меня|мне нужно сделать)~u', $q)) {
            return null;
        }
        $a = $this->blank($lang, 'waiting', $this->say('Waiting for you', $lang));
        foreach ($this->queue($user) as [$label, $n, $url]) {
            $a['points'][] = $this->say($label, $lang).': '.$n;
            $a['links'][] = [$this->say($label, $lang), $url];
        }
        if (! $a['points']) {
            $a['text'][] = $this->say('Nothing is waiting for you right now.', $lang);
        }

        return $a;
    }

    /** "How many open RFQs do I have?" */
    private function count(User $user, string $question, string $lang): ?array
    {
        $q = self::plain($question);
        // In Azerbaijani "neçə" (how many) and "necə" (how) differ by one letter that people often leave out.
        if (! preg_match('~(how many|number of|count of|nece dene|ne qeder| sayi |сколько|количество|число )~u', $q) && ! preg_match('~\bneç[əe]\b~iu', $question)) {
            return null;
        }
        $stems = array_map(self::stem(...), self::words($question));
        foreach (self::TYPES as $type => [$model, , $list, $module, $label, $words]) {
            if (! $words || ! array_intersect($stems, $words) || ! $user->allowed($module)) {
                continue;
            }
            $status = null;
            foreach ($model::STATUSES as $key => $name) {
                foreach (array_unique([self::fold($name), self::fold($this->say($name, $lang))]) as $phrase) {
                    $need = array_map(self::stem(...), self::words($phrase));
                    if ($need && ! array_diff($need, $stems)) {
                        $status = $key;
                    }
                }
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
    private function fromHandbook(User $user, string $question, string $lang): array
    {
        // People mix languages ("Awarded nə deməkdir?"), so the other two are tried when the first is not sure.
        $hits = [];
        $best = null;
        $sure = false;
        $in = $lang;
        $rank = -1.0;
        foreach (array_unique([$lang, ...self::LANGS]) as $try) {
            $found = $this->search($user, $question, $try);
            $top = $found[0] ?? null;
            $ok = $top && $top['cover'] >= 0.5 && $top['score'] >= 1.2;
            // The language of the question wins a near tie.
            $value = $top ? $top['cover'] * $top['score'] * ($try === $lang ? 1.2 : 1.0) * ($ok ? 1 : 0.1) : -1.0;
            if ($try === $lang || $value > $rank) {
                [$hits, $best, $sure, $in, $rank] = [$found, $top, (bool) $ok, $try, max($rank, $value)];
            }
        }
        // Topics are shown in the language of the question, whichever language they were found in.
        $docs = $this->index($user, $lang)['docs'] + $this->index($user, $in)['docs'];
        if (! $sure) {
            $a = $this->blank($lang, 'unknown', $this->say('I am not sure about that.', $lang));
            $a['confident'] = false;
            $a['text'][] = $hits ? $this->say('These are the closest topics I know. Pick one, or ask in other words.', $lang) : $this->say('I could not find it in the handbook. Try other words, or open the handbook.', $lang);
            foreach (array_slice($hits, 0, 4) as $h) {
                $a['more'][] = $this->heading($docs[$h['id']]);
            }
            $a['links'][] = [$this->say('Open the handbook', $lang), route('handbook')];

            return $a;
        }
        $a = $this->compose($user, $best['id'], $docs[$best['id']], $lang);
        foreach (array_slice($hits, 1, 3) as $h) {
            if ($h['score'] >= $best['score'] * 0.45) {
                $a['more'][] = $this->heading($docs[$h['id']]);
            }
        }
        $a['more'] = array_values(array_unique(array_diff($a['more'], [$a['title']])));

        return $a;
    }

    /** The text a topic is shown and asked by. */
    private function heading(array $doc): string
    {
        return $doc['kind'] === 'note' ? $doc['data']['q'] : $doc['show'];
    }

    private function compose(User $user, string $id, array $doc, string $lang): array
    {
        $d = $doc['data'];
        $a = $this->blank($lang, $doc['kind'], $this->heading($doc));
        $a['topic'] = mb_substr($id, 0, 80);
        $pages = Handbook::for($user)['pages'];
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
                break;
            case 'page':
                $a['title'] = $this->say($d['label'], $lang);
                $a['text'][] = $this->say($d['what'], $lang);
                $a['points'] = array_map(fn ($c) => $this->say($c, $lang), $d['can']);
                if ($d['tip'] !== '') {
                    $a['text'][] = $this->say($d['tip'], $lang);
                }
                if ($d['url']) {
                    $a['links'][] = [$this->say('Open :name', $lang, [':name' => $this->say($d['label'], $lang)]), $d['url']];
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
                break;
            case 'term':
                $a['text'][] = $this->say($d['means'], $lang);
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

        return $a;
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
    }
}
