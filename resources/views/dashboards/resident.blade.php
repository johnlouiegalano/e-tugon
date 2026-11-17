<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>e-Tugon | Resident Portal</title>
        <link rel="icon" type="image/png" href="{{ asset('images/etugon-icon-no-bg.png') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50 text-gray-900">
        <div x-data="{ tab: 'overview', mobileMenu: false, notifOpen: false }"
             @keydown.escape.window="mobileMenu = false; notifOpen = false"
             class="min-h-screen bg-slate-50 flex">

            <!-- Mobile Drawer Backdrop -->
            <div x-show="mobileMenu"
                 style="display: none;"
                 x-transition.opacity
                 @click="mobileMenu = false"
                 class="fixed inset-0 z-40 bg-gray-900/50 lg:hidden"></div>

            <!-- Left Sidebar (Fixed on Desktop lg+, Slide-Over Drawer on Mobile) -->
            <aside :class="mobileMenu ? 'translate-x-0' : '-translate-x-full pointer-events-none lg:pointer-events-auto lg:translate-x-0'"
                   class="fixed inset-y-0 left-0 z-50 w-64 bg-etugon-navy text-white flex flex-col flex-shrink-0 transform transition-transform duration-200 ease-in-out lg:fixed lg:inset-y-0 lg:left-0 lg:w-64 lg:translate-x-0">

                <div class="flex flex-col h-full justify-between">
                    <!-- Sidebar Header -->
                    <div class="px-5 py-5 border-b border-white/10 flex items-center justify-between gap-3 flex-shrink-0">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="bg-white p-1 rounded-lg flex-shrink-0 shadow-sm">
                                <img src="{{ asset('images/etugon-icon-no-bg.png') }}" alt="e-Tugon" class="h-8 w-8 object-contain">
                            </div>
                            <div class="min-w-0">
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
                    <nav class="flex-1 px-3 py-5 space-y-1.5 text-sm font-medium overflow-y-auto">
                        <button type="button"
                                @click="tab = 'overview'; mobileMenu = false"
                                :class="tab === 'overview' ? 'bg-etugon-blue text-white shadow-sm' : 'text-blue-100 hover:bg-white/10 hover:text-white'"
                                class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-left transition">
                            <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                            </svg>
                            <span>Overview</span>
                        </button>

                        <button type="button"
                                @click="tab = 'submit'; mobileMenu = false"
                                :class="tab === 'submit' ? 'bg-etugon-blue text-white shadow-sm' : 'text-blue-100 hover:bg-white/10 hover:text-white'"
                                class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-left transition">
                            <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Submit Request</span>
                        </button>

                        <button type="button"
                                @click="tab = 'requests'; mobileMenu = false"
                                :class="tab === 'requests' ? 'bg-etugon-blue text-white shadow-sm' : 'text-blue-100 hover:bg-white/10 hover:text-white'"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                            <span class="flex items-center gap-3">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                                <span>My Requests</span>
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-xs bg-white/15 text-white font-semibold">
                                {{ $requests->count() }}
                            </span>
                        </button>

                        <div class="pt-3 mt-3 border-t border-white/10">
                            <a href="{{ route('requests.track') }}"
                               class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-blue-100 hover:bg-white/10 hover:text-white transition">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                                <span>Public Request Tracker</span>
                            </a>
                        </div>
                    </nav>

                    <!-- Pinned Sidebar Footer -->
                    <div class="mt-auto p-4 border-t border-white/10 bg-black/10 space-y-3 flex-shrink-0">
                        <div class="min-w-0">
                            <div class="text-xs text-blue-200 uppercase tracking-wider">Signed in as</div>
                            <div class="text-sm font-semibold text-white truncate">{{ auth()->user()->name }}</div>
                        </div>

                        <div class="flex items-center gap-2">
                            <a href="{{ route('profile.edit') }}"
                               class="flex-1 text-center px-3 py-1.5 rounded-md text-xs font-medium bg-white/10 text-white hover:bg-etugon-blue transition">
                                Profile
                            </a>
                            <form method="POST" action="{{ route('logout') }}" class="flex-1">
                                @csrf
                                <button type="submit"
                                        class="w-full px-3 py-1.5 rounded-md text-xs font-medium bg-[#991834] text-white hover:opacity-90 transition">
                                    Log Out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </aside>

            <!-- Right Content Wrapper -->
            <div class="lg:pl-64 flex-1 min-w-0 flex flex-col">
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

                    @if ($errors->any())
                        <div class="p-4 bg-red-50 border border-etugon-red/30 text-etugon-red rounded-lg text-sm">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- 3-Card KPI Strip (Overview tab) -->
                    <div x-show="tab === 'overview'" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Total Submitted</div>
                            <div class="mt-1 text-2xl font-bold text-etugon-navy">{{ $requests->count() }}</div>
                        </div>
                        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Active / Pending</div>
                            <div class="mt-1 text-2xl font-bold text-etugon-blue">
                                {{ $requests->whereIn('status', ['Received', 'Assigned', 'In Progress'])->count() }}
                            </div>
                        </div>
                        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Resolved</div>
                            <div class="mt-1 text-2xl font-bold text-emerald-600">
                                {{ $requests->where('status', 'Resolved')->count() }}
                            </div>
                        </div>
                    </div>

                    <!-- Submit a Service Request Form -->
                    <div x-show="tab === 'overview' || tab === 'submit'" class="bg-white shadow-sm rounded-xl border border-gray-200 p-4 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                            <div>
                                <h2 class="text-lg font-semibold text-etugon-navy">Submit a Service Request</h2>
                                <p class="text-xs text-gray-500 mt-0.5">Report a barangay concern or save a draft offline until you reconnect.</p>
                            </div>
                            <span id="offline-badge" class="hidden text-xs px-2.5 py-1 rounded-full bg-etugon-gold/20 text-etugon-navy font-semibold">
                                Offline Draft Saved
                            </span>
                        </div>

                        <form id="request-form" method="POST" action="{{ route('requests.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @csrf
                            <input type="hidden" name="is_offline_sync" id="is_offline_sync" value="0">

                            <div>
                                <label for="category_id" class="block text-sm font-medium text-gray-700 mb-1">Service Category</label>
                                <select name="category_id" id="category_id" required class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-etugon-blue focus:ring-etugon-blue">
                                    <option value="">Select category...</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->category_id }}" @selected(old('category_id') == $cat->category_id)>{{ $cat->category_name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <x-contact-number-field :value="old('contact_number', auth()->user()->contact_number)"
                                                    :required="true"
                                                    :errors="$errors->get('contact_number')"
                                                    labelClass="block text-sm font-medium text-gray-700 mb-1"
                                                    inputClass="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-etugon-blue focus:ring-etugon-blue" />

                            <div>
                                <label for="title" class="block text-sm font-medium text-gray-700 mb-1">Issue Title</label>
                                <input type="text" name="title" id="title" required placeholder="e.g. Broken streetlight near basketball court"
                                       value="{{ old('title') }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-etugon-blue focus:ring-etugon-blue">
                            </div>

                            <div>
                                <label for="location" class="block text-sm font-medium text-gray-700 mb-1">Purok / Sitio Location</label>
                                <input type="text" name="location" id="location" required placeholder="e.g. Purok 3 - Riverside, Near Post #12"
                                       value="{{ old('location', auth()->user()->purok) }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-etugon-blue focus:ring-etugon-blue">
                            </div>

                            <div class="md:col-span-2">
                                <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Detailed Description</label>
                                <textarea name="description" id="description" rows="3" required placeholder="Describe the issue..."
                                          class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-etugon-blue focus:ring-etugon-blue">{{ old('description') }}</textarea>
                            </div>

                            <div class="md:col-span-2">
                                <label for="photo" class="block text-sm font-medium text-gray-700 mb-1">Photo Proof ("Before" Image, max 2MB JPEG/PNG)</label>
                                <input type="file" name="photo" id="photo" accept="image/png,image/jpeg"
                                       class="mt-1 block w-full text-sm text-gray-700 border border-gray-300 rounded-md shadow-sm cursor-pointer file:mr-3 file:py-2 file:px-3 file:rounded-l-md file:border-0 file:text-xs file:font-semibold file:bg-etugon-blue/10 file:text-etugon-navy hover:file:bg-etugon-blue/20">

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

                            <div class="md:col-span-2 flex flex-wrap items-center gap-3 pt-1">
                                <button type="submit" class="px-4 py-2 bg-etugon-navy text-white text-sm font-medium rounded-md hover:bg-etugon-blue transition">
                                    Submit Request
                                </button>
                                <button type="button" id="save-draft-btn" class="px-4 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-200 transition">
                                    Save Offline Draft
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- My Service Requests -->
                    <div x-show="tab === 'overview' || tab === 'requests'" class="bg-white shadow-sm rounded-xl border border-gray-200 p-4 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                            <h2 class="text-lg font-semibold text-etugon-navy">My Service Requests</h2>
                            <span class="text-xs font-medium text-gray-500">{{ $requests->count() }} {{ \Illuminate\Support\Str::plural('ticket', $requests->count()) }}</span>
                        </div>

                        @php
                            $statusPillClasses = [
                                'Resolved' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                                'In Progress' => 'bg-[#3F6AAE]/15 text-[#3F6AAE] border border-[#3F6AAE]/30',
                                'Assigned' => 'bg-[#3F6AAE]/15 text-[#3F6AAE] border border-[#3F6AAE]/30',
                                'Received' => 'bg-[#EAA635]/20 text-amber-900 border border-[#EAA635]/40',
                                'Unable to Complete' => 'bg-[#991834]/10 text-[#991834] border border-[#991834]/30',
                                'Rejected' => 'bg-[#991834]/10 text-[#991834] border border-[#991834]/30',
                            ];
                            $defaultStatusPillClass = 'bg-gray-100 text-gray-700 border border-gray-200';
                        @endphp

                        <!-- Mobile Card List -->
                        <div class="md:hidden space-y-3">
                            @forelse ($requests as $req)
                                @php
                                    $statusPillClass = $statusPillClasses[$req->status] ?? $defaultStatusPillClass;
                                @endphp
                                <div class="border border-gray-200 rounded-lg p-4 space-y-2 bg-white">
                                    <div class="flex items-center justify-between gap-2">
                                        <a href="{{ route('requests.track', ['ref' => $req->reference_number]) }}" class="font-bold text-etugon-navy font-mono text-sm hover:text-etugon-blue hover:underline truncate">
                                            {{ $req->reference_number }}
                                        </a>
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold shrink-0 {{ $statusPillClass }}">
                                            {{ $req->status }}
                                        </span>
                                    </div>
                                    <div class="font-semibold text-gray-900 text-sm break-words">{{ $req->title }}</div>
                                    <div class="text-xs text-gray-500 break-words">{{ $req->category->category_name ?? '-' }} • {{ $req->location }}</div>
                                    @if ($req->attachments->count())
                                        <div class="pt-1 flex flex-wrap items-center gap-3 text-xs">
                                            @foreach ($req->attachments as $att)
                                                <a href="{{ asset('storage/' . $att->file_path) }}" target="_blank" rel="noopener noreferrer" class="text-etugon-blue hover:text-etugon-navy hover:underline font-medium">
                                                    {{ $att->attachment_type }}
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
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
                                <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-600 uppercase">
                                    <tr>
                                        <th class="px-4 py-3">Ref Code</th>
                                        <th class="px-4 py-3">Concern</th>
                                        <th class="px-4 py-3">Category</th>
                                        <th class="px-4 py-3">Photos</th>
                                        <th class="px-4 py-3">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @forelse ($requests as $req)
                                        @php
                                            $statusPillClass = $statusPillClasses[$req->status] ?? $defaultStatusPillClass;
                                        @endphp
                                        <tr>
                                            <td class="px-4 py-3 font-mono font-semibold text-etugon-navy whitespace-nowrap">
                                                <a href="{{ route('requests.track', ['ref' => $req->reference_number]) }}" class="hover:text-etugon-blue hover:underline">
                                                    {{ $req->reference_number }}
                                                </a>
                                            </td>
                                            <td class="px-4 py-3 font-medium text-gray-900">{{ $req->title }}</td>
                                            <td class="px-4 py-3 text-gray-700">{{ $req->category->category_name ?? '-' }}</td>
                                            <td class="px-4 py-3 space-x-2 text-xs whitespace-nowrap">
                                                @forelse ($req->attachments as $att)
                                                    <a href="{{ asset('storage/' . $att->file_path) }}" target="_blank" rel="noopener noreferrer" class="text-etugon-blue hover:text-etugon-navy hover:underline font-medium">
                                                        {{ $att->attachment_type }}
                                                    </a>
                                                @empty
                                                    <span class="text-gray-400">—</span>
                                                @endforelse
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $statusPillClass }}">
                                                    {{ $req->status }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-4 py-6 text-center text-gray-500">No service requests submitted yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </main>
            </div>
        </div>

        <script>
            (function () {
                const DRAFT_KEY = 'etugon_offline_draft';
                const fields = ['category_id', 'contact_number', 'title', 'location', 'description'];
                const badge = document.getElementById('offline-badge');
                const offlineInput = document.getElementById('is_offline_sync');
                const form = document.getElementById('request-form');
                const saveDraftBtn = document.getElementById('save-draft-btn');

                const saved = localStorage.getItem(DRAFT_KEY);
                if (saved) {
                    try {
                        const data = JSON.parse(saved);
                        fields.forEach((id) => {
                            const el = document.getElementById(id);
                            if (el && data[id]) {
                                el.value = data[id];
                            }
                        });
                        if (offlineInput) offlineInput.value = '1';
                        if (badge) badge.classList.remove('hidden');
                    } catch (e) {
                        localStorage.removeItem(DRAFT_KEY);
                    }
                }

                if (saveDraftBtn) {
                    saveDraftBtn.addEventListener('click', () => {
                        const draft = {};
                        fields.forEach((id) => {
                            const el = document.getElementById(id);
                            if (el) draft[id] = el.value;
                        });
                        localStorage.setItem(DRAFT_KEY, JSON.stringify(draft));
                        if (offlineInput) offlineInput.value = '1';
                        if (badge) badge.classList.remove('hidden');
                    });
                }

                if (form) {
                    form.addEventListener('submit', () => {
                        localStorage.removeItem(DRAFT_KEY);
                    });
                }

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
