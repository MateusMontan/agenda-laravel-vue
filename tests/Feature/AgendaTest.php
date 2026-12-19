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
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AgendaTest extends TestCase
{
    use RefreshDatabase;

    private Cliente $cliente;

    private Servico $corte; // 30 min

    private Servico $combo; // 60 min

    protected function setUp(): void
    {
        parent::setUp();

        // Quarta-feira, 9h. Amanhã (quinta) é dia de funcionamento.
        CarbonImmutable::setTestNow('2026-12-16 09:00:00');

        $this->actingAs(User::factory()->create());
        $this->cliente = Cliente::factory()->create(['nome' => 'Ana Souza']);
        $this->corte = Servico::factory()->create(['nome' => 'Corte', 'duracao_minutos' => 30, 'preco_centavos' => 4000]);
        $this->combo = Servico::factory()->create(['nome' => 'Corte + barba', 'duracao_minutos' => 60, 'preco_centavos' => 6000]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function agendar(array $dados): TestResponse
    {
        return $this->post('/agenda', array_merge([
            'cliente_id' => $this->cliente->id,
            'servico_id' => $this->corte->id,
            'dia' => '2026-12-17',
            'hora' => '10:00',
        ], $dados));
    }

    public function test_cria_agendamento_calculando_o_fim_pela_duracao_do_servico(): void
    {
        $this->agendar(['servico_id' => $this->combo->id])
            ->assertRedirect('/agenda?dia=2026-12-17')
            ->assertSessionHasNoErrors();

        $agendamento = Agendamento::query()->sole();
        $this->assertSame('2026-12-17 10:00', $agendamento->inicio->format('Y-m-d H:i'));
        $this->assertSame('2026-12-17 11:00', $agendamento->fim->format('Y-m-d H:i'));
        $this->assertSame(6000, $agendamento->preco_centavos);
        $this->assertSame(StatusAgendamento::Agendado, $agendamento->status);
    }

    public function test_recusa_horario_que_se_sobrepoe_a_outro_agendamento(): void
    {
        Agendamento::factory()->for($this->cliente)->for($this->combo)->em('2026-12-17 10:00', 60)->create();

        $this->agendar(['hora' => '10:30'])
            ->assertSessionHasErrors(['inicio' => 'Horário ocupado: Ana Souza está agendado(a) das 10:00 às 11:00.']);

        $this->assertSame(1, Agendamento::query()->count());
    }

    public function test_permite_encostar_no_fim_do_agendamento_anterior(): void
    {
        Agendamento::factory()->for($this->cliente)->for($this->corte)->em('2026-12-17 10:00', 30)->create();

        $this->agendar(['hora' => '10:30'])->assertSessionHasNoErrors();
        $this->agendar(['hora' => '09:30'])->assertSessionHasNoErrors();

        $this->assertSame(3, Agendamento::query()->count());
    }

    public function test_horario_de_agendamento_cancelado_fica_livre(): void
    {
        Agendamento::factory()->for($this->cliente)->for($this->corte)->em('2026-12-17 10:00')
            ->create(['status' => StatusAgendamento::Cancelado]);

        $this->agendar([])->assertSessionHasNoErrors();
    }

    public function test_recusa_fora_do_expediente_e_em_dia_fechado(): void
    {
        $this->agendar(['hora' => '07:30'])->assertSessionHasErrors('inicio');
        // Combo de 60 min começando 18:30 terminaria 19:30, depois do fechamento.
        $this->agendar(['hora' => '18:30', 'servico_id' => $this->combo->id])
            ->assertSessionHasErrors(['inicio' => 'Fora do horário de atendimento (08:00 às 19:00). Este serviço terminaria às 19:30.']);
        // 20/12/2026 é domingo.
        $this->agendar(['dia' => '2026-12-20'])->assertSessionHasErrors(['inicio' => 'Não atendemos neste dia da semana.']);

        $this->assertSame(0, Agendamento::query()->count());
    }

    public function test_recusa_horario_no_passado(): void
    {
        $this->agendar(['dia' => '2026-12-16', 'hora' => '08:30'])
            ->assertSessionHasErrors(['inicio' => 'Não é possível agendar em um horário que já passou.']);
    }

    public function test_reagendar_ignora_o_proprio_horario_mas_respeita_os_outros(): void
    {
        $meu = Agendamento::factory()->for($this->cliente)->for($this->corte)->em('2026-12-17 10:00')->create();
        Agendamento::factory()->for($this->corte)->em('2026-12-17 11:00')->create();

        // Trocar para o combo (10h às 11h) não conflita consigo mesmo.
        $this->put("/agenda/{$meu->id}", [
            'cliente_id' => $this->cliente->id, 'servico_id' => $this->combo->id, 'dia' => '2026-12-17', 'hora' => '10:00',
        ])->assertSessionHasNoErrors();
        $this->assertSame(6000, $meu->fresh()->preco_centavos);

        // Mover para 10:30 com 60 min invade o das 11h.
        $this->put("/agenda/{$meu->id}", [
            'cliente_id' => $this->cliente->id, 'servico_id' => $this->combo->id, 'dia' => '2026-12-17', 'hora' => '10:30',
        ])->assertSessionHasErrors('inicio');
    }

    public function test_altera_status_e_impede_reativar_cancelado_se_o_horario_foi_ocupado(): void
    {
        $cancelado = Agendamento::factory()->for($this->cliente)->for($this->corte)->em('2026-12-17 10:00')
            ->create(['status' => StatusAgendamento::Cancelado]);
        Agendamento::factory()->for($this->corte)->em('2026-12-17 10:00')->create();

        $this->patch("/agenda/{$cancelado->id}/status", ['status' => 'agendado'])->assertSessionHasErrors('inicio');
        $this->assertSame(StatusAgendamento::Cancelado, $cancelado->fresh()->status);

        $this->patch("/agenda/{$cancelado->id}/status", ['status' => 'invalido'])->assertSessionHasErrors('status');
    }

    public function test_mostra_a_agenda_do_dia_em_ordem(): void
    {
        Agendamento::factory()->for($this->corte)->em('2026-12-17 15:00')->create();
        Agendamento::factory()->for($this->corte)->em('2026-12-17 09:00')->create();
        Agendamento::factory()->for($this->corte)->em('2026-12-18 09:00')->create();

        $this->get('/agenda?dia=2026-12-17')
            ->assertInertia(fn ($pagina) => $pagina
                ->component('agenda/Index')
                ->where('dia', '2026-12-17')
                ->has('agendamentos', 2)
                ->where('agendamentos.0.hora', '09:00')
                ->where('agendamentos.1.hora', '15:00'));
    }

    public function test_dia_invalido_na_url_abre_a_agenda_de_hoje(): void
    {
        $this->get('/agenda?dia=abc')->assertInertia(fn ($pagina) => $pagina->where('dia', '2026-12-16'));
    }

    public function test_visao_do_dia_e_a_padrao_e_traz_so_um_dia(): void
    {
        $this->get('/agenda?dia=2026-12-17')
            ->assertInertia(fn ($pagina) => $pagina
                ->where('visao', 'dia')
                ->has('dias', 1)
                ->where('dias.0', ['data' => '2026-12-17', 'aberto' => true]));
    }

    public function test_visao_da_semana_vai_de_segunda_a_domingo_com_dias_fechados_marcados(): void
    {
        Agendamento::factory()->for($this->corte)->em('2026-12-14 09:00')->create(); // segunda
        Agendamento::factory()->for($this->corte)->em('2026-12-19 15:00')->create(); // sábado
        Agendamento::factory()->for($this->corte)->em('2026-12-13 09:00')->create(); // domingo anterior: fora
        Agendamento::factory()->for($this->corte)->em('2026-12-21 09:00')->create(); // segunda seguinte: fora

        $this->get('/agenda?visao=semana&dia=2026-12-17')
            ->assertInertia(fn ($pagina) => $pagina
                ->where('visao', 'semana')
                ->where('dia', '2026-12-17')
                ->has('dias', 7)
                ->where('dias.0', ['data' => '2026-12-14', 'aberto' => true])
                ->where('dias.5', ['data' => '2026-12-19', 'aberto' => true])
                ->where('dias.6', ['data' => '2026-12-20', 'aberto' => false]) // domingo
                ->has('agendamentos', 2)
                ->where('agendamentos.0.data', '2026-12-14')
                ->where('agendamentos.1.data', '2026-12-19'));
    }

    public function test_semana_que_comeca_no_domingo_pertence_a_semana_anterior(): void
    {
        $this->get('/agenda?visao=semana&dia=2026-12-20')
            ->assertInertia(fn ($pagina) => $pagina
                ->where('dias.0.data', '2026-12-14')
                ->where('dias.6.data', '2026-12-20'));
    }

    public function test_visao_invalida_cai_no_dia(): void
    {
        foreach (['mes', 'SEMANA', '', 'semana,dia'] as $visao) {
            $this->get('/agenda?dia=2026-12-17&visao='.urlencode($visao))
                ->assertInertia(fn ($pagina) => $pagina->where('visao', 'dia')->has('dias', 1));
        }

        $this->get('/agenda?visao[]=semana')->assertInertia(fn ($pagina) => $pagina->where('visao', 'dia'));
    }

    public function test_semana_com_dia_invalido_usa_a_semana_de_hoje(): void
    {
        $this->get('/agenda?visao=semana&dia=abc')
            ->assertInertia(fn ($pagina) => $pagina
                ->where('dia', '2026-12-16')
                ->where('dias.0.data', '2026-12-14'));
    }

    public function test_semana_traz_cliente_e_servico_sem_consulta_por_agendamento(): void
    {
        Agendamento::factory()->count(6)->for($this->cliente)->for($this->corte)->sequence(
            ...array_map(fn (int $h) => ['inicio' => "2026-12-17 {$h}:00:00", 'fim' => "2026-12-17 {$h}:30:00"], range(9, 14)),
        )->create();

        DB::enableQueryLog();
        $this->get('/agenda?visao=semana&dia=2026-12-17')->assertInertia(fn ($pagina) => $pagina->has('agendamentos', 6));
        $consultas = collect(DB::getQueryLog())->pluck('query')->filter(fn ($q) => str_contains($q, 'from "clientes"') || str_contains($q, 'from "servicos"'));

        // Uma para clientes (agendamentos) + uma para clientes (lista do formulário), idem serviços.
        $this->assertLessThanOrEqual(4, $consultas->count());
    }

    public function test_criar_na_visao_da_semana_volta_para_a_semana(): void
    {
        $this->agendar(['visao' => 'semana'])->assertRedirect('/agenda?dia=2026-12-17&visao=semana');
        $this->agendar(['visao' => 'semana', 'hora' => '12:00', 'dia' => '2026-12-22'])->assertRedirect('/agenda?dia=2026-12-22&visao=semana');
        $this->agendar(['visao' => 'qualquer', 'hora' => '14:00'])->assertRedirect('/agenda?dia=2026-12-17');
    }

    public function test_editar_na_visao_da_semana_volta_para_a_semana(): void
    {
        $a = Agendamento::factory()->for($this->cliente)->for($this->corte)->em('2026-12-17 10:00')->create();

        $this->put("/agenda/{$a->id}", [
            'cliente_id' => $this->cliente->id, 'servico_id' => $this->corte->id, 'dia' => '2026-12-18', 'hora' => '10:00', 'visao' => 'semana',
        ])->assertRedirect('/agenda?dia=2026-12-18&visao=semana');

        $this->put("/agenda/{$a->id}", [
            'cliente_id' => $this->cliente->id, 'servico_id' => $this->corte->id, 'dia' => '2026-12-18', 'hora' => '11:00',
        ])->assertRedirect('/agenda?dia=2026-12-18');
    }

    public function test_mudar_status_volta_para_a_mesma_visao(): void
    {
        $a = Agendamento::factory()->for($this->cliente)->for($this->corte)->em('2026-12-17 10:00')->create();

        $this->from('/agenda?visao=semana&dia=2026-12-17')
            ->patch("/agenda/{$a->id}/status", ['status' => 'concluido'])
            ->assertRedirect('/agenda?visao=semana&dia=2026-12-17');

        $this->assertSame(StatusAgendamento::Concluido, $a->fresh()->status);
    }

    public function test_conflito_na_visao_da_semana_mantem_o_erro_e_nao_grava(): void
    {
        Agendamento::factory()->for($this->cliente)->for($this->combo)->em('2026-12-17 10:00', 60)->create();

        $this->from('/agenda?visao=semana&dia=2026-12-17')
            ->post('/agenda', [
                'cliente_id' => $this->cliente->id, 'servico_id' => $this->corte->id, 'dia' => '2026-12-17', 'hora' => '10:30', 'visao' => 'semana',
            ])
            ->assertRedirect('/agenda?visao=semana&dia=2026-12-17')
            ->assertSessionHasErrors('inicio');

        $this->assertSame(1, Agendamento::query()->count());
    }
}
