<?php

namespace App\Livewire;

use App\Livewire\Concerns\Page;
use App\Livewire\Concerns\WithTable;
use App\Models\DemoRequest;
use App\Support\Audit;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Demo requests')]
class DemoRequests extends Component
{
    use Page, WithTable;

    public ?int $openId = null;

    public function mount(): void
    {
        $this->need('system');
    }

    protected function sortable(): array
    {
        return ['created_at', 'company', 'status'];
    }

    public function show(int $id): void
    {
        $this->openId = $id;
        $this->open('demo');
    }

    public function mark(int $id, string $status): void
    {
        $this->need('system', 'E');
        if (! isset(DemoRequest::STATUSES[$status])) {
            return;
        }
        $demo = DemoRequest::findOrFail($id);
        $demo->update(['status' => $status, 'handled_by' => $status === 'new' ? null : $this->me()->id, 'handled_at' => $status === 'new' ? null : now()]);
        Audit::log('System', 'Demo request '.mb_strtolower($demo->statusLabel()), $demo, $demo->company);
        $this->toast(['new' => 'Moved back to new.', 'contacted' => 'Marked as contacted.', 'closed' => 'Request closed.'][$status]);
    }

    public function render()
    {
        $base = fn () => DemoRequest::query()->when($this->q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$this->q}%")->orWhere('company', 'like', "%{$this->q}%")->orWhere('email', 'like', "%{$this->q}%")));
        $rows = $base()->with('handler')->when(isset(DemoRequest::STATUSES[$this->status]), fn ($w) => $w->where('status', $this->status))
            ->orderBy($this->sortCol('created_at'), $this->sortDir())->orderByDesc('id')->paginate($this->perPage());

        return view('livewire.demo-requests', ['rows' => $rows, 'all' => DemoRequest::count(),
            'counts' => $base()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'current' => $this->modal === 'demo' ? DemoRequest::with('handler')->find($this->openId) : null]);
    }
}
