<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>e-Tugon | System Admin</title>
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
            $maintenanceState = $maintenanceState ?? [
                'enabled' => false,
                'message' => \App\Services\MaintenanceModeService::DEFAULT_MESSAGE,
                'updated_by' => null,
                'updated_at' => null,
            ];
            $registrationState = $registrationState ?? [
                'paused' => false,
                'message' => \App\Services\RegistrationControlService::DEFAULT_MESSAGE,
                'updated_by' => null,
                'updated_at' => null,
            ];
            $initialMaintenanceMessage = old('enabled') !== null
                ? old('message', $maintenanceState['message'])
                : $maintenanceState['message'];
            $initialRegistrationMessage = old('paused') !== null
                ? old('message', $registrationState['message'])
                : $registrationState['message'];
            $initialTab = $errors->hasAny(['name', 'email', 'role_id', 'contact_number'])
                ? 'invite'
                : ($errors->hasAny(['enabled', 'paused', 'message']) ? 'maintenance' : 'overview');
            $assignableRoles = $roles->where('role_name', '!=', 'Administrator');
            $userRoleFilters = [
                ['code' => 'All', 'role' => 'All', 'title' => 'All Roles'],
                ['code' => 'Admin', 'role' => 'Administrator', 'title' => 'System Administrator'],
                ['code' => 'Staff', 'role' => 'Barangay Staff', 'title' => 'Barangay Staff'],
                ['code' => 'Official', 'role' => 'Barangay Official', 'title' => 'Barangay Official'],
                ['code' => 'Tanod', 'role' => 'Tanod / Crew', 'title' => 'Tanod / Crew'],
                ['code' => 'Resident', 'role' => 'Resident', 'title' => 'Resident'],
            ];
            $userDirectoryData = $users->values()->map(fn ($u) => [
                'id' => $u->id,
                'role' => $u->role->role_name ?? 'Resident',
                'search' => strtolower($u->name . ' ' . $u->email),
            ]);
        @endphp
        <div x-data="adminDashboard(@js($initialTab), @js($initialMaintenanceMessage), @js(\App\Services\MaintenanceModeService::DEFAULT_MESSAGE), @js($initialRegistrationMessage), @js(\App\Services\RegistrationControlService::DEFAULT_MESSAGE))"
             @keydown.escape.window="mobileMenu = false; cancelDeleteModal(); closeMaintenanceModal(); closeRegistrationModal()"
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
                            <div class="bg-white p-1 rounded-lg flex-shrink-0 shadow-sm" title="e-Tugon | System Admin">
                                <img src="{{ asset('images/etugon-icon-no-bg.png') }}" alt="e-Tugon" class="h-8 w-8 object-contain">
                            </div>
                            <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="min-w-0">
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
                    <nav class="flex-1 px-3 py-4 space-y-1 text-sm font-medium overflow-y-auto overflow-x-hidden">
                        <div :class="sidebarCollapsed ? 'lg:hidden' : ''"
                             class="text-[11px] font-semibold uppercase tracking-wider text-blue-200/75 px-3 pt-3 pb-1 first:pt-0 truncate select-none">
                            Main Menu
                        </div>

                        <button type="button"
                                @click="tab = 'overview'; mobileMenu = false"
                                title="Dashboard"
                                :class="[
                                    tab === 'overview' ? 'bg-etugon-blue text-white shadow-sm border-l-4 border-[#EAA635]' : 'border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white',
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
                                Management
                            </div>
                            <div :class="sidebarCollapsed ? 'lg:block' : ''"
                                 class="hidden border-t border-white/10 my-2 mx-2"
                                 aria-hidden="true"></div>
                        </div>

                        <button type="button"
                                @click="tab = 'users'; mobileMenu = false"
                                title="Users &amp; Roles ({{ $users->count() }})"
                                :class="[
                                    tab === 'users' ? 'bg-etugon-blue text-white shadow-sm border-l-4 border-[#EAA635]' : 'border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white',
                                    sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''
                                ]"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Users &amp; Roles</span>
                            </span>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-2 py-0.5 rounded-full text-xs bg-white/15 text-white font-semibold">
                                {{ $users->count() }}
                            </span>
                        </button>

                        <button type="button"
                                @click="tab = 'categories'; mobileMenu = false"
                                title="Service Categories ({{ $categories->count() }})"
                                :class="[
                                    tab === 'categories' ? 'bg-etugon-blue text-white shadow-sm border-l-4 border-[#EAA635]' : 'border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white',
                                    sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''
                                ]"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                </svg>
                                <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Service Categories</span>
                            </span>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-2 py-0.5 rounded-full text-xs bg-white/15 text-white font-semibold">
                                {{ $categories->count() }}
                            </span>
                        </button>

                        <button type="button"
                                @click="tab = 'logs'; mobileMenu = false"
                                title="Audit Logs ({{ $auditLogs->count() }})"
                                :class="[
                                    tab === 'logs' ? 'bg-etugon-blue text-white shadow-sm border-l-4 border-[#EAA635]' : 'border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white',
                                    sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''
                                ]"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Audit Logs</span>
                            </span>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-2 py-0.5 rounded-full text-xs bg-etugon-gold text-etugon-navy font-bold">
                                {{ $auditLogs->count() }}
                            </span>
                        </button>

                        <button type="button"
                                @click="tab = 'invite'; mobileMenu = false"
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
                                @click="tab = 'qr'; mobileMenu = false"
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

                        <button type="button"
                                @click="tab = 'bin'; mobileMenu = false"
                                title="Recycle Bin ({{ $trashedUsers->count() }})"
                                :class="[
                                    tab === 'bin' ? 'bg-etugon-blue text-white shadow-sm border-l-4 border-[#EAA635]' : 'border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white',
                                    sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''
                                ]"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Recycle Bin</span>
                            </span>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $trashedUsers->count() > 0 ? 'bg-etugon-red text-white' : 'bg-white/15 text-white' }}">
                                {{ $trashedUsers->count() }}
                            </span>
                        </button>

                        <div>
                            <div :class="sidebarCollapsed ? 'lg:hidden' : ''"
                                 class="text-[11px] font-semibold uppercase tracking-wider text-blue-200/75 px-3 pt-3 pb-1 truncate select-none">
                                System
                            </div>
                            <div :class="sidebarCollapsed ? 'lg:block' : ''"
                                 class="hidden border-t border-white/10 my-2 mx-2"
                                 aria-hidden="true"></div>
                        </div>

                        <button type="button"
                                @click="tab = 'maintenance'; mobileMenu = false"
                                title="Maintenance Mode ({{ $maintenanceState['enabled'] ? 'ON' : 'OFF' }})"
                                :class="[
                                    tab === 'maintenance' ? 'bg-etugon-blue text-white shadow-sm border-l-4 border-[#EAA635]' : 'border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white',
                                    sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''
                                ]"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Maintenance Mode</span>
                            </span>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-2 py-0.5 rounded-full text-xs font-bold {{ $maintenanceState['enabled'] ? 'bg-[#EAA635] text-[#1A2F65]' : 'bg-white/15 text-white' }}">
                                {{ $maintenanceState['enabled'] ? 'ON' : 'OFF' }}
                            </span>
                        </button>

                        <div>
                            <div :class="sidebarCollapsed ? 'lg:hidden' : ''"
                                 class="text-[11px] font-semibold uppercase tracking-wider text-blue-200/75 px-3 pt-3 pb-1 truncate select-none">
                                Portal Access
                            </div>
                            <div :class="sidebarCollapsed ? 'lg:block' : ''"
                                 class="hidden border-t border-white/10 my-2 mx-2"
                                 aria-hidden="true"></div>
                        </div>

                        <a href="{{ route('staff.dashboard') }}"
                           title="Staff Console"
                           :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''"
                           class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white transition">
                            <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Staff Console</span>
                        </a>

                        <a href="{{ route('official.dashboard') }}"
                           title="Officials Analytics"
                           :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''"
                           class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg border-l-4 border-transparent text-blue-100 hover:bg-white/10 hover:text-white transition">
                            <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Officials Analytics</span>
                        </a>
                    </nav>

                    <!-- Pinned Sidebar Footer -->
                    <div :class="sidebarCollapsed ? 'lg:px-2.5 lg:py-3 lg:space-y-2' : ''"
                         class="mt-auto p-4 border-t border-white/10 bg-black/10 space-y-3 flex-shrink-0">
                        <div :class="sidebarCollapsed ? 'lg:justify-center' : ''" class="flex items-center gap-2.5 min-w-0">
                            <x-user-avatar :user="auth()->user()" size="sm" />
                            <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="min-w-0">
                                <div class="text-[11px] text-blue-200 uppercase tracking-wider">Signed in as</div>
                                <div class="text-sm font-semibold text-white truncate">{{ auth()->user()->name }}</div>
                                <div class="text-xs text-blue-200 truncate">{{ auth()->user()->role?->role_name ?? 'Administrator' }}</div>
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
                            <h1 class="font-semibold text-lg sm:text-xl text-etugon-navy truncate">System Administrator Dashboard</h1>
                        </div>
                    </div>
                </header>

                <!-- Main Content Area -->
                <main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 space-y-6">
                    @if ($maintenanceState['enabled'])
                        <div role="status" class="p-4 bg-amber-50 border border-amber-300 border-l-4 border-l-[#EAA635] text-amber-950 rounded-xl shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-[#EAA635]/25 text-amber-950 border border-[#EAA635]/50">
                                        Maintenance Active
                                    </span>
                                    <span class="text-sm font-bold text-[#1A2F65]">
                                        System Maintenance Mode is currently active — public pages and non-administrator portals return HTTP 503.
                                    </span>
                                </div>
                                <p class="text-xs text-amber-900 break-words">
                                    Active notice: "{{ $maintenanceState['message'] }}"
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <button type="button"
                                        x-show="tab !== 'maintenance'"
                                        @click="tab = 'maintenance'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                                        class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white text-[#1A2F65] border border-amber-300 hover:bg-amber-100/60 transition">
                                    Configure
                                </button>
                                <form method="POST"
                                      action="{{ route('admin.maintenance.toggle') }}"
                                      @submit.prevent="openMaintenanceModal($el, false)">
                                    @csrf
                                    <input type="hidden" name="enabled" value="0">
                                    <input type="hidden" name="message" :value="maintenanceNotice" value="{{ $maintenanceState['message'] }}">
                                    <button type="submit"
                                            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-[#1A2F65] text-white hover:bg-[#3F6AAE] transition">
                                        Restore System Online
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif

                    @if ($registrationState['paused'])
                        <div role="status" class="p-3.5 sm:p-4 bg-amber-50/80 border border-amber-200 border-l-4 border-l-[#EAA635] text-slate-900 rounded-xl shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-[#EAA635]/20 text-amber-950 border border-[#EAA635]/45">
                                        Registration Paused
                                    </span>
                                    <span class="text-sm font-semibold text-[#1A2F65]">
                                        New resident registration is temporarily paused — existing users may continue signing in normally.
                                    </span>
                                </div>
                                <p class="text-xs text-amber-900 break-words">
                                    Active notice: "{{ $registrationState['message'] }}"
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <button type="button"
                                        x-show="tab !== 'maintenance'"
                                        @click="tab = 'maintenance'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                                        class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white text-[#1A2F65] border border-amber-300 hover:bg-amber-100/60 transition">
                                    Configure
                                </button>
                                <form method="POST"
                                      action="{{ route('admin.registration.toggle') }}"
                                      @submit.prevent="openRegistrationModal($el, false)">
                                    @csrf
                                    <input type="hidden" name="paused" value="0">
                                    <input type="hidden" name="message" :value="registrationNotice" value="{{ $registrationState['message'] }}">
                                    <button type="submit"
                                            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-[#1A2F65] text-white hover:bg-[#3F6AAE] transition">
                                        Reopen Registration
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif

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

                    <!-- 4-Column KPI Strip -->
                    <div x-show="tab === 'overview'" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-[#1A2F65] shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Total Users</div>
                            <div class="mt-1 text-2xl font-bold text-etugon-navy tabular-nums">{{ $users->count() }}</div>
                        </div>
                        <div class="bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-emerald-600 shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Active Accounts</div>
                            <div class="mt-1 text-2xl font-bold text-emerald-600 tabular-nums">{{ $users->where('account_status', 'Active')->count() }}</div>
                        </div>
                        <div class="bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-[#3F6AAE] shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Active Categories</div>
                            <div class="mt-1 text-2xl font-bold text-[#3F6AAE] tabular-nums">{{ $categories->where('is_active', true)->count() }} / {{ $categories->count() }}</div>
                        </div>
                        <div class="bg-white p-5 rounded-xl border border-gray-200 border-t-4 border-t-[#EAA635] shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Recent Audit Events</div>
                            <div class="mt-1 text-2xl font-bold text-[#1A2F65] tabular-nums">{{ $auditLogs->count() }}</div>
                        </div>
                    </div>

                    <!-- User & Role Management -->
                    <div x-show="tab === 'overview' || tab === 'users'"
                         :class="tab === 'users' ? 'min-h-[520px]' : ''"
                         class="bg-white p-4 sm:p-6 rounded-xl border border-gray-200 shadow-sm flex flex-col">
                        <div x-data="adminUserTable()"
                             x-effect="if (tab === 'overview' && currentPage !== 1) { currentPage = 1; applyFilters(false); }"
                             class="flex-1 flex flex-col">
                            <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3 mb-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h2 class="text-lg font-semibold text-etugon-navy">User &amp; Role Management ({{ $users->count() }})</h2>
                                        <p class="text-xs text-gray-500 mt-0.5"
                                           x-text="tab === 'overview' ? 'Showing compact 5-row account preview across Barangay Dahican.' : 'Manage account roles and operational statuses across Barangay Dahican.'">
                                            Showing compact 5-row account preview across Barangay Dahican.
                                        </p>
                                    </div>
                                    <button type="button"
                                            x-show="tab === 'overview'"
                                            @click="tab = 'users'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                                            class="xl:hidden inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-etugon-navy text-white hover:bg-etugon-blue transition">
                                        View All Users →
                                    </button>
                                </div>

                                <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                                    <!-- Readable Role Filter Pills -->
                                    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter users by role">
                                        @foreach ($userRoleFilters as $rf)
                                            <button type="button"
                                                    @click="setRole(@js($rf['role']))"
                                                    title="{{ $rf['title'] }}"
                                                    aria-label="{{ $rf['title'] }}"
                                                    :class="roleFilter === @js($rf['role']) ? 'bg-etugon-navy text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-etugon-blue/10 hover:text-etugon-navy'"
                                                    class="min-h-[36px] px-3 py-1.5 rounded-full text-xs font-semibold transition">
                                                {{ $rf['code'] }}
                                            </button>
                                        @endforeach
                                    </div>

                                    <!-- Search Input -->
                                    <div class="relative w-full sm:w-64">
                                        <input type="text"
                                               x-model="userSearch"
                                               placeholder="Search by name or email..."
                                               aria-label="Search users by name or email"
                                               class="w-full min-h-[36px] rounded-lg border-gray-300 shadow-sm text-xs pl-8 pr-7 py-2 focus:border-etugon-blue focus:ring-etugon-blue">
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

                                    <button type="button"
                                            x-show="tab === 'overview'"
                                            @click="tab = 'users'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                                            class="hidden xl:inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-semibold bg-etugon-navy text-white hover:bg-etugon-blue transition whitespace-nowrap shrink-0">
                                        View All Users →
                                    </button>
                                </div>
                            </div>

                            <div class="flex-1 overflow-x-auto rounded-lg border border-slate-200/80">
                                <table class="table-fixed w-full min-w-[660px] divide-y divide-gray-200 text-sm">
                                    <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase">
                                        <tr>
                                            <th class="w-[42%] px-4 py-3 text-left">User</th>
                                            <th class="w-[58%] px-4 py-3 text-left">Role &amp; Account Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 bg-white">
                                        @foreach ($users as $u)
                                            <tr x-show="visibleIds.includes({{ $u->id }})"
                                                @if ($loop->index >= 5) style="display: none;" @endif>
                                                <td class="px-4 py-3">
                                                    <div class="font-medium text-gray-900 break-words">{{ $u->name }}</div>
                                                    <div class="text-xs text-gray-500 break-all">{{ $u->email }}</div>
                                                </td>
                                                <td class="px-4 py-3">
                                                    @if ($u->isPrimaryAdmin())
                                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-etugon-navy/10 text-etugon-navy border border-etugon-navy/20 whitespace-nowrap">
                                                            Primary Admin (Protected)
                                                        </span>
                                                    @else
                                                        <div class="flex flex-wrap items-center gap-2 whitespace-nowrap">
                                                            <form method="POST" action="{{ route('admin.users.update', $u) }}" class="flex flex-wrap items-center gap-2">
                                                                @csrf
                                                                @method('PATCH')
                                                                <select name="role_id" class="min-h-[36px] w-44 rounded-md border-gray-300 text-xs focus:border-etugon-blue focus:ring-etugon-blue">
                                                                    @foreach ($assignableRoles as $role)
                                                                        <option value="{{ $role->role_id }}" @selected($u->role_id == $role->role_id)>{{ $role->role_name }}</option>
                                                                    @endforeach
                                                                </select>
                                                                <select name="account_status" class="min-h-[36px] w-32 rounded-md border-gray-300 text-xs focus:border-etugon-blue focus:ring-etugon-blue">
                                                                    @foreach (['Active', 'Inactive', 'Suspended'] as $st)
                                                                        <option value="{{ $st }}" @selected($u->account_status === $st)>{{ $st }}</option>
                                                                    @endforeach
                                                                </select>
                                                                <button type="submit" class="min-h-[36px] px-3 py-1.5 bg-etugon-navy text-white text-xs font-semibold rounded-md hover:bg-etugon-blue transition whitespace-nowrap">
                                                                    Save
                                                                </button>
                                                            </form>

                                                            <form method="POST"
                                                                  action="{{ route('admin.users.destroy', $u) }}"
                                                                  @submit.prevent="openDeleteModal($el, @js($u->name), @js($u->email), false)">
                                                                  @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="min-h-[36px] px-3 py-1.5 bg-etugon-red text-white text-xs font-semibold rounded-md hover:opacity-90 transition whitespace-nowrap">
                                                                    Delete
                                                                </button>
                                                            </form>
                                                        </div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                        <tr x-show="filteredCount === 0" style="display: none;">
                                            <td colspan="2" class="px-4 py-6 text-center text-sm text-gray-500">
                                                No matching user accounts found.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- 5-Per-Page Pagination Bar -->
                            <div x-show="tab === 'users' || filteredCount > 5"
                                 class="mt-auto pt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-gray-600">
                                <div>
                                    Showing <span class="font-semibold text-gray-900" x-text="pageStart"></span>–<span class="font-semibold text-gray-900" x-text="pageEnd"></span> of <span class="font-semibold text-gray-900" x-text="filteredCount"></span> accounts
                                </div>

                                <div class="flex items-center gap-2">
                                    <button type="button"
                                            @click="prevPage()"
                                            :disabled="currentPage <= 1"
                                            :class="currentPage <= 1 ? 'opacity-50 cursor-not-allowed bg-gray-100 text-gray-400' : 'bg-white text-gray-700 hover:bg-gray-50'"
                                            class="px-3 py-1.5 rounded-md border border-gray-300 font-medium transition">
                                        Previous
                                    </button>

                                    <span class="px-2 text-gray-600">
                                        Page <span class="font-semibold text-gray-900" x-text="currentPage"></span> of <span class="font-semibold text-gray-900" x-text="totalPages"></span>
                                    </span>

                                    <button type="button"
                                            @click="nextPage()"
                                            :disabled="currentPage >= totalPages"
                                            :class="currentPage >= totalPages ? 'opacity-50 cursor-not-allowed bg-gray-100 text-gray-400' : 'bg-white text-gray-700 hover:bg-gray-50'"
                                            class="px-3 py-1.5 rounded-md border border-gray-300 font-medium transition">
                                        Next
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Service Categories -->
                    <div x-show="tab === 'overview' || tab === 'categories'" class="bg-white p-4 sm:p-6 rounded-xl border border-gray-200 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                            <div>
                                <h2 class="text-lg font-semibold text-etugon-navy">Service Categories ({{ $categories->count() }})</h2>
                                <p class="text-xs text-gray-500 mt-0.5">Enable or disable categories shown in resident service request forms.</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-etugon-blue/10 text-etugon-navy">
                                    {{ $categories->where('is_active', true)->count() }} Active
                                </span>
                                <button type="button"
                                        x-show="tab === 'overview'"
                                        @click="tab = 'categories'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                                        class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-etugon-navy text-white hover:bg-etugon-blue transition">
                                    Manage Categories →
                                </button>
                            </div>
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
                    <div x-show="tab === 'overview' || tab === 'logs'"
                         :class="tab === 'logs' ? 'min-h-[625px]' : ''"
                         class="bg-white p-4 sm:p-6 rounded-xl border border-gray-200 shadow-sm flex flex-col">
                        <div x-data="adminAuditLogTable({{ $auditLogs->count() }})"
                             x-effect="if (tab !== 'logs') currentPage = 1"
                             class="flex-1 flex flex-col">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                                <div>
                                    <h2 class="text-lg font-semibold text-etugon-navy">Recent Audit Logs</h2>
                                    <p class="text-xs text-gray-500 mt-0.5"
                                       x-text="tab === 'overview' ? 'Showing latest 5 security and administrative activity entries.' : 'Latest 30 security and administrative activity entries.'">
                                        Showing latest 5 security and administrative activity entries.
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-etugon-gold/20 text-etugon-navy">
                                        {{ $auditLogs->count() }} Events
                                    </span>
                                    <button type="button"
                                            x-show="tab === 'overview'"
                                            @click="tab = 'logs'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                                            class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-etugon-navy text-white hover:bg-etugon-blue transition">
                                        View All Audit Logs →
                                    </button>
                                </div>
                            </div>

                            @php
                                $auditRoleBadgeClasses = [
                                    'Administrator'     => 'bg-[#1A2F65]/10 text-[#1A2F65] border-[#1A2F65]/25',
                                    'Barangay Staff'    => 'bg-[#3F6AAE]/15 text-[#3F6AAE] border-[#3F6AAE]/30',
                                    'Barangay Official' => 'bg-[#EAA635]/20 text-amber-900 border-[#EAA635]/40',
                                    'Tanod / Crew'      => 'bg-[#3F6AAE]/10 text-[#1A2F65] border-[#3F6AAE]/25',
                                    'Resident'          => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                ];
                                $defaultAuditRoleBadgeClass = 'bg-slate-100 text-slate-600 border-slate-200';
                            @endphp

                            <div class="flex-1 overflow-x-auto rounded-lg border border-slate-200/80" :class="tab === 'logs' ? 'mb-4' : ''">
                                <table class="min-w-full divide-y divide-gray-200 text-sm">
                                    <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase">
                                        <tr>
                                            <th class="px-4 py-3 text-left whitespace-nowrap">Timestamp</th>
                                            <th class="px-4 py-3 text-left whitespace-nowrap">Actor</th>
                                            <th class="px-4 py-3 text-left whitespace-nowrap">Role</th>
                                            <th class="px-4 py-3 text-left whitespace-nowrap">Action</th>
                                            <th class="px-4 py-3 text-left">Details</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        @forelse ($auditLogs as $log)
                                            @php
                                                $actorRole = $log->user?->role?->role_name ?? 'System';
                                                $actorRoleBadge = $auditRoleBadgeClasses[$actorRole] ?? $defaultAuditRoleBadgeClass;
                                            @endphp
                                            <tr x-show="isRowVisible({{ $loop->index }}, tab)"
                                                @if ($loop->index >= 5) style="display: none;" @endif>
                                                <td class="px-4 py-2.5 text-xs text-gray-500 whitespace-nowrap">{{ $log->created_at }}</td>
                                                <td class="px-4 py-2.5 font-medium text-gray-900 whitespace-nowrap">{{ $log->user->name ?? 'System' }}</td>
                                                <td class="px-4 py-2.5 whitespace-nowrap">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border whitespace-nowrap {{ $actorRoleBadge }}">
                                                        {{ $actorRole }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-2.5 whitespace-nowrap">
                                                    <span class="px-2 py-0.5 rounded-md bg-etugon-blue/10 font-mono text-xs text-etugon-navy font-semibold">
                                                        {{ $log->action }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-2.5 text-gray-700">{{ $log->details }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="px-4 py-6 text-center text-gray-500">No audit logs recorded yet.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <!-- 10-Per-Page Pagination Bar (Audit Logs Tab) -->
                            <div x-show="tab === 'logs'"
                                 style="display: none;"
                                 class="mt-auto pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-gray-600">
                                <div>
                                    Showing <span class="font-semibold text-gray-900" x-text="pageStart"></span>–<span class="font-semibold text-gray-900" x-text="pageEnd"></span> of <span class="font-semibold text-gray-900" x-text="totalLogs"></span> events
                                </div>

                                <div class="flex items-center gap-2">
                                    <button type="button"
                                            @click="prevPage()"
                                            :disabled="currentPage <= 1"
                                            :class="currentPage <= 1 ? 'opacity-50 cursor-not-allowed bg-gray-100 text-gray-400' : 'bg-white text-gray-700 hover:bg-gray-50'"
                                            class="px-3 py-1.5 rounded-md border border-gray-300 font-medium transition">
                                        Previous
                                    </button>

                                    <span class="px-2 text-gray-600">
                                        Page <span class="font-semibold text-gray-900" x-text="currentPage"></span> of <span class="font-semibold text-gray-900" x-text="totalPages"></span>
                                    </span>

                                    <button type="button"
                                            @click="nextPage()"
                                            :disabled="currentPage >= totalPages"
                                            :class="currentPage >= totalPages ? 'opacity-50 cursor-not-allowed bg-gray-100 text-gray-400' : 'bg-white text-gray-700 hover:bg-gray-50'"
                                            class="px-3 py-1.5 rounded-md border border-gray-300 font-medium transition">
                                        Next
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recycle Bin (30-Day Grace Period) -->
                    <div x-show="tab === 'overview' || tab === 'bin'" class="bg-white p-4 sm:p-6 rounded-xl border border-gray-200 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                            <div>
                                <h2 class="text-lg font-semibold text-etugon-navy">Recycle Bin (30-Day Grace Period)</h2>
                                <p class="text-xs text-gray-500 mt-0.5">Soft-deleted accounts are automatically purged after 30 days. Restored users must verify a new 6-digit email OTP.</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $trashedUsers->count() > 0 ? 'bg-etugon-red/10 text-etugon-red border border-etugon-red/20' : 'bg-gray-100 text-gray-600' }}">
                                    {{ $trashedUsers->count() }} In Bin
                                </span>
                                <button type="button"
                                        x-show="tab === 'overview'"
                                        @click="tab = 'bin'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                                        class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-etugon-navy text-white hover:bg-etugon-blue transition">
                                    View Recycle Bin →
                                </button>
                            </div>
                        </div>

                        <div class="overflow-x-auto rounded-lg border border-slate-200/80">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase">
                                    <tr>
                                        <th class="px-4 py-3 text-left">User</th>
                                        <th class="px-4 py-3 text-left whitespace-nowrap">Role</th>
                                        <th class="px-4 py-3 text-left whitespace-nowrap">Deleted Date</th>
                                        <th class="px-4 py-3 text-left whitespace-nowrap">Days Remaining</th>
                                        <th class="px-4 py-3 text-left whitespace-nowrap">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    @forelse ($trashedUsers as $tUser)
                                        @php
                                            $daysRemaining = max(0, 30 - (int) $tUser->deleted_at->diffInDays(now()));
                                        @endphp
                                        <tr x-show="tab === 'bin' || {{ $loop->index < 5 ? 'true' : 'false' }}"
                                            @if ($loop->index >= 5) style="display: none;" @endif>
                                            <td class="px-4 py-3">
                                                <div class="font-medium text-gray-900">{{ $tUser->name }}</div>
                                                <div class="text-xs text-gray-500">{{ $tUser->email }}</div>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap text-gray-700">
                                                {{ $tUser->role->role_name ?? 'Resident' }}
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap text-xs text-gray-500">
                                                {{ $tUser->deleted_at->format('M d, Y h:i A') }}
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $daysRemaining <= 5 ? 'bg-etugon-red/10 text-etugon-red border border-etugon-red/20' : 'bg-amber-100 text-amber-800 border border-amber-200' }}">
                                                    {{ $daysRemaining }} days left
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <div class="flex flex-wrap items-center gap-2 whitespace-nowrap">
                                                    <form method="POST" action="{{ route('admin.users.restore', $tUser->id) }}">
                                                        @csrf
                                                        <button type="submit" class="min-h-[36px] px-3 py-1.5 bg-emerald-600 text-white text-xs font-semibold rounded-md hover:bg-emerald-700 transition whitespace-nowrap">
                                                            Restore &amp; Send OTP
                                                        </button>
                                                    </form>

                                                    <form method="POST"
                                                          action="{{ route('admin.users.forceDelete', $tUser->id) }}"
                                                          @submit.prevent="openDeleteModal($el, @js($tUser->name), @js($tUser->email), true)">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="min-h-[36px] px-3 py-1.5 bg-etugon-red text-white text-xs font-semibold rounded-md hover:opacity-90 transition whitespace-nowrap">
                                                            Delete Forever
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                                                Recycle Bin is empty. No deleted accounts within the 30-day grace period.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Invite Personnel & All System Users Directory -->
                    <div x-show="tab === 'invite'"
                         @if ($initialTab !== 'invite') style="display: none;" @endif
                         class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                        <div class="xl:col-span-7 min-w-0">
                            <x-invite-personnel-card :invitable-roles="$invitableRoles" :initial-tab="$initialTab" :standalone="false" class="w-full" />
                        </div>

                        <div class="xl:col-span-5 min-w-0 bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                            <div class="mb-4 pb-3 border-b border-gray-100">
                                <h2 class="text-lg font-semibold text-etugon-navy">All System Users Directory ({{ $users->count() }})</h2>
                                <p class="mt-0.5 text-xs text-gray-500">All registered system accounts, roles, and account statuses.</p>
                            </div>

                            @php
                                $rolePillClasses = [
                                    'Administrator' => 'bg-[#1A2F65]/10 text-[#1A2F65] border border-[#1A2F65]/25',
                                    'Barangay Official' => 'bg-[#EAA635]/20 text-amber-900 border border-[#EAA635]/40',
                                    'Barangay Staff' => 'bg-[#3F6AAE]/15 text-[#3F6AAE] border border-[#3F6AAE]/30',
                                    'Tanod / Crew' => 'bg-[#3F6AAE]/10 text-[#1A2F65] border border-[#3F6AAE]/25',
                                    'Resident' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                                ];

                                $statusPillClasses = [
                                    'Active' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                                    'Pending Approval' => 'bg-[#EAA635]/20 text-amber-900 border border-[#EAA635]/40',
                                    'Inactive' => 'bg-slate-100 text-slate-700 border border-slate-200',
                                    'Suspended' => 'bg-[#991834]/10 text-[#991834] border border-[#991834]/30',
                                ];
                            @endphp

                            <div class="max-h-[480px] overflow-y-auto space-y-3 pr-0.5">
                                @forelse ($users as $u)
                                    @php
                                        $roleName = $u->role->role_name ?? 'Resident';
                                        $rolePillClass = $rolePillClasses[$roleName] ?? 'bg-gray-100 text-gray-700 border border-gray-200';
                                        $statusPillClass = $statusPillClasses[$u->account_status] ?? 'bg-gray-100 text-gray-700 border border-gray-200';
                                    @endphp
                                    <div class="border border-gray-200 rounded-lg p-3.5 bg-slate-50/50 space-y-2">
                                        <div class="min-w-0">
                                            <div class="font-semibold text-sm text-gray-900 break-words">{{ $u->name }}</div>
                                            <div class="text-xs text-gray-500 break-all">{{ $u->email }}</div>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap {{ $rolePillClass }}">
                                                {{ $roleName }}
                                            </span>
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap {{ $statusPillClass }}">
                                                {{ $u->account_status }}
                                            </span>
                                        </div>
                                        <div class="text-xs text-gray-600">
                                            Contact: {{ $u->contact_number ?? '—' }}
                                        </div>
                                    </div>
                                @empty
                                    <div class="rounded-lg border border-gray-200 bg-slate-50 px-4 py-6 text-center text-sm text-gray-500">
                                        No system users found yet.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <!-- Purok QR Codes (FR-02) -->
                    <div x-show="tab === 'qr'"
                         style="display: none;">
                        <x-purok-qr-generator />
                    </div>

                    <!-- System Maintenance Mode & Resident Registration Control -->
                    <div x-show="tab === 'maintenance'"
                         @if ($initialTab !== 'maintenance') style="display: none;" @endif
                         class="space-y-6">
                        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                            <div class="xl:col-span-7 bg-white p-6 rounded-xl border border-gray-200 border-t-4 border-t-[#1A2F65] shadow-sm space-y-5">
                                <div class="flex flex-wrap items-start justify-between gap-3 pb-4 border-b border-gray-100">
                                    <div>
                                        <h2 class="text-lg font-semibold text-etugon-navy">System Maintenance Mode</h2>
                                        <p class="mt-0.5 text-xs text-gray-500">
                                            Temporarily pause public pages and non-administrator portals during system updates without locking out the System Administrator.
                                        </p>
                                    </div>

                                    @if ($maintenanceState['enabled'])
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-[#EAA635]/20 text-amber-900 border border-[#EAA635]/45">
                                            Maintenance Active
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            System Online
                                        </span>
                                    @endif
                                </div>

                                @if (! empty($maintenanceState['updated_at']))
                                    <div class="rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-xs text-slate-600">
                                        Last updated by <span class="font-semibold text-slate-900">{{ $maintenanceState['updated_by'] ?? 'System Administrator' }}</span>
                                        on <span class="font-medium text-slate-800">{{ \Illuminate\Support\Carbon::parse($maintenanceState['updated_at'])->format('M d, Y h:i A') }}</span>
                                    </div>
                                @endif

                                <form method="POST"
                                      action="{{ route('admin.maintenance.toggle') }}"
                                      @submit.prevent="openMaintenanceModal($el, {{ $maintenanceState['enabled'] ? 'false' : 'true' }})"
                                      class="space-y-4">
                                    @csrf
                                    <input type="hidden" name="enabled" value="{{ $maintenanceState['enabled'] ? '0' : '1' }}">

                                    <div>
                                        <label for="maintenance-message" class="block text-sm font-medium text-gray-800">
                                            Custom Public Maintenance Notice
                                        </label>
                                        <p class="text-xs text-gray-500 mt-0.5">
                                            Displayed on the branded 503 maintenance screen for residents, staff, tanod crew, and barangay officials (max 500 characters).
                                        </p>
                                        <textarea id="maintenance-message"
                                                  name="message"
                                                  x-model="maintenanceNotice"
                                                  rows="4"
                                                  maxlength="500"
                                                  placeholder="Enter scheduled maintenance details and estimated completion time..."
                                                  class="mt-2 block w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-etugon-blue focus:ring-etugon-blue">{{ $initialMaintenanceMessage }}</textarea>
                                    </div>

                                    <div class="pt-2 flex flex-wrap items-center justify-end gap-3">
                                        @if ($maintenanceState['enabled'])
                                            <button type="submit"
                                                    class="min-h-[42px] px-5 py-2.5 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2 transition">
                                                Restore System Online
                                            </button>
                                        @else
                                            <button type="submit"
                                                    class="min-h-[42px] px-5 py-2.5 rounded-lg bg-[#991834] text-white text-sm font-semibold hover:opacity-95 focus:outline-none focus:ring-2 focus:ring-[#991834] focus:ring-offset-2 transition">
                                                Enable Maintenance Mode
                                            </button>
                                        @endif
                                    </div>
                                </form>
                            </div>

                            <div class="xl:col-span-5 bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
                                <div class="pb-3 border-b border-gray-100">
                                    <h3 class="text-base font-semibold text-etugon-navy">Access Rules During Maintenance</h3>
                                    <p class="mt-0.5 text-xs text-gray-500">Zero-lockout protection guarantees System Administrator recovery.</p>
                                </div>

                                <div class="space-y-3 text-xs">
                                    <div class="p-3.5 rounded-lg bg-emerald-50/70 border border-emerald-200 space-y-1.5">
                                        <div class="font-bold text-emerald-900 uppercase tracking-wider">Always Accessible (HTTP 200)</div>
                                        <ul class="list-disc list-inside text-emerald-800 space-y-1 leading-relaxed">
                                            <li>System Administrator Dashboard &amp; admin controls</li>
                                            <li>Sign in, sign out, and password recovery routes</li>
                                            <li>Static assets, PWA manifest, service worker, and health check</li>
                                        </ul>
                                    </div>

                                    <div class="p-3.5 rounded-lg bg-amber-50/80 border border-amber-200 space-y-1.5">
                                        <div class="font-bold text-amber-900 uppercase tracking-wider">Paused With Notice (HTTP 503)</div>
                                        <ul class="list-disc list-inside text-amber-900 space-y-1 leading-relaxed">
                                            <li>Public Welcome landing page &amp; Public Request Tracker</li>
                                            <li>New Resident account registration</li>
                                            <li>Resident, Barangay Staff, Tanod / Crew, and Official dashboards</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Temporary Registration Restriction (Resident Registration Control) -->
                        <div id="registration-control-card" class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                            <div class="xl:col-span-7 bg-white p-6 rounded-xl border border-gray-200 border-t-4 border-t-[#EAA635] shadow-sm space-y-5">
                                <div class="flex flex-wrap items-start justify-between gap-3 pb-4 border-b border-gray-100">
                                    <div>
                                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Resident Registration Control</div>
                                        <h2 class="mt-0.5 text-lg font-semibold text-etugon-navy">Temporary Registration Restriction</h2>
                                        <p class="mt-0.5 text-xs text-gray-500">
                                            Temporarily pause new resident sign-ups while keeping login, request tracking, and all existing barangay dashboards online.
                                        </p>
                                    </div>

                                    @if ($registrationState['paused'])
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-[#EAA635]/20 text-amber-900 border border-[#EAA635]/45">
                                            Registration Paused
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Registration Open
                                        </span>
                                    @endif
                                </div>

                                @if (! empty($registrationState['updated_at']))
                                    <div class="rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-xs text-slate-600">
                                        Last updated by <span class="font-semibold text-slate-900">{{ $registrationState['updated_by'] ?? 'System Administrator' }}</span>
                                        on <span class="font-medium text-slate-800">{{ \Illuminate\Support\Carbon::parse($registrationState['updated_at'])->format('M d, Y h:i A') }}</span>
                                    </div>
                                @endif

                                <form method="POST"
                                      action="{{ route('admin.registration.toggle') }}"
                                      @submit.prevent="openRegistrationModal($el, {{ $registrationState['paused'] ? 'false' : 'true' }})"
                                      class="space-y-4">
                                    @csrf
                                    <input type="hidden" name="paused" value="{{ $registrationState['paused'] ? '0' : '1' }}">

                                    <div>
                                        <label for="registration-message" class="block text-sm font-medium text-gray-800">
                                            Custom Registration Pause Notice
                                        </label>
                                        <p class="text-xs text-gray-500 mt-0.5">
                                            Displayed on the public registration page when new resident sign-ups are temporarily paused (max 500 characters).
                                        </p>
                                        <textarea id="registration-message"
                                                  name="message"
                                                  x-model="registrationNotice"
                                                  rows="4"
                                                  maxlength="500"
                                                  placeholder="Enter notice explaining why new resident registration is temporarily paused..."
                                                  class="mt-2 block w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-etugon-blue focus:ring-etugon-blue">{{ $initialRegistrationMessage }}</textarea>
                                    </div>

                                    <div class="pt-2 flex flex-wrap items-center justify-end gap-3">
                                        @if ($registrationState['paused'])
                                            <button type="submit"
                                                    class="min-h-[42px] px-5 py-2.5 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2 transition">
                                                Reopen Registration
                                            </button>
                                        @else
                                            <button type="submit"
                                                    class="min-h-[42px] px-5 py-2.5 rounded-lg bg-[#1A2F65] text-white text-sm font-semibold hover:bg-[#3F6AAE] focus:outline-none focus:ring-2 focus:ring-[#3F6AAE] focus:ring-offset-2 transition">
                                                Pause New Registrations
                                            </button>
                                        @endif
                                    </div>
                                </form>
                            </div>

                            <div class="xl:col-span-5 bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
                                <div class="pb-3 border-b border-gray-100">
                                    <h3 class="text-base font-semibold text-etugon-navy">Access Rules During Registration Pause</h3>
                                    <p class="mt-0.5 text-xs text-gray-500">Targeted restriction on new public sign-ups only.</p>
                                </div>

                                <div class="space-y-3 text-xs">
                                    <div class="p-3.5 rounded-lg bg-emerald-50/70 border border-emerald-200 space-y-1.5">
                                        <div class="font-bold text-emerald-900 uppercase tracking-wider">Remains 100% Accessible</div>
                                        <ul class="list-disc list-inside text-emerald-800 space-y-1 leading-relaxed">
                                            <li>Portal Login, sign out, and password recovery for all existing users</li>
                                            <li>Public Welcome landing page &amp; Public Request Tracker</li>
                                            <li>Resident, Barangay Staff, Tanod / Crew, Official, and Admin dashboards</li>
                                        </ul>
                                    </div>

                                    <div class="p-3.5 rounded-lg bg-amber-50/80 border border-amber-200 space-y-1.5">
                                        <div class="font-bold text-amber-900 uppercase tracking-wider">Temporarily Restricted (HTTP 503)</div>
                                        <ul class="list-disc list-inside text-amber-900 space-y-1 leading-relaxed">
                                            <li>Public registration form (<code>GET /register</code>) displays custom civic notice</li>
                                            <li>Direct registration submissions (<code>POST /register</code>) blocked before account creation</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </main>
            </div>

            <!-- 3-Second Auto-Delete Confirmation Modal -->
            <div x-show="deleteModalOpen"
                 style="display: none;"
                 x-transition.opacity
                 @click.self="cancelDeleteModal()"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="delete-modal-title"
                 class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm">
                <div class="bg-white max-w-md w-full mx-4 rounded-xl shadow-2xl border-t-4 border-etugon-red p-6 space-y-4">
                    <div class="flex items-start gap-3">
                        <div class="h-10 w-10 rounded-full bg-[#991834]/10 text-[#991834] flex items-center justify-center shrink-0">
                            <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h3 id="delete-modal-title"
                                class="text-lg font-semibold text-gray-900"
                                x-text="deleteIsPermanent ? 'Permanently Delete Account' : 'Move to 30-Day Recycle Bin'"></h3>
                            <p class="mt-1 text-xs text-gray-600"
                               x-text="deleteIsPermanent
                                   ? 'This will permanently erase the account from the database and cannot be undone.'
                                   : 'This account will be moved to the Recycle Bin with a 30-day restore grace period before permanent pruning.'"></p>
                        </div>
                    </div>

                    <div class="rounded-lg bg-slate-50 border border-gray-200 p-3 space-y-0.5">
                        <div class="text-sm font-semibold text-gray-900 break-words" x-text="deleteUserName"></div>
                        <div class="text-xs text-gray-500 break-all" x-text="deleteUserEmail"></div>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between text-xs font-medium text-gray-700">
                            <span>
                                Deleting automatically in <span class="font-bold text-[#991834]" x-text="deleteCountdown"></span>s...
                            </span>
                            <span class="text-gray-400">3s countdown</span>
                        </div>
                        <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                            <div class="h-full bg-[#991834] transition-all duration-100 ease-linear"
                                 :style="'width: ' + deleteProgress + '%'"></div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                        <button type="button"
                                @click="cancelDeleteModal()"
                                class="px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 transition">
                            Cancel
                        </button>
                        <button type="button"
                                @click="confirmDeleteNow()"
                                class="px-4 py-2 rounded-lg text-sm font-semibold bg-etugon-red hover:bg-red-800 text-white transition">
                            Delete Now
                        </button>
                    </div>
                </div>
            </div>

            <!-- System Maintenance Mode Confirmation Modal -->
            <div x-show="maintenanceModalOpen"
                 style="display: none;"
                 x-transition.opacity
                 @click.self="closeMaintenanceModal()"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="maintenance-modal-title"
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
                <div :class="maintenanceTargetEnabled ? 'border-t-[#991834]' : 'border-t-[#1A2F65]'"
                     class="bg-white max-w-lg w-full rounded-xl shadow-2xl border border-slate-200 border-t-4 overflow-hidden">
                    <!-- Modal Header -->
                    <div :class="maintenanceTargetEnabled ? 'bg-[#991834]/5 border-b border-[#991834]/15' : 'bg-[#1A2F65]/5 border-b border-slate-200'"
                         class="px-6 py-4 flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <div :class="maintenanceTargetEnabled ? 'bg-[#991834]/10 text-[#991834]' : 'bg-emerald-100 text-emerald-700'"
                                 class="h-10 w-10 rounded-full flex items-center justify-center shrink-0">
                                <svg x-show="maintenanceTargetEnabled" class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <svg x-show="!maintenanceTargetEnabled" style="display: none;" class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div :class="maintenanceTargetEnabled ? 'text-[#991834]' : 'text-emerald-700'"
                                     class="text-[11px] font-bold uppercase tracking-wider"
                                     x-text="maintenanceTargetEnabled ? 'System Maintenance Confirmation' : 'Restore Portal Operations'">
                                    {{ $maintenanceState['enabled'] ? 'Restore Portal Operations' : 'System Maintenance Confirmation' }}
                                </div>
                                <h3 id="maintenance-modal-title"
                                    class="mt-0.5 text-lg font-bold text-[#1A2F65] leading-snug"
                                    x-text="maintenanceTargetEnabled ? 'Enable System Maintenance Mode?' : 'Restore System Online?'">
                                    {{ $maintenanceState['enabled'] ? 'Restore System Online?' : 'Enable System Maintenance Mode?' }}
                                </h3>
                            </div>
                        </div>

                        <button type="button"
                                @click="closeMaintenanceModal()"
                                aria-label="Close confirmation modal"
                                class="min-h-[36px] min-w-[36px] -mr-1 -mt-1 inline-flex items-center justify-center rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 text-xl font-semibold leading-none transition">
                            &times;
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="p-6 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div :class="maintenanceTargetEnabled ? 'bg-amber-50/90 border-amber-200 text-amber-950' : 'bg-emerald-50/80 border-emerald-200 text-emerald-950'"
                                 class="p-3 rounded-lg border space-y-1">
                                <div class="font-bold uppercase tracking-wider"
                                     x-text="maintenanceTargetEnabled ? 'Paused (HTTP 503)' : 'Restored (HTTP 200)'">
                                    {{ $maintenanceState['enabled'] ? 'Restored (HTTP 200)' : 'Paused (HTTP 503)' }}
                                </div>
                                <p class="leading-relaxed"
                                   x-text="maintenanceTargetEnabled
                                       ? 'Public Welcome, Tracker, Registration, and non-admin portals (Resident, Staff, Tanod, Official) will show the 503 notice.'
                                       : 'Public Welcome, Tracker, Registration, and all non-admin barangay portals will immediately resume normal service.'">
                                    Public Welcome, Tracker, Registration, and non-admin portals (Resident, Staff, Tanod, Official).
                                </p>
                            </div>

                            <div class="p-3 rounded-lg border border-slate-200 bg-slate-50 text-slate-800 space-y-1">
                                <div class="font-bold uppercase tracking-wider text-[#1A2F65]">Stays Accessible</div>
                                <p class="leading-relaxed text-slate-600">
                                    System Administrator Dashboard &amp; Login remain accessible at all times so you are never locked out.
                                </p>
                            </div>
                        </div>

                        <!-- Live Notice Preview -->
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500"
                                      x-text="maintenanceTargetEnabled ? 'Live Maintenance Notice Preview' : 'Saved Maintenance Notice'">
                                    {{ $maintenanceState['enabled'] ? 'Saved Maintenance Notice' : 'Live Maintenance Notice Preview' }}
                                </span>
                                <span x-show="String(maintenanceNotice || '').trim() === ''"
                                      style="display: none;"
                                      class="text-[11px] font-medium text-slate-400">
                                    Default fallback notice
                                </span>
                            </div>
                            <div class="p-3.5 rounded-lg bg-amber-50 border border-[#EAA635]/45 text-slate-800 text-xs sm:text-sm font-medium leading-relaxed whitespace-pre-line break-words max-h-36 overflow-y-auto"
                                 x-text="maintenancePreviewText">{{ old('message', $maintenanceState['message']) }}</div>
                        </div>

                        <!-- Modal Actions -->
                        <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2.5">
                            <button type="button"
                                    @click="closeMaintenanceModal()"
                                    class="min-h-[42px] px-4 py-2 rounded-lg text-sm font-medium bg-slate-100 hover:bg-slate-200 text-slate-800 transition">
                                Cancel
                            </button>
                            <button type="button"
                                    @click="confirmMaintenanceToggle()"
                                    :class="maintenanceTargetEnabled
                                        ? 'bg-[#991834] hover:opacity-95 focus:ring-[#991834]'
                                        : 'bg-[#1A2F65] hover:bg-emerald-600 focus:ring-[#1A2F65]'"
                                    class="min-h-[42px] px-5 py-2 rounded-lg text-sm font-semibold text-white focus:outline-none focus:ring-2 focus:ring-offset-2 transition">
                                <span x-text="maintenanceTargetEnabled ? 'Confirm & Enable Maintenance' : 'Confirm & Restore Online'">{{ $maintenanceState['enabled'] ? 'Confirm & Restore Online' : 'Confirm & Enable Maintenance' }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Temporary Registration Restriction Confirmation Modal -->
            <div x-show="registrationModalOpen"
                 style="display: none;"
                 x-transition.opacity
                 @click.self="closeRegistrationModal()"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="registration-modal-title"
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
                <div :class="registrationTargetPaused ? 'border-t-[#EAA635]' : 'border-t-[#1A2F65]'"
                     class="bg-white max-w-lg w-full rounded-xl shadow-2xl border border-slate-200 border-t-4 overflow-hidden">
                    <!-- Modal Header -->
                    <div :class="registrationTargetPaused ? 'bg-amber-50/80 border-b border-[#EAA635]/30' : 'bg-[#1A2F65]/5 border-b border-slate-200'"
                         class="px-6 py-4 flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <div :class="registrationTargetPaused ? 'bg-[#EAA635]/20 text-amber-900' : 'bg-emerald-100 text-emerald-700'"
                                 class="h-10 w-10 rounded-full flex items-center justify-center shrink-0">
                                <svg x-show="registrationTargetPaused" class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <svg x-show="!registrationTargetPaused" style="display: none;" class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div :class="registrationTargetPaused ? 'text-amber-900' : 'text-emerald-700'"
                                     class="text-[11px] font-bold uppercase tracking-wider"
                                     x-text="registrationTargetPaused ? 'Registration Restriction Confirmation' : 'Reopen Resident Registration'">
                                    {{ $registrationState['paused'] ? 'Reopen Resident Registration' : 'Registration Restriction Confirmation' }}
                                </div>
                                <h3 id="registration-modal-title"
                                    class="mt-0.5 text-lg font-bold text-[#1A2F65] leading-snug"
                                    x-text="registrationTargetPaused ? 'Pause New Resident Registrations?' : 'Reopen Resident Registration?'">
                                    {{ $registrationState['paused'] ? 'Reopen Resident Registration?' : 'Pause New Resident Registrations?' }}
                                </h3>
                            </div>
                        </div>

                        <button type="button"
                                @click="closeRegistrationModal()"
                                aria-label="Close registration confirmation modal"
                                class="min-h-[36px] min-w-[36px] -mr-1 -mt-1 inline-flex items-center justify-center rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 text-xl font-semibold leading-none transition">
                            &times;
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="p-6 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div :class="registrationTargetPaused ? 'bg-amber-50/90 border-amber-200 text-amber-950' : 'bg-emerald-50/80 border-emerald-200 text-emerald-950'"
                                 class="p-3 rounded-lg border space-y-1">
                                <div class="font-bold uppercase tracking-wider"
                                     x-text="registrationTargetPaused ? 'Registration Paused' : 'Registration Open'">
                                    {{ $registrationState['paused'] ? 'Registration Open' : 'Registration Paused' }}
                                </div>
                                <p class="leading-relaxed"
                                   x-text="registrationTargetPaused
                                       ? 'GET /register shows the civic pause notice and POST /register blocks new sign-ups.'
                                       : 'Public resident registration form and account verification immediately reopen.'">
                                    GET /register shows the civic pause notice and POST /register blocks new sign-ups.
                                </p>
                            </div>

                            <div class="p-3 rounded-lg border border-slate-200 bg-slate-50 text-slate-800 space-y-1">
                                <div class="font-bold uppercase tracking-wider text-[#1A2F65]">Stays Accessible</div>
                                <p class="leading-relaxed text-slate-600">
                                    Portal Login, Public Request Tracker, and all existing Resident, Staff, Tanod, Official, and Admin dashboards continue working normally.
                                </p>
                            </div>
                        </div>

                        <!-- Live Registration Notice Preview -->
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500"
                                      x-text="registrationTargetPaused ? 'Live Registration Notice Preview' : 'Saved Registration Notice'">
                                    {{ $registrationState['paused'] ? 'Saved Registration Notice' : 'Live Registration Notice Preview' }}
                                </span>
                                <span x-show="String(registrationNotice || '').trim() === ''"
                                      style="display: none;"
                                      class="text-[11px] font-medium text-slate-400">
                                    Default fallback notice
                                </span>
                            </div>
                            <div class="p-3.5 rounded-lg bg-amber-50 border border-[#EAA635]/45 text-slate-800 text-xs sm:text-sm font-medium leading-relaxed whitespace-pre-line break-words max-h-36 overflow-y-auto"
                                 x-text="registrationPreviewText">{{ $initialRegistrationMessage }}</div>
                        </div>

                        <!-- Modal Actions -->
                        <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2.5">
                            <button type="button"
                                    @click="closeRegistrationModal()"
                                    class="min-h-[42px] px-4 py-2 rounded-lg text-sm font-medium bg-slate-100 hover:bg-slate-200 text-slate-800 transition">
                                Cancel
                            </button>
                            <button type="button"
                                    @click="confirmRegistrationToggle()"
                                    :class="registrationTargetPaused
                                        ? 'bg-[#1A2F65] hover:bg-[#3F6AAE] focus:ring-[#1A2F65]'
                                        : 'bg-emerald-600 hover:bg-emerald-700 focus:ring-emerald-600'"
                                    class="min-h-[42px] px-5 py-2 rounded-lg text-sm font-semibold text-white focus:outline-none focus:ring-2 focus:ring-offset-2 transition">
                                <span x-text="registrationTargetPaused ? 'Confirm & Pause Registration' : 'Confirm & Reopen Registration'">{{ $registrationState['paused'] ? 'Confirm & Reopen Registration' : 'Confirm & Pause Registration' }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script id="admin-users-data" type="application/json">@json($userDirectoryData)</script>
        <script>
            window.adminDashboard = function (
                initialTab,
                initialMaintenanceNotice = '',
                defaultMaintenanceNotice = '',
                initialRegistrationNotice = '',
                defaultRegistrationNotice = ''
            ) {
                return {
                    tab: initialTab,
                    mobileMenu: false,
                    sidebarCollapsed: localStorage.getItem('etugon_sidebar_collapsed') === 'true',
                    deleteModalOpen: false,
                    maintenanceModalOpen: false,
                    maintenanceForm: null,
                    maintenanceTargetEnabled: true,
                    maintenanceNotice: initialMaintenanceNotice ?? '',
                    defaultMaintenanceNotice: defaultMaintenanceNotice ?? '',
                    registrationModalOpen: false,
                    registrationForm: null,
                    registrationTargetPaused: true,
                    registrationNotice: initialRegistrationNotice ?? '',
                    defaultRegistrationNotice: defaultRegistrationNotice ?? '',
                    get maintenancePreviewText() {
                        const trimmed = String(this.maintenanceNotice || '').trim();
                        return trimmed !== '' ? trimmed : this.defaultMaintenanceNotice;
                    },
                    get registrationPreviewText() {
                        const trimmed = String(this.registrationNotice || '').trim();
                        return trimmed !== '' ? trimmed : this.defaultRegistrationNotice;
                    },
                    openMaintenanceModal(formElement, targetEnabled) {
                        this.maintenanceForm = formElement;
                        this.maintenanceTargetEnabled = Boolean(targetEnabled);
                        this.maintenanceModalOpen = true;
                    },
                    closeMaintenanceModal() {
                        this.maintenanceForm = null;
                        this.maintenanceModalOpen = false;
                    },
                    confirmMaintenanceToggle() {
                        const form = this.maintenanceForm;
                        this.maintenanceForm = null;
                        this.maintenanceModalOpen = false;
                        if (form) {
                            HTMLFormElement.prototype.submit.call(form);
                        }
                    },
                    openRegistrationModal(formElement, targetPaused) {
                        this.registrationForm = formElement;
                        this.registrationTargetPaused = Boolean(targetPaused);
                        this.registrationModalOpen = true;
                    },
                    closeRegistrationModal() {
                        this.registrationForm = null;
                        this.registrationModalOpen = false;
                    },
                    confirmRegistrationToggle() {
                        const form = this.registrationForm;
                        this.registrationForm = null;
                        this.registrationModalOpen = false;
                        if (form) {
                            HTMLFormElement.prototype.submit.call(form);
                        }
                    },
                    toggleDesktopSidebar() {
                        this.sidebarCollapsed = !this.sidebarCollapsed;
                        localStorage.setItem('etugon_sidebar_collapsed', String(this.sidebarCollapsed));
                    },
                    deleteForm: null,
                    deleteUserName: '',
                    deleteUserEmail: '',
                    deleteIsPermanent: false,
                    deleteCountdown: 3,
                    deleteProgress: 100,
                    deleteTimer: null,
                    clearDeleteTimer() {
                        if (this.deleteTimer !== null) {
                            clearInterval(this.deleteTimer);
                            this.deleteTimer = null;
                        }
                    },
                    openDeleteModal(formElement, userName, userEmail, isPermanent = false) {
                        this.clearDeleteTimer();
                        this.deleteForm = formElement;
                        this.deleteUserName = userName || '';
                        this.deleteUserEmail = userEmail || '';
                        this.deleteIsPermanent = Boolean(isPermanent);
                        this.deleteCountdown = 3;
                        this.deleteProgress = 100;
                        this.deleteModalOpen = true;

                        const totalMs = 3000;
                        let remainingMs = totalMs;

                        this.deleteTimer = setInterval(() => {
                            remainingMs = Math.max(0, remainingMs - 100);
                            this.deleteCountdown = Math.max(0, Math.ceil(remainingMs / 1000));
                            this.deleteProgress = (remainingMs / totalMs) * 100;

                            if (remainingMs <= 0) {
                                this.confirmDeleteNow();
                            }
                        }, 100);
                    },
                    cancelDeleteModal() {
                        this.clearDeleteTimer();
                        this.deleteForm = null;
                        this.deleteModalOpen = false;
                    },
                    confirmDeleteNow() {
                        this.clearDeleteTimer();
                        const form = this.deleteForm;
                        this.deleteForm = null;
                        this.deleteModalOpen = false;
                        if (form) {
                            HTMLFormElement.prototype.submit.call(form);
                        }
                    },
                };
            };

            window.adminUserTable = function () {
                const dataEl = document.getElementById('admin-users-data');
                const users = dataEl ? JSON.parse(dataEl.textContent) : [];

                return {
                    users,
                    userSearch: '',
                    roleFilter: 'All',
                    currentPage: 1,
                    perPage: 5,
                    filteredCount: users.length,
                    totalPages: Math.max(1, Math.ceil(users.length / 5)),
                    pageStart: users.length === 0 ? 0 : 1,
                    pageEnd: Math.min(5, users.length),
                    visibleIds: users.slice(0, 5).map((u) => u.id),
                    init() {
                        this.$watch('userSearch', () => this.applyFilters(true));
                        this.applyFilters(true);
                    },
                    applyFilters(resetPage = false) {
                        if (resetPage) {
                            this.currentPage = 1;
                        }
                        const q = this.userSearch.trim().toLowerCase();
                        const matching = this.users.filter((u) =>
                            (this.roleFilter === 'All' || u.role === this.roleFilter)
                            && (q === '' || u.search.includes(q))
                        );
                        this.filteredCount = matching.length;
                        this.totalPages = Math.max(1, Math.ceil(this.filteredCount / this.perPage));
                        if (this.currentPage > this.totalPages) {
                            this.currentPage = this.totalPages;
                        }
                        this.pageStart = this.filteredCount === 0 ? 0 : (this.currentPage - 1) * this.perPage + 1;
                        this.pageEnd = Math.min(this.currentPage * this.perPage, this.filteredCount);
                        const start = (this.currentPage - 1) * this.perPage;
                        this.visibleIds = matching.slice(start, start + this.perPage).map((u) => u.id);
                    },
                    setRole(role) {
                        this.roleFilter = role;
                        this.applyFilters(true);
                    },
                    prevPage() {
                        if (this.currentPage > 1) {
                            this.currentPage--;
                            this.applyFilters(false);
                        }
                    },
                    nextPage() {
                        if (this.currentPage < this.totalPages) {
                            this.currentPage++;
                            this.applyFilters(false);
                        }
                    },
                };
            };

            window.adminAuditLogTable = function (totalLogs) {
                return {
                    totalLogs: Number(totalLogs) || 0,
                    currentPage: 1,
                    perPage: 10,
                    get totalPages() {
                        return Math.max(1, Math.ceil(this.totalLogs / this.perPage));
                    },
                    get pageStart() {
                        return this.totalLogs === 0 ? 0 : (this.currentPage - 1) * this.perPage + 1;
                    },
                    get pageEnd() {
                        return Math.min(this.currentPage * this.perPage, this.totalLogs);
                    },
                    isRowVisible(index, activeTab) {
                        if (activeTab === 'overview') {
                            return index < 5;
                        }
                        const start = (this.currentPage - 1) * this.perPage;
                        return index >= start && index < start + this.perPage;
                    },
                    prevPage() {
                        if (this.currentPage > 1) {
                            this.currentPage--;
                        }
                    },
                    nextPage() {
                        if (this.currentPage < this.totalPages) {
                            this.currentPage++;
                        }
                    },
                };
            };
        </script>
    </body>
</html>
