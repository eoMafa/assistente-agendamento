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