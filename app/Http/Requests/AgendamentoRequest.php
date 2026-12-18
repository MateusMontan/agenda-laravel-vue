<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AgendamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cliente_id' => ['required', 'integer', 'exists:clientes,id'],
            'servico_id' => ['required', 'integer', Rule::exists('servicos', 'id')->where('ativo', true)],
            'dia' => ['required', 'date_format:Y-m-d'],
            'hora' => ['required', 'date_format:H:i'],
            'observacoes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['cliente_id' => 'cliente', 'servico_id' => 'serviço', 'dia' => 'data', 'observacoes' => 'observações'];
    }

    /** @return array{cliente_id: int, servico_id: int, inicio: string, observacoes: string|null} */
    public function dados(): array
    {
        return [
            'cliente_id' => (int) $this->validated('cliente_id'),
            'servico_id' => (int) $this->validated('servico_id'),
            'inicio' => $this->validated('dia').' '.$this->validated('hora'),
            'observacoes' => $this->validated('observacoes'),
        ];
    }
}
