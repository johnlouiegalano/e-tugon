<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                e-Tugon Community Service Requests ({{ $role }})
            </h2>
            <a href="{{ route('requests.track') }}" class="text-sm text-indigo-600 hover:underline font-medium">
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
                <div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Service Request Submission Form --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Submit a Service Request</h3>
                    <span id="offline-badge" class="hidden text-xs px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 font-medium">
                        Offline Draft Saved
                    </span>
                </div>

                <form id="request-form" method="POST" action="{{ route('requests.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @csrf
                    <input type="hidden" name="is_offline_sync" id="is_offline_sync" value="0">

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Service Category</label>
                        <select name="category_id" id="category_id" required class="w-full rounded-md border-gray-300 shadow-sm text-sm">
                            <option value="">Select category...</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->category_id }}">{{ $cat->category_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <x-contact-number-field :value="old('contact_number', auth()->user()->contact_number)"
                                            :required="true"
                                            :errors="$errors->get('contact_number')"
                                            labelClass="block text-sm font-medium text-gray-700 mb-1"
                                            inputClass="w-full rounded-md border-gray-300 shadow-sm text-sm" />

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Issue Title</label>
                        <input type="text" name="title" id="title" required placeholder="e.g. Broken streetlight near basketball court"
                               class="w-full rounded-md border-gray-300 shadow-sm text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Purok / Sitio Location</label>
                        <input type="text" name="location" id="location" required placeholder="e.g. Purok 3 - Riverside, Near Post #12"
                               class="w-full rounded-md border-gray-300 shadow-sm text-sm">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Detailed Description</label>
                        <textarea name="description" id="description" rows="3" required placeholder="Describe the issue..."
                                  class="w-full rounded-md border-gray-300 shadow-sm text-sm"></textarea>
                    </div>

                    <div class="md:col-span-2 flex flex-wrap items-center gap-3">
                        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                            Submit Request
                        </button>
                        <button type="button" id="save-draft-btn" class="px-4 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-200">
                            Save Offline Draft
                        </button>
                    </div>
                </form>
            </div>

            {{-- Requests Table --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6 overflow-x-auto">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">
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
                                <th class="px-4 py-3">Update Status</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($requests as $req)
                            <tr>
                                <td class="px-4 py-3 font-mono font-semibold text-indigo-700">
                                    <a href="{{ route('requests.track', ['ref' => $req->reference_number]) }}" class="hover:underline">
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
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        {{ $req->status }}
                                    </span>
                                </td>
                                @if (in_array($role, ['Administrator', 'Barangay Staff', 'Tanod / Crew']))
                                    <td class="px-4 py-3">
                                        @if ($role === 'Tanod / Crew' && in_array($req->status, ['Resolved', 'Unable to Complete', 'Rejected'], true))
                                            <span class="text-xs text-gray-500">Locked ({{ $req->status }})</span>
                                        @else
                                            <form method="POST" action="{{ route('requests.updateStatus', $req) }}" class="flex items-center gap-2">
                                                @csrf
                                                @method('PATCH')
                                                <select name="status" class="rounded-md border-gray-300 text-xs">
                                                    @foreach (($role === 'Tanod / Crew' ? ['In Progress', 'Unable to Complete', 'Resolved'] : ['Received', 'Assigned', 'In Progress', 'Unable to Complete', 'Resolved', 'Rejected']) as $st)
                                                        <option value="{{ $st }}" @selected($req->status === $st)>{{ $st }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="remarks" placeholder="Remarks" class="rounded-md border-gray-300 text-xs w-32">
                                                <button type="submit" class="px-3 py-1.5 bg-emerald-600 text-white text-xs rounded-md hover:bg-emerald-700">
                                                    Save
                                                </button>
                                            </form>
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

    <script>
        const DRAFT_KEY = 'etugon_offline_draft';
        const fields = ['category_id', 'contact_number', 'title', 'location', 'description'];
        const badge = document.getElementById('offline-badge');

        const saved = localStorage.getItem(DRAFT_KEY);
        if (saved) {
            const data = JSON.parse(saved);
            fields.forEach(id => { if (data[id]) document.getElementById(id).value = data[id]; });
            document.getElementById('is_offline_sync').value = '1';
            badge.classList.remove('hidden');
        }

        document.getElementById('save-draft-btn').addEventListener('click', () => {
            const draft = {};
            fields.forEach(id => draft[id] = document.getElementById(id).value);
            localStorage.setItem(DRAFT_KEY, JSON.stringify(draft));
            document.getElementById('is_offline_sync').value = '1';
            badge.classList.remove('hidden');
        });

        document.getElementById('request-form').addEventListener('submit', () => {
            localStorage.removeItem(DRAFT_KEY);
        });
    </script>
</x-app-layout>