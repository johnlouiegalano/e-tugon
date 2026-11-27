<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-[#1A2F65] leading-tight">
                e-Tugon Community Service Requests ({{ $role }})
            </h2>
            <a href="{{ route('requests.track') }}" class="text-sm text-[#3F6AAE] hover:text-[#1A2F65] hover:underline font-medium">
                Public Request Tracker →
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('warning'))
                <div role="status" class="p-4 bg-amber-50 border border-amber-300 text-amber-900 rounded-lg text-sm flex items-start gap-2.5">
                    <svg class="h-5 w-5 text-amber-600 shrink-0 mt-0.5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>{{ session('warning') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 bg-red-50 border border-[#991834]/30 text-[#991834] rounded-lg text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Portal Submission & Workspace Redirect Banner --}}
            <div class="bg-white shadow-sm sm:rounded-xl border border-gray-200 border-l-4 border-l-[#1A2F65] p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="space-y-1">
                    <h3 class="text-base sm:text-lg font-semibold text-[#1A2F65]">
                        {{ $role === 'Resident' ? 'Submit a New Service Request with GPS & Photo Proof' : 'Manage Requests in Your Role Workspace' }}
                    </h3>
                    <p class="text-xs sm:text-sm text-gray-600">
                        @if ($role === 'Resident')
                            Use the Resident Portal form to pin exact Barangay Dahican GPS coordinates, attach a mandatory "Before" photo, or save an offline draft.
                        @else
                            Open your dedicated barangay dashboard for full dispatch controls, photo proof uploads, and SLA filters.
                        @endif
                    </p>
                </div>

                <div class="shrink-0">
                    <a href="{{ $role === 'Resident' ? route('resident.dashboard') : route('dashboard') }}"
                       class="inline-flex items-center justify-center px-4 py-2.5 bg-[#1A2F65] hover:bg-[#3F6AAE] text-white text-sm font-semibold rounded-lg shadow-sm transition">
                        {{ $role === 'Resident' ? 'Open Resident Portal →' : 'Go to Role Dashboard →' }}
                    </a>
                </div>
            </div>

            {{-- Requests Table --}}
            <div class="bg-white shadow-sm sm:rounded-xl border border-gray-200 p-6 overflow-x-auto">
                <h3 class="text-lg font-semibold text-[#1A2F65] mb-4">
                    {{ $role === 'Resident' ? 'My Service Requests' : 'Barangay Service Request Queue' }}
                </h3>

                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-600 uppercase">
                        <tr>
                            <th class="px-4 py-3">Ref Code</th>
                            <th class="px-4 py-3">Concern</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3">Location</th>
                            <th class="px-4 py-3">Status</th>
                            @if (in_array($role, ['Administrator', 'Barangay Staff', 'Tanod / Crew']))
                                <th class="px-4 py-3">Workspace</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($requests as $req)
                            <tr>
                                <td class="px-4 py-3 font-mono font-semibold text-[#1A2F65]">
                                    <a href="{{ route('requests.track', ['ref' => $req->reference_number]) }}" class="hover:text-[#3F6AAE] hover:underline">
                                        {{ $req->reference_number }}
                                    </a>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900">{{ $req->title }}</div>
                                    <div class="text-xs text-gray-500">{{ $req->resident->name ?? 'Public' }}</div>
                                </td>
                                <td class="px-4 py-3 text-gray-700">{{ $req->category->category_name ?? '-' }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ $req->location }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#3F6AAE]/15 text-[#1A2F65]">
                                        {{ $req->status }}
                                    </span>
                                </td>
                                @if (in_array($role, ['Administrator', 'Barangay Staff', 'Tanod / Crew']))
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        @if ($role === 'Tanod / Crew' && in_array($req->status, ['Resolved', 'Unable to Complete', 'Rejected'], true))
                                            <span class="text-xs text-gray-500">Locked ({{ $req->status }})</span>
                                        @else
                                            <a href="{{ $role === 'Tanod / Crew' ? route('tanod.dashboard') : route('staff.dashboard') }}"
                                               class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-semibold bg-[#1A2F65] text-white hover:bg-[#3F6AAE] transition">
                                                {{ $role === 'Tanod / Crew' ? 'Update in Field Portal →' : 'Manage in Dispatch Console →' }}
                                            </a>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-gray-500">No service requests found yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
