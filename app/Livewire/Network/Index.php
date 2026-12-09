<?php

namespace App\Livewire\Network;

use App\Livewire\Concerns\Page;
use App\Models\NetworkConnection;
use App\Models\NetworkEvent;
use App\Models\Supplier;
use App\Services\MessageService;
use App\Services\NetworkService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Business network')]
class Index extends Component
{
    use Page;

    public string $tab = 'partners';

    #[Url(except: '')]
    public string $status = '';

    /** Partner open in the drawer. */
    public ?int $sel = null;

    public array $msg = ['subject' => '', 'body' => ''];

    public string $note = '';

    public function mount(): void
    {
        $this->need('network');
        abort_unless($this->me()->isSourcing(), 403);
    }

    public function connect(int $supplier, string $status, NetworkService $net): void
    {
        $this->need('network', 'E');
        if ($s = Supplier::find($supplier)) {
            $net->set($s, $status, $this->me());
            $this->toast('Connection updated.');
        }
    }

    public function openPartner(int $id): void
    {
        $this->sel = $id;
        $this->msg = ['subject' => '', 'body' => ''];
        $this->note = '';
        $this->modal = 'partner';
    }

    public function message(MessageService $messages): void
    {
        $this->need('network', 'E');
        $s = Supplier::find($this->sel);
        if ($s && $this->attempt(function () use ($messages, $s) {
            if (trim($this->msg['subject']) === '' || trim($this->msg['body']) === '') {
                throw new \App\Exceptions\BusinessRule('Add a subject and a message.');
            }
            $messages->start($this->me(), $s, trim($this->msg['subject']), trim($this->msg['body']));
            NetworkEvent::create(['supplier_id' => $s->id, 'kind' => 'message', 'direction' => 'out', 'ref' => null, 'detail' => 'Message: '.trim($this->msg['subject']), 'created_at' => now()]);
        }, 'Message sent to the partner.')) {
            $this->msg = ['subject' => '', 'body' => ''];
        }
    }

    public function addNote(): void
    {
        $this->need('network', 'E');
        $s = Supplier::find($this->sel);
        if ($s && trim($this->note) !== '') {
            NetworkEvent::create(['supplier_id' => $s->id, 'kind' => 'message', 'direction' => 'out', 'ref' => null, 'detail' => 'Note: '.trim($this->note), 'created_at' => now()]);
            $this->note = '';
            $this->toast('Note added.');
        }
    }

    /** The onboarding checklist for a partner, computed from what is already on file. */
    public static function onboarding(Supplier $s): array
    {
        return [
            ['Profile complete', (bool) ($s->contact_name && $s->email)],
            ['Documents on file', $s->documents()->count() > 0],
            ['Qualified', \App\Models\SupplierQualification::where('supplier_id', $s->id)->where('status', 'approved')->exists()],
            ['Active contract', $s->contracts()->where('status', 'active')->exists()],
        ];
    }

    public function render(NetworkService $net)
    {
        $directory = $net->directory();
        if ($this->status) {
            $directory = $directory->where('status', $this->status)->values();
        }
        $stats = $net->stats();
        $strip = [
            ['l' => 'Connected', 'v' => $stats['connected'], 's' => 'active trading partners'],
            ['l' => 'Invited', 'v' => $stats['invited'], 's' => 'awaiting the supplier', 'c' => $stats['invited'] ? 'warn' : ''],
            ['l' => 'Off network', 'v' => $stats['offNetwork'], 's' => 'suppliers not yet connected'],
            ['l' => 'Documents, 30 days', 'v' => $stats['docs30'], 's' => 'orders and invoices exchanged'],
        ];

        $drawer = null;
        if ($this->modal === 'partner' && $this->sel && $s = Supplier::find($this->sel)) {
            $conn = NetworkConnection::where('supplier_id', $s->id)->first();
            $drawer = [
                'supplier' => $s, 'status' => $conn?->status ?? 'none',
                'onboarding' => self::onboarding($s),
                'feed' => $net->feed($s->id, 20),
                'events' => NetworkEvent::where('supplier_id', $s->id)->latest('id')->limit(10)->get(),
            ];
        }

        // Onboarding tab: connected partners and how far along they are.
        $onboarding = collect();
        if ($this->tab === 'onboarding') {
            $onboarding = $directory->where('status', 'connected')->map(function ($row) {
                $steps = self::onboarding($row['supplier']);
                $done = collect($steps)->where(1, true)->count();

                return ['supplier' => $row['supplier'], 'steps' => $steps, 'done' => $done, 'total' => count($steps), 'pct' => (int) round($done * 100 / count($steps))];
            })->values();
        }

        return view('livewire.network.index', [
            'strip' => $strip, 'directory' => $directory, 'feed' => $net->feed(null, 40), 'stats' => $stats, 'drawer' => $drawer, 'onboarding' => $onboarding,
            'quick' => ['' => ['All', $stats['total']], 'connected' => ['Connected', $stats['connected']], 'invited' => ['Invited', $stats['invited']], 'none' => ['Off network', $stats['offNetwork']], 'suspended' => ['Suspended', $stats['suspended']]],
        ]);
    }
}
