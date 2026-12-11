<?php

namespace App\Services;

use App\Models\User;
use App\Support\Translator;
use Illuminate\Support\Facades\Route;

/**
 * "What does the Used column mean on contracts?", "Hesab-fakturalarda «Son tarix» nə deməkdir?", "что показывает столбец
 * «Остаток»?": the meaning of a table column of the site, from resources/assistant/columns.json (read from the views).
 * A word that is also a status ("Paid", "Draft") is left to the status answers unless a column or a page is named.
 */
class AskColumns
{
    private const MEANING = '~ (?:mean|means|meaning|stand for|stands for|ne demekdir|ne demekdi|ne demek|menasi|menasi nedir|ne ifade edir|neyi gosterir|ne gosterir|что значит|что означает|что обозначает|что показывает|означает|обозначает|смысл) ~u';

    private const COLUMN = '~ (?:column|columns|col|header|heading|sutun\w*|sütun\w*|xana\w*|baslig\w*|basliq\w*|столб\w*|графа|графе|графы|графу|колонк\w*|заголов\w*) ~u';

    /** The record kind words of the pages, to tell "Status on orders" from "Status on invoices". */
    private const PAGES = [
        'compare' => 'comparison\w*|compare page|muqayise\w*|сравнени\w*|сравнит\w*',
        'orders' => 'order\w*|po|sifaris\w*|заказ\w*', 'invoices' => 'invoic\w*|faktur\w*|hesab\w*|qaime\w*|сч[её]т\w*|receipt\w*|qebul\w*|приёмк\w*|приемк\w*',
        'contracts' => 'contract\w*|muqavile\w*|договор\w*|контракт\w*', 'rfqs' => 'rfq\w*|request\w*|sorgu\w*|tender\w*|запрос\w*|тендер\w*',
        'suppliers' => 'supplier\w*|techizatci\w*|поставщик\w*', 'requisitions' => 'requisit\w*|teleb\w*|заявк\w*',
        'market' => 'market\w*|bazar\w*|store\w*|magaza\w*|stock\w*|ehtiyat\w*|anbar\w*|маркет\w*|магазин\w*|склад\w*|остат\w*',
        'spend' => 'spend\w*|budget\w*|xerc\w*|budce\w*|расход\w*|бюджет\w*', 'payruns' => 'payment run\w*|pay run\w*|odenis paket\w*|платёжн\w*|платежн\w*',
    ];

    private static ?array $columns = null;

    private static ?array $statuses = null;

    private string $lang = 'en';

