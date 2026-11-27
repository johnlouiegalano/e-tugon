<x-guest-layout :maxWidth="'sm:max-w-md lg:max-w-5xl'">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left Info Panel -->
            <div class="lg:col-span-4 rounded-lg bg-etugon-blue/5 border border-etugon-blue/20 p-4 sm:p-5">
                <img src="{{ asset('images/barangay-dahican-hall.jpg') }}"
                     alt="Barangay Dahican Hall, City of Mati"
                     class="h-28 w-full object-cover rounded-xl border border-slate-200 mb-3">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-etugon-navy/10 text-etugon-navy">
                    Barangay Dahican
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
                            <div class="font-semibold text-gray-900">Upload your Purok Clearance Certificate for Barangay Staff approval</div>
                            <p class="text-gray-600 mt-0.5">Attach a clear photo or PDF so Barangay Staff can verify your residency.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="shrink-0 w-5 h-5 rounded-full bg-etugon-navy text-white font-semibold flex items-center justify-center text-[11px]">
                            3
                        </span>
                        <div>
                            <div class="font-semibold text-gray-900">Verify your email with the 6-digit OTP</div>
                            <p class="text-gray-600 mt-0.5">Confirm ownership of your email using the 6-digit code valid for 10 minutes.</p>
                        </div>
                    </li>
                </ol>

                <p class="mt-4 pt-3 border-t border-etugon-blue/20 text-[11px] text-etugon-navy/80">
                    All submitted information is protected under the Data Privacy Act of 2012 (RA 10173).
                </p>
            </div>

            <!-- Right Form Panel -->
            <div class="lg:col-span-8">
                <x-auth-home-header />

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
                        <x-contact-number-field :value="old('contact_number')"
                                                :required="true"
                                                :errors="$errors->get('contact_number')" />

                        <div>
                            @php
                                $prefillPurok = is_string(request()->query('purok'))
                                    ? \Illuminate\Support\Str::limit(trim(request()->query('purok')), 100, '')
                                    : '';
                            @endphp
                            <x-input-label for="purok" :value="__('Purok / Sitio')" />
                            <x-text-input id="purok" class="block mt-1 w-full" type="text" name="purok" list="purok-options" :value="old('purok', $prefillPurok)" required placeholder="e.g. Purok 1, Purok 2 - Proper" />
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
                            <div x-data="{
                                    fileName: '',
                                    fileSize: '',
                                    tooLarge: false,
                                    maxBytes: 2 * 1024 * 1024,
                                    onFile(event) {
                                        const file = event.target.files[0];
                                        if (!file) { this.fileName = ''; this.fileSize = ''; this.tooLarge = false; return; }
                                        this.fileName = file.name;
                                        this.tooLarge = file.size > this.maxBytes;
                                        this.fileSize = file.size >= 1024 * 1024
                                            ? (file.size / (1024 * 1024)).toFixed(2) + ' MB'
                                            : Math.max(1, Math.round(file.size / 1024)) + ' KB';
                                    }
                                }">
                                <input id="purok_clearance"
                                       name="purok_clearance"
                                       type="file"
                                       accept="image/jpeg,image/png,application/pdf"
                                       required
                                       @change="onFile($event)"
                                       class="mt-1 block w-full text-sm text-gray-700 border border-gray-300 rounded-md shadow-sm cursor-pointer file:mr-3 file:py-2 file:px-3 file:rounded-l-md file:border-0 file:text-xs file:font-semibold file:bg-etugon-blue/10 file:text-etugon-navy hover:file:bg-etugon-blue/20" />
                                <p class="mt-1 text-xs text-gray-500">JPEG, PNG, or PDF (max 2MB).</p>
                                <p x-show="fileName" x-cloak
                                   class="mt-1 text-xs font-medium break-all"
                                   :class="tooLarge ? 'text-[#991834]' : 'text-emerald-700'"
                                   aria-live="polite"
                                   x-text="fileName + ' (' + fileSize + ')'"></p>
                                <p x-show="tooLarge" x-cloak class="mt-1 text-xs font-semibold text-[#991834]" role="alert">
                                    File is larger than 2MB. Please choose a smaller file.
                                </p>
                            </div>
                            <x-input-error :messages="$errors->get('purok_clearance')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Row 4: Password & Confirm Password -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="password" :value="__('Password')" />
                            <div class="relative mt-1" x-data="{ show: false, val: '' }">
                                <x-text-input id="password" class="block w-full pr-10"
                                              type="password"
                                              x-bind:type="show ? 'text' : 'password'"
                                              @input="val = $event.target.value"
                                              name="password"
                                              required autocomplete="new-password" />
                                <button type="button" x-show="val.length > 0" x-cloak @click="show = !show"
                                        class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 hover:text-etugon-navy focus:outline-none focus:text-etugon-navy"
                                        :aria-label="show ? 'Hide password' : 'Show password'" :aria-pressed="show.toString()">
                                    <svg x-show="!show" class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg x-show="show" x-cloak class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                    </svg>
                                </button>
                            </div>
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
                            <div class="relative mt-1" x-data="{ show: false, val: '' }">
                                <x-text-input id="password_confirmation" class="block w-full pr-10"
                                              type="password"
                                              x-bind:type="show ? 'text' : 'password'"
                                              @input="val = $event.target.value"
                                              name="password_confirmation"
                                              required autocomplete="new-password" />
                                <button type="button" x-show="val.length > 0" x-cloak @click="show = !show"
                                        class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 hover:text-etugon-navy focus:outline-none focus:text-etugon-navy"
                                        :aria-label="show ? 'Hide password' : 'Show password'" :aria-pressed="show.toString()">
                                    <svg x-show="!show" class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg x-show="show" x-cloak class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                    </svg>
                                </button>
                            </div>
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
