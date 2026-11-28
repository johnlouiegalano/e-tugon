@php
    $currentUser = $user ?? auth()->user();
    $adminEmail = trim((string) config('app.admin_email'));
    $isSystemAdmin = $isSystemAdmin ?? (
        $currentUser !== null
        && (
            $currentUser->role?->role_name === 'Administrator'
            || ($adminEmail !== '' && strcasecmp((string) $currentUser->email, $adminEmail) === 0)
        )
    );
@endphp

<section class="space-y-6">
    @if ($isSystemAdmin)
        <header>
            <h2 class="text-lg font-semibold text-[#1A2F65]">
                {{ __('Protected Account') }}
            </h2>
            <p class="mt-1 text-sm text-gray-600">
                {{ __('Protected Account: The single System Administrator account cannot be deleted.') }}
            </p>
        </header>

        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            {{ __('Protected Account: The single System Administrator account cannot be deleted.') }}
        </div>
    @else
        <div class="rounded-xl border border-[#991834]/25 bg-[#991834]/[0.03] p-5 sm:p-6 space-y-5">
            <header>
                <h2 class="text-lg font-semibold text-[#991834]">
                    {{ __('Delete Account') }}
                </h2>
                <p class="mt-1 text-sm text-gray-600 leading-relaxed">
                    {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
                </p>
            </header>

            <div>
                <x-danger-button
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
                >{{ __('Delete Account') }}</x-danger-button>
            </div>
        </div>

        <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
            <form method="post" action="{{ route('profile.destroy') }}">
                @csrf
                @method('delete')

                <div class="bg-[#991834] text-white px-6 py-4 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-2.5">
                        <svg class="h-5 w-5 text-white/90 shrink-0" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <h2 class="text-base sm:text-lg font-bold text-white">
                            {{ __('Are you sure you want to delete your account?') }}
                        </h2>
                    </div>
                    <button type="button"
                            x-on:click="$dispatch('close')"
                            aria-label="Close"
                            class="text-white/80 hover:text-white hover:bg-white/15 rounded-lg p-1 text-lg leading-none font-semibold transition">
                        &times;
                    </button>
                </div>

                <div class="p-6 space-y-5">
                    <p class="text-sm text-gray-600 leading-relaxed">
                        {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
                    </p>

                    <div>
                        <x-input-label for="password" value="{{ __('Password') }}" />

                        <x-text-input
                            id="password"
                            name="password"
                            type="password"
                            class="mt-1 block w-full"
                            placeholder="{{ __('Enter your current password') }}"
                        />

                        <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancel') }}
                        </x-secondary-button>

                        <x-danger-button>
                            {{ __('Delete Account') }}
                        </x-danger-button>
                    </div>
                </div>
            </form>
        </x-modal>
    @endif
</section>
