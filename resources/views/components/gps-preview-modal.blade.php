<div x-data="{
        isOpen: false,
        ref: '',
        title: '',
        location: '',
        lat: null,
        lng: null,
        mapOffline: false,
        copiedCoords: false,
        mapInstance: null,
        markerInstance: null,
        get coordsLabel() {
            if (this.lat === null || this.lng === null) return '';
            return Number(this.lat).toFixed(6) + ', ' + Number(this.lng).toFixed(6);
        },
        get osmHref() {
            if (this.lat === null || this.lng === null) return '#';
            const latF = Number(this.lat).toFixed(6);
            const lngF = Number(this.lng).toFixed(6);
            return `https://www.openstreetmap.org/?mlat=${latF}&mlon=${lngF}#map=17/${latF}/${lngF}`;
        },
        open(detail) {
            if (!detail || detail.lat === undefined || detail.lng === undefined) return;
            this.ref = detail.ref || '';
            this.title = detail.title || '';
            this.location = detail.location || 'Barangay Dahican, City of Mati';
            this.lat = Number(detail.lat);
            this.lng = Number(detail.lng);
            this.copiedCoords = false;
            this.mapOffline = false;
            this.isOpen = true;
            this.$nextTick(() => this.renderMap());
        },
        close() {
            this.isOpen = false;
        },
        async copyCoordinates() {
            if (!this.coordsLabel) return;
            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(this.coordsLabel);
                    this.copiedCoords = true;
                    setTimeout(() => { this.copiedCoords = false; }, 1800);
                }
            } catch (e) {
                this.copiedCoords = false;
            }
        },
        renderMap() {
            const loader = window.etugonLeaflet?.load;
            if (!loader) {
                this.mapOffline = true;
                return;
            }
            loader()
                .then((L) => {
                    this.mapOffline = false;
                    const container = this.$refs.previewMap;
                    if (!container) return;

                    const coords = [this.lat, this.lng];
                    if (!this.mapInstance) {
                        this.mapInstance = L.map(container).setView(coords, 17);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            maxZoom: 19,
                            attribution: '&copy; OpenStreetMap contributors',
                        }).addTo(this.mapInstance);
                        this.markerInstance = L.marker(coords).addTo(this.mapInstance);
                    } else {
                        this.mapInstance.setView(coords, 17);
                        this.markerInstance.setLatLng(coords);
                    }

                    const popupLabel = [this.ref, this.location].filter(Boolean).join(' • ');
                    if (popupLabel) {
                        const el = document.createElement('div');
                        el.textContent = popupLabel;
                        this.markerInstance.bindPopup(el).openPopup();
                    }

                    setTimeout(() => {
                        this.mapInstance?.invalidateSize();
                    }, 120);
                })
                .catch(() => {
                    this.mapOffline = true;
                });
        }
    }"
     @open-gps-preview.window="open($event.detail)"
     @keydown.escape.window="if (isOpen) close()"
     x-show="isOpen"
     x-cloak
     x-transition.opacity
     @click.self="close()"
     role="dialog"
     aria-modal="true"
     aria-label="Barangay Dahican GPS Pin Preview"
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
    <div class="bg-white w-full max-w-xl rounded-2xl shadow-2xl overflow-hidden flex flex-col">
        <div class="bg-[#1A2F65] text-white px-5 py-4 flex items-start justify-between gap-4">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span x-show="ref" class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-white/15 text-blue-100" x-text="ref"></span>
                    <span class="text-xs text-blue-200">Barangay Dahican GPS Pin</span>
                </div>
                <h3 class="mt-1 text-base font-bold text-white leading-snug break-words" x-text="title || 'Pinned Field Location'"></h3>
            </div>
            <button type="button"
                    @click="close()"
                    aria-label="Close GPS map preview"
                    class="p-1.5 rounded-lg text-blue-100 hover:text-white hover:bg-white/15 transition shrink-0">
                <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-xs">
                <div class="min-w-0">
                    <div class="font-semibold text-[#1A2F65] break-words" x-text="location"></div>
                    <div class="font-mono text-gray-600 mt-0.5" x-text="'Coordinates: ' + coordsLabel"></div>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button type="button"
                            @click="copyCoordinates()"
                            class="px-2.5 py-1 rounded-md border border-gray-300 bg-white text-gray-700 hover:bg-slate-100 font-semibold transition"
                            x-text="copiedCoords ? 'Copied!' : 'Copy GPS'">
                        Copy GPS
                    </button>
                    <a :href="osmHref"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-[#1A2F65] text-white hover:bg-[#3F6AAE] font-semibold transition">
                        OpenStreetMap &nearr;
                    </a>
                </div>
            </div>

            <div x-show="!mapOffline"
                 x-ref="previewMap"
                 class="h-64 sm:h-72 w-full rounded-xl border border-gray-200 bg-slate-100 z-0"></div>

            <div x-show="mapOffline"
                 style="display: none;"
                 class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-xs text-amber-900 space-y-1.5">
                <div class="font-semibold text-amber-950">Interactive map tiles unavailable offline</div>
                <p>Exact GPS coordinates (<span class="font-mono font-semibold" x-text="coordsLabel"></span>) are recorded for Barangay Dahican field dispatch. Reconnect to view map tiles or open directly in OpenStreetMap.</p>
            </div>
        </div>
    </div>
</div>
