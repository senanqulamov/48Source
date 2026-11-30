<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\Contract;
use App\Models\ContractClause;
use App\Models\ContractDocument;
use App\Models\ContractSignature;
use App\Models\ContractTemplate;
use App\Models\User;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Notifier;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * The clause library, contract templates built from clauses, and the confirmation of contract documents by both parties.
 * A confirmation records who agreed, when and to exactly which file. It is not a qualified electronic signature.
 */
class ContractTextService
{
    /** Words in double braces that are replaced when a template becomes contract text. */
    public const PLACEHOLDERS = ['{{number}}' => 'Contract number', '{{title}}' => 'Contract title', '{{supplier}}' => 'Supplier name', '{{buyer}}' => 'Owner of the contract', '{{start}}' => 'Start date', '{{end}}' => 'End date', '{{ceiling}}' => 'Value ceiling', '{{payment_terms}}' => 'Payment terms', '{{currency}}' => 'Currency'];

    private function editor(User $user): void
    {
        if (! $user->isSourcing() || ! $user->allowed('contracts', 'E')) {
            throw new BusinessRule('Your role cannot change contract texts.');
        }
    }

    public function saveClause(User $user, array $data, ?ContractClause $clause = null): ContractClause
    {
        $this->editor($user);
        $title = trim((string) ($data['title'] ?? ''));
        $body = trim((string) ($data['body'] ?? ''));
        if (mb_strlen($title) < 3 || mb_strlen($title) > 160) {
            throw new BusinessRule('Give the clause a title of 3 to 160 characters.');
        }
        if (mb_strlen($body) < 10 || mb_strlen($body) > 10000) {
            throw new BusinessRule('Write the text of the clause, 10 to 10,000 characters.');
        }
        $fields = ['title' => $title, 'body' => $body, 'category' => mb_substr(trim((string) ($data['category'] ?? '')) ?: 'General', 0, 60)];
        $clause ? $clause->update($fields) : $clause = ContractClause::create($fields);
        Audit::log('Contract', "Saved clause \"{$title}\"", null, $title);

        return $clause->fresh();
    }

    public function toggleClause(User $user, ContractClause $clause): ContractClause
    {
        $this->editor($user);
        $clause->update(['is_active' => ! $clause->is_active]);

        return $clause;
    }

    public function deleteClause(User $user, ContractClause $clause): void
    {
        $this->editor($user);
        if (ContractTemplate::get()->contains(fn (ContractTemplate $t) => in_array($clause->id, (array) $t->clause_ids, true))) {
            throw new BusinessRule('This clause is used in a template. Take it out of the template first, or switch it off.');
        }
        $clause->delete();
    }

    /** @param array{name?:string,description?:string,clause_ids?:array<int,int|string>} $data clause ids in the order they appear */
    public function saveTemplate(User $user, array $data, ?ContractTemplate $template = null): ContractTemplate
    {
        $this->editor($user);
        $name = trim((string) ($data['name'] ?? ''));
        if (mb_strlen($name) < 3 || mb_strlen($name) > 160) {
            throw new BusinessRule('Name the template in 3 to 160 characters.');
        }
        $ids = array_values(array_unique(array_map('intval', (array) ($data['clause_ids'] ?? []))));
        $ids = array_values(array_filter($ids, fn ($id) => ContractClause::whereKey($id)->exists()));
        if (! $ids) {
            throw new BusinessRule('Choose at least one clause for the template.');
        }
        $fields = ['name' => $name, 'description' => mb_substr(trim((string) ($data['description'] ?? '')), 0, 300) ?: null, 'clause_ids' => $ids];
        $template ? $template->update($fields) : $template = ContractTemplate::create($fields);
        Audit::log('Contract', "Saved contract template \"{$name}\"", null, $name);

        return $template->fresh();
    }

    public function deleteTemplate(User $user, ContractTemplate $template): void
    {
        $this->editor($user);
        $template->delete();
    }

    /** A starting set: eight usual clauses and one supply template. Clauses that already exist by title are left alone. */
    public function addUsual(User $user): int
    {
        $this->editor($user);
        $usual = [
            ['General', 'Subject of the contract', 'The supplier {{supplier}} delivers the goods and services of the price list of contract {{number}} "{{title}}" on the orders of the buyer, and the buyer accepts and pays for them.'],
            ['General', 'Term', 'The contract is in force from {{start}} to {{end}}. Orders placed before the end date are completed on the terms of this contract.'],
            ['Payment', 'Prices and value', 'Prices are fixed in the price list in {{currency}} and do not change without a written amendment. The total value of orders under the contract does not exceed {{ceiling}}.'],
            ['Payment', 'Payment', 'The buyer pays each correct invoice on these terms: {{payment_terms}}. An invoice is correct when it matches the order and the goods or services accepted.'],
            ['Delivery', 'Delivery and acceptance', 'The supplier delivers to the address and by the date named in each order. Goods are accepted by a goods receipt and services by an acceptance act. Quantities that are rejected are replaced or credited.'],
            ['Quality and warranty', 'Quality and warranty', 'The goods are new, match the specification of the order and carry a warranty of twelve months from acceptance. Defects found in that time are repaired or replaced at the cost of the supplier.'],
            ['Termination', 'Termination', 'Either side may end the contract with thirty days of written notice. The buyer may end it at once when the supplier repeatedly delivers late or below the agreed quality.'],
            ['Disputes', 'Disputes', 'The sides first try to settle a dispute by talks. A dispute that is not settled within thirty days goes to the competent court at the place of the buyer.'],
        ];
        $ids = [];
        $made = 0;
        foreach ($usual as [$category, $title, $body]) {
            $clause = ContractClause::where('title', $title)->first();
            if (! $clause) {
                $clause = ContractClause::create(['category' => $category, 'title' => $title, 'body' => $body]);
                $made++;
            }
            $ids[] = $clause->id;
        }
        if (! ContractTemplate::where('name', 'Supply agreement')->exists()) {
            ContractTemplate::create(['name' => 'Supply agreement', 'description' => 'Goods and services from a price list, with a value ceiling.', 'clause_ids' => $ids]);
        }
        Audit::log('Contract', "Added {$made} usual clause(s)", null, 'Clause library');

        return $made;
    }

