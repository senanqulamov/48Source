<?php

namespace App\Livewire\Messages;

use App\Exceptions\BusinessRule;
use App\Livewire\Concerns\Page;
use App\Models\Conversation;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Message;
use App\Models\Supplier;
use App\Models\User;
use App\Services\MessageService;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * What the Messages page and the Messages panel share: the list, one open conversation, writing and groups.
 */
abstract class Chat extends Component
{
    use Page, WithFileUploads;

    public ?int $c = null;

    /** Words looked for in the messages themselves. */
    public string $s = '';

    public bool $searching = false;

    public array $sf = ['in' => 'all', 'days' => '', 'files' => false];

    public string $find = '';

    public string $tab = 'all';

    public string $body = '';

    public bool $asNote = false;

    public ?int $replyTo = null;

    public ?int $editing = null;

    public string $editBody = '';

    public array $files = [];

    public bool $panel = false;

    public int $limit = 80;

    /** The last message this person had read when the conversation was opened: the "New" line sits after it. */
    public ?int $newFrom = null;

    public array $new = ['kind' => '', 'supplier_id' => '', 'subject' => '', 'body' => '', 'name' => '', 'people' => [], 'about' => ''];

    public string $who = '';

    public array $grp = ['name' => '', 'description' => ''];

    public array $adding = [];

    public string $sig = '';

    public function mount(): void
    {
        abort_unless(MessageService::mayOpen($this->me()), 403);
        $this->searching = $this->s !== '';
        if ($this->c) {
            $this->remember($this->c);
        }
    }

    protected function conv(?int $id = null): Conversation
    {
        return Conversation::visibleTo($this->me())->findOrFail($id ?? $this->c);
    }

    protected function message(int $id): Message
    {
        return Message::where('conversation_id', $this->conv()->id)->findOrFail($id);
    }

    protected function remember(int $id): void
    {
        $this->newFrom = (int) \App\Models\ConversationRead::where('conversation_id', $id)->where('user_id', $this->me()->id)->value('message_id');
    }

    public function pick(int $id): void
    {
        $this->c = $id;
        $this->searching = false;
        $this->reset('body', 'asNote', 'replyTo', 'editing', 'editBody', 'files');
        $this->limit = 80;
        $this->remember($id);
        $this->dispatch('m-sync', force: true);
    }

    public function back(): void
    {
        $this->c = null;
        $this->panel = false;
        $this->searching = false;
    }

