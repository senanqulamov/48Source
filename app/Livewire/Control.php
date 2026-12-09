<?php

namespace App\Livewire;

use App\Livewire\Concerns\Page;
use App\Models\User;
use App\Support\License;
use App\Support\Lock;
use App\Support\Modules;
use App\Support\OwnerAudit;
use App\Support\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The owner control console, inside the application. Only the owner (super admin) reaches it: the route
 * 404s for everyone else and no menu shows it. Turn modules, submodules and tables on or off; see and
 * re-check the license; lock or unlock the whole application.
 */
#[Layout('components.layouts.app')]
#[Title('Control console')]
class Control extends Component
{
    use Page;

    public string $tab = 'overview';

    public string $lockReason = '';

    public string $password = '';

    public function mount(?string $tab = null): void
    {
        abort_unless($this->me()->isOwner(), 404);
        $this->tab = in_array($tab, ['overview', 'modules', 'data', 'license', 'audit', 'lock'], true) ? $tab : 'overview';
    }

    public function toggle(string $key): void
    {
        abort_unless($this->me()->isOwner() && Modules::knownKey($key), 404);
        $on = ! Modules::enabled($key);
        Modules::setState($key, $on);
        OwnerAudit::log($on ? 'Feature on' : 'Feature off', $key);
        $this->toast(($on ? 'Turned on: ' : 'Turned off: ').$key);
    }

    public function lock(): void
    {
        abort_unless($this->me()->isOwner(), 404);
        $this->validate(['lockReason' => 'required|string|max:300', 'password' => 'required|string'], [
            'lockReason.required' => 'Give a reason - it is kept in the audit log.',
            'password.required' => 'Confirm with your password.',
        ]);
        if (! Hash::check($this->password, $this->me()->password)) {
            $this->addError('password', 'That password is wrong.');

            return;
        }
        Lock::lock('owner', $this->lockReason);
        OwnerAudit::log('Application locked', $this->lockReason);
        $this->reset('lockReason', 'password');
        $this->toast('The application is locked for everyone but you.');
    }

    public function unlock(): void
    {
        abort_unless($this->me()->isOwner(), 404);
        $this->validate(['password' => 'required|string'], ['password.required' => 'Confirm with your password.']);
        if (! Hash::check($this->password, $this->me()->password)) {
            $this->addError('password', 'That password is wrong.');

            return;
        }
        Lock::unlock();
        OwnerAudit::log('Application unlocked');
        $this->reset('password');
        $this->toast('The application is open again.');
    }

    public function recheck(): void
    {
        abort_unless($this->me()->isOwner(), 404);
        License::reconcile();
        OwnerAudit::log('License re-checked', License::status()['reason'] ?? null);
        $this->toast('License re-checked.');
    }

    public function render()
    {
        $license = License::status();
        $tables = [];
        if ($this->tab === 'data') {
            foreach (Modules::REGISTRY as $mod => [$mlabel, , $subs]) {
                foreach ($subs as $sub => [$slabel, , $t]) {
                    foreach ($t as $table) {
                        $rows = 0;
                        try {
                            $rows = DB::table($table)->count();
                        } catch (\Throwable) {
                        }
                        $tables[] = ['table' => $table, 'module' => $mlabel, 'sub' => $slabel, 'rows' => $rows,
                            'on' => Modules::enabled("table.$table"), 'modOn' => Modules::enabled($mod) && Modules::enabled("$mod.$sub")];
                    }
                }
            }
        }

        return view('livewire.control', [
            'registry' => Modules::REGISTRY,
            'license' => $license,
            'locked' => Lock::isLocked(),
            'lockSource' => Lock::source(),
            'lockedAt' => Lock::lockedAt(),
            'lockReasonNow' => Lock::reason(),
            'users' => User::where('role', '!=', 'owner')->where('status', 'active')->count(),
            'modsOn' => collect(Modules::REGISTRY)->keys()->filter(fn ($m) => Modules::enabled($m))->count(),
            'audits' => $this->tab === 'audit' ? DB::table('owner_audits')->latest('created_at')->limit(50)->get() : collect(),
            'tables' => $tables,
        ]);
    }
}
