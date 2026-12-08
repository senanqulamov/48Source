<?php

namespace App\Livewire;

use App\Exceptions\BusinessRule;
use App\Livewire\Concerns\Page;
use App\Models\ActivityLog;
use App\Services\DataExchange;
use App\Support\Sheet;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;

/** Import and export in five steps: direction, list, template or columns, the run itself, the result. */
#[Layout('components.layouts.app')]
#[Title('Import / export')]
class DataTransfer extends Component
{
    use Page, WithFileUploads;

    private const CHUNK = 40;

    public int $step = 1;

    /** import or export */
    public string $mode = '';

    public string $set = '';

    public $file = null;

    public string $format = 'xlsx';

    /** The rows read from the file wait here (in the cache, under this key) until the import runs. */
    public string $token = '';

    public int $total = 0;

    public int $done = 0;

    public int $saved = 0;

    public int $skipped = 0;

    /** @var array<int, string> the first rows that were skipped, with the reason */
    public array $problems = [];

    /** @var array<int, array<string, string>> the first rows of the file, shown before the import starts */
    public array $preview = [];

    public bool $finished = false;

    public function mount(): void
    {
        $this->need('system');
    }

    public function choose(string $mode): void
    {
        if (in_array($mode, ['import', 'export'], true)) {
            $this->restart();
            $this->mode = $mode;
            $this->step = 2;
        }
    }

    public function pick(DataExchange $data, string $set): void
    {
        if ($this->mode !== '' && isset($data->sets($this->me(), $this->mode)[$set])) {
            $this->set = $set;
            $this->step = 3;
            $this->forgetRows();
            $this->reset('file', 'preview', 'total');
            if ($this->mode === 'export') {
                $this->total = $data->count($set);
            }
        }
    }

    public function back(): void
    {
        if ($this->step > 1 && $this->step < 4) {
            $this->step--;
            $this->forgetRows();
            $this->reset('file', 'preview', 'total');
        }
    }

    public function restart(): void
    {
        $this->forgetRows();
        $this->reset('step', 'mode', 'set', 'file', 'format', 'total', 'done', 'saved', 'skipped', 'problems', 'preview', 'finished');
    }

    public function template(DataExchange $data, string $format = 'xlsx')
    {
        $this->allowed($data, 'import');
        [$head, $rows] = $data->template($this->set);

        return Sheet::download($this->set.'-template', $head, $rows, $format === 'csv' ? 'csv' : 'xlsx');
    }

    /** The file is read and checked against the template; nothing is saved yet. */
    public function check(DataExchange $data): void
    {
        $this->allowed($data, 'import');
        $this->validate(['file' => 'required|file|mimes:xlsx,csv,txt|max:4096'], ['file.required' => 'Choose a file first.', 'file.mimes' => 'Upload an Excel (.xlsx) or CSV file.', 'file.max' => 'The file is larger than 4 MB.']);
        $this->attempt(function () use ($data) {
            $rows = $data->read($this->set, Excel::toArray(new \stdClass, $this->file)[0] ?? []);
            $this->forgetRows();
            $this->token = (string) Str::uuid();
            Cache::put($this->key(), $rows, now()->addMinutes(30));
            $this->total = count(array_filter($rows));
            $this->preview = array_slice(array_values(array_filter($rows)), 0, 5);
        });
        $this->reset('file');
    }

    public function start(DataExchange $data): void
    {
        $this->allowed($data, $this->mode);
        if ($this->mode === 'import' && ! Cache::has($this->key())) {
            $this->toast('Check the file first.', 'alert');

            return;
        }
        $this->reset('done', 'saved', 'skipped', 'problems', 'finished');
        $this->step = 4;
    }

    /** One part of the import. The page calls it again until every row is done, so the progress is the real one. */
    public function work(DataExchange $data): bool
    {
        $this->allowed($data, 'import');
        if ($this->step !== 4 || $this->finished) {
            return true;
        }
        $rows = Cache::get($this->key());
        if (! is_array($rows)) {
            throw new BusinessRule('The file was read more than 30 minutes ago. Upload it again.');
        }
        $offset = Cache::get($this->key().':at', 0);
        foreach (array_slice($rows, $offset, self::CHUNK, true) as $i => $row) {
            if ($row === null) {
                continue;
            }
            try {
                $why = $data->save($this->set, $row);
            } catch (BusinessRule $e) {
                $why = lcfirst($e->getMessage());
            }
            $this->done++;
            if ($why === null) {
                $this->saved++;
            } else {
                $this->skipped++;
                if (count($this->problems) < 200) {
                    $this->problems[] = 'Row '.($i + 2).': '.$why;
                }
            }
        }
        $offset += self::CHUNK;
        Cache::put($this->key().':at', $offset, now()->addMinutes(30));
        if ($offset >= count($rows)) {
            $this->finished = true;
            $data->logImport($this->set, $this->saved, $this->skipped);
            $this->forgetRows();
            $this->step = 5;
        }

        return $this->finished;
    }

    /** The export itself: the file is written and sent to the browser. */
    public function download(DataExchange $data)
    {
        $this->allowed($data, 'export');
        [$head, $rows] = $data->export($this->set);
        $this->total = $data->count($this->set);
        $data->logExport($this->set, $this->total);
        $this->finished = true;
        $this->step = 5;

        return Sheet::download($this->set, $head, $rows, $this->format === 'csv' ? 'csv' : 'xlsx');
    }

    private function allowed(DataExchange $data, string $mode): void
    {
        abort_unless($this->mode === $mode && isset($data->sets($this->me(), $mode)[$this->set]), 403);
    }

    private function key(): string
    {
        return 'impex:'.$this->me()->id.':'.$this->token;
    }

    private function forgetRows(): void
    {
        if ($this->token !== '') {
            Cache::forget($this->key());
            Cache::forget($this->key().':at');
            $this->token = '';
        }
    }

    public function render(DataExchange $data)
    {
        $set = DataExchange::SETS[$this->set] ?? null;

        return view('livewire.data-transfer', [
            'sets' => $this->mode !== '' ? $data->sets($this->me(), $this->mode) : [],
            'info' => $set,
            'columns' => $this->set !== '' && $this->mode === 'import' ? $data->columns($this->set) : [],
            'head' => $this->set !== '' && $this->mode === 'export' && $this->step === 3 ? $data->export($this->set)[0] : [],
            'seeUrl' => $set ? route($set[4], $this->mode === 'import' && $this->set === 'suppliers' ? ['status' => 'pending'] : []) : null,
            'history' => $this->step === 1 ? ActivityLog::whereIn('area', ['Import', 'Export', 'Catalog'])->where(fn ($q) => $q->where('action', 'like', 'Imported%')->orWhere('action', 'like', 'Exported%'))->latest('created_at')->limit(12)->get() : collect(),
        ]);
    }
}
