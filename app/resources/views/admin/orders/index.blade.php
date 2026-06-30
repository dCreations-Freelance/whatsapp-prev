@php use Illuminate\Support\Str; @endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-end justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-950">Pedidos pendientes</h1>
                <p class="mt-1 text-sm text-slate-500">Bandeja principal de revision humana.</p>
            </div>
            <span class="rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-700">
                {{ $orders->total() }} resultado{{ $orders->total() === 1 ? '' : 's' }}
            </span>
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
                    <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Cliente, telefono o mensaje..." class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="status" class="block text-xs font-medium text-slate-500">Estado</label>
                    <select name="status" id="status" class="mt-1 block rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="all" @selected(request('status') === 'all')>Todos</option>
                        @foreach ($statusLabels as $key => $label)
                            <option value="{{ $key }}" @selected(request('status', 'pending_review') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="source" class="block text-xs font-medium text-slate-500">Origen</label>
                    <select name="source" id="source" class="mt-1 block rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Todos</option>
                        @foreach ($sourceLabels as $key => $label)
                            <option value="{{ $key }}" @selected(request('source') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="date_from" class="block text-xs font-medium text-slate-500">Desde</label>
                    <input type="date" name="date_from" id="date_from" value="{{ request('date_from') }}" class="mt-1 block rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="date_to" class="block text-xs font-medium text-slate-500">Hasta</label>
                    <input type="date" name="date_to" id="date_to" value="{{ request('date_to') }}" class="mt-1 block rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="client_id" class="block text-xs font-medium text-slate-500">Cliente</label>
                    <select name="client_id" id="client_id" class="mt-1 block rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Todos</option>
                        @foreach ($clients as $clientOption)
                            <option value="{{ $clientOption->id }}" @selected((string) request('client_id') === (string) $clientOption->id)>{{ $clientOption->name }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($reviewers->isNotEmpty())
                    <div>
                        <label for="reviewed_by" class="block text-xs font-medium text-slate-500">Revisor</label>
                        <select name="reviewed_by" id="reviewed_by" class="mt-1 block rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Todos</option>
                            @foreach ($reviewers as $reviewer)
                                <option value="{{ $reviewer->id }}" @selected((string) request('reviewed_by') === (string) $reviewer->id)>{{ $reviewer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="flex gap-2">
                    <button type="submit" class="rounded-lg bg-slate-950 px-4 py-1.5 text-sm font-medium text-white hover:bg-slate-800">Filtrar</button>
                    @if (request()->anyFilled(['search', 'status', 'source', 'date_from', 'date_to', 'client_id', 'reviewed_by']))
                        <a href="{{ route('orders.index') }}" class="rounded-lg border border-slate-200 px-4 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-50">Limpiar</a>
                    @endif
                </div>
            </form>
        </div>

        @if ($orders->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left text-xs font-medium text-slate-500">
                            <th class="px-5 py-4">Cliente</th>
                            <th class="px-5 py-4">Mensaje recibido</th>
                            <th class="px-5 py-4">IA</th>
                            <th class="px-5 py-4">Estado</th>
                            <th class="px-5 py-4">Origen</th>
                            <th class="px-5 py-4">Revisor</th>
                            <th class="px-5 py-4">Fecha</th>
                            <th class="px-5 py-4 text-right">Accion</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($orders as $order)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-4">
                                    <a href="{{ route('clients.show', $order->client) }}" class="font-medium text-slate-900 hover:underline">{{ $order->client->name }}</a>
                                    <div class="text-xs text-slate-500">{{ $order->client->phone }}</div>
                                </td>
                                <td class="max-w-xs px-5 py-4 text-slate-600">{{ $order->original_message ? Str::limit($order->original_message, 80) : '--' }}</td>
                                <td class="max-w-xs px-5 py-4 text-slate-600">
                                    {{ $order->ai_summary ? Str::limit($order->ai_summary, 80) : 'Sin resumen' }}
                                    @if ($order->aiInterpretations->first()?->confidence !== null)
                                        <div class="mt-1 text-xs text-slate-400">Confianza: {{ number_format((float) $order->aiInterpretations->first()->confidence * 100, 1) }}%</div>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium
                                        @switch($order->status)
                                            @case('approved') bg-green-100 text-green-700 @break
                                            @case('doubtful') bg-yellow-100 text-yellow-700 @break
                                            @case('discarded') bg-red-100 text-red-700 @break
                                            @case('cancelled') bg-slate-100 text-slate-700 @break
                                            @default bg-blue-100 text-blue-700
                                        @endswitch
                                    ">{{ $statusLabels[$order->status] ?? $order->status }}</span>
                                </td>
                                <td class="px-5 py-4 text-slate-600">
                                    <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium uppercase text-slate-700">{{ $sourceLabels[$order->source] ?? $order->source ?? '—' }}</span>
                                </td>
                                <td class="px-5 py-4 text-slate-600">{{ $order->reviewer?->name ?? '—' }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('orders.show', $order) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
                                        {{ $order->status === 'pending_review' ? 'Revisar' : 'Ver' }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-4 py-3">
                {{ $orders->links() }}
            </div>
        @else
            <div class="p-8 text-center text-sm text-slate-500">
                @if (request()->anyFilled(['search', 'status', 'source', 'date_from', 'date_to', 'client_id', 'reviewed_by']))
                    No se encontraron pedidos con los filtros aplicados.
                @else
                    Todavia no hay pedidos pendientes de revision.
                @endif
            </div>
        @endif
    </section>
</x-app-layout>
