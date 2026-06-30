<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAISettingsRequest;
use App\Http\Requests\UpdateMessagingSettingsRequest;
use App\Http\Requests\UpdateRemindersSettingsRequest;
use App\Services\Settings\SettingsService;
use App\Support\Settings\SettingsKeys;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class SettingsController extends Controller implements HasMiddleware
{
    public function __construct(private readonly SettingsService $settings) {}

    public static function middleware(): array
    {
        return [
            new Middleware(function (Request $request, $next) {
                if ($request->user()?->role !== 'admin') {
                    abort(403, 'Solo los administradores pueden modificar la configuracion.');
                }

                return $next($request);
            }),
        ];
    }

    public function index(): View
    {
        $grouped = $this->settings->grouped();

        return view('admin.settings.index', [
            'reminders' => $grouped[SettingsKeys::GROUP_REMINDERS],
            'messaging' => $grouped[SettingsKeys::GROUP_MESSAGING],
            'whatsapp' => $grouped[SettingsKeys::GROUP_WHATSAPP],
            'telegram' => $grouped[SettingsKeys::GROUP_TELEGRAM],
            'ai' => $grouped[SettingsKeys::GROUP_AI],
            'sensitiveKeys' => SettingsKeys::SENSITIVE_KEYS,
        ]);
    }

    public function updateReminders(UpdateRemindersSettingsRequest $request): RedirectResponse
    {
        $this->settings->putMany($request->validated());

        return redirect()->route('settings.index', ['#recordatorios'])
            ->with('status', 'Horario de recordatorios actualizado.');
    }

    public function updateMessaging(UpdateMessagingSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $this->persist($validated, [
            SettingsKeys::MESSAGING_PROVIDER,
            SettingsKeys::WHATSAPP_PHONE_NUMBER_ID,
            SettingsKeys::WHATSAPP_BUSINESS_ACCOUNT_ID,
            SettingsKeys::WHATSAPP_VERIFY_TOKEN,
            SettingsKeys::WHATSAPP_APP_SECRET,
            SettingsKeys::WHATSAPP_API_VERSION,
            SettingsKeys::WHATSAPP_TEMPLATE_FIRST,
            SettingsKeys::WHATSAPP_TEMPLATE_SECOND,
            SettingsKeys::WHATSAPP_TEMPLATE_LANGUAGE,
            SettingsKeys::TELEGRAM_WEBHOOK_SECRET,
            SettingsKeys::TELEGRAM_PARSE_MODE,
        ]);

        $this->persistSensitive($validated, SettingsKeys::WHATSAPP_ACCESS_TOKEN);
        $this->persistSensitive($validated, SettingsKeys::TELEGRAM_BOT_TOKEN);

        return redirect()->route('settings.index', ['#mensajeria'])
            ->with('status', 'Configuracion de mensajeria actualizada.');
    }

    public function updateAI(UpdateAISettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $this->persist($validated, [
            SettingsKeys::AI_PROVIDER,
            SettingsKeys::AI_BASE_URL,
            SettingsKeys::AI_MODEL,
            SettingsKeys::AI_CONFIDENCE_THRESHOLD,
            SettingsKeys::AI_TIMEOUT,
            SettingsKeys::AI_TEMPERATURE,
            SettingsKeys::AI_MAX_OUTPUT_TOKENS,
            SettingsKeys::AI_HISTORY_SIZE,
        ]);

        $this->settings->put(
            SettingsKeys::AI_USE_RESPONSE_FORMAT,
            $request->boolean(SettingsKeys::AI_USE_RESPONSE_FORMAT)
        );

        $this->persistSensitive($validated, SettingsKeys::AI_API_KEY);

        return redirect()->route('settings.index', ['#ia'])
            ->with('status', 'Configuracion de IA actualizada.');
    }

    private function persist(array $validated, array $keys): void
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $validated)) {
                $this->settings->put($key, $validated[$key]);
            }
        }
    }

    private function persistSensitive(array $validated, string $key): void
    {
        if (! array_key_exists($key, $validated)) {
            return;
        }

        $value = $validated[$key];

        if ($value === null || trim((string) $value) === '') {
            return;
        }

        $this->settings->put($key, $value);
    }
}
