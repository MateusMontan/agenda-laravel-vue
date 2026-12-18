<?php

namespace App\Http\Controllers;

use App\Enums\StatusAgendamento;
use App\Http\Requests\AgendamentoRequest;
use App\Http\Resources\AgendamentoResource;
use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\Servico;
use App\Services\Agenda;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AgendaController extends Controller
{
    public function __construct(private readonly Agenda $agenda) {}

    public function index(Request $request): Response
    {
        $dia = rescue(
            fn () => CarbonImmutable::createFromFormat('!Y-m-d', (string) $request->query('dia')),
            fn () => CarbonImmutable::today(),
            report: false,
        ) ?: CarbonImmutable::today();

        $agendamentos = Agendamento::query()
            ->with(['cliente:id,nome,telefone', 'servico:id,nome,duracao_minutos'])
            ->noDia($dia)
            ->orderBy('inicio')
            ->get();

        return Inertia::render('agenda/Index', [
            'dia' => $dia->format('Y-m-d'),
            'agendamentos' => AgendamentoResource::collection($agendamentos)->resolve(),
            'clientes' => Cliente::query()->orderBy('nome')->get(['id', 'nome', 'telefone']),
            'servicos' => Servico::query()->ativos()->orderBy('nome')->get(['id', 'nome', 'duracao_minutos', 'preco_centavos']),
            'status' => StatusAgendamento::opcoes(),
            'expediente' => ['abertura' => config('agenda.abertura'), 'fechamento' => config('agenda.fechamento')],
        ]);
    }

    public function store(AgendamentoRequest $request): RedirectResponse
    {
        $agendamento = $this->agenda->agendar($request->dados());

        return to_route('agenda.index', ['dia' => $agendamento->inicio->format('Y-m-d')])
            ->with('sucesso', 'Agendado para '.$agendamento->inicio->format('d/m \à\s H:i').'.');
    }

    public function update(AgendamentoRequest $request, Agendamento $agendamento): RedirectResponse
    {
        $agendamento = $this->agenda->reagendar($agendamento, $request->dados());

        return to_route('agenda.index', ['dia' => $agendamento->inicio->format('Y-m-d')])
            ->with('sucesso', 'Agendamento atualizado.');
    }

    public function status(Request $request, Agendamento $agendamento): RedirectResponse
    {
        $dados = $request->validate(['status' => ['required', Rule::enum(StatusAgendamento::class)]]);
        $status = StatusAgendamento::from($dados['status']);

        $this->agenda->alterarStatus($agendamento, $status);

        return back()->with('sucesso', "Marcado como \"{$status->rotulo()}\".");
    }
}
