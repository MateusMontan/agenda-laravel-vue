<?php

namespace Database\Factories;

use App\Enums\StatusAgendamento;
use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\Servico;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Agendamento> */
class AgendamentoFactory extends Factory
{
    public function definition(): array
    {
        $inicio = CarbonImmutable::tomorrow()->setTime(10, 0);

        return [
            'cliente_id' => Cliente::factory(),
            'servico_id' => Servico::factory(),
            'inicio' => $inicio,
            'fim' => $inicio->addMinutes(30),
            'status' => StatusAgendamento::Agendado,
            'preco_centavos' => 4000,
        ];
    }

    public function em(string $inicio, int $minutos = 30): static
    {
        $data = CarbonImmutable::parse($inicio);

        return $this->state(['inicio' => $data, 'fim' => $data->addMinutes($minutos)]);
    }
}
