<x-app-layout>
    <x-slot name="header">
        <div class="flex items-end justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-950">Dashboard</h1>
                <p class="mt-1 text-sm text-slate-500">Resumen operativo del dia.</p>
            </div>
            <span class="text-sm font-medium text-slate-500">Hoy</span>
        </div>
    </x-slot>

    <div class="grid gap-4 md:grid-cols-4">
        @foreach ([['Enviados hoy', 0], ['Respuestas', 0], ['Pend. revision', 0], ['Errores WA', 0]] as [$label, $value])
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
                <p class="mt-3 text-3xl font-semibold text-slate-950">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1.4fr_1fr]">
        <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="font-semibold text-slate-950">Pedidos pendientes de revision</h2>
            </div>
            <div class="p-5 text-sm text-slate-500">La bandeja se activara al crear pedidos desde la mensajeria y la IA.</div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="font-semibold text-slate-950">Actividad reciente</h2>
            </div>
            <div class="p-5 text-sm text-slate-500">Sin actividad registrada todavia.</div>
        </section>
    </div>
</x-app-layout>