    /** @param  array<string, mixed>|null  $before  the context of the previous answer */
    public function answer(User $user, string $question, string $lang, ?array $before = null): ?array
    {
        $this->lang = in_array($lang, ['az', 'ru'], true) ? $lang : 'en';
        $q = AskService::plain($question);
        // "the mean offer price", "mean delivery time": an average asked, not what a word means.
        if (preg_match('~ mean (?:\w+ ){0,2}?(?:price|prices|value|cost|costs|amount|number|time|lead|delivery|discount|stock|quantity|qty|order|orders|invoice|invoices|days?|spend|total) ~u', $q)
            && ! preg_match('~ (?:does|do|did) .{0,40} mean ~u', $q)) {
            $q = (string) preg_replace('~ mean ~u', ' average ', $q);
        }
        // "what is the "Delivery" row?": a label in quotes asked about is asked for its meaning.
        $meaning = (bool) preg_match(self::MEANING, $q) || (preg_match('~["“«„]~u', $question) && preg_match('~ (?:what is|what s|whats|nedir|что такое|что это) ~u', $q));
        // "the "Delivery" row": a row of the comparison is a label too, when it is in quotes.
        $column = (bool) preg_match(self::COLUMN, $q) || (preg_match('~["“«„]~u', $question) && preg_match('~ (?:row|rows|setir\w*|строк[аеуи]) ~u', $q));
        // "what does Released show?": asks the meaning only when "show" follows the label itself (checked once it is found).
        $shows = ! $meaning && (bool) preg_match('~ (?:does|do) .{1,40} show ~u', $q);
        $meaning = $meaning || $shows;
        // "and Left?", "bəs «Qalıb»?" right after a column: the next column of the same page.
        $again = ($before['tool'] ?? null) === 'columns' && count(AskService::words($question)) <= 5;
        if (! $meaning && ! $column && ! $again) {
            return null;
        }
        $quoted = preg_match('~["“«„\'‘]([^"“”«»„\'‘’]{1,40})["”»“\'’]~u', $question, $qm) ? trim(AskService::plain($qm[1])) : null;
        [$label, $hits, $form] = $this->label($q, $quoted, $column);
        // "this page", "bu səhifə": the page the person is on, not the column called Page.
        if (! $column && $quoted === null && in_array($form, ['page', 'sehife', 'səhifə', 'страница'], true)) {
            return null;
        }
        if ($shows && ! $column && $form !== '' && ! preg_match('~ (?:does|do) (?:the |this |that )?'.preg_quote($form, '~').'\w{0,4} show ~u', $q)) {
            return null;
        }
        // Words in quotes that are no column ("Sealed", the name of a page): the column found elsewhere is not the one asked about.
        if ($quoted !== null && $quoted !== '' && ! $this->isLabel($quoted)) {
            return null;
        }
        // Only the pages this person can open.
        $hits = array_values(array_filter(array_map(fn ($e) => $this->visible($user, $e), $hits)));
        if (! $hits) {
            return null;
        }
        $quoted = $quoted !== null;
        // The page is read from the rest of the question: "Остаток" is a column here, not the stock pages.
        $page = $this->pageNamed((string) preg_replace('~ '.preg_quote($form, '~').'\w{0,4} ~u', ' ', $q), $before, $again);
        // A status word with nothing that says it is a column is the status (AskService answers those).
        if (! $column && ! $quoted && $page === null && $this->isStatus($label)) {
            return null;
        }
        if (! $meaning && ! $column && ! $quoted) {
            // A follow-up of a column answer names only the column.
            if (count(array_diff(AskService::words($question), AskService::words($label), ['and', 'what', 'about', 'bes', 'bəs', 'а', 'и', 'ну', 'that', 'the', 'one', 'column'])) > 1) {
                return null;
            }
        }
        if ($page !== null) {
            $onPage = array_values(array_filter($hits, fn ($e) => $this->onPage($e, $page)));
            // Only the pages named, so the title says that page and not the first three that have the column.
            $onPage = array_map(function ($e) use ($page) {
                $own = array_values(array_filter($e['pages'], fn ($p) => $this->onPage(['pages' => [$p]], $page)));
                $e['pages'] = $own ?: $e['pages'];

                return $e;
            }, $onPage);
            $hits = $onPage ?: $hits;
        }
        // The same meaning on several pages is one answer; different meanings are said page by page.
        $byMeaning = [];
        foreach ($hits as $e) {
            $byMeaning[$e['means']['en']] ??= $e;
        }
        $hits = array_values($byMeaning);
        $first = $hits[0];
        $name = $first['label'][$this->lang] ?? $first['label']['en'];
        $a = ['lang' => $this->lang, 'kind' => 'term', 'topic' => 'column:'.$first['label']['en'], 'confident' => true,
            'title' => count($hits) === 1 ? $name.' - '.$this->pageTitles($first) : $name,
            'text' => [], 'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [], 'table' => null,
            'ctx' => ['tool' => 'columns', 'label' => $first['label']['en'], 'route' => $first['pages'][0]['route'] ?? null]];
        if (count($hits) === 1) {
            $a['text'][] = $first['means'][$this->lang] ?? $first['means']['en'];
        } else {
            $a['text'][] = $this->t('The column :name means something different on each page:', [':name' => '«'.$name.'»']);
            foreach (array_slice($hits, 0, 4) as $e) {
                $a['points'][] = $this->pageTitles($e).': '.($e['means'][$this->lang] ?? $e['means']['en']);
            }
            if (count($hits) > 4) {
                $a['text'][] = $this->t('It is on :n more pages; name the page to see what it means there.', [':n' => count($hits) - 4]);
            }
            $a['ctx']['route'] = null;
        }
        foreach (array_slice($hits, 0, 3) as $e) {
            foreach ($e['pages'] as $p) {
                if (count($a['links']) < 3 && Route::has($p['route'])) {
                    try {
                        $a['links'][] = [$p['title'][$this->lang] ?? $p['title']['en'], route($p['route'])];
                    } catch (\Throwable) {
                        // A page of one record needs its number: no link.
                    }
                }
            }
        }

        return $a;
    }

    /** Words that are column labels and also ask the question ("What", "Who"): a label only in quotes or called a column. */
    private const WEAK = ['what', 'who', 'when', 'where', 'which', 'from', 'until', 'to', 'kim', 'ne', 'nə', 'hacan', 'haçan', 'harada', 'кто', 'что', 'когда', 'где', 'от', 'до', 'с', 'по'];

