<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>e-Tugon | Account Profile</title>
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
            $roleName = $user->role->role_name ?? 'Resident';
            $accountStatus = $user->account_status ?? 'Active';
            $adminEmail = trim((string) config('app.admin_email'));
            $isSystemAdmin = ($user->role?->role_name === 'Administrator')
                || ($adminEmail !== '' && strcasecmp((string) $user->email, $adminEmail) === 0);
            $portalName = (auth()->user()->role?->role_name ?? 'Account') . ' Portal';
            $initialTab = (! $isSystemAdmin && $errors->userDeletion->any())
                ? 'delete'
                : (($errors->updatePassword->any() || session('status') === 'password-updated' || $user->must_change_password) ? 'password' : 'info');
        @endphp

        <div x-data="{
                mobileMenu: false,
                sidebarCollapsed: localStorage.getItem('etugon_sidebar_collapsed') === 'true',
                toggleDesktopSidebar() {
                    this.sidebarCollapsed = ! this.sidebarCollapsed;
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
                            <div class="bg-white p-1 rounded-lg flex-shrink-0 shadow-sm" title="{{ $portalName }}">
                                <img src="{{ asset('images/etugon-icon-no-bg.png') }}" alt="e-Tugon" class="h-8 w-8 object-contain">
                            </div>
                            <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="min-w-0">
                                <div class="font-bold text-base tracking-tight text-white leading-tight">e-Tugon</div>
                                <div class="text-xs text-blue-200 truncate">{{ $portalName }}</div>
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
                            Navigation
                        </div>

                        <a href="{{ route('dashboard') }}"
                           title="Back to Dashboard"
                           :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''"
                           class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg border-l-4 border-transparent text-left transition text-blue-100 hover:bg-white/10 hover:text-white">
                            <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Back to Dashboard</span>
                        </a>

                        <div>
                            <div :class="sidebarCollapsed ? 'lg:hidden' : ''"
                                 class="text-[11px] font-semibold uppercase tracking-wider text-blue-200/75 px-3 pt-3 pb-1 truncate select-none">
                                Account
                            </div>
                            <div :class="sidebarCollapsed ? 'lg:block' : ''"
                                 class="hidden border-t border-white/10 my-2 mx-2"
                                 aria-hidden="true"></div>
                        </div>

                        <a href="{{ route('profile.edit') }}"
                           title="Account Profile"
                           aria-current="page"
                           :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''"
                           class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg border-l-4 border-[#EAA635] text-left transition bg-etugon-blue text-white shadow-sm">
                            <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Account Profile</span>
                        </a>
                    </nav>

                    <!-- Sidebar Footer -->
                    <div :class="sidebarCollapsed ? 'lg:px-2.5 lg:py-3 lg:space-y-2' : ''"
                         class="mt-auto p-4 border-t border-white/10 bg-black/10 space-y-3 flex-shrink-0">
                        <div :class="sidebarCollapsed ? 'lg:justify-center' : ''" class="flex items-center gap-2.5 min-w-0">
                            <x-user-avatar :user="auth()->user()" size="sm" />
                            <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="min-w-0">
                                <div class="text-[11px] text-blue-200 uppercase tracking-wider">Signed in as</div>
                                <div class="text-sm font-semibold text-white truncate">{{ auth()->user()->name }}</div>
                                <div class="text-xs text-blue-200 truncate">{{ auth()->user()->role?->role_name ?? 'User' }}</div>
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
                        <h1 class="font-semibold text-lg sm:text-xl text-etugon-navy truncate">Account Profile</h1>
                    </div>
                </header>

                <!-- Main Content Area -->
                <main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8">
                    <div class="max-w-5xl mx-auto space-y-6">
                        @if ($user->must_change_password || session('warning'))
                            <div role="status" class="p-4 bg-amber-50 border border-amber-300 border-l-4 border-l-[#EAA635] text-amber-950 rounded-xl text-sm font-medium">
                                {{ session('warning') ?? 'For your security, please change your temporary password before accessing your barangay portal.' }}
                            </div>
                        @endif

                        <!-- Branded Profile Hero Card -->
                        <div class="bg-white shadow-sm border border-gray-200 rounded-xl overflow-hidden">
                            <div class="h-24 sm:h-28 bg-gradient-to-r from-[#1A2F65] to-[#3F6AAE] border-b-4 border-[#EAA635]"></div>
                            <div class="px-6 pb-6 pt-3">
                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                                    <div class="flex flex-col sm:flex-row sm:items-start gap-4 min-w-0">
                                        <div class="-mt-12 shrink-0">
                                            <x-user-avatar :user="$user" size="lg" />
                                        </div>
                                        <div class="min-w-0 pt-1">
                                            <h3 class="text-xl font-bold text-[#1A2F65] truncate">{{ $user->name }}</h3>
                                            <p class="text-sm text-gray-500 truncate">{{ $user->email }}</p>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 sm:pt-1">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-etugon-blue/10 text-etugon-navy border border-etugon-blue/25">
                                            {{ $roleName }}
                                        </span>
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $accountStatus === 'Active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-[#EAA635]/20 text-amber-900 border border-[#EAA635]/40' }}">
                                            {{ $accountStatus }}
                                        </span>
                                        @if ($user->purok)
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-gray-700 border border-gray-200">
                                                {{ $user->purok }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tab Switcher + Focused Content Card -->
                        <div x-data="{ tab: @js($initialTab) }" class="space-y-4">
                            <div class="bg-white p-1.5 rounded-xl border border-gray-200 shadow-sm flex flex-wrap gap-1.5" role="tablist" aria-label="Profile sections">
                                <button type="button"
                                        role="tab"
                                        :aria-selected="tab === 'info'"
                                        @click="tab = 'info'"
                                        :class="tab === 'info' ? 'bg-[#1A2F65] text-white shadow-sm' : 'text-gray-600 hover:text-[#1A2F65] hover:bg-slate-100'"
                                        class="flex-1 min-w-[160px] px-4 py-2.5 rounded-lg text-sm font-semibold transition text-center">
                                    Personal Information
                                </button>
                                <button type="button"
                                        role="tab"
                                        :aria-selected="tab === 'password'"
                                        @click="tab = 'password'"
                                        :class="tab === 'password' ? 'bg-[#1A2F65] text-white shadow-sm' : 'text-gray-600 hover:text-[#1A2F65] hover:bg-slate-100'"
                                        class="flex-1 min-w-[160px] px-4 py-2.5 rounded-lg text-sm font-semibold transition text-center">
                                    Update Password
                                </button>
                                @unless ($isSystemAdmin)
                                    <button type="button"
                                            role="tab"
                                            :aria-selected="tab === 'delete'"
                                            @click="tab = 'delete'"
                                            :class="tab === 'delete' ? 'bg-[#991834] text-white shadow-sm' : 'text-gray-600 hover:text-[#991834] hover:bg-red-50'"
                                            class="flex-1 min-w-[160px] px-4 py-2.5 rounded-lg text-sm font-semibold transition text-center">
                                        Delete Account
                                    </button>
                                @endunless
                            </div>

                            <div class="bg-white shadow-sm border border-gray-200 rounded-xl p-4 sm:p-8">
                                <div x-show="tab === 'info'" @if ($initialTab !== 'info') style="display: none;" @endif>
                                    @include('profile.partials.update-profile-information-form')
                                </div>

                                <div x-show="tab === 'password'" @if ($initialTab !== 'password') style="display: none;" @endif>
                                    @include('profile.partials.update-password-form')
                                </div>

                                @unless ($isSystemAdmin)
                                    <div x-show="tab === 'delete'" @if ($initialTab !== 'delete') style="display: none;" @endif>
                                        @include('profile.partials.delete-user-form')
                                    </div>
                                @endunless
                            </div>
                        </div>
                    </div>
                </main>
            </div>
        </div>
    </body>
</html>
