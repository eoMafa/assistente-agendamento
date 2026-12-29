<?php

namespace App\Services;

use App\Jobs\EnviarConfirmacao;
use App\Models\Agendamento;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class Agenda
{
    public function estaDisponivel(string $horario, array $ocupados): bool
    {
        $horario = str_pad($horario, 5, '0', STR_PAD_LEFT);
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $horario)) {
            throw new InvalidArgumentException("Horário inválido: $horario");
        }
        $ocupados = array_map(fn($ocupado) => substr($ocupado, 0, 5), $ocupados);
        return !in_array($horario, $ocupados);
    }

    public function jaPassou(string $data, string $horario): bool
    {
        return Carbon::parse($data . ' ' . $horario, 'America/Sao_Paulo')->isPast();
    }

    public function marcar(string $cliente, string $data, string $horario): ?Agendamento
    {
        if (Agendamento::where('data', $data)->where('horario', $horario)->exists()) {
            return null;
        }

        try {
            $agendamento = Agendamento::create([
                'cliente'   => $cliente,
                'data'      => $data,
                'horario'   => $horario
            ]);
        } catch (UniqueConstraintViolationException) {
            return null;
        }

        EnviarConfirmacao::dispatch($agendamento);
        
        return $agendamento;
    }

    public function estaAberta(string $data, string $horario): bool
    {
        if (Carbon::parse($data)->isWeekend()) {
            return false;
        }

        $manha = $horario >= '08:00' && $horario < '12:00';
        $tarde = $horario >= '13:30' && $horario <= '18:00';

        return $manha || $tarde;
    }
}
