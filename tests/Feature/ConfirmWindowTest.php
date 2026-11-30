<?php

namespace Tests\Feature;

use App\Support\Translator;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ConfirmWindowTest extends TestCase
{
    /** @return array<int, string> Every question a page can ask before an action, with sample names filled in. */
    private function questions(): array
    {
        $found = [];
        foreach (File::allFiles(resource_path('views')) as $file) {
            preg_match_all('/wire:confirm="([^"]*)"/', $file->getContents(), $m);
            foreach ($m[1] as $raw) {
                // A question may switch between two wordings; both are checked.
                if (preg_match_all("/'((?:[^'\\\\]|\\\\.)*[?.])'|'((?:[^'\\\\]|\\\\.)+ )' ?\\. ?[^.]+? ?\\. ?'((?:[^'\\\\]|\\\\.)*)'/", $raw, $parts, PREG_SET_ORDER) && str_starts_with(trim($raw), '{{') && substr_count($raw, '{{') === 1) {
                    foreach ($parts as $p) {
                        $found[] = stripslashes($p[1] !== '' ? $p[1] : $p[2].'Sample Name'.$p[3]);
                    }

                    continue;
                }
                $found[] = (string) preg_replace('/\{\{.*?\}\}/', 'Sample Name', strtr($raw, ["{{ \$current->status === 'disabled' ? 'Reactivate' : 'Deactivate' }}" => 'Deactivate']));
            }
        }

        return array_values(array_unique(array_map('html_entity_decode', $found)));
    }

    public function test_every_confirmation_question_is_translated(): void
    {
        $questions = $this->questions();
        $this->assertGreaterThan(10, count($questions));

        foreach (['az', 'ru'] as $locale) {
            foreach ($questions as $q) {
                $this->assertNotSame($q, Translator::text($q, $locale), $locale.': '.$q);
            }
        }
    }

    public function test_the_question_is_translated_where_the_page_is_rendered(): void
    {
        $html = '<button wire:click="activate" wire:confirm="Activate this contract? The supplier is told and the price list is fixed.">Activate</button>';

        $this->assertStringContainsString('wire:confirm="Bu müqavilə aktivləşdirilsin?', Translator::html($html, 'az'));
        $this->assertStringContainsString('wire:confirm="Активировать этот договор?', Translator::html($html, 'ru'));
        $this->assertSame($html, Translator::html($html, 'en'));
    }

    public function test_the_window_has_its_buttons_in_each_language(): void
    {
        foreach (['az', 'ru'] as $locale) {
            $words = Translator::forScripts($locale);
            foreach (['Cancel', 'Confirm', 'Close', 'Please confirm'] as $key) {
                $this->assertArrayHasKey($key, $words, $locale.': '.$key);
            }
        }
    }

    public function test_no_page_opens_a_browser_message_box(): void
    {
        $files = array_merge(File::allFiles(resource_path('views')), File::files(public_path('js')));
        foreach ($files as $file) {
            $code = $file->getContents();
            $this->assertDoesNotMatchRegularExpression('/(?<![\w.$])(?:window\.)?(?:confirm|alert|prompt)\s*\(/', $code, $file->getRelativePathname());
        }
        foreach (File::allFiles(resource_path('views')) as $file) {
            $this->assertStringNotContainsString('wire:confirm.prompt', $file->getContents(), $file->getRelativePathname());
        }
        $this->assertStringContainsString("closest('[wire\\\\:confirm]')", File::get(public_path('js/ui.js')));
    }
}
