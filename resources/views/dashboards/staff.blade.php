<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>e-Tugon | Staff Dispatch Console</title>
        <link rel="icon" type="image/png" href="{{ asset('images/etugon-icon-no-bg.png') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50 text-gray-900">
        @php
            $initialTab = $errors->hasAny(['name', 'email', 'role_id', 'contact_number']) ? 'invite' : 'all';
        @endphp
        <div x-data="{ tab: @js($initialTab), statusFilter: 'all', mobileMenu: false }"
             @keydown.escape.window="mobileMenu = false"
             class="min-h-screen bg-slate-50 flex">

            <!-- Mobile Drawer Backdrop -->
            <div x-show="mobileMenu"
                 style="display: none;"
                 x-transition.opacity
                 @click="mobileMenu = false"
                 class="fixed inset-0 z-40 bg-gray-900/50 lg:hidden"></div>

            <!-- Left Sidebar (Sticky on Desktop lg+, Slide-Over Drawer on Mobile) -->
            <aside :class="mobileMenu ? 'translate-x-0' : '-translate-x-full pointer-events-none lg:pointer-events-auto lg:translate-x-0'"
                   class="fixed inset-y-0 left-0 z-50 w-64 bg-etugon-navy text-white flex flex-col flex-shrink-0 transform transition-transform duration-200 ease-in-out lg:sticky lg:top-0 lg:self-start lg:h-screen lg:overflow-y-auto lg:inset-auto lg:transform-none">

                <div class="flex flex-col h-full justify-between">
                    <!-- Sidebar Header -->
                    <div class="px-5 py-5 border-b border-white/10 flex items-center justify-between gap-3 flex-shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="bg-white p-1 rounded-lg flex-shrink-0 shadow-sm">
                            <img src="{{ asset('images/etugon-icon-no-bg.png') }}" alt="e-Tugon" class="h-8 w-8 object-contain">
                        </div>
                        <div class="min-w-0">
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
                <nav class="flex-1 px-3 py-5 space-y-1.5 text-sm font-medium overflow-y-auto">
                    <button type="button"
                            @click="tab = 'all'; mobileMenu = false"
                            :class="tab === 'all' ? 'bg-etugon-blue text-white shadow-sm' : 'text-blue-100 hover:bg-white/10 hover:text-white'"
                            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-left transition">
                        <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                        <span>Overview (All)</span>
                    </button>

                    <button type="button"
                            @click="tab = 'approvals'; mobileMenu = false"
                            :class="tab === 'approvals' ? 'bg-etugon-blue text-white shadow-sm' : 'text-blue-100 hover:bg-white/10 hover:text-white'"
                            class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                        <span class="flex items-center gap-3">
                            <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                            <span>Resident Approvals</span>
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-xs bg-etugon-gold text-etugon-navy font-bold">
                            {{ $pendingResidents->count() }}
                        </span>
                    </button>

                    <button type="button"
                            @click="tab = 'dispatch'; mobileMenu = false"
                            :class="tab === 'dispatch' ? 'bg-etugon-blue text-white shadow-sm' : 'text-blue-100 hover:bg-white/10 hover:text-white'"
                            class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition">
                        <span class="flex items-center gap-3">
                            <svg class="h-5 w-5 flex-shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                            <span>Dispatch Queue</span>
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-xs bg-white/15 text-white font-semibold">
                            {{ $stats['total'] }}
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
                </nav>

                    <!-- Sidebar Footer -->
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
            <div class="flex-1 min-w-0 flex flex-col">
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

                    @if ($errors->any())
                        <div class="p-4 bg-red-50 border border-etugon-red/30 text-etugon-red rounded-lg text-sm">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- 4 KPI Cards (Overview tab) -->
                    <div x-show="tab === 'all'" class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Total Requests</div>
                            <div class="mt-1 text-2xl font-bold text-etugon-navy">{{ $stats['total'] }}</div>
                        </div>
                        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">New / Received</div>
                            <div class="mt-1 text-2xl font-bold text-etugon-gold">{{ $stats['received'] }}</div>
                        </div>
                        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Dispatched / Active</div>
                            <div class="mt-1 text-2xl font-bold text-etugon-blue">{{ $stats['in_progress'] }}</div>
                        </div>
                        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                            <div class="text-xs text-gray-500 uppercase font-medium">Resolved</div>
                            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $stats['resolved'] }}</div>
                        </div>
                    </div>

                    <!-- Pending Resident Approvals (Purok Clearance) -->
                    <div x-show="tab === 'all' || tab === 'approvals'" class="bg-white shadow-sm rounded-xl border border-gray-200 p-4 sm:p-6">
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
                                            <a href="{{ asset('storage/' . $resident->purok_clearance_path) }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="inline-flex items-center text-xs font-medium text-etugon-blue hover:text-etugon-navy hover:underline">
                                                View Purok Clearance
                                            </a>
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
                                                    <a href="{{ asset('storage/' . $resident->purok_clearance_path) }}"
                                                       target="_blank"
                                                       rel="noopener noreferrer"
                                                       class="text-xs font-medium text-etugon-blue hover:text-etugon-navy hover:underline">
                                                        View Purok Clearance
                                                    </a>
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

                    <!-- Incoming Requests & Tanod Dispatch -->
                    <div x-show="tab === 'all' || tab === 'dispatch'" class="bg-white shadow-sm rounded-xl border border-gray-200 p-4 sm:p-6">
                        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">
                            <h2 class="text-lg font-semibold text-etugon-navy">Incoming Requests &amp; Tanod Dispatch</h2>

                            <!-- Compact Status Filter Bar -->
                            <div class="flex flex-wrap items-center gap-1.5">
                                @foreach (['all' => 'All', 'Received' => 'Received', 'Assigned' => 'Assigned', 'In Progress' => 'In Progress', 'Unable to Complete' => 'Unable to Complete', 'Resolved' => 'Resolved'] as $filterValue => $filterLabel)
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
                                @endphp
                                <div x-show="statusFilter === 'all' || statusFilter === @js($req->status)"
                                     class="border border-gray-200 rounded-lg p-4 space-y-3 bg-white">
                                    <div class="flex items-center justify-between gap-2">
                                        <a href="{{ route('requests.track', ['ref' => $req->reference_number]) }}" class="font-bold text-etugon-navy font-mono text-sm hover:text-etugon-blue hover:underline truncate">
                                            {{ $req->reference_number }}
                                        </a>
                                        <div class="flex flex-wrap items-center justify-end gap-1.5 shrink-0">
                                            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">{{ $req->priority }}</span>
                                            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-etugon-blue/10 text-etugon-navy">{{ $req->status }}</span>
                                        </div>
                                    </div>

                                    <div class="space-y-1">
                                        <div class="font-semibold text-gray-900 text-sm break-words">{{ $req->title }}</div>
                                        <div class="text-xs text-gray-500 break-words">{{ $req->category->category_name ?? '-' }} • {{ $req->location }}</div>
                                        @if ($req->assignments->last())
                                            <div class="text-xs text-gray-600">Assigned to: <span class="font-medium text-gray-800">{{ $req->assignments->last()->assignee->name ?? '-' }}</span></div>
                                        @endif
                                    </div>

                                    <div class="pt-1 space-y-2 border-t border-gray-100">
                                        <form method="POST" action="{{ route('requests.assign', $req) }}" class="space-y-2 pt-2">
                                            @csrf
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                <select name="assigned_to" required class="w-full rounded-md border-gray-300 text-xs focus:border-etugon-blue focus:ring-etugon-blue">
                                                    <option value="">Select Tanod...</option>
                                                    @foreach ($tanods as $tanod)
                                                        <option value="{{ $tanod->id }}">{{ $tanod->name }}</option>
                                                    @endforeach
                                                </select>
                                                <select name="priority" class="w-full rounded-md border-gray-300 text-xs focus:border-etugon-blue focus:ring-etugon-blue">
                                                    @foreach (['Low', 'Medium', 'High'] as $p)
                                                        <option value="{{ $p }}" @selected($req->priority === $p)>{{ $p }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <input type="text" name="instructions" placeholder="Field instructions" class="w-full rounded-md border-gray-300 text-xs focus:border-etugon-blue focus:ring-etugon-blue">
                                            <button type="submit" class="w-full px-3 py-2 bg-etugon-navy text-white text-xs font-medium rounded-md hover:bg-etugon-blue transition">
                                                Dispatch
                                            </button>
                                        </form>

                                        @if ($isReopenable)
                                            <form method="POST" action="{{ route('requests.updateStatus', $req) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="Received">
                                                <input type="hidden" name="remarks" value="Reopened by Barangay Staff.">
                                                <button type="submit" class="w-full px-3 py-2 bg-[#EAA635] text-etugon-navy text-xs font-semibold rounded-md hover:brightness-95 transition">
                                                    Reopen Ticket
                                                </button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('requests.updateStatus', $req) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="Rejected">
                                                <input type="hidden" name="remarks" value="Rejected by Barangay Staff.">
                                                <button type="submit" class="w-full px-3 py-2 bg-[#991834] text-white text-xs font-medium rounded-md hover:opacity-90 transition">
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
                                        @endphp
                                        <tr x-show="statusFilter === 'all' || statusFilter === @js($req->status)">
                                            <td class="py-4 px-4 align-top">
                                                <a href="{{ route('requests.track', ['ref' => $req->reference_number]) }}" class="font-mono font-semibold text-etugon-navy hover:text-etugon-blue hover:underline">
                                                    {{ $req->reference_number }}
                                                </a>
                                                <div class="font-medium text-gray-900">{{ $req->title }}</div>
                                                <div class="text-xs text-gray-500">{{ $req->category->category_name ?? '-' }} • {{ $req->location }}</div>
                                            </td>
                                            <td class="py-4 px-4 align-top">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 whitespace-nowrap">{{ $req->priority }}</span>
                                                    <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-etugon-blue/10 text-etugon-navy whitespace-nowrap">{{ $req->status }}</span>
                                                </div>
                                                @if ($req->assignments->last())
                                                    <div class="text-xs text-gray-500 mt-1.5">Assigned to: {{ $req->assignments->last()->assignee->name ?? '-' }}</div>
                                                @endif
                                            </td>
                                            <td class="py-4 px-4 align-top">
                                                <form method="POST" action="{{ route('requests.assign', $req) }}" class="grid grid-cols-12 gap-2 min-w-[290px]">
                                                    @csrf
                                                    <select name="assigned_to" required class="col-span-8 w-full rounded-md border-gray-300 text-xs focus:border-etugon-blue focus:ring-etugon-blue">
                                                        <option value="">Select Tanod...</option>
                                                        @foreach ($tanods as $tanod)
                                                            <option value="{{ $tanod->id }}">{{ $tanod->name }}</option>
                                                        @endforeach
                                                    </select>
                                                    <select name="priority" class="col-span-4 w-full rounded-md border-gray-300 text-xs focus:border-etugon-blue focus:ring-etugon-blue">
                                                        @foreach (['Low', 'Medium', 'High'] as $p)
                                                            <option value="{{ $p }}" @selected($req->priority === $p)>{{ $p }}</option>
                                                        @endforeach
                                                    </select>
                                                    <input type="text" name="instructions" placeholder="Field instructions" class="col-span-8 w-full rounded-md border-gray-300 text-xs focus:border-etugon-blue focus:ring-etugon-blue">
                                                    <button type="submit" class="col-span-4 w-full whitespace-nowrap px-3 py-1.5 bg-etugon-navy text-white text-xs font-medium rounded-md hover:bg-etugon-blue transition">Dispatch</button>
                                                </form>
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

                    <!-- Invite Personnel & Active Personnel Directory -->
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
                </main>
            </div>
        </div>
    </body>
</html>
