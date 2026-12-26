@php
    use Illuminate\Support\Carbon;
    $limit = (int) ($account['limit'] ?? 0);
    $used = (int) ($account['used'] ?? 0);
    $percent = $limit > 0 ? min(100, (int) round($used * 100 / $limit)) : 0;
    $phones = $account['phones_used'] ?? null;
    $known = isset($account['checked']);
    $steps = [
        [true, 'App connected to Pushimo', null, null, false],
        [(int) $phones > 0, 'Phone linked in the Pushimo app', $links['user_key'], 'Get your User Key', true],
        [$eventsOn > 0, $eventsOn > 0 ? $eventsOn . ($eventsOn === 1 ? ' event' : ' events') . ' turned on' : 'Choose your events', route('pushimo-dashboard.events'), 'Choose events', false],
        [$tested, 'Test notification sent', null, 'test', false],
    ];
    $done = count(array_filter(array_column($steps, 0)));
@endphp
<section class="pm-stats" aria-label="Plan and usage">
    <div class="pm-stat">
        <span class="pm-stat__label">Your plan</span>
        <strong class="pm-stat__value">{{ $known ? $account['plan'] : '—' }}</strong>
        @if ($known && $account['paid'])
            <x-pushimo-dashboard::pill tone="brand" icon="check">Paid</x-pushimo-dashboard::pill>
        @else
            <x-pushimo-dashboard::link :href="$account['upgrade'] ?? $links['pricing']" external>See plans</x-pushimo-dashboard::link>
        @endif
    </div>
    <div class="pm-stat">
        <span class="pm-stat__label">Notifications this period</span>
        <strong class="pm-stat__value">{{ $known ? number_format($used) : '—' }}@if ($limit > 0)<span class="pm-muted"> / {{ number_format($limit) }}</span>@endif</strong>
        @if ($limit > 0)
            <progress class="pm-meter pm-meter--{{ $percent >= 100 ? 'danger' : ($percent >= 80 ? 'warning' : 'brand') }}" max="100" value="{{ $percent }}" aria-label="{{ $percent }}% of your notifications used"></progress>
        @endif
        @if ($account['reset'] ?? null)<span class="pm-stat__foot">Resets {{ Carbon::createFromTimestamp($account['reset'])->format('M j, Y') }}</span>@endif
    </div>
    <div class="pm-stat">
        <span class="pm-stat__label">Phones linked</span>
        <strong class="pm-stat__value">{{ $phones ?? '—' }}@if (($account['phones_limit'] ?? 0) > 0)<span class="pm-muted"> / {{ $account['phones_limit'] }}</span>@endif</strong>
        @if ((int) $phones > 0)
            <x-pushimo-dashboard::pill tone="success" icon="check">Receiving</x-pushimo-dashboard::pill>
        @else
            <x-pushimo-dashboard::link :href="$links['app']" external>Link a phone</x-pushimo-dashboard::link>
        @endif
    </div>
    <div class="pm-stat">
        <span class="pm-stat__label">Sent from here, last 30 days</span>
        <strong class="pm-stat__value">{{ number_format($totals['sent']) }}</strong>
        <span class="pm-stat__foot">@if ($totals['failed'] > 0)<a href="{{ route('pushimo-dashboard.notifications', ['status' => 'failed']) }}">{{ number_format($totals['failed']) }} failed</a>@else No failures @endif</span>
    </div>
</section>

@if ($known && $done < count($steps))
    <section class="pm-card">
        <div class="pm-card__head"><h2>Finish setting up</h2><span class="pm-muted">{{ $done }} of {{ count($steps) }} done</span></div>
        <ul class="pm-checklist">
            @foreach ($steps as [$ok, $text, $url, $action, $external])
                <li @class(['is-done' => $ok])><span class="pm-check">@if ($ok)<x-pushimo-dashboard::icon name="check" :size="14" />@endif</span><span class="pm-checklist__text">{{ $text }}</span>
                    @if (! $ok && $action === 'test')
                        <x-pushimo-dashboard::form action="test"><button type="submit" class="pm-textbtn">Send a test</button></x-pushimo-dashboard::form>
                    @elseif (! $ok)
                        <x-pushimo-dashboard::link :href="$url" :external="$external">{{ $action }}</x-pushimo-dashboard::link>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@endif

