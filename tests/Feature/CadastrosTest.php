<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\Servico;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CadastrosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_visitante_nao_acessa_os_cadastros(): void
    {
        auth()->logout();
        $this->get('/clientes')->assertRedirect('/login');
        $this->get('/servicos')->assertRedirect('/login');
        $this->get('/agenda')->assertRedirect('/login');
    }

    public function test_cadastra_cliente_guardando_so_os_digitos_do_telefone(): void
    {
        $this->post('/clientes', ['nome' => '  Bruno   Lima ', 'telefone' => '(31) 98888-7777', 'email' => 'BRUNO@EXEMPLO.COM'])
            ->assertSessionHasNoErrors();

        $cliente = Cliente::query()->sole();
        $this->assertSame('Bruno Lima', $cliente->nome);
        $this->assertSame('31988887777', $cliente->telefone);
        $this->assertSame('bruno@exemplo.com', $cliente->email);
    }

    public function test_valida_os_dados_do_cliente(): void
    {
        $this->post('/clientes', ['nome' => 'B', 'telefone' => '123', 'email' => 'x@'])
            ->assertSessionHasErrors(['nome', 'telefone', 'email']);
    }

    public function test_busca_cliente_por_nome_ou_telefone(): void
    {
        Cliente::factory()->create(['nome' => 'Carla Dias', 'telefone' => '31911112222']);
        Cliente::factory()->create(['nome' => 'Diego Rocha', 'telefone' => '11933334444']);

        $this->get('/clientes?busca=carla')->assertInertia(fn ($p) => $p->has('clientes.data', 1)->where('clientes.data.0.nome', 'Carla Dias'));
        $this->get('/clientes?busca=(11) 93333')->assertInertia(fn ($p) => $p->has('clientes.data', 1)->where('clientes.data.0.nome', 'Diego Rocha'));
    }

    public function test_cadastra_servico_convertendo_o_preco_para_centavos(): void
    {
        $this->post('/servicos', ['nome' => 'Barba', 'duracao_minutos' => 30, 'preco' => '35.90', 'ativo' => true])
            ->assertSessionHasNoErrors();

        $this->assertSame(3590, Servico::query()->sole()->preco_centavos);
    }

    public function test_servico_com_historico_e_desativado_em_vez_de_excluido(): void
    {
        $comHistorico = Servico::factory()->create();
        Agendamento::factory()->for($comHistorico)->create();
        $semHistorico = Servico::factory()->create();

        $this->delete("/servicos/{$comHistorico->id}");
        $this->delete("/servicos/{$semHistorico->id}");

        $this->assertFalse($comHistorico->fresh()->ativo);
        $this->assertNull($semHistorico->fresh());
    }

    public function test_mudar_o_preco_nao_altera_agendamentos_ja_feitos(): void
    {
        $servico = Servico::factory()->create(['preco_centavos' => 4000]);
        $agendamento = Agendamento::factory()->for($servico)->create(['preco_centavos' => 4000]);

        $this->put("/servicos/{$servico->id}", ['nome' => $servico->nome, 'duracao_minutos' => 30, 'preco' => 50, 'ativo' => true]);

        $this->assertSame(5000, $servico->fresh()->preco_centavos);
        $this->assertSame(4000, $agendamento->fresh()->preco_centavos);
    }
}
