@props([
    'label' => 'I have read and agree to the collection and processing of my personal data under the Data Privacy Act of 2012.',
])

<div x-data="{ privacyModalOpen: false }" @keydown.escape.window="privacyModalOpen = false" {{ $attributes }}>
    <div class="rounded-lg border border-slate-200 bg-slate-50/80 p-3.5">
        <label for="privacy_accepted" class="flex items-start gap-2.5 text-xs text-gray-700 cursor-pointer leading-relaxed">
            <input id="privacy_accepted"
                   name="privacy_accepted"
                   type="checkbox"
                   value="1"
                   @checked(old('privacy_accepted'))
                   required
                   class="mt-0.5 rounded border-slate-300 text-etugon-navy shadow-sm focus:ring-etugon-blue" />
            <span>{{ $label }}</span>
        </label>

        <div class="mt-2 pl-6">
            <button type="button"
                    @click="privacyModalOpen = true"
                    class="text-xs font-semibold text-etugon-blue hover:text-etugon-navy underline focus:outline-none">
                Read Data Privacy Notice (RA 10173)
            </button>
        </div>

        <x-input-error :messages="$errors->get('privacy_accepted')" class="mt-2" />
    </div>

    <!-- Data Privacy Notice Modal (RA 10173) -->
    <div x-show="privacyModalOpen"
         style="display: none;"
         @click.self="privacyModalOpen = false"
         role="dialog"
         aria-modal="true"
         aria-labelledby="privacy-modal-title"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-lg w-full overflow-hidden">
            <div class="bg-[#1A2F65] text-white px-6 py-4 flex items-start justify-between gap-4 border-b-4 border-[#EAA635]">
                <div>
                    <h2 id="privacy-modal-title" class="text-base font-bold text-white">
                        Data Privacy Notice (Republic Act No. 10173)
                    </h2>
                    <p class="text-xs text-blue-100 mt-0.5">Barangay Dahican &bull; e-Tugon Community Service Portal</p>
                </div>
                <button type="button"
                        @click="privacyModalOpen = false"
                        class="text-blue-100 hover:text-white hover:bg-white/15 rounded-lg p-1 text-lg leading-none font-semibold transition"
                        aria-label="Close">
                    &times;
                </button>
            </div>

            <div class="p-6 space-y-4">
                <div class="space-y-3 text-xs text-gray-700 leading-relaxed max-h-80 overflow-y-auto pr-1">
                <p>
                    In accordance with the <strong>Data Privacy Act of 2012 (RA 10173)</strong> and its Implementing Rules and Regulations,
                    <strong>Barangay Dahican</strong> collects and processes your personal information solely to verify your residency and provide access to the e-Tugon Community Service Request and Tracking System.
                </p>
                <div>
                    <h3 class="font-semibold text-gray-900">1. Information We Collect</h3>
                    <ul class="list-disc list-inside mt-1 space-y-1">
                        <li>Full Name (First, Middle, and Last Name) for official resident identification.</li>
                        <li>Contact Number and Purok/Sitio for service request coordination and Tanod/Crew dispatch.</li>
                        <li>Email Address for 6-digit One-Time Password (OTP) verification and account notices.</li>
                        <li>Purok Clearance Certificate (image or PDF) for residency verification by Barangay Staff.</li>
                    </ul>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900">2. Verification &amp; Access Control</h3>
                    <p class="mt-1">
                        Your uploaded Purok Clearance and registration details are reviewed strictly by authorized Barangay Dahican Staff and System Administrators. Account activation and all administrative actions are recorded in the system audit trail.
                    </p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900">3. Data Protection &amp; Your Rights</h3>
                    <p class="mt-1">
                        Barangay Dahican implements organizational and technical safeguards to protect your data against unauthorized access or disclosure. Under RA 10173, you have the right to be informed, to access, and to request correction or deletion of your personal information through the Barangay Hall.
                    </p>
                </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <x-secondary-button type="button" @click="privacyModalOpen = false">
                        Close
                    </x-secondary-button>
                    <x-primary-button type="button" @click="document.getElementById('privacy_accepted').checked = true; privacyModalOpen = false;">
                        Accept &amp; Close
                    </x-primary-button>
                </div>
            </div>
        </div>
    </div>
</div>
