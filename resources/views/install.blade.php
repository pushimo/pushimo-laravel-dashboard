@extends('pushimo-dashboard::layout')
@section('title', 'One step left')
@section('lede', 'The dashboard needs its two tables.')
@section('content')
    <section class="pm-card">
        <p>Run this in your project, then reload the page:</p>
        <x-pushimo-dashboard::code>php artisan pushimo-dashboard:install</x-pushimo-dashboard::code>
        <p class="pm-help">Already done? Then your app can't reach its database right now.</p>
    </section>
@endsection
