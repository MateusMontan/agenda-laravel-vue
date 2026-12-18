<?php

namespace Database\Factories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Cliente> */
class ClienteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => fake()->firstName().' '.fake()->lastName(),
            'telefone' => fake()->numerify(fake()->randomElement(['31', '11', '21', '41']).'9########'),
            'email' => fake()->optional(0.6)->safeEmail(),
            'observacoes' => null,
        ];
    }
}
