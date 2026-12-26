@extends('pushimo-dashboard::layout')
@section('title', 'Events')
@section('lede', 'Choose what your app tells you about. Each switch is saved at once.')
@section('content')
    @if (! $connected)
        <div class="pm-banner pm-banner--info"><span class="pm-banner__icon"><x-pushimo-dashboard::icon name="info" /></span><div class="pm-banner__body"><strong>Not connected yet</strong><p>You can choose events now. Alerts start once an API key is connected.</p></div><div class="pm-banner__actions"><x-pushimo-dashboard::button :href="route('pushimo-dashboard.home')" size="sm">Connect</x-pushimo-dashboard::button></div></div>
    @endif
    @include('pushimo-dashboard::health')
    <x-pushimo-dashboard::form action="events.save" data-events>
        <section class="pm-card pm-ints">
            <header class="pm-ints__head"><div><h2>Choose your events</h2><p>Open a group to choose its notifications.</p></div><button type="button" class="pm-ints__all" data-all>Show all</button></header>
            @foreach ($catalog->groups() as $id => $group)
                @php($list = $events[$id] ?? [])
                @php($on = count(array_filter($list, fn ($e) => $catalog->isOn($e->key))))
                <section @class(['pm-int', 'has-on' => $on > 0, 'is-expanded' => $loop->first || ($id === 'custom' && $list === [])]) data-group>
                    <div class="pm-int__head" data-head>
                        <span class="pm-int__icon"><x-pushimo-dashboard::icon :name="$group['icon']" /></span>
                        <h3 class="pm-int__name">{{ $group['label'] }}</h3>
                        <span class="pm-int__count" data-count>{{ $list === [] ? 'None yet' : $on . ' of ' . count($list) . ' on' }}</span>
                        <button type="button" class="pm-int__toggle" data-toggle aria-expanded="{{ $loop->first || ($id === 'custom' && $list === []) ? 'true' : 'false' }}" aria-controls="pm-group-{{ $id }}" aria-label="Show {{ $group['label'] }}"><x-pushimo-dashboard::icon name="chevron-down" /></button>
                    </div>
                    <div class="pm-int__panel" id="pm-group-{{ $id }}">
                        <p class="pm-int__desc">{{ $group['description'] }}</p>
                        @if ($list !== [])
                            <ul class="pm-events__list">
                                @foreach ($list as $event)
                                    <li class="pm-event"><div class="pm-event__text"><label for="ev-{{ $loop->parent->index }}-{{ $loop->index }}" class="pm-event__title">{{ $event->label }} @if ($event->priority === 'high')<span class="pm-tag">High priority</span>@endif</label><p class="pm-event__desc">{{ $event->description }}</p></div>
                                        <x-pushimo-dashboard::switch id="ev-{{ $loop->parent->index }}-{{ $loop->index }}" name="events[]" value="{{ $event->key }}" :on="$catalog->isOn($event->key)" /></li>
                                @endforeach
                            </ul>
                        @else
                            <p class="pm-help">Add an event or a model to <code>config/pushimo-dashboard.php</code> and its switch appears here:</p>
<x-pushimo-dashboard::code>'events' => [
    'new-order' => [
        'event' => App\Events\OrderPlaced::class,
        'title' => 'New order #{order.id}',
        'message' => '{order.items_count} items, €{order.total}',
    ],
],</x-pushimo-dashboard::code>
                        @endif
                    </div>
                </section>
            @endforeach
        </section>
        <noscript><div class="pm-savebar"><x-pushimo-dashboard::button>Save changes</x-pushimo-dashboard::button></div></noscript>
    </x-pushimo-dashboard::form>
    <section class="pm-card pm-request">
        <span class="pm-request__icon" aria-hidden="true"><x-pushimo-dashboard::icon name="plus" :size="22" /></span>
        <div class="pm-request__text"><h3>Missing an event?</h3><p>Tell us what you would like to hear about. We add new events all the time.</p></div>
        <x-pushimo-dashboard::button :href="$links['feature']" class="pm-request__btn" external>Suggest an event</x-pushimo-dashboard::button>
    </section>
@endsection
