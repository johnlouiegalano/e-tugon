<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>e-Tugon | Officials Portal</title>
        <link rel="icon" type="image/png" href="{{ asset('images/etugon-icon-no-bg.png') }}">
        <x-pwa-meta />

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            @media print {
                body {
                    background: #ffffff !important;
                }
                .no-print {
                    display: none !important;
                }
                .print-only {
                    display: block !important;
                }
                .print-content-wrapper {
                    padding-left: 0 !important;
                    background: #ffffff !important;
                }
                .print-section-grid {
                    display: grid !important;
                }
                .print-section-block {
                    display: block !important;
                }
                .print-avoid-break {
                    break-inside: avoid;
                    page-break-inside: avoid;
                }
                * {
                    -webkit-print-color-adjust: exact !important;
                    print-color-adjust: exact !important;
                }
            }
        </style>
    </head>
    <body class="font-sans antialiased bg-slate-50 text-gray-900">
        @php
            $fromDate = $fromDate ?? null;
            $toDate = $toDate ?? null;
            $avgTurnaround = $avgTurnaround ?? 'N/A';
            $byPurok = $byPurok ?? collect();
            $mapPins = $mapPins ?? collect();
            $hasDateFilter = filled($fromDate) || filled($toDate);

            if (filled($fromDate) && filled($toDate)) {
                $activeDateRangeLabel = \Illuminate\Support\Carbon::parse($fromDate)->format('M d, Y')
                    . ' – '
                    . \Illuminate\Support\Carbon::parse($toDate)->format('M d, Y');
            } elseif (filled($fromDate)) {
                $activeDateRangeLabel = 'From ' . \Illuminate\Support\Carbon::parse($fromDate)->format('M d, Y') . ' onwards';
            } elseif (filled($toDate)) {
                $activeDateRangeLabel = 'Up to ' . \Illuminate\Support\Carbon::parse($toDate)->format('M d, Y');
            } else {
                $activeDateRangeLabel = 'All-Time Records';
            }

            $exportCsvUrl = route('official.exportCsv', array_filter([
                'from_date' => $fromDate,
                'to_date'   => $toDate,
            ]));
        @endphp
        <div x-data="{
                 tab: 'overview',
                 mobileMenu: false,
                 sidebarCollapsed: localStorage.getItem('etugon_sidebar_collapsed') === 'true',
                 toggleDesktopSidebar() {
                     this.sidebarCollapsed = !this.sidebarCollapsed;
                     localStorage.setItem('etugon_sidebar_collapsed', String(this.sidebarCollapsed));
                 }
             }"
             @keydown.escape.window="mobileMenu = false"
             class="min-h-screen bg-slate-50 flex">

            <!-- Mobile Drawer Backdrop -->
            <div x-show="mobileMenu"
                 style="display: none;"
                 x-transition.opacity
                 @click="mobileMenu = false"
                 class="no-print fixed inset-0 z-40 bg-gray-900/50 lg:hidden"></div>

            <!-- Left Sidebar (Fixed on Desktop lg+, Slide-Over Drawer on Mobile) -->
            <aside :class="[
                       mobileMenu ? 'translate-x-0' : '-translate-x-full pointer-events-none lg:pointer-events-auto lg:translate-x-0',
                       sidebarCollapsed ? 'lg:w-20' : 'lg:w-64'
                   ]"
                   class="no-print fixed inset-y-0 left-0 z-50 w-64 bg-etugon-navy text-white flex flex-col flex-shrink-0 transform transition-all duration-200 ease-in-out lg:fixed lg:inset-y-0 lg:left-0 lg:translate-x-0">

                <div class="flex flex-col h-full justify-between">
                    <!-- Sidebar Header -->
                    <div :class="sidebarCollapsed ? 'lg:px-0 lg:justify-center' : ''"
                         class="px-5 py-5 border-b border-white/10 flex items-center justify-between gap-3 flex-shrink-0">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="bg-white p-1 rounded-lg flex-shrink-0 shadow-sm" title="e-Tugon | Officials Portal">
                                <img src="{{ asset('images/etugon-icon-no-bg.png') }}" alt="e-Tugon" class="h-8 w-8 object-contain">
                            </div>
                            <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="min-w-0">
                                <div class="font-bold text-base tracking-tight text-white leading-tight">e-Tugon</div>
                                <div class="text-xs text-blue-200 truncate">Officials Portal</div>
                            </div>
                        </div>

                        <button type="button"
                                @click="mobileMenu = false"
                                aria-label="Close sidebar"
                                class="lg:hidden p-1.5 rounded-md text-blue-100 hover:text-white hover:bg-white/10">
                            <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Sidebar Navigation -->
                    <nav class="flex-1 px-3 py-4 space-y-1 text-sm font-medium overflow-y-auto overflow-x-hidden">
                        <div :class="sidebarCollapsed ? 'lg:hidden' : ''"
                             class="text-[11px] font-semibold uppercase tracking-wider text-blue-200/75 px-3 pt-3 pb-1 first:pt-0 truncate select-none">
                            Main Menu
                        </div>

                        <button type="button"
                                @click="tab = 'overview'; mobileMenu = false"
                                title="Executive Overview"
                                :class="[
                                    tab === 'overview' ? 'bg-etugon-blue text-white shadow-sm border-l-4 border-[#EAA635]' : 'border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white',
                                    sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''
                                ]"
                                class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-left transition">
                            <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Executive Overview</span>
                        </button>

                        <button type="button"
                                @click="tab = 'categories'; mobileMenu = false"
                                title="Category Breakdown ({{ $byCategory->count() }})"
                                :class="[
                                    tab === 'categories' ? 'bg-etugon-blue text-white shadow-sm border-l-4 border-[#EAA635]' : 'border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white',
                                    sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''
                                ]"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                                <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Category Breakdown</span>
                            </span>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-2 py-0.5 rounded-full text-xs bg-white/15 text-white font-semibold">
                                {{ $byCategory->count() }}
                            </span>
                        </button>

                        <div>
                            <div :class="sidebarCollapsed ? 'lg:hidden' : ''"
                                 class="text-[11px] font-semibold uppercase tracking-wider text-blue-200/75 px-3 pt-3 pb-1 truncate select-none">
                                Reports
                            </div>
                            <div :class="sidebarCollapsed ? 'lg:block' : ''"
                                 class="hidden border-t border-white/10 my-2 mx-2"
                                 aria-hidden="true"></div>
                        </div>

                        <a href="{{ $exportCsvUrl }}"
                           title="Export CSV Report"
                           :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''"
                           class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white transition">
                            <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Export CSV Report</span>
                        </a>

                        <button type="button"
                                onclick="window.print()"
                                title="Print / Export PDF"
                                :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''"
                                class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg border-l-4 border-transparent text-left text-blue-100 hover:bg-white/10 hover:text-white transition">
                            <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Print / Export PDF</span>
                        </button>
                    </nav>

                    <!-- Pinned Sidebar Footer -->
                    <div :class="sidebarCollapsed ? 'lg:px-2.5 lg:py-3 lg:space-y-2' : ''"
                         class="mt-auto p-4 border-t border-white/10 bg-black/10 space-y-3 flex-shrink-0">
                        <div :class="sidebarCollapsed ? 'lg:justify-center' : ''" class="flex items-center gap-2.5 min-w-0">
                            <x-user-avatar :user="auth()->user()" size="sm" />
                            <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="min-w-0">
                                <div class="text-[11px] text-blue-200 uppercase tracking-wider">Signed in as</div>
                                <div class="text-sm font-semibold text-white truncate">{{ auth()->user()->name }}</div>
                                <div class="text-xs text-blue-200 truncate">{{ auth()->user()->role?->role_name ?? 'Barangay Official' }}</div>
                            </div>
                        </div>

                        <div :class="sidebarCollapsed ? 'lg:flex-col lg:gap-2' : ''"
                             class="flex items-center gap-2">
                            <a href="{{ route('profile.edit') }}"
                               title="Profile"
                               aria-label="Profile"
                               :class="sidebarCollapsed ? 'lg:w-full lg:px-0 lg:py-2' : ''"
                               class="flex-1 inline-flex items-center justify-center gap-1.5 text-center px-3 py-1.5 rounded-md text-xs font-medium bg-white/10 text-white hover:bg-etugon-blue transition">
                                <svg :class="sidebarCollapsed ? 'lg:block' : ''" class="hidden h-4 w-4 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Profile</span>
                            </a>
                            <form method="POST" action="{{ route('logout') }}" :class="sidebarCollapsed ? 'lg:w-full' : ''" class="flex-1">
                                @csrf
                                <button type="submit"
                                        title="Log Out"
                                        aria-label="Log Out"
                                        :class="sidebarCollapsed ? 'lg:px-0 lg:py-2' : ''"
                                        class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-medium bg-[#991834] text-white hover:opacity-90 transition">
                                    <svg :class="sidebarCollapsed ? 'lg:block' : ''" class="hidden h-4 w-4 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                    <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Log Out</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </aside>

            <!-- Right Content Wrapper -->
            <div :class="sidebarCollapsed ? 'lg:pl-20' : 'lg:pl-64'"
                 class="print-content-wrapper flex-1 min-w-0 flex flex-col transition-all duration-200">
                <!-- Top Header Bar -->
                <header class="sticky top-0 z-20 bg-white/95 backdrop-blur-sm border-b border-gray-200 px-4 sm:px-6 lg:px-8 py-3.5 flex flex-wrap items-center justify-between gap-4 no-print">
                    <div class="flex items-center gap-3 min-w-0">
                        <button type="button"
                                @click="mobileMenu = true"
                                aria-label="Open navigation menu"
                                class="lg:hidden inline-flex items-center justify-center p-2 rounded-md text-etugon-navy hover:bg-etugon-blue/10 focus:outline-none focus:ring-2 focus:ring-etugon-blue">
                            <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>
                        <button type="button"
                                @click="toggleDesktopSidebar()"
                                title="Toggle Sidebar"
                                aria-label="Toggle sidebar"
                                :aria-expanded="!sidebarCollapsed"
                                class="hidden lg:inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 hover:text-[#1A2F65] transition shrink-0">
                            <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>
                        <div class="min-w-0">
                            <h1 class="font-semibold text-lg sm:text-xl text-etugon-navy truncate">Barangay Officials Executive Analytics</h1>
                            <p class="text-xs text-gray-500 truncate">Read-only governance oversight — Barangay Dahican</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ $exportCsvUrl }}"
                           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs font-semibold text-etugon-navy hover:bg-slate-50 transition">
                            <svg class="h-4 w-4 text-etugon-blue" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            <span>Export CSV Report</span>
                        </a>
                        <button type="button"
                                onclick="window.print()"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-etugon-navy text-white text-xs font-semibold hover:bg-etugon-blue shadow-sm transition">
                            <svg class="h-4 w-4" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                            </svg>
                            <span>Print / Export PDF</span>
                        </button>
                    </div>
                </header>

                <!-- Main Content Area -->
                <main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 space-y-6">
                    @php
                        $resolutionRate = $stats['total'] > 0 ? round(($stats['resolved'] / $stats['total']) * 100) : 0;
                    @endphp

                    <!-- Print-Only Executive Report Header -->
                    <div class="print-only hidden border-b-2 border-[#1A2F65] pb-4 mb-2">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <img src="{{ asset('images/etugon-icon-no-bg.png') }}" alt="e-Tugon" class="h-12 w-12 object-contain">
                                <div>
                                    <div class="text-xs font-semibold uppercase tracking-wider text-gray-500">Republic of the Philippines • City of Mati</div>
                                    <h2 class="text-xl font-bold text-[#1A2F65]">Barangay Dahican — e-Tugon Executive Service Request Report</h2>
                                    <p class="text-xs text-gray-600 mt-0.5">
                                        Reporting Period: <strong>{{ $activeDateRangeLabel }}</strong>
                                    </p>
                                </div>
                            </div>
                            <div class="text-right text-xs text-gray-600">
                                <div>Generated: {{ now()->format('M d, Y g:i A') }}</div>
                                <div>Prepared for: <strong>{{ auth()->user()->name }}</strong></div>
                            </div>
                        </div>
                    </div>

                    @if ($errors->any())
                        <div class="no-print p-4 bg-red-50 border border-etugon-red/30 text-etugon-red rounded-lg text-sm">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Executive Report Banner + Date Range Filter Card -->
                    <section class="no-print bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                        <div class="bg-[#1A2F65] text-white border-b-4 border-[#EAA635] px-4 sm:px-6 py-3.5 flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#EAA635]">
                                    Republic of the Philippines &bull; City of Mati
                                </p>
                                <h2 class="text-sm sm:text-base font-bold text-white leading-snug">
                                    Barangay Dahican &bull; Reporting Period: <span class="text-blue-100 font-semibold">{{ $activeDateRangeLabel }}</span>
                                </h2>
                            </div>
                            <span class="px-2.5 py-1 rounded-md bg-white/15 border border-white/20 text-xs font-semibold text-white whitespace-nowrap">
                                Read-Only Executive Ledger
                            </span>
                        </div>

                        <div class="p-4 sm:p-5">
                            <form method="GET" action="{{ route('official.dashboard') }}" class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 flex-1">
                                    <div>
                                        <label for="from_date" class="block text-xs font-semibold uppercase tracking-wide text-gray-600 mb-1">From</label>
                                        <input type="date"
                                               id="from_date"
                                               name="from_date"
                                               value="{{ $fromDate }}"
                                               class="w-full min-h-[42px] rounded-lg border-gray-300 text-sm focus:border-etugon-blue focus:ring-etugon-blue">
                                    </div>
                                    <div>
                                        <label for="to_date" class="block text-xs font-semibold uppercase tracking-wide text-gray-600 mb-1">To</label>
                                        <input type="date"
                                               id="to_date"
                                               name="to_date"
                                               value="{{ $toDate }}"
                                               class="w-full min-h-[42px] rounded-lg border-gray-300 text-sm focus:border-etugon-blue focus:ring-etugon-blue">
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <button type="submit"
                                            class="min-h-[42px] px-4 py-2 rounded-lg bg-etugon-navy text-white text-xs sm:text-sm font-semibold hover:bg-etugon-blue shadow-sm transition">
                                        Apply Filter
                                    </button>
                                    <a href="{{ route('official.dashboard') }}"
                                       class="inline-flex items-center justify-center min-h-[42px] px-4 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 text-xs sm:text-sm font-semibold hover:bg-gray-50 transition">
                                        Reset
                                    </a>
                                </div>
                            </form>
                            @if ($hasDateFilter)
                                <div class="mt-3 pt-3 border-t border-gray-100 flex flex-wrap items-center gap-2 text-xs text-gray-600">
                                    <span class="px-2.5 py-0.5 rounded-full bg-etugon-blue/10 text-etugon-navy font-semibold">
                                        Active Date Range: {{ $activeDateRangeLabel }}
                                    </span>
                                </div>
                            @endif
                        </div>
                    </section>

                    <!-- 5-Column KPI Strip -->
                    <div x-show="tab === 'overview'" class="print-section-grid print-avoid-break grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
                        <div class="bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-[#1A2F65] shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Total Requests</div>
                            <div class="mt-1 text-2xl font-bold text-etugon-navy tabular-nums">{{ $stats['total'] }}</div>
                        </div>
                        <div class="bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-[#EAA635] shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Active / Pending</div>
                            <div class="mt-1 text-2xl font-bold text-amber-800 tabular-nums">{{ $stats['pending'] }}</div>
                        </div>
                        <div class="bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-emerald-600 shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Resolved</div>
                            <div class="mt-1 text-2xl font-bold text-emerald-600 tabular-nums">{{ $stats['resolved'] }}</div>
                        </div>
                        <div class="bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-[#3F6AAE] shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Resolution Rate</div>
                            <div class="mt-1 text-2xl font-bold text-[#3F6AAE] tabular-nums">{{ $resolutionRate }}%</div>
                        </div>
                        <div class="col-span-2 sm:col-span-1 bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-[#1A2F65] shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Avg Turnaround (SLA)</div>
                            <div class="mt-1 text-2xl font-bold text-[#1A2F65] tabular-nums">{{ $avgTurnaround }}</div>
                        </div>
                    </div>

                    <!-- Chart.js Visuals -->
                    <div x-show="tab === 'overview'" class="print-section-grid print-avoid-break grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="bg-white p-4 sm:p-6 rounded-xl border border-gray-200 shadow-sm">
                            <h2 class="text-base font-semibold text-etugon-navy mb-4">Requests by Service Category</h2>
                            <div class="h-64 relative">
                                <canvas id="categoryChart"></canvas>
                            </div>
                        </div>

                        <div class="bg-white p-4 sm:p-6 rounded-xl border border-gray-200 shadow-sm">
                            <h2 class="text-base font-semibold text-etugon-navy mb-4">Requests by Status</h2>
                            <div class="h-64 relative">
                                <canvas id="statusChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Geographic Governance Visuals: Purok Breakdown & Incident GPS Map -->
                    <div x-show="tab === 'overview'" class="print-section-grid print-avoid-break grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div class="bg-white p-4 sm:p-6 rounded-xl border border-gray-200 shadow-sm flex flex-col">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                                <div>
                                    <h2 class="text-base font-semibold text-etugon-navy">Requests by Purok / Location</h2>
                                    <p class="text-xs text-gray-500 mt-0.5">Top Barangay Dahican areas by reported service volume.</p>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-etugon-blue/10 text-etugon-navy whitespace-nowrap">
                                    {{ $byPurok->count() }} {{ \Illuminate\Support\Str::plural('Area', $byPurok->count()) }}
                                </span>
                            </div>
                            @if ($byPurok->isNotEmpty())
                                <div class="h-64 relative">
                                    <canvas id="purokChart"></canvas>
                                </div>
                            @else
                                <div class="flex-1 flex items-center justify-center rounded-lg border border-dashed border-gray-200 bg-slate-50 px-4 py-12 text-center text-xs text-gray-500">
                                    No Purok or location records found for the selected reporting period.
                                </div>
                            @endif
                        </div>

                        <div x-data="officialIncidentMap()" class="bg-white p-4 sm:p-6 rounded-xl border border-gray-200 shadow-sm flex flex-col space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h2 class="text-base font-semibold text-etugon-navy">Barangay Dahican Incident Map</h2>
                                    <p class="text-xs text-gray-500 mt-0.5">GPS-pinned community service requests across Barangay Dahican.</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#1A2F65]/10 text-[#1A2F65] whitespace-nowrap">
                                        {{ $mapPins->count() }} Pinned
                                    </span>
                                    @if ($mapPins->isNotEmpty())
                                        <button type="button"
                                                @click="toggleMap()"
                                                class="no-print px-2.5 py-1 rounded-md border border-gray-200 bg-white text-xs font-semibold text-etugon-navy hover:bg-slate-50 transition"
                                                x-text="mapExpanded ? 'Collapse Map' : 'Expand Map'">
                                            Collapse Map
                                        </button>
                                    @endif
                                </div>
                            </div>

                            @if ($mapPins->isNotEmpty())
                                <div x-show="mapExpanded" class="no-print space-y-2.5">
                                    <div x-show="!mapOffline"
                                         id="officialIncidentMap"
                                         x-ref="incidentMap"
                                         class="h-64 w-full rounded-xl border border-gray-200 bg-slate-100 z-0"></div>

                                    <div x-show="mapOffline"
                                         style="display: none;"
                                         class="rounded-xl border border-amber-300 bg-amber-50 p-3.5 text-xs text-amber-900">
                                        Interactive map tiles are unavailable while offline. {{ $mapPins->count() }} GPS-pinned {{ \Illuminate\Support\Str::plural('ticket', $mapPins->count()) }} recorded in this period.
                                    </div>
                                </div>

                                <div class="print-only hidden pt-1">
                                    <table class="min-w-full divide-y divide-gray-200 text-xs">
                                        <thead class="bg-gray-50 font-semibold text-gray-600 uppercase">
                                            <tr>
                                                <th class="px-2.5 py-2 text-left">Ref</th>
                                                <th class="px-2.5 py-2 text-left">Location</th>
                                                <th class="px-2.5 py-2 text-left">Coordinates</th>
                                                <th class="px-2.5 py-2 text-left">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100">
                                            @foreach ($mapPins->take(15) as $pin)
                                                <tr>
                                                    <td class="px-2.5 py-1.5 font-mono font-semibold text-[#1A2F65]">{{ $pin['reference_number'] }}</td>
                                                    <td class="px-2.5 py-1.5 text-gray-700">{{ $pin['location'] }}</td>
                                                    <td class="px-2.5 py-1.5 font-mono text-gray-600">{{ number_format($pin['latitude'], 6, '.', '') }}, {{ number_format($pin['longitude'], 6, '.', '') }}</td>
                                                    <td class="px-2.5 py-1.5 text-gray-700">{{ $pin['status'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="flex-1 flex items-center justify-center rounded-lg border border-dashed border-gray-200 bg-slate-50 px-4 py-12 text-center text-xs text-gray-500">
                                    No GPS-pinned service requests recorded for the selected reporting period.
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Category Breakdown Table -->
                    <div x-show="tab === 'overview' || tab === 'categories'" class="print-section-block print-avoid-break bg-white shadow-sm rounded-xl border border-gray-200 p-4 sm:p-6 overflow-x-auto">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                            <div>
                                <h2 class="text-lg font-semibold text-etugon-navy">Category Breakdown</h2>
                                <p class="text-xs text-gray-500 mt-0.5">Read-only distribution of community service requests across active and archived categories.</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-etugon-blue/10 text-etugon-navy">
                                {{ $stats['total'] }} Total {{ \Illuminate\Support\Str::plural('Request', $stats['total']) }}
                            </span>
                        </div>

                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-600 uppercase">
                                <tr>
                                    <th class="px-4 py-3">Service Category</th>
                                    <th class="px-4 py-3 text-right">Requests</th>
                                    <th class="px-4 py-3 w-56">Share of Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @forelse ($byCategory as $category)
                                    @php
                                        $share = $stats['total'] > 0
                                            ? round(($category->service_requests_count / $stats['total']) * 100, 1)
                                            : 0;
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-3 font-medium text-gray-900">
                                            {{ $category->category_name }}
                                        </td>
                                        <td class="px-4 py-3 text-right font-semibold text-etugon-navy tabular-nums">
                                            {{ $category->service_requests_count }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="flex items-center gap-3">
                                                <div class="flex-1 h-2 bg-gray-100 rounded-full overflow-hidden">
                                                    <div class="h-full bg-[#3F6AAE] rounded-full" style="width: {{ min($share, 100) }}%;"></div>
                                                </div>
                                                <span class="text-xs font-semibold text-gray-700 w-12 text-right tabular-nums">{{ $share }}%</span>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-4 py-6 text-center text-gray-500">No service categories configured yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </main>
            </div>
        </div>

        <script id="official-map-pins-data" type="application/json">@json($mapPins, JSON_HEX_TAG)</script>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
            window.officialIncidentMap = function () {
                const pinsEl = document.getElementById('official-map-pins-data');
                const pins = pinsEl ? JSON.parse(pinsEl.textContent) : [];
                let mapInstance = null;

                return {
                    pins,
                    mapExpanded: true,
                    mapOffline: false,
                    init() {
                        if (this.pins.length > 0) {
                            this.$nextTick(() => this.renderMap());
                        }
                    },
                    toggleMap() {
                        this.mapExpanded = !this.mapExpanded;
                        if (this.mapExpanded) {
                            this.$nextTick(() => {
                                if (!mapInstance) {
                                    this.renderMap();
                                } else {
                                    setTimeout(() => mapInstance?.invalidateSize(), 120);
                                }
                            });
                        }
                    },
                    renderMap() {
                        const loader = window.etugonLeaflet?.load;
                        if (!loader) {
                            this.mapOffline = true;
                            return;
                        }
                        loader()
                            .then((L) => {
                                this.mapOffline = false;
                                const container = this.$refs.incidentMap || document.getElementById('officialIncidentMap');
                                if (!container) return;

                                const defaultCenter = window.etugonLeaflet?.DAHICAN_CENTER || [6.9214, 126.2540];
                                if (!mapInstance) {
                                    mapInstance = L.map(container).setView(defaultCenter, 15);
                                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                        maxZoom: 19,
                                        attribution: '&copy; OpenStreetMap contributors',
                                    }).addTo(mapInstance);

                                    const bounds = [];
                                    this.pins.forEach((pin) => {
                                        const lat = Number(pin.latitude);
                                        const lng = Number(pin.longitude);
                                        if (Number.isNaN(lat) || Number.isNaN(lng)) return;

                                        bounds.push([lat, lng]);
                                        const popupNode = document.createElement('div');
                                        popupNode.className = 'space-y-0.5 text-xs';

                                        const headerEl = document.createElement('div');
                                        headerEl.className = 'font-bold text-[#1A2F65]';
                                        headerEl.textContent = `${pin.reference_number} (${pin.status})`;

                                        const titleEl = document.createElement('div');
                                        titleEl.className = 'font-medium text-gray-900';
                                        titleEl.textContent = pin.title || '';

                                        const locEl = document.createElement('div');
                                        locEl.className = 'text-gray-600';
                                        locEl.textContent = pin.location || '';

                                        popupNode.appendChild(headerEl);
                                        popupNode.appendChild(titleEl);
                                        popupNode.appendChild(locEl);

                                        L.marker([lat, lng]).addTo(mapInstance).bindPopup(popupNode);
                                    });

                                    if (bounds.length === 1) {
                                        mapInstance.setView(bounds[0], 16);
                                    } else if (bounds.length > 1) {
                                        mapInstance.fitBounds(bounds, { padding: [28, 28], maxZoom: 16 });
                                    }
                                }

                                setTimeout(() => {
                                    mapInstance?.invalidateSize();
                                }, 120);
                            })
                            .catch(() => {
                                this.mapOffline = true;
                            });
                    },
                };
            };

            (function () {
                const categoryCanvas = document.getElementById('categoryChart');
                if (categoryCanvas) {
                    new Chart(categoryCanvas, {
                        type: 'bar',
                        data: {
                            labels: @json($byCategory->pluck('category_name')),
                            datasets: [{
                                label: 'Requests',
                                data: @json($byCategory->pluck('service_requests_count')),
                                backgroundColor: '#3F6AAE',
                                borderRadius: 6
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
                        }
                    });
                }

                const statusCanvas = document.getElementById('statusChart');
                if (statusCanvas) {
                    const statusLabels = @json($byStatus->keys()->values());
                    const statusColorMap = {
                        'Received': '#EAA635',
                        'Assigned': '#3F6AAE',
                        'In Progress': '#1A2F65',
                        'Resolved': '#059669',
                        'Unable to Complete': '#991834',
                        'Rejected': '#991834',
                    };
                    const statusColors = statusLabels.map((label) => statusColorMap[label] || '#64748b');

                    new Chart(statusCanvas, {
                        type: 'doughnut',
                        data: {
                            labels: statusLabels,
                            datasets: [{
                                data: @json($byStatus->values()),
                                backgroundColor: statusColors,
                                borderWidth: 2,
                                borderColor: '#ffffff'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { position: 'bottom' }
                            }
                        }
                    });
                }

                const purokCanvas = document.getElementById('purokChart');
                if (purokCanvas) {
                    new Chart(purokCanvas, {
                        type: 'bar',
                        data: {
                            labels: @json($byPurok->keys()),
                            datasets: [{
                                label: 'Requests',
                                data: @json($byPurok->values()),
                                backgroundColor: '#1A2F65',
                                borderRadius: 6
                            }]
                        },
                        options: {
                            indexAxis: 'y',
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } }
                        }
                    });
                }
            })();
        </script>
    </body>
</html>
