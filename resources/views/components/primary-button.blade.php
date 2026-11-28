<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 bg-[#1A2F65] border border-transparent rounded-lg font-semibold text-sm text-white hover:bg-[#3F6AAE] focus:bg-[#3F6AAE] active:bg-[#1A2F65] focus:outline-none focus:ring-2 focus:ring-[#3F6AAE] focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
