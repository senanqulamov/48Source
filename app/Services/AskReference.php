<?php

namespace App\Services;

use App\Models\User;
use App\Support\AzCorpus;

/**
 * Questions about the Azerbaijani language, answered from the reference books (App\Support\AzCorpus):
 * the meaning of a word, its synonyms, proverbs and quotations about something, and whether a sentence is a proverb.
 *
 * The books are quoted, never paraphrased: there is no language model here, so nothing is added to what the book
 * says. Each answer names its book and page. When the books do not have it, the answer says so (confident = false).
 */
class AskReference
{
    /** Words that only frame the question; never the word being asked about. Folded. */
    private const FRAME = ['soz', 'sozu', 'sozun', 'sozunun', 'sozleri', 'sozlerinin', 'sozler', 'sozunu', 'kelme', 'kelmesi', 'kelmesinin', 'menasi', 'menasini', 'menası', 'mena', 'menada', 'ne', 'nedir', 'demekdir', 'deyir', 'izah', 'izahi', 'luget', 'lugete', 'lugetde', 'lugeti', 'sinonim', 'sinonimi', 'sinonimleri', 'sinonimler', 'sinonimlerini', 'hansilardir', 'hansidir', 'atalar', 'mesel', 'meseli', 'meseller', 'haqqinda', 'barede', 'aid', 'de', 'deyin', 'yaz', 'goster', 'ver', 'var', 'varmi', 'bir', 'iki', 'uc', 'nece', 'sitat', 'sitatlar', 'aforizm', 'aforizmler', 'aforizmi', 'azerbaycan', 'azerbaycanca', 'dilinde', 'dili', 'dilinin', 'lugeti', 'bes', 'onun', 'bunun', 've', 'ile', 'what', 'does', 'the', 'word', 'mean', 'means', 'meaning', 'of', 'azerbaijani', 'in', 'give', 'me', 'an', 'a', 'some', 'proverb', 'proverbs', 'saying', 'about', 'synonym', 'synonyms', 'for', 'quote', 'quotes', 'aphorism', 'is', 'it', 'this', 'что', 'значит', 'означает', 'слово', 'слова', 'азербайджанское', 'азербайджанский', 'пословица', 'пословицы', 'поговорка', 'про', 'о', 'синоним', 'синонимы', 'цитата', 'цитаты', 'есть', 'ли', 'дай', 'мне', 'eh', 'mi', 'mu', 'midir', 'mudur', 'dur', 'dir', 'sozudur', 'sozumudur'];

