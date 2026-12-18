<?php

namespace Tests\Feature;

use App\Enums\StatusAgendamento;
use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\Servico;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
