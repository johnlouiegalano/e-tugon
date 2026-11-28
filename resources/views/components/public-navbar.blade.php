@props(['page' => 'welcome'])

@php
    $isTrack = $page === 'track';

    $primaryLink = $isTrack
        ? ['label' => '← Back to e-Tugon', 'href' => url('/')]
        : ['label' => 'Track a Request', 'href' => route('requests.track')];

    $dashboardLabel = $isTrack ? 'Dashboard' : 'Go to Dashboard';
    $registerLabel = $isTrack ? 'Register' : 'Register as Resident';
@endphp

<header class="sticky top-0 z-50 bg-white/95 backdrop-blur-sm border-b border-gray-200">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
        <a href="{{ url('/') }}" class="flex items-center gap-2.5 min-w-0">
            <img src="{{ asset('images/etugon-logo-no-bg.png') }}" alt="e-Tugon" class="h-9 sm:h-10 w-auto object-contain shrink-0">
            <span class="text-xs font-medium text-gray-600 border-l border-gray-200 pl-2.5 truncate">
                Barangay Dahican
            </span>
        </a>

        {{-- Desktop Navigation (>= md) --}}
        <nav aria-label="Primary navigation" class="hidden md:flex items-center gap-3 text-sm font-medium">
            <a href="{{ $primaryLink['href'] }}" class="inline-flex items-center gap-1 px-3 py-2 text-gray-700 hover:text-etugon-blue rounded-md transition">
                {{ $primaryLink['label'] }}
            </a>
            @auth
                <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-etugon-navy text-white rounded-md hover:bg-etugon-blue transition">
                    {{ $dashboardLabel }}
                </a>
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="px-3 py-2 text-gray-700 hover:text-etugon-red border border-gray-300 rounded-md transition">
                        Log Out
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="px-3 py-2 text-gray-700 hover:text-etugon-blue rounded-md transition">
                    Portal Login
                </a>
                @if ($isTrack)
                    <a href="{{ route('register') }}" class="px-3.5 py-1.5 border border-[#3F6AAE]/50 text-[#1A2F65] hover:bg-[#3F6AAE]/10 rounded-md transition">
                        {{ $registerLabel }}
                    </a>
                @else
                    <a href="{{ route('register') }}" class="px-4 py-2 bg-etugon-navy text-white rounded-md hover:bg-etugon-blue transition">
                        {{ $registerLabel }}
                    </a>
                @endif
            @endauth
        </nav>

        {{-- Mobile Compact CTA Pill (< md) --}}
        <div class="flex md:hidden items-center shrink-0">
            @auth
                <a href="{{ route('dashboard') }}"
                   class="inline-flex items-center justify-center rounded-full bg-[#1A2F65] px-3.5 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-[#3F6AAE] focus:outline-none focus:ring-2 focus:ring-[#3F6AAE] focus:ring-offset-1 transition">
                    My Portal
                </a>
            @else
                <a href="{{ route('register') }}"
                   class="inline-flex items-center justify-center rounded-full bg-[#1A2F65] px-3.5 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-[#3F6AAE] focus:outline-none focus:ring-2 focus:ring-[#3F6AAE] focus:ring-offset-1 transition">
                    Register
                </a>
            @endauth
        </div>
    </div>
</header>
