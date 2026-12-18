<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nome' => trim(preg_replace('/\s+/', ' ', (string) $this->input('nome'))),
            // Guarda só os dígitos: "(31) 99999-8888" vira "31999998888".
            'telefone' => preg_replace('/\D/', '', (string) $this->input('telefone')),
            'email' => $this->filled('email') ? mb_strtolower(trim($this->input('email'))) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'min:2', 'max:100'],
            'telefone' => ['required', 'digits_between:10,11'],
            'email' => ['nullable', 'email', 'max:150'],
            'observacoes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['observacoes' => 'observações'];
    }
}
