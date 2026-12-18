<?php

namespace App\Models;

use Database\Factories\ServicoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Servico extends Model
{
    /** @use HasFactory<ServicoFactory> */
    use HasFactory;

    protected $fillable = ['nome', 'duracao_minutos', 'preco_centavos', 'ativo'];

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
            'duracao_minutos' => 'integer',
            'preco_centavos' => 'integer',
        ];
    }

    public function agendamentos(): HasMany
    {
        return $this->hasMany(Agendamento::class);
    }

    public function scopeAtivos(Builder $query): Builder
    {
        return $query->where('ativo', true);
    }
}
