<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ServicoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'min:2', 'max:80'],
            'duracao_minutos' => ['required', 'integer', 'min:5', 'max:480', 'multiple_of:5'],
            'preco' => ['required', 'numeric', 'min:0', 'max:100000'],
            'ativo' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['duracao_minutos' => 'duração', 'preco' => 'preço'];
    }

    /** @return array{nome: string, duracao_minutos: int, preco_centavos: int, ativo: bool} */
    public function dados(): array
    {
        return [
            'nome' => $this->validated('nome'),
            'duracao_minutos' => (int) $this->validated('duracao_minutos'),
            'preco_centavos' => (int) round($this->validated('preco') * 100),
            'ativo' => $this->boolean('ativo', true),
        ];
    }
}
