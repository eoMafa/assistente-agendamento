<?php

use App\Ai\Agents\InterpretadorDeMensagem;
use App\Jobs\EnviarConfirmacao;
use App\Models\Agendamento;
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

test('pergunta o horário quando o cliente não informa', function () {
    InterpretadorDeMensagem::fake([
        ['data' => '2026-12-28', 'horario' => null],
    ]);

    $resposta = $this->postJson('/api/mensagens', [
        'cliente' => 'Maria',
        'mensagem' => 'quero marcar dia 28',
    ]);

    $resposta->assertStatus(422);
    $resposta->assertJson(['message' => 'Qual horário você prefere?']);
    $this->assertDatabaseCount('agendamentos', 0);
});

test('avisa o cliente que o horário não está disponível', function () {
    Agendamento::create(['cliente' => 'Pedro', 'data' => '2026-12-28', 'horario' => '09:00']);

    InterpretadorDeMensagem::fake([
        ['data' => '2026-12-28', 'horario' => '09:00'],
    ]);

    $resposta = $this->postJson('/api/mensagens', [
        'cliente' => 'Maria',
        'mensagem' => 'quero marcar dia 28 às 9 da manhã',
    ]);

    $resposta->assertStatus(409);
    $resposta->assertJson(['message' => 'Esse horário já está ocupado, poderia escolher outro por favor?']);
    $this->assertDatabaseCount('agendamentos', 1);
});

test('pergunta o dia para o cliente caso ele não informe', function () {
    InterpretadorDeMensagem::fake([
        ['data' => null, 'horario' => '10:00'],
    ]);

    $resposta = $this->postJson('/api/mensagens', [
        'cliente' => 'Pedro',
        'mensagem' => 'quero marcar para as 10 horas',
    ]);

    $resposta->assertStatus(422);
    $resposta->assertJson(['message' => 'Qual o dia?']);
    $this->assertDatabaseCount('agendamentos', 0);
});
