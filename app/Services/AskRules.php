<?php

namespace App\Services;

use App\Models\ApprovalRule;
use App\Models\User;
use App\Support\Handbook;
use App\Support\Money;
use App\Support\Translator;
use Illuminate\Support\Facades\Route;

/**
 * The rules in force, with their numbers, as the site applies them now: which approvals a document needs from which
 * amount ("does an order need approval?", "30 min manatdırsa neçə pilləli təsdiq olacaq?") and when reminders go out
 * ("how many days before the due date am I warned?").
 *
 * Read live: the approval levels of requisitions from the configuration, the approval rules of orders, contracts and
 * invoices from the Approvals page (only to the roles that see that page), the reminders from the handbook's table with
 * the settings in force. Nothing is guessed: a rule that is switched off is said to be off.
 */
class AskRules
{
    private string $lang = 'en';

    /** The documents, by the words that name them (folded), with the key of their rules. */
    private const DOCS = [
        'requisition' => '~ (?:requisit\w*|teleb\w*|zayavk\w*|заявк\w*) ~u',
        'contract_amendment' => '~ (?:amendment\w*|deyisiklik\w*|əlavə razılaşma|дополнительн\w* соглашени\w*|изменени\w* договор\w*) ~u',
        'purchase_order' => '~ (?:order\w*|po|sifaris\w*|zakaz\w*|заказ\w*) ~u',
        'contract' => '~ (?:contract\w*|muqavile\w*|dogovor\w*|договор\w*|контракт\w*) ~u',
        'invoice' => '~ (?:invoic\w*|faktur\w*|qaime\w*|hesab faktura\w*|сч[её]т\w*|инвойс\w*) ~u',
    ];

    /** The process of the conversation, as a document. */
    private const PROC_DOC = ['requisition' => 'requisition', 'order' => 'purchase_order', 'contract' => 'contract', 'invoice' => 'invoice'];

    private const APPROVAL = '~ (?:approv\w*|sign off|signoff|tesdiq\w*|razilasdir\w*|согласов\w*|утвержд\w*|одобр\w*|визир\w*) ~u';

    private const ABOUT = '~ (?:threshold\w*|limit\w*|above|over|from what|which amount|what amount|how much|how many (?:steps|levels|stages|approv\w*)|steps?|levels?|stages?|needed|need|needs|required|require\w*|necessary|pille\w*|merhele\w*|hedd\w*|mebleg\w*|nece pille\w*|lazim\w*|lazimdir|gerek\w*|teleb olunur|olmalidir|сумм\w*|порог\w*|этап\w*|уровн\w*|ступен\w*|нужн\w*|нужно|требу\w*|обязательн\w*|с какой|от какой|сколько (?:этап|уровн|ступен|согласован)\w*) ~u';

    private const REMIND = '~ (?:remind\w*|notif\w*|alert\w*|warn\w*|flag\w*|xeberdar\w*|xatirlat\w*|bildiris\w*|bildirir|xeber ver\w*|напомина\w*|напомн\w*|уведом\w*|предупрежд\w*|оповещ\w*) ~u';

    private const WHEN = '~ (?:how many days|days before|how early|how long before|when|nece gun\w*|ne vaxt|qabaq|evvel|за сколько дн\w*|за сколько|когда|заранее|раньше|до срок\w*) ~u';

