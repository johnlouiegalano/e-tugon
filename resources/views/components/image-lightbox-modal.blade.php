<div x-show="lightboxImage !== null"
     x-cloak
     x-transition.opacity
     @keydown.escape.window="lightboxImage = null"
     @click.self="lightboxImage = null"
     role="dialog"
     aria-modal="true"
     :aria-label="lightboxImage?.label || 'Image Preview'"
     class="fixed inset-0 z-[60] flex items-center justify-center p-4 sm:p-6 bg-slate-950/80 backdrop-blur-sm">
    <div class="relative w-full max-w-4xl bg-slate-900 border border-white/10 rounded-2xl shadow-2xl overflow-hidden flex flex-col">
        <!-- Header -->
        <div class="px-5 py-3.5 bg-[#1A2F65] text-white flex items-center justify-between gap-4 border-b border-white/10 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <svg class="h-4 w-4 text-blue-200 shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <h3 class="text-sm sm:text-base font-semibold text-white truncate"
                    x-text="lightboxImage?.label || 'Photo Preview'"></h3>
            </div>
            <button type="button"
                    @click="lightboxImage = null"
                    aria-label="Close image preview"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-blue-100 hover:text-white hover:bg-white/15 text-xl leading-none font-semibold transition shrink-0 cursor-pointer">
                &times;
            </button>
        </div>

        <!-- Centered Image / Document Preview -->
        <div class="p-3 sm:p-5 flex items-center justify-center bg-slate-950/60"
             @click.self="lightboxImage = null">
            <template x-if="lightboxImage && (lightboxImage.isPdf || /\.pdf($|\?)/i.test(lightboxImage.url))">
                <iframe :src="lightboxImage.url"
                        sandbox=""
                        :title="lightboxImage.label || 'Document Preview'"
                        class="w-full h-[78vh] rounded-xl bg-white border border-white/10"></iframe>
            </template>
            <template x-if="lightboxImage && !(lightboxImage.isPdf || /\.pdf($|\?)/i.test(lightboxImage.url))">
                <img :src="lightboxImage.url"
                     :alt="lightboxImage.label || 'Photo preview'"
                     class="max-h-[80vh] max-w-full rounded-xl object-contain shadow-lg">
            </template>
        </div>
    </div>
</div>
