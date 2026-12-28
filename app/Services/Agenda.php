<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use InvalidArgumentException;

class Agenda
{
    public function estaDisponivel(string $horario, array $ocupados): bool
    {
        $horario = str_pad($horario, 5, '0', STR_PAD_LEFT);
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $horario)){
            throw new InvalidArgumentException("Horário inválido: $horario");
        }
        $ocupados = array_map(fn ($ocupado) => substr($ocupado, 0, 5), $ocupados);
        return !in_array($horario, $ocupados);
    }

    public function jaPassou(string $data, string $horario): bool
    {
        return Carbon::parse($data.' '.$horario, 'America/Sao_Paulo')->isPast();
    }
}