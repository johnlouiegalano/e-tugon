<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>e-Tugon | Public Request Tracker</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 text-gray-900 min-h-screen py-10 px-4">
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-indigo-700">e-Tugon Public Tracker</h1>
                <p class="text-sm text-gray-600">Barangay Dahican, City of Mati</p>
            </div>
            <a href="{{ route('login') }}" class="text-sm font-medium text-indigo-600 hover:underline">Portal Login →</a>
        </div>

        <form method="GET" action="{{ route('requests.track') }}" class="bg-white p-6 rounded-lg shadow-sm flex gap-3">
            <input type="text" name="ref" value="{{ request('ref') }}" required
                   placeholder="Enter Reference Number (e.g. ETG-2026-00001)"
                   class="flex-1 rounded-md border-gray-300 shadow-sm text-sm">
            <button type="submit" class="px-5 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">Track</button>
        </form>

        @if (request()->filled('ref') && !$ticket)
            <div class="bg-red-50 border border-red-200 text-red-700 p-4 rounded-lg text-sm">
                No request found with reference number <strong>{{ request('ref') }}</strong>.
            </div>
        @endif

        @if ($ticket)
            <div class="bg-white p-6 rounded-lg shadow-sm space-y-6">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b pb-4">
                    <div>
                        <span class="font-mono text-sm font-semibold text-indigo-700">{{ $ticket->reference_number }}</span>
                        <h2 class="text-xl font-bold text-gray-900 mt-1">{{ $ticket->title }}</h2>
                        <p class="text-sm text-gray-600 mt-1">{{ $ticket->category->category_name ?? '-' }} • {{ $ticket->location }}</p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                        CURRENT: {{ strtoupper($ticket->status) }}
                    </span>
                </div>

                @if ($ticket->attachments->count())
                    <div>
                        <h3 class="text-sm font-semibold text-gray-700 uppercase mb-3">Before &amp; After Photos</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach ($ticket->attachments as $att)
                                <div class="border rounded-lg p-2 bg-gray-50">
                                    <div class="text-xs font-semibold text-gray-600 mb-1">{{ $att->attachment_type }} Proof</div>
                                    <img src="{{ asset('storage/' . $att->file_path) }}" alt="{{ $att->attachment_type }}" class="w-full h-48 object-cover rounded">
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div>
                    <h3 class="text-sm font-semibold text-gray-700 uppercase mb-3">Status History</h3>
                    @forelse ($ticket->statusHistory as $item)
                        <div class="border-l-2 border-indigo-500 pl-4 pb-4 text-sm">
                            <div class="font-semibold text-gray-900">{{ $item->previous_status }} → {{ $item->new_status }}</div>
                            <div class="text-xs text-gray-500">Updated by {{ $item->updatedBy->name ?? 'Staff' }} • {{ $item->changed_at }}</div>
                            @if ($item->remarks)
                                <p class="text-gray-700 mt-1">{{ $item->remarks }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Ticket received and awaiting staff dispatch.</p>
                    @endforelse
                </div>
            </div>
        @endif
    </div>
</body>
</html>