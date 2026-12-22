<?php

test('informa que um horário livre esta disponível', function () {
    $resposta = $this->getJson('/disponibilidade?horario=10:00');

    $resposta->assertOk();
    $resposta->assertJson(['disponivel' => true]);
});

test('informa que o horário está ocupado', function () {
    $resposta = $this->getJson('/disponibilidade?horario=09:00');

    $resposta->assertOk();
    $resposta->assertJson(['disponivel' => false]);
});

test('recusa un horário inválido', function () {
    $resposta = $this->getJson('/disponibilidade?horario=25:00');

    $resposta->assertStatus(422);
});

test('recusa se não passar o horário', function () {
    $resposta = $this->getJson('/disponibilidade?horario=');

    $resposta->assertStatus(422);
});

test('aceita o horário sem o zero na frente', function () {
    $resposta = $this->getJson('/disponibilidade?horario=9:00');

    $resposta->assertOk();
    $resposta->assertJson(['disponivel' => false]);
});
