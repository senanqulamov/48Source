<?php

namespace App\Livewire\Messages;

use App\Services\MessageService;

/**
 * The Messages island at the bottom of every page and the panel it opens: the list, one conversation and writing.
 * While the panel is closed only the unread count is worked out, so a page costs one small query more.
 */
class Panel extends Chat
{
    public bool $shown = false;

    /** The newest unread message a notice was already shown for. */
    public int $told = 0;

    /** The count the other panel was last told, so that its Messages tab shows the same number. */
    public int $counted = -1;

    public function mount(): void
    {
        $this->told = (int) app(MessageService::class)->latestUnread($this->me())?->id;
    }

    public function show(bool $on): void
    {
        $this->shown = $on && MessageService::mayOpen($this->me());
        $this->reset('editing', 'editBody', 'replyTo');
        $this->modal = null;
        if ($this->shown && $this->c) {
            $this->remember($this->c);
            $this->dispatch('m-sync', force: true);
        }
    }

    /** Opens the panel on one conversation: a click on the notice of a new message. */
    public function openChat(int $id): void
    {
        $this->shown = MessageService::mayOpen($this->me());
        if ($this->shown && \App\Models\Conversation::visibleTo($this->me())->whereKey($id)->exists()) {
            $this->pick($id);
        }
    }

    public function pulse(MessageService $service): void
    {
        $latest = $service->latestUnread($this->me());
        $new = $latest && $latest->id > $this->told;
        if ($new) {
            $this->told = $latest->id;
        }
        if ($this->shown) {
            parent::pulse($service);

            return;
        }
        if ($new) {
            $this->dispatch('mi-peek', c: $latest->conversation_id, name: (string) $latest->user?->name, ini: (string) $latest->user?->initials(), av: $latest->user_id % 5,
                text: mb_strimwidth($latest->body !== '' ? $latest->body : (string) $latest->files->first()?->name, 0, 90, '...'));
        }
    }

    public function render(MessageService $service)
    {
        $u = $this->me();
        $data = $this->shown && MessageService::mayOpen($u) ? $this->data($service) : ['open' => null];
        $n = isset($data['unread']) ? count(array_filter($data['unread'], fn ($row) => ! $row['muted'] || $row['at'])) : $service->unread($u);
        if ($n !== $this->counted) {
            $this->counted = $n;
            $this->dispatch('mi-count', n: $n);
        }

        return view('livewire.messages.panel', $data + ['n' => $n]);
    }
}
