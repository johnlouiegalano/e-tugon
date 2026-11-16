<x-guest-layout :maxWidth="'sm:max-w-md lg:max-w-5xl'">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left Info Panel -->
            <div class="lg:col-span-4 rounded-lg bg-etugon-blue/5 border border-etugon-blue/20 p-4 sm:p-5">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-etugon-navy/10 text-etugon-navy">
                    e-Tugon &bull; Barangay Dahican
                </span>
                <h1 class="mt-2.5 text-base sm:text-lg font-semibold text-etugon-navy">
                    Barangay Dahican Resident Verification
                </h1>
                <p class="mt-1 text-xs text-gray-600 leading-relaxed">
                    Complete all three verification steps to activate your resident account and submit community service requests.
                </p>

                <ol class="mt-4 space-y-3 text-xs text-gray-700">
                    <li class="flex items-start gap-2.5">
                        <span class="shrink-0 w-5 h-5 rounded-full bg-etugon-navy text-white font-semibold flex items-center justify-center text-[11px]">
                            1
                        </span>
                        <div>
                            <div class="font-semibold text-gray-900">Complete your resident details</div>
                            <p class="text-gray-600 mt-0.5">Provide your full name, active contact number, Purok/Sitio, and email address.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="shrink-0 w-5 h-5 rounded-full bg-etugon-navy text-white font-semibold flex items-center justify-center text-[11px]">
                            2
                        </span>
                        <div>
                            <div class="font-semibold text-gray-900">Verify your email with the 6-digit OTP</div>
                            <p class="text-gray-600 mt-0.5">Confirm ownership of your email using the 6-digit code valid for 10 minutes.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="shrink-0 w-5 h-5 rounded-full bg-etugon-navy text-white font-semibold flex items-center justify-center text-[11px]">
                            3
                        </span>
                        <div>
                            <div class="font-semibold text-gray-900">Upload your Purok Clearance Certificate for Barangay Staff approval</div>
                            <p class="text-gray-600 mt-0.5">Attach a clear photo or PDF so Barangay Staff can verify your residency.</p>
                        </div>
                    </li>
                </ol>

                <p class="mt-4 pt-3 border-t border-etugon-blue/20 text-[11px] text-etugon-navy/80">
                    All submitted information is protected under the Data Privacy Act of 2012 (RA 10173).
                </p>
            </div>

            <!-- Right Form Panel -->
            <div class="lg:col-span-8">
                <div class="mb-4">
                    <h2 class="text-lg font-semibold text-etugon-navy">Resident Registration</h2>
                    <p class="mt-0.5 text-xs text-gray-600">
                        Fill out the form below to create your e-Tugon Barangay Dahican account.
                    </p>
                </div>

                <form id="register-form" method="POST" action="{{ route('register') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <!-- Row 1: First Name, Middle Name, Last Name -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <x-input-label for="first_name" :value="__('First Name')" />
                            <x-text-input id="first_name" class="block mt-1 w-full" type="text" name="first_name" :value="old('first_name')" required autofocus autocomplete="given-name" />
                            <x-input-error :messages="$errors->get('first_name')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="middle_name" :value="__('Middle Name (Optional)')" />
                            <x-text-input id="middle_name" class="block mt-1 w-full" type="text" name="middle_name" :value="old('middle_name')" autocomplete="additional-name" />
                            <x-input-error :messages="$errors->get('middle_name')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="last_name" :value="__('Last Name')" />
                            <x-text-input id="last_name" class="block mt-1 w-full" type="text" name="last_name" :value="old('last_name')" required autocomplete="family-name" />
                            <x-input-error :messages="$errors->get('last_name')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Row 2: Contact Number & Purok -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="contact_number" :value="__('Contact Number')" />
                            <x-text-input id="contact_number" class="block mt-1 w-full" type="text" name="contact_number" :value="old('contact_number')" required placeholder="e.g. 0917-889-4521" autocomplete="tel" />
                            <x-input-error :messages="$errors->get('contact_number')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="purok" :value="__('Purok / Sitio')" />
                            <x-text-input id="purok" class="block mt-1 w-full" type="text" name="purok" list="purok-options" :value="old('purok')" required placeholder="e.g. Purok 1, Purok 2 - Proper" />
                            <datalist id="purok-options">
                                <option value="Purok 1">
                                <option value="Purok 2 - Proper">
                                <option value="Purok 3 - Riverside">
                                <option value="Purok 4">
                                <option value="Purok 5">
                                <option value="Purok 6">
                                <option value="Purok 7">
                            </datalist>
                            <x-input-error :messages="$errors->get('purok')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Row 3: Email & Purok Clearance -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="email" :value="__('Email')" />
                            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="purok_clearance" :value="__('Purok Clearance Certificate')" />
                            <input id="purok_clearance"
                                   name="purok_clearance"
                                   type="file"
                                   accept="image/jpeg,image/png,application/pdf"
                                   required
                                   class="mt-1 block w-full text-sm text-gray-700 border border-gray-300 rounded-md shadow-sm cursor-pointer file:mr-3 file:py-2 file:px-3 file:rounded-l-md file:border-0 file:text-xs file:font-semibold file:bg-etugon-blue/10 file:text-etugon-navy hover:file:bg-etugon-blue/20" />
                            <p class="mt-1 text-xs text-gray-500">JPEG, PNG, or PDF (max 2MB).</p>
                            <x-input-error :messages="$errors->get('purok_clearance')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Row 4: Password & Confirm Password -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="password" :value="__('Password')" />
                            <x-text-input id="password" class="block mt-1 w-full"
                                          type="password"
                                          name="password"
                                          required autocomplete="new-password" />
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
                            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                                          type="password"
                                          name="password_confirmation" required autocomplete="new-password" />
                            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                            <p id="password-mismatch-warning" class="hidden mt-2 text-sm text-red-600">
                                Passwords do not match.
                            </p>
                        </div>
                    </div>

                    <!-- Row 5: RA 10173 Data Privacy Consent & Submit -->
                    <x-privacy-consent label="I have read and agree to the collection and processing of my personal data for Barangay Dahican resident verification under the Data Privacy Act of 2012." />

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-1">
                        <a class="underline text-sm text-etugon-blue hover:text-etugon-navy rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-etugon-blue text-center sm:text-left" href="{{ route('login') }}">
                            {{ __('Already registered?') }}
                        </a>

                        <x-primary-button class="justify-center sm:ms-2">
                            {{ __('Register') }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>

    <script>
        (function () {
            const form = document.getElementById('register-form');
            const passwordInput = document.getElementById('password');
            const confirmInput = document.getElementById('password_confirmation');
            const warning = document.getElementById('password-mismatch-warning');

            if (!form || !passwordInput || !confirmInput || !warning) return;

            const validatePasswordMatch = () => {
                const hasConfirm = confirmInput.value.length > 0;
                const mismatch = hasConfirm && passwordInput.value !== confirmInput.value;
                warning.classList.toggle('hidden', !mismatch);
                return passwordInput.value === confirmInput.value;
            };

            confirmInput.addEventListener('input', validatePasswordMatch);
            passwordInput.addEventListener('input', () => {
                if (confirmInput.value.length > 0) {
                    validatePasswordMatch();
                }
            });

            form.addEventListener('submit', (event) => {
                if (passwordInput.value !== confirmInput.value) {
                    event.preventDefault();
                    warning.classList.remove('hidden');
                    confirmInput.focus();
                }
            });
        })();
    </script>
</x-guest-layout>
