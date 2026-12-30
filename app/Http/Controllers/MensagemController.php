<?php

namespace App\Http\Controllers;

use App\Ai\Agents\InterpretadorDeMensagem;
use App\Models\Conversa;
use App\Services\Agenda;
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
            'conversa_id' => ['nullable', 'uuid', 'exists:conversas,id'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $conversa = Conversa::find($dados['conversa_id'] ?? null);
        // 2. pedir para a IA entender a frase
        try {
            $pedido = (new InterpretadorDeMensagem)->prompt($dados['mensagem']);
        } catch (FailoverableException $erro) {
            report($erro);

            return response()->json(['message' => 'No momento não conseguimos marcar seu agendamento, tente novamente mais tarde'], 503);
        }

        $validador = Validator::make($pedido->toArray(), [
            'data' => ['nullable', 'date_format:Y-m-d'],
            'horario' => ['nullable', 'date_format:H:i'],
        ]);

        if ($validador->fails()) {
            return response()->json(['message' => 'Dia ou horário inválido, tente novamente!'], 422);
        }

        $data = $pedido['data'] ?? $conversa?->data;
        $horario = $pedido['horario'] ?? $conversa?->horario;

        $conversa ??= new Conversa;
        $conversa->fill(['data' => $data, 'horario' => $horario])->save();

        if (empty($horario) || empty($data)) {
            $pergunta = empty($horario) ? 'Qual horário você prefere?' : 'Qual o dia?';

            return response()->json(['message' => $pergunta, 'conversa_id' => $conversa->id], 422);
        }

        if ($agenda->jaPassou($data, $horario)) {
            return response()->json(['message' => 'Esse horário já passou, escolha outro!', 'conversa_id' => $conversa->id], 422);
        }

        if ($agenda->estaAberta($data, $horario) === false) {
            return response()->json(['message' => 'Desculpe, atendemos de segunda a sexta, das 08:00 às 12:00 e das 13:30 às 18:00.', 'conversa_id' => $conversa->id], 422);
        }

        $agendamento = $agenda->marcar($dados['cliente'], $data, $horario, $dados['email'] ?? null);

        if ($agendamento === null) {
            return response()->json(['message' => 'Esse horário já está ocupado, poderia escolher outro por favor?', 'conversa_id' => $conversa->id], 409);
        }

        $conversa->delete();

        return response()->json($agendamento, 201);
    }
}
