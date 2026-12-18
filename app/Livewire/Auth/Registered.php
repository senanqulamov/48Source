<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** After registering: what is still left before the person can sign in. Opened only through a signed link. */
#[Layout('components.layouts.guest')]
#[Title('Almost there')]
class Registered extends Component
{
    public int $userId;

    public function mount(int $user): void
    {
        $this->userId = User::where('self_registered', true)->findOrFail($user)->id;
    }

    public function render()
    {
        return view('livewire.auth.registered', ['u' => User::findOrFail($this->userId)]);
    }
}
