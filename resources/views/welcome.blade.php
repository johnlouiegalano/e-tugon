<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>e-Tugon | Barangay Dahican Community Service Portal</title>
        <link rel="icon" type="image/png" href="{{ asset('images/etugon-icon-no-bg.png') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50 text-gray-900 min-h-screen flex flex-col pb-16 md:pb-0">
        @php
            $totalRequests = (int) ($totalRequests ?? 0);
            $resolvedRequests = (int) ($resolvedRequests ?? 0);
            $reportUrl = auth()->check() ? route('dashboard') : route('login');

            $concernCategories = [
                [
                    'name' => 'Broken Streetlight',
                    'example' => 'Flickering or unlit streetlamp on your block',
                    'icon' => 'M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z',
                    'tone' => 'bg-[#EAA635]/15 text-amber-800',
                ],
                [
                    'name' => 'Clogged Drainage / Canal',
                    'example' => 'Blocked culverts or water pooling after rain',
                    'icon' => 'M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z',
                    'tone' => 'bg-[#3F6AAE]/15 text-[#3F6AAE]',
                ],
                [
                    'name' => 'Waste Dump / Sanitation',
                    'example' => 'Uncollected garbage or illegal dumping',
                    'icon' => 'M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16',
                    'tone' => 'bg-emerald-50 text-emerald-700',
                ],
                [
                    'name' => 'Road Hazard / Obstruction',
                    'example' => 'Potholes, fallen branches, or blocked lanes',
                    'icon' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
                    'tone' => 'bg-[#991834]/10 text-[#991834]',
                ],
                [
                    'name' => 'Noise Complaint',
                    'example' => 'Late-night disturbances in residential areas',
                    'icon' => 'M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z',
                    'tone' => 'bg-[#1A2F65]/10 text-[#1A2F65]',
                ],
                [
                    'name' => 'Public Safety',
                    'example' => 'Traffic hazards or neighborhood safety concerns',
                    'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
                    'tone' => 'bg-[#3F6AAE]/15 text-[#1A2F65]',
                ],
                [
                    'name' => 'Other',
                    'example' => 'Other non-emergency barangay community concerns',
                    'icon' => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
                    'tone' => 'bg-slate-100 text-slate-700',
                ],
            ];

            $faqs = [
                [
                    'question' => 'Who can submit a request?',
                    'answer' => 'Verified Barangay Dahican residents who have registered with a Purok Clearance upload, completed 6-digit Email OTP verification, and received account approval from Barangay Staff.',
                ],
                [
                    'question' => 'Do I need an account to track a ticket?',
                    'answer' => 'No — anyone can check ticket progress, status history, and resolution photo proofs anytime on the Public Request Tracker using their ETG-YYYY-XXXXX code.',
                ],
                [
                    'question' => 'What happens after I submit?',
                    'answer' => 'Barangay Staff reviews your submission, sets the priority level, and dispatches a Tanod / Crew with field instructions. You receive in-app notifications at every step through resolution.',
                ],
                [
                    'question' => 'What if there is an immediate emergency?',
                    'answer' => 'e-Tugon is strictly for non-emergency barangay service requests. For fires, medical emergencies, crimes in progress, or life-threatening threats, call 911 right away.',
                ],
                [
                    'question' => 'Is my personal information kept private?',
                    'answer' => 'Yes — resident accounts and contact details are handled in compliance with the Data Privacy Act of 2012 (RA 10173), and personal resident details are masked on the Public Request Tracker.',
                ],
            ];
        @endphp

        {{-- 1. Top Slim Emergency Banner --}}
        <div class="bg-[#991834] text-white px-4 py-2 text-center text-xs sm:text-[13px] font-medium">
            <div class="max-w-6xl mx-auto flex items-center justify-center gap-2">
                <svg class="h-4 w-4 shrink-0 text-[#EAA635]" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>Non-emergency barangay concerns only — for life-threatening emergencies, call <strong class="font-bold underline decoration-[#EAA635] underline-offset-2">911</strong> immediately.</span>
            </div>
        </div>

        {{-- 2. Sticky Public Navbar --}}
        <x-public-navbar page="welcome" />

        {{-- Main Content --}}
        <main class="flex-1">
            {{-- 3. Plain-Language Hero + Quick Ticket Search --}}
            <section class="bg-gradient-to-b from-[#3F6AAE]/10 via-white to-slate-50 border-b border-gray-200">
                <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20 text-center">
                    <h1 class="text-3xl sm:text-5xl font-bold tracking-tight text-[#1A2F65] leading-tight max-w-3xl mx-auto">
                        Report a problem in your barangay. Know what happens next.
                    </h1>

                    <p class="mt-4 max-w-2xl mx-auto text-base sm:text-lg text-gray-600 leading-relaxed">
                        Submit neighborhood concerns in Barangay Dahican, City of Mati, track live Barangay Staff and Tanod updates, and save drafts offline when signal is weak.
                    </p>

                    {{-- Primary CTAs --}}
                    <div class="mt-7 flex flex-col sm:flex-row items-center justify-center gap-3">
                        <a href="{{ $reportUrl }}"
                           class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-lg bg-[#1A2F65] hover:bg-[#3F6AAE] text-white text-sm font-semibold shadow-sm transition">
                            <svg class="h-4 w-4" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Report a Concern</span>
                        </a>

                        @auth
                            <a href="{{ route('requests.track') }}"
                               class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-lg border-2 border-[#3F6AAE] bg-white text-[#1A2F65] hover:bg-[#3F6AAE] hover:text-white text-sm font-semibold transition">
                                Track a Request
                            </a>
                        @else
                            <a href="{{ route('register') }}"
                               class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-lg border-2 border-[#3F6AAE] bg-white text-[#1A2F65] hover:bg-[#3F6AAE] hover:text-white text-sm font-semibold transition">
                                Register as Resident
                            </a>
                        @endauth
                    </div>

                    {{-- Inline Quick Ticket Search Bar --}}
                    <form method="GET"
                          action="{{ route('requests.track') }}"
                          class="mt-8 max-w-xl mx-auto">
                        <label for="quick-track-ref" class="sr-only">Ticket Reference Code</label>
                        <div class="bg-white p-1.5 rounded-full border border-gray-200 shadow-sm focus-within:border-[#3F6AAE] focus-within:ring-2 focus-within:ring-[#3F6AAE]/20 flex items-center gap-2 transition">
                            <div class="pl-3 text-gray-400 shrink-0" aria-hidden="true">
                                <svg class="h-4 w-4" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <input id="quick-track-ref"
                                   type="text"
                                   name="ref"
                                   required
                                   placeholder="Enter ticket code (e.g. ETG-2026-00005)"
                                   class="flex-1 min-w-0 border-0 bg-transparent px-1 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:ring-0 focus:outline-none">
                            <button type="submit"
                                    class="shrink-0 px-5 py-2 rounded-full bg-[#1A2F65] hover:bg-[#3F6AAE] text-white text-sm font-semibold shadow-sm transition">
                                Track
                            </button>
                        </div>
                        <p class="mt-2.5 text-xs text-gray-500">
                            Enter your tracking code starting with <span class="font-mono font-semibold text-[#1A2F65]">ETG-</span> (example: <span class="font-mono text-gray-700">ETG-2026-00005</span>).
                        </p>
                    </form>
                </div>
            </section>

            {{-- 4. Real Trust & Credibility Strip --}}
            <section class="bg-white border-b border-gray-200">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
                        <div class="flex items-center gap-3.5 p-3 rounded-xl bg-slate-50/80 border border-gray-100">
                            <div class="h-10 w-10 rounded-lg bg-[#1A2F65]/10 text-[#1A2F65] flex items-center justify-center shrink-0">
                                <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xl sm:text-2xl font-bold text-[#1A2F65] tabular-nums leading-tight">{{ number_format($totalRequests) }}</div>
                                <div class="text-xs text-gray-600 font-medium">Total Requests Logged</div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3.5 p-3 rounded-xl bg-slate-50/80 border border-gray-100">
                            <div class="h-10 w-10 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
                                <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xl sm:text-2xl font-bold text-emerald-700 tabular-nums leading-tight">{{ number_format($resolvedRequests) }}</div>
                                <div class="text-xs text-gray-600 font-medium">Issues Resolved</div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3.5 p-3 rounded-xl bg-slate-50/80 border border-gray-100">
                            <div class="h-10 w-10 rounded-lg bg-[#3F6AAE]/15 text-[#3F6AAE] flex items-center justify-center shrink-0">
                                <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-[#1A2F65] leading-snug">Barangay Dahican, City of Mati</div>
                                <div class="text-xs text-gray-600">Official Community Portal</div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3.5 p-3 rounded-xl bg-slate-50/80 border border-gray-100">
                            <div class="h-10 w-10 rounded-lg bg-[#EAA635]/20 text-[#1A2F65] flex items-center justify-center shrink-0">
                                <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-[#1A2F65] leading-snug">RA 10173 Compliant</div>
                                <div class="text-xs text-gray-600">Data Privacy Protected</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 5. 7 Concern Categories Grid --}}
            <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
                <div class="text-center max-w-2xl mx-auto mb-8 sm:mb-10">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-[#3F6AAE]">
                        Reportable Community Concerns
                    </p>
                    <h2 class="mt-2 text-2xl sm:text-3xl font-bold text-[#1A2F65]">
                        What can you report through e-Tugon?
                    </h2>
                    <p class="mt-2 text-sm text-gray-600">
                        Choose from Barangay Dahican's supported service categories to route your concern to the right responder.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ($concernCategories as $cat)
                        <a href="{{ $reportUrl }}"
                           class="group bg-white rounded-xl border border-gray-200 p-5 shadow-sm hover:border-[#3F6AAE] hover:shadow-md transition flex flex-col justify-between gap-3">
                            <div class="space-y-3">
                                <div class="h-10 w-10 rounded-lg {{ $cat['tone'] }} flex items-center justify-center">
                                    <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $cat['icon'] }}" />
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-sm sm:text-base font-semibold text-[#1A2F65] group-hover:text-[#3F6AAE] transition">
                                        {{ $cat['name'] }}
                                    </h3>
                                    <p class="mt-1 text-xs text-gray-600 leading-relaxed">
                                        {{ $cat['example'] }}
                                    </p>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-[#3F6AAE] group-hover:text-[#1A2F65] transition">
                                Report issue <span aria-hidden="true">→</span>
                            </span>
                        </a>
                    @endforeach

                    <a href="{{ route('requests.track') }}"
                       class="group bg-[#1A2F65] text-white rounded-xl border border-[#1A2F65] p-5 shadow-sm hover:bg-[#3F6AAE] hover:border-[#3F6AAE] hover:shadow-md transition flex flex-col justify-between gap-3">
                        <div class="space-y-3">
                            <div class="h-10 w-10 rounded-lg bg-white/15 text-[#EAA635] flex items-center justify-center">
                                <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm sm:text-base font-semibold text-white">
                                    Track an Existing Ticket
                                </h3>
                                <p class="mt-1 text-xs text-blue-100 leading-relaxed">
                                    Already submitted a report? Check live status using your ETG- code
                                </p>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-[#EAA635] group-hover:text-white transition">
                            Open Tracker <span aria-hidden="true">→</span>
                        </span>
                    </a>
                </div>
            </section>

            {{-- 6. 4-Step Process Timeline --}}
            <section class="bg-white border-y border-gray-200 py-12 sm:py-16">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="text-center max-w-2xl mx-auto mb-10">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-[#3F6AAE]">
                            Transparent Workflow
                        </p>
                        <h2 class="mt-2 text-2xl sm:text-3xl font-bold text-[#1A2F65]">
                            From Purok report to verified resolution
                        </h2>
                        <p class="mt-2 text-sm text-gray-600">
                            Every ticket receives a unique <span class="font-mono font-semibold text-[#1A2F65]">ETG-YYYY-XXXXX</span> code and logged status history at each step.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                        <div class="relative rounded-xl border border-gray-200 bg-slate-50/70 p-6">
                            <div class="flex items-center justify-between gap-2 mb-4">
                                <span class="inline-flex items-center justify-center h-9 w-9 rounded-lg bg-[#1A2F65] text-white font-bold text-sm">1</span>
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">Step 1</span>
                            </div>
                            <h3 class="text-base font-bold text-[#1A2F65]">1. Report</h3>
                            <p class="mt-1.5 text-xs sm:text-sm text-gray-600 leading-relaxed">
                                Submit your concern with a &ldquo;Before&rdquo; photo and exact Purok / Sitio location.
                            </p>
                        </div>

                        <div class="relative rounded-xl border border-gray-200 bg-slate-50/70 p-6">
                            <div class="flex items-center justify-between gap-2 mb-4">
                                <span class="inline-flex items-center justify-center h-9 w-9 rounded-lg bg-[#EAA635] text-[#1A2F65] font-bold text-sm">2</span>
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">Step 2</span>
                            </div>
                            <h3 class="text-base font-bold text-[#1A2F65]">2. Triage</h3>
                            <p class="mt-1.5 text-xs sm:text-sm text-gray-600 leading-relaxed">
                                Barangay Staff verifies the report, confirms the category, and sets priority.
                            </p>
                        </div>

                        <div class="relative rounded-xl border border-gray-200 bg-slate-50/70 p-6">
                            <div class="flex items-center justify-between gap-2 mb-4">
                                <span class="inline-flex items-center justify-center h-9 w-9 rounded-lg bg-[#3F6AAE] text-white font-bold text-sm">3</span>
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">Step 3</span>
                            </div>
                            <h3 class="text-base font-bold text-[#1A2F65]">3. Dispatch</h3>
                            <p class="mt-1.5 text-xs sm:text-sm text-gray-600 leading-relaxed">
                                Barangay Tanod / Crew is assigned on-site with specific field instructions.
                            </p>
                        </div>

                        <div class="relative rounded-xl border border-gray-200 bg-slate-50/70 p-6">
                            <div class="flex items-center justify-between gap-2 mb-4">
                                <span class="inline-flex items-center justify-center h-9 w-9 rounded-lg bg-emerald-600 text-white font-bold text-sm">4</span>
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">Step 4</span>
                            </div>
                            <h3 class="text-base font-bold text-[#1A2F65]">4. Resolved</h3>
                            <p class="mt-1.5 text-xs sm:text-sm text-gray-600 leading-relaxed">
                                &ldquo;After&rdquo; photo proof is uploaded and the resident is notified in-app.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 7. Offline Draft Callout --}}
            <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 sm:pt-14">
                <div class="rounded-2xl border border-[#EAA635]/50 bg-amber-50/80 p-6 sm:p-8 flex flex-col md:flex-row md:items-center md:justify-between gap-5 shadow-sm">
                    <div class="flex items-start gap-4 min-w-0">
                        <div class="h-11 w-11 rounded-xl bg-[#EAA635]/25 text-[#1A2F65] flex items-center justify-center shrink-0">
                            <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <span class="inline-block text-[11px] font-bold uppercase tracking-wider text-amber-900 bg-[#EAA635]/25 px-2.5 py-0.5 rounded-full">
                                Offline-Ready Reporting
                            </span>
                            <h2 class="mt-1.5 text-base sm:text-lg font-bold text-[#1A2F65]">
                                Weak or no signal in your Purok? Save your request as an offline draft and submit once you reconnect.
                            </h2>
                            <p class="mt-1 text-xs sm:text-sm text-gray-700">
                                Drafts stay securely saved in your browser on your phone or computer so you never lose your report details while traveling back to coverage.
                            </p>
                        </div>
                    </div>
                    <a href="{{ $reportUrl }}"
                       class="shrink-0 inline-flex items-center justify-center px-5 py-2.5 rounded-lg bg-[#1A2F65] text-white text-xs sm:text-sm font-semibold hover:bg-[#3F6AAE] transition">
                        Open Resident Portal →
                    </a>
                </div>
            </section>

            {{-- 8. FAQ Accordion (Alpine.js) --}}
            <section id="faq"
                     x-data="{ openFaq: 0 }"
                     class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 scroll-mt-20">
                <div class="text-center mb-8 sm:mb-10">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-[#3F6AAE]">
                        Frequently Asked Questions
                    </p>
                    <h2 class="mt-2 text-2xl sm:text-3xl font-bold text-[#1A2F65]">
                        Common questions about e-Tugon
                    </h2>
                </div>

                <div class="space-y-3">
                    @foreach ($faqs as $index => $faq)
                        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                            <button type="button"
                                    @click="openFaq = openFaq === {{ $index }} ? null : {{ $index }}"
                                    :aria-expanded="openFaq === {{ $index }}"
                                    class="w-full px-5 py-4 text-left flex items-center justify-between gap-4 hover:bg-slate-50/80 transition">
                                <span class="text-sm sm:text-base font-semibold text-[#1A2F65]">
                                    {{ $faq['question'] }}
                                </span>
                                <svg class="h-5 w-5 text-[#3F6AAE] shrink-0 transform transition-transform duration-200"
                                     :class="openFaq === {{ $index }} ? 'rotate-180' : ''"
                                     stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div x-show="openFaq === {{ $index }}"
                                 @if ($index !== 0) x-cloak @endif
                                 x-transition
                                 class="px-5 pb-4 pt-1 text-sm text-gray-600 leading-relaxed border-t border-gray-100">
                                {{ $faq['answer'] }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- 9. Final Navy CTA --}}
            <section class="bg-[#1A2F65] text-white">
                <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 text-center">
                    <h2 class="text-2xl sm:text-3xl font-bold tracking-tight">
                        See something that needs fixing in Barangay Dahican?
                    </h2>
                    <p class="mt-3 max-w-2xl mx-auto text-sm sm:text-base text-blue-100">
                        Report neighborhood concerns directly to Barangay Dahican desk staff and follow every step until completion.
                    </p>
                    <div class="mt-7 flex flex-col sm:flex-row items-center justify-center gap-3">
                        <a href="{{ $reportUrl }}"
                           class="w-full sm:w-auto inline-flex items-center justify-center px-6 py-3 rounded-lg bg-[#EAA635] text-[#1A2F65] font-bold text-sm hover:brightness-95 shadow-sm transition">
                            Report a Concern
                        </a>
                        @guest
                            <a href="{{ route('register') }}"
                               class="w-full sm:w-auto inline-flex items-center justify-center px-6 py-3 rounded-lg bg-white/10 border border-white/25 text-white font-semibold text-sm hover:bg-white/20 transition">
                                Register as Resident
                            </a>
                        @endguest
                    </div>
                </div>
            </section>
        </main>

        {{-- Structured Multi-Column Footer --}}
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
                                <a href="{{ route('requests.track') }}" class="hover:text-[#3F6AAE] transition">Public Request Tracker</a>
                            </li>
                            <li>
                                <a href="{{ route('login') }}" class="hover:text-[#3F6AAE] transition">Portal Login</a>
                            </li>
                            <li>
                                <a href="{{ route('register') }}" class="hover:text-[#3F6AAE] transition">Register as Resident</a>
                            </li>
                            <li>
                                <a href="#faq" class="hover:text-[#3F6AAE] transition">Frequently Asked Questions</a>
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

        {{-- Mobile Fixed Bottom Navigation Bar (< md) --}}
        <nav aria-label="Mobile quick actions"
             class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-sm border-t border-gray-200 shadow-lg">
            <div class="grid grid-cols-4 h-16">
                <a href="{{ route('requests.track') }}"
                   class="flex flex-col items-center justify-center gap-1 text-[11px] font-medium text-gray-700 hover:text-[#1A2F65] active:bg-slate-100 transition">
                    <svg class="h-5 w-5 text-[#3F6AAE]" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <span>Track</span>
                </a>

                <a href="{{ auth()->check() ? route('dashboard') : route('register') }}"
                   class="flex flex-col items-center justify-center gap-1 text-[11px] font-semibold text-[#1A2F65] hover:text-[#3F6AAE] active:bg-slate-100 transition">
                    <svg class="h-5 w-5 text-[#1A2F65]" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Report</span>
                </a>

                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}"
                   class="flex flex-col items-center justify-center gap-1 text-[11px] font-medium text-gray-700 hover:text-[#1A2F65] active:bg-slate-100 transition">
                    <svg class="h-5 w-5 text-[#3F6AAE]" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                    </svg>
                    <span>{{ auth()->check() ? 'Portal' : 'Login' }}</span>
                </a>

                <a href="#faq"
                   class="flex flex-col items-center justify-center gap-1 text-[11px] font-medium text-gray-700 hover:text-[#1A2F65] active:bg-slate-100 transition">
                    <svg class="h-5 w-5 text-[#3F6AAE]" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>FAQ</span>
                </a>
            </div>
        </nav>
    </body>
</html>
