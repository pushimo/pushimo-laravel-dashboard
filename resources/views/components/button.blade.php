@props(['href' => null, 'variant' => 'primary', 'icon' => null, 'size' => null, 'external' => false])
@php($class = 'pm-btn pm-btn--' . $variant . ($size ? ' pm-btn--' . $size : ''))
@if ($href)
<a {{ $attributes->class($class) }} href="{{ $href }}" @if ($external) target="_blank" rel="noopener noreferrer" @endif>@if ($icon)<x-pushimo-dashboard::icon :name="$icon" :size="16" />@endif<span>{{ $slot }}</span>@if ($external)<x-pushimo-dashboard::icon name="external" :size="14" class="pm-btn__ext" />@endif</a>
@else
<button {{ $attributes->class($class)->merge(['type' => 'submit']) }}>@if ($icon)<x-pushimo-dashboard::icon :name="$icon" :size="16" />@endif<span>{{ $slot }}</span></button>
@endif
