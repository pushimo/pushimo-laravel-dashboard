@extends('pushimo-dashboard::layout')
@section('title', 'Notifications')
@section('lede', 'Everything this app sent, newest first. The last ' . number_format((int) config('pushimo-dashboard.history', 1000)) . ' are kept: titles and results only, never the text.')
@section('content')
    <form method="get" class="pm-filters" role="search">
        <label class="pm-sr" for="pm-q">Search titles</label>
        <span class="pm-search"><x-pushimo-dashboard::icon name="search" :size="16" /><input type="search" id="pm-q" name="q" class="pm-input" value="{{ $filter['q'] }}" placeholder="Search titles…"></span>
        @foreach (['status' => ['Status', \Pushimo\LaravelDashboard\Http\Controllers\NotificationsController::STATUSES], 'group' => ['Event', $groups], 'days' => ['Period', \Pushimo\LaravelDashboard\Http\Controllers\NotificationsController::PERIODS]] as $name => [$label, $options])
            <label class="pm-sr" for="pm-f-{{ $name }}">{{ $label }}</label>
            <select id="pm-f-{{ $name }}" name="{{ $name }}" class="pm-select">@foreach ($options as $value => $text)<option value="{{ $value }}" @selected($filter[$name] === (string) $value)>{{ $text }}</option>@endforeach</select>
        @endforeach
        <x-pushimo-dashboard::button variant="secondary" size="sm">Filter</x-pushimo-dashboard::button>
        @if ($filtered)<a class="pm-link" href="{{ route('pushimo-dashboard.notifications') }}">Reset</a>@endif
    </form>
    <section class="pm-card pm-card--flush">
        @if ($rows->isEmpty())
            <div class="pm-empty"><span class="pm-empty__icon"><x-pushimo-dashboard::icon name="inbox" :size="22" /></span><h3>{{ $filtered ? 'Nothing matches these filters' : 'No notifications yet' }}</h3><p>Notifications appear here as soon as an event you turned on happens, or your code sends one.</p></div>
        @else
            <div class="pm-table-wrap"><table class="pm-table">
                <thead><tr><th scope="col">Notification</th><th scope="col">Status</th><th scope="col">Details</th><th scope="col" class="pm-num">Phones</th><th scope="col">When</th></tr></thead>
                <tbody>
                @foreach ($rows as $row)
                    @php($detail = $row->status === 'sent' ? ($row->devices === 0 ? 'Accepted, but no phone is linked' : 'Accepted by Pushimo') : \Pushimo\LaravelDashboard\Support\Text::reason($row->reason))
                    <tr>
                        <td><div class="pm-cell-title"><span class="pm-feed__icon"><x-pushimo-dashboard::icon :name="$catalog->icon($row->event)" :size="15" /></span><div><strong title="{{ $row->title }}">{{ $row->title }}</strong><span class="pm-muted">{{ $catalog->about($row->event, $row->title) }}</span></div></div></td>
                        <td><x-pushimo-dashboard::status :status="$row->status" /></td>
                        <td class="pm-detail" title="{{ $detail }}">{{ $detail }}</td>
                        <td class="pm-num">{{ $row->devices ?? '—' }}</td>
                        <td class="pm-nowrap"><x-pushimo-dashboard::time :at="$row->created_at" /></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </section>
    @if ($rows->hasPages())
        <nav class="pm-pager" aria-label="Pages">
            <span class="pm-muted">{{ $rows->firstItem() }}–{{ $rows->lastItem() }} of {{ number_format($rows->total()) }}</span>
            <span class="pm-pager__links">
                @if (! $rows->onFirstPage())<x-pushimo-dashboard::button :href="$rows->previousPageUrl()" variant="secondary" size="sm" icon="arrow-left">Previous</x-pushimo-dashboard::button>@endif
                <span class="pm-pager__page">Page {{ $rows->currentPage() }} of {{ $rows->lastPage() }}</span>
                @if ($rows->hasMorePages())<x-pushimo-dashboard::button :href="$rows->nextPageUrl()" variant="secondary" size="sm">Next</x-pushimo-dashboard::button>@endif
            </span>
        </nav>
    @endif
    @if ($rows->total() > 0)
        <div class="pm-actions-row"><x-pushimo-dashboard::form action="notifications.clear" confirm="Delete the notification history of this app?"><x-pushimo-dashboard::button variant="danger-ghost" size="sm" icon="trash">Clear history</x-pushimo-dashboard::button></x-pushimo-dashboard::form></div>
    @endif
@endsection
