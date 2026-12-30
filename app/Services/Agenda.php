<?php

namespace App\Services;

use App\Jobs\EnviarConfirmacao;
use App\Models\Agendamento;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;

class Agenda
{
    private const DURACAO = 30;

    public function jaPassou(string $data, string $horario): bool
    {
        return Carbon::parse($data . ' ' . $horario, 'America/Sao_Paulo')->isPast();
    }

    public function marcar(string $cliente, string $data, string $horario, ?string $email = null): ?Agendamento
    {
        if ($this->estaOcupado($data, $horario)) {
            return null;
        }

        try {
            $agendamento = Agendamento::create([
                'cliente'   => $cliente,
                'data'      => $data,
                'horario'   => $horario,
                'email'     => $email,
            ]);
        } catch (UniqueConstraintViolationException) {
            return null;
        } catch (QueryException $erro) {
            if ($erro->getCode() === '23P01') {
                return null;
            }
            throw $erro;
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

        return Agendamento::where('data', $data)
            ->where('horario', '>', $antes)
            ->where('horario', '<', $depois)
            ->exists();
    }
}
