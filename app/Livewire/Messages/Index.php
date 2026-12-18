<?php

namespace App\Livewire\Messages;

use App\Services\MessageService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/** The Messages page: the whole messenger, with search in the messages and the details of a conversation. */
#[Layout('components.layouts.app')]
#[Title('Messages')]
class Index extends Chat
{
    /** The open conversation and the words looked for stay in the address of the page. */
    protected $queryString = ['c' => ['except' => null], 's' => ['except' => '']];

    public function render(MessageService $service)
    {
        return view('livewire.messages.index', $this->data($service));
    }
}
