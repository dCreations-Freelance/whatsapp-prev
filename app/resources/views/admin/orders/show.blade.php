<x-app-layout>
    <x-slot name="header">
        <div class="flex items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-950">Revision de pedido / {{ $order->client->name }}</h1>
                <p class="mt-1 text-sm text-slate-500">Pedido generado para validacion humana antes de cualquier gestion.</p>
            </div>
            <a href="{{ route('orders.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-900">&larr; Volver a pedidos</a>
        </div>
    </x-slot>

    @if (session('status'))
        <x-flash-message type="success" :message="session('status')" />
    @endif

    <div class="grid gap-6 xl:grid-cols-[1fr_1.4fr]">
        <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="font-semibold text-slate-950">Contexto del cliente</h2>
            </div>
            <dl class="divide-y divide-slate-100 px-5 py-3 text-sm">
                <div class="flex justify-between py-2">
                    <dt class="text-slate-500">Nombre</dt>
                    <dd class="font-medium text-slate-900">{{ $order->client->name }}</dd>
                </div>
                <div class="flex justify-between py-2">
                    <dt class="text-slate-500">Telefono</dt>
                    <dd class="font-medium text-slate-900">{{ $order->client->phone }}</dd>
                </div>
                <div class="flex justify-between py-2">
                    <dt class="text-slate-500">Dia visita</dt>
                    <dd class="font-medium text-slate-900">{{ $days[$order->client->visit_day] ?? $order->client->visit_day }}</dd>
                </div>
                <div class="py-2">
                    <dt class="mb-1 text-slate-500">Pedido habitual</dt>
                    <dd class="whitespace-pre-line text-slate-900">{{ $order->client->usual_order ?: '--' }}</dd>
                </div>
                @if ($order->client->notes)
                    <div class="py-2">
                        <dt class="mb-1 text-slate-500">Notas cliente</dt>
                        <dd class="whitespace-pre-line text-slate-900">{{ $order->client->notes }}</dd>
                    </div>
                @endif
            </dl>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="font-semibold text-slate-950">Mensaje original</h2>
            </div>
            <div class="space-y-4 p-5 text-sm">
                <div class="rounded-lg bg-slate-50 p-4 text-slate-800">
                    <p class="whitespace-pre-line">{{ $order->original_message ?: 'Sin mensaje original registrado.' }}</p>
                </div>
                <dl class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Fuente</dt>
                        <dd class="mt-1 text-slate-900">{{ $order->source }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Creado</dt>
                        <dd class="mt-1 text-slate-900">{{ $order->created_at->format('d/m/Y H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Estado</dt>
                        <dd class="mt-1">
                            <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium
                                @switch($order->status)
                                    @case('approved') bg-green-100 text-green-700 @break
                                    @case('doubtful') bg-yellow-100 text-yellow-700 @break
                                    @case('discarded') bg-red-100 text-red-700 @break
                                    @case('cancelled') bg-slate-100 text-slate-700 @break
                                    @default bg-blue-100 text-blue-700
                                @endswitch
                            ">{{ $statusLabels[$order->status] ?? $order->status }}</span>
                        </dd>
                    </div>
                </dl>
                @if ($order->reviewer)
                    <p class="text-xs text-slate-500">Revisado por {{ $order->reviewer->name }} el {{ $order->reviewed_at?->format('d/m/Y H:i') }}.</p>
                @endif
            </div>
        </section>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_1.4fr]">
        <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="font-semibold text-slate-950">Interpretacion IA</h2>
            </div>
            <div class="space-y-4 p-5 text-sm">
                @php $interpretation = $order->aiInterpretations->first(); @endphp
                <dl class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Intencion</dt>
                        <dd class="mt-1 text-slate-900">{{ $interpretation?->intent ?? '--' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Confianza</dt>
                        <dd class="mt-1 text-slate-900">{{ $interpretation?->confidence !== null ? number_format((float) $interpretation->confidence * 100, 1).'%' : '--' }}</dd>
                    </div>
                </dl>

                <div>
                    <h3 class="text-xs font-medium text-slate-500">Resumen</h3>
                    <p class="mt-1 whitespace-pre-line text-slate-900">{{ $order->ai_summary ?: 'Sin resumen IA.' }}</p>
                </div>

                <div>
                    <h3 class="text-xs font-medium text-slate-500">Pedido interpretado</h3>
                    <pre class="mt-1 overflow-x-auto rounded-lg bg-slate-950 p-4 text-xs text-slate-100">{{ $order->interpreted_order ? json_encode($order->interpreted_order, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '--' }}</pre>
                </div>

                @if ($interpretation?->warnings)
                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-amber-800">
                        <h3 class="text-xs font-semibold">Avisos</h3>
                        <pre class="mt-1 whitespace-pre-wrap text-xs">{{ json_encode($interpretation->warnings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                @endif
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="font-semibold text-slate-950">Pedido final editable</h2>
            </div>
            <div class="p-5">
                <form id="order-review-form" method="POST" action="{{ route('orders.update', $order) }}" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="final_order" class="block text-sm font-medium text-slate-700">Pedido final</label>
                        <textarea name="final_order" id="final_order" rows="9" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('final_order', $suggestedFinalOrder) }}</textarea>
                        <x-input-error :messages="$errors->get('final_order')" class="mt-2" />
                    </div>
                    <div>
                        <label for="human_notes" class="block text-sm font-medium text-slate-700">Notas internas</label>
                        <textarea name="human_notes" id="human_notes" rows="4" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('human_notes', $order->human_notes) }}</textarea>
                        <x-input-error :messages="$errors->get('human_notes')" class="mt-2" />
                    </div>
                </form>

                <div class="mt-5 flex flex-wrap justify-between gap-3 border-t border-slate-100 pt-5">
                    <button type="submit" form="order-review-form" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Guardar cambios</button>
                    <div class="flex flex-wrap gap-2">
                        <button type="submit" form="order-review-form" formaction="{{ route('orders.discard', $order) }}" class="rounded-lg border border-red-200 px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50">Descartar</button>
                        <button type="submit" form="order-review-form" formaction="{{ route('orders.mark-doubtful', $order) }}" class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-500">Marcar dudoso</button>
                        <button type="submit" form="order-review-form" formaction="{{ route('orders.approve', $order) }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-500">Aprobar pedido</button>
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-app-layout>
