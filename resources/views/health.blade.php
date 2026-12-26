@php
    $locked = $health['locked'];
    $off = ! $connected || ! $health['ready'];
    $rows = [
        'ssl' => ['lock', 'SSL certificate expiry', 'A reminder 14, 7, 3 and 1 days before your SSL certificate expires, so visitors never see a security warning.'],
        'domain' => ['globe', 'Domain name expiry', 'A reminder 30, 14, 7 and 1 days before your domain name expires.'],
    ];
@endphp
<div data-health>
<x-pushimo-dashboard::form action="health" data-health-form>
<section @class(['pm-card', 'pm-health', 'is-locked' => $locked, 'is-on' => $health['on']]) data-collapsible @if ($locked) data-upgrade-open tabindex="0" role="button" aria-haspopup="dialog" aria-label="Website Health Check: see how to unlock it" @endif>
    <div class="pm-health__glow" aria-hidden="true"></div>
    <header class="pm-health__head">
        <span class="pm-health__icon"><x-pushimo-dashboard::icon name="heartbeat" :size="24" /></span>
        <div class="pm-health__titles">
            <h3>Website Health Check <span class="pm-pro"><x-pushimo-dashboard::icon name="sparkle" :size="11" />PRO</span></h3>
            <p>Get instant notifications when your app goes down or becomes unreachable. Stay informed and take action before downtime affects your business.</p>
        </div>
        <div class="pm-health__control">
            @if ($locked)
                <button type="button" class="pm-btn pm-btn--pro pm-btn--sm pm-what" data-upgrade-open><x-pushimo-dashboard::icon name="info" :size="15" />What is this?</button>
            @else
                <x-pushimo-dashboard::switch class="pm-health__main" name="checks[]" value="enabled" aria-label="Website Health Check" :on="$health['on']" :disabled="$off" />
            @endif
        </div>
    </header>

    <div class="pm-health__status">
        <div class="pm-health__tile"><span>Status</span><strong><i class="pm-beat pm-beat--{{ $health['state'] }}"></i>{{ $connected ? $health['status'] : 'Connect this app first' }}</strong></div>
        @if ($locked)
            <div class="pm-health__tile"><span>Checks</span><strong>Every 5 minutes</strong></div>
            <div class="pm-health__tile"><span>Alerts</span><strong>Down and back up</strong></div>
        @else
            <div class="pm-health__tile"><span>Last response time</span><strong>{{ $health['ms'] !== null ? $health['ms'] . ' ms' : '–' }}</strong></div>
            <div class="pm-health__tile"><span>{{ $health['down_for'] ? 'Down for' : 'Checks' }}</span><strong>{{ $health['down_for'] ?? 'Every 5 minutes' }}</strong></div>
        @endif
    </div>

    @if ($health['reason'] === 'address')
        <p class="pm-health__note">Website Health Check works for live apps with a public address only.</p>
    @elseif ($health['reason'] === 'reconnect' && $connection->managedByEnv())
        <p class="pm-health__note"><span>To use Website Health Check, remove <code>PUSHIMO_API_KEY</code> from your .env file and connect this app on the Dashboard page.</span></p>
    @elseif ($health['reason'] === 'reconnect')
        <p class="pm-health__note"><span>To use Website Health Check, disconnect this app on the Dashboard page and connect it again. Your settings are kept.</span><x-pushimo-dashboard::button :href="route('pushimo-dashboard.home')" variant="secondary" size="sm">Open Dashboard</x-pushimo-dashboard::button></p>
    @endif

    <div class="pm-collapse">
        <ul class="pm-health__checks">
            @foreach ($rows as $key => [$icon, $title, $text])
                @php($check = $health['checks'][$key])
                <li @class(['pm-health__check', 'is-locked' => $locked])>
                    <span class="pm-health__checkicon"><x-pushimo-dashboard::icon :name="$icon" :size="16" /></span>
                    <div class="pm-health__checktext">
                        <label for="pm-h-{{ $key }}">{{ $title }}</label>
                        <p>{{ $text }}</p>
                        @if ($check['info'] !== '')
                            <span @class(['pm-health__when', 'is-muted' => $check['tone'] === ''])>@if ($check['tone'] !== '')<i class="pm-beat pm-beat--{{ $check['tone'] }}"></i>@endif{{ $check['info'] }} <span class="pm-muted">{{ $check['name'] }}</span></span>
                        @endif
                    </div>
                    @if ($locked)
                        <span class="pm-health__lock"><x-pushimo-dashboard::icon name="lock" :size="14" />PRO</span>
                    @else
                        <x-pushimo-dashboard::switch id="pm-h-{{ $key }}" name="checks[]" value="{{ $key }}" :on="$check['on']" :disabled="$off" />
                    @endif
                </li>
            @endforeach
        </ul>
        <ul class="pm-health__perks">
            @foreach (['Checked from outside your server', 'High priority alerts, even in quiet hours', 'Back up alert when it recovers', 'Not counted in your notifications'] as $perk)
                <li><x-pushimo-dashboard::icon name="check" :size="14" />{{ $perk }}</li>
            @endforeach
        </ul>
    </div>
    <button type="button" class="pm-more" data-toggle-more aria-expanded="false"><span>Show more</span><x-pushimo-dashboard::icon name="chevron-down" :size="16" /></button>
    @if (! $off)
        <noscript><x-pushimo-dashboard::button size="sm">Save changes</x-pushimo-dashboard::button></noscript>
    @endif
</section>
</x-pushimo-dashboard::form>
@if ($locked)
    <dialog class="pm-upgrade" data-upgrade aria-labelledby="pm-upgrade-title">
        <button type="button" class="pm-upgrade__close" data-upgrade-close aria-label="Close"><x-pushimo-dashboard::icon name="close" :size="18" /></button>
        <div class="pm-upgrade__hero"><span class="pm-upgrade__icon"><x-pushimo-dashboard::icon name="heartbeat" :size="30" /></span><span class="pm-pro"><x-pushimo-dashboard::icon name="sparkle" :size="11" />PRO</span></div>
        <h2 id="pm-upgrade-title">Know the moment your app goes down</h2>
        <p class="pm-upgrade__lede">An app that is down cannot warn you itself. Website Health Check watches it from outside, day and night, and tells you on your phone right away.</p>
        <ul class="pm-upgrade__list">
            @foreach ([
                'Checked every 5 minutes' => 'From Pushimo, not from your server, so it works even when your hosting fails.',
                'Instant down alert' => 'High priority, confirmed twice so you are not woken up for nothing.',
                'Back up alert' => 'Know when your app recovers and how long it was down.',
                'SSL and domain expiry reminders' => 'Days before your certificate or domain name expires, never after.',
            ] as $title => $text)
                <li><span class="pm-upgrade__tick"><x-pushimo-dashboard::icon name="check" :size="14" /></span><div><strong>{{ $title }}</strong><span>{{ $text }}</span></div></li>
            @endforeach
        </ul>
        <div class="pm-upgrade__actions"><x-pushimo-dashboard::button :href="$links['pricing']" variant="pro" size="lg" external>See website plans</x-pushimo-dashboard::button><button type="button" class="pm-upgrade__later" data-upgrade-close>Maybe later</button></div>
        <p class="pm-upgrade__note">1, 5 or 25 websites. It unlocks automatically after your purchase.</p>
    </dialog>
@endif
</div>
