<?php

namespace App\Services;

use App\Enums\StatusAgendamento;
use App\Models\Agendamento;
use App\Models\Servico;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Regras da agenda: horário de funcionamento, nada no passado e nenhum conflito de horário.
 * Todas as gravações passam por aqui, dentro de uma transação, para que dois pedidos
 * simultâneos não confirmem o mesmo horário.
 */
class Agenda
{
    /**
     * @param  array{cliente_id: int, servico_id: int, inicio: string, observacoes?: string|null}  $dados
     */
    public function agendar(array $dados): Agendamento
    {
        return DB::transaction(function () use ($dados) {
            $servico = Servico::query()->findOrFail($dados['servico_id']);
            [$inicio, $fim] = $this->intervalo($dados['inicio'], $servico);

            $this->garantirNoFuturo($inicio);
            $this->garantirDisponivel($inicio, $fim);

            return Agendamento::query()->create([
                'cliente_id' => $dados['cliente_id'],
                'servico_id' => $servico->id,
                'inicio' => $inicio,
                'fim' => $fim,
                'status' => StatusAgendamento::Agendado,
                'preco_centavos' => $servico->preco_centavos,
                'observacoes' => $dados['observacoes'] ?? null,
            ]);
        });
    }

    /**
     * @param  array{cliente_id: int, servico_id: int, inicio: string, observacoes?: string|null}  $dados
     */
    public function reagendar(Agendamento $agendamento, array $dados): Agendamento
    {
        return DB::transaction(function () use ($agendamento, $dados) {
            $servico = Servico::query()->findOrFail($dados['servico_id']);
            [$inicio, $fim] = $this->intervalo($dados['inicio'], $servico);

            $mudouHorario = ! $inicio->equalTo($agendamento->inicio) || ! $fim->equalTo($agendamento->fim);
            if ($mudouHorario) {
                $this->garantirNoFuturo($inicio);
            }
            if ($agendamento->status->ocupaHorario()) {
                $this->garantirDisponivel($inicio, $fim, $agendamento->id);
            }

            $agendamento->fill([
                'cliente_id' => $dados['cliente_id'],
                'servico_id' => $servico->id,
                'inicio' => $inicio,
                'fim' => $fim,
                'observacoes' => $dados['observacoes'] ?? null,
            ]);
            if ($agendamento->isDirty('servico_id')) {
                $agendamento->preco_centavos = $servico->preco_centavos;
            }
            $agendamento->save();

            return $agendamento;
        });
    }

    public function alterarStatus(Agendamento $agendamento, StatusAgendamento $status): Agendamento
    {
        return DB::transaction(function () use ($agendamento, $status) {
            // Reativar um cancelado só é possível se o horário continuar livre.
            if (! $agendamento->status->ocupaHorario() && $status->ocupaHorario()) {
                $this->garantirDisponivel(
                    CarbonImmutable::parse($agendamento->inicio),
                    CarbonImmutable::parse($agendamento->fim),
                    $agendamento->id,
                );
            }

            $agendamento->update(['status' => $status]);

            return $agendamento;
        });
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function intervalo(string $inicio, Servico $servico): array
    {
        $inicio = CarbonImmutable::parse($inicio)->seconds(0);
        $fim = $inicio->addMinutes($servico->duracao_minutos);

        $this->garantirExpediente($inicio, $fim);

        return [$inicio, $fim];
    }

    private function garantirExpediente(CarbonImmutable $inicio, CarbonImmutable $fim): void
    {
        if (! in_array($inicio->dayOfWeek, config('agenda.dias'), true)) {
            $this->falhar('Não atendemos neste dia da semana.');
        }

        $abertura = $inicio->setTimeFromTimeString(config('agenda.abertura'));
        $fechamento = $inicio->setTimeFromTimeString(config('agenda.fechamento'));

        if ($inicio->lt($abertura) || $fim->gt($fechamento)) {
            $this->falhar(sprintf(
                'Fora do horário de atendimento (%s às %s). Este serviço terminaria às %s.',
                config('agenda.abertura'),
                config('agenda.fechamento'),
                $fim->format('H:i'),
            ));
        }
    }

    private function garantirNoFuturo(CarbonImmutable $inicio): void
    {
        if ($inicio->isPast()) {
            $this->falhar('Não é possível agendar em um horário que já passou.');
        }
    }

    private function garantirDisponivel(CarbonImmutable $inicio, CarbonImmutable $fim, ?int $ignorarId = null): void
    {
        $conflito = Agendamento::query()
            ->with('cliente:id,nome')
            ->ocupando()
            ->sobrepondo($inicio, $fim)
            ->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))
            ->lockForUpdate()
            ->orderBy('inicio')
            ->first();

        if ($conflito) {
            $this->falhar(sprintf(
                'Horário ocupado: %s está agendado(a) das %s às %s.',
                $conflito->cliente->nome,
                $conflito->inicio->format('H:i'),
                $conflito->fim->format('H:i'),
            ));
        }
    }

    private function falhar(string $mensagem): never
    {
        throw ValidationException::withMessages(['inicio' => $mensagem]);
    }
}
