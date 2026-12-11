@php use App\Models\Webhook; use App\Models\IntegrationLog; $lt = ['ok' => 'ok', 'failed' => 'bad', 'pending' => 'warn']; @endphp
<div class="itg">
    <x-ph title="Integrations" desc="How 48Source talks to your accounting system and other software: they read documents through the API, and 48Source tells them when something happens." :crumbs="[['Integrations']]">
        @if ($canEdit)
            @if ($tab === 'keys')<button type="button" class="btn btn-p" wire:click="key"><x-icon name="plus" />Create API key</button>@endif
            @if ($tab === 'hooks')<button type="button" class="btn btn-p" wire:click="hook"><x-icon name="plus" />Add receiver</button>@endif
            @if ($tab === 'log')<button type="button" class="btn" wire:click="sendNow" wire:loading.attr="disabled"><x-icon name="send" />Send waiting messages now</button>@endif
        @endif
    </x-ph>
    <x-strip :items="$strip" />
    <x-tabs :on="$tab" :tabs="$tabs" />

    @if ($tab === 'overview')
        <div class="grid g-2-1">
            <x-card title="Accounting connector" sub="Works with any system that can call an API, including 1C">
                <ol class="apv-steps">
                    <li><span class="apv-n">1</span><div><div class="b">Create an API key</div><div class="muted sm">One key per system. A key reads; tick "May write back" if the system also reports payments and its own references.</div></div></li>
                    <li><span class="apv-n">2</span><div><div class="b">Read what is new</div><div class="muted sm">Approved invoices, issued orders, receipts and suppliers, each with tax code, cost centre, project and ledger account. Ask only for what is not booked yet with <span class="mono">not_synced=1</span>.</div></div></li>
                    <li><span class="apv-n">3</span><div><div class="b">Report back</div><div class="muted sm">Send your own reference when a document is booked, and tell 48Source when an invoice is paid. The supplier is told at once.</div></div></li>
                    <li><span class="apv-n">4</span><div><div class="b">Or be told</div><div class="muted sm">Add a receiver address and 48Source sends a signed message the moment an order is issued or an invoice approved.</div></div></li>
                </ol>
                <div class="row" style="margin-top:16px;flex-wrap:wrap"><button type="button" class="btn btn-sm" wire:click="$set('tab', 'keys')">API keys</button><button type="button" class="btn btn-sm" wire:click="$set('tab', 'hooks')">Notifications sent out</button><a class="btn btn-sm" href="{{ route('accounting.index') }}" wire:navigate>File export instead</a></div>
            </x-card>
            <x-card title="Connection details">
                <dl class="kv" style="grid-template-columns:120px 1fr"><dt>Address</dt><dd class="mono" style="word-break:break-all">{{ $base }}</dd><dt>Sign-in</dt><dd class="mono">Authorization: Bearer &lt;key&gt;</dd><dt>Format</dt><dd>JSON. Amounts are text with two decimals, quantities with up to three.</dd><dt>Limit</dt><dd>120 calls a minute per key</dd><dt>Paging</dt><dd class="mono">?page=2&amp;per_page=100</dd></dl>
            </x-card>
        </div>
        <x-card title="What can be called" :flush="true" style="margin-top:16px">
            <div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th style="width:80px">Method</th><th>Address</th><th>What it does</th><th style="width:90px">Needs</th></tr></thead><tbody>
                @foreach ([['GET', '/ping', 'Checks the key and the connection.', 'Read'], ['GET', '/suppliers', 'Suppliers. Filter: status, updated_since.', 'Read'], ['GET', '/purchase-orders', 'Issued orders with lines, tax and account assignment. Filter: status, not_synced, updated_since.', 'Read'], ['GET', '/purchase-orders/{number}', 'One order.', 'Read'],
                    ['GET', '/receipts', 'Goods receipts with accepted and rejected quantities.', 'Read'], ['GET', '/invoices', 'Invoices. Filter: status (for example approved), not_synced, updated_since.', 'Read'], ['GET', '/invoices/{number}', 'One invoice.', 'Read'], ['GET', '/master-data', 'Tax codes, cost centres and ledger accounts.', 'Read'],
                    ['POST', '/invoices/{number}/paid', 'Marks an approved invoice as paid. Body: paid_at, external_ref (both optional).', 'Write'], ['POST', '/purchase-orders/{number}/synced', 'Stores your reference for a booked order. Body: external_ref.', 'Write'], ['POST', '/invoices/{number}/synced', 'Stores your reference for a booked invoice. Body: external_ref.', 'Write'], ['POST', '/suppliers/{id}/synced', 'Stores your reference for a supplier. Body: external_ref.', 'Write']] as [$m, $path, $what, $need])
                    <tr><td><span class="tag mono">{{ $m }}</span></td><td class="mono">{{ $path }}</td><td>{{ $what }}</td><td><x-badge :status="$need === 'Write' ? 'warn' : 'info'" :label="$need" /></td></tr>
                @endforeach
            </tbody></table></div>
        </x-card>
    @elseif ($tab === 'keys')
        <x-card :flush="true">
            @if ($keys->isEmpty())<x-empty icon="lock" title="No API keys yet" text="Create a key for each system that reads from 48Source. The key is shown once; only you and that system should have it.">@if ($canEdit)<button type="button" class="btn btn-p" wire:click="key">Create API key</button>@endif</x-empty>
            @else
                <div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Used for</th><th>Key</th><th>May</th><th class="num hide-sm">Calls</th><th class="hide-sm">Last used</th><th class="hide-md">Expires</th><th>Status</th>@if ($canEdit)<th style="width:100px"></th>@endif</tr></thead><tbody>
                    @foreach ($keys as $k)
                        @php $st = $k->state(); @endphp
                        <tr wire:key="key-{{ $k->id }}" @class(['off' => $st !== 'active'])><td class="tmain"><div class="t1">{{ $k->name }}</div><div class="t2">{{ $k->creator?->name ?? '-' }} <span>· {{ $k->created_at->format('j M Y') }}</span></div></td>
                            <td class="mono">{{ $k->prefix }}...</td><td><span class="tag">{{ $k->can_write ? 'Read and write back' : 'Read only' }}</span></td>
                            <td class="num mono hide-sm">{{ number_format($k->calls) }}</td><td class="hide-sm">{{ $k->last_used_at?->diffForHumans() ?? 'Never' }}@if ($k->last_ip)<div class="t2 mono">{{ $k->last_ip }}</div>@endif</td>
                            <td class="hide-md">{{ $k->expires_at?->format('j M Y') ?? 'Never' }}</td><td><x-badge :status="['active' => 'ok', 'revoked' => 'bad', 'expired' => 'warn'][$st]" :label="ucfirst($st)" /></td>
                            @if ($canEdit)<td class="num">@if ($st === 'active')<button type="button" class="btn btn-sm btn-d" wire:click="revokeKey({{ $k->id }})" wire:confirm="Revoke this key? The system using it is refused at once.">Revoke</button>@endif</td>@endif</tr>
                    @endforeach
                </tbody></table></div>
            @endif
        </x-card>
    @elseif ($tab === 'hooks')
        @if ($hooks->isEmpty())
            <x-card><x-empty icon="send" title="Nobody is told yet" text="Add the address of a system that wants to know at once when an order is issued, a receipt recorded or an invoice approved.">@if ($canEdit)<button type="button" class="btn btn-p" wire:click="hook">Add receiver</button>@endif</x-empty></x-card>
        @else
            <div class="stk-whs" style="grid-template-columns:repeat(auto-fill,minmax(360px,1fr))">
                @foreach ($hooks as $h)
                    <section class="card" wire:key="hook-{{ $h->id }}"><div class="card-b">
                        <div class="row" style="margin-bottom:10px"><div class="grow" style="min-width:0"><div class="b">{{ $h->name }}</div><div class="muted sm mono" style="word-break:break-all">{{ $h->url }}</div></div><x-badge :status="! $h->is_active ? 'mute' : ($h->failures >= 3 ? 'bad' : 'ok')" :label="! $h->is_active ? 'Switched off' : ($h->failures >= 3 ? 'Failing' : 'Active')" /></div>
                        <div class="row" style="flex-wrap:wrap;gap:6px;margin-bottom:12px">@foreach ($h->events as $e)<span class="tag">{{ Webhook::EVENTS[$e] ?? $e }}</span>@endforeach</div>
                        <dl class="kv" style="grid-template-columns:130px 1fr"><dt>Last delivered</dt><dd>{{ $h->last_ok_at?->diffForHumans() ?? 'Never' }}</dd><dt>Failures in a row</dt><dd class="mono">{{ $h->failures }}</dd>
                            <dt>Signing secret</dt><dd x-data="{ on: false }"><span class="mono" style="word-break:break-all" x-text="on ? @js($h->secret) : '••••••••••••••••'"></span> <button type="button" class="btn btn-sm" x-on:click="on = ! on" x-text="on ? @js(__('Hide')) : @js(__('Show'))"></button></dd></dl>
                        @if ($canEdit)<div class="row" style="margin-top:14px;flex-wrap:wrap"><button type="button" class="btn btn-sm" wire:click="testHook({{ $h->id }})" wire:loading.attr="disabled">Send a test</button><button type="button" class="btn btn-sm" wire:click="hook({{ $h->id }})">Edit</button><button type="button" class="btn btn-sm" wire:click="toggleHook({{ $h->id }})">{{ $h->is_active ? 'Switch off' : 'Switch on' }}</button>
                            <button type="button" class="icon-btn" wire:click="removeHook({{ $h->id }})" wire:confirm="Delete this receiver? Messages waiting for it are not sent." aria-label="Delete receiver" title="Delete"><x-icon name="trash" :size="15" /></button></div>@endif
                    </div></section>
                @endforeach
            </div>
            <div style="margin-top:16px"><x-note kind="info">Every message is JSON with the header <span class="mono">X-48Source-Signature</span>: an HMAC-SHA256 of the body made with the signing secret. The receiver should check it. A message that is not accepted is tried again after 1, 5, 30 and 120 minutes.</x-note></div>
        @endif
    @else
        <x-dt :lw="$this" :rows="$rows" id="itglog" search="Search event, record or message" label="Search the log" noun="log lines" :all="$tabs['log'][1]" :quick="$quick" :facets="['dir' => ['Direction', ['out' => 'Sent', 'in' => 'Received']]]" :export="true" :cols="['ref' => 'Record', 'sys' => 'System', 'tries' => 'Attempts']">
            <x-slot:empty><x-empty icon="clip" title="Nothing sent or received yet" text="Messages sent out, and calls that changed something or failed, are listed here." /></x-slot:empty>
            <x-slot:head><x-th col="created_at" :sort="$sort ?: 'created_at'">Time</x-th><th data-c="dir">Direction</th><x-th col="event">Event</x-th><th class="hide-sm" data-c="ref">Record</th><th class="hide-md" data-c="sys">System</th><th class="num hide-md" data-c="tries">Attempts</th><th data-c="status">Status</th></x-slot:head>
            @foreach ($rows as $l)
                <tr wire:key="il-{{ $l->id }}" class="click" wire:click="show({{ $l->id }})" tabindex="0" wire:keydown.enter="show({{ $l->id }})">
                    <td class="mono" data-c="created_at" style="white-space:nowrap">{{ $l->created_at->format('j M Y H:i:s') }}</td><td data-c="dir"><span class="tag">{{ $l->direction === 'out' ? 'Sent' : 'Received' }}</span></td>
                    <td class="tmain" data-c="event"><div class="t1 mono">{{ $l->event }}</div>@if ($l->message)<div class="t2">{{ $l->message }}</div>@endif</td>
                    <td class="mono hide-sm" data-c="ref">{{ $l->reference ?? '-' }}</td><td class="hide-md" data-c="sys">{{ $l->webhook?->name ?? $l->apiKey?->name ?? '-' }}</td><td class="num mono hide-md" data-c="tries">{{ $l->attempts }}</td>
                    <td data-c="status"><x-badge :status="$lt[$l->status]" :label="IntegrationLog::STATUSES[$l->status]" /></td>
                </tr>
            @endforeach
        </x-dt>
    @endif

    @if ($modal === 'key')
        <x-modal title="Create API key">
            <form class="stack" wire:submit="saveKey" id="itgKey" novalidate>
                <x-field label="What is the key for" for="ikName"><input id="ikName" class="input" wire:model="form.name" maxlength="120" placeholder="Accounting system" autofocus></x-field>
                <x-field label="Expires on" for="ikExp" :opt="true" help="Empty means the key works until you revoke it."><input id="ikExp" type="date" class="input" wire:model="form.expires_on" min="{{ \App\Support\UserTime::today() }}"></x-field>
                <label class="row fin-check"><input type="checkbox" class="chk" wire:model="form.can_write"><span>May write back: report payments and its own references</span></label>
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="itgKey" class="btn btn-p">Create key</button></x-slot:foot>
        </x-modal>
    @endif

    @if ($modal === 'shown' && $newKey)
        <x-modal title="Copy the key now">
            <x-note kind="warn">This is the only time the key is shown. Store it in the other system now. If it is lost, revoke it and create a new one.</x-note>
            <div class="itg-key" x-data="{ done: false }"><code class="mono" x-ref="k">{{ $newKey }}</code><button type="button" class="btn btn-sm" x-on:click="navigator.clipboard.writeText($refs.k.textContent); done = true" x-text="done ? @js(__('Copied')) : @js(__('Copy'))"></button></div>
            <x-slot:foot><button type="button" class="btn btn-p" wire:click="close">I have stored it</button></x-slot:foot>
        </x-modal>
    @endif

    @if ($modal === 'hook')
        <x-modal :title="$editId ? 'Edit receiver' : 'Add receiver'">
            <form class="stack" wire:submit="saveHook" id="itgHook" novalidate>
                <x-field label="Name" for="ihName"><input id="ihName" class="input" wire:model="form.name" maxlength="120" placeholder="Accounting system" autofocus></x-field>
                <x-field label="Address that receives the messages" for="ihUrl"><input id="ihUrl" class="input mono" wire:model="form.url" maxlength="500" placeholder="https://"></x-field>
                <div class="field"><span class="lbl" style="font-weight:600;font-size:13px">Tell it when</span><div class="itg-ev">@foreach (Webhook::EVENTS as $k => $l)<label class="row fin-check"><input type="checkbox" class="chk" value="{{ $k }}" wire:model="form.events"><span>{{ $l }}</span></label>@endforeach</div></div>
            </form>
            <x-slot:foot><button type="button" class="btn" wire:click="close">Cancel</button><button type="submit" form="itgHook" class="btn btn-p">Save</button></x-slot:foot>
        </x-modal>
    @endif

    @if ($modal === 'log' && $log)
        <x-drawer :title="$log->event">
            <div class="row" style="margin-bottom:12px;flex-wrap:wrap"><x-badge :status="$lt[$log->status]" :label="IntegrationLog::STATUSES[$log->status]" /><span class="tag">{{ $log->direction === 'out' ? 'Sent' : 'Received' }}</span>@if ($log->http_status)<span class="tag mono">HTTP {{ $log->http_status }}</span>@endif</div>
            <dl class="kv" style="grid-template-columns:130px 1fr;margin-bottom:16px"><dt>Time</dt><dd>{{ $log->created_at->format('j M Y H:i:s') }}</dd><dt>Record</dt><dd class="mono">{{ $log->reference ?? '-' }}</dd><dt>System</dt><dd>{{ $log->webhook?->name ?? $log->apiKey?->name ?? '-' }}</dd>
                @if ($log->webhook)<dt>Address</dt><dd class="mono" style="word-break:break-all">{{ $log->webhook->url }}</dd>@endif<dt>Attempts</dt><dd class="mono">{{ $log->attempts }}</dd>@if ($log->next_try_at)<dt>Next attempt</dt><dd>{{ $log->next_try_at->format('j M Y H:i') }}</dd>@endif<dt>Result</dt><dd>{{ $log->message ?? '-' }}</dd></dl>
            @if ($log->payload)<h3 class="stk-h">Message</h3><pre class="itg-pre">{{ json_encode(json_decode($log->payload), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>@endif
            <x-slot:foot>@if ($canEdit && $log->channel === 'webhook' && $log->status !== 'ok')<button type="button" class="btn btn-p" wire:click="retry" wire:loading.attr="disabled"><x-icon name="refresh" />Send again</button>@endif</x-slot:foot>
        </x-drawer>
    @endif
</div>