    /** The text a template gives for a contract: its clauses in order, numbered, with the placeholders filled in. */
    public function compose(Contract $contract, ContractTemplate $template): string
    {
        $contract->loadMissing('supplier', 'owner');
        $values = ['{{number}}' => $contract->number, '{{title}}' => $contract->title, '{{supplier}}' => $contract->supplier->name, '{{buyer}}' => $contract->owner->name, '{{start}}' => $contract->starts_on->format('j M Y'), '{{end}}' => $contract->ends_on->format('j M Y'),
            '{{ceiling}}' => $contract->ceiling_cents === null ? 'no ceiling' : Money::format($contract->ceiling_cents, $contract->currency), '{{payment_terms}}' => (string) ($contract->payment_terms ?: 'as agreed'), '{{currency}}' => $contract->currency];
        $clauses = ContractClause::whereIn('id', (array) $template->clause_ids)->where('is_active', true)->get()->keyBy('id');
        $parts = [];
        foreach ((array) $template->clause_ids as $id) {
            if (isset($clauses[$id])) {
                $parts[] = (count($parts) + 1).'. '.$clauses[$id]->title."\n".strtr($clauses[$id]->body, $values);
            }
        }

        return implode("\n\n", $parts);
    }

    /** Put the template's text into the terms of a draft contract. */
    public function applyTemplate(Contract $contract, User $user, ContractTemplate $template): Contract
    {
        $this->editor($user);
        if ($contract->status !== 'draft') {
            throw new BusinessRule('The text can be replaced only while the contract is a draft. Use an amendment afterwards.');
        }
        if (! $template->is_active) {
            throw new BusinessRule('This template is switched off.');
        }
        $text = $this->compose($contract, $template);
        if ($text === '') {
            throw new BusinessRule('The template has no active clauses.');
        }
        $contract->update(['terms' => $text]);
        Audit::log('Contract', "Took the text from template \"{$template->name}\"", $contract, $contract->number, supplierId: $contract->supplier_id);

        return $contract->fresh();
    }

    /* ---------- confirmation by both parties ---------- */

    public function partyOf(ContractDocument $doc, User $user): ?string
    {
        $contract = $doc->contract;
        if ($user->role === 'supplier' && $user->supplier_id === $contract->supplier_id) {
            return 'supplier';
        }

        return $user->isSourcing() && ($user->isAdmin() || $contract->owner_id === $user->id) ? 'buyer' : null;
    }

    /** Confirm the current version of a signed copy or an annex. The password proves it is this person. */
    public function confirm(ContractDocument $doc, User $user, ?string $password, ?string $ip = null): ContractSignature
    {
        $party = $this->partyOf($doc, $user);
        if (! $party) {
            throw new BusinessRule('Only the owner of the contract and the supplier can confirm its documents.');
        }
        if (! in_array($doc->kind, ContractDocument::SHARED, true)) {
            throw new BusinessRule('Only a signed copy or an annex is confirmed. Drafts are not shared with the supplier.');
        }
        if (! $doc->is_current) {
            throw new BusinessRule('A newer version of this document exists. Confirm the current version.');
        }
        if (ContractSignature::where('contract_document_id', $doc->id)->where('party', $party)->exists()) {
            throw new BusinessRule('Your side has already confirmed this document.');
        }
        if (! $password || ! Hash::check($password, $user->password)) {
            throw new BusinessRule('The password is not correct.');
        }
        if (! Storage::disk('local')->exists($doc->path)) {
            throw new BusinessRule('The file is missing. Upload the document again.');
        }
        $sig = ContractSignature::create(['contract_document_id' => $doc->id, 'user_id' => $user->id, 'party' => $party, 'name' => $user->name, 'file_hash' => hash('sha256', Storage::disk('local')->get($doc->path)), 'ip' => $ip, 'signed_at' => now()]);
        $contract = $doc->contract;
        $text = "{$user->name} confirmed \"{$doc->title}\" on contract {$contract->number}.";
        $party === 'supplier' ? Notifier::send($contract->owner, $text, route('contracts.show', ['number' => $contract->number, 'tab' => 'documents']), 'Contract')
            : Notifier::supplier($contract->supplier_id, $text, route('contracts.show', ['number' => $contract->number, 'tab' => 'documents']), 'Contract');
        Audit::log('Contract', "Confirmed \"{$doc->title}\" version {$doc->version} for the {$party}", $contract, $contract->number, supplierId: $contract->supplier_id);

        return $sig;
    }
}
