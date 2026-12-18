<?php

namespace App\Http\Resources;

use App\Models\Agendamento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Agendamento */
class AgendamentoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cliente_id' => $this->cliente_id,
            'servico_id' => $this->servico_id,
            'inicio' => $this->inicio->format('Y-m-d\TH:i:s'),
            'fim' => $this->fim->format('Y-m-d\TH:i:s'),
            'data' => $this->inicio->format('Y-m-d'),
            'hora' => $this->inicio->format('H:i'),
            'hora_fim' => $this->fim->format('H:i'),
            'status' => $this->status->value,
            'status_rotulo' => $this->status->rotulo(),
            'preco_centavos' => $this->preco_centavos,
            'observacoes' => $this->observacoes,
            'cliente' => $this->cliente->only(['id', 'nome', 'telefone']),
            'servico' => $this->servico->only(['id', 'nome', 'duracao_minutos']),
        ];
    }
}
