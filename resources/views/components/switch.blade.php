@props(['on' => false])
<span class="pm-switch"><input type="checkbox" role="switch" {{ $attributes }} @checked($on)><span class="pm-switch__track" aria-hidden="true"></span></span>
