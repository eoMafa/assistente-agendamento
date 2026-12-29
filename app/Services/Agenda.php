<?php

namespace App\Services;

use App\Jobs\EnviarConfirmacao;
use App\Models\Agendamento;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class Agenda
{
    private const DURACAO = 30;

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
        if ($this->estaOcupado($data, $horario)) {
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

        $fim = Carbon::parse($horario)->addMinutes(self::DURACAO)->format('H:i');

        $manha = $horario >= '08:00' && $fim <= '12:00';
        $tarde = $horario >= '13:30' && $horario <= '18:00';

        return $manha || $tarde;
    }

    public function estaOcupado(string $data, string $horario): bool
    {
        $antes = Carbon::parse($horario)->subMinutes(self::DURACAO)->format('H:i');
        $depois = Carbon::parse($horario)->addMinutes(self::DURACAO)->format('H:i');

        $ocupado = Agendamento::where('data', $data)
            ->where('horario', '>', $antes)
            ->where('horario', '<', $depois)
            ->exists();

        if ($ocupado) {
            return true;
        }

        return false;
    }
}
