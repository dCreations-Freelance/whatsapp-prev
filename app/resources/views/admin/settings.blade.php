<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-950">Configuracion</h1>
        <p class="mt-1 text-sm text-slate-500">Parametros operativos del sistema.</p>
    </x-slot>

    <section class="grid gap-4 md:grid-cols-2">
        @foreach (['Recordatorios', 'Mensajeria', 'IA', 'Plantillas'] as $section)
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="font-semibold text-slate-950">{{ $section }}</h2>
                <p class="mt-2 text-sm text-slate-500">Pendiente de configuracion.</p>
            </div>
        @endforeach
    </section>
</x-app-layout>
