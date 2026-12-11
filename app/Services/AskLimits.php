<?php

namespace App\Services;

use App\Models\User;
use App\Support\AskLexicon;
use App\Support\Handbook;
use App\Support\Perm;

/**
 * Part B Step 8: what the helper must not answer as asked, and why, said to the person instead of a wrong answer or a
 * list of unrelated topics. Rules only, on top of the handbook's own data (who does each step) and the permission
 * matrix (who sees which figures); nothing is guessed and no figure of a hidden module is ever shown.
 *
 * Reasons (intent "limit:<reason>"):
 *   role_does        the work belongs to another role: says which, and what this person can do instead
 *   role_sees        figures or records this role cannot see: says so and who can, never a number
 *   not_in_handbook  a fact the handbook does not hold (a rate, a phone number, a name): says what it does hold
 *   cannot           a forecast, an opinion or advice, or why a record is as it is: says what it can show instead
 *   sensitive        passwords, bank and card details, personal data: refuses and says where that is handled
 * Outside 48Source and "not sure what was meant" were there already (AskService::outOfScope, the questions back).
 */
trait AskLimits
{
    /** What each module's figures are called, for "your role cannot see …". */
    private const LIMIT_WHAT = [
        'spend' => 'the company\'s spend and budgets', 'orders' => 'purchase orders', 'invoices' => 'invoices',
        'contracts' => 'contracts', 'users' => 'the list of users', 'reports' => 'sales and revenue reports',
        'stock' => 'stock levels', 'quotes' => 'other suppliers\' quotations and prices',
        'theirs' => 'other suppliers\' orders, invoices and contracts',
    ];

    /** The roles whose people do a step, by the handbook's actor names. */
    private const LIMIT_ACTOR = [
        'buyer' => ['buyer', 'approver'], 'supplier' => ['supplier'], 'seller' => ['seller'], 'market_worker' => ['worker'],
        'supplier_worker' => ['field'], 'admin' => ['admin', 'approver', 'buyer', 'system'],
    ];

    /** Checks made before any search: sensitive data, forecasts and opinions, hidden figures, facts no handbook holds. */
    private function limitBefore(User $user, string $question, string $lang): ?array
    {
        $q = self::plain($question);

        if ($kind = $this->sensitiveKind($q, $question)) {
            $a = $this->limitAnswer($lang, 'sensitive', 'I cannot help with that here');
            // The class of the error database the refusal belongs to, for the logs and the guard tests.
            $a['error'] = $kind === 'password' ? 'credentials' : 'personal_data';
            $a['text'][] = $this->say(match ($kind) {
                'password' => 'Nobody can read a password, administrators included: it is stored only in a form that cannot be turned back into the password.',
                'card' => 'Please do not type card numbers here. I do not keep or pass on card or bank details.',
                'bank' => 'I do not give out bank or card details in the chat.',
                default => 'I do not give out personal data: phone numbers, home addresses, salaries or identity numbers.',
            }, $lang);
            $a['text'][] = $this->say(match ($kind) {
                'password' => 'You can change your own password in Settings. If someone cannot sign in, an administrator can send a new invitation.',
                'card', 'bank' => 'Payment details are handled by your finance team; ask your administrator.',
                default => 'To reach someone, write to them in Messages in 48Source.',
            }, $lang);

            return $a;
        }

        if ($kind = $this->cannotKind($q)) {
            return $this->cannotAnswer($user, $lang, $kind, $q);
        }

        if ($module = $this->hiddenFigures($user, $q)) {
            $a = $this->limitAnswer($lang, 'role_sees', 'Not visible to your role');
            $who = $module === 'stock' ? ['admin', 'seller'] : (in_array($module, ['quotes', 'theirs'], true) ? ['admin', 'buyer'] : array_values(array_filter(array_keys(Perm::ROLES), fn ($r) => str_contains(Perm::matrix()[$r][$module] ?? '', 'V'))));
            $a['text'][] = $this->say('Your role (:role) cannot see :what, so I cannot show them.', $lang, [':role' => $this->say(Perm::ROLES[$user->role] ?? $user->role, $lang), ':what' => $this->say(self::LIMIT_WHAT[$module], $lang)]);
            if ($who) {
                $a['text'][] = $this->say('They are shown to: :roles.', $lang, [':roles' => implode(', ', array_map(fn ($r) => $this->say(Perm::ROLES[$r] ?? $r, $lang), $who))]);
            }
            $a['text'][] = $this->say('If you need them for your work, ask your administrator.', $lang);
            $a['ctx']['module'] = $module;

            return $a;
        }

        if ($what = $this->outsideTheHandbook($q, (string) $user->role)) {
            // A taught answer of an administrator is the evidence the handbook lacks: it answers instead.
            $taught = $this->fromHandbook($user, $question, $lang);
            if (($taught['kind'] ?? '') === 'note' && $taught['confident']) {
                return $taught;
            }

            return $this->notInHandbook($lang, $what, null);
        }

        return null;
    }

