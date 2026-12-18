<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\Approval;
use App\Models\ApprovalDelegation;
use App\Models\ApprovalRule;
use App\Models\Contract;
use App\Models\ContractAmendment;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Notifier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Approval steps on purchase orders, contracts and invoices.
 * Rules say which document, from which amount, needs which role. Without a matching rule nothing changes:
 * the order is issued, the contract activated and the invoice approved as before.
 */
class ApprovalService
{
    /** Permission module per document: an approver needs "Approve" on it (administrators always have it). */
    public const MODULES = ['purchase_order' => 'orders', 'contract' => 'contracts', 'invoice' => 'invoices', 'contract_amendment' => 'contracts'];

    /** What happens once approved, said to the requester. */
    private const THEN = ['purchase_order' => 'It can now be issued to the supplier.', 'contract' => 'It can now be activated.', 'invoice' => 'It is approved for payment.', 'contract_amendment' => 'It can now be put in force.'];

    private function type(Model $doc): string
    {
        $type = $doc->getMorphClass();
        if (! isset(self::MODULES[$type])) {
            throw new InvalidArgumentException('This document has no approval steps.');
        }

        return $type;
    }

    /** The amount the rules look at: net order value, contract ceiling, net invoice value. */
    public function amount(Model $doc): int
    {
        return (int) match (true) {
            $doc instanceof ContractAmendment => array_key_exists('ceiling_cents', $doc->changes ?? []) ? ($doc->changes['ceiling_cents'] ?? 0) : (Contract::whereKey($doc->contract_id)->value('ceiling_cents') ?? 0),
            $doc instanceof Contract => $doc->ceiling_cents ?? 0,
            default => $doc->total_cents,
        };
    }

    private function ownerId(Model $doc): ?int
    {
        return match (true) {
            $doc instanceof PurchaseOrder => $doc->buyer_id,
            $doc instanceof Contract => $doc->owner_id,
            $doc instanceof ContractAmendment => Contract::whereKey($doc->contract_id)->value('owner_id'),
            $doc instanceof Invoice => PurchaseOrder::whereKey($doc->purchase_order_id)->value('buyer_id'),
            default => null,
        };
    }

    /** True while the document is at the point where approval is asked. */
    private function atGate(Model $doc): bool
    {
        return match (true) {
            $doc instanceof Invoice => in_array($doc->status, ['matched', 'disputed'], true),
            default => $doc->status === 'draft',
        };
    }

    /** The rules this document has to pass, lowest amount first. @return Collection<int, ApprovalRule> */
    public function rulesFor(Model $doc): Collection
    {
        $mismatch = $doc instanceof Invoice && $doc->status === 'disputed';

        return ApprovalRule::where('document', $this->type($doc))->where('is_active', true)->where('min_cents', '<=', $this->amount($doc))
            ->when(! $mismatch, fn ($q) => $q->where('only_mismatch', false))->orderBy('min_cents')->orderBy('id')->get();
    }

    public function needed(Model $doc): bool
    {
        return $this->rulesFor($doc)->isNotEmpty();
    }

    /** Steps of the latest round. @return Collection<int, Approval> */
    public function steps(Model $doc): Collection
    {
        $type = $this->type($doc);
        $round = Approval::where('subject_type', $type)->where('subject_id', $doc->id)->max('round');

        return $round ? Approval::where('subject_type', $type)->where('subject_id', $doc->id)->where('round', $round)->with('approver:id,name', 'requester:id,name')->orderBy('step')->get() : collect();
    }

    /**
     * none: never sent. pending: steps are open. approved: every step approved for the amount the document has now.
     * rejected: a step refused it. changed: approved, but the amount changed afterwards.
     */
    public function status(Model $doc): string
    {
        $steps = $this->steps($doc);
        if ($steps->isEmpty()) {
            return 'none';
        }
        if ($steps->contains('status', 'rejected')) {
            return 'rejected';
        }
        if ($steps->contains(fn (Approval $s) => in_array($s->status, ['pending', 'waiting'], true))) {
            return 'pending';
        }

        return $steps->first()->amount_cents === $this->amount($doc) ? 'approved' : 'changed';
    }

    public function isCleared(Model $doc): bool
    {
        return ! $this->needed($doc) || $this->status($doc) === 'approved';
    }

