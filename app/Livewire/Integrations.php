<?php

namespace App\Livewire;

use App\Livewire\Concerns\Page;
use App\Livewire\Concerns\WithTable;
use App\Models\ApiKey;
use App\Models\IntegrationLog;
use App\Models\Webhook;
use App\Services\IntegrationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Integrations')]
class Integrations extends Component
{
    use Page, WithTable;

    public const TABS = ['overview', 'keys', 'hooks', 'log'];

    #[Url(except: 'overview')]
    public string $tab = 'overview';

    public array $form = [];

    public ?int $editId = null;

    public ?int $logId = null;

    /** The new key, shown once after it is created. Never stored. */
    public ?string $newKey = null;

    public function mount(): void
    {
        $this->need('system');
        abort_unless($this->me()->isAdmin(), 403, 'Your role is not allowed to do this.');
        $this->tab = in_array($this->tab, self::TABS, true) ? $this->tab : 'overview';
    }

    public function updatedTab(): void
    {
        $this->tab = in_array($this->tab, self::TABS, true) ? $this->tab : 'overview';
        $this->q = '';
        $this->status = '';
        $this->f = [];
        $this->hide = [];
        $this->sort = '';
        $this->dir = 'desc';
        $this->resetPage();
    }

    protected function sortable(): array
    {
        return ['created_at', 'event'];
    }

    public function key(): void
    {
        $this->need('system', 'E');
        $this->form = ['name' => '', 'can_write' => false, 'expires_on' => ''];
        $this->newKey = null;
        $this->open('key');
    }

    public function saveKey(IntegrationService $service): void
    {
        $this->attempt(function () use ($service) {
            [, $plain] = $service->createKey($this->me(), $this->form);
            $this->newKey = $plain;
            $this->modal = 'shown';
        });
    }

    public function revokeKey(IntegrationService $service, int $id): void
    {
        $this->attempt(fn () => $service->revokeKey($this->me(), ApiKey::findOrFail($id)), 'The key is revoked. Calls with it are refused from now on.');
    }

    public function close(): void
    {
        $this->newKey = null;
        $this->modal = null;
    }

    public function hook(?int $id = null): void
    {
        $this->need('system', 'E');
        $hook = $id ? Webhook::findOrFail($id) : null;
        $this->editId = $hook?->id;
        $this->form = ['name' => $hook?->name ?? '', 'url' => $hook?->url ?? '', 'events' => $hook?->events ?? array_keys(Webhook::EVENTS)];
        $this->open('hook');
    }

    public function saveHook(IntegrationService $service): void
    {
        if ($this->attempt(fn () => $service->saveWebhook($this->me(), $this->form, $this->editId ? Webhook::findOrFail($this->editId) : null), 'Receiver saved.')) {
            $this->close();
        }
    }

    public function toggleHook(IntegrationService $service, int $id): void
    {
        $this->attempt(function () use ($service, $id) {
            $hook = $service->toggleWebhook($this->me(), Webhook::findOrFail($id));
            $this->toast($hook->is_active ? "{$hook->name} is switched on." : "{$hook->name} is switched off. Nothing is sent to it.");
        });
    }

    public function removeHook(IntegrationService $service, int $id): void
    {
        $this->attempt(fn () => $service->deleteWebhook($this->me(), Webhook::findOrFail($id)), 'Receiver deleted.');
    }

    public function testHook(IntegrationService $service, int $id): void
    {
        $this->need('system', 'E');
        $hook = Webhook::findOrFail($id);
        $log = IntegrationLog::create(['direction' => 'out', 'channel' => 'webhook', 'event' => 'test.ping', 'reference' => 'TEST', 'webhook_id' => $hook->id, 'next_try_at' => now(),
            'payload' => json_encode(['event' => 'test.ping', 'sent_at' => now()->toIso8601String(), 'reference' => 'TEST', 'data' => ['message' => 'This is a test message from 48Source.']])]);
        $ok = $service->deliver($log->load('webhook'));
        $this->toast($ok ? 'The receiver answered. The test message was delivered.' : 'The test message was not delivered: '.$log->fresh()->message, $ok ? 'check' : 'alert');
    }

