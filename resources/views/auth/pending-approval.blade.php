<x-guest-layout>
    <div class="space-y-4">
        <div>
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-etugon-gold/20 text-etugon-navy border border-etugon-gold/40">
                Pending Barangay Staff Approval
            </span>
            <h1 class="mt-3 text-lg font-semibold text-etugon-navy">
                Account Verification in Progress
            </h1>
            <p class="mt-1 text-sm text-gray-600 leading-relaxed">
                Thank you, <span class="font-medium text-gray-900">{{ $user->name }}</span>! Your email address
                (<span class="font-medium text-gray-800">{{ $user->email }}</span>) has been verified.
            </p>
        </div>

        <div class="rounded-md bg-etugon-blue/10 border border-etugon-blue/25 p-3.5 text-xs text-etugon-navy leading-relaxed">
            Your uploaded <strong>Purok Clearance Certificate</strong> ({{ $user->purok ?? 'Barangay Dahican' }}) is currently awaiting review and approval by Barangay Dahican Staff. You will gain full access to the Resident Dashboard once your residency is approved.
        </div>

        <div class="pt-3 border-t border-gray-200 flex items-center justify-between gap-4">
            <a href="{{ route('dashboard') }}" class="text-xs font-medium text-etugon-blue hover:text-etugon-navy hover:underline">
                Check Approval Status
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-secondary-button type="submit">
                    {{ __('Log Out') }}
                </x-secondary-button>
            </form>
        </div>
    </div>
</x-guest-layout>