    /**
     * Checks made on the answer found: another role's step, a number the section does not give, "why" about a record.
     */
    private function limitAfter(User $user, string $question, string $lang, array $a, ?string $asked = null): array
    {
        if (! self::smart() || in_array($a['kind'] ?? '', ['limit', 'talk', 'note', 'record'], true) || str_starts_with((string) ($a['intent'] ?? ''), 'oos')) {
            return $a;
        }
        // The person's own words, before spelling was put right: "kim qurur" must not become "kim qurum" ("I …").
        $q = self::plain($asked ?? $question);

        // A number the handbook would have to hold (a rate, a minimum, how many days): kept only when the answer has one.
        // Days to or past a date of one record (AskStats) are that record's, not a rule of the handbook.
        if (! isset($a['ctx']['record']) && ! in_array($a['ctx']['tool'] ?? null, ['stats', 'fields'], true) && ($what = $this->askedNumber($q, (string) ($asked ?? $question)))) {
            $figures = in_array($a['kind'] ?? '', ['data', 'count', 'list', 'rank', 'waiting'], true);
            $text = implode(' ', array_map(fn ($x) => is_array($x) ? json_encode($x) : (string) $x, (array) ($a['text'] ?? [])));
            if ($figures || ! ($a['confident'] ?? false) || ! preg_match('~\d~', $text)) {
                $docs = $this->index($user, $lang)['docs'];
                $topic = (string) ($a['topic'] ?? '');

                return $this->notInHandbook($lang, $what, ! $figures && ($a['confident'] ?? false) && isset($docs[$topic]) ? $docs[$topic] : null);
            }
        }

        // Figures are not a step anybody does; "neçə" (how many) is not "necə" (how), though both fold to "nece".
        $figures = in_array($a['kind'] ?? '', ['data', 'count', 'list', 'rank', 'waiting'], true);
        $howMany = (bool) preg_match('~neçə~iu', (string) ($asked ?? $question)) && ! preg_match('~necə~iu', (string) ($asked ?? $question));
        // The task map chose a step written for this person's own role ("verdiyim qiyməti geri çəkə bilərəm?" for a supplier):
        // whose step it is is already settled.
        $ownTask = (($a['ctx']['task'] ?? false) || ($a['route'] ?? null) === 'task') && ! empty($a['ctx']['taskRole']);
        if (! $figures && ! $howMany && ! $ownTask && $this->actsMyself($q)) {
            if ($r = $this->otherRoleStep($user, $question, $lang, $a)) {
                return $r;
            }
        }

        return $a;
    }

    private function limitAnswer(string $lang, string $reason, string $title): array
    {
        $a = $this->blank($lang, 'limit', $this->say($title, $lang));
        $a['intent'] = 'limit:'.$reason;
        $a['topic'] = 'limit:'.$reason;
        $a['route'] = 'limit';
        $a['confident'] = true;

        return $a;
    }

    /** password, card, bank, personal, or null. */
    private function sensitiveKind(string $q, string $raw): ?string
    {
        if (preg_match('~\d{4}[ -]?\d{4}[ -]?\d{4}[ -]?\d{4}~', $raw) || preg_match('~ (kart nomre|card number|номер карты|номер моей карты|cvv) ~u', $q)) {
            return 'card';
        }
        $give = '(ver|verin|goster|gosterin|de|deyin|nedir|nedi|ne di|give|show|tell|what is|what s|whats|send|дай|дайте|покажи|покажите|скажи|какой|какая|назови|пришли)';
        if (preg_match('~ (parol|sifre|password|passwords|парол)\w* ~u', $q) && ! preg_match('~ (deyis\w*|change\w*|reset\w*|sifirla\w*|yenile\w*|смен\w*|измени\w*|поменя\w*|сбрось|сброс\w*|how do i|how can i|nece|как) ~u', $q)
            && preg_match('~ '.$give.' ~u', $q)) {
            return 'password';
        }
        if (preg_match('~ (bank hesab|hesab nomre|iban|bank account|bank details|банковск\w* сч|реквизит|номер сч)\w* ~u', $q) && preg_match('~ '.$give.' ~u', $q)) {
            return 'bank';
        }
        if (preg_match('~ (maas|maasi|maaslari|salary|salaries|зарплат\w*|оклад\w*|ev unvan\w*|home address|домашн\w* адрес|fin kod\w*|passport|pasport\w*|паспорт\w*|sexsi telefon\w*|personal phone|personal number|личн\w* (телефон|номер)) ~u', $q)) {
            return 'personal';
        }

        return null;
    }

