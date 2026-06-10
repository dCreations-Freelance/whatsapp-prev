<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-950">Logs</h1>
                <p class="mt-1 text-sm text-slate-500">Consulta rapida de los ultimos eventos registrados por Laravel.
                </p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-500">
                {{ $logPath }}
            </div>
        </div>
    </x-slot>

    <section class="mb-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('logs.index') }}"
            class="grid gap-4 lg:grid-cols-[180px_1fr_140px_auto] lg:items-end">
            <div>
                <label for="level" class="block text-sm font-medium text-slate-700">Nivel</label>
                <select id="level" name="level"
                    class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-slate-900 focus:ring-slate-900">
                    <option value="">Todos</option>
                    @foreach ($levels as $level)
                        <option value="{{ $level }}" @selected(($filters['level'] ?? '') === $level)>{{ strtoupper($level) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="search" class="block text-sm font-medium text-slate-700">Buscar</label>
                <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" type="search"
                    placeholder="Texto, excepcion, ruta..."
                    class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-slate-900 focus:ring-slate-900">
            </div>

            <div>
                <label for="limit" class="block text-sm font-medium text-slate-700">Lineas</label>
                <select id="limit" name="limit"
                    class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-slate-900 focus:ring-slate-900">
                    @foreach ([100, 300, 500, 1000] as $option)
                        <option value="{{ $option }}" @selected($limit === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-2">
                <button type="submit"
                    class="inline-flex items-center justify-center rounded-lg bg-slate-950 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                    Filtrar
                </button>
                <a href="{{ route('logs.index') }}"
                    class="inline-flex items-center justify-center rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">
                    Limpiar
                </a>
            </div>
        </form>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <div>
                <h2 class="font-semibold text-slate-950">Eventos recientes</h2>
                <p class="mt-1 text-sm text-white">Mostrando {{ $entries->count() }} resultado(s) sobre las ultimas
                    {{ $limit }} lineas.</p>
            </div>
        </div>

        @if (!$logExists)
            <div class="p-8 text-center text-sm text-slate-500">
                Todavia no existe el archivo de log.
            </div>
        @elseif ($entries->isEmpty())
            <div class="p-8 text-center text-sm text-slate-500">
                No hay eventos que coincidan con los filtros actuales.
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($entries as $entry)
                    @php
                        $levelClasses = match ($entry['level']) {
                            'emergency', 'alert', 'critical', 'error' => 'bg-red-100 text-red-700',
                            'warning' => 'bg-amber-100 text-amber-700',
                            'notice', 'info' => 'bg-blue-100 text-blue-700',
                            'debug' => 'bg-slate-100 text-slate-600',
                            default => 'bg-slate-100 text-slate-500',
                        };
                    @endphp

                    <article class="px-5 py-4 hover:bg-slate-50">
                        <div class="mb-2 flex flex-wrap items-center gap-2 text-xs">
                            <span class="inline-flex rounded-full px-2 py-0.5 font-semibold {{ $levelClasses }}">
                                {{ strtoupper($entry['level'] ?? 'trace') }}
                            </span>
                            @if ($entry['date'])
                                <span class="font-mono text-slate-500">{{ $entry['date'] }}</span>
                            @endif
                            @if ($entry['environment'])
                                <span
                                    class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-500">{{ $entry['environment'] }}</span>
                            @endif
                        </div>
                        <pre
                            class="whitespace-pre-wrap break-words rounded-lg bg-slate-950 px-4 py-3 text-xs leading-6 text-slate-100">{{ $entry['message'] }}</pre>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</x-app-layout>