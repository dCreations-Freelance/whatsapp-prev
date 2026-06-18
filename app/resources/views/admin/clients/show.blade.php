@php use Illuminate\Support\Str; @endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-end justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-950">{{ $client->name }}</h1>
                <p class="mt-1 text-sm text-slate-500">Detalle del cliente y su historial.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('clients.edit', $client) }}" class="inline-flex items-center rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Editar
                </a>
                <a href="{{ route('clients.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-900">&larr; Volver</a>
            </div>
        </div>
    </x-slot>

    @if (session('status'))
        <x-flash-message type="success" :message="session('status')" />
    @endif

    <div class="grid gap-6 xl:grid-cols-[1fr_1.5fr]">
        <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="font-semibold text-slate-950">Informacion del cliente</h2>
            </div>
            <dl class="divide-y divide-slate-100 px-5 py-3 text-sm">
                <div class="flex justify-between py-2">
                    <dt class="text-slate-500">Nombre</dt>
                    <dd class="font-medium text-slate-900">{{ $client->name }}</dd>
                </div>
                <div class="flex justify-between py-2">
                    <dt class="text-slate-500">Telefono</dt>
                    <dd class="font-medium text-slate-900">{{ $client->phone }}</dd>
                </div>
                <div class="flex justify-between py-2">
                    <dt class="text-slate-500">Chat ID</dt>
                    <dd class="font-medium text-slate-900">
                        @if ($client->provider_chat_id)
                            {{ $client->provider_chat_id }}
                        @else
                            <span class="text-slate-400">Sin vincular</span>
                        @endif
                    </dd>
                </div>
                <div class="flex justify-between py-2">
                    <dt class="text-slate-500">Dia de visita</dt>
                    <dd class="font-medium text-slate-900">{{ $days[$client->visit_day] ?? $client->visit_day }}</dd>
                </div>
                <div class="flex justify-between py-2">
                    <dt class="text-slate-500">Consentimiento</dt>
                    <dd>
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
                    </dd>
                </div>
                <div class="flex justify-between py-2">
                    <dt class="text-slate-500">Estado</dt>
                    <dd>
                        @if ($client->is_active)
                            <span class="inline-flex items-center gap-1 text-xs font-medium text-green-600">
                                <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span> Activo
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 text-xs font-medium text-slate-400">
                                <span class="h-1.5 w-1.5 rounded-full bg-slate-300"></span> Inactivo
                            </span>
                        @endif
                    </dd>
                </div>
                @if ($client->usual_order)
                    <div class="py-2">
                        <dt class="mb-1 text-slate-500">Pedido habitual</dt>
                        <dd class="text-slate-900">{{ $client->usual_order }}</dd>
                    </div>
                @endif
                @if ($client->notes)
                    <div class="py-2">
                        <dt class="mb-1 text-slate-500">Notas</dt>
                        <dd class="text-slate-900">{{ $client->notes }}</dd>
                    </div>
                @endif
                @if ($client->last_contacted_at)
                    <div class="flex justify-between py-2">
                        <dt class="text-slate-500">Ultimo contacto</dt>
                        <dd class="font-medium text-slate-900">{{ $client->last_contacted_at->format('d/m/Y H:i') }}</dd>
                    </div>
                @endif
                <div class="flex justify-between py-2">
                    <dt class="text-slate-500">Registrado</dt>
                    <dd class="font-medium text-slate-900">{{ $client->created_at->format('d/m/Y') }}</dd>
                </div>
            </dl>
        </section>

        <div class="space-y-6">
            <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="font-semibold text-slate-950">Pedidos recientes</h2>
                </div>
                @if ($client->orders->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-slate-100 text-left text-xs font-medium text-slate-500">
                                    <th class="px-4 py-3">Fecha</th>
                                    <th class="px-4 py-3">Estado</th>
                                    <th class="px-4 py-3">Fuente</th>
                                    <th class="px-4 py-3">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($client->orders as $order)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-3 text-slate-600">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                        <td class="px-4 py-3">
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
                                        <td class="px-4 py-3 text-slate-600">{{ $order->source }}</td>
                                        <td class="px-4 py-3">
                                            <a href="{{ route('orders.show', $order) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Ver</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-5 text-sm text-slate-500">Sin pedidos registrados.</div>
                @endif
            </section>

            <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="font-semibold text-slate-950">Mensajes recientes</h2>
                </div>
                @if ($client->messages->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-slate-100 text-left text-xs font-medium text-slate-500">
                                    <th class="px-4 py-3">Fecha</th>
                                    <th class="px-4 py-3">Canal</th>
                                    <th class="px-4 py-3">Direccion</th>
                                    <th class="px-4 py-3">Estado</th>
                                    <th class="px-4 py-3">Mensaje</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($client->messages as $msg)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-3 text-slate-600">{{ ($msg->sent_at ?? $msg->created_at)->format('d/m/Y H:i') }}</td>
                                        <td class="px-4 py-3 text-xs font-medium uppercase text-slate-500">{{ $msg->provider }}</td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center gap-1 text-xs font-medium {{ $msg->direction === 'outgoing' ? 'text-blue-600' : 'text-slate-600' }}">
                                                {{ $msg->direction === 'outgoing' ? 'Enviado' : 'Recibido' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-slate-600">{{ $msg->status ?? '--' }}</td>
                                        <td class="max-w-xs truncate px-4 py-3 text-slate-600">{{ $msg->body ? Str::limit($msg->body, 50) : ($msg->template_name ?? '--') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-5 text-sm text-slate-500">Sin mensajes registrados.</div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