    /**
     * The column named: the words in quotes when there are, else the longest label in the question. A label that is also
     * the name of a page ("Contract" in "on contracts") gives way to any other label.
     *
     * @return array{0:string,1:list<array>,2:string} the label, every entry with it, the form matched
     */
    private function label(string $q, ?string $quoted, bool $column): array
    {
        $best = ['score' => -INF, 'form' => '', 'hits' => []];
        foreach (self::columns() as $e) {
            foreach ($this->forms($e) as $form) {
                if (mb_strlen($form) < 2) {
                    continue;
                }
                // Whole words, an Azerbaijani or Russian ending allowed after the last one ("Qalıb-ın", "Остатка").
                if (! preg_match('~ '.preg_quote($form, '~').'(?:\w{0,4})? ~u', $q)) {
                    continue;
                }
                if (in_array($form, self::WEAK, true) && $quoted !== $form && ! $column) {
                    continue;
                }
                $score = mb_strlen($form) + ($quoted !== null && $quoted === $form ? 1000 : 0);
                // The word as the column's own label beats the same word as another column's alias.
                foreach (['en', 'az', 'ru'] as $l) {
                    if (trim(AskService::plain((string) ($e['label'][$l] ?? ''))) === $form) {
                        $score += 0.5;
                        break;
                    }
                }
                foreach (self::PAGES as $re) {
                    if (preg_match('~^(?:'.$re.')$~u', $form)) {
                        $score -= 100;
                        break;
                    }
                }
                if ($score > $best['score']) {
                    $best = ['score' => $score, 'form' => $form, 'hits' => [$e]];
                } elseif ($score === $best['score'] && $form === $best['form']) {
                    $best['hits'][] = $e;
                }
                break;
            }
        }

        return [$best['hits'] ? $best['hits'][0]['label']['en'] : '', $best['hits'], $best['form']];
    }

    /** The entry with only the pages this person may open (the perm:module,ability of each route), or null when none. */
    private function visible(User $user, array $e): ?array
    {
        $e['pages'] = array_values(array_filter($e['pages'], function ($p) use ($user) {
            $route = Route::getRoutes()->getByName((string) $p['route']);
            if (! $route) {
                return true;
            }
            foreach ($route->gatherMiddleware() as $m) {
                if (is_string($m) && str_starts_with($m, 'perm:')) {
                    [$module, $ability] = array_pad(explode(',', substr($m, 5)), 2, 'V');
                    if (! $user->allowed($module, $ability)) {
                        return false;
                    }
                }
            }

            return true;
        }));

        return $e['pages'] ? $e : null;
    }

    /** @return list<string> the folded label in each language and its aliases */
    private function forms(array $e): array
    {
        $out = [];
        foreach (['en', 'az', 'ru'] as $l) {
            $out[] = trim(AskService::plain((string) ($e['label'][$l] ?? '')));
            foreach ((array) ($e['aliases'][$l] ?? []) as $alias) {
                $out[] = trim(AskService::plain((string) $alias));
            }
        }

        return array_values(array_unique(array_filter($out)));
    }

    private function pageNamed(string $q, ?array $before, bool $again): ?string
    {
        foreach (self::PAGES as $key => $re) {
            if (preg_match('~ (?:'.$re.') ~u', $q)) {
                return $key;
            }
        }

        return $again ? ($before['route'] ?? null) : null;
    }

    private function onPage(array $e, string $page): bool
    {
        foreach ($e['pages'] as $p) {
            $route = (string) $p['route'];
            if ($page === 'compare') {
                if (in_array($route, ['rfqs.compare', 'compare.index'], true)) {
                    return true;
                }

                continue;
            }
            if ($route === $page || str_starts_with($route, $page.'.') || str_starts_with($route, rtrim($page, 's').'.')
                || ($page === 'market' && str_starts_with($route, 'markets.')) || ($page === 'spend' && in_array($route, ['spend.index', 'reports'], true))) {
                return true;
            }
        }

        return false;
    }

    /** Whether the words are a column label or alias, an Azerbaijani or Russian ending allowed. */
    private function isLabel(string $text): bool
    {
        foreach (self::columns() as $e) {
            foreach ($this->forms($e) as $form) {
                if ($form !== '' && preg_match('~^'.preg_quote($form, '~').'\w{0,4}$~u', $text)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function pageTitles(array $e): string
    {
        return implode(', ', array_slice(array_unique(array_map(fn ($p) => (string) ($p['title'][$this->lang] ?? $p['title']['en']), $e['pages'])), 0, 3));
    }

    private function isStatus(string $label): bool
    {
        if (self::$statuses === null) {
            self::$statuses = [];
            foreach ([\App\Models\FieldAssessment::class, \App\Models\PurchaseOrder::class, \App\Models\Invoice::class, \App\Models\Contract::class, \App\Models\Rfq::class, \App\Models\Requisition::class,
                \App\Models\MarketOrder::class, \App\Models\PaymentRun::class, \App\Models\Supplier::class, \App\Models\Quote::class] as $model) {
                foreach ($model::STATUSES as $name) {
                    self::$statuses[mb_strtolower((string) $name)] = true;
                }
            }
        }

        return isset(self::$statuses[mb_strtolower($label)]);
    }

    private function t(string $text, array $values = []): string
    {
        return strtr($this->lang === 'en' ? $text : Translator::text($text, $this->lang), $values);
    }

    private static function columns(): array
    {
        return self::$columns ??= (json_decode((string) @file_get_contents(resource_path('assistant/columns.json')), true)['columns'] ?? []);
    }
}
