<?php

use App\Models\Agendamento;
use App\Jobs\EnviarConfirmacao;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Queue::fake();
});

test('cria um agendamento', function () {
    $dados = ['cliente' => 'Maria', 'data' => '2026-12-28', 'horario' => '09:00'];

    $resposta = $this->postJson('/api/agendamentos', $dados);

    $resposta->assertStatus(201);
    $this->assertDatabaseHas('agendamentos', $dados);
});

test('recusa um horário já ocupado', function () {
    Agendamento::create(['cliente' => 'Maria', 'data' => '2026-12-28', 'horario' => '09:00']);

    $resposta = $this->postJson('/api/agendamentos', [
        'cliente' => 'Pedro',
        'data' => '2026-12-28',
        'horario' => '09:00',
    ]);

    $resposta->assertStatus(409);
    $this->assertDatabaseCount('agendamentos', 1);
});

test('guarda o horário sempre com o zero na frente', function () {
    $resposta = $this->postJson('/api/agendamentos', [
        'cliente' => 'Maria',
        'data' => '2026-12-28',
        'horario' => '9:00'
    ]);

    $resposta->assertStatus(201);
    $this->assertDatabaseHas('agendamentos', ['horario' => '09:00']);
});

test('recusa um horário já preenchido sem o zero na frente', function () {
    $this->postJson('/api/agendamentos', [
        'cliente' => 'Maria',
        'data' => '2026-12-28',
        'horario' => '9:00'
    ]);

    $resposta = $this->postJson('/api/agendamentos', [
        'cliente' => 'Pedro',
        'data' => '2026-12-28',
        'horario' => '09:00'
    ]);

    $resposta->assertStatus(409);
    $this->assertDatabaseCount('agendamentos', 1);
});

test('coloca a confirmação na fila para criar um agendamento', function () {
    $this->postJson('/api/agendamentos', [
        'cliente' => 'Maria',
        'data' => '2026-12-28',
        'horario' => '08:00'
    ]);

    Queue::assertPushed(EnviarConfirmacao::class);
});