    private const T = [
        'meaning' => ['en' => 'Meaning of ":w"', 'az' => '":w" sözünün mənası', 'ru' => 'Значение слова «:w»'],
        'quote' => ['en' => 'The explanatory dictionary of the Azerbaijani language says (quoted in Azerbaijani):', 'az' => 'Azərbaycan dilinin izahlı lüğətində belə yazılıb:', 'ru' => 'В толковом словаре азербайджанского языка (цитата на азербайджанском):'],
        'no_word' => ['en' => 'I could not find ":w" in the explanatory dictionary of the Azerbaijani language. Check the spelling, or ask about another word.', 'az' => '":w" sözünü Azərbaycan dilinin izahlı lüğətində tapmadım. Yazılışı yoxlayın və ya başqa söz soruşun.', 'ru' => 'Слова «:w» нет в толковом словаре азербайджанского языка. Проверьте написание или спросите о другом слове.'],
        'syn' => ['en' => 'Synonyms of ":w"', 'az' => '":w" sözünün sinonimləri', 'ru' => 'Синонимы слова «:w»'],
        'syn_ok' => ['en' => 'Both dictionaries agree on these synonyms:', 'az' => 'Hər iki lüğətin təsdiq etdiyi sinonimlər:', 'ru' => 'Синонимы, которые подтверждают оба словаря:'],
        'syn_none' => ['en' => 'I found no synonym of ":w" that both dictionaries confirm, so I list none rather than guess.', 'az' => '":w" sözü üçün hər iki lüğətin təsdiq etdiyi sinonim tapmadım, ona görə təxmin etmirəm.', 'ru' => 'Синонимов слова «:w», подтверждённых обоими словарями, не нашлось, поэтому я не угадываю.'],
        'syn_def' => ['en' => 'The explanatory dictionary defines it with these words:', 'az' => 'İzahlı lüğət onu bu sözlərlə izah edir:', 'ru' => 'Толковый словарь объясняет его так:'],
        'prov' => ['en' => 'Proverbs about ":w"', 'az' => '":w" haqqında atalar sözləri', 'ru' => 'Пословицы о «:w»'],
        'prov_none' => ['en' => 'I found no proverb with ":w" in the collection "Atalar sözləri".', 'az' => '"Atalar sözləri" toplusunda ":w" sözü olan atalar sözü tapmadım.', 'ru' => 'В сборнике «Atalar sözləri» нет пословиц со словом «:w».'],
        'is_prov' => ['en' => 'Yes, this is an Azerbaijani proverb', 'az' => 'Bəli, bu atalar sözüdür', 'ru' => 'Да, это азербайджанская пословица'],
        'is_prov_text' => ['en' => 'It is in the collection "Atalar sözləri":', 'az' => '"Atalar sözləri" toplusunda var:', 'ru' => 'Она есть в сборнике «Atalar sözləri»:'],
        'no_expl' => ['en' => 'The collection gives no explanation of its meaning, so I do not add one of my own.', 'az' => 'Toplu onun mənasını izah etmir, ona görə öz izahımı əlavə etmirəm.', 'ru' => 'Сборник не объясняет её смысл, поэтому я не добавляю своё толкование.'],
        'not_prov' => ['en' => 'I could not find this in the collection "Atalar sözləri"', 'az' => 'Bunu "Atalar sözləri" toplusunda tapmadım', 'ru' => 'Этого нет в сборнике «Atalar sözləri»'],
        'not_prov_text' => ['en' => 'It may be worded differently there, or it is not a proverb of the collection. I do not explain sayings that are not in the book.', 'az' => 'Ola bilər ki, orada başqa sözlərlə yazılıb, ya da toplunun atalar sözü deyil. Kitabda olmayan ifadəni izah etmirəm.', 'ru' => 'Возможно, там она записана иначе, или её нет в сборнике. Я не толкую выражения, которых нет в книге.'],
        'quotes' => ['en' => 'Quotations about ":w"', 'az' => '":w" haqqında sitatlar', 'ru' => 'Цитаты о «:w»'],
        'quotes_none' => ['en' => 'I found no quotation with ":w" in "Sitatlar və aforizmlər".', 'az' => '"Sitatlar və aforizmlər" kitabında ":w" sözü olan sitat tapmadım.', 'ru' => 'В книге «Sitatlar və aforizmlər» нет цитат со словом «:w».'],
        'which' => ['en' => 'Which word do you mean?', 'az' => 'Hansı sözü nəzərdə tutursunuz?', 'ru' => 'Какое слово вы имеете в виду?'],
        'which_text' => ['en' => 'Write the word in quotes, for example: What does "qaimə" mean?', 'az' => 'Sözü dırnaq içində yazın, məsələn: "qaimə" sözü nə deməkdir?', 'ru' => 'Напишите слово в кавычках, например: что значит «qaimə»?'],
        'page' => ['en' => 'p.', 'az' => 'səh.', 'ru' => 'с.'],
    ];

    private function t(string $key, string $lang, string $w = ''): string
    {
        return str_replace(':w', $w, self::T[$key][$lang] ?? self::T[$key]['en']);
    }

    /** What the question asks of the books, or null when it is not a language question. */
    public static function intent(string $question): array
    {
        $p = AskService::plain($question);
        $want = [];
        // "X sözü nə deməkdir", "X sözünün mənası", "lüğət mənası", "what does the (Azerbaijani) word X mean", "что значит слово X".
        if (preg_match('~ (soz|sozu|sozunun|kelme\w*) .*(ne demekdir|menasi|mena|izah\w*|nedir)| luget\w* | (azerbaijani )?word .*mean| mean(ing)? of the (azerbaijani )?word | слово .*(значит|означает)| (значит|означает) .*слово | что такое слово | значение слова ~u', $p)) {
            $want[] = 'define';
        }
        if (preg_match('~ (sinonim\w*|synonyms?|синоним\w*) ~u', $p)) {
            $want[] = 'syn';
        }
        if (preg_match('~ (atalar soz\w*|mesel\w*|proverbs?|sayings?|пословиц\w*|поговорк\w*) ~u', $p)) {
            $want[] = 'prov';
        }
        if (preg_match('~ (sitat\w*|aforizm\w*|aphorisms?|цитат\w*|афоризм\w*|quotes? about|famous quotes?|quotations? about) ~u', $p)) {
            $want[] = 'quote';
        }

        return array_values(array_unique($want));
    }

