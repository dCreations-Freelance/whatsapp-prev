<?php

namespace App\Http\Requests;

use App\Support\Settings\SettingsKeys;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMessagingSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            SettingsKeys::MESSAGING_PROVIDER => ['required', Rule::in(['whatsapp', 'telegram'])],

            SettingsKeys::WHATSAPP_PHONE_NUMBER_ID => ['nullable', 'string', 'max:64'],
            SettingsKeys::WHATSAPP_BUSINESS_ACCOUNT_ID => ['nullable', 'string', 'max:64'],
            SettingsKeys::WHATSAPP_ACCESS_TOKEN => ['nullable', 'string', 'max:512'],
            SettingsKeys::WHATSAPP_VERIFY_TOKEN => ['nullable', 'string', 'max:255'],
            SettingsKeys::WHATSAPP_APP_SECRET => ['nullable', 'string', 'max:255'],
            SettingsKeys::WHATSAPP_API_VERSION => ['required', 'string', 'max:16'],
            SettingsKeys::WHATSAPP_TEMPLATE_FIRST => ['required', 'string', 'max:128'],
            SettingsKeys::WHATSAPP_TEMPLATE_SECOND => ['required', 'string', 'max:128'],
            SettingsKeys::WHATSAPP_TEMPLATE_LANGUAGE => ['required', 'string', 'max:16'],

            SettingsKeys::TELEGRAM_BOT_TOKEN => ['nullable', 'string', 'max:255'],
            SettingsKeys::TELEGRAM_WEBHOOK_SECRET => ['nullable', 'string', 'max:255'],
            SettingsKeys::TELEGRAM_PARSE_MODE => ['nullable', 'string', 'max:32'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $provider = $this->input(SettingsKeys::MESSAGING_PROVIDER);

            if ($provider === 'telegram') {
                $token = trim((string) $this->input(SettingsKeys::TELEGRAM_BOT_TOKEN, ''));

                if ($token === '') {
                    $validator->errors()->add(
                        SettingsKeys::TELEGRAM_BOT_TOKEN,
                        'El token del bot de Telegram es obligatorio si Telegram es el proveedor activo.'
                    );
                }
            }
        });
    }
}
