<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 bg-brand-primary border border-transparent rounded-xl font-semibold text-xs text-white uppercase tracking-widest hover:brightness-95 focus:outline-none focus:ring-4 focus:ring-brand-primary/10 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>