    private const T = [
        'Approval rules' => ['az' => 'Təsdiq qaydaları', 'ru' => 'Правила согласования'],
        'Reminders' => ['az' => 'Xatırlatmalar', 'ru' => 'Напоминания'],
        'Requisition' => ['az' => 'Tələbnamə', 'ru' => 'Заявка'],
        'Purchase order' => ['az' => 'Satınalma sifarişi', 'ru' => 'Заказ на закупку'],
        'Contract' => ['az' => 'Müqavilə', 'ru' => 'Договор'],
        'Invoice' => ['az' => 'Hesab-faktura', 'ru' => 'Счёт'],
        'Contract amendment' => ['az' => 'Müqavilə dəyişikliyi', 'ru' => 'Изменение договора'],
        'Requisitions are approved level by level. Every level whose amount is reached is added:' => ['az' => 'Tələbnamələr pillə-pillə təsdiqlənir. Məbləği çatan hər pillə əlavə olunur:', 'ru' => 'Заявки согласуются по уровням. Добавляется каждый уровень, сумма которого достигнута:'],
        'from :amount: :label (:role)' => ['az' => ':amount-dan: :label (:role)', 'ru' => 'от :amount: :label (:role)'],
        'For :amount: :n levels - :list.' => ['az' => ':amount üçün: :n pillə - :list.', 'ru' => 'Для :amount: уровней: :n - :list.'],
        'A requisition without estimated prices needs only the first level.' => ['az' => 'Təxmini qiyməti olmayan tələbnamə yalnız birinci pilləni keçir.', 'ru' => 'Заявке без оценочных цен нужен только первый уровень.'],
        ':doc: no approval rule is switched on. It goes ahead with the buyer alone.' => ['az' => ':doc: heç bir təsdiq qaydası aktiv deyil. Sənəd yalnız alıcı ilə irəliləyir.', 'ru' => ':doc: правила согласования не включены. Документ проходит только через закупщика.'],
        ':doc from :amount needs :label (:role).' => ['az' => ':amount-dan başlayan :doc üçün :label (:role) lazımdır.', 'ru' => ':doc от :amount требует: :label (:role).'],
        ' Only when it does not match the order.' => ['az' => ' Yalnız sifarişlə uyğun gəlmədikdə.', 'ru' => ' Только если не совпадает с заказом.'],
        'For :amount: :answer' => ['az' => ':amount üçün: :answer', 'ru' => 'Для :amount: :answer'],
        'approval is needed (:list).' => ['az' => 'təsdiq lazımdır (:list).', 'ru' => 'нужно согласование (:list).'],
        'no approval is needed.' => ['az' => 'təsdiq lazım deyil.', 'ru' => 'согласование не нужно.'],
        'Open approvals' => ['az' => 'Təsdiqləri açın', 'ru' => 'Открыть согласования'],
        ':what: :days days before (:who).' => ['az' => ':what: :days gün əvvəl (:who).', 'ru' => ':what: за :days дн. (:who).'],
        ':what: :days days after (:who).' => ['az' => ':what: :days gün sonra (:who).', 'ru' => ':what: через :days дн. (:who).'],
        ':what: :days days waiting (:who).' => ['az' => ':what: :days gün gözlədikdən sonra (:who).', 'ru' => ':what: после :days дн. ожидания (:who).'],
        ':what: at once (:who).' => ['az' => ':what: dərhal (:who).', 'ru' => ':what: сразу (:who).'],
        'Buyer' => ['az' => 'Alıcı', 'ru' => 'Закупщик'],
        'Administrator' => ['az' => 'Administrator', 'ru' => 'Администратор'],
    ];

    /** @param  array|null  $before  the ctx of the answer before */
    public function answer(User $user, string $question, string $lang, ?array $before = null): ?array
    {
        $this->lang = $lang;
        $q = AskService::plain($question);
        if (preg_match(self::REMIND, $q) && preg_match(self::WHEN, $q)) {
            return $this->reminders($q, $before);
        }
        if (! preg_match(self::APPROVAL, $q) || ! (preg_match(self::ABOUT, $q) || $this->amount($question) !== null)) {
            return null;
        }
        // "How do I set it up so that orders over 10 000 need the manager?": setting a rule up is the handbook's how-to.
        if (preg_match('~ (?:how do|how can|how to|how should|how would|set up|setup|configure|qur\w*|nece (?:edim|edek|teyin|elave|ayarla)\w*|ayarla\w*|teyin ed\w*|elave ed\w*|как (?:сделать|настро|добав|задать|установ|включ)\w*|настро\w*|чтобы|ki (?:\S+ )?(?:tesdiq|razilas)\w*|tesdiqlesin|утверждал\w*|согласовывал\w*) ~u', $q)) {
            return null;
        }
        // "How much do I still owe on approved invoices?", "təsdiqlənmiş sifarişlər": a status of records and money, not a rule.
        if (preg_match('~ (?:approved|tesdiqlenmis|tesdiqlenib|tesdiq edilmis|tesdiq olunmus|утвержд[её]нн\w*|одобренн\w*|согласованн\w*) (?:\w+ )?(?:invoic|order|contract|requisit|faktur|qaime|sifaris|muqavile|teleb|сч|заказ|договор|заяв)~u', $q)
            || preg_match('~ (?:owe|owing|unpaid|outstanding|spent|spend|paid|borc\w*|odenmeli|odenilmeli|xerc\w*|должн\w*|задолж\w*|потрат\w*|оплачен\w*) ~u', $q)) {
            return null;
        }
        // A record named is its own card ("does PO-… need approval?" is answered by its page); a list of what waits is AskData's.
        if (preg_match('~\b(?:MO|RFQ|PO|INV|CT|REQ)-~i', $question) || preg_match('~ (?:waiting|pending|gozle\w*|ожида\w*|wait\w*|inbox|how many (?:are|is)|nece (?:dene|eded|sened)|сколько (?:ждут|на согласовании)) ~u', $q)) {
            return null;
        }
        $doc = null;
        foreach (self::DOCS as $key => $re) {
            if (preg_match($re, $q)) {
                $doc = $key;
                break;
            }
        }
        $doc ??= self::PROC_DOC[$before['proc'] ?? ''] ?? null;
        if ($doc === null) {
            return null;
        }
        $amount = $this->amount($question);

        return $doc === 'requisition' ? $this->levels($user, $amount) : $this->rules($user, $doc, $amount);
    }

