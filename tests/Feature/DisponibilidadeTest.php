<?php

use App\Models\Agendamento;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-28 08:00:00', 'America/Sao_Paulo'));
});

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

test('só diz que está livre quando dá para marcar', function (string $data, string $horario, bool $esperado) {
    Agendamento::create(['cliente' => 'Maria', 'data' => '2026-12-28', 'horario' => '09:00']);

    $resposta = $this->getJson("/api/disponibilidade?data=$data&horario=$horario");

    $resposta->assertOk();
    $resposta->assertJson(['disponivel' => $esperado]);
})->with([
    'no meio de outra consulta' => ['2026-12-28', '09:15', false],
    'logo depois de outra consulta' => ['2026-12-28', '09:30', true],
    'na hora do almoço' => ['2026-12-28', '12:30', false],
    'no sábado' => ['2027-01-02', '09:00', false],
    'horário que já passou' => ['2026-12-27', '09:00', false],
]);
