@props(['status'])

@php
    $labels = [
        'new' => 'Baru',
        'processing' => 'Diproses',
        'ready' => 'Siap',
        'done' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];
    $variants = [
        'new' => 'warning',
        'processing' => 'warning',
        'ready' => 'success',
        'done' => 'success',
        'cancelled' => 'neutral',
    ];
@endphp

<x-status-badge :variant="$variants[$status] ?? 'neutral'">{{ $labels[$status] ?? $status }}</x-status-badge>