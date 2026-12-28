<?php

namespace App\Http\Controllers;

use App\Ai\Agents\InterpretadorDeMensagem;
use App\Jobs\EnviarConfirmacao;
use App\Models\Agendamento;
use Illuminate\Http\Request;

class MensagemController extends Controller
{
    public function store(Request $request)
    {
        // 1. validar o que chegou
        $dados = $request->validate([
            'cliente' => ['required', 'string', 'max:255'],
            'mensagem' => ['required', 'string', 'max:500'],
        ]);

        // 2. pedir para a IA entender a frase
        $pedido = (new InterpretadorDeMensagem)->prompt($dados['mensagem']);

        if (empty($pedido['horario'])) {
            return response()->json(['message' => 'Qual horário você prefere?'], 422);
        }

        if (empty($pedido['data'])) {
            return response()->json(['message' => 'Qual o dia?'], 422);
        }

        $ocupado = Agendamento::where('data', $pedido['data'])->where('horario', $pedido['horario'])->exists();

        if ($ocupado) {
            return response()->json(['message' => 'Esse horário já está ocupado, poderia escolher outro por favor?'], 409);
        }

        // 3. gravar o agendamento
        $agendamento = Agendamento::create([
            'cliente' => $dados['cliente'],
            'data' => $pedido['data'],
            'horario' => $pedido['horario'],
        ]);

        // 4. mandar a confirmação para a fila
        EnviarConfirmacao::dispatch($agendamento);

        // 5. responder
        return response()->json($agendamento, 201);
    }
}
