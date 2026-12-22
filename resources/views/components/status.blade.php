@props(['status'])
@php([$text, $tone, $icon] = ['sent' => ['Sent', 'success', 'check'], 'failed' => ['Failed', 'danger', 'alert']][$status] ?? ['Skipped', 'neutral', 'arrow-right'])
<x-pushimo-dashboard::pill :tone="$tone" :icon="$icon">{{ $text }}</x-pushimo-dashboard::pill>
