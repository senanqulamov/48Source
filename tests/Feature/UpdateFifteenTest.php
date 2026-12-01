<?php

namespace Tests\Feature;

use App\Support\Translator;
use Tests\TestCase;

/** Messages, empty states and labels with values are shown in Azerbaijani and Russian. */
class UpdateFifteenTest extends TestCase
{
    public function test_messages_people_see_after_an_action_are_translated(): void
    {
        foreach (['Only a draft request can be published.', 'Published. Invited suppliers have been notified.', 'The email or password is not correct.', 'Your basket is empty.', 'No orders match', 'Invoice sent. It matches the order and receipts.', 'This supplier has already quoted.'] as $text) {
            foreach (['az', 'ru'] as $locale) {
                $this->assertNotSame($text, Translator::text($text, $locale), "{$locale}: {$text}");
            }
        }
    }

    public function test_labels_with_a_value_keep_the_value(): void
    {
        $this->assertSame('Xərc mərkəzi: Tikinti 2', Translator::text('Cost centre: Tikinti 2', 'az'));
        $this->assertSame('Центр затрат: Tikinti 2', Translator::text('Cost centre: Tikinti 2', 'ru'));
        $this->assertSame('Утвердил: Aysel Quliyev. Ожидает оплаты.', Translator::text('Approved by Aysel Quliyev. Waiting for payment.', 'ru'));
        $this->assertSame('Sifarişi verməzdən əvvəl xərc mərkəzi seçin. Çatışmır: Rebar 16 mm', Translator::text('Choose a cost centre before issuing the order. Missing on: Rebar 16 mm', 'az'));
    }

    public function test_text_marked_as_written_is_never_translated(): void
    {
        $html = '<p>Paid</p><asis-48>Paid</asis-48>';
        $this->assertSame('<p>Оплачен</p><asis-48>Paid</asis-48>', Translator::html($html, 'ru'));
        $this->assertSame([], Translator::untranslated('<asis-48>Some customer text here</asis-48>', 'az'));
    }
}
