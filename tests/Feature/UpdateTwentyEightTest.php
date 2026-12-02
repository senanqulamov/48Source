<?php

namespace Tests\Feature;

use App\Livewire\Notifications;
use App\Models\FeatureFlag;
use App\Models\OutboxEmail;
use App\Services\AwardService;
use App\Services\PurchaseOrderService;
use App\Support\Translator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/** Notifications and emails are read in the language of the person who receives them. */
class UpdateTwentyEightTest extends TestCase
{
    public function test_every_kind_of_notification_has_a_sentence_in_both_languages(): void
    {
        $samples = [
            'A credit note for $120.00 is requested on invoice INV-7: short delivery', 'A document was added to contract CT-1: Insurance certificate.',
            'A question on RFQ-1 was answered. The answer is visible to every invited supplier.', 'A reverse auction started on RFQ-1. It ends at 14:30. You can lower your total until then.',
            'Act SA-1 on PO-1 was accepted. The accepted work can now be invoiced.', 'Act SA-1 on PO-1 was partly accepted. The accepted work can now be invoiced. Two lines open.', 'Act SA-1 on PO-1 was rejected: not finished',
            'Best and final offer requested on RFQ-1. You can revise your quotation until 3 Dec 2026, 14:00.', 'Best-and-final round 2 on RFQ-1 ended. Compare the revised quotations.',
            'Contract CT-1 reached its end date and is now expired.', 'Contract CT-1 "Steel framework" is now active.', 'Contract CT-1 was amended (Amendment 2): longer period', 'Contract CT-1 was terminated.',
            'Credit note CN-1 on invoice INV-7 was cancelled: sent twice', 'Credit note CN-1 was applied to invoice INV-7.',
            'Field assessment FA-1 requested: Site visit.', 'Field assessment FA-1 was approved.', 'Field assessment FA-1 was returned for correction: photos missing', 'Field assessment FA-1 was assigned to you.', 'Field assessment FA-1 was submitted by Azmetal MMC.',
            'Information request RFI-1 reached its deadline with 3 answer(s).', 'Information request RFI-1: Pump capacity. Please answer by 3 Dec 2026.',
            'Invoice INV-7 is approved for payment.', 'Invoice INV-7 is due 3 Dec 2026 and not yet marked as paid.', 'Invoice INV-7 was paid.', 'Invoice INV-7 was rejected: wrong price',
            'Low stock: Rebar 16 mm has 12 t free.', 'Marketplace order MO-1 is now shipped.', 'Marketplace order MO-1 was cancelled: out of stock', 'New action for your company: Renew ISO certificate, due 3 Dec 2026.',
            'New invitation to quote: RFQ-1 Rebar for block C', 'New marketplace order MO-1: $1,200.00.', 'New message from the buyer: Delivery slot', 'New message from Azmetal MMC: Delivery slot', 'Pick the goods for order MO-1.',
            'Purchase order PO-1 is now Issued.', 'Purchase order PO-1 is past its delivery date. Please update the buyer.', 'Purchase order PO-1 is past its delivery date.', 'Purchase order PO-1 was cancelled: budget cut',
            'Receipt GR-1 recorded on PO-1: 60% of the order has arrived, some items were rejected.', 'Receipt GR-1 recorded on PO-1: 100% of the order has arrived.',
            'Release order RO-1 is now accepted.', 'Release order RO-1 on contract CT-1: $300.00.', 'Reminder from the buyer: RFQ-1 "Rebar for block C" closes 3 Dec 2026, 14:00.',
            'Reminder: purchase order PO-1 is waiting for your acknowledgement.', 'Reminder: requisition REQ-1 has waited too long for Finance director.', 'Reminder: RFQ-1 closes 2 days from now and you have not sent a quotation.',
            'Reminder: Purchase order PO-1 has waited too long for Finance director.', 'Request RFQ-1 was assigned to you.', 'Requisition REQ-1 became request RFQ-1.',
            'Requisition REQ-1 is approved. It can now become a request for quotation.', 'Requisition REQ-1 is waiting for your approval (Department head).', 'Requisition REQ-1 was rejected: no budget',
            'The auction on RFQ-1 ended. Best total: $9,000.00 from Azmetal MMC.', 'The auction on RFQ-1 ended. Your final total was recorded on your quotation.', 'Work on PO-1 was accepted (SA-1). It can now be invoiced.',
            'You stand in for Leyla Aliyeva on approvals from 3 Dec to 10 Dec 2026.', 'You won RFQ-1. A purchase order is being prepared.',
            'Your document "ISO 9001" expires on 3 Dec 2026. Please upload the renewed one.', 'Your document "ISO 9001" was verified.', 'Your document "ISO 9001" was not accepted. Please upload a correct one.',
            'Your quotation on RFQ-1 was adjusted from $100.00 to $90.00. Reason: typing error', 'Azmetal MMC accepted release order RO-1.',
            'Azmetal MMC sent credit note CN-1 for $120.00 on invoice INV-7.', 'Azmetal MMC sent credit note CN-1 on invoice INV-7.', 'Azmetal MMC reported work done on PO-1 (SA-1). Accept it so that it can be invoiced.',
            'Azmetal MMC sent invoice INV-7 on PO-1: it does not match the order and receipts.', 'Azmetal MMC sent invoice INV-7 on PO-1: it matches the order and receipts.', 'Azmetal MMC: PO-1 is now In transit.',
            'Azmetal MMC withdrew its quotation on RFQ-1.', 'RFQ-1 is closed. Your quotation is under review.', 'RFQ-1 is open for quotations again until 3 Dec 2026, 14:00.', 'RFQ-1 reached its deadline with 4 quotation(s).',
            'RFQ-1 was awarded to another supplier. Thank you for quoting.', 'RFQ-1 was cancelled by the buyer.', 'Azmetal MMC added a document to check: ISO 9001.',
            'Purchase order PO-1 ($12,000.00) is waiting for your approval: Finance director.', 'Azmetal MMC accepted the invitation to RFQ-1.', 'Azmetal MMC declined the invitation to RFQ-1.',
            'Azmetal MMC revised its quotation on RFQ-1.', 'Azmetal MMC submitted a quotation on RFQ-1.', 'Azmetal MMC asked a question on RFQ-1.', 'Azmetal MMC joined the public tender RFQ-1.',
            'Azmetal MMC sent the qualification form for review.', 'Azmetal MMC answered information request RFI-1.', 'Azmetal MMC changed its answers to information request RFI-1.',
            'Azmetal MMC registered as a supplier and is waiting for approval.', 'Purchase order PO-1 is approved. It can now be issued to the supplier.', 'Contract CT-1 is approved. It can now be activated.',
            'Invoice INV-7 is approved. It is approved for payment.', 'Contract amendment CT-1 is approved. It can now be put in force.', 'Contract CT-1 was not approved: too long',
            'The 2026 budget for Rebar is used up: 104% committed.', 'The 2026 budget for Rebar is 85% committed.', 'Your qualification form was returned: add the licence', 'Your qualification is approved.',
            'Your qualification was rejected: no licence', 'Fill in the qualification form so that your company can be approved.', 'Your supplier account is now blocked: late documents', 'Your supplier account is now active.',
            'Order PO-1 of $1,300.00 goes over the 2026 budget for Rebar: $150.00 is left of $1,000.00.', 'Requisition REQ-1 of $1,300.00 goes over the 2026 budget for Rebar: nothing is left of $1,000.00. Ask the budget owner to raise the budget, or lower the amount.',
        ];
        foreach (['az', 'ru'] as $lang) {
            foreach ($samples as $text) {
                $own = Translator::text($text, $lang);
                $this->assertNotSame($text, $own, "[{$lang}] {$text}");
                // No English sentence is left behind in the translation.
                $this->assertDoesNotMatchRegularExpression('~\b(is now|was |has waited|Please |You can|It can|goes over)\b~', $own, "[{$lang}] {$own}");
            }
        }
        $this->assertSame('Заказ на закупку PO-1: статус «Выдан».', Translator::text('Purchase order PO-1 is now Issued.', 'ru'));
    }

