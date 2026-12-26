@extends('pushimo-dashboard::layout')
@section('title', 'Settings')
@section('lede', 'What your alerts say, when they arrive and on which phone.')
@section('content')
    @php($quiet = $preferences->quiet())
    @php($phones = $account['phones'] ?? [])
    <x-pushimo-dashboard::form action="settings.save" class="pm-settings">
        <section class="pm-card">
            <div class="pm-card__head"><h2><x-pushimo-dashboard::icon name="message" />Content</h2></div>
            <div class="pm-fields pm-fields--wide"><label>Name above each notification<input type="text" name="source" class="pm-input" maxlength="60" value="{{ $preferences->source() }}" placeholder="{{ config('pushimo.source') }}"></label></div>
            <div class="pm-opts">
                <div class="pm-opt"><div><label for="pm-errors">Show error messages</label><p>The text of an exception in the push. Values of database queries are always left out.</p></div><x-pushimo-dashboard::switch id="pm-errors" name="show_errors" value="1" :on="$preferences->showsErrors()" /></div>
                <div class="pm-opt"><div><label for="pm-people">Show names and e-mail addresses</label><p>Off, an alert says "User #42" and nothing more about your users.</p></div><x-pushimo-dashboard::switch id="pm-people" name="show_people" value="1" :on="$preferences->showsPeople()" /></div>
            </div>
        </section>
        <section class="pm-card">
            <div class="pm-card__head"><h2><x-pushimo-dashboard::icon name="moon" />Quiet hours</h2><x-pushimo-dashboard::switch id="pm-quiet" name="quiet[enabled]" value="1" aria-label="Quiet hours" :on="$quiet['enabled']" /></div>
            <p class="pm-help pm-help--top">Less urgent alerts are not sent during these hours. You still find them under Notifications. High priority alerts, such as errors, always arrive.</p>
            <div class="pm-fields">
                @foreach (['start' => 'From', 'end' => 'Until'] as $name => $label)
                    <label>{{ $label }}<select name="quiet[{{ $name }}]" class="pm-select">@for ($h = 0; $h < 24; $h++)<option value="{{ $h }}" @selected($quiet[$name] === $h)>{{ sprintf('%02d:00', $h) }}</option>@endfor</select></label>
                @endforeach
                <label>Silence<select name="quiet[level]" class="pm-select"><option value="normal" @selected($quiet['level'] === 'normal')>Normal and low priority</option><option value="low" @selected($quiet['level'] === 'low')>Low priority only</option></select></label>
            </div>
            <p class="pm-help">Hours use the time zone of your app ({{ config('app.timezone') }}).</p>
        </section>
        <section class="pm-card">
            <div class="pm-card__head"><h2><x-pushimo-dashboard::icon name="devices" />Which phones get what</h2></div>
            @if (count($phones) < 2)
                <p class="pm-help pm-help--top">{{ $connected ? 'Link a second phone in the Pushimo app to split your alerts, for example errors to the developer and new orders to the owner.' : 'Connect this app to choose phones.' }}</p>
            @else
                <input type="hidden" name="has_phones" value="1">
                <p class="pm-help pm-help--top">Pick no phone to send to all of them.</p>
                <div class="pm-phones">
                    @foreach ([Pushimo\LaravelDashboard\HealthCheck::GROUP => ['label' => 'Website Health Check', 'icon' => 'heartbeat']] + $catalog->groups() as $id => $group)
                        @php($chosen = $preferences->phones($id))
                        <fieldset class="pm-phones__row"><legend><x-pushimo-dashboard::icon :name="$group['icon']" :size="16" />{{ $group['label'] }}</legend><div class="pm-phones__opts">
                            @foreach ($phones as $phone)
                                <label class="pm-chip"><input type="checkbox" name="phones[{{ $id }}][]" value="{{ $phone['id'] }}" @checked(in_array($phone['id'], $chosen, true))><span><x-pushimo-dashboard::icon :name="$phone['platform'] === 'ios' ? 'apple' : 'android'" :size="14" />{{ $phone['name'] }}</span></label>
                            @endforeach
                        </div></fieldset>
                    @endforeach
                </div>
            @endif
        </section>
        <div class="pm-savebar pm-savebar--sticky"><x-pushimo-dashboard::button>Save settings</x-pushimo-dashboard::button></div>
    </x-pushimo-dashboard::form>
@endsection
