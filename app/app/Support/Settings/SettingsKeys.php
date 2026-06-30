<?php

namespace App\Support\Settings;

class SettingsKeys
{
    public const GROUP_REMINDERS = 'reminders';

    public const GROUP_MESSAGING = 'messaging';

    public const GROUP_WHATSAPP = 'whatsapp';

    public const GROUP_TELEGRAM = 'telegram';

    public const GROUP_AI = 'ai';

    public const REMINDERS_FIRST_HOUR = 'reminders_first_hour';

    public const REMINDERS_SECOND_HOUR = 'reminders_second_hour';

    public const REMINDERS_GAP_HOURS = 'reminders_gap_hours';

    public const MESSAGING_PROVIDER = 'messaging_default_provider';

    public const WHATSAPP_PHONE_NUMBER_ID = 'whatsapp_phone_number_id';

    public const WHATSAPP_BUSINESS_ACCOUNT_ID = 'whatsapp_business_account_id';

    public const WHATSAPP_ACCESS_TOKEN = 'whatsapp_access_token';

    public const WHATSAPP_VERIFY_TOKEN = 'whatsapp_verify_token';

    public const WHATSAPP_APP_SECRET = 'whatsapp_app_secret';

    public const WHATSAPP_API_VERSION = 'whatsapp_api_version';

    public const WHATSAPP_TEMPLATE_FIRST = 'whatsapp_templates_first_reminder';

    public const WHATSAPP_TEMPLATE_SECOND = 'whatsapp_templates_second_reminder';

    public const WHATSAPP_TEMPLATE_LANGUAGE = 'whatsapp_template_language';

    public const TELEGRAM_BOT_TOKEN = 'telegram_bot_token';

    public const TELEGRAM_WEBHOOK_SECRET = 'telegram_webhook_secret';

    public const TELEGRAM_PARSE_MODE = 'telegram_parse_mode';

    public const AI_PROVIDER = 'ai_provider';

    public const AI_BASE_URL = 'ai_base_url';

    public const AI_MODEL = 'ai_model';

    public const AI_API_KEY = 'ai_api_key';

    public const AI_CONFIDENCE_THRESHOLD = 'ai_confidence_threshold';

    public const AI_TIMEOUT = 'ai_timeout';

    public const AI_TEMPERATURE = 'ai_temperature';

    public const AI_MAX_OUTPUT_TOKENS = 'ai_max_output_tokens';

    public const AI_HISTORY_SIZE = 'ai_history_size';

    public const AI_USE_RESPONSE_FORMAT = 'ai_use_response_format';

    public const SENSITIVE_KEYS = [
        self::WHATSAPP_ACCESS_TOKEN,
        self::WHATSAPP_APP_SECRET,
        self::TELEGRAM_BOT_TOKEN,
        self::AI_API_KEY,
    ];

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function defaults(): array
    {
        return [
            self::GROUP_REMINDERS => [
                self::REMINDERS_FIRST_HOUR => config('preventa.reminders.first_hour', '09:00'),
                self::REMINDERS_SECOND_HOUR => config('preventa.reminders.second_hour', '14:00'),
                self::REMINDERS_GAP_HOURS => (int) config('preventa.reminders.gap_hours', 4),
            ],
            self::GROUP_MESSAGING => [
                self::MESSAGING_PROVIDER => config('services.messaging.default_provider', 'whatsapp'),
            ],
            self::GROUP_WHATSAPP => [
                self::WHATSAPP_PHONE_NUMBER_ID => config('services.whatsapp.phone_number_id'),
                self::WHATSAPP_BUSINESS_ACCOUNT_ID => config('services.whatsapp.business_account_id'),
                self::WHATSAPP_ACCESS_TOKEN => config('services.whatsapp.access_token'),
                self::WHATSAPP_VERIFY_TOKEN => config('services.whatsapp.verify_token'),
                self::WHATSAPP_APP_SECRET => config('services.whatsapp.app_secret'),
                self::WHATSAPP_API_VERSION => config('services.whatsapp.api_version', 'v20.0'),
                self::WHATSAPP_TEMPLATE_FIRST => config('services.whatsapp.templates.first_reminder', 'first_reminder'),
                self::WHATSAPP_TEMPLATE_SECOND => config('services.whatsapp.templates.second_reminder', 'second_reminder'),
                self::WHATSAPP_TEMPLATE_LANGUAGE => config('services.whatsapp.template_language', 'es_ES'),
            ],
            self::GROUP_TELEGRAM => [
                self::TELEGRAM_BOT_TOKEN => config('services.telegram.bot_token'),
                self::TELEGRAM_WEBHOOK_SECRET => config('services.telegram.webhook_secret'),
                self::TELEGRAM_PARSE_MODE => config('services.telegram.parse_mode', ''),
            ],
            self::GROUP_AI => [
                self::AI_PROVIDER => config('services.ai.provider', 'openai-compatible'),
                self::AI_BASE_URL => config('services.ai.base_url'),
                self::AI_MODEL => config('services.ai.model'),
                self::AI_API_KEY => config('services.ai.api_key'),
                self::AI_CONFIDENCE_THRESHOLD => (float) config('services.ai.confidence_threshold', 0.75),
                self::AI_TIMEOUT => (int) config('services.ai.timeout', 15),
                self::AI_TEMPERATURE => (float) config('services.ai.temperature', 0.2),
                self::AI_MAX_OUTPUT_TOKENS => (int) config('services.ai.max_output_tokens', 500),
                self::AI_HISTORY_SIZE => (int) config('services.ai.history_size', 5),
                self::AI_USE_RESPONSE_FORMAT => (bool) config('services.ai.use_response_format', true),
            ],
        ];
    }
}
