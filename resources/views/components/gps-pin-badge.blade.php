@props([
    'latitude' => null,
    'longitude' => null,
    'ref' => '',
    'title' => '',
    'location' => '',
])

@if ($latitude !== null && $longitude !== null && $latitude !== '' && $longitude !== '')
    @php
        $latFormatted = number_format((float) $latitude, 6, '.', '');
        $lngFormatted = number_format((float) $longitude, 6, '.', '');
        $osmHref = "https://www.openstreetmap.org/?mlat={$latFormatted}&mlon={$lngFormatted}#map=17/{$latFormatted}/{$lngFormatted}";
    @endphp
    <a href="{{ $osmHref }}"
       target="_blank"
       rel="noopener noreferrer"
       @click.prevent="$dispatch('open-gps-preview', {
           ref: @js((string) $ref),
           title: @js((string) $title),
           location: @js((string) $location),
           lat: {{ (float) $latitude }},
           lng: {{ (float) $longitude }}
       })"
       {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#3F6AAE]/10 text-[#1A2F65] border border-[#3F6AAE]/30 hover:bg-[#1A2F65] hover:text-white transition whitespace-nowrap']) }}
       data-gps-badge="📍 View GPS Pin">
        <svg class="h-3.5 w-3.5 shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
        </svg>
        <span>View GPS Pin</span>
    </a>
@endif