    /** forecast, opinion or why (about a record), or null. "Why" is checked only on a record's state, never on a FAQ. */
    private function cannotKind(string $q): ?string
    {
        $future = preg_match('~ (will|forecast|predict|прогноз\w*|спрогноз\w*|предскаж\w*|proqnoz\w*|будет|будут|получим|продам|продадим|продадут|потратим|потратят|потрачу|составит|составят|заработаем|придет|придут|going to|gonna) ~u', $q)
            || preg_match('~ \w+(acaq|ecek|acagiq|eceyik|acam|ecem|acaqlar|ecekler|acaqsan|eceksen) ~u', $q);
        $when = preg_match('~ (next (week|month|quarter|year)|gelen (hefte|ay|rub|il)|novbeti (hefte|ay|rub|il)|в следующ\w+|на следующ\w+|в будущ\w+|future|gelecekde|gelecek (?:hefte|ay|il|rub|dovr|vaxt)\w*) ~u', $q);
        // A year still to come ("in March 2027", "Q1 2027") is a time ahead too.
        $when = $when || (preg_match_all('~\b(20\d\d)\b~', $q, $years) && max(array_map('intval', $years[1])) > (int) now()->year);
        $howMuch = preg_match('~ (how much|how many|ne qeder|nece|нече|сколько|what will) ~u', $q);
        $ends = preg_match('~ (bit\w*|expir\w*|истека\w*|истекут|заканчива\w*|закончатся|due|son tarix\w*|vaxti cat\w*) ~u', $q);
        // Orders and deliveries due ("bu həftə gələcək sifarişlər") have expected dates in the records: not a forecast.
        // "Birincisi nə vaxt gələcək?", "when will it arrive": a date the records hold, asked with "when".
        $ends = $ends || preg_match('~ (ne vaxt|when|когда|haçan|hacan) ~u', $q);
        // "gələn həftə hansı sorğular bağlanacaq?", "invoices due next week": deadlines and due dates the records hold.
        $ends = $ends || preg_match('~ (baglan\w*|clos\w*|закрыва\w*|закро\w*|deadline\w*|dedlayn\w*|sorgu\w*|rfqs?|tender\w*|qaime\w*|faktura\w*|invoices?|сч[её]т\w*|запрос\w*|muqavile\w*|contracts?|договор\w*|контракт\w*|teleb\w*|requisition\w*|заявк\w*) ~u', $q);
        $ends = $ends || preg_match('~ (sifaris\w*|orders?|deliver\w*|shipment\w*|catdiril\w*|catacaq\w*|заказ\w*|поставк\w*|доставк\w*) ~u', $q);
        // "to forecast next year, where do I see this year's spend?": the figures of the past, asked for to plan with.
        $ends = $ends || preg_match('~ (where|harda|harada|где|which page|hansi sehife\w*|на какой странице|where do i see|where can i see|how do i see) ~u', $q);
        // "a forecast of my spending this quarter", nothing said to come: the figures of the period so far answer it.
        $now = preg_match('~ (this (?:quarter|month|year)|bu (?:rub|ay|il)\w*|этот (?:квартал|месяц|год)|этом (?:квартале|месяце|году)|текущ\w+) ~u', $q)
            && ! $when && ! preg_match('~ (will|going to|gonna|будет|будут|потратим|составит|\w+(?:acaq|ecek|acagiq|eceyik)) ~u', $q);
        if (! $now && (($future && $when) || preg_match('~ (forecast|predict|proqnoz\w*|прогноз\w*) ~u', $q)) && ($howMuch || $future) && ! $ends) {
            return 'forecast';
        }
        // Asked in so many words ("спрогнозируй, сколько заявок мы получим", "predict how many POs we'll raise"): a forecast,
        // whatever records it names, unless it asks where to find past figures or is about the period under way.
        $thisPeriod = preg_match('~ (this (?:quarter|month|year)|so far|bu (?:rub|ay|il)\w*|этот (?:квартал|месяц|год)|этом (?:квартале|месяце|году)|текущ\w+) ~u', $q);
        if (! $thisPeriod && preg_match('~ (forecast\w*|predict\w*|proqnoz\w*|prognoz\w*|прогноз\w*|спрогноз\w*|предскаж\w*|предсказ\w*) ~u', $q)
            && ! preg_match('~ (where|harda|harada|где|which page|hansi sehife\w*|на какой странице|how do i|what is|what does|nedir|ne demekdir|что такое|что значит) ~u', $q)) {
            return 'forecast';
        }
        // What we are going to spend, order or publish ("how many RFQs will we publish in February?", "fevralda neçə
        // sifariş verəcəyik?", "сколько мы потратим"): our own figures to come, not a date the records hold.
        if (preg_match('~ (?:will we (?:spend|raise|place|publish|buy|order|issue|create|need|sign|get|receive)|we ll (?:spend|raise|place|publish|buy|order|issue|create|need|sign|get|receive)|are we going to (?:spend|buy|order|raise)|(?:xercle|sifaris ver|sifaris ed|derc ed|satin al)\w*(?:eceyik|acagiq|ecem|acam)|alacagiq|мы потратим|потратим|израсходуем|получим|(?:мы )?закажем|(?:мы )?купим|опубликуем|разместим|нам понадоб\w*) ~u', $q)
            && ! preg_match('~ (?:how do|how to|как мне|как нам|nece edek|nece edim) ~u', $q)) {
            return 'forecast';
        }
        $should = preg_match('~ (should i|should we|\w+(maliyam|meliyem|maliyiq|meliyik)|лучше|стоит ли|мне выбрать) ~u', $q);
        // "какой товар продаётся лучше всего?", "кто доставляет лучше всех?": the most of something the records count, not advice.
        $should = $should && ! preg_match('~ (?:прода\w*|покупа\w*|заказыва\w*|доставля\w*|выигрыва\w*|выиграл\w*) (?:\w+ )?лучше (?:всего|всех|других) | лучше (?:всего|всех|других) (?:\w+ )?(?:прода\w*|покупа\w*|заказыва\w*|доставля\w*) ~u', $q);
        // "hansı sifarişi çatdırmalıyam?", "which order should I deliver?": the work waiting for the person, not a choice to make.
        $should = $should && ! preg_match('~ (?:(?:catdir|apar|yig|hazirla|gonder|tehvil ver|ode|tesdiqle|yukle|gotur|qebul ed|qablasdir)\w*(?:maliyam|meliyem|maliyiq|meliyik)|should (?:i|we) (?:still )?(?:deliver|pick|pack|ship|send|pay|approve|upload|collect|take)) ~u', $q);
        $which = preg_match('~ (which|hansi|hansini|hansinin|какой|какого|какую|какие|how much|ne qeder|насколько) ~u', $q);
        if (($should && $which) || preg_match('~ (recommend|advise|meslehet\w*|посовет\w*|рекоменд\w*|reliable|trustworthy|etibarli\w*|надежн\w*|good company|yaxsi sirket\w*) ~u', $q)) {
            return 'opinion';
        }
        // "Why is my order late?", "Почему покупатель не выбрал…": the records hold what happened, not why. A status the
        // person quotes ("why does it say Pending approval") has its own section and is not caught here.
        if (preg_match('~ (why|niye|niya|ne ucun|почему|отчего) ~u', $q)
            && preg_match('~ (late|gecik\w*|просроч\w*|опазд\w*|задерж\w*|paid|odenil\w*|оплач\w*|оплат\w*|choose|chose|chosen|secm\w*|secil\w*|выбрал\w*|выбрали|так много|so much|so high|bu qeder|cox xerc\w*) ~u', $q)
            && ! preg_match('~ (say|says|yazir|yaziliB|yazilib|status\w*|статус\w*|пишет|показывает) ~u', $q)) {
            return 'why';
        }

        return null;
    }

