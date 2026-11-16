<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-etugon-navy leading-tight">Resident Dashboard</h2>
            <a href="{{ route('requests.track') }}" class="text-sm text-etugon-blue hover:text-etugon-navy hover:underline font-medium">
                Public Request Tracker →
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg text-sm">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
                <div class="p-4 bg-red-50 border border-etugon-red/30 text-etugon-red rounded-lg text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- In-App Notifications --}}
            @if ($notifications->count())
                <div class="bg-etugon-blue/10 border border-etugon-blue/30 rounded-lg p-4 space-y-2">
                    <h3 class="text-sm font-semibold text-etugon-navy">Notifications ({{ $notifications->count() }})</h3>
                    @foreach ($notifications as $notif)
                        <div class="flex items-center justify-between gap-4 bg-white p-3 rounded border border-etugon-blue/20 text-sm">
                            <span>{{ $notif->message }}</span>
                            <form method="POST" action="{{ route('notifications.read', $notif) }}">
                                @csrf
                                <button type="submit" class="text-xs text-etugon-blue hover:text-etugon-navy hover:underline font-medium">Mark read</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Submit Request Form --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Submit a Service Request</h3>
                    <span id="offline-badge" class="hidden text-xs px-2.5 py-1 rounded-full bg-etugon-gold/20 text-etugon-navy font-semibold">
                        Offline Draft Saved
                    </span>
                </div>

                <form id="request-form" method="POST" action="{{ route('requests.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-4">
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

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Contact Number</label>
                        <input type="text" name="contact_number" id="contact_number" required placeholder="e.g. 0917-889-4521"
                               value="{{ old('contact_number', auth()->user()->contact_number) }}"
                               class="w-full rounded-md border-gray-300 shadow-sm text-sm">
                    </div>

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

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Photo Proof ("Before" Image, max 2MB JPEG/PNG)</label>
                        <input type="file" name="photo" accept="image/png,image/jpeg" class="text-sm text-gray-600">
                    </div>

                    <div class="md:col-span-2 flex flex-wrap items-center gap-3">
                        <button type="submit" class="px-4 py-2 bg-etugon-navy text-white text-sm font-medium rounded-md hover:bg-etugon-blue transition">
                            Submit Request
                        </button>
                        <button type="button" id="save-draft-btn" class="px-4 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-200">
                            Save Offline Draft
                        </button>
                    </div>
                </form>
            </div>

            {{-- My Requests Table --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6 overflow-x-auto">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">My Service Requests</h3>
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-600 uppercase">
                        <tr>
                            <th class="px-4 py-3">Ref Code</th>
                            <th class="px-4 py-3">Concern</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3">Photos</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($requests as $req)
                            <tr>
                                <td class="px-4 py-3 font-mono font-semibold text-etugon-navy">
                                    <a href="{{ route('requests.track', ['ref' => $req->reference_number]) }}" class="hover:text-etugon-blue hover:underline">
                                        {{ $req->reference_number }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 font-medium text-gray-900">{{ $req->title }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ $req->category->category_name ?? '-' }}</td>
                                <td class="px-4 py-3 space-x-2 text-xs">
                                    @foreach ($req->attachments as $att)
                                        <a href="{{ asset('storage/' . $att->file_path) }}" target="_blank" class="text-etugon-blue hover:text-etugon-navy hover:underline font-medium">
                                            {{ $att->attachment_type }}
                                        </a>
                                    @endforeach
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-etugon-blue/10 text-etugon-navy">{{ $req->status }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-gray-500">No service requests submitted yet.</td>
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