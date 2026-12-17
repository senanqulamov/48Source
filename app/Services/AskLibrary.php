<?php

namespace App\Services;

use App\Models\User;
use App\Support\AskVocabulary;
use App\Support\Handbook;

/**
 * The knowledge library of Ask 48Source: everything written about the application (resources/assistant/knowledge),
 * cut into passages and searched by the words of a question.
 *
 * Files
 *   {lang}/overview.md, {lang}/modules/*.md, {lang}/processes/*.md, {lang}/roles/*.md, {lang}/situations/*.md and
 *   {lang}/reference/*.md in English, Azerbaijani and Russian. A file that exists only in English is read in every language.
 *   access.json says what a person needs to read each of them: the permission area of a module and the roles that
 *   have it in their menu, the permissions of a page, the role of a role guide, and the files only administrators read.
 * Passages
 *   A file is cut at its headings; a long section is cut again at its paragraphs, a question with its answer staying
 *   together. Every passage carries the path of headings above it.
 * Search
 *   The words of the question without the small ones, each widened with the words that may stand for it
 *   (AskVocabulary::expand()), ranked with BM25; a word of the heading counts three times. Only passages the person
 *   may read are ranked.
 * The index is built once per language and kept as a file; it is rebuilt when a knowledge file changes
 * (php artisan assistant:library builds it ahead of the first question).
 */
final class AskLibrary
{
    private const PASSAGE = 1200;

    private const K1 = 1.2;

    private const B = 0.75;

    /** @var array<string,array> the index of each language, read once per request */
    private static array $loaded = [];

    private static ?array $access = null;

    private static ?string $signature = null;

    public static function dir(): string
    {
        return resource_path('assistant/knowledge');
    }

    public static function enabled(): bool
    {
        return (bool) config('services.assistant.library', true) && is_dir(self::dir().'/en');
    }

    public static function forget(): void
    {
        self::$loaded = [];
        self::$access = null;
        self::$signature = null;
    }

