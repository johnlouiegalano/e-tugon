<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>e-Tugon | Resident Portal</title>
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
            $queryPurok = is_string(request()->query('purok'))
                ? \Illuminate\Support\Str::limit(trim(request()->query('purok')), 100, '')
                : '';

            $initialTab = ($errors->hasAny(['category_id', 'other_category', 'contact_number', 'title', 'location', 'latitude', 'longitude', 'description', 'photo']) || $queryPurok !== '')
                ? 'submit'
                : 'dashboard';

            $hasAnyGpsPin = $requests->contains(fn ($r) => $r->latitude !== null && $r->longitude !== null);

            $otherCategoryId = $categories->first(function ($cat) {
                $label = strtolower(trim((string) ($cat->category_name ?? $cat->name ?? '')));

                return $label === 'other';
            })?->category_id;

            $activeStatuses = ['Received', 'Assigned', 'In Progress'];
            $totalSubmitted = $requests->count();
            $activeCount = $requests->whereIn('status', $activeStatuses)->count();
            $resolvedCount = $requests->where('status', 'Resolved')->count();
            $recentRequests = $requests->take(5);

            $statusPillClasses = [
                'Resolved' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                'In Progress' => 'bg-[#1A2F65]/10 text-[#1A2F65] border border-[#1A2F65]/25',
                'Assigned' => 'bg-[#3F6AAE]/15 text-[#3F6AAE] border border-[#3F6AAE]/30',
                'Received' => 'bg-[#EAA635]/20 text-amber-900 border border-[#EAA635]/40',
                'Unable to Complete' => 'bg-[#991834]/10 text-[#991834] border border-[#991834]/30',
                'Rejected' => 'bg-[#991834]/10 text-[#991834] border border-[#991834]/30',
            ];
            $defaultStatusPillClass = 'bg-gray-100 text-gray-700 border border-gray-200';

            $requestIndex = $requests->values()->map(function ($req) use ($activeStatuses) {
                $statusGroup = $req->status === 'Resolved'
                    ? 'Resolved'
                    : (in_array($req->status, $activeStatuses, true) ? 'Active' : 'Other');

                $latestAssignment = $req->assignments->first();

                return [
                    'id' => $req->request_id,
                    'reference_number' => $req->reference_number,
                    'title' => $req->title,
                    'description' => $req->description ?? '',
                    'category' => $req->category->category_name ?? 'Uncategorized',
                    'location' => $req->location ?? '—',
                    'latitude' => $req->latitude !== null ? (float) $req->latitude : null,
                    'longitude' => $req->longitude !== null ? (float) $req->longitude : null,
                    'coordinates_label' => ($req->latitude !== null && $req->longitude !== null)
                        ? number_format((float) $req->latitude, 6, '.', '') . ', ' . number_format((float) $req->longitude, 6, '.', '')
                        : null,
                    'osm_url' => ($req->latitude !== null && $req->longitude !== null)
                        ? sprintf(
                            'https://www.openstreetmap.org/?mlat=%1$s&mlon=%2$s#map=17/%1$s/%2$s',
                            number_format((float) $req->latitude, 6, '.', ''),
                            number_format((float) $req->longitude, 6, '.', '')
                        )
                        : null,
                    'priority' => $req->priority ?: 'Standard',
                    'status' => $req->status,
                    'statusGroup' => $statusGroup,
                    'submitted_at' => $req->submitted_at
                        ? \Illuminate\Support\Carbon::parse($req->submitted_at)->format('M d, Y g:i A')
                        : '—',
                    'assigned_to' => $latestAssignment?->assignee?->name,
                    'attachments' => $req->attachments->map(fn ($att) => [
                        'type' => $att->attachment_type,
                        'url' => asset('storage/' . $att->file_path),
                        'name' => $att->file_name,
                    ])->values(),
                    'history' => $req->statusHistory->map(fn ($item) => [
                        'previous_status' => $item->previous_status,
                        'new_status' => $item->new_status,
                        'remarks' => $item->remarks,
                        'updated_by' => $item->updatedBy?->name ?? 'Barangay Staff',
                        'updated_by_role' => $item->updatedBy?->role?->role_name,
                        'changed_at' => $item->changed_at
                            ? \Illuminate\Support\Carbon::parse($item->changed_at)->format('M d, Y g:i A')
                            : '—',
                    ])->values(),
                    'search' => strtolower(trim(implode(' ', [
                        $req->reference_number ?? '',
                        $req->title ?? '',
                        $req->category->category_name ?? '',
                        $req->location ?? '',
                    ]))),
                ];
            });
        @endphp

        <div x-data="residentDashboard(@js($initialTab), @js((string) old('category_id', '')), @js($otherCategoryId !== null ? (string) $otherCategoryId : ''), @js((string) old('other_category', '')), @js((string) old('latitude', '')), @js((string) old('longitude', '')))"
             @keydown.escape.window="if (lightboxImage) { lightboxImage = null; } else { mobileMenu = false; notifOpen = false; closeTicketModal(); }"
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
                            <div class="bg-white p-1 rounded-lg flex-shrink-0 shadow-sm" title="e-Tugon | Resident Portal">
                                <img src="{{ asset('images/etugon-icon-no-bg.png') }}" alt="e-Tugon" class="h-8 w-8 object-contain">
                            </div>
                            <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="min-w-0">
                                <div class="font-bold text-base tracking-tight text-white leading-tight">e-Tugon</div>
                                <div class="text-xs text-blue-200 truncate">Resident Portal</div>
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

                        <button type="button"
                                @click="switchTab('submit')"
                                title="Submit Request"
                                :class="[
                                    tab === 'submit' ? 'bg-etugon-blue text-white shadow-sm border-l-4 border-[#EAA635]' : 'border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white',
                                    sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''
                                ]"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Submit Request</span>
                            </span>
                            <span x-show="hasSavedDraft"
                                  style="display: none;"
                                  title="Saved offline draft available"
                                  :class="sidebarCollapsed ? 'lg:hidden' : ''"
                                  class="px-2 py-0.5 rounded-full text-[10px] bg-etugon-gold text-etugon-navy font-bold">
                                Draft
                            </span>
                        </button>

                        <button type="button"
                                @click="switchTab('requests')"
                                title="My Requests ({{ $totalSubmitted }})"
                                :class="[
                                    tab === 'requests' ? 'bg-etugon-blue text-white shadow-sm border-l-4 border-[#EAA635]' : 'border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white',
                                    sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''
                                ]"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                                <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">My Requests</span>
                            </span>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-2 py-0.5 rounded-full text-xs bg-white/15 text-white font-semibold">
                                {{ $totalSubmitted }}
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
                                <div class="text-xs text-blue-200 truncate">Resident</div>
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
                            <h1 class="font-semibold text-lg sm:text-xl text-etugon-navy truncate">Resident Dashboard</h1>
                        </div>
                    </div>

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

                    <!-- TAB 1: Dashboard (Clean Summary Layout) -->
                    <div x-show="tab === 'dashboard'"
                         @if ($initialTab !== 'dashboard') style="display: none;" @endif
                         class="space-y-6">

                        <!-- 3-Card KPI Strip -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-[#1A2F65] shadow-sm">
                                <div class="text-xs text-gray-500 uppercase font-medium">Total Submitted</div>
                                <div class="mt-1 text-2xl font-bold text-etugon-navy tabular-nums">{{ $totalSubmitted }}</div>
                            </div>
                            <div class="bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-[#3F6AAE] shadow-sm">
                                <div class="text-xs text-gray-500 uppercase font-medium">Active / Pending</div>
                                <div class="mt-1 text-2xl font-bold text-etugon-blue tabular-nums">{{ $activeCount }}</div>
                            </div>
                            <div class="bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-emerald-600 shadow-sm">
                                <div class="text-xs text-gray-500 uppercase font-medium">Resolved</div>
                                <div class="mt-1 text-2xl font-bold text-emerald-600 tabular-nums">{{ $resolvedCount }}</div>
                            </div>
                        </div>

                        <!-- Quick Action Banner -->
                        <section class="bg-white rounded-xl border border-gray-200 border-l-4 border-l-etugon-navy shadow-sm p-5 sm:p-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                            <div class="min-w-0">
                                <h2 class="text-base sm:text-lg font-semibold text-etugon-navy">Need Barangay Dahican Assistance?</h2>
                                <p class="mt-1 text-xs sm:text-sm text-gray-600">
                                    Submit a new community service request or check live progress on an existing reference ticket.
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                                <button type="button"
                                        @click="switchTab('submit')"
                                        class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-etugon-navy text-white text-xs sm:text-sm font-semibold hover:bg-etugon-blue shadow-sm transition">
                                    + Submit New Service Request
                                </button>
                                <button type="button"
                                        @click="switchTab('requests')"
                                        class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-white border border-etugon-navy/25 text-etugon-navy text-xs sm:text-sm font-semibold hover:bg-etugon-navy/5 transition">
                                    View My Requests
                                </button>
                            </div>
                        </section>

                        <!-- Compact Recent Service Requests Preview -->
                        <section class="bg-white shadow-sm rounded-xl border border-gray-200 p-4 sm:p-6">
                            <div class="flex flex-wrap items-start justify-between gap-2 pb-4 mb-4 border-b border-gray-100">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h2 class="text-base sm:text-lg font-semibold text-etugon-navy">Recent Service Requests</h2>
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-etugon-blue/10 text-etugon-navy">
                                            {{ $totalSubmitted }}
                                        </span>
                                    </div>
                                    <p class="mt-0.5 text-xs text-gray-500">Latest community tickets you submitted to Barangay Dahican.</p>
                                </div>
                                <button type="button"
                                        @click="switchTab('requests')"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-etugon-navy text-white hover:bg-etugon-blue transition shrink-0">
                                    View All Requests →
                                </button>
                            </div>

                            @if ($recentRequests->isNotEmpty())
                                <div class="divide-y divide-gray-100">
                                    @foreach ($recentRequests as $req)
                                        @php
                                            $statusPillClass = $statusPillClasses[$req->status] ?? $defaultStatusPillClass;
                                        @endphp
                                        <div class="py-3 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
                                            <div class="min-w-0 space-y-0.5">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <button type="button"
                                                            @click="openTicketModal({{ $req->request_id }})"
                                                            class="font-mono text-xs font-bold text-etugon-navy hover:text-etugon-blue hover:underline text-left">
                                                        {{ $req->reference_number }}
                                                    </button>
                                                    <span class="font-semibold text-sm text-gray-900 break-words">{{ $req->title }}</span>
                                                </div>
                                                <div class="text-xs text-gray-500 break-words flex flex-wrap items-center gap-2">
                                                    <span>{{ $req->category->category_name ?? '-' }} • {{ $req->location }}</span>
                                                    @if ($req->latitude !== null && $req->longitude !== null)
                                                        <button type="button"
                                                                @click="openTicketModal({{ $req->request_id }}, true)"
                                                                data-gps-badge="📍 View GPS Pin"
                                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#3F6AAE]/10 text-[#1A2F65] border border-[#3F6AAE]/30 hover:bg-[#1A2F65] hover:text-white transition whitespace-nowrap">
                                                            <svg class="h-3.5 w-3.5 shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                            </svg>
                                                            <span>View GPS Pin</span>
                                                        </button>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap {{ $statusPillClass }}">
                                                    {{ $req->status }}
                                                </span>
                                                <button type="button"
                                                        @click="openTicketModal({{ $req->request_id }})"
                                                        class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold text-etugon-blue bg-etugon-blue/10 hover:bg-etugon-navy hover:text-white transition whitespace-nowrap">
                                                    Track →
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="rounded-lg border border-dashed border-gray-200 bg-slate-50 px-4 py-8 text-center space-y-2">
                                    <p class="text-sm font-medium text-gray-700">No service requests submitted yet.</p>
                                    <p class="text-xs text-gray-500">Report a streetlight, drainage, sanitation, or safety concern anytime.</p>
                                </div>
                            @endif
                        </section>
                    </div>

                    <!-- TAB 2: Submit a Service Request Form -->
                    <div x-show="tab === 'submit'"
                         @if ($initialTab !== 'submit') style="display: none;" @endif
                         class="bg-white shadow-sm rounded-xl border border-gray-200 p-4 sm:p-6">

                        <!-- Saved Offline Draft Banner -->
                        <div x-show="hasSavedDraft"
                             style="display: none;"
                             x-transition
                             role="status"
                             class="mb-5 rounded-xl border border-amber-300 bg-amber-50 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <div class="h-8 w-8 rounded-full bg-[#EAA635]/25 text-amber-900 flex items-center justify-center shrink-0 mt-0.5">
                                    <svg class="h-4 w-4" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-amber-950">Saved Offline Draft Available</p>
                                    <p class="text-xs text-amber-900/90 mt-0.5" x-text="draftBannerText">
                                        You have an unsent service request draft saved on this device.
                                    </p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <button type="button"
                                        @click="loadDraft()"
                                        class="px-3 py-1.5 rounded-lg bg-[#1A2F65] text-white text-xs font-semibold hover:bg-etugon-blue transition">
                                    Load Draft
                                </button>
                                <button type="button"
                                        @click="discardDraft()"
                                        class="px-3 py-1.5 rounded-lg bg-white border border-amber-300 text-amber-900 text-xs font-semibold hover:bg-amber-100 transition">
                                    Discard Draft
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                            <div>
                                <h2 class="text-lg font-semibold text-etugon-navy">Submit a Service Request</h2>
                                <p class="text-xs text-gray-500 mt-0.5">Report a barangay concern or save a draft offline until you reconnect.</p>
                            </div>
                            <span id="offline-badge"
                                  x-show="hasSavedDraft"
                                  style="display: none;"
                                  class="text-xs px-2.5 py-1 rounded-full bg-etugon-gold/20 text-etugon-navy font-semibold">
                                Offline Draft Saved
                            </span>
                        </div>

                        <form id="request-form"
                              method="POST"
                              action="{{ route('requests.store') }}"
                              enctype="multipart/form-data"
                              @submit="handleRequestSubmit($event)"
                              class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @csrf
                            <input type="hidden" name="is_offline_sync" id="is_offline_sync" value="0">

                            <div>
                                <label for="category_id" class="block text-sm font-medium text-gray-700 mb-1">
                                    Service Category <span class="text-etugon-red" aria-hidden="true">*</span>
                                </label>
                                <select name="category_id" id="category_id" x-model="selectedCategory" required class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-etugon-blue focus:ring-etugon-blue">
                                    <option value="">Select category...</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->category_id }}" @selected(old('category_id') == $cat->category_id)>{{ $cat->category_name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('category_id')" class="mt-1.5" />
                            </div>

                            @php
                                $hasVerifiedContactNumber = filled(auth()->user()->contact_number);
                            @endphp
                            <x-contact-number-field :value="$hasVerifiedContactNumber ? auth()->user()->contact_number : old('contact_number', auth()->user()->contact_number)"
                                                    :required="true"
                                                    :readonly="$hasVerifiedContactNumber"
                                                    :changeProfileUrl="$hasVerifiedContactNumber ? route('profile.edit') : null"
                                                    :showRequiredIndicator="true"
                                                    :errors="$errors->get('contact_number')"
                                                    labelClass="block text-sm font-medium text-gray-700 mb-1"
                                                    :inputClass="$hasVerifiedContactNumber
                                                        ? 'w-full rounded-md border-slate-300 bg-slate-100 text-slate-600 cursor-not-allowed shadow-sm text-sm focus:border-slate-300 focus:ring-0'
                                                        : 'w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-etugon-blue focus:ring-etugon-blue'" />

                            <div @if ($otherCategoryId !== null) x-show="String(selectedCategory) === '{{ $otherCategoryId }}'" @else x-show="false" @endif
                                 x-transition
                                 x-cloak
                                 class="md:col-span-2 rounded-lg border border-etugon-blue/30 bg-etugon-blue/5 p-3.5">
                                <label for="other_category" class="block text-sm font-medium text-etugon-navy mb-1">
                                    Specify Other Category <span class="text-etugon-red" aria-hidden="true">*</span>
                                </label>
                                <input type="text"
                                       name="other_category"
                                       id="other_category"
                                       x-model="otherCategory"
                                       @if ($otherCategoryId !== null) x-bind:required="String(selectedCategory) === '{{ $otherCategoryId }}'" @else x-bind:required="false" @endif
                                       maxlength="100"
                                       value="{{ old('other_category') }}"
                                       placeholder="e.g. Stray animal control, damaged barangay signage, fallen tree..."
                                       class="w-full rounded-md border-gray-300 bg-white shadow-sm text-sm focus:border-etugon-blue focus:ring-etugon-blue">
                                <x-input-error :messages="$errors->get('other_category')" class="mt-1.5" />
                            </div>

                            <div>
                                <label for="title" class="block text-sm font-medium text-gray-700 mb-1">
                                    Issue Title <span class="text-etugon-red" aria-hidden="true">*</span>
                                </label>
                                <input type="text" name="title" id="title" required placeholder="e.g. Broken streetlight near basketball court"
                                       value="{{ old('title') }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-etugon-blue focus:ring-etugon-blue">
                                <x-input-error :messages="$errors->get('title')" class="mt-1.5" />
                            </div>

                            <div>
                                <label for="location" class="block text-sm font-medium text-gray-700 mb-1">
                                    Purok / Sitio Location <span class="text-etugon-red" aria-hidden="true">*</span>
                                </label>
                                <input type="text" name="location" id="location" required placeholder="e.g. Purok 3 - Riverside, Near Post #12"
                                       value="{{ old('location', $queryPurok !== '' ? $queryPurok : (auth()->user()->purok ?? '')) }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-etugon-blue focus:ring-etugon-blue">
                                <x-input-error :messages="$errors->get('location')" class="mt-1.5" />
                            </div>

                            <!-- Collapsible / Inline Barangay Dahican GPS Picker -->
                            <div id="gps-picker-box"
                                 :class="gpsValidationError && (gpsLat === '' || gpsLng === '') ? 'border-etugon-red/50 bg-red-50/30' : 'border-slate-200 bg-slate-50/75'"
                                 class="md:col-span-2 rounded-xl border p-3.5 sm:p-4 space-y-3 transition-colors">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-semibold text-etugon-navy">
                                                Pin Exact Location (Barangay Dahican GPS) <span class="text-etugon-red" aria-hidden="true">*</span>
                                            </span>
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#991834]/10 border border-[#991834]/30 text-[#991834]">Required</span>
                                            <span x-show="gpsLat !== '' && gpsLng !== ''"
                                                  style="display: none;"
                                                  class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                GPS Pinned
                                            </span>
                                        </div>
                                        <p class="text-xs text-gray-500 mt-0.5">
                                            Drop a pin in Barangay Dahican, City of Mati (6.9214, 126.2540) or capture your device GPS coordinates for faster field response.
                                        </p>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                                        <button type="button"
                                                @click="toggleSubmitMap()"
                                                :aria-expanded="gpsMapOpen"
                                                class="px-3 py-1.5 rounded-lg border border-etugon-navy/25 bg-white text-etugon-navy text-xs font-semibold hover:bg-etugon-navy hover:text-white transition">
                                            <span x-text="gpsMapOpen ? 'Hide Map' : 'Open Map'">Open Map</span>
                                        </button>
                                        <button type="button"
                                                @click="useMyGpsLocation()"
                                                :disabled="gpsLocating"
                                                class="px-3 py-1.5 rounded-lg bg-etugon-blue text-white text-xs font-semibold hover:bg-etugon-navy disabled:opacity-60 transition">
                                            <span x-text="gpsLocating ? 'Locating...' : 'Use My GPS Location'">Use My GPS Location</span>
                                        </button>
                                        <button type="button"
                                                @click="clearGpsPin()"
                                                :disabled="gpsLat === '' && gpsLng === ''"
                                                class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-gray-700 text-xs font-semibold hover:border-etugon-red hover:text-etugon-red disabled:opacity-40 transition">
                                            Clear Pin
                                        </button>
                                    </div>
                                </div>

                                <div id="gps-required-alert"
                                     x-show="gpsValidationError && (gpsLat === '' || gpsLng === '')"
                                     style="display: none;"
                                     x-transition
                                     role="alert"
                                     class="rounded-lg border border-etugon-red/30 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-etugon-red flex items-start gap-2">
                                    <svg class="h-4 w-4 shrink-0 mt-0.5 text-etugon-red" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <span>
                                        GPS location is required before submitting. Please click <strong>Open Map</strong> to drop a pin or click <strong>Use My GPS Location</strong> first.
                                    </span>
                                </div>

                                <p x-show="gpsStatusMessage !== ''"
                                   style="display: none;"
                                   class="text-xs font-medium text-etugon-navy bg-white border border-slate-200 rounded-lg px-3 py-1.5"
                                   x-text="gpsStatusMessage"></p>

                                <div x-show="gpsMapOpen"
                                     style="display: none;"
                                     x-transition
                                     class="space-y-2">
                                    <div x-show="!gpsMapOffline"
                                         id="dahican-picker-map"
                                         x-ref="submitPickerMap"
                                         class="h-64 w-full rounded-lg border border-gray-300 bg-slate-100 z-0"></div>

                                    <div x-show="gpsMapOffline"
                                         style="display: none;"
                                         class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900">
                                        Interactive map tiles could not be loaded while offline. You can still tap <strong>Use My GPS Location</strong> or save your request as an offline draft.
                                    </div>

                                    <p class="text-[11px] text-gray-500">
                                        Tip: Click anywhere on the Barangay Dahican map to drop or reposition the pin, or drag the marker to fine-tune.
                                    </p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label for="latitude" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1">
                                            Latitude <span class="text-etugon-red" aria-hidden="true">*</span>
                                        </label>
                                        <input type="text"
                                               name="latitude"
                                               id="latitude"
                                               x-model="gpsLat"
                                               value="{{ old('latitude') }}"
                                               readonly
                                               placeholder="Required — pin on map (e.g. 6.921400)"
                                               class="w-full rounded-md border-gray-200 bg-white text-xs font-mono text-gray-700 shadow-sm focus:border-etugon-blue focus:ring-etugon-blue">
                                        @error('latitude')
                                            <p class="mt-1 text-xs font-medium text-etugon-red">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label for="longitude" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1">
                                            Longitude <span class="text-etugon-red" aria-hidden="true">*</span>
                                        </label>
                                        <input type="text"
                                               name="longitude"
                                               id="longitude"
                                               x-model="gpsLng"
                                               value="{{ old('longitude') }}"
                                               readonly
                                               placeholder="Required — pin on map (e.g. 126.254000)"
                                               class="w-full rounded-md border-gray-200 bg-white text-xs font-mono text-gray-700 shadow-sm focus:border-etugon-blue focus:ring-etugon-blue">
                                        @error('longitude')
                                            <p class="mt-1 text-xs font-medium text-etugon-red">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="md:col-span-2">
                                <label for="description" class="block text-sm font-medium text-gray-700 mb-1">
                                    Detailed Description <span class="text-etugon-red" aria-hidden="true">*</span>
                                </label>
                                <textarea name="description" id="description" rows="3" required placeholder="Describe the issue..."
                                          class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-etugon-blue focus:ring-etugon-blue">{{ old('description') }}</textarea>
                                <x-input-error :messages="$errors->get('description')" class="mt-1.5" />
                            </div>

                            <div class="md:col-span-2">
                                <label for="photo" class="block text-sm font-medium text-gray-700 mb-1">
                                    Photo Proof ("Before" Image) <span class="text-etugon-red" aria-hidden="true">*</span>
                                    <span class="text-xs font-normal text-gray-500">(JPEG/PNG, max 2MB)</span>
                                </label>
                                <input type="file" name="photo" id="photo" accept="image/png,image/jpeg" required
                                       class="mt-1 block w-full text-sm text-gray-700 border border-gray-300 rounded-md shadow-sm cursor-pointer file:mr-3 file:py-2 file:px-3 file:rounded-l-md file:border-0 file:text-xs file:font-semibold file:bg-etugon-blue/10 file:text-etugon-navy hover:file:bg-etugon-blue/20">
                                @error('photo')
                                    <p class="mt-1.5 text-xs font-medium text-etugon-red">{{ $message }}</p>
                                @enderror

                                <div id="photo-preview-wrapper" class="hidden mt-3 flex items-center gap-3 p-2.5 rounded-lg border border-gray-200 bg-slate-50 w-fit">
                                    <img id="photo-preview-img" src="" alt="Selected before photo preview" class="h-16 w-16 object-cover rounded-md border border-gray-200 bg-white">
                                    <div class="text-xs">
                                        <div id="photo-preview-name" class="font-medium text-gray-800 max-w-[200px] truncate"></div>
                                        <button type="button" id="photo-clear-btn" class="mt-1 text-etugon-red hover:underline font-medium">
                                            Remove photo
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="md:col-span-2 flex flex-col sm:flex-row sm:items-center gap-3 pt-2">
                                <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 bg-etugon-navy text-white text-sm font-semibold rounded-lg hover:bg-etugon-blue shadow-sm transition">
                                    Submit Request
                                </button>
                                <button type="button"
                                        id="save-draft-btn"
                                        @click="saveDraft()"
                                        class="w-full sm:w-auto inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 bg-slate-100 border border-slate-300 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-200 transition">
                                    Save Offline Draft
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- TAB 3: My Service Requests -->
                    <div x-show="tab === 'requests'"
                         style="display: none;"
                         class="bg-white shadow-sm rounded-xl border border-gray-200 p-4 sm:p-6 space-y-5">
                        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-lg font-semibold text-etugon-navy">My Service Requests</h2>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-etugon-blue/10 text-etugon-navy">
                                        <span x-text="filteredRequestsCount">{{ $totalSubmitted }}</span> / {{ $totalSubmitted }} {{ \Illuminate\Support\Str::plural('ticket', $totalSubmitted) }}
                                    </span>
                                </div>
                                <p class="mt-0.5 text-xs text-gray-500">Filter by status, search your submissions, or jump directly into live ticket tracking.</p>
                            </div>

                            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                                <!-- Status Filter Pills -->
                                <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter my requests by status">
                                    @foreach (['All', 'Active', 'Resolved'] as $reqFilter)
                                        <button type="button"
                                                @click="requestStatus = @js($reqFilter)"
                                                :class="requestStatus === @js($reqFilter) ? 'bg-etugon-navy text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-etugon-blue/10 hover:text-etugon-navy'"
                                                class="px-3 py-1.5 rounded-full text-xs font-semibold transition">
                                            {{ $reqFilter }}
                                        </button>
                                    @endforeach
                                </div>

                                <!-- Quick Search Input -->
                                <div class="relative w-full sm:w-72">
                                    <svg class="h-4 w-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                    <input type="text"
                                           x-model="requestSearch"
                                           placeholder="Search ref code, title, or category..."
                                           aria-label="Search requests by ref code, title, or category"
                                           class="w-full rounded-lg border-gray-300 shadow-sm text-xs pl-9 pr-8 py-2 focus:border-etugon-blue focus:ring-etugon-blue">
                                    <button type="button"
                                            x-show="requestSearch.length > 0"
                                            style="display: none;"
                                            @click="requestSearch = ''"
                                            aria-label="Clear request search"
                                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 text-xs font-bold">
                                        &times;
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Mobile Card List -->
                        <div class="md:hidden space-y-3">
                            @forelse ($requests as $req)
                                @php
                                    $statusPillClass = $statusPillClasses[$req->status] ?? $defaultStatusPillClass;
                                @endphp
                                <div x-show="isRequestVisible({{ $req->request_id }})"
                                     class="border border-gray-200 rounded-lg p-4 space-y-2.5 bg-white">
                                    <div class="flex items-center justify-between gap-2">
                                        <button type="button"
                                                @click="openTicketModal({{ $req->request_id }})"
                                                class="font-bold text-etugon-navy font-mono text-sm hover:text-etugon-blue hover:underline truncate text-left">
                                            {{ $req->reference_number }}
                                        </button>
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold shrink-0 {{ $statusPillClass }}">
                                            {{ $req->status }}
                                        </span>
                                    </div>
                                    <div class="font-semibold text-gray-900 text-sm break-words">{{ $req->title }}</div>
                                    <div class="text-xs text-gray-500 break-words">{{ $req->category->category_name ?? '-' }} • {{ $req->location }}</div>

                                    <div class="pt-2 border-t border-gray-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <div class="flex flex-wrap items-center gap-3">
                                            @if ($req->attachments->count())
                                                @foreach ($req->attachments as $att)
                                                    <button type="button"
                                                            @click="lightboxImage = { url: @js(asset('storage/' . $att->file_path)), label: @js($att->attachment_type . ' Proof') }"
                                                            class="text-etugon-blue hover:text-etugon-navy hover:underline font-medium cursor-pointer">
                                                        {{ $att->attachment_type }}
                                                    </button>
                                                @endforeach
                                            @else
                                                <span class="text-gray-400">No photos</span>
                                            @endif
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if ($req->latitude !== null && $req->longitude !== null)
                                                <button type="button"
                                                        @click="openTicketModal({{ $req->request_id }}, true)"
                                                        data-gps-badge="📍 View GPS Pin"
                                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold bg-[#3F6AAE]/10 text-[#1A2F65] border border-[#3F6AAE]/30 hover:bg-[#1A2F65] hover:text-white transition whitespace-nowrap">
                                                    <svg class="h-3.5 w-3.5 shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    </svg>
                                                    <span>View GPS Pin</span>
                                                </button>
                                            @endif
                                            <button type="button"
                                                    @click="openTicketModal({{ $req->request_id }})"
                                                    class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold text-etugon-blue bg-etugon-blue/10 hover:bg-etugon-navy hover:text-white transition whitespace-nowrap">
                                                Track →
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-lg border border-gray-200 bg-slate-50 px-4 py-6 text-center text-sm text-gray-500">
                                    No service requests submitted yet.
                                </div>
                            @endforelse

                            @if ($requests->isNotEmpty())
                                <div x-show="filteredRequestsCount === 0"
                                     style="display: none;"
                                     class="rounded-lg border border-gray-200 bg-slate-50 px-4 py-6 text-center space-y-2">
                                    <p class="text-sm text-gray-500">No service requests match your current filter or search.</p>
                                    <button type="button"
                                            @click="resetRequestFilters()"
                                            class="inline-flex items-center px-3 py-1.5 rounded-md bg-etugon-navy text-white text-xs font-semibold hover:bg-etugon-blue transition">
                                        Reset Filters
                                    </button>
                                </div>
                            @endif
                        </div>

                        <!-- Desktop Table -->
                        <div class="hidden md:block overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-600 uppercase">
                                    <tr>
                                        <th class="px-4 py-3">Ref Code</th>
                                        <th class="px-4 py-3">Concern</th>
                                        <th class="px-4 py-3">Category</th>
                                        <th class="px-4 py-3">Photos</th>
                                        <th class="px-4 py-3">Status</th>
                                        <th class="px-4 py-3 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @forelse ($requests as $req)
                                        @php
                                            $statusPillClass = $statusPillClasses[$req->status] ?? $defaultStatusPillClass;
                                        @endphp
                                        <tr x-show="isRequestVisible({{ $req->request_id }})">
                                            <td class="px-4 py-3 font-mono font-semibold text-etugon-navy whitespace-nowrap">
                                                <button type="button"
                                                        @click="openTicketModal({{ $req->request_id }})"
                                                        class="hover:text-etugon-blue hover:underline text-left">
                                                    {{ $req->reference_number }}
                                                </button>
                                            </td>
                                            <td class="px-4 py-3 font-medium text-gray-900">{{ $req->title }}</td>
                                            <td class="px-4 py-3 text-gray-700">{{ $req->category->category_name ?? '-' }}</td>
                                            <td class="px-4 py-3 space-x-2 text-xs whitespace-nowrap">
                                                @forelse ($req->attachments as $att)
                                                    <button type="button"
                                                            @click="lightboxImage = { url: @js(asset('storage/' . $att->file_path)), label: @js($att->attachment_type . ' Proof') }"
                                                            class="text-etugon-blue hover:text-etugon-navy hover:underline font-medium cursor-pointer">
                                                        {{ $att->attachment_type }}
                                                    </button>
                                                @empty
                                                    <span class="text-gray-400">—</span>
                                                @endforelse
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $statusPillClass }}">
                                                    {{ $req->status }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                                                @if ($req->latitude !== null && $req->longitude !== null)
                                                    <button type="button"
                                                            @click="openTicketModal({{ $req->request_id }}, true)"
                                                            data-gps-badge="📍 View GPS Pin"
                                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold bg-[#3F6AAE]/10 text-[#1A2F65] border border-[#3F6AAE]/30 hover:bg-[#1A2F65] hover:text-white transition">
                                                        <svg class="h-3.5 w-3.5 shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                        </svg>
                                                        <span>View GPS Pin</span>
                                                    </button>
                                                @endif
                                                <button type="button"
                                                        @click="openTicketModal({{ $req->request_id }})"
                                                        class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold text-etugon-blue bg-etugon-blue/10 hover:bg-etugon-navy hover:text-white transition">
                                                    Track →
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="px-4 py-6 text-center text-gray-500">No service requests submitted yet.</td>
                                        </tr>
                                    @endforelse

                                    @if ($requests->isNotEmpty())
                                        <tr x-show="filteredRequestsCount === 0" style="display: none;">
                                            <td colspan="6" class="px-4 py-6 text-center text-sm text-gray-500">
                                                <span>No service requests match your current filter or search.</span>
                                                <button type="button"
                                                        @click="resetRequestFilters()"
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
                </main>
            </div>

            <!-- In-Dashboard Ticket Tracking Modal -->
            <div x-show="selectedTicket !== null"
                 x-cloak
                 x-transition.opacity
                 @click.self="closeTicketModal()"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="ticket-modal-title"
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
                <div class="bg-white w-full max-w-2xl max-h-[90vh] rounded-2xl shadow-2xl overflow-hidden flex flex-col">
                    <!-- Modal Header -->
                    <div class="bg-[#1A2F65] text-white px-5 py-4 flex items-start justify-between gap-4 shrink-0">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold tracking-wide px-2 py-0.5 rounded bg-white/15 text-blue-100"
                                      x-text="selectedTicket?.reference_number"></span>
                                <span class="text-xs text-blue-200">Ticket Tracking Details</span>
                            </div>
                            <h3 id="ticket-modal-title"
                                class="mt-1.5 text-base sm:text-lg font-bold text-white leading-snug break-words"
                                x-text="selectedTicket?.title"></h3>
                        </div>
                        <button type="button"
                                @click="closeTicketModal()"
                                aria-label="Close ticket modal"
                                class="p-1.5 rounded-lg text-blue-100 hover:text-white hover:bg-white/15 transition shrink-0">
                            <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="p-5 sm:p-6 overflow-y-auto space-y-6 flex-1">
                        <!-- Status & Priority Badges -->
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold"
                                  :class="statusBadgeClass(selectedTicket?.status)"
                                  x-text="selectedTicket?.status"></span>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold"
                                  :class="priorityBadgeClass(selectedTicket?.priority)"
                                  x-text="(selectedTicket?.priority || 'Standard') + ' Priority'"></span>
                        </div>

                        <!-- Metadata Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 rounded-xl bg-slate-50 border border-slate-200/80 p-4 text-xs sm:text-sm">
                            <div>
                                <div class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Category</div>
                                <div class="mt-0.5 font-medium text-gray-900" x-text="selectedTicket?.category"></div>
                            </div>
                            <div>
                                <div class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Purok / Location</div>
                                <div class="mt-0.5 font-medium text-gray-900 break-words" x-text="selectedTicket?.location"></div>
                                @if ($hasAnyGpsPin)
                                    <template x-if="selectedTicket && selectedTicket.latitude !== null && selectedTicket.longitude !== null">
                                        <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                            <a :href="selectedTicket.osm_url"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               @click.prevent="toggleModalGpsMap()"
                                               data-gps-badge="📍 View GPS Pin"
                                               class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#3F6AAE]/10 text-[#1A2F65] border border-[#3F6AAE]/30 hover:bg-[#1A2F65] hover:text-white transition">
                                                <svg class="h-3.5 w-3.5 shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                                <span>View GPS Pin</span>
                                            </a>
                                            <span class="font-mono text-[11px] text-gray-500" x-text="selectedTicket.coordinates_label"></span>
                                        </div>
                                    </template>
                                @endif
                            </div>
                            <div>
                                <div class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Submitted Date</div>
                                <div class="mt-0.5 font-medium text-gray-900" x-text="selectedTicket?.submitted_at"></div>
                            </div>
                            <div>
                                <div class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Assigned Tanod / Crew</div>
                                <div class="mt-0.5 font-medium"
                                     :class="selectedTicket?.assigned_to ? 'text-etugon-navy' : 'text-gray-400'"
                                     x-text="selectedTicket?.assigned_to || 'Awaiting staff dispatch'"></div>
                            </div>
                        </div>

                        <!-- Collapsible In-Modal GPS Pin Preview -->
                        @if ($hasAnyGpsPin)
                            <template x-if="selectedTicket && selectedTicket.latitude !== null && selectedTicket.longitude !== null && modalGpsOpen">
                                <div class="rounded-xl border border-[#3F6AAE]/30 bg-slate-50 p-3.5 space-y-2.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <span class="font-semibold text-[#1A2F65]">
                                            Pinned Barangay Dahican Coordinates:
                                            <span class="font-mono font-normal text-gray-700" x-text="selectedTicket.coordinates_label"></span>
                                        </span>
                                        <a :href="selectedTicket.osm_url"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-[#1A2F65] text-white hover:bg-[#3F6AAE] font-semibold transition">
                                            Open in OpenStreetMap &nearr;
                                        </a>
                                    </div>
                                    <div x-show="!modalMapOffline"
                                         id="resident-modal-gps-map"
                                         class="h-56 w-full rounded-lg border border-gray-200 bg-slate-100 z-0"></div>
                                    <div x-show="modalMapOffline"
                                         style="display: none;"
                                         class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900">
                                        Interactive map tiles are currently offline. Exact coordinates (<span class="font-mono font-semibold" x-text="selectedTicket.coordinates_label"></span>) are saved with your ticket.
                                    </div>
                                </div>
                            </template>
                        @endif

                        <!-- Full Description -->
                        <div>
                            <h4 class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">Full Description</h4>
                            <p class="text-sm text-gray-700 leading-relaxed whitespace-pre-line break-words bg-white border border-gray-200 rounded-lg p-3.5"
                               x-text="selectedTicket?.description || 'No description provided.'"></p>
                        </div>

                        <!-- Photo Proofs -->
                        <template x-if="selectedTicket && selectedTicket.attachments.length > 0">
                            <div>
                                <h4 class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-2.5">Photo Proofs (Before &amp; After)</h4>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <template x-for="(att, idx) in selectedTicket.attachments" :key="idx">
                                        <div class="rounded-xl border border-gray-200 bg-slate-50 p-2.5 space-y-2">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-xs font-semibold text-etugon-navy" x-text="att.type + ' Proof'"></span>
                                                <button type="button"
                                                        @click="lightboxImage = { url: att.url, label: att.type + ' Proof' }"
                                                        class="text-xs font-medium text-etugon-blue hover:text-etugon-navy hover:underline cursor-pointer">
                                                    Open Full Image →
                                                </button>
                                            </div>
                                            <button type="button"
                                                    @click="lightboxImage = { url: att.url, label: att.type + ' Proof' }"
                                                    :aria-label="'Open ' + att.type + ' Proof full image'"
                                                    class="block w-full overflow-hidden rounded-lg border border-gray-200 bg-white cursor-zoom-in focus:outline-none focus:ring-2 focus:ring-etugon-blue">
                                                <img :src="att.url" :alt="att.type + ' proof photo'" class="w-full h-40 object-cover hover:opacity-95 transition">
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <!-- Status Timeline -->
                        <div class="space-y-4">
                            <h4 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Status Timeline</h4>

                            <!-- 4-Step Progress Bar -->
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                <template x-for="(step, idx) in timelineSteps()" :key="idx">
                                    <div class="rounded-xl border p-3 text-center transition"
                                         :class="step.state === 'error'
                                             ? 'border-[#991834]/30 bg-[#991834]/10 text-[#991834]'
                                             : (step.state === 'done'
                                                 ? 'border-emerald-200 bg-emerald-50 text-emerald-900'
                                                 : (step.state === 'current'
                                                     ? 'border-etugon-blue bg-etugon-blue/10 text-etugon-navy shadow-sm'
                                                     : 'border-gray-200 bg-slate-50 text-gray-400'))">
                                        <div class="mx-auto h-7 w-7 rounded-full flex items-center justify-center text-xs font-bold"
                                             :class="step.state === 'error'
                                                 ? 'bg-[#991834] text-white'
                                                 : (step.state === 'done'
                                                     ? 'bg-emerald-600 text-white'
                                                     : (step.state === 'current'
                                                         ? 'bg-[#1A2F65] text-white'
                                                         : 'bg-gray-200 text-gray-500'))">
                                            <template x-if="step.state === 'done'">
                                                <svg class="h-4 w-4" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                </svg>
                                            </template>
                                            <template x-if="step.state !== 'done'">
                                                <span x-text="idx + 1"></span>
                                            </template>
                                        </div>
                                        <div class="mt-2 text-xs font-bold leading-tight" x-text="step.label"></div>
                                    </div>
                                </template>
                            </div>

                            <!-- Chronological History Log -->
                            <div class="space-y-3 pt-1">
                                <!-- Initial Submission Entry -->
                                <div class="relative pl-5 border-l-2 border-etugon-blue/40 pb-2">
                                    <span class="absolute -left-[7px] top-1 h-3 w-3 rounded-full bg-etugon-navy ring-4 ring-white"></span>
                                    <div class="text-sm font-semibold text-gray-900">Received</div>
                                    <div class="text-xs text-gray-500" x-text="'Submitted on ' + (selectedTicket?.submitted_at || '—')"></div>
                                </div>

                                <template x-if="selectedTicket && selectedTicket.history.length > 0">
                                    <div class="space-y-3">
                                        <template x-for="(entry, idx) in selectedTicket.history" :key="idx">
                                            <div class="relative pl-5 border-l-2 border-etugon-blue/40 pb-2 last:pb-0">
                                                <span class="absolute -left-[7px] top-1 h-3 w-3 rounded-full ring-4 ring-white"
                                                      :class="entry.new_status === 'Resolved'
                                                          ? 'bg-emerald-600'
                                                          : ((entry.new_status === 'Unable to Complete' || entry.new_status === 'Rejected')
                                                              ? 'bg-[#991834]'
                                                              : 'bg-etugon-blue')"></span>
                                                <div class="text-sm font-semibold text-gray-900">
                                                    <span x-text="entry.previous_status ? (entry.previous_status + ' → ' + entry.new_status) : entry.new_status"></span>
                                                </div>
                                                <div class="text-xs text-gray-500">
                                                    <span x-text="'Updated by ' + entry.updated_by + (entry.updated_by_role ? ' (' + entry.updated_by_role + ')' : '') + ' • ' + entry.changed_at"></span>
                                                </div>
                                                <template x-if="entry.remarks">
                                                    <p class="mt-1 text-xs sm:text-sm text-gray-700 bg-slate-50 border border-gray-200 rounded-md px-3 py-2"
                                                       x-text="entry.remarks"></p>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="selectedTicket && selectedTicket.history.length === 0">
                                    <p class="text-xs text-gray-500 pl-5">
                                        Ticket received and awaiting Barangay Staff dispatch.
                                    </p>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-5 py-3.5 bg-slate-50 border-t border-gray-200 flex items-center justify-end shrink-0">
                        <button type="button"
                                @click="closeTicketModal()"
                                class="px-4 py-2 rounded-lg bg-etugon-navy text-white text-xs sm:text-sm font-semibold hover:bg-etugon-blue transition">
                            Close
                        </button>
                    </div>
                </div>
            </div>

            <!-- In-Page Image Lightbox Modal -->
            <x-image-lightbox-modal />
        </div>

        <script id="resident-requests-data" type="application/json">@json($requestIndex, JSON_HEX_TAG)</script>
        <script>
            window.residentDashboard = function (initialTab, initialCategory = '', otherCategoryId = '', initialOtherCategory = '', initialLat = '', initialLng = '') {
                const DRAFT_KEY = 'etugon_offline_draft';
                const DRAFT_FIELDS = ['category_id', 'other_category', 'contact_number', 'title', 'location', 'latitude', 'longitude', 'description'];
                const DAHICAN_CENTER = [6.9214, 126.2540];
                const dataEl = document.getElementById('resident-requests-data');
                const requests = dataEl ? JSON.parse(dataEl.textContent) : [];

                let submitMapInstance = null;
                let submitMarkerInstance = null;
                let modalMapInstance = null;
                let modalMarkerInstance = null;

                return {
                    tab: initialTab,
                    mobileMenu: false,
                    sidebarCollapsed: localStorage.getItem('etugon_sidebar_collapsed') === 'true',
                    notifOpen: false,
                    selectedTicket: null,
                    lightboxImage: null,
                    modalGpsOpen: false,
                    modalMapOffline: false,
                    gpsLat: String(initialLat ?? ''),
                    gpsLng: String(initialLng ?? ''),
                    gpsMapOpen: Boolean(initialLat && initialLng),
                    gpsMapOffline: false,
                    gpsLocating: false,
                    gpsStatusMessage: '',
                    gpsValidationError: false,
                    toggleDesktopSidebar() {
                        this.sidebarCollapsed = !this.sidebarCollapsed;
                        localStorage.setItem('etugon_sidebar_collapsed', String(this.sidebarCollapsed));
                    },
                    selectedCategory: String(initialCategory ?? ''),
                    otherCategoryId: String(otherCategoryId ?? ''),
                    otherCategory: String(initialOtherCategory ?? ''),
                    requests,
                    requestStatus: 'All',
                    requestSearch: '',
                    hasSavedDraft: false,
                    draftSavedTitle: '',
                    draftFeedback: '',
                    init() {
                        this.checkSavedDraft();
                        this.$watch('selectedCategory', (value) => {
                            if (this.otherCategoryId === '' || String(value) !== this.otherCategoryId) {
                                this.otherCategory = '';
                            }
                        });
                        if (this.gpsMapOpen && this.tab === 'submit') {
                            this.$nextTick(() => this.ensureSubmitMap());
                        }
                    },
                    toggleSubmitMap() {
                        this.gpsMapOpen = !this.gpsMapOpen;
                        if (this.gpsMapOpen) {
                            this.$nextTick(() => this.ensureSubmitMap());
                        }
                    },
                    setGpsCoordinates(lat, lng, message = '') {
                        const latNum = Number(lat);
                        const lngNum = Number(lng);
                        if (Number.isNaN(latNum) || Number.isNaN(lngNum)) {
                            return;
                        }
                        this.gpsLat = latNum.toFixed(6);
                        this.gpsLng = lngNum.toFixed(6);
                        this.gpsValidationError = false;
                        if (message) {
                            this.gpsStatusMessage = message;
                        }
                        this.syncSubmitMapMarker(true);
                    },
                    clearGpsPin() {
                        this.gpsLat = '';
                        this.gpsLng = '';
                        this.gpsStatusMessage = 'GPS pin cleared.';
                        if (submitMapInstance && submitMarkerInstance) {
                            submitMapInstance.removeLayer(submitMarkerInstance);
                            submitMarkerInstance = null;
                        }
                    },
                    useMyGpsLocation() {
                        if (!navigator.geolocation) {
                            this.gpsStatusMessage = 'Device geolocation is not supported by this browser.';
                            return;
                        }
                        this.gpsLocating = true;
                        this.gpsStatusMessage = 'Detecting your current GPS coordinates...';
                        navigator.geolocation.getCurrentPosition(
                            (position) => {
                                this.gpsLocating = false;
                                this.gpsMapOpen = true;
                                this.setGpsCoordinates(
                                    position.coords.latitude,
                                    position.coords.longitude,
                                    'GPS coordinates captured from your device.'
                                );
                                this.$nextTick(() => this.ensureSubmitMap());
                            },
                            () => {
                                this.gpsLocating = false;
                                this.gpsStatusMessage = 'Unable to read device GPS. Check location permissions or pin directly on the map.';
                            },
                            { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 }
                        );
                    },
                    ensureSubmitMap() {
                        const loader = window.etugonLeaflet?.load;
                        if (!loader) {
                            this.gpsMapOffline = true;
                            return;
                        }
                        loader()
                            .then((L) => {
                                this.gpsMapOffline = false;
                                const container = this.$refs.submitPickerMap || document.getElementById('dahican-picker-map');
                                if (!container) return;

                                const hasCoords = this.gpsLat !== '' && this.gpsLng !== '';
                                const initialCenter = hasCoords
                                    ? [Number(this.gpsLat), Number(this.gpsLng)]
                                    : DAHICAN_CENTER;

                                if (!submitMapInstance) {
                                    submitMapInstance = L.map(container).setView(initialCenter, hasCoords ? 17 : 15);
                                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                        maxZoom: 19,
                                        attribution: '&copy; OpenStreetMap contributors',
                                    }).addTo(submitMapInstance);

                                    submitMapInstance.on('click', (event) => {
                                        this.setGpsCoordinates(
                                            event.latlng.lat,
                                            event.latlng.lng,
                                            'Pinned location on Barangay Dahican map.'
                                        );
                                    });
                                }

                                this.syncSubmitMapMarker(hasCoords);
                                setTimeout(() => {
                                    submitMapInstance?.invalidateSize();
                                }, 120);
                            })
                            .catch(() => {
                                this.gpsMapOffline = true;
                            });
                    },
                    syncSubmitMapMarker(recenter = false) {
                        if (!submitMapInstance || !window.L) {
                            return;
                        }
                        if (this.gpsLat === '' || this.gpsLng === '') {
                            if (submitMarkerInstance) {
                                submitMapInstance.removeLayer(submitMarkerInstance);
                                submitMarkerInstance = null;
                            }
                            return;
                        }
                        const coords = [Number(this.gpsLat), Number(this.gpsLng)];
                        if (!submitMarkerInstance) {
                            submitMarkerInstance = window.L.marker(coords, { draggable: true }).addTo(submitMapInstance);
                            submitMarkerInstance.on('dragend', (event) => {
                                const pos = event.target.getLatLng();
                                this.gpsLat = pos.lat.toFixed(6);
                                this.gpsLng = pos.lng.toFixed(6);
                                this.gpsValidationError = false;
                                this.gpsStatusMessage = 'Adjusted pin position on Barangay Dahican map.';
                            });
                        } else {
                            submitMarkerInstance.setLatLng(coords);
                        }
                        if (recenter) {
                            submitMapInstance.setView(coords, Math.max(submitMapInstance.getZoom(), 16));
                        }
                    },
                    openTicketModal(id, expandGps = false) {
                        const ticket = this.requests.find((r) => r.id === id) || null;
                        if (modalMapInstance) {
                            modalMapInstance.remove();
                            modalMapInstance = null;
                            modalMarkerInstance = null;
                        }
                        this.selectedTicket = ticket;
                        this.modalGpsOpen = Boolean(expandGps && ticket && ticket.latitude !== null && ticket.longitude !== null);
                        if (this.modalGpsOpen) {
                            this.$nextTick(() => this.renderModalGpsMap());
                        }
                    },
                    toggleModalGpsMap() {
                        if (!this.selectedTicket || this.selectedTicket.latitude === null || this.selectedTicket.longitude === null) {
                            return;
                        }
                        this.modalGpsOpen = !this.modalGpsOpen;
                        if (this.modalGpsOpen) {
                            this.$nextTick(() => this.renderModalGpsMap());
                        } else if (modalMapInstance) {
                            modalMapInstance.remove();
                            modalMapInstance = null;
                            modalMarkerInstance = null;
                        }
                    },
                    renderModalGpsMap() {
                        const loader = window.etugonLeaflet?.load;
                        if (!loader || !this.selectedTicket) {
                            this.modalMapOffline = true;
                            return;
                        }
                        loader()
                            .then((L) => {
                                this.modalMapOffline = false;
                                const container = document.getElementById('resident-modal-gps-map');
                                if (!container || !this.selectedTicket) return;

                                const coords = [Number(this.selectedTicket.latitude), Number(this.selectedTicket.longitude)];
                                if (modalMapInstance) {
                                    modalMapInstance.remove();
                                }
                                modalMapInstance = L.map(container).setView(coords, 17);
                                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                    maxZoom: 19,
                                    attribution: '&copy; OpenStreetMap contributors',
                                }).addTo(modalMapInstance);
                                modalMarkerInstance = L.map ? L.marker(coords).addTo(modalMapInstance) : null;
                                if (modalMarkerInstance) {
                                    const el = document.createElement('div');
                                    el.textContent = `${this.selectedTicket.reference_number} • ${this.selectedTicket.location}`;
                                    modalMarkerInstance.bindPopup(el).openPopup();
                                }
                                setTimeout(() => {
                                    modalMapInstance?.invalidateSize();
                                }, 120);
                            })
                            .catch(() => {
                                this.modalMapOffline = true;
                            });
                    },
                    closeTicketModal() {
                        if (modalMapInstance) {
                            modalMapInstance.remove();
                            modalMapInstance = null;
                            modalMarkerInstance = null;
                        }
                        this.modalGpsOpen = false;
                        this.selectedTicket = null;
                    },
                    statusBadgeClass(status) {
                        const map = {
                            Resolved: 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                            'In Progress': 'bg-[#1A2F65]/10 text-[#1A2F65] border border-[#1A2F65]/25',
                            Assigned: 'bg-[#3F6AAE]/15 text-[#3F6AAE] border border-[#3F6AAE]/30',
                            Received: 'bg-[#EAA635]/20 text-amber-900 border border-[#EAA635]/40',
                            'Unable to Complete': 'bg-[#991834]/10 text-[#991834] border border-[#991834]/30',
                            Rejected: 'bg-[#991834]/10 text-[#991834] border border-[#991834]/30',
                        };
                        return map[status] || 'bg-gray-100 text-gray-700 border border-gray-200';
                    },
                    priorityBadgeClass(priority) {
                        const map = {
                            High: 'bg-[#991834]/10 text-[#991834] border border-[#991834]/25',
                            Medium: 'bg-[#EAA635]/20 text-amber-900 border border-[#EAA635]/40',
                            Low: 'bg-slate-100 text-slate-700 border border-slate-200',
                        };
                        return map[priority] || 'bg-slate-100 text-slate-700 border border-slate-200';
                    },
                    timelineSteps() {
                        const status = this.selectedTicket?.status || 'Received';
                        const isErrorTerminal = status === 'Unable to Complete' || status === 'Rejected';
                        const finalLabel = isErrorTerminal ? status : 'Resolved';
                        const order = ['Received', 'Assigned', 'In Progress', finalLabel];
                        const currentIdx = order.indexOf(status);

                        return order.map((label, idx) => {
                            if (isErrorTerminal && idx === order.length - 1) {
                                return { label, state: 'error' };
                            }
                            if (status === 'Resolved') {
                                return { label, state: 'done' };
                            }
                            if (idx < currentIdx) {
                                return { label, state: 'done' };
                            }
                            if (idx === currentIdx) {
                                return { label, state: 'current' };
                            }
                            return { label, state: 'upcoming' };
                        });
                    },
                    switchTab(nextTab) {
                        this.tab = nextTab;
                        this.mobileMenu = false;
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                        if (nextTab === 'submit' && this.gpsMapOpen) {
                            this.$nextTick(() => this.ensureSubmitMap());
                        }
                    },
                    readSavedDraft() {
                        const raw = localStorage.getItem(DRAFT_KEY);
                        if (!raw) {
                            return null;
                        }
                        try {
                            const parsed = JSON.parse(raw);
                            if (parsed && typeof parsed === 'object') {
                                return parsed;
                            }
                        } catch (e) {
                            // Remove corrupt draft below.
                        }
                        localStorage.removeItem(DRAFT_KEY);
                        return null;
                    },
                    checkSavedDraft() {
                        const draft = this.readSavedDraft();
                        if (draft) {
                            this.hasSavedDraft = true;
                            this.draftSavedTitle = (draft.title || '').trim();
                        } else {
                            this.hasSavedDraft = false;
                            this.draftSavedTitle = '';
                        }
                    },
                    saveDraft() {
                        const draft = {};
                        DRAFT_FIELDS.forEach((id) => {
                            const el = document.getElementById(id);
                            if (el) {
                                draft[id] = el.value;
                            }
                        });
                        draft.category_id = this.selectedCategory;
                        draft.other_category = (this.otherCategoryId !== '' && String(this.selectedCategory) === this.otherCategoryId)
                            ? this.otherCategory
                            : '';
                        draft.latitude = this.gpsLat;
                        draft.longitude = this.gpsLng;
                        localStorage.setItem(DRAFT_KEY, JSON.stringify(draft));
                        const offlineInput = document.getElementById('is_offline_sync');
                        if (offlineInput) {
                            offlineInput.value = '1';
                        }
                        this.hasSavedDraft = true;
                        this.draftSavedTitle = (draft.title || '').trim();
                        this.draftFeedback = 'Offline draft saved on this device.';
                    },
                    loadDraft() {
                        const draft = this.readSavedDraft();
                        if (!draft) {
                            this.hasSavedDraft = false;
                            this.draftSavedTitle = '';
                            this.draftFeedback = '';
                            return;
                        }
                        DRAFT_FIELDS.forEach((id) => {
                            if (id === 'category_id' || id === 'other_category' || id === 'latitude' || id === 'longitude') {
                                return;
                            }
                            const el = document.getElementById(id);
                            if (el && draft[id] !== undefined && draft[id] !== null) {
                                el.value = draft[id];
                            }
                        });
                        this.selectedCategory = draft.category_id !== undefined && draft.category_id !== null
                            ? String(draft.category_id)
                            : '';
                        this.otherCategory = (this.otherCategoryId !== '' && this.selectedCategory === this.otherCategoryId && draft.other_category)
                            ? String(draft.other_category)
                            : '';
                        this.gpsLat = draft.latitude ? String(draft.latitude) : '';
                        this.gpsLng = draft.longitude ? String(draft.longitude) : '';
                        if (this.gpsLat !== '' && this.gpsLng !== '') {
                            this.gpsValidationError = false;
                            this.syncSubmitMapMarker(true);
                        }
                        const offlineInput = document.getElementById('is_offline_sync');
                        if (offlineInput) {
                            offlineInput.value = '1';
                        }
                        this.draftFeedback = 'Saved offline draft loaded into the form.';
                    },
                    discardDraft() {
                        localStorage.removeItem(DRAFT_KEY);
                        const offlineInput = document.getElementById('is_offline_sync');
                        if (offlineInput) {
                            offlineInput.value = '0';
                        }
                        this.hasSavedDraft = false;
                        this.draftSavedTitle = '';
                        this.draftFeedback = '';
                    },
                    clearSavedDraftStorage() {
                        localStorage.removeItem(DRAFT_KEY);
                        this.hasSavedDraft = false;
                    },
                    handleRequestSubmit(event) {
                        const alreadyPrevented = event.defaultPrevented;
                        const lat = String(this.gpsLat ?? '').trim();
                        const lng = String(this.gpsLng ?? '').trim();
                        if (lat === '' || lng === '') {
                            event.preventDefault();
                            this.gpsValidationError = true;
                            if (!alreadyPrevented) {
                                document.getElementById('gps-picker-box')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            }
                            return;
                        }
                        this.gpsValidationError = false;
                        if (!alreadyPrevented) {
                            this.clearSavedDraftStorage();
                        }
                    },
                    get draftBannerText() {
                        if (this.draftFeedback) {
                            return this.draftFeedback;
                        }
                        if (this.draftSavedTitle) {
                            return `Unsent draft "${this.draftSavedTitle}" is stored on this device. Load it to continue editing or discard it.`;
                        }
                        return 'You have an unsent service request draft saved on this device. Load it to continue or discard it.';
                    },
                    matchesRequest(req) {
                        const statusMatches = this.requestStatus === 'All'
                            || req.statusGroup === this.requestStatus;
                        if (!statusMatches) {
                            return false;
                        }
                        const q = this.requestSearch.trim().toLowerCase();
                        return q === '' || req.search.includes(q);
                    },
                    isRequestVisible(id) {
                        const req = this.requests.find((r) => r.id === id);
                        return req ? this.matchesRequest(req) : false;
                    },
                    get filteredRequestsCount() {
                        return this.requests.filter((r) => this.matchesRequest(r)).length;
                    },
                    resetRequestFilters() {
                        this.requestStatus = 'All';
                        this.requestSearch = '';
                    },
                };
            };

            (function () {
                const photoInput = document.getElementById('photo');
                const previewWrapper = document.getElementById('photo-preview-wrapper');
                const previewImg = document.getElementById('photo-preview-img');
                const previewName = document.getElementById('photo-preview-name');
                const clearBtn = document.getElementById('photo-clear-btn');
                let previewObjectUrl = null;

                const clearPhotoPreview = () => {
                    if (previewObjectUrl) {
                        URL.revokeObjectURL(previewObjectUrl);
                        previewObjectUrl = null;
                    }
                    if (previewImg) previewImg.src = '';
                    if (previewName) previewName.textContent = '';
                    if (previewWrapper) previewWrapper.classList.add('hidden');
                };

                if (photoInput) {
                    photoInput.addEventListener('change', () => {
                        const file = photoInput.files && photoInput.files[0];
                        clearPhotoPreview();
                        if (!file || !file.type.startsWith('image/')) return;

                        previewObjectUrl = URL.createObjectURL(file);
                        if (previewImg) previewImg.src = previewObjectUrl;
                        if (previewName) previewName.textContent = file.name;
                        if (previewWrapper) previewWrapper.classList.remove('hidden');
                    });
                }

                if (clearBtn) {
                    clearBtn.addEventListener('click', () => {
                        if (photoInput) photoInput.value = '';
                        clearPhotoPreview();
                    });
                }
            })();
        </script>
    </body>
</html>
