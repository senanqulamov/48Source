@php use App\Models\SignIn; @endphp
<div>
    @php
        $head = [
            'all' => ['Every sign-in and every failed try, kept for 12 months.', [['Users & roles', route('users.index')], ['Sign-in history']]],
            'company' => ['Sign-ins and failed tries of company people, kept for 12 months. Suppliers and sellers have their own history in their modules.', [['Workforce', route('hcm.index')], ['Sign-in history']]],
            'supplier' => ['Sign-ins and failed tries of the users of suppliers, kept for 12 months.', [['Suppliers', route('suppliers.index')], ['Sign-in history']]],
            'market' => ['Sign-ins and failed tries of sellers and store staff, kept for 12 months.', [['Markets & stores', route('markets.index')], ['Sign-in history']]],
        ][$scope];
    @endphp
    <x-ph title="Sign-in history" :desc="$head[0]" :crumbs="$head[1]" />
    <x-users-nav :scope="$scope" on="signins" />
    <x-strip :items="[
        ['l' => 'Signed in today', 'v' => $figures['people'], 's' => 'people'],
        ['l' => 'Failed tries today', 'v' => $figures['failed'], 's' => $figures['worst'] > 2 ? $figures['worst'] . ' on one account' : 'wrong passwords and closed accounts', 'c' => $figures['worst'] > 2 ? 'warn' : null],
        ['l' => 'Signed in now', 'v' => $figures['sessions'] ?? '-', 's' => 'sessions'],
        ['l' => 'New devices this week', 'v' => $figures['devices'], 's' => 'first sign-in on a device'],
    ]" />
    <x-dt :lw="$this" :rows="$rows" id="sgn" search="Search person, email, device or address" label="Search the sign-in history" noun="sign-ins" :all="$all" :quick="$quick" quick-label="Result"
          :facets="['when' => ['Date', \App\Livewire\Users\SignIns::PERIODS], 'dev' => ['Device', ['new' => 'New device']]]" :export="true">
        <x-slot:empty><x-empty icon="lock" title="No sign-ins recorded yet" text="They appear here from the next sign-in on." /></x-slot:empty>
        <x-slot:head><x-th col="created_at" :sort="$sort ?: 'created_at'">When</x-th><x-th col="email">Person</x-th><x-th col="result">Result</x-th><x-th col="device" cls="hide-sm">Device</x-th><x-th col="ip" cls="hide-sm">From</x-th><th>Note</th></x-slot:head>
        @foreach ($rows as $s)
            <tr wire:key="s-{{ $s->id }}">
                <td class="muted" style="white-space:nowrap" title="{{ $s->created_at }}">{{ $s->created_at->format('j M Y, H:i') }}</td>
                <td class="tmain">@if ($s->user)<div class="t1"><a href="{{ route('users.show', ['user' => $s->user_id, 'tab' => 'security']) }}" wire:navigate style="color:inherit;text-decoration:none">{{ $s->user->name }}</a></div><div class="t2">{{ $s->email }}</div>@else<div class="t1">{{ $s->email }}</div><div class="t2">No account with this email</div>@endif</td>
                <td><x-badge :status="$s->result" :label="SignIn::RESULTS[$s->result] ?? $s->result" /></td>
                <td class="hide-sm">{{ $s->device }}</td>
                <td class="hide-sm mono">{{ $s->ip ?: '-' }}</td>
                <td><span>{{ $s->reason }}</span>@if ($s->new_device) <span class="tag">New device</span>@endif</td>
            </tr>
        @endforeach
    </x-dt>
</div>
