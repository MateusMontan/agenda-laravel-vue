<?php

namespace App\Enums;

enum StatusAgendamento: string
{
    case Agendado = 'agendado';
    case Concluido = 'concluido';
    case Cancelado = 'cancelado';
    case Faltou = 'faltou';

    public function rotulo(): string
    {
        return match ($this) {
            self::Agendado => 'Agendado',
            self::Concluido => 'Concluído',
            self::Cancelado => 'Cancelado',
            self::Faltou => 'Não compareceu',
        };
    }

    /** Status que ocupam o horário na agenda. */
    public function ocupaHorario(): bool
    {
        return $this !== self::Cancelado;
    }

    /** @return list<array{valor: string, rotulo: string}> */
    public static function opcoes(): array
    {
        return array_map(fn (self $s) => ['valor' => $s->value, 'rotulo' => $s->rotulo()], self::cases());
    }
}
