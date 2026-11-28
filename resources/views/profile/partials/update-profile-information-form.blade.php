@php
    $hasPhoneOtpStep = session('status') === 'phone-otp-sent'
        || $errors->has('otp_code')
        || session()->has('pending_phone_verification');
    $openPhoneModalInitially = $hasPhoneOtpStep || $errors->has('new_contact_number');
    $pendingPhoneNumber = session('pending_phone_verification.number');
@endphp

<section x-data="{ phoneVerifyOpen: @js($openPhoneModalInitially) }"
         @keydown.escape.window="phoneVerifyOpen = false">
    <header>
        <h2 class="text-lg font-semibold text-etugon-navy">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __("Update your profile photo and Purok / Sitio details, or verify a new mobile number via SMS.") }}
        </p>
    </header>

    @if (session('status') === 'phone-updated')
        <div role="status" class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 flex items-center gap-2.5">
            <svg class="h-5 w-5 text-emerald-600 shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ __('Your mobile number has been verified via SMS and updated.') }}</span>
        </div>
    @endif

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <!-- Profile Photo Uploader -->
        <div x-data="{
                previewUrl: @js($user->avatar_url),
                removeAvatar: false,
                handleFileChange(event) {
                    const file = event.target.files[0];
                    if (!file) {
                        return;
                    }
                    this.removeAvatar = false;
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        this.previewUrl = e.target.result;
                    };
                    reader.readAsDataURL(file);
                },
                clearPhoto() {
                    this.previewUrl = null;
                    this.removeAvatar = true;
                    if (this.$refs.avatarInput) {
                        this.$refs.avatarInput.value = '';
                    }
                }
            }"
            class="p-4 rounded-xl border border-gray-200 bg-slate-50/70 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <div class="shrink-0">
                    <template x-if="previewUrl">
                        <img :src="previewUrl"
                             alt="{{ $user->name }}"
                             class="w-16 h-16 rounded-full object-cover ring-2 ring-[#3F6AAE]/30 shadow-sm bg-white">
                    </template>
                    <template x-if="!previewUrl">
                        <span class="w-16 h-16 rounded-full bg-[#EAA635] text-[#1A2F65] font-bold text-xl inline-flex items-center justify-center ring-2 ring-white shadow-sm select-none">
                            {{ $user->initials() }}
                        </span>
                    </template>
                </div>

                <div class="flex-1 min-w-0 space-y-2">
                    <div class="text-sm font-medium text-gray-800">{{ __('Profile Photo') }}</div>
                    <div class="flex flex-wrap items-center gap-2">
                        <label for="avatar"
                               class="cursor-pointer inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#1A2F65] hover:bg-[#3F6AAE] text-white text-xs font-semibold shadow-sm transition">
                            <svg class="h-4 w-4" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span x-text="previewUrl ? 'Change Photo' : 'Upload Photo'">Upload Photo</span>
                        </label>

                        <button type="button"
                                x-show="previewUrl"
                                @if (! $user->avatar_url) style="display: none;" @endif
                                @click="clearPhoto()"
                                class="inline-flex items-center px-3.5 py-2 rounded-lg border border-[#991834]/30 bg-white text-[#991834] hover:bg-red-50 text-xs font-semibold transition">
                            Remove Photo
                        </button>
                    </div>

                    <input id="avatar"
                           name="avatar"
                           type="file"
                           x-ref="avatarInput"
                           accept="image/jpeg,image/png,image/webp"
                           @change="handleFileChange($event)"
                           class="sr-only">
                    <input type="hidden" name="remove_avatar" :value="removeAvatar ? '1' : '0'">

                    <p class="text-xs text-gray-500">
                        JPG, JPEG, PNG, or WEBP up to 2MB. Click <strong>Save</strong> to apply photo changes.
                    </p>
                </div>
            </div>
            <x-input-error class="mt-2" :messages="$errors->get('avatar')" />
        </div>

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full bg-slate-100 text-slate-600 cursor-not-allowed" :value="$user->name" readonly disabled autocomplete="name" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full bg-slate-100 text-slate-600 cursor-not-allowed" :value="$user->email" readonly disabled autocomplete="username" />
            <p class="mt-2 text-xs text-gray-500">
                {{ __('Verified name and email are locked and cannot be changed.') }}
            </p>

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-gray-800">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-etugon-blue hover:text-etugon-navy rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-etugon-blue">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
            <div class="lg:col-span-7">
                <x-input-label for="current_contact_number" :value="__('Contact Number')" />
                <div class="mt-1 flex flex-col sm:flex-row sm:items-center gap-2">
                    <x-text-input id="current_contact_number"
                                  type="text"
                                  class="block w-full flex-1 min-w-0 bg-slate-100 text-slate-600 cursor-not-allowed"
                                  :value="$user->contact_number ?? ''"
                                  placeholder="No mobile number verified yet"
                                  readonly
                                  disabled
                                  autocomplete="tel" />
                    <button type="button"
                            @click="phoneVerifyOpen = true"
                            class="shrink-0 inline-flex items-center justify-center gap-1.5 min-h-[42px] px-3.5 py-2 rounded-lg border border-etugon-navy/25 bg-white text-etugon-navy hover:bg-[#1A2F65] hover:text-white text-xs font-semibold shadow-sm transition focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-etugon-blue">
                        <svg class="h-4 w-4 shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                        <span>Change / Verify Number</span>
                    </button>
                </div>
                <p class="mt-1.5 text-xs text-gray-500">
                    Verified mobile number is locked. Use Change Number to verify a new number via SMS.
                </p>
            </div>

            <div class="lg:col-span-5">
                <x-input-label for="purok" :value="__('Purok / Sitio')" />
                <x-text-input id="purok" name="purok" type="text" list="profile-purok-options" class="mt-1 block w-full" :value="old('purok', $user->purok)" placeholder="e.g. Purok 1" />
                <datalist id="profile-purok-options">
                    <option value="Purok 1">
                    <option value="Purok 2 - Proper">
                    <option value="Purok 3 - Riverside">
                    <option value="Purok 4">
                    <option value="Purok 5">
                    <option value="Purok 6">
                    <option value="Purok 7">
                </datalist>
                <x-input-error class="mt-2" :messages="$errors->get('purok')" />
            </div>
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-emerald-700 font-medium"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>

    <!-- SMS Mobile Verification Modal (Sibling outside PATCH /profile form — never nested) -->
    <div x-show="phoneVerifyOpen"
         @if (! $openPhoneModalInitially) style="display: none;" @endif
         x-transition.opacity
         role="dialog"
         aria-modal="true"
         aria-labelledby="phone-verify-modal-title"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-slate-950/60 backdrop-blur-sm">
        <div @click.away="phoneVerifyOpen = false"
             class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-200 border-t-4 border-t-[#EAA635] overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-start justify-between gap-3 bg-slate-50/80">
                <div>
                    <h3 id="phone-verify-modal-title" class="text-base font-bold text-[#1A2F65]">
                        Verify New Mobile Number
                    </h3>
                    <p class="mt-0.5 text-xs text-gray-600">
                        Confirm ownership of your Philippine mobile number via a 6-digit SMS code.
                    </p>
                </div>
                <button type="button"
                        @click="phoneVerifyOpen = false"
                        aria-label="Close mobile verification modal"
                        class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-slate-200/60 transition">
                    <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-5 space-y-5">
                <!-- Step A: Request 6-digit SMS OTP -->
                <form method="POST" action="{{ route('profile.phone.send-otp') }}" class="space-y-3">
                    @csrf
                    <x-contact-number-field name="new_contact_number"
                                            :label="__('New Contact Number')"
                                            :value="old('new_contact_number', $pendingPhoneNumber ?? '')"
                                            :required="true"
                                            :showRequiredIndicator="true"
                                            :errors="$errors->get('new_contact_number')" />

                    <div class="flex items-center justify-end gap-2 pt-1">
                        <button type="button"
                                @click="phoneVerifyOpen = false"
                                class="min-h-[40px] px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-gray-700 hover:bg-slate-50 text-xs font-semibold transition">
                            Cancel
                        </button>
                        <button type="submit"
                                class="min-h-[40px] inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-[#1A2F65] hover:bg-[#3F6AAE] text-white text-xs font-semibold shadow-sm transition focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#3F6AAE]">
                            Send SMS Code
                        </button>
                    </div>
                </form>

                <!-- Step B: Enter & Verify 6-digit OTP -->
                @if ($hasPhoneOtpStep)
                    <div class="pt-4 border-t border-slate-200 space-y-3">
                        @if (session('status') === 'phone-otp-sent')
                            <div role="status" class="rounded-lg border border-blue-200 bg-blue-50/80 px-3.5 py-2.5 text-xs text-[#1A2F65] font-medium">
                                A 6-digit SMS code was sent{{ $pendingPhoneNumber ? ' to ' . $pendingPhoneNumber : '' }}. Enter it below within 10 minutes.
                            </div>
                        @endif

                        <form method="POST" action="{{ route('profile.phone.verify-otp') }}" class="space-y-3">
                            @csrf
                            <div>
                                <x-input-label for="otp_code" :value="__('6-Digit SMS Code')" />
                                <x-text-input id="otp_code"
                                              name="otp_code"
                                              type="text"
                                              inputmode="numeric"
                                              pattern="[0-9]{6}"
                                              maxlength="6"
                                              autocomplete="one-time-code"
                                              placeholder="000000"
                                              required
                                              class="mt-1 block w-full font-mono tracking-widest text-center text-base" />
                                <x-input-error :messages="$errors->get('otp_code')" class="mt-2" />
                            </div>

                            <button type="submit"
                                    class="w-full min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-[#1A2F65] hover:bg-[#3F6AAE] text-white text-sm font-semibold shadow-sm transition focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#3F6AAE]">
                                Verify &amp; Update Number
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
