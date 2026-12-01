@props([
    'invitableRoles',
    'initialTab' => 'all',
    'standalone' => true,
])

<!-- Invite Barangay Personnel -->
<div @if ($standalone)
         x-show="tab === 'invite'"
         @if ($initialTab !== 'invite') style="display: none;" @endif
     @endif
     {{ $attributes->merge(['class' => 'bg-white shadow-sm rounded-xl border border-gray-200 p-4 sm:p-6' . ($standalone ? ' max-w-3xl' : '')]) }}>
    <div class="mb-5 pb-3 border-b border-gray-100">
        <h2 class="text-lg font-semibold text-etugon-navy">Invite Barangay Personnel</h2>
        <p class="mt-1 text-xs text-gray-600">
            Create an active, verified account for a Tanod / Crew, Barangay Official, or Barangay Staff member and email their login credentials.
        </p>
    </div>

    <form method="POST" action="{{ route('staff.invitePersonnel') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        @csrf

        <div>
            <label for="invite_name" class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
            <input type="text"
                   name="name"
                   id="invite_name"
                   value="{{ old('name') }}"
                   required
                   maxlength="150"
                   placeholder="e.g. Tanod Pedro Reyes"
                   class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-etugon-blue focus:ring-etugon-blue">
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>

        <div>
            <label for="invite_email" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
            <input type="email"
                   name="email"
                   id="invite_email"
                   value="{{ old('email') }}"
                   required
                   placeholder="e.g. pedro@dahican.gov.ph"
                   class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-etugon-blue focus:ring-etugon-blue">
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div>
            <label for="invite_role_id" class="block text-sm font-medium text-gray-700 mb-1">Role</label>
            <select name="role_id"
                    id="invite_role_id"
                    required
                    class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-etugon-blue focus:ring-etugon-blue">
                <option value="">Select role...</option>
                @foreach ($invitableRoles as $invitableRole)
                    <option value="{{ $invitableRole->role_id }}" @selected(old('role_id') == $invitableRole->role_id)>
                        {{ $invitableRole->role_name }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('role_id')" class="mt-1.5" />
        </div>

        <div>
            <label for="invite_contact_number" class="block text-sm font-medium text-gray-700 mb-1">Contact Number (Optional)</label>
            <input type="text"
                   name="contact_number"
                   id="invite_contact_number"
                   value="{{ old('contact_number') }}"
                   maxlength="20"
                   placeholder="e.g. 09987654321"
                   class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-etugon-blue focus:ring-etugon-blue">
            <x-input-error :messages="$errors->get('contact_number')" class="mt-1.5" />
        </div>

        <div class="sm:col-span-2 rounded-lg bg-slate-50 border border-gray-200 px-3.5 py-2.5 text-xs text-gray-700 flex flex-wrap items-center justify-between gap-2">
            <span>Temporary password: <strong class="font-semibold text-[#1A2F65]">Auto-generated (16-char random)</strong></span>
            <span class="text-gray-500">Credentials are emailed; personnel must change their password on first sign-in.</span>
        </div>

        <div class="sm:col-span-2 pt-1">
            <button type="submit"
                    class="px-5 py-2.5 bg-[#1A2F65] text-white text-sm font-semibold rounded-md hover:bg-etugon-blue transition">
                Send Invitation
            </button>
        </div>
    </form>
</div>
