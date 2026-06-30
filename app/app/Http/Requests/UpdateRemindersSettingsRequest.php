<?php

namespace App\Http\Requests;

use App\Support\Settings\SettingsKeys;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRemindersSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            SettingsKeys::REMINDERS_FIRST_HOUR => ['required', 'date_format:H:i'],
            SettingsKeys::REMINDERS_SECOND_HOUR => ['required', 'date_format:H:i', 'different:'.SettingsKeys::REMINDERS_FIRST_HOUR],
            SettingsKeys::REMINDERS_GAP_HOURS => ['required', 'integer', 'min:1', 'max:12'],
        ];
    }

    public function messages(): array
    {
        return [
            'date_format' => 'El horario debe tener formato HH:MM.',
            'different' => 'El segundo recordatorio debe ser distinto del primero.',
        ];
    }
}
