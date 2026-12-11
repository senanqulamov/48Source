<?php

namespace App\Support;

/**
 * The vocabulary of Ask 48Source (resources/assistant/vocabulary/{az,en,ru}.json): every word of the site with the
 * exact forms the site writes, and the words people use instead.
 *
 * site()    reads a question in the site's own words: a word the site does not use ("tədarükçü", "vendor",
 *           "инвойс") that is a reviewed synonym of one site word becomes that word, in its dictionary form. Words the site uses,
 *           document numbers and words with two possible meanings are left as written: a wrong reading is worse
 *           than asking back.
 * known()   whether a word is a word of the site or of the vocabulary, in any of the three languages
 *
 * The general vocabularies (vocabularies/{az,en,ru}_vocab.tsv: everyday words, dialect, Baku speech, slang and texting
 * forms, idioms, proverbs, with a topic per row) add three things: spoken and texting forms read as their standard word
 * ("nətər" as "necə", "gimme" as "give me") when that word is one the assistant reads and the form means only it; the
 * topic of everyday words, so a question about food, health or sport is known to be outside 48Source (offTopic()); and
 * synonyms, English glosses and Azerbaijani equivalents that widen the search of the retrieval step (expand()), never
 * replacing a word.
 * The files are read once and kept as a compiled PHP array in storage (rebuilt when a file changes).
 */
final class AskVocabulary
{
    private static ?array $ix = null;

    /** Intents of expressions the conversation part already reads (AskTalk): those are left as written. */
    private const TALK = ['greet', 'how_are_you', 'thanks', 'bye', 'praise', 'apology', 'frustration', 'complaint', 'agreement', 'refusal', 'doubt', 'success', 'help', 'other'];

    /** Azerbaijani endings (folded) a word may carry after its dictionary form, longest first. */
    private const AZ_END = ['larimizdan', 'lerimizden', 'larinizdan', 'lerinizden', 'larimiz', 'lerimiz', 'lariniz', 'leriniz', 'larindan', 'lerinden', 'lardan', 'lerden',
        'larin', 'lerin', 'lari', 'leri', 'lara', 'lere', 'larda', 'lerde', 'lar', 'ler', 'imizi', 'inizi', 'imiz', 'iniz', 'umuz', 'unuz', 'ndan', 'nden', 'dan', 'den', 'tan', 'ten',
        'nin', 'nun', 'nda', 'nde', 'da', 'de', 'ta', 'te', 'ni', 'nu', 'na', 'ne', 'ya', 'ye', 'yi', 'yu', 'si', 'su', 'la', 'le', 'im', 'in', 'um', 'un', 'mi', 'mu', 'i', 'u', 'a', 'e', 'm', 'n'];

    /** Topics of the general vocabulary that are never work in 48Source (a word the site uses itself does not count). */
    private const OFF = ['food', 'drink', 'health', 'hosp', 'body', 'animal', 'weather', 'sport', 'relig', 'nature', 'fam', 'clothes', 'life', 'rest', 'taxi', 'edu'];

    /** Small words of English and Russian that carry no subject (Azerbaijani: the grammar words of the general vocabulary). */
    private const STOP = [
        'en' => ['a', 'an', 'the', 'is', 'are', 'was', 'were', 'be', 'been', 'am', 'do', 'does', 'did', 'i', 'me', 'my', 'we', 'our', 'us', 'you', 'your', 'it', 'its', 'this', 'that', 'these', 'those',
            'of', 'to', 'in', 'on', 'at', 'for', 'from', 'by', 'with', 'about', 'and', 'or', 'but', 'so', 'if', 'then', 'what', 'which', 'who', 'whom', 'whose', 'how', 'when', 'where', 'why',
            'can', 'could', 'would', 'should', 'will', 'shall', 'may', 'might', 'must', 'have', 'has', 'had', 'there', 'here', 'please', 'any', 'some', 'all', 'not', 'no', 'yes', 'just', 'now', 'show', 'tell', 'give', 'get', 'see', 'know', 'want', 'need', 'let', 'me', 'still', 'yet', 'so', 'far', 'already', 'ever'],
        'ru' => ['и', 'в', 'во', 'на', 'с', 'со', 'к', 'ко', 'по', 'за', 'из', 'у', 'о', 'об', 'от', 'до', 'для', 'при', 'про', 'не', 'ни', 'да', 'нет', 'а', 'но', 'или', 'же', 'ли', 'бы', 'то', 'это', 'этот', 'эта', 'эти',
            'я', 'мы', 'ты', 'вы', 'он', 'она', 'они', 'оно', 'меня', 'мне', 'мой', 'моя', 'мои', 'моих', 'нас', 'нам', 'наш', 'наши', 'наших', 'вас', 'вам', 'ваш', 'его', 'её', 'ее', 'их',
            'что', 'кто', 'как', 'где', 'когда', 'какой', 'какая', 'какие', 'какое', 'каких', 'который', 'которая', 'чей', 'чья', 'чьи', 'сколько', 'почему', 'зачем', 'ещё', 'еще', 'уже', 'был', 'была', 'было', 'были', 'есть', 'будет',
            'покажи', 'покажите', 'скажи', 'скажите', 'пожалуйста', 'можно', 'нужно', 'надо', 'сейчас', 'там', 'тут', 'здесь', 'все', 'всё', 'всех'],
    ];

