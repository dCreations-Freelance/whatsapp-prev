@php use Illuminate\Support\Str; @endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-end justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-950">Dashboard</h1>
                <p class="mt-1 text-sm text-slate-500">Resumen operativo del {{ $metrics['current_day_label'] }} — {{ $metrics['generated_at']->format('d/m/Y H:i') }}.</p>
            </div>
            <a href="{{ route('orders.index') }}" class="rounded-lg bg-slate-950 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                Ver pedidos pendientes
            </a>
        </div>
    </x-slot>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @php
            $tiles = [
                ['label' => 'Recordatorios enviados hoy', 'value' => $metrics['reminders_sent_today'], 'accent' => 'indigo'],
                ['label' => 'Clientes pendientes hoy', 'value' => $metrics['pending_clients_today'], 'accent' => 'sky'],
                ['label' => 'Respuestas recibidas hoy', 'value' => $metrics['responses_today'], 'accent' => 'emerald'],
                ['label' => 'Pedidos pendientes de revision', 'value' => $metrics['orders_pending_review'], 'accent' => 'amber'],
                ['label' => 'Pedidos revisados hoy', 'value' => $metrics['orders_reviewed_today'], 'accent' => 'green'],
                ['label' => 'Errores de WhatsApp hoy', 'value' => $metrics['whatsapp_errors_today'], 'accent' => 'red'],
            ];
        @endphp

        @foreach ($tiles as $tile)
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">{{ $tile['label'] }}</p>
                <p @class([
                    'mt-3 text-3xl font-semibold',
                    'text-slate-950' => ! in_array($tile['accent'], ['red', 'amber'], true),
                    'text-red-600' => $tile['accent'] === 'red',
                    'text-amber-600' => $tile['accent'] === 'amber',
                ])>{{ number_format($tile['value']) }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1.4fr_1fr]">
        <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h2 class="font-semibold text-slate-950">Pedidos pendientes de revision</h2>
                <a href="{{ route('orders.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Ver todos</a>
            </div>
            @if ($recentOrders->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-100 text-left text-xs font-medium text-slate-500">
                                <th class="px-5 py-3">Cliente</th>
                                <th class="px-5 py-3">Mensaje</th>
                                <th class="px-5 py-3">Fecha</th>
                                <th class="px-5 py-3 text-right">Accion</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($recentOrders as $row)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-3 font-medium text-slate-900">
                                        @if ($row['client'])
                                            <a href="{{ route('clients.show', $row['client']) }}" class="hover:underline">{{ $row['client']->name }}</a>
                                            <div class="text-xs text-slate-500">{{ $row['client']->phone }}</div>
                                        @else
                                            <span class="text-slate-500">Cliente eliminado</span>
                                        @endif
                                    </td>
                                    <td class="max-w-xs px-5 py-3 text-slate-600">{{ $row['order']->original_message ? Str::limit($row['order']->original_message, 60) : '--' }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $row['order']->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <a href="{{ route('orders.show', $row['order']) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Revisar</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-6 text-sm text-slate-500">No hay pedidos pendientes en este momento.</div>
            @endif
        </section>

        <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h2 class="font-semibold text-slate-950">Actividad reciente</h2>
                <a href="{{ route('messages.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Ver mensajes</a>
            </div>
            @if ($recentMessages->isNotEmpty())
                <ul class="divide-y divide-slate-100">
                    @foreach ($recentMessages as $message)
                        <li class="px-5 py-3 text-sm">
                            <div class="flex items-center justify-between">
                                <span class="font-medium text-slate-900">{{ $message->client?->name ?? 'Cliente eliminado' }}</span>
                                <span class="text-xs text-slate-500">{{ $message->created_at?->format('d/m/Y H:i') }}</span>
                            </div>
                            <div class="mt-1 flex items-center gap-2 text-xs text-slate-500">
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 font-medium uppercase text-slate-700">{{ $message->provider }}</span>
                                <span class="rounded-full px-2 py-0.5 font-medium {{ $message->direction === 'incoming' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700' }}">{{ $message->direction === 'incoming' ? 'Recibido' : 'Enviado' }}</span>
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-700">{{ $message->status }}</span>
                            </div>
                            <p class="mt-1 truncate text-slate-600">{{ $message->body ? Str::limit($message->body, 80) : ($message->template_name ?? '—') }}</p>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="p-6 text-sm text-slate-500">Sin actividad registrada todavia.</div>
            @endif
        </section>
    </div>
</x-app-layout>