    public function sendNow(IntegrationService $service): void
    {
        $this->need('system', 'E');
        $r = $service->flush();
        $this->toast($r['sent'] + $r['failed'] === 0 ? 'Nothing is waiting to be sent.' : "{$r['sent']} delivered, {$r['failed']} not delivered.");
    }

    public function show(int $id): void
    {
        $this->logId = IntegrationLog::findOrFail($id)->id;
        $this->open('log');
    }

    public function retry(IntegrationService $service): void
    {
        $this->attempt(function () use ($service) {
            $log = $service->retry($this->me(), IntegrationLog::findOrFail((int) $this->logId));
            $this->toast($log->status === 'ok' ? 'Delivered.' : 'Still not delivered: '.$log->message, $log->status === 'ok' ? 'check' : 'alert');
        });
    }

    private function logQuery()
    {
        $like = "%{$this->q}%";

        return IntegrationLog::query()->with('webhook:id,name', 'apiKey:id,name')
            ->when($this->q !== '', fn ($q) => $q->where(fn ($w) => $w->where('event', 'like', $like)->orWhere('reference', 'like', $like)->orWhere('message', 'like', $like)))
            ->when(isset(IntegrationLog::STATUSES[$this->status]), fn ($q) => $q->where('status', $this->status))
            ->when($this->facet('dir', ['out', 'in']), fn ($q, $v) => $q->whereIn('direction', $v))
            ->orderBy($this->sortCol('created_at'), $this->sort === '' ? 'desc' : $this->sortDir())->orderByDesc('id');
    }

    protected function exportData(): array
    {
        return ['integration-log', ['Time', 'Direction', 'Event', 'Record', 'Status', 'HTTP', 'Attempts', 'System', 'Message'],
            $this->logQuery()->limit(5000)->get()->map(fn (IntegrationLog $l) => [$l->created_at->format('Y-m-d H:i:s'), $l->direction === 'out' ? 'Sent' : 'Received', $l->event, $l->reference, IntegrationLog::STATUSES[$l->status], $l->http_status, $l->attempts, $l->webhook?->name ?? $l->apiKey?->name, $l->message])];
    }

    public function render()
    {
        $keys = ApiKey::with('creator:id,name')->orderByDesc('id')->get();
        $hooks = Webhook::orderBy('name')->get();
        $waiting = IntegrationLog::where('status', 'pending')->count();
        $failed = IntegrationLog::where('status', 'failed')->where('created_at', '>=', now()->subDay())->count();

        return view('livewire.integrations', [
            'keys' => $keys, 'hooks' => $hooks, 'canEdit' => $this->me()->allowed('system', 'E'),
            'rows' => $this->tab === 'log' ? $this->logQuery()->paginate($this->perPage()) : null,
            'log' => $this->modal === 'log' && $this->logId ? IntegrationLog::with('webhook:id,name,url', 'apiKey:id,name')->find($this->logId) : null,
            'tabs' => ['overview' => 'Overview', 'keys' => ['API keys', $keys->filter(fn ($k) => $k->state() === 'active')->count()], 'hooks' => ['Notifications sent out', $hooks->where('is_active', true)->count()], 'log' => ['Log', IntegrationLog::count()]],
            'quick' => ['' => ['All', IntegrationLog::count()]] + collect(IntegrationLog::STATUSES)->map(fn ($l, $k) => [$l, IntegrationLog::where('status', $k)->count()])->all(),
            'base' => url('/api/v1'),
            'strip' => [
                ['l' => 'Active API keys', 'v' => $keys->filter(fn ($k) => $k->state() === 'active')->count(), 's' => 'systems that may call in'],
                ['l' => 'Calls so far', 'v' => number_format((int) $keys->sum('calls')), 's' => 'all keys together'],
                ['l' => 'Waiting to be sent', 'v' => $waiting, 's' => 'sent every minute', 'c' => $waiting ? 'warn' : ''],
                ['l' => 'Failed in the last 24 hours', 'v' => $failed, 's' => $failed ? 'open the log' : 'nothing failed', 'c' => $failed ? 'bad' : ''],
            ],
        ]);
    }
}
