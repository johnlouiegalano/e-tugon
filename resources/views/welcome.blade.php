<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>e-Tugon | Barangay Dahican</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gray-50 text-gray-900 min-h-screen flex flex-col">
        {{-- Top Navigation --}}
        <header class="bg-white border-b border-gray-200">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                    <x-application-logo />
                    <span class="hidden sm:inline text-xs font-medium text-gray-500 border-l border-gray-200 pl-2.5">
                        Barangay Dahican
                    </span>
                </a>

                <nav class="flex items-center gap-2 sm:gap-3 text-sm font-medium">
                    <a href="{{ route('requests.track') }}" class="px-3 py-2 text-gray-700 hover:text-indigo-700 rounded-md transition">
                        Track a Request
                    </a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 transition">
                            Go to Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="px-3 py-2 text-gray-700 hover:text-indigo-700 rounded-md transition">
                            Portal Login
                        </a>
                        <a href="{{ route('register') }}" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 transition">
                            Register as Resident
                        </a>
                    @endauth
                </nav>
            </div>
        </header>

        {{-- Main Content --}}
        <main class="flex-1">
            {{-- Hero Section --}}
            <section class="bg-gradient-to-b from-indigo-50 via-white to-gray-50 border-b border-gray-200">
                <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20 text-center">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800 mb-4">
                        Barangay Dahican, City of Mati, Davao Oriental
                    </span>

                    <h1 class="text-3xl sm:text-5xl font-bold tracking-tight text-gray-900 leading-tight">
                        e-Tugon: A Web-Based Barangay Community Service Request and Tracking System
                    </h1>

                    <p class="mt-4 max-w-2xl mx-auto text-base sm:text-lg text-gray-600">
                        Report neighborhood concerns, coordinate Barangay Staff and Tanod dispatch, and monitor every service ticket from submission to resolution.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                        <a href="{{ route('requests.track') }}"
                           class="inline-flex items-center justify-center px-5 py-3 bg-indigo-600 text-white text-sm font-semibold rounded-lg shadow-sm hover:bg-indigo-700 transition">
                            Track a Request
                        </a>

                        @auth
                            <a href="{{ route('dashboard') }}"
                               class="inline-flex items-center justify-center px-5 py-3 bg-white text-indigo-700 border border-indigo-200 text-sm font-semibold rounded-lg shadow-sm hover:bg-indigo-50 transition">
                                Go to Dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                               class="inline-flex items-center justify-center px-5 py-3 bg-white text-gray-800 border border-gray-300 text-sm font-semibold rounded-lg shadow-sm hover:bg-gray-50 transition">
                                Portal Login
                            </a>
                            <a href="{{ route('register') }}"
                               class="inline-flex items-center justify-center px-5 py-3 bg-emerald-600 text-white text-sm font-semibold rounded-lg shadow-sm hover:bg-emerald-700 transition">
                                Register as Resident
                            </a>
                        @endauth
                    </div>
                </div>
            </section>

            {{-- 3-Card Feature Row --}}
            <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                        <div class="w-10 h-10 rounded-lg bg-indigo-100 text-indigo-700 font-bold flex items-center justify-center mb-4">
                            1
                        </div>
                        <h2 class="text-lg font-semibold text-gray-900">
                            1. Submit Service Request (with Offline Draft &amp; Photo Proof)
                        </h2>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            Residents can report streetlights, drainage, waste, road hazards, or safety issues, attach &ldquo;Before&rdquo; photo proof, and save drafts offline when signal is limited.
                        </p>
                    </div>

                    <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                        <div class="w-10 h-10 rounded-lg bg-amber-100 text-amber-700 font-bold flex items-center justify-center mb-4">
                            2
                        </div>
                        <h2 class="text-lg font-semibold text-gray-900">
                            2. Barangay Staff &amp; Tanod Dispatch
                        </h2>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            Barangay desk staff triage incoming concerns, assign priorities, and dispatch Tanod or maintenance crew with field instructions and &ldquo;After&rdquo; resolution proof.
                        </p>
                    </div>

                    <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                        <div class="w-10 h-10 rounded-lg bg-emerald-100 text-emerald-700 font-bold flex items-center justify-center mb-4">
                            3
                        </div>
                        <h2 class="text-lg font-semibold text-gray-900">
                            3. Live Public Tracking (ETG-YYYY-XXXXX)
                        </h2>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            Anyone can look up ticket status anytime using the unique reference code <span class="font-mono text-indigo-700">ETG-YYYY-XXXXX</span>, complete with status logs and photo updates.
                        </p>
                    </div>
                </div>
            </section>
        </main>

        {{-- Footer --}}
        <footer class="bg-white border-t border-gray-200 py-6">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-gray-500">
                <span>e-Tugon &bull; Barangay Dahican, City of Mati, Davao Oriental</span>
                <span>Community Service Request &amp; Tracking System</span>
            </div>
        </footer>
    </body>
</html>