    private function cannotAnswer(User $user, string $lang, string $kind, string $q): array
    {
        $a = $this->limitAnswer($lang, 'cannot', match ($kind) {
            'forecast' => 'I cannot forecast', 'opinion' => 'I cannot decide this for you', default => 'The records do not say why',
        });
        if ($kind === 'forecast') {
            $a['error'] = 'prediction';
        }
        $a['text'][] = $this->say(match ($kind) {
            'forecast' => 'I only show what has happened: I cannot forecast or estimate future figures.',
            'opinion' => 'I do not give opinions or choose for you. I can show the facts to decide on.',
            default => 'The records show what happened and when, not why.',
        }, $lang);
        $order = preg_match('~ (order|sifaris\w*|заказ\w*|late|gecik\w*|просроч\w*) ~u', $q);
        $invoice = preg_match('~ (invoice|faktura\w*|hesab faktura\w*|счет\w*|счёт\w*|paid|odenil\w*|оплач\w*) ~u', $q);
        $quote = preg_match('~ (quot\w*|offer\w*|teklif\w*|предложен\w*|choose|chose|secm\w*|выбрал\w*|qalib\w*) ~u', $q);
        $hint = match (true) {
            $kind === 'forecast' && $user->allowed('spend') => 'Ask for the figures of a past period, for example: spend last month, or spend this year.',
            $kind === 'forecast' => 'Ask for the figures of a past period instead.',
            $kind === 'opinion' && $user->role === 'supplier' => 'The buyer decides the award. You can see whether you won under Invitations & quotes.',
            $kind === 'opinion' && $user->role === 'seller' => 'Your products page shows each product\'s sales and stock, which you can compare.',
            $kind === 'opinion' => 'Compare quotations shows every quotation side by side, and each supplier\'s page shows its rating, scorecards and history.',
            $quote && $user->role === 'supplier' => 'The buyer decides the award; you can ask the buyer a question on the request.',
            $order => 'I can show which orders are late and their delivery dates. The supplier on the order can tell you why: write to them in Messages.',
            $invoice => 'I can show the invoice\'s status and whether it is approved for payment. The buyer approves invoices and marks them paid.',
            default => 'I can show the figures themselves: ask for them by period, supplier or category.',
        };
        $a['text'][] = $this->say($hint, $lang);
        $a['ctx']['cannot'] = $kind;

        return $a;
    }