    /** Stop an action that needs approval first. */
    public function assertCleared(Model $doc, string $action): void
    {
        if ($this->isCleared($doc)) {
            return;
        }
        throw new BusinessRule(match ($this->status($doc)) {
            'pending' => "It is waiting for approval and cannot be {$action} yet.",
            'rejected' => "The approval was rejected. Change it and send it for approval again before it is {$action}.",
            'changed' => "The amount changed after it was approved. Send it for approval again before it is {$action}.",
            default => "It needs approval before it is {$action}. Send it for approval first.",
        });
    }

    public function canRequest(Model $doc, User $user): bool
    {
        return $user->isSourcing() && ($user->isAdmin() || $this->ownerId($doc) === $user->id) && $user->allowed(self::MODULES[$this->type($doc)], 'E')
            && $this->atGate($doc) && $this->needed($doc) && in_array($this->status($doc), ['none', 'rejected', 'changed'], true);
    }

    public function request(Model $doc, User $user, ?string $note = null): Collection
    {
        $type = $this->type($doc);
        if (! $this->atGate($doc)) {
            throw new BusinessRule('It is too late to ask for approval of this document.');
        }
        if (! $this->needed($doc)) {
            throw new BusinessRule('No approval is needed for this document.');
        }
        if (! $this->canRequest($doc, $user)) {
            throw new BusinessRule($this->status($doc) === 'pending' ? 'It is already waiting for approval.' : ($this->status($doc) === 'approved' ? 'It is already approved.' : 'Only the owner of the document can send it for approval.'));
        }
        $note = trim((string) $note);
        if ($doc instanceof Invoice && $doc->status === 'disputed' && mb_strlen($note) < 15) {
            throw new BusinessRule('This invoice does not match. Explain why it should be paid anyway, in at least 15 characters.');
        }
        if ($doc instanceof PurchaseOrder && ($missing = app(FinanceService::class)->missingCostCenters($doc))) {
            throw new BusinessRule('Choose a cost centre before sending the order for approval. Missing on: '.implode(', ', array_slice($missing, 0, 3)).'.');
        }

        return DB::transaction(function () use ($doc, $user, $type, $note) {
            $round = (int) Approval::where('subject_type', $type)->where('subject_id', $doc->id)->max('round') + 1;
            // An amendment is filed under its contract: same number, currency and supplier.
            $head = $doc instanceof ContractAmendment ? Contract::findOrFail($doc->contract_id) : $doc;
            $common = ['subject_type' => $type, 'subject_id' => $doc->id, 'round' => $round, 'amount_cents' => $this->amount($doc), 'currency' => $head->currency, 'reference' => $head->number,
                'title' => mb_substr($this->title($doc), 0, 200), 'supplier_id' => $head->supplier_id, 'requested_by' => $user->id, 'note' => $note ?: null];
            foreach ($this->rulesFor($doc)->values() as $i => $rule) {
                Approval::create($common + ['step' => $i + 1, 'role' => $rule->role, 'label' => $rule->label, 'status' => $i === 0 ? 'pending' : 'waiting']);
            }
            $this->tellApprovers($doc);
            Audit::log('Approval', 'Sent for approval', $head, $head->number, supplierId: $head->supplier_id);
            app(MessageService::class)->mark($head, $user, 'approval_sent');

            return $this->steps($doc);
        });
    }

    private function title(Model $doc): string
    {
        return match (true) {
            $doc instanceof Contract => $doc->title,
            $doc instanceof ContractAmendment => $doc->label().': '.Contract::whereKey($doc->contract_id)->value('title'),
            $doc instanceof Invoice => 'Invoice '.$doc->supplier_ref,
            default => (string) ($doc->rfq?->title ?? $doc->number),
        };
    }

    /** People this user stands in for today. @return array<int, int> user ids */
    private function standsInFor(User $user): array
    {
        return ApprovalDelegation::current()->where('delegate_id', $user->id)->pluck('user_id')->all();
    }

    private function holds(User $user, Approval $step): bool
    {
        return $user->status === 'active' && ($user->isAdmin() || ($user->role === $step->role && $user->allowed(self::MODULES[$step->subject_type], 'A')));
    }

    /** May this user decide the step: right role, not the requester, or standing in for someone who may. */
    public function canDecide(Approval $step, User $user): bool
    {
        if ($step->status !== 'pending' || $step->requested_by === $user->id || ! $user->isSourcing()) {
            return false;
        }
        if ($this->holds($user, $step)) {
            return $this->withinLimit($user, $step);
        }
        $away = $this->standsInFor($user);

        return $away && $this->withinLimit($user, $step) && User::whereIn('id', $away)->where('id', '!=', $step->requested_by)->get()->contains(fn (User $u) => $this->holds($u, $step));
    }

