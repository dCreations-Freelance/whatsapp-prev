<x-app-layout>
    <x-slot name="header">
        <div class="flex items-end justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-950">Editar cliente</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $client->name }}</p>
            </div>
            <a href="{{ route('clients.show', $client) }}"
                class="text-sm font-medium text-slate-500 hover:text-slate-900">&larr; Volver al cliente</a>
        </div>
    </x-slot>

    <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <form method="POST" action="{{ route('clients.update', $client) }}" class="p-6 space-y-6">
            @csrf
            @method('PATCH')

            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <x-input-label for="name" value="Nombre" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $client->name)" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="phone" value="Telefono" />
                    <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full" :value="old('phone', $client->phone)" placeholder="+34234567890" required />
                    <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="provider_chat_id" value="Chat ID (Telegram u otro)" />
                    <x-text-input id="provider_chat_id" name="provider_chat_id" type="text" class="mt-1 block w-full"
                        :value="old('provider_chat_id', $client->provider_chat_id)" placeholder="Ej. 555111222" />
                    <p class="mt-1 text-xs text-slate-500">Opcional. ID numerico del chat de Telegram del cliente.</p>
                    <x-input-error :messages="$errors->get('provider_chat_id')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="visit_day" value="Dia fijo de visita/pedido" />
                    <select id="visit_day" name="visit_day"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        required>
                        <option value="">Seleccionar dia...</option>
                        @foreach ($days as $key => $label)
                            <option value="{{ $key }}" @selected(old('visit_day', $client->visit_day) === $key)>{{ $label }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('visit_day')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="consent_status" value="Consentimiento" />
                    <select id="consent_status" name="consent_status"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        required>
                        <option value="pending" @selected(old('consent_status', $client->consent_status) === 'pending')>
                            Pendiente</option>
                        <option value="approved" @selected(old('consent_status', $client->consent_status) === 'approved')>
                            Aprobado</option>
                        <option value="denied" @selected(old('consent_status', $client->consent_status) === 'denied')>
                            Denegado</option>
                    </select>
                    <x-input-error :messages="$errors->get('consent_status')" class="mt-1" />
                </div>

                <div class="md:col-span-2">
                    <x-input-label for="usual_order" value="Pedido habitual" />
                    <textarea id="usual_order" name="usual_order" rows="3"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('usual_order', $client->usual_order) }}</textarea>
                    <x-input-error :messages="$errors->get('usual_order')" class="mt-1" />
                </div>

                <div class="md:col-span-2">
                    <x-input-label for="notes" value="Notas" />
                    <textarea id="notes" name="notes" rows="3"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('notes', $client->notes) }}</textarea>
                    <x-input-error :messages="$errors->get('notes')" class="mt-1" />
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $client->is_active))
                        class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                    <x-input-label for="is_active" value="Cliente activo" />
                </div>
            </div>

            <div class="flex items-center gap-3 border-t border-slate-100 pt-6">
                <x-primary-button>Actualizar cliente</x-primary-button>
                <a href="{{ route('clients.show', $client) }}"
                    class="text-sm font-medium text-slate-500 hover:text-slate-900">Cancelar</a>
            </div>
        </form>
    </section>
</x-app-layout>