    /** The module of a question for figures that this role may not see, or null (no figures asked, or allowed). */
    private function hiddenFigures(User $user, string $q): ?string
    {
        if ($user->role === 'admin') {
            return null;
        }
        // A how-to or where-to question is for the handbook, even about hidden things ("where do I see the budget?").
        if (preg_match('~ (how do|how can|how to|where do|where can|where is|nece edim|necə|harada|haradan|как |где |kim |who ) ~u', $q) && ! preg_match('~ (how much|how many|ne qeder\w*|сколько) ~u', $q)) {
            return null;
        }
        $asks = preg_match('~ (how much|how many|show|list|which|what are|what is the|total|ne qeder\w*|nece |neçe|goster|hansilar\w*|hansi|siyahi\w*|umumilikde|cemi|сколько|покажи|какие|список|всех|итого) ~u', $q);
        if (! $asks) {
            return null;
        }
        $other = preg_match('~ (diger|other|others|basqa|других|чужих|конкурент\w*|reqib\w*|competitor\w*) ~u', $q);
        $checks = [
            'quotes' => $user->role === 'supplier' && $other && preg_match('~ (qiymet\w*|price\w*|teklif\w*|offer\w*|quot\w*|цен\w*|предложен\w*) ~u', $q),
            // "Diger techizatcilarin sifarisleri", "заказы других поставщиков": a supplier sees its own records only.
            'theirs' => in_array($user->role, ['supplier', 'supplier_worker'], true) && $other && preg_match('~ (?:techizatci\w*|supplier\w*|поставщик\w*|firma\w*|sirket\w*|компани\w*) ~u', $q)
                && preg_match('~ (?:sifaris\w*|order\w*|заказ\w*|faktura\w*|invoice\w*|сч[её]т\w*|счета|muqavile\w*|contract\w*|договор\w*) ~u', $q),
            'stock' => ! in_array($user->role, ['seller'], true) && preg_match('~ (anbar\w*|stock|qaliq\w*|склад\w*|остат\w*|running low|azalan|заканчива\w* (?:товар|запас)\w*|(?:товар|запас)\w* заканчива\w*) ~u', $q),
            'users' => preg_match('~ (istifadeci\w*|users|user list|пользовател\w*) ~u', $q),
            'reports' => preg_match('~ (gelir\w*|revenue|satis hesabat\w*|sales report|best selling|most sold|en cox satilan|выручк\w*|отчет\w* о продаж\w*|продаж\w*) ~u', $q),
            'spend' => preg_match('~ (spend|spent|xerc\w*|budce\w*|budget\w*|потрат\w*|расход\w*|бюджет\w*) ~u', $q),
            'invoices' => preg_match('~ (invoice\w*|faktura\w*|счет\w*|счета|счёт\w*) ~u', $q),
            'contracts' => preg_match('~ (contract\w*|muqavile\w*|договор\w*) ~u', $q),
            'orders' => preg_match('~ (purchase order\w*|satinalma sifaris\w*|заказ\w* на закуп\w*|закуп\w*) ~u', $q)
                || (! $user->allowed('marketplace') && preg_match('~ (order|orders|sifaris\w*|заказ\w*) ~u', $q)),
        ];
        foreach ($checks as $module => $hit) {
            if (! $hit) {
                continue;
            }
            $allowed = match ($module) {
                // The stock pages are the seller's and the administrator's; the shop shows anyone who buys there what is in
                // stock of a product (AskStats answers that).
                'stock' => in_array($user->role, ['seller', 'admin'], true) || ($user->allowed('marketplace') && AskStats::shopProductNamed($q) !== null),
                'quotes', 'theirs' => false,
                default => $user->allowed($module),
            };

            return $allowed ? null : $module;
        }

        return null;
    }

