<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-950">Importar clientes</h1>
        <p class="mt-1 text-sm text-slate-500">Carga inicial desde Excel o CSV.</p>
    </x-slot>

    @if (session('import_result'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)">
            <div class="flex items-center gap-3">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-100">
                    <svg class="h-4 w-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-emerald-800">Importacion completada</p>
                    <p class="text-xs text-emerald-600">
                        {{ session('import_result.imported') }} clientes importados.
                        @if (session('import_result.errors') > 0)
                            {{ session('import_result.errors') }} errores.
                        @endif
                    </p>
                </div>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-5 shadow-sm">
            <div class="flex items-center gap-3">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-red-100">
                    <svg class="h-4 w-4 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-red-800">Error</p>
                    @foreach ($errors->all() as $error)
                        <p class="text-xs text-red-600">{{ $error }}</p>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    @if (!isset($preview))
        {{-- Step 1: Upload --}}
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-4">
                <h2 class="text-lg font-semibold text-slate-900">Subir archivo</h2>
                <p class="text-sm text-slate-500">Formatos aceptados: CSV, Excel (.xlsx, .xls). Maximo 10MB.</p>
            </div>

            <form action="{{ route('clients.import.preview') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label for="file" class="block text-sm font-medium text-slate-700 mb-1">Archivo</label>
                    <input
                        type="file"
                        name="file"
                        id="file"
                        accept=".csv,.xlsx,.xls"
                        class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100"
                    >
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <h3 class="text-sm font-medium text-slate-700 mb-2">Columnas esperadas</h3>
                    <div class="grid grid-cols-2 gap-2 text-xs text-slate-600">
                        <div><span class="font-medium">nombre*</span> - Nombre del cliente</div>
                        <div><span class="font-medium">telefono*</span> - Numero de WhatsApp</div>
                        <div><span class="font-medium">dia</span> - Dia de visita (lunes-domingo)</div>
                        <div><span class="font-medium">pedido</span> - Pedido habitual</div>
                        <div><span class="font-medium">notas</span> - Observaciones</div>
                    </div>
                    <p class="mt-2 text-xs text-slate-400">* Campos obligatorios</p>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                        <svg class="-ml-0.5 mr-1.5 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        Subir y previsualizar
                    </button>
                </div>
            </form>
        </section>
    @else
        {{-- Step 2: Preview --}}
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm" x-data="{ confirming: false }">
            <div class="mb-4">
                <h2 class="text-lg font-semibold text-slate-900">Vista previa</h2>
                <p class="text-sm text-slate-500">Revise los datos antes de confirmar la importacion.</p>
            </div>

            <div class="mb-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-center">
                    <p class="text-2xl font-bold text-slate-900">{{ $preview['total_rows'] }}</p>
                    <p class="text-xs text-slate-500">Total filas</p>
                </div>
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-center">
                    <p class="text-2xl font-bold text-emerald-700">{{ $preview['valid_rows'] }}</p>
                    <p class="text-xs text-emerald-600">Validas</p>
                </div>
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-center">
                    <p class="text-2xl font-bold text-amber-700">{{ $preview['duplicate_rows'] }}</p>
                    <p class="text-xs text-amber-600">Duplicadas</p>
                </div>
                <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-center">
                    <p class="text-2xl font-bold text-red-700">{{ $preview['error_rows'] }}</p>
                    <p class="text-xs text-red-600">Con errores</p>
                </div>
            </div>

            @if (count($preview['duplicates']) > 0)
                <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-4">
                    <h3 class="text-sm font-medium text-amber-800 mb-2">Telefonos duplicados</h3>
                    <div class="max-h-40 overflow-y-auto">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="border-b border-amber-200">
                                    <th class="py-1 text-left font-medium text-amber-700">Fila</th>
                                    <th class="py-1 text-left font-medium text-amber-700">Telefono</th>
                                    <th class="py-1 text-left font-medium text-amber-700">Razon</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($preview['duplicates'] as $dup)
                                    <tr class="border-b border-amber-100">
                                        <td class="py-1 text-amber-600">{{ $dup['row'] }}</td>
                                        <td class="py-1 text-amber-600">{{ $dup['phone'] }}</td>
                                        <td class="py-1 text-amber-600">{{ $dup['reason'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if (count($preview['errors']) > 0)
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4">
                    <h3 class="text-sm font-medium text-red-800 mb-2">Filas con errores</h3>
                    <div class="max-h-40 overflow-y-auto">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="border-b border-red-200">
                                    <th class="py-1 text-left font-medium text-red-700">Fila</th>
                                    <th class="py-1 text-left font-medium text-red-700">Datos</th>
                                    <th class="py-1 text-left font-medium text-red-700">Errores</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($preview['errors'] as $err)
                                    <tr class="border-b border-red-100">
                                        <td class="py-1 text-red-600">{{ $err['row'] }}</td>
                                        <td class="py-1 text-red-600">{{ $err['data']['name'] ?? '-' }} / {{ $err['data']['phone'] ?? '-' }}</td>
                                        <td class="py-1 text-red-600">{{ implode(', ', $err['errors']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if (count($preview['valid']) > 0)
                <div class="mb-4 rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <h3 class="text-sm font-medium text-slate-700 mb-2">Filas a importar ({{ count($preview['valid']) }})</h3>
                    <div class="max-h-60 overflow-y-auto">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="border-b border-slate-200">
                                    <th class="py-1 text-left font-medium text-slate-600">#</th>
                                    <th class="py-1 text-left font-medium text-slate-600">Nombre</th>
                                    <th class="py-1 text-left font-medium text-slate-600">Telefono</th>
                                    <th class="py-1 text-left font-medium text-slate-600">Dia</th>
                                    <th class="py-1 text-left font-medium text-slate-600">Pedido</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($preview['valid'] as $i => $row)
                                    <tr class="border-b border-slate-100">
                                        <td class="py-1 text-slate-500">{{ $i + 1 }}</td>
                                        <td class="py-1 text-slate-700">{{ $row['name'] ?? '' }}</td>
                                        <td class="py-1 text-slate-700">{{ $row['phone'] ?? '' }}</td>
                                        <td class="py-1 text-slate-700">{{ $row['visit_day'] ?? '' }}</td>
                                        <td class="py-1 text-slate-700">{{ $row['usual_order'] ?? '' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="flex items-center justify-between border-t border-slate-200 pt-4">
                <a href="{{ route('clients.import') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    Cancelar
                </a>

                @if (count($preview['valid']) > 0)
                    <button
                        type="button"
                        @click="confirming = true"
                        class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500"
                    >
                        <svg class="-ml-0.5 mr-1.5 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Confirmar importacion ({{ count($preview['valid']) }})
                    </button>
                @endif
            </div>

            {{-- Confirm modal --}}
            <div x-show="confirming" x-cloak class="relative z-50" x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
                <div class="fixed inset-0 bg-slate-900/50" @click="confirming = false"></div>
                <div class="fixed inset-0 overflow-y-auto">
                    <div class="flex min-h-full items-center justify-center p-4">
                        <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl" @click.away="confirming = false">
                            <h3 class="text-lg font-semibold text-slate-900">Confirmar importacion</h3>
                            <p class="mt-2 text-sm text-slate-500">
                                Se importaran <strong>{{ count($preview['valid']) }}</strong> clientes.
                                @if ($preview['duplicate_rows'] > 0)
                                    <br><strong>{{ $preview['duplicate_rows'] }}</strong> filas duplicadas seran omitidas.
                                @endif
                                @if ($preview['error_rows'] > 0)
                                    <br><strong>{{ $preview['error_rows'] }}</strong> filas con errores seran omitidas.
                                @endif
                            </p>
                            <p class="mt-2 text-xs text-slate-400">Esta accion no se puede deshacer.</p>

                            <div class="mt-5 flex justify-end gap-3">
                                <button type="button" @click="confirming = false" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                    Cancelar
                                </button>
                                <form action="{{ route('clients.import.confirm') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500">
                                        Si, importar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif
</x-app-layout>
