<?php

namespace Tests\Feature;

use App\Enums\StatusAgendamento;
use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\Servico;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    public function test_mostra_o_proximo_cliente_ignorando_cancelados_e_passados(): void
    {
        CarbonImmutable::setTestNow('2026-12-16 12:00:00');
        $this->actingAs(User::factory()->create());

        $ana = Cliente::factory()->create(['nome' => 'Ana Souza']);
        Agendamento::factory()->em('2026-12-16 09:00')->create(); // já passou
        Agendamento::factory()->em('2026-12-16 13:00')->create(['status' => StatusAgendamento::Cancelado]);
        Agendamento::factory()->for($ana)->em('2026-12-16 15:30')->create();
        Agendamento::factory()->em('2026-12-17 09:00')->create();

        $this->get('/dashboard')->assertInertia(fn ($p) => $p
            ->where('proximoCliente.cliente.nome', 'Ana Souza')
            ->where('proximoCliente.hora', '15:30')
            ->where('proximoCliente.em_minutos', 210));

        CarbonImmutable::setTestNow();
    }

    public function test_sem_proximo_cliente_o_painel_manda_nulo(): void
    {
        CarbonImmutable::setTestNow('2026-12-16 12:00:00');
        $this->actingAs(User::factory()->create());

        Agendamento::factory()->em('2026-12-15 09:00')->create();

        $this->get('/dashboard')->assertInertia(fn ($p) => $p->where('proximoCliente', null)->where('receitaPorServico', []));

        CarbonImmutable::setTestNow();
    }

    public function test_receita_por_servico_soma_so_concluidos_do_mes(): void
    {
        CarbonImmutable::setTestNow('2026-12-16 12:00:00');
        $this->actingAs(User::factory()->create());

        $corte = Servico::factory()->create(['nome' => 'Corte']);
        $combo = Servico::factory()->create(['nome' => 'Corte + barba']);
        $barba = Servico::factory()->create(['nome' => 'Barba']);

        $concluido = ['status' => StatusAgendamento::Concluido];
        Agendamento::factory()->for($corte)->em('2026-12-01 09:00')->create($concluido + ['preco_centavos' => 4000]);
        Agendamento::factory()->for($corte)->em('2026-12-10 09:00')->create($concluido + ['preco_centavos' => 4000]);
        Agendamento::factory()->for($combo)->em('2026-12-11 09:00')->create($concluido + ['preco_centavos' => 6000]);
        // Não entram: faltou, cancelado, agendado, outro mês e serviço sem atendimento concluído.
        Agendamento::factory()->for($combo)->em('2026-12-12 09:00')->create(['status' => StatusAgendamento::Faltou, 'preco_centavos' => 6000]);
        Agendamento::factory()->for($combo)->em('2026-12-13 09:00')->create(['status' => StatusAgendamento::Cancelado, 'preco_centavos' => 6000]);
        Agendamento::factory()->for($combo)->em('2026-12-20 09:00')->create(['preco_centavos' => 6000]);
        Agendamento::factory()->for($combo)->em('2026-11-30 09:00')->create($concluido + ['preco_centavos' => 9900]);
        Agendamento::factory()->for($barba)->em('2026-12-14 09:00')->create(['status' => StatusAgendamento::Faltou]);

        $this->get('/dashboard')->assertInertia(fn ($p) => $p
            ->has('receitaPorServico', 2)
            ->where('receitaPorServico.0.nome', 'Corte')
            ->where('receitaPorServico.0.atendimentos', 2)
            ->where('receitaPorServico.0.total_centavos', 8000)
            ->where('receitaPorServico.0.percentual', 57)
            ->where('receitaPorServico.1.nome', 'Corte + barba')
            ->where('receitaPorServico.1.total_centavos', 6000)
            ->where('receitaPorServico.1.percentual', 43)
            ->where('indicadores.faturamento_mes_centavos', 14000));

        CarbonImmutable::setTestNow();
    }

    public function test_painel_nao_faz_consulta_por_agendamento(): void
    {
        CarbonImmutable::setTestNow('2026-12-16 12:00:00');
        $this->actingAs(User::factory()->create());

        Agendamento::factory()->count(8)->sequence(
            ...array_map(fn (int $h) => ['inicio' => "2026-12-16 {$h}:00:00", 'fim' => "2026-12-16 {$h}:30:00", 'status' => StatusAgendamento::Concluido], range(8, 15)),
        )->create();

        DB::enableQueryLog();
        $this->get('/dashboard')->assertOk();
        $total = count(DB::getQueryLog());
        DB::disableQueryLog();

        Agendamento::factory()->count(8)->sequence(
            ...array_map(fn (int $h) => ['inicio' => "2026-12-17 {$h}:00:00", 'fim' => "2026-12-17 {$h}:30:00", 'status' => StatusAgendamento::Concluido], range(8, 15)),
        )->create();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/dashboard')->assertOk();
        $this->assertSame($total, count(DB::getQueryLog()));

        CarbonImmutable::setTestNow();
    }
}