    /**
     * The approval limit of the person, from the Workforce: their own, or the one of their position.
     * A document above it waits for somebody with a higher limit. Administrators, people without an
     * employee record and people without a limit are not held back, so a document never has nobody.
     */
    public function withinLimit(User $user, Approval $step): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        $limit = $user->employee?->limitCents();

        return $limit === null || (int) $step->amount_cents <= $limit;
    }

    public function decide(Approval $step, User $user, bool $approve, ?string $comment = null): Approval
    {
        if ($step->status !== 'pending') {
            throw new BusinessRule('This step was already decided.');
        }
        if ($step->requested_by === $user->id) {
            throw new BusinessRule('You cannot approve what you sent for approval yourself. Another approver has to decide.');
        }
        if (! $this->canDecide($step, $user)) {
            throw new BusinessRule('This step is waiting for another approver.');
        }
        $comment = trim((string) $comment);
        if (! $approve && mb_strlen($comment) < 5) {
            throw new BusinessRule('Say why it is rejected, in at least 5 characters.');
        }
        $doc = $step->subject;
        if (! $doc || ! $this->atGate($doc)) {
            throw new BusinessRule('The document has moved on and can no longer be decided.');
        }

        return DB::transaction(function () use ($step, $user, $approve, $comment, $doc) {
            $step->update(['status' => $approve ? 'approved' : 'rejected', 'approver_id' => $user->id, 'comment' => mb_substr($comment, 0, 500) ?: null, 'decided_at' => now()]);
            $requester = User::find($step->requested_by);
            $what = "{$step->documentLabel()} {$step->reference}";
            $next = $approve ? Approval::where('subject_type', $step->subject_type)->where('subject_id', $step->subject_id)->where('round', $step->round)->where('status', 'waiting')->orderBy('step')->first() : null;
            if (! $approve) {
                Approval::where('subject_type', $step->subject_type)->where('subject_id', $step->subject_id)->where('round', $step->round)->where('status', 'waiting')->delete();
                if ($requester) {
                    Notifier::send($requester, "{$what} was not approved: {$comment}", $step->url(), 'Approval');
                }
            } elseif ($next) {
                $next->update(['status' => 'pending']);
                $this->tellApprovers($doc);
            } else {
                if ($doc instanceof Invoice) {
                    // The last approval releases the invoice for payment.
                    $doc->update(['status' => 'approved', 'decided_by' => $user->id, 'decided_at' => now(), 'decision_note' => $step->note ?: ($comment ?: null)]);
                    Notifier::supplier($doc->supplier_id, "Invoice {$doc->supplier_ref} is approved for payment.", route('invoices.show', $doc), 'Invoice');
                    app(IntegrationService::class)->emit('invoice.approved', IntegrationService::invoice($doc->fresh()), $doc->number);
                }
                if ($requester) {
                    Notifier::send($requester, "{$what} is approved. ".self::THEN[$step->subject_type], $step->url(), 'Approval');
                }
            }
            Audit::log('Approval', ($approve ? 'Approved' : 'Rejected')." step {$step->step}: {$step->label}", $doc instanceof ContractAmendment ? $doc->contract : $doc, $step->reference, supplierId: $step->supplier_id);
            app(MessageService::class)->mark($doc instanceof ContractAmendment ? $doc->contract : $doc, $user, $approve ? 'approved' : 'rejected');

            return $step->fresh();
        });
    }

    /** Everyone who may decide a step right now. @return Collection<int, User> */
    public function approvers(Approval $step): Collection
    {
        return User::whereIn('role', ['admin', 'buyer'])->where('status', 'active')->get()->filter(fn (User $u) => $this->canDecide($step, $u))->values();
    }

    private function tellApprovers(Model $doc): void
    {
        $step = $this->steps($doc)->firstWhere('status', 'pending');
        if (! $step) {
            return;
        }
        Notifier::send($this->approvers($step), "{$step->documentLabel()} {$step->reference} (".Money::format($step->amount_cents, $step->currency).") is waiting for your approval: {$step->label}.", route('approvals.index'), 'Approval');
    }

    /** Pending steps this user may decide now. */
    /**
     * How fast approvals move: decisions of the last 90 days and what is waiting now.
     * An administrator sees everybody; a buyer sees the steps they sent or decided.
     */
    public function pace(User $user): array
    {
        $scope = fn () => Approval::query()->when(! $user->isAdmin(), fn ($q) => $q->where(fn ($w) => $w->where('requested_by', $user->id)->orWhere('approver_id', $user->id)));
        $decided = $scope()->whereIn('status', ['approved', 'rejected'])->whereNotNull('decided_at')->where('decided_at', '>=', now()->subDays(90))->with('approver:id,name')->get();
        $hours = fn ($rows) => $rows->isEmpty() ? null : (int) round($rows->avg(fn (Approval $a) => max(0, $a->created_at->diffInMinutes($a->decided_at))) / 60);
        $waiting = $scope()->where('status', 'pending')->orderBy('updated_at')->get();
        $age = fn (Approval $a) => (int) $a->updated_at->diffInHours(now());
        $limit = \App\Support\Setting::int('sla.approval_days') * 24;
        $steps = $decided->groupBy('label')->map(fn ($g, $label) => ['label' => $label, 'decided' => $g->count(), 'rejected' => $g->where('status', 'rejected')->count(), 'hours' => $hours($g), 'waiting' => $waiting->where('label', $label)->count()])
            ->sortByDesc('hours')->values()->all();
        foreach ($waiting->groupBy('label') as $label => $g) {
            if (! collect($steps)->contains('label', $label)) {
                $steps[] = ['label' => $label, 'decided' => 0, 'rejected' => 0, 'hours' => null, 'waiting' => $g->count()];
            }
        }
        $people = $user->isAdmin() ? $decided->whereNotNull('approver_id')->groupBy('approver_id')->map(fn ($g) => ['name' => $g->first()->approver?->name ?? '-', 'decided' => $g->count(), 'hours' => $hours($g)])->sortByDesc('decided')->take(8)->values()->all() : [];
        $weeks = [];
        for ($i = 7; $i >= 0; $i--) {
            $from = now()->startOfWeek()->subWeeks($i);
            $weeks[$from->format('j M')] = $decided->filter(fn (Approval $a) => $a->decided_at->betweenIncluded($from, $from->copy()->endOfWeek()))->count();
        }

        return [
            'decided' => $decided->count(), 'hours' => $hours($decided), 'rejected' => $decided->where('status', 'rejected')->count(),
            'waiting' => $waiting->count(), 'late' => $waiting->filter(fn ($a) => $age($a) > $limit)->count(), 'limitDays' => intdiv($limit, 24),
            'buckets' => ['Under a day' => $waiting->filter(fn ($a) => $age($a) < 24)->count(), '1 to 3 days' => $waiting->filter(fn ($a) => $age($a) >= 24 && $age($a) < 72)->count(), 'Over 3 days' => $waiting->filter(fn ($a) => $age($a) >= 72)->count()],
            'steps' => $steps, 'people' => $people, 'weeks' => $weeks,
            'oldest' => $waiting->take(6)->map(fn (Approval $a) => ['reference' => $a->reference, 'label' => $a->label, 'days' => intdiv($age($a), 24), 'url' => $a->url()])->all(),
        ];
    }

    public function inbox(User $user): Builder
    {
        $q = Approval::query()->where('status', 'pending')->where(fn ($w) => $w->whereNull('requested_by')->orWhere('requested_by', '!=', $user->id));
        $people = collect([$user])->merge(User::whereIn('id', $this->standsInFor($user))->where('status', 'active')->get());
        if ($people->contains(fn (User $u) => $u->isAdmin())) {
            return $q;
        }

        return $q->where(function ($w) use ($people) {
            $w->whereRaw('1 = 0');
            foreach ($people as $u) {
                $types = array_keys(array_filter(self::MODULES, fn ($module) => $u->allowed($module, 'A')));
                if ($types) {
                    $w->orWhere(fn ($x) => $x->where('role', $u->role)->whereIn('subject_type', $types));
                }
            }
        });
    }

    /* ---------- rules and stand-ins ---------- */

    /** @param array{document?:string,min?:string,only_mismatch?:bool,role?:string,label?:string} $data */
    public function saveRule(User $user, array $data, ?ApprovalRule $rule = null): ApprovalRule
    {
        if (! $user->isAdmin() || ! $user->allowed('system', 'E')) {
            throw new BusinessRule('Only an administrator can change approval rules.');
        }
        $document = (string) ($data['document'] ?? '');
        if (! isset(ApprovalRule::DOCUMENTS[$document])) {
            throw new BusinessRule('Choose the document the rule is for.');
        }
        if (! isset(ApprovalRule::ROLES[$data['role'] ?? ''])) {
            throw new BusinessRule('Choose who approves.');
        }
        $label = trim((string) ($data['label'] ?? ''));
        if (mb_strlen($label) < 3 || mb_strlen($label) > 80) {
            throw new BusinessRule('Name the step in 3 to 80 characters, for example "Finance controller".');
        }
        try {
            $min = trim((string) ($data['min'] ?? '')) === '' ? 0 : Money::parse($data['min']);
        } catch (InvalidArgumentException) {
            $min = null;
        }
        if ($min === null || $min < 0) {
            throw new BusinessRule('The amount is not a number, or is below zero.');
        }
        $fields = ['document' => $document, 'min_cents' => $min, 'only_mismatch' => $document === 'invoice' && ! empty($data['only_mismatch']), 'role' => $data['role'], 'label' => $label];
        $rule ? $rule->update($fields) : $rule = ApprovalRule::create($fields);
        Audit::log('Approval', "Saved approval rule: {$label}", null, $label);

        return $rule->fresh();
    }

    /** The rules most companies start with. Only when there are none yet. */
    public function addUsualRules(User $user): int
    {
        if (ApprovalRule::exists()) {
            throw new BusinessRule('There are rules already. Change them one by one.');
        }
        $rules = [
            ['purchase_order', '25000', false, 'admin', 'Head of procurement'],
            ['contract', '0', false, 'admin', 'Head of procurement'],
            ['invoice', '0', true, 'admin', 'Budget owner'],
        ];
        foreach ($rules as [$document, $min, $mismatch, $role, $label]) {
            $this->saveRule($user, ['document' => $document, 'min' => $min, 'only_mismatch' => $mismatch, 'role' => $role, 'label' => $label]);
        }

        return count($rules);
    }

    public function saveDelegation(User $user, array $data): ApprovalDelegation
    {
        $from = $user->isAdmin() && ! empty($data['user_id']) ? User::find((int) $data['user_id']) : $user;
        $to = User::find((int) ($data['delegate_id'] ?? 0));
        if (! $from || ! $from->isSourcing() || ! $to || ! $to->isSourcing() || $to->status !== 'active') {
            throw new BusinessRule('Choose an active buyer or administrator as the stand-in.');
        }
        if ($from->id === $to->id) {
            throw new BusinessRule('The stand-in has to be another person.');
        }
        $start = strtotime((string) ($data['starts_on'] ?? ''));
        $end = strtotime((string) ($data['ends_on'] ?? ''));
        if (! $start || ! $end || $end < $start) {
            throw new BusinessRule('Give the first and the last day. The last day cannot be before the first.');
        }
        if ($end < strtotime('today')) {
            throw new BusinessRule('The last day is already in the past.');
        }
        $row = ApprovalDelegation::create(['user_id' => $from->id, 'delegate_id' => $to->id, 'starts_on' => date('Y-m-d', $start), 'ends_on' => date('Y-m-d', $end), 'reason' => mb_substr(trim((string) ($data['reason'] ?? '')), 0, 160) ?: null]);
        Notifier::send($to, "You stand in for {$from->name} on approvals from ".date('j M', $start).' to '.date('j M Y', $end).'.', route('approvals.index'), 'Approval');
        Audit::log('Approval', "{$to->name} stands in for {$from->name}", null, $from->name);

        return $row;
    }

    public function removeDelegation(User $user, ApprovalDelegation $row): void
    {
        if (! $user->isAdmin() && $row->user_id !== $user->id) {
            throw new BusinessRule('You can remove only your own stand-in.');
        }
        $row->delete();
    }

    /** Everything the approval box on a document page needs. */
    public function panel(Model $doc, User $user): array
    {
        $steps = $this->steps($doc);
        $needed = $this->needed($doc);
        $pending = $steps->firstWhere('status', 'pending');

        return ['show' => $user->isSourcing() && ($needed || $steps->isNotEmpty()), 'needed' => $needed, 'status' => $this->status($doc), 'steps' => $steps, 'atGate' => $this->atGate($doc),
            'canRequest' => $this->canRequest($doc, $user), 'canDecide' => $pending ? $this->canDecide($pending, $user) : false, 'pending' => $pending,
            'rules' => $needed ? $this->rulesFor($doc) : collect(), 'asksNote' => $doc instanceof Invoice && $doc->status === 'disputed'];
    }
}