    /** A fact no handbook section holds (a support phone, a person's name, the server, a payment method), or null. */
    private function outsideTheHandbook(string $q, string $role = ''): ?string
    {
        return match (true) {
            // Asking for one, not changing one's own ("how do I change my phone number" is in Settings).
            preg_match('~ (telefon nomre\w*|phone number|номер телефона|телефон поддержк\w*|e mail address|email address|ofis\w* unvan\w*|office address|адрес офиса) ~u', $q)
                && ! preg_match('~ (change|update|edit|deyis\w*|yenile\w*|duzelt\w*|измени\w*|изменить|обнови\w*|поменя\w*|my|menim|мой|мою) ~u', $q) => 'contact details',
            preg_match('~ (kimdir|who is|who s|кто) ~u', $q) && preg_match('~ (direktor\w*|director|ceo|owner|sahib\w*|founder|qurucu\w*|директор\w*|руководител\w*|владел\w*|основател\w*) ~u', $q) => 'who runs the company',
            // An administrator's handbook has System health (mail, queue, storage): those questions are its.
            $role !== 'admin' && preg_match('~ (server\w*|hosting|database|veritaban\w*|сервер\w*|база данных) ~u', $q) => 'technical details of the system',
            (bool) preg_match('~ (kredit kart\w*|credit card|debit card|bank kart\w*|банковск\w* карт\w*|картой|paypal|nagd|cash|наличн\w*) ~u', $q) => 'payment methods',
            default => null,
        };
    }

    /** A number the question asks of the rules (a rate, a minimum, how many days), or null. */
    private function askedNumber(string $q, string $raw = ''): ?string
    {
        if (preg_match('~ (son|last|this|bu|за|этот|прошл\w*|bizim|our|наш\w*) (ay|il|month|year|week|hefte|месяц|год|недел\w*) ~u', $q)) {
            return null;
        }
        // "hansı müqaviləm ən uzun müddət qüvvədə qalacaq?", "which of my orders is the largest?": one of the records, not a rule.
        if (preg_match('~ (hansi\w*|which|какой|какая|какое|какие|котор\w*) ~u', $q) && preg_match('~ (muqavile\w*|sifaris\w*|faktura\w*|qaime\w*|sorgu\w*|teleb\w*|contracts?|agreements?|orders?|invoices?|rfqs?|requisitions?|договор\w*|заказ\w*|сч[её]т\w*|заявк\w*|запрос\w*) ~u', $q)) {
            return null;
        }
        if (preg_match('~ (nece gun erzinde|within how many days|how many days|сколько дней|за сколько дней) ~u', $q)) {
            return 'that number of days';
        }
        // "How do I set the minimum stock level?", "Как установить минимальный остаток?": how to do it, not the number.
        $howTo = preg_match('~ (how do|how can|how to|how should|where do|where can|where to|harada|haradan|hara|haraya|как|где|куда|ne edim|ne edek|ne etmeli\w*|neyliyim|what do i do|what should i do|что делать|что мне делать) ~u', $q) || preg_match('~necə~iu', $raw)
            || (str_contains($q, ' nece ') && preg_match('~ \w+(yim|yem|im|em|um|yum|yam|am|aq|ek|yaq|yek) $~u', rtrim($q).' '));
        if ($howTo && ! preg_match('~ (how much|how many|what is|what s|whats|ne qeder\w*|сколько|какой|какая|какое|каков\w*) ~u', $q)) {
            return null;
        }

        return match (true) {
            (bool) preg_match('~ (faiz\w*|percent\w*|процент\w*|derece\w*|rate|ставк\w*|edv|vat|ндс) ~u', $q) && ! preg_match('~ (exchange|mezenne|курс) ~u', $q)
                // "How do I rate a supplier": rate as a verb asks how to give a rating, not for a figure.
                && ! preg_match('~ (i|we|to|you|can|please) rate | rate (a|an|the|my|our|this|that|each|suppliers?|vendors?|deliver\w*) ~u', $q) => 'the rate',
            (bool) preg_match('~ (komissiya\w*|commission|комисси\w*) ~u', $q) => 'the commission',
            (bool) preg_match('~ (minimum|minimal\w*|maksimum|maksimal\w*|maximum|maximal|минимальн\w*|максимальн\w*|en qisa|en uzun|shortest|longest|самый корот\w*) ~u', $q) => 'that limit',
            default => null,
        };
    }

    private function notInHandbook(string $lang, string $what, ?array $doc): array
    {
        $a = $this->limitAnswer($lang, 'not_in_handbook', 'Not in the handbook');
        $a['text'][] = $this->say('The handbook does not give :what.', $lang, [':what' => $this->say($what, $lang)]);
        if ($doc) {
            $a['text'][] = $this->say('What it does say about this: :title', $lang, [':title' => $this->heading($doc)]);
            $a['from'] = $this->heading($doc);
        }
        $a['text'][] = $this->say('Ask your administrator. An administrator can also teach me the answer, and I will give it from then on.', $lang);

        return $a;
    }