    public static function forget(): void
    {
        self::$ix = null;
    }

    /** Lower case, the Azerbaijani letters folded, ё as е. */
    public static function fold(string $s): string
    {
        $s = mb_strtolower(str_replace(['İ', 'I'], ['i', 'ı'], $s));

        return strtr($s, ['ə' => 'e', 'ı' => 'i', 'ö' => 'o', 'ü' => 'u', 'ş' => 's', 'ç' => 'c', 'ğ' => 'g', 'ё' => 'е']);
    }

    private static function ix(): array
    {
        if (self::$ix !== null) {
            return self::$ix;
        }
        $dir = resource_path('assistant/vocabulary');
        $files = glob($dir.'/*.json') ?: [];
        $stamp = 0;
        foreach ([...$files, ...array_values(self::generalFiles())] as $f) {
            $stamp = max($stamp, is_file($f) ? (int) filemtime($f) : 0);
        }
        $cache = storage_path('framework/cache/ask-vocabulary.php');
        if (is_file($cache) && filemtime($cache) >= $stamp && is_array($c = @include $cache) && ($c['stamp'] ?? 0) === $stamp && ($c['v'] ?? 0) === 10) {
            return self::$ix = $c;
        }
        $ix = ['stamp' => $stamp, 'v' => 11, 'siteRu' => [], 'site' => [], 'syn' => [], 'phrase' => [], 'ru' => [], 'expr' => [], 'gen' => [], 'genRu' => [], 'rows' => [], 'stop' => [], 'proverbs' => []];
        $docs = [];
        foreach ($files as $f) {
            $doc = json_decode((string) file_get_contents($f), true);
            $docs[$doc['lang'] ?? basename($f, '.json')] = $doc;
        }
        foreach ($docs as $lang => $doc) {
            foreach ($doc['words'] ?? [] as $word => $e) {
                foreach ($e['forms'] ?? [] as $form => $n) {
                    $k = self::fold((string) $form);
                    $ix['site'][$k] = max($ix['site'][$k] ?? 0, (int) $n);
                }
                // Users type product names in English ("Air filter"): a word only records hold, written in plain Latin letters,
                // is not an Azerbaijani or Russian word to put in place of the one asked ("hava" is not "air").
                if ($lang !== 'en' && array_keys($e['where'] ?? []) === ['records'] && preg_match('~^[a-z0-9 -]+$~', (string) $word)) {
                    continue;
                }
                // The site word a synonym becomes: its dictionary form (Russian: the lemma when the list gives one).
                $head = self::fold((string) ($e['lemma'] ?? $word));
                // One meaning across the three languages: the English word it stands for.
                $concept = $lang === 'en' ? self::fold((string) $word) : self::fold((string) ($e['equivalents']['en'][0] ?? $word));
                $info = [(int) ($e['count'] ?? 1), $concept];
                foreach ($e['syn'] ?? [] as $s) {
                    $k = self::fold($s);
                    // An Azerbaijani verb is listed as "yollamaq"; people write its stem with endings ("yollayım").
                    $keys = [$k];
                    if ($lang === 'az' && preg_match('~^(.{3,}?)(maq|mek)$~u', $k, $m)) {
                        $keys[] = $m[1];
                    }
                    foreach ($keys as $k) {
                        // A word of a period ("полугодие", "quarter") is read as written: a half-year is not six months back.
                        if (preg_match(self::PERIODS, $k)) {
                            continue;
                        }
                        if (str_contains($k, ' ') || str_contains($k, '-')) {
                            $ix['phrase'][$lang][$k][$head] = $info;
                        } else {
                            $ix['syn'][$lang][$k][$head] = $info;
                            if ($lang === 'ru' && mb_strlen($k) >= 5) {
                                $ix['ru'][self::ruKey($k)][$head] = $info;
                            }
                        }
                    }
                }
            }
            foreach ($doc['expressions'] ?? [] as $x) {
                if (! in_array($x['intent'] ?? 'other', self::TALK, true)) {
                    $ix['expr'][$lang][self::fold($x['expr'])] = self::fold($x['means']);
                }
            }
        }
        foreach ($ix['site'] as $form => $n) {
            if (mb_strlen($form) >= 4 && preg_match('~[а-я]~u', $form)) {
                $ix['siteRu'][self::ruKey($form)] = true;
            }
        }
        foreach (self::generalFiles() as $lang => $file) {
            self::general($ix, $file, $lang);
        }
        self::glossRu($ix);
        foreach ($ix['phrase'] as $lang => $p) {
            uksort($ix['phrase'][$lang], fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        }
        foreach ($ix['expr'] as $lang => $p) {
            uksort($ix['expr'][$lang], fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        }
        @mkdir(dirname($cache), 0777, true);
        @file_put_contents($cache, '<?php return '.var_export($ix, true).';');

        return self::$ix = $ix;
    }

    /**
     * The general vocabularies the user keeps beside the project (vocabularies/{az,en,ru}_vocab.tsv): everyday words,
     * spoken and texting forms, idioms and proverbs, with a topic per row. In the English and Russian files the fifth
     * column is the Azerbaijani word; in the Azerbaijani file it is the English gloss.
     *
     * @return array<string,string>
     */
    private static function generalFiles(): array
    {
        return ['az' => base_path('vocabularies/az_vocab.tsv'), 'en' => base_path('vocabularies/en_vocab.tsv'), 'ru' => base_path('vocabularies/ru_vocab.tsv')];
    }

    /**
     * Grammar words of the English and Russian files that still say something in a question about the work
     * ("last month", "more than", "первый", "после"): they are not set aside as empty words.
     */
    /** Words of a period, which the figures read as written: never put in the place of another word, nor another put for them. */
    private const PERIODS = '~^(?:полугоди\w*|полгода|квартал\w*|yarimil\w*|yari il\w*|rub|rubu|rubde|rubun|rubler\w*|quarter\w*|half|halves|halfyear|semester\w*|h[12]|q[1-4])$~u';

    private const KEEP = ['last', 'next', 'first', 'second', 'third', 'number', 'percent', 'times', 'today', 'tomorrow', 'yesterday', 'now', 'soon', 'later', 'early', 'late', 'ago',
        'most', 'more', 'less', 'least', 'fewer', 'half', 'quarter', 'double', 'best', 'worst', 'better', 'worse', 'before', 'after', 'since', 'until', 'over', 'under', 'between',
        'without', 'per', 'plus', 'minus', 'during', 'within', 'against', 'except', 'including', 'regarding', 'currently', 'recently', 'already', 'only', 'exactly', 'total', 'each', 'every', 'none', 'both',
        'больше', 'меньше', 'много', 'мало', 'несколько', 'после', 'перед', 'между', 'без', 'против', 'кроме', 'вместо', 'сегодня', 'завтра', 'вчера', 'скоро', 'позже', 'раньше',
        'рано', 'поздно', 'всегда', 'часто', 'редко', 'недавно', 'давно', 'первый', 'второй', 'третий', 'последний', 'половина', 'процент', 'номер', 'раз', 'штука', 'назад', 'вовремя', 'каждый', 'только', 'ровно', 'никто'];

    /**
     * Reads one general vocabulary into the index: rows (head, topic, kind, synonyms, English gloss, Azerbaijani word), the
     * rows of every written form, grammar words, proverbs, and spoken or texting forms that become their standard word.
     */
    private static function general(array &$ix, string $file, string $lang): void
    {
        if (! is_file($file) || ! ($fh = fopen($file, 'r'))) {
            return;
        }
        $ix['gen'][$lang] ??= [];
        $ix['rows'][$lang] ??= [];
        $ix['stop'][$lang] ??= [];
        $numbers = ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fifteen', 'twenty', 'thirty', 'forty', 'fifty', 'hundred', 'thousand', 'million', 'billion',
            'ноль', 'один', 'два', 'три', 'четыре', 'пять', 'шесть', 'семь', 'восемь', 'девять', 'десять', 'одиннадцать', 'двенадцать', 'пятнадцать', 'двадцать', 'тридцать', 'сорок', 'пятьдесят', 'сто', 'тысяча', 'миллион', 'миллиард'];
        while (($line = fgets($fh)) !== false) {
            if ($line === '' || $line[0] === '#' || trim($line) === '') {
                continue;
            }
            $c = array_pad(explode("\t", rtrim($line, "\r\n")), 8, '');
            [, $type, $cat, $head, $other, $syn, $vars] = $c;
            $head = trim($head, " ?!.");
            if ($head === '' || str_contains($head, '...')) {
                continue;
            }
            $fh_ = self::fold($head);
            $syns = array_values(array_filter(array_map(fn ($x) => self::fold(trim($x, " ?!.")), explode('|', $syn))));
            $forms = array_values(array_filter(array_map(fn ($x) => self::fold(trim(explode('@', $x)[0], " ?!.")), explode('|', $vars))));
            // Azerbaijani rows: the English gloss as one word, for the records written in English ("kofe" finds "coffee capsules").
            // English rows: the word itself. Russian rows: found later through their Azerbaijani word (glossRu()).
            $gloss = '';
            $az = '';
            if ($lang === 'az') {
                $gloss = self::fold(trim(preg_split('~[/(,;]~', $other)[0] ?? ''));
                $gloss = preg_match('~^(to |a |an |the )?([a-z-]{3,})$~', $gloss, $gm) ? $gm[2] : '';
            } else {
                $az = self::fold(trim(preg_split('~[/(,;]~', $other)[0] ?? '', " ?!."));
                if ($lang === 'en' && preg_match('~^(to )?([a-z-]{3,})$~', $fh_, $gm)) {
                    $gloss = $gm[2];
                }
            }
            $heads[$fh_] = true;
            $r = count($ix['rows'][$lang]);
            $ix['rows'][$lang][] = [$fh_, $cat, $type, array_slice($syns, 0, 6), $gloss, $az];
            if ($type === 'g') {
                foreach ([$fh_, ...$forms] as $w) {
                    if (! str_contains($w, ' ') && ($lang === 'az' || (! in_array($w, self::KEEP, true) && ! in_array($w, $numbers, true)))) {
                        $ix['stop'][$lang][$w] = true;
                    }
                }
            }
            if ($type === 'p') {
                foreach ([$fh_, ...$syns] as $w) {
                    if (substr_count($w, ' ') >= 2) {
                        $ix['proverbs'][] = $w;
                    }
                }

                continue;
            }
            foreach ([$fh_, ...$syns, ...$forms] as $w) {
                $w = $lang === 'en' ? (string) preg_replace('~^to ~', '', $w) : $w;
                if (! str_contains($w, ' ') && mb_strlen($w) >= 2) {
                    $ix['gen'][$lang][$w][] = $r;
                    if ($lang === 'ru' && mb_strlen($w) >= 5) {
                        $ix['genRu'][self::ruKey($w)][] = $r;
                    }
                }
            }
            // Spoken and texting forms (and a slang headword's first synonym) become the standard word, if the assistant reads that word.
            // (Collected first: a form given for two different words, "щас" for "сейчас" and "подождите", is left as written.)
            foreach ($type === 'd' && $syns ? [$fh_ => $syns[0]] : array_fill_keys($forms, $fh_) as $form => $to) {
                $to = $lang === 'en' ? (string) preg_replace('~^to ~', '', $to) : $to;
                if ($form !== $to) {
                    $spoken[$form][$to] = $gloss;
                }
            }
        }
        fclose($fh);
        foreach ($spoken ?? [] as $form => $tos) {
            if (count($tos) !== 1) {
                continue;
            }
            $to = (string) array_key_first($tos);
            $gloss = $tos[$to];
            // A spoken form that is a word of its own row ("bəri" is "bura" when spoken, and "since" as itself) stays as written.
            if (isset($ix['site'][$form]) || isset($ix['syn'][$lang][$form]) || isset($heads[$form]) || mb_strlen($form) < 3 || preg_match(self::PERIODS, $form)) {
                continue;
            }
            $known = true;
            foreach (explode(' ', $to) as $w) {
                $known = $known && (($lang === 'az' ? isset($ix['site'][$w]) : self::siteWord($w, $lang, $ix)) || self::understood($w));
            }
            if (! $known) {
                continue;
            }
            $info = [1, $gloss !== '' ? $gloss : $to];
            if (str_contains($form, ' ')) {
                $ix['phrase'][$lang][$form][$to] ??= $info;
            } else {
                $ix['syn'][$lang][$form][$to] = $info;
            }
        }
    }

    /** The English gloss of a Russian row, through its Azerbaijani word ("кофе" -> "qəhvə" -> "coffee"). */
    private static function glossRu(array &$ix): void
    {
        foreach ($ix['rows']['ru'] ?? [] as $i => $row) {
            $az = $row[5];
            foreach (array_slice($az !== '' ? ($ix['gen']['az'][$az] ?? []) : [], 0, 1) as $r) {
                $ix['rows']['ru'][$i][4] = $ix['rows']['az'][$r][4];
            }
        }
    }

    /** The rows of the general vocabulary for a word as written, or for its dictionary form. */
    private static function genRows(string $w, string $lang, array $ix): array
    {
        if (isset($ix['gen'][$lang][$w])) {
            return $ix['gen'][$lang][$w];
        }
        if ($lang === 'az') {
            $g = self::generalBase($w, $ix);

            return $g !== null ? $ix['gen']['az'][$g] : [];
        }
        if ($lang === 'ru') {
            return mb_strlen($w) >= 5 ? ($ix['genRu'][self::ruKey($w)] ?? []) : [];
        }
        if (isset(self::EN_IRREGULAR[$w], $ix['gen']['en'][self::EN_IRREGULAR[$w]])) {
            return $ix['gen']['en'][self::EN_IRREGULAR[$w]];
        }
        foreach ([['ies', 'y'], ['es', ''], ['s', ''], ['ed', ''], ['ed', 'e'], ['ing', ''], ['ing', 'e']] as [$end, $put]) {
            if (str_ends_with($w, $end) && mb_strlen($w) - mb_strlen($end) >= 3 && isset($ix['gen']['en'][$b = mb_substr($w, 0, -mb_strlen($end)).$put])) {
                return $ix['gen']['en'][$b];
            }
        }

        return [];
    }

    /** Whether a word carries no subject: a grammar word, a pronoun, a question word. */
    public static function stopword(string $word, string $lang): bool
    {
        $w = self::fold($word);
        $stop = self::ix()['stop'][$lang] ?? [];

        if ($lang === 'az') {
            // "hansıdır", "nədir", "kimdir": a question word with the copula.
            $bare = (string) preg_replace('~(dir|dur|dirmi|durmu|di|du)$~u', '', $w);

            return isset($stop[$w]) || (mb_strlen($bare) >= 2 && isset($stop[$bare]));
        }

        return in_array($w, self::STOP[$lang] ?? [], true) || isset($stop[$w]);
    }

    /**
     * Words of a question that are about everyday life outside 48Source (food, health, sport, weather…). Empty when
     * the question names anything of the work (a document, stock, a price, buying, delivery, a record number), and for
     * a word the site writes itself or whose English is a product in the records ("şəkər": sugar is in the catalogue).
     *
     * @return array<int,string>
     */
    /** Folded words of supplier and store names ("Zirvə Mexaniki", "Sahil Tikinti"): a name, not a word of everyday life. */
    public static function nameWords(): array
    {
        static $words = null;
        if ($words === null) {
            $words = [];
            try {
                $names = \App\Models\Supplier::query()->pluck('name')->all();
                if (class_exists(\App\Models\Store::class)) {
                    $names = [...$names, ...\App\Models\Store::query()->pluck('name')->all()];
                }
                foreach ($names as $name) {
                    foreach (preg_split('~[^\pL]+~u', self::fold((string) $name), -1, PREG_SPLIT_NO_EMPTY) as $w) {
                        mb_strlen($w) >= 4 && $words[$w] = true;
                    }
                }
            } catch (\Throwable) {
                $words = [];
            }
        }

        return $words;
    }

    public static function offTopic(string $question, string $lang = 'az'): array
    {
        $ix = self::ix();
        $folded = self::fold($question);
        if (preg_match('~[a-z]{2,5}-?\d~', $folded) || self::aboutWork($folded)) {
            return [];
        }
        $off = [];
        foreach (preg_split('~[^\pL]+~u', $folded, -1, PREG_SPLIT_NO_EMPTY) as $w) {
            if (mb_strlen($w) < 3 || self::stopword($w, $lang) || self::siteWord($w, $lang, $ix) || isset(self::nameWords()[$w])) {
                continue;
            }
            $rows = self::genRows($w, $lang, $ix);
            if (! $rows || array_diff(array_map(fn ($r) => $ix['rows'][$lang][$r][1], $rows), self::OFF)) {
                continue;
            }
            $gloss = $ix['rows'][$lang][$rows[0]][4];
            if ($gloss !== '' && self::siteWord($gloss, 'en', $ix)) {
                continue;
            }
            $off[] = $w;
        }

        return $off;
    }

    /** Words of buying and delivering, beside the documents and things of AskLexicon::OBJECTS. */
    private const WORK = ['alis', 'almaq', 'alim', 'alaq', 'aliram', 'aliriq', 'satin', 'satis', 'qiymet', 'mehsul', 'magaza', 'katalog', 'catdir', 'teslim', 'odenis', 'odenil', 'tedaruk', 'techiz',
        'buy', 'purchas', 'price', 'product', 'catalog', 'deliver', 'shipment', 'payment', 'paid', 'procure', 'купить', 'покуп', 'закуп', 'цен', 'товар', 'магазин', 'каталог', 'доставк', 'оплат', 'постав',
        // Access to the system itself: "ona sistemə giriş necə açım?", "give him a login", "доступ в систему".
        'sistem', 'system', 'server', 'сервер', 'site', 'сайт', 'sayt', 'giris', 'parol', 'istifadeci', 'login', 'log in', 'access', 'password', 'account', 'система', 'систем', 'вход', 'доступ', 'пароль', 'учетн', 'учётн', 'логин', 'пользовател',
        // A contract's ceiling and limits ("tavanı", "потолок"), not a room's.
        'tavan', 'hedd', 'limit', 'ceiling', 'потол', 'лимит'];

    /** Whether folded text names something of the work in 48Source. */
    public static function aboutWork(string $folded): bool
    {
        $words = preg_split('~[^\pL\pN]+~u', $folded, -1, PREG_SPLIT_NO_EMPTY);
        foreach (AskLexicon::OBJECTS as $patterns) {
            foreach ($patterns as $p) {
                if (str_starts_with($p, '=')) {
                    if (in_array(substr($p, 1), $words, true)) {
                        return true;
                    }
                } elseif (str_contains($p, ' ') ? str_contains($folded, $p) : (bool) preg_grep('~^'.preg_quote($p, '~').'~u', $words)) {
                    return true;
                }
            }
        }
        foreach (self::WORK as $p) {
            if (preg_grep('~^'.preg_quote($p, '~').'~u', $words)) {
                return true;
            }
        }

        return false;
    }

    /** The general vocabulary's word behind an Azerbaijani word with endings ("bişirilir" of "bişirmək"). */
    private static function generalBase(string $w, array $ix): ?string
    {
        foreach (self::AZ_END as $end) {
            if (str_ends_with($w, $end) && mb_strlen($w) - mb_strlen($end) >= 3) {
                $b = mb_substr($w, 0, mb_strlen($w) - mb_strlen($end));
                foreach ([$b, $b.'maq', $b.'mek', str_ends_with($b, 'g') ? mb_substr($b, 0, -1).'q' : null, str_ends_with($b, 'y') ? mb_substr($b, 0, -1).'k' : null] as $try) {
                    if ($try !== null && isset($ix['gen']['az'][$try])) {
                        return $try;
                    }
                }
            }
        }
        // Verb forms: "bişirilir", "gedirəm", "yazacağam" (the stem, then the infinitive).
        if (preg_match('~^(.{2,}?)(il|in|ir|ur|ar|er|acag|eceg|ib|ub|mis|mus|di|du|ti|tu)(ir|ur|am|em|iq|ik|san|sen|siniz|sunuz|lar|ler|dir|dur)?$~u', $w, $m)) {
            $stem = $m[1];
            foreach ([$stem.'maq', $stem.'mek', rtrim($stem, 'y').'maq', rtrim($stem, 'y').'mek'] as $try) {
                if (isset($ix['gen']['az'][$try])) {
                    return $try;
                }
            }
        }

        return null;
    }

    /**
     * Words that may stand for this one in a search: its site word, its synonyms and English gloss in the general
     * vocabulary, its stem. Used to widen a search only; nothing in the question is replaced by them.
     *
     * @return array<int,string> folded words, the word itself first
     */
    public static function expand(string $word, string $lang): array
    {
        $ix = self::ix();
        $w = self::fold($word);
        $out = [$w];
        if ($head = self::one($ix['syn'][$lang][$w] ?? null)) {
            $out[] = $head;
        }
        if ($lang === 'az') {
            if (($b = self::azBase($w, $ix['site'])) !== null) {
                $out[] = $b;
            }
            if (($b = self::azStem($w)) !== $w) {
                $out[] = $b;
            }
        } elseif ($lang === 'ru' && mb_strlen($w) >= 5) {
            $out[] = self::ruKey($w);
            if ($head = self::one($ix['ru'][self::ruKey($w)] ?? null)) {
                $out[] = $head;
            }
        } elseif ($lang === 'en') {
            if (isset(self::EN_IRREGULAR[$w])) {
                $out[] = self::EN_IRREGULAR[$w];
            }
            foreach ([['ies', 'y'], ['es', ''], ['s', ''], ['ed', ''], ['ing', '']] as [$end, $put]) {
                if (str_ends_with($w, $end) && mb_strlen($w) - mb_strlen($end) >= 3) {
                    $out[] = mb_substr($w, 0, -mb_strlen($end)).$put;

                    break;
                }
            }
        }
        // The general vocabulary: the row's head, three synonyms, its English gloss and its Azerbaijani word.
        foreach (array_slice(self::genRows($w, $lang, $ix), 0, 2) as $r) {
            [$h, , $type, $syns, $gloss, $az] = $ix['rows'][$lang][$r];
            if ($type === 'g') {
                continue;
            }
            foreach ([$h, ...array_slice($syns, 0, 3), $gloss, $az] as $x) {
                if ($x !== '' && ! str_contains($x, ' ')) {
                    $out[] = $x;
                }
            }
        }

        return array_values(array_unique(array_filter($out, fn ($x) => mb_strlen($x) >= 2)));
    }

    /**
     * An Azerbaijani word without its endings, whether or not the site has the rest: "əliyevin" -> "eliyev",
     * "hansıdır" -> "hansi", "sifarişlərimiz" -> "sifaris". At least three letters stay.
     */
    public static function azStem(string $word): string
    {
        $all = self::azStems($word);

        return end($all);
    }

    /**
     * The word after each ending taken off, the word itself first: "korzinamdakı" -> korzinamdaki, korzinam, korzina.
     *
     * @return array<int,string>
     */
    public static function azStems(string $word): array
    {
        $w = self::fold($word);
        $out = [$w];
        foreach (['dir', 'dur', 'dirmi', 'durmu', 'mi', 'mu', 'daki', 'deki', 'dagi', 'degi', 'taki', 'teki'] as $end) {
            if (str_ends_with($w, $end) && mb_strlen($w) - mb_strlen($end) >= 4) {
                $w = mb_substr($w, 0, -mb_strlen($end));
                $out[] = $w;

                break;
            }
        }
        for ($pass = 0; $pass < 3; $pass++) {
            foreach (self::AZ_END as $end) {
                if (str_ends_with($w, $end) && mb_strlen($w) - mb_strlen($end) >= 4) {
                    $w = mb_substr($w, 0, -mb_strlen($end));
                    $out[] = $w;

                    continue 2;
                }
            }
            break;
        }

        return $out;
    }

    /** Proverbs of the general vocabulary (folded), to set aside around a question. */
    public static function proverbs(): array
    {
        return self::ix()['proverbs'];
    }

    /** A Russian word without its ending, enough to find its forms. */
    private static function ruKey(string $w): string
    {
        return (string) preg_replace('~(иями|ями|ами|ией|ием|иях|ого|его|ому|ему|ыми|ими|ая|яя|ое|ее|ые|ие|ый|ий|ой|ей|ам|ям|ах|ях|ом|ем|ов|ев|ию|ью|ия|ья|а|я|о|е|ы|и|у|ю|ь|й)$~u', '', $w);
    }

    /** Whether a word (any language, with or without the Azerbaijani letters) is a word of the site or of the vocabulary. */
    public static function known(string $word): bool
    {
        $ix = self::ix();
        $w = self::fold($word);
        if (isset($ix['site'][$w])) {
            return true;
        }
        foreach ($ix['syn'] as $map) {
            if (isset($map[$w])) {
                return true;
            }
        }

        return isset($ix['ru'][self::ruKey($w)]) || self::azBase($w, $ix['site']) !== null;
    }

    /** The dictionary form behind an Azerbaijani word with endings, if $set has it. */
    private static function azBase(string $w, array $set): ?string
    {
        foreach (self::AZ_END as $end) {
            if (str_ends_with($w, $end) && mb_strlen($w) - mb_strlen($end) >= 3) {
                $b = mb_substr($w, 0, mb_strlen($w) - mb_strlen($end));
                if (isset($set[$b])) {
                    return $b;
                }
                // tapşırığı -> tapşırıq
                foreach (['g' => 'q', 'y' => 'k'] as $from => $to) {
                    if (str_ends_with($b, $from) && isset($set[mb_substr($b, 0, -1).$to])) {
                        return mb_substr($b, 0, -1).$to;
                    }
                }
            }
        }

        return null;
    }

    /**
     * The one site word a synonym stands for: the only one, or the most used of several that mean the same (the same
     * English word: "göndər" and "göndərəcək" are both "send"). Null when it may mean two different things.
     */
    private static function one(?array $heads): ?string
    {
        if (! $heads) {
            return null;
        }
        uasort($heads, fn ($a, $b) => $b[0] <=> $a[0]);
        if (count(array_unique(array_column($heads, 1))) > 1) {
            // Two meanings: only when one is at least ten times as common as the other ("zakaz": sifariş 470, sifarişdə 2).
            $n = array_column(array_values($heads), 0);
            if ($n[0] < 10 * max(1, $n[1])) {
                return null;
            }
        }

        return (string) array_key_first($heads);
    }

    /** English forms the endings do not give. */
    private const EN_IRREGULAR = ['spent' => 'spend', 'paid' => 'pay', 'sent' => 'send', 'sold' => 'sell', 'bought' => 'buy', 'made' => 'make', 'gave' => 'give', 'given' => 'give',
        'took' => 'take', 'taken' => 'take', 'got' => 'get', 'went' => 'go', 'gone' => 'go', 'did' => 'do', 'done' => 'do', 'was' => 'be', 'were' => 'be', 'been' => 'be',
        'had' => 'have', 'has' => 'have', 'saw' => 'see', 'seen' => 'see', 'found' => 'find', 'kept' => 'keep', 'left' => 'leave', 'told' => 'tell', 'chose' => 'choose',
        'chosen' => 'choose', 'won' => 'win', 'brought' => 'bring', 'built' => 'build', 'wrote' => 'write', 'written' => 'write', 'held' => 'hold', 'met' => 'meet', 'lost' => 'lose', 'shown' => 'show'];

    /** Whether a word is one of the site's words in some form: "spent" of "spend", "fakturalarımız" of "faktura", "заказами" of "заказ". */
    private static function siteWord(string $w, string $lang, array $ix): bool
    {
        if (isset($ix['site'][$w])) {
            return true;
        }
        if (isset(self::EN_IRREGULAR[$w]) && isset($ix['site'][self::EN_IRREGULAR[$w]])) {
            return true;
        }
        if (preg_match('~[a-z]~', $w)) {
            foreach ([['ies', 'y'], ['es', ''], ['s', ''], ['ed', ''], ['ed', 'e'], ['ing', ''], ['ing', 'e'], ['er', ''], ['ly', '']] as [$end, $put]) {
                if (str_ends_with($w, $end) && isset($ix['site'][mb_substr($w, 0, -mb_strlen($end)).$put])) {
                    return true;
                }
            }
        }
        if (self::azBase($w, $ix['site']) !== null) {
            return true;
        }

        return mb_strlen($w) >= 5 && preg_match('~[а-я]~u', $w) && isset($ix['siteRu'][self::ruKey($w)]);
    }

    /** Whether the assistant already reads this word: the interface, the conversation lexicon, the meanings, the rankings. */
    private static function understood(string $w): bool
    {
        return AskLexicon::knownWord($w) || AskMeaning::knows($w) || \App\Services\AskRank::knows($w);
    }

    /** Whether every word of a phrase is the site's own or one the assistant reads already: then it is left as written. */
    private static function allOwn(string $text, array $ix): bool
    {
        foreach (preg_split('~[^\pL]+~u', self::fold($text), -1, PREG_SPLIT_NO_EMPTY) as $w) {
            if (! isset($ix['site'][$w]) && ! self::understood($w)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The question in the site's words. Returns the text and what was read differently ([written => read as]).
     *
     * @return array{0:string,1:array<string,string>}
     */
    public static function site(string $question, string $lang): array
    {
        $ix = self::ix();
        if (! in_array($lang, ['az', 'en', 'ru'], true)) {
            return [$question, []];
        }
        $changed = [];
        $text = $question;
        // Idioms first ("on my plate", "в долгий ящик"): their meaning, in plain words.
        foreach ($ix['expr'][$lang] ?? [] as $expr => $means) {
            $text = (string) preg_replace_callback(self::pattern($expr, ''), function ($m) use ($expr, $means, $ix, &$changed) {
                // "running low", "thank you": words the assistant reads already, left to it.
                if (self::allOwn($m[0], $ix)) {
                    return $m[0];
                }
                $changed[$expr] = $means;

                return $means;
            }, $text);
        }
        // Phrases of several words ("sign off", "pul sərf etmək"), longest first; the last word may have endings.
        foreach ($ix['phrase'][$lang] ?? [] as $phrase => $heads) {
            // Never into a bare abbreviation ("purchase order" is not "po").
            // Nor into the same words as a dictionary form ("sifariş ver" is not "sifariş vermək" + its endings).
            // Nor into a word with the ending of "when it happens" ("qazandıqda"): never a dictionary form.
            if (($head = self::one($heads)) && mb_strlen($head) >= 3 && ! str_starts_with($head, $phrase) && ! preg_match('~(diqda|dikde|duqda|dukde|tiqda|tikde)$~', $head)) {
                $text = (string) preg_replace_callback(self::pattern($phrase, '(\pL{0,6})'), function ($m) use ($phrase, $head, $ix, &$changed) {
                    // A word joined with a hyphen of two site words ("hesab-faktura") is the site's own.
                    $halves = explode('-', AskVocabulary::fold($m[0]));
                    if (count($halves) === 2 && ($ix['site'][$halves[0]] ?? 0) >= 3 && AskVocabulary::known($halves[1])) {
                        return $m[0];
                    }
                    if (self::allOwn($m[0], $ix)) {
                        return $m[0];
                    }
                    $changed[$phrase] = $head;

                    return $head.($m[1] ?? '');
                }, $text);
            }
        }
        // Single words, as written, the rest of the text untouched.
        // (A closure, not an arrow function: it must write to $changed.)
        $text = (string) preg_replace_callback('~[\pL][\pL\-]*~u', function ($m) use ($lang, $ix, &$changed) {
            return self::word($m[0], $lang, $ix, $changed);
        }, $text);

        return $changed ? [$text, $changed] : [$question, []];
    }

    /** A pattern for a folded phrase that matches it with or without the Azerbaijani letters, as a whole phrase. */
    private static function pattern(string $folded, string $tail): string
    {
        $map = ['e' => '[eə]', 'i' => '[iıİI]', 'o' => '[oö]', 'u' => '[uü]', 's' => '[sş]', 'c' => '[cç]', 'g' => '[gğ]', 'е' => '[её]', ' ' => '[\s\-]+'];
        $p = '';
        foreach (mb_str_split($folded) as $ch) {
            $p .= $map[$ch] ?? preg_quote($ch, '~');
        }

        return '~(?<![\pL\pN])'.$p.$tail.'(?![\pL\pN])~iu';
    }

    private static function word(string $written, string $lang, array $ix, array &$changed): string
    {
        $w = self::fold($written);
        $syn = $ix['syn'][$lang] ?? [];
        // A word the site writes itself, in any of its forms, or one the assistant reads already ("отличный", "thanks"), stays.
        if (mb_strlen($w) < 3 || preg_match('~\d~', $w) || preg_match(self::PERIODS, $w) || self::siteWord($w, $lang, $ix) || self::understood($w)) {
            return $written;
        }
        if ($head = self::one($syn[$w] ?? null)) {
            $changed[$w] = $head;

            return $head;
        }
        if ($lang === 'az') {
            if (self::azBase($w, $ix['site']) !== null) {
                return $written;
            }
            foreach (self::AZ_END as $end) {
                if (str_ends_with($w, $end) && mb_strlen($w) - mb_strlen($end) >= 3) {
                    $b = mb_substr($w, 0, mb_strlen($w) - mb_strlen($end));
                    foreach ([$b, str_ends_with($b, 'g') ? mb_substr($b, 0, -1).'q' : null, str_ends_with($b, 'y') ? mb_substr($b, 0, -1).'k' : null] as $try) {
                        if ($try !== null && ($head = self::one($syn[$try] ?? null))) {
                            $changed[$w] = $head;

                            return $head;
                        }
                    }
                }
            }
            // Several endings ("zakazlarımı", "korzinamdakı"): the word without all of them.
            foreach (array_slice(self::azStems($w), 1) as $st) {
                foreach ([$st, str_ends_with($st, 'g') ? mb_substr($st, 0, -1).'q' : null] as $try) {
                    if ($try !== null && ! isset($ix['site'][$try]) && ($head = self::one($syn[$try] ?? null))) {
                        $changed[$w] = $head;

                        return $head;
                    }
                }
            }
        } elseif ($lang === 'ru' && mb_strlen($w) >= 5) {
            if ($head = self::one($ix['ru'][self::ruKey($w)] ?? null)) {
                $changed[$w] = $head;

                return $head;
            }
        } elseif ($lang === 'en') {
            foreach (['ies' => 'y', 'es' => '', 's' => '', 'ed' => '', 'ing' => ''] as $end => $put) {
                if (str_ends_with($w, $end) && ($head = self::one($syn[mb_substr($w, 0, -mb_strlen($end)).$put] ?? null))) {
                    $changed[$w] = $head;

                    return $head;
                }
            }
        }

        return $written;
    }
}