    public function test_the_email_and_the_list_are_in_the_language_of_the_person(): void
    {
        Mail::fake();
        FeatureFlag::updateOrCreate(['key' => 'email_notifications'], ['enabled' => true, 'label' => 'Email']);
        $buyer = $this->buyer();
        $win = $this->supplierUser();
        $win->forceFill(['locale' => 'ru', 'email_notices' => true])->save();
        $rfq = $this->openRfq($buyer, [$win]);
        $q = $this->quote($rfq, $win, ['100', '200']);
        Auth::setUser($buyer);
        $po = app(AwardService::class)->award($this->closeRfq($rfq), $q, $buyer);
        app(PurchaseOrderService::class)->advance($po, $buyer);

        $mail = OutboxEmail::where('user_id', $win->id)->latest('id')->first();
        $this->assertSame("Заказ на закупку {$po->number}: статус «Выдан».", $mail->body);
        $this->assertSame($mail->body, $mail->subject);
        // The stored notification stays in the source language and is translated when it is shown.
        $this->assertSame(1, $win->notifications()->where('data', 'like', '%is now Issued%')->count());
        app()->setLocale('ru');
        $html = Translator::html(Livewire::actingAs($win->fresh())->test(Notifications::class)->html(), 'ru');
        $this->assertStringContainsString("Заказ на закупку {$po->number}: статус «Выдан».", $html);
        app()->setLocale('en');
    }
}
