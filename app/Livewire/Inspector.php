<?php

namespace App\Livewire;

use App\Inspector\Inspector as Engine;
use App\Inspector\Probes;
use App\Livewire\Concerns\Page;
use App\Models\User;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Perm;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Inspector: what the nightly re-check of every figure, chain and permission found. Reads only. */
#[Layout('components.layouts.app')]
#[Title('Inspector')]
class Inspector extends Component
{
    use Page;

    #[Url(except: '')]
    public string $area = '';

    #[Url(except: '')]
    public string $severity = '';

    #[Url(except: false)]
    public bool $resolved = false;

    public function runNow(): void
    {
        abort_unless($this->me()->allowed('system', 'E'), 403);
        $r = app(Engine::class)->run(null, $this->me()->email);
        Audit::log('System', "Ran the Inspector: {$r['found']} findings, {$r['new']} new, {$r['resolved']} resolved");
        $this->toast(__('Inspector ran :n checks: :f findings (:new new, :res resolved).', ['n' => $r['checks'], 'f' => $r['found'], 'new' => $r['new'], 'res' => $r['resolved']]));
    }

    /** A stored value shown the way the site shows it. */
    public static function value(?string $v, string $unit): string
    {
        if ($v === null || $v === '') {
            return '-';
        }

        return match ($unit) {
            'cents' => is_numeric($v) ? Money::input((int) $v) : $v,
            'milli' => is_numeric($v) ? Money::qty((int) $v) : $v,
            'bp' => is_numeric($v) ? rtrim(rtrim(number_format((int) $v / 100, 2), '0'), '.').'%' : $v,
            default => $v,
        };
    }

    /** The page of the document a finding is about. */
    public static function link(?string $docType, ?string $ref): ?string
    {
        if (! $ref) {
            return null;
        }
        [$name, $params] = match ($docType) {
            'purchase_orders' => ['orders.show', ['number' => $ref]],
            'invoices' => ['invoices.show', ['number' => $ref]],
            'rfqs' => ['rfqs.show', ['number' => $ref]],
            'requisitions' => ['requisitions.show', ['number' => $ref]],
            'contracts' => ['contracts.show', ['number' => $ref]],
            'market_orders' => ['market.orders.show', ['number' => $ref]],
            'payment_runs' => ['payruns.index', ['open' => $ref]],
            default => [null, []],
        };

        return $name && Route::has($name) ? route($name, $params) : null;
    }

    /** For each role, how many records of each kind its first active person sees. */
    private function matrix(): array
    {
        $rows = [];
        foreach (Perm::ROLES as $role => $label) {
            $u = User::where('role', $role)->where('status', 'active')->orderBy('id')->first();
            foreach (Probes::SCOPED as $model => $module) {
                $rows[(new $model)->getTable()][$role] = $u ? (($module === null || $u->allowed($module)) ? $model::visibleTo($u)->count() : null) : null;
            }
        }

        return $rows;
    }

    public function render()
    {
        $this->need('system');
        $base = DB::table('inspector_findings')->when(! $this->resolved, fn ($q) => $q->whereNull('resolved_at'));
        $rows = (clone $base)->when($this->area !== '', fn ($q) => $q->where('area', $this->area))->when($this->severity !== '', fn ($q) => $q->where('severity', $this->severity))
            ->orderByRaw("CASE severity WHEN 'critical' THEN 0 WHEN 'serious' THEN 1 ELSE 2 END")->orderBy('key')->orderByDesc('last_seen_at')->limit(300)->get();

        return view('livewire.inspector', [
            'rows' => $rows,
            'total' => (clone $base)->count(),
            'bySeverity' => (clone $base)->selectRaw('severity, count(*) n')->groupBy('severity')->pluck('n', 'severity'),
            'byArea' => (clone $base)->selectRaw('area, count(*) n')->groupBy('area')->pluck('n', 'area'),
            'last' => DB::table('inspector_runs')->latest('id')->first(),
            'titles' => Engine::titles(),
            'matrix' => $this->matrix(),
            'canRun' => $this->me()->allowed('system', 'E'),
        ]);
    }
}
