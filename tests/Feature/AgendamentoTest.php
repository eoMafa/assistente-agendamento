<?php

use App\Models\Agendamento;

test('cria um agendamento', function () {
    $dados = ['cliente' => 'Maria', 'data' => '2026-12-28', 'horario' => '09:00'];

    $resposta = $this->postJson('/agendamentos', $dados);

    $resposta->assertStatus(201);
    $this->assertDatabaseHas('agendamentos', $dados);
});

test('recusa um horário já ocupado', function () {
    Agendamento::create(['cliente' => 'Maria', 'data' => '2026-12-28', 'horario' => '09:00']);

    $resposta = $this->postJson('/agendamentos', [
        'cliente' => 'Pedro',
        'data' => '2026-12-28',
        'horario' => '09:00',
    ]);

    $resposta->assertStatus(409);
    $this->assertDatabaseCount('agendamentos', 1);
});
