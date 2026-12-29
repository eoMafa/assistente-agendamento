<?php

namespace App\Http\Controllers;

use App\Jobs\EnviarConfirmacao;
use App\Models\Agendamento;
use App\Services\Agenda;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;

class AgendamentoController extends Controller
{
    public function disponibilidade(Request $request, Agenda $agenda)
    {
        $request->validate([
            'data' => ['required', 'date_format:Y-m-d'],
            'horario' => ['required', 'date_format:H:i,G:i']
        ]);

        $ocupados = Agendamento::where('data', $request->query('data'))->pluck('horario')->all();

        return ['disponivel' => $agenda->estaDisponivel($request->query('horario'), $ocupados)];
    }

    public function store(Request $request, Agenda $agenda)
    {
        $dados = $request->validate([
            'cliente' => ['required', 'string', 'max:255'],
            'data' => ['required', 'date_format:Y-m-d'],
            'horario' => ['required', 'date_format:H:i,G:i']
        ]);

        $dados['horario'] = str_pad($dados['horario'], 5, '0', STR_PAD_LEFT);

        if ($agenda->jaPassou($dados['data'], $dados['horario'])) {
            return response()->json(['message' => 'Esse horário já passou, escolha outro!'], 422);
        }

        $ocupados = Agendamento::where('data', $dados['data'])->pluck('horario')->all();

        if (!$agenda->estaDisponivel($dados['horario'], $ocupados)) {
            return response()->json(['message' => 'Esse horário já está ocupado.'], 409);
        }

        try {
            $agendamento = Agendamento::create($dados);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['message' => 'Esse horário já está ocupado, poderia escolher outro por favor?'], 409);
        }

        EnviarConfirmacao::dispatch($agendamento);

        return response()->json($agendamento, 201);
    }
}
