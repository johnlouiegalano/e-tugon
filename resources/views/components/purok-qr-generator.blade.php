@props([
    'defaultPurok' => 'Purok Masagana',
])

@php
    $componentUid = 'purok-qr-' . uniqid();
    $presetPuroks = [
        'Purok Kinhason 3',
        'Purok Masagana',
        'Phase 8, Martinez Subd.',
        'Purok 1',
        'Purok 2 - Proper',
        'Purok 3 - Riverside',
    ];
    $portalBaseUrls = [
        'register' => route('register'),
        'submit' => route('resident.dashboard'),
        'track' => route('requests.track'),
    ];
@endphp

<section x-data="{
            portal: 'register',
            purok: @js($defaultPurok),
            copied: false,
            qrError: false,
            baseUrls: @js($portalBaseUrls),
            presets: @js($presetPuroks),
            get trimmedPurok() {
                return String(this.purok || '').trim().slice(0, 100);
            },
            get targetUrl() {
                if (this.portal === 'track') {
                    return this.baseUrls.track;
                }
                const base = this.portal === 'submit' ? this.baseUrls.submit : this.baseUrls.register;
                if (this.trimmedPurok === '') {
                    return base;
                }
                const params = new URLSearchParams({ purok: this.trimmedPurok });
                return `${base}?${params.toString()}`;
            },
            get portalActionHeading() {
                if (this.portal === 'submit') {
                    return 'Submit a Community Service Request';
                }
                if (this.portal === 'track') {
                    return 'Track Barangay Service Request Status';
                }
                return 'Resident Verification & Account Registration';
            },
            get portalBadgeLabel() {
                if (this.portal === 'submit') {
                    return 'Resident Portal • Service Request';
                }
                if (this.portal === 'track') {
                    return 'Public Portal • Ticket Tracker';
                }
                return 'Resident Onboarding • Registration';
            },
            get posterPurokHeading() {
                return this.trimmedPurok !== '' ? this.trimmedPurok : 'Barangay Dahican (All Puroks)';
            },
            async updateQr() {
                const canvas = this.$refs.qrCanvas;
                if (!canvas || typeof window.renderEtugonQr !== 'function') {
                    return;
                }
                try {
                    this.qrError = false;
                    await window.renderEtugonQr(canvas, this.targetUrl, {
                        width: 248,
                        margin: 2,
                    });
                } catch (e) {
                    this.qrError = true;
                }
            },
            downloadPng() {
                const canvas = this.$refs.qrCanvas;
                if (!canvas) {
                    return;
                }
                const slugSource = (this.trimmedPurok || 'barangay-dahican')
                    .toLowerCase()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-+|-+$/g, '');
                const link = document.createElement('a');
                link.download = `etugon-qr-${slugSource || 'dahican'}-${this.portal}.png`;
                link.href = canvas.toDataURL('image/png');
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            },
            printPoster() {
                document.body.classList.add('etugon-qr-print-active');
                const cleanup = () => {
                    document.body.classList.remove('etugon-qr-print-active');
                    window.removeEventListener('afterprint', cleanup);
                };
                window.addEventListener('afterprint', cleanup);
                window.print();
            },
            async copyLink() {
                if (!navigator.clipboard) {
                    return;
                }
                await navigator.clipboard.writeText(this.targetUrl);
                this.copied = true;
                setTimeout(() => { this.copied = false; }, 2000);
            },
            init() {
                this.$nextTick(() => this.updateQr());
                this.$watch('portal', () => this.updateQr());
                this.$watch('purok', () => this.updateQr());
            }
         }"
         @beforeprint.window="if ($el.offsetParent !== null) document.body.classList.add('etugon-qr-print-active')"
         @afterprint.window="document.body.classList.remove('etugon-qr-print-active')"
         {{ $attributes->merge(['class' => 'grid grid-cols-1 xl:grid-cols-12 gap-6 items-start']) }}>

    <!-- Left Column: QR Poster Configuration Workbench -->
    <div class="etugon-qr-no-print xl:col-span-5 bg-white shadow-sm rounded-xl border border-gray-200 p-5 sm:p-6 space-y-5">
        <div class="pb-4 border-b border-gray-100">
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-etugon-gold/25 text-etugon-navy">
                Offline Civic QR Studio
            </div>
            <h2 class="mt-2 text-lg font-semibold text-etugon-navy">Printable Purok QR Code Generator</h2>
            <p class="mt-1 text-xs text-gray-600 leading-relaxed">
                Generate offline-ready QR posters for Barangay Dahican waiting sheds, Purok kiosks, and bulletin boards to pre-fill resident location details automatically.
            </p>
        </div>

        <!-- Target Portal Selector -->
        <div>
            <label for="{{ $componentUid }}-portal" class="block text-sm font-medium text-gray-700 mb-1.5">
                Target Portal
            </label>
            <select id="{{ $componentUid }}-portal"
                    x-model="portal"
                    class="w-full rounded-lg border-gray-300 shadow-sm text-sm text-gray-900 focus:border-etugon-blue focus:ring-etugon-blue">
                <option value="register">Resident Registration (/register?purok=...)</option>
                <option value="submit">Submit Request Form (/resident/dashboard?purok=...)</option>
                <option value="track">Public Request Tracker (/track)</option>
            </select>
            <p class="mt-1.5 text-xs text-gray-500" x-show="portal !== 'track'">
                Scanning pre-fills the selected Purok / Sitio directly into the form.
            </p>
            <p class="mt-1.5 text-xs text-gray-500" x-show="portal === 'track'" style="display: none;">
                Opens the public reference number lookup page; Purok name still labels the printed poster.
            </p>
        </div>

        <!-- Purok / Sitio Name Input + Quick Preset Chips -->
        <div class="space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <label for="{{ $componentUid }}-purok" class="block text-sm font-medium text-gray-700">
                    Purok / Sitio Name
                </label>
                <span class="text-[11px] font-mono text-gray-400" x-text="trimmedPurok.length + '/100'"></span>
            </div>
            <input id="{{ $componentUid }}-purok"
                   type="text"
                   x-model="purok"
                   maxlength="100"
                   placeholder="e.g. Purok Kinhason 3, Purok Masagana"
                   class="w-full rounded-lg border-gray-300 shadow-sm text-sm text-gray-900 focus:border-etugon-blue focus:ring-etugon-blue">

            <div>
                <div class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 mb-1.5">
                    Quick Barangay Dahican Presets
                </div>
                <div class="flex flex-wrap gap-1.5" role="group" aria-label="Purok and Sitio presets">
                    @foreach ($presetPuroks as $preset)
                        <button type="button"
                                @click="purok = @js($preset)"
                                :class="trimmedPurok === @js($preset)
                                    ? 'bg-etugon-navy text-white border-etugon-navy shadow-sm'
                                    : 'bg-slate-50 text-gray-700 border-gray-200 hover:border-etugon-blue hover:text-etugon-navy'"
                                class="px-2.5 py-1 rounded-md border text-xs font-medium transition">
                            {{ $preset }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Encoded Destination URL Readout -->
        <div class="rounded-lg bg-slate-50 border border-slate-200 p-3 space-y-1.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Encoded QR Destination</span>
                <button type="button"
                        @click="copyLink()"
                        class="text-xs font-semibold text-etugon-blue hover:text-etugon-navy transition">
                    <span x-text="copied ? 'Copied!' : 'Copy URL'">Copy URL</span>
                </button>
            </div>
            <div class="font-mono text-xs text-etugon-navy break-all select-all" x-text="targetUrl"></div>
        </div>

        <!-- Action Buttons: Download QR PNG & Print Poster -->
        <div class="pt-1 grid grid-cols-1 sm:grid-cols-2 gap-3">
            <button type="button"
                    @click="downloadPng()"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-etugon-navy/25 bg-white text-etugon-navy text-sm font-semibold hover:bg-etugon-navy/5 focus:outline-none focus:ring-2 focus:ring-etugon-blue transition">
                <svg class="h-4 w-4 shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4" />
                </svg>
                <span>Download QR PNG</span>
            </button>

            <button type="button"
                    @click="printPoster()"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-etugon-navy text-white text-sm font-semibold hover:bg-etugon-blue shadow-sm focus:outline-none focus:ring-2 focus:ring-etugon-blue transition">
                <svg class="h-4 w-4 shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Print Poster</span>
            </button>
        </div>
    </div>

    <!-- Right Column: Live Printable e-Tugon • Barangay Dahican Civic Poster -->
    <div class="xl:col-span-7 flex flex-col items-center">
        <div class="etugon-qr-poster-sheet w-full max-w-xl bg-white rounded-xl border-2 border-etugon-navy shadow-md overflow-hidden">
            <!-- Civic Header Band -->
            <div class="bg-etugon-navy text-white px-6 py-5 border-b-4 border-etugon-gold flex items-center justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="bg-white p-1.5 rounded-lg shadow-sm shrink-0">
                        <img src="{{ asset('images/etugon-icon-no-bg.png') }}"
                             alt="e-Tugon Barangay Dahican Logo"
                             class="h-11 w-11 object-contain">
                    </div>
                    <div class="min-w-0">
                        <div class="text-[11px] font-semibold uppercase tracking-widest text-etugon-gold">
                            City of Mati • Davao Oriental
                        </div>
                        <div class="text-lg sm:text-xl font-bold tracking-tight text-white leading-tight">
                            e-Tugon • Barangay Dahican
                        </div>
                        <div class="text-xs text-blue-100">
                            Community Service Request &amp; Response Portal
                        </div>
                    </div>
                </div>
            </div>

            <!-- Poster Body -->
            <div class="px-6 py-7 sm:px-10 sm:py-8 text-center space-y-5 bg-white">
                <!-- Portal Type & Purok Callout -->
                <div class="space-y-2">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-etugon-blue/10 text-etugon-navy border border-etugon-blue/25"
                          x-text="portalBadgeLabel">
                        Resident Onboarding • Registration
                    </span>

                    <h3 class="text-2xl sm:text-3xl font-extrabold text-etugon-navy tracking-tight break-words"
                        x-text="posterPurokHeading">
                        {{ $defaultPurok }}
                    </h3>

                    <p class="text-sm font-semibold text-etugon-blue"
                       x-text="portalActionHeading">
                        Resident Verification &amp; Account Registration
                    </p>
                </div>

                <!-- Framed Offline QR Canvas -->
                <div class="inline-flex flex-col items-center justify-center p-4 rounded-xl bg-white border-2 border-etugon-navy/20 shadow-sm relative">
                    <span class="absolute top-2 left-2 w-3 h-3 border-t-2 border-l-2 border-etugon-gold" aria-hidden="true"></span>
                    <span class="absolute top-2 right-2 w-3 h-3 border-t-2 border-r-2 border-etugon-gold" aria-hidden="true"></span>
                    <span class="absolute bottom-2 left-2 w-3 h-3 border-b-2 border-l-2 border-etugon-gold" aria-hidden="true"></span>
                    <span class="absolute bottom-2 right-2 w-3 h-3 border-b-2 border-r-2 border-etugon-gold" aria-hidden="true"></span>

                    <canvas x-ref="qrCanvas"
                            width="248"
                            height="248"
                            aria-label="Scannable Barangay Dahican Purok QR Code"
                            class="w-56 h-56 max-w-full h-auto block"></canvas>

                    <p x-show="qrError"
                       style="display: none;"
                       class="mt-2 text-xs font-medium text-etugon-red">
                        Unable to render QR preview in this browser.
                    </p>
                </div>

                <!-- Scannable Instruction Copy -->
                <div class="max-w-md mx-auto space-y-2">
                    <p class="text-sm sm:text-base font-semibold text-gray-900 leading-snug">
                        Scan with your phone camera to report or track Barangay Dahican concerns
                    </p>
                    <p class="text-xs text-gray-500">
                        No external QR app required — point your smartphone camera at the code above to open the official e-Tugon portal.
                    </p>
                </div>

                <!-- Direct Fallback URL Footer -->
                <div class="pt-4 border-t border-slate-200 flex flex-col items-center gap-1">
                    <span class="text-[10px] font-semibold uppercase tracking-widest text-gray-400">
                        Official Portal Link
                    </span>
                    <span class="font-mono text-xs text-etugon-navy break-all" x-text="targetUrl"></span>
                </div>
            </div>
        </div>
    </div>
</section>
