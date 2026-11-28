@php
    $maintenanceData = $maintenance ?? app(\App\Services\MaintenanceModeService::class)->getState();
    $maintenanceMessage = trim((string) ($maintenanceData['message'] ?? '')) !== ''
        ? $maintenanceData['message']
        : \App\Services\MaintenanceModeService::DEFAULT_MESSAGE;
    $formattedUpdatedAt = null;

    if (! empty($maintenanceData['updated_at'])) {
        try {
            $formattedUpdatedAt = \Illuminate\Support\Carbon::parse($maintenanceData['updated_at'])
                ->timezone(config('app.timezone', 'UTC'))
                ->format('M d, Y h:i A');
        } catch (\Throwable) {
            $formattedUpdatedAt = null;
        }
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Maintenance | e-Tugon — Barangay Dahican</title>
        <link rel="icon" type="image/png" href="{{ asset('images/etugon-icon-no-bg.png') }}">
        <x-pwa-meta />

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-900 min-h-screen flex flex-col">
        <!-- Top Emergency 911 Bar -->
        <div class="bg-[#991834] text-white px-4 py-2.5 text-center text-xs sm:text-[13px] font-medium leading-snug">
            Non-emergency barangay concerns only — for life-threatening emergencies, call 911 immediately.
        </div>

        <main class="flex-1 flex items-center justify-center px-4 py-10 sm:px-6">
            <section aria-labelledby="maintenance-heading"
                     class="w-full max-w-lg bg-white rounded-xl border border-slate-200 border-t-4 border-t-[#1A2F65] p-6 sm:p-8 shadow-sm">
                <!-- Brand Header Row -->
                <div class="flex flex-wrap items-center justify-between gap-3 pb-5 border-b border-slate-100">
                    <div class="flex items-center gap-3 min-w-0">
                        <img src="{{ asset('images/etugon-icon-no-bg.png') }}"
                             alt="e-Tugon"
                             class="h-10 w-10 object-contain shrink-0">
                        <div class="min-w-0">
                            <div class="text-base font-bold text-[#1A2F65] leading-tight">e-Tugon</div>
                            <div class="text-xs text-slate-500 mt-0.5">Barangay Dahican, City of Mati</div>
                        </div>
                    </div>

                    <span role="status"
                          class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-[#EAA635]/20 text-amber-900 border border-[#EAA635]/45">
                        MAINTENANCE
                    </span>
                </div>

                <h1 id="maintenance-heading" class="mt-6 text-xl sm:text-2xl font-bold text-[#1A2F65] leading-snug">
                    System Under Scheduled Maintenance
                </h1>

                <div class="mt-4 p-4 rounded-lg bg-amber-50 border border-[#EAA635]/45 text-slate-800 text-sm sm:text-[15px] font-medium leading-relaxed whitespace-pre-line">{{ $maintenanceMessage }}</div>

                <p class="mt-4 text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Thank you for your patience while we complete updates to Barangay Dahican's community service portal. Any drafts previously saved in your browser remain intact.
                </p>

                @if ($formattedUpdatedAt)
                    <p class="mt-2 text-xs text-slate-400">
                        Status updated {{ $formattedUpdatedAt }}
                    </p>
                @endif

                <div class="mt-6 flex flex-col sm:flex-row sm:items-center gap-3">
                    <button type="button"
                            onclick="window.location.reload()"
                            class="w-full sm:w-auto flex-1 inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 rounded-lg bg-[#1A2F65] text-white text-sm font-semibold hover:bg-[#3F6AAE] focus:outline-none focus:ring-2 focus:ring-[#3F6AAE] focus:ring-offset-2 transition">
                        Refresh Status
                    </button>
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                    <span>Protected under RA 10173 (Data Privacy Act of 2012)</span>
                    @auth
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit"
                                    class="font-medium text-slate-500 hover:text-[#1A2F65] underline-offset-4 hover:underline transition bg-transparent border-0 p-0 cursor-pointer">
                                Administrator Login (Switch Account)
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}"
                           class="font-medium text-slate-500 hover:text-[#1A2F65] underline-offset-4 hover:underline transition">
                            Administrator Login
                        </a>
                    @endauth
                </div>
            </section>
        </main>

        <footer class="py-4 px-4 text-center text-xs text-slate-500">
            e-Tugon &bull; Barangay Dahican Community Service System
        </footer>
    </body>
</html>
