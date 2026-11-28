@props(['active' => 'home'])

@php
    $isHome = $active === 'home';
    $isTrack = $active === 'track';

    $homeUrl = \Illuminate\Support\Facades\Route::has('welcome') ? route('welcome') : url('/');
    $trackUrl = route('requests.track');
    $reportUrl = auth()->check() ? route('dashboard') : route('login');
    $faqUrl = $isHome ? '#faq' : url('/#faq');
    $accountUrl = auth()->check() ? route('dashboard') : route('login');
    $accountLabel = auth()->check() ? 'Portal' : 'Login';
@endphp

<nav aria-label="Mobile quick actions"
     class="md:hidden fixed bottom-0 inset-x-0 z-50 bg-white/95 backdrop-blur-md border-t border-slate-200 shadow-[0_-4px_16px_rgba(15,23,42,0.06)]">
    <div class="grid grid-cols-5 items-end pb-2 pt-1.5 max-w-lg mx-auto">
        {{-- 1. Home --}}
        <a href="{{ $homeUrl }}"
           @if ($isHome) aria-current="page" @endif
           class="group relative flex flex-col items-center justify-end min-h-[44px] py-0.5 text-[11px] {{ $isHome ? 'font-bold text-[#1A2F65]' : 'font-medium text-slate-500 hover:text-[#1A2F65]' }} focus:outline-none focus-visible:ring-2 focus-visible:ring-[#3F6AAE] rounded-lg transition-colors">
            <span class="h-0.5 w-5 rounded-full mb-1 {{ $isHome ? 'bg-[#1A2F65]' : 'bg-transparent' }}" aria-hidden="true"></span>
            <svg class="h-5 w-5 {{ $isHome ? 'text-[#1A2F65]' : 'text-slate-500 group-hover:text-[#1A2F65]' }} transition-colors"
                 stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="{{ $isHome ? '2.25' : '1.9' }}" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            <span class="mt-1 leading-none">Home</span>
        </a>

        {{-- 2. Track --}}
        <a href="{{ $trackUrl }}"
           @if ($isTrack) aria-current="page" @endif
           class="group relative flex flex-col items-center justify-end min-h-[44px] py-0.5 text-[11px] {{ $isTrack ? 'font-bold text-[#1A2F65]' : 'font-medium text-slate-500 hover:text-[#1A2F65]' }} focus:outline-none focus-visible:ring-2 focus-visible:ring-[#3F6AAE] rounded-lg transition-colors">
            <span class="h-0.5 w-5 rounded-full mb-1 {{ $isTrack ? 'bg-[#1A2F65]' : 'bg-transparent' }}" aria-hidden="true"></span>
            <svg class="h-5 w-5 {{ $isTrack ? 'text-[#1A2F65]' : 'text-slate-500 group-hover:text-[#1A2F65]' }} transition-colors"
                 stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="{{ $isTrack ? '2.25' : '1.9' }}" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <span class="mt-1 leading-none">Track</span>
        </a>

        {{-- 3. Center Raised + Report Action --}}
        <a href="{{ $reportUrl }}"
           aria-label="Report a concern"
           class="group flex flex-col items-center justify-end py-0.5 text-[11px] font-bold text-[#1A2F65] hover:text-[#3F6AAE] focus:outline-none">
            <span class="-mt-6 w-14 h-14 rounded-full bg-[#1A2F65] text-white border-4 border-white ring-2 ring-[#EAA635] shadow-lg flex items-center justify-center group-hover:bg-[#3F6AAE] group-active:scale-95 group-focus-visible:ring-offset-2 transition duration-150">
                <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                </svg>
            </span>
            <span class="mt-1 leading-none">Report</span>
        </a>

        {{-- 4. FAQ --}}
        <a href="{{ $faqUrl }}"
           class="group relative flex flex-col items-center justify-end min-h-[44px] py-0.5 text-[11px] font-medium text-slate-500 hover:text-[#1A2F65] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#3F6AAE] rounded-lg transition-colors">
            <span class="h-0.5 w-5 rounded-full mb-1 bg-transparent" aria-hidden="true"></span>
            <svg class="h-5 w-5 text-slate-500 group-hover:text-[#1A2F65] transition-colors"
                 stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="mt-1 leading-none">FAQ</span>
        </a>

        {{-- 5. Account --}}
        <a href="{{ $accountUrl }}"
           class="group relative flex flex-col items-center justify-end min-h-[44px] py-0.5 text-[11px] font-medium text-slate-500 hover:text-[#1A2F65] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#3F6AAE] rounded-lg transition-colors">
            <span class="h-0.5 w-5 rounded-full mb-1 bg-transparent" aria-hidden="true"></span>
            <svg class="h-5 w-5 text-slate-500 group-hover:text-[#1A2F65] transition-colors"
                 stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                @auth
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                @else
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                @endauth
            </svg>
            <span class="mt-1 leading-none">{{ $accountLabel }}</span>
        </a>
    </div>
</nav>
