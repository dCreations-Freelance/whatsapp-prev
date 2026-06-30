@php use App\Support\Settings\SettingsKeys; @endphp

<section id="recordatorios" class="rounded-xl border border-slate-200 bg-white shadow-sm">
    <header class="border-b border-slate-200 px-6 py-4">
        <h2 class="font-semibold text-slate-950">Recordatorios</h2>
        <p class="mt-1 text-sm text-slate-500">Horario de envio automatico y tiempo entre primer y segundo recordatorio.</p>
    </header>
    <form method="POST" action="{{ route('settings.reminders.update') }}" class="space-y-4 p-6">
        @csrf
        @method('PATCH')
        <div class="grid gap-4 md:grid-cols-3">
            <div>
                <label for="{{ SettingsKeys::REMINDERS_FIRST_HOUR }}" class="block text-xs font-medium text-slate-500">Primer recordatorio (HH:MM)</label>
                <input type="time" name="{{ SettingsKeys::REMINDERS_FIRST_HOUR }}" id="{{ SettingsKeys::REMINDERS_FIRST_HOUR }}" value="{{ old(SettingsKeys::REMINDERS_FIRST_HOUR, $reminders[SettingsKeys::REMINDERS_FIRST_HOUR]) }}" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <x-input-error :messages="$errors->get(SettingsKeys::REMINDERS_FIRST_HOUR)" class="mt-1" />
            </div>
            <div>
                <label for="{{ SettingsKeys::REMINDERS_SECOND_HOUR }}" class="block text-xs font-medium text-slate-500">Segundo recordatorio (HH:MM)</label>
                <input type="time" name="{{ SettingsKeys::REMINDERS_SECOND_HOUR }}" id="{{ SettingsKeys::REMINDERS_SECOND_HOUR }}" value="{{ old(SettingsKeys::REMINDERS_SECOND_HOUR, $reminders[SettingsKeys::REMINDERS_SECOND_HOUR]) }}" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <x-input-error :messages="$errors->get(SettingsKeys::REMINDERS_SECOND_HOUR)" class="mt-1" />
            </div>
            <div>
                <label for="{{ SettingsKeys::REMINDERS_GAP_HOURS }}" class="block text-xs font-medium text-slate-500">Horas hasta segundo recordatorio</label>
                <input type="number" min="1" max="12" name="{{ SettingsKeys::REMINDERS_GAP_HOURS }}" id="{{ SettingsKeys::REMINDERS_GAP_HOURS }}" value="{{ old(SettingsKeys::REMINDERS_GAP_HOURS, $reminders[SettingsKeys::REMINDERS_GAP_HOURS]) }}" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <x-input-error :messages="$errors->get(SettingsKeys::REMINDERS_GAP_HOURS)" class="mt-1" />
            </div>
        </div>
        <div class="flex justify-end">
            <button type="submit" class="rounded-lg bg-slate-950 px-4 py-1.5 text-sm font-medium text-white hover:bg-slate-800">Guardar recordatorios</button>
        </div>
    </form>
</section>
