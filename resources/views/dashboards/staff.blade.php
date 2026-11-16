<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Barangay Staff Dispatch Console</h2>
            <a href="{{ route('requests.track') }}" class="text-sm text-indigo-600 hover:underline font-medium">
                Public Request Tracker →
            </a>
        </div>
    </x-slot>

    <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if (session('success'))
            <div class="p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg text-sm">{{ session('success') }}</div>
        @endif

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-lg shadow-sm">
                <div class="text-xs text-gray-500 uppercase">Total Requests</div>
                <div class="text-2xl font-bold">{{ $stats['total'] }}</div>
            </div>
            <div class="bg-white p-5 rounded-lg shadow-sm">
                <div class="text-xs text-gray-500 uppercase">New / Received</div>
                <div class="text-2xl font-bold text-amber-600">{{ $stats['received'] }}</div>
            </div>
            <div class="bg-white p-5 rounded-lg shadow-sm">
                <div class="text-xs text-gray-500 uppercase">Dispatched / Active</div>
                <div class="text-2xl font-bold text-blue-600">{{ $stats['in_progress'] }}</div>
            </div>
            <div class="bg-white p-5 rounded-lg shadow-sm">
                <div class="text-xs text-gray-500 uppercase">Resolved</div>
                <div class="text-2xl font-bold text-emerald-600">{{ $stats['resolved'] }}</div>
            </div>
        </div>

        <div class="bg-white shadow-sm sm:rounded-lg p-6 overflow-x-auto">
            <h3 class="text-lg font-semibold mb-4">Incoming Requests &amp; Tanod Dispatch</h3>
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">Ref &amp; Concern</th>
                        <th class="px-4 py-3 text-left">Priority / Status</th>
                        <th class="px-4 py-3 text-left">Assign Tanod / Crew</th>
                        <th class="px-4 py-3 text-left">Status Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($requests as $req)
                        <tr>
                            <td class="px-4 py-3">
                                <a href="{{ route('requests.track', ['ref' => $req->reference_number]) }}" class="font-mono font-semibold text-indigo-700 hover:underline">
                                    {{ $req->reference_number }}
                                </a>
                                <div class="font-medium text-gray-900">{{ $req->title }}</div>
                                <div class="text-xs text-gray-500">{{ $req->category->category_name ?? '-' }} • {{ $req->location }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100">{{ $req->priority }}</span>
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">{{ $req->status }}</span>
                                @if ($req->assignments->last())
                                    <div class="text-xs text-gray-500 mt-1">Assigned to: {{ $req->assignments->last()->assignee->name ?? '-' }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <form method="POST" action="{{ route('requests.assign', $req) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <select name="assigned_to" required class="rounded-md border-gray-300 text-xs">
                                        <option value="">Select Tanod...</option>
                                        @foreach ($tanods as $tanod)
                                            <option value="{{ $tanod->id }}">{{ $tanod->name }}</option>
                                        @endforeach
                                    </select>
                                    <select name="priority" class="rounded-md border-gray-300 text-xs">
                                        @foreach (['Low', 'Medium', 'High'] as $p)
                                            <option value="{{ $p }}" @selected($req->priority === $p)>{{ $p }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="instructions" placeholder="Field instructions" class="rounded-md border-gray-300 text-xs w-36">
                                    <button type="submit" class="px-3 py-1.5 bg-indigo-600 text-white text-xs rounded-md hover:bg-indigo-700">Dispatch</button>
                                </form>
                            </td>
                            <td class="px-4 py-3">
                                @if (in_array($req->status, ['Unable to Complete', 'Resolved', 'Rejected']))
                                    <form method="POST" action="{{ route('requests.updateStatus', $req) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="Received">
                                        <input type="hidden" name="remarks" value="Reopened by Barangay Staff.">
                                        <button type="submit" class="px-3 py-1.5 bg-amber-600 text-white text-xs font-medium rounded-md hover:bg-amber-700">
                                            Reopen Ticket
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('requests.updateStatus', $req) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="Rejected">
                                        <input type="hidden" name="remarks" value="Rejected by Barangay Staff.">
                                        <button type="submit" class="px-3 py-1.5 bg-red-600 text-white text-xs font-medium rounded-md hover:bg-red-700">
                                            Reject
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>