    /** The word asked about: in quotes, else the first word that is not part of the question frame. */
    public static function subject(string $question): ?string
    {
        if (preg_match('~["“«\'‘]([^"”»\'’]{2,40})["”»\'’]~u', $question, $m)) {
            $w = trim($m[1]);
            if (count(AskService::words($w)) <= 3) {
                return $w;
            }
        }
        // "a proverb about debt (borc)": the word in brackets is the one in the books.
        if (preg_match('~\(([\pL-]{2,30})\)~u', $question, $m)) {
            return $m[1];
        }
        // "X sözü", "X sözünün": the word right before.
        if (preg_match('~([\pL-]{2,})\s+(sözü|sözünün|sözün|sözünü|sozu|sozunun|kəlməsi|kelmesi)\b~iu', $question, $m) && ! in_array(AskService::fold($m[1]), ['atalar', 'bu', 'o', 'hansi'], true)) {
            return $m[1];
        }
        // "the word X", "слово X".
        if (preg_match('~\b(?:word|слово|слова)\s+([\pL-]{2,})~iu', $question, $m)) {
            return $m[1];
        }
        static $frame = null;
        $frame ??= array_flip(self::FRAME);
        preg_match_all('~[\pL-]+~u', $question, $m);
        foreach ($m[0] as $w) {
            $f = AskService::fold($w);
            if (mb_strlen($f) >= 2 && ! isset($frame[$f]) && ! preg_match('~^(haqqinda|barede|ucun|sozu\w*|atalar\w*|sinonim\w*)$~u', $f)) {
                return $w;
            }
        }

        return null;
    }

