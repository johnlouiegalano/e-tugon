<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-etugon-navy leading-tight">Tanod / Crew Field Tasks</h2>
    </x-slot>

    <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if (session('success'))
            <div class="p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg text-sm">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="p-4 bg-red-50 border border-etugon-red/30 text-etugon-red rounded-lg text-sm">
                {{ $errors->first() }}
            </div>
        @endif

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

        @forelse ($assignments as $task)
            @php $req = $task->serviceRequest; @endphp
            <div class="bg-white p-6 rounded-lg shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <span class="font-mono text-sm font-semibold text-etugon-navy">{{ $req->reference_number }}</span>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-etugon-blue/10 text-etugon-navy">{{ $req->status }}</span>
                </div>
                <h3 class="text-lg font-bold text-gray-900">{{ $req->title }}</h3>
                <p class="text-sm text-gray-600">{{ $req->category->category_name ?? '-' }} • {{ $req->location }}</p>

                @if ($task->instructions)
                    <p class="text-sm bg-etugon-gold/15 p-3 rounded border border-etugon-gold/40 text-etugon-navy">
                        <strong>Instructions:</strong> {{ $task->instructions }}
                    </p>
                @endif

                @if ($req->attachments->count())
                    <div class="flex flex-wrap gap-3 pt-1">
                        @foreach ($req->attachments as $att)
                            <a href="{{ asset('storage/' . $att->file_path) }}" target="_blank" class="text-xs text-etugon-blue hover:text-etugon-navy hover:underline font-medium">
                                View {{ $att->attachment_type }} Photo →
                            </a>
                        @endforeach
                    </div>
                @endif

                @if (in_array($req->status, ['Resolved', 'Unable to Complete', 'Rejected']))
                    <div class="p-3 rounded bg-gray-100 border text-xs text-gray-700 font-medium">
                        Task Locked ({{ $req->status }}). Contact Barangay Staff if this ticket needs to be reopened.
                    </div>
                @else
                    <form method="POST" action="{{ route('requests.updateStatus', $req) }}" enctype="multipart/form-data" class="space-y-3 pt-2 border-t">
                        @csrf
                        @method('PATCH')
                        <div class="flex flex-wrap items-center gap-2">
                            <select name="status" class="rounded-md border-gray-300 text-sm">
                                @foreach (['In Progress', 'Unable to Complete', 'Resolved'] as $st)
                                    <option value="{{ $st }}" @selected($req->status === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="remarks" placeholder="Field remarks..." class="flex-1 rounded-md border-gray-300 text-sm">
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="text-xs text-gray-600">
                                "After" Proof Photo:
                                <input type="file" name="after_photo" accept="image/png,image/jpeg" class="ml-2 text-xs">
                            </label>
                            <button type="submit" class="px-4 py-2 bg-emerald-600 text-white text-sm rounded-md hover:bg-emerald-700">
                                Update Task
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        @empty
            <div class="bg-white p-6 rounded-lg shadow-sm text-center text-gray-500 text-sm">No tasks assigned to you yet.</div>
        @endforelse
    </div>
</x-app-layout>