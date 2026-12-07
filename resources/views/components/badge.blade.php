@props(['variant' => 'neutral'])

@php
    $variants = [
        'success' => 'badge-success',
        'warning' => 'badge-warning',
        'danger' => 'badge-danger',
        'info' => 'badge-info',
        'neutral' => 'badge-neutral',
    ];

    $variantClass = $variants[$variant] ?? $variants['neutral'];
@endphp

<span {{ $attributes->merge(['class' => "badge {$variantClass}"]) }}>{{ $slot }}</span>
