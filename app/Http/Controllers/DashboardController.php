<?php

namespace App\Http\Controllers;

use App\Enums\StatusAgendamento;
use App\Http\Resources\AgendamentoResource;
use App\Models\Agendamento;
use App\Models\Cliente;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $agora = CarbonImmutable::now();
        $hoje = $agora->startOfDay();

        $deHoje = Agendamento::query()
            ->with(['cliente:id,nome,telefone', 'servico:id,nome,duracao_minutos'])
            ->noDia($hoje)
            ->orderBy('inicio')
            ->get();

        $concluidosNoMes = Agendamento::query()
            ->where('status', StatusAgendamento::Concluido->value)
            ->whereBetween('inicio', [$agora->startOfMonth(), $agora->endOfMonth()]);

        $doMes = Agendamento::query()->whereBetween('inicio', [$agora->startOfMonth(), $agora->endOfMonth()]);
        $totalMes = (clone $doMes)->whereIn('status', [StatusAgendamento::Concluido->value, StatusAgendamento::Faltou->value])->count();
        $faltas = (clone $doMes)->where('status', StatusAgendamento::Faltou->value)->count();

        // Agendamentos por dia nos próximos 7 dias (para o gráfico de barras).
        $proximos = Agendamento::query()
            ->ocupando()
            ->whereBetween('inicio', [$hoje, $hoje->addDays(6)->endOfDay()])
            ->get(['inicio'])
            ->countBy(fn (Agendamento $a) => $a->inicio->format('Y-m-d'));

        $semana = collect(range(0, 6))->map(function (int $i) use ($hoje, $proximos) {
            $dia = $hoje->addDays($i);

            return [
                'dia' => $dia->format('Y-m-d'),
                'rotulo' => $i === 0 ? 'Hoje' : ucfirst($dia->locale('pt_BR')->isoFormat('ddd D')),
                'total' => $proximos->get($dia->format('Y-m-d'), 0),
            ];
        });

        return Inertia::render('Dashboard', [
            'indicadores' => [
                'hoje' => $deHoje->filter(fn (Agendamento $a) => $a->status->ocupaHorario())->count(),
                'semana' => $semana->sum('total'),
                'faturamento_mes_centavos' => (int) $concluidosNoMes->sum('preco_centavos'),
                'clientes' => Cliente::query()->count(),
                'taxa_faltas' => $totalMes > 0 ? round($faltas / $totalMes * 100) : 0,
            ],
            'semana' => $semana,
            'deHoje' => AgendamentoResource::collection($deHoje)->resolve(),
            'agora' => $agora->format('Y-m-d\TH:i:s'),
        ]);
    }
}
