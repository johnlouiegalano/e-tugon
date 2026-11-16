<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">System Administrator Dashboard</h2>
    </x-slot>

    <div class="py-8 max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
        <div class="bg-white p-6 rounded-lg shadow-sm overflow-x-auto">
            <h3 class="text-lg font-semibold mb-4">Registered Users ({{ $users->count() }})</h3>
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">Name</th>
                        <th class="px-4 py-3 text-left">Email</th>
                        <th class="px-4 py-3 text-left">Role</th>
                        <th class="px-4 py-3 text-left">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($users as $u)
                        <tr>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $u->name }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $u->email }}</td>
                            <td class="px-4 py-3 font-medium text-indigo-700">{{ $u->role->role_name ?? 'Resident' }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs bg-emerald-100 text-emerald-800">{{ $u->account_status }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="bg-white p-6 rounded-lg shadow-sm">
            <h3 class="text-lg font-semibold mb-3">Service Categories ({{ $categories->count() }})</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm">
                @foreach ($categories as $cat)
                    <div class="p-3 bg-gray-50 rounded border flex justify-between">
                        <span>{{ $cat->category_name }}</span>
                        <span class="text-xs font-medium text-emerald-700">{{ $cat->is_active ? 'Active' : 'Inactive' }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>