    /** The approval levels of requisitions (config procurement.approval_levels), and those an amount reaches. */
    private function levels(User $user, ?int $amount): ?array
    {
        if (! $user->allowed('requisitions')) {
            return null;
        }
        $levels = (array) config('procurement.approval_levels', []);
        if (! $levels) {
            return null;
        }
        $a = $this->blank($this->t('Approval rules').' - '.$this->t('Requisition'));
        $a['text'][] = $this->t('Requisitions are approved level by level. Every level whose amount is reached is added:');
        foreach ($levels as $l) {
            $line = $this->t('from :amount: :label (:role)', [':amount' => Money::format((int) $l['min_cents'], 'AZN'), ':label' => $this->t((string) $l['label']), ':role' => $this->t(ApprovalRule::ROLES[$l['role']] ?? (string) $l['role'])]);
            $a['points'][] = $line;
            $a['facts'][] = [Money::format((int) $l['min_cents'], 'AZN'), $this->t((string) $l['label'])];
        }
        $a['text'][] = implode('; ', $a['points']).'.';
        if ($amount !== null) {
            $hit = array_values(array_filter($levels, fn ($l) => $amount >= (int) $l['min_cents']));
            $a['text'][] = $this->t('For :amount: :n levels - :list.', [':amount' => Money::format($amount, 'AZN'), ':n' => count($hit), ':list' => implode(', ', array_map(fn ($l) => $this->t((string) $l['label']), $hit))]);
        }
        $a['text'][] = $this->t('A requisition without estimated prices needs only the first level.');

        return $a;
    }

    /** The approval rules of orders, contracts, invoices and amendments, as the Approvals page lists them (sourcing roles). */
    private function rules(User $user, string $doc, ?int $amount): ?array
    {
        if (! $user->isSourcing()) {
            return null;
        }
        $name = $this->t(ApprovalRule::DOCUMENTS[$doc]);
        $rules = ApprovalRule::query()->where('document', $doc)->where('is_active', true)->orderBy('min_cents')->get();
        $a = $this->blank($this->t('Approval rules').' - '.$name);
        if ($rules->isEmpty()) {
            $a['text'][] = $this->t(':doc: no approval rule is switched on. It goes ahead with the buyer alone.', [':doc' => $name]);
        }
        foreach ($rules as $r) {
            $line = $this->t(':doc from :amount needs :label (:role).', [':doc' => $name, ':amount' => Money::format((int) $r->min_cents, 'AZN'), ':label' => $this->t((string) $r->label), ':role' => $this->t(ApprovalRule::ROLES[$r->role] ?? (string) $r->role)])
                .($r->only_mismatch ? $this->t(' Only when it does not match the order.') : '');
            $a['text'][] = $line;
            $a['facts'][] = [Money::format((int) $r->min_cents, 'AZN'), $this->t((string) $r->label)];
        }
        if ($amount !== null) {
            $hit = $rules->filter(fn ($r) => $amount >= (int) $r->min_cents);
            $a['text'][] = $this->t('For :amount: :answer', [':amount' => Money::format($amount, 'AZN'), ':answer' => $hit->isEmpty() ? $this->t('no approval is needed.') : $this->t('approval is needed (:list).', [':list' => $hit->map(fn ($r) => $this->t((string) $r->label))->implode(', ')])]);
        }
        if (Route::has('approvals.index')) {
            $a['links'][] = [$this->t('Open approvals'), route('approvals.index', ['tab' => 'rules'])];
        }

        return $a;
    }

