<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Barangay Officials Analytics</h2>
    </x-slot>

    <div class="py-8 max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white p-5 rounded-lg shadow-sm">
                <div class="text-xs text-gray-500 uppercase">Total Requests</div>
                <div class="text-2xl font-bold">{{ $stats['total'] }}</div>
            </div>
            <div class="bg-white p-5 rounded-lg shadow-sm">
                <div class="text-xs text-gray-500 uppercase">Active / Pending</div>
                <div class="text-2xl font-bold text-amber-600">{{ $stats['pending'] }}</div>
            </div>
            <div class="bg-white p-5 rounded-lg shadow-sm">
                <div class="text-xs text-gray-500 uppercase">Resolved</div>
                <div class="text-2xl font-bold text-emerald-600">{{ $stats['resolved'] }}</div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow-sm">
            <h3 class="text-lg font-semibold mb-3">Requests by Service Category</h3>
            <div class="divide-y divide-gray-200">
                @foreach ($byCategory as $cat)
                    <div class="flex justify-between py-2.5 text-sm">
                        <span class="text-gray-700">{{ $cat->category_name }}</span>
                        <span class="font-bold text-gray-900">{{ $cat->service_requests_count }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>