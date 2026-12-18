<?php

namespace Database\Seeders;

use App\Enums\StatusAgendamento;
use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\Servico;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/** Dados fictícios para demonstração: uma barbearia com 3 semanas de agenda. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Usuário Demonstração',
            'email' => 'demo@exemplo.com',
            'password' => 'demo1234',
        ]);

        $servicos = collect([
            ['Corte', 30, 4000],
            ['Barba', 30, 3000],
            ['Corte + barba', 60, 6000],
            ['Sobrancelha', 15, 1500],
            ['Pigmentação', 45, 5000],
        ])->map(fn ($s) => Servico::query()->create([
            'nome' => $s[0], 'duracao_minutos' => $s[1], 'preco_centavos' => $s[2], 'ativo' => true,
        ]));

        $clientes = Cliente::factory()->count(28)->create();

        $hoje = CarbonImmutable::today();

        // Duas semanas para trás e uma para frente, nos dias de funcionamento, sem sobreposição.
        for ($d = -14; $d <= 7; $d++) {
            $dia = $hoje->addDays($d);
            if (! in_array($dia->dayOfWeek, config('agenda.dias'), true)) {
                continue;
            }

            $cursor = $dia->setTimeFromTimeString(config('agenda.abertura'));
            $fechamento = $dia->setTimeFromTimeString(config('agenda.fechamento'));

            while (true) {
                $cursor = $cursor->addMinutes(fake()->randomElement([0, 0, 15, 30, 45, 60]));
                $servico = $servicos->random();
                $fim = $cursor->addMinutes($servico->duracao_minutos);
                if ($fim->gt($fechamento)) {
                    break;
                }

                $status = match (true) {
                    $fim->isFuture() => fake()->boolean(95) ? StatusAgendamento::Agendado : StatusAgendamento::Cancelado,
                    default => fake()->randomElement([
                        ...array_fill(0, 16, StatusAgendamento::Concluido),
                        StatusAgendamento::Faltou,
                        StatusAgendamento::Cancelado,
                    ]),
                };

                Agendamento::query()->create([
                    'cliente_id' => $clientes->random()->id,
                    'servico_id' => $servico->id,
                    'inicio' => $cursor,
                    'fim' => $fim,
                    'status' => $status,
                    'preco_centavos' => $servico->preco_centavos,
                ]);

                $cursor = $fim;
            }
        }

    }
}
