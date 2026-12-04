<?php

namespace App\Http\Requests;

use App\Rules\Cnpj;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBusinessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('cnpj')) {
            $this->merge([
                'cnpj' => preg_replace('/\D/', '', (string) $this->input('cnpj')) ?? '',
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'cnpj' => [
                'required',
                'string',
                new Cnpj,
                Rule::unique('businesses', 'cnpj')->where(fn ($q) => $q->where('user_id', $this->user()?->id)),
            ],
            'opened_at' => ['required', 'date', 'before_or_equal:today'],
            'activity' => ['required', 'string', Rule::in(['comercio_industria', 'servicos', 'ambos'])],
        ];
    }
}