    /**
     * The passages that best match a question, for one person.
     *
     * @return array<int,array{id:string,file:string,title:string,text:string,score:float}>
     */
    public function search(User $user, string $question, string $lang, int $limit = 7, int $budget = 9000): array
    {
        if (! self::enabled()) {
            return [];
        }
        $lang = in_array($lang, ['en', 'az', 'ru'], true) ? $lang : 'en';
        $ix = $this->index($lang);
        $groups = $this->groups($question, $lang, $ix);
        if (! $groups) {
            return [];
        }
        $n = max(1, count($ix['chunks']));
        $scores = [];
        foreach ($groups as $terms) {
            // One word of the question, in all its forms: how often a passage has any of them.
            $tf = [];
            foreach ($terms as $term) {
                foreach ($ix['post'][$term] ?? [] as $doc => $f) {
                    $tf[$doc] = max($tf[$doc] ?? 0, $f);
                }
            }
            if (! $tf) {
                continue;
            }
            $idf = log(1 + ($n - count($tf) + 0.5) / (count($tf) + 0.5));
            foreach ($tf as $doc => $f) {
                $norm = 1 - self::B + self::B * ($ix['len'][$doc] / max(1, $ix['avg']));
                $scores[$doc] = ($scores[$doc] ?? 0) + $idf * ($f * (self::K1 + 1)) / ($f + self::K1 * $norm);
            }
        }
        arsort($scores);
        $out = [];
        $used = 0;
        $may = [];
        $seen = [];
        foreach ($scores as $doc => $score) {
            [$file, $title, $text, $gate] = $ix['chunks'][$doc];
            $key = json_encode($gate);
            if (! ($may[$key] ??= $this->allows($user, $gate))) {
                continue;
            }
            // The same question is written under its module and in the reference: once is enough.
            $same = md5($text);
            if (isset($seen[$same]) || ($out && $used + mb_strlen($text) > $budget)) {
                continue;
            }
            $seen[$same] = true;
            $out[] = ['id' => $lang.':'.$doc, 'file' => $file, 'title' => $title, 'text' => $text, 'score' => round($score, 3)];
            $used += mb_strlen($text);
            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }

    /** How much the library holds, per language: files, passages and words. */
    public function stats(): array
    {
        $out = [];
        foreach (['en', 'az', 'ru'] as $lang) {
            $ix = $this->index($lang);
            $out[$lang] = ['files' => count(array_unique(array_column($ix['chunks'], 0))), 'passages' => count($ix['chunks']), 'words' => count($ix['post'])];
        }

        return $out;
    }

    /** Whether this person may read a passage with this gate. */
    private function allows(User $user, array $gate): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        if (! empty($gate['admin'])) {
            return false;
        }
        if (isset($gate['role']) && $gate['role'] !== $user->role) {
            return false;
        }
        if (isset($gate['roles']) && ! in_array($user->role, $gate['roles'], true)) {
            return false;
        }
        if (isset($gate['process'])) {
            static $mine = [];
            $mine[$user->id.':'.$user->role] ??= array_column(Handbook::for($user)['processes'], 'id');
            if (! in_array($gate['process'], $mine[$user->id.':'.$user->role], true)) {
                return false;
            }
        }
        if (isset($gate['area']) && ! $user->allowed($gate['area'])) {
            return false;
        }
        foreach ($gate['needs'] ?? [] as [$area, $ability]) {
            if (! $user->allowed($area, $ability)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The words of a question, each as the terms of the index that may stand for it.
     *
     * @return array<int,array<int,string>>
     */
    private function groups(string $question, string $lang, array $ix): array
    {
        $out = [];
        preg_match_all('~[\pL]+|\d{2,}~u', $question, $m);
        foreach ($m[0] as $tok) {
            $f = AskVocabulary::fold($tok);
            if (mb_strlen($f) < 2 || AskVocabulary::stopword($f, $lang) || ($lang !== 'en' && AskVocabulary::stopword($f, 'en'))) {
                continue;
            }
            $terms = [];
            foreach (AskVocabulary::expand($f, $lang) as $alt) {
                foreach (array_unique([$alt, self::stem($alt, $lang), self::stem($alt, 'en')]) as $t) {
                    if (isset($ix['post'][$t])) {
                        $terms[$t] = true;
                    }
                }
                // "təsdiq" also finds "təsdiqləmək", "quoted" also "quotation": a word of four letters or more, or what
                // is left of it without its ending, is the start of longer ones.
                foreach (array_unique([$alt, self::stem($alt, $lang)]) as $start) {
                    if (mb_strlen($start) < 4) {
                        continue;
                    }
                    foreach ($ix['first'][mb_substr($start, 0, 2)] ?? [] as $t) {
                        if (str_starts_with($t, $start)) {
                            $terms[$t] = true;
                        }
                    }
                }
            }
            if ($terms) {
                $out[$f] = array_keys($terms);
            }
        }

        return array_values($out);
    }

    /** A word without its ending, the same way for the passages and for the question. */
    private static function stem(string $word, string $lang): string
    {
        if ($lang === 'az') {
            return AskVocabulary::azStem($word);
        }
        if ($lang === 'ru') {
            return mb_strlen($word) > 5 ? (string) preg_replace('~(?:иями|ями|ами|ого|его|ому|ему|ыми|ими|иях|ах|ях|ов|ев|ей|ой|ий|ый|ая|яя|ое|ее|ые|ие|ую|юю|ом|ем|ам|ям|а|я|о|е|ы|и|у|ю|ь)$~u', '', $word) : $word;
        }
        foreach ([['ies', 'y'], ['ing', ''], ['ed', ''], ['es', ''], ['s', '']] as [$end, $put]) {
            if (str_ends_with($word, $end) && strlen($word) - strlen($end) >= 3) {
                return substr($word, 0, -strlen($end)).$put;
            }
        }

        return $word;
    }

    /** The index of one language: read from its file, or built and written when the knowledge changed. */
    private function index(string $lang): array
    {
        if (isset(self::$loaded[$lang])) {
            return self::$loaded[$lang];
        }
        $path = storage_path('framework/cache/ask-library-'.$lang.'-'.self::signature().'.json');
        $ix = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (! is_array($ix) || ! isset($ix['chunks'], $ix['post'])) {
            $ix = $this->build($lang);
            @mkdir(dirname($path), 0775, true);
            foreach (glob(storage_path('framework/cache/ask-library-'.$lang.'-*.json')) ?: [] as $old) {
                @unlink($old);
            }
            @file_put_contents($path, json_encode($ix, JSON_UNESCAPED_UNICODE), LOCK_EX);
        }
        // The terms by their first two letters, for the search of longer words.
        $ix['first'] = [];
        foreach (array_keys($ix['post']) as $term) {
            $term = (string) $term;
            $ix['first'][mb_substr($term, 0, 2)][] = $term;
        }

        return self::$loaded[$lang] = $ix;
    }

    /** Changes when a knowledge file is added, removed or edited. */
    private static function signature(): string
    {
        if (self::$signature !== null) {
            return self::$signature;
        }
        $sum = '';
        foreach (self::files(self::dir()) as $file) {
            $sum .= $file.filesize($file).filemtime($file);
        }

        return self::$signature = substr(md5($sum), 0, 12);
    }

    /** @return array<int,string> every file under a folder */
    private static function files(string $dir): array
    {
        $out = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $out[] = $file->getPathname();
        }
        sort($out);

        return $out;
    }

    private static function access(): array
    {
        return self::$access ??= (array) json_decode((string) @file_get_contents(self::dir().'/access.json'), true);
    }

    /** Cuts the files of one language into passages and counts their words. */
    public function build(string $lang): array
    {
        $root = self::dir();
        // The files of this language, then the English ones it does not have.
        $files = [];
        foreach ([$lang, 'en'] as $l) {
            foreach (self::files($root.'/'.$l) as $path) {
                $rel = substr(str_replace('\\', '/', $path), strlen($root) + strlen($l) + 2);
                if (str_ends_with($rel, '.md')) {
                    $files[substr($rel, 0, -3)] ??= [$path, $l];
                }
            }
        }
        ksort($files);
        $chunks = [];
        $post = [];
        $len = [];
        $stems = [];
        foreach ($files as $rel => [$path, $written]) {
            foreach ($this->passages($rel, (string) file_get_contents($path)) as [$title, $text, $gate]) {
                $doc = count($chunks);
                $chunks[] = [$rel, $title, $text, $gate];
                $count = 0;
                foreach ([[$title, 3], [$text, 1]] as [$part, $weight]) {
                    foreach (preg_split('~[^\pL\pN]+~u', AskVocabulary::fold($part), -1, PREG_SPLIT_NO_EMPTY) as $w) {
                        if (mb_strlen($w) < 2 || AskVocabulary::stopword($w, $written)) {
                            continue;
                        }
                        $term = $stems[$written][$w] ??= self::stem($w, $written);
                        $post[$term][$doc] = ($post[$term][$doc] ?? 0) + $weight;
                        $count++;
                    }
                }
                $len[] = $count;
            }
        }

        return ['lang' => $lang, 'chunks' => $chunks, 'post' => $post, 'len' => $len, 'avg' => $len ? array_sum($len) / count($len) : 1];
    }

    /**
     * One file as passages.
     *
     * @return array<int,array{0:string,1:string,2:array}> title, text and gate of each
     */
    private function passages(string $rel, string $markdown): array
    {
        $access = self::access();
        [$folder, $name] = array_pad(explode('/', $rel, 2), 2, '');
        $base = [];
        if ($name === '') {
            $name = $folder;
        } elseif ($folder === 'modules') {
            if (! empty($access['modules'][$name])) {
                $base['area'] = $access['modules'][$name];
            }
            // The roles that have a page of this module in their menu.
            if (! empty($access['module_roles'][$name])) {
                $base['roles'] = $access['module_roles'][$name];
            }
        } elseif ($folder === 'processes') {
            $base['process'] = $name;
        } elseif ($folder === 'roles' && isset($access['roles'][$name])) {
            $base['role'] = $access['roles'][$name];
        }
        if ($folder === 'situations' && isset($access['situations'][$name])) {
            $base['role'] = $access['situations'][$name];
        }
        if (isset($access['file_roles'][$rel])) {
            $base['roles'] = $access['file_roles'][$rel];
        }
        if (in_array($rel, $access['admin_only'] ?? [], true)) {
            $base['admin'] = true;
        }

        // Sections: the headings above and the lines under them.
        $sections = [];
        $h = ['', '', ''];
        $body = [];
        $flush = function () use (&$sections, &$h, &$body) {
            if (trim(implode('', $body)) !== '') {
                $sections[] = [implode(' > ', array_filter($h)), $body];
            }
            $body = [];
        };
        foreach (preg_split('~\R~u', $markdown) ?: [] as $line) {
            if (preg_match('~^(#{1,3})\s+(.*)$~u', $line, $m)) {
                $flush();
                $level = strlen($m[1]);
                $h[$level - 1] = trim($m[2]);
                for ($i = $level; $i < 3; $i++) {
                    $h[$i] = '';
                }

                continue;
            }
            if (preg_match('~^\s*(?:---+|<!--.*-->)\s*$~u', $line)) {
                continue;
            }
            $body[] = $line;
        }
        $flush();

        $out = [];
        foreach ($sections as [$title, $lines]) {
            $gate = $base;
            // A page of a module: what the page itself needs.
            if ($folder === 'modules' && preg_match('~`(/[^`\s]*)`~u', implode("\n", array_slice($lines, 0, 12)), $m)) {
                if (isset($access['pages'][$m[1]])) {
                    $gate['needs'] = $access['pages'][$m[1]];
                }
                if (isset($access['page_roles'][$m[1]])) {
                    $gate['roles'] = $access['page_roles'][$m[1]];
                }
            }
            foreach ($this->pack($lines) as $text) {
                $out[] = [$title, $text, $gate];
            }
        }

        return $out;
    }

    /**
     * The lines of a section as passages of about PASSAGE letters, cut at empty lines; a paragraph longer than that is
     * cut at its lines.
     *
     * @return array<int,string>
     */
    private function pack(array $lines): array
    {
        $blocks = [];
        $block = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                if ($block) {
                    $blocks[] = $block;
                    $block = [];
                }

                continue;
            }
            $block[] = rtrim($line);
        }
        if ($block) {
            $blocks[] = $block;
        }
        $parts = [];
        foreach ($blocks as $block) {
            $text = implode("\n", $block);
            if (mb_strlen($text) <= self::PASSAGE) {
                $parts[] = $text;

                continue;
            }
            $piece = '';
            foreach ($block as $line) {
                $line = mb_substr($line, 0, self::PASSAGE);
                if ($piece !== '' && mb_strlen($piece) + mb_strlen($line) > self::PASSAGE) {
                    $parts[] = $piece;
                    $piece = '';
                }
                $piece .= ($piece === '' ? '' : "\n").$line;
            }
            if ($piece !== '') {
                $parts[] = $piece;
            }
        }
        $out = [];
        $text = '';
        foreach ($parts as $part) {
            // A question with its answer is a passage of its own: it is found by its own words.
            $alone = str_starts_with($part, 'Q:');
            if ($text !== '' && ($alone || mb_strlen($text) + mb_strlen($part) > self::PASSAGE)) {
                $out[] = $text;
                $text = '';
            }
            if ($alone) {
                $out[] = $part;

                continue;
            }
            $text .= ($text === '' ? '' : "\n\n").$part;
        }
        if ($text !== '') {
            $out[] = $text;
        }

        return $out;
    }
}
