@php
    $registrationData = $registration ?? app(\App\Services\RegistrationControlService::class)->getState();
    $registrationMessage = trim((string) ($registrationData['message'] ?? '')) !== ''
        ? $registrationData['message']
        : \App\Services\RegistrationControlService::DEFAULT_MESSAGE;
    $formattedUpdatedAt = null;

    if (! empty($registrationData['updated_at'])) {
        try {
            $formattedUpdatedAt = \Illuminate\Support\Carbon::parse($registrationData['updated_at'])
                ->timezone(config('app.timezone', 'UTC'))
                ->format('M d, Y h:i A');
        } catch (\Throwable) {
            $formattedUpdatedAt = null;
        }
    }
@endphp

<x-guest-layout :maxWidth="'sm:max-w-lg'">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5 pb-4 border-b border-slate-100">
        <a href="{{ url('/') }}"
           class="inline-flex items-center gap-1 text-xs font-semibold text-etugon-blue hover:text-etugon-navy rounded focus:outline-none focus:ring-2 focus:ring-etugon-blue transition">
            ← Back to Home
        </a>

        <span role="status"
              class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-[#EAA635]/20 text-amber-900 border border-[#EAA635]/45">
            REGISTRATION PAUSED
        </span>
    </div>

    <section aria-labelledby="registration-paused-heading">
        <h1 id="registration-paused-heading" class="text-xl sm:text-2xl font-bold text-[#1A2F65] leading-snug">
            New Resident Registration Temporarily Paused
        </h1>

        <div class="mt-4 p-4 rounded-lg bg-amber-50 border border-[#EAA635]/45 border-l-4 border-l-[#EAA635] text-slate-800 text-sm sm:text-[15px] font-medium leading-relaxed whitespace-pre-line break-words">{{ $registrationMessage }}</div>

        <p class="mt-4 text-xs sm:text-sm text-slate-600 leading-relaxed">
            Already have a verified Barangay Dahican e-Tugon account? Existing residents, Barangay Staff, Tanod / Crew, and Officials can sign in normally at any time.
        </p>

        @if ($formattedUpdatedAt)
            <p class="mt-2 text-xs text-slate-400">
                Status updated {{ $formattedUpdatedAt }}
            </p>
        @endif

        <div class="mt-6 flex flex-col sm:flex-row sm:items-center gap-3">
            <a href="{{ route('login') }}"
               class="w-full sm:w-auto flex-1 inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 rounded-lg bg-[#1A2F65] text-white text-sm font-semibold hover:bg-[#3F6AAE] focus:outline-none focus:ring-2 focus:ring-[#3F6AAE] focus:ring-offset-2 transition">
                Portal Login
            </a>

            <a href="{{ route('requests.track') }}"
               class="w-full sm:w-auto inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 rounded-lg bg-slate-100 text-[#1A2F65] border border-slate-200 text-sm font-semibold hover:bg-slate-200/80 focus:outline-none focus:ring-2 focus:ring-[#3F6AAE] focus:ring-offset-2 transition">
                Track a Request
            </a>
        </div>
    </section>
</x-guest-layout>
