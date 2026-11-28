<?php

namespace App\Livewire;

use App\Support\Handbook as Book;
use App\Support\Perm;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The handbook: how every process and page works, for the reader's own role.
 * The whole text is rendered once; moving between sections and searching happen in the browser.
 */
#[Layout('components.layouts.app')]
#[Title('Handbook')]
class Handbook extends Component
{
    /** An administrator may read the handbook of another role. */
    #[Url(except: '')]
    public string $role = '';

    public function mount(): void
    {
        $me = auth()->user();
        if (! $me->isAdmin() || ! isset(Perm::ROLES[$this->role]) || $this->role === $me->role) {
            $this->role = '';
        }
    }

    public function render()
    {
        $me = auth()->user();

        return view('livewire.handbook', ['b' => Book::for($me, $this->role ?: null), 'admin' => $me->isAdmin(), 'roles' => Book::roles(), 'me' => $me]);
    }
}
