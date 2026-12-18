<?php

namespace Database\Factories;

use App\Models\Servico;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Servico> */
class ServicoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => fake()->randomElement(['Corte', 'Barba', 'Corte + barba', 'Sobrancelha', 'Pigmentação']),
            'duracao_minutos' => 30,
            'preco_centavos' => 4000,
            'ativo' => true,
        ];
    }
}
