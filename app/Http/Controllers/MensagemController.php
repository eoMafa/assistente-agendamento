<?php

namespace App\Http\Controllers;

use App\Ai\Agents\InterpretadorDeMensagem;
use App\Jobs\EnviarConfirmacao;
use App\Models\Agendamento;
use App\Services\Agenda;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Laravel\Ai\Exceptions\FailoverableException;

class MensagemController extends Controller
{
    public function store(Request $request, Agenda $agenda)
    {
        // 1. validar o que chegou
        $dados = $request->validate([
            'cliente' => ['required', 'string', 'max:255'],
            'mensagem' => ['required', 'string', 'max:500'],
        ]);

        // 2. pedir para a IA entender a frase
        try {
            $pedido = (new InterpretadorDeMensagem)->prompt($dados['mensagem']);
        } catch (FailoverableException $erro) {
            report($erro);

            return response()->json(['message' => 'No momento não conseguimos marcar seu agendamento, tente novamente mais tarde'], 503);
        }

        if (empty($pedido['horario'])) {
            return response()->json(['message' => 'Qual horário você prefere?'], 422);
        }

        if (empty($pedido['data'])) {
            return response()->json(['message' => 'Qual o dia?'], 422);
        }

        $validador = Validator::make($pedido->toArray(), [
            'data' => ['date_format:Y-m-d'],
            'horario' => ['date_format:H:i'],
        ]);

        if ($validador->fails()) {
            return response()->json(['message' => 'Dia ou horário inválido, tente novamente!'], 422);
        }

        if ($agenda->jaPassou($pedido['data'], $pedido['horario'])) {
            return response()->json(['message' => 'Esse horário já passou, escolha outro!'], 422);
        }

        $ocupado = Agendamento::where('data', $pedido['data'])->where('horario', $pedido['horario'])->exists();

        if ($ocupado) {
            return response()->json(['message' => 'Esse horário já está ocupado, poderia escolher outro por favor?'], 409);
        }

        // 3. gravar o agendamento
        try {
            $agendamento = Agendamento::create([
                'cliente' => $dados['cliente'],
                'data' => $pedido['data'],
                'horario' => $pedido['horario'],
            ]);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['message' => 'Esse horário já está ocupado, poderia escolher outro por favor?'], 409);
        }

        // 4. mandar a confirmação para a fila
        EnviarConfirmacao::dispatch($agendamento);

        // 5. responder
        return response()->json($agendamento, 201);
    }
}
