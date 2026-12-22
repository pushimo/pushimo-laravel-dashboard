@props(['at'])
<time datetime="{{ $at->toIso8601String() }}" title="{{ $at->format('Y-m-d H:i:s') }}">{{ $at->diffInSeconds(now()) < 60 ? 'just now' : $at->diffForHumans() }}</time>
