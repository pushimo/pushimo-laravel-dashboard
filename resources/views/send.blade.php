@extends('pushimo-dashboard::layout')
@php
    use Pushimo\LaravelDashboard\ManualPush;
    $result = session('pushimo_sent');
@endphp
@section('title', 'Send a push')
@section('lede', 'Write a notification and send it right now. It counts as one of your notifications.')
@section('content')
    <div class="pm-dash">
        <div class="pm-dash__main">
            @if (is_array($result))
                <div class="pm-banner pm-banner--{{ $result['ok'] ? 'success' : 'danger' }}" role="{{ $result['ok'] ? 'status' : 'alert' }}">
                    <span class="pm-banner__icon"><x-pushimo-dashboard::icon :name="$result['ok'] ? 'check' : 'alert'" /></span>
                    <div class="pm-banner__body"><strong>{{ $result['ok'] ? 'Queued' : 'Failed: not sent' }}</strong><p>{{ $result['text'] }}@unless ($result['ok']) Your text is kept below.@endunless</p></div>
                    @if ($result['plans'])<div class="pm-banner__actions"><x-pushimo-dashboard::button :href="$links['pricing']" size="sm" external>See plans</x-pushimo-dashboard::button></div>@endif
                </div>
            @endif

            <x-pushimo-dashboard::form action="send.now" class="pm-card pm-send" data-send>
                <input type="hidden" name="id" value="{{ $form['id'] }}">
                <div class="pm-send__two">
                    <div class="pm-field">
                        <label for="pm-push-source">Source <em class="pm-req">*</em></label>
                        <input type="text" id="pm-push-source" name="source" class="pm-input" maxlength="{{ ManualPush::MAX['source'] }}" value="{{ $form['source'] }}" autocomplete="off" aria-describedby="pm-hint-source" required>
                        <p class="pm-hint" id="pm-hint-source">Groups your pushes in the app. Your last one is remembered.</p>
                    </div>
                    <div class="pm-field">
                        <label for="pm-push-priority">Priority</label>
                        <select id="pm-push-priority" name="priority" class="pm-select" aria-describedby="pm-hint-priority">@foreach (ManualPush::PRIORITIES as $value => $label)<option value="{{ $value }}" @selected($form['priority'] === $value)>{{ $label }}</option>@endforeach</select>
                        <p class="pm-hint" id="pm-hint-priority">High stands out on the phone.</p>
                    </div>
                </div>
                <div class="pm-field">
                    <label for="pm-push-title">Title <em class="pm-req">*</em></label>
                    <input type="text" id="pm-push-title" name="title" class="pm-input" maxlength="{{ ManualPush::MAX['title'] }}" value="{{ $form['title'] }}" autocomplete="off" aria-describedby="pm-hint-title" required>
                    <p class="pm-hint" id="pm-hint-title">The bold first line.</p>
                </div>
                <div class="pm-field">
                    <label for="pm-push-message">Message</label>
                    <textarea id="pm-push-message" name="message" class="pm-input" rows="4" maxlength="{{ ManualPush::MAX['message'] }}" aria-describedby="pm-hint-message">{{ $form['message'] }}</textarea>
                    <p class="pm-hint" id="pm-hint-message">The details, under the title.</p>
                </div>
                <div class="pm-send__two">
                    <div class="pm-field">
                        <label for="pm-push-url">Link</label>
                        <input type="url" id="pm-push-url" name="url" class="pm-input" maxlength="{{ ManualPush::MAX['url'] }}" value="{{ $form['url'] }}" autocomplete="off" aria-describedby="pm-hint-url" placeholder="https://">
                        <p class="pm-hint" id="pm-hint-url">Opens when you tap the push.</p>
                    </div>
                    <div class="pm-field">
                        <label for="pm-push-image">Image link</label>
                        <input type="url" id="pm-push-image" name="image_url" class="pm-input" maxlength="{{ ManualPush::MAX['image_url'] }}" value="{{ $form['image_url'] }}" autocomplete="off" aria-describedby="pm-hint-image" placeholder="https://">
                        <p class="pm-hint" id="pm-hint-image">A picture shown inside the push.</p>
                    </div>
                </div>
                <fieldset class="pm-field">
                    <legend>Send to</legend>
                    <div class="pm-send__to" data-to>
                        <label class="pm-chip"><input type="checkbox" data-all @checked(array_intersect(array_keys($phones), $form['devices']) === [])><span><x-pushimo-dashboard::icon name="devices" :size="15" />All phones</span></label>
                        @foreach ($phones as $id => $name)
                            <label class="pm-chip"><input type="checkbox" name="devices[]" value="{{ $id }}" @checked(in_array($id, $form['devices'], true))><span><x-pushimo-dashboard::icon name="phone" :size="15" />{{ $name }}</span></label>
                        @endforeach
                    </div>
                    <p class="pm-hint">@if ($phones)It also appears in Pushimo Desktop.@else No phone is linked yet. <a href="{{ $links['app'] }}" target="_blank" rel="noopener noreferrer">Link a phone</a>@endif</p>
                </fieldset>
                <div class="pm-send__foot">
                    <x-pushimo-dashboard::button icon="send">Send push</x-pushimo-dashboard::button>
                    <x-pushimo-dashboard::button variant="secondary" icon="todo" name="todo" value="1">Send as TODO</x-pushimo-dashboard::button>
                    <p class="pm-hint"><em class="pm-req">*</em> Required</p>
                </div>
            </x-pushimo-dashboard::form>

            <section class="pm-card pm-todo">
                <div>
                    <h2>What is "Send as TODO"?</h2>
                    <p>It sends the push with the source TODO. On your phone and desktop it becomes a task that stays on top until you complete it.</p>
                    <ol>
                        <li><i>1</i>Write a title, then click Send as TODO</li>
                        <li><i>2</i>It lands in TODO, always the first source</li>
                        <li><i>3</i>Tick it when it's done</li>
                    </ol>
                </div>
                <div class="pm-tasks" aria-hidden="true"><div class="pm-tasks__island"></div><div class="pm-tasks__head"><span><x-pushimo-dashboard::icon name="todo" :size="16" /></span>TODO<small>2</small></div><div><div class="pm-tasks__row"><i></i>Renew the server certificate</div><div class="pm-tasks__row"><i></i>Reply to Sarah about her refund</div><div class="pm-tasks__row is-done"><i><x-pushimo-dashboard::icon name="check" :size="11" /></i>Send the logo to the printer</div></div></div>
            </section>
        </div>
        <aside class="pm-dash__side">
            <x-pushimo-dashboard::phone preview label="A phone lock screen showing your push while you write it." :items="[[$form['source'], 'now', $form['title'] ?: 'Your title', $form['message'] ?: 'Your message']]" />
            <p class="pm-phone-caption">How it looks on your phone</p>
        </aside>
    </div>
@endsection
