<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Support\Audit;
use App\Support\Setting;
use Illuminate\Support\Collection;

/**
 * Exchange rates against one base currency, so amounts in different currencies can be added together.
 * A rate is "one unit of the currency in the base currency" and holds from its date until a newer one.
 */
class RateService
{
    /** @var array<string, array<int, array{0:string,1:int}>>|null rates by currency, newest first */
    private ?array $rates = null;

    /** The currency reports and budgets are added up in. */
    public function base(): string
    {
        $base = (string) Setting::get('currency.base', '');
        if ($base !== '') {
            return $base;
        }

        // Until someone chooses: the currency most orders are written in.
        return (string) (PurchaseOrder::query()->selectRaw('currency, count(*) as n')->groupBy('currency')->orderByDesc('n')->value('currency') ?? 'USD');
    }

    public function setBase(User $user, string $currency): void
    {
        if (! Currency::where('code', $currency)->where('active', true)->exists()) {
            throw new BusinessRule('Choose an active currency as the base currency.');
        }
        Setting::set('currency.base', $currency);
        $this->rates = null;
        Audit::log('Finance', "Base currency set to {$currency}");
    }

    /** @param string|null $rate typed by a person: "1.70" means one unit of the currency is 1.70 of the base */
    public function set(User $user, string $currency, ?string $rate, ?string $from = null): ExchangeRate
    {
        if ($currency === $this->base()) {
            throw new BusinessRule('The base currency needs no rate: it is always 1.');
        }
        if (! Currency::where('code', $currency)->where('active', true)->exists()) {
            throw new BusinessRule('Choose an active currency.');
        }
        $rate = str_replace(',', '.', trim((string) $rate));
        if (! preg_match('/^\d{1,6}(\.\d{1,6})?$/', $rate) || (float) $rate <= 0) {
            throw new BusinessRule('Enter the rate as a number above zero with up to six decimals, for example 1.7.');
        }
        [$whole, $frac] = array_pad(explode('.', $rate), 2, '');
        $micro = (int) $whole * 1000000 + (int) str_pad($frac, 6, '0');
        $day = $from ? \Illuminate\Support\Carbon::parse($from)->toDateString() : \App\Support\UserTime::today();
        // Looked up by day, so saving the same day twice corrects the rate on every database.
        $row = ExchangeRate::where('currency', $currency)->whereDate('valid_from', $day)->first() ?? new ExchangeRate(['currency' => $currency, 'valid_from' => $day]);
        $row->fill(['rate_micro' => $micro, 'created_by' => $user->id])->save();
        $this->rates = null;
        Audit::log('Finance', "Exchange rate {$currency} = {$rate} {$this->base()} from {$day}");

        return $row;
    }

    /** The rate of a currency on a day, in millionths of the base currency; null when none is known. */
    public function rate(string $currency, ?string $on = null): ?int
    {
        if ($currency === $this->base()) {
            return 1000000;
        }
        if ($this->rates === null) {
            $this->rates = [];
            foreach (ExchangeRate::query()->orderByDesc('valid_from')->get(['currency', 'rate_micro', 'valid_from']) as $r) {
                $this->rates[$r->currency][] = [$r->valid_from->toDateString(), $r->rate_micro];
            }
        }
        $on ??= \App\Support\UserTime::today();
        foreach ($this->rates[$currency] ?? [] as [$from, $micro]) {
            if ($from <= $on) {
                return $micro;
            }
        }
        // A rate that starts later is still better than none.
        $list = $this->rates[$currency] ?? [];

        return $list ? end($list)[1] : null;
    }

    /** An amount in the base currency, or null when the currency has no rate. Whole cents, rounded half up. */
    public function toBase(int $cents, string $currency, ?string $on = null): ?int
    {
        $rate = $this->rate($currency, $on);

        return $rate === null ? null : intdiv($cents * $rate + ($cents >= 0 ? 500000 : -500000), 1000000);
    }

    /** An amount from one currency in another, through the base currency. */
    public function convert(int $cents, string $from, string $to, ?string $on = null): ?int
    {
        if ($from === $to) {
            return $cents;
        }
        $base = $this->toBase($cents, $from, $on);
        $rate = $this->rate($to, $on);

        return $base === null || $rate === null ? null : intdiv($base * 1000000 + intdiv($rate, 2), $rate);
    }

    /**
     * Totals by currency added up in one currency.
     *
     * @param  iterable<string, int>  $byCurrency
     * @return array{total:int,missing:array<int,string>} the currencies that could not be converted are named
     */
    public function sum(iterable $byCurrency, ?string $to = null): array
    {
        $to ??= $this->base();
        $total = 0;
        $missing = [];
        foreach ($byCurrency as $currency => $cents) {
            $got = $this->convert((int) $cents, (string) $currency, $to);
            if ($got === null) {
                $missing[] = (string) $currency;
            } else {
                $total += $got;
            }
        }

        return ['total' => $total, 'missing' => $missing];
    }

    /** The latest rate of every active currency, for the rates page. */
    public function table(): Collection
    {
        $base = $this->base();

        return Currency::where('active', true)->orderBy('code')->get()->map(function (Currency $c) use ($base) {
            $last = ExchangeRate::where('currency', $c->code)->orderByDesc('valid_from')->first();

            return ['code' => $c->code, 'name' => $c->name, 'base' => $c->code === $base, 'rate' => $c->code === $base ? 1000000 : $last?->rate_micro, 'from' => $last?->valid_from,
                'history' => $c->code === $base ? 0 : ExchangeRate::where('currency', $c->code)->count()];
        });
    }

    public static function show(?int $micro): string
    {
        return $micro === null ? '' : rtrim(rtrim(number_format($micro / 1000000, 6, '.', ''), '0'), '.');
    }
}
