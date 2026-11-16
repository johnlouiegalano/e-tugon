<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tanod / Crew Field Tasks</h2>
    </x-slot>

    <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if (session('success'))
            <div class="p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg text-sm">{{ session('success') }}</div>
        @endif

        @forelse ($assignments as $task)
            @php $req = $task->serviceRequest; @endphp
            <div class="bg-white p-6 rounded-lg shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <span class="font-mono text-sm font-semibold text-indigo-700">{{ $req->reference_number }}</span>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">{{ $req->status }}</span>
                </div>
                <h3 class="text-lg font-bold text-gray-900">{{ $req->title }}</h3>
                <p class="text-sm text-gray-600">{{ $req->category->category_name ?? '-' }} • {{ $req->location }}</p>
                @if ($task->instructions)
                    <p class="text-sm bg-amber-50 p-3 rounded border border-amber-200 text-amber-900">
                        <strong>Instructions:</strong> {{ $task->instructions }}
                    </p>
                @endif
                <form method="POST" action="{{ route('requests.updateStatus', $req) }}" class="flex flex-wrap items-center gap-2 pt-2">
                    @csrf
                    @method('PATCH')
                    <select name="status" class="rounded-md border-gray-300 text-sm">
                        @foreach (['In Progress', 'Unable to Complete', 'Resolved'] as $st)
                            <option value="{{ $st }}" @selected($req->status === $st)>{{ $st }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="remarks" placeholder="Field remarks..." class="flex-1 rounded-md border-gray-300 text-sm">
                    <button type="submit" class="px-4 py-2 bg-emerald-600 text-white text-sm rounded-md hover:bg-emerald-700">Update Task</button>
                </form>
            </div>
        @empty
            <div class="bg-white p-6 rounded-lg shadow-sm text-center text-gray-500 text-sm">No tasks assigned to you yet.</div>
        @endforelse
    </div>
</x-app-layout>