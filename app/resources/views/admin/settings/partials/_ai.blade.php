@php use App\Support\Settings\SettingsKeys; @endphp

<section id="ia" class="rounded-xl border border-slate-200 bg-white shadow-sm">
    <header class="border-b border-slate-200 px-6 py-4">
        <h2 class="font-semibold text-slate-950">IA</h2>
        <p class="mt-1 text-sm text-slate-500">Proveedor, endpoint, modelo y parametros de generacion. Compatible con cualquier API estilo OpenAI Chat Completions.</p>
    </header>
    <form method="POST" action="{{ route('settings.ai.update') }}" class="space-y-4 p-6">
        @csrf
        @method('PATCH')
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label for="{{ SettingsKeys::AI_PROVIDER }}" class="block text-xs font-medium text-slate-500">Proveedor</label>
                <input type="text" name="{{ SettingsKeys::AI_PROVIDER }}" id="{{ SettingsKeys::AI_PROVIDER }}" value="{{ old(SettingsKeys::AI_PROVIDER, $ai[SettingsKeys::AI_PROVIDER]) }}" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div>
                <label for="{{ SettingsKeys::AI_MODEL }}" class="block text-xs font-medium text-slate-500">Modelo</label>
                <input type="text" name="{{ SettingsKeys::AI_MODEL }}" id="{{ SettingsKeys::AI_MODEL }}" value="{{ old(SettingsKeys::AI_MODEL, $ai[SettingsKeys::AI_MODEL]) }}" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div class="md:col-span-2">
                <label for="{{ SettingsKeys::AI_BASE_URL }}" class="block text-xs font-medium text-slate-500">Base URL</label>
                <input type="url" name="{{ SettingsKeys::AI_BASE_URL }}" id="{{ SettingsKeys::AI_BASE_URL }}" value="{{ old(SettingsKeys::AI_BASE_URL, $ai[SettingsKeys::AI_BASE_URL]) }}" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div class="md:col-span-2">
                <label for="{{ SettingsKeys::AI_API_KEY }}" class="block text-xs font-medium text-slate-500">API Key (actual: <span class="font-mono">{{ $ai[SettingsKeys::AI_API_KEY] ? str_repeat('*', max(0, strlen((string) $ai[SettingsKeys::AI_API_KEY]) - 4)).substr((string) $ai[SettingsKeys::AI_API_KEY], -4) : '—' }}</span>)</label>
                <input type="password" name="{{ SettingsKeys::AI_API_KEY }}" id="{{ SettingsKeys::AI_API_KEY }}" placeholder="Dejar vacio para mantener" autocomplete="off" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div>
                <label for="{{ SettingsKeys::AI_CONFIDENCE_THRESHOLD }}" class="block text-xs font-medium text-slate-500">Umbral confianza (0-1)</label>
                <input type="number" step="0.01" min="0" max="1" name="{{ SettingsKeys::AI_CONFIDENCE_THRESHOLD }}" id="{{ SettingsKeys::AI_CONFIDENCE_THRESHOLD }}" value="{{ old(SettingsKeys::AI_CONFIDENCE_THRESHOLD, $ai[SettingsKeys::AI_CONFIDENCE_THRESHOLD]) }}" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div>
                <label for="{{ SettingsKeys::AI_TEMPERATURE }}" class="block text-xs font-medium text-slate-500">Temperatura (0-2)</label>
                <input type="number" step="0.05" min="0" max="2" name="{{ SettingsKeys::AI_TEMPERATURE }}" id="{{ SettingsKeys::AI_TEMPERATURE }}" value="{{ old(SettingsKeys::AI_TEMPERATURE, $ai[SettingsKeys::AI_TEMPERATURE]) }}" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div>
                <label for="{{ SettingsKeys::AI_TIMEOUT }}" class="block text-xs font-medium text-slate-500">Timeout (segundos)</label>
                <input type="number" min="1" max="120" name="{{ SettingsKeys::AI_TIMEOUT }}" id="{{ SettingsKeys::AI_TIMEOUT }}" value="{{ old(SettingsKeys::AI_TIMEOUT, $ai[SettingsKeys::AI_TIMEOUT]) }}" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div>
                <label for="{{ SettingsKeys::AI_MAX_OUTPUT_TOKENS }}" class="block text-xs font-medium text-slate-500">Max tokens salida</label>
                <input type="number" min="50" max="8000" name="{{ SettingsKeys::AI_MAX_OUTPUT_TOKENS }}" id="{{ SettingsKeys::AI_MAX_OUTPUT_TOKENS }}" value="{{ old(SettingsKeys::AI_MAX_OUTPUT_TOKENS, $ai[SettingsKeys::AI_MAX_OUTPUT_TOKENS]) }}" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div>
                <label for="{{ SettingsKeys::AI_HISTORY_SIZE }}" class="block text-xs font-medium text-slate-500">Tamano historial (mensajes)</label>
                <input type="number" min="0" max="50" name="{{ SettingsKeys::AI_HISTORY_SIZE }}" id="{{ SettingsKeys::AI_HISTORY_SIZE }}" value="{{ old(SettingsKeys::AI_HISTORY_SIZE, $ai[SettingsKeys::AI_HISTORY_SIZE]) }}" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div class="flex items-end pb-1">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="hidden" name="{{ SettingsKeys::AI_USE_RESPONSE_FORMAT }}" value="0">
                    <input type="checkbox" name="{{ SettingsKeys::AI_USE_RESPONSE_FORMAT }}" value="1" @checked(old(SettingsKeys::AI_USE_RESPONSE_FORMAT, (bool) $ai[SettingsKeys::AI_USE_RESPONSE_FORMAT])) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    Forzar JSON de respuesta
                </label>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="rounded-lg bg-slate-950 px-4 py-1.5 text-sm font-medium text-white hover:bg-slate-800">Guardar IA</button>
        </div>
    </form>
</section>
