<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>e-Tugon | Tanod / Crew Portal</title>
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
            $lockedStatuses = ['Resolved', 'Unable to Complete', 'Rejected'];
            $totalCount = $assignments->count();
            $activeCount = $assignments->filter(fn ($task) => ! in_array($task->serviceRequest?->status, $lockedStatuses, true))->count();
            $resolvedCount = $assignments->filter(fn ($task) => $task->serviceRequest?->status === 'Resolved')->count();
            $unableCount = $assignments->filter(fn ($task) => $task->serviceRequest?->status === 'Unable to Complete')->count();
            $lockedCount = $assignments->filter(fn ($task) => in_array($task->serviceRequest?->status, $lockedStatuses, true))->count();

            $taskIndex = $assignments->map(function ($task) use ($lockedStatuses) {
                $req = $task->serviceRequest;
                $status = $req->status ?? '';

                return [
                    'id' => $task->assignment_id,
                    'status' => $status,
                    'isLocked' => in_array($status, $lockedStatuses, true),
                    'search' => strtolower(trim(implode(' ', [
                        $req->reference_number ?? '',
                        $req->title ?? '',
                        $req->category->category_name ?? '',
                        $req->location ?? '',
                    ]))),
                ];
            })->values();

            $statusPillClasses = [
                'Resolved' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                'In Progress' => 'bg-[#1A2F65]/10 text-[#1A2F65] border border-[#1A2F65]/25',
                'Assigned' => 'bg-[#3F6AAE]/15 text-[#3F6AAE] border border-[#3F6AAE]/30',
                'Received' => 'bg-[#EAA635]/20 text-amber-900 border border-[#EAA635]/40',
                'Unable to Complete' => 'bg-[#991834]/10 text-[#991834] border border-[#991834]/30',
                'Rejected' => 'bg-[#991834]/10 text-[#991834] border border-[#991834]/30',
            ];
            $defaultStatusPillClass = 'bg-gray-100 text-gray-700 border border-gray-200';

            $priorityPillClasses = [
                'High' => 'bg-[#991834]/10 text-[#991834] border border-[#991834]/25',
                'Medium' => 'bg-[#EAA635]/20 text-amber-900 border border-[#EAA635]/40',
                'Low' => 'bg-slate-100 text-slate-700 border border-slate-200',
            ];
        @endphp

        <div x-data="tanodDashboard()"
             @keydown.escape.window="if (lightboxImage) { lightboxImage = null; } else { mobileMenu = false; notifOpen = false; }"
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
                            <div class="bg-white p-1 rounded-lg flex-shrink-0 shadow-sm" title="e-Tugon | Tanod / Crew Portal">
                                <img src="{{ asset('images/etugon-icon-no-bg.png') }}" alt="e-Tugon" class="h-8 w-8 object-contain">
                            </div>
                            <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="min-w-0">
                                <div class="font-bold text-base tracking-tight text-white leading-tight">e-Tugon</div>
                                <div class="text-xs text-blue-200 truncate">Tanod / Crew Portal</div>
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
                                @click="setTab('all')"
                                title="All Field Tasks ({{ $totalCount }})"
                                :class="[
                                    tab === 'all' ? 'bg-etugon-blue text-white shadow-sm border-l-4 border-[#EAA635]' : 'border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white',
                                    sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''
                                ]"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                                </svg>
                                <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">All Field Tasks</span>
                            </span>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-2 py-0.5 rounded-full text-xs bg-white/15 text-white font-semibold">
                                {{ $totalCount }}
                            </span>
                        </button>

                        <button type="button"
                                @click="setTab('active')"
                                title="Active Tasks ({{ $activeCount }})"
                                :class="[
                                    tab === 'active' ? 'bg-etugon-blue text-white shadow-sm border-l-4 border-[#EAA635]' : 'border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white',
                                    sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''
                                ]"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Active Tasks</span>
                            </span>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-2 py-0.5 rounded-full text-xs bg-[#EAA635] text-etugon-navy font-bold">
                                {{ $activeCount }}
                            </span>
                        </button>

                        <button type="button"
                                @click="setTab('completed')"
                                title="Completed / Locked ({{ $lockedCount }})"
                                :class="[
                                    tab === 'completed' ? 'bg-etugon-blue text-white shadow-sm border-l-4 border-[#EAA635]' : 'border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white',
                                    sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''
                                ]"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Completed / Locked</span>
                            </span>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-2 py-0.5 rounded-full text-xs bg-white/15 text-white font-semibold">
                                {{ $lockedCount }}
                            </span>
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
                                <div class="text-xs text-blue-200 truncate">{{ auth()->user()->role->role_name ?? 'Tanod / Crew' }}</div>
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
                <header class="sticky top-0 z-20 bg-white/95 backdrop-blur-sm border-b border-gray-200 px-4 sm:px-6 lg:px-8 py-3.5 flex items-center justify-between gap-4">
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
                            <h1 class="font-semibold text-lg sm:text-xl text-etugon-navy truncate">Tanod / Crew Field Tasks</h1>
                            <p class="text-xs text-gray-500 truncate">Field dispatch &amp; on-site resolution — Barangay Dahican</p>
                        </div>
                    </div>

                    <!-- Notification Bell Dropdown -->
                    <div class="relative flex-shrink-0" @click.away="notifOpen = false">
                        <button type="button"
                                @click="notifOpen = !notifOpen"
                                aria-label="Toggle notifications"
                                :aria-expanded="notifOpen"
                                class="text-etugon-navy hover:bg-slate-100 p-2 rounded-full relative transition focus:outline-none focus:ring-2 focus:ring-etugon-blue">
                            <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            @if ($unreadCount > 0)
                                <span class="absolute -top-0.5 -right-0.5 min-w-[1.125rem] h-[1.125rem] px-1 rounded-full bg-[#991834] text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white">
                                    {{ $unreadCount }}
                                </span>
                            @endif
                        </button>

                        <div x-show="notifOpen"
                             style="display: none;"
                             x-transition
                             class="absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-xl shadow-lg border border-gray-200 z-40 overflow-hidden">
                            <div class="px-4 py-3 border-b border-gray-100 bg-slate-50 flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold text-etugon-navy">
                                    Notifications ({{ $notifications->count() }})
                                </span>
                                @if ($unreadCount > 0)
                                    <span class="text-xs font-medium text-etugon-blue">{{ $unreadCount }} unread</span>
                                @endif
                            </div>

                            <div class="max-h-80 overflow-y-auto divide-y divide-gray-100">
                                @forelse ($notifications as $notif)
                                    <div class="p-3.5 transition flex items-start justify-between gap-3 text-sm {{ ! $notif->is_read ? 'bg-blue-50/70 hover:bg-blue-50' : 'bg-white opacity-75' }}">
                                        <div class="min-w-0">
                                            <p class="text-gray-800 leading-snug">{{ $notif->message }}</p>
                                            @if ($notif->created_at)
                                                <p class="text-xs text-gray-500 mt-1">{{ \Illuminate\Support\Carbon::parse($notif->created_at)->diffForHumans() }}</p>
                                            @endif
                                        </div>
                                        @if (! $notif->is_read)
                                            <form method="POST" action="{{ route('notifications.read', $notif) }}" class="flex-shrink-0">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1 rounded-md text-xs font-medium text-etugon-blue bg-etugon-blue/10 hover:bg-etugon-navy hover:text-white transition">
                                                    Mark read
                                                </button>
                                            </form>
                                        @else
                                            <span class="flex-shrink-0 px-2 py-0.5 rounded text-xs font-medium text-gray-400">
                                                Read
                                            </span>
                                        @endif
                                    </div>
                                @empty
                                    <div class="px-4 py-8 text-center text-sm text-gray-500">
                                        You're all caught up — no unread notifications.
                                    </div>
                                @endforelse
                            </div>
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

                    @if ($errors->any())
                        <div class="p-4 bg-red-50 border border-etugon-red/30 text-etugon-red rounded-lg text-sm">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <!-- 4-Column Responsive KPI Strip -->
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-[#1A2F65] shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Total Assigned</div>
                            <div class="mt-1 text-2xl font-bold text-etugon-navy tabular-nums">{{ $totalCount }}</div>
                        </div>
                        <div class="bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-[#EAA635] shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Active / In Progress</div>
                            <div class="mt-1 text-2xl font-bold text-amber-800 tabular-nums">{{ $activeCount }}</div>
                        </div>
                        <div class="bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-emerald-600 shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Resolved</div>
                            <div class="mt-1 text-2xl font-bold text-emerald-600 tabular-nums">{{ $resolvedCount }}</div>
                        </div>
                        <div class="bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-[#991834] shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Unable to Complete</div>
                            <div class="mt-1 text-2xl font-bold text-[#991834] tabular-nums">{{ $unableCount }}</div>
                        </div>
                    </div>

                    <!-- Filter Pills & Live Search Toolbar -->
                    <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                        <div>
                            <!-- All Field Tasks Filters -->
                            <div x-show="tab === 'all'"
                                 class="flex flex-wrap items-center gap-1.5"
                                 role="group"
                                 aria-label="Filter all field tasks">
                                @foreach (['all' => 'All', 'active' => 'Active', 'Resolved' => 'Resolved', 'Unable to Complete' => 'Unable to Complete'] as $filterValue => $filterLabel)
                                    <button type="button"
                                            @click="setStatusFilter(@js($filterValue))"
                                            :class="statusFilter === @js($filterValue) ? 'bg-[#1A2F65] text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-etugon-blue/10 hover:text-etugon-navy'"
                                            class="min-h-[36px] px-3 py-1.5 rounded-full text-xs font-semibold transition">
                                        {{ $filterLabel }}
                                    </button>
                                @endforeach
                            </div>

                            <!-- Active Tasks Filters -->
                            <div x-show="tab === 'active'"
                                 style="display: none;"
                                 class="flex flex-wrap items-center gap-1.5"
                                 role="group"
                                 aria-label="Filter active tasks">
                                @foreach (['active' => 'All Active', 'Assigned' => 'Assigned', 'In Progress' => 'In Progress'] as $filterValue => $filterLabel)
                                    <button type="button"
                                            @click="setStatusFilter(@js($filterValue))"
                                            :class="statusFilter === @js($filterValue) ? 'bg-[#1A2F65] text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-etugon-blue/10 hover:text-etugon-navy'"
                                            class="min-h-[36px] px-3 py-1.5 rounded-full text-xs font-semibold transition">
                                        {{ $filterLabel }}
                                    </button>
                                @endforeach
                            </div>

                            <!-- Completed / Locked Filters -->
                            <div x-show="tab === 'completed'"
                                 style="display: none;"
                                 class="flex flex-wrap items-center gap-1.5"
                                 role="group"
                                 aria-label="Filter completed tasks">
                                @foreach (['completed' => 'All Completed', 'Resolved' => 'Resolved', 'Unable to Complete' => 'Unable to Complete'] as $filterValue => $filterLabel)
                                    <button type="button"
                                            @click="setStatusFilter(@js($filterValue))"
                                            :class="statusFilter === @js($filterValue) ? 'bg-[#1A2F65] text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-etugon-blue/10 hover:text-etugon-navy'"
                                            class="min-h-[36px] px-3 py-1.5 rounded-full text-xs font-semibold transition">
                                        {{ $filterLabel }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="relative w-full sm:w-80 lg:w-96 shrink-0">
                            <svg class="h-4 w-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <input type="text"
                                   x-model="searchQuery"
                                   placeholder="Search ticket, title, category, or purok..."
                                   aria-label="Search field tasks"
                                   class="w-full min-h-[40px] pl-9 pr-8 rounded-lg border-gray-300 text-sm placeholder:text-[13px] focus:border-etugon-blue focus:ring-etugon-blue">
                            <button type="button"
                                    x-show="searchQuery !== ''"
                                    style="display: none;"
                                    @click="searchQuery = ''"
                                    aria-label="Clear search"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 text-sm font-bold">
                                &times;
                            </button>
                        </div>
                    </div>

                    <!-- Field Task Cards -->
                    <div class="space-y-4">
                        @forelse ($assignments as $task)
                            @php
                                $req = $task->serviceRequest;
                                $isLocked = in_array($req->status, $lockedStatuses, true);
                                $statusPillClass = $statusPillClasses[$req->status] ?? $defaultStatusPillClass;
                                $priorityPillClass = $priorityPillClasses[$req->priority ?? ''] ?? 'bg-slate-100 text-slate-700 border border-slate-200';
                                $priorityEdgeClass = match ($req->priority ?? '') {
                                    'High' => 'border-l-4 border-l-[#991834]',
                                    'Medium' => 'border-l-4 border-l-[#EAA635]',
                                    default => 'border-l-4 border-l-slate-300',
                                };
                            @endphp
                            <div x-show="isTaskVisible({{ $task->assignment_id }})"
                                 class="bg-white p-4 sm:p-6 rounded-xl border border-gray-200 {{ $priorityEdgeClass }} shadow-sm space-y-4">
                                <!-- Top Bar -->
                                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-gray-100">
                                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                                        <span class="font-mono text-sm font-bold text-[#1A2F65] bg-slate-100 px-2.5 py-1 rounded-md">
                                            {{ $req->reference_number }}
                                        </span>
                                        @if ($req->priority)
                                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $priorityPillClass }}">
                                                {{ $req->priority }} Priority
                                            </span>
                                        @endif
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold shrink-0 {{ $statusPillClass }}">
                                        {{ $req->status }}
                                    </span>
                                </div>

                                <!-- Title & Metadata -->
                                <div class="space-y-1.5">
                                    <h3 class="text-base sm:text-lg font-bold text-gray-900 leading-snug">{{ $req->title }}</h3>
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs sm:text-sm text-gray-600">
                                        <span class="inline-flex items-center gap-1.5 font-medium text-etugon-navy">
                                            <svg class="h-4 w-4 text-etugon-blue flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                            </svg>
                                            <span>{{ $req->category->category_name ?? '-' }}</span>
                                        </span>
                                        <span class="text-gray-300">&bull;</span>
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="h-4 w-4 text-etugon-blue flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            <span>{{ $req->location }}</span>
                                        </span>
                                        <x-gps-pin-badge :latitude="$req->latitude"
                                                         :longitude="$req->longitude"
                                                         :ref="$req->reference_number"
                                                         :title="$req->title"
                                                         :location="$req->location" />
                                        @if ($req->resident)
                                            <span class="text-gray-300">&bull;</span>
                                            <span>Resident: <strong class="font-medium text-gray-800">{{ $req->resident->name }}</strong></span>
                                        @endif
                                    </div>
                                    @if ($req->description)
                                        <p class="text-sm text-gray-600 leading-relaxed pt-1">{{ $req->description }}</p>
                                    @endif
                                </div>

                                <!-- Instructions Callout -->
                                @if ($task->instructions)
                                    <div class="border-l-4 border-[#EAA635] bg-amber-50 px-4 py-3 rounded-r-lg text-sm text-etugon-navy">
                                        <strong class="font-semibold">Instructions:</strong> {{ $task->instructions }}
                                    </div>
                                @endif

                                <!-- Attachments (Before / After Photos) -->
                                @if ($req->attachments->count())
                                    <div class="flex flex-wrap gap-2.5 pt-1">
                                        @foreach ($req->attachments as $att)
                                            <button type="button"
                                                    @click="lightboxImage = { url: @js(asset('storage/' . $att->file_path)), label: @js($att->attachment_type . ' Proof') }"
                                                    class="inline-flex items-center gap-1.5 min-h-[38px] px-3 py-1.5 rounded-lg border border-etugon-blue/30 bg-etugon-blue/5 text-xs font-semibold text-etugon-blue hover:bg-etugon-navy hover:text-white transition cursor-pointer">
                                                View {{ $att->attachment_type }} Photo →
                                            </button>
                                        @endforeach
                                    </div>
                                @endif

                                <!-- Task Locked Banner or Touch-Friendly Status Update Form -->
                                @if ($isLocked)
                                    <div class="p-3.5 rounded-lg bg-slate-100 border border-gray-200 text-xs text-gray-700 font-medium flex items-center gap-2">
                                        <svg class="h-4 w-4 text-gray-500 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                        <span>Task Locked ({{ $req->status }}). Contact Barangay Staff if this ticket needs to be reopened.</span>
                                    </div>
                                @else
                                    @php
                                        $hasAfterPhoto = $req->attachments->contains('attachment_type', 'After');
                                        $isErrorForThisCard = ($errors->has('after_photo') || $errors->has('status') || $errors->has('remarks'))
                                            && (! old('submitted_request_id') || (int) old('submitted_request_id') === (int) $req->request_id);
                                        $initialStatus = ((int) old('submitted_request_id') === (int) $req->request_id && old('status'))
                                            ? old('status')
                                            : (in_array($req->status, ['In Progress', 'Unable to Complete', 'Resolved'], true) ? $req->status : 'In Progress');
                                        $initialRemarks = ((int) old('submitted_request_id') === (int) $req->request_id) ? old('remarks', '') : '';
                                    @endphp
                                    <div class="bg-slate-50/80 border border-slate-200/70 rounded-xl p-4 mt-4">
                                        <form method="POST"
                                              action="{{ route('requests.updateStatus', $req) }}"
                                              enctype="multipart/form-data"
                                              x-data="{ selectedStatus: @js($initialStatus), hasAfterPhoto: @js($hasAfterPhoto) }"
                                              class="space-y-3">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="submitted_request_id" value="{{ $req->request_id }}">

                                            @if ($isErrorForThisCard)
                                                <div role="alert" class="rounded-lg border border-[#991834]/30 bg-red-50 px-3 py-2 text-xs font-medium text-[#991834]">
                                                    {{ $errors->first('after_photo') ?: ($errors->first('status') ?: $errors->first('remarks')) }}
                                                </div>
                                            @endif

                                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-start">
                                                <select name="status"
                                                        x-model="selectedStatus"
                                                        class="w-full min-h-[44px] bg-white rounded-lg border-gray-300 text-sm focus:border-etugon-blue focus:ring-etugon-blue">
                                                    @foreach (['In Progress', 'Unable to Complete', 'Resolved'] as $st)
                                                        <option value="{{ $st }}" @selected($initialStatus === $st)>{{ $st }}</option>
                                                    @endforeach
                                                </select>
                                                <div class="sm:col-span-2 space-y-1.5">
                                                    <input type="text"
                                                           name="remarks"
                                                           value="{{ $initialRemarks }}"
                                                           placeholder="Field remarks..."
                                                           x-bind:required="selectedStatus === 'Unable to Complete'"
                                                           class="w-full min-h-[44px] bg-white rounded-lg border-gray-300 text-sm focus:border-etugon-blue focus:ring-etugon-blue">
                                                    <p x-show="selectedStatus === 'Unable to Complete'"
                                                       style="display: none;"
                                                       class="text-xs text-[#991834] bg-[#991834]/5 border border-[#991834]/25 rounded-md px-2.5 py-1.5 font-medium">
                                                        Remarks required for Unable to Complete
                                                    </p>
                                                </div>
                                            </div>
                                            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
                                                <div class="space-y-1.5 flex-1">
                                                    <label for="after-photo-{{ $req->request_id }}" class="block text-xs font-medium text-gray-700">
                                                        <span x-show="selectedStatus !== 'Resolved'">"After" Proof Photo:</span>
                                                        <span x-show="selectedStatus === 'Resolved'" style="display: none;" class="font-semibold text-etugon-navy">
                                                            "After" Proof Photo (Required for Resolved)@if (! $hasAfterPhoto) <span class="text-[#991834]" aria-hidden="true">*</span>@endif
                                                        </span>
                                                    </label>
                                                    <input id="after-photo-{{ $req->request_id }}"
                                                           type="file"
                                                           name="after_photo"
                                                           accept="image/png,image/jpeg"
                                                           x-bind:required="selectedStatus === 'Resolved' && !hasAfterPhoto"
                                                           class="block w-full sm:w-auto text-xs text-gray-600 file:mr-3 file:py-2 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-etugon-blue/10 file:text-etugon-navy hover:file:bg-etugon-blue/20 cursor-pointer">
                                                    <p x-show="selectedStatus === 'Resolved' && !hasAfterPhoto"
                                                       style="display: none;"
                                                       class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-md px-2.5 py-1.5">
                                                        Completion proof photo is mandatory before resolving a field task (BR-03).
                                                    </p>
                                                </div>
                                                <button type="submit"
                                                        :class="selectedStatus === 'Resolved' ? 'bg-emerald-600 hover:bg-emerald-700' : (selectedStatus === 'Unable to Complete' ? 'bg-[#991834] hover:opacity-95' : 'bg-[#1A2F65] hover:bg-[#3F6AAE]')"
                                                        class="w-full sm:w-auto inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 text-white text-sm font-semibold rounded-lg shadow-sm transition shrink-0">
                                                    Update Task
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="bg-white p-8 rounded-xl border border-gray-200 shadow-sm text-center text-gray-500 text-sm">
                                No tasks assigned to you yet.
                            </div>
                        @endforelse

                        @if ($assignments->isNotEmpty())
                            <div x-show="tasks.length > 0 && visibleCount === 0"
                                 style="display: none;"
                                 class="bg-white p-8 rounded-xl border border-gray-200 shadow-sm text-center space-y-3">
                                <p class="text-sm text-gray-500" x-text="emptyStateMessage">No field tasks match your current filter or search.</p>
                                <button type="button"
                                        @click="resetFilters()"
                                        class="inline-flex items-center justify-center min-h-[38px] px-4 py-2 rounded-lg bg-etugon-navy text-white text-xs font-semibold hover:bg-etugon-blue transition">
                                    Reset Filters
                                </button>
                            </div>
                        @endif
                    </div>
                </main>
            </div>

            <x-gps-preview-modal />
            <x-image-lightbox-modal />
        </div>

        <script type="application/json" id="tanod-tasks-data">@json($taskIndex, JSON_HEX_TAG)</script>
        <script>
            window.tanodDashboard = function () {
                const dataEl = document.getElementById('tanod-tasks-data');
                const tasks = dataEl ? JSON.parse(dataEl.textContent) : [];

                const defaultFilterByTab = {
                    all: 'all',
                    active: 'active',
                    completed: 'completed',
                };

                const filterLabels = {
                    all: 'All Field Tasks',
                    active: 'Active Tasks',
                    Assigned: 'Assigned Tasks',
                    'In Progress': 'In Progress Tasks',
                    completed: 'Completed / Locked Tasks',
                    Resolved: 'Resolved Tasks',
                    'Unable to Complete': 'Unable to Complete Tasks',
                };

                return {
                    tasks,
                    tab: 'all',
                    statusFilter: 'all',
                    searchQuery: '',
                    mobileMenu: false,
                    sidebarCollapsed: localStorage.getItem('etugon_sidebar_collapsed') === 'true',
                    notifOpen: false,
                    lightboxImage: null,
                    toggleDesktopSidebar() {
                        this.sidebarCollapsed = !this.sidebarCollapsed;
                        localStorage.setItem('etugon_sidebar_collapsed', String(this.sidebarCollapsed));
                    },
                    setTab(nextTab) {
                        this.tab = nextTab;
                        this.statusFilter = defaultFilterByTab[nextTab] ?? 'all';
                        this.mobileMenu = false;
                    },
                    setStatusFilter(nextFilter) {
                        this.statusFilter = nextFilter;
                    },
                    resetFilters() {
                        this.setTab('all');
                        this.searchQuery = '';
                    },
                    matchesTask(task) {
                        let matchesStatus = true;
                        if (this.statusFilter === 'active') {
                            matchesStatus = !task.isLocked;
                        } else if (this.statusFilter === 'completed') {
                            matchesStatus = task.isLocked;
                        } else if (this.statusFilter !== 'all') {
                            matchesStatus = task.status === this.statusFilter;
                        }

                        if (!matchesStatus) {
                            return false;
                        }

                        const q = this.searchQuery.trim().toLowerCase();
                        return q === '' || task.search.includes(q);
                    },
                    isTaskVisible(id) {
                        const task = this.tasks.find((t) => t.id === id);
                        return task ? this.matchesTask(task) : false;
                    },
                    get visibleCount() {
                        return this.tasks.filter((t) => this.matchesTask(t)).length;
                    },
                    get emptyStateMessage() {
                        const q = this.searchQuery.trim();
                        const label = filterLabels[this.statusFilter] ?? 'field tasks';
                        if (q !== '') {
                            return `No matching tasks found for "${q}" in ${label}.`;
                        }
                        if (this.statusFilter === 'active') {
                            return 'No active field tasks at the moment.';
                        }
                        if (this.statusFilter === 'Assigned') {
                            return 'No assigned field tasks awaiting action.';
                        }
                        if (this.statusFilter === 'In Progress') {
                            return 'No field tasks currently in progress.';
                        }
                        if (this.statusFilter === 'completed') {
                            return 'No completed or locked field tasks yet.';
                        }
                        if (this.statusFilter === 'Resolved') {
                            return 'No resolved field tasks yet.';
                        }
                        if (this.statusFilter === 'Unable to Complete') {
                            return 'No field tasks marked Unable to Complete.';
                        }
                        return 'No field tasks match your current filter or search.';
                    },
                };
            };
        </script>
    </body>
</html>
