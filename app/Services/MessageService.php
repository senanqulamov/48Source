<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\Attachment;
use App\Models\Contract;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\ConversationRead;
use App\Models\FeatureFlag;
use App\Models\Invoice;
use App\Models\Message;
use App\Models\MessageReaction;
use App\Models\OutboxEmail;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Models\Rfq;
use App\Models\Supplier;
use App\Models\User;
use App\Notifications\SystemNotice;
use App\Support\Audit;
use App\Support\Notifier;
use App\Support\Setting;
use App\Support\Translator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * The messenger. Four kinds of conversation: a direct chat with one colleague, a group, a conversation with a
 * supplier (the supplier reads it, internal notes excepted) and a thread about a document.
 * Direct chats and groups are read only by the people in them.
 */
class MessageService
{
    public const REACTIONS = ['👍', '✅', '👀', '❤️', '🙏'];

    public const FILE_TYPES = ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'xlsx', 'xls', 'docx', 'doc', 'csv', 'txt'];

    public const MAX_FILES = 5;

    public const MAX_KB = 10240;

    public const MAX_PINS = 10;

    /** Documents a thread can be about, by the start of their number: [model, route, icon, name]. */
    public const DOCS = [
        'PO-' => [PurchaseOrder::class, 'orders.show', 'box', 'Purchase order'],
        'RFQ-' => [Rfq::class, 'rfqs.show', 'file', 'RFQ'],
        'REQ-' => [Requisition::class, 'requisitions.show', 'file', 'Requisition'],
        'CT-' => [Contract::class, 'contracts.show', 'clip', 'Contract'],
        'INV-' => [Invoice::class, 'invoices.show', 'file', 'Invoice'],
    ];

    /** Rules of the organisation: key => [default, choices]. Kept in the settings table as "messages.{key}". */
    public const RULES = [
        'groups' => ['everybody', ['everybody' => 'Everybody', 'admins' => 'Administrators only']],
        'supplier_start' => ['1', ['1' => 'On', '0' => 'Off']],
        'files' => ['1', ['1' => 'On', '0' => 'Off']],
        'edit_minutes' => ['15', ['0' => 'Never', '5' => '5 minutes', '15' => '15 minutes', '60' => '1 hour', '1440' => '1 day']],
        'keep_days' => ['0', ['0' => 'Always', '90' => '3 months', '180' => '6 months', '365' => '1 year', '730' => '2 years']],
    ];

    /** What one person chooses for themselves: key => [default, choices or null for a switch]. */
    public const PREFS = [
        'notify' => ['all', ['all' => 'Every message', 'mentions' => 'Only when I am mentioned', 'none' => 'Nothing']],
        'digest_minutes' => [60, [0 => 'Never', 15 => 'After 15 minutes', 60 => 'After 1 hour', 240 => 'After 4 hours', 1440 => 'Once a day']],
        'receipts' => [true, null],
        'enter_sends' => [true, null],
    ];

    public static function rule(string $key): string
    {
        $value = (string) Setting::get("messages.{$key}", self::RULES[$key][0]);

        return array_key_exists($value, self::RULES[$key][1]) ? $value : self::RULES[$key][0];
    }

    /** @return array{notify: string, digest_minutes: int, receipts: bool, enter_sends: bool} */
    public static function prefs(User $user): array
    {
        $saved = (array) ($user->message_prefs ?? []);
        $out = [];
        foreach (self::PREFS as $key => [$default, $choices]) {
            $value = $saved[$key] ?? $default;
            $out[$key] = $choices === null ? (bool) $value : (array_key_exists($value, $choices) ? (is_int($default) ? (int) $value : (string) $value) : $default);
        }

        return $out;
    }

    public static function isStaff(User $user): bool
    {
        return in_array($user->role, Conversation::STAFF, true);
    }

    public static function mayOpen(User $user): bool
    {
        return self::isStaff($user) || ($user->role === 'supplier' && $user->supplier_id !== null);
    }

    public static function isActive(?User $user): bool
    {
        return $user?->last_seen_at !== null && $user->last_seen_at->gt(now()->subMinutes(5));
    }

    // ---------------------------------------------------------------- starting a conversation

    public function start(User $user, Supplier $supplier, string $subject, string $body, ?Model $about = null): Conversation
    {
        if ($user->role === 'supplier' && $user->supplier_id !== $supplier->id) {
            throw new BusinessRule('You can only write on behalf of your own company.');
        }
        if (! $user->isSourcing() && $user->role !== 'supplier') {
            throw new BusinessRule('Your role cannot send messages.');
        }
        if ($user->role === 'supplier' && self::rule('supplier_start') === '0') {
            throw new BusinessRule('Only the buyer opens a conversation. You can answer in the ones you have.');
        }
        if (trim($subject) === '' || trim($body) === '') {
            throw new BusinessRule('A message needs a subject and a text.');
        }

        return DB::transaction(function () use ($user, $supplier, $subject, $body, $about) {
            $c = Conversation::create(['kind' => 'supplier', 'supplier_id' => $supplier->id, 'created_by' => $user->id, 'subject' => mb_strimwidth(trim($subject), 0, 180, ''), 'subject_ref_type' => $about?->getMorphClass(), 'subject_ref_id' => $about?->getKey()]);
            $this->post($c, $user, $body);

            return $c->fresh();
        });
    }

    /** The direct chat of two colleagues. There is one per pair; it is made the first time it is opened. */
    public function direct(User $user, User $other): Conversation
    {
        if (! self::isStaff($user) || ! self::isStaff($other)) {
            throw new BusinessRule('Direct chats are between people of your own organisation.');
        }
        if ($user->id === $other->id) {
            throw new BusinessRule('Choose somebody else to write to.');
        }
        if ($other->status !== 'active') {
            throw new BusinessRule('This account is not active.');
        }
        $key = min($user->id, $other->id).':'.max($user->id, $other->id);

        return DB::transaction(function () use ($user, $other, $key) {
            $c = Conversation::firstOrCreate(['direct_key' => $key], ['kind' => 'direct', 'created_by' => $user->id, 'subject' => 'Direct chat']);
            foreach ([$user->id, $other->id] as $id) {
                ConversationMember::firstOrCreate(['conversation_id' => $c->id, 'user_id' => $id]);
            }

            return $c;
        });
    }

    public static function canGroup(User $user): bool
    {
        return self::isStaff($user) && (self::rule('groups') === 'everybody' || $user->isAdmin());
    }

    /** @param array<int> $people */
    public function group(User $user, string $name, array $people, ?string $description = null, ?string $first = null, ?Model $about = null): Conversation
    {
        if (! self::canGroup($user)) {
            throw new BusinessRule('Only administrators make groups here.');
        }
        $name = trim($name);
        if ($name === '') {
            throw new BusinessRule('Give the group a name.');
        }
        $ids = $this->colleagues($user)->whereIn('id', array_map('intval', $people))->pluck('id');
        if ($ids->isEmpty()) {
            throw new BusinessRule('Add at least one person to the group.');
        }

        return DB::transaction(function () use ($user, $name, $ids, $description, $first, $about) {
            $c = Conversation::create(['kind' => 'group', 'created_by' => $user->id, 'subject' => mb_strimwidth($name, 0, 120, ''), 'description' => trim((string) $description) ?: null, 'subject_ref_type' => $about?->getMorphClass(), 'subject_ref_id' => $about?->getKey(), 'last_message_at' => now()]);
            ConversationMember::create(['conversation_id' => $c->id, 'user_id' => $user->id, 'role' => 'owner']);
            foreach ($ids as $id) {
                ConversationMember::create(['conversation_id' => $c->id, 'user_id' => $id]);
            }
            $this->line($c, $user, 'created');
            if (trim((string) $first) !== '') {
                $this->post($c, $user, (string) $first);
            } else {
                $this->markRead($c, $user);
                $this->tell(User::whereIn('id', $ids)->get(), "{$user->name} added you to the group {$c->subject}", $c);
            }

            return $c->fresh();
        });
    }

    /** The thread about one document. Whoever on the buyer side may open the document can join it. */
    public function about(User $user, Model $doc): Conversation
    {
        if (! $user->isSourcing()) {
            throw new BusinessRule('Threads about a document are for the buyer side.');
        }
        if (! collect(self::DOCS)->contains(fn ($d) => $doc instanceof $d[0])) {
            throw new BusinessRule('This document has no thread.');
        }
        if (! $doc::visibleTo($user)->whereKey($doc->getKey())->exists()) {
            throw new BusinessRule('You cannot open this document.');
        }
        $c = Conversation::firstOrCreate(['kind' => 'document', 'subject_ref_type' => $doc->getMorphClass(), 'subject_ref_id' => $doc->getKey()], ['created_by' => $user->id, 'subject' => (string) $doc->number, 'last_message_at' => now()]);
        ConversationMember::firstOrCreate(['conversation_id' => $c->id, 'user_id' => $user->id]);

        return $c;
    }

    /** A line of the program in the thread of a document, when that thread exists. Never stops the business action. */
    public function mark(Model $doc, User $by, string $what): void
    {
        try {
            $c = Conversation::where('kind', 'document')->where('subject_ref_type', $doc->getMorphClass())->where('subject_ref_id', $doc->getKey())->first();
            if ($c) {
                $this->line($c, $by, $what);
                $c->update(['last_message_at' => now()]);
            }
        } catch (\Throwable) {
            // The thread is a convenience; the document goes on without it.
        }
    }

    /** Colleagues this person can write to. */
    public function colleagues(User $user): Builder
    {
        return User::query()->whereIn('role', Conversation::STAFF)->where('status', 'active')->where('id', '!=', $user->id);
    }

    // ---------------------------------------------------------------- writing

    /** @param array{kind?: string, reply_to?: int|null, files?: array<UploadedFile>} $with */
    public function post(Conversation $c, User $user, string $body, array $with = []): Message
    {
        if (! Conversation::visibleTo($user)->whereKey($c->id)->exists()) {
            throw new BusinessRule('You are not part of this conversation.');
        }
        $kind = ($with['kind'] ?? 'text') === 'note' ? 'note' : 'text';
        if ($kind === 'note' && ($c->kind !== 'supplier' || ! $user->isSourcing())) {
            throw new BusinessRule('Internal notes belong to conversations with a supplier.');
        }
        $files = array_values(array_filter($with['files'] ?? [], fn ($f) => $f instanceof UploadedFile));
        $body = trim($body);
        if ($body === '' && $files === []) {
            throw new BusinessRule('Write a message first.');
        }
        if (mb_strlen($body) > 5000) {
            throw new BusinessRule('A message can be 5,000 characters long. Shorten it or attach a file.');
        }
        $this->checkFiles($files);
        $reply = empty($with['reply_to']) ? null : $c->messages()->whereKey((int) $with['reply_to'])->whereNull('deleted_at')->where('kind', '!=', 'system')->value('id');
        [$l1, $a1, $l2] = $this->lastTwo($c);

        $m = DB::transaction(function () use ($c, $user, $body, $kind, $files, $reply) {
            $m = $c->messages()->create(['user_id' => $user->id, 'body' => $body, 'kind' => $kind, 'reply_to_id' => $reply, 'mentions' => $this->mentioned($c, $user, $body, $kind) ?: null]);
            foreach ($files as $file) {
                $m->files()->create(['uploaded_by' => $user->id, 'supplier_id' => $c->supplier_id, 'path' => $file->store("attachments/message/{$c->id}", 'files'), 'name' => mb_strimwidth($file->getClientOriginalName(), 0, 180, ''), 'size' => (int) $file->getSize()]);
            }
            $c->update(['last_message_at' => now()]);
            if ($c->kind === 'document') {
                foreach ($m->mentions ?? [] as $id) {
                    ConversationMember::firstOrCreate(['conversation_id' => $c->id, 'user_id' => $id]);
                }
            }
            $this->markRead($c, $user);

            return $m;
        });
        $this->notify($c, $m, $user, fn (int $id) => $id === $a1 ? $l2 : $l1);

        return $m;
    }

    /** @param array<UploadedFile> $files */
    private function checkFiles(array $files): void
    {
        if ($files === []) {
            return;
        }
        if (self::rule('files') === '0') {
            throw new BusinessRule('Files in messages are switched off.');
        }
        if (count($files) > self::MAX_FILES) {
            throw new BusinessRule('A message carries up to '.self::MAX_FILES.' files.');
        }
        foreach ($files as $file) {
            if (! in_array(strtolower((string) $file->getClientOriginalExtension()), self::FILE_TYPES, true)) {
                throw new BusinessRule('This kind of file cannot be sent. Use PDF, an image, Excel, Word, CSV or text.');
            }
            if ($file->getSize() > self::MAX_KB * 1024) {
                throw new BusinessRule('A file can be up to 10 MB.');
            }
        }
    }

    /** The last message before a new one, its author, and the last one by somebody else than that author. */
    private function lastTwo(Conversation $c): array
    {
        $last = $c->messages()->where('kind', '!=', 'system')->whereNull('deleted_at')->latest('id')->first(['id', 'user_id']);
        if (! $last) {
            return [0, 0, 0];
        }

        return [(int) $last->id, (int) $last->user_id, (int) $c->messages()->where('kind', '!=', 'system')->whereNull('deleted_at')->where('user_id', '!=', $last->user_id)->max('id')];
    }

    /** People who can be named with @ in this conversation, as this person sees them. */
    public function nameable(Conversation $c, User $user, string $kind = 'text'): Collection
    {
        $q = User::query()->where('status', 'active')->orderBy('name');
        if ($c->isPrivate()) {
            return $q->whereIn('id', $c->members()->pluck('user_id'))->get(['id', 'name', 'role', 'supplier_id']);
        }
        if ($c->kind === 'document') {
            // Naming somebody brings them into the thread, so only people who may open the document can be named.
            $doc = $c->about;
            $joined = $c->members()->pluck('user_id')->flip();

            return $q->whereIn('role', ['admin', 'buyer'])->get(['id', 'name', 'role', 'supplier_id'])
                ->filter(fn (User $p) => isset($joined[$p->id]) || $p->isAdmin() || ($doc && $doc::visibleTo($p)->whereKey($doc->getKey())->exists()))->values();
        }
        $side = fn (Builder $w) => $w->where('role', 'supplier')->where('supplier_id', $c->supplier_id);
        if ($user->role === 'supplier') {
            $buyers = $c->messages()->where('kind', 'text')->pluck('user_id')->push($c->created_by)->unique();

            return $q->where(fn (Builder $w) => $w->where($side)->orWhere(fn (Builder $b) => $b->whereIn('id', $buyers)->whereIn('role', ['admin', 'buyer'])))->get(['id', 'name', 'role', 'supplier_id']);
        }

        return $q->where(fn (Builder $w) => $w->whereIn('role', ['admin', 'buyer'])->when($kind !== 'note', fn (Builder $b) => $b->orWhere($side)))->get(['id', 'name', 'role', 'supplier_id']);
    }

    /** @return array<int> */
    private function mentioned(Conversation $c, User $user, string $body, string $kind): array
    {
        if (! str_contains($body, '@')) {
            return [];
        }
        $people = $this->nameable($c, $user, $kind)->where('id', '!=', $user->id);
        if ($c->isPrivate() && preg_match('/@everyone\b/iu', $body)) {
            return $people->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
        }

        return $people->filter(fn (User $p) => mb_stripos($body, '@'.$p->name) !== false)->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
    }

    /** The bell tells a person about the first message they have not read, and about every mention. */
    private function notify(Conversation $c, Message $m, User $author, callable $lastOther): void
    {
        $named = User::whereIn('id', $m->mentions ?? [])->where('status', 'active')->get();
        if ($c->kind === 'supplier') {
            $url = route('messages.index', ['c' => $c->id]);
            if ($m->kind === 'note') {
                $this->tell($named, "{$author->name} mentioned you in a note: {$c->subject}", $c);

                return;
            }
            if ($author->isSourcing()) {
                Notifier::supplier($c->supplier_id, "New message from the buyer: {$c->subject}", $url, 'Message');
            } else {
                $buyers = User::whereIn('id', $c->messages()->pluck('user_id')->push($c->created_by)->unique())->whereIn('role', ['admin', 'buyer'])->where('status', 'active')->get();
                if ($buyers->isEmpty()) {
                    Notifier::admins("New message from {$c->supplier->name}: {$c->subject}", $url, 'Message');
                } else {
                    Notifier::send($buyers, "New message from {$c->supplier->name}: {$c->subject}", $url, 'Message');
                }
            }
            $this->tell($named->filter(fn (User $u) => $u->isSourcing()), "{$author->name} mentioned you: {$c->subject}", $c);

            return;
        }
        $rows = $c->members()->where('user_id', '!=', $author->id)->with('user')->get();
        $reads = $c->reads()->pluck('message_id', 'user_id');
        foreach ($rows as $row) {
            $u = $row->user;
            if (! $u || $u->status !== 'active') {
                continue;
            }
            $isNamed = $m->names($u);
            $wants = self::prefs($u)['notify'];
            if ($wants === 'none' || (! $isNamed && ($wants === 'mentions' || $row->muted))) {
                continue;
            }
            // Somebody who already has unread messages here was told once; they are not told again for each one.
            if (! $isNamed && (int) $lastOther($u->id) > (int) ($reads[$u->id] ?? 0)) {
                continue;
            }
            $title = $c->kind === 'direct' ? null : $c->subject;
            $text = match (true) {
                $isNamed && $title !== null => "{$author->name} mentioned you in {$title}",
                $title === null => "{$author->name} wrote to you",
                default => "New message in {$title}",
            };
            $this->tell([$u], $text, $c);
        }
    }

    /** A notice in the bell only. Email about messages goes out as one digest, not one per message. */
    private function tell(iterable $users, string $text, Conversation $c): void
    {
        $users = collect($users)->filter(fn (User $u) => $u->status === 'active')->unique('id');
        if ($users->isNotEmpty()) {
            Notification::send($users, new SystemNotice($text, route('messages.index', ['c' => $c->id]), 'Message'));
        }
    }

    /** A line written by the program: who did what. Kept as data so that it reads right in every language. */
    private function line(Conversation $c, User $by, string $what, ?string $about = null): Message
    {
        return $c->messages()->create(['user_id' => $by->id, 'kind' => 'system', 'body' => json_encode(['k' => $what, 'b' => $about], JSON_UNESCAPED_UNICODE)]);
    }

    public function markRead(Conversation $c, User $user): void
    {
        ConversationRead::updateOrCreate(['conversation_id' => $c->id, 'user_id' => $user->id], ['message_id' => (int) $c->messages()->max('id'), 'read_at' => now()]);
    }

    // ---------------------------------------------------------------- unread

    /** Messages of other people this person has not opened yet. Program lines never count; notes never reach a supplier. */
    private function fresh(User $user): \Illuminate\Database\Query\Builder
    {
        return DB::table('messages')->where('messages.user_id', '!=', $user->id)->whereNull('messages.deleted_at')
            ->whereIn('messages.kind', $user->role === 'supplier' ? ['text'] : ['text', 'note'])
            ->whereRaw('messages.id > coalesce((select r.message_id from conversation_reads r where r.conversation_id = messages.conversation_id and r.user_id = ?), 0)', [$user->id]);
    }

    /** Conversations in this person's list: every one they may read. */
    public function followed(User $user): Builder
    {
        return Conversation::visibleTo($user);
    }

    /** Conversations holding a message from someone else that this person has not opened yet. Muted ones are left out. */
    public function unread(User $user): int
    {
        return count(array_filter($this->unreadMap($user), fn ($row) => ! $row['muted'] || $row['at']));
    }

    /** @return array<int, array{n: int, at: bool, muted: bool}> by conversation */
    public function unreadMap(User $user): array
    {
        $ids = $this->followed($user)->pluck('conversations.id');
        if ($ids->isEmpty()) {
            return [];
        }
        $muted = ConversationMember::where('user_id', $user->id)->where('muted', true)->pluck('conversation_id')->flip();
        $out = [];
        foreach ($this->fresh($user)->whereIn('messages.conversation_id', $ids)->get(['messages.conversation_id', 'messages.mentions']) as $row) {
            $out[$row->conversation_id] ??= ['n' => 0, 'at' => false, 'muted' => isset($muted[$row->conversation_id])];
            $out[$row->conversation_id]['n']++;
            if ($row->mentions && in_array($user->id, array_map('intval', (array) json_decode($row->mentions, true)), true)) {
                $out[$row->conversation_id]['at'] = true;
            }
        }

        return $out;
    }

    /** The newest message this person has not opened, for the notice next to the Messages island. Muted conversations stay quiet. */
    public function latestUnread(User $user): ?Message
    {
        $muted = ConversationMember::where('user_id', $user->id)->where('muted', true)->pluck('conversation_id');
        $id = $this->fresh($user)->whereIn('messages.conversation_id', $this->followed($user)->select('conversations.id'))
            ->when($muted->isNotEmpty(), fn ($q) => $q->whereNotIn('messages.conversation_id', $muted))->max('messages.id');

        return $id ? Message::with(['user:id,name', 'files:id,attachable_id,attachable_type,name'])->find($id) : null;
    }

    // ---------------------------------------------------------------- one message

    private function own(Message $m, User $user): Conversation
    {
        $c = Conversation::visibleTo($user)->find($m->conversation_id);
        if (! $c || $m->kind === 'system' || ($m->kind === 'note' && ! $user->isSourcing())) {
            throw new BusinessRule('You are not part of this conversation.');
        }

        return $c;
    }

    public static function canChange(Message $m, User $user): bool
    {
        $minutes = (int) self::rule('edit_minutes');

        return $m->user_id === $user->id && $m->kind !== 'system' && ! $m->gone() && $minutes > 0 && $m->created_at->gt(now()->subMinutes($minutes));
    }

    public function edit(Message $m, User $user, string $body): void
    {
        $c = $this->own($m, $user);
        if (! self::canChange($m, $user)) {
            throw new BusinessRule('This message can no longer be changed.');
        }
        $body = trim($body);
        if ($body === '' && ! $m->files()->exists()) {
            throw new BusinessRule('Write a message first.');
        }
        if (mb_strlen($body) > 5000) {
            throw new BusinessRule('A message can be 5,000 characters long. Shorten it or attach a file.');
        }
        if ($body !== $m->body) {
            $m->update(['body' => $body, 'edited_at' => now(), 'mentions' => $this->mentioned($c, $user, $body, $m->kind) ?: null]);
        }
    }

    public function delete(Message $m, User $user): void
    {
        $this->own($m, $user);
        if (! self::canChange($m, $user)) {
            throw new BusinessRule('This message can no longer be deleted.');
        }
        foreach ($m->files as $file) {
            Storage::disk('files')->delete($file->path);
            $file->delete();
        }
        $m->reactions()->delete();
        $m->update(['body' => '', 'deleted_at' => now(), 'pinned_at' => null, 'pinned_by' => null, 'mentions' => null]);
    }

    public function pin(Message $m, User $user): bool
    {
        $c = $this->own($m, $user);
        if ($user->role === 'supplier') {
            throw new BusinessRule('Pinning is for the buyer side.');
        }
        if ($m->gone()) {
            throw new BusinessRule('This message was deleted.');
        }
        if ($m->pinned_at) {
            $m->update(['pinned_at' => null, 'pinned_by' => null]);

            return false;
        }
        if ($c->messages()->whereNotNull('pinned_at')->count() >= self::MAX_PINS) {
            throw new BusinessRule('A conversation holds up to '.self::MAX_PINS.' pinned messages. Unpin one first.');
        }
        $m->update(['pinned_at' => now(), 'pinned_by' => $user->id]);

        return true;
    }

    public function react(Message $m, User $user, string $emoji): void
    {
        $this->own($m, $user);
        if (! in_array($emoji, self::REACTIONS, true) || $m->gone()) {
            throw new BusinessRule('This reaction is not on the list.');
        }
        $mine = MessageReaction::where(['message_id' => $m->id, 'user_id' => $user->id, 'emoji' => $emoji])->first();
        $mine ? $mine->delete() : MessageReaction::create(['message_id' => $m->id, 'user_id' => $user->id, 'emoji' => $emoji]);
        $m->touch();
    }

    // ---------------------------------------------------------------- groups

    private function memberOf(Conversation $c, User $user, bool $owner = false): ConversationMember
    {
        $row = $c->kind === 'group' ? $c->members()->where('user_id', $user->id)->first() : null;
        if (! $row) {
            throw new BusinessRule('You are not part of this group.');
        }
        if ($owner && $row->role !== 'owner') {
            throw new BusinessRule('Only the owner of the group can do this.');
        }

        return $row;
    }

    /** @param array<int> $people */
    public function add(Conversation $c, User $by, array $people): int
    {
        $this->memberOf($c, $by);
        $new = $this->colleagues($by)->whereIn('id', array_map('intval', $people))->whereNotIn('id', $c->members()->pluck('user_id'))->get();
        foreach ($new as $u) {
            ConversationMember::create(['conversation_id' => $c->id, 'user_id' => $u->id]);
            $this->line($c, $by, 'added', $u->name);
        }
        if ($new->isNotEmpty()) {
            $c->update(['last_message_at' => now()]);
            $this->tell($new, "{$by->name} added you to the group {$c->subject}", $c);
        }

        return $new->count();
    }

    public function remove(Conversation $c, User $by, User $who): void
    {
        $this->memberOf($c, $by, true);
        if ($who->id === $by->id) {
            throw new BusinessRule('To go yourself, leave the group.');
        }
        if ($c->members()->where('user_id', $who->id)->delete()) {
            $this->line($c, $by, 'removed', $who->name);
        }
    }

    public function leave(Conversation $c, User $user): void
    {
        $row = $this->memberOf($c, $user);
        DB::transaction(function () use ($c, $user, $row) {
            $row->delete();
            $this->line($c, $user, 'left');
            if ($row->role === 'owner' && ($next = $c->members()->oldest('id')->first())) {
                $next->update(['role' => 'owner']);
            }
        });
    }

    public function rename(Conversation $c, User $by, string $name, ?string $description): void
    {
        $this->memberOf($c, $by, true);
        $name = trim($name);
        if ($name === '') {
            throw new BusinessRule('Give the group a name.');
        }
        $changed = $name !== $c->subject;
        $c->update(['subject' => mb_strimwidth($name, 0, 120, ''), 'description' => trim((string) $description) ?: null]);
        if ($changed) {
            $this->line($c, $by, 'renamed', $c->subject);
        }
    }

    public function handOver(Conversation $c, User $by, User $to): void
    {
        $mine = $this->memberOf($c, $by, true);
        $theirs = $c->members()->where('user_id', $to->id)->first();
        if (! $theirs || $to->id === $by->id) {
            throw new BusinessRule('Choose somebody of the group.');
        }
        DB::transaction(function () use ($c, $by, $to, $mine, $theirs) {
            $mine->update(['role' => 'member']);
            $theirs->update(['role' => 'owner']);
            $this->line($c, $by, 'owner', $to->name);
        });
    }

    /** Muted: no bell and no count in the menu for this conversation, unless you are mentioned. */
    public function mute(Conversation $c, User $user, bool $on): void
    {
        if (! Conversation::visibleTo($user)->whereKey($c->id)->exists()) {
            throw new BusinessRule('You are not part of this conversation.');
        }
        ConversationMember::updateOrCreate(['conversation_id' => $c->id, 'user_id' => $user->id], ['muted' => $on]);
    }

    /** Stop following the thread of a document. */
    public function unfollow(Conversation $c, User $user): void
    {
        if ($c->kind === 'document') {
            $c->members()->where('user_id', $user->id)->delete();
        }
    }

    // ---------------------------------------------------------------- search, files, documents

    /** @param array{in?: int|null, days?: int|null, files?: bool} $opts */
    public function search(User $user, string $q, array $opts = []): Collection
    {
        $q = trim($q);
        $files = ! empty($opts['files']);
        if (mb_strlen($q) < 2 && ! $files) {
            return collect();
        }
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';

        return Message::query()->whereIn('conversation_id', $this->followed($user)->when(! empty($opts['in']), fn (Builder $w) => $w->whereKey((int) $opts['in']))->select('conversations.id'))
            ->whereNull('deleted_at')->whereIn('kind', $user->role === 'supplier' ? ['text'] : ['text', 'note'])
            ->when(mb_strlen($q) >= 2, fn (Builder $w) => $w->where('body', 'like', $like))
            ->when($files, fn (Builder $w) => $w->whereHas('files'))
            ->when(! empty($opts['days']), fn (Builder $w) => $w->where('created_at', '>=', now()->subDays((int) $opts['days'])))
            ->with(['user:id,name', 'conversation.people:id,name', 'conversation.supplier:id,name', 'files'])->latest('id')->limit(50)->get();
    }

    public function canSeeFile(Attachment $a, User $user): bool
    {
        $m = $a->attachable;

        return $m instanceof Message && ! $m->gone() && ($m->kind !== 'note' || $user->isSourcing()) && Conversation::visibleTo($user)->whereKey($m->conversation_id)->exists();
    }

    /** Document numbers found in these texts that this person may open: number => [url, icon]. */
    public function refs(iterable $texts, User $user): array
    {
        $found = [];
        foreach ($texts as $text) {
            if (preg_match_all('~(?<![\w/-])('.implode('|', array_map(fn ($p) => preg_quote($p, '~'), array_keys(self::DOCS))).')[A-Z0-9][A-Z0-9-]{2,24}(?![\w-])~u', (string) $text, $hit)) {
                foreach ($hit[0] as $i => $number) {
                    $found[$hit[1][$i]][$number] = true;
                }
            }
        }
        $out = [];
        foreach ($found as $prefix => $numbers) {
            [$model, $route, $icon] = self::DOCS[$prefix];
            foreach ($model::visibleTo($user)->whereIn('number', array_keys($numbers))->pluck('number') as $number) {
                $out[$number] = [route($route, $number), $icon];
            }
        }

        return $out;
    }

    /** The document behind a number, when this person may open it. */
    public function document(string $number, User $user): ?Model
    {
        $number = strtoupper(trim($number));
        foreach (self::DOCS as $prefix => [$model]) {
            if (str_starts_with($number, $prefix)) {
                return $model::visibleTo($user)->where('number', $number)->first();
            }
        }

        return null;
    }

    /** What the card of a document shows: [name, number, url, icon]. */
    public static function card(?Model $doc): ?array
    {
        foreach (self::DOCS as [$model, $route, $icon, $name]) {
            if ($doc instanceof $model) {
                return [$name, (string) $doc->number, route($route, $doc->number), $icon];
            }
        }

        return null;
    }

    // ---------------------------------------------------------------- night and hourly work

    /** One email with everything a person has not read in direct chats, groups and threads, after the wait they chose. */
    public function digest(): int
    {
        if (! FeatureFlag::isOn('email_notifications')) {
            return 0;
        }
        $sent = 0;
        $ids = DB::table('conversation_members')->distinct()->pluck('user_id');
        foreach (User::whereIn('id', $ids)->where('status', 'active')->where('email_notices', true)->get() as $u) {
            $prefs = self::prefs($u);
            if ($prefs['digest_minutes'] <= 0 || $prefs['notify'] === 'none') {
                continue;
            }
            $since = (int) (($u->message_prefs ?? [])['digest_id'] ?? 0);
            $rows = $this->fresh($u)->join('conversations', 'conversations.id', '=', 'messages.conversation_id')->whereIn('conversations.kind', ['direct', 'group', 'document'])
                ->whereIn('messages.conversation_id', ConversationMember::where('user_id', $u->id)->where('muted', false)->select('conversation_id'))
                ->where('messages.id', '>', $since)->get(['messages.id', 'messages.conversation_id', 'messages.created_at']);
            if ($rows->isEmpty() || now()->subMinutes($prefs['digest_minutes'])->lt($rows->min('created_at'))) {
                continue;
            }
            $locale = $u->locale ?: 'en';
            $n = $rows->count();
            $k = $rows->pluck('conversation_id')->unique()->count();
            $subject = Translator::text('You have unread messages', $locale);
            $body = Translator::text('Messages you have not read', $locale).": {$n}. ".Translator::text('Conversations', $locale).": {$k}.";
            Notifier::deliver(OutboxEmail::create(['user_id' => $u->id, 'to' => $u->email, 'subject' => $subject, 'body' => $body, 'url' => route('messages.index', [], false), 'area' => 'Message']));
            $u->forceFill(['message_prefs' => array_merge((array) ($u->message_prefs ?? []), ['digest_id' => (int) $rows->max('id')])])->saveQuietly();
            $sent++;
        }

        return $sent;
    }

    /** Direct chats and groups older than the time the organisation keeps them. Supplier and document conversations stay. */
    public function prune(): int
    {
        $days = (int) self::rule('keep_days');
        if ($days <= 0) {
            return 0;
        }
        $old = Message::whereIn('conversation_id', Conversation::whereIn('kind', ['direct', 'group'])->select('id'))->where('created_at', '<', now()->subDays($days));
        $ids = (clone $old)->pluck('id');
        foreach (Attachment::where('attachable_type', 'message')->whereIn('attachable_id', $ids)->get() as $file) {
            Storage::disk('files')->delete($file->path);
            $file->delete();
        }
        $n = $old->delete();
        if ($n > 0) {
            Audit::log('Messages', "Removed {$n} messages older than {$days} days");
        }

        return $n;
    }

    /** How much is written, for administrators. Numbers only: nobody outside a chat reads it. */
    public function figures(): array
    {
        $kinds = Conversation::query()->selectRaw('kind, count(*) as n')->groupBy('kind')->pluck('n', 'kind');

        return ['direct' => (int) ($kinds['direct'] ?? 0), 'group' => (int) ($kinds['group'] ?? 0), 'supplier' => (int) ($kinds['supplier'] ?? 0), 'document' => (int) ($kinds['document'] ?? 0),
            'month' => Message::where('kind', '!=', 'system')->where('created_at', '>=', now()->subDays(30))->count()];
    }
}
