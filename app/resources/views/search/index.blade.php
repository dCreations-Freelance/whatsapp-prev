<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-950">Busqueda</h1>
            <p class="mt-1 text-sm text-slate-500">Resultados para &quot;{{ $query }}&quot;.</p>
        </div>
    </x-slot>

    @if ($query === '')
        <div class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
            Escribe al menos un termino en la barra superior para buscar clientes o pedidos.
        </div>
    @else
        <div class="space-y-6">
            <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <header class="border-b border-slate-200 px-5 py-4">
                    <h2 class="font-semibold text-slate-950">Clientes ({{ $clients->count() }})</h2>
                </header>
                @if ($clients->isNotEmpty())
                    <ul class="divide-y divide-slate-100">
                        @foreach ($clients as $client)
                            <li class="px-5 py-3 text-sm">
                                <a href="{{ route('clients.show', $client) }}" class="font-medium text-slate-900 hover:underline">{{ $client->name }}</a>
                                <div class="text-xs text-slate-500">{{ $client->phone }}</div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="p-5 text-sm text-slate-500">Sin coincidencias en clientes.</div>
                @endif
            </section>

            <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <header class="border-b border-slate-200 px-5 py-4">
                    <h2 class="font-semibold text-slate-950">Pedidos ({{ $orders->count() }})</h2>
                </header>
                @if ($orders->isNotEmpty())
                    <ul class="divide-y divide-slate-100">
                        @foreach ($orders as $order)
                            <li class="px-5 py-3 text-sm">
                                <a href="{{ route('orders.show', $order) }}" class="font-medium text-slate-900 hover:underline">#{{ $order->id }} — {{ $order->client?->name ?? 'Cliente eliminado' }}</a>
                                <div class="text-xs text-slate-500">{{ ucfirst($order->status) }} · {{ $order->created_at->format('d/m/Y H:i') }}</div>
                                @if ($order->ai_summary)
                                    <div class="mt-1 text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($order->ai_summary, 120) }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="p-5 text-sm text-slate-500">Sin coincidencias en pedidos.</div>
                @endif
            </section>
        </div>
    @endif
</x-app-layout>
