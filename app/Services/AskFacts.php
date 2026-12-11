<?php

namespace App\Services;

use App\Models\User;
use App\Support\Money;
use App\Support\Translator;
use App\Support\UserTime;
use Illuminate\Support\Facades\DB;

/**
 * What one record holds, as its page shows it, read from the words of a question in any of the three languages:
 * the people on it (who created, approved, received, picked, delivered, decided), its dates and the days since or until
 * them, what it contains (lines, units, receipts, quotations, questions, checklist items, attachments) and the figures
 * worked out from it (remaining, second place, average).
 *
 * A fact is found by the words of its label as the site writes it in English, Azerbaijani and Russian, a few words
 * people use for it, and the kind of question ("who", "when", "how many", "how much"). Nothing here knows any record,
 * name or number: every value is read from the record when asked, so it works the same on any company's data.
 *
 * The caller has already checked that the person may see the record. Facts of the buying side's own work (approvals,
 * cost centres, budgets) are kept from the selling side.
 */
class AskFacts
{
    /** Labels the site's dictionary does not have yet. */
    private const T = [
        'Picked by' => ['az' => 'Yığan', 'ru' => 'Собрал'],
        'Delivered by' => ['az' => 'Çatdıran', 'ru' => 'Доставил'],
        'Requested by' => ['az' => 'Tələb edən', 'ru' => 'Запросил'],
        'Submitted by' => ['az' => 'Göndərən', 'ru' => 'Отправил'],
        'Applied by' => ['az' => 'Tətbiq edən', 'ru' => 'Применил'],
        'Units' => ['az' => 'Ədəd', 'ru' => 'Единиц'],
        'Goods receipts' => ['az' => 'Mal qəbulları', 'ru' => 'Приёмки'],
        'Approval' => ['az' => 'Təsdiq', 'ru' => 'Согласование'],
        'Waiting for' => ['az' => 'Gözləyir', 'ru' => 'Ожидает'],
        'Remaining' => ['az' => 'Qalıq', 'ru' => 'Остаток'],
        'Second place' => ['az' => 'İkinci yer', 'ru' => 'Второе место'],
        'Average invoice' => ['az' => 'Orta hesab-faktura', 'ru' => 'Средний счёт'],
        'Attachments' => ['az' => 'Qoşmalar', 'ru' => 'Вложения'],
        'Release orders' => ['az' => 'Çağırış sifarişləri', 'ru' => 'Заказы по договору'],
        'Shipped' => ['az' => 'Yola salınıb', 'ru' => 'Отгружен'],
        'Handed over' => ['az' => 'Təhvil verilib', 'ru' => 'Передан'],
        'Decision note' => ['az' => 'Qərar qeydi', 'ru' => 'Комментарий к решению'],
        'Signed by' => ['az' => 'İmzalayan', 'ru' => 'Подписал'],
        'Asked by' => ['az' => 'Soruşan', 'ru' => 'Спросил'],
        'Answered' => ['az' => 'Cavablandırılıb', 'ru' => 'Ответ дан'],
        'Best and final round' => ['az' => 'Son təklif turu', 'ru' => 'Раунд лучшего предложения'],
        'Delivery assigned to' => ['az' => 'Çatdırma tapşırılıb', 'ru' => 'Доставка поручена'],
        'closed' => ['az' => 'bağlanıb', 'ru' => 'закрыт'],
        'closes' => ['az' => 'bağlanır', 'ru' => 'закрывается'],
        'since :date' => ['az' => ':date tarixindən', 'ru' => 'с :date'],
        // The default approval steps; a company's own step names are shown as written.
        'Financial review' => ['az' => 'Maliyyə yoxlaması', 'ru' => 'Финансовая проверка'],
        'Procurement approval' => ['az' => 'Satınalma təsdiqi', 'ru' => 'Утверждение закупок'],
        ':n days ago' => ['az' => ':n gün əvvəl', 'ru' => ':n дн. назад'],
        ':n days left' => ['az' => ':n gün qalıb', 'ru' => 'осталось :n дн.'],
        'today' => ['az' => 'bu gün', 'ru' => 'сегодня'],
        'not yet' => ['az' => 'hələ yox', 'ru' => 'ещё нет'],
        'none' => ['az' => 'yoxdur', 'ru' => 'нет'],
    ];

