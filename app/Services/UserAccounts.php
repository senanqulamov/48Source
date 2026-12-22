<?php

namespace App\Services;

use App\Models\Approval;
use App\Models\ApprovalDelegation;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\FeatureFlag;
use App\Models\OutboxEmail;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Models\Rfq;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Audit;
use App\Exceptions\BusinessRule;
use App\Support\Notifier;
use App\Support\Perm;
use App\Support\Translator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * The life of an account: invited, registered, approved or rejected, deactivated with a handover, reactivated,
 * and signed out of its devices. Every step is written to the activity log.
 */
final class UserAccounts
{
    /** Days an invitation link works (config auth.passwords.users.expire, in minutes). */
    public static function inviteDays(): int
    {
        return \App\Support\SecurityPolicy::int('invite_days');
    }

    public static function approvalOn(): bool
    {
        return FeatureFlag::isOn('registration_approval');
    }

    /** An invitation whose link no longer works. */
    public static function inviteExpired(User $u): bool
    {
        return $u->status === 'invited' && $u->invited_at && $u->invited_at->lt(now()->subDays(self::inviteDays()));
    }

    /**
     * Adds a person. No password is chosen for them: they set their own through the emailed link.
     *
     * @param  array{name:string,email:string,role:string,phone?:?string,locale?:?string,department?:?string,position?:?string,supplier_id?:?int,manager_id?:?int,limit?:?string,note?:?string,employee?:bool,send?:bool}  $d
     */
    public function invite(User $by, array $d): User
    {
        // Nobody is added as an administrator: the first one comes with the set-up, the others get the rights from an administrator or the owner.
        if (! in_array($d['role'], ['buyer', 'supplier', 'supplier_worker', 'seller', 'market_worker'], true)) {
            throw new BusinessRule('A person cannot be added as an administrator. Add them first, then give the admin rights on their page.');
        }
        $supplierRole = in_array($d['role'], ['supplier', 'supplier_worker'], true);
        if ($supplierRole && empty($d['supplier_id'])) {
            throw new BusinessRule('Choose the supplier company this person belongs to.');
        }
        $storeRole = in_array($d['role'], ['seller', 'market_worker'], true);

        return DB::transaction(function () use ($by, $d, $supplierRole, $storeRole) {
            $send = $d['send'] ?? true;
            $u = User::create([
                'name' => trim($d['name']), 'email' => mb_strtolower(trim($d['email'])), 'role' => $d['role'], 'role_id' => $d['role_id'] ?? null, 'password' => Str::password(40), 'status' => 'invited',
                'phone' => trim((string) ($d['phone'] ?? '')) ?: null, 'locale' => $d['locale'] ?? null ?: 'en', 'department' => trim((string) ($d['department'] ?? '')) ?: null,
                'position' => trim((string) ($d['position'] ?? '')) ?: null, 'supplier_id' => $supplierRole ? (int) $d['supplier_id'] : null, 'store_id' => $storeRole && ! empty($d['store_id']) ? (int) $d['store_id'] : null,
                'invited_by' => $by->id, 'invited_at' => $send ? now() : null, 'invite_note' => trim((string) ($d['note'] ?? '')) ?: null,
            ]);
            // Everybody who works for the organisation is in Workforce from the first day. Only the Workforce form says no: it makes the record itself.
            if (! in_array($u->role, \App\Services\WorkforceService::OUTSIDE, true) && ($d['employee'] ?? true)) {
                $manager = ! empty($d['manager_id']) ? Employee::where('user_id', (int) $d['manager_id'])->value('id') : null;
                Employee::create(['user_id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'department' => $u->department ?: 'General', 'position' => $u->position ?: null, 'manager_id' => $manager, 'approval_limit_cents' => self::cents($d['limit'] ?? null), 'join_date' => now()->toDateString(), 'status' => 'active']);
            }
            Audit::log('Users', 'Invited user as '.$u->roleLabel(), $u);
            if ($send) {
                $this->sendInvitation($u, false);
            }

            return $u;
        });
    }

    /** Admin rights are given by an administrator or by the owner of the organisation, nobody else. */
    public static function mayGiveAdmin(User $by): bool
    {
        return $by->status === 'active' && ($by->isAdmin() || $by->ownsOrganisation());
    }

    /** An owner names another owner. While nobody is the owner yet, an administrator names the first one. */
    public static function mayNameOwner(User $by): bool
    {
        return $by->status === 'active' && ($by->ownsOrganisation() || ($by->isAdmin() && ! User::where('is_owner', true)->where('status', 'active')->exists()));
    }

    /** Gives a company person the admin rights, or takes them back: the person returns to the role of their position. */
    public function setAdmin(User $by, User $u, bool $on): void
    {
        if (! self::mayGiveAdmin($by)) {
            throw new BusinessRule('Only an administrator or the owner gives admin rights.');
        }
        if ($u->id === $by->id) {
            throw new BusinessRule('You cannot change your own rights.');
        }
        if ($on) {
            if ($u->role !== 'buyer' || $u->status !== 'active') {
                throw new BusinessRule('Only an active company person can get admin rights.');
            }
            $u->forceFill(['role' => 'admin', 'role_id' => null])->save();
        } else {
            if ($u->role !== 'admin') {
                return;
            }
            if ($u->status === 'active' && User::where('role', 'admin')->where('status', 'active')->count() <= 1) {
                throw new BusinessRule('This is the last active administrator. Give admin rights to another person first.');
            }
            $roleId = Employee::where('user_id', $u->id)->join('positions', 'positions.id', '=', 'employees.position_id')->value('positions.role_id') ?: \App\Support\CompanyRoles::id('employee');
            $u->forceFill(['role' => 'buyer', 'role_id' => $roleId])->save();
        }
        \App\Support\Perm::flush();
        Audit::log('Users', $on ? 'Gave admin rights' : 'Took the admin rights back', $u);
    }

    /** Marks a company person as an owner of the organisation, or removes the mark. There is always at least one. */
    public function setOwner(User $by, User $u, bool $on): void
    {
        if (! self::mayNameOwner($by)) {
            throw new BusinessRule('Only the owner names another owner.');
        }
        if ($on && (! $u->isCompany() || $u->status !== 'active')) {
            throw new BusinessRule('The owner is an active person of the company.');
        }
        if (! $on && User::where('is_owner', true)->where('status', 'active')->count() <= 1) {
            throw new BusinessRule('The organisation needs an owner. Name another one first.');
        }
        $u->forceFill(['is_owner' => $on])->save();
        Audit::log('Users', $on ? 'Named an owner of the organisation' : 'Removed the owner mark', $u);
    }

    /** Sends (again) the link with which an invited person sets a password, with the note of the inviter. */
    public function sendInvitation(User $u, bool $log = true): void
    {
        Password::sendResetLink(['email' => $u->email]);
        $u->forceFill(['invited_at' => now()])->save();
        if ($u->invite_note) {
            $this->mail($u, 'A note with your invitation to 48Source', 'A note from the person who invited you:', null, $u->invite_note);
        }
        if ($log) {
            Audit::log('Users', 'Sent the invitation again', $u);
        }
    }

    /**
     * What an administrator should know before approving a self-registered account.
     *
     * @return array<int,array{ok:bool,title:string,text:string}>
     */
    public function checks(User $u): array
    {
        $out = [['ok' => (bool) $u->email_verified_at, 'title' => 'Email confirmed', 'text' => $u->email_verified_at ? 'The person opened the link sent to this address.' : 'The link sent to this address was not opened yet.']];
        if ($u->supplier_id) {
            $s = $u->supplier;
            $domain = Str::after($u->email, '@');
            $known = $s && ($s->status === 'active' || $s->created_at->lt($u->created_at->copy()->subMinutes(5)));
            $sameDomain = Supplier::where('id', '!=', $u->supplier_id)->where('status', 'active')->where('email', 'like', '%@'.$domain)->value('name');
            $out[] = $known
                ? ['ok' => true, 'title' => 'Company is already a supplier', 'text' => 'The company was in the supplier list before this registration.']
                : ($sameDomain
                    ? ['ok' => true, 'title' => 'Email matches a known supplier', 'text' => 'The email ending belongs to an active supplier.']
                    : ['ok' => false, 'title' => 'New company', 'text' => 'The company was created by this registration and is not approved as a supplier yet.']);
        }
        $twin = User::where('id', '!=', $u->id)->where(fn ($w) => $w->where('name', $u->name)->when($u->phone, fn ($q) => $q->orWhere('phone', $u->phone)))->value('email');
        $out[] = $twin ? ['ok' => false, 'title' => 'Possible duplicate', 'text' => 'Another account has the same name or phone.'] : ['ok' => true, 'title' => 'No duplicate', 'text' => 'No other account has this name or phone.'];

        return $out;
    }

    public function approve(User $by, User $u): void
    {
        $this->pendingOnly($u);
        $u->update(['status' => 'active', 'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => null]);
        Audit::log('Users', 'Approved the registration', $u);
        $this->mail($u, 'Your 48Source account is approved', 'Your account was approved. You can sign in now.', '/login');
    }

    public function reject(User $by, User $u, string $reason): void
    {
        $this->pendingOnly($u);
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw new BusinessRule('Say in a few words why the registration is rejected.');
        }
        $u->update(['status' => 'rejected', 'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => mb_substr($reason, 0, 500)]);
        Audit::log('Users', 'Rejected the registration: '.mb_substr($reason, 0, 120), $u);
        $this->mail($u, 'Your 48Source registration was not approved', 'Your registration was not approved.', null, $reason);
    }

    /** Asks the person for something more; the account stays in the queue. */
    public function askMore(User $by, User $u, string $question): void
    {
        $this->pendingOnly($u);
        $question = trim($question);
        if (mb_strlen($question) < 5) {
            throw new BusinessRule('Write what you need from the person.');
        }
        $u->update(['decision_note' => mb_substr($question, 0, 500)]);
        Audit::log('Users', 'Asked for more before approving: '.mb_substr($question, 0, 120), $u);
        $this->mail($u, 'A question about your 48Source registration', 'An administrator has a question before approving your account. Reply by email to the address below.', null, $question."\n\n".$by->email);
    }

    /**
     * What a person holds that someone must take over when the account is closed.
     *
     * @return array{rfqs:int,orders:int,requisitions:int,contracts:int,approvals:int,documents:int}
     */
    public function work(User $u): array
    {
        $w = [
            'rfqs' => Rfq::where('buyer_id', $u->id)->whereIn('status', ['draft', 'open', 'closed'])->count(),
            'orders' => PurchaseOrder::where('buyer_id', $u->id)->whereIn('status', ['draft', 'issued', 'acknowledged', 'in_transit'])->count(),
            'requisitions' => Requisition::where('requester_id', $u->id)->whereIn('status', ['draft', 'pending', 'approved'])->count(),
            'contracts' => Contract::where('owner_id', $u->id)->whereIn('status', ['draft', 'active'])->count(),
            'approvals' => $u->status === 'active' && ! in_array($u->role, ['supplier', 'supplier_worker', 'seller', 'market_worker'], true) ? app(ApprovalService::class)->inbox($u)->count() : 0,
        ];

        return $w + ['documents' => $w['rfqs'] + $w['orders'] + $w['requisitions'] + $w['contracts']];
    }

    /** The stand-in that is in force today or comes next. */
    public function standIn(User $u): ?ApprovalDelegation
    {
        return ApprovalDelegation::with('delegate')->where('user_id', $u->id)->whereDate('ends_on', '>=', today())->orderBy('starts_on')->first();
    }

    /** Closes an account. Open documents go to the person named; nobody keeps a session. */
    public function deactivate(User $by, User $u, ?int $heirId = null): array
    {
        if ($u->id === $by->id) {
            throw new BusinessRule('You cannot deactivate your own account.');
        }
        if ($u->role === 'admin' && $u->status === 'active' && User::where('role', 'admin')->where('status', 'active')->count() <= 1) {
            throw new BusinessRule('This is the last active administrator. Add another one first.');
        }
        $work = $this->work($u);
        $heir = $heirId ? User::where('status', 'active')->find($heirId) : null;
        if ($work['documents'] > 0 && ! $heir) {
            throw new BusinessRule('Choose who takes over the open documents of this person.');
        }
        if ($heir && ($heir->id === $u->id || in_array($heir->role, ['supplier', 'supplier_worker', 'seller', 'market_worker'], true))) {
            throw new BusinessRule('Choose an active colleague of your own organisation.');
        }

        return DB::transaction(function () use ($by, $u, $heir, $work) {
            if ($heir && $work['documents'] > 0) {
                Rfq::where('buyer_id', $u->id)->whereIn('status', ['draft', 'open', 'closed'])->update(['buyer_id' => $heir->id]);
                PurchaseOrder::where('buyer_id', $u->id)->whereIn('status', ['draft', 'issued', 'acknowledged', 'in_transit'])->update(['buyer_id' => $heir->id]);
                Requisition::where('requester_id', $u->id)->whereIn('status', ['draft', 'pending', 'approved'])->update(['requester_id' => $heir->id]);
                Contract::where('owner_id', $u->id)->whereIn('status', ['draft', 'active'])->update(['owner_id' => $heir->id]);
                Approval::whereIn('status', ['pending', 'waiting'])->where('requested_by', $u->id)->update(['requested_by' => $heir->id]);
                Notifier::send($heir, "You took over {$work['documents']} open document(s) of {$u->name}.", '/dashboard', 'Users');
            }
            $u->update(['status' => 'disabled']);
            $this->signOut($u);
            Audit::log('Users', 'Deactivated user'.($heir && $work['documents'] ? ': '.$work['documents'].' open document(s) handed to '.$heir->name : ''), $u);

            return $work;
        });
    }

    public function reactivate(User $u): void
    {
        if ($u->status !== 'disabled') {
            throw new BusinessRule('Only a deactivated account can be reactivated.');
        }
        $u->update(['status' => $u->email_verified_at ? 'active' : 'invited']);
        Audit::log('Users', 'Reactivated user', $u);
    }

    /**
     * Where a person is signed in. Known only when sessions are kept in the database.
     *
     * @return array<int,array{id:string,device:string,ip:string,seen:Carbon,current:bool}>
     */
    public function sessions(User $u): array
    {
        if (config('session.driver') !== 'database') {
            return [];
        }
        $mine = session()->getId();

        return DB::table(config('session.table', 'sessions'))->where('user_id', $u->id)->orderByDesc('last_activity')->limit(20)->get()
            ->map(fn ($s) => ['id' => (string) $s->id, 'device' => self::device((string) $s->user_agent), 'ip' => (string) ($s->ip_address ?: '-'), 'seen' => Carbon::createFromTimestamp((int) $s->last_activity), 'current' => $s->id === $mine])->all();
    }

    /** Ends one session of a person, or all of them; "remember me" stops working on every device. */
    public function signOut(User $u, ?string $sessionId = null): int
    {
        $n = 0;
        if (config('session.driver') === 'database') {
            $n = DB::table(config('session.table', 'sessions'))->where('user_id', $u->id)->when($sessionId, fn ($q) => $q->where('id', $sessionId))->delete();
        }
        if (! $sessionId) {
            $u->forceFill(['remember_token' => Str::random(60)])->save();
        }

        return $n;
    }

    /** "Chrome on Windows" from a browser's own description of itself. */
    public static function device(string $agent): string
    {
        if ($agent === '') {
            return 'Unknown device';
        }
        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge', str_contains($agent, 'OPR/') => 'Opera', str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Chrome/') => 'Chrome', str_contains($agent, 'Safari/') => 'Safari', default => 'Browser',
        };
        $system = match (true) {
            str_contains($agent, 'iPhone') => 'iPhone', str_contains($agent, 'iPad') => 'iPad', str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'Windows') => 'Windows', str_contains($agent, 'Mac OS') => 'macOS', str_contains($agent, 'Linux') => 'Linux', default => 'unknown system',
        };

        return $browser.' on '.$system;
    }

    public static function cents(?string $amount): ?int
    {
        $clean = preg_replace('~[^\d.]~', '', str_replace(',', '', (string) $amount));

        return $clean === '' || $clean === null ? null : (int) round(((float) $clean) * 100);
    }

    private function pendingOnly(User $u): void
    {
        if ($u->status !== 'pending') {
            throw new BusinessRule('This registration was already decided.');
        }
    }

    /** An email to a person who cannot sign in yet, in their language, kept in the outbox like every other. */
    private function mail(User $u, string $subject, string $body, ?string $url, string $own = ''): void
    {
        if (! FeatureFlag::isOn('email_notifications')) {
            return;
        }
        $locale = $u->locale ?: 'en';
        Notifier::deliver(OutboxEmail::create(['user_id' => $u->id, 'to' => $u->email, 'subject' => Translator::text($subject, $locale), 'body' => Translator::text($body, $locale).($own !== '' ? "\n\n".$own : ''), 'url' => $url, 'area' => 'Users']));
    }
}
