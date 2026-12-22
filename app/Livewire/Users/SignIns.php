<?php

namespace App\Livewire\Users;

use App\Livewire\Concerns\Page;
use App\Livewire\Concerns\WithTable;
use App\Models\SignIn;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Every sign-in and every failed try. Read only. */
#[Layout('components.layouts.app')]
#[Title('Sign-in history')]
class SignIns extends Component
{
    use Page, WithTable;

    public const PERIODS = ['today' => 'Today', '7' => 'Last 7 days', '30' => 'Last 30 days'];

    /** The view: every account, or the people of one module (company, supplier, market). */
    #[\Livewire\Attributes\Locked]
    public string $scope = 'all';

    public function mount(string $scope = ''): void
    {
        $this->scope = \App\Support\Scope::valid($scope ?: \App\Support\Scope::fromRoute());
    }

    /** The sign-ins of this view. A try with an address nobody has belongs to the system page only. */
    private function base()
    {
        $kinds = \App\Support\Scope::kinds($this->scope);

        return SignIn::query()->when($kinds, fn ($q) => $q->whereIn('email', \App\Models\User::whereIn('role', $kinds)->select('email')));
    }

    protected function sortable(): array
    {
        return ['created_at', 'email', 'result', 'device', 'ip'];
    }

    protected function exportData(): array
    {
        $rows = $this->entries()->with('user')->latest('created_at')->limit(5000)->get()
            ->map(fn (SignIn $s) => [$s->created_at->format('Y-m-d H:i:s'), $s->user?->name, $s->email, SignIn::RESULTS[$s->result] ?? $s->result, $s->reason, $s->device, $s->ip, $s->new_device ? 'New device' : '']);

        return ['sign-in-history', ['When', 'Person', 'Email', 'Result', 'Note', 'Device', 'From', 'Device seen before'], $rows];
    }

    private function entries()
    {
        $period = $this->facet('when', array_keys(self::PERIODS));
        $from = $period ? collect($period)->map(fn ($p) => $p === 'today' ? today() : now()->subDays((int) $p))->min() : null;

        return $this->base()
            ->when(isset(SignIn::RESULTS[$this->status]), fn ($q) => $q->where('result', $this->status))
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($this->facet('dev', ['new']), fn ($q) => $q->where('new_device', true))
            ->when($this->q !== '', fn ($q) => $q->where(fn ($w) => $w->where('email', 'like', "%{$this->q}%")->orWhere('ip', 'like', "%{$this->q}%")->orWhere('device', 'like', "%{$this->q}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$this->q}%"))));
    }

    public function render()
    {
        $this->need('users');
        $today = $this->base()->where('created_at', '>=', today());
        $worst = (int) ((clone $today)->where('result', '!=', 'ok')->selectRaw('count(*) as n')->groupBy('email')->orderByDesc('n')->value('n') ?? 0);
        $sessions = config('session.driver') === 'database' ? DB::table(config('session.table', 'sessions'))->whereNotNull('user_id')->count() : null;
        $count = fn (string $result) => $this->base()->where('result', $result)->count();

        return view('livewire.users.sign-ins', [
            'rows' => $this->entries()->with('user')->orderBy($this->sortCol('created_at'), $this->sortDir())->orderByDesc('id')->paginate($this->perPage()),
            'all' => $this->base()->count(),
            'quick' => ['' => ['All', $this->base()->count()], 'ok' => ['Signed in', $count('ok')], 'failed' => ['Failed', $count('failed')], 'blocked' => ['Blocked', $count('blocked')]],
            'figures' => [
                'people' => (clone $today)->where('result', 'ok')->distinct()->count('user_id'),
                'failed' => (clone $today)->where('result', '!=', 'ok')->count(),
                'worst' => $worst, 'sessions' => $sessions,
                'devices' => $this->base()->where('new_device', true)->where('created_at', '>=', now()->subDays(7))->count(),
            ],
        ]);
    }
}