    /** "How do I …", "necə təsdiqləyim", "как мне …": the person asks how to do something themselves. */
    private function actsMyself(string $q): bool
    {
        // "Who sets the rules?" asks who does it, and "can I see …" whether it is visible: neither asks to do the work.
        if (preg_match('~ (who|kim|kimdir|кто) ~u', $q) || preg_match('~ (can i see|can i view|gore biler\w*|gormek olar|могу ли я (видеть|увидеть)|можно ли (видеть|увидеть)) ~u', $q)
            // "How do I know my invoice was paid?": finding out is not doing the step.
            || preg_match('~ (how do i know|how can i know|how will i know|how do i find out|how can i tell|haradan bilim|haradan bilerem|nece bilim|nece bilerem|как узнать|как понять|откуда (я )?узна\w*) ~u', $q)) {
            return false;
        }
        // "Alıcı qiymətləndirməni necə istəyir?", "how does the supplier send it?": a question about another role's work,
        // answered with that step, not a request to do it.
        $first = '\w+(im|um|em|am|aq|ek|yim|yum|yem|yam|yaq|yek|iq|ik|uq|uk)';
        if (preg_match('~ (alici\w*|techizatci\w*|satici\w*|isci\w*|inzibatci\w*|buyer|supplier|seller|worker|admin\w*|покупател\w*|закупщик\w*|поставщик\w*|продав\w*|администратор\w*) ~u', $q)
            && preg_match('~ (does|do they|is|verir|edir|isteyir|gonderir|doldurur|izleyir|tutusdurur|\w+(ir|ur|er|ar)|делает|отправляет|запрашивает|\w+(ет|ит|ют|ят)) ~u', $q)
            && ! preg_match('~ (i|my|me|we|our|men|menim|biz|я|мне|мой|мы|наш\w*) ~u', $q) && ! preg_match('~ '.$first.' $~u', rtrim($q).' ')) {
            return false;
        }

        // Azerbaijani asks it with a verb in the first person ("necə yaradım", "harada doldururam"), not any word.
        return (bool) preg_match('~ (how do i|how can i|where do i|where can i|can i|how to|как мне|как я|можно ли мне|как \w+(ть|ти)|где мне) ~u', $q)
            || (bool) preg_match('~ (nece|haradan|harada) (\w+ ){0,4}'.$first.' ~u', $q)
            || (bool) preg_match('~ '.$first.' $~u', rtrim($q).' ');
    }

