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