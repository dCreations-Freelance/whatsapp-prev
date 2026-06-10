<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center rounded-xl border border-transparent bg-slate-950 px-5 py-2.5 text-sm font-semibold uppercase tracking-[0.18em] text-white shadow-lg shadow-slate-300 transition hover:-translate-y-0.5 hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2 active:translate-y-0']) }}>
    {{ $slot }}
</button>
