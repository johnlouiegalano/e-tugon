<section>
    <header>
        <h2 class="text-lg font-semibold text-etugon-navy">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __("Update your account's contact number and Purok / Sitio details.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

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
            <div>
                <x-input-label for="contact_number" :value="__('Contact Number')" />
                <x-text-input id="contact_number" name="contact_number" type="text" class="mt-1 block w-full" :value="old('contact_number', $user->contact_number)" placeholder="e.g. 0917-889-4521" autocomplete="tel" />
                <x-input-error class="mt-2" :messages="$errors->get('contact_number')" />
            </div>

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
                    class="text-sm text-gray-600"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
