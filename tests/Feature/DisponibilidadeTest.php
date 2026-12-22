<?php

use App\Models\Agendamento;

test('informa que um horário livre esta disponível', function () {
    $resposta = $this->getJson('/api/disponibilidade?data=2026-12-28&horario=10:00');

    $resposta->assertOk();
    $resposta->assertJson(['disponivel' => true]);
});

test('informa que o horário está ocupado', function () {
    Agendamento::create(['cliente' => 'Maria', 'data' => '2026-12-28', 'horario' => '09:00']);

    $resposta = $this->getJson('/api/disponibilidade?data=2026-12-28&horario=09:00');

    $resposta->assertOk();
    $resposta->assertJson(['disponivel' => false]);
});

test('recusa un horário inválido', function () {
    $resposta = $this->getJson('/api/disponibilidade?data=2026-12-28&horario=25:00');

    $resposta->assertStatus(422);
});

test('recusa se não passar o horário', function () {
    $resposta = $this->getJson('/api/disponibilidade?data=2026-12-28&horario=');

    $resposta->assertStatus(422);
});

test('aceita o horário sem o zero na frente', function () {
    Agendamento::create(['cliente' => 'Maria', 'data' => '2026-12-28', 'horario' => '09:00']);

    $resposta = $this->getJson('/api/disponibilidade?data=2026-12-28&horario=9:00');

    $resposta->assertOk();
    $resposta->assertJson(['disponivel' => false]);
});

test('o mesmo horário fica livre em outro dia', function () {
    Agendamento::create(['cliente' => 'Maria', 'data' => '2026-12-28', 'horario' => '09:00']);

    $resposta = $this->getJson('/api/disponibilidade?data=2026-12-29&horario=09:00');

    $resposta->assertOk();
    $resposta->assertJson(['disponivel' => true]);
});

test('enviar a url sem a data', function () {
    $resposta = $this->getJson('/api/disponibilidade?horario=09:00');

    $resposta->assertStatus(422);
});