    public function updatedC(): void
    {
        $this->reset('body', 'asNote', 'replyTo', 'editing', 'editBody', 'files');
        if ($this->c) {
            $this->remember($this->c);
        }
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['all', 'unread', 'mentions', 'suppliers'], true) ? $tab : 'all';
    }

    /** Called by the page itself every few seconds. Nothing is drawn again while nothing changed. */
    public function pulse(MessageService $service): void
    {
        $sig = $this->signature($service);
        if ($sig === $this->sig) {
            $this->skipRender();

            return;
        }
        $this->dispatch('m-sync');
    }

    protected function signature(MessageService $service): string
    {
        $u = $this->me();
        $all = $service->followed($u)->selectRaw('count(*) as n, max(last_message_at) as t')->first();
        $open = $this->c ? Message::where('conversation_id', $this->c)->selectRaw('count(*) as n, max(updated_at) as t')->first() : null;

        return md5(json_encode([$all?->n, $all?->t, $open?->n, $open?->t, $this->c]));
    }

    public function earlier(): void
    {
        $this->limit += 80;
    }

    // ---------------------------------------------------------------- writing

    public function send(MessageService $service): void
    {
        $conv = $this->conv();
        if ($this->attempt(fn () => $service->post($conv, $this->me(), $this->body, ['kind' => $this->asNote ? 'note' : 'text', 'reply_to' => $this->replyTo, 'files' => $this->files]))) {
            $this->reset('body', 'replyTo', 'files');
            $this->newFrom = null;
            $this->dispatch('m-sync', force: true);
        }
    }

    public function updatedFiles(): void
    {
        $this->files = array_slice(array_values(array_filter($this->files)), 0, MessageService::MAX_FILES);
    }

    public function dropFile(int $i): void
    {
        unset($this->files[$i]);
        $this->files = array_values($this->files);
    }

    public function reply(int $id): void
    {
        $this->replyTo = $this->message($id)->id;
        $this->editing = null;
    }

    public function noReply(): void
    {
        $this->replyTo = null;
    }

    public function edit(int $id): void
    {
        $m = $this->message($id);
        if (MessageService::canChange($m, $this->me())) {
            $this->editing = $m->id;
            $this->editBody = $m->body;
        } else {
            $this->toast('This message can no longer be changed.', 'alert');
        }
    }

    public function saveEdit(MessageService $service): void
    {
        if ($this->editing && $this->attempt(fn () => $service->edit($this->message($this->editing), $this->me(), $this->editBody))) {
            $this->reset('editing', 'editBody');
        }
    }

    public function noEdit(): void
    {
        $this->reset('editing', 'editBody');
    }

    public function remove(int $id, MessageService $service): void
    {
        $this->attempt(fn () => $service->delete($this->message($id), $this->me()), 'Message deleted.');
    }

    public function pin(int $id, MessageService $service): void
    {
        $this->attempt(fn () => $service->pin($this->message($id), $this->me()));
    }

    public function react(int $id, string $emoji, MessageService $service): void
    {
        $this->attempt(fn () => $service->react($this->message($id), $this->me(), $emoji));
    }

    // ---------------------------------------------------------------- the conversation itself

    public function togglePanel(): void
    {
        $this->panel = ! $this->panel;
        $this->dispatch('m-sync');
    }

    public function mute(MessageService $service): void
    {
        $conv = $this->conv();
        $on = ! $conv->members()->where('user_id', $this->me()->id)->where('muted', true)->exists();
        $this->attempt(fn () => $service->mute($conv, $this->me(), $on), $on ? 'Muted. You are still told when somebody mentions you.' : 'Sound is back on for this conversation.');
    }

    public function unfollow(MessageService $service): void
    {
        $service->unfollow($this->conv(), $this->me());
        $this->toast('You left the thread.');
        $this->back();
    }

    public function leave(MessageService $service): void
    {
        if ($this->attempt(fn () => $service->leave($this->conv(), $this->me()), 'You left the group.')) {
            $this->back();
        }
    }

    public function openRename(): void
    {
        $conv = $this->conv();
        $this->grp = ['name' => $conv->subject, 'description' => (string) $conv->description];
        $this->modal = 'rename';
    }

    public function rename(MessageService $service): void
    {
        if ($this->attempt(fn () => $service->rename($this->conv(), $this->me(), $this->grp['name'], $this->grp['description']), 'Saved.')) {
            $this->modal = null;
        }
    }

    public function openAdd(): void
    {
        $this->adding = [];
        $this->who = '';
        $this->modal = 'add';
    }

    public function addPeople(MessageService $service): void
    {
        if ($this->adding === []) {
            $this->toast('Choose at least one person.', 'alert');

            return;
        }
        if ($this->attempt(fn () => $service->add($this->conv(), $this->me(), $this->adding), 'Added to the group.')) {
            $this->modal = null;
            $this->adding = [];
        }
    }

    public function kick(int $userId, MessageService $service): void
    {
        $who = User::findOrFail($userId);
        $this->attempt(fn () => $service->remove($this->conv(), $this->me(), $who), 'Removed from the group.');
    }

    public function handOver(int $userId, MessageService $service): void
    {
        $to = User::findOrFail($userId);
        $this->attempt(fn () => $service->handOver($this->conv(), $this->me(), $to), 'The group has a new owner.');
    }

    // ---------------------------------------------------------------- choosing people (new conversation, add to a group)

    protected function bag(): string
    {
        return $this->modal === 'add' ? 'adding' : 'people';
    }

    public function choose(int $userId, MessageService $service): void
    {
        if (! $service->colleagues($this->me())->whereKey($userId)->exists()) {
            return;
        }
        if ($this->bag() === 'adding') {
            $this->adding = array_values(array_unique([...$this->adding, $userId]));
        } elseif ($this->new['kind'] === 'direct') {
            $this->new['people'] = [$userId];
        } else {
            $this->new['people'] = array_values(array_unique([...$this->new['people'], $userId]));
        }
        $this->who = '';
    }

    public function unchoose(int $userId): void
    {
        if ($this->bag() === 'adding') {
            $this->adding = array_values(array_diff($this->adding, [$userId]));
        } else {
            $this->new['people'] = array_values(array_diff($this->new['people'], [$userId]));
        }
    }

    public function chooseDepartment(int $id, MessageService $service): void
    {
        $ids = $service->colleagues($this->me())->whereIn('id', Employee::where('department_id', $id)->where('status', '!=', 'left')->whereNotNull('user_id')->select('user_id'))->pluck('id')->all();
        if ($ids === []) {
            $this->toast('Nobody in this department has an account yet.', 'alert');

            return;
        }
        if ($this->bag() === 'adding') {
            $this->adding = array_values(array_unique([...$this->adding, ...$ids]));
        } else {
            $this->new['people'] = array_values(array_unique([...$this->new['people'], ...$ids]));
        }
    }

    public function kind(string $kind): void
    {
        if (in_array($kind, ['direct', 'group', 'supplier'], true)) {
            $this->new['kind'] = $kind;
            $this->new['people'] = $kind === 'direct' ? array_slice($this->new['people'], 0, 1) : $this->new['people'];
            $this->who = '';
        }
    }

    public function compose(): void
    {
        $u = $this->me();
        $this->new = ['kind' => MessageService::isStaff($u) ? 'direct' : 'supplier', 'supplier_id' => '', 'subject' => '', 'body' => '', 'name' => '', 'people' => [], 'about' => ''];
        $this->who = '';
        $this->modal = 'new';
    }

    public function start(MessageService $service): void
    {
        $u = $this->me();
        $kind = $this->new['kind'] ?: 'supplier';
        if ($u->role === 'supplier' || ($this->new['supplier_id'] !== '' && $this->new['people'] === [])) {
            $kind = 'supplier';
        }
        $conv = null;
        if ($this->attempt(function () use ($service, $u, $kind, &$conv) {
            $about = null;
            if ($kind !== 'direct' && trim($this->new['about']) !== '') {
                $about = $service->document($this->new['about'], $u) ?? throw new BusinessRule('No document with this number was found.');
            }
            if ($kind === 'supplier') {
                $supplier = $u->role === 'supplier' ? $u->supplier : (Supplier::find($this->new['supplier_id']) ?? throw new BusinessRule('Choose a supplier.'));
                $conv = $service->start($u, $supplier, $this->new['subject'], $this->new['body'], $about);
            } elseif ($kind === 'group') {
                $conv = $service->group($u, $this->new['name'], $this->new['people'], null, $this->new['body'], $about);
            } else {
                $other = User::find($this->new['people'][0] ?? 0) ?? throw new BusinessRule('Choose a colleague.');
                $conv = $service->direct($u, $other);
                if (trim($this->new['body']) !== '') {
                    $service->post($conv, $u, $this->new['body']);
                }
            }
        }, $kind === 'supplier' ? 'Message sent.' : null)) {
            $this->reset('new', 'who');
            $this->modal = null;
            $this->pick($conv->id);
        }
    }

    // ---------------------------------------------------------------- search in the messages

    public function openSearch(): void
    {
        $this->searching = true;
        $this->panel = false;
    }

    public function closeSearch(): void
    {
        $this->searching = false;
        $this->s = '';
    }

    /** Everything the views show. */
    protected function data(MessageService $service): array
    {
        $u = $this->me();
        $staff = MessageService::isStaff($u);
        $unread = $service->unreadMap($u);

        $list = $service->followed($u)->with(['supplier:id,name', 'people:id,name,last_seen_at', 'members' => fn ($m) => $m->where('user_id', $u->id)])
            ->when($this->find !== '', fn ($q) => $q->where(fn ($w) => $w->where(fn ($s) => $s->where('conversations.kind', '!=', 'direct')->where('subject', 'like', "%{$this->find}%"))
                ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$this->find}%"))
                ->orWhere(fn ($d) => $d->where('conversations.kind', 'direct')->whereHas('people', fn ($p) => $p->where('users.id', '!=', $u->id)->where('name', 'like', "%{$this->find}%")))))
            ->when($this->tab === 'unread', fn ($q) => $q->whereIn('conversations.id', [...array_keys($unread), (int) $this->c]))
            ->when($this->tab === 'mentions', fn ($q) => $q->whereIn('conversations.id', [...array_keys(array_filter($unread, fn ($row) => $row['at'])), (int) $this->c]))
            ->when($this->tab === 'suppliers', fn ($q) => $q->where('conversations.kind', 'supplier'))
            ->orderByDesc('last_message_at')->orderByDesc('id')->limit(200)->get();
        $last = Message::whereIn('id', Message::whereIn('conversation_id', $list->pluck('id'))->where('kind', '!=', 'system')->when(! $u->isSourcing(), fn ($q) => $q->where('kind', 'text'))->selectRaw('max(id)')->groupBy('conversation_id'))
            ->with(['user:id,name', 'files:id,attachable_id,attachable_type,name'])->get()->keyBy('conversation_id');

        $open = $this->c && ! $this->searching ? Conversation::visibleTo($u)->with(['supplier', 'people', 'members', 'about'])->find($this->c) : null;
        $thread = collect();
        $view = [];
        if ($open) {
            $total = $open->messages()->when(! $u->isSourcing(), fn ($q) => $q->where('kind', '!=', 'note'))->count();
            $thread = $open->messages()->when(! $u->isSourcing(), fn ($q) => $q->where('kind', '!=', 'note'))->with(['user:id,name,supplier_id,role', 'replyTo.user:id,name', 'reactions', 'files'])->latest('id')->limit($this->limit)->get()->reverse()->values();
            $service->markRead($open, $u);
            unset($unread[$open->id]);
            $names = $service->nameable($open, $u, $this->asNote ? 'note' : 'text');
            $mine = $open->members->firstWhere('user_id', $u->id);
            $view = [
                'more' => $total > $thread->count(),
                'names' => $names,
                'refs' => $service->refs($thread->where('kind', '!=', 'system')->pluck('body'), $u),
                'mine' => $mine,
                'owner' => $mine?->role === 'owner',
                'seen' => $this->seen($open, $thread, $u),
                'card' => MessageService::card($open->about),
                'theirs' => $open->kind === 'supplier' && $staff ? User::where('role', 'supplier')->where('supplier_id', $open->supplier_id)->where('status', 'active')->orderBy('name')->pluck('name') : collect(),
                'pinned' => $open->messages()->whereNotNull('pinned_at')->when(! $u->isSourcing(), fn ($q) => $q->where('kind', '!=', 'note'))->with('user:id,name')->latest('pinned_at')->get(),
                'docFiles' => $this->panel ? \App\Models\Attachment::where('attachable_type', 'message')->whereIn('attachable_id', $open->messages()->whereNull('deleted_at')->when(! $u->isSourcing(), fn ($q) => $q->where('kind', '!=', 'note'))->select('id'))->with('uploader:id,name')->latest('id')->limit(30)->get() : collect(),
            ];
            $view['mentioned'] = $this->panel ? $service->refs($open->messages()->where('kind', '!=', 'system')->whereNull('deleted_at')->when(! $u->isSourcing(), fn ($q) => $q->where('kind', 'text'))->where('body', 'like', '%-%')->latest('id')->limit(400)->pluck('body'), $u) : [];
        }
        $counts = ['unread' => count($unread), 'mentions' => count(array_filter($unread, fn ($row) => $row['at']))];
        $this->sig = $this->signature($service);

        $picker = in_array($this->modal, ['new', 'add'], true) && $staff;
        $taken = $this->modal === 'add' && $open ? $open->members->pluck('user_id')->all() : [];
        $chosen = $this->modal === 'add' ? $this->adding : $this->new['people'];

        $today = now()->format('Y-m-d');

        return [
            'today' => $today, 'yesterday' => now()->subDay()->format('Y-m-d'),
            'short' => fn ($at) => $at === null ? '' : ($at->format('Y-m-d') === $today ? $at->format('H:i') : ($at->gt(now()->subDays(6)) ? $at->format('D') : $at->format('j M'))),
            'first' => fn (string $name) => explode(' ', trim($name))[0],
            'nameList' => $open ? $view['names']->pluck('name')->all() : [], 'canNote' => $open && $open->kind === 'supplier' && $u->isSourcing(),
            'groups' => $staff ? ['direct' => 'Direct', 'group' => 'Groups', 'supplier' => 'Suppliers', 'document' => 'About documents'] : ['supplier' => null],
            'u' => $u, 'staff' => $staff, 'sourcing' => $u->isSourcing(), 'list' => $list, 'last' => $last, 'unread' => $unread, 'counts' => $counts,
            'open' => $open, 'thread' => $thread, 'v' => $view, 'prefs' => MessageService::prefs($u),
            'hits' => $this->searching ? $service->search($u, $this->s, ['in' => $this->sf['in'] === 'this' ? $this->c : null, 'days' => (int) $this->sf['days'] ?: null, 'files' => (bool) $this->sf['files']]) : collect(),
            'suppliers' => $this->modal === 'new' && $u->isSourcing() ? Supplier::whereIn('status', ['active', 'pending'])->orderBy('name')->pluck('name', 'id') : collect(),
            'found' => $picker && mb_strlen(trim($this->who)) >= 1 ? $service->colleagues($u)->where('name', 'like', '%'.trim($this->who).'%')->whereNotIn('id', [...$taken, ...$chosen])->orderBy('name')->limit(8)->get(['id', 'name', 'role']) : collect(),
            'chosen' => $picker && $chosen !== [] ? User::whereIn('id', $chosen)->orderBy('name')->get(['id', 'name']) : collect(),
            'departments' => $picker && ($this->modal === 'add' || $this->new['kind'] === 'group') ? Department::orderBy('name')->pluck('name', 'id') : collect(),
            'mayGroup' => MessageService::canGroup($u), 'filesOn' => MessageService::rule('files') === '1',
        ];
    }

    /** What stands under my last message: who has read it. People who switched receipts off are not counted. */
    protected function seen(Conversation $open, $thread, User $u): ?array
    {
        $mineLast = $thread->last(fn (Message $m) => $m->user_id === $u->id && $m->kind === 'text' && ! $m->gone());
        if (! $mineLast || $mineLast->id !== $thread->last(fn (Message $m) => $m->kind !== 'system')?->id) {
            return null;
        }
        $readers = User::whereIn('id', $open->reads()->where('user_id', '!=', $u->id)->where('message_id', '>=', $mineLast->id)->pluck('user_id'))->get(['id', 'name', 'message_prefs'])
            ->filter(fn (User $r) => MessageService::prefs($r)['receipts'])->values();
        if ($readers->isEmpty()) {
            return null;
        }

        return ['id' => $mineLast->id, 'names' => $readers->pluck('name')->all(), 'of' => $open->isPrivate() ? max(0, $open->members->count() - 1) : 0];
    }
}
