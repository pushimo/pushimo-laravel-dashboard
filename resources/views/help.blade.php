@extends('pushimo-dashboard::layout')
@section('title', 'Help')
@section('lede', 'Guides, apps and a direct line to us.')
@section('content')
    <div class="pm-help-grid">
        @foreach ([
            ['book', 'Documentation', 'Every feature, step by step', 'docs'],
            ['zap', 'Laravel guide', 'Send your first push from code', 'guide'],
            ['phone', 'Phone app', 'Receive alerts on your phone', 'app'],
            ['devices', 'Pushimo Desktop', 'Receive on Mac and Windows', 'desktop'],
            ['card', 'Plans', 'More notifications and phones', 'pricing'],
            ['github', 'GitHub', 'Source code and issues', 'github'],
        ] as [$icon, $title, $text, $link])
            <a class="pm-help-link" href="{{ $links[$link] }}" target="_blank" rel="noopener noreferrer"><span class="pm-feed__icon"><x-pushimo-dashboard::icon :name="$icon" /></span><span><strong>{{ $title }}</strong><span>{{ $text }}</span></span></a>
        @endforeach
    </div>
    <div class="pm-support">
        <section class="pm-card">
            <div class="pm-card__head"><h2><x-pushimo-dashboard::icon name="terminal" />Send from your own code</h2></div>
            <p>The Pushimo package for Laravel is already installed, with the key connected here:</p>
<x-pushimo-dashboard::code>use Pushimo\Facades\Pushimo;

Pushimo::send(
    title: 'Website Alert',
    message: 'Your website is down!'
);</x-pushimo-dashboard::code>
            <p class="pm-help">These pushes appear under Notifications too. The <a href="{{ $links['guide'] }}" target="_blank" rel="noopener noreferrer">Laravel guide</a> shows Laravel notifications, queues and tests.</p>
        </section>
        <section class="pm-card pm-support__idea">
            <span class="pm-support__icon pm-support__icon--violet"><x-pushimo-dashboard::icon name="mail" :size="22" /></span>
            <h2 class="pm-card__title">Need a hand?</h2>
            <p>Write to <a href="mailto:{{ \Pushimo\LaravelDashboard\Support\Links::EMAIL }}">{{ \Pushimo\LaravelDashboard\Support\Links::EMAIL }}</a>, or tell us which event you miss.</p>
            <x-pushimo-dashboard::button :href="$links['contact']" external>Contact us</x-pushimo-dashboard::button>
        </section>
        <section class="pm-card pm-card--compact pm-support__info">
            <h2 class="pm-card__title">When you write to us</h2>
            <p class="pm-muted">Add these lines. They contain no keys or personal data.</p>
            <dl class="pm-dl">@foreach ($environment as $name => $value)<dt>{{ $name }}</dt><dd>{{ $value }}</dd>@endforeach</dl>
        </section>
    </div>
@endsection
