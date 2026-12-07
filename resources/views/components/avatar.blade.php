@props(['name' => '', 'src' => null, 'size' => 'md'])

@php
    $sizes = [
        'xs' => 'h-6 w-6 text-[9px]',
        'sm' => 'h-8 w-8 text-[10px]',
        'md' => 'h-9 w-9 text-[11px]',
        'lg' => 'h-14 w-14 text-sm',
        'xl' => 'h-20 w-20 text-xl',
    ];

    $sizeClasses = $sizes[$size] ?? $sizes['md'];

    $initials = collect(explode(' ', trim((string) $name)))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_substr($part, 0, 1))
        ->implode('');
@endphp

@if ($src)
    <img
        src="{{ $src }}"
        alt="{{ $name }}"
        {{ $attributes->merge(['class' => "shrink-0 rounded-full object-cover ring-1 ring-line {$sizeClasses}"]) }}
    >
@else
    <span
        {{ $attributes->merge(['class' => "inline-flex shrink-0 items-center justify-center rounded-full bg-surface-2 font-semibold tracking-wide text-muted ring-1 ring-line {$sizeClasses}"]) }}
        aria-hidden="true"
    >{{ mb_strtoupper($initials) }}</span>
@endif
