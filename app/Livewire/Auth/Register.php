<?php

namespace App\Livewire\Auth;

use App\Models\Category;
use App\Models\FeatureFlag;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Audit;
use App\Support\Notifier;
use App\Models\ActivityLog;
use App\Services\UserAccounts;
use Illuminate\Support\Facades\URL;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\AccountSecurity;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.guest')]
#[Title('Register as a supplier')]
class Register extends Component
{
    public string $company = '';

    public string $name = '';

    public string $email = '';

    public string $city = '';

    public ?int $category_id = null;

    public string $password = '';

    public string $password_confirmation = '';

    /** 1 you, 2 your company, 3 your password. */
    public int $step = 1;

    private const STEPS = [
        1 => ['name' => 'required|string|min:2|max:120', 'email' => 'required|email|max:190|unique:users,email'],
        2 => ['company' => 'required|string|min:2|max:120', 'city' => 'nullable|string|max:120', 'category_id' => 'nullable|exists:categories,id'],
    ];

    private const NAMES = ['company' => 'company name', 'name' => 'your name', 'category_id' => 'category'];

    public function next(): void
    {
        $this->email = mb_strtolower(trim($this->email));
        $this->validate(self::STEPS[$this->step] ?? [], ['email.unique' => 'An account with this email already exists. Sign in, or ask for a new password.'], self::NAMES);
        $this->step = min(3, $this->step + 1);
    }

    public function back(): void
    {
        $this->resetErrorBag();
        $this->step = max(1, $this->step - 1);
    }

    public function mount(): void
    {
        abort_unless(FeatureFlag::isOn('supplier_registration'), 404);
    }

    public function register()
    {
        $this->email = mb_strtolower(trim($this->email));
        try {
            $data = $this->validate(self::STEPS[1] + self::STEPS[2] + ['password' => array_merge(['confirmed'], AccountSecurity::passwordRules(null, [$this->name, $this->email, $this->company]))],
                ['email.unique' => 'An account with this email already exists. Sign in, or ask for a new password.'], self::NAMES);
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Show the part of the form that holds the first mistake.
            $keys = array_keys($e->errors());
            $this->step = array_intersect($keys, array_keys(self::STEPS[1])) ? 1 : (array_intersect($keys, array_keys(self::STEPS[2])) ? 2 : 3);
            throw $e;
        }

        $user = DB::transaction(function () use ($data) {
            $supplier = Supplier::create(['name' => trim($data['company']), 'category_id' => $data['category_id'] ?? null, 'city' => $data['city'] ?: null, 'contact_name' => trim($data['name']), 'email' => $data['email'], 'status' => 'pending']);

            // With approval on, the account waits for an administrator before it can sign in.
            $user = User::create(['name' => trim($data['name']), 'email' => $data['email'], 'password' => $data['password'], 'role' => 'supplier', 'supplier_id' => $supplier->id, 'status' => UserAccounts::approvalOn() ? 'pending' : 'active', 'self_registered' => true]);
            AccountSecurity::setPassword($user, $data['password']);

            return $user;
        });
        event(new Registered($user));
        if ($user->status === 'pending') {
            ActivityLog::create(['user_id' => $user->id, 'actor_name' => $user->name, 'area' => 'Supplier', 'action' => 'Registered as a supplier', 'subject_type' => 'user', 'subject_id' => $user->id, 'subject_label' => $user->name, 'supplier_id' => $user->supplier_id]);
            Notifier::admins("{$user->name} of {$user->supplier->name} registered and waits for approval.", route('suppliers.users', ['tab' => 'approval'], false), 'Users');

            return redirect()->to(URL::signedRoute('registered', ['user' => $user->id]));
        }
        AccountSecurity::complete($user, false);
        Audit::log('Supplier', 'Registered as a supplier', $user->supplier, supplierId: $user->supplier_id);
        if (\App\Models\QualificationQuestion::where('is_active', true)->exists()) {
            Notifier::send($user, 'Fill in the qualification form so that your company can be approved.', route('qualification.form'), 'Supplier');
        }
        Notifier::admins("{$user->supplier->name} registered as a supplier and is waiting for approval.", route('suppliers.index', ['status' => 'pending']), 'Supplier');

        return redirect()->route('verification.notice');
    }

    public function render()
    {
        return view('livewire.auth.register', ['categories' => Category::options(), 'approval' => UserAccounts::approvalOn()]);
    }
}
