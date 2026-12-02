<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>e-Tugon | Staff Dispatch Console</title>
        <link rel="icon" type="image/png" href="{{ asset('images/etugon-icon-no-bg.png') }}">
        <x-pwa-meta />

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50 text-gray-900">
        @php
            $initialTab = $errors->hasAny(['name', 'email', 'role_id', 'contact_number']) ? 'invite' : 'dashboard';
            $pendingPreview = $pendingResidents->take(3);
            $receivedRequests = $requests->where('status', 'Received');
            $showingReceivedOnly = $receivedRequests->isNotEmpty();
            $urgentRequests = ($showingReceivedOnly ? $receivedRequests : $requests)->take(5);

            $requestStatusPillClasses = [
                'Received' => 'bg-[#EAA635]/20 text-amber-900 border border-[#EAA635]/40',
                'Assigned' => 'bg-[#3F6AAE]/15 text-[#3F6AAE] border border-[#3F6AAE]/30',
                'In Progress' => 'bg-[#1A2F65]/10 text-[#1A2F65] border border-[#1A2F65]/25',
                'Resolved' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                'Unable to Complete' => 'bg-[#991834]/10 text-[#991834] border border-[#991834]/30',
                'Rejected' => 'bg-[#991834]/10 text-[#991834] border border-[#991834]/30',
            ];

            $priorityPillClasses = [
                'High' => 'bg-[#991834]/10 text-[#991834] border border-[#991834]/25',
                'Medium' => 'bg-[#EAA635]/20 text-amber-900 border border-[#EAA635]/40',
                'Low' => 'bg-slate-100 text-slate-700 border border-slate-200',
            ];

            $residentStatusMeta = static function (?string $status): array {
                return match ($status) {
                    'Active' => [
                        'group' => 'Active',
                        'label' => 'Active',
                        'class' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                    ],
                    'Pending Approval', 'Pending' => [
                        'group' => 'Pending',
                        'label' => 'Pending',
                        'class' => 'bg-[#EAA635]/20 text-amber-900 border border-[#EAA635]/40',
                    ],
                    'Suspended' => [
                        'group' => 'Suspended',
                        'label' => 'Suspended',
                        'class' => 'bg-[#991834]/10 text-[#991834] border border-[#991834]/30',
                    ],
                    default => [
                        'group' => $status ?: 'Other',
                        'label' => $status ?: 'Unknown',
                        'class' => 'bg-gray-100 text-gray-700 border border-gray-200',
                    ],
                };
            };

            $residentDirectoryData = $residents->values()->map(function ($resident) use ($residentStatusMeta) {
                $meta = $residentStatusMeta($resident->account_status);

                return [
                    'id' => $resident->id,
                    'statusGroup' => $meta['group'],
                    'search' => strtolower(trim(implode(' ', [
                        $resident->name ?? '',
                        $resident->email ?? '',
                        $resident->purok ?? '',
                        $resident->contact_number ?? '',
                    ]))),
                ];
            });
        @endphp

        <div x-data="staffDashboard(@js($initialTab))"
             @keydown.escape.window="if (lightboxImage) { lightboxImage = null; } else { mobileMenu = false; }"
             class="min-h-screen bg-slate-50 flex">

            <!-- Mobile Drawer Backdrop -->
            <div x-show="mobileMenu"
                 style="display: none;"
                 x-transition.opacity
                 @click="mobileMenu = false"
                 class="fixed inset-0 z-40 bg-gray-900/50 lg:hidden"></div>

            <!-- Left Sidebar (Fixed on Desktop lg+, Slide-Over Drawer on Mobile) -->
            <aside :class="[
                       mobileMenu ? 'translate-x-0' : '-translate-x-full pointer-events-none lg:pointer-events-auto lg:translate-x-0',
                       sidebarCollapsed ? 'lg:w-20' : 'lg:w-64'
                   ]"
                   class="fixed inset-y-0 left-0 z-50 w-64 bg-etugon-navy text-white flex flex-col flex-shrink-0 transform transition-all duration-200 ease-in-out lg:fixed lg:inset-y-0 lg:left-0 lg:translate-x-0">

                <div class="flex flex-col h-full justify-between">
                    <!-- Sidebar Header -->
                    <div :class="sidebarCollapsed ? 'lg:px-0 lg:justify-center' : ''"
                         class="px-5 py-5 border-b border-white/10 flex items-center justify-between gap-3 flex-shrink-0">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="bg-white p-1 rounded-lg flex-shrink-0 shadow-sm" title="e-Tugon | Staff Dispatch Console">
                                <img src="{{ asset('images/etugon-icon-no-bg.png') }}" alt="e-Tugon" class="h-8 w-8 object-contain">
                            </div>
                            <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="min-w-0">
                                <div class="font-bold text-base tracking-tight text-white leading-tight">e-Tugon</div>
                                <div class="text-xs text-blue-200 truncate">Staff Dispatch Console</div>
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
                                @click="switchTab('dashboard')"
                                title="Dashboard"
                                :class="[
                                    tab === 'dashboard' ? 'bg-etugon-blue text-white shadow-sm border-l-4 border-[#EAA635]' : 'border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white',
                                    sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''
                                ]"
                                class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-left transition">
                            <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate"><span>Dashboard</span></span>
                        </button>

                        <div>
                            <div :class="sidebarCollapsed ? 'lg:hidden' : ''"
                                 class="text-[11px] font-semibold uppercase tracking-wider text-blue-200/75 px-3 pt-3 pb-1 truncate select-none">
                                Operations
                            </div>
                            <div :class="sidebarCollapsed ? 'lg:block' : ''"
                                 class="hidden border-t border-white/10 my-2 mx-2"
                                 aria-hidden="true"></div>
                        </div>

                        <button type="button"
                                @click="switchTab('approvals')"
                                title="Resident Approvals ({{ $pendingResidents->count() }})"
                                :class="[
                                    tab === 'approvals' ? 'bg-etugon-blue text-white shadow-sm border-l-4 border-[#EAA635]' : 'border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white',
                                    sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''
                                ]"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                                <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Resident Approvals</span>
                            </span>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-2 py-0.5 rounded-full text-xs bg-etugon-gold text-etugon-navy font-bold">
                                {{ $pendingResidents->count() }}
                            </span>
                        </button>

                        <button type="button"
                                @click="switchTab('dispatch')"
                                title="Dispatch Queue ({{ $stats['total'] }})"
                                :class="[
                                    tab === 'dispatch' ? 'bg-etugon-blue text-white shadow-sm border-l-4 border-[#EAA635]' : 'border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white',
                                    sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''
                                ]"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                                <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Dispatch Queue</span>
                            </span>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-2 py-0.5 rounded-full text-xs bg-white/15 text-white font-semibold">
                                {{ $stats['total'] }}
                            </span>
                        </button>

                        <button type="button"
                                @click="switchTab('residents')"
                                title="Residents Directory ({{ $residents->count() }})"
                                :class="[
                                    tab === 'residents' ? 'bg-etugon-blue text-white shadow-sm border-l-4 border-[#EAA635]' : 'border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white',
                                    sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''
                                ]"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Residents Directory</span>
                            </span>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-2 py-0.5 rounded-full text-xs bg-white/15 text-white font-semibold">
                                {{ $residents->count() }}
                            </span>
                        </button>

                        <div>
                            <div :class="sidebarCollapsed ? 'lg:hidden' : ''"
                                 class="text-[11px] font-semibold uppercase tracking-wider text-blue-200/75 px-3 pt-3 pb-1 truncate select-none">
                                Administration
                            </div>
                            <div :class="sidebarCollapsed ? 'lg:block' : ''"
                                 class="hidden border-t border-white/10 my-2 mx-2"
                                 aria-hidden="true"></div>
                        </div>

                        <button type="button"
                                @click="switchTab('invite')"
                                title="Invite Personnel"
                                :class="[
                                    tab === 'invite' ? 'bg-etugon-blue text-white shadow-sm border-l-4 border-[#EAA635]' : 'border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white',
                                    sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''
                                ]"
                                class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-left transition">
                            <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Invite Personnel</span>
                        </button>

                        <button type="button"
                                @click="switchTab('qr')"
                                title="Purok QR Codes"
                                :class="[
                                    tab === 'qr' ? 'bg-etugon-blue text-white shadow-sm border-l-4 border-[#EAA635]' : 'border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white',
                                    sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''
                                ]"
                                class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-left transition">
                            <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4h6v6H4V4zm10 0h6v6h-6V4zM4 14h6v6H4v-6zm10 0h2v2h-2v-2zm4 0h2v2h-2v-2zm-4 4h2v2h-2v-2zm4 0h2v2h-2v-2zm-2-2h2v2h-2v-2z" />
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Purok QR Codes</span>
                        </button>
                    </nav>

                    <!-- Sidebar Footer -->
                    <div :class="sidebarCollapsed ? 'lg:px-2.5 lg:py-3 lg:space-y-2' : ''"
                         class="mt-auto p-4 border-t border-white/10 bg-black/10 space-y-3 flex-shrink-0">
                        <div :class="sidebarCollapsed ? 'lg:justify-center' : ''" class="flex items-center gap-2.5 min-w-0">
                            <x-user-avatar :user="auth()->user()" size="sm" />
                            <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="min-w-0">
                                <div class="text-[11px] text-blue-200 uppercase tracking-wider">Signed in as</div>
                                <div class="text-sm font-semibold text-white truncate">{{ auth()->user()->name }}</div>
                                <div class="text-xs text-blue-200 truncate">{{ auth()->user()->role?->role_name ?? 'Barangay Staff' }}</div>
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
                 class="flex-1 min-w-0 flex flex-col transition-all duration-200">
                <!-- Top Header Bar -->
                <header class="sticky top-0 z-20 bg-white/95 backdrop-blur-sm border-b border-gray-200 px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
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
                            <h1 class="font-semibold text-lg sm:text-xl text-etugon-navy truncate">Barangay Staff Dispatch Console</h1>
                        </div>
                    </div>
                </header>

                <!-- Main Content Area -->
                <main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 space-y-6">
                    @if (session('success'))
                        <div class="p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg text-sm">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if (session('warning'))
                        <div role="status" class="p-4 bg-amber-50 border border-amber-300 text-amber-900 rounded-lg text-sm flex items-start gap-2.5">
                            <svg class="h-5 w-5 text-amber-600 shrink-0 mt-0.5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <span>{{ session('warning') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="p-4 bg-red-50 border border-etugon-red/30 text-etugon-red rounded-lg text-sm">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- TAB 1: Dashboard (Focused Urgent Summary) -->
                    <div x-show="tab === 'dashboard'"
                         @if ($initialTab !== 'dashboard') style="display: none;" @endif
                         class="space-y-6">

                        <!-- 4 KPI Summary Cards -->
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <div class="bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-[#1A2F65] shadow-sm">
                                <div class="text-xs text-gray-500 uppercase font-medium">Total Requests</div>
                                <div class="mt-1 text-2xl font-bold text-etugon-navy tabular-nums">{{ $stats['total'] }}</div>
                            </div>
                            <div class="bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-[#EAA635] shadow-sm">
                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                    <div class="text-xs text-gray-500 uppercase font-medium">New / Received</div>
                                    @if (($overdueCount ?? 0) > 0)
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#991834]/10 text-[#991834] border border-[#991834]/30 whitespace-nowrap">
                                            {{ $overdueCount }} Overdue (&gt;24h)
                                        </span>
                                    @endif
                                </div>
                                <div class="mt-1 text-2xl font-bold text-amber-800 tabular-nums">{{ $stats['received'] }}</div>
                            </div>
                            <div class="bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-[#3F6AAE] shadow-sm">
                                <div class="text-xs text-gray-500 uppercase font-medium">Dispatched / Active</div>
                                <div class="mt-1 text-2xl font-bold text-etugon-blue tabular-nums">{{ $stats['in_progress'] }}</div>
                            </div>
                            <div class="bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-emerald-600 shadow-sm">
                                <div class="text-xs text-gray-500 uppercase font-medium">Resolved</div>
                                <div class="mt-1 text-2xl font-bold text-emerald-600 tabular-nums">{{ $stats['resolved'] }}</div>
                            </div>
                        </div>

                        <!-- Urgent Summary Grid -->
                        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                            <!-- Compact Pending Resident Approvals Preview -->
                            <section class="xl:col-span-5 bg-white shadow-sm rounded-xl border border-gray-200 p-4 sm:p-6 flex flex-col">
                                <div class="flex flex-wrap items-start justify-between gap-2 pb-4 mb-4 border-b border-gray-100">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <h2 class="text-base sm:text-lg font-semibold text-etugon-navy">Pending Resident Approvals</h2>
                                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $pendingResidents->count() ? 'bg-[#EAA635]/20 text-etugon-navy' : 'bg-gray-100 text-gray-600' }}">
                                                {{ $pendingResidents->count() }}
                                            </span>
                                        </div>
                                        <p class="mt-0.5 text-xs text-gray-500">Latest verified registrations awaiting Purok Clearance review.</p>
                                    </div>
                                    <button type="button"
                                            @click="switchTab('approvals')"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-etugon-navy text-white hover:bg-etugon-blue transition shrink-0">
                                        View All Approvals →
                                    </button>
                                </div>

                                @if ($pendingPreview->isNotEmpty())
                                    <div class="space-y-3">
                                        @foreach ($pendingPreview as $pendingResident)
                                            <div class="rounded-lg border border-gray-200 bg-slate-50/60 p-3.5 space-y-2">
                                                <div class="flex items-start justify-between gap-2">
                                                    <div class="min-w-0">
                                                        <div class="font-semibold text-sm text-gray-900 break-words">{{ $pendingResident->name }}</div>
                                                        <div class="text-xs text-gray-500 break-all">{{ $pendingResident->email }}</div>
                                                    </div>
                                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-[#EAA635]/20 text-amber-900 border border-[#EAA635]/40 shrink-0">
                                                        Pending
                                                    </span>
                                                </div>
                                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-gray-600">
                                                    <span>
                                                        <span class="font-medium text-gray-700">Purok:</span>
                                                        {{ $pendingResident->purok ?: '—' }}
                                                    </span>
                                                    @if ($pendingResident->purok_clearance_path)
                                                        <button type="button"
                                                                data-clearance-url="{{ route('staff.residents.clearance', $pendingResident) }}"
                                                                @click="lightboxImage = { url: $el.dataset.clearanceUrl, label: 'Purok Clearance', isPdf: @js(str_ends_with(strtolower((string) $pendingResident->purok_clearance_path), '.pdf')) }"
                                                                class="font-medium text-etugon-blue hover:text-etugon-navy hover:underline cursor-pointer">
                                                            View Purok Clearance
                                                        </button>
                                                    @else
                                                        <span class="text-gray-400">No document</span>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    @if ($pendingResidents->count() > $pendingPreview->count())
                                        <p class="mt-3 text-xs text-gray-500">
                                            Showing latest {{ $pendingPreview->count() }} of {{ $pendingResidents->count() }} pending residents.
                                        </p>
                                    @endif
                                @else
                                    <div class="rounded-lg border border-dashed border-gray-200 bg-slate-50 px-4 py-8 text-center space-y-1.5">
                                        <div class="mx-auto h-9 w-9 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                            <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </div>
                                        <p class="text-sm font-medium text-gray-700">All caught up</p>
                                        <p class="text-xs text-gray-500">No verified resident registrations awaiting approval.</p>
                                    </div>
                                @endif
                            </section>

                            <!-- Compact Urgent / Incoming Requests Preview -->
                            <section class="xl:col-span-7 bg-white shadow-sm rounded-xl border border-gray-200 p-4 sm:p-6 flex flex-col">
                                <div class="flex flex-wrap items-start justify-between gap-2 pb-4 mb-4 border-b border-gray-100">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <h2 class="text-base sm:text-lg font-semibold text-etugon-navy">Urgent / Incoming Requests</h2>
                                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $stats['received'] > 0 ? 'bg-[#EAA635]/20 text-etugon-navy' : 'bg-gray-100 text-gray-600' }}">
                                                {{ $stats['received'] }} Received
                                            </span>
                                        </div>
                                        <p class="mt-0.5 text-xs text-gray-500">
                                            @if ($showingReceivedOnly)
                                                Up to 5 incoming tickets currently awaiting Tanod dispatch.
                                            @else
                                                No new Received tickets — showing latest service requests.
                                            @endif
                                        </p>
                                    </div>
                                    <button type="button"
                                            @click="switchTab('dispatch')"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-etugon-navy text-white hover:bg-etugon-blue transition shrink-0">
                                        Open Dispatch Queue →
                                    </button>
                                </div>

                                @if ($urgentRequests->isNotEmpty())
                                    <div class="divide-y divide-gray-100">
                                        @foreach ($urgentRequests as $req)
                                            @php
                                                $reqStatusClass = $requestStatusPillClasses[$req->status] ?? 'bg-gray-100 text-gray-700 border border-gray-200';
                                                $reqPriorityClass = $priorityPillClasses[$req->priority ?? ''] ?? 'bg-slate-100 text-slate-700 border border-slate-200';
                                            @endphp
                                            <div class="py-3 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                                <div class="min-w-0 space-y-0.5">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <a href="{{ route('requests.track', ['ref' => $req->reference_number]) }}"
                                                           class="font-mono text-xs font-bold text-etugon-navy hover:text-etugon-blue hover:underline">
                                                            {{ $req->reference_number }}
                                                        </a>
                                                        <span class="font-semibold text-sm text-gray-900 break-words">{{ $req->title }}</span>
                                                        @if (! empty($req->is_overdue))
                                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#991834]/10 text-[#991834] border border-[#991834]/30 whitespace-nowrap">
                                                                Overdue &gt;24h
                                                            </span>
                                                        @endif
                                                        @if (! empty($req->possible_duplicate_of))
                                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-300 whitespace-nowrap">
                                                                Possible Duplicate ({{ $req->possible_duplicate_of }})
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="text-xs text-gray-500 break-words flex flex-wrap items-center gap-2">
                                                        <span>
                                                            {{ $req->category->category_name ?? '-' }} • {{ $req->location }}
                                                            @if ($req->assignments->last())
                                                                • <span class="text-gray-600">Assigned: {{ $req->assignments->last()->assignee->name ?? '-' }}</span>
                                                            @endif
                                                        </span>
                                                        <x-gps-pin-badge :latitude="$req->latitude"
                                                                         :longitude="$req->longitude"
                                                                         :ref="$req->reference_number"
                                                                         :title="$req->title"
                                                                         :location="$req->location" />
                                                    </div>
                                                </div>
                                                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                                    @if ($req->priority)
                                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap {{ $reqPriorityClass }}">
                                                            {{ $req->priority }}
                                                        </span>
                                                    @endif
                                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap {{ $reqStatusClass }}">
                                                        {{ $req->status }}
                                                    </span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="rounded-lg border border-dashed border-gray-200 bg-slate-50 px-4 py-8 text-center text-sm text-gray-500">
                                        No service requests submitted yet.
                                    </div>
                                @endif
                            </section>
                        </div>
                    </div>

                    <!-- TAB 2: Pending Resident Approvals (Full Queue) -->
                    <div x-show="tab === 'approvals'"
                         style="display: none;"
                         class="bg-white shadow-sm rounded-xl border border-gray-200 p-4 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                            <h2 class="text-lg font-semibold text-etugon-navy">
                                Pending Resident Approvals (Purok Clearance)
                            </h2>
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $pendingResidents->count() ? 'bg-[#EAA635]/20 text-etugon-navy' : 'bg-gray-100 text-gray-600' }}">
                                {{ $pendingResidents->count() }} Pending
                            </span>
                        </div>

                        <!-- Mobile Card List -->
                        <div class="md:hidden space-y-3">
                            @forelse ($pendingResidents as $resident)
                                <div class="border border-gray-200 rounded-lg p-4 space-y-3 bg-white">
                                    <div class="min-w-0">
                                        <div class="font-semibold text-gray-900 text-sm break-words">{{ $resident->name }}</div>
                                        <div class="text-xs text-gray-500 break-all">{{ $resident->email }}</div>
                                    </div>

                                    <div class="text-xs text-gray-600 flex flex-wrap items-center gap-x-3 gap-y-1">
                                        <span><span class="font-medium text-gray-700">Contact:</span> {{ $resident->contact_number ?? '-' }}</span>
                                        <span><span class="font-medium text-gray-700">Purok:</span> {{ $resident->purok ?? '-' }}</span>
                                    </div>

                                    <div>
                                        @if ($resident->purok_clearance_path)
                                            <button type="button"
                                                    data-clearance-url="{{ route('staff.residents.clearance', $resident) }}"
                                                    @click="lightboxImage = { url: $el.dataset.clearanceUrl, label: 'Purok Clearance', isPdf: @js(str_ends_with(strtolower((string) $resident->purok_clearance_path), '.pdf')) }"
                                                    class="inline-flex items-center text-xs font-medium text-etugon-blue hover:text-etugon-navy hover:underline cursor-pointer">
                                                View Purok Clearance
                                            </button>
                                        @else
                                            <span class="text-xs text-gray-400">No document</span>
                                        @endif
                                    </div>

                                    <div class="grid grid-cols-2 gap-2 pt-1">
                                        <form method="POST" action="{{ route('staff.residents.approve', $resident) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="w-full px-3 py-2 bg-emerald-600 text-white text-xs font-medium rounded-md hover:bg-emerald-700 transition">
                                                Approve
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('staff.residents.reject', $resident) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="w-full px-3 py-2 bg-[#991834] text-white text-xs font-medium rounded-md hover:opacity-90 transition">
                                                Reject
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-lg border border-gray-200 bg-slate-50 px-4 py-6 text-center text-sm text-gray-500">
                                    No verified resident registrations awaiting Purok Clearance approval.
                                </div>
                            @endforelse
                        </div>

                        <!-- Desktop Table -->
                        <div class="hidden md:block overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase">
                                    <tr>
                                        <th class="px-4 py-3 text-left">Resident</th>
                                        <th class="px-4 py-3 text-left">Contact Number</th>
                                        <th class="px-4 py-3 text-left">Purok</th>
                                        <th class="px-4 py-3 text-left">Purok Clearance</th>
                                        <th class="px-4 py-3 text-left">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @forelse ($pendingResidents as $resident)
                                        <tr>
                                            <td class="px-4 py-3">
                                                <div class="font-medium text-gray-900">{{ $resident->name }}</div>
                                                <div class="text-xs text-gray-500">{{ $resident->email }}</div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">{{ $resident->contact_number ?? '-' }}</td>
                                            <td class="px-4 py-3 text-gray-700">{{ $resident->purok ?? '-' }}</td>
                                            <td class="px-4 py-3">
                                                @if ($resident->purok_clearance_path)
                                                    <button type="button"
                                                            data-clearance-url="{{ route('staff.residents.clearance', $resident) }}"
                                                            @click="lightboxImage = { url: $el.dataset.clearanceUrl, label: 'Purok Clearance', isPdf: @js(str_ends_with(strtolower((string) $resident->purok_clearance_path), '.pdf')) }"
                                                            class="text-xs font-medium text-etugon-blue hover:text-etugon-navy hover:underline cursor-pointer">
                                                        View Purok Clearance
                                                    </button>
                                                @else
                                                    <span class="text-xs text-gray-400">No document</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <form method="POST" action="{{ route('staff.residents.approve', $resident) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="px-3 py-1.5 bg-emerald-600 text-white text-xs font-medium rounded-md hover:bg-emerald-700 transition">
                                                            Approve
                                                        </button>
                                                    </form>
                                                    <form method="POST" action="{{ route('staff.residents.reject', $resident) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="px-3 py-1.5 bg-[#991834] text-white text-xs font-medium rounded-md hover:opacity-90 transition">
                                                            Reject
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                                                No verified resident registrations awaiting Purok Clearance approval.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- TAB 3: Incoming Requests & Tanod Dispatch (Full Queue) -->
                    <div x-show="tab === 'dispatch'"
                         style="display: none;"
                         class="bg-white shadow-sm rounded-xl border border-gray-200 p-4 sm:p-6">
                        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">
                            <h2 class="text-lg font-semibold text-etugon-navy">Incoming Requests &amp; Tanod Dispatch</h2>

                            <!-- Compact Status Filter Bar -->
                            <div class="flex flex-wrap items-center gap-1.5">
                                @foreach (['all' => 'All', 'Received' => 'Received', 'overdue' => 'Overdue (>24h)', 'Assigned' => 'Assigned', 'In Progress' => 'In Progress', 'Unable to Complete' => 'Unable to Complete', 'Resolved' => 'Resolved'] as $filterValue => $filterLabel)
                                    <button type="button"
                                            @click="statusFilter = @js($filterValue)"
                                            :class="statusFilter === @js($filterValue) ? 'bg-etugon-navy text-white' : 'bg-gray-100 text-gray-700 hover:bg-etugon-blue/10 hover:text-etugon-navy'"
                                            class="px-2.5 py-1 rounded-full text-xs font-medium transition">
                                        {{ $filterLabel }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Mobile Card List -->
                        <div class="md:hidden space-y-3">
                            @forelse ($requests as $req)
                                @php
                                    $isReopenable = in_array($req->status, ['Unable to Complete', 'Resolved', 'Rejected']);
                                    $reqStatusClass = $requestStatusPillClasses[$req->status] ?? 'bg-gray-100 text-gray-700 border border-gray-200';
                                    $reqPriorityClass = $priorityPillClasses[$req->priority ?? ''] ?? 'bg-slate-100 text-slate-700 border border-slate-200';
                                @endphp
                                <div x-show="statusFilter === 'all' || (statusFilter === 'overdue' ? @js((bool) ($req->is_overdue ?? false)) : statusFilter === @js($req->status))"
                                     class="border border-gray-200 rounded-lg p-4 space-y-3 {{ ! empty($req->is_overdue) ? 'bg-[#991834]/[0.02] border-l-4 border-l-[#991834]' : 'bg-white' }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <a href="{{ route('requests.track', ['ref' => $req->reference_number]) }}" class="font-bold text-etugon-navy font-mono text-sm hover:text-etugon-blue hover:underline truncate">
                                            {{ $req->reference_number }}
                                        </a>
                                        <div class="flex flex-wrap items-center justify-end gap-1.5 shrink-0">
                                            @if (! empty($req->is_overdue))
                                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-[#991834]/10 text-[#991834] border border-[#991834]/30 whitespace-nowrap">Overdue &gt;24h</span>
                                            @endif
                                            @if ($req->priority)
                                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap {{ $reqPriorityClass }}">{{ $req->priority }}</span>
                                            @endif
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap {{ $reqStatusClass }}">{{ $req->status }}</span>
                                        </div>
                                    </div>

                                    @if (! empty($req->possible_duplicate_of))
                                        <div>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-300 whitespace-nowrap">
                                                Possible Duplicate ({{ $req->possible_duplicate_of }})
                                            </span>
                                        </div>
                                    @endif

                                    <div class="space-y-1">
                                        <div class="font-semibold text-gray-900 text-sm break-words">{{ $req->title }}</div>
                                        <div class="text-xs text-gray-500 break-words flex flex-wrap items-center gap-2">
                                            <span>{{ $req->category->category_name ?? '-' }} • {{ $req->location }}</span>
                                            <x-gps-pin-badge :latitude="$req->latitude"
                                                             :longitude="$req->longitude"
                                                             :ref="$req->reference_number"
                                                             :title="$req->title"
                                                             :location="$req->location" />
                                        </div>
                                        @if ($req->assignments->last())
                                            <div class="text-xs text-gray-600">Assigned to: <span class="font-medium text-gray-800">{{ $req->assignments->last()->assignee->name ?? '-' }}</span></div>
                                        @endif
                                    </div>

                                    <div class="pt-2 space-y-2 border-t border-gray-100">
                                        <div class="bg-slate-50/80 p-2.5 rounded-lg border border-slate-200">
                                            <form method="POST" action="{{ route('requests.assign', $req) }}" class="space-y-2">
                                                @csrf
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                    <select name="assigned_to" required class="w-full rounded-md border-gray-300 bg-white text-xs focus:border-etugon-blue focus:ring-etugon-blue">
                                                        <option value="">Select Tanod...</option>
                                                        @foreach ($tanods as $tanod)
                                                            <option value="{{ $tanod->id }}">{{ $tanod->name }}</option>
                                                        @endforeach
                                                    </select>
                                                    <select name="priority" class="w-full rounded-md border-gray-300 bg-white text-xs focus:border-etugon-blue focus:ring-etugon-blue">
                                                        @foreach (['Low', 'Medium', 'High'] as $p)
                                                            <option value="{{ $p }}" @selected($req->priority === $p)>{{ $p }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <input type="text" name="instructions" placeholder="Field instructions" class="w-full rounded-md border-gray-300 bg-white text-xs focus:border-etugon-blue focus:ring-etugon-blue">
                                                <button type="submit" class="w-full min-h-[38px] px-3 py-2 bg-etugon-navy text-white text-xs font-semibold rounded-md hover:bg-etugon-blue transition">
                                                    Dispatch
                                                </button>
                                            </form>
                                        </div>

                                        @if ($isReopenable)
                                            <form method="POST" action="{{ route('requests.updateStatus', $req) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="Received">
                                                <input type="hidden" name="remarks" value="Reopened by Barangay Staff.">
                                                <button type="submit" class="w-full min-h-[38px] px-3 py-2 bg-[#EAA635] text-etugon-navy text-xs font-semibold rounded-md hover:brightness-95 transition">
                                                    Reopen Ticket
                                                </button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('requests.updateStatus', $req) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="Rejected">
                                                <input type="hidden" name="remarks" value="Rejected by Barangay Staff.">
                                                <button type="submit" class="w-full min-h-[38px] px-3 py-2 bg-[#991834] text-white text-xs font-semibold rounded-md hover:opacity-90 transition">
                                                    Reject
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-lg border border-gray-200 bg-slate-50 px-4 py-6 text-center text-sm text-gray-500">
                                    No service requests submitted yet.
                                </div>
                            @endforelse
                        </div>

                        <!-- Desktop Table -->
                        <div class="hidden md:block overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase">
                                    <tr>
                                        <th class="px-4 py-3 text-left">Ref &amp; Concern</th>
                                        <th class="px-4 py-3 text-left">Priority / Status</th>
                                        <th class="px-4 py-3 text-left">Assign Tanod / Crew</th>
                                        <th class="px-4 py-3 text-left">Status Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @forelse ($requests as $req)
                                        @php
                                            $isReopenable = in_array($req->status, ['Unable to Complete', 'Resolved', 'Rejected']);
                                            $reqStatusClass = $requestStatusPillClasses[$req->status] ?? 'bg-gray-100 text-gray-700 border border-gray-200';
                                            $reqPriorityClass = $priorityPillClasses[$req->priority ?? ''] ?? 'bg-slate-100 text-slate-700 border border-slate-200';
                                        @endphp
                                        <tr x-show="statusFilter === 'all' || (statusFilter === 'overdue' ? @js((bool) ($req->is_overdue ?? false)) : statusFilter === @js($req->status))"
                                            class="{{ ! empty($req->is_overdue) ? 'bg-[#991834]/[0.02] border-l-4 border-l-[#991834]' : '' }}">
                                            <td class="py-4 px-4 align-top">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <a href="{{ route('requests.track', ['ref' => $req->reference_number]) }}" class="font-mono font-semibold text-etugon-navy hover:text-etugon-blue hover:underline">
                                                        {{ $req->reference_number }}
                                                    </a>
                                                    @if (! empty($req->is_overdue))
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-[#991834]/10 text-[#991834] border border-[#991834]/30 whitespace-nowrap">
                                                            Overdue &gt;24h
                                                        </span>
                                                    @endif
                                                    @if (! empty($req->possible_duplicate_of))
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-300 whitespace-nowrap">
                                                            Possible Duplicate ({{ $req->possible_duplicate_of }})
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="font-medium text-gray-900">{{ $req->title }}</div>
                                                <div class="text-xs text-gray-500 flex flex-wrap items-center gap-2 mt-0.5">
                                                    <span>{{ $req->category->category_name ?? '-' }} • {{ $req->location }}</span>
                                                    <x-gps-pin-badge :latitude="$req->latitude"
                                                                     :longitude="$req->longitude"
                                                                     :ref="$req->reference_number"
                                                                     :title="$req->title"
                                                                     :location="$req->location" />
                                                </div>
                                            </td>
                                            <td class="py-4 px-4 align-top">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    @if ($req->priority)
                                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap {{ $reqPriorityClass }}">{{ $req->priority }}</span>
                                                    @endif
                                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap {{ $reqStatusClass }}">{{ $req->status }}</span>
                                                </div>
                                                @if ($req->assignments->last())
                                                    <div class="text-xs text-gray-500 mt-1.5">Assigned to: <span class="font-medium text-gray-700">{{ $req->assignments->last()->assignee->name ?? '-' }}</span></div>
                                                @endif
                                            </td>
                                            <td class="py-4 px-4 align-top">
                                                <div class="bg-slate-50/80 p-2.5 rounded-lg border border-slate-200 min-w-[290px]">
                                                    <form method="POST" action="{{ route('requests.assign', $req) }}" class="grid grid-cols-12 gap-2">
                                                        @csrf
                                                        <select name="assigned_to" required class="col-span-8 w-full rounded-md border-gray-300 bg-white text-xs focus:border-etugon-blue focus:ring-etugon-blue">
                                                            <option value="">Select Tanod...</option>
                                                            @foreach ($tanods as $tanod)
                                                                <option value="{{ $tanod->id }}">{{ $tanod->name }}</option>
                                                            @endforeach
                                                        </select>
                                                        <select name="priority" class="col-span-4 w-full rounded-md border-gray-300 bg-white text-xs focus:border-etugon-blue focus:ring-etugon-blue">
                                                            @foreach (['Low', 'Medium', 'High'] as $p)
                                                                <option value="{{ $p }}" @selected($req->priority === $p)>{{ $p }}</option>
                                                            @endforeach
                                                        </select>
                                                        <input type="text" name="instructions" placeholder="Field instructions" class="col-span-8 w-full rounded-md border-gray-300 bg-white text-xs focus:border-etugon-blue focus:ring-etugon-blue">
                                                        <button type="submit" class="col-span-4 w-full whitespace-nowrap px-3 py-1.5 bg-etugon-navy text-white text-xs font-semibold rounded-md hover:bg-etugon-blue transition">Dispatch</button>
                                                    </form>
                                                </div>
                                            </td>
                                            <td class="py-4 px-4 align-top">
                                                @if ($isReopenable)
                                                    <form method="POST" action="{{ route('requests.updateStatus', $req) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="Received">
                                                        <input type="hidden" name="remarks" value="Reopened by Barangay Staff.">
                                                        <button type="submit" class="whitespace-nowrap px-3 py-1.5 bg-[#EAA635] text-etugon-navy text-xs font-semibold rounded-md hover:brightness-95 transition">
                                                            Reopen Ticket
                                                        </button>
                                                    </form>
                                                @else
                                                    <form method="POST" action="{{ route('requests.updateStatus', $req) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="Rejected">
                                                        <input type="hidden" name="remarks" value="Rejected by Barangay Staff.">
                                                        <button type="submit" class="whitespace-nowrap px-3 py-1.5 bg-[#991834] text-white text-xs font-medium rounded-md hover:opacity-90 transition">
                                                            Reject
                                                        </button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-4 py-6 text-center text-gray-500">
                                                No service requests submitted yet.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- TAB 4: Residents Directory (Read-Only) -->
                    <div x-show="tab === 'residents'"
                         style="display: none;"
                         class="bg-white shadow-sm rounded-xl border border-gray-200 p-4 sm:p-6 space-y-5">
                        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-lg font-semibold text-etugon-navy">Residents Directory</h2>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-etugon-blue/10 text-etugon-navy">
                                        <span x-text="filteredResidentsCount">{{ $residents->count() }}</span> / {{ $residents->count() }}
                                    </span>
                                </div>
                                <p class="mt-0.5 text-xs text-gray-500">
                                    Browse all registered Barangay Dahican residents across Active, Pending, and Suspended statuses.
                                </p>
                            </div>

                            <div class="flex flex-col sm:flex-row sm:items-center gap-3 shrink-0">
                                <!-- Status Filter Pills -->
                                <div class="inline-flex items-center gap-1.5 whitespace-nowrap shrink-0" role="group" aria-label="Filter residents by status">
                                    @foreach (['All', 'Active', 'Pending', 'Suspended'] as $resStatus)
                                        <button type="button"
                                                @click="residentStatus = @js($resStatus)"
                                                :class="residentStatus === @js($resStatus) ? 'bg-etugon-navy text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-etugon-blue/10 hover:text-etugon-navy'"
                                                class="px-3 py-1 rounded-full text-xs font-semibold transition">
                                            {{ $resStatus }}
                                        </button>
                                    @endforeach
                                </div>

                                <!-- Search Input -->
                                <div class="relative w-full sm:w-64 shrink-0">
                                    <svg class="h-4 w-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                    <input type="text"
                                           x-model="residentSearch"
                                           placeholder="Search by name, email, or Purok..."
                                           aria-label="Search residents by name, email, or Purok"
                                           class="w-full rounded-lg border-gray-300 shadow-sm text-xs pl-9 pr-8 py-2 focus:border-etugon-blue focus:ring-etugon-blue">
                                    <button type="button"
                                            x-show="residentSearch.length > 0"
                                            style="display: none;"
                                            @click="residentSearch = ''"
                                            aria-label="Clear resident search"
                                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 text-xs font-bold">
                                        &times;
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Mobile Card List -->
                        <div class="md:hidden space-y-3">
                            @forelse ($residents as $resident)
                                @php
                                    $statusInfo = $residentStatusMeta($resident->account_status);
                                @endphp
                                <div x-show="isResidentVisible({{ $resident->id }})"
                                     class="border border-gray-200 rounded-lg p-4 space-y-2.5 bg-white">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="font-semibold text-gray-900 text-sm break-words">{{ $resident->name }}</div>
                                            <div class="text-xs text-gray-500 break-all">{{ $resident->email }}</div>
                                        </div>
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap shrink-0 {{ $statusInfo['class'] }}">
                                            {{ $statusInfo['label'] }}
                                        </span>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-xs text-gray-600 pt-1 border-t border-gray-100">
                                        <div>
                                            <span class="font-medium text-gray-700">Contact Number:</span>
                                            {{ $resident->contact_number ?: '—' }}
                                        </div>
                                        <div>
                                            <span class="font-medium text-gray-700">Purok / Sitio:</span>
                                            {{ $resident->purok ?: '—' }}
                                        </div>
                                    </div>

                                    <div class="text-xs">
                                        <span class="font-medium text-gray-700">Clearance:</span>
                                        @if ($resident->purok_clearance_path)
                                            <button type="button"
                                                    data-clearance-url="{{ route('staff.residents.clearance', $resident) }}"
                                                    @click="lightboxImage = { url: $el.dataset.clearanceUrl, label: 'Purok Clearance', isPdf: @js(str_ends_with(strtolower((string) $resident->purok_clearance_path), '.pdf')) }"
                                                    class="ml-1 font-medium text-etugon-blue hover:text-etugon-navy hover:underline cursor-pointer">
                                                View Purok Clearance
                                            </button>
                                        @else
                                            <span class="ml-1 text-gray-400">—</span>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-lg border border-gray-200 bg-slate-50 px-4 py-6 text-center text-sm text-gray-500">
                                    No registered residents found yet.
                                </div>
                            @endforelse

                            @if ($residents->isNotEmpty())
                                <div x-show="filteredResidentsCount === 0"
                                     style="display: none;"
                                     class="rounded-lg border border-gray-200 bg-slate-50 px-4 py-6 text-center space-y-2">
                                    <p class="text-sm text-gray-500">No residents match your current search or status filter.</p>
                                    <button type="button"
                                            @click="resetResidentFilters()"
                                            class="inline-flex items-center px-3 py-1.5 rounded-md bg-etugon-navy text-white text-xs font-semibold hover:bg-etugon-blue transition">
                                        Reset Filters
                                    </button>
                                </div>
                            @endif
                        </div>

                        <!-- Desktop Table -->
                        <div class="hidden md:block overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase">
                                    <tr>
                                        <th class="px-4 py-3 text-left">RESIDENT</th>
                                        <th class="px-4 py-3 text-left">CONTACT NUMBER</th>
                                        <th class="px-4 py-3 text-left">PUROK / SITIO</th>
                                        <th class="px-4 py-3 text-left">STATUS</th>
                                        <th class="px-4 py-3 text-left">CLEARANCE</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @forelse ($residents as $resident)
                                        @php
                                            $statusInfo = $residentStatusMeta($resident->account_status);
                                        @endphp
                                        <tr x-show="isResidentVisible({{ $resident->id }})">
                                            <td class="px-4 py-3">
                                                <div class="font-medium text-gray-900">{{ $resident->name }}</div>
                                                <div class="text-xs text-gray-500">{{ $resident->email }}</div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700 whitespace-nowrap">
                                                {{ $resident->contact_number ?: '—' }}
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                {{ $resident->purok ?: '—' }}
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $statusInfo['class'] }}">
                                                    {{ $statusInfo['label'] }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                @if ($resident->purok_clearance_path)
                                                    <button type="button"
                                                            data-clearance-url="{{ route('staff.residents.clearance', $resident) }}"
                                                            @click="lightboxImage = { url: $el.dataset.clearanceUrl, label: 'Purok Clearance', isPdf: @js(str_ends_with(strtolower((string) $resident->purok_clearance_path), '.pdf')) }"
                                                            class="text-xs font-medium text-etugon-blue hover:text-etugon-navy hover:underline cursor-pointer">
                                                        View Purok Clearance
                                                    </button>
                                                @else
                                                    <span class="text-xs text-gray-400">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                                                No registered residents found yet.
                                            </td>
                                        </tr>
                                    @endforelse

                                    @if ($residents->isNotEmpty())
                                        <tr x-show="filteredResidentsCount === 0" style="display: none;">
                                            <td colspan="5" class="px-4 py-6 text-center text-sm text-gray-500">
                                                <span>No residents match your current search or status filter.</span>
                                                <button type="button"
                                                        @click="resetResidentFilters()"
                                                        class="ml-2 text-xs font-semibold text-etugon-blue hover:text-etugon-navy hover:underline">
                                                    Reset Filters
                                                </button>
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- TAB 5: Invite Personnel & Active Personnel Directory -->
                    <div x-show="tab === 'invite'"
                         @if ($initialTab !== 'invite') style="display: none;" @endif
                         class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                        <div class="xl:col-span-7 min-w-0">
                            <x-invite-personnel-card :invitable-roles="$invitableRoles" :initial-tab="$initialTab" :standalone="false" class="w-full" />
                        </div>

                        <div class="xl:col-span-5 min-w-0 bg-white shadow-sm rounded-xl border border-gray-200 p-4 sm:p-6">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-4 pb-3 border-b border-gray-100">
                                <div>
                                    <h2 class="text-lg font-semibold text-etugon-navy">
                                        Active Personnel Directory ({{ $personnel->count() }})
                                    </h2>
                                    <p class="mt-0.5 text-xs text-gray-500">
                                        Onboarded Barangay Officials, Staff, and Tanod / Crew.
                                    </p>
                                </div>
                            </div>

                            @php
                                $rolePillClasses = [
                                    'Tanod / Crew' => 'bg-[#3F6AAE]/15 text-[#3F6AAE] border border-[#3F6AAE]/30',
                                    'Barangay Official' => 'bg-[#EAA635]/20 text-amber-900 border border-[#EAA635]/40',
                                    'Barangay Staff' => 'bg-[#1A2F65]/10 text-[#1A2F65] border border-[#1A2F65]/20',
                                ];
                            @endphp

                            <div class="space-y-3 max-h-[32rem] overflow-y-auto pr-0.5">
                                @forelse ($personnel as $member)
                                    @php
                                        $roleName = $member->role->role_name ?? 'Personnel';
                                        $rolePillClass = $rolePillClasses[$roleName] ?? 'bg-gray-100 text-gray-700 border border-gray-200';
                                    @endphp
                                    <div class="border border-gray-200 rounded-lg p-3.5 bg-slate-50/50 space-y-1.5">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <div class="font-semibold text-sm text-gray-900 break-words">{{ $member->name }}</div>
                                                <div class="text-xs text-gray-500 break-all">{{ $member->email }}</div>
                                            </div>
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap shrink-0 {{ $rolePillClass }}">
                                                {{ $roleName }}
                                            </span>
                                        </div>
                                        <div class="text-xs text-gray-600">
                                            <span class="font-medium text-gray-700">Contact:</span> {{ $member->contact_number ?? '—' }}
                                        </div>
                                    </div>
                                @empty
                                    <div class="rounded-lg border border-gray-200 bg-slate-50 px-4 py-6 text-center text-sm text-gray-500">
                                        No barangay personnel accounts found yet.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <!-- TAB 6: Purok QR Codes (FR-02) -->
                    <div x-show="tab === 'qr'"
                         style="display: none;">
                        <x-purok-qr-generator />
                    </div>
                </main>
            </div>

            <x-gps-preview-modal />
            <x-image-lightbox-modal />
        </div>

        <script id="staff-residents-data" type="application/json">@json($residentDirectoryData, JSON_HEX_TAG)</script>
        <script>
            window.staffDashboard = function (initialTab) {
                const dataEl = document.getElementById('staff-residents-data');
                const residents = dataEl ? JSON.parse(dataEl.textContent) : [];

                return {
                    tab: initialTab,
                    statusFilter: 'all',
                    mobileMenu: false,
                    sidebarCollapsed: localStorage.getItem('etugon_sidebar_collapsed') === 'true',
                    lightboxImage: null,
                    residents,
                    residentSearch: '',
                    residentStatus: 'All',
                    toggleDesktopSidebar() {
                        this.sidebarCollapsed = !this.sidebarCollapsed;
                        localStorage.setItem('etugon_sidebar_collapsed', String(this.sidebarCollapsed));
                    },
                    switchTab(nextTab) {
                        this.tab = nextTab;
                        this.mobileMenu = false;
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    },
                    matchesResident(resident) {
                        const statusMatches = this.residentStatus === 'All'
                            || resident.statusGroup === this.residentStatus;
                        if (!statusMatches) {
                            return false;
                        }
                        const q = this.residentSearch.trim().toLowerCase();
                        return q === '' || resident.search.includes(q);
                    },
                    isResidentVisible(id) {
                        const resident = this.residents.find((r) => r.id === id);
                        return resident ? this.matchesResident(resident) : false;
                    },
                    get filteredResidentsCount() {
                        return this.residents.filter((r) => this.matchesResident(r)).length;
                    },
                    resetResidentFilters() {
                        this.residentSearch = '';
                        this.residentStatus = 'All';
                    },
                };
            };
        </script>
    </body>
</html>
