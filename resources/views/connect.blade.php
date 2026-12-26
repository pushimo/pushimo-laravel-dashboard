@if ($connection->isUnreadable())
    <div class="pm-banner pm-banner--warning" role="alert">
        <span class="pm-banner__icon"><x-pushimo-dashboard::icon name="lock" /></span>
        <div class="pm-banner__body"><strong>Paste your API key again</strong><p>The saved key can't be read any more, because the APP_KEY of this app changed. Your events and settings are kept.</p></div>
    </div>
@endif
<section class="pm-card pm-hero">
    <span class="pm-hero__mark"><x-pushimo-dashboard::icon name="logo" :size="44" /></span>
    <h2 class="pm-hero__title">Connect this app to Pushimo</h2>
    <p class="pm-hero__text">Get a one-time code in your Pushimo dashboard and paste it here, or paste an API key. It is free and takes less than a minute.</p>
    <x-pushimo-dashboard::form action="connect" class="pm-manual__form" autocomplete="off">
        <label for="pm-key" class="pm-label">Code or API key</label>
        <div class="pm-inline">
            <input type="password" id="pm-key" name="api_key" class="pm-input" autocomplete="off" spellcheck="false" placeholder="pcc_…  /  pak_live_…" aria-describedby="pm-key-help" required>
            <x-pushimo-dashboard::button icon="link">Connect</x-pushimo-dashboard::button>
        </div>
        <p class="pm-help" id="pm-key-help">A code gives this app its own API key. The key is checked, then stored encrypted in your own database.</p>
    </x-pushimo-dashboard::form>
    <div class="pm-hero__actions">
        <x-pushimo-dashboard::button :href="$links['code']" variant="secondary" icon="key" external>Get my code</x-pushimo-dashboard::button>
        <x-pushimo-dashboard::button :href="$links['signup']" variant="ghost" external>Create a free account</x-pushimo-dashboard::button>
    </div>
</section>
<section class="pm-card">
    <div class="pm-card__head"><h2>Setup guide</h2><span class="pm-muted">About 2 minutes</span></div>
    <ol class="pm-steps">
        @foreach ([
            ['Create your Pushimo account', 'Free, no card needed.', $links['signup'], 'Sign up', true],
            ['Install the app and link your phone', 'Enter your User Key in the Pushimo app. It only links phones.', $links['app'], 'Get the app', true],
            ['Paste your code', 'Get it under Sites & shops, for the address of this app. An API key works too.', $links['code'], 'Get a code', true],
            ['Choose your events', 'Errors, failed jobs, logins, or your own events.', route('pushimo-dashboard.events'), 'Open events', false],
        ] as $i => $step)
            <li class="pm-step"><span class="pm-step__num">{{ $i + 1 }}</span><div><strong>{{ $step[0] }}</strong><p>{{ $step[1] }}</p></div><x-pushimo-dashboard::link :href="$step[2]" :external="$step[4]">{{ $step[3] }}</x-pushimo-dashboard::link></li>
        @endforeach
    </ol>
</section>
<section class="pm-card">
    <div class="pm-card__head"><h2>Prefer .env?</h2></div>
    <p>Set the key there instead. It always wins over a key pasted here, which suits servers you deploy automatically.</p>
    <x-pushimo-dashboard::code>PUSHIMO_API_KEY=pak_live_your_key</x-pushimo-dashboard::code>
</section>
