@props(['tone' => 'neutral', 'icon' => null])
<span class="pm-pill pm-pill--{{ $tone }}">@if ($icon)<x-pushimo-dashboard::icon :name="$icon" :size="13" />@endif{{ $slot }}</span>
