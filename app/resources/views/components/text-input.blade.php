@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-xl border-slate-200 bg-white px-4 text-slate-950 shadow-sm transition placeholder:text-slate-400 focus:border-slate-900 focus:ring-slate-900 disabled:cursor-not-allowed disabled:bg-slate-50']) }}>
