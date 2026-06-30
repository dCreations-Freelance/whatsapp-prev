<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-950">Configuracion</h1>
            <p class="mt-1 text-sm text-slate-500">Parametros operativos editables del sistema.</p>
        </div>
    </x-slot>

    @if (session('status'))
        <x-flash-message type="success" :message="session('status')" />
    @endif

    <div class="space-y-6">
        @include('admin.settings.partials._reminders', ['reminders' => $reminders, 'sensitiveKeys' => $sensitiveKeys])
        @include('admin.settings.partials._messaging', ['messaging' => $messaging, 'whatsapp' => $whatsapp, 'telegram' => $telegram, 'sensitiveKeys' => $sensitiveKeys])
        @include('admin.settings.partials._ai', ['ai' => $ai, 'sensitiveKeys' => $sensitiveKeys])
    </div>
</x-app-layout>
