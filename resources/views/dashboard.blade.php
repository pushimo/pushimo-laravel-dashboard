@extends('pushimo-dashboard::layout')
@section('title', 'Dashboard')
@section('lede', $connected ? 'Your connection, plan and latest notifications at a glance.' : 'Get a push on your phone when something important happens in your Laravel app.')
@section('content')
    <div class="pm-dash">
        <div class="pm-dash__main">
            @include($connected ? 'pushimo-dashboard::connected' : 'pushimo-dashboard::connect')
        </div>
        <aside class="pm-dash__side">
            <x-pushimo-dashboard::phone live label="A phone lock screen with example notifications: a failed job, a new user and a failed backup." :items="[
                [$app, 'now', 'Job failed: SendInvoice', 'Connection to the mail server timed out. Queue: mail'],
                [$app, '2m ago', 'New user', 'User #1042'],
                [$app, '5m ago', 'Scheduled task failed: backup:run', 'It ended with exit code 1.'],
                [$app, 'now', 'Payment received', 'Invoice #2041: $290.00'],
                [$app, 'now', 'Database slow', 'A query took 4.2 seconds.'],
            ]" />
            <p class="pm-phone-caption">Example notifications from your app</p>
        </aside>
    </div>
@endsection
