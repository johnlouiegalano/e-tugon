<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 bg-etugon-navy border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-etugon-blue focus:bg-etugon-blue active:bg-etugon-navy focus:outline-none focus:ring-2 focus:ring-etugon-blue focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
