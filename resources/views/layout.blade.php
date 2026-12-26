@php
    use Pushimo\LaravelDashboard\Http\Controllers\AssetController;
    $error = $account['error'] ?? null;
    $nav = ['home' => 'Dashboard', 'events' => 'Events', 'send' => 'Send a push', 'notifications' => 'Notifications', 'settings' => 'Settings', 'help' => 'Help'];
    $next = $theme === 'dark' ? 'light' : 'dark';
@endphp
<!DOCTYPE html>
<html lang="en" data-theme="{{ $theme }}" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · Pushimo</title>
    <link rel="icon" type="image/svg+xml" href="{{ AssetController::url('icon') }}">
    <link rel="stylesheet" href="{{ AssetController::url('style') }}">
    <script src="{{ AssetController::url('script') }}" defer></script>
</head>
<body>
@include('pushimo-dashboard::sprite')
<div class="pushimo-app" data-theme="{{ $theme }}">
    <header class="pm-header">
        <a class="pm-brand" href="{{ route('pushimo-dashboard.home') }}"><x-pushimo-dashboard::icon name="logo" :size="30" /><span>Pushimo</span><small>Laravel</small></a>
        <div class="pm-header__end">
            @if (! $connected)
                <x-pushimo-dashboard::pill>Not connected</x-pushimo-dashboard::pill>
            @elseif (in_array($error, ['auth', 'suspended', 'quota'], true))
                <x-pushimo-dashboard::pill tone="danger" icon="pause">{{ ['auth' => 'Key not accepted', 'suspended' => 'Account locked', 'quota' => 'Limit reached'][$error] }}</x-pushimo-dashboard::pill>
            @elseif ($error)
                <x-pushimo-dashboard::pill tone="warning" icon="alert">Pushimo unreachable</x-pushimo-dashboard::pill>
            @else
                <x-pushimo-dashboard::pill tone="success" icon="check">Connected</x-pushimo-dashboard::pill>
            @endif
            <x-pushimo-dashboard::form action="theme" data-theme-form>
                <input type="hidden" name="theme" value="{{ $next }}">
                <button type="submit" class="pm-theme" title="Switch to {{ $next }} mode" aria-label="Switch to {{ $next }} mode"><x-pushimo-dashboard::icon name="sun" :size="17" class="pm-theme__sun" /><x-pushimo-dashboard::icon name="moon" :size="17" class="pm-theme__moon" /></button>
            </x-pushimo-dashboard::form>
        </div>
    </header>
    <nav class="pm-nav" aria-label="Pushimo">
        @foreach ($connected ? $nav : array_diff_key($nav, ['send' => 1]) as $name => $label)
            @php($active = request()->routeIs('pushimo-dashboard.' . $name))
            <a href="{{ route('pushimo-dashboard.' . $name) }}" class="pm-nav__item{{ $active ? ' is-active' : '' }}" @if ($active) aria-current="page" @endif>@if ($name === 'events')<x-pushimo-dashboard::icon name="zap" :size="16" class="pm-nav__icon" />@endif{{ $label }}</a>
        @endforeach
    </nav>
    <main class="pm-main">
        @if ($toast = session('pushimo_toast'))
            <div class="pm-toast pm-toast--{{ $toast['tone'] }}" role="status" data-toast><x-pushimo-dashboard::icon :name="$toast['tone'] === 'success' ? 'check' : 'alert'" :size="16" /><span>{{ $toast['text'] }}</span></div>
        @endif
        @includeWhen($connected, 'pushimo-dashboard::problem')
        <div class="pm-pagehead">
            <h1 class="pm-title">@yield('title')</h1>
            <p class="pm-lede">@yield('lede')</p>
        </div>
        @yield('content')
    </main>
    <footer class="pm-footer">
        <span>Pushimo for Laravel {{ $version }}</span>
        @foreach (['docs' => 'Documentation', 'download' => 'Get the apps', 'contact' => 'Contact', 'status' => 'Status', 'github' => 'GitHub'] as $key => $label)
            <a href="{{ $links[$key] }}" target="_blank" rel="noopener noreferrer">{{ $label }}</a>
        @endforeach
    </footer>
</div>
</body>
</html>
