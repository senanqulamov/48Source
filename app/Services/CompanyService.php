<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\Company;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Models\Rfq;
use App\Models\Site;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Companies and delivery sites, and choosing them on requisitions, requests and orders. */
class CompanyService
{
    private function admin(User $user): void
    {
        if (! $user->isAdmin() || ! $user->allowed('system', 'E')) {
            throw new BusinessRule('Only an administrator can change companies and sites.');
        }
    }

    private function code(string $typed, string $prefix, string $model, ?int $ignoreId): string
    {
        $code = mb_strtoupper(trim($typed));
        if ($code === '') {
            $n = $model::count();
            do {
                $code = $prefix.str_pad((string) ++$n, 2, '0', STR_PAD_LEFT);
            } while ($model::where('code', $code)->exists());
        }
        if (! preg_match('/^[A-Z0-9][A-Z0-9._-]{1,19}$/', $code)) {
            throw new BusinessRule('The code needs 2 to 20 letters, digits, dots or dashes.');
        }
        if ($model::where('code', $code)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            throw new BusinessRule("Code {$code} is already used.");
        }

        return $code;
    }

    /** @param array{code?:string,name?:string,tax_number?:string,address?:string,city?:string,currency?:string,vat_payer?:bool} $data */
    public function saveCompany(User $user, array $data, ?Company $company = null): Company
    {
        $this->admin($user);
        $company?->refresh();
        $name = trim((string) ($data['name'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 160) {
            throw new BusinessRule('Give the company its legal name, 2 to 160 characters.');
        }
        $currency = mb_strtoupper(trim((string) ($data['currency'] ?? 'USD')));
        if (! preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new BusinessRule('The currency is a three-letter code, for example AZN.');
        }
        $tax = trim((string) ($data['tax_number'] ?? ''));
        if ($tax !== '' && Company::where('tax_number', $tax)->when($company, fn ($q) => $q->whereKeyNot($company->id))->exists()) {
            throw new BusinessRule('Another company already has this tax number.');
        }
        $fields = ['code' => $this->code((string) ($data['code'] ?? $company?->code ?? ''), 'CO-', Company::class, $company?->id), 'name' => $name, 'tax_number' => $tax ?: null,
            'address' => trim((string) ($data['address'] ?? '')) ?: null, 'city' => trim((string) ($data['city'] ?? '')) ?: null, 'currency' => $currency, 'vat_payer' => (bool) ($data['vat_payer'] ?? true)];
        // Place in the structure: only what the form sends is changed, so the plain company form keeps the rest.
        if (array_key_exists('is_group', $data)) {
            $fields['is_group'] = (bool) $data['is_group'];
            if ($fields['is_group'] && Company::where('is_group', true)->when($company, fn ($q) => $q->whereKeyNot($company->id))->exists()) {
                throw new BusinessRule('There is already a holding. A structure has one top.');
            }
        }
        $group = $fields['is_group'] ?? (bool) $company?->is_group;
        if (array_key_exists('parent_id', $data) || $group) {
            $parent = $group ? null : ((int) ($data['parent_id'] ?? 0) ?: null);
            if ($parent && ! Company::whereKey($parent)->where('is_group', true)->when($company, fn ($q) => $q->whereKeyNot($company->id))->exists()) {
                throw new BusinessRule('A company can only be part of the holding.');
            }
            $fields['parent_id'] = $parent;
        }
        if (array_key_exists('head_id', $data)) {
            $head = (int) $data['head_id'] ?: null;
            if ($head && ! \App\Models\Employee::whereKey($head)->where('status', '!=', 'left')->exists()) {
                throw new BusinessRule('Choose the head from the people who work here.');
            }
            $fields['head_id'] = $head;
        }
        if ($company) {
            $company->update($fields);
        } else {
            $company = Company::create($fields + ['is_default' => ! Company::exists()]);
        }
        Audit::log('Company', "Saved company {$company->code}", null, $company->code);

        return $company->fresh();
    }

    public function makeDefault(User $user, Company $company): Company
    {
        $this->admin($user);
        if (! $company->is_active) {
            throw new BusinessRule('A company that is switched off cannot be the default.');
        }
        DB::transaction(function () use ($company) {
            Company::query()->update(['is_default' => false]);
            $company->update(['is_default' => true]);
        });

        return $company;
    }

    public function toggleCompany(User $user, Company $company): Company
    {
        $this->admin($user);
        if ($company->is_active && $company->is_default && Company::where('is_active', true)->count() > 1) {
            throw new BusinessRule('Choose another default company first.');
        }
        $company->update(['is_active' => ! $company->is_active]);

        return $company;
    }

    /** How many requisitions, requests and orders name each company or site. @return array<int, int> */
    public function usage(string $column, array $ids): array
    {
        $out = array_fill_keys($ids, 0);
        foreach ([Requisition::class, Rfq::class, PurchaseOrder::class] as $model) {
            foreach ($model::whereIn($column, $ids)->selectRaw("{$column} as k, COUNT(*) as n")->groupBy($column)->pluck('n', 'k') as $id => $n) {
                $out[$id] += (int) $n;
            }
        }

        return $out;
    }

    public function deleteCompany(User $user, Company $company): void
    {
        $this->admin($user);
        if ($this->usage('company_id', [$company->id])[$company->id] > 0) {
            throw new BusinessRule("{$company->name} is on documents. Switch it off instead of deleting it.");
        }
        if ($company->sites()->exists()) {
            throw new BusinessRule('Delete or move the sites of this company first.');
        }
        if ($company->companies()->exists() || $company->departments()->exists()) {
            throw new BusinessRule('Move the companies and the departments of this one first.');
        }
        $company->delete();
        Audit::log('Company', "Deleted company {$company->code}", null, $company->code);
    }

    /** @param array{company_id?:string|int,code?:string,name?:string,type?:string,address?:string,contact_name?:string,contact_phone?:string,receiving_hours?:string} $data */
    public function saveSite(User $user, array $data, ?Site $site = null): Site
    {
        $this->admin($user);
        $company = Company::find((int) ($data['company_id'] ?? 0));
        if (! $company) {
            throw new BusinessRule('Choose the company the site belongs to.');
        }
        $name = trim((string) ($data['name'] ?? ''));
        $address = trim((string) ($data['address'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 160) {
            throw new BusinessRule('Give the site a name of 2 to 160 characters.');
        }
        if (mb_strlen($address) < 5 || mb_strlen($address) > 255) {
            throw new BusinessRule('Give the delivery address: suppliers deliver to it.');
        }
        if (! isset(Site::TYPES[$data['type'] ?? 'office'])) {
            throw new BusinessRule('Choose the kind of site.');
        }
        $fields = ['company_id' => $company->id, 'code' => $this->code((string) ($data['code'] ?? $site?->code ?? ''), 'ST-', Site::class, $site?->id), 'name' => $name, 'type' => $data['type'] ?? 'office', 'address' => $address,
            'contact_name' => trim((string) ($data['contact_name'] ?? '')) ?: null, 'contact_phone' => trim((string) ($data['contact_phone'] ?? '')) ?: null, 'receiving_hours' => trim((string) ($data['receiving_hours'] ?? '')) ?: null,
            // The keeper receives what is delivered to this site. Only an active colleague can be one.
            'keeper_id' => ($k = (int) ($data['keeper_id'] ?? 0)) && User::whereKey($k)->where('status', 'active')->whereIn('role', ['admin', 'buyer', 'market_worker'])->exists() ? $k : null];
        $site ? $site->update($fields) : $site = Site::create($fields);
        Audit::log('Company', "Saved site {$site->code}", null, $site->code);

        return $site->fresh();
    }

    public function toggleSite(User $user, Site $site): Site
    {
        $this->admin($user);
        $site->update(['is_active' => ! $site->is_active]);

        return $site;
    }

    public function deleteSite(User $user, Site $site): void
    {
        $this->admin($user);
        if ($this->usage('site_id', [$site->id])[$site->id] > 0) {
            throw new BusinessRule("{$site->name} is on documents. Switch it off instead of deleting it.");
        }
        $site->delete();
        Audit::log('Company', "Deleted site {$site->code}", null, $site->code);
    }

    /**
     * Companies a buyer is limited to. Empty means no limit: administrators, and buyers who were not assigned to any company.
     *
     * @return array<int, int>
     */
    public function assigned(?User $user): array
    {
        if (! $user || $user->isAdmin()) {
            return [];
        }

        return \Illuminate\Support\Facades\DB::table('company_user')->where('user_id', $user->id)->pluck('company_id')->map(fn ($id) => (int) $id)->all();
    }

    /** Say which buyers work for a company. A buyer assigned to at least one company can choose only among those. */
    public function setUsers(User $admin, Company $company, array $userIds): int
    {
        $this->admin($admin);
        $ids = User::whereIn('id', array_map('intval', $userIds))->where('role', 'buyer')->pluck('id')->all();
        $company->users()->sync($ids);
        Audit::log('Company', 'Assigned '.count($ids)." buyer(s) to {$company->code}", null, $company->code);

        return count($ids);
    }

    /** Active companies with their active sites, for the selects on forms. @return Collection<int, Company> */
    public function options(?User $user = null): Collection
    {
        $mine = $this->assigned($user);

        return Company::where('is_active', true)->when($mine, fn ($q) => $q->whereIn('id', $mine))->with(['sites' => fn ($q) => $q->where('is_active', true)->orderBy('name')])->orderByDesc('is_default')->orderBy('name')->get();
    }

    /** What a new document starts with: the default company, and its site when it has only one. @return array{company_id:string,site_id:string} */
    public function defaults(?User $user = null): array
    {
        $company = $this->options($user)->first();

        return ['company_id' => (string) ($company?->id ?? ''), 'site_id' => $company && $company->sites->count() === 1 ? (string) $company->sites->first()->id : ''];
    }

    /**
     * The company and site typed on a form, checked. Both may be empty while no company is set up.
     * A value that is already on the document is kept even when it was switched off later.
     *
     * @return array{company_id:?int,site_id:?int}
     */
    public function pick(array $data, ?int $keptCompany = null, ?int $keptSite = null, ?User $user = null): array
    {
        $companyId = (int) ($data['company_id'] ?? 0) ?: null;
        $siteId = (int) ($data['site_id'] ?? 0) ?: null;
        $site = $siteId ? Site::find($siteId) : null;
        if ($siteId && (! $site || (! $site->is_active && $siteId !== $keptSite))) {
            throw new BusinessRule('Choose an active delivery site.');
        }
        $companyId ??= $site?->company_id;
        $company = $companyId ? Company::find($companyId) : null;
        if ($companyId && (! $company || (! $company->is_active && $companyId !== $keptCompany))) {
            throw new BusinessRule('Choose an active company.');
        }
        if ($site && $site->company_id !== $companyId) {
            throw new BusinessRule("{$site->name} does not belong to {$company->name}. Choose one of its sites.");
        }
        $mine = $this->assigned($user);
        if ($mine && $companyId && $companyId !== $keptCompany && ! in_array($companyId, $mine, true)) {
            throw new BusinessRule("You are not assigned to {$company->name}. Choose one of your companies.");
        }

        return ['company_id' => $companyId, 'site_id' => $siteId];
    }

    /** The buyer changes where a draft order is delivered. */
    public function setOrderSite(PurchaseOrder $po, User $user, array $data): PurchaseOrder
    {
        if (! ($user->isAdmin() || ($user->role === 'buyer' && $po->buyer_id === $user->id)) || ! $user->allowed('orders', 'E')) {
            throw new BusinessRule('Only the buyer of this order can change where it is delivered.');
        }
        if ($po->status !== 'draft') {
            throw new BusinessRule('The delivery site can be changed only while the order is a draft.');
        }
        $picked = $this->pick($data, $po->company_id, $po->site_id, $user);
        $site = $picked['site_id'] ? Site::find($picked['site_id']) : null;
        $po->update($picked + ($site ? ['delivery_location' => mb_substr($site->line(), 0, 190)] : []));
        Audit::log('Order', 'Changed company or delivery site', $po, supplierId: $po->supplier_id);

        return $po->fresh();
    }
}
