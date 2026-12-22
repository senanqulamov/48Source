<?php

namespace App\Models;

use App\Support\Perm;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use \App\Models\Concerns\LocalTimes;

    use HasFactory, Notifiable;

    /** Database defaults, mirrored so a fresh model has them before it is reloaded. */
    protected $attributes = ['role' => 'buyer', 'status' => 'active', 'theme' => 'light', 'locale' => 'en', 'timezone' => null, 'timezone_auto' => true, 'store_id' => null, 'two_factor' => false, 'email_notices' => true];

    protected $fillable = ['name', 'email', 'password', 'role', 'role_id', 'is_owner', 'supplier_id', 'store_id', 'locale', 'timezone', 'timezone_auto', 'two_factor', 'email_notices', 'status', 'department', 'position', 'invited_by', 'invited_at', 'invite_note', 'decided_by', 'decided_at', 'decision_note', 'self_registered', 'phone', 'theme', 'email_verified_at', 'last_login_at', 'last_seen_at', 'message_prefs'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['is_owner' => 'boolean', 'timezone_auto' => 'boolean', 'two_factor' => 'boolean', 'email_notices' => 'boolean', 'email_verified_at' => 'datetime', 'last_login_at' => 'datetime', 'last_seen_at' => 'datetime', 'message_prefs' => 'array', 'password_changed_at' => 'datetime', 'locked_until' => 'datetime', 'invited_at' => 'datetime', 'decided_at' => 'datetime', 'self_registered' => 'boolean', 'password' => 'hashed'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function allowed(string $module, string $ability = 'V'): bool
    {
        return Perm::allows($this, $module, $ability);
    }

    /** The statuses of an account, with the words shown for them. */
    public const STATUSES = ['active' => 'Active', 'invited' => 'Invited', 'pending' => 'Awaiting approval', 'rejected' => 'Rejected', 'disabled' => 'Deactivated'];

    public function statusLabel(): string
    {
        return $this->isLocked() ? 'Locked' : (self::STATUSES[$this->status] ?? ucfirst((string) $this->status));
    }

    /** An active account that is closed for now after wrong passwords. */
    public function isLocked(): bool
    {
        return $this->status === 'active' && $this->locked_until !== null && $this->locked_until->isFuture();
    }

    /** The status as the lists show it: a locked account is still "active" in the database. */
    public function shownStatus(): string
    {
        return $this->isLocked() ? 'locked' : (string) $this->status;
    }

    public function employee(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(self::class, 'invited_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(self::class, 'decided_by');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** The owner of the organisation: the person who controls the application for the holding. Next to administrators, only they give admin rights. */
    public function ownsOrganisation(): bool
    {
        return (bool) ($this->getAttributes()['is_owner'] ?? false);
    }

    /** A person of the company (not a supplier, a seller or store staff). */
    public function isCompany(): bool
    {
        return in_array($this->role, ['buyer', 'admin'], true);
    }

    /** The vendor owner (super admin). A hidden account, separate from the customer's administrators. */
    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    /** Buyer-side roles that run sourcing. */
    public function isSourcing(): bool
    {
        return in_array($this->role, ['admin', 'buyer'], true);
    }

    public function roleLabel(): string
    {
        return Perm::label(Perm::keyOf($this));
    }

    public function customRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function permissionExceptions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(UserPermission::class);
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    }

    public function home(): string
    {
        return route('dashboard');
    }

    public function store(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** May this user buy in the marketplace? Stores sell, they do not buy. */
    public function canShop(): bool
    {
        return in_array($this->role, ['admin', 'buyer', 'supplier'], true) && $this->allowed('marketplace', 'C');
    }
}
