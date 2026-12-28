<?php

use App\Ai\Agents\InterpretadorDeMensagem;
use App\Jobs\EnviarConfirmacao;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Queue::fake();
});

test('marca o horário que o cliente pediu na mensagem', function () {
    InterpretadorDeMensagem::fake([
        ['data' => '2026-12-28', 'horario' => '09:00'],
    ]);

    $resposta = $this->postJson('/api/mensagens', [
        'cliente' => 'Maria',
        'mensagem' => 'quero marcar dia 28 às 9h',
    ]);

    $resposta->assertStatus(201);
    $this->assertDatabaseHas('agendamentos', [
        'cliente' => 'Maria',
        'data' => '2026-12-28',
        'horario' => '09:00',
    ]);
    Queue::assertPushed(EnviarConfirmacao::class);
});