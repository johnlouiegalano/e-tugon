@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'min-h-[42px] border-slate-300 text-sm text-gray-900 focus:border-etugon-blue focus:ring-etugon-blue rounded-lg shadow-sm']) }}>
