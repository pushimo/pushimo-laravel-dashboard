@props(['name', 'size' => 18])
<svg {{ $attributes->class([$name === 'logo' ? 'pi-logo' : 'pi']) }} width="{{ $size }}" height="{{ $size }}" aria-hidden="true" focusable="false"><use href="#{{ $name === 'logo' ? 'logo-mark' : 'i-' . $name }}"/></svg>
