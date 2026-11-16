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

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                <div class="p-4 sm:p-8 bg-white shadow-sm border border-gray-200 sm:rounded-lg">
                    @include('profile.partials.update-profile-information-form')
                </div>

                <div class="p-4 sm:p-8 bg-white shadow-sm border border-gray-200 sm:rounded-lg">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow-sm border border-gray-200 sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
