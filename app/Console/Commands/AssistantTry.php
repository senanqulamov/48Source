<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AskModel;
use App\Services\AskService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Asks the connected language model a set of everyday questions and prints what it answers, what it read and what it
 * cost. Nothing is saved to the conversation history.
 *
 *   php artisan assistant:try                          thirty questions: ten each in English, Azerbaijani and Russian
 *   php artisan assistant:try --lang=az                only the Azerbaijani ones
 *   php artisan assistant:try --ask="RFQ-yə heç kim təklif vermədi, nə edim?" --as=buyer
 *   php artisan assistant:try --raw                    also what the model wrote, before it was laid out
 *   php artisan assistant:try --in=0.10 --out=0.50     the price of the model per million tokens, for the cost line
 */
class AssistantTry extends Command
{
    protected $signature = 'assistant:try {--ask= : One question instead of the set} {--as=buyer : A role or the email of an account} {--lang= : Only the questions of one language (en, az, ru)} {--raw : Also print what the model wrote before it was laid out} {--in=0.10 : Price of a million tokens read, in dollars} {--out=0.50 : Price of a million tokens written, in dollars}';

    protected $description = 'Ask the connected language model a set of questions and print the answers, the passages read and the cost';

    private const QUESTIONS = [
        'en' => [
            'I published an RFQ and nobody has quoted. What should I do?',
            'The deadline passed and only one supplier answered. Can I still award?',
            'How do I pay several invoices at once?',
            'Can I pay an advance to a supplier?',
            'The invoice says it does not match. What now?',
            'My requisition was rejected. What do I do?',
            'The supplier says they cannot see my order.',
            'What does the status Closed mean for a request?',
            'I need office paper today. Can I buy without an RFQ?',
            'What is the weather in Baku tomorrow?',
        ],
        'az' => [
            'RFQ yaratdım, heç kim təklif vermədi, nə edim?',
            'Son tarix keçdi, cəmi bir təklif var. Qalibi seçə bilərəm?',
            'Bir neçə hesab-fakturanı birdən necə ödəyim?',
            'Təchizatçıya avans ödəyə bilərəm?',
            'Hesab-fakturada uyğun gəlmir yazılıb, indi nə edim?',
            'tələbim rədd edildi ne edim',
            'Təchizatçı deyir ki, sifarişi görmür.',
            'Sorğuda Bağlı statusu nə deməkdir?',
            'Mene tecili kagiz lazimdir, RFQ-siz ala bilerem?',
            'Sifariş gecikir, nə edə bilərəm?',
        ],
        'ru' => [
            'Я опубликовал RFQ, никто не подал предложение. Что делать?',
            'Срок прошёл, есть только одно предложение. Можно выбрать победителя?',
            'Как оплатить несколько счетов сразу?',
            'Можно заплатить поставщику аванс?',
            'В счёте написано, что он не сходится. Что теперь?',
            'Мою заявку отклонили. Что делать?',
            'Поставщик говорит, что не видит заказ.',
            'Что означает статус Закрыт у запроса?',
            'Мне срочно нужна бумага. Можно купить без RFQ?',
            'Заказ опаздывает, что я могу сделать?',
        ],
    ];

    public function handle(AskService $ask, AskModel $model): int
    {
        if (! $model->on()) {
            $this->error('No language model is connected. Set ASSISTANT_URL, ASSISTANT_KEY and ASSISTANT_MODEL, then run php artisan config:clear.');

            return self::FAILURE;
        }
        $as = (string) $this->option('as');
        $user = str_contains($as, '@') ? User::where('email', $as)->first() : User::where('role', $as)->orderBy('id')->first();
        if (! $user) {
            $this->error('No account found for "'.$as.'".');

            return self::FAILURE;
        }
        $one = trim((string) $this->option('ask'));
        $only = (string) $this->option('lang');
        $questions = $one !== '' ? [$one] : ($only !== '' ? (self::QUESTIONS[$only] ?? []) : array_merge(...array_values(self::QUESTIONS)));
        if (! $questions) {
            $this->error('The language is en, az or ru.');

            return self::FAILURE;
        }
        $this->info('Model: '.config('services.assistant.model').' ('.$model->provider().')   As: '.$user->name.' ('.$user->role.')');
        RateLimiter::clear('ask-model:'.$user->id);
        $in = 0;
        $out = 0;
        $answered = 0;
        foreach ($questions as $i => $q) {
            $started = microtime(true);
            $a = $ask->answer($user, $q);
            $seconds = round(microtime(true) - $started, 1);
            $usage = (array) ($a['ctx']['usage'] ?? []);
            $this->line('');
            $this->info(($i + 1).'. '.$q);
            if (($a['kind'] ?? '') !== 'model') {
                $this->warn('   The model did not answer; the built-in helper did ('.($a['kind'] ?? '?').'). See storage/logs for the reason.');
            } else {
                $answered++;
            }
            foreach ((array) ($a['text'] ?? []) as $line) {
                $this->line('   '.$line);
            }
            if (! empty($a['links'])) {
                $this->line('   Pages: '.implode(', ', array_column($a['links'], 0)));
            }
            foreach (array_slice((array) ($a['ctx']['library'] ?? []), 0, 3) as $from) {
                $this->line('   <fg=gray>read: '.$from.'</>');
            }
            if ($this->option('raw') && AskModel::$raw !== '') {
                $this->line('   <fg=gray>raw:</>');
                foreach (preg_split('~\R~u', AskModel::$raw) ?: [] as $line) {
                    $this->line('   <fg=gray>| '.$line.'</>');
                }
            }
            $this->line('   <fg=gray>'.$seconds.' s, '.(int) ($usage['calls'] ?? 0).' request(s), '.(int) ($usage['in'] ?? 0).' tokens in, '.(int) ($usage['out'] ?? 0).' out, '.mb_strlen(AskModel::$raw).' characters written</>');
            $in += (int) ($usage['in'] ?? 0);
            $out += (int) ($usage['out'] ?? 0);
        }
        RateLimiter::clear('ask-model:'.$user->id);
        $cost = $in / 1e6 * (float) $this->option('in') + $out / 1e6 * (float) $this->option('out');
        $this->line('');
        $this->info($answered.' of '.count($questions).' answered by the model. '.$in.' tokens in, '.$out.' out.');
        if ($answered > 0) {
            $this->info('Cost of this run: $'.number_format($cost, 4).'. At this rate 1,000 questions cost about $'.number_format($cost / count($questions) * 1000, 2).'.');
        }

        return self::SUCCESS;
    }
}
