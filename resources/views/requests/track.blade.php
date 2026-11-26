<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>e-Tugon | Public Request Tracker</title>
        <link rel="icon" type="image/png" href="{{ asset('images/etugon-icon-no-bg.png') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50 text-gray-900 min-h-screen flex flex-col">
        @php
            $reportUrl = auth()->check() ? route('dashboard') : route('login');
            $searchedRef = trim((string) request('ref', ''));
            $hasSearch = request()->filled('ref');

            // Mask exact street/house address details in compliance with RA 10173 while preserving general Purok / Sitio context.
            $maskPublicLocation = static function (?string $rawLocation): string {
                $location = trim((string) $rawLocation);
                if ($location === '') {
                    return 'Barangay Dahican (Masked for privacy)';
                }

                if (preg_match('/((?:Purok|Sitio)\s+[A-Za-z0-9]+(?:\s*[-–]\s*[^,]+)?)/i', $location, $matches)) {
                    return trim($matches[1]) . ', Brgy. Dahican';
                }

                return 'Barangay Dahican (Exact address masked for privacy)';
            };

            // Mask personal staff/responder names to organizational roles on the public tracker.
            $maskPublicActorRole = static function ($user): string {
                $roleName = $user?->role?->role_name;

                return match ($roleName) {
                    'Barangay Staff' => 'Barangay Staff',
                    'Tanod / Crew' => 'Barangay Tanod / Crew',
                    'Barangay Official' => 'Barangay Official',
                    'Administrator' => 'Barangay Administration',
                    default => 'Barangay Personnel',
                };
            };

            $statusMetaMap = [
                'Received' => [
                    'badge' => 'bg-[#EAA635]/20 text-amber-900 border border-[#EAA635]/40',
                    'dot' => 'bg-[#EAA635]',
                    'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
                    'next' => 'Barangay Dahican desk staff are reviewing your report to verify details, set priority, and dispatch an available Tanod / Crew.',
                ],
                'Assigned' => [
                    'badge' => 'bg-[#3F6AAE]/15 text-[#3F6AAE] border border-[#3F6AAE]/30',
                    'dot' => 'bg-[#3F6AAE]',
                    'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                    'next' => 'A Barangay Tanod / Crew member has been assigned with field instructions and is scheduled to inspect your reported area.',
                ],
                'In Progress' => [
                    'badge' => 'bg-[#3F6AAE]/15 text-[#1A2F65] border border-[#3F6AAE]/40',
                    'dot' => 'bg-[#3F6AAE]',
                    'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
                    'next' => 'Barangay responders are actively working on-site. Once completed, an "After" photo proof will be uploaded and the ticket will be marked Resolved.',
                ],
                'Resolved' => [
                    'badge' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                    'dot' => 'bg-emerald-600',
                    'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
                    'next' => 'This concern has been marked Resolved by barangay responders. Review the Before & After photos and activity log below for completion details.',
                ],
                'Unable to Complete' => [
                    'badge' => 'bg-[#991834]/10 text-[#991834] border border-[#991834]/30',
                    'dot' => 'bg-[#991834]',
                    'icon' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
                    'next' => 'Field responders noted that this request could not be completed at this time. Review the activity log remarks below — Barangay Staff can reopen the ticket if conditions change.',
                ],
                'Rejected' => [
                    'badge' => 'bg-[#991834]/10 text-[#991834] border border-[#991834]/30',
                    'dot' => 'bg-[#991834]',
                    'icon' => 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z',
                    'next' => 'This request was closed by Barangay Staff. Review the activity log remarks below or submit a new concern with updated details if needed.',
                ],
            ];

            $ticketMeta = $ticket ? ($statusMetaMap[$ticket->status] ?? $statusMetaMap['Received']) : null;
            $isClosedException = $ticket && in_array($ticket->status, ['Unable to Complete', 'Rejected'], true);
            $progressStages = ['Received', 'Assigned', 'In Progress', 'Resolved'];
            $currentStageIndex = $ticket ? array_search($ticket->status, $progressStages, true) : false;

            $sortedHistory = $ticket
                ? $ticket->statusHistory
                    ->sortByDesc(fn ($item) => [
                        $item->changed_at ? \Illuminate\Support\Carbon::parse($item->changed_at)->timestamp : 0,
                        (int) $item->history_id,
                    ])
                    ->values()
                : collect();

            $formattedSubmittedAt = ($ticket && $ticket->submitted_at)
                ? \Illuminate\Support\Carbon::parse($ticket->submitted_at)->format('M j, Y, g:i A')
                : null;

            // Mask mobile numbers in compliance with RA 10173 (e.g. 0917••••888).
            $maskPublicContact = static function (?string $rawContact): ?string {
                $digits = preg_replace('/\D+/', '', (string) $rawContact);
                if ($digits === '' || strlen($digits) < 7) {
                    return null;
                }

                return substr($digits, 0, 4) . '••••' . substr($digits, -3);
            };

            // Ensure no raw mobile numbers appear inside outbound alert snippets on the public tracker.
            $sanitizePublicAlertMessage = static function (?string $rawMessage): string {
                $text = trim((string) $rawMessage);
                if ($text === '') {
                    return '';
                }

                return (string) preg_replace_callback(
                    '/(?:\+?63|0)9\d{2}[-\s]?\d{3}[-\s]?\d{4}/',
                    static function (array $m): string {
                        $d = preg_replace('/\D+/', '', $m[0]);

                        return substr($d, 0, 4) . '••••' . substr($d, -3);
                    },
                    $text
                );
            };

            $outboundAlerts = collect();
            if ($ticket && $ticket->relationLoaded('notifications')) {
                $smsNotifications = $ticket->notifications->where('notification_type', 'SMS')->values();
                $outboundAlerts = $smsNotifications->isNotEmpty()
                    ? $smsNotifications
                    : $ticket->notifications->values();
            } elseif ($ticket) {
                $smsNotifications = $ticket->notifications()->where('notification_type', 'SMS')->orderByDesc('created_at')->orderByDesc('notification_id')->get();
                $outboundAlerts = $smsNotifications->isNotEmpty()
                    ? $smsNotifications
                    : $ticket->notifications()->orderByDesc('created_at')->orderByDesc('notification_id')->get();
            }
        @endphp

        {{-- 1. Slim Top Emergency Banner --}}
        <div class="bg-[#991834] text-white px-4 py-2 text-center text-xs sm:text-[13px] font-medium">
            <div class="max-w-6xl mx-auto flex items-center justify-center gap-2">
                <svg class="h-4 w-4 shrink-0 text-[#EAA635]" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>Non-emergency barangay concerns only — for life-threatening emergencies, call <strong class="font-bold underline decoration-[#EAA635] underline-offset-2">911</strong> immediately.</span>
            </div>
        </div>

        {{-- 2. Sticky Navbar --}}
        <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-sm border-b border-gray-200">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                    <img src="{{ asset('images/etugon-logo-no-bg.png') }}" alt="e-Tugon" class="h-10 w-auto object-contain">
                    <span class="hidden sm:inline text-xs font-medium text-gray-500 border-l border-gray-200 pl-2.5">
                        Barangay Dahican
                    </span>
                </a>

                {{-- Desktop Navigation --}}
                <nav class="hidden sm:flex items-center gap-3 text-sm font-medium">
                    <a href="{{ url('/') }}"
                       class="inline-flex items-center gap-1 px-3 py-2 text-gray-700 hover:text-[#3F6AAE] rounded-md transition">
                        ← Back to e-Tugon
                    </a>
                    @auth
                        <a href="{{ route('dashboard') }}"
                           class="px-4 py-2 bg-[#1A2F65] text-white rounded-md hover:bg-[#3F6AAE] transition">
                            Dashboard
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit"
                                    class="px-3 py-2 text-gray-700 hover:text-[#991834] border border-gray-300 rounded-md transition">
                                Log Out
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}"
                           class="px-3 py-2 text-gray-700 hover:text-[#3F6AAE] rounded-md transition">
                            Portal Login
                        </a>
                        <a href="{{ route('register') }}"
                           class="px-3.5 py-1.5 border border-[#3F6AAE]/50 text-[#1A2F65] hover:bg-[#3F6AAE]/10 rounded-md transition">
                            Register
                        </a>
                    @endauth
                </nav>

                {{-- Mobile Hamburger Button --}}
                <button type="button"
                        id="mobile-menu-toggle"
                        aria-controls="mobile-menu"
                        aria-expanded="false"
                        aria-label="Toggle navigation menu"
                        class="sm:hidden inline-flex items-center justify-center p-2 rounded-md text-[#1A2F65] hover:text-[#3F6AAE] hover:bg-[#3F6AAE]/10 focus:outline-none focus:ring-2 focus:ring-[#3F6AAE] transition">
                    <svg id="mobile-menu-icon-open" class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <svg id="mobile-menu-icon-close" class="hidden h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Mobile Dropdown Menu --}}
            <div id="mobile-menu" class="hidden sm:hidden border-t border-gray-200 bg-white px-4 py-3 space-y-2">
                <a href="{{ url('/') }}"
                   class="block w-full px-3 py-2.5 rounded-md text-sm font-medium text-gray-700 hover:bg-[#3F6AAE]/10 hover:text-[#1A2F65] transition">
                    ← Back to e-Tugon
                </a>
                @auth
                    <a href="{{ route('dashboard') }}"
                       class="block w-full text-center px-4 py-2.5 rounded-md text-sm font-semibold bg-[#1A2F65] text-white hover:bg-[#3F6AAE] transition">
                        Dashboard
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <button type="submit"
                                class="w-full px-4 py-2.5 rounded-md text-sm font-medium text-gray-700 border border-gray-300 hover:text-[#991834] hover:border-[#991834]/40 transition">
                            Log Out
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}"
                       class="block w-full px-3 py-2.5 rounded-md text-sm font-medium text-[#1A2F65] hover:bg-[#3F6AAE]/10 transition">
                        Portal Login
                    </a>
                    <a href="{{ route('register') }}"
                       class="block w-full text-center px-4 py-2.5 rounded-md text-sm font-medium border border-[#3F6AAE]/50 text-[#1A2F65] hover:bg-[#3F6AAE]/10 transition">
                        Register
                    </a>
                @endauth
            </div>
        </header>

        {{-- Main Tracker App --}}
        <main x-data="publicTracker(@js($searchedRef), @js($ticket?->reference_number ?? ''), @js(route('requests.track')))"
              @keydown.escape.window="closeLightbox()"
              class="flex-1">

            {{-- Page Intro & Smart Search Band --}}
            <section class="bg-gradient-to-b from-[#3F6AAE]/10 via-white to-slate-50 border-b border-gray-200">
                <div class="max-w-3xl mx-auto px-4 sm:px-6 py-10 sm:py-12">
                    <div class="text-center">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-[#3F6AAE]">
                            Public Request Tracker
                        </p>
                        <h1 class="mt-2 text-2xl sm:text-4xl font-bold tracking-tight text-[#1A2F65] leading-tight">
                            Check your report's status.
                        </h1>
                        <p class="mt-2.5 text-sm sm:text-base text-gray-600 max-w-xl mx-auto">
                            Enter your Barangay Dahican ticket code to see the latest updates from Barangay Staff and Tanod.
                        </p>
                    </div>

                    {{-- Smart Search Card --}}
                    <div class="mt-7 bg-white rounded-2xl border border-gray-200 shadow-sm p-4 sm:p-6 space-y-4">
                        <form method="GET"
                              action="{{ route('requests.track') }}"
                              @submit="normalizeRef()"
                              class="space-y-3">
                            <label for="tracker-ref-input" class="block text-xs font-semibold uppercase tracking-wide text-gray-600">
                                Ticket Tracking Code
                            </label>

                            <div class="flex flex-col sm:flex-row gap-2.5">
                                <div class="relative flex-1 flex items-center">
                                    <svg class="h-5 w-5 text-gray-400 absolute left-3.5 pointer-events-none" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                    <input id="tracker-ref-input"
                                           x-ref="refInput"
                                           type="text"
                                           name="ref"
                                           x-model="refCode"
                                           @input="onInput()"
                                           @blur="normalizeRef()"
                                           @paste="$nextTick(() => normalizeRef())"
                                           value="{{ request('ref') }}"
                                           required
                                           autocomplete="off"
                                           spellcheck="false"
                                           placeholder="Enter Reference (e.g. ETG-2026-00001)"
                                           class="w-full min-h-[48px] pl-10 pr-24 rounded-xl border-gray-300 shadow-sm text-base font-mono tracking-wide text-gray-900 placeholder:font-sans placeholder:tracking-normal placeholder:text-gray-400 focus:border-[#3F6AAE] focus:ring-[#3F6AAE]">
                                    <button type="button"
                                            @click="pasteFromClipboard()"
                                            class="absolute right-2 inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-[#3F6AAE]/15 text-xs font-semibold text-[#1A2F65] transition"
                                            title="Paste ticket code from clipboard">
                                        <svg class="h-3.5 w-3.5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                        </svg>
                                        <span x-text="pasteLabel">Paste</span>
                                    </button>
                                </div>

                                <button type="submit"
                                        class="w-full sm:w-auto min-h-[48px] px-6 rounded-xl bg-[#1A2F65] hover:bg-[#3F6AAE] text-white text-sm sm:text-base font-semibold shadow-sm transition shrink-0">
                                    Check Status
                                </button>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500">
                                <span>Codes look like <strong class="font-mono text-[#1A2F65]">ETG-2026-00001</strong></span>
                                <div class="flex flex-wrap items-center gap-3">
                                    <button type="button"
                                            @click="toggleHelp('find')"
                                            :aria-expanded="helpPanel === 'find'"
                                            class="font-semibold text-[#3F6AAE] hover:text-[#1A2F65] hover:underline transition">
                                        Where do I find my code?
                                    </button>
                                    <span class="text-gray-300" aria-hidden="true">&bull;</span>
                                    <button type="button"
                                            @click="toggleHelp('lost')"
                                            :aria-expanded="helpPanel === 'lost'"
                                            class="font-semibold text-[#3F6AAE] hover:text-[#1A2F65] hover:underline transition">
                                        Lost your code?
                                    </button>
                                </div>
                            </div>
                        </form>

                        {{-- Collapsible Helper: Where do I find my code? --}}
                        <div x-show="helpPanel === 'find'"
                             x-cloak
                             x-transition
                             class="rounded-xl border border-[#3F6AAE]/25 bg-[#3F6AAE]/5 p-3.5 text-xs sm:text-sm text-gray-700 leading-relaxed">
                            <p class="font-semibold text-[#1A2F65]">Where to find your ticket code</p>
                            <p class="mt-1">
                                Your <span class="font-mono font-semibold text-[#1A2F65]">ETG-YYYY-XXXXX</span> code is displayed right after you submit a service request and stays listed anytime inside <strong>Resident Portal &rarr; My Requests</strong>.
                            </p>
                        </div>

                        {{-- Collapsible Helper: Lost your code? --}}
                        <div x-show="helpPanel === 'lost'"
                             x-cloak
                             x-transition
                             class="rounded-xl border border-[#EAA635]/40 bg-amber-50/70 p-3.5 text-xs sm:text-sm text-gray-700 leading-relaxed">
                            <p class="font-semibold text-[#1A2F65]">Lost your tracking code?</p>
                            <p class="mt-1">
                                Sign in to <a href="{{ $reportUrl }}" class="font-semibold text-[#3F6AAE] hover:text-[#1A2F65] underline">Resident Portal &rarr; My Requests</a> to view all your active and past ticket codes, or visit the Barangay Dahican Staff desk with your registered name for verification.
                            </p>
                        </div>

                        {{-- Device-Local Recent Tickets Chips --}}
                        <div x-show="recentCodes.length > 0"
                             x-cloak
                             class="pt-3 border-t border-gray-100 flex flex-wrap items-center gap-2">
                            <span class="text-xs font-medium text-gray-500">Recent on this device:</span>
                            <template x-for="code in recentCodes" :key="code">
                                <a :href="trackerBaseUrl + '?ref=' + encodeURIComponent(code)"
                                   class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-mono font-semibold bg-slate-100 text-[#1A2F65] hover:bg-[#1A2F65] hover:text-white border border-gray-200 transition"
                                   x-text="code"></a>
                            </template>
                            <button type="button"
                                    @click="clearRecentCodes()"
                                    class="ml-auto text-xs text-gray-400 hover:text-[#991834] font-medium transition">
                                Clear
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Dynamic Result / Not Found / Empty Status Guide Content --}}
            <section class="max-w-3xl mx-auto px-4 sm:px-6 py-8 sm:py-10 space-y-6">

                {{-- NOT FOUND STATE --}}
                @if ($hasSearch && ! $ticket)
                    <div class="bg-white rounded-2xl border border-[#991834]/25 shadow-sm p-6 sm:p-8 space-y-5">
                        <div class="flex items-start gap-4">
                            <div class="h-11 w-11 rounded-xl bg-[#991834]/10 text-[#991834] flex items-center justify-center shrink-0">
                                <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h2 class="text-lg font-bold text-[#1A2F65]">
                                    No ticket found for <span class="font-mono text-[#991834]">{{ $searchedRef }}</span>
                                </h2>
                                <p class="mt-1 text-sm text-gray-600">
                                    Double-check the tracking code and try searching again. Common reasons a code isn't found:
                                </p>
                            </div>
                        </div>

                        <ul class="list-disc list-inside space-y-1.5 text-sm text-gray-600 bg-slate-50 rounded-xl border border-gray-200 p-4">
                            <li>A typo in the year or 5-digit sequence (for example, confusing <span class="font-mono font-semibold">0</span> and <span class="font-mono font-semibold">O</span>).</li>
                            <li>Missing the <span class="font-mono font-semibold text-[#1A2F65]">ETG-YYYY-</span> prefix (valid codes look like <span class="font-mono">ETG-2026-00001</span>).</li>
                            <li>The report may still be saved as an unsent offline draft on your device.</li>
                        </ul>

                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <button type="button"
                                    @click="focusRetry()"
                                    class="px-5 py-2.5 rounded-lg bg-[#1A2F65] hover:bg-[#3F6AAE] text-white text-sm font-semibold transition">
                                Try Another Code
                            </button>
                            <a href="{{ $reportUrl }}"
                               class="px-5 py-2.5 rounded-lg border border-gray-300 bg-white text-[#1A2F65] hover:bg-slate-50 text-sm font-semibold transition">
                                Go to Resident Portal
                            </a>
                        </div>
                    </div>
                @endif

                {{-- FOUND TICKET RESULT CARD --}}
                @if ($ticket)
                    <article class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                        {{-- Result Top Summary --}}
                        <div class="p-5 sm:p-7 border-b border-gray-200 space-y-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold {{ $ticketMeta['badge'] }}">
                                        <svg class="h-3.5 w-3.5 shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $ticketMeta['icon'] }}" />
                                        </svg>
                                        <span>{{ $ticket->status }}</span>
                                    </span>
                                    <span class="font-mono text-sm font-bold text-[#1A2F65] bg-slate-100 border border-gray-200 px-2.5 py-1 rounded-md">
                                        {{ $ticket->reference_number }}
                                    </span>
                                </div>

                                <button type="button"
                                        @click="copyTrackerLink()"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-slate-50 text-xs font-semibold text-[#1A2F65] transition shrink-0">
                                    <svg class="h-4 w-4 text-[#3F6AAE]" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                    </svg>
                                    <span x-text="copiedLink ? 'Copied!' : 'Copy Link'">Copy Link</span>
                                </button>
                            </div>

                            <div>
                                <h2 class="text-xl sm:text-2xl font-bold text-gray-900 leading-snug break-words">
                                    {{ $ticket->title }}
                                </h2>
                                <div class="mt-2.5 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs sm:text-sm text-gray-600">
                                    <span class="inline-flex items-center gap-1.5 font-medium text-[#1A2F65]">
                                        <svg class="h-4 w-4 text-[#3F6AAE] shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                        </svg>
                                        <span>{{ $ticket->category->category_name ?? 'General Concern' }}</span>
                                    </span>

                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="h-4 w-4 text-[#3F6AAE] shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <span>{{ $maskPublicLocation($ticket->location) }}</span>
                                    </span>

                                    @if ($formattedSubmittedAt)
                                        <span class="inline-flex items-center gap-1.5 text-gray-500">
                                            <svg class="h-4 w-4 text-gray-400 shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                            <span>Submitted {{ $formattedSubmittedAt }}</span>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <p class="text-[11px] text-gray-500 flex items-center gap-1.5">
                                <svg class="h-3.5 w-3.5 text-[#3F6AAE] shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                                <span>Personal resident and staff information is masked on this public page in compliance with RA 10173.</span>
                            </p>
                        </div>

                        <div class="p-5 sm:p-7 space-y-7">
                            {{-- 4-Stage Visual Progress Bar --}}
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3.5">
                                    Ticket Progress
                                </h3>

                                @if ($isClosedException)
                                    <div class="rounded-xl border border-[#991834]/30 bg-[#991834]/5 p-4 flex items-start gap-3">
                                        <div class="h-8 w-8 rounded-full bg-[#991834]/15 text-[#991834] flex items-center justify-center shrink-0 mt-0.5">
                                            <svg class="h-4 w-4" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $ticketMeta['icon'] }}" />
                                            </svg>
                                        </div>
                                        <div>
                                            <div class="text-sm font-bold text-[#991834]">Status Notice: {{ $ticket->status }}</div>
                                            <p class="mt-0.5 text-xs sm:text-sm text-gray-700">
                                                This ticket is currently closed under <strong>{{ $ticket->status }}</strong>. Please check the activity log below for remarks from barangay personnel.
                                            </p>
                                        </div>
                                    </div>
                                @else
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                        @foreach ($progressStages as $idx => $stageLabel)
                                            @php
                                                $isResolvedAll = $ticket->status === 'Resolved';
                                                $isDone = $isResolvedAll || ($currentStageIndex !== false && $idx < $currentStageIndex);
                                                $isCurrent = ! $isResolvedAll && ($currentStageIndex !== false && $idx === $currentStageIndex);
                                            @endphp
                                            <div class="rounded-xl border p-3 text-center transition {{ $isDone ? 'border-emerald-200 bg-emerald-50/80 text-emerald-900' : ($isCurrent ? 'border-[#3F6AAE] bg-[#3F6AAE]/10 text-[#1A2F65] shadow-sm' : 'border-gray-200 bg-slate-50 text-gray-400') }}">
                                                <div class="mx-auto h-7 w-7 rounded-full flex items-center justify-center text-xs font-bold {{ $isDone ? 'bg-emerald-600 text-white' : ($isCurrent ? 'bg-[#1A2F65] text-white' : 'bg-gray-200 text-gray-500') }}">
                                                    @if ($isDone)
                                                        <svg class="h-4 w-4" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                    @else
                                                        {{ $idx + 1 }}
                                                    @endif
                                                </div>
                                                <div class="mt-2 text-xs font-bold leading-tight">{{ $stageLabel }}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            {{-- "What happens next" Plain-Language Callout --}}
                            <div class="rounded-xl border border-[#3F6AAE]/25 bg-slate-50 p-4 sm:p-5 flex items-start gap-3.5">
                                <div class="h-9 w-9 rounded-lg bg-[#1A2F65]/10 text-[#1A2F65] flex items-center justify-center shrink-0">
                                    <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-[#1A2F65]">What happens next</h3>
                                    <p class="mt-1 text-xs sm:text-sm text-gray-700 leading-relaxed">
                                        {{ $ticketMeta['next'] }}
                                    </p>
                                </div>
                            </div>

                            {{-- Before & After Photos (Tap-to-Enlarge Lightbox) --}}
                            @if ($ticket->attachments->count())
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-3">
                                        <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500">
                                            Before &amp; After Photos
                                        </h3>
                                        <span class="text-xs text-gray-500">Tap any photo to enlarge</span>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        @foreach ($ticket->attachments as $att)
                                            @php
                                                $photoUrl = asset('storage/' . $att->file_path);
                                                $photoCaption = $att->attachment_type . ' Proof';
                                            @endphp
                                            <div class="rounded-xl border border-gray-200 bg-slate-50 p-3 space-y-2.5">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ strtolower($att->attachment_type) === 'after' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-[#1A2F65]/10 text-[#1A2F65] border border-[#1A2F65]/20' }}">
                                                        {{ $photoCaption }}
                                                    </span>
                                                    <button type="button"
                                                            @click="openLightbox(@js($photoUrl), @js($photoCaption))"
                                                            class="text-xs font-semibold text-[#3F6AAE] hover:text-[#1A2F65] hover:underline">
                                                        Enlarge &rarr;
                                                    </button>
                                                </div>
                                                <button type="button"
                                                        @click="openLightbox(@js($photoUrl), @js($photoCaption))"
                                                        class="block w-full overflow-hidden rounded-lg border border-gray-200 bg-white focus:outline-none focus:ring-2 focus:ring-[#3F6AAE]">
                                                    <img src="{{ $photoUrl }}"
                                                         alt="{{ $photoCaption }}"
                                                         class="w-full h-48 object-cover hover:scale-[1.02] transition duration-200">
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            {{-- Activity Log (Newest First) --}}
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-4">
                                    Activity Log (Newest First)
                                </h3>

                                <div class="space-y-4">
                                    @foreach ($sortedHistory as $item)
                                        @php
                                            $entryMeta = $statusMetaMap[$item->new_status] ?? $statusMetaMap['Received'];
                                            $formattedChangedAt = $item->changed_at
                                                ? \Illuminate\Support\Carbon::parse($item->changed_at)->format('M j, Y, g:i A')
                                                : '—';
                                        @endphp
                                        <div class="relative pl-6 border-l-2 border-[#3F6AAE]/30 pb-1">
                                            <span class="absolute -left-[7px] top-1 h-3 w-3 rounded-full {{ $entryMeta['dot'] }} ring-4 ring-white" aria-hidden="true"></span>
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="text-sm font-bold text-gray-900">
                                                    @if ($item->previous_status)
                                                        {{ $item->previous_status }} &rarr; {{ $item->new_status }}
                                                    @else
                                                        {{ $item->new_status }}
                                                    @endif
                                                </div>
                                                <span class="text-xs text-gray-500">{{ $formattedChangedAt }}</span>
                                            </div>
                                            <div class="text-xs text-gray-500 mt-0.5">
                                                Updated by {{ $maskPublicActorRole($item->updatedBy) }}
                                            </div>
                                            @if ($item->remarks)
                                                <p class="mt-2 text-xs sm:text-sm text-gray-700 bg-slate-50 border border-gray-200 rounded-lg px-3.5 py-2.5 leading-relaxed">
                                                    {{ $item->remarks }}
                                                </p>
                                            @endif
                                        </div>
                                    @endforeach

                                    {{-- Initial Ticket Logged Baseline Entry --}}
                                    <div class="relative pl-6 border-l-2 border-gray-200">
                                        <span class="absolute -left-[7px] top-1 h-3 w-3 rounded-full bg-[#1A2F65] ring-4 ring-white" aria-hidden="true"></span>
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="text-sm font-bold text-[#1A2F65]">Ticket Received</div>
                                            @if ($formattedSubmittedAt)
                                                <span class="text-xs text-gray-500">{{ $formattedSubmittedAt }}</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-gray-500 mt-0.5">
                                            Logged in e-Tugon &bull; Barangay Dahican
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Automated SMS & System Alerts Log (FR-10) --}}
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500">
                                        Automated SMS &amp; System Alerts
                                    </h3>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-600" aria-hidden="true"></span>
                                        <span>SMS Gateway Active</span>
                                    </span>
                                </div>

                                @if ($outboundAlerts->isNotEmpty())
                                    <div class="space-y-2.5">
                                        @foreach ($outboundAlerts as $alert)
                                            @php
                                                $maskedRecipient = $maskPublicContact($alert->recipient_contact);
                                                $formattedAlertAt = $alert->created_at
                                                    ? \Illuminate\Support\Carbon::parse($alert->created_at)->format('M j, Y, g:i A')
                                                    : 'Logged';
                                            @endphp
                                            <div class="rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 space-y-1">
                                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <span class="px-2 py-0.5 rounded-md font-semibold {{ $alert->notification_type === 'SMS' ? 'bg-[#1A2F65] text-white' : 'bg-[#3F6AAE]/15 text-[#1A2F65]' }}">
                                                            {{ $alert->notification_type === 'SMS' ? 'SMS Dispatched' : 'System Alert' }}
                                                        </span>
                                                        @if ($maskedRecipient)
                                                            <span class="font-mono text-gray-500">To {{ $maskedRecipient }}</span>
                                                        @endif
                                                    </div>
                                                    <span class="text-gray-500">{{ $formattedAlertAt }}</span>
                                                </div>
                                                <p class="text-xs sm:text-sm text-gray-700 leading-relaxed">
                                                    {{ $sanitizePublicAlertMessage($alert->message) }}
                                                </p>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="rounded-xl border border-dashed border-gray-200 bg-slate-50 px-4 py-3.5 text-xs text-gray-500">
                                        No outbound SMS dispatches recorded for this ticket yet. Automated SMS alerts are logged as status updates occur.
                                    </div>
                                @endif
                            </div>

                            {{-- Next Actions --}}
                            <div class="pt-5 border-t border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <a href="{{ $reportUrl }}"
                                   class="w-full sm:w-auto inline-flex items-center justify-center px-5 py-2.5 rounded-lg bg-[#1A2F65] hover:bg-[#3F6AAE] text-white text-sm font-semibold shadow-sm transition">
                                    Report a New Concern
                                </a>
                                <a href="{{ route('requests.track') }}"
                                   class="w-full sm:w-auto inline-flex items-center justify-center px-5 py-2.5 rounded-lg border border-gray-300 bg-white text-[#1A2F65] hover:bg-slate-50 text-sm font-semibold transition">
                                    Check Another Code
                                </a>
                            </div>
                        </div>
                    </article>
                @endif

                {{-- EMPTY STATE (BEFORE SEARCH): How Ticket Statuses Work --}}
                @if (! $hasSearch)
                    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 sm:p-7 space-y-5">
                        <div>
                            <h2 class="text-lg font-bold text-[#1A2F65]">How Ticket Statuses Work</h2>
                            <p class="mt-1 text-xs sm:text-sm text-gray-600">
                                Every service request submitted in Barangay Dahican moves through these verified statuses:
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div class="rounded-xl border border-gray-200 bg-slate-50/70 p-4 space-y-2">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold {{ $statusMetaMap['Received']['badge'] }}">
                                    <svg class="h-3.5 w-3.5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $statusMetaMap['Received']['icon'] }}" />
                                    </svg>
                                    <span>Received</span>
                                </span>
                                <p class="text-xs text-gray-600 leading-relaxed">
                                    Your report has been logged and is waiting for Barangay Staff triage and priority review.
                                </p>
                            </div>

                            <div class="rounded-xl border border-gray-200 bg-slate-50/70 p-4 space-y-2">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold {{ $statusMetaMap['Assigned']['badge'] }}">
                                    <svg class="h-3.5 w-3.5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $statusMetaMap['Assigned']['icon'] }}" />
                                    </svg>
                                    <span>Assigned</span>
                                </span>
                                <p class="text-xs text-gray-600 leading-relaxed">
                                    Barangay Staff has dispatched a Barangay Tanod / Crew with field instructions.
                                </p>
                            </div>

                            <div class="rounded-xl border border-gray-200 bg-slate-50/70 p-4 space-y-2">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold {{ $statusMetaMap['In Progress']['badge'] }}">
                                    <svg class="h-3.5 w-3.5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $statusMetaMap['In Progress']['icon'] }}" />
                                    </svg>
                                    <span>In Progress</span>
                                </span>
                                <p class="text-xs text-gray-600 leading-relaxed">
                                    Field responders are actively addressing the concern on-site in your Purok.
                                </p>
                            </div>

                            <div class="rounded-xl border border-gray-200 bg-slate-50/70 p-4 space-y-2">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold {{ $statusMetaMap['Resolved']['badge'] }}">
                                    <svg class="h-3.5 w-3.5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $statusMetaMap['Resolved']['icon'] }}" />
                                    </svg>
                                    <span>Resolved</span>
                                </span>
                                <p class="text-xs text-gray-600 leading-relaxed">
                                    Work is complete with &ldquo;After&rdquo; photo proof uploaded and the resident notified in-app.
                                </p>
                            </div>

                            <div class="sm:col-span-2 rounded-xl border border-gray-200 bg-slate-50/70 p-4 space-y-2">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold {{ $statusMetaMap['Unable to Complete']['badge'] }}">
                                    <svg class="h-3.5 w-3.5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $statusMetaMap['Unable to Complete']['icon'] }}" />
                                    </svg>
                                    <span>Unable to Complete / Rejected</span>
                                </span>
                                <p class="text-xs text-gray-600 leading-relaxed">
                                    Field crew could not finish on-site due to documented obstacles, or the ticket was closed by Barangay Staff with remarks in the activity log.
                                </p>
                            </div>
                        </div>
                    </div>
                @endif
            </section>

            {{-- Tap-to-Enlarge Photo Lightbox Modal --}}
            <div x-show="lightboxUrl !== null"
                 x-cloak
                 x-transition.opacity
                 @click.self="closeLightbox()"
                 role="dialog"
                 aria-modal="true"
                 aria-label="Enlarged photo proof"
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/80 backdrop-blur-sm">
                <div class="bg-white w-full max-w-3xl rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
                    <div class="bg-[#1A2F65] text-white px-5 py-3.5 flex items-center justify-between gap-4 shrink-0">
                        <span class="text-sm font-semibold" x-text="lightboxCaption">Photo Proof</span>
                        <div class="flex items-center gap-3">
                            <a :href="lightboxUrl"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="text-xs font-medium text-blue-100 hover:text-white underline">
                                Open Original
                            </a>
                            <button type="button"
                                    @click="closeLightbox()"
                                    aria-label="Close photo preview"
                                    class="p-1 rounded-lg text-blue-100 hover:text-white hover:bg-white/15 transition">
                                <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="p-4 bg-slate-950/90 flex items-center justify-center overflow-auto">
                        <img :src="lightboxUrl"
                             :alt="lightboxCaption"
                             class="max-h-[75vh] max-w-full object-contain rounded-lg">
                    </div>
                </div>
            </div>
        </main>

        {{-- Footer (Matching welcome.blade.php) --}}
        <footer class="bg-white border-t border-gray-200">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-sm">
                    <div class="space-y-3">
                        <div class="flex items-center gap-2.5">
                            <img src="{{ asset('images/etugon-icon-no-bg.png') }}" alt="e-Tugon" class="h-8 w-8 object-contain">
                            <div>
                                <div class="font-bold text-[#1A2F65] leading-tight">e-Tugon</div>
                                <div class="text-xs text-gray-500">Barangay Dahican, City of Mati, Davao Oriental</div>
                            </div>
                        </div>
                        <p class="text-xs text-gray-600 leading-relaxed">
                            Web-Based Barangay Community Service Request and Tracking System built for transparent local service delivery and resident feedback.
                        </p>
                    </div>

                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#1A2F65] mb-3">Quick Links</h3>
                        <ul class="space-y-2 text-xs text-gray-600">
                            <li>
                                <a href="{{ url('/') }}" class="hover:text-[#3F6AAE] transition">Home</a>
                            </li>
                            <li>
                                <a href="{{ route('login') }}" class="hover:text-[#3F6AAE] transition">Portal Login</a>
                            </li>
                            <li>
                                <a href="{{ route('register') }}" class="hover:text-[#3F6AAE] transition">Register as Resident</a>
                            </li>
                            <li>
                                <a href="{{ url('/#faq') }}" class="hover:text-[#3F6AAE] transition">Frequently Asked Questions</a>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#1A2F65] mb-3">Data Privacy &amp; Notice</h3>
                        <p class="text-xs text-gray-600 leading-relaxed">
                            Personal information collected during registration and ticket reporting is protected under the <strong class="text-gray-800">Data Privacy Act of 2012 (RA 10173)</strong>.
                        </p>
                        <p class="mt-2.5 text-xs text-[#991834] font-medium leading-relaxed">
                            Non-emergency barangay concerns only — call 911 immediately for life-threatening emergencies.
                        </p>
                    </div>
                </div>

                <div class="mt-8 pt-6 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-gray-500">
                    <span>&copy; {{ date('Y') }} e-Tugon &bull; Barangay Dahican, City of Mati, Davao Oriental</span>
                    <span>Community Service Request &amp; Tracking System</span>
                </div>
            </div>
        </footer>

        <script>
            document.getElementById('mobile-menu-toggle')?.addEventListener('click', function () {
                const menu = document.getElementById('mobile-menu');
                const openIcon = document.getElementById('mobile-menu-icon-open');
                const closeIcon = document.getElementById('mobile-menu-icon-close');
                const isHidden = menu.classList.toggle('hidden');

                openIcon.classList.toggle('hidden', !isHidden);
                closeIcon.classList.toggle('hidden', isHidden);
                this.setAttribute('aria-expanded', String(!isHidden));
            });

            window.publicTracker = function (initialRef, foundRef, trackerBaseUrl) {
                const RECENT_KEY = 'etugon_recent_tracks';

                const formatCode = (raw) => {
                    const cleaned = String(raw || '').trim().toUpperCase();
                    if (!cleaned) {
                        return '';
                    }
                    const compact = cleaned.replace(/[^A-Z0-9]/g, '');
                    const fullMatch = compact.match(/^ETG(\d{4})(\d{1,6})$/);
                    if (fullMatch) {
                        return `ETG-${fullMatch[1]}-${fullMatch[2]}`;
                    }
                    return cleaned.replace(/\s+/g, '');
                };

                return {
                    refCode: formatCode(initialRef),
                    trackerBaseUrl,
                    helpPanel: null,
                    pasteLabel: 'Paste',
                    copiedLink: false,
                    recentCodes: [],
                    lightboxUrl: null,
                    lightboxCaption: '',
                    init() {
                        this.loadRecentCodes();
                        const toRemember = foundRef
                            ? formatCode(foundRef)
                            : (/^ETG-\d{4}-\d{1,6}$/.test(this.refCode) ? this.refCode : '');
                        if (toRemember) {
                            this.rememberCode(toRemember);
                        }
                    },
                    onInput() {
                        const upper = String(this.refCode || '').toUpperCase().replace(/^\s+/, '');
                        const compact = upper.replace(/[^A-Z0-9]/g, '');
                        const fullMatch = compact.match(/^ETG(\d{4})(\d{1,6})$/);
                        this.refCode = fullMatch ? `ETG-${fullMatch[1]}-${fullMatch[2]}` : upper;
                    },
                    normalizeRef() {
                        this.refCode = formatCode(this.refCode);
                    },
                    toggleHelp(panel) {
                        this.helpPanel = this.helpPanel === panel ? null : panel;
                    },
                    async pasteFromClipboard() {
                        if (!navigator.clipboard || !navigator.clipboard.readText) {
                            this.pasteLabel = 'Ctrl+V';
                            this.$refs.refInput?.focus();
                            setTimeout(() => { this.pasteLabel = 'Paste'; }, 2000);
                            return;
                        }
                        try {
                            const text = await navigator.clipboard.readText();
                            if (text && text.trim()) {
                                this.refCode = formatCode(text);
                                this.pasteLabel = 'Pasted!';
                                this.$refs.refInput?.focus();
                                setTimeout(() => { this.pasteLabel = 'Paste'; }, 1800);
                            }
                        } catch (e) {
                            this.pasteLabel = 'Ctrl+V';
                            this.$refs.refInput?.focus();
                            setTimeout(() => { this.pasteLabel = 'Paste'; }, 2000);
                        }
                    },
                    async copyTrackerLink() {
                        const url = window.location.href;
                        try {
                            if (navigator.clipboard && navigator.clipboard.writeText) {
                                await navigator.clipboard.writeText(url);
                            } else {
                                const temp = document.createElement('input');
                                temp.value = url;
                                document.body.appendChild(temp);
                                temp.select();
                                document.execCommand('copy');
                                document.body.removeChild(temp);
                            }
                            this.copiedLink = true;
                            setTimeout(() => { this.copiedLink = false; }, 2000);
                        } catch (e) {
                            this.copiedLink = false;
                        }
                    },
                    loadRecentCodes() {
                        try {
                            const raw = localStorage.getItem(RECENT_KEY);
                            const parsed = raw ? JSON.parse(raw) : [];
                            this.recentCodes = Array.isArray(parsed)
                                ? parsed.filter((c) => typeof c === 'string' && c.startsWith('ETG-')).slice(0, 5)
                                : [];
                        } catch (e) {
                            this.recentCodes = [];
                        }
                    },
                    rememberCode(code) {
                        const updated = [code, ...this.recentCodes.filter((c) => c !== code)].slice(0, 5);
                        this.recentCodes = updated;
                        try {
                            localStorage.setItem(RECENT_KEY, JSON.stringify(updated));
                        } catch (e) {
                            // Ignore storage quota errors.
                        }
                    },
                    clearRecentCodes() {
                        this.recentCodes = [];
                        try {
                            localStorage.removeItem(RECENT_KEY);
                        } catch (e) {
                            // Ignore storage errors.
                        }
                    },
                    focusRetry() {
                        this.refCode = '';
                        this.$nextTick(() => {
                            this.$refs.refInput?.focus();
                            this.$refs.refInput?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        });
                    },
                    openLightbox(url, caption) {
                        this.lightboxUrl = url;
                        this.lightboxCaption = caption || 'Photo Proof';
                    },
                    closeLightbox() {
                        this.lightboxUrl = null;
                        this.lightboxCaption = '';
                    },
                };
            };
        </script>
    </body>
</html>