    /**
     * Answer a language question, or null when the question is not one (or the books are not installed).
     * $previous is the context of the last answer, for "bəs sinonimi?".
     */
    public function answer(User $user, string $question, string $lang, ?array $previous = null): ?array
    {
        if (! AzCorpus::available()) {
            return null;
        }
        $want = self::intent($question);
        // A message that only quotes a proverb, or asks whether something is one.
        $quoted = AzCorpus::proverbIn($question);
        $content = array_diff(AskService::words($question), self::FRAME);
        if (! $want && $quoted && count($content) <= $quoted['words'] + 1) {
            $want = ['is_prov'];
        }
        // "bəs pul haqqında?" after proverbs about debt: the same kind of answer about another word.
        if (! $want && ! empty($previous['ref_want']) && count($content) <= 3 && preg_match('~^ (bes|and|what about|how about|а|и|ну а) ~u', AskService::plain($question))) {
            $want = (array) $previous['ref_want'];
        }
        if (! $want) {
            return null;
        }
        $word = self::subject($question);
        if ((! $word || count($content) === 0) && isset($previous['ref_word'])) {
            $word = $previous['ref_word'];
        }
        $a = ['lang' => $lang, 'kind' => 'reference', 'topic' => null, 'confident' => true, 'title' => '', 'text' => [], 'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'sources' => []];
        $found = false;
        $missed = false;
        // "Is 'Ucuz ətin şorbası olmaz' a proverb?", "what does the proverb '…' mean?": about that sentence, found in the book or not.
        if (in_array('prov', $want, true) && ($quoted || preg_match('~["“«][^"”»]{8,}["”»]~u', $question))) {
            $want = ['is_prov'];
        }
        foreach ($want as $w) {
            switch ($w) {
                case 'is_prov':
                    if ($quoted) {
                        $a['title'] = $this->t('is_prov', $lang);
                        $a['text'][] = $this->t('is_prov_text', $lang);
                        $a['points'][] = $quoted['text'];
                        $a['text'][] = $this->t('no_expl', $lang);
                        $a['sources'][] = $this->src($quoted, $lang);
                        $found = true;
                    } else {
                        $a['title'] = $this->t('not_prov', $lang);
                        $a['text'][] = $this->t('not_prov_text', $lang);
                        $missed = true;
                    }
                    break;
                case 'define':
                    if (! $word) {
                        break;
                    }
                    $rows = AzCorpus::define($word, 2);
                    $a['title'] = $a['title'] ?: $this->t('meaning', $lang, $word);
                    if ($rows) {
                        $a['text'][] = $this->t('quote', $lang);
                        foreach ($rows as $r) {
                            $a['points'][] = $r['headword'].($r['pos'] !== '' ? ' ('.$r['pos'].')' : '').' — '.self::short($r['definition']);
                            $a['sources'][] = $this->src($r, $lang);
                        }
                        $found = true;
                    } else {
                        $a['text'][] = $this->t('no_word', $lang, $word);
                        $missed = true;
                    }
                    break;
                case 'syn':
                    if (! $word) {
                        break;
                    }
                    $s = AzCorpus::synonyms($word);
                    $a['title'] = $a['title'] ?: $this->t('syn', $lang, $word);
                    if ($s['words']) {
                        $a['text'][] = $this->t('syn_ok', $lang);
                        $a['points'][] = implode(', ', $s['words']);
                        $a['sources'][] = $this->src(['source' => (string) $s['source'], 'page' => (int) $s['page']], $lang);
                        $found = true;
                        if ($rows = AzCorpus::define($word, 1)) {
                            $a['text'][] = $this->t('syn_def', $lang);
                            $a['points'][] = $rows[0]['headword'].' — '.self::short($rows[0]['definition']);
                            $a['sources'][] = $this->src($rows[0], $lang);
                        }
                    } else {
                        $a['text'][] = $this->t('syn_none', $lang, $word);
                        // The definition often names near-synonyms after a semicolon: shown as the book's own words.
                        $rows = AzCorpus::define($word, 1);
                        if ($rows) {
                            $a['text'][] = $this->t('syn_def', $lang);
                            $a['points'][] = $rows[0]['headword'].' — '.self::short($rows[0]['definition']);
                            $a['sources'][] = $this->src($rows[0], $lang);
                            $found = true;
                        } else {
                            $missed = true;
                        }
                    }
                    break;
                case 'prov':
                    if (! $word) {
                        break;
                    }
                    $rows = AzCorpus::proverbsWith($word, 5);
                    $a['title'] = $a['title'] ?: $this->t('prov', $lang, $word);
                    if ($rows) {
                        if ($a['points']) {
                            $a['text'][] = $this->t('prov', $lang, $word).':';
                        }
                        foreach ($rows as $r) {
                            $a['points'][] = $r['text'].' ('.$this->t('page', $lang).' '.$r['page'].')';
                        }
                        $a['sources'][] = $this->src($rows[0], $lang);
                        $found = true;
                    } else {
                        $a['text'][] = $this->t('prov_none', $lang, $word);
                        $missed = true;
                    }
                    break;
                case 'quote':
                    if (! $word) {
                        break;
                    }
                    $rows = AzCorpus::quotesWith($word, 3);
                    $a['title'] = $a['title'] ?: $this->t('quotes', $lang, $word);
                    if ($rows) {
                        foreach ($rows as $r) {
                            $a['points'][] = '"'.$r['text'].'" — '.$r['author'].' ('.$this->t('page', $lang).' '.$r['page'].')';
                        }
                        $a['sources'][] = $this->src($rows[0], $lang);
                        $found = true;
                    } else {
                        $a['text'][] = $this->t('quotes_none', $lang, $word);
                        $missed = true;
                    }
                    break;
            }
        }
        if (! $a['title']) {
            // A language question without the word: ask which one.
            $a['kind'] = 'clarify';
            $a['title'] = $this->t('which', $lang);
            $a['text'][] = $this->t('which_text', $lang);
            $a['confident'] = false;

            return $a;
        }
        $a['confident'] = $found;
        $a['topic'] = mb_substr('ref:'.implode('+', $want).':'.AskService::fold((string) $word), 0, 80);
        $a['ctx'] = ['ref_word' => $word, 'ref_want' => array_values(array_diff($want, ['is_prov']))];
        unset($missed);

        return $a;
    }

    /**
     * "Qaimə nə deməkdir?" without the word "söz": the handbook answers when it knows the word; when it does not,
     * the dictionary does, instead of a page that only shares a word with the question.
     */
    public function meaningOf(string $word, string $lang): ?array
    {
        if (! AzCorpus::available()) {
            return null;
        }
        $a = $this->answer(new User, '"'.$word.'" sözü nə deməkdir', $lang);

        return $a;
    }

    private function src(array $r, string $lang): array
    {
        return ['doc' => (string) $r['source'], 'title' => AzCorpus::book((string) $r['source']), 'page' => (int) $r['page']];
    }

    /** A definition cut at a sentence end near 300 characters. */
    private static function short(string $d): string
    {
        $d = trim(preg_replace('~\s+~u', ' ', str_replace("\x01", '', $d)));
        if (mb_strlen($d) <= 300) {
            return $d;
        }
        $cut = mb_substr($d, 0, 300);
        $at = max((int) mb_strrpos($cut, '. '), (int) mb_strrpos($cut, '; '));

        return $at > 80 ? mb_substr($cut, 0, $at + 1) : $cut.'…';
    }
}
