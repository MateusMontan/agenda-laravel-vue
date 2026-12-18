<?php

namespace Tests\Feature;

use App\Enums\StatusAgendamento;
use App\Models\Agendamento;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_mostra_os_indicadores_do_dia_e_do_mes(): void
    {
        CarbonImmutable::setTestNow('2026-12-16 12:00:00');
        $this->actingAs(User::factory()->create());

        Agendamento::factory()->em('2026-12-16 09:00')->create(['status' => StatusAgendamento::Concluido, 'preco_centavos' => 4000]);
        Agendamento::factory()->em('2026-12-16 10:00')->create(['status' => StatusAgendamento::Faltou]);
        Agendamento::factory()->em('2026-12-16 15:00')->create();
        Agendamento::factory()->em('2026-12-16 16:00')->create(['status' => StatusAgendamento::Cancelado]);
        Agendamento::factory()->em('2026-12-02 09:00')->create(['status' => StatusAgendamento::Concluido, 'preco_centavos' => 6000]);
        Agendamento::factory()->em('2026-11-30 09:00')->create(['status' => StatusAgendamento::Concluido, 'preco_centavos' => 9900]);

        $this->get('/dashboard')->assertInertia(fn ($p) => $p
            ->component('Dashboard')
            ->where('indicadores.hoje', 3) // o cancelado não conta
            ->where('indicadores.faturamento_mes_centavos', 10000) // só concluídos de dezembro
            ->where('indicadores.taxa_faltas', 33) // 1 falta em 3 atendimentos encerrados no mês
            ->has('deHoje', 4)
            ->has('semana', 7));

        CarbonImmutable::setTestNow();
    }
}
