<?php

use App\Services\Agenda;

test('reconhece o horário ocupado mesmo quando o banco devolve os segundos', function () {
    $agenda = new Agenda();

    expect($agenda->estaDisponivel('09:00', ['09:00:00']))->toBeFalse();
});

test('sabe quando a clínica está aberta', function (string $data, string $horario, bool $esperado) {
    expect((new Agenda)->estaAberta($data, $horario))->toBe($esperado);
})->with([
    'antes de abrir' => ['2027-01-15', '07:59', false],
    'na hora de abrir' => ['2027-01-15', '08:00', true],
    'última consulta antes do almoço' => ['2027-01-15', '11:30', true],
    'invade o almoço' => ['2027-01-15', '11:31', false],
    'meio-dia' => ['2027-01-15', '12:00', false],
    'durante o almoço' => ['2027-01-15', '13:29', false],
    'volta do almoço' => ['2027-01-15', '13:30', true],
    'último horário' => ['2027-01-15', '18:00', true],
    'depois do último' => ['2027-01-15', '18:01', false],
    'sábado' => ['2027-01-16', '09:00', false],
    'domingo' => ['2027-01-17', '09:00', false],
]);
