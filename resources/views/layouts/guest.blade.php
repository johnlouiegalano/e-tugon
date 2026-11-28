@props(['maxWidth' => 'sm:max-w-md'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>e-Tugon | Barangay Dahican</title>
        <link rel="icon" type="image/png" href="{{ asset('images/etugon-icon-no-bg.png') }}">
        <x-pwa-meta />

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased bg-slate-50">
        <div class="min-h-screen flex flex-col justify-center items-center px-4 py-8 sm:px-6 bg-slate-50">
            <div class="flex flex-col items-center text-center">
                <a href="/" class="inline-flex items-center rounded-lg focus:outline-none focus:ring-2 focus:ring-etugon-blue focus:ring-offset-2">
                    <x-application-logo class="h-14 w-auto" />
                </a>
                <span class="mt-2 text-xs font-semibold uppercase tracking-[0.14em] text-[#1A2F65]/80">
                    Barangay Dahican &bull; City of Mati
                </span>
            </div>

            <div class="w-full {{ $maxWidth }} mt-6 p-6 sm:p-8 bg-white rounded-xl border border-slate-200 border-t-4 border-t-[#1A2F65] shadow-sm overflow-hidden">
                {{ $slot }}
            </div>

            <p class="w-full {{ $maxWidth }} mt-5 px-2 text-center text-xs text-slate-500 leading-relaxed">
                Protected under the Data Privacy Act of 2012 (RA 10173) &bull; Non-emergency portal — call <strong class="font-semibold text-[#991834]">911</strong> for emergencies.
            </p>
        </div>
    </body>
</html>
