@php use Illuminate\Support\Str; @endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-end justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-950">Mensajes</h1>
                <p class="mt-1 text-sm text-slate-500">Historial de comunicacion por mensajeria (WhatsApp y Telegram).</p>
            </div>
            <span class="rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-700">
                {{ $messages->total() }} resultado{{ $messages->total() === 1 ? '' : 's' }}
            </span>
        </div>
    </x-slot>

    <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-4">
            <form method="GET" class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="search" class="block text-xs font-medium text-slate-500">Buscar</label>
                    <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Cuerpo, plantilla o id..." class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="provider" class="block text-xs font-medium text-slate-500">Canal</label>
                    <select name="provider" id="provider" class="mt-1 block rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Todos</option>
                        @foreach ($providers as $key => $label)
                            <option value="{{ $key }}" @selected(request('provider') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="direction" class="block text-xs font-medium text-slate-500">Direccion</label>
                    <select name="direction" id="direction" class="mt-1 block rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Todas</option>
                        @foreach ($directions as $key => $label)
                            <option value="{{ $key }}" @selected(request('direction') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="block text-xs font-medium text-slate-500">Estado</label>
                    <select name="status" id="status" class="mt-1 block rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Todos</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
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
                <div>
                    <label for="date_from" class="block text-xs font-medium text-slate-500">Desde</label>
                    <input type="date" name="date_from" id="date_from" value="{{ request('date_from') }}" class="mt-1 block rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="date_to" class="block text-xs font-medium text-slate-500">Hasta</label>
                    <input type="date" name="date_to" id="date_to" value="{{ request('date_to') }}" class="mt-1 block rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="rounded-lg bg-slate-950 px-4 py-1.5 text-sm font-medium text-white hover:bg-slate-800">Filtrar</button>
                    @if (request()->anyFilled(['search', 'provider', 'direction', 'status', 'client_id', 'date_from', 'date_to']))
                        <a href="{{ route('messages.index') }}" class="rounded-lg border border-slate-200 px-4 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-50">Limpiar</a>
                    @endif
                </div>
            </form>
        </div>

        @if ($messages->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left text-xs font-medium text-slate-500">
                            <th class="px-5 py-4">Fecha</th>
                            <th class="px-5 py-4">Cliente</th>
                            <th class="px-5 py-4">Canal</th>
                            <th class="px-5 py-4">Direccion</th>
                            <th class="px-5 py-4">Estado</th>
                            <th class="px-5 py-4">Contenido</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($messages as $message)
                            <tr class="hover:bg-slate-50">
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $message->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td class="px-5 py-4">
                                    @if ($message->client)
                                        <a href="{{ route('clients.show', $message->client) }}" class="font-medium text-slate-900 hover:underline">{{ $message->client->name }}</a>
                                        <div class="text-xs text-slate-500">{{ $message->client->phone }}</div>
                                    @else
                                        <span class="text-slate-500">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium uppercase text-slate-700">{{ $message->provider }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <span @class([
                                        'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                        'bg-emerald-100 text-emerald-700' => $message->direction === 'incoming',
                                        'bg-slate-100 text-slate-700' => $message->direction === 'outgoing',
                                    ])>{{ $message->direction === 'incoming' ? 'Recibido' : 'Enviado' }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <span @class([
                                        'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                        'bg-green-100 text-green-700' => in_array($message->status, ['sent', 'delivered', 'read', 'received'], true),
                                        'bg-yellow-100 text-yellow-700' => in_array($message->status, ['pending_credentials', 'pending'], true),
                                        'bg-red-100 text-red-700' => in_array($message->status, ['error', 'failed', 'consent_denied', 'missing_chat_id'], true),
                                        'bg-slate-100 text-slate-700' => ! in_array($message->status, ['sent', 'delivered', 'read', 'received', 'pending_credentials', 'pending', 'error', 'failed', 'consent_denied', 'missing_chat_id'], true),
                                    ])>{{ $message->status }}</span>
                                </td>
                                <td class="max-w-md px-5 py-4 text-slate-600">
                                    @if ($message->body)
                                        <p>{{ Str::limit($message->body, 90) }}</p>
                                    @endif
                                    @if ($message->template_name)
                                        <p class="mt-1 text-xs text-slate-400">Plantilla: {{ $message->template_name }}</p>
                                    @endif
                                    @if ($message->error_message)
                                        <p class="mt-1 text-xs text-red-500">{{ $message->error_code }} — {{ Str::limit($message->error_message, 80) }}</p>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-4 py-3">
                {{ $messages->links() }}
            </div>
        @else
            <div class="p-8 text-center text-sm text-slate-500">
                @if (request()->anyFilled(['search', 'provider', 'direction', 'status', 'client_id', 'date_from', 'date_to']))
                    No se encontraron mensajes con los filtros aplicados.
                @else
                    Todavia no hay mensajes registrados.
                @endif
            </div>
        @endif
    </section>
</x-app-layout>
