<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>e-Tugon | Public Request Tracker</title>
    <link rel="icon" type="image/png" href="{{ asset('images/etugon-icon-no-bg.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-gray-100 text-gray-900 min-h-screen flex flex-col">
    {{-- Top Navigation --}}
    <x-public-navbar page="track" />

    <main class="flex-1 py-8 px-4 sm:px-6">
        <div class="max-w-3xl mx-auto space-y-6">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-etugon-navy leading-tight">Public Request Tracker</h1>
                <p class="mt-1 text-xs sm:text-sm text-gray-600">Barangay Dahican, City of Mati, Davao Oriental</p>
            </div>

            <form method="GET" action="{{ route('requests.track') }}" class="bg-white p-5 sm:p-6 rounded-lg shadow-sm flex flex-col sm:flex-row gap-3">
                <input type="text" name="ref" value="{{ request('ref') }}" required
                       placeholder="Enter Reference (e.g. ETG-2026-00001)"
                       class="w-full sm:flex-1 rounded-md border-gray-300 shadow-sm text-sm focus:border-etugon-blue focus:ring-etugon-blue">
                <button type="submit" class="w-full sm:w-auto px-5 py-2.5 sm:py-2 bg-etugon-navy text-white text-sm font-medium rounded-md hover:bg-etugon-blue transition">
                    Track
                </button>
            </form>

        @if (request()->filled('ref') && !$ticket)
            <div class="bg-red-50 border border-etugon-red/30 text-etugon-red p-4 rounded-lg text-sm">
                No request found with reference number <strong>{{ request('ref') }}</strong>.
            </div>
        @endif

        @if ($ticket)
            <div class="bg-white p-6 rounded-lg shadow-sm space-y-6">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b pb-4">
                    <div>
                        <span class="font-mono text-sm font-semibold text-etugon-navy">{{ $ticket->reference_number }}</span>
                        <h2 class="text-xl font-bold text-gray-900 mt-1">{{ $ticket->title }}</h2>
                        <p class="text-sm text-gray-600 mt-1">{{ $ticket->category->category_name ?? '-' }} • {{ $ticket->location }}</p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-etugon-blue/10 text-etugon-navy">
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
                        <div class="border-l-2 border-etugon-blue pl-4 pb-4 text-sm">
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
    </main>
</body>
</html>