    /** The kind of question, each with the type of fact it asks for. */
    private const CUES = [
        'person' => '~ (?:who|whom|whose|by whom|kim|kimdir|kimin|kime|kimdi|kimler|kim terefinden|кто|кем|кого|кому|чей|чья|чь[её]|kto|kem|kogo) ~u',
        'date' => '~ (?:when|what date|which date|which day|what day|on what|date|ne vaxt|ne zaman|nezaman|hansi gun\w*|hansi tarix\w*|tarix\w*|когда|kogda|какого числа|какое число|в какой день|дат[аеуы]|до какого|until when|till when|ne vaxta|neceye qeder) ~u',
        'days' => '~ (?:how many days|days (?:ago|since|left|late|to go|until|passed)|nece gun\w*|ne qeder gun|gun (?:evvel|kecib|qalib|qalir)|сколько (?:\w+ )?дн\w*|дн(?:ей|я) (?:назад|прошло|осталось)|skolko dn\w*) ~u',
        'count' => '~ (?:how many|number of|count|sayi|sayini|nece|neche|nechə|neçe|ne qeder (?:eded|dene)|сколько|skolko|количеств\w*|число) ~u',
        'money' => '~ (?:how much|amount|total|sum|value|cost|ne qeder|neceye|nece manat\w*|mebleg\w*|cemi|qiymet\w*|deyer\w*|сколько стоит|на сколько|на какую сумму|сумм\w*|стоимост\w*|цен[аеуы]) ~u',
    ];

    /** Words that only name the record or ask in general: they never pick a fact. */
    private const STOP = ['what', 'which', 'the', 'this', 'that', 'its', 'for', 'and', 'did', 'does', 'was', 'were', 'has', 'have', 'how', 'many',
        'much', 'when', 'who', 'whom', 'whose', 'our', 'your', 'their', 'with', 'from', 'about', 'there', 'are', 'is', 'it', 'of', 'on', 'in', 'to', 'by',
        'ne', 'nə', 'neçe', 'nece', 'hansi', 'kim', 'kimin', 'kime', 'kimdir', 'bu', 'o', 'onun', 'var', 'yox', 've', 'və', 'ile', 'ilə', 'de', 'da', 'mi', 'mu',
        'mı', 'mü', 'vaxt', 'zaman', 'gun', 'gün', 'olub', 'olunub', 'edib', 'idi', 'dir', 'dır', 'hele', 'hələ', 'artiq', 'indi', 'bes', 'bəs',
        'что', 'какой', 'какая', 'какие', 'каком', 'кто', 'кем', 'когда', 'сколько', 'это', 'этот', 'его', 'её', 'ее', 'их', 'и', 'а', 'в', 'на', 'по',
        'у', 'с', 'к', 'из', 'за', 'был', 'была', 'было', 'были', 'есть', 'ли', 'уже', 'ещё', 'еще', 'же', 'там', 'тут',
        'po', 'mo', 'inv', 'rfq', 'req', 'ct', 'gr', 'fa', 'cn', 'cr', 'pr', 'rfi', 'sa'];

    /** The field of AskFields (or the label of a document's own fields) that already answers the same, by kind and fact. */
    private const COVERS = [
        'order' => ['approvalchain' => 'approved', 'approvalstep' => 'approved', 'issued' => 'issued', 'ack' => 'ack', 'shipped' => 'shipped', 'delivered' => 'delivered', 'expected' => 'expected', 'receivedby' => 'receipt', 'receipts' => 'receipt'],
        'invoice' => ['submittedby' => 'sender', 'decidedby' => 'approved', 'decided' => 'approved', 'issuedon' => 'issuedon', 'due' => 'due', 'paid' => 'paid'],
        'requisition' => ['approvers' => 'approved', 'decided' => 'approved'],
        'rfq' => ['buyer' => 'buyer', 'closed' => 'deadline', 'awarded' => 'winner', 'second' => 'quotestats'],
        'contract' => ['owner' => 'owner', 'remaining' => 'remaining', 'terms' => 'terms', 'signedby' => 'signed'],
        'market' => ['confirmed' => 'ack', 'ready' => 'ready', 'delivered' => 'delivered', 'created' => 'created'],
        'FA' => ['assigned' => 'Assigned to', 'decidedby' => 'Decided', 'decided' => 'Decided', 'due' => 'Due'],
    ];

    private string $lang = 'en';

