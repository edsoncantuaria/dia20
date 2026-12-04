<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReminderPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'remind_7d' => ['sometimes', 'boolean'],
            'remind_3d' => ['sometimes', 'boolean'],
            'remind_on_day' => ['sometimes', 'boolean'],
        ];
    }
}
