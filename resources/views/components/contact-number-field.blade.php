@props([
    'id' => 'contact_number',
    'name' => 'contact_number',
    'label' => __('Contact Number'),
    'value' => '',
    'required' => false,
    'readonly' => false,
    'changeProfileUrl' => null,
    'showRequiredIndicator' => false,
    'errors' => [],
    'labelClass' => 'block font-medium text-sm text-gray-700',
    'inputClass' => 'block mt-1 w-full min-h-[42px] border-slate-300 text-sm text-gray-900 focus:border-etugon-blue focus:ring-etugon-blue rounded-lg shadow-sm',
])

@php
    $counterId = $id === 'contact_number' ? 'contact-counter' : $id . '-counter';
@endphp

<div data-ph-mobile-field {{ $attributes }}>
    <div class="flex items-baseline justify-between gap-2">
        <label for="{{ $id }}" class="{{ $labelClass }}">
            {{ $label }}@if ($showRequiredIndicator) <span class="text-etugon-red" aria-hidden="true">*</span>@endif
        </label>
        <span id="{{ $counterId }}" data-ph-mobile-counter class="text-xs text-gray-500">0/11</span>
    </div>
    <input id="{{ $id }}"
           name="{{ $name }}"
           type="text"
           value="{{ $value }}"
           @required($required)
           @readonly($readonly)
           inputmode="tel"
           pattern="^(09[0-9]{9}|\+639[0-9]{9})$"
           maxlength="13"
           placeholder="e.g. 09987654321"
           autocomplete="tel"
           aria-describedby="{{ $id }}-hint"
           data-ph-mobile-input
           class="{{ $inputClass }}" />
    <div id="{{ $id }}-hint" class="mt-1 flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 text-xs text-gray-500">
        <span>{{ $readonly ? 'Verified account mobile number (locked).' : '11-digit PH mobile (09... or +639...).' }}</span>
        @if ($readonly && $changeProfileUrl)
            <a href="{{ $changeProfileUrl }}"
               class="font-semibold text-etugon-blue hover:text-etugon-navy hover:underline rounded focus:outline-none focus:ring-2 focus:ring-etugon-blue">
                Change via Profile
            </a>
        @endif
    </div>
    <p id="{{ $id }}-error" data-ph-mobile-error class="hidden mt-2 text-sm font-medium text-[#991834]">
        Contact number must be an 11-digit Philippine mobile number starting with 09 (or +639).
    </p>
    <x-input-error :messages="$errors" class="mt-2" data-ph-mobile-server-error />
</div>