    /** When reminders go out, with the numbers in force (the handbook's table); the one asked about, or all. */
    private function reminders(string $q, ?array $before): ?array
    {
        $rows = Handbook::reminders();
        $subjects = [
            0 => '~ (?:quot\w*|offer\w*|teklif\w*|предложени\w*|котиров\w*|deadline\w*|son tarix\w*|deadlay\w*) ~u',
            1 => '~ (?:award\w*|qalib\w*|победител\w*) ~u',
            2 => '~ (?:acknowledg\w*|not confirmed|qebul\w*|подтвержд\w*) ~u',
            3 => '~ (?:requisit\w*|teleb\w*|заявк\w*) ~u',
            4 => '~ (?:approv\w*|tesdiq\w*|согласов\w*|утвержд\w*) ~u',
            5 => '~ (?:deliver\w*|catdir\w*|достав\w*|постав\w*) ~u',
            6 => '~ (?:invoic\w*|faktur\w*|qaime\w*|odenis\w*|odeme\w*|payment\w*|pay|due|оплат\w*|сч[её]т\w*) ~u',
            7 => '~ (?:document\w*|sened\w*|документ\w*|expir\w*|certificat\w*|sertifikat\w*|сертификат\w*) ~u',
        ];
        $pick = [];
        foreach ($subjects as $i => $re) {
            if (preg_match($re, $q)) {
                $pick[] = $i;
            }
        }
        if (! $pick && ($proc = $before['proc'] ?? null)) {
            $pick = ['invoice' => [6], 'rfq' => [0, 1], 'order' => [2, 5], 'requisition' => [3]][$proc] ?? [];
        }
        // Order and invoice words together ("the invoice of the order is due"): the invoice reminder.
        if (in_array(6, $pick, true) && in_array(5, $pick, true)) {
            $pick = array_values(array_diff($pick, [5]));
        }
        $a = $this->blank($this->t('Reminders'));
        foreach ($pick ?: array_keys($rows) as $i) {
            [$what, $who, $how, $days] = $rows[$i];
            $vals = [':what' => Translator::text($what, $this->lang), ':who' => Translator::text($who, $this->lang), ':days' => $days];
            $line = match (true) {
                $days === null => $this->t(':what: at once (:who).', $vals),
                str_contains($how, 'before') => $this->t(':what: :days days before (:who).', $vals),
                str_contains($how, 'waiting') => $this->t(':what: :days days waiting (:who).', $vals),
                default => $this->t(':what: :days days after (:who).', $vals),
            };
            $a['text'][] = $line;
            if ($days !== null) {
                $a['facts'][] = [Translator::text($what, $this->lang), (string) $days];
            }
        }

        return $a;
    }

    /** An amount in the question, in cents: "30 min manat", "30 000", "30k", "25 тыс", "1.5 mln"; null when none. */
    private function amount(string $question): ?int
    {
        $t = ' '.mb_strtolower(AskService::fold($question)).' ';
        if (! preg_match('~(?<![\w.-])(\d{1,3}(?:[ ,]\d{3})+|\d+)(?:[.,](\d{1,2}))?\s*(min\b|k\b|thousand|тыс\w*|mln|million|млн)?\s*(manat\w*|azn|₼|ман\w*)?~u', $t, $m)) {
            return null;
        }
        $mult = match (true) {
            ! isset($m[3]) || $m[3] === '' => 1,
            in_array($m[3], ['mln', 'million', 'млн'], true) => 1000000,
            $m[3] === 'min' && ! (isset($m[4]) && $m[4] !== '') && $this->lang === 'en' => 0,
            default => 1000,
        };
        // A small bare number with no money word ("2 steps", "3 levels") is not an amount.
        if ($mult === 0 || ($mult === 1 && ! (isset($m[4]) && $m[4] !== '') && (int) str_replace([' ', ','], '', $m[1]) < 100)) {
            return null;
        }
        $whole = (int) str_replace([' ', ','], '', $m[1]);
        $frac = isset($m[2]) && $m[2] !== '' ? (int) str_pad($m[2], 2, '0') : 0;

        return (int) round(($whole * 100 + $frac) * $mult);
    }

    private function blank(string $title): array
    {
        return ['lang' => $this->lang, 'kind' => 'data', 'topic' => 'rules', 'confident' => true, 'title' => $title, 'text' => [], 'steps' => [], 'points' => [], 'links' => [], 'more' => [], 'facts' => [], 'table' => null,
            'ctx' => ['tool' => 'rules'], 'route' => 'rules'];
    }

    private function t(string $text, array $values = []): string
    {
        $out = $this->lang === 'en' ? $text : (self::T[$text][$this->lang] ?? Translator::text($text, $this->lang));

        return strtr($out, $values);
    }
}
