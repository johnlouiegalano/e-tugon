<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>e-Tugon | System Admin</title>
        <link rel="icon" type="image/png" href="{{ asset('images/etugon-icon-no-bg.png') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50 text-gray-900">
        @php
            $initialTab = $errors->hasAny(['name', 'email', 'role_id', 'contact_number']) ? 'invite' : 'overview';
            $assignableRoles = $roles->where('role_name', '!=', 'Administrator');
        @endphp
        <div x-data="{ tab: @js($initialTab), userSearch: '', mobileMenu: false }"
             @keydown.escape.window="mobileMenu = false"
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
                                <div class="text-xs text-blue-200 truncate">System Admin</div>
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
                            <span>Overview (All)</span>
                        </button>

                        <button type="button"
                                @click="tab = 'users'; mobileMenu = false"
                                :class="tab === 'users' ? 'bg-etugon-blue text-white shadow-sm' : 'text-blue-100 hover:bg-white/10 hover:text-white'"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                            <span class="flex items-center gap-3">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                <span>Users &amp; Roles</span>
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-xs bg-white/15 text-white font-semibold">
                                {{ $users->count() }}
                            </span>
                        </button>

                        <button type="button"
                                @click="tab = 'categories'; mobileMenu = false"
                                :class="tab === 'categories' ? 'bg-etugon-blue text-white shadow-sm' : 'text-blue-100 hover:bg-white/10 hover:text-white'"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                            <span class="flex items-center gap-3">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                </svg>
                                <span>Service Categories</span>
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-xs bg-white/15 text-white font-semibold">
                                {{ $categories->count() }}
                            </span>
                        </button>

                        <button type="button"
                                @click="tab = 'logs'; mobileMenu = false"
                                :class="tab === 'logs' ? 'bg-etugon-blue text-white shadow-sm' : 'text-blue-100 hover:bg-white/10 hover:text-white'"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                            <span class="flex items-center gap-3">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span>Audit Logs</span>
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-xs bg-etugon-gold text-etugon-navy font-bold">
                                {{ $auditLogs->count() }}
                            </span>
                        </button>

                        <button type="button"
                                @click="tab = 'invite'; mobileMenu = false"
                                :class="tab === 'invite' ? 'bg-etugon-blue text-white shadow-sm' : 'text-blue-100 hover:bg-white/10 hover:text-white'"
                                class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-left transition">
                            <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                            </svg>
                            <span>Invite Personnel</span>
                        </button>

                        <div class="pt-3 mt-3 border-t border-white/10 space-y-1.5">
                            <a href="{{ route('staff.dashboard') }}"
                               class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-blue-100 hover:bg-white/10 hover:text-white transition">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                                <span>Staff Console</span>
                            </a>

                            <a href="{{ route('official.dashboard') }}"
                               class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-blue-100 hover:bg-white/10 hover:text-white transition">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                                <span>Officials Analytics</span>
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
                            <h1 class="font-semibold text-lg sm:text-xl text-etugon-navy truncate">System Administrator Dashboard</h1>
                        </div>
                    </div>

                    <div class="hidden sm:flex items-center gap-4 text-sm font-medium shrink-0">
                        <a href="{{ route('staff.dashboard') }}" class="text-etugon-blue hover:text-etugon-navy hover:underline">Staff Console</a>
                        <a href="{{ route('official.dashboard') }}" class="text-etugon-blue hover:text-etugon-navy hover:underline">Officials Analytics</a>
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

                    <!-- 4-Column KPI Strip -->
                    <div x-show="tab === 'overview'" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Total Users</div>
                            <div class="mt-1 text-2xl font-bold text-etugon-navy">{{ $users->count() }}</div>
                        </div>
                        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Active Accounts</div>
                            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $users->where('account_status', 'Active')->count() }}</div>
                        </div>
                        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Active Categories</div>
                            <div class="mt-1 text-2xl font-bold text-[#3F6AAE]">{{ $categories->where('is_active', true)->count() }} / {{ $categories->count() }}</div>
                        </div>
                        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Recent Audit Events</div>
                            <div class="mt-1 text-2xl font-bold text-[#1A2F65]">{{ $auditLogs->count() }}</div>
                        </div>
                    </div>

                    <!-- User & Role Management -->
                    <div x-show="tab === 'overview' || tab === 'users'" class="bg-white p-4 sm:p-6 rounded-xl border border-gray-200 shadow-sm">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                            <div>
                                <h2 class="text-lg font-semibold text-etugon-navy">User &amp; Role Management ({{ $users->count() }})</h2>
                                <p class="text-xs text-gray-500 mt-0.5">Manage account roles and operational statuses across Barangay Dahican.</p>
                            </div>

                            <div class="relative w-full sm:w-64">
                                <input type="text"
                                       x-model="userSearch"
                                       placeholder="Search by name or email..."
                                       aria-label="Search users by name or email"
                                       class="w-full rounded-md border-gray-300 shadow-sm text-xs pl-8 pr-7 py-2 focus:border-etugon-blue focus:ring-etugon-blue">
                                <svg class="h-4 w-4 text-gray-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                                <button type="button"
                                        x-show="userSearch.length > 0"
                                        style="display: none;"
                                        @click="userSearch = ''"
                                        aria-label="Clear search"
                                        class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 text-xs font-bold">
                                    ×
                                </button>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase">
                                    <tr>
                                        <th class="px-4 py-3 text-left">User</th>
                                        <th class="px-4 py-3 text-left">Role &amp; Account Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @foreach ($users as $u)
                                        @php
                                            $userSearchText = strtolower($u->name . ' ' . $u->email);
                                        @endphp
                                        <tr x-show="userSearch.trim() === '' || @js($userSearchText).includes(userSearch.trim().toLowerCase())">
                                            <td class="px-4 py-3">
                                                <div class="font-medium text-gray-900">{{ $u->name }}</div>
                                                <div class="text-xs text-gray-500">{{ $u->email }}</div>
                                            </td>
                                            <td class="px-4 py-3">
                                                @if ($u->isPrimaryAdmin())
                                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-etugon-navy/10 text-etugon-navy border border-etugon-navy/20">
                                                        Primary Admin (Protected)
                                                    </span>
                                                @else
                                                    <form method="POST" action="{{ route('admin.users.update', $u) }}" class="flex flex-wrap items-center gap-2">
                                                        @csrf
                                                        @method('PATCH')
                                                        <select name="role_id" class="rounded-md border-gray-300 text-xs focus:border-etugon-blue focus:ring-etugon-blue">
                                                            @foreach ($assignableRoles as $role)
                                                                <option value="{{ $role->role_id }}" @selected($u->role_id == $role->role_id)>{{ $role->role_name }}</option>
                                                            @endforeach
                                                        </select>
                                                        <select name="account_status" class="rounded-md border-gray-300 text-xs focus:border-etugon-blue focus:ring-etugon-blue">
                                                            @foreach (['Active', 'Inactive', 'Suspended'] as $st)
                                                                <option value="{{ $st }}" @selected($u->account_status === $st)>{{ $st }}</option>
                                                            @endforeach
                                                        </select>
                                                        <button type="submit" class="px-3 py-1.5 bg-etugon-navy text-white text-xs font-medium rounded-md hover:bg-etugon-blue transition">
                                                            Save
                                                        </button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Service Categories -->
                    <div x-show="tab === 'overview' || tab === 'categories'" class="bg-white p-4 sm:p-6 rounded-xl border border-gray-200 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                            <div>
                                <h2 class="text-lg font-semibold text-etugon-navy">Service Categories ({{ $categories->count() }})</h2>
                                <p class="text-xs text-gray-500 mt-0.5">Enable or disable categories shown in resident service request forms.</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-etugon-blue/10 text-etugon-navy">
                                {{ $categories->where('is_active', true)->count() }} Active
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                            @foreach ($categories as $cat)
                                <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 flex items-center justify-between gap-2">
                                    <span class="font-medium text-gray-900">{{ $cat->category_name }}</span>
                                    <form method="POST" action="{{ route('admin.categories.toggle', $cat) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-3 py-1 rounded-md text-xs font-medium transition {{ $cat->is_active ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
                                            {{ $cat->is_active ? 'Active (Disable)' : 'Inactive (Enable)' }}
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Recent Audit Logs -->
                    <div x-show="tab === 'overview' || tab === 'logs'" class="bg-white p-4 sm:p-6 rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                            <div>
                                <h2 class="text-lg font-semibold text-etugon-navy">Recent Audit Logs</h2>
                                <p class="text-xs text-gray-500 mt-0.5">Latest 30 security and administrative activity entries.</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-etugon-gold/20 text-etugon-navy">
                                {{ $auditLogs->count() }} Events
                            </span>
                        </div>

                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase">
                                <tr>
                                    <th class="px-4 py-3 text-left">Timestamp</th>
                                    <th class="px-4 py-3 text-left">Actor</th>
                                    <th class="px-4 py-3 text-left">Action</th>
                                    <th class="px-4 py-3 text-left">Details</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @forelse ($auditLogs as $log)
                                    <tr>
                                        <td class="px-4 py-2.5 text-xs text-gray-500 whitespace-nowrap">{{ $log->created_at }}</td>
                                        <td class="px-4 py-2.5 font-medium text-gray-900 whitespace-nowrap">{{ $log->user->name ?? 'System' }}</td>
                                        <td class="px-4 py-2.5 whitespace-nowrap">
                                            <span class="px-2 py-0.5 rounded-md bg-etugon-blue/10 font-mono text-xs text-etugon-navy font-semibold">
                                                {{ $log->action }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2.5 text-gray-700">{{ $log->details }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-6 text-center text-gray-500">No audit logs recorded yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <x-invite-personnel-card :invitable-roles="$invitableRoles" :initial-tab="$initialTab" />
                </main>
            </div>
        </div>
    </body>
</html>
