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
       {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#3F6AAE]/10 text-[#1A2F65] border border-[#3F6AAE]/30 hover:bg-[#1A2F65] hover:text-white transition whitespace-nowrap']) }}>
        📍 View GPS Pin
    </a>
@endif
