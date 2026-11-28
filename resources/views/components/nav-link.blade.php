@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-1 pt-1 border-b-2 border-etugon-navy text-sm font-semibold leading-5 text-etugon-navy focus:outline-none focus:border-etugon-blue transition duration-150 ease-in-out'
            : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium leading-5 text-gray-500 hover:text-etugon-navy hover:border-etugon-blue/40 focus:outline-none focus:text-etugon-navy focus:border-etugon-blue/40 transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
