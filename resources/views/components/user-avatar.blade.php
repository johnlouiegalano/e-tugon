@props([
    'user',
    'size' => 'md',
])

@php
    $sizeClasses = match ($size) {
        'sm' => 'w-7 h-7 text-xs',
        'lg' => 'w-20 h-20 text-2xl ring-4 ring-white shadow-md',
        default => 'w-9 h-9 text-sm',
    };
@endphp

@if ($user->avatar_url)
    <img src="{{ $user->avatar_url }}"
         alt="{{ $user->name }}"
         {{ $attributes->merge(['class' => "{$sizeClasses} rounded-full object-cover bg-white shrink-0"]) }}>
@else
    <span {{ $attributes->merge(['class' => "{$sizeClasses} rounded-full bg-[#EAA635] text-[#1A2F65] font-bold inline-flex items-center justify-center select-none shrink-0"]) }}>
        {{ $user->initials() }}
    </span>
@endif
