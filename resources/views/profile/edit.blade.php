<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="font-semibold text-xl text-etugon-navy leading-tight">
                    {{ __('Account Profile') }}
                </h2>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-etugon-blue/10 text-etugon-navy border border-etugon-blue/25">
                    <span>{{ auth()->user()->role->role_name ?? 'Resident' }}</span>
                    <span class="text-etugon-blue/50">&bull;</span>
                    @php $status = auth()->user()->account_status ?? 'Active'; @endphp
                    <span class="{{ $status === 'Active' ? 'text-emerald-700' : 'text-etugon-gold' }}">
                        {{ $status }}
                    </span>
                </span>
            </div>

            <a href="{{ route('dashboard') }}" class="text-sm font-medium text-etugon-blue hover:text-etugon-navy hover:underline">
                ← Back to Dashboard
            </a>
        </div>
    </x-slot>

    @php
        $roleName = $user->role->role_name ?? 'Resident';
        $accountStatus = $user->account_status ?? 'Active';
        $adminEmail = trim((string) config('app.admin_email'));
        $isSystemAdmin = ($user->role?->role_name === 'Administrator')
            || ($adminEmail !== '' && strcasecmp((string) $user->email, $adminEmail) === 0);
        $initialTab = (! $isSystemAdmin && $errors->userDeletion->any())
            ? 'delete'
            : (($errors->updatePassword->any() || session('status') === 'password-updated') ? 'password' : 'info');
    @endphp

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Branded Profile Hero Card -->
            <div class="bg-white shadow-sm border border-gray-200 rounded-xl overflow-hidden">
                <div class="h-24 sm:h-28 bg-gradient-to-r from-[#1A2F65] to-[#3F6AAE] border-b-4 border-[#EAA635]"></div>
                <div class="px-6 pb-6 pt-3">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                        <div class="flex flex-col sm:flex-row sm:items-start gap-4 min-w-0">
                            <div class="-mt-12 shrink-0">
                                <x-user-avatar :user="$user" size="lg" />
                            </div>
                            <div class="min-w-0 pt-1">
                                <h3 class="text-xl font-bold text-[#1A2F65] truncate">{{ $user->name }}</h3>
                                <p class="text-sm text-gray-500 truncate">{{ $user->email }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 sm:pt-1">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-etugon-blue/10 text-etugon-navy border border-etugon-blue/25">
                                <span>{{ $roleName }}</span>
                                <span class="text-etugon-blue/50">&bull;</span>
                                <span class="{{ $accountStatus === 'Active' ? 'text-emerald-700' : 'text-etugon-gold' }}">
                                    {{ $accountStatus }}
                                </span>
                            </span>
                            @if ($user->purok)
                                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-gray-700 border border-gray-200">
                                    <svg class="h-3.5 w-3.5 text-[#3F6AAE]" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>{{ $user->purok }}</span>
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab Switcher + Focused Content Card -->
            <div x-data="{ tab: @js($initialTab) }" class="space-y-4">
                <div class="bg-white p-1.5 rounded-xl border border-gray-200 shadow-sm flex flex-wrap gap-1.5" role="tablist" aria-label="Profile sections">
                    <button type="button"
                            role="tab"
                            :aria-selected="tab === 'info'"
                            @click="tab = 'info'"
                            :class="tab === 'info' ? 'bg-[#1A2F65] text-white shadow-sm' : 'text-gray-600 hover:text-[#1A2F65] hover:bg-slate-100'"
                            class="flex-1 min-w-[160px] px-4 py-2.5 rounded-lg text-sm font-semibold transition text-center">
                        Personal Information
                    </button>
                    <button type="button"
                            role="tab"
                            :aria-selected="tab === 'password'"
                            @click="tab = 'password'"
                            :class="tab === 'password' ? 'bg-[#1A2F65] text-white shadow-sm' : 'text-gray-600 hover:text-[#1A2F65] hover:bg-slate-100'"
                            class="flex-1 min-w-[160px] px-4 py-2.5 rounded-lg text-sm font-semibold transition text-center">
                        Update Password
                    </button>
                    @unless ($isSystemAdmin)
                        <button type="button"
                                role="tab"
                                :aria-selected="tab === 'delete'"
                                @click="tab = 'delete'"
                                :class="tab === 'delete' ? 'bg-[#991834] text-white shadow-sm' : 'text-gray-600 hover:text-[#991834] hover:bg-red-50'"
                                class="flex-1 min-w-[160px] px-4 py-2.5 rounded-lg text-sm font-semibold transition text-center">
                            Delete Account
                        </button>
                    @endunless
                </div>

                <div class="bg-white shadow-sm border border-gray-200 rounded-xl p-4 sm:p-8">
                    <div x-show="tab === 'info'" @if ($initialTab !== 'info') style="display: none;" @endif>
                        @include('profile.partials.update-profile-information-form')
                    </div>

                    <div x-show="tab === 'password'" @if ($initialTab !== 'password') style="display: none;" @endif>
                        @include('profile.partials.update-password-form')
                    </div>

                    @unless ($isSystemAdmin)
                        <div x-show="tab === 'delete'" @if ($initialTab !== 'delete') style="display: none;" @endif>
                            @include('profile.partials.delete-user-form')
                        </div>
                    @endunless
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
