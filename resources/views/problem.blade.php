@php
    $problem = match ($account['error'] ?? null) {
        'auth' => ['danger', 'Pushimo no longer accepts your API key', $connection->managedByEnv() ? 'Alerts are stopped. Put a new key in PUSHIMO_API_KEY in your .env file.' : 'Alerts are stopped. Disconnect below, then paste a new key. Your events and settings are kept.', 'Get a new key', $links['keys']],
        'suspended' => ['danger', 'Your Pushimo account is locked', 'Alerts are stopped. Write to us and we will help you.', 'Contact support', $links['contact']],
        'quota' => ['danger', 'Your notification limit is reached', 'New alerts start again when the period resets, or right away with a bigger plan.', 'See plans', $account['upgrade'] ?? $links['pricing']],
        'network' => ['warning', 'Pushimo can\'t be reached right now', isset($account['checked']) ? 'These numbers are from ' . \Illuminate\Support\Carbon::createFromTimestamp($account['checked'])->diffForHumans() . '.' : 'Check that this server may open connections to api.pushimo.com.', 'Service status', $links['status']],
        default => null,
    };
@endphp
@if ($problem)
    <div class="pm-banner pm-banner--{{ $problem[0] }}" role="alert">
        <span class="pm-banner__icon"><x-pushimo-dashboard::icon :name="$problem[0] === 'danger' ? 'pause' : 'alert'" /></span>
        <div class="pm-banner__body"><strong>{{ $problem[1] }}</strong><p>{{ $problem[2] }}</p></div>
        <div class="pm-banner__actions"><x-pushimo-dashboard::button :href="$problem[4]" size="sm" external>{{ $problem[3] }}</x-pushimo-dashboard::button></div>
    </div>
@endif
