<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-etugon-navy leading-tight">System Administrator Dashboard</h2>
            <div class="flex gap-4 text-sm font-medium">
                <a href="{{ route('staff.dashboard') }}" class="text-etugon-blue hover:text-etugon-navy hover:underline">Staff Console</a>
                <a href="{{ route('official.dashboard') }}" class="text-etugon-blue hover:text-etugon-navy hover:underline">Officials Analytics</a>
            </div>
        </div>
    </x-slot>

    <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if (session('success'))
            <div class="p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg text-sm">{{ session('success') }}</div>
        @endif

        {{-- User Management --}}
        <div class="bg-white p-6 rounded-lg shadow-sm overflow-x-auto">
            <h3 class="text-lg font-semibold mb-4">User &amp; Role Management ({{ $users->count() }})</h3>
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">User</th>
                        <th class="px-4 py-3 text-left">Role &amp; Account Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($users as $u)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-900">{{ $u->name }}</div>
                                <div class="text-xs text-gray-500">{{ $u->email }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <form method="POST" action="{{ route('admin.users.update', $u) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role_id" class="rounded-md border-gray-300 text-xs">
                                        @foreach ($roles as $role)
                                            <option value="{{ $role->role_id }}" @selected($u->role_id == $role->role_id)>{{ $role->role_name }}</option>
                                        @endforeach
                                    </select>
                                    <select name="account_status" class="rounded-md border-gray-300 text-xs">
                                        @foreach (['Active', 'Inactive', 'Suspended'] as $st)
                                            <option value="{{ $st }}" @selected($u->account_status === $st)>{{ $st }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-3 py-1.5 bg-etugon-navy text-white text-xs rounded-md hover:bg-etugon-blue transition">Save</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Category Toggle --}}
        <div class="bg-white p-6 rounded-lg shadow-sm">
            <h3 class="text-lg font-semibold mb-3">Service Categories ({{ $categories->count() }})</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                @foreach ($categories as $cat)
                    <div class="p-3 bg-gray-50 rounded border flex items-center justify-between gap-2">
                        <span class="font-medium">{{ $cat->category_name }}</span>
                        <form method="POST" action="{{ route('admin.categories.toggle', $cat) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="px-3 py-1 rounded text-xs font-medium {{ $cat->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-700' }}">
                                {{ $cat->is_active ? 'Active (Disable)' : 'Inactive (Enable)' }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Audit Logs --}}
        <div class="bg-white p-6 rounded-lg shadow-sm overflow-x-auto">
            <h3 class="text-lg font-semibold mb-4">Recent Audit Logs</h3>
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">Timestamp</th>
                        <th class="px-4 py-3 text-left">Actor</th>
                        <th class="px-4 py-3 text-left">Action</th>
                        <th class="px-4 py-3 text-left">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($auditLogs as $log)
                        <tr>
                            <td class="px-4 py-2 text-xs text-gray-500">{{ $log->created_at }}</td>
                            <td class="px-4 py-2 font-medium">{{ $log->user->name ?? 'System' }}</td>
                            <td class="px-4 py-2 font-mono text-xs text-etugon-navy font-semibold">{{ $log->action }}</td>
                            <td class="px-4 py-2 text-gray-700">{{ $log->details }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-gray-500">No audit logs recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>