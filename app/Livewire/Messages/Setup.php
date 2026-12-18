<?php

namespace App\Livewire\Messages;

use App\Livewire\Concerns\Page;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Services\MessageService;
use App\Support\Audit;
use App\Support\Setting;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Rules of the messenger for the organisation (administrators) and what each person chooses for themselves. */
#[Layout('components.layouts.app')]
#[Title('Message settings')]
class Setup extends Component
{
    use Page;

    public array $r = [];

    public array $p = [];

    public bool $showMuted = false;

    public function mount(): void
    {
        abort_unless(MessageService::mayOpen($this->me()), 403);
        $this->load();
    }

    private function load(): void
    {
        foreach (array_keys(MessageService::RULES) as $key) {
            $this->r[$key] = MessageService::rule($key);
        }
        $this->p = MessageService::prefs($this->me());
        $this->p['digest_minutes'] = (string) $this->p['digest_minutes'];
    }

    public function flipRule(string $key): void
    {
        if (in_array($key, ['supplier_start', 'files'], true)) {
            $this->r[$key] = $this->r[$key] === '1' ? '0' : '1';
            $this->saveRules();
        }
    }

    public function updatedR(): void
    {
        $this->saveRules();
    }

    private function saveRules(): void
    {
        abort_unless($this->me()->isAdmin(), 403);
        $changed = [];
        foreach (MessageService::RULES as $key => [$default, $choices]) {
            $value = (string) ($this->r[$key] ?? $default);
            if (! array_key_exists($value, $choices)) {
                $value = $default;
            }
            if ($value !== MessageService::rule($key)) {
                Setting::set("messages.{$key}", $value);
                $changed[] = $key;
            }
            $this->r[$key] = $value;
        }
        if ($changed !== []) {
            Audit::log('Messages', 'Message rules changed: '.implode(', ', $changed));
            $this->toast('Saved.');
        }
    }

    public function flip(string $key): void
    {
        if (in_array($key, ['receipts', 'enter_sends'], true)) {
            $this->p[$key] = ! $this->p[$key];
            $this->savePrefs();
        }
    }

    public function updatedP(): void
    {
        $this->savePrefs();
    }

    private function savePrefs(): void
    {
        $u = $this->me();
        $clean = [];
        foreach (MessageService::PREFS as $key => [$default, $choices]) {
            $value = $this->p[$key] ?? $default;
            $clean[$key] = $choices === null ? (bool) $value : (array_key_exists($value, $choices) ? (is_int($default) ? (int) $value : (string) $value) : $default);
        }
        $u->forceFill(['message_prefs' => array_merge((array) ($u->message_prefs ?? []), $clean)])->save();
        $this->p = $clean;
        $this->p['digest_minutes'] = (string) $clean['digest_minutes'];
        $this->toast('Saved.');
    }

    public function unmute(int $id, MessageService $service): void
    {
        $conv = Conversation::visibleTo($this->me())->findOrFail($id);
        $this->attempt(fn () => $service->mute($conv, $this->me(), false), 'Sound is back on for this conversation.');
    }

    public function render(MessageService $service)
    {
        $u = $this->me();
        $muted = Conversation::visibleTo($u)->whereIn('id', ConversationMember::where('user_id', $u->id)->where('muted', true)->select('conversation_id'))->with('people:id,name', 'supplier:id,name')->get();

        return view('livewire.messages.setup', ['u' => $u, 'admin' => $u->isAdmin(), 'staff' => MessageService::isStaff($u), 'muted' => $muted, 'figures' => $u->isAdmin() ? $service->figures() : null]);
    }
}
