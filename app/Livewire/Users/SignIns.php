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

    protected function sortable(): array
    {
        return ['created_at', 'email', 'result', 'device', 'ip'];
    }

    protected function exportData(): array
    {
        $rows = $this->scope()->with('user')->latest('created_at')->limit(5000)->get()
            ->map(fn (SignIn $s) => [$s->created_at->format('Y-m-d H:i:s'), $s->user?->name, $s->email, SignIn::RESULTS[$s->result] ?? $s->result, $s->reason, $s->device, $s->ip, $s->new_device ? 'New device' : '']);

        return ['sign-in-history', ['When', 'Person', 'Email', 'Result', 'Note', 'Device', 'From', 'Device seen before'], $rows];
    }

    private function scope()
    {
        $period = $this->facet('when', array_keys(self::PERIODS));
        $from = $period ? collect($period)->map(fn ($p) => $p === 'today' ? today() : now()->subDays((int) $p))->min() : null;

        return SignIn::query()
            ->when(isset(SignIn::RESULTS[$this->status]), fn ($q) => $q->where('result', $this->status))
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($this->facet('dev', ['new']), fn ($q) => $q->where('new_device', true))
            ->when($this->q !== '', fn ($q) => $q->where(fn ($w) => $w->where('email', 'like', "%{$this->q}%")->orWhere('ip', 'like', "%{$this->q}%")->orWhere('device', 'like', "%{$this->q}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$this->q}%"))));
    }

    public function render()
    {
        $this->need('users');
        $today = SignIn::where('created_at', '>=', today());
        $worst = (int) ((clone $today)->where('result', '!=', 'ok')->selectRaw('count(*) as n')->groupBy('email')->orderByDesc('n')->value('n') ?? 0);
        $sessions = config('session.driver') === 'database' ? DB::table(config('session.table', 'sessions'))->whereNotNull('user_id')->count() : null;
        $count = fn (string $result) => SignIn::where('result', $result)->count();

        return view('livewire.users.sign-ins', [
            'rows' => $this->scope()->with('user')->orderBy($this->sortCol('created_at'), $this->sortDir())->orderByDesc('id')->paginate($this->perPage()),
            'all' => SignIn::count(),
            'quick' => ['' => ['All', SignIn::count()], 'ok' => ['Signed in', $count('ok')], 'failed' => ['Failed', $count('failed')], 'blocked' => ['Blocked', $count('blocked')]],
            'figures' => [
                'people' => (clone $today)->where('result', 'ok')->distinct()->count('user_id'),
                'failed' => (clone $today)->where('result', '!=', 'ok')->count(),
                'worst' => $worst, 'sessions' => $sessions,
                'devices' => SignIn::where('new_device', true)->where('created_at', '>=', now()->subDays(7))->count(),
            ],
        ]);
    }
}
