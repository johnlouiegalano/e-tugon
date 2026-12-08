@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-l-4 border-etugon-navy text-start text-base font-semibold text-etugon-navy bg-etugon-blue/10 focus:outline-none focus:text-etugon-navy focus:bg-etugon-blue/15 focus:border-etugon-blue transition duration-150 ease-in-out'
            : 'block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-gray-600 hover:text-etugon-navy hover:bg-slate-50 hover:border-slate-300 focus:outline-none focus:text-etugon-navy focus:bg-slate-50 focus:border-slate-300 transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
