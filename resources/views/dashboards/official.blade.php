<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-etugon-navy leading-tight">Barangay Officials Executive Analytics</h2>
            <a href="{{ route('official.exportCsv') }}"
               class="px-4 py-2 bg-etugon-navy text-white text-xs font-semibold rounded-md hover:bg-etugon-blue transition">
                Export CSV Report
            </a>
        </div>
    </x-slot>

    <div class="py-8 max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white p-5 rounded-lg shadow-sm">
                <div class="text-xs text-gray-500 uppercase">Total Requests</div>
                <div class="text-2xl font-bold text-etugon-navy">{{ $stats['total'] }}</div>
            </div>
            <div class="bg-white p-5 rounded-lg shadow-sm">
                <div class="text-xs text-gray-500 uppercase">Active / Pending</div>
                <div class="text-2xl font-bold text-etugon-gold">{{ $stats['pending'] }}</div>
            </div>
            <div class="bg-white p-5 rounded-lg shadow-sm">
                <div class="text-xs text-gray-500 uppercase">Resolved</div>
                <div class="text-2xl font-bold text-emerald-600">{{ $stats['resolved'] }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white p-6 rounded-lg shadow-sm">
                <h3 class="text-base font-semibold text-gray-800 mb-4">Requests by Service Category</h3>
                <canvas id="categoryChart" height="220"></canvas>
            </div>

            <div class="bg-white p-6 rounded-lg shadow-sm">
                <h3 class="text-base font-semibold text-gray-800 mb-4">Requests by Status</h3>
                <canvas id="statusChart" height="220"></canvas>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        new Chart(document.getElementById('categoryChart'), {
            type: 'bar',
            data: {
                labels: @json($byCategory->pluck('category_name')),
                datasets: [{
                    label: 'Requests',
                    data: @json($byCategory->pluck('service_requests_count')),
                    backgroundColor: '#3F6AAE',
                    borderRadius: 6
                }]
            },
            options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
        });

        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: @json($byStatus->keys()),
                datasets: [{
                    data: @json($byStatus->values()),
                    backgroundColor: ['#EAA635', '#3F6AAE', '#1A2F65', '#991834', '#10b981', '#6b7280']
                }]
            },
            options: { responsive: true }
        });
    </script>
</x-app-layout>