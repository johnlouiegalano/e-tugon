<section>
    <header>
        <h2 class="text-lg font-semibold text-etugon-navy">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __("Update your profile photo, contact number, and Purok / Sitio details.") }}
        </p>
    </header>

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
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full bg-gray-100 text-gray-500 cursor-not-allowed" :value="$user->name" readonly disabled autocomplete="name" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full bg-gray-100 text-gray-500 cursor-not-allowed" :value="$user->email" readonly disabled autocomplete="username" />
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

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-contact-number-field :value="old('contact_number', $user->contact_number)"
                                    :required="false"
                                    :errors="$errors->get('contact_number')"
                                    inputClass="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" />

            <div>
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
</section>
