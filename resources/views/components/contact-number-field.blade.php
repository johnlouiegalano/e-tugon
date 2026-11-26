@props([
    'id' => 'contact_number',
    'name' => 'contact_number',
    'label' => __('Contact Number'),
    'value' => '',
    'required' => false,
    'showRequiredIndicator' => false,
    'errors' => [],
    'labelClass' => 'block font-medium text-sm text-gray-700',
    'inputClass' => 'block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm',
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
           inputmode="tel"
           pattern="^(09[0-9]{9}|\+639[0-9]{9})$"
           maxlength="13"
           placeholder="e.g. 09987654321"
           autocomplete="tel"
           aria-describedby="{{ $id }}-hint"
           data-ph-mobile-input
           class="{{ $inputClass }}" />
    <p id="{{ $id }}-hint" class="mt-1 text-xs text-gray-500">
        11-digit PH mobile (09... or +639...).
    </p>
    <p id="{{ $id }}-error" data-ph-mobile-error class="hidden mt-2 text-sm text-red-600">
        Contact number must be an 11-digit Philippine mobile number starting with 09 (or +639).
    </p>
    <x-input-error :messages="$errors" class="mt-2" data-ph-mobile-server-error />
</div>