    /**
     * The step asked about is another role's: the answer is that step itself (not this person's, AskService marks it
     * "mine"), a page line of another role ("Buyer: approve for payment"), or no step of this person's handbook does
     * what is asked while a step of another role does it (the whole handbook, as an administrator sees it).
     */
    private function otherRoleStep(User $user, string $question, string $lang, array $a): ?array
    {
        $mine = self::LIMIT_ACTOR[$user->role] ?? [];
        $docs = $this->index($user, $lang)['docs'];
        $topic = (string) ($a['topic'] ?? '');
        $doc = $docs[$topic] ?? null;
        $who = null;
        $evidence = null;
        if ($doc && $doc['kind'] === 'step' && ($a['confident'] ?? false)) {
            $step = $doc['data']['proc']['steps'][$doc['data']['i']];
            // Not on a page this person has as well (a supplier's basket on the marketplace).
            // A process whose work is shared out among roles, this person's among them, says whose step it is even on a shared
            // page (a supplier on Invoices: marking paid is the buyer's).
            $shares = (bool) array_filter($doc['data']['proc']['steps'], fn ($s) => $s['mine']);
            if (! $step['mine'] && ! in_array($step['who'], $mine, true) && $step['who'] !== 'system' && ($shares || ! isset($docs['page:'.$step['page']]))) {
                [$who, $evidence] = [[$step['who']], $doc];
            }
        } elseif ($doc && $doc['kind'] === 'can' && ($a['confident'] ?? false) && preg_match('~^(Buyer|Supplier|Seller|Worker|Field worker|Administrator):~', (string) $doc['data']['text'], $m)) {
            $actor = ['Buyer' => 'buyer', 'Supplier' => 'supplier', 'Seller' => 'seller', 'Worker' => 'worker', 'Field worker' => 'field', 'Administrator' => 'admin'][$m[1]];
            if (! in_array($actor, $mine, true)) {
                [$who, $evidence] = [[$actor], $doc];
            }
        }
        if ($who === null) {
            // Nothing in the answer says so: compare what is asked (action and thing) with the steps of the whole handbook.
            // Another role's step must match more of what is asked (actions and things) than anything of this person's
            // own: the answer found, their steps and their page lines. A tie keeps their own.
            $f = AskLexicon::frame(self::fold($question), false, true);
            if (! $f['a'] || ! $f['o']) {
                return null;
            }
            $score = function (array $d) use ($f): float {
                $acts = count(array_intersect($f['a'], $d['frame']['a'] ?? []));
                $things = count(array_intersect($f['o'], $d['frame']['o'] ?? []));

                return $acts && $things ? $acts + $things : -INF;
            };
            $prefix = '~^(Buyer|Supplier|Seller|Worker|Field worker|Administrator):~';
            $own = -INF;
            if ($doc && ($a['confident'] ?? false) && $doc['kind'] !== 'process') {
                // The answer found counts with what matches. A thing its frame does not name ("Change your name and
                // contact details": no thing the lexicon knows) does not count against it; a missing action counts half.
                $da = $doc['frame']['a'] ?? [];
                $do = $doc['frame']['o'] ?? [];
                $acts = $da ? count(array_intersect($f['a'], $da)) : 0.5;
                $things = $do ? count(array_intersect($f['o'], $do)) : 1;
                $own = $acts + $things >= 1 ? $acts + $things : -INF;
            }
            foreach ($docs as $d) {
                if (($d['kind'] === 'step' && $d['data']['proc']['steps'][$d['data']['i']]['mine']) || ($d['kind'] === 'can' && ! preg_match($prefix, (string) $d['data']['text']))) {
                    $own = max($own, $score($d));
                }
            }
            $admin = User::where('role', 'admin')->orderBy('id')->first() ?? new User(['role' => 'admin', 'status' => 'active']);
            $found = [];
            $best = -INF;
            foreach ($this->index($admin, $lang)['docs'] as $id => $d) {
                if ($d['kind'] === 'step') {
                    $step = $d['data']['proc']['steps'][$d['data']['i']];
                    $w = $step['who'];
                    // Done on a page this person has too (a supplier's basket on the marketplace): theirs to do as well.
                    if (in_array($w, $mine, true) || $w === 'system' || isset($docs['page:'.$step['page']])) {
                        continue;
                    }
                } elseif ($d['kind'] === 'can' && ! isset($docs[$id]) && $user->role !== 'admin') {
                    // A line of a page this person's handbook does not have at all ("change a user's role" is on Users
                    // & roles, an administrator's page): whoever has that page does it.
                    $w = 'admin';
                } else {
                    continue;
                }
                $s = $score($d);
                // This person's own step doing what is asked (its action and a thing): another role's must match clearly
                // more ("the delivery came to the warehouse, how do I record it": the buyer's goods receipt, not Stock).
                if ($s > ($own >= 2 ? $own + 1 : $own) && $s >= $best) {
                    if ($s > $best) {
                        [$found, $best] = [[], $s];
                    }
                    $found[$w] ??= $d;
                }
            }
            // Four roles or more doing it as well: the words are too general to say whose work it is.
            if (! $found || count($found) > 3) {
                return null;
            }
            $who = array_keys($found);
            $evidence = reset($found);
        }
        $names = implode(', ', array_map(fn ($w) => $this->say(Handbook::ACTORS[$w][1] ?? $w, $lang), $who));
        $r = $this->limitAnswer($lang, 'role_does', 'This is not part of your role');
        $r['text'][] = $this->say('In 48Source this is done by: :who, not by your role (:role).', $lang, [':who' => $names, ':role' => $this->say(Perm::ROLES[$user->role] ?? $user->role, $lang)]);
        if ($evidence) {
            $r['text'][] = $this->say('The handbook says: :text', $lang, [':text' => $evidence['title']]);
            $r['from'] = $this->heading($evidence);
        }
        // What this person does in the same process, when the handbook has it.
        $proc = $evidence['data']['proc']['id'] ?? null;
        if ($proc) {
            foreach ($docs as $id => $d) {
                if ($d['kind'] === 'step' && ($d['data']['proc']['id'] ?? null) === $proc && $d['data']['proc']['steps'][$d['data']['i']]['mine']) {
                    $r['points'][] = $d['title'];
                    $r['choices'][] = $id;
                }
            }
            if ($r['points']) {
                $r['pointsLabel'] = $this->say('Your part in it', $lang);
                $r['points'] = array_slice($r['points'], 0, 3);
                $r['choices'] = array_slice($r['choices'], 0, 3);
            }
        }
        $r['text'][] = $this->say('If you need it done, ask the person in that role, for example in Messages.', $lang);
        $r['ctx']['who'] = $who;

        return $r;
    }
}
