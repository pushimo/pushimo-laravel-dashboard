@props(['href', 'external' => false])
<a class="pm-link" href="{{ $href }}" @if ($external) target="_blank" rel="noopener noreferrer" @endif>{{ $slot }}<x-pushimo-dashboard::icon :name="$external ? 'external' : 'arrow-right'" :size="13" /></a>
