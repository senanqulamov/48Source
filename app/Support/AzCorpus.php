<?php

namespace App\Support;

use App\Services\AskService;
use PDO;

/**
 * The Azerbaijani reference books, read from a local index (storage/app/az-corpus.sqlite) that
 * tools/assistant/az_corpus.py builds from the PDF files:
 *   - Azərbaycan dilinin izahlı lüğəti, 4 volumes: headwords with their part of speech and definition
 *   - Azərbaycan dilinin sinonimlər lüğəti: groups of synonyms (an OCR scan, so a pair is only trusted when the
 *     explanatory dictionary confirms it)
 *   - Atalar sözləri: proverbs
 *   - Sitatlar və aforizmlər: quotations with their author
 * Every result carries its book and page, so an answer can say where it comes from. Read only; when the index
 * is missing every method returns nothing and the helper works as before.
 */
class AzCorpus
{
    private static ?PDO $db = null;

    private static ?bool $ok = null;

    /** @var array<string, bool> */
    private static array $word = [];

    public static function path(): string
    {
        return (string) (config('services.assistant.az_corpus') ?: storage_path('app/az-corpus.sqlite'));
    }

    public static function available(): bool
    {
        if (self::$ok === null) {
            self::$ok = false;
            if (is_file(self::path()) && config('services.assistant.az_corpus_enabled', true)) {
                try {
                    self::$db = new PDO('sqlite:'.self::path(), null, null, [PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                    self::$ok = (bool) self::$db->query('select count(*) from words')->fetchColumn();
                } catch (\Throwable) {
                    self::$db = null;
                }
            }
        }

        return self::$ok;
    }

    /** A short fingerprint of the index, for test records. */
    public static function stamp(): string
    {
        if (! self::available()) {
            return 'missing';
        }
        $meta = self::$db->query('select key, value from meta order by key')->fetchAll(PDO::FETCH_KEY_PAIR);

        return 'az-corpus:'.substr(md5(json_encode($meta)), 0, 8).' ('.($meta['headwords (distinct)'] ?? '?').' words)';
    }

    public static function reset(): void
    {
        self::$db = null;
        self::$ok = null;
        self::$word = [];
    }

    private static function q(string $sql, array $args = []): array
    {
        if (! self::available()) {
            return [];
        }
        $st = self::$db->prepare($sql);
        $st->execute($args);

        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** The headword a (folded) word form comes from: the word itself, or the longest headword it starts with. */
    public static function lemma(string $folded): ?string
    {
        $folded = AskService::fold($folded);
        $n = mb_strlen($folded);
        if ($n < 2 || ! self::available()) {
            return null;
        }
        $try = [];
        for ($len = $n; $len >= max(3, $n - 7); $len--) {
            $try[] = mb_substr($folded, 0, $len);
        }
        $in = implode(',', array_fill(0, count($try), '?'));
        $found = array_column(self::q("select distinct folded from words where folded in ($in)", $try), 'folded');
        usort($found, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));

        return $found[0] ?? null;
    }

    /** Whether a folded word is Azerbaijani: a headword, or a headword with Azerbaijani endings. */
    public static function isWord(string $folded): bool
    {
        if (! isset(self::$word[$folded])) {
            $lemma = self::lemma($folded);
            // A form only counts when the lemma covers most of it ("sifarisimi" from "sifaris"), not a short accident.
            self::$word[$folded] = $lemma !== null && (mb_strlen($lemma) >= 4 || $lemma === $folded) && mb_strlen($lemma) >= mb_strlen($folded) * 0.5;
        }

        return self::$word[$folded];
    }

    /**
     * Dictionary entries of a word, by its exact headword first, else by its lemma.
     *
     * @return array<int, array{headword:string,pos:string,definition:string,source:string,page:int}>
     */
    public static function define(string $word, int $limit = 3): array
    {
        $f = AskService::fold(trim($word));
        $rows = self::q('select headword, pos, definition, source, page from words where folded = ? order by length(definition) desc limit ?', [$f, $limit]);
        if (! $rows && ($lemma = self::lemma($f))) {
            $rows = self::q('select headword, pos, definition, source, page from words where folded = ? order by length(definition) desc limit ?', [$lemma, $limit]);
        }

        return array_map(fn ($r) => $r + ['page' => (int) $r['page']], $rows);
    }

    /**
     * Synonyms of a word that both books agree on: in one group of the synonym dictionary, and named in the
     * definition of one another in the explanatory dictionary.
     *
     * @return array{words: array<int,string>, source: ?string, page: ?int}
     */
    public static function synonyms(string $word): array
    {
        $f = AskService::fold(trim($word));
        $lemma = self::lemma($f) ?? $f;
        $groups = self::q('select grp, page, source from synonyms where folded = ?', [$lemma]);
        $own = AskService::fold(implode(' ', array_column(self::define($lemma, 5), 'definition')));
        $out = [];
        $at = null;
        foreach ($groups as $g) {
            foreach (self::q('select word, folded from synonyms where grp = ? and folded <> ?', [$g['grp'], $lemma]) as $w) {
                $theirs = AskService::fold(implode(' ', array_column(self::define($w['folded'], 5), 'definition')));
                if (preg_match('~(?<![\pL])'.preg_quote($w['folded'], '~').'~u', $own) || preg_match('~(?<![\pL])'.preg_quote($lemma, '~').'~u', $theirs)) {
                    $out[$w['folded']] = $w['word'];
                    $at ??= $g;
                }
            }
        }

        return ['words' => array_values($out), 'source' => $at['source'] ?? null, 'page' => isset($at['page']) ? (int) $at['page'] : null];
    }

    /**
     * The proverb a message quotes, when at least 80% of the proverb's words are in the message in order-free form.
     *
     * @return array{text:string,source:string,page:int,words:int}|null
     */
    public static function proverbIn(string $message): ?array
    {
        $words = array_values(array_unique(AskService::words($message)));
        if (count($words) < 3 || ! self::available()) {
            return null;
        }
        $long = array_values(array_filter($words, fn ($w) => mb_strlen($w) >= 3));
        if (count($long) < 2) {
            return null;
        }
        $match = implode(' OR ', array_map(fn ($w) => '"'.str_replace('"', '', $w).'"', array_slice($long, 0, 30)));
        $best = null;
        foreach (self::q('select p.text, p.folded, p.source, p.page from proverbs_fts f join proverbs p on p.id = f.rowid where proverbs_fts match ? order by rank limit 80', [$match]) as $r) {
            $pw = array_values(array_unique(AskService::words($r['text'])));
            if (count($pw) < 3) {
                continue;
            }
            $hit = count(array_intersect($pw, $words)) / count($pw);
            if ($hit >= 0.8 && (! $best || $hit > $best['hit'] || ($hit === $best['hit'] && count($pw) > $best['words']))) {
                $best = ['text' => $r['text'], 'source' => $r['source'], 'page' => (int) $r['page'], 'words' => count($pw), 'hit' => $hit];
            }
        }

        return $best;
    }

    /** @return array<int, array{text:string,source:string,page:int}> proverbs that contain a word (or its forms) */
    public static function proverbsWith(string $word, int $limit = 5): array
    {
        $f = AskService::fold($word);
        $stem = mb_strlen($f) > 5 ? mb_substr($f, 0, mb_strlen($f) - 1) : $f;

        return array_map(fn ($r) => $r + ['page' => (int) $r['page']], self::q('select p.text, p.source, p.page from proverbs_fts f join proverbs p on p.id = f.rowid where proverbs_fts match ? order by length(p.text) limit ?', ['"'.str_replace('"', '', $stem).'"*', $limit]));
    }

    /** @return array<int, array{text:string,author:string,source:string,page:int}> quotations that contain a word */
    public static function quotesWith(string $word, int $limit = 3): array
    {
        $f = AskService::fold($word);
        $stem = mb_strlen($f) > 5 ? mb_substr($f, 0, mb_strlen($f) - 1) : $f;

        return array_map(fn ($r) => $r + ['page' => (int) $r['page']], self::q('select q.text, q.author, q.source, q.page from quotes_fts f join quotes q on q.id = f.rowid where quotes_fts match ? order by length(q.text) limit ?', ['"'.str_replace('"', '', $stem).'"*', $limit]));
    }

    /** Readable name of a source file. */
    public static function book(string $file): string
    {
        return match (true) {
            str_starts_with($file, 'Azerbaijani Explanatory Dictionary') => 'Azərbaycan dilinin izahlı lüğəti'.(preg_match('~v\. (\d)~', $file, $m) ? ', '.(['', 'I', 'II', 'III', 'IV'][(int) $m[1]] ?? $m[1]).' cild' : ''),
            str_starts_with($file, 'Azerbaycan_dilinin_sinonim') => 'Azərbaycan dilinin sinonimlər lüğəti',
            str_starts_with($file, 'atalar') => 'Atalar sözləri',
            str_starts_with($file, 'sitatlar') => 'Sitatlar və aforizmlər',
            default => $file,
        };
    }
}