    /**
     * The facts the question asks of the record that are not among $skip (labels or keys already answered):
     * [[key, label (translated), value], …], best first. Empty when the question asks no fact this layer knows.
     *
     * @param  array<int, string>  $skip
     * @return array<int, array{0:string,1:string,2:string}>
     */
    public function ask(User $user, string $kind, object $row, string $question, string $lang, array $skip = []): array
    {
        $this->lang = $lang;
        $q = AskService::plain($question);
        // "how do I approve it?": doing it is the handbook's, not a fact of the record.
        if (preg_match('~ (?:how (?:do|can|should|would) (?:i|we|you)|how to|nece edim|nece eleyim|neter|как (?:\w+ ){0,2}\w+(?:ть|ться)|каким образом) ~u', $q)) {
            return [];
        }
        $facts = array_filter($this->facts($kind, $user), fn ($f) => $f['side'] !== 'buy' || $user->isSourcing());
        // Facts already answered take part, so the words they explain pick nothing else ("ожидается" is the expected date,
        // not also the approval that waits), but are not said twice.
        $covered = array_map(fn ($f) => (bool) array_intersect([$f['key'], $f['label'], self::COVERS[$kind][$f['key']] ?? null], $skip), $facts);
        if (! $facts) {
            return [];
        }
        $cue = [];
        foreach (self::CUES as $type => $re) {
            $cue[$type] = (bool) preg_match($re, $q);
        }
        $tokens = array_values(array_filter(AskService::words($question), fn ($w) => mb_strlen($w) >= 3 && ! in_array($w, self::STOP, true)
            && ! preg_match('~^(?:\d+|[a-z]{1,4}\d[\w]*|w\d+)$~u', $w)));
        // How many facts of this kind each word stands for: a word of every label ("date") says little.
        $vocab = [];
        $spread = [];
        foreach ($facts as $i => $f) {
            $vocab[$i] = $this->vocab($f);
            foreach (array_unique($vocab[$i]) as $v) {
                $spread[$v] = ($spread[$v] ?? 0) + 1;
            }
        }
        $scored = [];
        foreach ($facts as $i => $f) {
            $hit = [];
            $score = 0.0;
            foreach ($tokens as $t) {
                foreach ($vocab[$i] as $v) {
                    if ($this->same($t, $v)) {
                        $hit[$t] = true;
                        $score += 1 / $spread[$v];
                        break;
                    }
                }
            }
            if (! $hit) {
                continue;
            }
            // The kind of question must fit the kind of fact: a person for "who", a date for "when", a count for "how many".
            $fits = match ($f['type']) {
                'person' => $cue['person'],
                'date' => $cue['date'] || $cue['days'],
                'count' => $cue['count'] && ! $cue['days'],
                'money' => $cue['money'] || $cue['count'],
                default => true,
            };
            if (! $fits || $score < 0.5) {
                continue;
            }
            // A fact of the kind asked ("when" and a date) goes before a plain one the same words name: "gözlənilir: nə vaxt?"
            // is the expected date, not the approval that waits.
            $scored[] = ['i' => $i, 'score' => $score + (in_array($f['type'], ['person', 'date', 'count', 'money'], true) ? 0.5 : 0), 'hit' => array_keys($hit)];
        }
        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);
        $out = [];
        $used = [];
        foreach ($scored as $s) {
            // A second fact only for words the first did not explain: "who approved it and when was it sent?".
            if (($out || $used) && ! array_diff($s['hit'], $used)) {
                continue;
            }
            if ($covered[$s['i']]) {
                $used = array_merge($used, $s['hit']);

                continue;
            }
            $f = $facts[$s['i']];
            $value = ($f['get'])($row, $user);
            if ($value === null) {
                continue;
            }
            if ($f['type'] === 'date' && $cue['days'] && ($f['raw'] ?? null) && ($raw = ($f['raw'])($row))) {
                $d = UserTime::daysFromToday($raw);
                $value .= ' ('.($d === 0 ? $this->t('today') : ($d > 0 ? $this->t(':n days left', [':n' => $d]) : $this->t(':n days ago', [':n' => -$d]))).')';
            }
            $out[] = [$f['key'], $this->t($f['label']), $value];
            $used = array_merge($used, $s['hit']);
            if (count($out) >= 3) {
                break;
            }
        }

