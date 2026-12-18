<?php

namespace App\Models;

use App\Enums\StatusAgendamento;
use Carbon\CarbonInterface;
use Database\Factories\AgendamentoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Agendamento extends Model
{
    /** @use HasFactory<AgendamentoFactory> */
    use HasFactory;

    protected $fillable = ['cliente_id', 'servico_id', 'inicio', 'fim', 'status', 'preco_centavos', 'observacoes'];

    protected function casts(): array
    {
        return [
            'inicio' => 'datetime',
            'fim' => 'datetime',
            'status' => StatusAgendamento::class,
            'preco_centavos' => 'integer',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function servico(): BelongsTo
    {
        return $this->belongsTo(Servico::class);
    }

    /** Agendamentos que ocupam horário (todos, menos os cancelados). */
    public function scopeOcupando(Builder $query): Builder
    {
        return $query->where('status', '!=', StatusAgendamento::Cancelado->value);
    }

    /** Agendamentos que se sobrepõem ao intervalo [inicio, fim). Encostar (um termina 10h, outro começa 10h) não conflita. */
    public function scopeSobrepondo(Builder $query, CarbonInterface $inicio, CarbonInterface $fim): Builder
    {
        return $query->where('inicio', '<', $fim)->where('fim', '>', $inicio);
    }

    public function scopeNoDia(Builder $query, CarbonInterface $dia): Builder
    {
        return $query->whereBetween('inicio', [$dia->copy()->startOfDay(), $dia->copy()->endOfDay()]);
    }
}
