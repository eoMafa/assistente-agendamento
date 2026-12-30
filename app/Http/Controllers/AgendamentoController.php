<?php

namespace App\Http\Controllers;

use App\Services\Agenda;
use Illuminate\Http\Request;

class AgendamentoController extends Controller
{
    public function disponibilidade(Request $request, Agenda $agenda)
    {
        $dados = $request->validate([
            'data' => ['required', 'date_format:Y-m-d'],
            'horario' => ['required', 'date_format:H:i,G:i']
        ]);

        $horario = str_pad($dados['horario'], 5, '0', STR_PAD_LEFT);

        $disponivel = !$agenda->jaPassou($dados['data'], $horario)
            && $agenda->estaAberta($dados['data'], $horario)
            && !$agenda->estaOcupado($dados['data'], $horario);

        return ['disponivel' => $disponivel];
    }

    public function store(Request $request, Agenda $agenda)
    {
        $dados = $request->validate([
            'cliente' => ['required', 'string', 'max:255'],
            'data' => ['required', 'date_format:Y-m-d'],
            'horario' => ['required', 'date_format:H:i,G:i'],
            'email' => ['nullable', 'email', 'max:255']
        ]);

        $dados['horario'] = str_pad($dados['horario'], 5, '0', STR_PAD_LEFT);

        if ($agenda->jaPassou($dados['data'], $dados['horario'])) {
            return response()->json(['message' => 'Esse horário já passou, escolha outro!'], 422);
        }

        if ($agenda->estaAberta($dados['data'], $dados['horario']) === false) {
            return response()->json(['message' => 'Desculpe, atendemos de segunda a sexta, das 08:00 às 12:00 e das 13:30 às 18:00.'], 422);
        }

        $agendamento = $agenda->marcar($dados['cliente'], $dados['data'], $dados['horario'], $dados['email'] ?? null);

        if ($agendamento === null) {
            return response()->json(['message' => 'Esse horário já está ocupado, poderia escolher outro por favor?'], 409);
        }

        return response()->json($agendamento, 201);
    }
}
