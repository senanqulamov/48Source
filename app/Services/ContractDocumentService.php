<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\Contract;
use App\Models\ContractAmendment;
use App\Models\ContractDocument;
use App\Models\ContractItem;
use App\Models\User;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Notifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/** Files on a contract, kept in versions, and amendments that change the contract while keeping what it said before. */
class ContractDocumentService
{
    public const TYPES = 'pdf,doc,docx,jpg,jpeg,png';

    private function editor(Contract $contract, User $user): void
    {
        if (! $user->isSourcing() || ! $user->allowed('contracts', 'E')) {
            throw new BusinessRule('Your role cannot change this contract.');
        }
    }

    public function canSee(ContractDocument $doc, User $user): bool
    {
        return Contract::visibleTo($user)->whereKey($doc->contract_id)->exists() && ($user->isSourcing() || in_array($doc->kind, ContractDocument::SHARED, true));
    }

    /** Add a file. With $replaces it becomes the next version of that document. */
    public function upload(Contract $contract, User $user, ?UploadedFile $file, array $data, ?ContractDocument $replaces = null): ContractDocument
    {
        $this->editor($contract, $user);
        if (! $file) {
            throw new BusinessRule('Choose the file to upload.');
        }
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, explode(',', self::TYPES), true) || $file->getSize() > config('procurement.document_max_kb') * 1024) {
            throw new BusinessRule('Upload a PDF, Word, JPG or PNG file of up to '.intdiv((int) config('procurement.document_max_kb'), 1024).' MB.');
        }
        if ($replaces && $replaces->contract_id !== $contract->id) {
            throw new BusinessRule('That document belongs to another contract.');
        }
        $kind = (string) ($data['kind'] ?? $replaces?->kind ?? 'draft');
        if (! isset(ContractDocument::KINDS[$kind])) {
            throw new BusinessRule('Choose what kind of document it is.');
        }
        $title = trim((string) ($data['title'] ?? '')) ?: ($replaces?->title ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        if (mb_strlen($title) < 2 || mb_strlen($title) > 160) {
            throw new BusinessRule('Give the document a title of 2 to 160 characters.');
        }

        return DB::transaction(function () use ($contract, $user, $file, $data, $replaces, $kind, $title) {
            $group = $replaces ? ($replaces->group_id ?? $replaces->id) : null;
            $version = $group ? (int) ContractDocument::where('contract_id', $contract->id)->where(fn ($q) => $q->where('group_id', $group)->orWhere('id', $group))->max('version') + 1 : 1;
            if ($group) {
                ContractDocument::where('contract_id', $contract->id)->where(fn ($q) => $q->where('group_id', $group)->orWhere('id', $group))->update(['is_current' => false]);
            }
            $doc = ContractDocument::create(['contract_id' => $contract->id, 'group_id' => $group, 'version' => $version, 'kind' => $kind, 'title' => $title, 'path' => $file->store("contracts/{$contract->id}", 'files'),
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 255), 'size' => (int) $file->getSize(), 'note' => mb_substr(trim((string) ($data['note'] ?? '')), 0, 300) ?: null, 'uploaded_by' => $user->id]);
            if (! $group) {
                $doc->update(['group_id' => $doc->id]);
            }
            if (in_array($kind, ContractDocument::SHARED, true) && $contract->status !== 'draft') {
                Notifier::supplier($contract->supplier_id, "A document was added to contract {$contract->number}: {$title}.", route('contracts.show', ['number' => $contract->number, 'tab' => 'documents']), 'Contract');
            }
            Audit::log('Contract', "Uploaded \"{$title}\" version {$version}", $contract, $contract->number, supplierId: $contract->supplier_id);

            return $doc->fresh();
        });
    }

    /** Remove one version. The version before it becomes the current one again. */
    public function remove(ContractDocument $doc, User $user): void
    {
        $contract = $doc->contract;
        $this->editor($contract, $user);
        if ($doc->kind === 'signed' && $contract->status !== 'draft') {
            throw new BusinessRule('The signed copy of a contract in force is kept. Upload a new version instead.');
        }
        DB::transaction(function () use ($doc, $contract) {
            $group = $doc->group_id ?? $doc->id;
            Storage::disk('files')->delete($doc->path);
            $doc->delete();
            $last = ContractDocument::where('contract_id', $contract->id)->where('group_id', $group)->orderByDesc('version')->first();
            if ($last && ! ContractDocument::where('contract_id', $contract->id)->where('group_id', $group)->where('is_current', true)->exists()) {
                $last->update(['is_current' => true]);
            }
            Audit::log('Contract', "Removed \"{$doc->title}\" version {$doc->version}", $contract, $contract->number, supplierId: $contract->supplier_id);
        });
    }

    /* ---------- amendments ---------- */

    /** What an amendment restores: dates, ceiling and prices as they are now. */
    private function snapshot(Contract $contract): array
    {
        return ['ends_on' => $contract->ends_on->format('Y-m-d'), 'ceiling_cents' => $contract->ceiling_cents, 'payment_terms' => $contract->payment_terms,
            'prices' => $contract->items()->get()->mapWithKeys(fn (ContractItem $i) => [$i->id => $i->unit_price_cents])->all()];
    }

    /**
     * @param  array{reason?:string,ends_on?:string,ceiling?:string,no_ceiling?:bool,payment_terms?:string,prices?:array<int|string,string>}  $data
     *                                                                                                                                               Only values that differ from the contract are kept.
     */
    public function draftAmendment(Contract $contract, User $user, array $data, ?ContractAmendment $amendment = null): ContractAmendment
    {
        $this->editor($contract, $user);
        if ($contract->status !== 'active') {
            throw new BusinessRule($contract->status === 'draft' ? 'A draft contract is simply edited. Amendments are for a contract in force.' : 'This contract has ended and can no longer be amended.');
        }
        if ($amendment && ($amendment->contract_id !== $contract->id || $amendment->status !== 'draft')) {
            throw new BusinessRule('Only a draft amendment can be changed.');
        }
        $reason = trim((string) ($data['reason'] ?? ''));
        if (mb_strlen($reason) < 10) {
            throw new BusinessRule('Say why the contract is amended, in at least 10 characters.');
        }
        $changes = [];
        $end = trim((string) ($data['ends_on'] ?? ''));
        if ($end !== '' && $end !== $contract->ends_on->format('Y-m-d')) {
            if (! strtotime($end) || $end < \App\Support\UserTime::today() || $end < $contract->starts_on->format('Y-m-d')) {
                throw new BusinessRule('The new end date cannot be in the past or before the contract starts.');
            }
            $changes['ends_on'] = date('Y-m-d', strtotime($end));
        }
        if (! empty($data['no_ceiling'])) {
            if ($contract->ceiling_cents !== null) {
                $changes['ceiling_cents'] = null;
            }
        } elseif (trim((string) ($data['ceiling'] ?? '')) !== '') {
            try {
                $ceiling = Money::parse($data['ceiling']);
            } catch (InvalidArgumentException) {
                $ceiling = null;
            }
            if ($ceiling === null || $ceiling <= 0) {
                throw new BusinessRule('The new ceiling is not a valid amount above zero.');
            }
            if ($ceiling < $contract->released_cents) {
                throw new BusinessRule('The new ceiling is below what was already released: '.Money::format($contract->released_cents, $contract->currency).'.');
            }
            if ($ceiling !== $contract->ceiling_cents) {
                $changes['ceiling_cents'] = $ceiling;
            }
        }
        $terms = trim((string) ($data['payment_terms'] ?? ''));
        if ($terms !== '' && $terms !== (string) $contract->payment_terms) {
            $changes['payment_terms'] = mb_substr($terms, 0, 60);
        }
        $items = $contract->items()->get()->keyBy('id');
        foreach ((array) ($data['prices'] ?? []) as $id => $typed) {
            if (trim((string) $typed) === '' || ! isset($items[$id])) {
                continue;
            }
            try {
                $price = Money::parse($typed);
            } catch (InvalidArgumentException) {
                $price = null;
            }
            if ($price === null || $price <= 0) {
                throw new BusinessRule("The new price of \"{$items[$id]->name}\" is not a valid amount above zero.");
            }
            if ($price !== $items[$id]->unit_price_cents) {
                $changes['prices'][(int) $id] = $price;
            }
        }
        if (! $changes) {
            throw new BusinessRule('Nothing changes. Enter a new end date, ceiling, payment terms or price.');
        }
        if ($amendment) {
            $amendment->update(['reason' => mb_substr($reason, 0, 500), 'changes' => $changes]);
        } else {
            $amendment = ContractAmendment::create(['contract_id' => $contract->id, 'sequence' => (int) ContractAmendment::where('contract_id', $contract->id)->max('sequence') + 1, 'reason' => mb_substr($reason, 0, 500), 'changes' => $changes, 'created_by' => $user->id]);
            Audit::log('Contract', "Drafted {$amendment->label()}", $contract, $contract->number, supplierId: $contract->supplier_id);
        }

        return $amendment->fresh();
    }

    /** Put the amendment in force: the contract takes the new values and its version goes up by one. */
    public function applyAmendment(ContractAmendment $amendment, User $user): ContractAmendment
    {
        $contract = $amendment->contract;
        $this->editor($contract, $user);
        if ($amendment->status !== 'draft') {
            throw new BusinessRule('This amendment was already decided.');
        }
        if ($contract->status !== 'active') {
            throw new BusinessRule('Only a contract in force can be amended.');
        }
        $c = $amendment->changes;
        if (array_key_exists('ceiling_cents', $c) && $c['ceiling_cents'] !== null && $c['ceiling_cents'] < $contract->released_cents) {
            throw new BusinessRule('The new ceiling is below what was already released. Change the amendment first.');
        }
        if (isset($c['ends_on']) && $c['ends_on'] < \App\Support\UserTime::today()) {
            throw new BusinessRule('The new end date is already in the past. Change the amendment first.');
        }

        app(ApprovalService::class)->assertCleared($amendment, 'put in force');

        return DB::transaction(function () use ($amendment, $contract, $user, $c) {
            $before = $this->snapshot($contract);
            $set = ['version' => $contract->version + 1];
            foreach (['ends_on', 'payment_terms'] as $key) {
                if (isset($c[$key])) {
                    $set[$key] = $c[$key];
                }
            }
            if (array_key_exists('ceiling_cents', $c)) {
                $set['ceiling_cents'] = $c['ceiling_cents'];
            }
            $contract->update($set);
            foreach ((array) ($c['prices'] ?? []) as $id => $price) {
                ContractItem::where('contract_id', $contract->id)->whereKey($id)->update(['unit_price_cents' => (int) $price]);
            }
            $amendment->update(['status' => 'applied', 'before' => $before, 'applied_by' => $user->id, 'applied_at' => now()]);
            Notifier::supplier($contract->supplier_id, "Contract {$contract->number} was amended ({$amendment->label()}): {$amendment->reason}", route('contracts.show', ['number' => $contract->number, 'tab' => 'amendments']), 'Contract');
            Audit::log('Contract', "{$amendment->label()} is in force. The contract is now version {$set['version']}", $contract, $contract->number, supplierId: $contract->supplier_id);

            return $amendment->fresh();
        });
    }

    public function cancelAmendment(ContractAmendment $amendment, User $user): ContractAmendment
    {
        $this->editor($amendment->contract, $user);
        if ($amendment->status !== 'draft') {
            throw new BusinessRule('Only a draft amendment can be cancelled.');
        }
        $amendment->update(['status' => 'cancelled']);

        return $amendment;
    }

    /** The changes of an amendment as readable rows: [what, before, after]. @return array<int, array{0:string,1:string,2:string}> */
    public function describe(ContractAmendment $amendment, Contract $contract): array
    {
        $c = $amendment->changes ?? [];
        $was = $amendment->before ?? $this->snapshot($contract);
        $rows = [];
        if (isset($c['ends_on'])) {
            $rows[] = ['End date', date('j M Y', strtotime($was['ends_on'])), date('j M Y', strtotime($c['ends_on']))];
        }
        if (array_key_exists('ceiling_cents', $c)) {
            $rows[] = ['Ceiling', $was['ceiling_cents'] === null ? 'No ceiling' : Money::format((int) $was['ceiling_cents'], $contract->currency), $c['ceiling_cents'] === null ? 'No ceiling' : Money::format((int) $c['ceiling_cents'], $contract->currency)];
        }
        if (isset($c['payment_terms'])) {
            $rows[] = ['Payment terms', (string) ($was['payment_terms'] ?: '-'), $c['payment_terms']];
        }
        $names = $contract->items()->pluck('name', 'id');
        foreach ((array) ($c['prices'] ?? []) as $id => $price) {
            $rows[] = ['Price: '.($names[$id] ?? 'item'), isset($was['prices'][$id]) ? Money::format((int) $was['prices'][$id], $contract->currency) : '-', Money::format((int) $price, $contract->currency)];
        }

        return $rows;
    }
}
