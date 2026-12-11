<?php

namespace App\Console\Commands;

use App\Support\HandbookContent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;

/**
 * Reads the words each handbook page really shows on screen (headings, field labels, buttons, hints, column names and
 * the messages of its component), for the handbook search of Ask 48Source.
 *
 *   php artisan assistant:screens
 *
 * A page's screens are its route and, for a list page (".index"), the other routes of the same name (create, show,
 * edit). Only text found in the interface dictionary (lang/ui) is kept, so every word is shown on the site and has its
 * Azerbaijani and Russian form. Text shown on many pages (Save, Status) says nothing about one page and is left out.
 *
 * Output: resources/assistant/screens.json ({page id: [English text]}). Ask translates it with the same dictionary.
 */
class AssistantScreens extends Command
{
    protected $signature = 'assistant:screens {--max-pages=4 : leave out text that is shown on more pages than this}';

    protected $description = 'Collect the text each handbook page shows on screen, for the search of Ask 48Source.';

    public function handle(): int
    {
        $known = (array) require lang_path('ui/az.php');
        $routes = Route::getRoutes();
        $byName = [];
        foreach ($routes->getRoutes() as $route) {
            if ($route->getName()) {
                $byName[$route->getName()] = $route;
            }
        }
        $found = [];
        foreach (HandbookContent::PAGES as $page) {
            $name = (string) ($page['route'] ?? '');
            if ($name === '' || ! isset($byName[$name])) {
                continue;
            }
            $names = [$name];
            if (str_ends_with($name, '.index')) {
                $prefix = substr($name, 0, -strlen('index'));
                $names = array_merge($names, array_filter(array_keys($byName), fn ($n) => str_starts_with($n, $prefix) && substr_count($n, '.') === substr_count($name, '.')));
            }
            $files = [];
            foreach (array_unique($names) as $n) {
                $class = $byName[$n]->getControllerClass() ?: (is_string($byName[$n]->getAction('uses')) ? $byName[$n]->getAction('uses') : null);
                if (! $class || ! class_exists($class)) {
                    continue;
                }
                $files = array_merge($files, $this->files($class));
            }
            $text = [];
            foreach (array_unique($files) as $file) {
                foreach ($this->strings((string) file_get_contents($file)) as $s) {
                    if (isset($known[$s])) {
                        $text[$s] = true;
                    }
                }
            }
            $found[$page['id']] = array_keys($text);
        }
        // Text on many pages is the frame of the site, not what one page is about.
        $count = [];
        foreach ($found as $list) {
            foreach ($list as $s) {
                $count[$s] = ($count[$s] ?? 0) + 1;
            }
        }
        $max = (int) $this->option('max-pages');
        $out = [];
        foreach ($found as $id => $list) {
            $out[$id] = array_values(array_filter($list, fn ($s) => $count[$s] <= $max && mb_strlen($s) >= 3));
        }
        $file = resource_path('assistant/screens.json');
        file_put_contents($file, json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
        $this->info(count($out).' pages, '.array_sum(array_map('count', $out)).' texts -> '.$file);

        return self::SUCCESS;
    }

    /** The component's own file and the views it renders, with the partials those include (one level). */
    private function files(string $class): array
    {
        $php = (new \ReflectionClass($class))->getFileName();
        $files = [$php];
        $views = [];
        if (preg_match_all("~view\\(\\s*'([\\w.\\-/]+)'~", (string) file_get_contents($php), $m)) {
            $views = $m[1];
        }
        foreach ($views as $view) {
            $path = resource_path('views/'.str_replace('.', '/', $view).'.blade.php');
            if (! is_file($path)) {
                continue;
            }
            $files[] = $path;
            if (preg_match_all("~@include(?:If|When)?\\(\\s*(?:[^,]*,\\s*)?'([\\w.\\-/]+)'~", (string) file_get_contents($path), $m)) {
                foreach ($m[1] as $inc) {
                    if (is_file($p = resource_path('views/'.str_replace('.', '/', $inc).'.blade.php'))) {
                        $files[] = $p;
                    }
                }
            }
        }

        return $files;
    }

    /** Text a file can put on screen: quoted strings, attribute values and the text between tags. */
    private function strings(string $source): array
    {
        $out = [];
        if (preg_match_all('~\'((?:[^\'\\\\]|\\\\.){3,200})\'~u', $source, $m)) {
            $out = array_merge($out, array_map('stripslashes', $m[1]));
        }
        if (preg_match_all('~"([^"{}$<>]{3,200})"~u', $source, $m)) {
            $out = array_merge($out, $m[1]);
        }
        if (preg_match_all('~>([^<>{}@]{3,200})<~u', $source, $m)) {
            $out = array_merge($out, $m[1]);
        }

        return array_values(array_unique(array_filter(array_map(fn ($s) => trim(preg_replace('~\s+~', ' ', $s)), $out), fn ($s) => $s !== '' && preg_match('~[A-Za-z]{3}~', $s))));
    }
}
