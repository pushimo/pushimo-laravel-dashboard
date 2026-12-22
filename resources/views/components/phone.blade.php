@props(['items', 'label'])
<figure class="pm-phone" aria-label="{{ $label }}">
    <div class="pm-phone__frame"><div class="pm-phone__screen pm-lock">
        <div class="pm-statusbar" aria-hidden="true"><span>9:41</span><span class="pm-statusbar__icons"><svg width="18" height="12"><use href="#i-signal"/></svg><svg width="16" height="12"><use href="#i-wifi"/></svg><svg width="27" height="12"><use href="#i-battery"/></svg></span></div>
        <div class="pm-phone__island" aria-hidden="true"></div>
        <div class="pm-lock__clock" aria-hidden="true"><x-pushimo-dashboard::icon name="lock" :size="14" class="pm-lock__lock" /><span class="pm-lock__date">{{ now()->format('l, F j') }}</span><span class="pm-lock__time">9:41</span></div>
        <ol class="pm-lock__stack">
            @foreach ($items as $n)
                <li class="pm-notif"><span class="pm-notif__icon"><svg width="100%" height="100%" aria-hidden="true"><use href="#logo-mark"/></svg></span><div class="pm-notif__body"><div class="pm-notif__top"><span class="pm-notif__app">{{ $n[0] }}</span><span class="pm-notif__time">{{ $n[1] }}</span></div><p class="pm-notif__title">{{ $n[2] }}</p><p class="pm-notif__text">{{ $n[3] }}</p></div></li>
            @endforeach
        </ol>
        <div class="pm-phone__home" aria-hidden="true"></div>
    </div></div>
</figure>
