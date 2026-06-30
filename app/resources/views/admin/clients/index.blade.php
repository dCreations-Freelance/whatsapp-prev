<x-app-layout>
    <x-slot name="header">
        <div class="flex items-end justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-950">Clientes</h1>
                <p class="mt-1 text-sm text-slate-500">Gestion de clientes recurrentes.</p>
            </div>
            <a href="{{ route('clients.create') }}" class="inline-flex items-center rounded-lg bg-slate-950 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                + Nuevo cliente
            </a>
        </div>
    </x-slot>

    @if (session('status'))
        <x-flash-message type="success" :message="session('status')" />
    @endif

    <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-4">
            <form method="GET" class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="search" class="block text-xs font-medium text-slate-500">Buscar</label>
                    <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Nombre o telefono..." class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="visit_day" class="block text-xs font-medium text-slate-500">Dia de visita</label>
                    <select name="visit_day" id="visit_day" class="mt-1 block rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Todos</option>
                        @foreach ($days as $key => $label)
                            <option value="{{ $key }}" @selected(request('visit_day') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="consent_status" class="block text-xs font-medium text-slate-500">Consentimiento</label>
                    <select name="consent_status" id="consent_status" class="mt-1 block rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Todos</option>
                        <option value="pending" @selected(request('consent_status') === 'pending')>Pendiente</option>
                        <option value="approved" @selected(request('consent_status') === 'approved')>Aprobado</option>
                        <option value="denied" @selected(request('consent_status') === 'denied')>Denegado</option>
                    </select>
                </div>
                <div>
                    <label for="is_active" class="block text-xs font-medium text-slate-500">Estado</label>
                    <select name="is_active" id="is_active" class="mt-1 block rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Todos</option>
                        <option value="1" @selected(request('is_active') === '1')>Activo</option>
                        <option value="0" @selected(request('is_active') === '0')>Inactivo</option>
                    </select>
                </div>
                <div>
                    <label for="sort" class="block text-xs font-medium text-slate-500">Ordenar por</label>
                    <select name="sort" id="sort" class="mt-1 block rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @foreach ($sortOptions as $key => $label)
                            <option value="{{ $key }}" @selected(request('sort', 'name') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-1.5 text-sm text-slate-700">
                    <input type="hidden" name="missing_chat_id" value="0">
                    <input type="checkbox" name="missing_chat_id" value="1" @checked(request('missing_chat_id')) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    Sin chat_id
                </label>
                <div class="flex gap-2">
                    <button type="submit" class="rounded-lg bg-slate-950 px-4 py-1.5 text-sm font-medium text-white hover:bg-slate-800">Filtrar</button>
                    @if (request()->anyFilled(['search', 'visit_day', 'consent_status', 'is_active', 'sort', 'missing_chat_id']))
                        <a href="{{ route('clients.index') }}" class="rounded-lg border border-slate-200 px-4 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-50">Limpiar</a>
                    @endif
                </div>
            </form>
        </div>

        @if ($clients->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left text-xs font-medium text-slate-500">
                            <th class="px-5 py-4">Nombre</th>
                            <th class="px-5 py-4">Telefono</th>
                            <th class="px-5 py-4">Dia visita</th>
                            <th class="px-5 py-4">Consentimiento</th>
                            <th class="px-5 py-4">Estado</th>
                            <th class="px-5 py-4">Ultimo contacto</th>
                            <th class="px-5 py-4 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($clients as $client)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-4 font-medium text-slate-900">
                                    <a href="{{ route('clients.show', $client) }}" class="hover:underline">{{ $client->name }}</a>
                                </td>
                                <td class="px-5 py-4 text-slate-600">{{ $client->phone }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ $days[$client->visit_day] ?? $client->visit_day }}</td>
                                <td class="px-5 py-4">
                                    @switch($client->consent_status)
                                        @case('approved')
                                            <span class="inline-flex rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700">Aprobado</span>
                                            @break
                                        @case('denied')
                                            <span class="inline-flex rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700">Denegado</span>
                                            @break
                                        @default
                                            <span class="inline-flex rounded-full bg-yellow-100 px-2 py-0.5 text-xs font-medium text-yellow-700">Pendiente</span>
                                    @endswitch
                                </td>
                                <td class="px-5 py-4">
                                    @if ($client->is_active)
                                        <span class="inline-flex items-center gap-1 text-xs font-medium text-green-600">
                                            <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span> Activo
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-xs font-medium text-slate-400">
                                            <span class="h-1.5 w-1.5 rounded-full bg-slate-300"></span> Inactivo
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-slate-600">
                                    {{ $client->last_contacted_at?->format('d/m/Y H:i') ?? '—' }}
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="flex items-center justify-end gap-3">
                                        <a href="{{ route('clients.show', $client) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Ver</a>
                                        <a href="{{ route('clients.edit', $client) }}" class="text-sm font-medium text-slate-500 hover:text-slate-900">Editar</a>
                                        <form method="POST" action="{{ route('clients.toggle-active', $client) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-sm font-medium {{ $client->is_active ? 'text-red-500 hover:text-red-700' : 'text-green-500 hover:text-green-700' }}">
                                                {{ $client->is_active ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-4 py-3">
                {{ $clients->links() }}
            </div>
        @else
            <div class="p-8 text-center text-sm text-slate-500">
                @if (request()->anyFilled(['search', 'visit_day', 'consent_status', 'is_active', 'missing_chat_id']))
                    No se encontraron clientes con los filtros aplicados.
                @else
                    <p class="mb-3">Todavia no hay clientes registrados.</p>
                    <a href="{{ route('clients.create') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Crear el primer cliente</a>
                @endif
            </div>
        @endif
    </section>
</x-app-layout>
