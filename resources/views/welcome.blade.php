<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>e-Tugon | Barangay Dahican Community Service Portal</title>
        <link rel="icon" type="image/png" href="{{ asset('images/etugon-icon-no-bg.png') }}">
        <x-pwa-meta />

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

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
                    'code' => 'Infrastructure',
                    'example' => 'Flickering or unlit streetlamp on your block',
                    'accent' => 'border-l-[#EAA635]',
                    'tag' => 'text-amber-800 bg-amber-50 border-amber-200',
                ],
                [
                    'name' => 'Clogged Drainage / Canal',
                    'code' => 'Drainage & Waterways',
                    'example' => 'Blocked culverts or water pooling after rain',
                    'accent' => 'border-l-[#3F6AAE]',
                    'tag' => 'text-[#1A2F65] bg-[#3F6AAE]/10 border-[#3F6AAE]/25',
                ],
                [
                    'name' => 'Waste Dump / Sanitation',
                    'code' => 'Sanitation',
                    'example' => 'Uncollected garbage or illegal dumping',
                    'accent' => 'border-l-emerald-600',
                    'tag' => 'text-emerald-800 bg-emerald-50 border-emerald-200',
                ],
                [
                    'name' => 'Road Hazard / Obstruction',
                    'code' => 'Public Works',
                    'example' => 'Potholes, fallen branches, or blocked lanes',
                    'accent' => 'border-l-[#991834]',
                    'tag' => 'text-[#991834] bg-[#991834]/10 border-[#991834]/25',
                ],
                [
                    'name' => 'Noise Complaint',
                    'code' => 'Peace & Order',
                    'example' => 'Late-night disturbances in residential areas',
                    'accent' => 'border-l-[#1A2F65]',
                    'tag' => 'text-[#1A2F65] bg-[#1A2F65]/10 border-[#1A2F65]/20',
                ],
                [
                    'name' => 'Public Safety',
                    'code' => 'Tanod Patrol',
                    'example' => 'Traffic hazards or neighborhood safety concerns',
                    'accent' => 'border-l-[#3F6AAE]',
                    'tag' => 'text-[#1A2F65] bg-[#3F6AAE]/10 border-[#3F6AAE]/25',
                ],
                [
                    'name' => 'Other',
                    'code' => 'General Service',
                    'example' => 'Other non-emergency barangay community concerns',
                    'accent' => 'border-l-slate-400',
                    'tag' => 'text-slate-700 bg-slate-100 border-slate-200',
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
            <section class="border-b border-gray-200">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-8">
                    <div class="relative overflow-hidden rounded-2xl shadow-lg bg-[#1A2F65]">
                        <img src="{{ asset('images/barangay-dahican-hall.jpg') }}" alt="Barangay Dahican Hall, City of Mati" class="absolute inset-0 w-full h-full object-cover object-center pointer-events-none select-none">
                        <div class="absolute inset-0 bg-gradient-to-r from-[#1A2F65]/95 via-[#1A2F65]/80 to-[#1A2F65]/45" aria-hidden="true"></div>

                        {{-- Desktop Top-Right Location Badge --}}
                        <div class="hidden lg:block absolute top-6 right-6 z-10">
                            <span class="inline-flex items-center gap-1.5 bg-white/10 backdrop-blur-sm border border-white/20 text-white text-xs font-medium px-3 py-1.5 rounded-full">
                                <svg class="h-3.5 w-3.5 text-[#EAA635] shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>Barangay Dahican, City of Mati</span>
                            </span>
                        </div>

                        {{-- Left-Aligned Hero Content --}}
                        <div class="relative z-10 p-6 sm:p-10 lg:p-12 max-w-3xl">
                            <div class="inline-flex flex-wrap items-center gap-1.5 bg-white/10 backdrop-blur-sm border border-white/20 text-blue-50 text-[11px] sm:text-xs font-medium px-3 py-1 rounded-md mb-3">
                                <svg class="h-3.5 w-3.5 text-[#EAA635] shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M5 21V7l7-4 7 4v14M9 9h.01M15 9h.01M9 13h.01M15 13h.01M9 17h6" />
                                </svg>
                                <span>Republic of the Philippines &bull; City of Mati &bull; Barangay Dahican</span>
                            </div>

                            <p class="text-xs font-semibold tracking-wider uppercase text-[#EAA635]">
                                BARANGAY DAHICAN • COMMUNITY SERVICE PORTAL
                            </p>

                            <h1 class="mt-2 text-white font-extrabold text-3xl sm:text-4xl tracking-tight leading-tight">
                                Report a problem in your barangay. Know what happens next.
                            </h1>

                            <p class="text-blue-100 mt-3 text-base sm:text-lg leading-relaxed">
                                Submit neighborhood concerns in Barangay Dahican, City of Mati, track live Barangay Staff and Tanod updates, and save drafts offline when signal is weak.
                            </p>

                            {{-- Primary CTAs --}}
                            <div class="mt-6 flex flex-wrap gap-3">
                                <a href="{{ $reportUrl }}"
                                   class="inline-flex items-center justify-center gap-2 text-sm bg-[#EAA635] hover:bg-amber-500 text-[#1A2F65] font-bold px-5 py-2.5 rounded-xl shadow-sm transition">
                                    <svg class="h-4 w-4 shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                                    </svg>
                                    <span>Report a Concern</span>
                                </a>

                                @auth
                                    <a href="{{ route('requests.track') }}"
                                       class="inline-flex items-center justify-center gap-2 text-sm bg-white/10 hover:bg-white/20 border border-white/30 text-white font-semibold px-5 py-2.5 rounded-xl transition">
                                        Track a Request
                                    </a>
                                @else
                                    <a href="{{ route('register') }}"
                                       class="inline-flex items-center justify-center gap-2 text-sm bg-white/10 hover:bg-white/20 border border-white/30 text-white font-semibold px-5 py-2.5 rounded-xl transition">
                                        Register as Resident
                                    </a>
                                @endauth
                            </div>

                            {{-- Inline Quick Ticket Search Bar --}}
                            <form method="GET"
                                  action="{{ route('requests.track') }}"
                                  class="mt-6 max-w-xl">
                                <label for="quick-track-ref" class="sr-only">Ticket Reference Code</label>
                                <div class="bg-white rounded-xl p-1.5 shadow-md flex items-center gap-2 focus-within:ring-2 focus-within:ring-[#EAA635]/70 transition">
                                    <div class="pl-3 text-gray-400 shrink-0" aria-hidden="true">
                                        <svg class="h-4 w-4" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                        </svg>
                                    </div>
                                    <input id="quick-track-ref"
                                           type="text"
                                           name="ref"
                                           required
                                           placeholder="Enter ticket code (e.g. ETG-2026-00001)"
                                           class="flex-1 min-w-0 border-0 bg-transparent px-1 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:ring-0 focus:outline-none">
                                    <button type="submit"
                                            class="shrink-0 px-5 py-2 rounded-lg bg-[#1A2F65] hover:bg-[#3F6AAE] text-white text-sm font-semibold shadow-sm transition">
                                        Track
                                    </button>
                                </div>
                                <p class="text-xs text-blue-100/90 mt-2">
                                    Enter your tracking code starting with <span class="font-mono font-semibold text-[#EAA635]">ETG-</span> (example: <span class="font-mono text-white">ETG-2026-00001</span>).
                                </p>
                            </form>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 4. Official Civic Ledger Strip --}}
            <section class="bg-slate-50 border-b border-slate-200">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
                    <div class="bg-white border border-slate-200 border-t-4 border-t-[#EAA635] rounded-xl shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-slate-200 overflow-hidden">
                        <div class="px-5 py-4 flex flex-col justify-between gap-1">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Service Registry</span>
                            <div class="text-2xl sm:text-3xl font-extrabold text-[#1A2F65] tabular-nums leading-tight">{{ number_format($totalRequests) }}</div>
                            <div class="text-xs text-slate-600 font-semibold">Total Requests Logged</div>
                        </div>

                        <div class="px-5 py-4 flex flex-col justify-between gap-1">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Verified Action</span>
                            <div class="text-2xl sm:text-3xl font-extrabold text-emerald-700 tabular-nums leading-tight">{{ number_format($resolvedRequests) }}</div>
                            <div class="text-xs text-slate-600 font-semibold">Issues Resolved</div>
                        </div>

                        <div class="px-5 py-4 flex flex-col justify-between gap-1 sm:border-t lg:border-t-0 border-slate-200">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">LGU Jurisdiction</span>
                            <div class="text-sm sm:text-base font-bold text-[#1A2F65] leading-snug">Barangay Dahican, City of Mati</div>
                            <div class="text-xs text-slate-600">Official Community Portal</div>
                        </div>

                        <div class="px-5 py-4 flex flex-col justify-between gap-1 sm:border-t lg:border-t-0 border-slate-200">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Privacy Standard</span>
                            <div class="text-sm sm:text-base font-bold text-[#1A2F65] leading-snug">RA 10173 Compliant</div>
                            <div class="text-xs text-slate-600">Data Privacy Protected</div>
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
                           class="group bg-white rounded-xl border border-slate-200 border-l-4 {{ $cat['accent'] }} p-5 shadow-sm hover:border-[#3F6AAE] hover:shadow-md transition flex flex-col justify-between gap-3">
                            <div class="space-y-2">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold uppercase tracking-wide border {{ $cat['tag'] }}">
                                    {{ $cat['code'] }}
                                </span>
                                <h3 class="text-sm sm:text-base font-bold text-[#1A2F65] group-hover:text-[#3F6AAE] transition leading-snug">
                                    {{ $cat['name'] }}
                                </h3>
                                <p class="text-xs sm:text-sm text-gray-600 leading-relaxed">
                                    {{ $cat['example'] }}
                                </p>
                            </div>
                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-[#3F6AAE] group-hover:text-[#1A2F65] transition pt-1 border-t border-slate-100">
                                Report issue <span aria-hidden="true">→</span>
                            </span>
                        </a>
                    @endforeach

                    <a href="{{ route('requests.track') }}"
                       class="group bg-[#1A2F65] text-white rounded-xl border border-[#1A2F65] border-l-4 border-l-[#EAA635] p-5 shadow-sm hover:bg-[#3F6AAE] hover:border-[#3F6AAE] hover:border-l-[#EAA635] hover:shadow-md transition flex flex-col justify-between gap-3">
                        <div class="space-y-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold uppercase tracking-wide bg-white/15 text-[#EAA635]">
                                Public Tracker
                            </span>
                            <h3 class="text-sm sm:text-base font-bold text-white leading-snug">
                                Track an Existing Ticket
                            </h3>
                            <p class="text-xs text-blue-100 leading-relaxed">
                                Already submitted a report? Check live status using your ETG- code
                            </p>
                        </div>
                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-[#EAA635] group-hover:text-white transition pt-1 border-t border-white/10">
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

                    <div class="relative">
                        {{-- Horizontal Desktop Connector Line --}}
                        <div class="hidden lg:block absolute top-10 left-[12%] right-[12%] h-0.5 bg-gradient-to-r from-[#1A2F65]/25 via-[#3F6AAE]/30 to-emerald-500/35 pointer-events-none" aria-hidden="true"></div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 relative z-10">
                            <div class="relative rounded-xl border border-slate-200 border-t-4 border-t-[#1A2F65] bg-white shadow-sm p-6">
                                <div class="flex items-center justify-between gap-2 mb-4">
                                    <span class="inline-flex items-center justify-center h-9 w-9 rounded-lg bg-[#1A2F65] text-white font-bold text-sm shadow-sm">1</span>
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Step 1</span>
                                </div>
                                <h3 class="text-base font-bold text-[#1A2F65]">Report</h3>
                                <p class="mt-1.5 text-xs sm:text-sm text-gray-600 leading-relaxed">
                                    Submit your concern with a &ldquo;Before&rdquo; photo and exact Purok / Sitio location.
                                </p>
                                <span class="hidden lg:inline-flex items-center justify-center h-6 w-6 rounded-full bg-white border border-slate-200 text-[#3F6AAE] shadow-sm absolute top-7 -right-3.5 z-20" aria-hidden="true">
                                    <svg class="h-3.5 w-3.5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                                    </svg>
                                </span>
                            </div>

                            <div class="relative rounded-xl border border-slate-200 border-t-4 border-t-[#EAA635] bg-white shadow-sm p-6">
                                <div class="flex items-center justify-between gap-2 mb-4">
                                    <span class="inline-flex items-center justify-center h-9 w-9 rounded-lg bg-[#EAA635] text-[#1A2F65] font-bold text-sm shadow-sm">2</span>
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Step 2</span>
                                </div>
                                <h3 class="text-base font-bold text-[#1A2F65]">Triage</h3>
                                <p class="mt-1.5 text-xs sm:text-sm text-gray-600 leading-relaxed">
                                    Barangay Staff verifies the report, confirms the category, and sets priority.
                                </p>
                                <span class="hidden lg:inline-flex items-center justify-center h-6 w-6 rounded-full bg-white border border-slate-200 text-[#3F6AAE] shadow-sm absolute top-7 -right-3.5 z-20" aria-hidden="true">
                                    <svg class="h-3.5 w-3.5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                                    </svg>
                                </span>
                            </div>

                            <div class="relative rounded-xl border border-slate-200 border-t-4 border-t-[#3F6AAE] bg-white shadow-sm p-6">
                                <div class="flex items-center justify-between gap-2 mb-4">
                                    <span class="inline-flex items-center justify-center h-9 w-9 rounded-lg bg-[#3F6AAE] text-white font-bold text-sm shadow-sm">3</span>
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Step 3</span>
                                </div>
                                <h3 class="text-base font-bold text-[#1A2F65]">Dispatch</h3>
                                <p class="mt-1.5 text-xs sm:text-sm text-gray-600 leading-relaxed">
                                    Barangay Tanod / Crew is assigned on-site with specific field instructions.
                                </p>
                                <span class="hidden lg:inline-flex items-center justify-center h-6 w-6 rounded-full bg-white border border-slate-200 text-[#3F6AAE] shadow-sm absolute top-7 -right-3.5 z-20" aria-hidden="true">
                                    <svg class="h-3.5 w-3.5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                                    </svg>
                                </span>
                            </div>

                            <div class="relative rounded-xl border border-slate-200 border-t-4 border-t-emerald-600 bg-white shadow-sm p-6">
                                <div class="flex items-center justify-between gap-2 mb-4">
                                    <span class="inline-flex items-center justify-center h-9 w-9 rounded-lg bg-emerald-600 text-white font-bold text-sm shadow-sm">4</span>
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Step 4</span>
                                </div>
                                <h3 class="text-base font-bold text-[#1A2F65]">Resolved</h3>
                                <p class="mt-1.5 text-xs sm:text-sm text-gray-600 leading-relaxed">
                                    &ldquo;After&rdquo; photo proof is uploaded and the resident is notified in-app.
                                </p>
                            </div>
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
