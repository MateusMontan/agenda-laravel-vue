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
use Carbon\CarbonInterface;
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

        $visao = $this->visao($request->query('visao'));

        // Semana de segunda a domingo; o dia da URL pode ser qualquer um deles.
        $inicio = $visao === 'semana' ? $dia->startOfWeek(CarbonInterface::MONDAY) : $dia->startOfDay();
        $fim = $visao === 'semana' ? $inicio->addDays(6)->endOfDay() : $dia->endOfDay();

        $agendamentos = Agendamento::query()
            ->with(['cliente:id,nome,telefone', 'servico:id,nome,duracao_minutos'])
            ->whereBetween('inicio', [$inicio, $fim])
            ->orderBy('inicio')
            ->get();

        $dias = collect(range(0, $visao === 'semana' ? 6 : 0))->map(function (int $i) use ($inicio) {
            $data = $inicio->addDays($i);

            return [
                'data' => $data->format('Y-m-d'),
                'aberto' => in_array($data->dayOfWeek, config('agenda.dias'), true),
            ];
        })->all();

        return Inertia::render('agenda/Index', [
            'dia' => $dia->format('Y-m-d'),
            'visao' => $visao,
            'dias' => $dias,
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

        return $this->voltarParaAgenda($request, $agendamento)
            ->with('sucesso', 'Agendado para '.$agendamento->inicio->format('d/m \à\s H:i').'.');
    }

    public function update(AgendamentoRequest $request, Agendamento $agendamento): RedirectResponse
    {
        $agendamento = $this->agenda->reagendar($agendamento, $request->dados());

        return $this->voltarParaAgenda($request, $agendamento)
            ->with('sucesso', 'Agendamento atualizado.');
    }

    public function status(Request $request, Agendamento $agendamento): RedirectResponse
    {
        $dados = $request->validate(['status' => ['required', Rule::enum(StatusAgendamento::class)]]);
        $status = StatusAgendamento::from($dados['status']);

        $this->agenda->alterarStatus($agendamento, $status);

        return back()->with('sucesso', "Marcado como \"{$status->rotulo()}\".");
    }

    /** Só "semana" é aceita; qualquer outro valor cai na visão do dia. */
    private function visao(mixed $valor): string
    {
        return $valor === 'semana' ? 'semana' : 'dia';
    }

    /** Volta para o dia do agendamento, mantendo a visão (dia ou semana) em que o usuário estava. */
    private function voltarParaAgenda(Request $request, Agendamento $agendamento): RedirectResponse
    {
        $parametros = ['dia' => $agendamento->inicio->format('Y-m-d')];
        if ($this->visao($request->input('visao')) === 'semana') {
            $parametros['visao'] = 'semana';
        }

        return to_route('agenda.index', $parametros);
    }
}