        return $out;
    }

    /** The words of a fact: its label in the three languages and the words people use for it, folded. */
    private function vocab(array $f): array
    {
        $text = $f['label'].' '.Translator::text($f['label'], 'az').' '.Translator::text($f['label'], 'ru').' '.(self::T[$f['label']]['az'] ?? '').' '.(self::T[$f['label']]['ru'] ?? '').' '.$f['words'];

        return array_values(array_unique(array_filter(AskService::words($text), fn ($w) => mb_strlen($w) >= 3 && ! in_array($w, self::STOP, true))));
    }

    /** Two words are the same when one begins the other (endings differ: "approved", "təsdiqləyib", "утвердил"). */
    private function same(string $a, string $b): bool
    {
        $short = mb_strlen($a) <= mb_strlen($b) ? $a : $b;
        $long = $short === $a ? $b : $a;
        $n = mb_strlen($short);
        if ($n < 3) {
            return false;
        }
        // Long words agree on their first five letters: "təsdiqləyən" and "təsdiqləyib", "получил" and "получено".
        if ($n >= 5) {
            return mb_substr($long, 0, 5) === mb_substr($short, 0, 5);
        }

        return str_starts_with($long, $short) && mb_strlen($long) - $n <= 5;
    }

    /**
     * What can be asked of a record of this kind, for the questions offered on its page: [[key, label (translated),
     * type], …], without the buying side's own facts for the selling side.
     *
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    public function offer(User $user, string $kind, string $lang): array
    {
        $this->lang = $lang;
        $out = [];
        foreach ($this->facts($kind, $user) as $f) {
            if ($f['side'] !== 'buy' || $user->isSourcing()) {
                $out[] = [$f['key'], $this->t($f['label']), $f['type']];
            }
        }

        return $out;
    }

    private function t(string $text, array $values = []): string
    {
        $out = $this->lang === 'en' ? $text : (self::T[$text][$this->lang] ?? Translator::text($text, $this->lang));

        return strtr($out, array_map('strval', $values));
    }

    /* ---------- values ---------- */

    private function day($v): ?string
    {
        return $v ? UserTime::read($v)->format('d.m.Y') : $this->t('not yet');
    }

    private function name($id): ?string
    {
        return $id ? (string) (DB::table('users')->where('id', $id)->value('name') ?? '-') : $this->t('none');
    }

    private function qty(int $milli): string
    {
        return $milli % 1000 === 0 ? number_format(intdiv($milli, 1000), 0, '.', ',') : rtrim(rtrim(number_format($milli / 1000, 3, '.', ','), '0'), '.');
    }

    /** Units of the lines of a document, by unit: "12 pcs", "40 pcs, 3 box". */
    private function units(string $table, string $fk, int $id): string
    {
        $rows = DB::table($table)->where($fk, $id)->selectRaw('unit, sum(quantity_milli) q')->groupBy('unit')->get();

        return $rows->isEmpty() ? '0' : $rows->map(fn ($r) => $this->qty((int) $r->q).' '.$r->unit)->implode(', ');
    }

    /** A list kept as JSON, whether the model gives it decoded or not. */
    private function list($v): array
    {
        return is_array($v) ? $v : ((array) (json_decode((string) ($v ?? '[]'), true) ?: []));
    }

    private function names(array $ids): string
    {
        $ids = array_values(array_unique(array_filter($ids)));

        return $ids ? DB::table('users')->whereIn('id', $ids)->pluck('name')->implode(', ') : $this->t('none');
    }

    /** A fact: key, label as the site writes it, type, words people use for it, side, reader, and for dates the raw date. */
    private function f(string $key, string $label, string $type, string $words, callable $get, ?callable $raw = null, string $side = 'all'): array
    {
        return ['key' => $key, 'label' => $label, 'type' => $type, 'words' => $words, 'get' => $get, 'raw' => $raw, 'side' => $side];
    }

    /** A date fact read from one column. */
    private function date(string $key, string $label, string $col, string $words, string $side = 'all'): array
    {
        return $this->f($key, $label, 'date', $words, fn ($r) => $this->day($r->{$col} ?? null), fn ($r) => $r->{$col} ?? null, $side);
    }

    /** The decisions of the approval chain of a document, and the step that waits. */
    private function approvals(string $type, int $id): string
    {
        $rows = DB::table('approvals')->where('subject_type', $type)->where('subject_id', $id)->orderBy('round')->orderBy('step')->get();
        if ($rows->isEmpty()) {
            return $this->t('none');
        }
        $out = [];
        foreach ($rows as $r) {
            $label = $this->t((string) $r->label);
            // The step that waits: for whom, since when and for how much, as the Approvals page shows it.
            $out[] = $r->status === 'pending'
                ? $label.' - '.$this->t('Waiting for').': '.($r->approver_id ? $this->name($r->approver_id) : $this->t((string) (\App\Support\Perm::ROLES[$r->role] ?? $r->role)))
                    .' - '.$this->t('since :date', [':date' => $this->day($r->created_at)]).((int) ($r->amount_cents ?? 0) ? ' - '.Money::format((int) $r->amount_cents, (string) ($r->currency ?: 'AZN')) : '')
                : $label.' - '.$this->t(ucfirst((string) $r->status)).($r->approver_id ? ': '.$this->name($r->approver_id) : '').($r->decided_at ? ' ('.$this->day($r->decided_at).')' : '');
        }

        return implode('; ', $out);
    }

    /* ---------- the facts of each kind of record ---------- */

    /** @return array<int, array<string, mixed>> */
    private function facts(string $kind, User $user): array
    {
        $line = 'line lines item items position positions kind kinds type types different setir setr bend pozisiya cur movqe строк строка позиция позиций позиции наименован вид видов';
        $unit = 'unit units piece pieces pcs quantity qty eded dene ədəd dənə miqdar sayi sayı штук штуки единиц количество';

        return match ($kind) {
            'order' => [
                $this->f('approvalchain', 'Approved by', 'person', 'approve approved approval approver sign signed okay tesdiq tesdiqleyib tesdiqledi razilasdir утвердил утвердила одобрил согласовал согласован подписал odobril utverdil soglasoval', fn ($r) => $this->approvals('purchase_order', (int) $r->id), null, 'buy'),
                $this->f('approvalstep', 'Approval', 'text', 'step stage pending waiting stuck hangs approval addim merhele gozleyir gözləyir ilisib ilişib шаг этап висит ожидает застрял согласование', fn ($r) => $this->approvals('purchase_order', (int) $r->id), null, 'buy'),
                $this->date('issued', 'Issued', 'issued_at', 'issued sent send gave vermisem vermişəm vermisik verdim verdik gondermisem göndərmişəm gonderdim yolladim отправил отправили выдал выдали отправлен выдан otpravil'),
                $this->date('ack', 'Acknowledged', 'acknowledged_at', 'acknowledged accepted confirmed qebul tesdiqleyib подтвердил подтвердили принял'),
                $this->date('shipped', 'Shipped', 'shipped_at', 'shipped dispatched yola salib yola cixib göndərilib отгрузил отгружен отправил'),
                $this->date('delivered', 'Delivered', 'delivered_at', 'delivered arrived received came catdi çatdı catib gelib gəlib teslim доставлен доставили пришел пришёл привезли получили'),
                $this->date('expected', 'Expected', 'expected_at', 'expected due eta arrive gozlenilir gözlənilir gelecek gələcək ожидается ожидаем придет'),
                $this->f('costcentre', 'Cost centre', 'text', 'cost centre center centres department budget xerc xərc merkez mərkəzi sobe şöbə отдел затрат центр подразделение', fn ($r) => DB::table('purchase_order_items as i')->join('cost_centers as c', 'c.id', '=', 'i.cost_center_id')
                    ->where('i.purchase_order_id', $r->id)->distinct()->get(['c.code', 'c.name'])->map(fn ($c) => $c->code.' '.$c->name)->implode(', ') ?: $this->t('none'), null, 'buy'),
                $this->f('project', 'Project', 'text', 'project projects layihe layihə проект', fn ($r) => DB::table('purchase_order_items as i')->join('projects as p', 'p.id', '=', 'i.project_id')
                    ->where('i.purchase_order_id', $r->id)->distinct()->get(['p.code', 'p.name'])->map(fn ($c) => $c->code.' '.$c->name)->implode(', ') ?: $this->t('none'), null, 'buy'),
                $this->f('lines', 'Lines', 'count', $line, fn ($r) => (string) DB::table('purchase_order_items')->where('purchase_order_id', $r->id)->count()),
                $this->f('units', 'Units', 'count', $unit, fn ($r) => $this->units('purchase_order_items', 'purchase_order_id', (int) $r->id)),
                $this->f('receipts', 'Goods receipts', 'count', 'receipt receipts batch batches part parts partiya partiyada hisse hissə qebul qəbul delivery deliveries приемка приемки приёмка приёмок партия партиями', fn ($r) => (($n = DB::table('goods_receipts')->where('purchase_order_id', $r->id)->orderBy('received_on')->get(['number', 'received_on']))->count())
                    .($n->isNotEmpty() ? ' ('.$n->map(fn ($g) => $g->number.' '.$this->day($g->received_on))->implode(', ').')' : ''), null, 'buy'),
                $this->f('receivedby', 'Received by', 'person', 'received receive accepted qebul qəbul teslim принял приняли получил получила принимал', fn ($r) => $this->names(DB::table('goods_receipts')->where('purchase_order_id', $r->id)->pluck('received_by')->all()), null, 'buy'),
            ],
            'invoice' => [
                $this->f('submittedby', 'Submitted by', 'person', 'submitted sent uploaded gonderib göndərib yukleyib отправил прислал выставил загрузил', fn ($r) => $this->name($r->submitted_by)),
                $this->f('decidedby', 'Approved by', 'person', 'approved decided approver rejected tesdiq tesdiqleyib qerar redd утвердил одобрил решение отклонил odobril', fn ($r) => $this->name($r->decided_by).($r->decided_at ? ' ('.$this->day($r->decided_at).')' : ''), null, 'buy'),
                $this->date('decided', 'Decided', 'decided_at', 'decided approved rejected qerar tesdiqlenib redd утвержден одобрен отклонен решение', 'buy'),
                $this->date('issuedon', 'Issued', 'issued_on', 'issued invoice date kesilib yazilib выставлен выписан'),
                $this->date('due', 'Due date', 'due_on', 'due deadline odenmeli ödənməli srok срок оплатить'),
                $this->date('paid', 'Paid', 'paid_at', 'paid money pul odenib ödənib odenilib kocurulub köçürülüb оплачен оплатили перевели деньги'),
                $this->f('lines', 'Lines', 'count', $line, fn ($r) => (string) DB::table('invoice_items')->where('invoice_id', $r->id)->count()),
            ],
            'requisition' => [
                $this->f('approvers', 'Approved by', 'person', 'approved approver approval decided sign tesdiq tesdiqleyib razilasdirib утвердил одобрил согласовал odobril utverdil soglasoval', fn ($r) => ($rows = DB::table('requisition_approvals')->where('requisition_id', $r->id)->orderBy('id')->get())->isEmpty() ? $this->t('none')
                    : $rows->map(fn ($a) => $this->t((string) $a->label).' - '.($a->approver_id ? $this->name($a->approver_id) : $this->t((string) $a->role)).($a->decided_at ? ' ('.$this->day($a->decided_at).')' : ' - '.$this->t(ucfirst((string) $a->status))))->implode('; '), null, 'buy'),
                $this->date('submitted', 'Submitted', 'submitted_at', 'submitted sent teqdim təqdim gonderilib göndərilib подана отправлена'),
                $this->date('decided', 'Decided', 'decided_at', 'decided approved rejected qerar tesdiqlenib redd утверждена одобрена отклонена'),
                $this->f('lines', 'Lines', 'count', $line, fn ($r) => (string) DB::table('requisition_items')->where('requisition_id', $r->id)->count()),
                $this->f('units', 'Units', 'count', $unit, fn ($r) => $this->units('requisition_items', 'requisition_id', (int) $r->id)),
            ],
            'rfq' => [
                $this->f('buyer', 'Buyer', 'person', 'buyer created opened owner alici alıcı yaradib yaradıb acib закупщик создал открыл', fn ($r) => $this->name($r->buyer_id)),
                $this->date('published', 'Published', 'published_at', 'published opened sent derc dərc elan опубликован открыт'),
                $this->date('closed', 'Closed', 'closed_at', 'closed baglanib bağlanıb закрыт закрыли'),
                $this->date('awarded', 'Awarded', 'awarded_at', 'awarded winner chosen qalib secilib seçilib присужден выбран победитель'),
                $this->f('questions', 'Questions', 'count', 'question questions asked sual suallar вопрос вопросы вопросов задали', fn ($r) => (string) DB::table('rfq_questions')->where('rfq_id', $r->id)->count()),
                // The questions suppliers asked: which company, who, when; and who answered, when. A supplier sees its own only.
                $this->f('askedby', 'Asked by', 'person', 'asked question questions ask sual sualı suali verib soruşub sorusub спросил спросила задал задала вопрос вопросы company firma sirket şirkət компания фирма', fn ($r) => ($rows = DB::table('rfq_questions')->where('rfq_id', $r->id)
                    ->when(! $user->isSourcing(), fn ($q) => $q->where('supplier_id', (int) $user->supplier_id))->orderBy('id')->get())->isEmpty() ? $this->t('none')
                    : $rows->map(fn ($x) => (string) (DB::table('suppliers')->where('id', $x->supplier_id)->value('name') ?? '-').' - '.$this->name($x->asked_by).' ('.$this->day($x->created_at).')')->implode('; ')),
                $this->f('answeredq', 'Answered', 'text', 'answer answered answers reply replied respond responded cavab cavablandirib cavablandırıb cavabladi cavab verib ответ ответил ответила ответили', fn ($r) => ($rows = DB::table('rfq_questions')->where('rfq_id', $r->id)
                    ->when(! $user->isSourcing(), fn ($q) => $q->where('supplier_id', (int) $user->supplier_id))->orderBy('id')->get())->isEmpty() ? $this->t('none')
                    : $rows->map(fn ($x) => $x->answered_at ? $this->name($x->answered_by).' ('.$this->day($x->answered_at).')' : $this->t('not yet'))->implode('; ')),
                // The best-and-final round: when it closed (or closes) and which round.
                $this->f('bafo', 'Best and final round', 'date', 'best final bafo round rounds tur turu raund лучшее окончательное окончательн раунд тур', fn ($r) => ($b = DB::table('bafo_rounds')->where('rfq_id', $r->id)->orderByDesc('round')->first())
                    ? ($b->closed_at ? $this->t('closed').' '.$this->day($b->closed_at) : $this->t('closes').' '.$this->day($b->deadline_at)) : $this->t('none'), fn ($r) => DB::table('bafo_rounds')->where('rfq_id', $r->id)->orderByDesc('round')->value('closed_at')),
                $this->f('attachments', 'Attachments', 'count', 'attachment attachments file files document documents fayl sened sənəd qosma вложение вложения файл файлы документ документы', fn ($r) => (string) DB::table('attachments')->where('attachable_type', 'App\\Models\\Rfq')->where('attachable_id', $r->id)->count()),
                $this->f('lines', 'Lines', 'count', $line, fn ($r) => (string) DB::table('rfq_items')->where('rfq_id', $r->id)->count()),
                $this->f('second', 'Second place', 'text', 'second runner ikinci второй второе вторая втором', function ($r) use ($user) {
                    if (! $user->isSourcing() || (method_exists($r, 'pricesHidden') && $r->pricesHidden())) {
                        return null;
                    }
                    $q = DB::table('quotes as q')->join('suppliers as s', 's.id', '=', 'q.supplier_id')->where('q.rfq_id', $r->id)->whereIn('q.status', ['submitted', 'won', 'lost'])
                        ->orderBy('q.total_cents')->skip(1)->first(['s.name', 'q.total_cents', 'q.currency']);

                    return $q ? $q->name.' - '.Money::format((int) $q->total_cents, (string) $q->currency) : $this->t('none');
                }, null, 'buy'),
            ],
            'contract' => [
                $this->f('owner', 'Owner', 'person', 'owner manager responsible runs sahibi cavabdeh владелец ответственный ведет', fn ($r) => $this->name($r->owner_id), null, 'buy'),
                $this->f('remaining', 'Remaining', 'money', 'remaining left unused available free still qalib qalıb qaliq qalıq istifade olunmayan bos boş остаток осталось свободно неиспользован ещё можно', fn ($r) => Money::format(max(0, (int) $r->ceiling_cents - (int) $r->released_cents), (string) ($r->currency ?: 'AZN'))),
                $this->f('terms', 'Payment terms', 'text', 'payment terms conditions odenis ödəniş sert şərt условия оплата оплаты платеж', fn ($r) => (string) ($r->payment_terms ?: $this->t('none'))),
                $this->f('releases', 'Release orders', 'count', 'release releases call off calloff cagiris çağırış sifaris заказ заказы заказов релиз', fn ($r) => (string) DB::table('contract_releases')->where('contract_id', $r->id)->where('status', '!=', 'cancelled')->count()),
                $this->f('signedby', 'Signed by', 'person', 'signed signature sign imzalayib imzalayan imza подписал подписали подпись', fn ($r) => ($s = DB::table('contract_signatures as s')->join('contract_documents as d', 'd.id', '=', 's.contract_document_id')->where('d.contract_id', $r->id)->get(['s.name', 's.signed_at']))->isEmpty() ? $this->t('none') : $s->map(fn ($x) => $x->name.($x->signed_at ?? null ? ' ('.$this->day($x->signed_at).')' : ''))->implode(', ')),
            ],
            'market' => [
                $this->f('pickedby', 'Picked by', 'person', 'picked packed collected prepared yigib yığıb yigdi qablasdirib hazirlayib собрал собрала собирал упаковал комплектовал sobral', fn ($r) => $this->names(DB::table('worker_tasks')->where('market_order_id', $r->id)->where('type', 'pick')->where('status', 'done')->pluck('done_by')->all())),
                $this->f('deliveredby', 'Delivered by', 'person', 'delivered took drove handed courier brought getirib getirdi getiren catdirib çatdırıb aparib apardı teslim tehvil отвез отвёз доставил привез передал курьер otvez dostavil', fn ($r) => $this->names(DB::table('worker_tasks')->where('market_order_id', $r->id)->where('type', 'deliver')->where('status', 'done')->pluck('done_by')->all())),
                // "kimə tapşırılıb çatdırma?", "who is it assigned to for delivery?": the delivery task still open, and whose.
                $this->f('deliverto', 'Delivery assigned to', 'person', 'assigned assign tapsirilib tapşırılıb tapsirib hevale həvalə catdirma çatdırma catdiracaq çatdıracaq delivery deliver aparacaq назначен назначена поручено поручили доставка доставку повезет повезёт', fn ($r) => $this->names(DB::table('worker_tasks')->where('market_order_id', $r->id)->where('type', 'deliver')->whereNotIn('status', ['cancelled'])->pluck('assigned_to')->all())),
                $this->date('confirmed', 'Confirmed', 'confirmed_at', 'confirmed accepted tesdiqlenib qebul подтвержден принят'),
                $this->date('ready', 'Ready', 'ready_at', 'ready prepared hazir hazır hazirlanib готов готово'),
                $this->date('delivered', 'Delivered', 'delivered_at', 'delivered handed over given arrived catdirilib çatdırılıb verilib teslim tehvil доставлен передан выдан получил'),
                $this->f('lines', 'Lines', 'count', $line, fn ($r) => (string) DB::table('market_order_items')->where('market_order_id', $r->id)->count()),
                $this->f('units', 'Units', 'count', $unit, fn ($r) => $this->units('market_order_items', 'market_order_id', (int) $r->id)),
                $this->date('created', 'Created', 'created_at', 'ordered placed created заказал оформил размещен'),
            ],
            'GR' => [
                $this->f('lines', 'Lines', 'count', $line, fn ($r) => (string) DB::table('goods_receipt_items')->where('goods_receipt_id', $r->id)->count()),
                $this->f('units', 'Units', 'count', $unit.' accepted qebul принято', fn ($r) => $this->qty((int) DB::table('goods_receipt_items')->where('goods_receipt_id', $r->id)->sum('accepted_milli'))),
            ],
            'FA' => [
                $this->f('checklist', 'Checklist', 'count', 'checklist check items points list yoxlama siyahi maddə madde bend пункт пункты чек лист', fn ($r) => (string) count($this->list($r->checklist ?? null))),
                $this->f('assigned', 'Assigned to', 'person', 'assigned assignee inspector visited went did checked icraci həvalə hevale tapsirilib yoxlayib исполнитель назначен проводил проверял ездил', fn ($r) => $this->name($r->assigned_to)),
                $this->f('decidedby', 'Decided by', 'person', 'decided approved rejected approver qerar tesdiqleyib утвердил одобрил решение', fn ($r) => $this->name($r->decided_by).($r->decided_at ? ' ('.$this->day($r->decided_at).')' : '')),
                $this->date('decided', 'Decided', 'decided_at', 'decided approved rejected qerar tesdiqlenib təsdiqlənib утверждена одобрена решение'),
                $this->date('due', 'Due', 'due_on', 'due deadline finish bitmeli bitməli muddet srok срок закончить'),
            ],
            'CN' => [
                $this->f('requestedby', 'Requested by', 'person', 'requested asked istedi istəyib teleb tələb запросил запросила', fn ($r) => $this->name($r->requested_by)),
                $this->f('submittedby', 'Submitted by', 'person', 'submitted sent gonderib göndərib отправил прислал', fn ($r) => $this->name($r->submitted_by)),
                $this->f('appliedby', 'Applied by', 'person', 'applied tetbiq tətbiq применил учел', fn ($r) => $this->name($r->applied_by)),
            ],
            'CR' => [
                $this->f('lines', 'Lines', 'count', $line, fn ($r) => (string) DB::table('contract_release_items')->where('contract_release_id', $r->id)->count()),
            ],
            'PR' => [
                $this->f('average', 'Average invoice', 'money', 'average avg mean orta средний средняя среднее', fn ($r) => ($n = DB::table('payment_run_items')->where('payment_run_id', $r->id)->count())
                    ? Money::format((int) round(DB::table('payment_run_items')->where('payment_run_id', $r->id)->sum('amount_cents') / $n), (string) ($r->currency ?: 'AZN')) : $this->t('none')),
            ],
            'RFI' => [
                $this->f('questions', 'Questions', 'count', 'question questions sual suallar вопрос вопросы вопросов', fn ($r) => (string) count($this->list($r->questions ?? null))),
            ],
            default => [],
        };
    }
}
