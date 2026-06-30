<?php

namespace App\Http\Requests;

use App\Support\Settings\SettingsKeys;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAISettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            SettingsKeys::AI_PROVIDER => ['required', 'string', 'max:64'],
            SettingsKeys::AI_BASE_URL => ['required', 'url', 'max:255'],
            SettingsKeys::AI_MODEL => ['required', 'string', 'max:128'],
            SettingsKeys::AI_API_KEY => ['nullable', 'string', 'max:512'],
            SettingsKeys::AI_CONFIDENCE_THRESHOLD => ['required', 'numeric', 'min:0', 'max:1'],
            SettingsKeys::AI_TIMEOUT => ['required', 'integer', 'min:1', 'max:120'],
            SettingsKeys::AI_TEMPERATURE => ['required', 'numeric', 'min:0', 'max:2'],
            SettingsKeys::AI_MAX_OUTPUT_TOKENS => ['required', 'integer', 'min:50', 'max:8000'],
            SettingsKeys::AI_HISTORY_SIZE => ['required', 'integer', 'min:0', 'max:50'],
            SettingsKeys::AI_USE_RESPONSE_FORMAT => ['sometimes', 'boolean'],
        ];
    }
}
