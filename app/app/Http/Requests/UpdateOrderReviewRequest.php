<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'final_order' => ['nullable', 'string', 'max:65535'],
            'human_notes' => ['nullable', 'string', 'max:65535'],
        ];
    }
}