@include('pushimo-dashboard::apps')

<div class="pm-pair">
    <section class="pm-card pm-card--compact">
        <h2 class="pm-card__title">Quick links</h2>
        <ul class="pm-quick">
            <li><a href="{{ route('pushimo-dashboard.send') }}"><x-pushimo-dashboard::icon name="send" :size="16" /><span>Send a push</span></a></li>
            <li><x-pushimo-dashboard::form action="test"><button type="submit"><x-pushimo-dashboard::icon name="bell" :size="16" /><span>Send test notification</span></button></x-pushimo-dashboard::form></li>
            @foreach ([
                ['sliders', 'Choose events', route('pushimo-dashboard.events'), false],
                ['history', 'Notification history', route('pushimo-dashboard.notifications'), false],
                ['grid', 'Pushimo dashboard', $links['dashboard'], true],
                ['phone', 'Get the phone app', $links['app'], true],
                ['book', 'Documentation', $links['docs'], true],
            ] as [$icon, $label, $url, $external])
                <li><a href="{{ $url }}" @if ($external) target="_blank" rel="noopener noreferrer" @endif><x-pushimo-dashboard::icon :name="$icon" :size="16" /><span>{{ $label }}</span>@if ($external)<x-pushimo-dashboard::icon name="external" :size="13" class="pm-quick__ext" />@endif</a></li>
            @endforeach
        </ul>
    </section>
    <section class="pm-card pm-card--compact">
        <h2 class="pm-card__title">Connection</h2>
        <dl class="pm-dl">
            <dt>Account</dt><dd>{{ $account['name'] ?? '' ?: '—' }}</dd>
            <dt>API key</dt><dd><code>{{ $connection->hint() }}</code></dd>
            <dt>Stored in</dt><dd>{{ $connection->managedByEnv() ? '.env' : 'Your database, encrypted' }}</dd>
            @if ($connection->connectedAt())<dt>Connected</dt><dd>{{ Carbon::createFromTimestamp($connection->connectedAt())->format('M j, Y') }}</dd>@endif
            <dt>Last checked</dt><dd>{{ ! $known ? 'never' : (now()->getTimestamp() - $account['checked'] < 60 ? 'just now' : Carbon::createFromTimestamp($account['checked'])->diffForHumans()) }} <x-pushimo-dashboard::form action="refresh"><button type="submit" class="pm-textbtn">Check again</button></x-pushimo-dashboard::form></dd>
        </dl>
        @if (! $connection->managedByEnv())
            <div class="pm-card__foot"><x-pushimo-dashboard::form action="disconnect" confirm="Disconnect this app from Pushimo? Alerts stop until you connect it again."><x-pushimo-dashboard::button variant="danger-ghost" size="sm">Disconnect</x-pushimo-dashboard::button></x-pushimo-dashboard::form></div>
        @endif
    </section>
</div>

<section @class(['pm-card', 'pm-card--list' => $latest->isNotEmpty()])>
    <div class="pm-card__head"><h2>Recent notifications</h2>@if ($latest->isNotEmpty())<x-pushimo-dashboard::link :href="route('pushimo-dashboard.notifications')">All notifications</x-pushimo-dashboard::link>@endif</div>
    @if ($latest->isEmpty())
        <div class="pm-empty"><span class="pm-empty__icon"><x-pushimo-dashboard::icon name="inbox" :size="22" /></span><h3>No notifications yet</h3><p>When an event you turned on happens, it shows up here. Send a test to see it work.</p>
            <x-pushimo-dashboard::form action="test"><x-pushimo-dashboard::button icon="bell">Send test notification</x-pushimo-dashboard::button></x-pushimo-dashboard::form></div>
    @else
        <ul class="pm-feed">
            @foreach ($latest as $row)
                <li><span class="pm-feed__icon"><x-pushimo-dashboard::icon :name="$catalog->icon($row->event)" :size="16" /></span><div class="pm-feed__body"><strong>{{ $row->title }}</strong><span class="pm-muted">{{ $catalog->about($row->event, $row->title) }} · <x-pushimo-dashboard::time :at="$row->created_at" /></span></div><x-pushimo-dashboard::status :status="$row->status" /></li>
            @endforeach
        </ul>
    @endif
</section>
