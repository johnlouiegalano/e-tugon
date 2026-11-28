<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 bg-[#991834] border border-transparent rounded-lg font-semibold text-sm text-white hover:bg-[#7d132a] active:bg-[#681023] focus:outline-none focus:ring-2 focus:ring-[#991834] focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
