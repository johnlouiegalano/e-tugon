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
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
        <a href="{{ url('/') }}" class="flex items-center gap-2.5">
            <img src="{{ asset('images/etugon-logo-no-bg.png') }}" alt="e-Tugon" class="h-10 w-auto object-contain">
            <span class="hidden sm:inline text-xs font-medium text-gray-500 border-l border-gray-200 pl-2.5">
                Barangay Dahican
            </span>
        </a>

        {{-- Desktop Navigation --}}
        <nav class="hidden sm:flex items-center gap-3 text-sm font-medium">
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

        {{-- Mobile Hamburger Button --}}
        <button type="button"
                id="mobile-menu-toggle"
                aria-controls="mobile-menu"
                aria-expanded="false"
                aria-label="Toggle navigation menu"
                class="sm:hidden inline-flex items-center justify-center p-2 rounded-md text-etugon-navy hover:text-etugon-blue hover:bg-etugon-blue/10 focus:outline-none focus:ring-2 focus:ring-etugon-blue transition">
            <svg id="mobile-menu-icon-open" class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
            <svg id="mobile-menu-icon-close" class="hidden h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    {{-- Mobile Dropdown Menu --}}
    <div id="mobile-menu" class="hidden sm:hidden border-t border-gray-200 bg-white px-4 py-3 space-y-2">
        <a href="{{ $primaryLink['href'] }}"
           class="block w-full px-3 py-2.5 rounded-md text-sm font-medium text-gray-700 hover:bg-etugon-blue/10 hover:text-etugon-navy transition">
            {{ $primaryLink['label'] }}
        </a>
        @auth
            <a href="{{ route('dashboard') }}"
               class="block w-full text-center px-4 py-2.5 rounded-md text-sm font-semibold bg-etugon-navy text-white hover:bg-etugon-blue transition">
                {{ $dashboardLabel }}
            </a>
            <form method="POST" action="{{ route('logout') }}" class="w-full">
                @csrf
                <button type="submit"
                        class="w-full px-4 py-2.5 rounded-md text-sm font-medium text-gray-700 border border-gray-300 hover:text-etugon-red hover:border-etugon-red/40 transition">
                    Log Out
                </button>
            </form>
        @else
            <a href="{{ route('login') }}"
               class="block w-full px-3 py-2.5 rounded-md text-sm font-medium text-etugon-navy hover:bg-etugon-blue/10 transition">
                Portal Login
            </a>
            @if ($isTrack)
                <a href="{{ route('register') }}"
                   class="block w-full text-center px-4 py-2.5 rounded-md text-sm font-medium border border-[#3F6AAE]/50 text-[#1A2F65] hover:bg-[#3F6AAE]/10 transition">
                    {{ $registerLabel }}
                </a>
            @else
                <a href="{{ route('register') }}"
                   class="block w-full text-center px-4 py-2.5 rounded-md text-sm font-semibold bg-etugon-navy text-white hover:bg-etugon-blue transition">
                    {{ $registerLabel }}
                </a>
            @endif
        @endauth
    </div>
</header>

<script>
    document.getElementById('mobile-menu-toggle')?.addEventListener('click', function () {
        const menu = document.getElementById('mobile-menu');
        const openIcon = document.getElementById('mobile-menu-icon-open');
        const closeIcon = document.getElementById('mobile-menu-icon-close');
        const isHidden = menu.classList.toggle('hidden');

        openIcon.classList.toggle('hidden', !isHidden);
        closeIcon.classList.toggle('hidden', isHidden);
        this.setAttribute('aria-expanded', String(!isHidden));
    });
</script>
