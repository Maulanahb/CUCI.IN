@props([
    'status',
    'size' => 'md',
    'dot' => false,
])

@php
    $tone = match ($status) {
        'Lunas' => 'success',
        'DP', 'Perlu Refund', 'Menunggu Verifikasi' => 'warning',
        'Dibatalkan' => 'neutral',
        default => 'danger',
    };
@endphp

<x-ui.badge :tone="$tone" :size="$size" :dot="$dot" {{ $attributes }}>
    {{ $status }}
</x-ui.badge>
