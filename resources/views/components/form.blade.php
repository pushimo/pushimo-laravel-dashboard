@props(['action', 'confirm' => null])
<form method="post" action="{{ route('pushimo-dashboard.' . $action) }}" {{ $attributes }} @if ($confirm) data-confirm="{{ $confirm }}" @endif>@csrf{{ $slot }}</form>
