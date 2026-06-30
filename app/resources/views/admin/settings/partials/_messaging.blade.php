@php use App\Support\Settings\SettingsKeys; @endphp

<section id="mensajeria" class="rounded-xl border border-slate-200 bg-white shadow-sm">
    <header class="border-b border-slate-200 px-6 py-4">
        <h2 class="font-semibold text-slate-950">Mensajeria</h2>
        <p class="mt-1 text-sm text-slate-500">Proveedor activo y credenciales de WhatsApp y Telegram. Los campos sensibles se enmascaran; deja el campo vacio para mantener el valor actual.</p>
    </header>
    <form method="POST" action="{{ route('settings.messaging.update') }}" class="space-y-6 p-6">
        @csrf
        @method('PATCH')

        <div>
            <span class="block text-xs font-medium text-slate-500">Proveedor activo</span>
            <div class="mt-2 flex gap-4">
                @foreach (['whatsapp' => 'WhatsApp', 'telegram' => 'Telegram'] as $key => $label)
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="radio" name="{{ SettingsKeys::MESSAGING_PROVIDER }}" value="{{ $key }}" @checked(old(SettingsKeys::MESSAGING_PROVIDER, $messaging[SettingsKeys::MESSAGING_PROVIDER]) === $key) class="border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get(SettingsKeys::MESSAGING_PROVIDER)" class="mt-1" />
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">WhatsApp</h3>
                <p class="mt-1 text-xs text-slate-500">Credenciales de Meta WhatsApp Business Cloud API.</p>
            </div>
            <div class="md:col-span-2 grid gap-4 md:grid-cols-2">
                <div>
                    <label for="{{ SettingsKeys::WHATSAPP_PHONE_NUMBER_ID }}" class="block text-xs font-medium text-slate-500">Phone Number ID</label>
                    <input type="text" name="{{ SettingsKeys::WHATSAPP_PHONE_NUMBER_ID }}" id="{{ SettingsKeys::WHATSAPP_PHONE_NUMBER_ID }}" value="{{ old(SettingsKeys::WHATSAPP_PHONE_NUMBER_ID, $whatsapp[SettingsKeys::WHATSAPP_PHONE_NUMBER_ID]) }}" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="{{ SettingsKeys::WHATSAPP_BUSINESS_ACCOUNT_ID }}" class="block text-xs font-medium text-slate-500">Business Account ID</label>
                    <input type="text" name="{{ SettingsKeys::WHATSAPP_BUSINESS_ACCOUNT_ID }}" id="{{ SettingsKeys::WHATSAPP_BUSINESS_ACCOUNT_ID }}" value="{{ old(SettingsKeys::WHATSAPP_BUSINESS_ACCOUNT_ID, $whatsapp[SettingsKeys::WHATSAPP_BUSINESS_ACCOUNT_ID]) }}" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="{{ SettingsKeys::WHATSAPP_ACCESS_TOKEN }}" class="block text-xs font-medium text-slate-500">Access Token (actual: <span class="font-mono">{{ $whatsapp[SettingsKeys::WHATSAPP_ACCESS_TOKEN] ? str_repeat('*', max(0, strlen((string) $whatsapp[SettingsKeys::WHATSAPP_ACCESS_TOKEN]) - 4)).substr((string) $whatsapp[SettingsKeys::WHATSAPP_ACCESS_TOKEN], -4) : '—' }}</span>)</label>
                    <input type="password" name="{{ SettingsKeys::WHATSAPP_ACCESS_TOKEN }}" id="{{ SettingsKeys::WHATSAPP_ACCESS_TOKEN }}" placeholder="Dejar vacio para mantener" autocomplete="off" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="{{ SettingsKeys::WHATSAPP_VERIFY_TOKEN }}" class="block text-xs font-medium text-slate-500">Verify Token</label>
                    <input type="text" name="{{ SettingsKeys::WHATSAPP_VERIFY_TOKEN }}" id="{{ SettingsKeys::WHATSAPP_VERIFY_TOKEN }}" value="{{ old(SettingsKeys::WHATSAPP_VERIFY_TOKEN, $whatsapp[SettingsKeys::WHATSAPP_VERIFY_TOKEN]) }}" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="{{ SettingsKeys::WHATSAPP_APP_SECRET }}" class="block text-xs font-medium text-slate-500">App Secret (actual: <span class="font-mono">{{ $whatsapp[SettingsKeys::WHATSAPP_APP_SECRET] ? str_repeat('*', max(0, strlen((string) $whatsapp[SettingsKeys::WHATSAPP_APP_SECRET]) - 4)).substr((string) $whatsapp[SettingsKeys::WHATSAPP_APP_SECRET], -4) : '—' }}</span>)</label>
                    <input type="password" name="{{ SettingsKeys::WHATSAPP_APP_SECRET }}" id="{{ SettingsKeys::WHATSAPP_APP_SECRET }}" placeholder="Dejar vacio para mantener" autocomplete="off" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="{{ SettingsKeys::WHATSAPP_API_VERSION }}" class="block text-xs font-medium text-slate-500">API Version</label>
                    <input type="text" name="{{ SettingsKeys::WHATSAPP_API_VERSION }}" id="{{ SettingsKeys::WHATSAPP_API_VERSION }}" value="{{ old(SettingsKeys::WHATSAPP_API_VERSION, $whatsapp[SettingsKeys::WHATSAPP_API_VERSION]) }}" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="{{ SettingsKeys::WHATSAPP_TEMPLATE_FIRST }}" class="block text-xs font-medium text-slate-500">Plantilla primer recordatorio</label>
                    <input type="text" name="{{ SettingsKeys::WHATSAPP_TEMPLATE_FIRST }}" id="{{ SettingsKeys::WHATSAPP_TEMPLATE_FIRST }}" value="{{ old(SettingsKeys::WHATSAPP_TEMPLATE_FIRST, $whatsapp[SettingsKeys::WHATSAPP_TEMPLATE_FIRST]) }}" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="{{ SettingsKeys::WHATSAPP_TEMPLATE_SECOND }}" class="block text-xs font-medium text-slate-500">Plantilla segundo recordatorio</label>
                    <input type="text" name="{{ SettingsKeys::WHATSAPP_TEMPLATE_SECOND }}" id="{{ SettingsKeys::WHATSAPP_TEMPLATE_SECOND }}" value="{{ old(SettingsKeys::WHATSAPP_TEMPLATE_SECOND, $whatsapp[SettingsKeys::WHATSAPP_TEMPLATE_SECOND]) }}" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="{{ SettingsKeys::WHATSAPP_TEMPLATE_LANGUAGE }}" class="block text-xs font-medium text-slate-500">Idioma plantillas</label>
                    <input type="text" name="{{ SettingsKeys::WHATSAPP_TEMPLATE_LANGUAGE }}" id="{{ SettingsKeys::WHATSAPP_TEMPLATE_LANGUAGE }}" value="{{ old(SettingsKeys::WHATSAPP_TEMPLATE_LANGUAGE, $whatsapp[SettingsKeys::WHATSAPP_TEMPLATE_LANGUAGE]) }}" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">Telegram</h3>
                <p class="mt-1 text-xs text-slate-500">Credenciales del bot de Telegram.</p>
            </div>
            <div class="md:col-span-2 grid gap-4 md:grid-cols-2">
                <div>
                    <label for="{{ SettingsKeys::TELEGRAM_BOT_TOKEN }}" class="block text-xs font-medium text-slate-500">Bot Token (actual: <span class="font-mono">{{ $telegram[SettingsKeys::TELEGRAM_BOT_TOKEN] ? str_repeat('*', max(0, strlen((string) $telegram[SettingsKeys::TELEGRAM_BOT_TOKEN]) - 4)).substr((string) $telegram[SettingsKeys::TELEGRAM_BOT_TOKEN], -4) : '—' }}</span>)</label>
                    <input type="password" name="{{ SettingsKeys::TELEGRAM_BOT_TOKEN }}" id="{{ SettingsKeys::TELEGRAM_BOT_TOKEN }}" placeholder="Dejar vacio para mantener" autocomplete="off" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <x-input-error :messages="$errors->get(SettingsKeys::TELEGRAM_BOT_TOKEN)" class="mt-1" />
                </div>
                <div>
                    <label for="{{ SettingsKeys::TELEGRAM_WEBHOOK_SECRET }}" class="block text-xs font-medium text-slate-500">Webhook Secret</label>
                    <input type="text" name="{{ SettingsKeys::TELEGRAM_WEBHOOK_SECRET }}" id="{{ SettingsKeys::TELEGRAM_WEBHOOK_SECRET }}" value="{{ old(SettingsKeys::TELEGRAM_WEBHOOK_SECRET, $telegram[SettingsKeys::TELEGRAM_WEBHOOK_SECRET]) }}" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="{{ SettingsKeys::TELEGRAM_PARSE_MODE }}" class="block text-xs font-medium text-slate-500">Parse Mode</label>
                    <input type="text" name="{{ SettingsKeys::TELEGRAM_PARSE_MODE }}" id="{{ SettingsKeys::TELEGRAM_PARSE_MODE }}" value="{{ old(SettingsKeys::TELEGRAM_PARSE_MODE, $telegram[SettingsKeys::TELEGRAM_PARSE_MODE]) }}" placeholder="HTML, MarkdownV2, vacio" class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="rounded-lg bg-slate-950 px-4 py-1.5 text-sm font-medium text-white hover:bg-slate-800">Guardar mensajeria</button>
        </div>
    </form>
</section>
