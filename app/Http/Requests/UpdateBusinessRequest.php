<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBusinessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'opened_at' => ['required', 'date', 'before_or_equal:today'],
            'activity' => ['required', 'string', Rule::in(['comercio_industria', 'servicos', 'ambos'])],
        ];
    }
}
