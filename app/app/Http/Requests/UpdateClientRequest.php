<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', Rule::unique('clients', 'phone')->ignore($this->route('client')), 'regex:/^\+?[1-9]\d{6,14}$/'],
            'provider_chat_id' => ['nullable', 'string', 'max:255'],
            'visit_day' => ['required', 'string', 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday'],
            'usual_order' => ['nullable', 'string', 'max:65535'],
            'notes' => ['nullable', 'string', 'max:65535'],
            'consent_status' => ['required', 'string', 'in:pending,approved,denied'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'El telefono debe tener un formato valido internacional (ej. +34234567890).',
            'visit_day.in' => 'El dia de visita debe ser un dia valido de la semana.',
            'consent_status.in' => 'El estado de consentimiento debe ser pending, approved o denied.',
        ];
    }
}
